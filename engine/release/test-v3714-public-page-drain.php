<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('GITHUB_ACTIONS')!=='true'||getenv('DF_V3714_DISPOSABLE_MYSQL')!=='YES')throw new RuntimeException('Disposable CI only');
require_once __DIR__.'/../src/Database/PublicPageCacheDrain.php';
$root=realpath($argv[1]??'');$temp=realpath(getenv('RUNNER_TEMP')?:'');
if(!$root||!$temp||!str_starts_with($root,$temp.'/')||basename($root)!=='df-public-page-drain-fixture'||scandir($root)!==['.','..'])throw new RuntimeException('Fresh isolated fixture required');
$parent=$root.'/app/modules/search-engine/runtime/state';
mkdir($parent,0700,true);
$dir=$parent.'/public-pages';$now=1700000000;$n=0;
function ck(bool $b,string $label):void{global $n;if(!$b)throw new RuntimeException('FAIL '.$label);$n++;}
function rejected(callable $fn,string $label):void{try{$fn();}catch(Throwable){ck(true,$label);return;}ck(false,$label);}
function writeEntry(string $p,int $at,array $data):void{file_put_contents($p,json_encode(['at'=>$at,'data'=>$data],JSON_THROW_ON_ERROR));}
ck(DF_PublicPageCacheDrain::inspect($root,$now)['state']==='absent','absent cache');
mkdir($dir,0700);
ck(DF_PublicPageCacheDrain::inspect($root,$now)['drained']===true,'empty cache');
$a=$dir.'/'.hash('sha256','market_pause:IT').'.json';
$b=$dir.'/'.hash('sha256','robots:www.amazon.it').'.json';
writeEntry($a,$now-86400,['reason'=>'page_http_failed']);
writeEntry($b,$now-1,['allowed'=>false]);
$h=[hash_file('sha256',$a),hash_file('sha256',$b)];$r=DF_PublicPageCacheDrain::inspect($root,$now);
ck($r['drained']===false&&$r['fresh']===2&&$r['not_before']===$now+86400,'conservative longest TTL');
ck($h===[hash_file('sha256',$a),hash_file('sha256',$b)],'no mutation');
ck(DF_PublicPageCacheDrain::inspect($root,$now+86400)['drained']===true,'expired only');
writeEntry($a,$now+1,['reason'=>'page_challenge']);
rejected(fn()=>DF_PublicPageCacheDrain::inspect($root,$now),'future timestamp');
writeEntry($a,$now-86401,['reason'=>'page_challenge']);
file_put_contents($b,'{');
rejected(fn()=>DF_PublicPageCacheDrain::inspect($root,$now),'invalid JSON');
writeEntry($b,$now-86401,['allowed'=>false]);
file_put_contents($dir.'/unknown.tmp','fixture');
rejected(fn()=>DF_PublicPageCacheDrain::inspect($root,$now),'unknown entry');
unlink($dir.'/unknown.tmp');
$linked=$dir.'/'.hash('sha256','link').'.json';symlink($a,$linked);
rejected(fn()=>DF_PublicPageCacheDrain::inspect($root,$now),'symlink entry');
unlink($linked);link($a,$linked);
rejected(fn()=>DF_PublicPageCacheDrain::inspect($root,$now),'hard-linked entry');
unlink($linked);
ck(DF_PublicPageCacheDrain::inspect($root,$now)['state']==='expired_only','stale files preserved');
ck(is_file($a)&&is_file($b),'no deletion');
rename($dir,$parent.'/test-original');
symlink($parent.'/test-original',$dir);
rejected(fn()=>DF_PublicPageCacheDrain::inspect($root,$now),'symlink directory');
echo "PASS $n read-only public-page drain assertions\n";
