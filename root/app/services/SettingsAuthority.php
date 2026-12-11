<?php
declare(strict_types=1);
require_once __DIR__.'/SettingsRuntime.php';
require_once __DIR__.'/SettingsDomainService.php';
require_once dirname(__DIR__).'/modules/admin/AdminSettingsProvision.php';
require_once dirname(__DIR__).'/modules/admin/AdminStore.php';
require_once dirname(__DIR__).'/modules/admin/AdminOperationalConfig.php';
/** Protected logical migration v2 -> v3. No DDL, no commercial R16 writes.
 * The ledger update and Admin audit commit in the same InnoDB transaction.
 * The caller enforces MFA, CSRF, password reconfirmation and maintenance window. */
final class DF_SettingsAuthority {
    private DF_SettingsRepository $repo;
    private DF_SettingsDomainService $service;
    private string $key;
    public function __construct(private PDO $pdo,private Closure $authorize,string $hex){
        if(!preg_match('/^[a-f0-9]{64}$/D',$hex))throw new InvalidArgumentException('Invalid authority key');
        $this->key=hash_hkdf('sha256',hex2bin($hex),32,'DealFinder R17 R6 authority approval');
        $this->repo=new DF_SettingsRepository($pdo,static fn()=>false);
        $this->service=new DF_SettingsDomainService($this->repo);
    }
    private function assertAuthorized(int $actor):void {
        if($actor<1||($this->authorize)($actor)!==true)throw new LogicException('Settings transition not authorized');
    }
    private function query(string $sql,array $args=[]):PDOStatement {
        $q=$this->pdo->prepare($sql);if(!$q->execute($args))throw new RuntimeException('Settings authority query failed');return $q;
    }
    private function scopeRows(bool $lock=false):array {
        $q=$this->query('SELECT domain,revision,HEX(payload_sha256) AS digest FROM df_settings_scope ORDER BY domain LIMIT 4'.($lock?' FOR UPDATE':''));
        try{$rows=$q->fetchAll(PDO::FETCH_ASSOC);}finally{$q->closeCursor();}
        if(array_column($rows,'domain')!==['forward','offers','provider'])throw new RuntimeException('Settings scopes incomplete');
        foreach($rows as $r)if((int)$r['revision']<1||!is_string($r['digest'])||!preg_match('/^[A-F0-9]{64}$/D',$r['digest']))throw new RuntimeException('Settings scope not initialized');
        return $rows;
    }
    private function checkAudit():void {
        $q=$this->query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='df_users_audit_log' AND TABLE_TYPE='BASE TABLE'");
        try{if($q->fetchColumn()!=='InnoDB')throw new RuntimeException('Transactional audit unavailable');}finally{$q->closeCursor();}
    }
    private function plan(int $actor,Closure $read):array {
        $this->assertAuthorized($actor);DF_AdminSettingsProvision::assertSafe($this->pdo);$this->checkAudit();
        if(DF_SettingsRuntime::cmsActive($this->pdo))throw new RuntimeException('Deactivate CMS settings first');
        $report=DF_AdminSettingsMigration::report($this->pdo,$read,DF_SettingsRuntime::DOMAINS);
        if(($report['schema']??null)!=='ready')throw new RuntimeException('Settings schema not ready');
        $mode=DF_SettingsRuntime::mode($this->pdo);
        $op=$mode==='legacy'?'activate':'deactivate';$scopes=$this->scopeRows();$legacy=[];$sql=[];$current=[];
        foreach(DF_SettingsRuntime::DOMAINS as $d){
            $row=$report['domains'][$d]??[];
            if(($row['source']??null)!=='valid'||($mode==='legacy'&&($row['sql']??null)!=='identical'))throw new RuntimeException('Settings parity not confirmed');
            $legacy[$d]=$read($d);if(!is_array($legacy[$d]))throw new RuntimeException('Settings source invalid');
            $s=$this->service->snapshot($d,$legacy[$d]);$sql[$d]=['revision'=>$s['revision'],'values'=>$s['values']];$current[$d]=$s['local'];
            $parts=DF_SettingsRepository::splitLocal($d,$legacy[$d]);
            if($mode==='legacy'&&$parts['values']!==$s['values'])throw new RuntimeException('Settings import differs');
            DF_AdminOperationalConfig::change($d,$current[$d],[]);
            if($read($d)!==$legacy[$d])throw new RuntimeException('Settings source changed');
        }
        if($this->scopeRows()!==$scopes||DF_SettingsRuntime::mode($this->pdo)!==$mode)throw new RuntimeException('Settings authority changed');
        $body=DF_SettingsDomainService::canonical([$actor,$op,$legacy,$sql,$scopes]);
        $token=hash_hmac('sha256',json_encode($body,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES|JSON_PRESERVE_ZERO_FRACTION),$this->key);
        return ['operation'=>$op,'token'=>$token,'mode'=>$mode,'legacy'=>$legacy,'sql'=>$sql,'current'=>$current,'scopes'=>$scopes];
    }
    public function preview(int $actor,Closure $read):array {
        return (new DF_AdminStore($this->pdo))->locked(function()use($actor,$read){
            $p=$this->plan($actor,$read);return ['operation'=>$p['operation'],'token'=>$p['token']];
        });
    }
    public function transition(string $operation,int $actor,string $token,Closure $read,Closure $stage):void {
        (new DF_AdminStore($this->pdo))->locked(function()use($operation,$actor,$token,$read,$stage){
            $p=$this->plan($actor,$read);
            if($p['operation']!==$operation||!hash_equals($p['token'],$token))throw new RuntimeException('Settings authority approval stale');
            if($operation==='deactivate'){
                // The old files are not the rollback target: stage the newest SQL state.
                // Partial staging on failure is safe because the SQL ledger stays authoritative.
                foreach(DF_SettingsRuntime::DOMAINS as $d)$stage($d,$p['current'][$d]);
                foreach(DF_SettingsRuntime::DOMAINS as $d)if(DF_SettingsDomainService::canonical($read($d))!==DF_SettingsDomainService::canonical($p['current'][$d]))throw new RuntimeException('Settings rollback not verified');
            }else foreach(DF_SettingsRuntime::DOMAINS as $d)if($read($d)!==$p['legacy'][$d])throw new RuntimeException('Settings source changed');
            foreach(DF_SettingsRuntime::DOMAINS as $d)if($this->repo->read($d)!==$p['sql'][$d])throw new RuntimeException('Settings SQL changed');
            $this->assertAuthorized($actor);
            if(!$this->pdo->beginTransaction())throw new RuntimeException('Settings transition unavailable');
            try{
                $q=$this->query('SELECT migration_key,schema_version FROM df_settings_schema_version ORDER BY migration_key LIMIT 2 FOR UPDATE');
                $rows=$q->fetchAll(PDO::FETCH_ASSOC);$q->closeCursor();
                $from=$p['mode']==='legacy'?DF_SettingsRuntime::LEGACY_KEY:DF_SettingsRuntime::MYSQL_KEY;
                $to=$p['mode']==='legacy'?DF_SettingsRuntime::MYSQL_KEY:DF_SettingsRuntime::LEGACY_KEY;
                $v=$p['mode']==='legacy'?2:3;$next=$v===2?3:2;
                if(count($rows)!==1||$rows[0]['migration_key']!==$from||(int)$rows[0]['schema_version']!==$v||$this->scopeRows(true)!==$p['scopes'])throw new RuntimeException('Settings authority changed');
                // Validate source one last time under the same cooperative writer lock.
                foreach(DF_SettingsRuntime::DOMAINS as $d){$expected=$operation==='activate'?$p['legacy'][$d]:$p['current'][$d];if(DF_SettingsDomainService::canonical($read($d))!==DF_SettingsDomainService::canonical($expected))throw new RuntimeException('Settings source changed');}
                $q=$this->query('UPDATE df_settings_schema_version SET migration_key=?,schema_version=?,applied_at=CURRENT_TIMESTAMP WHERE migration_key=? AND schema_version=?',[$to,$next,$from,$v]);
                if($q->rowCount()!==1)throw new RuntimeException('Settings authority CAS failed');$q->closeCursor();
                $revs=[];foreach($p['sql'] as $d=>$row)$revs[$d]=$row['revision'];
                $q=$this->query('INSERT INTO df_users_audit_log (user_id,event_at,event_type,details_json) VALUES (?,?,?,?)',[$actor,time(),'settings.authority.'.$operation,json_encode(['revisions'=>$revs],JSON_THROW_ON_ERROR)]);
                if($q->rowCount()!==1)throw new RuntimeException('Settings authority audit failed');$q->closeCursor();
                if(!$this->pdo->commit())throw new RuntimeException('Settings authority commit unconfirmed');
            }catch(Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
        });
    }
}
