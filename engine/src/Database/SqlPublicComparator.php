<?php
declare(strict_types=1);
/** Persistence only. The original comparator owns all network and price policy. */
final class DF_SqlPublicComparator {
    private const LIMIT=250000;
    public function __construct(private PDO $pdo,private Closure $admit){
        if($pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'||(int)$pdo->getAttribute(PDO::ATTR_ERRMODE)!==PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES)||$pdo->getAttribute(PDO::ATTR_PERSISTENT)||!$pdo->getAttribute(PDO::ATTR_AUTOCOMMIT)||$pdo->inTransaction())throw new LogicException('Comparator connection invalid');
    }
    private function guard():void{if($this->pdo->inTransaction()||($this->admit)()!==true)throw new RuntimeException('Comparator SQL unavailable');}
    private function q(string $sql,array $args=[]):PDOStatement{$q=$this->pdo->prepare($sql);if(!$q->execute($args))throw new RuntimeException('Comparator SQL unavailable');return $q;}
    private function one(string $sql,array $args):array|false{$q=$this->q($sql,$args);try{return $q->fetch(PDO::FETCH_ASSOC);}finally{$q->closeCursor();}}
    private static function identity(string $key):string{
        if(!preg_match('/^(?:page:(?:zonscope|komparzon):[A-Z0-9]{10}|pause:(?:zonscope|komparzon)|robots:(?:www\.zonscope\.com|komparzon\.com))$/D',$key))throw new InvalidArgumentException('Comparator key invalid');
        return hash('sha256',$key,true);
    }
    private static function validate(string $key,array $value,int $at):void{
        if($at<1||$at>PHP_INT_MAX-21601)throw new RuntimeException('Comparator timestamp invalid');
        if(str_starts_with($key,'pause:')){
            if(count($value)!==2||!is_int($value['until']??null)||$value['until']<=$at||$value['until']>$at+21600||!is_int($value['http']??null)||$value['http']<0||$value['http']>599)throw new RuntimeException('Comparator pause invalid');return;
        }
        if(str_starts_with($key,'robots:')){
            if(array_diff(array_keys($value),['status','body','retry_after'])||!in_array($value['status']??null,[200,404],true)||!is_string($value['body']??null)||strlen($value['body'])>524288||(isset($value['retry_after'])&&(!is_string($value['retry_after'])||strlen($value['retry_after'])>100)))throw new RuntimeException('Comparator robots invalid');return;
        }
        if(array_keys($value)!==['offers']||!is_array($value['offers'])||count($value['offers'])>8)throw new RuntimeException('Comparator page invalid');
        foreach($value['offers'] as $market=>$r){
            if(!in_array($market,['FR','DE','IT','ES','BE','NL','IE'],true)||!is_array($r)||count($r)!==4||(!is_int($r['amount']??null)&&!is_float($r['amount']??null))||!is_finite((float)$r['amount'])||$r['amount']<=0||$r['amount']>=1000000||($r['currency']??null)!=='EUR'||!is_int($r['time']??null)||$r['time']<1||$r['time']>$at+300||!in_array($r['timestampBasis']??null,['source_observed','page_fetch'],true))throw new RuntimeException('Comparator offer invalid');
        }
    }
    public function cached(string $key,int $ttl,int $now):?array{
        $id=self::identity($key);$this->guard();if($ttl<0||$ttl>21600||$now<1)throw new InvalidArgumentException('Comparator TTL invalid');
        $r=$this->one('SELECT stored_at,expires_at,CASE WHEN OCTET_LENGTH(payload)<=250000 THEN payload ELSE NULL END payload,payload_sha256 FROM df_public_comparator_cache WHERE key_hash=?',[$id]);
        if(!$r)return null;$at=(int)$r['stored_at'];$raw=$r['payload'];
        if($at<1||$at>PHP_INT_MAX-21601||(int)$r['expires_at']!==$at+21601||!is_string($raw)||!is_string($r['payload_sha256'])||!hash_equals(hash('sha256',$raw,true),$r['payload_sha256']))throw new RuntimeException('Comparator cache integrity failure');
        $value=json_decode($raw,true,32,JSON_THROW_ON_ERROR);if(!is_array($value))throw new RuntimeException('Comparator cache invalid');self::validate($key,$value,$at);
        $age=$now-$at;return $age>=0&&$age<=$ttl?$value:null;
    }
    public function store(string $key,array $value,int $now):void{
        $id=self::identity($key);self::validate($key,$value,$now);$this->guard();
        $raw=json_encode($value,JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
        if(strlen($raw)>self::LIMIT)return;
        $this->q('INSERT INTO df_public_comparator_cache(key_hash,stored_at,expires_at,payload,payload_sha256) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE expires_at=IF(VALUES(stored_at)>=stored_at,VALUES(expires_at),expires_at),payload=IF(VALUES(stored_at)>=stored_at,VALUES(payload),payload),payload_sha256=IF(VALUES(stored_at)>=stored_at,VALUES(payload_sha256),payload_sha256),stored_at=GREATEST(stored_at,VALUES(stored_at))',[$id,$now,$now+21601,$raw,hash('sha256',$raw,true)])->closeCursor();
    }
    /** Cross-request 900-second dedupe and append event in one transaction. */
    public function event(string $source,string $event,int $status,int $now):void{
        if(!in_array($source,['zonscope','komparzon','multiple'],true)||!preg_match('/^[a-z_-]{3,48}$/D',$event)||$status<0||$status>599||$now<1)throw new InvalidArgumentException('Comparator event invalid');
        $this->guard();if(!$this->pdo->beginTransaction())throw new RuntimeException('Comparator event unavailable');
        try{
            $this->q('INSERT INTO df_public_comparator_event_state(source,event_name,http,last_at) VALUES(?,?,?,0) ON DUPLICATE KEY UPDATE last_at=last_at',[$source,$event,$status])->closeCursor();
            $r=$this->one('SELECT last_at FROM df_public_comparator_event_state WHERE source=? AND event_name=? AND http=? FOR UPDATE',[$source,$event,$status]);
            if(!$r)throw new RuntimeException('Comparator event state missing');$last=(int)$r['last_at'];
            if($last===0||$last<=$now-900){
                $this->q('UPDATE df_public_comparator_event_state SET last_at=? WHERE source=? AND event_name=? AND http=?',[$now,$source,$event,$status])->closeCursor();
                $this->q('INSERT INTO df_public_comparator_events(source,event_name,http,event_at) VALUES(?,?,?,?)',[$source,$event,$status,$now])->closeCursor();
            }
            if(($this->admit)()!==true||!$this->pdo->commit())throw new RuntimeException('Comparator event unconfirmed');
        }catch(Throwable){if($this->pdo->inTransaction())$this->pdo->rollBack();throw new RuntimeException('Comparator event unconfirmed');}
    }
    /** Called by explicit maintenance. 30-day history, bounded deletes. */
    public function cleanup(int $now,int $max=100):array{
        $this->guard();if($now<1||$max<1||$max>1000)throw new InvalidArgumentException('Comparator cleanup invalid');$out=[];
        foreach(['cache'=>['df_public_comparator_cache','expires_at',$now],'dedupe'=>['df_public_comparator_event_state','last_at',$now-900],'events'=>['df_public_comparator_events','event_at',$now-30*86400]] as $k=>[$table,$column,$cut]){
            $q=$this->q('DELETE FROM '.$table.' WHERE '.$column.'<=? ORDER BY '.$column.' LIMIT '.$max,[$cut]);$out[$k]=$q->rowCount();$q->closeCursor();
        }return $out;
    }
}
