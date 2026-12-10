<?php
declare(strict_types=1);
/** Request-scoped selector. The SQL ledger, not the guard file, owns the mode.
 * The guard is a permanent fail-closed provisioning sentinel. No DDL here. */
final class DF_RuntimeAuthority {
    public const GUARD='.df-runtime-sql-ledger';
    public const GUARD_BYTES="DF_RUNTIME_SQL_V1\n";
    private ?array $selected=null;
    public function __construct(private string $root,private Closure $connect,private Closure $admit){}
    private function guard():bool {
        $dir=$this->root.'/app/config';$path=$dir.'/'.self::GUARD;
        if(!is_dir($dir)||is_link($dir)||!is_readable($dir)||!is_executable($dir))throw new RuntimeException('Runtime authority unavailable');
        clearstatcache(true,$path);$st=@lstat($path);
        if($st===false){$names=scandir($dir);if($names===false||in_array(self::GUARD,$names,true))throw new RuntimeException('Runtime authority guard unavailable');return false;}
        if(($st['mode']&0170000)!==0100000||$st['nlink']!==1||$st['size']!==strlen(self::GUARD_BYTES))throw new RuntimeException('Runtime authority guard invalid');
        $fp=@fopen($path,'rb');if(!$fp)throw new RuntimeException('Runtime authority guard unavailable');
        try{$a=fstat($fp);$raw=stream_get_contents($fp,64);$b=fstat($fp);clearstatcache(true,$path);$c=@lstat($path);
            if(!$a||!$b||!$c||$raw!==self::GUARD_BYTES)throw new RuntimeException('Runtime authority guard invalid');
            foreach(['dev','ino','size','mtime','ctime','nlink','mode'] as $k)if($st[$k]!==$a[$k]||$a[$k]!==$b[$k]||$b[$k]!==$c[$k])throw new RuntimeException('Runtime authority guard changed');
            return true;
        }finally{fclose($fp);}
    }
    public function assertProvisioned():void{if(!$this->guard())throw new RuntimeException('Runtime authority guard missing');}
    private static function rows(PDO $pdo,string $sql):array {
        $q=$pdo->query($sql);if(!$q)throw new RuntimeException('Runtime authority unavailable');try{return $q->fetchAll(PDO::FETCH_ASSOC);}finally{$q->closeCursor();}
    }
    /** Confirmed unprovisioned is legacy. Missing/unavailable after provisioning is NOT legacy. */
    public function observe():array {
        try{
            $guard=$this->guard();$pdo=($this->connect)();
            if(!$pdo instanceof PDO||$pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'||(int)$pdo->getAttribute(PDO::ATTR_ERRMODE)!==PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(PDO::ATTR_PERSISTENT)||$pdo->inTransaction())throw new RuntimeException('Runtime authority connection invalid');
            $tables=self::rows($pdo,"SELECT ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='df_runtime_authority'");
            if(!$tables&&!$guard){
                // The activation audit is an independent backstop if a guard or table is accidentally removed.
                if(self::rows($pdo,"SELECT id FROM df_users_audit_log WHERE event_type='runtime.authority.activate' LIMIT 1"))throw new RuntimeException('Runtime authority ledger missing');
                return ['mode'=>'legacy','revision'=>0];
            }
            if(!$guard||$tables!==[['ENGINE'=>'InnoDB','TABLE_TYPE'=>'BASE TABLE']])throw new RuntimeException('Runtime authority provisioning inconsistent');
            $rows=self::rows($pdo,'SELECT id,schema_version,authority,revision FROM df_runtime_authority ORDER BY id LIMIT 2');
            if(count($rows)!==1||(int)$rows[0]['id']!==1||(int)$rows[0]['schema_version']!==1||!in_array($rows[0]['authority'],['legacy','mysql'],true)||!preg_match('/^[1-9][0-9]{0,17}$/D',(string)$rows[0]['revision']))throw new RuntimeException('Runtime authority ledger invalid');
            return ['mode'=>$rows[0]['authority'],'revision'=>(int)$rows[0]['revision']];
        }catch(Throwable $e){throw new RuntimeException('Runtime authority unavailable');}
    }
    /** A mode may be cached only after admission to the stable shared writer fence. */
    public function selected():array {
        if(($this->admit)()!==true)throw new RuntimeException('Runtime writer not admitted');
        return $this->selected??=$this->observe();
    }
    public function mysql():bool{return $this->selected()['mode']==='mysql';}
}
/** Central factory; no constructor can silently fall back after selecting MySQL.
 * Explicitly bind this factory only to actual application paths. */
final class DF_RuntimeSqlAccess {
    private ?DF_PortalSqlOperationalStateRepository $budget=null;
    private ?DF_SqlDiagnosticCounter $diagnostics=null;
    private ?DF_SqlRequestProtection $protection=null;
    private ?DF_SqlApiCache $cache=null;
    private ?DF_CreatorsTokenAuthority $tokenAuthority=null;
    public function __construct(private DF_RuntimeAuthority $authority,private Closure $connect){}
    public function mode():string{return $this->authority->selected()['mode'];}
    private static function normalized(string $path):string{
        if($path===''||$path[0]!=='/'||str_contains($path,"\0")||str_contains($path,'\\'))throw new InvalidArgumentException('Invalid runtime path');
        $parts=[];
        foreach(explode('/',$path) as $part){
            if($part===''||$part==='.')continue;
            if($part==='..'){if(!$parts)throw new InvalidArgumentException('Invalid runtime path');array_pop($parts);}
            else $parts[]=$part;
        }
        return '/'.implode('/',$parts);
    }
    /** Installed path: app/services/RuntimeSqlAccess.php. Only explicit CLI
     * fixture paths outside ROOT retain the standalone legacy test seam.
     * Every real path must be admitted and select authority before use. */
    public static function forPath(string $kind,string $path):?self{
        $root=realpath(dirname(__DIR__,2));
        if($root===false)throw new RuntimeException('Runtime root unavailable');
        $path=self::normalized($path);
        if(!str_starts_with($path,$root.'/')){
            if(PHP_SAPI==='cli')return null;
            throw new RuntimeException('Unexpected runtime path');
        }
        $state=$root.'/app/modules/search-engine/runtime/state/';
        $allowed=match($kind){
            'budget'=>$path===$state.'creators-budget.json',
            'rate'=>dirname($path).'/'===$state&&in_array(basename($path),['endpoint-rate-limit.json','compare-batch-rate-limit.json','provider-status-rate-limit.json','capabilities-rate-limit.json','browse-node-endpoint-rate-limit.json','suggestions-rate-limit.json'],true),
            'circuit'=>dirname($path).'/'===$state&&preg_match('/^creators-circuit-[a-z0-9_-]{1,12}\.json$/D',basename($path))===1,
            'cache'=>in_array($path,[$root.'/app/modules/search-engine/cache/creators',$root.'/app/modules/search-engine/cache/suggestions'],true),
            'fx'=>$path===$state.'ecb-eur-rates.json',
            'diagnostics'=>$path===$root.'/app/cache/portal-runtime-diagnostics.json',
            default=>false
        };
        if(!$allowed)throw new RuntimeException('Unexpected runtime path');
        $parent=$kind==='cache'?$path:dirname($path);
        if(is_link($path)||(file_exists($parent)&&realpath($parent)!==$parent))throw new RuntimeException('Invalid runtime path identity');
        require_once __DIR__.'/PortalWriterAdmission.php';
        static $instance=null;
        if($instance===null){
            $connect=static function():PDO{
                require_once dirname(__DIR__).'/config/Config.php';
                require_once __DIR__.'/PortalRuntimeState.php';
                return DF_PortalRuntimeConnection::open();
            };
            $authority=new DF_RuntimeAuthority($root,$connect,static fn()=>DF_PortalWriterAdmission::allowed());
            $instance=new self($authority,$connect);
        }
        $instance->mode();
        return $instance;
    }
    public function budget():?DF_PortalSqlOperationalStateRepository {
        if(!$this->authority->mysql())return null;
        if(!class_exists('DF_PortalSqlOperationalStateRepository',false))require_once __DIR__.'/PortalSqlOperationalStateRepository.php';
        return $this->budget??=new DF_PortalSqlOperationalStateRepository($this->connect,null,fn()=>$this->authority->mysql());
    }
    public function diagnostics():?DF_SqlDiagnosticCounter {
        if(!$this->authority->mysql())return null;
        if(!class_exists('DF_SqlDiagnosticCounter',false))require_once __DIR__.'/SqlDiagnosticCounter.php';
        return $this->diagnostics??=new DF_SqlDiagnosticCounter(($this->connect)(),fn()=>$this->authority->mysql());
    }
    public function protection():?DF_SqlRequestProtection {
        if(!$this->authority->mysql())return null;
        if(!class_exists('DF_SqlRequestProtection',false))require_once __DIR__.'/SqlRequestProtection.php';
        return $this->protection??=new DF_SqlRequestProtection(($this->connect)(),fn()=>$this->authority->mysql());
    }
    /** Independent from ordinary runtime SQL/legacy selection.
     * Only the canonical Creators cache directory is eligible. */
    public function tokensForCachePath(string $path):?DF_SqlCreatorsTokenCache{
        $root=realpath(dirname(__DIR__,2));
        if($root===false)throw new RuntimeException('Runtime root unavailable');
        $path=self::normalized($path);
        if($path===$root.'/app/modules/search-engine/cache/suggestions')return null;
        if($path!==$root.'/app/modules/search-engine/cache/creators'){
            if(PHP_SAPI==='cli'&&!str_starts_with($path,$root.'/'))return null;
            throw new RuntimeException('Unexpected token cache path');
        }
        require_once __DIR__.'/CreatorsTokenAuthority.php';
        $this->tokenAuthority??=new DF_CreatorsTokenAuthority($root,$this->connect,static fn()=>DF_PortalWriterAdmission::allowed(),static fn()=>DF_CreatorsTokenAuthority::bootstrapMaster());
        return $this->tokenAuthority->repository();
    }
    public function cache():?DF_SqlApiCache {
        if(!$this->authority->mysql())return null;
        if(!class_exists('DF_SqlApiCache',false))require_once __DIR__.'/SqlApiCache.php';
        return $this->cache??=new DF_SqlApiCache(($this->connect)(),fn()=>$this->authority->mysql());
    }
}
