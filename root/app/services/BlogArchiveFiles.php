<?php
declare(strict_types=1);
require_once __DIR__.'/BlogArchiveRepository.php';
/** Export the authoritative SQL snapshot back to the three legacy files only during an explicit rollback. */
final class DF_BlogArchiveFiles {
    private static function write(string $dir,string $filename,string $lockName,array $payload,int $maxBytes):void {
        if(is_link($dir)||(!is_dir($dir)&&!@mkdir($dir,0700,true)&&!is_dir($dir))||!is_writable($dir))throw new RuntimeException('Blog rollback directory unavailable');
        $path=$dir.'/'.$filename;$lockPath=$dir.'/'.$lockName;if(is_link($path)||is_link($lockPath))throw new RuntimeException('Blog rollback path invalid');
        $lock=fopen($lockPath,'c');if($lock===false)throw new RuntimeException('Blog rollback lock unavailable');$tmp=null;
        try{if(!flock($lock,LOCK_EX))throw new RuntimeException('Blog rollback lock unavailable');$json=json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);if(strlen($json)>$maxBytes)throw new RuntimeException('Blog rollback archive too large');$tmp=$dir.'/.'.basename($filename).'-'.bin2hex(random_bytes(16)).'.tmp';$fp=fopen($tmp,'xb');if($fp===false)throw new RuntimeException('Blog rollback write unavailable');try{if(!chmod($tmp,0600)||fwrite($fp,$json)!==strlen($json)||!fflush($fp))throw new RuntimeException('Blog rollback write failed');}finally{fclose($fp);}if(!rename($tmp,$path))throw new RuntimeException('Blog rollback rename failed');$tmp=null;}finally{if($tmp!==null&&is_file($tmp))@unlink($tmp);flock($lock,LOCK_UN);fclose($lock);}
    }
    public static function stage(array $archives):bool {
        if(array_keys($archives)!==['drafts','updates','publications'])throw new InvalidArgumentException('Blog rollback domains incomplete');
        DF_BlogArchiveRepository::validateArchives($archives);
        self::write(DF_AdminBlogDrafts::directory(),'drafts.json','drafts.lock',['version'=>1,'drafts'=>$archives['drafts']],8000000);
        self::write(DF_EditorialOverrides::directory(),'updates.json','updates.lock',['version'=>1,'rows'=>$archives['updates']],16000000);
        self::write(DF_EditorialPublications::directory(),'publications.json','publications.lock',['version'=>1,'rows'=>$archives['publications']],8000000);
        return true;
    }
}
