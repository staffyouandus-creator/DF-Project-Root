<?php
declare(strict_types=1);
require_once __DIR__.'/RuntimeImportPlan.php';
require_once __DIR__.'/RuntimeSqlAccess.php';
require_once __DIR__.'/PortalWriterBarrier.php';
/** Laboratory candidate: bounded retirement of expired ordinary API cache only.
 * No HTTP entry, scheduler, DDL, token access, lock removal or implicit action.
 * A protected host must authenticate actor and obtain the exclusive writer fence.
 * The cooperative fence cannot exclude unrelated FTP/SSH or external writers. */
final class DF_ExpiredLegacyCacheRetirement {
    private const LIMIT=10000;
    private const MAX_FILE=4194304;
    private const MAX_TOTAL=16777216;
    private DF_RuntimeAuthority $authority;
    public function __construct(private string $root,private PDO $pdo,private Closure $authorize,private string $approvalKey){
        if(strlen($approvalKey)<32||realpath($root)!==$root||is_link($root)||$pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'||(int)$pdo->getAttribute(PDO::ATTR_ERRMODE)!==PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(PDO::ATTR_PERSISTENT)||$pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES)||!$pdo->getAttribute(PDO::ATTR_AUTOCOMMIT)||$pdo->inTransaction())throw new LogicException('Invalid observation context');
        // Observe the ledger and query cache rows through the very same PDO.
        // A different database cannot accidentally authorize SQL absence.
        $this->authority=new DF_RuntimeAuthority($root,static fn()=>$pdo,static fn()=>false);
    }
    private function guard(int $actor):array{
        DF_PortalWriterBarrier::assertExclusive($this->root);
        if($actor<1||($this->authorize)($actor)!==true||$this->pdo->inTransaction())throw new RuntimeException('Retirement not authorized');
        $a=$this->authority->observe();
        if($a['mode']!=='mysql')throw new RuntimeException('Runtime SQL authority required');
        return $a;
    }
    private function directory(string $name):string{
        $p=$this->root;
        foreach(explode('/','app/modules/search-engine/cache/'.$name) as $part){
            $p.='/'.$part;clearstatcache(true,$p);
            if(is_link($p)||!is_dir($p)||!is_readable($p)||realpath($p)!==$p)throw new RuntimeException('Cache directory unavailable');
        }
        return $p;
    }
    private static function identity(array $s):array{
        if(($s['mode']&0170000)!==0100000||$s['nlink']!==1||$s['size']<1||$s['size']>self::MAX_FILE)throw new RuntimeException('Invalid cache identity');
        $out=[];foreach(['dev','ino','size','mtime','ctime','mode','nlink'] as $k)$out[$k]=$s[$k];
        return $out;
    }
    private static function file(string $path,array $st,int $now):array{
        $a=self::identity($st);
        $fp=@fopen($path,'rb');if(!$fp)throw new RuntimeException('Unreadable file');
        try{
            if(self::identity(fstat($fp)?:throw new RuntimeException('Stat unavailable'))!==$a)throw new RuntimeException('File changed');
            $raw=stream_get_contents($fp,self::MAX_FILE+1);
            rewind($fp);$again=stream_get_contents($fp,self::MAX_FILE+1);
            clearstatcache(true,$path);$after=@lstat($path);
            if(!is_string($raw)||strlen($raw)!==$a['size']||$again!==$raw||!$after||self::identity($after)!==$a||self::identity(fstat($fp)?:throw new RuntimeException('Stat unavailable'))!==$a)throw new RuntimeException('File changed');
        }finally{fclose($fp);}
        $v=json_decode($raw,true,64,JSON_THROW_ON_ERROR);
        if(!is_array($v)||!array_key_exists('value',$v))throw new RuntimeException('Invalid envelope');
        $logical=array_key_exists('stored_at',$v);
        $at=$logical?$v['stored_at']:$a['mtime'];$expires=$v['expires_at']??null;
        if(count($v)!==($logical?3:2)||!is_int($at)||$at<1||$at>$now||$a['mtime']<1||$a['mtime']>$now||!is_int($expires)||$expires<=$at)throw new RuntimeException('Invalid cache times');
        DF_RuntimeImportPlan::noSecrets($v['value']);
        $canonical=json_encode(['expires_at'=>$expires,'value'=>$v['value']],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
        return ['stored_at'=>$at,'expires_at'=>$expires,'hash'=>hash('sha256',$canonical),'mtime'=>$a['mtime'],'identity'=>$a,'raw_sha256'=>hash('sha256',$raw)];
    }
    private function row(string $namespace,string $hex,int $now,int &$bytes):?array{
        $q=$this->pdo->prepare('SELECT stored_at,expires_at,CASE WHEN OCTET_LENGTH(payload)<=4194304 THEN payload ELSE NULL END AS payload,payload_sha256 FROM df_api_cache WHERE namespace=? AND key_hash=?');
        if(!$q||!$q->execute([$namespace,hex2bin($hex)]))throw new RuntimeException('SQL observation unavailable');
        try{$r=$q->fetch(PDO::FETCH_ASSOC);if($r!==false&&$q->fetch(PDO::FETCH_ASSOC)!==false)throw new RuntimeException('Duplicate SQL identity');}finally{$q->closeCursor();}
        if($r===false)return null;
        $at=(int)$r['stored_at'];$expires=(int)$r['expires_at'];$raw=$r['payload'];
        if($at<1||$at>$now||$expires<=$at||!is_string($raw)||!is_string($r['payload_sha256'])||!hash_equals(hash('sha256',$raw,true),$r['payload_sha256']))throw new RuntimeException('SQL cache integrity failure');
        if(($bytes+=strlen($raw))>self::MAX_TOTAL)throw new RuntimeException('SQL inspection limit');
        $v=json_decode($raw,true,64,JSON_THROW_ON_ERROR);
        if(!is_array($v)||array_keys($v)!==['expires_at','value']||$v['expires_at']!==$expires)throw new RuntimeException('Invalid SQL cache envelope');
        DF_RuntimeImportPlan::noSecrets($v['value']);
        return ['stored_at'=>$at,'expires_at'=>$expires,'hash'=>hash('sha256',$raw)];
    }

    private const RETENTION=86400;
    private const BATCH=100;
    private const APPROVAL_TTL=300;
    /** Internal plan only. No path, digest or payload is returned to the browser. */
    private function plan(int $actor,int $now):array{
        $before=$this->guard($actor);$seen=0;$disk=0;$sql=0;
        $eligible=[];$protected=0;$retained=0;
        foreach(['creators','suggestions'] as $name){
            $dir=$this->directory($name);
            foreach(new DirectoryIterator($dir) as $entry){
                if($entry->isDot())continue;
                if(++$seen>self::LIMIT)throw new RuntimeException('Inventory limit');
                $file=$entry->getFilename();
                if(!preg_match('/^([a-z0-9_-]+)-([a-f0-9]{64})\.json$/D',$file,$m)||!in_array($m[1],DF_RuntimeImportPlan::CACHE,true)||($m[1]==='autocomplete')!==($name==='suggestions')){
                    $protected++;continue;
                }
                $path=$dir.'/'.$file;clearstatcache(true,$path);
                $st=@lstat($path);$identity=self::identity($st?:throw new RuntimeException('Stat unavailable'));
                if(($disk+=$identity['size'])>self::MAX_TOTAL)throw new RuntimeException('Local inspection limit');
                $f=self::file($path,$st,$now);
                // Old logical expiry AND old filesystem/stored times. A recent,
                // malformed or non-allowlisted object is never a purge candidate.
                if(max($f['mtime'],$f['stored_at'],$f['expires_at'])>$now-self::RETENTION){$retained++;continue;}
                $row=$this->row($m[1],$m[2],$now,$sql);
                // This first conservative policy retires only expired cache for
                // which SQL absence has been confirmed; preserve even equal rows.
                if($row!==null){$retained++;continue;}
                $eligible[$name.'/'.$file]=['namespace'=>$m[1],'key'=>$m[2],'file'=>$f];
            }
        }
        ksort($eligible,SORT_STRING);
        $total=count($eligible);$batch=array_slice($eligible,0,self::BATCH,true);
        if($before!==$this->guard($actor))throw new RuntimeException('Authority observation changed');
        return ['authority'=>$before,'total'=>$total,'retained'=>$retained,'protected'=>$protected,'batch'=>$batch];
    }
    private function token(int $actor,int $until,array $plan):string{
        return hash_hmac('sha256',json_encode(['retire-expired-ordinary-cache-v1',$actor,$until,$plan],JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES),$this->approvalKey);
    }
    public function preview(int $actor):array{
        $now=time();$plan=$this->plan($actor,$now);$until=$now+self::APPROVAL_TTL;
        $bytes=0;foreach($plan['batch'] as $item)$bytes+=$item['file']['identity']['size'];
        return ['status'=>'preview','revision'=>$plan['authority']['revision'],'eligible'=>$plan['total'],'batch_files'=>count($plan['batch']),'batch_bytes'=>$bytes,'retained'=>$plan['retained'],'protected'=>$plan['protected'],'valid_until'=>$until,'approval'=>$plan['batch']?$this->token($actor,$until,$plan):null,'deletion_executed'=>false];
    }
    /** Explicit confirmation only. Fresh plan, per-file identity and SQL recheck.
     * Filesystem deletion is not transactional: report partial/unconfirmed and
     * require a new observation, never replay automatically. */
    public function execute(int $actor,int $until,string $approval):array{
        $now=time();
        if($until<$now||$until>$now+self::APPROVAL_TTL||!preg_match('/^[a-f0-9]{64}$/D',$approval))throw new InvalidArgumentException('Invalid retirement approval');
        $plan=$this->plan($actor,$now);
        if(!$plan['batch']||!hash_equals($this->token($actor,$until,$plan),$approval))throw new RuntimeException('Retirement plan changed');
        $removed=0;$bytes=0;$sql=0;
        try{
            foreach($plan['batch'] as $relative=>$item){
                if(time()>$until||$this->guard($actor)!==$plan['authority'])throw new RuntimeException('Retirement authorization changed');
                [$dir,$name]=explode('/',$relative,2);
                $path=$this->directory($dir).'/'.$name;
                clearstatcache(true,$path);$st=@lstat($path);
                $fresh=self::file($path,$st?:throw new RuntimeException('Stat unavailable'),time());
                if($fresh!==$item['file']||max($fresh['mtime'],$fresh['stored_at'],$fresh['expires_at'])>time()-self::RETENTION||$this->row($item['namespace'],$item['key'],time(),$sql)!==null)throw new RuntimeException('Retirement source changed');
                // No file supplied by the caller. Recheck parent and inode
                // immediately before unlink while all cooperative writers stop.
                if($this->guard($actor)!==$plan['authority']||$this->directory($dir).'/'.$name!==$path)throw new RuntimeException('Retirement fence changed');
                clearstatcache(true,$path);$last=@lstat($path);
                if(!$last||self::identity($last)!==$fresh['identity']||!@unlink($path))throw new RuntimeException('Retirement outcome unconfirmed');
                $removed++;$bytes+=$fresh['identity']['size'];
                clearstatcache(true,$path);
                $names=scandir(dirname($path));
                if($names===false||in_array($name,$names,true))throw new RuntimeException('Retirement readback unconfirmed');
            }
            if($this->guard($actor)!==$plan['authority'])throw new RuntimeException('Retirement authority changed');
            return ['status'=>'confirmed','removed'=>$removed,'bytes'=>$bytes,'requires_fresh_observation'=>true];
        }catch(Throwable $e){
            return ['status'=>'partial_or_unconfirmed','removed_observed'=>$removed,'bytes_observed'=>$bytes,'requires_fresh_observation'=>true];
        }
    }
}
