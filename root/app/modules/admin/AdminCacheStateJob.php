<?php
declare(strict_types=1);
/** Session-bound, short-lived authorization for shadow migration only. No credentials. */
final class DF_AdminCacheStateJob {
    public const KEY='df_cache_state_job_v3710';
    public const TTL=300;
    public static function create(int $actor,int $epoch,string $session,int $now,int $deadline): array {
        if($actor<1||$epoch<0||$session===''||$deadline<=$now)throw new InvalidArgumentException();
        return ['token'=>bin2hex(random_bytes(32)),'scope'=>'cache.state.shadow','actor'=>$actor,'epoch'=>$epoch,'session'=>hash('sha256',$session),'until'=>min($now+self::TTL,$deadline),'status'=>'running','cursor'=>'','examined'=>0,'copied'=>0,'identical'=>0,'skipped'=>0,'batches'=>0,'total'=>null,'remaining'=>null,'parity'=>null,'notice'=>'Autorizzazione concessa.'];
    }
    private static function owns(mixed $j,int $actor,int $epoch,string $session): bool {
        return is_array($j)&&$session!==''&&($j['scope']??null)==='cache.state.shadow'&&($j['actor']??null)===$actor&&($j['epoch']??null)===$epoch&&($j['session']??null)===hash('sha256',$session);
    }
    public static function valid(mixed $j,int $actor,int $epoch,string $session,int $now,mixed $token): bool {
        return self::owns($j,$actor,$epoch,$session)&&is_int($j['until']??null)&&$j['until']>$now&&is_string($token)&&is_string($j['token']??null)&&hash_equals($j['token'],$token);
    }
    /** Reauthorization never extends a previous token; preserve only server-side progress in the same session. */
    public static function authorize(mixed $old,int $actor,int $epoch,string $session,int $now,int $deadline): array {
        $j=self::create($actor,$epoch,$session,$now,$deadline);
        if(!self::owns($old,$actor,$epoch,$session)||!in_array($old['status']??null,['running','paused','scanned'],true))return $j;
        foreach(['cursor','examined','copied','identical','skipped','batches','total','remaining'] as $k)$j[$k]=$old[$k];
        $j['status']=$old['status']==='scanned'||($old['resume_status']??null)==='scanned'?'scanned':'running';
        $j['notice']='Autorizzazione rinnovata; cursore di sessione conservato.';return $j;
    }
    public static function advance(array $j,array $r): array {
        if($j['status']!=='running')throw new LogicException();
        if(($r['state']??null)==='busy'){$j['status']='paused';$j['notice']='Marketplace o stato operativo occupato: lotto non avanzato. Riprendi senza reinserire la password.';return $j;}
        if(!in_array($r['state']??null,['partial','complete'],true))throw new RuntimeException();
        foreach(['examined','copied','identical','skipped'] as $k)$j[$k]+=$r[$k];
        $j['batches']++;$j['cursor']=$r['cursor'];$j['total']=$r['total'];$j['remaining']=$r['remaining'];
        $j['status']=$r['state']==='complete'?'scanned':'running';$j['notice']=$j['status']==='scanned'?'Scansione terminata; verifica conclusiva ancora necessaria.':'Lotto confermato.';
        return $j;
    }
    public static function control(array $j,string $op): array {
        if($op==='pause'&&in_array($j['status'],['running','scanned'],true)){$j['resume_status']=$j['status'];$j['status']='paused';$j['notice']='In pausa.';}
        elseif($op==='resume'&&$j['status']==='paused'){$j['status']=$j['resume_status']??'running';unset($j['resume_status']);$j['notice']='Ripresa autorizzata.';}
        else throw new InvalidArgumentException();return $j;
    }
    public static function finish(array $j,array $p): array {
        if($j['status']!=='scanned')throw new LogicException();
        $j['parity']=$p;$j['status']='finished';$j['notice']='Confronto live concluso: non autorizza il cutover.';return $j;
    }
    public static function publicView(array $j): array {
        return array_intersect_key($j,array_flip(['until','status','examined','copied','identical','skipped','batches','total','remaining','parity','notice']));
    }
}
