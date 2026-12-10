<?php
declare(strict_types=1);

/**
 * Admin orchestration for the Creators credential vault.
 * Plaintext credential material is held only in server memory during import,
 * equality checks and encryption. All returned reports are strictly redacted.
 */
final class DF_CreatorsVaultAdmin {
    private DF_CreatorsVaultRepository $repo;
    private PDO $pdo;
    private string $tokenKey;
    private const PROFILES=['default','shared','it','de','fr','es','uk','nl','pl','disabled'];
    private const MARKETS=['IT','DE','FR','ES','UK','NL','PL'];

    public function __construct(PDO $pdo,string $totpKeyHex,Closure $authorizeWrite) {
        $this->pdo=$pdo;
        require_once dirname(__DIR__,2).'/services/CreatorsVaultRepository.php';
        require_once dirname(__DIR__,2).'/modules/search-engine/services/CreatorsCredentials.php';
        $hex=strtolower(trim($totpKeyHex));
        if(!preg_match('/^[a-f0-9]{64}$/D',$hex))throw new RuntimeException('Admin vault key unavailable');
        $master=hex2bin($hex);
        if(!is_string($master)||strlen($master)!==32)throw new RuntimeException('Admin vault key unavailable');
        $vaultKey=hash_hkdf('sha256',$master,32,'DealFinder Creators Vault v1');
        $this->tokenKey=hash_hkdf('sha256',$master,32,'DealFinder Creators Vault Admin Revision v1');
        $this->repo=new DF_CreatorsVaultRepository($pdo,$vaultKey,$authorizeWrite);
    }

    public function schemaStatus(): array {
        $tables=[
            'df_creators_vault_schema'=>['singleton_id','schema_version','authority','authority_revision','updated_by'],
            'df_creators_vault_profiles'=>['profile_id','credential_version','revision','client_id_cipher','client_id_nonce','client_id_tag','client_secret_cipher','client_secret_nonce','client_secret_tag'],
            'df_creators_vault_profile_revisions'=>['profile_id','revision','credential_version','client_id_cipher','client_id_nonce','client_id_tag','client_secret_cipher','client_secret_nonce','client_secret_tag','actor_id'],
            'df_creators_marketplace_profiles'=>['marketplace_code','profile_id','revision','updated_by'],
            'df_creators_marketplace_revisions'=>['marketplace_code','revision','profile_id','actor_id'],
            'df_creators_vault_audit'=>['audit_id','actor_id','action','profile_id','marketplace_code','revision','changed_fields'],
        ];
        $names=array_keys($tables);$marks=implode(',',array_fill(0,count($names),'?'));
        $q=$this->pdo->prepare("SELECT TABLE_NAME,ENGINE FROM information_schema.tables WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ($marks)");
        $q->execute($names);$found=[];
        foreach($q->fetchAll(PDO::FETCH_ASSOC) as $row)$found[$row['TABLE_NAME']]=$row['ENGINE'];
        $q->closeCursor();
        if(count($found)===0)return ['schema'=>'missing','tables'=>0];
        if(count($found)!==count($tables))return ['schema'=>'partial','tables'=>count($found)];
        foreach($found as $engine)if(strtoupper((string)$engine)!=='INNODB')return ['schema'=>'incompatible','tables'=>count($found)];
        $q=$this->pdo->prepare('SELECT TABLE_NAME,COLUMN_NAME FROM information_schema.columns WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('.$marks.')');
        $q->execute($names);$columns=[];
        foreach($q->fetchAll(PDO::FETCH_ASSOC) as $row)$columns[$row['TABLE_NAME']][]=$row['COLUMN_NAME'];
        $q->closeCursor();
        foreach($tables as $table=>$required)if(array_diff($required,$columns[$table]??[]))return ['schema'=>'incompatible','tables'=>count($found)];
        try{$q=$this->pdo->query('SELECT schema_version,authority,authority_revision FROM df_creators_vault_schema WHERE singleton_id=1');$row=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();}
        catch(Throwable $e){return ['schema'=>'incompatible','tables'=>count($found)];}
        if(!$row||(int)$row['schema_version']!==1||!in_array($row['authority'],['file','mysql'],true))return ['schema'=>'incompatible','tables'=>count($found)];
        return ['schema'=>'ready','tables'=>count($found)];
    }

