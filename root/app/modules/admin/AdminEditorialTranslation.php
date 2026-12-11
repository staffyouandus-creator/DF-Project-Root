<?php
declare(strict_types=1);
/** Translation is opt-in, server-side and never performed during public rendering. */
final class DF_AdminEditorialTranslation {
    private const GOOGLE_CAP=430000; // rolling 32 days, conservative vs calendar month credit
    private const GOOGLE_DAILY_CAP=14000;
    public static function providers(array $config): array {
        $out=[];
        $g=$config['editorial_translation_google_key']??null;
        if(is_string($g)&&preg_match('/\A[A-Za-z0-9_-]{20,128}\z/D',$g)===1&&($config['editorial_translation_google_quota_verified']??false)===true)$out['google']=$g;
        $d=$config['editorial_translation_deepl_key']??null;$plan=$config['editorial_translation_deepl_plan']??'free';
        if(is_string($d)&&preg_match('/\A[A-Za-z0-9_-]{20,128}(?::fx)?\z/D',$d)===1&&($plan==='developer'||($plan==='free'&&str_ends_with($d,':fx'))))$out['deepl']=$d;
        if(($config['editorial_translation_primary']??'google')==='deepl'&&isset($out['deepl']))$out=['deepl'=>$out['deepl']]+$out;
        return $out;
    }
    public static function ready(array $config): bool {return function_exists('curl_init')&&self::providers($config)!==[];}
    /** Reserve before network call; never refund ambiguous/failed requests. Separate lock survives atomic rename. */
    public static function reserveGoogle(string $dir,int $chars,?int $now=null): bool {
        return self::reserveUsage($dir,'google',$chars,$now);
    }
    /** DeepL telemetry counts submitted characters, not billable success. */
    public static function reserveDeepL(string $dir,int $chars,?int $now=null): bool {
        return self::reserveUsage($dir,'deepl',$chars,$now);
    }
    private static function usagePaths(string $dir,string $provider): array {
        $stem=$dir.'/.df-admin-translation-usage'.($provider==='deepl'?'-deepl':'');
        return [$stem.'.local.json',$stem.'.lock'];
    }
    private static function readDays(string $path,int $now,int $daily): array {
        if(is_link($path))throw new RuntimeException('Registro non disponibile');
        if(!file_exists($path))return [];
        if(!is_file($path))throw new RuntimeException('Registro non disponibile');
        $raw=@file_get_contents($path,false,null,0,16385);
        if(!is_string($raw)||strlen($raw)>16384)throw new RuntimeException('Registro non disponibile');
        $days=json_decode($raw,true,8,JSON_THROW_ON_ERROR);
        if(!is_array($days))throw new RuntimeException('Registro non disponibile');
        $day=gmdate('Y-m-d',$now);$oldest=gmdate('Y-m-d',$now-31*86400);
        foreach($days as $k=>$v){
            if(!is_string($k)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$k)||!is_int($v)||$v<0||$v>$daily||$k>$day)throw new RuntimeException('Registro non valido');
            if($k<$oldest)unset($days[$k]);
        }
        return $days;
    }
    private static function reserveUsage(string $dir,string $provider,int $chars,?int $now): bool {
        $daily=$provider==='google'?self::GOOGLE_DAILY_CAP:1000000;
        if($chars<=0||$chars>$daily||!is_dir($dir))return false;
        $now=$now??time();$day=gmdate('Y-m-d',$now);
        [$path,$lock]=self::usagePaths($dir,$provider);
        if(is_link($path)||is_link($lock))return false;
        $fh=@fopen($lock,'c+b');if(!$fh)return false;$tmp=null;
        try{
            if(!flock($fh,LOCK_EX|LOCK_NB)||is_link($path))return false;
            $days=self::readDays($path,$now,$daily);
            if(($provider==='google'&&array_sum($days)+$chars>self::GOOGLE_CAP)||($days[$day]??0)+$chars>$daily)return false;
            $days[$day]=($days[$day]??0)+$chars;$tmp=tempnam($dir,'.df-admin-translation-');if($tmp===false)return false;@chmod($tmp,0600);$json=json_encode($days,JSON_THROW_ON_ERROR);
            if(file_put_contents($tmp,$json)!==strlen($json)||!rename($tmp,$path))return false;$tmp=null;return true;
        }catch(Throwable $e){return false;}finally{if(is_string($tmp)&&is_file($tmp))@unlink($tmp);fclose($fh);}
    }
    private static function request(string $url,array $headers,?array $payload,float $deadline): array {
        $ms=min(3500,(int)(($deadline-microtime(true))*1000));if($ms<100)throw new RuntimeException('Traduzione non disponibile');
        $curl=curl_init($url);if(!$curl)throw new RuntimeException('Traduzione non disponibile');
        try{$body='';$opts=[CURLOPT_HTTPHEADER=>$headers,CURLOPT_CONNECTTIMEOUT_MS=>min(1500,$ms),CURLOPT_TIMEOUT_MS=>$ms,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_WRITEFUNCTION=>static function($handle,string $part)use(&$body):int{if(strlen($body)+strlen($part)>131072)return 0;$body.=$part;return strlen($part);}];
            if($payload!==null){$opts[CURLOPT_POST]=true;$opts[CURLOPT_POSTFIELDS]=json_encode($payload,JSON_THROW_ON_ERROR);}
            curl_setopt_array($curl,$opts);if(curl_exec($curl)!==true)throw new RuntimeException('Traduzione non disponibile');
            return [(int)curl_getinfo($curl,CURLINFO_RESPONSE_CODE),json_decode($body,true,32)];
        }finally{curl_close($curl);}
    }
    private static function deeplBase(string $key): string {return str_ends_with($key,':fx')?'https://api-free.deepl.com':'https://api.deepl.com';}
    private static function deeplHeaders(string $key): array {return ['Content-Type: application/json','Authorization: DeepL-Auth-Key '.$key];}
    private static function deeplUsage(array $config,int $status,$data): ?array {
        $count=$data['character_count']??null;$limit=$data['character_limit']??null;
        $max=($config['editorial_translation_deepl_plan']??'free')==='developer'?1000000:500000;
        if($status!==200||!is_int($count)||!is_int($limit)||$count<0||$limit<=0||$limit>$max)return null;
        return ['used'=>$count,'limit'=>$limit,'remaining'=>max(0,$limit-$count)];
    }
    private static function localUsage(string $dir,string $provider,int $now): ?array {
        try{
            if(!is_dir($dir)||!is_readable($dir))return null;
            [$path,$lock]=self::usagePaths($dir,$provider);
            $days=self::readDays($path,$now,$provider==='google'?self::GOOGLE_DAILY_CAP:1000000);
            $day=gmdate('Y-m-d',$now);$month=gmdate('Y-m',$now);$monthly=0;
            foreach($days as $date=>$n)if(str_starts_with($date,$month.'-'))$monthly+=$n;
            return ['today'=>$days[$day]??0,'month'=>$monthly,'rolling'=>array_sum($days),'recorded'=>file_exists($path)];
        }catch(Throwable $e){return null;}
    }
    /** Read-only snapshot. No translation calls, keys, response payloads or URLs returned to UI. */
    public static function usageReport(array $config,string $dir,?callable $request=null,?int $now=null): array {
        $now=$now??time();$providers=self::providers($config);$g=self::localUsage($dir,'google',$now);$d=self::localUsage($dir,'deepl',$now);
        $report=['priority'=>array_keys($providers),'transport'=>function_exists('curl_init'),'as_of'=>gmdate('Y-m-d H:i:s',$now),
            'google'=>['configured'=>isset($providers['google']),'local'=>$g,'daily_limit'=>self::GOOGLE_DAILY_CAP,'rolling_limit'=>self::GOOGLE_CAP,
                'daily_remaining'=>$g===null?null:max(0,self::GOOGLE_DAILY_CAP-$g['today']),
                'rolling_remaining'=>$g===null?null:max(0,self::GOOGLE_CAP-$g['rolling'])],
            'deepl'=>['configured'=>isset($providers['deepl']),'plan'=>($config['editorial_translation_deepl_plan']??'free')==='developer'?'developer':'free','local'=>$d,'official'=>null,'state'=>'not_configured']];
        if(!isset($providers['deepl']))return $report;
        $report['deepl']['state']='unavailable';
        if($request===null&&!function_exists('curl_init'))return $report;
        try{
            $request=$request??[self::class,'request'];$key=$providers['deepl'];
            [$status,$data]=$request(self::deeplBase($key).'/v2/usage',self::deeplHeaders($key),null,microtime(true)+3.5);
            $report['deepl']['official']=self::deeplUsage($config,$status,$data);
            if($report['deepl']['official']!==null)$report['deepl']['state']='ok';
            elseif($status===456)$report['deepl']['state']='exhausted';
        }catch(Throwable $e){/* Non bloccare l'editor per un errore di monitoraggio. */}
        return $report;
    }
    /** Injectable transport and reservation only for offline tests; never selected by HTTP input. */
    public static function route(array $config,callable $request,callable $reserve,?callable $reserveDeepL=null): ?callable {
        $providers=self::providers($config);if(!$providers)return null;$deadline=microtime(true)+20;$blocked=[];$deeplRemaining=null;
        return static function(array $texts,string $lang)use($providers,$config,$request,$reserve,$reserveDeepL,$deadline,&$blocked,&$deeplRemaining):array{
            if(!in_array($lang,['en','de','fr','es','nl','pl'],true)||count($texts)>50||!$texts)throw new RuntimeException('Traduzione non disponibile');
            $chars=0;foreach($texts as $v){if(!is_string($v)||preg_match('//u',$v)!==1)throw new RuntimeException('Traduzione non disponibile');$chars+=preg_match_all('/./us',$v);}
            foreach($providers as $provider=>$key){if(isset($blocked[$provider]))continue;
                if($provider==='google'){
                    if(!$reserve($chars)){$blocked[$provider]=true;continue;}
                    [$status,$data]=$request('https://translation.googleapis.com/language/translate/v2',['Content-Type: application/json','X-Goog-Api-Key: '.$key],['q'=>array_values($texts),'source'=>'it','target'=>$lang,'format'=>'text'],$deadline);
                    $reasons=array_column(is_array($data['error']['errors']??null)?$data['error']['errors']:[],'reason');
                    if($status===429||($status===403&&array_intersect($reasons,['dailyLimitExceeded','userRateLimitExceeded','rateLimitExceeded','quotaExceeded']))){$blocked[$provider]=true;continue;}
                    $items=$data['data']['translations']??null;$field='translatedText';
                }else{
                    $base=self::deeplBase($key);$headers=self::deeplHeaders($key);
                    if($deeplRemaining===null){[$status,$usage]=$request($base.'/v2/usage',$headers,null,$deadline);if($status===456||$status===429){$blocked[$provider]=true;continue;}
                        $verified=self::deeplUsage($config,$status,$usage);
                        if($verified===null)throw new RuntimeException('Quota DeepL non verificabile');$deeplRemaining=$verified['remaining'];}
                    if($chars>$deeplRemaining){$blocked[$provider]=true;continue;}
                    if($reserveDeepL!==null&&!$reserveDeepL($chars))throw new RuntimeException('Registro locale DeepL non disponibile');
                    $deeplRemaining-=$chars;
                    [$status,$data]=$request($base.'/v2/translate',$headers,['text'=>array_values($texts),'source_lang'=>'IT','target_lang'=>$lang==='en'?'EN-GB':strtoupper($lang)],$deadline);
                    if($status===456||$status===429){$blocked[$provider]=true;continue;}$items=$data['translations']??null;$field='text';
                }
                if($status!==200||!is_array($items)||count($items)!==count($texts))throw new RuntimeException('Traduzione non disponibile o incompleta');
                $result=[];foreach(array_keys($texts) as $i=>$name){$v=$items[$i][$field]??null;if(!is_string($v))throw new RuntimeException('Traduzione incompleta');$result[$name]=$provider==='google'?html_entity_decode($v,ENT_QUOTES|ENT_HTML5,'UTF-8'):$v;}return $result;
            }
            throw new RuntimeException('Quote di traduzione esaurite o non disponibili');
        };
    }
    public static function translator(array $config): ?callable {
        if(!self::ready($config))return null;
        return self::route($config,[self::class,'request'],static fn(int $n):bool=>self::reserveGoogle(dirname(__DIR__,2).'/config',$n),static fn(int $n):bool=>self::reserveDeepL(dirname(__DIR__,2).'/config',$n));
    }
    /** All six results must validate before any config commit. Only explicitly changed text, no URL or reset. */
    public static function propagate(array $old,array $next,array $input,?callable $translate): array {
        if(!is_array($input['actions']??null))throw new InvalidArgumentException('Traduzione: azioni non valide');
        $textActions=array_filter($input['actions'],static fn($action,$field)=>$action==='set'&&$field!=='hero04_products_source'&&!DF_Personalization::isLink($field)&&!DF_Personalization::isVisual($field),ARRAY_FILTER_USE_BOTH);
        if(!$textActions)return $next;
        if(($input['lang']??null)!=='it')throw new InvalidArgumentException('Traduzione: selezionare italiano');
        $slide=$input['slide'];$fields=DF_Personalization::fields();$texts=[];$defaults=DF_Personalization::editorialDefaults()['it|'.$slide];
        foreach($textActions as $field=>$action){if($action!=='set'||(DF_Personalization::isLink($field)||DF_Personalization::isVisual($field)))continue;
            $previous=$old;foreach(DF_Personalization::editorialPath('it',$slide,$field) as $part)$previous=is_array($previous)?($previous[$part]??null):null;
            if(($previous??$defaults[$field])!==$input[$field])$texts[$field]=DF_Personalization::fieldValue($field,$input[$field],$fields[$field]);
        }
        if(!$texts)return $next;
        if($translate===null)throw new RuntimeException('Traduzione non configurata');
        foreach(DF_Personalization::LANGS as $lang){if($lang==='it')continue;
            $values=$translate($texts,$lang);
            if(!is_array($values)||array_diff_key($texts,$values)||array_diff_key($values,$texts))throw new RuntimeException('Traduzione incompleta');
            $next=DF_Personalization::change('editorial',$next,['lang'=>$lang,'slide'=>$slide,'actions'=>array_fill_keys(array_keys($texts),'set')]+$values);
        }
        return $next;
    }
}
