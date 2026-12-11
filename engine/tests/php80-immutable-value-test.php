<?php
declare(strict_types=1);
$root=realpath($argv[1]);require_once $root.'/app/services/PortalSqlOperationalStateRepository.php';require_once $root.'/app/services/PortalCacheRepository.php';
$n=0;function ck($b,$label){global $n;if(!$b)throw new RuntimeException($label);$n++;}
function refused(Closure $f){try{$f();}catch(Error $e){ck(true,'immutable');return;}throw new RuntimeException('Unexpected mutation');}
$now=time();$v=new DF_PortalSqlStateValue('synthetic','budget','{}',$now,$now);
ck($v->key==='synthetic'&&$v->kind==='budget'&&$v->payload==='{}'&&$v->mtime===$now&&$v->copiedAt===$now,'value contract');ck(isset($v->key)&&!isset($v->unknown),'isset');ck($v->equals(new DF_PortalSqlStateValue('synthetic','budget','{}',$now,$now)),'CAS equality');
refused(function()use($v){$v->payload='altered';});refused(function()use($v){unset($v->key);});refused(function()use($v,$now){$v->__construct('other','budget','{}',$now,$now);});refused(function()use($v){$v->unknown=true;});
$e=new DF_PortalSqlStateException('busy');ck($e->reason==='busy'&&isset($e->reason),'exception contract');refused(function()use($e){$e->reason='changed';});refused(function()use($e){$e->__construct('changed');});
$raw=json_encode(['source'=>'creators-api','schema'=>4,'market'=>'IT','items'=>[],'fetched_at'=>$now],JSON_THROW_ON_ERROR);$s=DF_PortalCacheSnapshot::parse('portal-offers-v4-it.json',$raw,$now);
ck($s!==null&&$s->kind==='homepage'&&$s->market==='IT'&&$s->fetchedAt===$now&&$s->payload===$raw&&$s->key==='portal-offers-v4-it.json','snapshot getters');ck($s->expiresAt()===$now+3300&&hash_equals(hash('sha256',$raw,true),$s->checksum()),'snapshot checksum');refused(function()use($s){$s->market='DE';});refused(function()use($s){unset($s->payload);});
echo "PASS $n immutable operational/cache value contract assertions on PHP ".PHP_VERSION."\n";
