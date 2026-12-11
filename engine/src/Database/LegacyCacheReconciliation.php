<?php
declare(strict_types=1);
require_once __DIR__.'/RuntimeImportPlan.php';
require_once __DIR__.'/RuntimeSqlAccess.php';
require_once __DIR__.'/PortalWriterBarrier.php';
/** Read-only reconciliation. No mutation, no approval token, no file paths
 * or payloads in the report. Observations never authorize deletion. */
final class DF_LegacyCacheReconciliation {
    private const LIMIT=10000;
    private const MAX_FILE=4194304;
    private const MAX_TOTAL=16777216;
    public function __construct(private string $root,private PDO $pdo,private DF_RuntimeAuthority $authority){
        if(realpath($root)!==$root||is_link($root)||$pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'||(int)$pdo->getAttribute(PDO::ATTR_ERRMODE)!==PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(PDO::ATTR_PERSISTENT)||$pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES)||$pdo->inTransaction())throw new LogicException('Invalid observation context');
    }
    private function guard():array{
        DF_PortalWriterBarrier::assertExclusive($this->root);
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
        return ['stored_at'=>$at,'expires_at'=>$expires,'hash'=>hash('sha256',$canonical),'mtime'=>$a['mtime']];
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
    public function observe():array{
        $before=$this->guard();$now=time();$seen=0;$disk=0;$sql=0;
        $counts=array_fill_keys(['equal','newer_sql','missing_sql','conflict','recent','invalid_local','protected'],['files'=>0,'bytes'=>0]);
        $expired=0;
        foreach(['creators','suggestions'] as $name){
            $dir=$this->directory($name);
            foreach(new DirectoryIterator($dir) as $entry){
                if($entry->isDot())continue;
                if(++$seen>self::LIMIT)throw new RuntimeException('Inventory limit');
                $file=$entry->getFilename();
                if(!preg_match('/^([a-z0-9_-]+)-([a-f0-9]{64})\.json$/D',$file,$m)||!in_array($m[1],DF_RuntimeImportPlan::CACHE,true)||($m[1]==='autocomplete')!==($name==='suggestions')){
                    $counts['protected']['files']++;continue;
                }
                $path=$dir.'/'.$file;clearstatcache(true,$path);$st=@lstat($path);
                try{$identity=self::identity($st?:throw new RuntimeException('Stat unavailable'));}catch(Throwable $e){$counts['invalid_local']['files']++;continue;}
                $size=$identity['size'];
                if(($disk+=$size)>self::MAX_TOTAL)throw new RuntimeException('Local inspection limit');
                try{$f=self::file($path,$st,$now);}catch(Throwable $e){$counts['invalid_local']['files']++;$counts['invalid_local']['bytes']+=$size;continue;}
                if($f['expires_at']<=$now)$expired++;
                if(max($f['mtime'],$f['stored_at'])>$now-86400)$class='recent';
                else{
                    // SQL failure is never interpreted as an absent row.
                    $s=$this->row($m[1],$m[2],$now,$sql);
                    $class=$s===null?'missing_sql':($s['stored_at']>$f['stored_at']?'newer_sql':($s['stored_at']===$f['stored_at']&&$s['expires_at']===$f['expires_at']&&hash_equals($f['hash'],$s['hash'])?'equal':'conflict'));
                }
                $counts[$class]['files']++;$counts[$class]['bytes']+=$size;
            }
        }
        if($before!==$this->guard())throw new RuntimeException('Authority observation changed');
        return ['status'=>'observed','revision'=>$before['revision'],'counts'=>$counts,'expired_local'=>$expired,'deletion_authorized'=>false,'cooperative_fence_only'=>true];
    }
}
