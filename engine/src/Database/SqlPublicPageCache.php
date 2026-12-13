<?php
declare(strict_types=1);
/** Candidate only: isolated public-page fallback cache within the already
 * provisioned discovery cache. No transport, DDL, activation or legacy reads.
 * Prefix the key digest so the third-party comparator cannot share entries.
 * A separate readiness record is mandatory before production wiring. */
final class DF_SqlPublicPageCache {
    public const DOMAIN='public_page_fallback';
    public const READY='{"schema":1,"authority":"mysql","legacy_drained":true}';
    private const MAX=2097152;
    private const MARKETS=['IT','DE','FR','ES','UK','NL','BE','IE','PL','SE','TR'];
    private const CURRENCIES=['IT'=>'EUR','DE'=>'EUR','FR'=>'EUR','ES'=>'EUR','UK'=>'GBP','NL'=>'EUR','BE'=>'EUR','IE'=>'EUR','PL'=>'PLN','SE'=>'SEK','TR'=>'TRY'];
    public function __construct(private PDO $pdo,private Closure $admit){
        if($pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'||(int)$pdo->getAttribute(PDO::ATTR_ERRMODE)!==PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES)||$pdo->getAttribute(PDO::ATTR_PERSISTENT)||!$pdo->getAttribute(PDO::ATTR_AUTOCOMMIT)||$pdo->inTransaction())throw new LogicException('Public page SQL connection invalid');
    }
    private function guard():void{
        if($this->pdo->inTransaction()||($this->admit)()!==true)throw new RuntimeException('Public page cache not admitted');
    }
    private function query(string $sql,array $args):PDOStatement{
        $q=$this->pdo->prepare($sql);
        if(!$q||!$q->execute($args))throw new RuntimeException('Public page cache unavailable');
        return $q;
    }
    private function one(string $sql,array $args):array|false{
        $q=$this->query($sql,$args);
        try{return $q->fetch(PDO::FETCH_ASSOC);}finally{$q->closeCursor();}
    }
    /** The candidate must not replace unexamined legacy pauses/robots state.
     * This record is provisioned only in a separate fenced cutover; never here. */
    public function assertReady():void{
        $this->guard();
        $row=$this->one('SELECT revision,CASE WHEN OCTET_LENGTH(payload)<=256 THEN payload ELSE NULL END AS payload,payload_sha256 FROM df_discovery_registry WHERE domain=?',[self::DOMAIN]);
        if(!$row||!preg_match('/^[1-9][0-9]{0,17}$/D',(string)$row['revision'])||$row['payload']!==self::READY||!is_string($row['payload_sha256'])||!hash_equals(hash('sha256',self::READY,true),$row['payload_sha256']))throw new RuntimeException('Public page cache cutover not confirmed');
    }
    private static function kind(string $key):string{
        if(preg_match('/^robots:www\.amazon\.(?:it|de|fr|es|nl|pl|se|ie|co\.uk|com\.be|com\.tr)$/D',$key))return 'robots';
        if(preg_match('/^market_pause:([A-Z]{2})$/D',$key,$m)&&in_array($m[1],self::MARKETS,true))return 'pause';
        if(preg_match('/^offer:([A-Z]{2}):[A-Z0-9]{10}$/D',$key,$m)&&in_array($m[1],self::MARKETS,true))return 'offer';
        throw new InvalidArgumentException('Public page cache key invalid');
    }
    private static function hashKey(string $key):string{
        return hash('sha256',"dealfinder:public-page-fallback:v1\0".$key,true);
    }
    private static function maxAge(string $kind):int{return $kind==='robots'?86400:3600;}
    private static function validTime(int $now):void{
        if($now<1||$now>PHP_INT_MAX-86401)throw new InvalidArgumentException('Public page cache time invalid');
    }
    private static function numeric(mixed $v):bool{
        return (is_int($v)||is_float($v))&&is_finite((float)$v)&&$v>0;
    }
    /** Strict domain payloads: never store HTML, credentials, URLs or cookies.
     * The only free-form text is the already bounded public robots policy. */
    private static function validate(string $key,string $kind,array $data,int $at):void{
        self::validTime($at);
        if($kind==='robots'){
            if(array_keys($data)===['allowed']&&$data['allowed']===false)return;
            if(array_keys($data)===['text']&&is_string($data['text'])&&strlen($data['text'])<=300000)return;
        }elseif($kind==='pause'){
            if(array_keys($data)===['reason']&&in_array($data['reason'],['page_challenge','page_http_failed'],true))return;
        }else{
            if(array_keys($data)===['offer']){
                $o=$data['offer'];
                if($o===null)return;
                $fields=['asin','amount','currency','amountEur','shipping','shippingVerified','coupon','couponVerified','total','totalVerified','discountPercent','retrievedAt','source'];
                $parts=explode(':',$key);
                if(is_array($o)&&count($o)===count($fields)&&!array_diff($fields,array_keys($o))&&
                    $o['asin']===$parts[2]&&$o['currency']===self::CURRENCIES[$parts[1]]&&self::numeric($o['amount'])&&
                    (self::numeric($o['amountEur'])||$o['amountEur']===0||$o['amountEur']===0.0)&&
                    $o['shipping']===null&&$o['shippingVerified']===false&&$o['coupon']===null&&$o['couponVerified']===false&&
                    $o['total']===null&&$o['totalVerified']===false&&$o['discountPercent']===null&&
                    $o['retrievedAt']===gmdate('c',$at)&&$o['source']==='public_page')return;
            }
        }
        throw new RuntimeException('Public page cache payload invalid');
    }
    public function load(string $key,int $ttl,int $now):?array{
        $kind=self::kind($key);self::validTime($now);
        if(!in_array($ttl,$kind==='robots'?[86400]:($kind==='pause'?[3600]:[600,3600]),true))throw new InvalidArgumentException('Public page cache TTL invalid');
        $this->assertReady();
        $row=$this->one('SELECT stored_at,expires_at,CASE WHEN OCTET_LENGTH(payload)<=2097152 THEN payload ELSE NULL END AS payload,payload_sha256 FROM df_public_comparator_cache WHERE key_hash=?',[self::hashKey($key)]);
        if(!$row)return null;
        $at=(int)$row['stored_at'];$raw=$row['payload'];
        self::validTime($at);
        if($at>$now||(int)$row['expires_at']!==$at+self::maxAge($kind)+1||!is_string($raw)||!is_string($row['payload_sha256'])||!hash_equals(hash('sha256',$raw,true),$row['payload_sha256']))throw new RuntimeException('Public page cache integrity invalid');
        $data=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
        if(!is_array($data))throw new RuntimeException('Public page cache envelope invalid');
        self::validate($key,$kind,$data,$at);
        return $now-$at<=$ttl?$data:null;
    }
    public function save(string $key,array $data,int $now):void{
        $kind=self::kind($key);self::validTime($now);self::validate($key,$kind,$data,$now);
        $raw=json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
        if(strlen($raw)>self::MAX)throw new RuntimeException('Public page cache size invalid');
        $this->assertReady();
        $this->query('INSERT INTO df_public_comparator_cache(key_hash,stored_at,expires_at,payload,payload_sha256) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE expires_at=IF(VALUES(stored_at)>=stored_at,VALUES(expires_at),expires_at),payload=IF(VALUES(stored_at)>=stored_at,VALUES(payload),payload),payload_sha256=IF(VALUES(stored_at)>=stored_at,VALUES(payload_sha256),payload_sha256),stored_at=GREATEST(stored_at,VALUES(stored_at))',[self::hashKey($key),$now,$now+self::maxAge($kind)+1,$raw,hash('sha256',$raw,true)])->closeCursor();
    }
}
