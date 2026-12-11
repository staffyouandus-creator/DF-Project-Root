<?php
declare(strict_types=1);
if(!defined('DF_INTERNAL')){http_response_code(403);exit;}
require_once __DIR__.'/EditorialOverrides.php';
require_once dirname(__DIR__,3).'/services/BlogArchiveRuntime.php';

/** New articles and explicitly reviewed translations. Dates are calendar days in Europe/Rome. */
final class DF_EditorialPublications {
    public static function directory(): string {return dirname(__DIR__,3).'/data/editorial-publications';}
    public static function today(): string {return (new DateTimeImmutable('now',new DateTimeZone('Europe/Rome')))->format('Y-m-d');}
    private static function date(mixed $v): string {
        if(!is_string($v)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v)||!checkdate((int)substr($v,5,2),(int)substr($v,8,2),(int)substr($v,0,4)))throw new InvalidArgumentException('Data non valida');return $v;
    }
    private static function meta(mixed $v,int $max): string {
        if(!is_string($v)||strlen($v)>$max*4||!preg_match('//u',$v)||preg_match_all('/./us',$v)>$max||preg_match('/[\x00-\x1f\x7f]/',$v))throw new InvalidArgumentException('Metadato non valido');return $v;
    }
    public const TRANSLATIONS=['en','de','fr','es'];
    public const IMAGES=['amazon-confronto'=>'Illustrazione generica DealFinder','checklist-acquisto'=>'Checklist acquisti','accessori-scrivania'=>'Accessori da scrivania','cucina-elettrodomestici'=>'Elettrodomestici da cucina'];
    private static function draftFields(array $draft): array {
        $heading=['it'=>'Approfondimento','en'=>'In detail','de'=>'Im Detail','fr'=>'En détail','es'=>'En detalle'][$draft['lang']]??null;
        if($heading===null)throw new InvalidArgumentException('Lingua non disponibile');
        return DF_EditorialOverrides::fields(['title'=>$draft['title'],'summary'=>$draft['summary'],'intro'=>'','sections'=>[[$heading,$draft['body']]]]);
    }
    private static function validateEdition(array $edition): void {
        if(DF_EditorialOverrides::fields($edition['fields']??[])!==($edition['fields']??null)||!is_string($edition['source_revision']??null)||!preg_match('/^[a-f0-9]{32}$/D',$edition['source_revision'])||!is_int($edition['actor']??null)||$edition['actor']<1)throw new InvalidArgumentException('Edizione non valida');
        self::date($edition['date']??null);self::meta($edition['seo_title']??null,70);self::meta($edition['seo_description']??null,160);
    }
    private static function validate(string $slug,array $r): void {
        if(!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug)||strlen($slug)>80||!in_array($r['category']??null,['Guide','Risparmio','Prodotti','News'],true)||!is_bool($r['cancelled']??null)||!is_int($r['actor']??null)||$r['actor']<1||!is_string($r['revision']??null)||!preg_match('/^[a-f0-9]{32}$/D',$r['revision'])||!is_string($r['source_revision']??null)||!preg_match('/^[a-f0-9]{32}$/D',$r['source_revision']))throw new InvalidArgumentException('Pubblicazione non valida');
        self::date($r['date']??null);self::meta($r['seo_title']??null,70);self::meta($r['seo_description']??null,160);
        if(DF_EditorialOverrides::fields($r['fields']??[])!==($r['fields']??null))throw new InvalidArgumentException('Contenuti non validi');
        if(isset($r['image'])&&(!is_string($r['image'])||!isset(self::IMAGES[$r['image']])))throw new InvalidArgumentException('Immagine non valida');
        if(array_key_exists('translations',$r)) {if(!is_array($r['translations']))throw new InvalidArgumentException('Traduzioni non valide');foreach($r['translations'] as $lang=>$edition){if(!in_array($lang,self::TRANSLATIONS,true)||!is_array($edition))throw new InvalidArgumentException('Traduzione non valida');self::validateEdition($edition);if($edition['date']<$r['date'])throw new InvalidArgumentException('Data traduzione non valida');}}
    }
    public static function validateArchive(array $rows): void {
        if(count($rows)>100)throw new RuntimeException("Archivio non valido");
        foreach($rows as $slug=>$row){if(!is_string($slug)||!is_array($row))throw new RuntimeException('Archivio non valido');self::validate($slug,$row);}
    }
    public static function read(string $dir): array {
        return DF_BlogArchiveRuntime::active()?DF_BlogArchiveRuntime::read('publications'):self::readFile($dir);
    }
    public static function readFile(string $dir): array {
        $p=$dir.'/publications.json';if(is_link($dir)||is_link($p)||(file_exists($dir)&&!is_dir($dir)))throw new RuntimeException('Archivio non valido');if(!file_exists($p))return [];
        if(!is_file($p)||!is_readable($p))throw new RuntimeException('Archivio non leggibile');$raw=file_get_contents($p,false,null,0,8000001);if(!is_string($raw)||strlen($raw)>8000000)throw new RuntimeException('Archivio troppo grande');
        $data=json_decode($raw,true,64,JSON_THROW_ON_ERROR);if(!is_array($data)||($data['version']??null)!==1||!is_array($data['rows']??null)||count($data['rows'])>100)throw new RuntimeException('Archivio non valido');
        self::validateArchive($data['rows']);
        return $data['rows'];
    }
    private static function mutate(string $dir,callable $fn,?int $actor=null): array {
        if(DF_BlogArchiveRuntime::active()){if($actor===null)throw new LogicException('Blog actor required');return DF_BlogArchiveRuntime::mutate('publications',$actor,static fn(array $rows):array=>$fn($rows));}

        if(is_link($dir)||(!is_dir($dir)&&!@mkdir($dir,0700,true)&&!is_dir($dir))||!is_writable($dir)||is_link($dir.'/publications.lock'))throw new RuntimeException('Archivio non disponibile');
        $lock=fopen($dir.'/publications.lock','c');if(!$lock)throw new RuntimeException('Lock non disponibile');$tmp=null;
        try{if(!flock($lock,LOCK_EX))throw new RuntimeException('Lock non disponibile');$rows=self::read($dir);[$rows,$result]=$fn($rows);$json=json_encode(['version'=>1,'rows'=>$rows],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);if(strlen($json)>8000000||count($rows)>100)throw new RuntimeException('Archivio pieno');
            $tmp=$dir.'/.pub-'.bin2hex(random_bytes(16)).'.tmp';$fp=fopen($tmp,'xb');if(!$fp)throw new RuntimeException('Scrittura non disponibile');try{if(!chmod($tmp,0600)||fwrite($fp,$json)!==strlen($json)||!fflush($fp))throw new RuntimeException('Scrittura non riuscita');}finally{fclose($fp);}if(!rename($tmp,$dir.'/publications.json'))throw new RuntimeException('Salvataggio non riuscito');$tmp=null;return $result;
        }finally{if($tmp!==null&&is_file($tmp))@unlink($tmp);flock($lock,LOCK_UN);fclose($lock);}
    }
    /** Receives a validated saved draft, never raw POST fields. Existing catalog slugs are reserved. */
    public static function publish(string $dir,array $draft,string $revision,string $date,string $category,int $actor,array $reserved,string $image='amazon-confronto'): array {
        $slug=$draft['slug']??'';if(($draft['lang']??null)!=='it'||($draft['status']??null)!=='review'||($draft['revision']??null)!==$revision||isset($reserved[$slug]))throw new InvalidArgumentException('Bozza non pubblicabile');
        $date=self::date($date);if($date<self::today())throw new InvalidArgumentException('Data passata');
        $row=['fields'=>self::draftFields($draft),'image'=>$image,'seo_title'=>$draft['seo_title'],'seo_description'=>$draft['seo_description'],'category'=>$category,'date'=>$date,'cancelled'=>false,'actor'=>$actor,'revision'=>bin2hex(random_bytes(16)),'source_revision'=>$revision];self::validate($slug,$row);
        return self::mutate($dir,static function(array $rows)use($slug,$row){if(isset($rows[$slug]))throw new InvalidArgumentException('Articolo già in calendario');$rows[$slug]=$row;return [$rows,$row];},$actor);
    }
    /** An edition uses the same slug as a new Italian publication; it cannot replace a shipped edition. */
    public static function publishTranslation(string $dir,array $draft,string $revision,string $date,int $actor,array $reserved): array {
        $slug=$draft['slug']??'';$lang=$draft['lang']??'';
        if(!is_string($slug)||!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug)||strlen($slug)>80||!in_array($lang,self::TRANSLATIONS,true)||isset($reserved[$slug])||($draft['status']??null)!=='review'||($draft['revision']??null)!==$revision)throw new InvalidArgumentException('Traduzione non pubblicabile');
        $date=self::date($date);if($date<self::today())throw new InvalidArgumentException('Data passata');
        $edition=['fields'=>self::draftFields($draft),'seo_title'=>$draft['seo_title'],'seo_description'=>$draft['seo_description'],'date'=>$date,'source_revision'=>$revision,'actor'=>$actor];self::validateEdition($edition);
        return self::mutate($dir,static function(array $rows)use($slug,$lang,$edition){$r=$rows[$slug]??null;if(!$r||$r['cancelled']||$edition['date']<$r['date']||isset($r['translations'][$lang]))throw new InvalidArgumentException('Edizione non disponibile o già programmata');$r['translations'][$lang]=$edition;$r['revision']=bin2hex(random_bytes(16));self::validate($slug,$r);$rows[$slug]=$r;return [$rows,$edition];},$actor);
    }
    public static function appendTranslations(array $editions,bool $includeFuture=false,?string $dir=null): array {
        try{$rows=self::read($dir??self::directory());}catch(Throwable $e){error_log('DealFinder translations unavailable; original editions retained');return $editions;}
        foreach($rows as $slug=>$r){if($r['cancelled']||(!$includeFuture&&$r['date']>self::today()))continue;foreach($r['translations']??[] as $lang=>$edition){if(isset($editions[$lang][$slug])||(!$includeFuture&&$edition['date']>self::today()))continue;$editions[$lang][$slug]=$edition['fields']+['seo_title'=>$edition['seo_title'],'seo_description'=>$edition['seo_description'],'dateModified'=>$edition['date'],'translationDate'=>$edition['date']];}}return $editions;
    }
    public static function cancel(string $dir,string $slug,string $revision,int $actor): array {
        return self::mutate($dir,static function(array $rows)use($slug,$revision,$actor){$r=$rows[$slug]??null;if(!$r||$r['cancelled']||$r['date']<=self::today()||!hash_equals($r['revision'],$revision)||$actor<1)throw new InvalidArgumentException('Programmazione non annullabile');$r['cancelled']=true;$r['actor']=$actor;$r['revision']=bin2hex(random_bytes(16));$rows[$slug]=$r;return [$rows,$r];},$actor);
    }
    public static function append(array $catalog,bool $includeFuture=false,?string $dir=null,array $reserved=[]): array {
        try{$rows=self::read($dir??self::directory());}catch(Throwable $e){error_log('DealFinder publications unavailable; original catalog retained');return $catalog;}
        foreach($rows as $slug=>$r){if($r['cancelled']||isset($catalog[$slug])||isset($reserved[$slug])||(!$includeFuture&&$r['date']>self::today()))continue;
            $fields=$r['fields'];$plain=$fields['intro'].' '.implode(' ',array_map(static fn($p)=>implode(' ',$p),$fields['sections']));$count=count(preg_split('/\s+/u',trim($plain)));
            $catalog[$slug]=$fields+['category'=>$r['category'],'publishDate'=>$r['date'],'dateModified'=>$r['date'],'minutes'=>max(3,(int)ceil($count/185)),'wordCount'=>$count,'image'=>'/search/assets/img/editorial/'.($r['image']??'amazon-confronto').'.webp?v=4.3.17','imageAlt'=>self::IMAGES[$r['image']??'amazon-confronto'],'imageCaption'=>'Illustrazione generica di accompagnamento.','seo_title'=>$r['seo_title'],'seo_description'=>$r['seo_description']];
        }return $catalog;
    }
}
