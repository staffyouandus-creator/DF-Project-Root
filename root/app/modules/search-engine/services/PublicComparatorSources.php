<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }
/**
 * Experimental PUBLIC comparators, integrated into compare-batch. Does not
 * circumvent challenges or access private APIs. Only narrowly validated
 * ASIN-specific, dated and public marketplace price tables are eligible.
 * This is NOT a grant of permission to republish third-party prices.
 */
final class DF_PublicComparatorSources {
    private array $cfg;
    private array $markets;
    private $fetch;
    private string $cacheDir;
    private string $logPath;
    private int $now;
    private int $requests = 0;
    private float $start;
    private array $logged=[];
    public function __construct(array $config,array $markets,?callable $fetch=null,?string $cacheDir=null,?int $now=null,?string $logPath=null) {
        $this->cfg=$config; $this->markets=$markets; $this->fetch=$fetch;
        $this->cacheDir=$cacheDir??dirname(__DIR__).'/runtime/state/public-comparators';
        $this->now=$now??time();$this->start=microtime(true);
        $this->logPath=$logPath??dirname(__DIR__).'/runtime/diagnostics/public-comparators-'.gmdate('Y-m-d',$this->now).'.jsonl';
    }
    public function enabled():bool {return ($this->cfg['enabled']??false)===true;}
    /** Rate-limit diagnostics across HTTP requests, not just within a single PHP request. */
    private function event(string $source,string $event,int $status=0):void {
        if(!$this->enabled()||!preg_match('/^[a-z_-]{3,48}$/D',$event))return;
        $key=$source.'|'.$event.'|'.$status;
        if(isset($this->logged[$key]))return;
        $this->logged[$key]=true;
        if(!is_dir($this->cacheDir))@mkdir($this->cacheDir,0700,true);
        if(!is_dir($this->cacheDir)||!is_writable($this->cacheDir))return;
        $statePath=$this->cacheDir.'/diagnostic-events.json';
        $fh=@fopen($statePath,'c+');
        if(!$fh)return;
        @chmod($statePath,0600);
        $write=false;
        if(@flock($fh,LOCK_EX)) {
            $raw=stream_get_contents($fh,50001);
            $state=is_string($raw)&&strlen($raw)<=50000?json_decode($raw,true):[];
            if(!is_array($state))$state=[];
            $state=array_filter($state,fn($at)=>is_int($at)&&$at<=$this->now&&$at>$this->now-900);
            if(!isset($state[$key])) {
                $write=true;$state[$key]=$this->now;
                @ftruncate($fh,0);@rewind($fh);
                @fwrite($fh,json_encode($state,JSON_UNESCAPED_SLASHES));@fflush($fh);
            }
            @flock($fh,LOCK_UN);
        }
        fclose($fh);
        if(!$write)return;
        $dir=dirname($this->logPath);if(!is_dir($dir))@mkdir($dir,0700,true);
        if(!is_dir($dir)||!is_writable($dir))return;
        if(is_file($this->logPath)&&(int)@filesize($this->logPath)>350000)return;
        $record=['at'=>gmdate('c',$this->now),'source'=>$source,'event'=>$event];
        if($status>=100&&$status<600)$record['http']=$status;
        @file_put_contents($this->logPath,json_encode($record,JSON_UNESCAPED_SLASHES)."\n",FILE_APPEND|LOCK_EX);
        @chmod($this->logPath,0600);
    }
    /** Pause an entire source after a denial/overload, respecting bounded Retry-After. */
    private function pauseSeconds(array $response,int $status):int {
        $base=$status===429?3600:($status===403||$status===401?7200:1800);
        $header=trim((string)($response['retry_after']??''));
        $asked=0;
        if(preg_match('/^[0-9]{1,8}$/D',$header))$asked=(int)$header;
        elseif($header!==''&&strlen($header)<100){$date=strtotime($header);if($date!==false)$asked=max(0,$date-$this->now);}
        return max(300,min(21600,max($base,$asked)));
    }
    private function pause(string $source,array $response,int $status):void {
        $seconds=$this->pauseSeconds($response,$status);
        $this->store('pause:'.$source,['until'=>$this->now+$seconds,'http'=>$status]);
        $this->event($source,'source_pause_started',$status);
    }
    private function paused(string $source):bool {
        $record=$this->cached('pause:'.$source,21600);
        if($record===null||($record['until']??0)<=$this->now)return false;
        $this->event($source,'source_cooldown',(int)($record['http']??0));
        return true;
    }
    private function cached(string $key,int $ttl):?array {
        $path=$this->cacheDir.'/'.hash('sha256',$key).'.json';
        if(!is_file($path)||@filesize($path)>250000)return null;
        $obj=json_decode((string)@file_get_contents($path),true);
        if(!is_array($obj)||!is_int($obj['at']??null)||!isset($obj['value'])||!is_array($obj['value']))return null;
        $age=$this->now-$obj['at'];return $age>=0&&$age<=$ttl?$obj['value']:null;
    }
    private function store(string $key,array $value):void {
        if(!is_dir($this->cacheDir))@mkdir($this->cacheDir,0700,true);
        if(!is_dir($this->cacheDir)||!is_writable($this->cacheDir))return;
        $path=$this->cacheDir.'/'.hash('sha256',$key).'.json';
        $tmp=@tempnam($this->cacheDir,'cmp_');if(!$tmp)return;@chmod($tmp,0600);
        $text=json_encode(['at'=>$this->now,'value'=>$value],JSON_UNESCAPED_SLASHES);
        if($text!==false && @file_put_contents($tmp,$text,LOCK_EX)!==false)@rename($tmp,$path);else @unlink($tmp);
    }
    /** No redirected requests, cookies, proxy, fabricated browser identity or unbounded downloads. */
    private function get(string $url):array {
        if($this->fetch!==null){$r=($this->fetch)($url);return is_array($r)?$r:['status'=>0,'body'=>''];}
        $ctx=stream_context_create(['http'=>['method'=>'GET','timeout'=>4,'follow_location'=>0,'max_redirects'=>0,
            'ignore_errors'=>true,'header'=>"User-Agent: DealFinderThirdPartyResearch/1.0 (+https://dealfinder.altervista.org/search/)\r\nAccept: text/html,text/plain;q=0.8\r\nConnection: close\r\n"],
            'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true]]);
        $handle=@fopen($url,'rb',false,$ctx);
        if($handle===false)return ['status'=>0,'body'=>''];
        $headers=stream_get_meta_data($handle)['wrapper_data']??[];
        $status=0;
        foreach((array)$headers as $header)if(preg_match('~^HTTP/\S+\s+(\d{3})~i',(string)$header,$m))$status=(int)$m[1];
        $body=(string)stream_get_contents($handle,524289);fclose($handle);
        $retryAfter='';
        foreach((array)$headers as $header)if(preg_match('/^Retry-After:\s*(.{1,95})$/i',(string)$header,$m))$retryAfter=trim($m[1]);
        return ['status'=>$status,'body'=>strlen($body)>524288?'':$body,'retry_after'=>$retryAfter];
    }
    /** Conservative robots access: unavailable/unreadable robots means stop. */
    public static function robotsPermit(string $raw,string $path):bool {
        $groups=[];$agents=[];$rules=[];$hasRule=false;
        foreach(preg_split('/\r?\n/',$raw) as $line){
            $line=trim(explode('#',$line,2)[0]);
            if(!preg_match('/^([a-z-]+)\s*:\s*(.*?)\s*$/i',$line,$m))continue;
            $name=strtolower($m[1]);$value=trim($m[2]);
            if($name==='user-agent'){
                if($hasRule){$groups[]=['agents'=>$agents,'rules'=>$rules];$agents=[];$rules=[];$hasRule=false;}
                $agents[]=strtolower($value);
            }elseif($name==='disallow'||$name==='allow'){
                if(!$agents)continue;$hasRule=true;
                $rules[]=[$name,$value];
            }
        }
        if($agents)$groups[]=['agents'=>$agents,'rules'=>$rules];
        $selected=[];$bestAgent=-1;
        foreach($groups as $group){
            $a=-1;
            foreach($group['agents'] as $name){
                if($name==='*')$a=max($a,0);
                if($name!==''&&str_contains('dealfinderthirdpartyresearch',$name))$a=max($a,strlen($name));
            }
            if($a>$bestAgent){$bestAgent=$a;$selected=[];}
            if($a===$bestAgent&&$a>=0)$selected=array_merge($selected,$group['rules']);
        }
        $decision=true;$bestLength=-1;
        foreach($selected as [$kind,$pattern]){
            if($pattern==='')continue;
            if($pattern[0]!=='/')continue;
            $end=str_ends_with($pattern,'$');$p=rtrim($pattern,'$');
            $re='~^'.str_replace('\\*','.*',preg_quote($p,'~')).($end?'$':'').'~';
            if(@preg_match($re,$path)!==1)continue;
            $n=strlen(str_replace('*','',$p));
            if($n>$bestLength||($n===$bestLength&&$kind==='allow')){$decision=$kind==='allow';$bestLength=$n;}
        }
        return $decision;
    }
    private function allowed(string $url,string $source):bool {
        $info=parse_url($url);if(!is_array($info))return false;
        $host=strtolower((string)($info['host']??''));$path=(string)($info['path']??'/');
        $expected=['zonscope'=>'www.zonscope.com','komparzon'=>'komparzon.com'];
        if(!isset($expected[$source])||$host!==$expected[$source]||($info['scheme']??'')!=='https'||(isset($info['user'])||isset($info['pass'])))return false;
        $r=$this->cached('robots:'.$host,3600*6);
        if($r===null){
            $r=$this->get('https://'.$host.'/robots.txt');
            // An overloaded/blocked robots endpoint is NOT a six-hour robots policy.
            // Pause the whole source rather than retrying on the next ASIN/request.
            $status=(int)($r['status']??0);
            if(in_array($status,[401,403,429,500,502,503,504],true)) {
                $this->pause($source,$r,$status);
                $this->event($source,'robots_unavailable',$status);
                return false;
            }
            if($status===200||$status===404)$this->store('robots:'.$host,$r);
        }
        $status=(int)($r['status']??0);
        if($status===404)return true; // RFC robots: absent file permits crawling
        if($status!==200||strlen((string)($r['body']??''))>180000){$this->event($source,'robots_unavailable',$status);return false;}
        if(!self::robotsPermit((string)$r['body'],$path)){$this->event($source,'robots_disallowed');return false;}
        return true;
    }
    private static function cleanText(string $html):string {
        $html=preg_replace('~<(?:script|style|noscript|svg|iframe)\b[^>]*>.*?</(?:script|style|noscript|svg|iframe)>~is',' ',$html);
        $html=preg_replace('~</?(?:p|div|section|article|tr|td|th|li|ul|ol|h[1-6]|a|button|span|br)\b[^>]*>~i',' ',$html);
        $text=html_entity_decode(strip_tags($html),ENT_QUOTES|ENT_HTML5,'UTF-8');
        return trim((string)preg_replace('/\s+/u',' ',$text));
    }
    private static function num(string $s):?float {
        $s=str_replace(["\xc2\xa0","\xe2\x80\xaf",' '],'',$s);
        if(!preg_match('/^[0-9][0-9.,]{0,13}$/D',$s))return null;
        $co=strrpos($s,',');$dot=strrpos($s,'.');
        if($co!==false&&$dot!==false){$s=$co>$dot?str_replace(',','.',str_replace('.','',$s)):str_replace(',','',$s);}
        elseif($co!==false){$s=preg_match('/^[0-9]{1,3}(,[0-9]{3})+$/D',$s)?str_replace(',','',$s):str_replace(',','.',$s);}
        elseif($dot!==false&&preg_match('/^[0-9]{1,3}(\.[0-9]{3})+$/D',$s)){$s=str_replace('.','',$s);}
        $v=is_numeric($s)?(float)$s:0;
        return $v>0&&$v<1000000&&is_finite($v)?round($v,2):null;
    }
    private static function dateOf(string $source,string $text):?int {
        $date=null;
        if($source==='zonscope'&&preg_match('/\bLast updated:\s*(\d{1,2}\s+[A-Za-z]+\s+20\d\d)/i',$text,$m)){
            try{$d=new DateTimeImmutable($m[1].' 00:00:00',new DateTimeZone('Europe/Paris'));$date=$d->getTimestamp();}catch(Throwable $e){}
        }
        if($source==='komparzon'&&preg_match('/\bPrices captured on\s+([A-Za-z]+\s+\d{1,2},\s*20\d\d)\s+at\s+([0-2]\d:[0-5]\d)\s*\(Paris time\)/i',$text,$m)){
            $hour=(int)substr($m[2],0,2);
            if($hour<24){try{$d=new DateTimeImmutable($m[1].' '.$m[2],new DateTimeZone('Europe/Paris'));$date=$d->getTimestamp();}catch(Throwable $e){}}
        }
        return $date;
    }
    /** Inspect only the table area, never 'analysis' narratives, crossed-out prices or recommendations. */
    public static function parsePage(string $source,string $html,string $asin,int $now,int $maxAgeHours=48,bool $acceptUndatedKomparzon=false):array {
        if(!in_array($source,['zonscope','komparzon'],true)||!preg_match('/^[A-Z0-9]{10}$/D',$asin))return [];
        if(strlen($html)>524288||!preg_match('/\b'.preg_quote($asin,'/').'\b/i',$html))return [];
        if(preg_match('~<link\b[^>]*rel=["\']canonical["\'][^>]*href=["\']([^"\']+)~i',$html,$link)){
            if(!preg_match('~/(?:amazon|product)/'.preg_quote($asin,'~').'(?:/|$)~i',$link[1]))return [];
        }
        $text=self::cleanText($html);
        $when=self::dateOf($source,$text);
        $ttl=max(1,min(72,$maxAgeHours))*3600;
        if($when!==null && ($when>$now+300||($now-$when)>$ttl))return [];
        // Some Komparzon product pages say 'Current best price' but do not
        // expose a machine-readable observation time. We MAY read a snapshot
        // with unknown underlying freshness when explicitly configured.
        // This is the FETCH time only, not a claim of current Amazon prices.
        $undated=($when===null);
        if($undated && ($source!=='komparzon'||!$acceptUndatedKomparzon||
           stripos($text,'Current best price')===false))return [];
        if($undated)$when=$now;
        $anchor=$source==='zonscope'?'European comparator':'Price by Amazon marketplace';
        $a=stripos($text,$anchor);if($a===false)return [];
        $end=$source==='zonscope'?'Prices verified in real time':'Current best price';
        $b=stripos($text,$end,$a+strlen($anchor));
        if($b===false||$b-$a>13000||$b<=$a)return [];
        $area=substr($text,$a,$b-$a);
        $markets=['France'=>'FR','Germany'=>'DE','Italy'=>'IT','Spain'=>'ES','Belgium'=>'BE','Netherlands'=>'NL','Ireland'=>'IE','UK'=>'UK','United Kingdom'=>'UK'];
        $found=[];
        if($source==='zonscope'){
            $pattern='~\bAmazon\s+(France|Germany|Italy|Spain|Belgium|Netherlands|Ireland|UK)\s+(amazon\.(?:fr|de|it|es|nl|com\.be|ie|co\.uk))\b\s*((?:Used|Refurbished|New)\s+)?([0-9][0-9.,\s]{0,15})\s*€~i';
            preg_match_all($pattern,$area,$ms,PREG_SET_ORDER);
            $domains=['FR'=>'amazon.fr','DE'=>'amazon.de','IT'=>'amazon.it','ES'=>'amazon.es','BE'=>'amazon.com.be','NL'=>'amazon.nl','IE'=>'amazon.ie','UK'=>'amazon.co.uk'];
            foreach($ms as $m){$code=$markets[ucfirst(strtolower($m[1]))]??null;
                if(!$code||$code==='UK'||strcasecmp((string)$m[2],$domains[$code])!==0||preg_match('/Used|Refurbished/i',(string)$m[3]))continue;
                $val=self::num(trim($m[4]));if($val!==null&&!isset($found[$code]))$found[$code]=['amount'=>$val,'currency'=>'EUR','time'=>$when,'timestampBasis'=>$undated?'page_fetch':'source_observed'];
            }
        }else{
            $pattern='~\bAmazon\s+(France|Germany|Italy|Spain|Belgium|Netherlands|United Kingdom)\b\s*([€£])\s*([0-9][0-9.,\s]{0,15})~iu';
            preg_match_all($pattern,$area,$ms,PREG_SET_ORDER);
            foreach($ms as $m){$code=$markets[ucwords(strtolower($m[1]))]??null;
                if(!$code||$code==='UK'||$m[2]!=='€')continue;
                $val=self::num(trim($m[3]));if($val!==null&&!isset($found[$code]))$found[$code]=['amount'=>$val,'currency'=>'EUR','time'=>$when,'timestampBasis'=>$undated?'page_fetch':'source_observed'];
            }
        }
        return $found;
    }
    private function url(string $source,string $asin,string $title):?string {
        if($source==='komparzon')return 'https://komparzon.com/en/product/'.$asin;
        if($source!=='zonscope')return null;
        $map=(array)($this->cfg['zonscope_product_urls']??[]);
        if(isset($map[$asin]) && is_string($map[$asin]) && preg_match('~^https://www\.zonscope\.com/amazon/'.preg_quote($asin,'~').'/[a-z0-9][a-z0-9-]{0,120}$~D',$map[$asin]))return $map[$asin];
        if($title==='')return null;
        // Best-effort SEO slug: site may require a different canonical slug.
        $slug=strtolower((string)@iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$title));
        $slug=trim((string)preg_replace('/[^a-z0-9]+/','-',$slug),'-');
        $slug=implode('-',array_slice(explode('-',$slug),0,6));
        if(strlen($slug)<4)return null;
        return 'https://www.zonscope.com/amazon/'.$asin.'/'.$slug;
    }
    private function load(string $source,string $asin,string $title):array {
        $key='page:'.$source.':'.$asin;
        $cached=$this->cached($key,
            ($this->cfg['accept_undated_komparzon']??false)===true?300:900);
        if($cached!==null){
            $offers=(array)($cached['offers']??[]);
            $ttl=max(1,min(72,(int)($this->cfg['max_age_hours']??24)))*3600;
            foreach($offers as $code=>$offer){
                $at=(int)($offer['time']??0);
                if(!$at || $at>$this->now+300 || $this->now-$at>$ttl)unset($offers[$code]);
            }
            $this->event($source,'page_cache');return $offers;
        }
        if($this->paused($source))return [];
        $limit=min(4,max(1,(int)($this->cfg['max_requests_per_batch']??2)));
        if($this->requests>=$limit||microtime(true)-$this->start>8){$this->event($source,'batch_limit');return [];}
        $url=$this->url($source,$asin,$title);
        if($url===null){$this->event($source,'source_url_unknown');return [];}
        if(!$this->allowed($url,$source))return [];
        $this->requests++;
        $r=$this->get($url);$status=(int)($r['status']??0);$body=(string)($r['body']??'');
        if(in_array($status,[401,403,429,500,502,503,504],true)||preg_match('/captcha|robot check|automated access/i',$body)){
            $this->pause($source,$r,$status);
            $this->event($source,$status>=500?'page_unavailable':'source_challenge',$status);
            return [];
        }
        if($status!==200||strlen($body)<150){$this->event($source,'page_unavailable',$status);$this->store($key,['offers'=>[]]);return [];}
        $offers=self::parsePage($source,$body,$asin,$this->now,(int)($this->cfg['max_age_hours']??48),
            ($this->cfg['accept_undated_komparzon']??false)===true);
        $undated=false;foreach($offers as $offer){if(($offer['timestampBasis']??'')==='page_fetch'){$undated=true;break;}}
        $this->event($source,$offers?($undated?'table_snapshot_undated':'table_parsed'):'table_missing_or_stale',$status);
        $this->store($key,['offers'=>$offers]);return $offers;
    }
    public function enrich(array $output,array $asins):array {
        if(!$this->enabled()||empty($output['ok'])||!is_array($output['countries']??null))return $output;
        $sources=(array)($this->cfg['sources']??[]);
        $enabled=array_values(array_filter(['komparzon','zonscope'],static fn($s):bool=>($sources[$s]??false)===true));
        if(!$enabled)return $output;
        $limit=min(3,max(1,(int)($this->cfg['max_products_per_batch']??1)));
        $asins=array_slice(array_values(array_unique(array_filter($asins,static fn($s):bool=>is_string($s)&&preg_match('/^[A-Z0-9]{10}$/D',$s)))),0,$limit);
        // A known official offer always wins. Never fetch other sites when all
        // visible marketplace rows already contain a verified price for this ASIN.
        foreach($asins as $asin){
            $title='';$missing=false;
            foreach($output['countries'] as $row){
                $candidate=(string)($row['items'][$asin]['title']??'');
                if($title===''&&$candidate!=='')$title=$candidate;
                if(($row['items'][$asin]['amountEur']??null)===null)$missing=true;
            }
            if(!$missing)continue;
            $values=[];
            foreach($enabled as $source){
                foreach($this->load($source,$asin,$title) as $market=>$record){
                    if(!isset($this->markets[$market])||!is_array($record)||($record['currency']??'')!=='EUR')continue;
                    $values[$market][$source]=$record;
                }
            }
            foreach($output['countries'] as &$row){
                $code=(string)($row['market']??'');
                if(($row['items'][$asin]['amountEur']??null)!==null||empty($values[$code]))continue;
                $records=array_values($values[$code]);
                usort($records,static fn($a,$b):int=>((int)$b['time'])<=>((int)$a['time']));
                if(count($records)>=2&&abs($records[0]['amount']-$records[1]['amount'])/max($records[0]['amount'],$records[1]['amount'])>0.25){$this->event('multiple','price_disagreement');continue;}
                $v=$records[0];$price=$v['amount'];
                $row['items'][$asin]=['asin'=>$asin,'amount'=>$price,'currency'=>'EUR','amountEur'=>$price,
                    'displayEur'=>number_format($price,2,',','.').' €','retrievedAt'=>gmdate('c',$this->now),
                    'observedAt'=>(($v['timestampBasis']??'source_observed')==='source_observed')?gmdate('c',(int)$v['time']):null,
                    'shipping'=>null,'shippingVerified'=>false,'coupon'=>null,'couponVerified'=>false,
                    'total'=>null,'totalVerified'=>false,'discountPercent'=>null,'source'=>'third_party_page'];
                $row['state']='completed';
            }unset($row);
        }
        return $output;
    }
}
