<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }
require_once __DIR__.'/Diagnostics.php';
require_once __DIR__.'/ApiBudget.php';
/** Bounded read-only aggregation. No raw log, query, profile or response body. */
final class DF_ApiFailureReader {
    public static function read(string $directory): array {
        $day=gmdate('Y-m-d');
        $out=['day_utc'=>$day,'state'=>'unavailable','rows'=>[],'observed_failures'=>null];
        if(is_link($directory)||!is_dir($directory))return $out;
        $path=$directory.'/creators-'.$day.'.jsonl';
        if(is_link($path)||!is_file($path))return $out;
        $fp=@fopen($path,'rb');if(!$fp)return $out;
        try {
            if(!@flock($fp,LOCK_SH|LOCK_NB))return $out;
            $stat=@fstat($fp);if(!is_array($stat))return $out;
            $limit=2097152;$size=(int)$stat['size'];$partial=$size>$limit;
            if($partial&&fseek($fp,$size-$limit)!==0)return $out;
            $raw=stream_get_contents($fp,$limit);if(!is_string($raw))return $out;
            $lines=explode("\n",$raw);if($partial)array_shift($lines);
            $rows=[];$count=0;
            foreach($lines as $line){
                if($line==='')continue;
                if(strlen($line)>16384){$partial=true;continue;}
                $e=json_decode($line,true,16);if(!is_array($e)){$partial=true;continue;}
                if(($e['event']??null)!=='api.failure')continue;
                if(!is_string($e['ts']??null)||substr($e['ts'],0,10)!==$day){$partial=true;continue;}
                $market=in_array($e['marketplace']??null,['IT','DE','FR','ES','UK','NL','PL','US','BE','IE','SE','TR'],true)?$e['marketplace']:'N/D';
                $op=in_array($e['operation']??null,['search','comparison','get_items','browse_nodes','variations'],true)?$e['operation']:'N/D';
                $app=in_array($e['application']??null,DF_ApiBudget::APPLICATIONS,true)?$e['application']:'Non attribuita';
                $reason=$e['reason']??null;
                $safeReasons=['api_result_missing','invalid_json','throttled','unauthorized','forbidden','upstream_error','network_error','http_transport_unavailable','outbound_url_rejected','request_encode_failed'];
                if(!in_array($reason,$safeReasons,true)&&!(is_string($reason)&&preg_match('/^http_[1-5][0-9]{2}$/D',$reason)))$reason='other';
                $status=is_int($e['status']??null)&&$e['status']>=0&&$e['status']<=599?$e['status']:null;
                $upstream=is_int($e['upstream_status']??null)&&$e['upstream_status']>=0&&$e['upstream_status']<=599?$e['upstream_status']:null;
                $type=DF_Diagnostics::safeAmazonCode($e['amazon_type']??'');$amazon=DF_Diagnostics::safeAmazonCode($e['amazon_reason']??'');
                $row=['market'=>$market,'operation'=>$op,'application'=>$app,'reason'=>$reason,'status'=>$status,'upstream_status'=>$upstream,'amazon_type'=>$type,'amazon_reason'=>$amazon];
                $key=json_encode($row);$count++;
                if(!isset($rows[$key]))$rows[$key]=$row+['count'=>0];
                $rows[$key]['count']++;
            }
            uasort($rows,static fn($a,$b)=>$b['count']<=>$a['count']);
            $out['state']=$partial?'partial':'available';$out['observed_failures']=$count;
            $out['rows']=array_slice(array_values($rows),0,100);
            if(count($rows)>100)$out['state']='partial';
            return $out;
        } finally {@flock($fp,LOCK_UN);fclose($fp);}
    }
}
