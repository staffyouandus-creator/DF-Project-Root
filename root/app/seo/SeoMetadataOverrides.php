<?php
declare(strict_types=1);
/** Explicit per-canonical overrides, never routing or executable content. */
final class DF_SeoMetadataOverrides {
    public static function directory(): string {return dirname(__DIR__).'/data/seo-metadata';}
    public static function validUrl(string $url): bool {return strlen($url)<=2048 && preg_match('~^https://dealfinder\.altervista\.org/[a-zA-Z0-9/_?=&.%-]*$~D',$url)===1;}
    public static function fields(array $raw): array {
        $out=[];foreach(['title'=>120,'description'=>320] as $k=>$max){$v=$raw[$k]??null;if(!is_string($v)||strlen($v)>4*$max||!preg_match('//u',$v)||preg_match_all('/./us',$v)>$max||trim($v)===''||preg_match('/[<>\x00-\x1f\x7f]/u',$v))throw new InvalidArgumentException('Metadati non validi');$out[$k]=trim($v);}return $out;
    }
    public static function authority(?PDO $pdo=null):string {
        require_once dirname(__DIR__).'/services/SettingsRuntime.php';
        return DF_SettingsRuntime::seoActive($pdo)?'mysql':'file';
    }
    public static function read(string $dir): array {
        if($dir===self::directory()&&self::authority()==='mysql')return DF_SettingsRuntime::seoOverrides();
        return self::readLegacy($dir);
    }
    /** Raw archive reader used only for the preflight and data-aware rollback. */
    public static function readLegacy(string $dir): array {
        $path=$dir.'/metadata.json';if(is_link($dir)||is_link($path)||(file_exists($dir)&&!is_dir($dir)))throw new RuntimeException('Archivio non valido');if(!file_exists($path))return [];
        $raw=@file_get_contents($path,false,null,0,4000001);if(!is_string($raw)||strlen($raw)>4000000)throw new RuntimeException('Archivio non leggibile');$data=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
        if(!is_array($data)||($data['version']??null)!==1||!is_array($data['rows']??null)||count($data['rows'])>2000)throw new RuntimeException('Archivio non valido');
        foreach($data['rows'] as $url=>$r){if(!is_string($url)||!self::validUrl($url)||!is_array($r)||!preg_match('/^[a-f0-9]{32}$/D',(string)($r['revision']??''))||!is_int($r['actor']??null)||$r['actor']<1||!is_string($r['at']??null)||self::fields($r['values']??[])!==($r['values']??null))throw new RuntimeException('Archivio non valido');}return $data['rows'];
    }
    public static function revision(?array $row): string {return $row['revision']??'base';}
    public static function write(string $dir,string $url,array $raw,string $revision,int $actor,bool $reset=false): void {
        if($dir===self::directory()&&self::authority()==='mysql')throw new LogicException('Legacy SEO write disabled');
        if(!self::validUrl($url)||$actor<1)throw new InvalidArgumentException();$values=$reset?[]:self::fields($raw);
        if(is_link($dir)||(!is_dir($dir)&&!@mkdir($dir,0700,true)&&!is_dir($dir))||!is_writable($dir)||is_link($dir.'/metadata.lock'))throw new RuntimeException('Archivio non disponibile');
        $lock=fopen($dir.'/metadata.lock','c');if(!$lock)throw new RuntimeException('Lock non disponibile');$tmp=null;
        try{if(!flock($lock,LOCK_EX))throw new RuntimeException('Lock non disponibile');$rows=self::readLegacy($dir);if(!hash_equals(self::revision($rows[$url]??null),$revision))throw new InvalidArgumentException('Revisione cambiata');
            if($reset)unset($rows[$url]);else $rows[$url]=['values'=>$values,'revision'=>bin2hex(random_bytes(16)),'actor'=>$actor,'at'=>gmdate('Y-m-d H:i:s')];
            self::writeArchive($dir,$rows,$tmp);
        }finally{if($tmp!==null&&is_file($tmp))@unlink($tmp);flock($lock,LOCK_UN);fclose($lock);}
    }
    private static function writeArchive(string $dir,array $rows,?string &$tmp):void {
        $json=json_encode(['version'=>1,'rows'=>$rows],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);if(strlen($json)>4000000||count($rows)>2000)throw new RuntimeException('Archivio pieno');$tmp=$dir.'/.seo-'.bin2hex(random_bytes(16)).'.tmp';$fp=fopen($tmp,'xb');if(!$fp)throw new RuntimeException('Scrittura non disponibile');try{if(!chmod($tmp,0600)||fwrite($fp,$json)!==strlen($json)||!fflush($fp))throw new RuntimeException('Scrittura non riuscita');}finally{fclose($fp);}if(!rename($tmp,$dir.'/metadata.json'))throw new RuntimeException('Salvataggio non riuscito');$tmp=null;
    }
    /** Called only by the protected SEO rollback under the shared Admin lock. */
    public static function stageRollback(PDO $pdo,array $rows):void {
        if(self::authority($pdo)!=='mysql')throw new LogicException('SEO SQL authority required');
        $db=$pdo->query('SELECT DATABASE()')->fetchColumn();$q=$pdo->prepare('SELECT IS_USED_LOCK(?) = CONNECTION_ID()');$q->execute(['df_admin_test_'.substr(hash('sha256',(string)$db),0,40)]);$held=(int)$q->fetchColumn()===1;$q->closeCursor();if($db!=='my_dealfinder'||!$held)throw new LogicException('SEO Admin lock required');
        require_once dirname(__DIR__).'/services/SeoSettingsRepository.php';$rows=DF_SeoSettingsRepository::canonical($rows);$dir=self::directory();
        if(is_link($dir)||(!is_dir($dir)&&!@mkdir($dir,0700,true)&&!is_dir($dir))||!is_writable($dir)||is_link($dir.'/metadata.lock')||is_link($dir.'/metadata.json'))throw new RuntimeException('Archivio non disponibile');
        $lock=fopen($dir.'/metadata.lock','c');if(!$lock)throw new RuntimeException('Lock non disponibile');$tmp=null;
        try{if(!flock($lock,LOCK_EX))throw new RuntimeException('Lock non disponibile');self::readLegacy($dir);self::writeArchive($dir,$rows,$tmp);if(DF_SeoSettingsRepository::canonical(self::readLegacy($dir))!==$rows)throw new RuntimeException('SEO rollback readback failed');}
        finally{if($tmp!==null&&is_file($tmp))@unlink($tmp);flock($lock,LOCK_UN);fclose($lock);}
    }
    public static function apply(string $url,string $title,string $description): array {
        static $rows=null;if($rows===null){try{$rows=self::read(self::directory());}catch(Throwable $e){error_log('DealFinder SEO overrides unavailable; base metadata retained');$rows=[];}}
        return $rows[$url]['values']??['title'=>$title,'description'=>$description];
    }
}
