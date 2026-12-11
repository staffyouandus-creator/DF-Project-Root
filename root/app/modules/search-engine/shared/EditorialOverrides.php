<?php
declare(strict_types=1);
if(!defined('DF_INTERNAL')){http_response_code(403);exit;}
require_once dirname(__DIR__,3).'/services/BlogArchiveRuntime.php';
/** Structured, text-only editorial updates. No executable content or new routes. */
final class DF_EditorialOverrides {
    public const LANGS=['it','en','de','fr','es'];
    public static function directory(): string {return dirname(__DIR__,3).'/data/editorial-updates';}
    public static function key(mixed $slug,mixed $lang): string {
        if(!is_string($slug)||!preg_match('/^[a-z0-9][a-z0-9-]{0,150}$/D',$slug)||!is_string($lang)||!in_array($lang,self::LANGS,true))throw new InvalidArgumentException('Articolo o lingua non validi');
        return $slug.'|'.$lang;
    }
    private static function text(mixed $v,int $max,bool $required=true): string {
        if(!is_string($v)||strlen($v)>$max*4||!preg_match('//u',$v)||preg_match_all('/./us',$v)>$max||preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/',$v)||($required&&trim($v)===''))throw new InvalidArgumentException('Testo non valido');
        return str_replace(["\r\n","\r"],"\n",$v);
    }
    public static function fields(array $r): array {
        $s=$r['sections']??null;if(!is_array($s)||array_keys($s)!==range(0,count($s)-1)||count($s)<1||count($s)>40)throw new InvalidArgumentException('Sezioni non valide');
        $sections=[];foreach($s as $v){if(!is_array($v)||array_keys($v)!==[0,1])throw new InvalidArgumentException('Sezione non valida');$sections[]=[self::text($v[0],300),self::text($v[1],16000)];}
        return ['title'=>self::text($r['title']??null,250),'summary'=>self::text($r['summary']??null,1200),'intro'=>self::text($r['intro']??'',16000,false),'sections'=>$sections];
    }
    public static function validateArchive(array $rows): void {
        if(count($rows)>1000)throw new RuntimeException("Archivio non valido");
        foreach($rows as $k=>$r){$parts=explode('|',(string)$k);if(count($parts)!==2||self::key(...$parts)!==$k||!is_array($r)||!is_string($r['revision']??null)||!preg_match('/^[a-f0-9]{32}$/D',$r['revision'])||!is_int($r['actor']??null)||$r['actor']<1||!is_string($r['date']??null)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$r['date'])||self::fields($r['fields']??[])!==($r['fields']??null)||self::fields($r['previous']??[])!==($r['previous']??null))throw new RuntimeException('Archivio non valido');}

    }
    public static function read(string $dir): array {
        return DF_BlogArchiveRuntime::active()?DF_BlogArchiveRuntime::read('updates'):self::readFile($dir);
    }
    public static function readFile(string $dir): array {
        $p=$dir.'/updates.json';if(is_link($dir)||is_link($p)||(file_exists($dir)&&!is_dir($dir)))throw new RuntimeException('Archivio non valido');
        if(!file_exists($p))return [];
        if(!is_file($p)||!is_readable($p))throw new RuntimeException('Archivio non leggibile');
        $raw=file_get_contents($p,false,null,0,16000001);if(!is_string($raw)||strlen($raw)>16000000)throw new RuntimeException('Archivio non valido');
        $data=json_decode($raw,true,64,JSON_THROW_ON_ERROR);if(!is_array($data)||($data['version']??null)!==1||!is_array($data['rows']??null)||count($data['rows'])>1000)throw new RuntimeException('Archivio non valido');
        self::validateArchive($data['rows']);
                return $data['rows'];
    }
    public static function revision(array $base,?array $entry): string {return hash('sha256',json_encode([self::fields($base),$entry['revision']??null],JSON_THROW_ON_ERROR));}
    /** $base is an existing catalog edition, never user-provided. */
    public static function write(string $dir,string $key,array $base,array $raw,string $revision,int $actor,bool $restore=false): array {
        $parts=explode('|',$key);if(count($parts)!==2||self::key(...$parts)!==$key)throw new InvalidArgumentException('Articolo non valido');
        if($actor<1||!preg_match('/^[a-f0-9]{64}$/D',$revision))throw new InvalidArgumentException('Revisione non valida');
        if(DF_BlogArchiveRuntime::active())return DF_BlogArchiveRuntime::mutate('updates',$actor,static function(array $rows)use($key,$base,$raw,$revision,$actor,$restore):array{$old=$rows[$key]??null;if(!hash_equals(self::revision($base,$old),$revision))throw new InvalidArgumentException('Revisione superata');$current=$old['fields']??self::fields($base);if($restore&&$old===null)throw new InvalidArgumentException('Nessuna revisione');if(!$restore&&array_diff(array_keys($raw),['title','summary','intro','sections']))throw new InvalidArgumentException('Campo non valido');$fields=$restore?$old['previous']:self::fields($raw);if(count($fields['sections'])!==count($current['sections']))throw new InvalidArgumentException('Numero sezioni non valido');if($fields===$current)return [$rows,$old??[]];$row=['fields'=>$fields,'previous'=>$current,'revision'=>bin2hex(random_bytes(16)),'actor'=>$actor,'date'=>(new DateTimeImmutable('now',new DateTimeZone('Europe/Rome')))->format('Y-m-d')];$rows[$key]=$row;return [$rows,$row];});
        if(is_link($dir)||(!is_dir($dir)&&!@mkdir($dir,0700,true)&&!is_dir($dir))||!is_writable($dir)||is_link($dir.'/updates.lock'))throw new RuntimeException('Archivio non disponibile');
        $lock=fopen($dir.'/updates.lock','c');if(!$lock)throw new RuntimeException('Lock non disponibile');$tmp=null;
        try{if(!flock($lock,LOCK_EX))throw new RuntimeException('Lock non disponibile');$rows=self::read($dir);$old=$rows[$key]??null;
            if(!hash_equals(self::revision($base,$old),$revision))throw new InvalidArgumentException('Revisione superata');
            $current=$old['fields']??self::fields($base);if($restore&&$old===null)throw new InvalidArgumentException('Nessuna revisione');
            if(!$restore&&array_diff(array_keys($raw),['title','summary','intro','sections']))throw new InvalidArgumentException('Campo non valido');
            $fields=$restore?$old['previous']:self::fields($raw);
            if(count($fields['sections'])!==count($current['sections']))throw new InvalidArgumentException('Numero sezioni non valido');
            if($fields===$current)return $old??[];
            $row=['fields'=>$fields,'previous'=>$current,'revision'=>bin2hex(random_bytes(16)),'actor'=>$actor,'date'=>(new DateTimeImmutable('now',new DateTimeZone('Europe/Rome')))->format('Y-m-d')];$rows[$key]=$row;
            $json=json_encode(['version'=>1,'rows'=>$rows],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);if(strlen($json)>16000000||count($rows)>1000)throw new RuntimeException('Archivio pieno');
            $tmp=$dir.'/.updates-'.bin2hex(random_bytes(16)).'.tmp';$fp=fopen($tmp,'xb');if(!$fp)throw new RuntimeException('Scrittura non disponibile');
            try{if(!chmod($tmp,0600)||fwrite($fp,$json)!==strlen($json)||!fflush($fp))throw new RuntimeException('Scrittura non riuscita');}finally{fclose($fp);}
            if(!rename($tmp,$dir.'/updates.json'))throw new RuntimeException('Salvataggio non riuscito');$tmp=null;return $row;
        }finally{if($tmp!==null&&is_file($tmp))@unlink($tmp);flock($lock,LOCK_UN);fclose($lock);}
    }
    public static function apply(array $catalog,string $lang,?string $dir=null): array {
        try{$rows=self::read($dir??self::directory());}catch(Throwable $e){error_log('DealFinder editorial updates unavailable; using original catalog');return $catalog;}
        foreach($catalog as $slug=>&$r){$entry=$rows[$slug.'|'.$lang]??null;if(!$entry)continue;$r=array_replace($r,$entry['fields']);$r['dateModified']=max($entry['date'],(string)($r['publishDate']??''));if($lang==='it'){$plain=$r['intro'].' '.implode(' ',array_map(static fn($p)=>implode(' ',$p),$r['sections'])).' '.implode(' ',$r['checklist']??[]);$r['wordCount']=count(preg_split('/\s+/u',trim($plain)));$r['minutes']=max(3,(int)ceil($r['wordCount']/185));}}
        unset($r);return $catalog;
    }
}
