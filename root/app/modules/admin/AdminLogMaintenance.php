<?php
declare(strict_types=1);
require_once __DIR__.'/AdminAccounts.php';
/** Explicit maintenance of allowlisted logs only. No authentication state or budget files. */
final class DF_AdminLogMaintenance {
    public static function period(mixed $value): int {
        if(!is_string($value)||!in_array($value,['30','90','all'],true))throw new InvalidArgumentException('Periodo non valido');
        return $value==='all'?0:(int)$value;
    }
    public static function allowed(array $m,array $proof,array $config,int $now,string $scope): bool {
        return in_array($scope,['security','newsletter','api-cache','api-catalog'],true)&&($m['role']??null)==='administrator'
            &&DF_AdminAccounts::canManage($m,$proof,$config,$now)
            &&($scope!=='newsletter'||($config['operational_newsletter']??false)===true)
            &&(!in_array($scope,['api-cache','api-catalog'],true)||($config['operational_api_read']??false)===true);
    }
    private static function q(PDO $pdo,string $sql,array $args=[]): PDOStatement {
        $q=$pdo->prepare($sql);if(!$q||!$q->execute($args))throw new RuntimeException('Registro non disponibile');return $q;
    }
    private static function engines(PDO $pdo,array $tables): void {
        $rows=self::q($pdo,'SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('.implode(',',array_fill(0,count($tables),'?')).')',$tables)->fetchAll(PDO::FETCH_KEY_PAIR);
        foreach($tables as $table)if(strcasecmp((string)($rows[$table]??''),'InnoDB')!==0)throw new RuntimeException('Schema non transazionale');
    }
    public static function marker(PDO $pdo,int $id,string $event,int $count,int $now): void {
        if($id<1||!in_array($event,['audit.purge.security','audit.purge.newsletter','audit.purge.api.start','audit.purge.api.finish','audit.purge.catalog.view_reset'],true)||$count<0)throw new InvalidArgumentException();
        if(self::q($pdo,'INSERT INTO df_users_audit_log (user_id,event_at,event_type,details_json) VALUES (?,?,?,?)',[$id,$now,$event,json_encode(['affected'=>$count])])->rowCount()!==1)throw new RuntimeException('Audit non disponibile');
    }
    /** Same connection and InnoDB transaction for deletion and audit marker. */
    public static function purgeDatabase(PDO $pdo,string $scope,int $id,int $days,int $now): int {
        if($id<1||!in_array($days,[0,30,90],true)||!in_array($scope,['security','newsletter'],true))throw new InvalidArgumentException();
        self::engines($pdo,$scope==='security'?['df_users_audit_log']:['df_users_audit_log','df_newsletter_audit']);
        $cutoff=$now-$days*86400;
        if(!$pdo->beginTransaction())throw new RuntimeException('Transazione non disponibile');
        try {
            if($scope==='security')$q=self::q($pdo,"DELETE FROM df_users_audit_log WHERE user_id=? AND event_at<=? AND event_type NOT LIKE 'audit.purge.%'",[$id,$cutoff]);
            else $q=self::q($pdo,'DELETE FROM df_newsletter_audit WHERE event_at<=?', [gmdate('Y-m-d H:i:s',$cutoff)]);
            $count=$q->rowCount();self::marker($pdo,$id,'audit.purge.'.$scope,$count,$now);
            if(!$pdo->commit())throw new RuntimeException('Transazione non disponibile');return $count;
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    }
    public static function sameDatabase(PDO $a,PDO $b): bool {
        $sql="SELECT CONCAT(@@hostname,':',@@port,'/',DATABASE())";
        $x=$a->query($sql)->fetchColumn();$y=$b->query($sql)->fetchColumn();return is_string($x)&&$x!==''&&is_string($y)&&hash_equals($x,$y);
    }
    /** Only dated Creators diagnostic files; never unlink an active writer's inode. */
    public static function purgeDiagnostics(string $dir,int $days,int $now): int {
        if(!in_array($days,[0,30,90],true)||!is_dir($dir)||is_link($dir))throw new InvalidArgumentException('Directory non disponibile');
        $cutoff=gmdate('Y-m-d',$now-$days*86400);$count=0;
        foreach(glob($dir.'/creators-*.jsonl')?:[] as $path){
            if(!preg_match('/^creators-(\d{4}-\d{2}-\d{2})\.jsonl$/D',basename($path),$m)||$m[1]>$cutoff||is_link($path)||!is_file($path))continue;
            $fp=@fopen($path,'r+b');if(!$fp)throw new RuntimeException('File non disponibile');
            try{if(!flock($fp,LOCK_EX|LOCK_NB))throw new RuntimeException('Registro occupato');$stat=fstat($fp);$ls=lstat($path);if(!$stat||!$ls||($ls['mode']&0170000)!==0100000||$stat['ino']!==$ls['ino']||$stat['dev']!==$ls['dev'])throw new RuntimeException('File non valido');if($stat['size']>0){if(!ftruncate($fp,0)||!fflush($fp))throw new RuntimeException('Pulizia non riuscita');$count++;}}finally{fclose($fp);}
        }return $count;
    }
    /** Display-only cut-off. Never erase records used by recovery and seasonal rotation. */
    public static function catalogView(array $rows,int $since): array {
        if($since<=0)return $rows;
        $out=[];
        foreach($rows as $row){
            $gate=$row['gate']??[];
            if((int)($row['at']??0)>$since){if((int)($gate['at']??0)<=$since)unset($row['gate']);$out[]=$row;}
            elseif((int)($gate['at']??0)>$since)$out[]=array_intersect_key($row,array_flip(['schema','kind','slug','market']))+['gate'=>$gate];
        }
        return $out;
    }
}
