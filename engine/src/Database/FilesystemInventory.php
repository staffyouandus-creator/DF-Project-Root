<?php
declare(strict_types=1);
/** Bounded, metadata-only inventory. Classification is NOT deletion authorization.
 * Never reads payloads or credentials, never follows links, never writes files.
 * Counts are observational: requests can change cache during enumeration. */
require_once __DIR__.'/RuntimeImportPlan.php';
final class DF_FilesystemInventory {
    private const DIRS=[
        'portal_cache'=>'app/cache',
        'creators_cache'=>'app/modules/search-engine/cache/creators',
        'autocomplete_cache'=>'app/modules/search-engine/cache/suggestions',
        'runtime_state'=>'app/modules/search-engine/runtime/state'
    ];
    private const CATEGORIES=['ordinary_legacy_cache','legacy_runtime_state','legacy_discovery_state','token_files_protected','coordination_protected','other_protected','unsafe_entries'];
    private const LIMIT=20000;
    private static function classify(string $scope,string $name):string{
        if(preg_match('/(?:^|\.)(?:lock|gate|retry)(?:\.|$)/iD',$name)||$name==='.cleanup-state')return 'coordination_protected';
        if(preg_match('/^creators-token-[a-f0-9]{64}\.json$/D',$name))return 'token_files_protected';
        if(in_array($scope,['creators_cache','autocomplete_cache'],true)&&preg_match('/^([a-z0-9_-]+)-[a-f0-9]{64}\.json$/D',$name,$m)&&in_array($m[1],DF_RuntimeImportPlan::CACHE,true)&&($m[1]==='autocomplete')===($scope==='autocomplete_cache'))return 'ordinary_legacy_cache';
        if($scope==='runtime_state'){
            if(in_array($name,['creators-browse-nodes.json','creators-capabilities.json'],true))return 'legacy_discovery_state';
            if(in_array($name,[...DF_RuntimeImportPlan::RATE,'creators-budget.json','ecb-eur-rates.json'],true)||preg_match('/^creators-circuit-[a-z0-9_-]{1,12}\.json$/D',$name))return 'legacy_runtime_state';
        }
        if($scope==='portal_cache'&&$name==='portal-runtime-diagnostics.json')return 'legacy_runtime_state';
        return 'other_protected';
    }
    private static function directory(string $root,string $relative):?string{
        $p=$root;
        foreach(explode('/',$relative) as $part){
            $p.='/'.$part;
            clearstatcache(true,$p);
            if(is_link($p)||!is_dir($p)||!is_readable($p)||realpath($p)!==$p)return null;
        }
        return $p;
    }
    public static function scan(string $root):array{
        if(realpath($root)!==$root||is_link($root))throw new InvalidArgumentException('Inventory root invalid');
        $totals=array_fill_keys(self::CATEGORIES,['files'=>0,'bytes'=>0]);
        $report=['complete'=>true,'files'=>0,'bytes'=>0,'directories'=>[],'categories'=>$totals,'deletion_authorized'=>false];
        $seen=0;
        foreach(self::DIRS as $scope=>$rel){
            $dir=self::directory($root,$rel);
            $row=['available'=>false,'files'=>0,'bytes'=>0];
            if($dir===null){$report['complete']=false;$report['directories'][$scope]=$row;continue;}
            $row['available']=true;
            try{
                foreach(new DirectoryIterator($dir) as $entry){
                    if($entry->isDot())continue;
                    if(++$seen>self::LIMIT){$report['complete']=false;break;}
                    $name=$entry->getFilename();$path=$dir.'/'.$name;
                    clearstatcache(true,$path);$st=@lstat($path);
                    if(!$st||($st['mode']&0170000)!==0100000||$st['nlink']!==1){
                        $report['categories']['unsafe_entries']['files']++;
                        // An incomplete observation must never be treated as an approved inventory.
                        $report['complete']=false;
                        continue;
                    }
                    $category=self::classify($scope,$name);$bytes=(int)$st['size'];
                    $report['categories'][$category]['files']++;
                    $report['categories'][$category]['bytes']+=$bytes;
                    $row['files']++;$row['bytes']+=$bytes;
                    $report['files']++;$report['bytes']+=$bytes;
                }
            }catch(Throwable $e){$report['complete']=false;$row['available']=false;}
            $report['directories'][$scope]=$row;
            if($seen>self::LIMIT)break;
        }
        return $report;
    }
}
