<?php
declare(strict_types=1);
require_once __DIR__.'/AdminSettingsMigration.php';
/** Explicit Admin-only schema creation and candidate import. No runtime authority selector. */
final class DF_AdminSettingsSeed {
    private const DOMAINS=['offers','provider'];
    private const DDL=[
        'CREATE TABLE df_settings_scope (domain VARBINARY(32) NOT NULL PRIMARY KEY,revision BIGINT UNSIGNED NOT NULL DEFAULT 0,payload_sha256 BINARY(32) NULL) ENGINE=InnoDB',
        "CREATE TABLE df_settings (domain VARBINARY(32) NOT NULL,setting_key VARBINARY(96) NOT NULL,value_type ENUM('bool','int','float','string') NOT NULL,value_json VARBINARY(128) NOT NULL,PRIMARY KEY(domain,setting_key),FOREIGN KEY(domain) REFERENCES df_settings_scope(domain)) ENGINE=InnoDB",
        'CREATE TABLE df_settings_revisions (domain VARBINARY(32) NOT NULL,revision BIGINT UNSIGNED NOT NULL,actor_id BIGINT UNSIGNED NOT NULL,payload VARBINARY(4096) NOT NULL,payload_sha256 BINARY(32) NOT NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(domain,revision),FOREIGN KEY(domain) REFERENCES df_settings_scope(domain)) ENGINE=InnoDB',
    ];
    private static function lockOwned(PDO $pdo):bool {
        $db=$pdo->query('SELECT DATABASE()')->fetchColumn();
        if($db==='df_r17_ci'&&PHP_SAPI==='cli'&&getenv('DF_R17_DISPOSABLE_MYSQL')==='YES')return true;
        if($db!=='my_dealfinder'||PHP_SAPI==='cli')return false;
        $q=$pdo->prepare('SELECT IS_USED_LOCK(?) = CONNECTION_ID()');$q->execute(['df_admin_test_'.substr(hash('sha256',$db),0,40)]);$v=$q->fetchColumn();$q->closeCursor();return (int)$v===1;
    }
    private static function safeSchema(PDO $pdo):bool {
        if(DF_AdminSettingsMigration::schema($pdo)!=='ready')return false;
        // Never allow writes to candidate tables with unexpected triggers or dependent tables.
        $filter="('df_settings_scope','df_settings','df_settings_revisions')";
        if((int)$pdo->query('SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND EVENT_OBJECT_TABLE IN '.$filter)->fetchColumn()!==0)return false;
        $q=$pdo->query('SELECT TABLE_SCHEMA,TABLE_NAME,COLUMN_NAME,REFERENCED_TABLE_NAME,REFERENCED_COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE REFERENCED_TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME IN '.$filter.' ORDER BY TABLE_NAME,COLUMN_NAME');
        $rows=$q->fetchAll(PDO::FETCH_ASSOC);$q->closeCursor();$db=$pdo->query('SELECT DATABASE()')->fetchColumn();
        return $rows===[['TABLE_SCHEMA'=>$db,'TABLE_NAME'=>'df_settings','COLUMN_NAME'=>'domain','REFERENCED_TABLE_NAME'=>'df_settings_scope','REFERENCED_COLUMN_NAME'=>'domain'],['TABLE_SCHEMA'=>$db,'TABLE_NAME'=>'df_settings_revisions','COLUMN_NAME'=>'domain','REFERENCED_TABLE_NAME'=>'df_settings_scope','REFERENCED_COLUMN_NAME'=>'domain']];
    }
    /** Return a redacted report and HMAC bound to exact source and current SQL revisions. */
    private static function capture(PDO $pdo,Closure $source,string $hex,int $actor):array {
        if($actor<=0||!preg_match('/^[a-f0-9]{64}$/D',$hex))throw new InvalidArgumentException('Invalid seed context');
        $copies=[];$report=DF_AdminSettingsMigration::report($pdo,static function($d)use($source,&$copies){$v=$source($d);if(!array_key_exists($d,$copies))$copies[$d]=$v;return $v;});
        $action=null;$values=[];$revisions=[];
        foreach(self::DOMAINS as $d){
            $row=$report['domains'][$d];if($row['source']!=='valid'||!is_array($copies[$d]??null))return [$report,null,[],[],[]];
            $values[$d]=DF_SettingsRepository::splitLocal($d,$copies[$d])['values'];
            $revisions[$d]=$row['revision'];
        }
        if($report['schema']==='missing')$action='prepare';
        elseif($report['schema']==='ready'&&self::safeSchema($pdo)){
            $domains=array_column($pdo->query('SELECT domain FROM df_settings_scope ORDER BY domain LIMIT 3')->fetchAll(PDO::FETCH_ASSOC),'domain');
            if($domains===self::DOMAINS&&is_int($revisions['offers'])&&is_int($revisions['provider'])&&in_array($report['domains']['offers']['sql'],['uninitialized','identical','different'],true)&&in_array($report['domains']['provider']['sql'],['uninitialized','identical','different'],true))$action='import';
            elseif($domains===[]&&(int)$pdo->query('SELECT COUNT(*) FROM df_settings')->fetchColumn()===0&&(int)$pdo->query('SELECT COUNT(*) FROM df_settings_revisions')->fetchColumn()===0)$action='initialize';
        }
        if($action===null)return [$report,null,[],[],[]];
        // Ticket is not a digest of a secret by itself: keyed with server-only, domain-separated key.
        $ticket=hash_hmac('sha256',serialize([$actor,$action,$copies,$report]),hash_hkdf('sha256',hex2bin($hex),32,'DealFinder R17 candidate import v1'));
        return [$report,['action'=>$action,'ticket'=>$ticket],$copies,$values,$revisions];
    }
    public static function preview(PDO $pdo,Closure $source,string $hex,int $actor):array {
        try{[$report,$control]=self::capture($pdo,$source,$hex,$actor);return $report+['control'=>$control];}catch(Throwable $e){return ['schema'=>'unavailable','domains'=>[],'control'=>null];}
    }
    /** Requires controller's CSRF, password, MFA, permission, epoch, explicit confirmation and shared Admin lock. */
    public static function execute(PDO $pdo,Closure $source,string $hex,int $actor,string $action,string $ticket):string {
        if(!self::lockOwned($pdo)||$pdo->inTransaction()||!preg_match('/^[a-f0-9]{64}$/D',$ticket))throw new LogicException('Candidate action not authorized');
        [$report,$control,$copies,$values,$revisions]=self::capture($pdo,$source,$hex,$actor);
        if(!$control||$control['action']!==$action||!hash_equals($control['ticket'],$ticket))return 'stale';
        $unchanged=static function()use($source,$copies):bool{foreach(self::DOMAINS as $d)if($source($d)!==$copies[$d])return false;return true;};
        if(!$unchanged())return 'stale';
        if($action==='prepare'||$action==='initialize'){
            // MySQL DDL commits implicitly: if any step fails, keep all tables and report partial; no DROP/repair.
            if($action==='prepare')foreach(self::DDL as $sql)$pdo->exec($sql);
            if(!self::safeSchema($pdo))return 'blocked';
            if(!$pdo->beginTransaction())throw new RuntimeException('Settings initialization unavailable');
            try{
                if($pdo->query('SELECT domain FROM df_settings_scope FOR UPDATE')->fetchAll()!==[]||!$unchanged())throw new RuntimeException('Candidate schema or source changed');
                $pdo->exec("INSERT INTO df_settings_scope(domain) VALUES ('offers'),('provider')");
                if(!$pdo->commit())throw new RuntimeException('Initialization unconfirmed');
            }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
            return 'prepared';
        }
        if($action!=='import'||!self::safeSchema($pdo))return 'blocked';
        $repo=new DF_SettingsRepository($pdo,static fn($domain,$id)=>$id===$actor&&in_array($domain,self::DOMAINS,true));
        $next=$repo->stagePair($revisions,$values,$actor,$unchanged);
        foreach(self::DOMAINS as $d)if($next[$d]['values']!==$values[$d])return 'unconfirmed';
        return $unchanged()?'imported':'unconfirmed';
    }
}
