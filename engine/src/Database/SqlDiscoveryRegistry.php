<?php
declare(strict_types=1);
/** Two independently versioned registry documents. Existing application
 * algorithms remain responsible for TTL, sorting, policy and node precedence.
 * No runtime fallback, initialization on read or external network calls. */
final class DF_SqlDiscoveryRegistry {
    private const MAX=2097152;
    private const DOMAINS=['browse_nodes'=>'markets','marketplace_capabilities'=>'marketplaces'];
    public function __construct(private PDO $pdo,private Closure $admit){
        if($pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'||(int)$pdo->getAttribute(PDO::ATTR_ERRMODE)!==PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(PDO::ATTR_PERSISTENT)||$pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES)||!$pdo->getAttribute(PDO::ATTR_AUTOCOMMIT)||$pdo->inTransaction())throw new LogicException('Registry SQL context invalid');
    }
    private function guard():void{if(($this->admit)()!==true)throw new RuntimeException('Registry writer not admitted');}
    private function query(string $sql,array $args=[]):PDOStatement{
        $q=$this->pdo->prepare($sql);if(!$q->execute($args))throw new RuntimeException('Registry SQL unavailable');return $q;
    }
    private static function fields(array $row,array $fields):bool{
        return count($row)===count($fields)&&!array_diff(array_keys($row),$fields);
    }
    private static function times(array $r):bool{
        return is_int($r['checked_at']??null)&&is_int($r['expires_at']??null)&&$r['checked_at']>0&&$r['expires_at']>$r['checked_at'];
    }
    private static function validate(string $domain,array $state):void{
        $key=self::DOMAINS[$domain]??null;
        if($key===null||($state['version']??null)!==1||!is_array($state[$key]??null)||array_diff(array_keys($state),['version',$key,'updated_at'])||(array_key_exists('updated_at',$state)&&(!is_int($state['updated_at'])||$state['updated_at']<1))||count($state[$key])>64)throw new RuntimeException('Registry envelope invalid');
        $count=0;
        foreach($state[$key] as $market=>$entry){
            if(!is_string($market)||!preg_match('/^[A-Z]{2}$/D',$market)||!is_array($entry))throw new RuntimeException('Registry market invalid');
            if($domain==='marketplace_capabilities'){
                if(!self::fields($entry,['state','reason','checked_at','expires_at'])||!self::times($entry)||!in_array($entry['reason']??null,match($entry['state']??null){'available'=>['verified_success'],'not_authorized'=>['invalid_associate','invalid_partner_tag'],'access_denied'=>['access_denied'],default=>[]},true))throw new RuntimeException('Marketplace capability invalid');
                continue;
            }
            foreach($entry as $id=>$row){
                $id=(string)$id;
                if(++$count>10000||!preg_match('/^[1-9][0-9]{0,18}$/D',$id)||(strlen($id)===19&&strcmp($id,'9223372036854775807')>0)||!is_array($row)||!self::fields($row,['id','display_name','context_free_name','is_root','state','source','checked_at','expires_at'])||($row['id']??null)!==$id||!self::times($row)||!in_array($row['state']??null,['verified','discovered','invalid'],true)||!is_string($row['source'])||!preg_match('/^[a-z0-9_-]{1,128}$/D',$row['source'])||(!is_bool($row['is_root'])&&$row['is_root']!==null))throw new RuntimeException('Browse node invalid');
                foreach(['display_name','context_free_name'] as $f)if(!is_string($row[$f])||strlen($row[$f])>720)throw new RuntimeException('Browse node text invalid');
            }
        }
    }
    private static function encode(string $domain,array $state):string{
        self::validate($domain,$state);
        $raw=json_encode($state,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        if(strlen($raw)>self::MAX)throw new RuntimeException('Registry payload exceeds limit');
        return $raw;
    }
    public static function canonical(string $domain,array $state):string{return self::encode($domain,$state);}
    private function row(string $domain,bool $lock,bool $nonblocking=false):array{
        if(!isset(self::DOMAINS[$domain]))throw new InvalidArgumentException('Registry domain invalid');
        $q=$this->query('SELECT revision,CASE WHEN OCTET_LENGTH(payload)<=2097152 THEN payload ELSE NULL END,payload_sha256 FROM df_discovery_registry WHERE domain=?'.($lock?($nonblocking?' FOR UPDATE NOWAIT':' FOR UPDATE'):''),[$domain]);
        try{$r=$q->fetch(PDO::FETCH_NUM);}finally{$q->closeCursor();}
        if(!$r||!preg_match('/^[1-9][0-9]{0,17}$/D',(string)$r[0])||!is_string($r[1])||!is_string($r[2])||!hash_equals(hash('sha256',$r[1],true),$r[2]))throw new RuntimeException('Registry missing or corrupt');
        $state=json_decode($r[1],true,64,JSON_THROW_ON_ERROR);
        if(!is_array($state))throw new RuntimeException('Registry payload invalid');
        self::validate($domain,$state);
        return [(int)$r[0],$state,$r[1]];
    }
    public function read(string $domain):array{
        $this->guard();if($this->pdo->inTransaction())throw new LogicException('Registry transaction busy');
        return $this->row($domain,false)[1];
    }
    /** Explicit seed in maintenance only, for one validated snapshot. Existing
     * row is never overwritten. Caller must pin source and prove authority. */
    public function seed(string $domain,array $state,Closure $release):void{
        $this->guard();if($release()!==true||$this->pdo->inTransaction())throw new LogicException('Registry seed denied');
        $raw=self::encode($domain,$state);
        $q=$this->query('INSERT INTO df_discovery_registry(domain,revision,payload,payload_sha256) VALUES(?,1,?,?)',[$domain,$raw,hash('sha256',$raw,true)]);
        if($q->rowCount()!==1)throw new RuntimeException('Registry seed unconfirmed');$q->closeCursor();
    }
    /** Read-modify-write with row lock and revision CAS. Scoped ownership
     * callback is invoked before read, commit and after commit; post-commit
     * loss cannot undo publication and must propagate, not trigger fallback. */
    public function mutate(string $domain,callable $change,?Closure $ownership=null):void{
        $this->guard();if($ownership)$ownership();
        if($this->pdo->inTransaction()||!$this->pdo->beginTransaction())throw new RuntimeException('Registry transaction unavailable');
        $committing=false;
        try{
            [$revision,$state,$previous]=$this->row($domain,true,$ownership!==null);
            if($ownership)$ownership();
            $next=$change($state);
            if(!is_array($next))throw new RuntimeException('Registry mutation invalid');
            $raw=self::encode($domain,$next);
            if($raw!==$previous){
                if($revision>=999999999999999999)throw new RuntimeException('Registry revision exhausted');
                $q=$this->query('UPDATE df_discovery_registry SET revision=?,payload=?,payload_sha256=? WHERE domain=? AND revision=?',[$revision+1,$raw,hash('sha256',$raw,true),$domain,$revision]);
                if($q->rowCount()!==1)throw new RuntimeException('Registry CAS failed');$q->closeCursor();
                if($this->row($domain,false)[2]!==$raw)throw new RuntimeException('Registry readback differs');
            }
            $this->guard();if($ownership)$ownership();$committing=true;
            if(!$this->pdo->commit())throw new RuntimeException('Registry commit unconfirmed');
            if($ownership)$ownership();
        }catch(Throwable $e){
            if($this->pdo->inTransaction()&&!$this->pdo->rollBack())throw new RuntimeException('Registry rollback unconfirmed');
            if($committing)throw new RuntimeException('Registry publication unconfirmed');
            throw $e;
        }
    }
}