    private function state(): array {
        $authority=$this->repo->authorityStatus();$profiles=[];
        foreach(self::PROFILES as $profile)$profiles[$profile]=$this->repo->profileStatus($profile);
        return ['authority'=>$authority,'profiles'=>$profiles,'marketplaces'=>$this->repo->marketplaceAssignments()];
    }

    private function stateToken(array $state,string $sourceFingerprint=''): string {
        $payload=[
            'authority'=>[$state['authority']['authority']??null,$state['authority']['revision']??null],
            'profiles'=>[],
            'marketplaces'=>$state['marketplaces'],
            'source'=>$sourceFingerprint,
        ];
        foreach($state['profiles'] as $name=>$row)$payload['profiles'][$name]=[
            'revision'=>$row['revision']??0,
            'credential_version'=>$row['credential_version']??null,
            'has_client_id'=>$row['has_client_id']??false,
            'has_client_secret'=>$row['has_client_secret']??false,
        ];
        return hash_hmac('sha256',json_encode($payload,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES),$this->tokenKey);
    }

    public function authorityStatus(): array { return $this->repo->authorityStatus(); }

    public function operationalStatus(): array {
        $state=$this->state();$default=$state['profiles']['default'];
        return [
            'ready'=>true,
            'authority'=>'mysql',
            'revision'=>$this->stateToken($state),
            'rollback'=>false,
            'prefill'=>['profile'=>'default','version'=>(string)($default['credential_version']??'3.2')],
            'display'=>[
                'client_id'=>!empty($default['has_client_id'])?'Presente':'Assente',
                'client_secret'=>!empty($default['has_client_secret'])?'Presente':'Assente',
                'version'=>(string)($default['credential_version']??''),
            ],
        ];
    }

    private function legacySnapshot(array $searchConfig): array {
        return DF_CreatorsCredentials::legacySnapshotForMigration($searchConfig);
    }

    private function isEmpty(array $state): bool {
        foreach($state['profiles'] as $row)if((int)($row['revision']??0)>0)return false;
        return count($state['marketplaces'])===0;
    }

    private function defaultReady(array $profiles): bool {
        $row=$profiles['default']??[];
        return !empty($row['client_id'])&&!empty($row['client_secret'])&&in_array($row['credential_version']??null,['3.1','3.2','3.3'],true);
    }

    private function matchesSnapshot(array $snapshot): bool {
        foreach($snapshot['profiles'] as $profile=>$expected){
            $actual=$this->repo->readProfileForServer($profile);
            if((int)$actual['revision']<1||$actual['credential_version']!==$expected['credential_version']||$actual['client_id']!==$expected['client_id']||$actual['client_secret']!==$expected['client_secret'])return false;
        }
        foreach($this->state()['profiles'] as $profile=>$row){
            if(!array_key_exists($profile,$snapshot['profiles'])&&(int)($row['revision']??0)>0)return false;
        }
        $routes=$this->repo->marketplaceAssignments();
        if(count($routes)!==count(self::MARKETS))return false;
        foreach(self::MARKETS as $market){
            $target=$snapshot['marketplace_profiles'][$market]??null;
            if(!is_string($target)||($routes[$market]['profile_id']??null)!==$target)return false;
            $actual=$this->repo->resolveForMarketplace($market);
            $expected=$snapshot['expected_marketplaces'][$market]??[];
            $hasExpected=is_string($expected['client_id']??null)&&$expected['client_id']!==''&&is_string($expected['client_secret']??null)&&$expected['client_secret']!=='';
            if(!$hasExpected){if($actual!==null)return false;continue;}
            if($actual===null||$actual['client_id']!==$expected['client_id']||$actual['client_secret']!==$expected['client_secret']||$actual['credential_version']!==$expected['credential_version'])return false;
        }
        return true;
    }

