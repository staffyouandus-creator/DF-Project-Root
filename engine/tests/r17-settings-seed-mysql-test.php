<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('DF_R17_DISPOSABLE_MYSQL')!=='YES')throw new RuntimeException('Disposable opt-in required');
$root=$argv[1]??throw new RuntimeException('Fixture root required');
require_once $root.'/app/modules/admin/AdminSettingsSeed.php';
$p=new PDO('mysql:host=127.0.0.1;port=3306;dbname=df_r17_ci;charset=utf8mb4',getenv('DF_R17_MYSQL_USER'),getenv('DF_R17_MYSQL_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
if($p->query('SELECT DATABASE()')->fetchColumn()!=='df_r17_ci'||DF_AdminSettingsMigration::schema($p)!=='missing')throw new RuntimeException('Fresh disposable settings schema required');
$n=0;function ck(bool $b,string $label):void{global $n;if(!$b)throw new RuntimeException($label);$n++;}
function throws(callable $fn,string $label):void{try{$fn();}catch(Throwable){ck(true,$label);return;}throw new RuntimeException($label);}
$hex=str_repeat('a',64);$actor=1;$map=['offers'=>['economy_mode'=>true,'snapshot_storage'=>'mirror'],'provider'=>['mode'=>'hybrid','creators'=>['budget'=>['max_tpd'=>0],'private_fixture'=>'SECRET_NEVER_RETURNED']]];
$source=static function($d)use(&$map){return $map[$d];};
$preview=static fn()=>DF_AdminSettingsSeed::preview($p,$source,$hex,$actor);
$exec=static fn($op,$t,$id=1)=>DF_AdminSettingsSeed::execute($p,$source,$hex,$id,$op,$t);
$v=$preview();ck($v['schema']==='missing'&&$v['control']['action']==='prepare','prepare eligible');ck(!str_contains(json_encode($v),'SECRET_NEVER_RETURNED'),'no residual values');ck(DF_AdminSettingsMigration::schema($p)==='missing','GET no DDL');
ck($exec('prepare',$v['control']['ticket'],2)==='stale','ticket bound to actor');ck($exec('import',$v['control']['ticket'])==='stale','ticket bound to operation');
$map['offers']['economy_mode']=false;ck($exec('prepare',$v['control']['ticket'])==='stale'&&DF_AdminSettingsMigration::schema($p)==='missing','changed source refuses DDL');$map['offers']['economy_mode']=true;
ck($exec('prepare',$preview()['control']['ticket'])==='prepared','create fixed schema and initialize');
$v=$preview();ck($v['schema']==='ready'&&$v['control']['action']==='import','import eligible');ck($v['domains']['offers']['sql']==='uninitialized'&&$v['domains']['provider']['sql']==='uninitialized','both empty');
$repo=new DF_SettingsRepository($p,static fn()=>true);
ck($exec('import',$v['control']['ticket'])==='imported','atomic import');
$o=$repo->read('offers');$pr=$repo->read('provider');ck($o===['revision'=>1,'values'=>['economy_mode'=>true]],'offers exact');ck($pr===['revision'=>1,'values'=>['creators.budget.max_tpd'=>0,'mode'=>'hybrid']],'provider exact');
ck($preview()['domains']['offers']['sql']==='identical'&&$preview()['domains']['provider']['sql']==='identical','verified readback');
ck((int)$p->query('SELECT COUNT(*) FROM df_settings_revisions')->fetchColumn()===2,'two revision rows');ck((int)$p->query("SELECT COUNT(*) FROM df_settings_revisions WHERE payload LIKE '%SECRET_NEVER_RETURNED%' OR payload LIKE '%snapshot_storage%'")->fetchColumn()===0,'no protected fields');
ck($exec('import',$v['control']['ticket'])==='stale','old ticket refused');ck($exec('import',$preview()['control']['ticket'])==='imported','idempotent repeat');ck((int)$p->query('SELECT COUNT(*) FROM df_settings_revisions')->fetchColumn()===2,'idempotent history');
$map['offers']['economy_mode']=false;$map['provider']['mode']='api';$v=$preview();ck($v['domains']['offers']['sql']==='different'&&$v['domains']['provider']['sql']==='different','explicit reimport after legacy edit');
$next=['offers'=>['economy_mode'=>false],'provider'=>['mode'=>'api']];throws(fn()=>$repo->stagePair(['offers'=>1,'provider'=>0],$next,1,static fn()=>true),'stale second scope');ck($repo->read('offers')===$o&&$repo->read('provider')===$pr,'no partial stale import');
throws(fn()=>$repo->stagePair(['offers'=>1,'provider'=>1],$next,1,static fn()=>false),'source changed precommit');ck($repo->read('offers')===$o&&$repo->read('provider')===$pr,'no partial changed source');
$p->exec("INSERT INTO df_settings_revisions(domain,revision,actor_id,payload,payload_sha256) SELECT domain,2,actor_id,payload,payload_sha256 FROM df_settings_revisions WHERE domain='provider' AND revision=1");
throws(fn()=>$exec('import',$v['control']['ticket']),'provider revision collision');ck($repo->read('offers')===$o&&$repo->read('provider')===$pr,'both rolled back on second failure');
$p->exec("DELETE FROM df_settings_revisions WHERE domain='provider' AND revision=2");
ck($exec('import',$preview()['control']['ticket'])==='imported','retry explicit reimport');ck($repo->read('offers')['revision']===2&&$repo->read('provider')['revision']===2,'both advanced');
$p->exec('CREATE TRIGGER df_seed_fixture BEFORE INSERT ON df_settings FOR EACH ROW SET NEW.value_json=NEW.value_json');ck($preview()['control']===null,'unexpected trigger blocks write');$p->exec('DROP TRIGGER df_seed_fixture');
$p->exec('ALTER TABLE df_settings ADD COLUMN fixture_extra INT NULL');ck($preview()['control']===null,'incompatible schema blocks write');$p->exec('ALTER TABLE df_settings DROP COLUMN fixture_extra');
$map['offers']=[];$map['provider']=[];ck($exec('import',$preview()['control']['ticket'])==='imported','empty overrides valid');ck($repo->read('offers')['values']===[]&&$repo->read('provider')['values']===[],'empty state verified');
// Only the three freshly-created fixture tables, never production.
$p->exec('DROP TABLE df_settings_revisions,df_settings,df_settings_scope');
ck(DF_AdminSettingsMigration::schema($p)==='missing','fresh fixture restored for pre-existing suite');
echo "PASS $n atomic candidate settings import assertions\n";
