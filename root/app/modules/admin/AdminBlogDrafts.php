<?php
declare(strict_types=1);
require_once __DIR__.'/AdminBlogSupport.php';
require_once dirname(__DIR__,2).'/services/BlogArchiveRuntime.php';
/** Private editorial workspace. Never loaded by the public Blog or sitemap. */
final class DF_AdminBlogDrafts {
    private const LIMIT=100;
    private const MAX_BYTES=8000000;
    public static function directory(): string {return __DIR__.'/runtime/editorial-drafts';}
    public static function allows(array $member,array $proof,string $mode): bool {
        return DF_AdminSecurity::operationalMode($mode) && ($proof['factor']??null)==='totp' && DF_AdminBlogSupport::allows($member,'read') && DF_AdminBlogSupport::allows($member,'edit');
    }
    private static function path(string $dir): string {return $dir.'/drafts.json';}
    public static function validateArchive(array $rows): void {
        if(count($rows)>100)throw new RuntimeException("Archivio non valido");
        foreach($rows as $key=>$row){
            if(!is_array($row)||!is_string($row['revision']??null)||!preg_match('/^[a-f0-9]{32}$/D',$row['revision'])||!is_int($row['actor']??null)||$row['actor']<1||!is_string($row['updated_at']??null)||!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D',$row['updated_at']))throw new RuntimeException('Archivio non valido');
            $fields=$row;unset($fields['revision'],$fields['actor'],$fields['updated_at']);
            try{if(self::validate($fields)!==$fields||self::key($row['slug'],$row['lang'])!==$key)throw new InvalidArgumentException();}catch(InvalidArgumentException $e){throw new RuntimeException('Archivio non valido',0,$e);}
        }

    }
    public static function read(string $dir): array {
        return DF_BlogArchiveRuntime::active()?DF_BlogArchiveRuntime::read('drafts'):self::readFile($dir);
    }
    public static function readFile(string $dir): array {
        if(is_link($dir)||(file_exists($dir)&&(!is_dir($dir)||!is_readable($dir)))||is_link(self::path($dir)))throw new RuntimeException('Archivio non valido');
        $path=self::path($dir);if(!file_exists($path))return [];
        if(!is_file($path))throw new RuntimeException('Archivio non valido');
        $raw=file_get_contents($path,false,null,0,self::MAX_BYTES+1);
        if(!is_string($raw)||strlen($raw)>self::MAX_BYTES)throw new RuntimeException('Archivio non leggibile');
        $data=json_decode($raw,true,64,JSON_THROW_ON_ERROR);
        if(!is_array($data)||($data['version']??null)!==1||!is_array($data['drafts']??null)||count($data['drafts'])>self::LIMIT)throw new RuntimeException('Archivio non valido');
        self::validateArchive($data['drafts']);
                return $data['drafts'];
    }
    public static function key(mixed $slug,mixed $lang): string {return DF_AdminBlogSupport::slug($slug).'|'.DF_AdminBlogSupport::lang($lang);}
    public static function validate(array $raw): array {
        $status=$raw['status']??null;unset($raw['status']);if(!in_array($status,['draft','review'],true))throw new InvalidArgumentException('Stato non valido');
        $row=DF_AdminBlogSupport::normalize($raw);$row['status']=$status;return $row;
    }
    public static function save(string $dir,array $raw,string $revision,int $actor): array {
        $row=self::validate($raw);$key=self::key($row['slug'],$row['lang']);
        if($actor<1||($revision!==''&&!preg_match('/^[a-f0-9]{32}$/D',$revision)))throw new InvalidArgumentException('Revisione non valida');
        if(DF_BlogArchiveRuntime::active())return DF_BlogArchiveRuntime::mutate('drafts',$actor,static function(array $data)use($key,$revision,$row,$actor):array{$old=$data[$key]??null;if(($old['revision']??'')!==$revision)throw new InvalidArgumentException('Bozza già presente o revisione superata');if($old===null&&count($data)>=self::LIMIT)throw new InvalidArgumentException('Limite bozze raggiunto');$row['revision']=bin2hex(random_bytes(16));$row['updated_at']=gmdate('Y-m-d H:i:s');$row['actor']=$actor;$data[$key]=$row;return [$data,$row];});
        if(is_link($dir)||(!is_dir($dir)&&!@mkdir($dir,0700,true)&&!is_dir($dir))||!is_writable($dir))throw new RuntimeException('Archivio non disponibile');
        $lockPath=$dir.'/drafts.lock';if(is_link($lockPath))throw new RuntimeException('Lock non valido');
        $lock=fopen($lockPath,'c');if($lock===false)throw new RuntimeException('Lock non disponibile');
        $tmp=null;
        try {
            if(!flock($lock,LOCK_EX))throw new RuntimeException('Lock non disponibile');
            $data=self::read($dir);$old=$data[$key]??null;
            if(($old['revision']??'')!==$revision)throw new InvalidArgumentException('Bozza già presente o revisione superata');
            if($old===null&&count($data)>=self::LIMIT)throw new InvalidArgumentException('Limite bozze raggiunto');
            $row['revision']=bin2hex(random_bytes(16));$row['updated_at']=gmdate('Y-m-d H:i:s');$row['actor']=$actor;$data[$key]=$row;
            $json=json_encode(['version'=>1,'drafts'=>$data],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
            if(strlen($json)>self::MAX_BYTES)throw new RuntimeException('Archivio troppo grande');
            $tmp=$dir.'/.drafts-'.bin2hex(random_bytes(16)).'.tmp';
            $fp=fopen($tmp,'xb');if($fp===false)throw new RuntimeException('Scrittura non disponibile');
            try {if(!chmod($tmp,0600)||fwrite($fp,$json)!==strlen($json)||!fflush($fp))throw new RuntimeException('Scrittura non riuscita');}finally{fclose($fp);}
            if(!rename($tmp,self::path($dir)))throw new RuntimeException('Salvataggio non riuscito');$tmp=null;
            return $row;
        }finally{if($tmp!==null&&is_file($tmp))@unlink($tmp);flock($lock,LOCK_UN);fclose($lock);}
    }
}