    public function preview(array $searchConfig): array {
        $schema=$this->schemaStatus();
        if($schema['schema']!=='ready')return [
            'requested'=>true,'schema'=>$schema['schema'],'authority'=>'unavailable','profiles'=>[],'marketplaces'=>[],
            'operation'=>null,'token'=>'','reason'=>$schema['schema']==='missing'?'Importa lo script SQL del vault prima della migrazione.':'Schema incompleto o incompatibile: non riparare manualmente.',
            'source_files'=>['primary'=>false,'legacy'=>false],'profile_count'=>0,'marketplace_count'=>0,
        ];
        try{$state=$this->state();$snapshot=$this->legacySnapshot($searchConfig);}
        catch(Throwable $e){return ['requested'=>true,'schema'=>'ready','authority'=>'unavailable','profiles'=>[],'marketplaces'=>[],'operation'=>null,'token'=>'','reason'=>'Sorgente privata o registro SQL non verificabile. Nessuna credenziale è stata mostrata.','source_files'=>['primary'=>false,'legacy'=>false],'profile_count'=>0,'marketplace_count'=>0];}
        $fingerprint=hash_hmac('sha256',json_encode($snapshot,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES),$this->tokenKey);
        $empty=$this->isEmpty($state);$matches=$this->matchesSnapshot($snapshot);
        $defaultReady=$this->defaultReady($snapshot['profiles']);
        $authority=$state['authority']['authority'];
        $pristine=true;
        foreach($state['profiles'] as $row)if((int)($row['revision']??0)>1)$pristine=false;
        foreach($state['marketplaces'] as $row)if((int)($row['revision']??0)>1)$pristine=false;
        $canImport=$authority==='file'&&$empty&&$defaultReady;
        $canActivate=$authority==='file'&&!$empty&&$matches&&$defaultReady;
        // A newly created profile at revision 1 is also a SQL change.
        $q=$this->pdo->query("SELECT COUNT(*) FROM df_creators_vault_audit WHERE action IN ('profile_saved','marketplace_assigned')");
        try{$pristine=$pristine&&(int)$q->fetchColumn()===0;}finally{$q->closeCursor();}
        $canDeactivate=$authority==='mysql'&&$pristine&&$matches&&$defaultReady;
        $operation=$canImport?'import_activate':($canActivate?'activate':($canDeactivate?'deactivate':null));
        $profiles=[];
        foreach($snapshot['profiles'] as $name=>$entry){
            $row=$state['profiles'][$name]??[];
            $profiles[$name]=[
                'revision'=>(int)($row['revision']??0),
                'credential_version'=>(string)($entry['credential_version']??''),
                'has_client_id'=>is_string($entry['client_id']??null)&&$entry['client_id']!=='',
                'has_client_secret'=>is_string($entry['client_secret']??null)&&$entry['client_secret']!=='',
            ];
        }
        return [
            'requested'=>true,'schema'=>'ready','authority'=>$authority,'profiles'=>$profiles,
            'marketplaces'=>$state['marketplaces'],'source_files'=>$snapshot['source_files']??[],
            'default_source'=>$snapshot['default_source']??'none','profile_count'=>count($snapshot['profiles']),
            'marketplace_count'=>count($snapshot['marketplace_profiles']),'can_import'=>$canImport,
            'can_activate'=>$canActivate,'can_deactivate'=>$canDeactivate,'operation'=>$operation,
            'token'=>$this->stateToken($state,$fingerprint),
            'reason'=>$defaultReady?($canImport?'Pronto per importazione e attivazione.':($canActivate?'Importazione identica: attivazione disponibile.':($canDeactivate?'Vault MySQL attivo. Il ritorno ai file è consentito solo prima di modifiche SQL.':'Confronto non identico o operazione non disponibile.'))):'Completa prima le credenziali del profilo predefinito.',
        ];
    }

