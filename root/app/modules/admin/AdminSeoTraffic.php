<?php
declare(strict_types=1);
/** Optional, read-only GA4 report. No new tracking, no database or public writes. */
final class DF_AdminSeoTraffic {
    public const SESSION='df_admin_seo_traffic';
    public const HOST='dealfinder.altervista.org';
    public const LIMIT=10000;
    private const CONFIG='seo-analytics.local.php';
    private const KEYFILE='seo-analytics-service-account.local.json';
    private static function dir(): string {return dirname(__DIR__,2).'/config';}
    public static function configured(): bool {return is_file(self::dir().'/'.self::CONFIG)&&is_file(self::dir().'/'.self::KEYFILE)&&function_exists('curl_init')&&function_exists('openssl_sign');}
    /** Only canonical inventory URLs; discard tracking query parameters, never discard content parameters. */
    public static function key(string $url): ?string {
        if(strlen($url)>4096)return null;
        $p=parse_url($url);
        if(!is_array($p)||!in_array(strtolower($p['scheme']??''),['http','https'],true)||strtolower($p['host']??'')!==self::HOST||isset($p['user'])||isset($p['pass'])||isset($p['port']))return null;
        $path=$p['path']??'/';if($path==='/index.php'||$path==='/index.php/')$path='/';
        $q=[];foreach(explode('&',$p['query']??'') as $part){if($part==='')continue;[$k,$v]=array_pad(explode('=',$part,2),2,'');$k=urldecode($k);$v=urldecode($v);
            if(preg_match('/^utm_[a-z0-9_]+$/iD',$k)||in_array(strtolower($k),['gclid','dclid','gbraid','wbraid','fbclid','msclkid','_gl'],true))continue;
            if(!in_array($k,['ui_lang','lang','article','page'],true)||isset($q[$k]))return null;$q[$k]=$v;
        }
        ksort($q,SORT_STRING);return $path.($q?'?'.http_build_query($q,'','&',PHP_QUERY_RFC3986):'');
    }
    /** Strictly validate report shape; retain only aggregated inventory metrics, not raw URLs. */
    public static function aggregate(array $report,array $inventory): array {
        if(($report['dimensionHeaders'][0]['name']??null)!=='pageLocation'||($report['metricHeaders'][0]['name']??null)!=='screenPageViews')throw new RuntimeException('Report non valido');
        $rows=$report['rows']??[];$count=$report['rowCount']??0;if(!is_array($rows)||!is_int($count)||$count<0||count($rows)>self::LIMIT||$count<count($rows))throw new RuntimeException('Report non valido');
        $allowed=[];foreach($inventory as $r){$k=self::key($r['url']);if($k!==null)$allowed[$k]=true;}
        $values=[];$partial=$count>count($rows)||!empty($report['metadata']['dataLossFromOtherRow'])||!empty($report['metadata']['subjectToThresholding'])||!empty($report['metadata']['samplingMetadatas']);
        foreach($rows as $row){$url=$row['dimensionValues'][0]['value']??null;$n=$row['metricValues'][0]['value']??null;
            if(!is_string($url)||!is_string($n)||!preg_match('/^(0|[1-9][0-9]{0,11})$/D',$n))throw new RuntimeException('Report non valido');
            if($url==='(other)'){$partial=true;continue;}$k=self::key($url);if($k!==null&&isset($allowed[$k]))$values[$k]=($values[$k]??0)+(int)$n;
        }
        return ['values'=>$values,'coverage'=>$allowed,'partial'=>$partial,'at'=>gmdate('Y-m-d H:i:s')];
    }
    public static function value(?array $report,string $url): string {
        $k=self::key($url);if($report===null||$k===null)return 'N/D';
        if(isset($report['values'][$k]))return number_format($report['values'][$k],0,',','.').(!empty($report['partial'])?'*':'');
        return !empty($report['partial'])?'N/D':'0';
    }
    private static function b64(string $s): string {return rtrim(strtr(base64_encode($s),'+/','-_'),'=');}
    private static function post(string $url,string $body,array $headers): array {
        $ch=curl_init($url);if($ch===false)throw new RuntimeException('Connessione non disponibile');$buf='';
        curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body,CURLOPT_HTTPHEADER=>$headers,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>12,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_WRITEFUNCTION=>static function($ch,string $data)use(&$buf):int{if(strlen($buf)+strlen($data)>4194304)return 0;$buf.=$data;return strlen($data);}]);
        try{$ok=curl_exec($ch);$code=curl_getinfo($ch,CURLINFO_HTTP_CODE);if($ok===false||$code!==200)throw new RuntimeException('Servizio Google non disponibile');$r=json_decode($buf,true,64,JSON_THROW_ON_ERROR);if(!is_array($r))throw new RuntimeException('Risposta non valida');return $r;}finally{curl_close($ch);}
    }
    public static function fetch(array $inventory): array {
        if(!self::configured())throw new RuntimeException('Configurazione assente');
        if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
        $cfg=require self::dir().'/'.self::CONFIG;$property=is_array($cfg)?($cfg['property_id']??null):null;if(!is_string($property)||!preg_match('/^[1-9][0-9]{0,19}$/D',$property))throw new RuntimeException('Proprietà non valida');
        $raw=@file_get_contents(self::dir().'/'.self::KEYFILE,false,null,0,32769);if(!is_string($raw)||strlen($raw)>32768)throw new RuntimeException('Credenziale non valida');
        $key=json_decode($raw,true,16,JSON_THROW_ON_ERROR);$email=$key['client_email']??null;$pem=$key['private_key']??null;
        if(($key['type']??null)!=='service_account'||!is_string($email)||!filter_var($email,FILTER_VALIDATE_EMAIL)||!is_string($pem))throw new RuntimeException('Credenziale non valida');
        $now=time();$jwt=self::b64('{"alg":"RS256","typ":"JWT"}').'.'.self::b64(json_encode(['iss'=>$email,'scope'=>'https://www.googleapis.com/auth/analytics.readonly','aud'=>'https://oauth2.googleapis.com/token','iat'=>$now,'exp'=>$now+600],JSON_THROW_ON_ERROR));
        if(!@openssl_sign($jwt,$sig,$pem,OPENSSL_ALGO_SHA256))throw new RuntimeException('Credenziale non valida');
        $token=self::post('https://oauth2.googleapis.com/token',http_build_query(['grant_type'=>'urn:ietf:params:oauth:grant-type:jwt-bearer','assertion'=>$jwt.'.'.self::b64($sig)],'','&',PHP_QUERY_RFC3986),['Content-Type: application/x-www-form-urlencoded']);
        $access=$token['access_token']??null;if(!is_string($access)||!preg_match('/^[A-Za-z0-9._~+\/-]+={0,2}$/D',$access))throw new RuntimeException('Token non valido');
        $exact=static fn(string $field,string $value):array=>['filter'=>['fieldName'=>$field,'stringFilter'=>['matchType'=>'EXACT','value'=>$value,'caseSensitive'=>true]]];
        $request=['dateRanges'=>[['startDate'=>'30daysAgo','endDate'=>'yesterday']],'dimensions'=>[['name'=>'pageLocation']],'metrics'=>[['name'=>'screenPageViews']],'dimensionFilter'=>['andGroup'=>['expressions'=>[$exact('hostName',self::HOST),$exact('eventName','page_view')]]],'limit'=>(string)self::LIMIT,'orderBys'=>[['metric'=>['metricName'=>'screenPageViews'],'desc'=>true]]];
        $report=self::post('https://analyticsdata.googleapis.com/v1beta/properties/'.$property.':runReport',json_encode($request,JSON_THROW_ON_ERROR),['Content-Type: application/json','Authorization: Bearer '.$access]);
        $result=self::aggregate($report,$inventory);
        try{$zone=new DateTimeZone((string)($report['metadata']['timeZone']??''));$day=(new DateTimeImmutable('@'.$now))->setTimezone($zone);$result['period']=$day->modify('-30 days')->format('Y-m-d').' – '.$day->modify('-1 day')->format('Y-m-d');}catch(Throwable $ignored){}
        return $result;
    }
}
