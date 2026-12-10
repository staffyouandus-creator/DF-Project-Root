<?php
declare(strict_types=1);
/** Two real connections, deterministic commit between SELECT execution and fetch. */
if(PHP_SAPI!=='cli'||getenv('DF_R17_DISPOSABLE_MYSQL')!=='YES')throw new RuntimeException('Disposable MySQL required');
$root=realpath($argv[1]??'');
if(!$root||basename($root)!=='r17-root')throw new RuntimeException('Wrong fixture root');
if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
require_once $root.'/app/config/HeroCampaigns.php';
require_once $root.'/app/services/HeroCampaignRepository.php';
class DF_HeroInterleaveStatement extends PDOStatement {
    protected function __construct(private Closure $afterFetch){}
    public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array {
        $rows=parent::fetchAll($mode,...$args);
        ($this->afterFetch)($this->queryString);
        return $rows;
    }
}
$user=getenv('DF_R17_MYSQL_USER')?:'root';$password=getenv('DF_R17_MYSQL_PASSWORD')?:'root';
$options=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_PERSISTENT=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC];
$server=new PDO('mysql:host=127.0.0.1;port=3306',$user,$password,$options);
$db='df_r17_hero_ci';
$server->exec('DROP DATABASE IF EXISTS '.$db);$server->exec('CREATE DATABASE '.$db.' CHARACTER SET utf8mb4');
$n=0;function ck(bool $b,string $label):void{global $n;if(!$b)throw new RuntimeException($label);$n++;}
function refused(callable $f,string $label):void{try{$f();}catch(Throwable){ck(true,$label);return;}throw new RuntimeException('Accepted '.$label);}
try{
 $dsn='mysql:host=127.0.0.1;port=3306;dbname='.$db.';charset=utf8mb4';
 $writer=new PDO($dsn,$user,$password,$options);
 $reader=new PDO($dsn,$user,$password,$options);
 $writer->exec('CREATE TABLE df_users_audit_log(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id INT UNSIGNED NULL,event_at INT UNSIGNED NOT NULL,event_type VARCHAR(128) NOT NULL,details_json TEXT NULL) ENGINE=InnoDB');
 $repo=DF_HeroCampaignRepository::connect($writer);
 $lock='df_admin_test_'.substr(hash('sha256',$db),0,40);
 $q=$writer->prepare('SELECT GET_LOCK(?,0)');$q->execute([$lock]);ck((int)$q->fetchColumn()===1,'Writer admission');$q->closeCursor();
 $id='custom-'.str_repeat('a',24);
 $row=['slot'=>'HERO-01','image'=>'https://cdn.example.org/fixture.webp','enabled'=>true,'texts'=>['it'=>['heading'=>'Prima','description'=>'Prova','button'=>'Apri']],'shadow'=>'off','palette'=>'white','href'=>'/offerte/'];
 $legacy=[$id=>$row];$key=str_repeat('a',64);
 $source=static fn()=>$legacy;
 $repo->transition('activate',1,$key,$repo->preview(1,$key,$source)['token'],$source,static fn()=>false);
 $initial=$repo->snapshot();ck($initial['rows']===$legacy,'Imported original catalog');
 $hookCount=0;$armed=true;
 $after=static function(string $sql)use(&$hookCount,&$armed,$repo,$id):void{
     if(!$armed||!str_contains($sql,'df_hero_campaign_record')||!str_starts_with($sql,'SELECT '))return;
     // Only fire on the actual records read, not information_schema inspection.
     if(!str_contains($sql,'payload_json')||str_contains($sql,'information_schema'))return;
     $armed=false;$hookCount++;
     $repo->mutate(1,static function(array $rows)use($id):array{$rows[$id]['texts']['it']['heading']='Seconda';return [$rows,true];});
 };
 $reader->setAttribute(PDO::ATTR_STATEMENT_CLASS,[DF_HeroInterleaveStatement::class,[$after]]);
 $view=DF_HeroCampaignRepository::connect($reader);
 $old=$view->snapshot();
 ck($hookCount===1,'Committed edit between fetching and validation');
 ck($old===$initial,'Reader validates the original coherent generation');
 $new=$view->snapshot();ck($new['generation']===$initial['generation']+1&&$new['rows'][$id]['texts']['it']['heading']==='Seconda','Next read sees the committed generation');
 ck($view->read()===$new['rows'],'Public read contract unchanged');
 $writer->exec("UPDATE df_hero_campaign_state SET authority='file' WHERE id=1");
 refused(fn()=>$view->read(),'Read rejects file authority even if SQL has valid data');
 $writer->exec("UPDATE df_hero_campaign_state SET authority='mysql' WHERE id=1");
 $writer->exec("UPDATE df_hero_campaign_record SET row_sha256=REPEAT('x',32)");
 refused(fn()=>$view->read(),'Corrupted row refused');
 $writer->exec('UPDATE df_hero_campaign_record SET row_sha256=UNHEX(SHA2(payload_json,256))');
 ck($view->read()===$new['rows'],'Valid row recovery');
 $repo->mutate(1,static fn(array $rows)=>[[],true]);
 ck($view->read()===[]&&$view->snapshot()['generation']===$new['generation']+1,'Empty published catalog remains valid');
 echo "PASS $n HERO coherent-generation assertions\n";
}finally{$server->exec('DROP DATABASE '.$db);}
