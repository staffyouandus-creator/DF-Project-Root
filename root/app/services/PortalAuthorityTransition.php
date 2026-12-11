<?php
declare(strict_types=1);
require_once __DIR__.'/PortalAuthorityMode.php';
require_once __DIR__.'/PortalAuthorityPreflight.php';
require_once __DIR__.'/PortalSqlFileReplica.php';
require_once __DIR__.'/PortalOfferPolicy.php';
require_once __DIR__.'/PortalMarketLockGuard.php';
require_once __DIR__.'/PortalFileCacheRepository.php';
require_once __DIR__.'/PortalDatabaseCacheRepository.php';
require_once __DIR__.'/PortalSqlOperationalStateRepository.php';
/** Explicit transition; caller has authenticated the operator and holds the
 * exclusive writer barrier. No automatic mode change, no DDL, no live fallback.
 * SQL remains authoritative on failed rollback. External writers must be stopped
 * separately: the cooperative lease cannot prove their absence. */
final class DF_PortalAuthorityTransition {
    private static function authorize(string $root,int $actor):string {
        DF_PortalWriterBarrier::assertExclusive($root);$canonical=realpath($root);
        if($actor<1||$canonical===false||$canonical!==DF_PortalAuthorityMode::root()||is_link($root.'/app/config')||is_link($root.'/app/cache'))throw new RuntimeException('Invalid transition context');return $canonical;
    }
    private static function configurationReady():bool {
        $v=df_portal_refresh_settings();return ($v['operational_state_storage']??null)==='mirror'&&($v['snapshot_storage']??null)==='mirror'&&($v['market_lock_mode']??null)==='guard';
    }
    private static function persist(string $root,string $mode,int $actor):void {
        DF_PortalWriterBarrier::assertExclusive($root);$dir=$root.'/app/config';$now=time();
        $encode=static fn(string $value):string=>json_encode(['schema'=>1,'mode'=>$value,'scope'=>'commercial','generation'=>bin2hex(random_bytes(16)),'at'=>$now,'actor'=>$actor],JSON_THROW_ON_ERROR);
        $path=$dir.'/'.DF_PortalAuthorityMode::FILE;$sentinel=$dir.'/'.DF_PortalAuthorityMode::SENTINEL;clearstatcache(true,$path);clearstatcache(true,$sentinel);
        // Initialize a durable legacy record before the sentinel: interruptions
        // here do not activate SQL. Thereafter a lost mode record is invalid.
        if(@lstat($path)===false)DF_PortalSqlFileReplica::replace($dir,DF_PortalAuthorityMode::FILE,$encode('legacy'),$now);
        if(@lstat($sentinel)===false)DF_PortalSqlFileReplica::replace($dir,DF_PortalAuthorityMode::SENTINEL,"R16 initialized\n",$now);
        else{$s=@lstat($sentinel);if(!is_array($s)||($s['mode']&0170000)!==0100000||$s['nlink']!==1)throw new RuntimeException('Authority sentinel invalid');}
        DF_PortalWriterBarrier::assertExclusive($root);
        DF_PortalSqlFileReplica::replace($dir,DF_PortalAuthorityMode::FILE,$encode($mode),$now);
        DF_PortalWriterBarrier::assertExclusive($root);
        if(DF_PortalAuthorityMode::read($root)!==$mode)throw new RuntimeException('Authority readback unconfirmed');
    }
    public static function change(PDO $pdo,string $root,int $actor,string $target):array {
        $root=self::authorize($root,$actor);$mode=DF_PortalAuthorityMode::read($root);
        if(!in_array($target,['legacy','mysql'],true)||!in_array($mode,['legacy','mysql'],true)||!self::configurationReady()||$pdo->inTransaction())throw new RuntimeException('Transition configuration unavailable');
        if($mode===$target)return ['state'=>'unchanged','mode'=>$mode];
        $report=DF_PortalAuthorityPreflight::inspect($pdo,$root,time());
        if(!$report['ready'])return ['state'=>'blocked','mode'=>$mode,'report'=>$report];
        $rebased=0;
        if($target==='legacy'){
            $rebased=self::rebaseReplicaMetadata($pdo,$root,$actor);
            $report=DF_PortalAuthorityPreflight::inspect($pdo,$root,time());
            // Do not publish legacy unless both strict physical parity and
            // snapshot parity are again confirmed after the metadata commit.
            if(!$report['ready']||!DF_PortalOperationalStateMigration::dataGate($report['operational']))return ['state'=>'blocked','mode'=>$mode,'report'=>$report];
        }
        self::persist($root,$target,$actor);return ['state'=>'confirmed','mode'=>$target,'report'=>$report,'rebased'=>$rebased];
    }
    /** Legacy readers consume timestamps in payloads, not inode mtime. While
     * SQL is authoritative, file_mtime is a logical generation token. Before
     * returning to legacy, rebase ONLY this metadata to the observed physical
     * mtime, after exact payload/hash validation. Preserve copied_at and all
     * business timestamps. No mode change on partial or uncertain outcome. */
    private static function rebaseReplicaMetadata(PDO $pdo,string $root,int $actor):int {
        DF_PortalWriterBarrier::assertExclusive($root);
        if(DF_PortalAuthorityMode::read($root)!=='mysql'||$pdo->inTransaction())throw new RuntimeException('Rollback metadata unavailable');
        $dir=$root.'/app/cache';$n=0;$bytes=0;$now=time();$start=microtime(true);
        try{
            if($pdo->query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='df_users_audit_log' AND TABLE_TYPE='BASE TABLE'")->fetchColumn()!=='InnoDB')throw new RuntimeException('Rollback metadata audit unavailable');
            if(!$pdo->beginTransaction())throw new RuntimeException('Rollback metadata unavailable');
            $update=$pdo->prepare('UPDATE df_cache_operational_state SET file_mtime=? WHERE state_key=? AND kind=? AND payload_sha256=? AND file_mtime=? AND copied_at=? AND payload=?');
            foreach(DF_PortalAuthorityPreflight::boundedRows($pdo,$root,'states') as $row){
                DF_PortalWriterBarrier::assertExclusive($root);
                if(microtime(true)-$start>10)throw new RuntimeException('Rollback metadata limit');
                $key=$row['state_key'];if(in_array($key,['search:creators-budget.json','portal-runtime-diagnostics.json'],true))continue;
                $kind=DF_PortalOperationalStateMigration::kind($key);$raw=$row['payload'];$hash=$row['payload_sha256'];$old=(int)$row['file_mtime'];$copied=(int)$row['copied_at'];
                if(!DF_PortalAuthorityMode::authoritativeKind($kind)||$row['kind']!==$kind||!is_string($raw)||!is_string($hash)||!hash_equals(hash('sha256',$raw,true),$hash)||!DF_PortalOperationalStateMigration::validCommercial($key,$kind,$raw)||$old<=0||$old>$now||$copied<=0||$copied>$now)throw new RuntimeException('Rollback metadata invalid');
                $bytes+=strlen($raw);if($bytes>16777216)throw new RuntimeException('Rollback metadata limit');
                $file=DF_PortalOperationalStateMigration::read($dir,$key);
                if($file===null||$file['raw']!==$raw||!hash_equals($file['hash'],$hash)||$file['mtime']<=0||$file['mtime']>$now)throw new RuntimeException('Rollback replica changed');
                if($file['mtime']===$old)continue;
                if(!$update->execute([$file['mtime'],$key,$kind,$hash,$old,$copied,$raw])||$update->rowCount()!==1)throw new RuntimeException('Rollback metadata conflict');
                $update->closeCursor();$n++;
            }
            // Strict parity while still in the transaction. External writers
            // must remain suspended for the entire transition.
            if(!DF_PortalOperationalStateMigration::dataGate(DF_PortalOperationalStateMigration::compare($pdo,$dir,true)))throw new RuntimeException('Rollback metadata parity unavailable');
            if($n>0){
                $audit=$pdo->prepare('INSERT INTO df_users_audit_log (user_id,event_at,event_type,details_json) VALUES (?,?,?,?)');
                if(!$audit->execute([$actor,time(),'cache.authority.metadata_rebase',json_encode(['rebased'=>$n],JSON_THROW_ON_ERROR)])||$audit->rowCount()!==1)throw new RuntimeException('Rollback metadata audit unavailable');
            }
            DF_PortalWriterBarrier::assertExclusive($root);
            if(!$pdo->commit())throw new RuntimeException('Rollback metadata commit unconfirmed');
            return $n;
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw new RuntimeException('Rollback metadata unconfirmed',0,$e);}
    }
    /** Explicit pre-cutover archive of verified residual commercial rows. File
     * absence is authoritative ONLY before cutover. Never replay a consumed
     * keyword. Archive durably BEFORE deleting rows; audit commits with deletion. */
    public static function archiveResiduals(PDO $pdo,string $root,int $actor):array {
        $root=self::authorize($root,$actor);
        if(DF_PortalAuthorityMode::read($root)!=='legacy'||!self::configurationReady()||$pdo->inTransaction())throw new RuntimeException('Residual archive not authorized');
        $dir=$root.'/app/cache';$r=DF_PortalOperationalStateMigration::compare($pdo,$dir,true);$n=$r['sql_only']??null;
        if($r['state']!=='complete'||$r['missing']!==0||$r['different']!==0||$r['skipped']!==0||!is_int($n)||$n>64||$r['sql_only_review']['state']!=='complete')return ['state'=>'blocked','report'=>$r];
        if($n===0)return ['state'=>'unchanged','archived'=>0];
        $counts=$r['sql_only_review']['counts'];if(array_diff(array_keys($counts),['retained_review','keyword_review'])||array_sum($counts)!==$n)return ['state'=>'blocked','report'=>$r];
        if($pdo->query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='df_users_audit_log' AND TABLE_TYPE='BASE TABLE'")->fetchColumn()!=='InnoDB')throw new RuntimeException('Transactional audit unavailable');
        $keys=[];$q=$pdo->query('SELECT state_key FROM df_cache_operational_state ORDER BY state_key LIMIT 10001');try{while(($key=$q->fetchColumn())!==false){if(!is_string($key))throw new RuntimeException('Invalid SQL key');if(!DF_PortalAuthorityMode::authoritativeKind(DF_PortalOperationalStateMigration::kind($key)))continue;clearstatcache(true,$dir.'/'.$key);if(@lstat($dir.'/'.$key)===false)$keys[]=$key;if(count($keys)>64)throw new RuntimeException('Residual limit');}}finally{$q->closeCursor();}
        if(count($keys)!==$n)throw new RuntimeException('Residual observation changed');
        $locks=[];$rows=[];$bytes=0;$archive=null;$committing=false;
        try{
            foreach($keys as $key){$name=DF_PortalOperationalStateMigration::sqlLockName($key);$q=$pdo->prepare('SELECT GET_LOCK(?,0)');$q->execute([$name]);$ok=(string)$q->fetchColumn()==='1';$q->closeCursor();if(!$ok)throw new RuntimeException('Residual lock busy');$locks[]=$name;}
            if(!$pdo->beginTransaction())throw new RuntimeException('Residual transaction unavailable');
            $read=$pdo->prepare('SELECT kind,CASE WHEN OCTET_LENGTH(payload)<=65536 THEN payload ELSE NULL END AS payload,payload_sha256,file_mtime,copied_at FROM df_cache_operational_state WHERE state_key=? FOR UPDATE');
            foreach($keys as $key){DF_PortalWriterBarrier::assertExclusive($root);clearstatcache(true,$dir.'/'.$key);if(@lstat($dir.'/'.$key)!==false)throw new RuntimeException('Residual source appeared');
                $read->execute([$key]);$row=$read->fetch(PDO::FETCH_ASSOC);$read->closeCursor();$raw=$row['payload']??null;$hash=$row['payload_sha256']??null;$kind=DF_PortalOperationalStateMigration::kind($key);
                if(!is_array($row)||!is_string($raw)||!is_string($hash)||!hash_equals(hash('sha256',$raw,true),$hash)||$row['kind']!==$kind||!DF_PortalOperationalStateMigration::validCommercial($key,$kind,$raw)||(int)$row['file_mtime']<=0||(int)$row['copied_at']<=0)throw new RuntimeException('Residual validation failed');
                $bytes+=strlen($raw);if($bytes>4194304)throw new RuntimeException('Residual byte limit');
                $rows[]=['key'=>$key,'kind'=>$kind,'payload_b64'=>base64_encode($raw),'sha256'=>bin2hex($hash),'mtime'=>(int)$row['file_mtime'],'copied_at'=>(int)$row['copied_at']];
            }
            $name='portal-r16-residual-'.bin2hex(random_bytes(16)).'.json';$archive=$root.'/app/config/'.$name;$raw=json_encode(['schema'=>1,'actor'=>$actor,'at'=>time(),'rows'=>$rows],JSON_THROW_ON_ERROR);
            $f=@fopen($archive,'xb');if(!$f)throw new RuntimeException('Residual archive unavailable');
            try{if(!chmod($archive,0600)||fwrite($f,$raw)!==strlen($raw)||!fflush($f)||(function_exists('fsync')&&!fsync($f)))throw new RuntimeException('Residual archive write failed');}finally{fclose($f);}
            if(!hash_equals(hash('sha256',$raw),hash_file('sha256',$archive)))throw new RuntimeException('Residual archive readback failed');
            $del=$pdo->prepare('DELETE FROM df_cache_operational_state WHERE state_key=?');foreach($keys as $key){DF_PortalWriterBarrier::assertExclusive($root);clearstatcache(true,$dir.'/'.$key);if(@lstat($dir.'/'.$key)!==false||!$del->execute([$key])||$del->rowCount()!==1)throw new RuntimeException('Residual delete not confirmed');}
            $q=$pdo->prepare('INSERT INTO df_users_audit_log (user_id,event_at,event_type,details_json) VALUES (?,?,?,?)');if(!$q->execute([$actor,time(),'cache.authority.residual_archive',json_encode(['archived'=>$n,'archive_sha256'=>hash('sha256',$raw)],JSON_THROW_ON_ERROR)])||$q->rowCount()!==1)throw new RuntimeException('Residual audit not confirmed');
            DF_PortalWriterBarrier::assertExclusive($root);$committing=true;if(!$pdo->commit())throw new RuntimeException('Residual commit unconfirmed');$committing=false;
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw new RuntimeException($committing?'Residual outcome unconfirmed; archive retained':'Residual archive operation not confirmed',0,$e);}
        finally{$released=true;foreach(array_reverse($locks) as $name){try{$q=$pdo->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$name]);$ok=(string)$q->fetchColumn()==='1';$q->closeCursor();if(!$ok)$released=false;}catch(Throwable $e){$released=false;}}if(!$released)throw new RuntimeException('Residual lock release unconfirmed');}
        return ['state'=>'confirmed','archived'=>$n];
    }
    /** Repair only the rollback replicas, while SQL stays authoritative. No
     * SQL mutation and no switch on failure. File-only commercial states other
     * than the consumed Natale keyword require operator review. */
    public static function repairReplica(PDO $pdo,string $root,int $actor):array {
        $root=self::authorize($root,$actor);
        if(DF_PortalAuthorityMode::read($root)!=='mysql'||!self::configurationReady()||$pdo->inTransaction())throw new RuntimeException('Replica repair not authorized');
        if(DF_PortalOperationalStateMigration::schema($pdo)['state']!=='ready'||DF_PortalCacheSchema::inspect($pdo)['state']!=='ready')throw new RuntimeException('Replica schema unavailable');
        $dir=$root.'/app/cache';$now=time();$states=[];$snapshots=[];$bytes=0;
        $count=0;
        foreach(DF_PortalAuthorityPreflight::boundedRows($pdo,$root,'states') as $row){
                if(++$count>10000)throw new RuntimeException('State replica limit');
                $key=$row['state_key'];$kind=DF_PortalOperationalStateMigration::kind($key);
                if(in_array($key,['search:creators-budget.json','portal-runtime-diagnostics.json'],true))continue;
                $raw=$row['payload'];$hash=$row['payload_sha256'];$mtime=(int)$row['file_mtime'];$copied=(int)$row['copied_at'];
                if(!DF_PortalAuthorityMode::authoritativeKind($kind)||$row['kind']!==$kind||!is_string($raw)||!is_string($hash)||!hash_equals(hash('sha256',$raw,true),$hash)||!DF_PortalOperationalStateMigration::validCommercial($key,$kind,$raw)||$mtime<=0||$mtime>$now||$copied<=0||$copied>$now)throw new RuntimeException('Invalid SQL state replica source');
                $bytes+=strlen($raw);if($bytes>16777216)throw new RuntimeException('State replica byte limit');
                $states[$key]=new DF_PortalSqlStateValue($key,$kind,$raw,$mtime,$copied);
        }
        if(!$states)throw new RuntimeException('Empty state replica source');
        $q=$pdo->query('SELECT cache_key FROM df_cache_snapshots ORDER BY cache_key LIMIT 1001');$keys=$q->fetchAll(PDO::FETCH_COLUMN);$q->closeCursor();if(count($keys)>1000)throw new RuntimeException('Snapshot replica limit');
        $db=new DF_PortalDatabaseCacheRepository($pdo);$bytes=0;
        foreach($keys as $key){$v=$db->observe($key,$now);if($v===null)throw new RuntimeException('SQL snapshot disappeared');$bytes+=strlen($v->payload);if($bytes>33554432)throw new RuntimeException('Snapshot replica byte limit');if($v->expiresAt()>=$now)$snapshots[$key]=$v;}
        $keyword='portal-collection-v3-natale.json.keyword';$removeKeyword=false;$n=0;
        // Validate file-only states BEFORE publishing any replica. The only
        // recognized SQL deletion is a consumed Natale marker. Never infer
        // deletion of a retry, gate, rotation or market stamp.
        foreach(new FilesystemIterator($dir,FilesystemIterator::SKIP_DOTS) as $entry){
            if(++$n>10000)throw new RuntimeException('File replica limit');$key=$entry->getFilename();$kind=DF_PortalOperationalStateMigration::kind($key);
            if(!DF_PortalAuthorityMode::authoritativeKind($kind)||isset($states[$key]))continue;
            if($key!==$keyword)throw new RuntimeException('Unresolved file-only operational state');
            $f=DF_PortalOperationalStateMigration::read($dir,$key);if($f===null)throw new RuntimeException('Invalid stale keyword');$removeKeyword=true;
        }
        $repaired=0;
        foreach($states as $key=>$v){
            DF_PortalWriterBarrier::assertExclusive($root);$f=DF_PortalOperationalStateMigration::read($dir,$key);
            if($f!==null&&$f['raw']===$v->payload)continue;
            if($v->kind==='market_stamp'){
                $path=$dir.'/'.$key;if(!is_file($path)||is_link($path))throw new RuntimeException('Physical market lock missing');
                $h=DF_PortalBusinessLockOwner::open($path);if(!$h)throw new RuntimeException('Physical market lock unavailable');$guard=DF_PortalMarketLockGuard::instance();
                try{if(!DF_PortalBusinessLockOwner::acquire($h,$path)||!$guard->acquire($h,$path)||!$guard->confirmHeld($h))throw new RuntimeException('Market lock busy');DF_PortalSqlFileReplica::state($root,$key,$v);}
                finally{$guard->release($h);DF_PortalBusinessLockOwner::close($h);}
            }else DF_PortalSqlFileReplica::state($root,$key,$v);
            $repaired++;
        }
        if($removeKeyword){
            DF_PortalWriterBarrier::assertExclusive($root);$f=DF_PortalOperationalStateMigration::read($dir,$keyword);if($f===null)throw new RuntimeException('Keyword replica changed');
            $archive='portal-r16-keyword-replica-'.bin2hex(random_bytes(16)).'.json';
            DF_PortalSqlFileReplica::replace($root.'/app/config',$archive,json_encode(['schema'=>1,'actor'=>$actor,'at'=>$now,'key'=>$keyword,'payload_b64'=>base64_encode($f['raw']),'sha256'=>bin2hex($f['hash']),'mtime'=>$f['mtime']],JSON_THROW_ON_ERROR),$now);
            $lock=$dir.'/portal-collection-v3-natale.json.lock';$h=DF_PortalBusinessLockOwner::open($lock);if(!$h)throw new RuntimeException('Keyword route lock unavailable');
            try{if(!DF_PortalBusinessLockOwner::acquire($h,$lock))throw new RuntimeException('Keyword route busy');DF_PortalSqlFileReplica::state($root,$keyword,null);}
            finally{DF_PortalBusinessLockOwner::close($h);}
            $repaired++;
        }
        foreach($snapshots as $key=>$v){
            DF_PortalWriterBarrier::assertExclusive($root);$file=(new DF_PortalFileCacheRepository($dir))->read($key,$now);
            if($file!==null&&$file->payload===$v->payload)continue;
            DF_PortalSqlFileReplica::replace($dir,$key,$v->payload,$v->fetchedAt);$repaired++;
        }
        DF_PortalWriterBarrier::assertExclusive($root);$report=DF_PortalAuthorityPreflight::inspect($pdo,$root,time());
        return ['state'=>$report['ready']?'confirmed':'blocked','mode'=>'mysql','repaired'=>$repaired,'report'=>$report];
    }
}
