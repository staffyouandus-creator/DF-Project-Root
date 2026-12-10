<?php
declare(strict_types=1);
require_once __DIR__.'/SqlDiscoveryRegistry.php';
require_once __DIR__.'/SqlPublicComparator.php';
/** Independent explicitly activated authority for remaining discovery domains.
 * Ordinary runtime rollback leaves this authority intact; never silently revert. */
final class DF_DiscoveryPersistence {
    public const GUARD='.df-discovery-sql';
    public const GUARD_BYTES="DF_DISCOVERY_SQL_V1\n";
    private const STATE='app/modules/search-engine/runtime/state/';
    private const PATHS=['browse_nodes'=>'creators-browse-nodes.json','marketplace_capabilities'=>'creators-capabilities.json','public_comparator'=>'public-comparators'];
    private const TABLES=['df_discovery_registry','df_public_comparator_cache','df_public_comparator_event_state','df_public_comparator_events'];
    private const LEDGER='{"schema":1,"authority":"mysql"}';
    private const AUDIT='runtime.discovery.authority.activate';
    private ?string $selectedMode=null;
    private ?DF_SqlDiscoveryRegistry $registry=null;
    private ?DF_SqlPublicComparator $comparator=null;
    public function __construct(private string $root,private Closure $connect,private Closure $admit){if(realpath($root)!==$root||is_link($root))throw new LogicException('Discovery ROOT invalid');}
    private static function same(array $a,array $b):bool{foreach(['dev','ino','size','mtime','ctime','mode','nlink'] as $k)if($a[$k]!==$b[$k])return false;return true;}
    private function dir(string $relative):string{$p=$this->root.'/'.$relative;if(realpath($p)!==$p||is_link($p)||!is_readable($p))throw new RuntimeException('Discovery directory unavailable');return $p;}
    private static function readOptional(string $dir,string $name,int $limit):?string{
        $p=$dir.'/'.$name;clearstatcache(true,$p);$s=@lstat($p);
        if(!$s){$list=scandir($dir);if($list===false||in_array($name,$list,true))throw new RuntimeException('Discovery source unavailable');return null;}
        if(($s['mode']&0170000)!==0100000||$s['nlink']!==1||$s['size']>$limit)throw new RuntimeException('Discovery source identity invalid');
        $f=@fopen($p,'rb');if(!$f)throw new RuntimeException('Discovery source unavailable');
        try{$a=fstat($f);$raw=stream_get_contents($f,$limit+1);$b=fstat($f);clearstatcache(true,$p);$c=@lstat($p);if(!$a||!$b||!$c||!self::same($s,$a)||!self::same($a,$b)||!self::same($b,$c)||!is_string($raw)||strlen($raw)!==$s['size'])throw new RuntimeException('Discovery source changed');return $raw;}finally{fclose($f);}
    }
    private function guard():bool{$raw=self::readOptional($this->dir('app/config'),self::GUARD,64);if($raw===null)return false;if($raw!==self::GUARD_BYTES)throw new RuntimeException('Discovery guard invalid');return true;}
    private function pdo():PDO{$pdo=($this->connect)();if(!$pdo instanceof PDO||$pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'||(int)$pdo->getAttribute(PDO::ATTR_ERRMODE)!==PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES)||$pdo->getAttribute(PDO::ATTR_PERSISTENT)||!$pdo->getAttribute(PDO::ATTR_AUTOCOMMIT)||$pdo->inTransaction())throw new RuntimeException('Discovery connection invalid');return $pdo;}
    private static function q(PDO $p,string $sql,array $args=[]):PDOStatement{$q=$p->prepare($sql);if(!$q->execute($args))throw new RuntimeException('Discovery SQL unavailable');return $q;}
    private static function rows(PDO $p,string $sql,array $args=[]):array{$q=self::q($p,$sql,$args);try{return $q->fetchAll(PDO::FETCH_NUM);}finally{$q->closeCursor();}}
    private static function tables(PDO $p):array{$rows=self::rows($p,"SELECT TABLE_NAME,ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('df_discovery_registry','df_public_comparator_cache','df_public_comparator_event_state','df_public_comparator_events')");usort($rows,static fn($a,$b)=>strcmp($a[0],$b[0]));return $rows;}
    private static function schema(PDO $p):void{
        if(self::tables($p)!==array_map(static fn($n)=>[$n,'InnoDB','BASE TABLE'],self::TABLES))throw new RuntimeException('Discovery schema incomplete');
        if(self::rows($p,"SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND EVENT_OBJECT_TABLE IN ('df_discovery_registry','df_public_comparator_cache','df_public_comparator_event_state','df_public_comparator_events','df_users_audit_log')"))throw new RuntimeException('Discovery schema triggers invalid');
        if(self::rows($p,"SELECT ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='df_users_audit_log'")!==[['InnoDB','BASE TABLE']])throw new RuntimeException('Discovery audit unavailable');
    }
    public function observe():string{
        try{$guard=$this->guard();$p=$this->pdo();$tables=self::tables($p);$audit=self::rows($p,'SELECT id FROM df_users_audit_log WHERE event_type=? LIMIT 1',[self::AUDIT]);
            if(!$guard&&!$tables&&!$audit)return 'legacy';if(!$guard||!$audit)throw new RuntimeException();self::schema($p);
            $rows=self::rows($p,"SELECT revision,payload,payload_sha256 FROM df_discovery_registry WHERE domain='authority'");
            if(count($rows)!==1||(int)$rows[0][0]!==1||$rows[0][1]!==self::LEDGER||!hash_equals(hash('sha256',self::LEDGER,true),$rows[0][2]))throw new RuntimeException();return 'mysql';
        }catch(Throwable){throw new RuntimeException('Discovery authority unavailable');}
    }
    public static function forPath(string $kind,string $path):?self{
        $root=realpath(dirname(__DIR__,2));if($root===false||!isset(self::PATHS[$kind]))throw new RuntimeException('Discovery path unavailable');
        $expected=$root.'/'.self::STATE.self::PATHS[$kind];
        if($path!==$expected){if(PHP_SAPI==='cli'&&!str_starts_with($path,$root.'/'))return null;throw new RuntimeException('Unexpected discovery path');}
        if(is_link($path))throw new RuntimeException('Discovery path identity invalid');
        require_once __DIR__.'/PortalWriterAdmission.php';
        static $instance=null;
        $instance??=new self($root,static function():PDO{require_once dirname(__DIR__).'/config/Config.php';require_once __DIR__.'/PortalRuntimeState.php';return DF_PortalRuntimeConnection::open();},static fn()=>DF_PortalWriterAdmission::allowed());
        return $instance->mode()==='legacy'?null:$instance;
    }
    private function mode():string{if(($this->admit)()!==true)throw new RuntimeException('Discovery writer not admitted');return $this->selectedMode??=$this->observe();}
    private function selected():bool{return $this->mode()==='mysql';}
    public function registry():DF_SqlDiscoveryRegistry{if(!$this->selected())throw new RuntimeException('Discovery SQL not selected');return $this->registry??=new DF_SqlDiscoveryRegistry($this->pdo(),fn()=>$this->selected());}
    public function comparator():DF_SqlPublicComparator{if(!$this->selected())throw new RuntimeException('Discovery SQL not selected');return $this->comparator??=new DF_SqlPublicComparator($this->pdo(),fn()=>$this->selected());}
    private function snapshot():array{
        $dir=$this->dir(rtrim(self::STATE,'/'));$out=[];$sources=[];
        foreach(['browse_nodes'=>'markets','marketplace_capabilities'=>'marketplaces'] as $kind=>$key){
            $raw=self::readOptional($dir,self::PATHS[$kind],2097152);$sources[$kind]=$raw===null?null:hash('sha256',$raw);
            $value=$raw===null?['version'=>1,$key=>[]]:json_decode($raw,true,64,JSON_THROW_ON_ERROR);
            if(!is_array($value))throw new RuntimeException('Discovery snapshot invalid');$out[$kind]=DF_SqlDiscoveryRegistry::canonical($kind,$value);
        }
        // Verified baseline has no comparator state. Never discard an active cooldown.
        $cmp=$dir.'/'.self::PATHS['public_comparator'];clearstatcache(true,$cmp);
        $names=scandir($dir);if($names===false)throw new RuntimeException('Discovery source inventory unavailable');
        if(in_array(self::PATHS['public_comparator'],$names,true)||file_exists($cmp)||is_link($cmp)){
            if(realpath($cmp)!==$cmp||is_link($cmp)||!is_dir($cmp))throw new RuntimeException('Comparator source invalid');
            $names=scandir($cmp);if($names===false||array_diff($names,['.','..']))throw new RuntimeException('Nonempty comparator state requires migration');
        }
        return ['rows'=>$out,'source_hashes'=>$sources,'digest'=>hash('sha256',serialize([$out,$sources]))];
    }
    private function check(int $actor,Closure $authorize,Closure $release):void{if($actor<1||$authorize($actor)!==true||$release()!==true)throw new LogicException('Discovery activation denied');DF_PortalWriterBarrier::assertExclusive($this->root);if(!$this->guard())throw new RuntimeException('Discovery guard missing');}
    public function preview(int $actor,Closure $authorize,Closure $release):array{
        $this->check($actor,$authorize,$release);$p=$this->pdo();self::schema($p);$s=$this->snapshot();
        $nodes=json_decode($s['rows']['browse_nodes'],true,64,JSON_THROW_ON_ERROR);$caps=json_decode($s['rows']['marketplace_capabilities'],true,64,JSON_THROW_ON_ERROR);
        return ['digest'=>$s['digest'],'browse_nodes'=>array_sum(array_map('count',$nodes['markets'])),'capabilities'=>count($caps['marketplaces']),'comparator_rows'=>0];
    }
    public function initialize(int $actor,string $digest,Closure $authorize,Closure $release):array{
        $this->check($actor,$authorize,$release);$p=$this->pdo();self::schema($p);$s=$this->snapshot();if(!hash_equals($s['digest'],$digest))throw new RuntimeException('Discovery preview stale');
        if(!$p->beginTransaction())throw new RuntimeException('Discovery activation unavailable');
        try{
            foreach(self::TABLES as $table)if(self::rows($p,'SELECT 1 FROM '.$table.' LIMIT 1 FOR UPDATE'))throw new RuntimeException('Discovery target not empty');
            if(self::rows($p,'SELECT id FROM df_users_audit_log WHERE event_type=? LIMIT 1 FOR UPDATE',[self::AUDIT]))throw new RuntimeException('Discovery activation already recorded');
            foreach($s['rows']+['authority'=>self::LEDGER] as $domain=>$raw){$q=self::q($p,'INSERT INTO df_discovery_registry(domain,revision,payload,payload_sha256) VALUES(?,1,?,?)',[$domain,$raw,hash('sha256',$raw,true)]);if($q->rowCount()!==1)throw new RuntimeException('Discovery seed unconfirmed');$q->closeCursor();}
            foreach($s['rows']+['authority'=>self::LEDGER] as $domain=>$raw){$r=self::rows($p,'SELECT payload,payload_sha256 FROM df_discovery_registry WHERE domain=?',[$domain]);if($r!==[[$raw,hash('sha256',$raw,true)]])throw new RuntimeException('Discovery seed readback mismatch');}
            $q=self::q($p,'INSERT INTO df_users_audit_log(user_id,event_at,event_type,details_json) VALUES(?,?,?,?)',[$actor,time(),self::AUDIT,json_encode(['schema'=>1,'domains'=>2,'comparator_rows'=>0,'source_digest'=>$digest],JSON_THROW_ON_ERROR)]);if($q->rowCount()!==1)throw new RuntimeException('Discovery audit unconfirmed');$q->closeCursor();
            $this->check($actor,$authorize,$release);if(!hash_equals($digest,$this->snapshot()['digest']))throw new RuntimeException('Discovery source changed');
            if(!$p->commit()||$this->observe()!=='mysql')throw new RuntimeException('Discovery activation unconfirmed');return ['status'=>'confirmed','mode'=>'mysql','digest'=>$digest];
        }catch(Throwable){if($p->inTransaction())$p->rollBack();throw new RuntimeException('Discovery activation unconfirmed; inspect before retry');}
    }
}
