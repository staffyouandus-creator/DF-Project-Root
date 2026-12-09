<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('DF_R17_DISPOSABLE_MYSQL')!=='YES')throw new RuntimeException('Disposable opt-in required');
$root=$argv[1]??throw new RuntimeException('Test root required');require_once $root.'/app/services/PortalSnapshotStorage.php';
$n=0;function ck(bool $b,string $label):void{global $n;if(!$b)throw new RuntimeException($label);$n++;}
function throws(callable $fn,string $label):void{try{$fn();}catch(Throwable){ck(true,$label);return;}throw new RuntimeException($label);}
$pdo=new PDO('mysql:host=127.0.0.1;port=3306;dbname=df_r17_ci;charset=utf8mb4',getenv('DF_R17_MYSQL_USER'),getenv('DF_R17_MYSQL_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
// Fresh disposable database for this job only. No DROP/TRUNCATE or existing-row cleanup.
$pdo->exec('CREATE TABLE df_cache_snapshots (cache_key VARBINARY(255) PRIMARY KEY NOT NULL,kind VARCHAR(16) NOT NULL,market CHAR(2) NOT NULL,fetched_at BIGINT UNSIGNED NOT NULL,expires_at BIGINT UNSIGNED NOT NULL,payload MEDIUMBLOB NOT NULL,payload_sha256 BINARY(32) NOT NULL) ENGINE=InnoDB');
$dir=sys_get_temp_dir().'/df-r17-sql-'.bin2hex(random_bytes(6));mkdir($dir,0700);register_shutdown_function(static function()use($dir){foreach(glob($dir.'/*') as $f)unlink($f);rmdir($dir);});
$now=1796800000;$key='portal-offers-v4-it.json';$path=$dir.'/'.$key;
$make=static fn(int $at):string=>json_encode(['schema'=>4,'market'=>'IT','source'=>'creators-api','fetched_at'=>$at,'items'=>[]],JSON_THROW_ON_ERROR);
$raw=$make($now-5);file_put_contents($path,'{"replica":"must not read"}');$hash=hash_file('sha256',$path);
$s=new DF_PortalSnapshotStorage($dir,'mysql',static fn()=>$pdo);ck($s->observeReadOnly($path,$now)===null,'no SQL row never falls back to file');
$put=$pdo->prepare('INSERT INTO df_cache_snapshots VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE fetched_at=VALUES(fetched_at),expires_at=VALUES(expires_at),payload=VALUES(payload),payload_sha256=VALUES(payload_sha256)');
$put->execute([$key,'homepage','IT',$now-5,$now-5+3300,$raw,hash('sha256',$raw,true)]);ck($s->observeReadOnly($path,$now)===json_decode($raw,true),'valid SQL row');ck(hash_file('sha256',$path)===$hash,'file replica unchanged');
$put->execute([$key,'homepage','IT',$now-5,$now-5+3300,$raw,str_repeat('x',32)]);throws(fn()=>$s->observeReadOnly($path,$now),'invalid hash does not turn into empty');
$old=$make($now-3301);$put->execute([$key,'homepage','IT',$now-3301,$now-1,$old,hash('sha256',$old,true)]);ck($s->observeReadOnly($path,$now)===null,'expired SQL row');
$put->execute([$key,'homepage','IT',$now-3301,$now-1,$old,str_repeat('x',32)]);throws(fn()=>$s->observeReadOnly($path,$now),'expired corrupted row fails closed');
$put->execute([$key,'homepage','IT',$now-5,$now-5+3300,$raw,hash('sha256',$raw,true)]);$before=$pdo->query('SELECT HEX(payload_sha256),fetched_at,expires_at FROM df_cache_snapshots')->fetchAll();$s->observeReadOnly($path,$now);ck($pdo->query('SELECT HEX(payload_sha256),fetched_at,expires_at FROM df_cache_snapshots')->fetchAll()===$before,'SQL metadata unchanged');
$down=new DF_PortalSnapshotStorage($dir,'mysql',static fn()=>throw new RuntimeException('database unavailable'));throws(fn()=>$down->observeReadOnly($path,$now),'database exception no fallback');// New catalog snapshot identities exercise the same strict SQL repository, with
// deliberately corrupt replicas and payload checks. No change to production data.
foreach ([['portal-category-v2-it-elettronica.json','categories','IT',2,'category','elettronica'],['portal-collection-v3-natale.json','collections','IT',3,'collection','natale'],['portal-category-v2-de-alt-collection-primary-natale-0123456789abcdef.json','alternatives','DE',2,'category','alt-collection-primary-natale-0123456789abcdef']] as [$k,$kind,$market,$schema,$field,$slug]) {
 $p=$dir.'/'.$k;file_put_contents($p,'{"replica":"never read"}');$h=hash_file('sha256',$p);
 ck($s->observeReadOnly($p,$now)===null,'missing '.$kind);
 $body=json_encode(['schema'=>$schema,'market'=>$market,'source'=>'creators-api','fetched_at'=>$now-5,$field=>$slug,'items'=>[]],JSON_THROW_ON_ERROR);
 $put->execute([$k,$kind,$market,$now-5,$now-5+3300,$body,hash('sha256',$body,true)]);
 ck($s->observeReadOnly($p,$now)===json_decode($body,true),'valid '.$kind);
 ck(hash_file('sha256',$p)===$h,'replica unchanged '.$kind);
 $put->execute([$k,$kind,$market,$now-5,$now-5+3300,$body,str_repeat('x',32)]);
 throws(fn()=>$s->observeReadOnly($p,$now),'corrupt '.$kind);
 $put->execute([$k,$kind,$market,$now-5,$now-5+3300,$body,hash('sha256',$body,true)]);
}
echo "PASS $n real MySQL R17 read-only assertions\n";
