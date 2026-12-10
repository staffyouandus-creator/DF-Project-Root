<?php
declare(strict_types=1);
/** Exercise the real commercial cache writer and bounded expiry on disposable MySQL.
 * No runtime registration or schema changes to production. */
if(PHP_SAPI!=='cli'||getenv('DF_R17_DISPOSABLE_MYSQL')!=='YES')throw new RuntimeException('Disposable MySQL required');
$root=realpath($argv[1]??'');
if($root===false||basename($root)!=='r17-root')throw new RuntimeException('Isolated root required');
require_once $root.'/app/services/PortalDatabaseCacheRepository.php';
if(!is_dir($root.'/app/cache'))mkdir($root.'/app/cache',0700,true);
if(!DF_PortalWriterAdmission::admitCli($root))throw new RuntimeException('Writer admission missing');
$user=getenv('DF_R17_MYSQL_USER')?:'root';$password=getenv('DF_R17_MYSQL_PASSWORD')?:'root';
$options=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_PERSISTENT=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC];
$server=new PDO('mysql:host=127.0.0.1;port=3306',$user,$password,$options);
$db='df_cache_qa_'.bin2hex(random_bytes(6));
$server->exec('CREATE DATABASE '.$db);
$n=0;
function ck(bool $ok,string $label):void{global $n;if(!$ok)throw new RuntimeException($label);$n++;}
function refused(callable $fn,string $label):void{try{$fn();}catch(Throwable){ck(true,$label);return;}throw new RuntimeException($label);}
try{
 $connect=static fn()=>new PDO('mysql:host=127.0.0.1;port=3306;dbname='.$db,$user,$password,$options);
 $p=$connect();$q=$connect();
 $p->exec('CREATE TABLE df_cache_snapshots(cache_key VARBINARY(255) PRIMARY KEY,kind VARCHAR(16) NOT NULL,market CHAR(2) NOT NULL,fetched_at BIGINT UNSIGNED NOT NULL,expires_at BIGINT UNSIGNED NOT NULL,payload MEDIUMBLOB NOT NULL,payload_sha256 BINARY(32) NOT NULL,INDEX ix_expiry(expires_at,cache_key)) ENGINE=InnoDB');
 $a=new DF_PortalDatabaseCacheRepository($p);$b=new DF_PortalDatabaseCacheRepository($q);
 $now=1796800000;$key='portal-offers-v4-it.json';
 $make=static function(string $k,string $market,int $at,int $parseAt):DF_PortalCacheSnapshot{
    $raw=json_encode(['schema'=>4,'market'=>$market,'source'=>'creators-api','fetched_at'=>$at,'items'=>[]],JSON_THROW_ON_ERROR);
    $s=DF_PortalCacheSnapshot::parse($k,$raw,$parseAt);
    if($s===null)throw new RuntimeException('Invalid synthetic fixture');
    return $s;
 };
 $older=$make($key,'IT',$now-10,$now);
 $newer=$make($key,'IT',$now-5,$now);
 $a->put($older,$now);$b->put($newer,$now);
 ck($a->observe($key,$now)->payload===$newer->payload,'New generation visible across connections');
 $a->put($older,$now);
 ck($b->observe($key,$now)->payload===$newer->payload,'Late writer cannot overwrite a newer generation');
 $sameAtRaw=json_encode(['schema'=>4,'market'=>'IT','source'=>'creators-api','fetched_at'=>$now-5,'items'=>[],'fixture_marker'=>'different'],JSON_THROW_ON_ERROR);
 $sameAt=DF_PortalCacheSnapshot::parse($key,$sameAtRaw,$now);
 ck($sameAt!==null,'Alternate equal-generation payload valid');
 $a->put($sameAt,$now);
 ck($b->observe($key,$now)->payload===$newer->payload,'Equal-generation write cannot replace payload');
 $expired=$make('portal-offers-v4-de.json','DE',$now-3301,$now-3301);
 $a->put($expired,$now-3301);
 $expired2=$make('portal-offers-v4-fr.json','FR',$now-3302,$now-3302);
 $b->put($expired2,$now-3302);
 ck($a->read($expired->key,$now)===null&&$a->observe($expired->key,$now)->payload===$expired->payload,'Expired observation retains generation but read misses');
 ck($b->purgeExpired($now,1)===1,'Expiry purge capped to requested batch');
 ck($a->observe($expired2->key,$now)===null&&$a->observe($expired->key,$now)!==null,'Oldest expiry is purged first');
 ck($a->purgeExpired($now,1)===1&&$b->observe($expired->key,$now)===null,'Remaining expired row purged');
 ck($a->purgeExpired($now,1)===0&&$b->observe($key,$now)->payload===$newer->payload,'Current generation survives maintenance');
 refused(fn()=>$a->purgeExpired($now,101),'Oversized purge refused');
 refused(fn()=>$a->put($expired,$now),'Expired payload cannot be reinserted');
 $p->exec("UPDATE df_cache_snapshots SET payload_sha256=REPEAT('x',32) WHERE market='IT'");
 refused(fn()=>$b->observe($key,$now),'Corrupt live generation distinguished from a cache miss');
 ck($b->read($key,$now)===null,'Legacy read contract still returns miss for corrupt row');
 echo "PASS $n commercial cache generation and bounded expiry assertions\n";
}finally{$server->exec('DROP DATABASE '.$db);}
