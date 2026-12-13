<?php
declare(strict_types=1);
/** Laboratory candidate for an explicitly authorized cache-only transition.
 * No HTTP entry, no DDL, no provider calls, no pause-marker management.
 * Host must authenticate administrator, CSRF, password/MFA, source version
 * and exclusion of non-cooperative writers before invoking this service.
 * SQL quiescence stops only this optional provider during its TTL drain. */
final class DF_PublicPageCacheTransition {
    private const DELAY=86401;
    public function __construct(private string $root,private PDO $pdo,private Closure $authorize,private Closure $discoveryMode,private Closure $clock,private string $approvalKey){
        if(realpath($root)!==$root||is_link($root)||strlen($approvalKey)<32||
           $pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'||(int)$pdo->getAttribute(PDO::ATTR_ERRMODE)!==PDO::ERRMODE_EXCEPTION||
           $pdo->getAttribute(PDO::ATTR_PERSISTENT)||$pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES)||!$pdo->getAttribute(PDO::ATTR_AUTOCOMMIT)||$pdo->inTransaction())throw new LogicException('Invalid cache transition context');
    }
    private function guard(int $actor):void{
        DF_PortalWriterBarrier::assertExclusive($this->root);
        if($actor<1||($this->authorize)($actor)!==true||($this->discoveryMode)()!=='mysql')throw new RuntimeException('Cache transition denied');
    }
    private function now():int{
        $now=($this->clock)();
        if(!is_int($now)||$now<1||$now>PHP_INT_MAX-self::DELAY)throw new RuntimeException('Invalid transition clock');
        return $now;
    }
    private function q(string $sql,array $args=[]):PDOStatement{
        $q=$this->pdo->prepare($sql);
        if(!$q||!$q->execute($args))throw new RuntimeException('Cache transition unavailable');
        return $q;
    }
    private function state(bool $locked=false):array{
        $q=$this->q('SELECT revision,CASE WHEN OCTET_LENGTH(payload)<=256 THEN payload ELSE NULL END payload,payload_sha256 FROM df_discovery_registry WHERE domain=?'.($locked?' FOR UPDATE':''),[DF_SqlPublicPageCache::DOMAIN]);
        try{$r=$q->fetch(PDO::FETCH_ASSOC);}finally{$q->closeCursor();}
        if(!$r)return ['revision'=>0,'mode'=>'unprovisioned','not_before'=>null];
        if(!preg_match('/^[1-9][0-9]{0,17}$/D',(string)$r['revision'])||!is_string($r['payload'])||!is_string($r['payload_sha256'])||!hash_equals(hash('sha256',$r['payload'],true),$r['payload_sha256']))throw new RuntimeException('Cache transition record invalid');
        $rev=(int)$r['revision'];$raw=$r['payload'];
        if($raw===DF_SqlPublicPageCache::READY)return ['revision'=>$rev,'mode'=>'mysql','not_before'=>null];
        $v=json_decode($raw,true,8,JSON_THROW_ON_ERROR);
        if(!is_array($v)||array_keys($v)!==['schema','authority','not_before']||$v['schema']!==1||!in_array($v['authority'],['quiescing','legacy_rollback_ready'],true)||!is_int($v['not_before'])||$v['not_before']<=self::DELAY)throw new RuntimeException('Cache transition state invalid');
        return ['revision'=>$rev,'mode'=>$v['authority'],'not_before'=>$v['not_before']];
    }
    private function plan(string $operation,array $state,int $now):array{
        $mode=$state['mode'];$drain=null;
        if($operation==='activate'){
            if(!in_array($mode,['unprovisioned','legacy_rollback_ready'],true))throw new RuntimeException('Activation state invalid');
            $drain=DF_PublicPageCacheDrain::inspect($this->root,$now);
            if(!$drain['drained']||($state['not_before']!==null&&$now<$state['not_before']))throw new RuntimeException('Legacy cache not drained');
        }elseif($operation==='quiesce'){
            if($mode!=='mysql')throw new RuntimeException('Quiescence state invalid');
        }elseif($operation==='confirm-rollback'){
            if($mode!=='quiescing'||$now<$state['not_before'])throw new RuntimeException('SQL cache drain incomplete');
            $drain=DF_PublicPageCacheDrain::inspect($this->root,$now);
            if(!$drain['drained'])throw new RuntimeException('Legacy cache not drained');
        }elseif($operation==='verify-rollback'){
            if($mode!=='legacy_rollback_ready'||$now<$state['not_before'])throw new RuntimeException('Version rollback not confirmed');
            $drain=DF_PublicPageCacheDrain::inspect($this->root,$now);
            if(!$drain['drained'])throw new RuntimeException('Legacy cache not drained');
        }else throw new InvalidArgumentException('Unknown cache transition');
        return ['state'=>$state,'legacy'=>$drain];
    }
    private function token(int $actor,string $operation,array $plan):string{
        return hash_hmac('sha256',json_encode([$actor,$operation,$plan],JSON_THROW_ON_ERROR),$this->approvalKey);
    }
    public function preview(int $actor,string $operation):array{
        $this->guard($actor);
        if($this->pdo->inTransaction())throw new RuntimeException('Unexpected transaction');
        $plan=$this->plan($operation,$this->state(),$this->now());
        $result=['operation'=>$operation,'revision'=>$plan['state']['revision'],'mode'=>$plan['state']['mode'],'not_before'=>$plan['state']['not_before'],'legacy'=>$plan['legacy']];
        if($operation==='verify-rollback'){
            $this->guard($actor);
            if($plan['state']!==$this->state())throw new RuntimeException('Rollback authority changed');
            return $result+['version_rollback_ready'=>true];
        }
        return $result+['approval'=>$this->token($actor,$operation,$plan)];
    }
    public function execute(int $actor,string $operation,string $approval):array{
        $this->guard($actor);
        if($operation==='verify-rollback')throw new LogicException('Read-only rollback verification');
        if(!preg_match('/^[a-f0-9]{64}$/D',$approval)||$this->pdo->inTransaction()||!$this->pdo->beginTransaction())throw new RuntimeException('Cache transition unavailable');
        try{
            $now=$this->now();$state=$this->state(true);$plan=$this->plan($operation,$state,$now);
            if(!hash_equals($this->token($actor,$operation,$plan),$approval)||$state['revision']>=999999999999999999)throw new RuntimeException('Cache transition preview stale');
            $mode=match($operation){'activate'=>'mysql','quiesce'=>'quiescing','confirm-rollback'=>'legacy_rollback_ready'};
            $until=match($operation){'activate'=>null,'quiesce'=>$now+self::DELAY,'confirm-rollback'=>$state['not_before']};
            $raw=$mode==='mysql'?DF_SqlPublicPageCache::READY:json_encode(['schema'=>1,'authority'=>$mode,'not_before'=>$until],JSON_THROW_ON_ERROR);
            $rev=$state['revision']+1;$hash=hash('sha256',$raw,true);
            $this->guard($actor);
            if($state['revision']===0){
                $q=$this->q('INSERT INTO df_discovery_registry(domain,revision,payload,payload_sha256) VALUES(?,?,?,?)',[DF_SqlPublicPageCache::DOMAIN,$rev,$raw,$hash]);
            }else{
                $q=$this->q('UPDATE df_discovery_registry SET revision=?,payload=?,payload_sha256=? WHERE domain=? AND revision=?',[$rev,$raw,$hash,DF_SqlPublicPageCache::DOMAIN,$state['revision']]);
            }
            if($q->rowCount()!==1)throw new RuntimeException('Cache transition CAS failed');
            $q->closeCursor();
            $expected=['revision'=>$rev,'mode'=>$mode,'not_before'=>$until];
            if($this->state()!==$expected)throw new RuntimeException('Cache transition readback invalid');
            // No provider can enter during this transition. Recheck the
            // legacy drain before commit if this step depends on it.
            $this->guard($actor);
            if($plan['legacy']!==null&&!DF_PublicPageCacheDrain::inspect($this->root,$this->now())['drained'])throw new RuntimeException('Legacy cache changed');
            $q=$this->q('INSERT INTO df_users_audit_log(user_id,event_at,event_type,details_json) VALUES(?,?,?,?)',[$actor,$now,'runtime.public_page_cache.'.$operation,json_encode($expected,JSON_THROW_ON_ERROR)]);
            if($q->rowCount()!==1)throw new RuntimeException('Cache transition audit unavailable');
            $q->closeCursor();
            $this->guard($actor);
            if(!$this->pdo->commit()||$this->state()!==$expected)throw new RuntimeException('Cache transition publication unconfirmed');
            return $expected+['version_rollback_ready'=>$mode==='legacy_rollback_ready'];
        }catch(Throwable $e){
            if($this->pdo->inTransaction())$this->pdo->rollBack();
            throw new RuntimeException('Cache transition not confirmed; inspect before retry',0,$e);
        }
    }
}
