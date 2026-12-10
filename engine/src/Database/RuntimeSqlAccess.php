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
    public function __construct(private DF_RuntimeAuthority $authority,private Closure $connect){}
    public function budget():?DF_PortalSqlOperationalStateRepository {
        if(!$this->authority->mysql())return null;
        return $this->budget??=new DF_PortalSqlOperationalStateRepository($this->connect,null,fn()=>$this->authority->mysql());
    }
    public function diagnostics():?DF_SqlDiagnosticCounter {
        if(!$this->authority->mysql())return null;
        return $this->diagnostics??=new DF_SqlDiagnosticCounter(($this->connect)(),fn()=>$this->authority->mysql());
    }
    public function protection():?DF_SqlRequestProtection {
        if(!$this->authority->mysql())return null;
        return $this->protection??=new DF_SqlRequestProtection(($this->connect)(),fn()=>$this->authority->mysql());
    }
    public function cache():?DF_SqlApiCache {
        if(!$this->authority->mysql())return null;
        return $this->cache??=new DF_SqlApiCache(($this->connect)(),fn()=>$this->authority->mysql());
    }
}
