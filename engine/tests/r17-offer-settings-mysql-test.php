<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('DF_R17_DISPOSABLE_MYSQL')!=='YES')throw new RuntimeException('Disposable opt-in required');
$root=$argv[1]??throw new RuntimeException('Fixture root required');require $root.'/app/services/PortalOperationalConfigShadow.php';require __DIR__.'/../src/Database/OfferSettingsLab.php';
function connect():PDO{return new PDO('mysql:host=127.0.0.1;port=3306;dbname=df_r17_ci;charset=utf8mb4',getenv('DF_R17_MYSQL_USER'),getenv('DF_R17_MYSQL_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);}
$n=0;function ck(bool $b,string $label):void{global $n;if(!$b)throw new RuntimeException($label);$n++;}
function throws(callable $fn,string $label):void{try{$fn();}catch(Throwable){ck(true,$label);return;}throw new RuntimeException($label);}
$p=connect();$a=new DF_OfferSettingsLab($p);$b=new DF_OfferSettingsLab(connect());
$p->exec('CREATE TABLE df_r17_lab_offer_scope(id TINYINT UNSIGNED PRIMARY KEY,revision BIGINT UNSIGNED NOT NULL,payload_sha256 BINARY(32) NULL) ENGINE=InnoDB');
$p->exec("CREATE TABLE df_r17_lab_offer_setting(scope_id TINYINT UNSIGNED NOT NULL,setting_key VARBINARY(64) NOT NULL,value_type ENUM('bool','int') NOT NULL,value_int BIGINT NOT NULL,PRIMARY KEY(scope_id,setting_key),FOREIGN KEY(scope_id) REFERENCES df_r17_lab_offer_scope(id)) ENGINE=InnoDB");
$p->exec('CREATE TABLE df_r17_lab_offer_revision(revision BIGINT UNSIGNED PRIMARY KEY,actor_id BIGINT UNSIGNED NOT NULL,payload VARBINARY(4096) NOT NULL,payload_sha256 BINARY(32) NOT NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB');
$p->exec('INSERT INTO df_r17_lab_offer_scope VALUES (1,0,NULL)');
ck($a->read()===['revision'=>0,'values'=>[]],'empty before import');
$v=['economy_mode'=>true,'max_homepage_products'=>50,'min_market_refresh_interval_seconds'=>0];$r=$a->replace(0,$v,1);ck($r['revision']===1,'first commit');ck($b->read()===$r,'same SQL data second connection');ck($r['values']['economy_mode']===true&&$r['values']['min_market_refresh_interval_seconds']===0,'type fidelity');ck(!array_key_exists('min_saving_percent',$r['values']),'missing override preserved');
ck($a->replace(1,array_reverse($v,true),1)===$r,'same canonical no new revision');ck((int)$p->query('SELECT COUNT(*) FROM df_r17_lab_offer_revision')->fetchColumn()===1,'no-op audit unchanged');
throws(fn()=>$b->replace(0,$v,2),'stale writer rejected');throws(fn()=>$a->replace(1,['economy_mode'=>1],1),'invalid type rejected');throws(fn()=>$a->replace(1,['max_homepage_products'=>51],1),'invalid bounds rejected');throws(fn()=>$a->replace(1,['snapshot_storage'=>'mysql'],1),'authority key rejected');throws(fn()=>$a->replace(1,['secret'=>'not permitted'],1),'unknown key rejected');ck($a->read()===$r,'invalid writes leave state');
$v['economy_mode']=false;$r2=$a->replace(1,$v,2);ck($r2['revision']===2&&$r2['values']['economy_mode']===false,'false preserved');throws(fn()=>$b->replace(1,$v,1),'second stale writer rejected');
$history=$p->query('SELECT actor_id,payload,payload_sha256 FROM df_r17_lab_offer_revision ORDER BY revision')->fetchAll();ck(count($history)===2&&(int)$history[1]['actor_id']===2,'audit actor/revision');foreach($history as $row)ck(hash_equals($row['payload_sha256'],hash('sha256',$row['payload'],true)),'history hash');
$p->exec("UPDATE df_r17_lab_offer_setting SET value_int=1 WHERE setting_key='economy_mode'");throws(fn()=>$a->read(),'corrupt hash fails closed');throws(fn()=>$a->replace(2,$v,1),'corrupt source cannot be overwritten');$p->exec("UPDATE df_r17_lab_offer_setting SET value_int=0 WHERE setting_key='economy_mode'");ck($b->read()===$r2,'fixture repair only');
$p->exec('INSERT INTO df_r17_lab_offer_revision SELECT 3,actor_id,payload,payload_sha256,created_at FROM df_r17_lab_offer_revision WHERE revision=2');
$v['max_homepage_products']=49;throws(fn()=>$a->replace(2,$v,1),'audit failure rolls back');ck($b->read()===$r2,'no partial state after transaction failure');
echo "PASS $n isolated MySQL offer-settings repository assertions\n";
