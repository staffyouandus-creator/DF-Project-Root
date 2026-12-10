<?php
declare(strict_types=1);
/** Candidate encrypted cache for the creators-token namespace only.
 * Inject a trusted high-entropy 32-byte master key from private bootstrap
 * (never a POST value or a SQL setting). Domain-separated keys isolate the
 * cache from the credential vault. No file fallback, DDL or network calls.
 * A separate release gate and actual consumer integration are required. */
final class DF_SqlCreatorsTokenCache {
    private const MAX=65536;
    private const TTL_MAX=31536000;
    private string $encryptionKey;
    private string $identityKey;
    private bool $failed=false;
    public function __construct(private PDO $pdo,private Closure $admit,string $master){
        if(strlen($master)!==32||$pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'||(int)$pdo->getAttribute(PDO::ATTR_ERRMODE)!==PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES)||$pdo->getAttribute(PDO::ATTR_PERSISTENT)||!$pdo->getAttribute(PDO::ATTR_AUTOCOMMIT)||$pdo->inTransaction()||!function_exists('openssl_encrypt'))throw new LogicException('Token cache context invalid');
        $this->encryptionKey=hash_hkdf('sha256',$master,32,'DealFinder/CreatorsTokenCache/v1/encryption');
        $this->identityKey=hash_hkdf('sha256',$master,32,'DealFinder/CreatorsTokenCache/v1/identity');
    }
    private function guard():void{
        if($this->failed||$this->pdo->inTransaction()||($this->admit)()!==true)throw new RuntimeException('Token cache unavailable');
    }
    private static function clock(int $now):void{
        if($now<1||$now>PHP_INT_MAX-self::TTL_MAX)throw new InvalidArgumentException('Token cache time invalid');
    }
    private function identity(string $namespace,string $key):string{
        if($namespace!=='creators-token'||$key===''||strlen($key)>65536)throw new InvalidArgumentException('Token cache identity invalid');
        return hash_hmac('sha256',$key,$this->identityKey,true);
    }
    private static function aad(string $id,int $stored,int $expires):string{
        return "DealFinder/CreatorsTokenCache/v1\0".$id."\0".$stored.':'.$expires;
    }
    private function query(string $sql,array $args=[]):PDOStatement{
        try{$q=$this->pdo->prepare($sql);if(!$q->execute($args))throw new RuntimeException();return $q;}
        catch(Throwable){$this->failed=true;throw new RuntimeException('Token cache SQL unavailable');}
    }
    private function observe(string $namespace,string $key,int $now):?array{
        self::clock($now);$id=$this->identity($namespace,$key);$this->guard();
        $q=$this->query('SELECT key_version,stored_at,expires_at,nonce,auth_tag,CASE WHEN OCTET_LENGTH(ciphertext)<=65536 THEN ciphertext ELSE NULL END AS ciphertext FROM df_creators_token_cache WHERE key_hash=?',[$id]);
        try{$r=$q->fetch(PDO::FETCH_ASSOC);}finally{$q->closeCursor();}
        if(!$r)return null;
        $stored=(int)$r['stored_at'];$expires=(int)$r['expires_at'];
        if((int)$r['key_version']!==1||$stored<1||$stored>$now||$expires<=$stored||$expires-$stored>self::TTL_MAX||!is_string($r['nonce'])||strlen($r['nonce'])!==12||!is_string($r['auth_tag'])||strlen($r['auth_tag'])!==16||!is_string($r['ciphertext'])||$r['ciphertext']==='')throw new RuntimeException('Token cache integrity failure');
        $plain=openssl_decrypt($r['ciphertext'],'aes-256-gcm',$this->encryptionKey,OPENSSL_RAW_DATA,$r['nonce'],$r['auth_tag'],self::aad($id,$stored,$expires));
        if(!is_string($plain))throw new RuntimeException('Token cache integrity failure');
        try{
            $v=json_decode($plain,true,64,JSON_THROW_ON_ERROR);
            if(!is_array($v)||array_keys($v)!==['value'])throw new RuntimeException();
        }catch(Throwable){throw new RuntimeException('Token cache integrity failure');}
        return ['stored_at'=>$stored,'expires_at'=>$expires,'value'=>$v['value']];
    }
    public function entry(string $namespace,string $key,int $now):?array{
        $r=$this->observe($namespace,$key,$now);
        return $r===null||$r['expires_at']<=$now?null:['value'=>$r['value'],'stored_at'=>$r['stored_at']];
    }
    public function storedAt(string $namespace,string $key,int $now):?int{
        return $this->observe($namespace,$key,$now)['stored_at']??null;
    }
    public function set(string $namespace,string $key,mixed $value,int $ttl,int $now):bool{
        self::clock($now);$id=$this->identity($namespace,$key);
        if($ttl<1||$ttl>self::TTL_MAX)return false;
        $this->guard();
        try{$plain=json_encode(['value'=>$value],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);json_decode($plain,true,64,JSON_THROW_ON_ERROR);}
        catch(Throwable){throw new RuntimeException('Token cache payload invalid');}
        if(strlen($plain)>self::MAX)return false;
        $expires=$now+$ttl;$nonce=random_bytes(12);$tag='';
        $cipher=openssl_encrypt($plain,'aes-256-gcm',$this->encryptionKey,OPENSSL_RAW_DATA,$nonce,$tag,self::aad($id,$now,$expires),16);
        if(!is_string($cipher)||strlen($tag)!==16)throw new RuntimeException('Token cache encryption failed');
        $this->guard();
        // Atomic upsert, same timestamp/ordering policy as ordinary cache.
        $this->query('INSERT INTO df_creators_token_cache(key_hash,key_version,stored_at,expires_at,nonce,auth_tag,ciphertext) VALUES(?,1,?,?,?,?,?) ON DUPLICATE KEY UPDATE key_version=IF(VALUES(stored_at)>=stored_at,VALUES(key_version),key_version),expires_at=IF(VALUES(stored_at)>=stored_at,VALUES(expires_at),expires_at),nonce=IF(VALUES(stored_at)>=stored_at,VALUES(nonce),nonce),auth_tag=IF(VALUES(stored_at)>=stored_at,VALUES(auth_tag),auth_tag),ciphertext=IF(VALUES(stored_at)>=stored_at,VALUES(ciphertext),ciphertext),stored_at=GREATEST(stored_at,VALUES(stored_at))',[$id,$now,$expires,$nonce,$tag,$cipher])->closeCursor();
        return true;
    }
    public function delete(string $namespace,string $key):void{
        $id=$this->identity($namespace,$key);$this->guard();
        $this->query('DELETE FROM df_creators_token_cache WHERE key_hash=?',[$id])->closeCursor();
    }
    public function cleanupExpired(int $maxRows,int $now):int{
        self::clock($now);$this->guard();$limit=max(1,min(1000,$maxRows));
        $q=$this->query('DELETE FROM df_creators_token_cache WHERE expires_at<=? ORDER BY expires_at,key_hash LIMIT '.$limit,[$now]);
        try{return $q->rowCount();}finally{$q->closeCursor();}
    }
}
