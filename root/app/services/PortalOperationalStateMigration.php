<?php
declare(strict_types=1);
require_once __DIR__.'/PortalCacheRepository.php';
require_once __DIR__.'/PortalCacheInventory.php';
require_once __DIR__.'/PortalWriterAdmission.php';
/** Shadow copy only: file system remains authoritative, no lock cutover or file deletion. */
final class DF_PortalOperationalStateMigration {
    public const BATCH=100;
    private const LIMIT=10000;
    private const MAX_BYTES=65536;
    public static function kind(string $key): ?string {
        if(strlen($key)>255)return null;
        // Search state is outside app/cache; its SQL key is explicitly namespaced.
        if($key==='search:creators-budget.json')return 'budget';
        if($key==='portal-runtime-diagnostics.json')return 'diagnostics';
        if(preg_match('/^portal-refresh-(it|uk|de|fr|es|nl|pl)\.lock$/D',$key))return 'market_stamp';
        if(preg_match('/^portal-refresh-(it|uk|de|fr|es|nl|pl)\.lock\.fair\.json$/D',$key))return 'rotation';
        if($key==='portal-collection-v3-natale.json.keyword')return 'keyword';
        if($key==='portal-collection-v3-natale.json.node.retry')return 'retry';
        if(str_ends_with($key,'.retry')&&DF_PortalCacheSnapshot::identity(substr($key,0,-6))!==null)return 'retry';
        if(preg_match('/^portal-recovery-(it|uk|de|fr|es|nl|pl)-(?:category-main|collection-primary|collection-main|category|collection|offers|homepage|node)-[a-z0-9-]{1,70}\.json(?:\.gate)?$/D',$key))return str_ends_with($key,'.gate')?'gate':'recovery';
        return null;
    }
    /** Same 62-byte namespace for shadow and SQL CAS. Do not change deployed identities. */
    public static function sqlLockName(string $key): string {
        if(self::kind($key)===null)throw new InvalidArgumentException('Invalid operational key');
        return 'df_os_'.substr(hash('sha256','my_dealfinder:'.$key),0,56);
    }
    public static function valid(string $key,string $kind,string $raw): bool {
        if($kind!==self::kind($key)||strlen($raw)>self::MAX_BYTES)return false;
        if(in_array($kind,['market_stamp','keyword','retry'],true)&&preg_match('/^[0-9]{1,12}$/D',$raw))return true;
        if($kind==='diagnostics'){
            require_once __DIR__.'/PortalRuntimeDiagnostics.php';
            return DF_PortalRuntimeDiagnostics::validPayload($raw);
        }
        // Keep only the known operational budget envelope; never mirror credentials.
        if($kind==='budget')return self::validBudget($raw);
        // Empty market locks can exist before the first refresh; no timestamp to import.
        $v=json_decode($raw,true,64);if(!is_array($v))return false;
        if($kind==='retry')return is_int($v['next']??null)&&$v['next']>=0&&is_int($v['last']??null)&&$v['last']>=0&&is_int($v['cursor']??null)&&$v['cursor']>=0;
        if($kind==='rotation')return is_string($v['last_route']??null)&&is_array($v['waiting']??null);
        if(!in_array($kind,['gate','recovery'],true)||($v['schema']??null)!==1||!is_int($v['at']??null)||$v['at']<=0)return false;
        foreach(['market','kind','slug'] as $f)if(!is_string($v[$f]??null))return false;
        if(!in_array($v['market'],['IT','UK','DE','FR','ES','NL','PL'],true)||!in_array($v['kind'],['category','category-main','collection','collection-primary','collection-main','offers','homepage','node'],true)||!preg_match('/^[a-z0-9-]{1,70}$/D',$v['slug']))return false;
        if($key!=='portal-recovery-'.strtolower($v['market']).'-'.$v['kind'].'-'.$v['slug'].'.json'.($kind==='gate'?'.gate':''))return false;
        return $kind==='gate'?is_string($v['reason']??null)&&array_key_exists('next',$v)&&($v['next']===null||is_int($v['next'])):is_array($v['attempts']??null);
    }
    /** Stricter contract for SQL-authoritative commercial consumers. The
     * legacy shadow inventory remains compatible with its historical formats. */
    public static function validCommercial(string $key,string $kind,string $raw):bool {
        if(!self::valid($key,$kind,$raw))return false;
        if($kind==='retry'){
            $json=preg_match('/^portal-category-v2-(it|uk|de|fr|es|nl|pl)-alt-/D',$key)===1;
            return $json?is_array(json_decode($raw,true,64)):preg_match('/^[0-9]{1,12}$/D',$raw)===1;
        }
        return in_array($kind,['market_stamp','keyword','rotation','gate','recovery'],true);
    }
    private static function validBudget(string $raw): bool {
        $v=json_decode($raw,true,64);
        if(!is_array($v)||array_diff(array_keys($v),['day','day_count','last_at','updated_at','stats','group_fingerprint','group_usage','group_hold_until','history']))return false;
        $day=$v['day']??null;
        if(!is_string($day)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$day)||$day>gmdate('Y-m-d')
            ||!is_int($v['day_count']??null)||$v['day_count']<0)return false;
        [$year,$month,$date]=array_map('intval',explode('-',$day));
        $last=$v['last_at']??null;
        if(!checkdate($month,$date,$year)||(!is_int($last)&&!is_float($last))||!is_finite((float)$last)||(float)$last<0)return false;
        if(isset($v['updated_at'])&&(!is_int($v['updated_at'])||$v['updated_at']<0))return false;
        if(isset($v['stats'])&&!is_array($v['stats']))return false;
        if(isset($v['group_fingerprint'])&&!is_string($v['group_fingerprint']))return false;
        if(isset($v['group_usage'])&&!is_array($v['group_usage']))return false;
        if(isset($v['group_hold_until'])&&(!is_int($v['group_hold_until'])||$v['group_hold_until']<0))return false;
        if(isset($v['history'])&&!is_array($v['history']))return false;
        $scan=static function(array $node)use(&$scan):bool{
            foreach($node as $key=>$value){
                if(is_string($key)&&preg_match('/(?:client[_-]?secret|access[_-]?token|refresh[_-]?token|password|authorization)/i',$key))return false;
                if(is_array($value)&&!$scan($value))return false;
            }
            return true;
        };
        return $scan($v);
    }

    private static function physicalKey(string $key): string {
        return str_starts_with($key,'search:')?substr($key,7):$key;
    }

    /** Canonical SQL identity is unchanged; only the physical stamp name differs.
     * Never infer the source from file existence or accept a sidecar as a SQL key. */
    public static function stampPhysicalKey(string $key,string $source): string {
        if(self::kind($key)!=='market_stamp'||!in_array($source,['legacy','separated'],true))throw new InvalidArgumentException('Explicit canonical stamp mapping required');
        return $source==='legacy'?$key:substr($key,0,-5).'.stamp';
    }
    public static function assertSeparatedFixture(string $dir): void {
        $tmp=realpath(sys_get_temp_dir());
        if(PHP_SAPI!=='cli'||$tmp===false||realpath($dir)!==$dir||!is_dir($dir)||is_link($dir)||!str_starts_with($dir,$tmp.DIRECTORY_SEPARATOR)||(defined('DF_ROOT')&&$dir===realpath(DF_ROOT.'/app/cache')))
            throw new LogicException('Isolated temporary CLI fixture required');
    }
    /** Strict regular file, bounded bytes, stable inode and content. Not an atomic snapshot of all writers.
     * Separated source is fixture-only. Null is not proof of absence (empty, missing, invalid). */
    public static function read(string $dir,string $key,string $stampSource='legacy'): ?array {
        if(!in_array($stampSource,['legacy','separated'],true))throw new InvalidArgumentException('Explicit stamp source required');
        if($stampSource==='separated')self::assertSeparatedFixture($dir);
        $kind=self::kind($key);if($kind===null||is_link($dir))return null;
        $physical=self::physicalKey($key);
        if($kind==='market_stamp')$physical=self::stampPhysicalKey($key,$stampSource);
        $path=$dir.'/'.$physical;clearstatcache(true,$path);$s=@lstat($path);
        if(!is_array($s)||($s['mode']&0170000)!==0100000||$s['nlink']!==1||$s['size']<=0||$s['size']>self::MAX_BYTES)return null;
        $fp=@fopen($path,'rb');if($fp===false)return null;
        try{
            $a=fstat($fp);if(!is_array($a)||$a['dev']!==$s['dev']||$a['ino']!==$s['ino']||$a['size']!==$s['size'])return null;
            $raw=stream_get_contents($fp,self::MAX_BYTES+1);rewind($fp);$again=stream_get_contents($fp,self::MAX_BYTES+1);
            clearstatcache(true,$path);$b=@lstat($path);
            if(!is_array($b)||$b['dev']!==$s['dev']||$b['ino']!==$s['ino']||$b['size']!==$s['size']||$b['mtime']!==$s['mtime']||($stampSource==='separated'&&(($b['mode']&0170000)!==0100000||$b['nlink']!==1||$b['ctime']!==$s['ctime']))||!is_string($raw)||strlen($raw)!==$s['size']||$raw!==$again||!self::valid($key,$kind,$raw))return null;
            return ['kind'=>$kind,'raw'=>$raw,'hash'=>hash('sha256',$raw,true),'mtime'=>(int)$s['mtime']];
        }finally{fclose($fp);}
    }
    public static function schema(PDO $pdo): array {
        $r=['state'=>'unavailable','rows'=>null,'bytes'=>null];
        try{
            $e=$pdo->query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='df_cache_operational_state' AND TABLE_TYPE='BASE TABLE'")->fetchColumn();
            if($e===false){$r['state']='missing';return $r;}
            $cols=$pdo->query("SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='df_cache_operational_state'")->fetchAll(PDO::FETCH_ASSOC);
            $expected=['state_key'=>'varbinary(255)','kind'=>'varchar(16)','payload'=>'mediumblob','payload_sha256'=>'binary(32)','file_mtime'=>'bigint unsigned','copied_at'=>'bigint unsigned'];$actual=[];
            foreach($cols as $c)if($c['IS_NULLABLE']==='NO')$actual[$c['COLUMN_NAME']]=strtolower($c['COLUMN_TYPE']);ksort($expected);ksort($actual);
            $idx=$pdo->query("SELECT COLUMN_NAME,SUB_PART FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='df_cache_operational_state' AND INDEX_NAME='PRIMARY' ORDER BY SEQ_IN_INDEX")->fetchAll(PDO::FETCH_ASSOC);
            if(strcasecmp((string)$e,'InnoDB')!==0||count($cols)!==count($expected)||$actual!==$expected||count($idx)!==1||$idx[0]['COLUMN_NAME']!=='state_key'||$idx[0]['SUB_PART']!==null){$r['state']='incompatible';return $r;}
            $q=$pdo->query('SELECT COUNT(*) AS n,COALESCE(SUM(OCTET_LENGTH(payload)),0) AS bytes FROM df_cache_operational_state')->fetch(PDO::FETCH_ASSOC);
            if(is_array($q))$r=['state'=>'ready','rows'=>(int)$q['n'],'bytes'=>(int)$q['bytes']];
        }catch(Throwable $e){}return $r;
    }
    private static function keys(string $dir): array {
        if(is_link($dir)||!is_dir($dir)||!is_readable($dir))throw new RuntimeException('Cache non disponibile');
        $keys=[];$n=0;$start=microtime(true);
        foreach(new FilesystemIterator($dir,FilesystemIterator::SKIP_DOTS) as $f){if(++$n>self::LIMIT||microtime(true)-$start>2)throw new RuntimeException('Inventario parziale');$k=$f->getFilename();if(self::kind($k)!==null)$keys[]=$k;}
        sort($keys,SORT_STRING);return $keys;
    }

    /** Search budget lives outside app/cache; include its namespaced key in comparison. */
    private static function searchKeys(string $cacheDir): array {
        $dir=dirname($cacheDir).'/modules/search-engine/runtime/state';
        if(!is_dir($dir)||is_link($dir)||!is_readable($dir))throw new RuntimeException('Search state non disponibile');
        $keys=[];$n=0;$start=microtime(true);
        foreach(new FilesystemIterator($dir,FilesystemIterator::SKIP_DOTS) as $f){
            if(++$n>self::LIMIT||microtime(true)-$start>2)throw new RuntimeException('Inventario Search parziale');
            $key='search:'.$f->getFilename();if(self::kind($key)!==null)$keys[]=$key;
        }
        sort($keys,SORT_STRING);return $keys;
    }

    /** Compare live files with SQL shadows, bounded and strictly read-only. Not an atomic snapshot. */
    public static function compare(PDO $pdo,string $dir,bool $commercialOnly=false): array {
        $started=microtime(true);
        $emptySource=['examined'=>0,'identical'=>0,'missing'=>0,'different'=>0,'skipped'=>0];
        $r=[
            'state'=>'complete','examined'=>0,'files_total'=>0,'identical'=>0,'missing'=>0,
            'different'=>0,'skipped'=>0,'sql_only'=>null,'sql_rows'=>null,'bytes'=>0,
            'elapsed_ms'=>0,'groups'=>[],
            'difference_reasons'=>['sql_integrity'=>0,'kind'=>0,'payload'=>0,'mtime_only'=>0],
            'differences_by_kind'=>[],'sql_only_by_kind'=>[],
            'sql_only_review'=>['state'=>'not_run','examined'=>0,'counts'=>[]],
            'sources'=>['app_cache'=>$emptySource,'search_runtime'=>$emptySource],
        ];
        try{
            $sources=[];
            foreach(self::keys($dir) as $key)if(!$commercialOnly||$key!=='portal-runtime-diagnostics.json')$sources[$key]=['dir'=>$dir,'source'=>'app_cache'];
            if(!$commercialOnly&&basename($dir)==='cache'&&basename(dirname($dir))==='app'){
                $searchDir=dirname($dir).'/modules/search-engine/runtime/state';
                foreach(self::searchKeys($dir) as $key)$sources[$key]=['dir'=>$searchDir,'source'=>'search_runtime'];
            }
            $r['files_total']=count($sources);
            $rows=$pdo->query('SELECT state_key,kind,payload_sha256,file_mtime,copied_at,UNHEX(SHA2(payload,256)) AS actual_hash FROM df_cache_operational_state ORDER BY state_key LIMIT 10001')->fetchAll(PDO::FETCH_ASSOC);
            $r['sql_rows']=count($rows);
            if(count($rows)>self::LIMIT){$r['state']='partial';}
            else{
                $sql=[];foreach($rows as $row){if($commercialOnly&&in_array($row['state_key'],['search:creators-budget.json','portal-runtime-diagnostics.json'],true))continue;$sql[$row['state_key']]=$row;}
                if($commercialOnly)$r['sql_rows']=count($sql);
                $compareStarted=microtime(true);
                foreach($sources as $key=>$source){
                    if(microtime(true)-$compareStarted>2||$r['bytes']>16777216-self::MAX_BYTES){$r['state']='partial';break;}
                    $r['examined']++;
                    $sourceName=$source['source'];
                    $r['sources'][$sourceName]['examined']++;
                    $file=self::read($source['dir'],$key);
                    $kind=self::kind($key);
                    $r['groups'][$kind]=($r['groups'][$kind]??0)+1;
                    $row=$sql[$key]??null;
                    unset($sql[$key]);
                    if($file===null||($commercialOnly&&(!self::validCommercial($key,$kind,$file['raw'])||$file['mtime']<=0||$file['mtime']>time()))){
                        $r['skipped']++;$r['sources'][$sourceName]['skipped']++;
                        continue;
                    }
                    $r['bytes']+=strlen($file['raw']);
                    if($row===null){
                        $r['missing']++;$r['sources'][$sourceName]['missing']++;
                    }else{
                        $reason=self::differenceReason($file,$row);
                        if($commercialOnly&&((int)$row['copied_at']<=0||(int)$row['copied_at']>time()||(int)$row['file_mtime']<=0||(int)$row['file_mtime']>time()))$reason='sql_integrity';
                        if($reason===null){$r['identical']++;$r['sources'][$sourceName]['identical']++;}
                        else{
                            $r['different']++;$r['sources'][$sourceName]['different']++;
                            $r['difference_reasons'][$reason]++;
                            $r['differences_by_kind'][$kind][$reason]=($r['differences_by_kind'][$kind][$reason]??0)+1;
                        }
                    }
                }
                if($r['state']==='complete'){
                    $r['sql_only']=count($sql);
                    foreach($sql as $key=>$row){
                        $kind=self::kind((string)$key)??'unknown';
                        $r['sql_only_by_kind'][$kind]=($r['sql_only_by_kind'][$kind]??0)+1;
                    }
                    $r['sql_only_review']=self::reviewSqlOnly($pdo,$dir,$sql);
                }
            }
        }catch(Throwable $e){$r['state']='error';}
        finally{$r['elapsed_ms']=(int)round((microtime(true)-$started)*1000);}
        $r['data_gate']=self::dataGate($r);
        return $r;
    }
    /** Review at most 64 residual SQL rows, never replay or delete them. The
     * first scan is not a transaction snapshot, so compare the observed
     * generation again. No keys, paths or payloads are returned to the UI. */
    private static function reviewSqlOnly(PDO $pdo,string $dir,array $rows): array {
        $r=['state'=>'complete','examined'=>0,'counts'=>[]];
        $start=microtime(true);$bytes=0;
        try{
            foreach($rows as $key=>$observed){
                if($r['examined']>=64||microtime(true)-$start>0.5||$bytes>4194304-self::MAX_BYTES){$r['state']='partial';break;}
                $key=(string)$key;$kind=self::kind($key);
                if($kind===null){$reason='unknown_key';}
                elseif(($observed['kind']??null)!==$kind){$reason='kind_mismatch';}
                else{
                    $stored=$observed['payload_sha256']??null;$actual=$observed['actual_hash']??null;
                    if(!is_string($stored)||strlen($stored)!==32||!is_string($actual)||!hash_equals($stored,$actual)){$reason='hash_invalid';}
                    else{
                        $q=$pdo->prepare('SELECT kind,CASE WHEN OCTET_LENGTH(payload)<=65536 THEN payload ELSE NULL END AS payload,payload_sha256,file_mtime,copied_at FROM df_cache_operational_state WHERE state_key=?');
                        if(!$q->execute([$key]))throw new RuntimeException('SQL review unavailable');
                        try{$row=$q->fetch(PDO::FETCH_ASSOC);}finally{$q->closeCursor();}
                        if(!is_array($row)||($row['kind']??null)!==$kind||($row['payload_sha256']??null)!==$stored||(string)($row['file_mtime']??'')!==(string)($observed['file_mtime']??'')||(string)($row['copied_at']??'')!==(string)($observed['copied_at']??'')){$reason='sql_changed';}
                        else{
                            $raw=$row['payload']??null;
                            if(!is_string($raw)||strlen($raw)>self::MAX_BYTES){$reason='payload_invalid';}
                            else{
                                $bytes+=strlen($raw);
                                if(!hash_equals(hash('sha256',$raw,true),$stored)){$reason='sql_changed';}
                                elseif(!self::valid($key,$kind,$raw)){$reason='payload_invalid';}
                                else{
                                    $sourceDir=str_starts_with($key,'search:')?dirname($dir).'/modules/search-engine/runtime/state':$dir;
                                    $sourcePath=$sourceDir.'/'.self::physicalKey($key);clearstatcache(true,$sourcePath);
                                    if(!is_dir($sourceDir)||is_link($sourceDir)||!is_readable($sourceDir)){$reason='source_unconfirmed';}
                                    elseif(@lstat($sourcePath)!==false){$reason='source_observed';}
                                    else{$reason=$kind==='keyword'?'keyword_review':'retained_review';}
                                }
                            }
                        }
                    }
                }
                $r['examined']++;$r['counts'][$reason]=($r['counts'][$reason]??0)+1;
            }
        }catch(Throwable $e){$r['state']='error';}
        return $r;
    }
    /** Exclusive reason, prioritizing SQL corruption over semantic or metadata mismatch. */
    public static function differenceReason(array $file,array $row): ?string {
        $stored=$row['payload_sha256']??null;$actual=$row['actual_hash']??null;
        if(!is_string($stored)||!is_string($actual)||strlen($stored)!==32||strlen($actual)!==32||!hash_equals($stored,$actual))return 'sql_integrity';
        if(($row['kind']??null)!==$file['kind'])return 'kind';
        if(!hash_equals($file['hash'],$actual))return 'payload';
        if((int)($row['file_mtime']??0)!==$file['mtime'])return 'mtime_only';
        return null;
    }
    /** Necessary data gate only: never authorizes switching the runtime. */
    public static function dataGate(array $r): bool {
        return ($r['state']??null)==='complete'&&is_int($r['examined']??null)&&$r['examined']>0
            &&($r['files_total']??null)===$r['examined']&&($r['identical']??null)===$r['examined']
            &&($r['sql_rows']??null)===$r['examined']&&($r['missing']??null)===0&&($r['different']??null)===0
            &&($r['skipped']??null)===0&&($r['sql_only']??null)===0;
    }
    /** Authorized shadow repair in file mode, or mirror mode with the existing
     * marketplace SQL guard. This is NOT a cutover or a deletion policy. */
    public static function canImport(string $stateMode,string $marketMode): bool {
        return ($stateMode==='file'&&in_array($marketMode,['file','guard'],true))
            ||($stateMode==='mirror'&&$marketMode==='guard');
    }
    public static function run(PDO $pdo,string $dir,int $actor,string $cursor=''): array {
        DF_PortalWriterAdmission::assertAllowed();
        if(PHP_SAPI!=='cli'&&!DF_PortalCacheInventory::isPortalCacheDirectory($dir))throw new RuntimeException('Cache non autorizzata');
        if(DF_PortalCacheInventory::isPortalCacheDirectory($dir)){
            require_once __DIR__.'/PortalMarketLockGuard.php';
            if(!self::canImport(DF_PortalRuntimeState::configuredMode(),DF_PortalMarketLockGuard::configuredMode()))throw new RuntimeException('Modalità importazione non consentita');
        }
        if($actor<1||$pdo->inTransaction()||($cursor!==''&&self::kind($cursor)===null)||self::schema($pdo)['state']!=='ready')throw new RuntimeException('Migrazione non pronta');
        if($pdo->query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='df_users_audit_log' AND TABLE_TYPE='BASE TABLE'")->fetchColumn()!=='InnoDB')throw new RuntimeException('Audit non transazionale');
        require_once __DIR__.'/PortalOperationalShadowRepository.php';
        // Retain the existing marketplace lock order, then acquire the same
        // per-key locks as live shadows. Mirror repair requires the SQL market guard.
        return DF_PortalCacheInventory::withMarketLocks($dir,static function()use($pdo,$dir,$actor,$cursor):array{
            $keys=array_values(array_filter(self::keys($dir),static fn($key)=>$key!=='portal-runtime-diagnostics.json'));
            return DF_PortalOperationalShadowRepository::importBatch($pdo,$dir,$keys,$actor,$cursor);
        })??['state'=>'busy'];
    }
}
