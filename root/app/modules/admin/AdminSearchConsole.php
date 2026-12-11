<?php
declare(strict_types=1);
/** Read-only Search Console. Fixed Google endpoints, no public writes, no Amazon calls. */
final class DF_AdminSearchConsole {
    public const SESSION='df_admin_gsc';
    public const PERIODS=[7,28,90];
    public const HOST='dealfinder.altervista.org';
    public const LIMIT=5000;
    private static function dir(): string {return dirname(__DIR__,2).'/config';}
    public static function configured(): bool {return is_file(self::dir().'/seo-search-console.local.php')&&is_file(self::dir().'/seo-analytics-service-account.local.json')&&function_exists('curl_init')&&function_exists('openssl_sign');}
    public static function allowed(array $m,array $proof,string $mode): bool {return DF_AdminSecurity::operationalMode($mode)&&($m['role']??null)==='administrator'&&($proof['factor']??null)==='totp'&&DF_AdminSeoInventory::allows($m);}
    public static function site(mixed $value): string {
        if(!is_string($value)||!in_array($value,['https://'.self::HOST.'/','sc-domain:'.self::HOST],true))throw new RuntimeException('Proprietà non valida');return $value;
    }
    public static function period(mixed $days,?DateTimeImmutable $now=null): array {
        if(!is_string($days)||!in_array($days,['7','28','90'],true))throw new InvalidArgumentException('Periodo non valido');
        $zone=new DateTimeZone('America/Los_Angeles');$end=($now??new DateTimeImmutable('now',$zone))->setTimezone($zone)->setTime(0,0)->modify('-3 days');$start=$end->modify('-'.((int)$days-1).' days');
        return ['days'=>(int)$days,'start'=>$start->format('Y-m-d'),'end'=>$end->format('Y-m-d'),'previous_start'=>$start->modify('-'.$days.' days')->format('Y-m-d'),'previous_end'=>$start->modify('-1 day')->format('Y-m-d')];
    }
    private static function n(mixed $x,float $max): float {if((!is_int($x)&&!is_float($x))||!is_finite((float)$x)||$x<0||$x>$max)throw new RuntimeException('Report non valido');return (float)$x;}
    public static function metric(array $row): array {
        $c=self::n($row['clicks']??null,1e12);$i=self::n($row['impressions']??null,1e12);$ctr=self::n($row['ctr']??null,1);$p=self::n($row['position']??null,1e6);
        if(floor($c)!==$c||floor($i)!==$i||$c>$i)throw new RuntimeException('Report non valido');
        return ['clicks'=>$c,'impressions'=>$i,'ctr'=>$i>0?$ctr:null,'position'=>$i>0&&$p>0?$p:null];
    }
    public static function parse(array $response,string $dimension,array $period,array $inventory=[]): array {
        $rows=$response['rows']??[];if(!is_array($rows)||count($rows)>self::LIMIT)throw new RuntimeException('Report non valido');
        if($dimension==='total'){if(count($rows)>1)throw new RuntimeException('Report non valido');return $rows?[self::metric($rows[0])]:[['clicks'=>0,'impressions'=>0,'ctr'=>null,'position'=>null]];}
        $allowed=array_fill_keys(array_column($inventory,'url'),true);$out=[];
        foreach($rows as $r){$k=$r['keys'][0]??null;if(!is_string($k)||strlen($k)>4096||!preg_match('//u',$k)||isset($out[$k]))throw new RuntimeException('Report non valido');$m=self::metric($r);
            if($dimension==='page'&&!isset($allowed[$k]))continue;
            if($dimension==='date'&&(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$k)||$k<$period['start']||$k>$period['end']))throw new RuntimeException('Data non valida');
            if($dimension==='query'&&(strlen($k)>400||preg_match('/[\x00-\x1f\x7f]/u',$k)))continue;
            if($dimension==='country'&&!preg_match('/^[a-z]{3}$/iD',$k))continue;
            if($dimension==='device'&&!in_array($k,['DESKTOP','MOBILE','TABLET'],true))continue;
            $out[$k]=$m;
        }return $out;
    }
    public static function display(?array $m,string $key): string {
        $v=$m[$key]??null;if($v===null)return 'N/D';return match($key){'ctr'=>number_format($v*100,2,',','.').'%', 'position'=>number_format($v,1,',','.'),default=>number_format($v,0,',','.')};
    }
    private static function b64(string $s): string {return rtrim(strtr(base64_encode($s),'+/','-_'),'=');}
    private static function request(string $url,?string $body,array $headers,float $deadline): array {
        $ms=(int)min(9000,max(0,($deadline-microtime(true))*1000));if($ms<200)throw new RuntimeException('Tempo di lettura esaurito');
        $ch=curl_init($url);if($ch===false)throw new RuntimeException('Connessione non disponibile');$buf='';
        curl_setopt_array($ch,[CURLOPT_HTTPHEADER=>$headers,CURLOPT_CONNECTTIMEOUT_MS=>min(3500,$ms),CURLOPT_TIMEOUT_MS=>$ms,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_WRITEFUNCTION=>static function($ch,string $data)use(&$buf):int{if(strlen($buf)+strlen($data)>4194304)return 0;$buf.=$data;return strlen($data);}]);
        if($body!==null)curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body]);
        try{$ok=curl_exec($ch);if($ok===false||curl_getinfo($ch,CURLINFO_HTTP_CODE)!==200)throw new RuntimeException('Servizio Google non disponibile');$r=json_decode($buf,true,64,JSON_THROW_ON_ERROR);if(!is_array($r))throw new RuntimeException('Risposta non valida');return $r;}finally{curl_close($ch);}
    }
    private static function connect(float $deadline): array {
        if(!self::configured())throw new RuntimeException('Configurazione assente');if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
        $cfg=require self::dir().'/seo-search-console.local.php';$site=self::site(is_array($cfg)?($cfg['site_url']??null):null);
        $raw=@file_get_contents(self::dir().'/seo-analytics-service-account.local.json',false,null,0,32769);if(!is_string($raw)||strlen($raw)>32768)throw new RuntimeException('Credenziale non valida');$key=json_decode($raw,true,16,JSON_THROW_ON_ERROR);$email=$key['client_email']??null;$pem=$key['private_key']??null;
        if(($key['type']??null)!=='service_account'||!is_string($email)||!filter_var($email,FILTER_VALIDATE_EMAIL)||!is_string($pem))throw new RuntimeException('Credenziale non valida');
        $now=time();$jwt=self::b64('{"alg":"RS256","typ":"JWT"}').'.'.self::b64(json_encode(['iss'=>$email,'scope'=>'https://www.googleapis.com/auth/webmasters.readonly','aud'=>'https://oauth2.googleapis.com/token','iat'=>$now,'exp'=>$now+600],JSON_THROW_ON_ERROR));if(!@openssl_sign($jwt,$sig,$pem,OPENSSL_ALGO_SHA256))throw new RuntimeException('Credenziale non valida');
        $token=self::request('https://oauth2.googleapis.com/token',http_build_query(['grant_type'=>'urn:ietf:params:oauth:grant-type:jwt-bearer','assertion'=>$jwt.'.'.self::b64($sig)],'','&',PHP_QUERY_RFC3986),['Content-Type: application/x-www-form-urlencoded'],$deadline);$access=$token['access_token']??null;
        if(!is_string($access)||!preg_match('/^[A-Za-z0-9._~+\/-]+={0,2}$/D',$access))throw new RuntimeException('Token non valido');return [$site,['Content-Type: application/json','Authorization: Bearer '.$access]];
    }
    public static function fetch(array $inventory,string $days): array {
        $period=self::period($days);$deadline=microtime(true)+23;[$site,$headers]=self::connect($deadline);$url='https://www.googleapis.com/webmasters/v3/sites/'.rawurlencode($site).'/searchAnalytics/query';
        $query=static function(string $dimension,bool $previous=false)use($period,$url,$headers,$deadline,$inventory):array{
            $p=$period;if($previous){$p['start']=$period['previous_start'];$p['end']=$period['previous_end'];}
            $body=['startDate'=>$p['start'],'endDate'=>$p['end'],'type'=>'web','dataState'=>'final','aggregationType'=>$dimension==='page'?'auto':'byProperty','rowLimit'=>$dimension==='page'?self::LIMIT:($dimension==='query'?20:250)];if($dimension!=='total')$body['dimensions']=[$dimension];
            return self::parse(self::request($url,json_encode($body,JSON_THROW_ON_ERROR),$headers,$deadline),$dimension,$p,$inventory);
        };
        $out=['at'=>gmdate('Y-m-d H:i:s'),'period'=>$period,'total'=>$query('total')[0]];
        // Optional reads fail independently. Missing page rows are never inferred as zero.
        foreach(['previous','date','page','query','country','device'] as $dim){try{$out[$dim]=$dim==='previous'?$query('total',true)[0]:$query($dim);}catch(Throwable $e){$out[$dim]=null;}}
        return $out;
    }
    public static function sort(array $rows,?array $report,string $key): array {
        if(!in_array($key,['clicks','impressions','ctr','position'],true)||$report===null)return $rows;
        uasort($rows,static function($a,$b)use($report,$key){$x=$report['page'][$a['url']][$key]??null;$y=$report['page'][$b['url']][$key]??null;if($x===null||$y===null)return $x===null?($y===null?0:1):-1;return $key==='position'?($x<=>$y):($y<=>$x);});return $rows;
    }
    private static function str(mixed $v): string {return is_string($v)&&strlen($v)<=4096&&preg_match('//u',$v)?$v:'';}
    public static function sitemaps(): array {
        $deadline=microtime(true)+15;[$site,$headers]=self::connect($deadline);$r=self::request('https://www.googleapis.com/webmasters/v3/sites/'.rawurlencode($site).'/sitemaps',null,$headers,$deadline);$out=[];
        foreach(array_slice($r['sitemap']??[],0,100) as $s){$path=self::str($s['path']??null);if(!str_starts_with($path,'https://'.self::HOST.'/'))continue;$out[]=['path'=>$path,'submitted'=>self::str($s['lastSubmitted']??null),'downloaded'=>self::str($s['lastDownloaded']??null),'pending'=>($s['isPending']??false)===true,'errors'=>self::str((string)($s['errors']??'')),'warnings'=>self::str((string)($s['warnings']??''))];}return $out;
    }
    public static function inspect(string $url): array {
        if(!str_starts_with($url,'https://'.self::HOST.'/'))throw new RuntimeException('URL non valido');$deadline=microtime(true)+15;[$site,$headers]=self::connect($deadline);
        $r=self::request('https://searchconsole.googleapis.com/v1/urlInspection/index:inspect',json_encode(['inspectionUrl'=>$url,'siteUrl'=>$site,'languageCode'=>'it'],JSON_THROW_ON_ERROR),$headers,$deadline);$idx=$r['inspectionResult']['indexStatusResult']??null;if(!is_array($idx))throw new RuntimeException('Risposta non valida');$out=[];foreach(['verdict','coverageState','indexingState','lastCrawlTime','googleCanonical','userCanonical','pageFetchState'] as $k)$out[$k]=self::str($idx[$k]??null);return $out;
    }
}
