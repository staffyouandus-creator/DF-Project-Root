<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/services/PortalOperationalConfigShadow.php';
require_once dirname(__DIR__,2).'/services/SettingsRepository.php';
/** Read-only preparation for R17 settings migration. Never creates tables,
 * copies settings, acquires writer locks, or changes R16 authority. */
final class DF_AdminSettingsMigration {
    private const TABLES=[
        'df_settings_schema_version'=>['migration_key'=>['varbinary(48)','NO'],'schema_version'=>['int unsigned','NO'],'applied_at'=>['timestamp','NO']],
        'df_settings_scope'=>['domain'=>['varbinary(32)','NO'],'revision'=>['bigint unsigned','NO'],'payload_sha256'=>['binary(32)','YES']],
        'df_settings'=>['domain'=>['varbinary(32)','NO'],'setting_key'=>['varbinary(96)','NO'],'value_type'=>["enum('bool','int','float','string')",'NO'],'value_json'=>['varbinary(128)','NO']],
        'df_settings_revisions'=>['domain'=>['varbinary(32)','NO'],'revision'=>['bigint unsigned','NO'],'actor_id'=>['bigint unsigned','NO'],'payload'=>['varbinary(16384)','NO'],'payload_sha256'=>['binary(32)','NO'],'created_at'=>['timestamp','NO']],
    ];
    private const PK=['df_settings_schema_version'=>['migration_key'],'df_settings_scope'=>['domain'],'df_settings'=>['domain','setting_key'],'df_settings_revisions'=>['domain','revision']];
    private static function rows(PDO $pdo,string $sql):array {
        $q=$pdo->query($sql);if($q===false)throw new RuntimeException('Settings metadata unavailable');
        try{return $q->fetchAll(PDO::FETCH_ASSOC);}finally{$q->closeCursor();}
    }
    private static function schema(PDO $pdo):string {
        if($pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'||$pdo->inTransaction())throw new LogicException('Invalid settings preview connection');
        $db=self::rows($pdo,'SELECT DATABASE() AS db')[0]['db']??null;
        if($db!=='my_dealfinder'&&!($db==='df_r17_ci'&&PHP_SAPI==='cli'&&getenv('DF_R17_DISPOSABLE_MYSQL')==='YES'))throw new LogicException('Invalid settings preview database');
        $filter="TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('df_settings_scope','df_settings','df_settings_revisions','df_settings_schema_version')";
        $tables=self::rows($pdo,'SELECT TABLE_NAME,ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE '.$filter);
        if(!$tables)return 'missing';
        if(count($tables)!==count(self::TABLES))return 'partial';
        foreach($tables as $t)if(!isset(self::TABLES[$t['TABLE_NAME']])||$t['ENGINE']!=='InnoDB'||$t['TABLE_TYPE']!=='BASE TABLE')return 'incompatible';
        $actual=[];foreach(self::rows($pdo,'SELECT TABLE_NAME,COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE FROM information_schema.COLUMNS WHERE '.$filter) as $r)$actual[$r['TABLE_NAME']][$r['COLUMN_NAME']]=[strtolower($r['COLUMN_TYPE']),$r['IS_NULLABLE']];
        foreach(self::TABLES as $t=>$expected){$columns=$actual[$t]??[];ksort($columns);ksort($expected);if($columns!==$expected)return 'incompatible';}
        $pk=[];foreach(self::rows($pdo,'SELECT TABLE_NAME,COLUMN_NAME,SUB_PART,NON_UNIQUE FROM information_schema.STATISTICS WHERE '.$filter." AND INDEX_NAME='PRIMARY' ORDER BY TABLE_NAME,SEQ_IN_INDEX") as $r){if($r['SUB_PART']!==null||(int)$r['NON_UNIQUE']!==0)return 'incompatible';$pk[$r['TABLE_NAME']][]=$r['COLUMN_NAME'];}
        foreach(self::PK as $t=>$cols)if(($pk[$t]??null)!==$cols)return 'incompatible';
        $fks=[];foreach(self::rows($pdo,'SELECT TABLE_NAME,COLUMN_NAME,REFERENCED_TABLE_SCHEMA,REFERENCED_TABLE_NAME,REFERENCED_COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE '.$filter.' AND REFERENCED_TABLE_NAME IS NOT NULL') as $r){if($r['REFERENCED_TABLE_SCHEMA']!==$db)return 'incompatible';$fks[$r['TABLE_NAME']][]=[$r['COLUMN_NAME'],$r['REFERENCED_TABLE_NAME'],$r['REFERENCED_COLUMN_NAME']];}
        $fk=[['domain','df_settings_scope','domain']];if(($fks['df_settings']??[])!==$fk||($fks['df_settings_revisions']??[])!==$fk||isset($fks['df_settings_scope'])||isset($fks['df_settings_schema_version']))return 'incompatible';
        $ledger=self::rows($pdo,'SELECT migration_key,schema_version FROM df_settings_schema_version ORDER BY migration_key LIMIT 2');
        if(!$ledger)return 'partial';
        if(count($ledger)!==1)return 'incompatible';
        require_once dirname(__DIR__,2).'/services/SettingsRuntime.php';
        try{DF_SettingsRuntime::mode($pdo);}catch(Throwable $e){return 'incompatible';}
        $domains=array_column(self::rows($pdo,'SELECT domain FROM df_settings_scope ORDER BY domain LIMIT 4'),'domain');
        if($domains!==['forward','offers','provider'])return 'partial';
        return 'ready';
    }
    private static function leaves(array $v,int $depth=0):int {
        if($depth>16)throw new InvalidArgumentException('Settings nesting limit');$n=0;
        foreach($v as $item){$n+=is_array($item)?self::leaves($item,$depth+1):1;if($n>10000)throw new InvalidArgumentException('Settings size limit');}return $n;
    }
    /** Caller already verified Admin role, MFA, permission and epoch.
     * Only status/counts leave this method. The repo receives a permanently denied write callback. */
    public static function report(PDO $pdo,Closure $readSource,array $domains=['offers','provider']):array {
        try{$schema=self::schema($pdo);}catch(Throwable $e){$schema='unavailable';}
        $out=['schema'=>$schema,'domains'=>[],'authority'=>'unavailable'];$repo=null;
        if($schema==='ready')try{$out['authority']=DF_SettingsRuntime::mode($pdo);$repo=new DF_SettingsRepository($pdo,static fn()=>false);}catch(Throwable $e){$out['schema']='unavailable';}
        foreach(['offers'=>8,'provider'=>19,'forward'=>7] as $domain=>$total){
            if(!in_array($domain,$domains,true))continue;
            $row=['capacity'=>$total,'source'=>'invalid','explicit'=>null,'residual'=>null,'sql'=>'not_checked','revision'=>null];
            try{
                $before=$readSource($domain);if(!is_array($before))throw new InvalidArgumentException();
                $parts=DF_SettingsRepository::splitLocal($domain,$before);$count=count(DF_SettingsRepository::scalarRows($parts['values']));$policyRows=count($parts['values'])-$count;$residual=self::leaves($parts['residual']);
                $row['source']='valid';$row['policy_rows']=$policyRows;$row['explicit']=$count;$row['residual']=$residual;
                if($repo!==null){
                    try{$stored=$repo->read($domain);$row['revision']=$stored['revision'];$row['sql']=$stored['revision']===0?'uninitialized':($stored['values']===$parts['values']?'identical':'different');}catch(Throwable $e){$row['sql']='unavailable';}
                }
                // No misleading comparison when a concurrent legacy edit has occurred.
                if($readSource($domain)!==$before){$row['source']='changed';$row['explicit']=null;$row['residual']=null;$row['sql']='not_checked';$row['revision']=null;}
            }catch(Throwable $e){$row=['capacity'=>$total,'source'=>'invalid','explicit'=>null,'residual'=>null,'sql'=>'not_checked','revision'=>null];}
            $out['domains'][$domain]=$row;
        }
        return $out;
    }
}
