<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }
require_once __DIR__.'/EcbFxRateService.php';

/** Experimental, opt-in public-page fallback. No account sessions, anti-bot bypass,
 * redirects or guessed offers. Robots and explicit configuration both must allow
 * fetching. Transport is injected so parsing and budget controls are testable.
 */
final class DF_PublicPagePriceFallback {
    private array $cfg;
    private array $markets;
    private DF_EcbFxRateService $fx;
    private $fetch;
    private string $cacheDir;
    private int $now;
    private int $pageFetches=0;
    private int $attemptedMarkets=0;
    private array $traceSeen=[];
    private ?array $rates=null;
    private bool $loadedFx=false;
    private float $startedAt;
    private string $diagnosticFile;
    public function __construct(array $config,array $markets,?DF_EcbFxRateService $fx=null,?callable $fetch=null,?string $cacheDir=null,?int $now=null,?string $diagnosticFile=null){
        $this->cfg=$config;$this->markets=$markets;
        $this->fx=$fx??new DF_EcbFxRateService();$this->fetch=$fetch;
        $this->cacheDir=$cacheDir??dirname(__DIR__).'/runtime/state/public-pages';
        $this->now=$now??time();$this->startedAt=microtime(true);
        $this->diagnosticFile=$diagnosticFile??dirname(__DIR__).'/runtime/diagnostics/public-page-'.gmdate('Y-m-d',$this->now).'.jsonl';
    }
    public function enabled():bool{return ($this->cfg['enabled'] ?? false) === true;}
    /** Private, bounded diagnostic: no ASIN, credentials, URLs, cookies or HTML.
     * Never surfaced in compare-batch JSON or the frontend. Stored under
     * app/runtime/ protected by app/.htaccess and app/runtime/.htaccess.
     */
    private function trace(string $market,string $reason,int $httpStatus=0):void {
        if (!$this->enabled() || !preg_match('/^[A-Z]{2}$/D',$market) || !preg_match('/^[a-z_]+$/D',$reason)) return;
        // Multi-product searches must not write one identical diagnostic for
        // each ASIN when the same marketplace is already unavailable.
        $fingerprint=$market.':'.$reason;
        if(isset($this->traceSeen[$fingerprint]))return;
        $this->traceSeen[$fingerprint]=true;
        $dir=dirname($this->diagnosticFile);
        if(!is_dir($dir))@mkdir($dir,0700,true);
        if(!is_dir($dir)||!is_writable($dir))return;
        clearstatcache(true,$this->diagnosticFile);
        if(is_file($this->diagnosticFile)&&(int)@filesize($this->diagnosticFile)>500000)return;
        $entry=['at'=>gmdate('c',$this->now),'market'=>$market,'event'=>$reason];
        if($httpStatus>=100 && $httpStatus<=599)$entry['http']=$httpStatus;
        @file_put_contents($this->diagnosticFile,json_encode($entry,JSON_UNESCAPED_SLASHES)."\n",FILE_APPEND|LOCK_EX);
        @chmod($this->diagnosticFile,0600);
    }
    private function load(string $key,int $ttl):?array {
        $path=$this->cacheDir.'/'.hash('sha256',$key).'.json';
        if(!is_file($path))return null;
        $raw=@file_get_contents($path);$val=is_string($raw)?json_decode($raw,true):null;
        return is_array($val) && isset($val['at'],$val['data']) && ($this->now-(int)$val['at'])>=0 && ($this->now-(int)$val['at'])<=$ttl ? $val['data']:null;
    }
    private function save(string $key,array $data):void {
        if(!is_dir($this->cacheDir))@mkdir($this->cacheDir,0700,true);
        if(!is_dir($this->cacheDir)||!is_writable($this->cacheDir))return;
        $file=$this->cacheDir.'/'.hash('sha256',$key).'.json';
        $tmp=@tempnam($this->cacheDir,'dp_');if(!$tmp)return;
        @chmod($tmp,0600);
        if(@file_put_contents($tmp,json_encode(['at'=>$this->now,'data'=>$data],JSON_UNESCAPED_SLASHES),LOCK_EX)!==false)@rename($tmp,$file);
        else @unlink($tmp);
        // Amortized cleanup prevents unbounded disk growth on shared hosting.
        if(random_int(1,40)===1){
            $count=0;
            foreach((glob($this->cacheDir.'/*.json')?:[]) as $stale){
                if(++$count>1200)break;
                if(is_file($stale) && filemtime($stale)<$this->now-2*86400)@unlink($stale);
            }
        }
    }
    /** Fixed-host-only, no redirects/cookies/browser impersonation, bounded response. */
    private function request(string $url):array {
        if($this->fetch!==null){$out=($this->fetch)($url);return is_array($out)?$out:['status'=>0,'body'=>''];}
        if(!function_exists('curl_init')){
            $ctx=stream_context_create(['http'=>['method'=>'GET','timeout'=>4,'follow_location'=>0,'max_redirects'=>0,'ignore_errors'=>true,
                'header'=>"User-Agent: DealFinderPublicPrice/1.0 (+https://dealfinder.altervista.org/search/)\r\nAccept: text/html, text/plain;q=0.9\r\n"],
                'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true]]);
            $body=@file_get_contents($url,false,$ctx,0,1500001);
            $status=0;
            foreach(($http_response_header??[]) as $header){if(preg_match('~^HTTP/[0-9.]+\s+([0-9]{3})~',$header,$m)){$status=(int)$m[1];break;}}
            return ['status'=>$status,'body'=>is_string($body)&&strlen($body)<=1500000?$body:''];
        }
        $ch=curl_init($url);if(!$ch)return ['status'=>0,'body'=>''];
        $buffer='';$max=1500000;
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>false,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>4,
            CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_USERAGENT=>'DealFinderPublicPrice/1.0 (+https://dealfinder.altervista.org/search/)',
            CURLOPT_HTTPHEADER=>['Accept: text/html, text/plain;q=0.9','Accept-Language: en;q=0.8'],
            CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$buffer,$max):int {
                if(strlen($buffer)+strlen($chunk)>$max)return 0;
                $buffer.=$chunk;return strlen($chunk);
            }]);
        $success=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
        return ['status'=>$success===false?0:$status,'body'=>$success===false?'':$buffer];
    }
    /** Fail closed on unreadable or unknown robots files. Longest rule wins. */
    public static function robotsAllows(string $rules,string $path,string $userAgent='DealFinderPublicPrice'):bool {
        if(strlen($rules)>300000 || trim($rules)==='')return false;
        $groups=[];$agents=[];$records=[];
        $flush=static function()use(&$groups,&$agents,&$records):void {
            if($agents)$groups[]=['agents'=>$agents,'rules'=>$records];$agents=[];$records=[];
        };
        foreach(preg_split('/\r?\n/',$rules) as $line){
            $line=trim(explode('#',$line,2)[0]);
            if($line==='')continue;
            if(!preg_match('/^(user-agent|allow|disallow)\s*:\s*(.*)$/i',$line,$m))continue;
            $key=strtolower($m[1]);$value=trim($m[2]);
            if($key==='user-agent'){
                if($records)$flush();$agents[]=strtolower($value);
            }elseif($agents){$records[]=['type'=>$key,'path'=>$value];}
        }
        $flush();
        $specific=[];$wild=[];
        foreach($groups as $g){
            if(in_array(strtolower($userAgent),$g['agents'],true))$specific=array_merge($specific,$g['rules']);
            elseif(in_array('*',$g['agents'],true))$wild=array_merge($wild,$g['rules']);
        }
        $selected=$specific?:$wild;
        if(!$selected)return true;
        $decision=true;$longest=-1;
        foreach($selected as $rule){
            $pattern=$rule['path'];if($pattern==='')continue;
            $anchored=str_ends_with($pattern,'$');if($anchored)$pattern=substr($pattern,0,-1);
            $regex='~^'.str_replace('\*','.*',preg_quote($pattern,'~')).($anchored?'$':'').'~';
            if(@preg_match($regex,$path)!==1)continue;
            $length=strlen(str_replace('*','',$pattern));
            if($length>$longest || ($length===$longest && $rule['type']==='allow')){
                $decision=$rule['type']==='allow';$longest=$length;
            }
        }
        return $decision;
    }
    private function allowed(string $host,string $path,string $market):bool {
        $key='robots:'.$host;
        $cached=$this->load($key,86400);
        if($cached===null){
            $response=$this->request('https://'.$host.'/robots.txt');
            $body=(string)($response['body']??'');
            if(($response['status']??0)!==200 || strlen($body)>300000){$this->trace($market,'robots_unavailable',(int)($response['status']??0));$this->save($key,['allowed'=>false]);return false;}
            $cached=['text'=>$body];$this->save($key,$cached);
        }
        $allowed=isset($cached['text']) && self::robotsAllows($cached['text'],$path);
        if(!$allowed)$this->trace($market,isset($cached['text'])?'robots_disallowed':'robots_unavailable_cached');
        return $allowed;
    }
    /** Strict PDP identity and unambiguous price. Never infer from unrelated offers. */
    public static function parseOffer(string $html,string $asin,string $currency,string $expectedHost=''):?array {
        if(strlen($html)>1500000 || strlen($html)<100 || !preg_match('/^[A-Z0-9]{10}$/D',$asin))return null;
        if(preg_match('/captcha|robot check|automated access|enter the characters you see|api-services-support@/i',$html))return null;
        if(!class_exists('DOMDocument')) return self::parseWithoutDom($html,$asin,$currency,$expectedHost);
        $dom=new DOMDocument();$before=libxml_use_internal_errors(true);
        $ok=@$dom->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);
        libxml_clear_errors();libxml_use_internal_errors($before);
        if(!$ok)return null;
        $xp=new DOMXPath($dom);
        $identity=false;
        foreach($xp->query('//link[translate(@rel,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="canonical"]') as $node){
            $url=$node->getAttribute('href');
            if($expectedHost!=='' && strtolower((string)parse_url($url,PHP_URL_HOST))!==strtolower($expectedHost))return null;
            if(preg_match('~/dp/([A-Z0-9]{10})(?:[/?]|$)~i',$url,$m)){
                if(strtoupper($m[1])!==$asin)return null;
                $identity=true;
            }
        }
        foreach($xp->query('//input[@id="ASIN" or @name="ASIN"]') as $n){
            $v=strtoupper(trim($n->getAttribute('value')));
            if(preg_match('/^[A-Z0-9]{10}$/D',$v)){
                if($v!==$asin)return null;$identity=true;
            }
        }
        if(!$identity)return null;
        $prices=[];
        foreach($xp->query('//script[@type="application/ld+json"]') as $script){
            $obj=json_decode(trim($script->textContent),true,16);
            if(!is_array($obj))continue;
            $stack=[$obj];
            while($stack){
                $part=array_pop($stack);
                if(!is_array($part))continue;
                if(isset($part['offers']) && is_array($part['offers'])){
                    $offers=$part['offers'];
                    foreach(isset($offers['price'])?[$offers]:$offers as $offer){
                        if(!is_array($offer))continue;
                        if(strtoupper((string)($offer['priceCurrency']??''))!==$currency)continue;
                        if(isset($offer['availability']) && stripos((string)$offer['availability'],'outofstock')!==false)continue;
                        $prices[]=self::num($offer['price']??null);
                    }
                }
                foreach($part as $v)if(is_array($v))$stack[]=$v;
            }
        }
        // HTML microdata can provide the same primary PDP price.
        foreach($xp->query('//meta[@property="product:price:amount" or @itemprop="price"]') as $n){
            $money=$n->getAttribute('content');
            $parent=$n->parentNode;
            if($parent instanceof DOMElement && $parent->hasAttribute('itemtype') && stripos($parent->getAttribute('itemtype'),'aggregateOffer')!==false)continue;
            $prices[]=self::num($money);
        }
        // Only use price-to-pay container; do not pull arbitrary related prices.
        foreach($xp->query('//*[@id="corePrice_feature_div" or @id="corePriceDisplay_desktop_feature_div" or @id="apex_desktop"]//*[contains(concat(" ",normalize-space(@class)," ")," a-price ") and not(contains(@class,"a-text-price"))]') as $node){
            $whole=$xp->query('.//*[contains(concat(" ",normalize-space(@class)," ")," a-price-whole ")]', $node)->item(0);
            $frac=$xp->query('.//*[contains(concat(" ",normalize-space(@class)," ")," a-price-fraction ")]', $node)->item(0);
            if($whole && $frac){$prices[]=self::num(trim($whole->textContent).'.'.trim($frac->textContent));break;}
        }
        return self::finalizePrices($prices,$currency);
    }
    /** Fallback for shared hosting without ext-dom; conservative exact-ASIN rules. */
    private static function parseWithoutDom(string $html,string $asin,string $currency,string $expectedHost):?array {
        if(!preg_match('~<link\b[^>]*\brel=["\']canonical["\'][^>]*\bhref=["\']([^"\']+)~i',$html,$cm)){
            if(!preg_match('~<input\b[^>]*(?:id|name)=["\']ASIN["\'][^>]*\bvalue=["\']([A-Z0-9]{10})["\']~i',$html,$am))return null;
            if(strtoupper($am[1])!==$asin)return null;
        }else{
            if($expectedHost!=='' && strtolower((string)parse_url($cm[1],PHP_URL_HOST))!==strtolower($expectedHost))return null;
            if(!preg_match('~/dp/([A-Z0-9]{10})(?:[/?]|$)~i',$cm[1],$m) || strtoupper($m[1])!==$asin)return null;
        }
        $prices=[];
        if(preg_match_all('~<script\b[^>]*type=["\']application/ld\+json["\'][^>]*>(.*?)</script>~is',$html,$scripts)){
            foreach($scripts[1] as $raw){
                $obj=json_decode(html_entity_decode($raw,ENT_QUOTES|ENT_HTML5,'UTF-8'),true,16);
                if(!is_array($obj))continue;
                $stack=[$obj];
                while($stack){
                    $o=array_pop($stack);if(!is_array($o))continue;
                    if(isset($o['offers'])&&is_array($o['offers'])){
                        $offers=$o['offers'];foreach(isset($offers['price'])?[$offers]:$offers as $entry){
                            if(!is_array($entry)||strtoupper((string)($entry['priceCurrency']??''))!==$currency)continue;
                            if(isset($entry['availability'])&&stripos((string)$entry['availability'],'outofstock')!==false)continue;
                            $prices[]=self::num($entry['price']??null);
                        }
                    }
                    foreach($o as $v)if(is_array($v))$stack[]=$v;
                }
            }
        }
        if(preg_match_all('~<meta\b[^>]*(?:property=["\']product:price:amount["\']|itemprop=["\']price["\'])[^>]*\bcontent=["\']([0-9.,]+)["\']~i',$html,$meta)){
            foreach($meta[1] as $v)$prices[]=self::num($v);
        }
        if(preg_match('~<div\b[^>]*id=["\'](?:corePrice_feature_div|corePriceDisplay_desktop_feature_div)["\'][^>]*>(.{0,12000})~is',$html,$region)){
            if(preg_match('~class=["\'][^"\']*a-price-whole[^"\']*["\'][^>]*>([0-9.,]+)~i',$region[1],$w)
                &&preg_match('~class=["\'][^"\']*a-price-fraction[^"\']*["\'][^>]*>([0-9]{2})~i',$region[1],$f)){
                $wholeDigits=preg_replace('/[^0-9]/','',$w[1]);
                $prices[]=self::num($wholeDigits.'.'.$f[1]);
            }
        }
        return self::finalizePrices($prices,$currency);
    }
    private static function finalizePrices(array $prices,string $currency):?array {
        $prices=array_values(array_filter($prices,static fn($v):bool=>is_float($v)&&is_finite($v)&&$v>0&&$v<1000000));
        if(!$prices)return null;
        $first=$prices[0];foreach($prices as $p)if(abs($p-$first)>0.011)return null;
        return ['amount'=>round($first,2),'currency'=>$currency];
    }
    private static function num(mixed $value):?float {
        if(!is_string($value)&&!is_numeric($value))return null;
        $v=trim((string)$value);
        $v=str_replace(["\xC2\xA0",' '], '', $v);
        // Handle localized amounts: 1.234,56 / 1,234.56 / 129,99.
        if(!preg_match('/^[0-9][0-9.,]*$/D',$v))return null;
        $comma=strrpos($v,',');$dot=strrpos($v,'.');
        if($comma!==false && $dot!==false)$decimal=$comma>$dot?',':'.';
        elseif($comma!==false)$decimal=',';
        else $decimal='.';
        if($decimal===','){$v=str_replace('.','',$v);$v=str_replace(',','.',$v);}
        else $v=str_replace(',','',$v);
        return is_numeric($v)?(float)$v:null;
    }
    private function price(string $code,string $asin):?array {
        $meta=$this->markets[$code]??null;if(!is_array($meta))return null;
        $currency=(['IT'=>'EUR','DE'=>'EUR','FR'=>'EUR','ES'=>'EUR','UK'=>'GBP','NL'=>'EUR','BE'=>'EUR','IE'=>'EUR','PL'=>'PLN','SE'=>'SEK','TR'=>'TRY'])[$code]??'';
        $host='www.'.($meta['domain']??'');
        if(!preg_match('/^www\.amazon\.(?:it|de|fr|es|nl|pl|se|ie|co\.uk|com\.be|com\.tr)$/D',$host))return null;
        if(!in_array($currency,['EUR','GBP','PLN','SEK','TRY'],true))return null;
        $key='offer:'.$code.':'.$asin;
        $cached=$this->load($key,3600);
        if($cached!==null){
            if(isset($cached['offer'])){$this->trace($code,'positive_cache');return $cached['offer'];}
            // Old negative results expire earlier to permit diagnosis/retry.
            if($this->load($key,600)!==null){$this->trace($code,'negative_cache');return null;}
        }
        // A challenge on one product indicates the storefront is blocking this
        // form of automated access; pause the ENTIRE marketplace for one hour.
        // Never rotate IPs/clients, change identity or bypass the challenge.
        // This is checked before the per-batch request budget, so suppressed
        // markets do not consume attempts that can be used on permitted pages.
        if($this->load('market_pause:'.$code,3600)!==null){$this->trace($code,'market_cooldown');return null;}
        $max=min(6,max(1,(int)($this->cfg['max_requests_per_batch']??3)));
        if($this->attemptedMarkets >= $max || $this->pageFetches >= $max){$this->trace($code,'batch_request_limit');return null;}
        if(microtime(true)-$this->startedAt>9){$this->trace($code,'batch_time_limit');return null;}
        $path='/dp/'.$asin;
        if(!$this->allowed($host,$path,$code))return null;
        // A robots disallow is not an actual page request; do not spend a
        // limited product-fetch slot on a storefront that cannot be crawled.
        $this->attemptedMarkets++;
        $this->pageFetches++;
        $r=$this->request('https://'.$host.$path);
        $html=(string)($r['body']??'');
        $parsed=($r['status']??0)===200?self::parseOffer($html,$asin,$currency,$host):null;
        if(!$parsed){
            $http=(int)($r['status']??0);
            $reason=$http!==200?'page_http_failed':
                (preg_match('/captcha|robot check|automated access|enter the characters you see/i',$html)?'page_challenge':'page_unparseable');
            $this->trace($code,$reason,$http);
            if($reason==='page_challenge' || in_array($http,[403,429],true)){
                // Persist a short circuit breaker across concurrent searches.
                // A denial is a stop signal, not an opportunity to try harder.
                $this->save('market_pause:'.$code,['reason'=>$reason]);
            }
            $this->save($key,['offer'=>null]);return null;
        }
        if($currency!=='EUR'&&!$this->loadedFx){$this->rates=$this->fx->rates();$this->loadedFx=true;}
        $eur=$this->fx->toEuros($parsed['amount'],$currency,$this->rates);
        if($eur===null){$this->trace($code,'fx_unavailable');return null;}
        $offer=['asin'=>$asin,'amount'=>$parsed['amount'],'currency'=>$currency,'amountEur'=>$eur,
            'shipping'=>null,'shippingVerified'=>false,'coupon'=>null,'couponVerified'=>false,
            'total'=>null,'totalVerified'=>false,'discountPercent'=>null,'retrievedAt'=>gmdate('c',$this->now),
            // Backend-only provenance: frontend consumes the existing price fields.
            'source'=>'public_page'];
        $this->save($key,['offer'=>$offer]);$this->trace($code,'price_accepted');return $offer;
    }
    /** Keep acquisition provenance in private cache, not in the page JSON. */
    public static function publicOutput(array $output):array {
        foreach($output['countries']??[] as $ix=>$unused){
            unset($output['countries'][$ix]['fallback_loaded']);
            foreach($output['countries'][$ix]['items']??[] as $asin=>$offer){
                if(is_array($offer))unset($output['countries'][$ix]['items'][$asin]['source']);
            }
        }
        return $output;
    }
    public function enrich(array $output,array $asins):array {
        if(!$this->enabled()||empty($output['countries']))return $output;
        $allowedMarkets=array_map('strtoupper',(array)($this->cfg['markets']??[]));
        foreach($output['countries'] as &$row){
            $market=strtoupper((string)($row['market']??''));
            if(!in_array($market,$allowedMarkets,true) || !isset($this->markets[$market]))continue;
            $missing=0;$loaded=0;
            foreach($asins as $asin){
                $asin=strtoupper((string)$asin);
                if(!preg_match('/^[A-Z0-9]{10}$/D',$asin))continue;
                if(isset($row['items'][$asin]['amountEur']) && is_numeric($row['items'][$asin]['amountEur']))continue;
                $missing++;
                $offer=$this->price($market,$asin);
                if($offer!==null){$row['items'][$asin]=$offer;$loaded++;}
            }
            if($loaded){$row['state']='completed';$row['fallback_loaded']=$loaded;}
        }
        unset($row);
        return $output;
    }
}