    public function transition(string $operation,string $token,int $actorId,array $searchConfig): array {
        if(!in_array($operation,['import_activate','activate','deactivate'],true)||!preg_match('/^[a-f0-9]{64}$/D',$token))throw new InvalidArgumentException('Invalid Creators migration operation');
        $preview=$this->preview($searchConfig);
        if(!is_string($preview['token']??null)||!hash_equals($preview['token'],$token))throw new RuntimeException('Stale Creators migration');
        $state=$this->repo->authorityStatus();
        if($operation==='import_activate'){
            if(($preview['can_import']??false)!==true)throw new RuntimeException('Creators import not ready');
            $snapshot=$this->legacySnapshot($searchConfig);
            $fingerprint=hash_hmac('sha256',json_encode($snapshot,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES),$this->tokenKey);
            if(!hash_equals($token,$this->stateToken($this->state(),$fingerprint)))throw new RuntimeException('Stale Creators migration');
            $this->repo->importInitialSet($snapshot['profiles'],$snapshot['marketplace_profiles'],$actorId);
            if(!$this->matchesSnapshot($snapshot)||$this->legacySnapshot($searchConfig)!==$snapshot)throw new RuntimeException('Creators SQL readback differs from source; file authority retained');
            $state=$this->repo->authorityStatus();
            $this->repo->activateAuthority($state['revision'],$actorId);
        }elseif($operation==='activate'){
            if(($preview['can_activate']??false)!==true)throw new RuntimeException('Creators activation not ready');
            $this->repo->activateAuthority($state['revision'],$actorId);
        }else{
            if(($preview['can_deactivate']??false)!==true)throw new RuntimeException('Creators file rollback not safe');
            $this->repo->restoreFileAuthority($state['revision'],$actorId,true);
        }
        return $this->repo->authorityStatus();
    }

    public function save(array $input,string $revisionToken,int $actorId): array {
        $state=$this->state();
        if(($state['authority']['authority']??null)!=='mysql'||!preg_match('/^[a-f0-9]{64}$/D',$revisionToken)||!hash_equals($this->stateToken($state),$revisionToken))throw new RuntimeException('Configurazione cambiata');
        $profile=strtolower(trim((string)($input['profile']??'')));
        if(!in_array($profile,['default','shared','it','de','fr','es','uk','nl','pl'],true))throw new InvalidArgumentException('Invalid Creators profile');
        $current=$this->repo->readProfileForServer($profile);
        $entry=['client_id'=>$current['client_id']??'','client_secret'=>$current['client_secret']??'','credential_version'=>$current['credential_version']??'3.2'];
        if($profile==='default')$old=$entry+['profiles'=>[],'marketplace_profiles'=>[]];
        else $old=['profiles'=>[$profile=>$entry],'marketplace_profiles'=>[]];
        $next=DF_AdminOperationalConfig::change('creators',$old,$input);
        $nextProfile=$profile==='default'?$next:($next['profiles'][$profile]??null);
        if(!is_array($nextProfile))throw new RuntimeException('Invalid Creators profile update');
        $market=strtoupper(trim((string)($input['market']??'')));
        if($market==='')$market=null;
        if($market!==null&&!in_array($market,self::MARKETS,true))throw new InvalidArgumentException('Invalid Creators marketplace');
        $mappingRevision=$market===null?null:(int)($state['marketplaces'][$market]['revision']??0);
        return $this->repo->saveProfileAndAssignment(
            $profile,(string)$nextProfile['credential_version'],
            (string)$nextProfile['client_id'],(string)$nextProfile['client_secret'],
            (int)$current['revision'],$market,$market===null?null:$profile,$mappingRevision,$actorId
        );
    }
}
