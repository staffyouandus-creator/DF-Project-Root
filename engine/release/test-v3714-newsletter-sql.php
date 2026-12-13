<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('GITHUB_ACTIONS')!=='true'||getenv('DF_V3714_DISPOSABLE')!=='YES')throw new RuntimeException('Disposable CI only');
$root=realpath($argv[1]??'');$temp=realpath(getenv('RUNNER_TEMP')?:'');
if(!$root||!$temp||!str_starts_with($root,$temp.'/')||basename($root)!=='df-runtime-wiring-candidate')throw new RuntimeException('Isolated ROOT required');
define('DF_ROOT',$root);define('DF_INTERNAL',true);
require_once $root.'/app/services/Newsletter.php';
require_once $root.'/app/modules/admin/AdminNewsletterImport.php';
require_once $root.'/app/modules/admin/AdminLogMaintenance.php';
if(is_file($root.'/app/config/newsletter-db.local.php'))throw new RuntimeException('Unexpected fixture configuration');
foreach(['HOST'=>'127.0.0.1','NAME'=>'my_dealfinder','USER'=>'dfqa','PASSWORD'=>'dfqa-disposable-only','PORT'=>'3306'] as $k=>$v)putenv('DF_NEWSLETTER_DB_'.$k.'='.$v);
$p=DF_Newsletter::connection();
if($p->query('SELECT DATABASE()')->fetchColumn()!=='my_dealfinder'||$p->query('SELECT CURRENT_USER()')->fetchColumn()!=='dfqa@%')throw new RuntimeException('Unexpected fixture database');
if((int)$p->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('df_newsletter_subscribers','df_newsletter_audit')")->fetchColumn()!==0)throw new RuntimeException('Newsletter fixture must start absent');
$n=0;function ck(bool $b,string $label):void{global $n;if(!$b)throw new RuntimeException('FAIL '.$label);$n++;}
function rejected(callable $fn,string $label):void{try{$fn();}catch(Throwable){ck(true,$label);return;}ck(false,$label);}
ck(!DF_AdminNewsletterOperational::ready($p),'Missing schema observed without auto-provision');
/* Synthetic subscriber table follows the existing runtime SQL contract.
 * It is NOT a copy or certification of the live schema. Audit DDL is exact
 * from the reconstructed source. No DDL runs on a production database. */
$p->exec("CREATE TABLE df_newsletter_subscribers (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,email VARCHAR(254) NOT NULL,
 email_sha256 CHAR(64) NOT NULL UNIQUE,locale VARCHAR(8) NOT NULL,
 source_page VARCHAR(190) NOT NULL,consent_version VARCHAR(48) NOT NULL,
 status ENUM('active','unsubscribed') NOT NULL,unsubscribe_token CHAR(64) NOT NULL UNIQUE,
 consent_at DATETIME NOT NULL,created_at DATETIME NOT NULL,updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$sql=file_get_contents($root.'/app/modules/admin/schema/install-newsletter-audit.sql');
foreach(explode(';',preg_replace('/^--.*$/m','',$sql)) as $stmt)if(trim($stmt)!=='')$p->exec($stmt);
ck(DF_AdminNewsletterOperational::ready($p),'Existing audit DDL and synthetic subscriber schema ready');
$a=new PDO('mysql:host=127.0.0.1;port=3306;dbname=my_dealfinder;charset=utf8mb4','dfqa','dfqa-disposable-only',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
ck(DF_AdminLogMaintenance::sameDatabase($a,$p),'Separate connections to same schema recognized');
$none=new PDO('mysql:host=127.0.0.1;port=3306;charset=utf8mb4','dfqa','dfqa-disposable-only',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
ck(!DF_AdminLogMaintenance::sameDatabase($none,$p),'No selected schema cannot match');
rejected(fn()=>DF_Newsletter::subscribe($p,'fixture@example.invalid','it','/'),'Unadmitted writer rejected');
// The sanitized ROOT intentionally excludes all mutable runtime files.
if(!is_dir($root.'/app/cache')&&!mkdir($root.'/app/cache',0700,true))throw new RuntimeException('Fixture cache directory unavailable');
if(is_file($root.'/app/config/portal-writers.pause'))throw new RuntimeException('Unexpected fixture maintenance pause');
if(!is_file($root.'/app/cache/portal-writer-barrier.lock')&&!touch($root.'/app/cache/portal-writer-barrier.lock'))throw new RuntimeException('Fixture barrier unavailable');
ck(DF_PortalWriterAdmission::admitCli($root),'Real shared writer admission');
DF_Newsletter::subscribe($p,'Fixture@example.invalid','it','/');
DF_Newsletter::subscribe($p,'fixture@example.invalid','en','/search');
ck((int)$p->query('SELECT COUNT(*) FROM df_newsletter_subscribers')->fetchColumn()===1,'Idempotent subscription');
$token=$p->query('SELECT unsubscribe_token FROM df_newsletter_subscribers')->fetchColumn();
DF_Newsletter::unsubscribe($p,$token);
ck($p->query('SELECT status FROM df_newsletter_subscribers')->fetchColumn()==='unsubscribed','Opaque unsubscribe token');
$csv=$temp.'/df-newsletter-contract.csv';$at=gmdate('Y-m-d H:i:s',time()-60);
file_put_contents($csv,"email,consent_at,consent_version,locale,status\nfixture@example.invalid,$at,fixture-v1,it,active\nnew@example.invalid,$at,fixture-v1,de,active\nnew@example.invalid,$at,fixture-v1,de,active\n");
$data=DF_AdminNewsletterImport::parseFile($csv,time());$r=DF_AdminNewsletterImport::execute($p,$data,1);
ck($r===['inserted'=>1,'skipped'=>2],'CSV duplicate and existing subscriber preserved');
ck($p->query("SELECT status FROM df_newsletter_subscribers WHERE email='fixture@example.invalid'")->fetchColumn()==='unsubscribed','Import does not undo opt-out');
$f=DF_AdminNewsletterSupport::filters([]);
$report=DF_AdminNewsletterOperational::report($p,$f);
ck($report['summary']['total']===2&&$report['summary']['active']===1&&$report['summary']['unsubscribed']===1,'SQL summary counts');
$export=DF_AdminNewsletterOperational::execute($p,'export','all',null,$f,1,2);
ck(is_string($export)&&str_contains($export,'fixture@example.invalid')&&!str_contains($export,$token)&&!str_contains($export,'unsubscribe_token'),'CSV export excludes tokens');
$before=(int)$p->query('SELECT COUNT(*) FROM df_newsletter_audit')->fetchColumn();
rejected(fn()=>DF_AdminNewsletterOperational::execute($p,'delete','all',null,$f,1,99),'Stale expected selection rejected');
ck((int)$p->query('SELECT COUNT(*) FROM df_newsletter_subscribers')->fetchColumn()===2&&(int)$p->query('SELECT COUNT(*) FROM df_newsletter_audit')->fetchColumn()===$before,'Failed selection leaves rows and audit unchanged');
// Force a strict-mode audit INSERT failure without requiring global trigger privileges.
$p->exec("SET SESSION sql_mode='STRICT_ALL_TABLES'");
$p->exec('ALTER TABLE df_newsletter_audit ADD COLUMN fixture_required INT NOT NULL');
rejected(fn()=>DF_AdminNewsletterOperational::execute($p,'delete','all',null,$f,1,2),'Audit failure rolls back mutation');
ck((int)$p->query('SELECT COUNT(*) FROM df_newsletter_subscribers')->fetchColumn()===2,'Subscribers survive audit error');
$p->exec('ALTER TABLE df_newsletter_audit DROP COLUMN fixture_required');
DF_AdminNewsletterOperational::execute($p,'unsubscribe','all',null,$f,1,2);
ck((int)$p->query("SELECT COUNT(*) FROM df_newsletter_subscribers WHERE status='unsubscribed'")->fetchColumn()===2,'Admin unsubscribe SQL');
DF_AdminNewsletterOperational::execute($p,'delete','all',null,$f,1,2);
ck((int)$p->query('SELECT COUNT(*) FROM df_newsletter_subscribers')->fetchColumn()===0,'Admin delete SQL');
ck((int)$p->query('SELECT COUNT(*) FROM df_newsletter_audit')->fetchColumn()===$before+2,'Mutations and audit committed together');
unlink($csv);
echo "PASS $n Newsletter SQL contract assertions; isolated synthetic records only\n";
