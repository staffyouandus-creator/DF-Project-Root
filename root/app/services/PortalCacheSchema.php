<?php
declare(strict_types=1);
/** Read-only diagnostics. Never creates, alters, or drops a table at runtime. */
final class DF_PortalCacheSchema {
    public const TABLE='df_cache_snapshots';
    public static function inspect(PDO $pdo): array {
        $result=['state'=>'unavailable','table'=>self::TABLE,'rows'=>null,'bytes'=>null];
        try {
            $engine=$pdo->query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='df_cache_snapshots' AND TABLE_TYPE='BASE TABLE'")->fetchColumn();
            if($engine===false){$result['state']='missing';return $result;}
            if(strcasecmp((string)$engine,'InnoDB')!==0){$result['state']='incompatible';return $result;}
            $cols=$pdo->query("SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='df_cache_snapshots'")->fetchAll(PDO::FETCH_ASSOC);
            $expected=['cache_key'=>'varbinary(255)','kind'=>'varchar(16)','market'=>'char(2)','fetched_at'=>'bigint unsigned','expires_at'=>'bigint unsigned','payload'=>'mediumblob','payload_sha256'=>'binary(32)'];
            $actual=[];foreach($cols as $c)if($c['IS_NULLABLE']==='NO')$actual[$c['COLUMN_NAME']]=strtolower($c['COLUMN_TYPE']);
            ksort($expected);ksort($actual);if(count($cols)!==count($expected)||$actual!==$expected){$result['state']='incompatible';return $result;}
            $idx=$pdo->query("SELECT INDEX_NAME,NON_UNIQUE,SEQ_IN_INDEX,COLUMN_NAME,SUB_PART FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='df_cache_snapshots' ORDER BY INDEX_NAME,SEQ_IN_INDEX")->fetchAll(PDO::FETCH_ASSOC);
            $keys=[];foreach($idx as $i){if($i['SUB_PART']!==null)continue;$keys[$i['INDEX_NAME']][]=[(int)$i['NON_UNIQUE'],$i['COLUMN_NAME']];}
            if(($keys['PRIMARY']??null)!==[[0,'cache_key']]||($keys['idx_df_cache_expiry']??null)!==[[1,'expires_at'],[1,'cache_key']]){$result['state']='incompatible';return $result;}
            $r=$pdo->query('SELECT COUNT(*) AS n,COALESCE(SUM(OCTET_LENGTH(payload)),0) AS bytes FROM df_cache_snapshots')->fetch(PDO::FETCH_ASSOC);
            if(!is_array($r))return $result;
            $result['state']='ready';$result['rows']=(int)$r['n'];$result['bytes']=(int)$r['bytes'];return $result;
        }catch(Throwable $e){return $result;}
    }
}
