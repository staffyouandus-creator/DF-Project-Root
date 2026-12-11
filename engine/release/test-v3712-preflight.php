<?php
declare(strict_types=1);
// Disposable regression only: execute the exact operator SQL, not a duplicate.
if(PHP_SAPI!=='cli'||getenv('GITHUB_ACTIONS')!=='true'||getenv('DF_FULL_ROOT_DISPOSABLE')!=='YES')throw new RuntimeException('CI fixture only');
$p=new PDO('mysql:host=127.0.0.1;port=3306;dbname=my_dealfinder;charset=utf8mb4','dfqa','dfqa-disposable-only',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_PERSISTENT=>false]);
if($p->query('SELECT DATABASE()')->fetchColumn()!=='my_dealfinder')throw new RuntimeException('Fixture database required');
$raw=file_get_contents(__DIR__.'/v3712-preflight.sql');
$sql=trim(preg_replace('/^--.*$/m','',$raw));
if(!preg_match('/^SELECT\b/i',$sql)||substr_count($sql,';')!==1)throw new RuntimeException('One read-only query required');
$p->exec('START TRANSACTION READ ONLY');
try{
 $q=$p->query($sql);$rows=$q->fetchAll(PDO::FETCH_ASSOC);$q->closeCursor();
 $names=['database_atteso','tabelle_runtime','autorita_runtime','registro_token','registro_discovery','audit_attivazioni'];
 if(count($rows)!==1||array_keys($rows[0])!==$names||$rows[0]!==array_fill_keys($names,'PASS'))throw new RuntimeException('Upgrade SQL preflight failed: '.json_encode($rows,JSON_THROW_ON_ERROR));
 echo "PASS 6 upgrade preflight checks on migrated fixture\n";
}finally{$p->exec('ROLLBACK');}
