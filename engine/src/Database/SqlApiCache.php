<?php
declare(strict_types=1);
/** Candidate API cache. This is not the commercial snapshot repository.
 * Explicitly excludes authentication tokens. Caller must fence legacy writers
 * and import original expiry/stored timestamps before selecting SQL authority.
 */
final class DF_SqlApiCache {
    private const NAMESPACES=['creators-search','creators-items','creators-browse-nodes','creators-search-hold','creators-search-empty','autocomplete','ecb-eur-rates'];
    private const MAX=4194304;
    public function __construct(private PDO $pdo,private Closure $admit){
        if($pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'||(int)$pdo->getAttribute(PDO::ATTR_ERRMODE)!==PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(PDO::ATTR_PERSISTENT)||$pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES)||!$pdo->getAttribute(PDO::ATTR_AUTOCOMMIT)||$pdo->inTransaction())throw new LogicException('Dedicated MySQL cache connection required');
    }
    private function query(string $sql,array $args=[]):PDOStatement{
        $q=$this->pdo->prepare($sql);if(!$q||!$q->execute($args))throw new RuntimeException('API cache query unavailable');return $q;
    }
    private function one(string $sql,array $args):array|false{
        $q=$this->query($sql,$args);try{return $q->fetch(PDO::FETCH_ASSOC);}finally{$q->closeCursor();}
    }
    private static function identity(string $namespace,string $key):array{
        if(!in_array($namespace,self::NAMESPACES,true)||strlen($key)>65536)throw new InvalidArgumentException('Unsupported API cache identity');
        return [$namespace,hash('sha256',$key,true)];
    }
    private function admitted():void{
        if($this->pdo->inTransaction()||($this->admit)()!==true)throw new RuntimeException('Cache writer not admitted');
    }
    private static function timestamp(int $now):void{if($now<1||$now>PHP_INT_MAX-31536000)throw new InvalidArgumentException('Invalid cache time');}
    /** Defense in depth, not a general detector of secrets in arbitrary strings. */
    private static function noSecrets(mixed $value,int $depth=0):void{
        if($depth>64)throw new InvalidArgumentException('Cache depth limit');
        if(!is_array($value))return;
        foreach($value as $key=>$v){
            if(is_string($key)&&preg_match('/^(access.?token|refresh.?token|client.?secret|secret.?key|authorization|password|credential|credentials)$/iD',$key))throw new InvalidArgumentException('Sensitive cache payload');
            self::noSecrets($v,$depth+1);
        }
    }
    private function observe(string $namespace,string $key,int $now):?array{
        self::timestamp($now);$id=self::identity($namespace,$key);
        if($this->pdo->inTransaction())throw new RuntimeException('Cache connection in transaction');
        $r=$this->one('SELECT stored_at,expires_at,CASE WHEN OCTET_LENGTH(payload)<=4194304 THEN payload ELSE NULL END AS payload,payload_sha256 FROM df_api_cache WHERE namespace=? AND key_hash=?',$id);
        if($r===false)return null;
        $stored=(int)$r['stored_at'];$expires=(int)$r['expires_at'];$raw=$r['payload'];
        if($stored<1||$stored>$now||$expires<=$stored||!is_string($raw)||!is_string($r['payload_sha256'])||!hash_equals(hash('sha256',$raw,true),$r['payload_sha256']))throw new RuntimeException('API cache integrity failure');
        $data=json_decode($raw,true,64,JSON_THROW_ON_ERROR);
        if(!is_array($data)||array_keys($data)!==['expires_at','value']||$data['expires_at']!==$expires)throw new RuntimeException('API cache envelope invalid');
        self::noSecrets($data['value']);
        return ['stored_at'=>$stored,'expires_at'=>$expires,'value'=>$data['value']];
    }
    public function entry(string $namespace,string $key,int $now):?array{
        $r=$this->observe($namespace,$key,$now);
        return $r===null||$r['expires_at']<=$now?null:['value'=>$r['value'],'stored_at'=>$r['stored_at']];
    }
    /** Preserve legacy storedAt even for expired entries. */
    public function storedAt(string $namespace,string $key,int $now):?int{
        return $this->observe($namespace,$key,$now)['stored_at']??null;
    }
    public function set(string $namespace,string $key,mixed $value,int $ttl,int $now):bool{
        self::timestamp($now);$id=self::identity($namespace,$key);
        if($ttl<=0||$ttl>31536000)return false;
        $expires=$now+$ttl;
        $raw=json_encode(['expires_at'=>$expires,'value'=>$value],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
        if(strlen($raw)>self::MAX)return false;
        $decoded=json_decode($raw,true,64,JSON_THROW_ON_ERROR);self::noSecrets($decoded['value']);$this->admitted();
        // One atomic upsert. A late older write cannot replace a newer response.
        // Equal-second updates retain the legacy last-write behavior.
        $this->query('INSERT INTO df_api_cache(namespace,key_hash,stored_at,expires_at,payload,payload_sha256) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE expires_at=IF(VALUES(stored_at)>=stored_at,VALUES(expires_at),expires_at),payload=IF(VALUES(stored_at)>=stored_at,VALUES(payload),payload),payload_sha256=IF(VALUES(stored_at)>=stored_at,VALUES(payload_sha256),payload_sha256),stored_at=GREATEST(stored_at,VALUES(stored_at))',[...$id,$now,$expires,$raw,hash('sha256',$raw,true)])->closeCursor();
        return true;
    }
    public function delete(string $namespace,string $key):void{
        $id=self::identity($namespace,$key);$this->admitted();
        $this->query('DELETE FROM df_api_cache WHERE namespace=? AND key_hash=?',$id)->closeCursor();
    }
    /** Indexed expiry; bounded deletion under the original maintenance cadence.
     * The marker is SQL state, provisioned explicitly, never lazily reset. */
    public function cleanupIfDue(int $maxFiles,int $intervalSeconds,int $now):int{
        self::timestamp($now);$this->admitted();
        $limit=max(1,min(1000,$maxFiles));$interval=max(0,$intervalSeconds);
        if(!$this->pdo->beginTransaction())throw new RuntimeException('Cache cleanup unavailable');
        try{
            $r=$this->one("SELECT last_cleanup FROM df_api_cache_maintenance WHERE id=1 FOR UPDATE",[]);
            if(!$r||(int)$r['last_cleanup']>$now)throw new RuntimeException('Cache maintenance state invalid');
            $n=0;
            if((int)$r['last_cleanup']===0||$now-(int)$r['last_cleanup']>=$interval){
                $q=$this->query('DELETE FROM df_api_cache WHERE expires_at<=? ORDER BY expires_at,namespace,key_hash LIMIT '.$limit,[$now]);
                try{$n=$q->rowCount();}finally{$q->closeCursor();}
                $this->query('UPDATE df_api_cache_maintenance SET last_cleanup=? WHERE id=1',[$now])->closeCursor();
            }
            if(!$this->pdo->commit())throw new RuntimeException('Cache cleanup outcome unknown');
            return $n;
        }catch(Throwable $e){
            if($this->pdo->inTransaction())$this->pdo->rollBack();
            throw new RuntimeException('Cache cleanup unconfirmed');
        }
    }
}
