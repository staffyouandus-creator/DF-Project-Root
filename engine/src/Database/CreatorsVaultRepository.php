<?php
declare(strict_types=1);

/**
 * DealFinder Creators credential vault — isolated repository candidate.
 *
 * The 256-bit key is injected by the server bootstrap and MUST remain outside
 * MySQL, source control, Admin responses, logs and build artifacts.
 * No filesystem fallback, automatic DDL or production factory is provided.
 */
final class DF_CreatorsVaultRepository
{
    private const SCHEMA_VERSION = 1;
    private const PROFILES = ['default','shared','it','de','fr','es','uk','nl','pl','disabled'];
    private const MARKETS = ['IT','DE','FR','ES','UK','NL','PL'];

    public function __construct(private PDO $pdo, private string $key, private Closure $authorizeWrite)
    {
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql'
            || (int)$pdo->getAttribute(PDO::ATTR_ERRMODE) !== PDO::ERRMODE_EXCEPTION
            || $pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES)
            || $pdo->getAttribute(PDO::ATTR_PERSISTENT)
            || !$pdo->getAttribute(PDO::ATTR_AUTOCOMMIT)
            || $pdo->inTransaction()
            || strlen($key) !== 32) {
            throw new LogicException('Invalid Creators vault connection or key');
        }
    }

    private function ready(): array
    {
        if ($this->pdo->inTransaction()) {
            throw new LogicException('Creators vault connection is busy');
        }
        $q = $this->pdo->query('SELECT schema_version,authority,authority_revision,updated_by FROM df_creators_vault_schema WHERE singleton_id=1');
        try { $state = $q->fetch(PDO::FETCH_ASSOC); } finally { $q->closeCursor(); }
        if (!$state || (int)$state['schema_version'] !== self::SCHEMA_VERSION || !in_array($state['authority'],['file','mysql'],true)) {
            throw new RuntimeException('Creators vault schema unavailable');
        }
        return ['schema_version'=>(int)$state['schema_version'],'authority'=>(string)$state['authority'],'revision'=>(int)$state['authority_revision'],'updated_by'=>$state['updated_by']===null?null:(int)$state['updated_by']];
    }

    /** Every mutation locks the authority row before touching profile/route rows.
     * Compare the revision as well as authority to reject an intervening
     * file -> SQL -> file (or reverse) transition. */
    private function lockAuthority(array $expected): void
    {
        if(!$this->pdo->inTransaction())throw new LogicException('Creators authority lock requires transaction');
        $q=$this->query('SELECT schema_version,authority,authority_revision FROM df_creators_vault_schema WHERE singleton_id=1 FOR UPDATE');
        try{$row=$q->fetch(PDO::FETCH_ASSOC);}finally{$q->closeCursor();}
        if(!$row||(int)$row['schema_version']!==self::SCHEMA_VERSION||$row['authority']!==$expected['authority']||(int)$row['authority_revision']!==$expected['revision'])throw new RuntimeException('Stale Creators authority');
    }

    private function authorize(string $action, int $actorId): void
    {
        if ($actorId<=0 || ($this->authorizeWrite)($action,$actorId)!==true) {
            throw new LogicException('Creators vault write not authorized');
        }
    }

    private static function profile(string $profile): void
    {
        if (!in_array($profile, self::PROFILES, true)) {
            throw new InvalidArgumentException('Unsupported Creators profile');
        }
    }

    private static function market(string $market): void
    {
        if (!in_array($market, self::MARKETS, true)) {
            throw new InvalidArgumentException('Unsupported Creators marketplace');
        }
    }

    private static function version(string $version): void
    {
        if (strlen($version) > 16 || !preg_match('/^[0-9]+\\.[0-9]+(?:\\.[0-9]+)?$/D', $version)) {
            throw new InvalidArgumentException('Invalid credential version');
        }
    }

    private static function plaintext(?string $value, int $max, string $field): ?string
    {
        if ($value === null) return null;
        if (strlen($value) > $max || strpos($value, "\0") !== false) {
            throw new InvalidArgumentException('Invalid credential field: '.$field);
        }
        return $value;
    }

    private static function aad(string $profile, string $field, string $version): string
    {
        self::profile($profile);
        self::version($version);
        if (!in_array($field, ['client_id','client_secret'], true)) {
            throw new InvalidArgumentException('Invalid credential field');
        }
        return 'DealFinder|CreatorsVault|schema=1|profile='.$profile.'|field='.$field.'|credential_version='.$version;
    }

    private function encrypt(?string $value, string $profile, string $field, string $version): array
    {
        if ($value === null) return ['cipher'=>null,'nonce'=>null,'tag'=>null];
        $nonce = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($value, 'aes-256-gcm', $this->key, OPENSSL_RAW_DATA, $nonce, $tag, self::aad($profile,$field,$version), 16);
        if (!is_string($cipher) || strlen($tag) !== 16) {
            throw new RuntimeException('Creators credential encryption failed');
        }
        return ['cipher'=>$cipher,'nonce'=>$nonce,'tag'=>$tag];
    }

    private function decrypt(array $row, string $profile, string $field, string $version): ?string
    {
        $cipher = $row[$field.'_cipher'] ?? null;
        $nonce = $row[$field.'_nonce'] ?? null;
        $tag = $row[$field.'_tag'] ?? null;
        if ($cipher === null && $nonce === null && $tag === null) return null;
        if (!is_string($cipher) || !is_string($nonce) || strlen($nonce)!==12 || !is_string($tag) || strlen($tag)!==16) {
            throw new RuntimeException('Creators credential envelope invalid');
        }
        $plain = openssl_decrypt($cipher, 'aes-256-gcm', $this->key, OPENSSL_RAW_DATA, $nonce, $tag, self::aad($profile,$field,$version));
        if (!is_string($plain) || $plain === '') {
            throw new RuntimeException('Creators credential authentication failed');
        }
        return $plain;
    }

    private function query(string $sql, array $args = []): PDOStatement
    {
        $q = $this->pdo->prepare($sql);
        $q->execute($args);
        return $q;
    }

    private function statusFromRow(?array $row, string $profile): array
    {
        if ($row === null) {
            return ['profile_id'=>$profile,'credential_version'=>null,'revision'=>0,'has_client_id'=>false,'has_client_secret'=>false,'updated_at'=>null];
        }
        return [
            'profile_id'=>$profile,
            'credential_version'=>(string)$row['credential_version'],
            'revision'=>(int)$row['revision'],
            'has_client_id'=>is_string($row['client_id_cipher']) && $row['client_id_cipher']!=='',
            'has_client_secret'=>is_string($row['client_secret_cipher']) && $row['client_secret_cipher']!=='',
            'updated_at'=>$row['updated_at'] ?? null,
        ];
    }

    /** A missing schema means the legacy file is still authoritative. Database connection errors still fail closed. */
    public function schemaExists(): bool
    {
        $q=$this->pdo->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='df_creators_vault_schema'");
        $q->execute();
        try { return (int)$q->fetchColumn()===1; } finally { $q->closeCursor(); }
    }

    public function authorityStatus(): array
    {
        return $this->ready();
    }

    /** Explicit cutover only after the imported default profile and all market routes are verified. */
    public function activateAuthority(int $expectedRevision, int $actorId): array
    {
        $this->authorize('authority_activate',$actorId);
        if ($expectedRevision<0) throw new InvalidArgumentException('Invalid authority revision');
        $state=$this->ready();
        if ($state['authority']!=='file' || $state['revision']!==$expectedRevision) throw new RuntimeException('Stale Creators authority');
        if (!$this->pdo->beginTransaction()) throw new RuntimeException('Creators authority transaction unavailable');
        try {
            $q=$this->query('SELECT schema_version,authority,authority_revision FROM df_creators_vault_schema WHERE singleton_id=1 FOR UPDATE');
            try { $locked=$q->fetch(PDO::FETCH_ASSOC); } finally { $q->closeCursor(); }
            if (!$locked || (int)$locked['schema_version']!==self::SCHEMA_VERSION || $locked['authority']!=='file' || (int)$locked['authority_revision']!==$expectedRevision) throw new RuntimeException('Stale Creators authority');
            $q=$this->query('SELECT * FROM df_creators_vault_profiles WHERE profile_id=? FOR UPDATE',['default']);
            try { $default=$q->fetch(PDO::FETCH_ASSOC); } finally { $q->closeCursor(); }
            if (!$default) throw new RuntimeException('Default Creators profile missing');
            $version=(string)$default['credential_version'];
            if ($this->decrypt($default,'default','client_id',$version)===null || $this->decrypt($default,'default','client_secret',$version)===null) throw new RuntimeException('Default Creators credentials incomplete');
            $q=$this->query('SELECT marketplace_code,profile_id FROM df_creators_marketplace_profiles ORDER BY marketplace_code FOR UPDATE');
            try { $rows=$q->fetchAll(PDO::FETCH_ASSOC); } finally { $q->closeCursor(); }
            $map=[];foreach($rows as $row)$map[$row['marketplace_code']]=$row['profile_id'];
            foreach(self::MARKETS as $market)if(!isset($map[$market])||!in_array($map[$market],self::PROFILES,true))throw new RuntimeException('Creators marketplace map incomplete');
            $next=$expectedRevision+1;
            $u=$this->query("UPDATE df_creators_vault_schema SET authority='mysql',authority_revision=?,updated_by=? WHERE singleton_id=1 AND authority='file' AND authority_revision=?",[$next,$actorId,$expectedRevision]);
            if($u->rowCount()!==1)throw new RuntimeException('Creators authority CAS failed');$u->closeCursor();
            $this->query('INSERT INTO df_creators_vault_audit(actor_id,action,profile_id,revision,changed_fields) VALUES (?,?,?,?,?)',[$actorId,'authority_activated','default',$next,'authority'])->closeCursor();
            $this->pdo->commit();
            return ['schema_version'=>self::SCHEMA_VERSION,'authority'=>'mysql','revision'=>$next,'updated_by'=>$actorId];
        } catch(Throwable $e) { if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e; }
    }

    /** Roll back to the untouched legacy file only while no SQL profile or route has changed. */
    public function restoreFileAuthority(int $expectedRevision, int $actorId, bool $confirmLegacyBackup): array
    {
        $this->authorize('authority_deactivate',$actorId);
        if(!$confirmLegacyBackup || $expectedRevision<0)throw new InvalidArgumentException('Explicit legacy backup confirmation required');
        $state=$this->ready();
        if($state['authority']!=='mysql'||$state['revision']!==$expectedRevision)throw new RuntimeException('Stale Creators authority');
        if(!$this->pdo->beginTransaction())throw new RuntimeException('Creators authority transaction unavailable');
        try {
            $q=$this->query('SELECT authority,authority_revision FROM df_creators_vault_schema WHERE singleton_id=1 FOR UPDATE');
            try{$locked=$q->fetch(PDO::FETCH_ASSOC);}finally{$q->closeCursor();}
            if(!$locked||$locked['authority']!=='mysql'||(int)$locked['authority_revision']!==$expectedRevision)throw new RuntimeException('Stale Creators authority');
            $q=$this->pdo->query('SELECT COUNT(*) FROM df_creators_vault_profiles WHERE revision>1');
            try{$changedProfiles=(int)$q->fetchColumn();}finally{$q->closeCursor();}
            $q=$this->pdo->query('SELECT COUNT(*) FROM df_creators_marketplace_profiles WHERE revision>1');
            try{$changedRoutes=(int)$q->fetchColumn();}finally{$q->closeCursor();}
            // New profiles can have revision 1 too. Audit is authoritative for
            // post-import mutations, not merely the current numeric revisions.
            $q=$this->pdo->query("SELECT COUNT(*) FROM df_creators_vault_audit WHERE action IN ('profile_saved','marketplace_assigned')");
            try{$changedAudit=(int)$q->fetchColumn();}finally{$q->closeCursor();}
            if($changedProfiles!==0||$changedRoutes!==0||$changedAudit!==0)throw new RuntimeException('SQL settings changed; export before file rollback');
            $next=$expectedRevision+1;
            $u=$this->query("UPDATE df_creators_vault_schema SET authority='file',authority_revision=?,updated_by=? WHERE singleton_id=1 AND authority='mysql' AND authority_revision=?",[$next,$actorId,$expectedRevision]);
            if($u->rowCount()!==1)throw new RuntimeException('Creators authority CAS failed');$u->closeCursor();
            $this->query('INSERT INTO df_creators_vault_audit(actor_id,action,profile_id,revision,changed_fields) VALUES (?,?,?,?,?)',[$actorId,'authority_deactivated','default',$next,'authority'])->closeCursor();
            $this->pdo->commit();
            return ['schema_version'=>self::SCHEMA_VERSION,'authority'=>'file','revision'=>$next,'updated_by'=>$actorId];
        } catch(Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }

    public function marketplaceAssignments(): array
    {
        $this->ready();
        $q=$this->pdo->query('SELECT marketplace_code,profile_id,revision FROM df_creators_marketplace_profiles ORDER BY marketplace_code');
        try{$rows=$q->fetchAll(PDO::FETCH_ASSOC);}finally{$q->closeCursor();}
        $out=[];foreach($rows as $row)$out[$row['marketplace_code']]=['profile_id'=>$row['profile_id'],'revision'=>(int)$row['revision']];
        return $out;
    }

    /** Trusted server-side read only. Never return this structure to Admin JSON or HTML. */
    public function readProfileForServer(string $profile): array
    {
        self::profile($profile);$this->ready();
        $q=$this->query('SELECT * FROM df_creators_vault_profiles WHERE profile_id=?',[$profile]);
        try{$row=$q->fetch(PDO::FETCH_ASSOC);}finally{$q->closeCursor();}
        if(!$row)return ['profile_id'=>$profile,'credential_version'=>null,'revision'=>0,'client_id'=>null,'client_secret'=>null];
        $version=(string)$row['credential_version'];
        return ['profile_id'=>$profile,'credential_version'=>$version,'revision'=>(int)$row['revision'],'client_id'=>$this->decrypt($row,$profile,'client_id',$version),'client_secret'=>$this->decrypt($row,$profile,'client_secret',$version)];
    }

    public function resolveProfile(string $profile): ?array
    {
        $row=$this->readProfileForServer($profile);
        if($row['client_id']===null||$row['client_secret']===null||!is_string($row['credential_version']))return null;
        return $row;
    }

    public function profileStatus(string $profile): array
    {
        self::profile($profile);
        $this->ready();
        $q = $this->query('SELECT profile_id,credential_version,revision,client_id_cipher,client_secret_cipher,updated_at FROM df_creators_vault_profiles WHERE profile_id=?',[$profile]);
        try { $row=$q->fetch(PDO::FETCH_ASSOC); } finally { $q->closeCursor(); }
        return $this->statusFromRow($row ?: null,$profile);
    }

    /**
     * null preserves the current field; an empty string explicitly clears it.
     * The return value contains status only, never credential material.
     */
    public function saveProfile(string $profile, string $credentialVersion, ?string $clientId, ?string $clientSecret, int $expectedRevision, int $actorId): array
    {
        self::profile($profile);
        self::version($credentialVersion);
        $clientId=self::plaintext($clientId,1024,'client_id');
        $clientSecret=self::plaintext($clientSecret,4096,'client_secret');
        if ($expectedRevision<0) throw new InvalidArgumentException('Invalid revision');
        $this->authorize('profile_save',$actorId);
        $state=$this->ready();
        if ($state['authority']!=='mysql') throw new RuntimeException('Creators vault is not authoritative');
        if (!$this->pdo->beginTransaction()) throw new RuntimeException('Creators vault transaction unavailable');
        try {
            $this->lockAuthority($state);
            $q=$this->query('SELECT * FROM df_creators_vault_profiles WHERE profile_id=? FOR UPDATE',[$profile]);
            try { $oldRow=$q->fetch(PDO::FETCH_ASSOC); } finally { $q->closeCursor(); }
            if (!$oldRow && $expectedRevision!==0) throw new RuntimeException('Stale Creators profile revision');
            if ($oldRow && (int)$oldRow['revision']!==$expectedRevision) throw new RuntimeException('Stale Creators profile revision');

            $oldVersion=$oldRow ? (string)$oldRow['credential_version'] : $credentialVersion;
            $oldId=$oldRow ? $this->decrypt($oldRow,$profile,'client_id',$oldVersion) : null;
            $oldSecret=$oldRow ? $this->decrypt($oldRow,$profile,'client_secret',$oldVersion) : null;
            $nextId=$clientId===null ? $oldId : ($clientId==='' ? null : $clientId);
            $nextSecret=$clientSecret===null ? $oldSecret : ($clientSecret==='' ? null : $clientSecret);
            $changed=[];
            if (!$oldRow || $oldVersion!==$credentialVersion) $changed[]='credential_version';
            if ($oldId!==$nextId) $changed[]='client_id';
            if ($oldSecret!==$nextSecret) $changed[]='client_secret';

            if (!$oldRow) {
                $this->query('INSERT INTO df_creators_vault_profiles(profile_id,credential_version,revision) VALUES (?,?,0)',[$profile,$credentialVersion])->closeCursor();
                $oldRow=['profile_id'=>$profile,'credential_version'=>$credentialVersion,'revision'=>0,'client_id_cipher'=>null,'client_id_nonce'=>null,'client_id_tag'=>null,'client_secret_cipher'=>null,'client_secret_nonce'=>null,'client_secret_tag'=>null,'updated_at'=>null];
            }

            if (!$changed) {
                $this->pdo->commit();
                return $this->statusFromRow($oldRow,$profile);
            }

            $id=$this->encrypt($nextId,$profile,'client_id',$credentialVersion);
            $secret=$this->encrypt($nextSecret,$profile,'client_secret',$credentialVersion);
            $nextRevision=$expectedRevision+1;
            $args=[$credentialVersion,$nextRevision,$id['cipher'],$id['nonce'],$id['tag'],$secret['cipher'],$secret['nonce'],$secret['tag'],$profile,$expectedRevision];
            $u=$this->query('UPDATE df_creators_vault_profiles SET credential_version=?,revision=?,client_id_cipher=?,client_id_nonce=?,client_id_tag=?,client_secret_cipher=?,client_secret_nonce=?,client_secret_tag=? WHERE profile_id=? AND revision=?',$args);
            if ($u->rowCount()!==1) throw new RuntimeException('Creators profile CAS failed');
            $u->closeCursor();

            $snapshot=[$profile,$nextRevision,$credentialVersion,$id['cipher'],$id['nonce'],$id['tag'],$secret['cipher'],$secret['nonce'],$secret['tag'],$actorId];
            $this->query('INSERT INTO df_creators_vault_profile_revisions(profile_id,revision,credential_version,client_id_cipher,client_id_nonce,client_id_tag,client_secret_cipher,client_secret_nonce,client_secret_tag,actor_id) VALUES (?,?,?,?,?,?,?,?,?,?)',$snapshot)->closeCursor();
            $this->query('INSERT INTO df_creators_vault_audit(actor_id,action,profile_id,revision,changed_fields) VALUES (?,?,?,?,?)',[$actorId,'profile_saved',$profile,$nextRevision,implode(',',$changed)])->closeCursor();

            $q=$this->query('SELECT * FROM df_creators_vault_profiles WHERE profile_id=?',[$profile]);
            try { $saved=$q->fetch(PDO::FETCH_ASSOC); } finally { $q->closeCursor(); }
            if (!$saved || (int)$saved['revision']!==$nextRevision
                || $this->decrypt($saved,$profile,'client_id',$credentialVersion)!==$nextId
                || $this->decrypt($saved,$profile,'client_secret',$credentialVersion)!==$nextSecret) {
                throw new RuntimeException('Creators profile readback failed');
            }
            $this->pdo->commit();
            return $this->statusFromRow($saved,$profile);
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Atomic Admin mutation: profile credentials and optional marketplace route
     * either commit together or remain unchanged.
     */
    public function saveProfileAndAssignment(string $profile,string $credentialVersion,?string $clientId,?string $clientSecret,int $expectedProfileRevision,?string $marketplace,?string $targetProfile,?int $expectedMappingRevision,int $actorId):array
    {
        self::profile($profile);self::version($credentialVersion);
        $clientId=self::plaintext($clientId,1024,'client_id');$clientSecret=self::plaintext($clientSecret,4096,'client_secret');
        if($expectedProfileRevision<0||$actorId<=0)throw new InvalidArgumentException('Invalid profile revision');
        $this->authorize('profile_save',$actorId);
        if($marketplace!==null){self::market($marketplace);if($targetProfile===null||$expectedMappingRevision===null||$expectedMappingRevision<0)throw new InvalidArgumentException('Incomplete marketplace assignment');self::profile($targetProfile);$this->authorize('marketplace_assign',$actorId);}
        elseif($targetProfile!==null||$expectedMappingRevision!==null)throw new InvalidArgumentException('Unexpected marketplace assignment');
        $state=$this->ready();if($state['authority']!=='mysql')throw new RuntimeException('Creators vault is not authoritative');
        if(!$this->pdo->beginTransaction())throw new RuntimeException('Creators mutation transaction unavailable');
        try{
            $this->lockAuthority($state);
            $q=$this->query('SELECT * FROM df_creators_vault_profiles WHERE profile_id=? FOR UPDATE',[$profile]);
            try{$oldRow=$q->fetch(PDO::FETCH_ASSOC);}finally{$q->closeCursor();}
            if(!$oldRow&&$expectedProfileRevision!==0)throw new RuntimeException('Stale Creators profile revision');
            if($oldRow&&(int)$oldRow['revision']!==$expectedProfileRevision)throw new RuntimeException('Stale Creators profile revision');
            $oldVersion=$oldRow?(string)$oldRow['credential_version']:$credentialVersion;
            $oldId=$oldRow?$this->decrypt($oldRow,$profile,'client_id',$oldVersion):null;
            $oldSecret=$oldRow?$this->decrypt($oldRow,$profile,'client_secret',$oldVersion):null;
            $nextId=$clientId===null?$oldId:($clientId===''?null:$clientId);
            $nextSecret=$clientSecret===null?$oldSecret:($clientSecret===''?null:$clientSecret);
            $changed=[];
            if(!$oldRow||$oldVersion!==$credentialVersion)$changed[]='credential_version';
            if($oldId!==$nextId)$changed[]='client_id';
            if($oldSecret!==$nextSecret)$changed[]='client_secret';
            if(!$oldRow){$this->query('INSERT INTO df_creators_vault_profiles(profile_id,credential_version,revision) VALUES (?,?,0)',[$profile,$credentialVersion])->closeCursor();$oldRow=['profile_id'=>$profile,'credential_version'=>$credentialVersion,'revision'=>0];}
            $profileRevision=$expectedProfileRevision;
            if($changed){
                $id=$this->encrypt($nextId,$profile,'client_id',$credentialVersion);$secret=$this->encrypt($nextSecret,$profile,'client_secret',$credentialVersion);$profileRevision++;
                $u=$this->query('UPDATE df_creators_vault_profiles SET credential_version=?,revision=?,client_id_cipher=?,client_id_nonce=?,client_id_tag=?,client_secret_cipher=?,client_secret_nonce=?,client_secret_tag=? WHERE profile_id=? AND revision=?',[$credentialVersion,$profileRevision,$id['cipher'],$id['nonce'],$id['tag'],$secret['cipher'],$secret['nonce'],$secret['tag'],$profile,$expectedProfileRevision]);
                if($u->rowCount()!==1)throw new RuntimeException('Creators profile CAS failed');$u->closeCursor();
                $this->query('INSERT INTO df_creators_vault_profile_revisions(profile_id,revision,credential_version,client_id_cipher,client_id_nonce,client_id_tag,client_secret_cipher,client_secret_nonce,client_secret_tag,actor_id) VALUES (?,?,?,?,?,?,?,?,?,?)',[$profile,$profileRevision,$credentialVersion,$id['cipher'],$id['nonce'],$id['tag'],$secret['cipher'],$secret['nonce'],$secret['tag'],$actorId])->closeCursor();
                $this->query('INSERT INTO df_creators_vault_audit(actor_id,action,profile_id,revision,changed_fields) VALUES (?,?,?,?,?)',[$actorId,'profile_saved',$profile,$profileRevision,implode(',',$changed)])->closeCursor();
            }
            $assignment=null;
            if($marketplace!==null){
                $q=$this->query('SELECT revision,profile_id FROM df_creators_marketplace_profiles WHERE marketplace_code=? FOR UPDATE',[$marketplace]);
                try{$oldMap=$q->fetch(PDO::FETCH_ASSOC);}finally{$q->closeCursor();}
                if(!$oldMap&&$expectedMappingRevision!==0)throw new RuntimeException('Stale marketplace mapping');
                if($oldMap&&(int)$oldMap['revision']!==$expectedMappingRevision)throw new RuntimeException('Stale marketplace mapping');
                $q=$this->query('SELECT profile_id FROM df_creators_vault_profiles WHERE profile_id=?',[$targetProfile]);
                try{$targetExists=$q->fetchColumn();}finally{$q->closeCursor();}
                if($targetExists===false)throw new RuntimeException('Creators target profile not initialized');
                if($oldMap&&$oldMap['profile_id']===$targetProfile){$assignment=['marketplace'=>$marketplace,'profile_id'=>$targetProfile,'revision'=>(int)$oldMap['revision']];}
                else{
                    $mapRevision=$expectedMappingRevision+1;
                    if($oldMap){$u=$this->query('UPDATE df_creators_marketplace_profiles SET profile_id=?,revision=?,updated_by=? WHERE marketplace_code=? AND revision=?',[$targetProfile,$mapRevision,$actorId,$marketplace,$expectedMappingRevision]);if($u->rowCount()!==1)throw new RuntimeException('Marketplace mapping CAS failed');$u->closeCursor();}
                    else $this->query('INSERT INTO df_creators_marketplace_profiles(marketplace_code,profile_id,revision,updated_by) VALUES (?,?,?,?)',[$marketplace,$targetProfile,$mapRevision,$actorId])->closeCursor();
                    $this->query('INSERT INTO df_creators_marketplace_revisions(marketplace_code,revision,profile_id,actor_id) VALUES (?,?,?,?)',[$marketplace,$mapRevision,$targetProfile,$actorId])->closeCursor();
                    $this->query('INSERT INTO df_creators_vault_audit(actor_id,action,profile_id,marketplace_code,revision,changed_fields) VALUES (?,?,?,?,?,?)',[$actorId,'marketplace_assigned',$targetProfile,$marketplace,$mapRevision,'profile_id'])->closeCursor();
                    $assignment=['marketplace'=>$marketplace,'profile_id'=>$targetProfile,'revision'=>$mapRevision];
                }
            }
            $q=$this->query('SELECT * FROM df_creators_vault_profiles WHERE profile_id=?',[$profile]);
            try{$saved=$q->fetch(PDO::FETCH_ASSOC);}finally{$q->closeCursor();}
            if(!$saved||(int)$saved['revision']!==$profileRevision||$this->decrypt($saved,$profile,'client_id',$credentialVersion)!==$nextId||$this->decrypt($saved,$profile,'client_secret',$credentialVersion)!==$nextSecret)throw new RuntimeException('Creators profile readback failed');
            $this->pdo->commit();
            return ['profile'=>$this->statusFromRow($saved,$profile),'marketplace'=>$assignment];
        }catch(Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }

    /**
     * Atomic first import from the private legacy creators.secrets.php array.
     * Requires all seven marketplace mappings; IT defaults to the legacy default profile.
     * Returns only counts and presence flags. Never returns imported credential values.
     */
    public function importInitialSet(array $profiles, array $marketplaceProfiles, int $actorId): array
    {
        $this->authorize('initial_import',$actorId);
        if (!isset($profiles['default']) || !is_array($profiles['default'])) {
            throw new InvalidArgumentException('Default Creators profile is required');
        }
        if (count($profiles)>count(self::PROFILES)) throw new InvalidArgumentException('Too many Creators profiles');
        $normalized=[];
        foreach ($profiles as $profile=>$values) {
            if (!is_string($profile)) throw new InvalidArgumentException('Invalid Creators profile key');
            self::profile($profile);
            if (!is_array($values) || array_diff(array_keys($values),['credential_version','client_id','client_secret'])) {
                throw new InvalidArgumentException('Unsupported Creators profile structure');
            }
            $version=$values['credential_version']??null;
            if (!is_string($version)) throw new InvalidArgumentException('Missing Creators credential version');
            self::version($version);
            $id=self::plaintext($values['client_id']??null,1024,'client_id');
            $secret=self::plaintext($values['client_secret']??null,4096,'client_secret');
            $normalized[$profile]=[
                'credential_version'=>$version,
                'client_id'=>$id===''?null:$id,
                'client_secret'=>$secret===''?null:$secret,
            ];
        }
        if (!isset($marketplaceProfiles['IT'])) $marketplaceProfiles['IT']='default';
        if (count($marketplaceProfiles)!==count(self::MARKETS)
            || array_diff(array_keys($marketplaceProfiles),self::MARKETS)) {
            throw new InvalidArgumentException('All supported marketplace mappings are required');
        }
        foreach (self::MARKETS as $market) {
            if (!isset($marketplaceProfiles[$market]) || !is_string($marketplaceProfiles[$market])) {
                throw new InvalidArgumentException('Incomplete Creators marketplace mapping');
            }
            self::profile($marketplaceProfiles[$market]);
            if (!isset($normalized[$marketplaceProfiles[$market]])) {
                throw new InvalidArgumentException('Marketplace references an uninitialized profile');
            }
        }

        $state=$this->ready();
        if ($state['authority']!=='file') throw new RuntimeException('Creators vault import requires file authority');
        if (!$this->pdo->beginTransaction()) throw new RuntimeException('Creators import transaction unavailable');
        try {
            $this->lockAuthority($state);
            foreach (['df_creators_vault_profiles','df_creators_vault_profile_revisions','df_creators_marketplace_profiles','df_creators_marketplace_revisions','df_creators_vault_audit'] as $table) {
                $q=$this->pdo->query('SELECT COUNT(*) FROM '.$table);
                try { $count=(int)$q->fetchColumn(); } finally { $q->closeCursor(); }
                if ($count!==0) throw new RuntimeException('Creators vault is not empty; import refused');
            }

            $statuses=[];
            foreach ($normalized as $profile=>$values) {
                $version=$values['credential_version'];
                $id=$this->encrypt($values['client_id'],$profile,'client_id',$version);
                $secret=$this->encrypt($values['client_secret'],$profile,'client_secret',$version);
                $this->query('INSERT INTO df_creators_vault_profiles(profile_id,credential_version,revision) VALUES (?,?,0)',[$profile,$version])->closeCursor();
                $u=$this->query('UPDATE df_creators_vault_profiles SET revision=1,client_id_cipher=?,client_id_nonce=?,client_id_tag=?,client_secret_cipher=?,client_secret_nonce=?,client_secret_tag=? WHERE profile_id=? AND revision=0',[$id['cipher'],$id['nonce'],$id['tag'],$secret['cipher'],$secret['nonce'],$secret['tag'],$profile]);
                if ($u->rowCount()!==1) throw new RuntimeException('Creators profile import CAS failed');
                $u->closeCursor();
                $this->query('INSERT INTO df_creators_vault_profile_revisions(profile_id,revision,credential_version,client_id_cipher,client_id_nonce,client_id_tag,client_secret_cipher,client_secret_nonce,client_secret_tag,actor_id) VALUES (?,?,?,?,?,?,?,?,?,?)',[$profile,1,$version,$id['cipher'],$id['nonce'],$id['tag'],$secret['cipher'],$secret['nonce'],$secret['tag'],$actorId])->closeCursor();
                $this->query('INSERT INTO df_creators_vault_audit(actor_id,action,profile_id,revision,changed_fields) VALUES (?,?,?,?,?)',[$actorId,'initial_import',$profile,1,'credential_version,client_id,client_secret'])->closeCursor();

                $q=$this->query('SELECT * FROM df_creators_vault_profiles WHERE profile_id=?',[$profile]);
                try { $saved=$q->fetch(PDO::FETCH_ASSOC); } finally { $q->closeCursor(); }
                if (!$saved || $this->decrypt($saved,$profile,'client_id',$version)!==$values['client_id']
                    || $this->decrypt($saved,$profile,'client_secret',$version)!==$values['client_secret']) {
                    throw new RuntimeException('Creators profile import readback failed');
                }
                $statuses[$profile]=$this->statusFromRow($saved,$profile);
            }

            foreach ($marketplaceProfiles as $market=>$profile) {
                $this->query('INSERT INTO df_creators_marketplace_profiles(marketplace_code,profile_id,revision,updated_by) VALUES (?,?,1,?)',[$market,$profile,$actorId])->closeCursor();
                $this->query('INSERT INTO df_creators_marketplace_revisions(marketplace_code,revision,profile_id,actor_id) VALUES (?,1,?,?)',[$market,$profile,$actorId])->closeCursor();
                $this->query('INSERT INTO df_creators_vault_audit(actor_id,action,profile_id,marketplace_code,revision,changed_fields) VALUES (?,?,?,?,?,?)',[$actorId,'initial_import',$profile,$market,1,'marketplace_profile'])->closeCursor();
            }
            $this->pdo->commit();
            return ['profiles_imported'=>count($statuses),'marketplaces_imported'=>count($marketplaceProfiles),'profiles'=>$statuses];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Explicit assignment only. A missing marketplace mapping is an error,
     * not a signal to fall back to a legacy PHP file or implicit profile.
     */
    public function assignMarketplace(string $marketplace, string $profile, int $expectedRevision, int $actorId): array
    {
        self::market($marketplace);
        self::profile($profile);
        if ($expectedRevision<0) throw new InvalidArgumentException('Invalid mapping revision');
        $this->authorize('marketplace_assign',$actorId);
        $state=$this->ready();
        if ($state['authority']!=='mysql') throw new RuntimeException('Creators vault is not authoritative');
        if (!$this->pdo->beginTransaction()) throw new RuntimeException('Creators mapping transaction unavailable');
        try {
            $this->lockAuthority($state);
            $q=$this->query('SELECT revision,profile_id FROM df_creators_marketplace_profiles WHERE marketplace_code=? FOR UPDATE',[$marketplace]);
            try { $old=$q->fetch(PDO::FETCH_ASSOC); } finally { $q->closeCursor(); }
            if (!$old && $expectedRevision!==0) throw new RuntimeException('Stale marketplace mapping');
            if ($old && (int)$old['revision']!==$expectedRevision) throw new RuntimeException('Stale marketplace mapping');

            $q=$this->query('SELECT profile_id FROM df_creators_vault_profiles WHERE profile_id=?',[$profile]);
            try { $exists=$q->fetchColumn(); } finally { $q->closeCursor(); }
            if ($exists===false) throw new RuntimeException('Creators profile not initialized');

            if ($old && $old['profile_id']===$profile) {
                $this->pdo->commit();
                return ['marketplace'=>$marketplace,'profile_id'=>$profile,'revision'=>(int)$old['revision']];
            }

            $next=$expectedRevision+1;
            if ($old) {
                $u=$this->query('UPDATE df_creators_marketplace_profiles SET profile_id=?,revision=?,updated_by=? WHERE marketplace_code=? AND revision=?',[$profile,$next,$actorId,$marketplace,$expectedRevision]);
                if ($u->rowCount()!==1) throw new RuntimeException('Marketplace mapping CAS failed');
                $u->closeCursor();
            } else {
                $this->query('INSERT INTO df_creators_marketplace_profiles(marketplace_code,profile_id,revision,updated_by) VALUES (?,?,?,?)',[$marketplace,$profile,$next,$actorId])->closeCursor();
            }
            $this->query('INSERT INTO df_creators_marketplace_revisions(marketplace_code,revision,profile_id,actor_id) VALUES (?,?,?,?)',[$marketplace,$next,$profile,$actorId])->closeCursor();
            $this->query('INSERT INTO df_creators_vault_audit(actor_id,action,profile_id,marketplace_code,revision,changed_fields) VALUES (?,?,?,?,?,?)',[$actorId,'marketplace_assigned',$profile,$marketplace,$next,'profile_id'])->closeCursor();
            $this->pdo->commit();
            return ['marketplace'=>$marketplace,'profile_id'=>$profile,'revision'=>$next];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Server-side OAuth consumer only. Never pass this result to Admin JSON,
     * HTML, client-side code, telemetry or logs.
     */
    public function resolveForMarketplace(string $marketplace): ?array
    {
        self::market($marketplace);
        $this->ready();
        $assignments=$this->marketplaceAssignments();
        if(!isset($assignments[$marketplace]))throw new RuntimeException('Creators marketplace mapping not initialized');
        $profile=$assignments[$marketplace]['profile_id'];
        $resolved=$this->resolveProfile($profile);
        return $resolved===null?null:['marketplace'=>$marketplace]+$resolved;
    }
}
