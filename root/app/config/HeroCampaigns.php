<?php
declare(strict_types=1);
require_once __DIR__.'/Personalization.php';
/** Private, bounded campaign catalog; public reads never write or call APIs. */
final class DF_HeroCampaigns {
    public const SLOTS=['HERO-01','HERO-02','HERO-03','HERO-04'];
    public const MAX=24;
    public const VIDEO_MAX=12*1024*1024;
    public const VIDEO_TYPES=['mp4'=>'video/mp4','webm'=>'video/webm','ogv'=>'video/ogg'];
    public static function directory(): string {return __DIR__.'/hero-campaigns';}
    public static function videoMime(mixed $url): ?string {
        if(is_string($url)&&preg_match('~\A/hero-media\.php\?id=[a-f0-9]{64}&format=(mp4|webm|ogv)\z~D',$url,$m))return self::VIDEO_TYPES[$m[1]];
        if(DF_Personalization::externalImageUrl($url)===null)return null;
        return self::VIDEO_TYPES[strtolower(pathinfo((string)parse_url($url,PHP_URL_PATH),PATHINFO_EXTENSION))]??null;
    }
    public static function mediaFits(): array {return ['cover'=>'Riempi (ritaglio proporzionale)','contain'=>'Intero (nessun taglio)'];}
    public static function mediaFocuses(): array {return ['center'=>'Centro','top'=>'Alto','bottom'=>'Basso','left'=>'Sinistra','right'=>'Destra','top-left'=>'Alto sinistra','top-right'=>'Alto destra','bottom-left'=>'Basso sinistra','bottom-right'=>'Basso destra'];}
    private static function validMedia(mixed $fit,mixed $focus): bool {return is_string($fit)&&isset(self::mediaFits()[$fit])&&is_string($focus)&&isset(self::mediaFocuses()[$focus]);}
    public static function imageUrl(string $hash): string {if(($external=DF_Personalization::externalImageUrl($hash))!==null)return $external;$file=self::mediaPath($hash);$ext=$file===null?'':pathinfo($file,PATHINFO_EXTENSION);return '/hero-media.php?id='.$hash.(isset(self::VIDEO_TYPES[$ext])?'&format='.$ext:'');}
    public static function limits(string $slot): array {return $slot==='HERO-01'?['heading'=>120,'description'=>240,'button'=>60]:['heading'=>48,'description'=>100,'button'=>32];}
    public static function texts(array $text,string $slot): array {
        $out=[];foreach(self::limits($slot) as $k=>$n)$out[$k]=DF_Personalization::plain($text[$k]??null,$n);return $out;
    }
    public static function validHash(mixed $v): bool {return is_string($v)&&preg_match('/\A[a-f0-9]{64}\z/D',$v)===1;}
    public static function validId(mixed $v): bool {return is_string($v)&&preg_match('/\Acustom-[a-f0-9]{24}\z/D',$v)===1;}
    public static function read(?string $dir=null): array {
        require_once dirname(__DIR__).'/services/HeroCampaignRuntime.php';
        if(DF_HeroCampaignRuntime::active())return DF_HeroCampaignRuntime::read();
        return self::readFile($dir);
    }
    /** Exact legacy file reader retained for preflight, explicit rollback and import only. */
    public static function readFile(?string $dir=null): array {
        $dir??=self::directory();$file=$dir.'/catalog.json';if(is_link($dir))throw new RuntimeException('Catalogo non disponibile');if(!file_exists($file))return [];
        if(is_link($file)||!is_file($file)||filesize($file)>262144)throw new RuntimeException('Catalogo non disponibile');
        $raw=file_get_contents($file);if($raw===false)throw new RuntimeException('Catalogo non leggibile');
        $items=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
        self::validateRows($items);
        return $items;
    }
    public static function validateRows(mixed $items): void {
        if(!is_array($items)||count($items)>self::MAX)throw new RuntimeException('Catalogo non valido');
        foreach($items as $id=>$row){
            if(!self::validId($id)||!is_array($row)||!in_array($row['slot']??null,self::SLOTS,true)||(!self::validHash($row['image']??null)&&DF_Personalization::externalImageUrl($row['image']??null)===null)||!is_bool($row['enabled']??null)||!is_array($row['texts']??null)||!isset($row['texts']['it'])||!in_array($row['shadow']??null,['off','soft','strong'],true)||!in_array($row['palette']??null,['white','orange','navy','black','cream'],true))throw new RuntimeException('Catalogo non valido');
            if(!isset(DF_Personalization::ctaPositions()[$row['position']??'default']))throw new RuntimeException('Posizione CTA non valida');
            DF_Personalization::ctaOffset($row['offset']??'0,0');
            if(!self::validMedia($row['media_fit']??'cover',$row['media_focus']??'center'))throw new RuntimeException('Ritaglio non valido');
            DF_Personalization::link($row['href']??null,true);
            foreach($row['texts'] as $lang=>$text){if(!in_array($lang,DF_Personalization::LANGS,true)||!is_array($text))throw new RuntimeException('Lingua non valida');self::texts($text,$row['slot']);}
        }
    }
    /** Used only by explicit SQL deactivation/export; never called during normal SQL operation. */
    public static function stageFile(array $items,?string $dir=null): bool {
        $dir??=self::directory();self::validateRows($items);
        if(is_link($dir)||(!is_dir($dir)&&!mkdir($dir,0700,true)&&!is_dir($dir))||!is_writable($dir))throw new RuntimeException('Storage rollback non disponibile');
        if(is_link($dir.'/catalog.json'))throw new RuntimeException('Catalogo rollback non valido');
        self::atomic($dir.'/catalog.json',json_encode($items,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
        return self::readFile($dir)===$items;
    }
    public static function revision(array $row): string {return hash('sha256',json_encode($row,JSON_THROW_ON_ERROR));}
    /** First active owner is stable in the stored catalog order; no legacy record is deleted. */
    public static function conflicts(array $rows,?string $dir=null): array {
        $owners=[];$out=[];
        foreach($rows as $id=>$row){if(!$row['enabled']||!self::imageAvailable($row['image'],$dir))continue;if(isset($owners[$row['image']])&&$owners[$row['image']]!==$row['slot'])$out[$id]=$owners[$row['image']];else $owners[$row['image']]=$row['slot'];}
        return $out;
    }
    public static function publicEntries(string $lang): array {
        try{$out=[];$rows=self::read();$conflicts=self::conflicts($rows);foreach($rows as $id=>$row){if(!$row['enabled']||isset($conflicts[$id])||!self::imageAvailable($row['image']))continue;if(isset($row['texts'][$lang]))$out[$row['slot']][]=['id'=>$id,'image'=>self::imageUrl($row['image']),'href'=>$row['href'],'shadow'=>$row['shadow'],'palette'=>$row['palette'],'position'=>$row['position']??'default','offset'=>$row['offset']??'0,0','media_fit'=>$row['media_fit']??'cover','media_focus'=>$row['media_focus']??'center']+$row['texts'][$lang];}return $out;}
        catch(Throwable $e){error_log('DealFinder custom hero catalog unavailable');return [];}
    }
    public static function imageAvailable(string $image,?string $dir=null): bool {return DF_Personalization::externalImageUrl($image)!==null||self::mediaPath($image,$dir)!==null;}
    public static function imagePath(string $hash,?string $dir=null): ?string {
        if(!self::validHash($hash))return null;$dir??=self::directory();$file=$dir.'/'.$hash.'.webp';
        return !is_link($dir)&&!is_link($file)&&is_file($file)&&is_readable($file)?$file:null;
    }
    public static function attributes(array $item): string {return ' data-df-media-fit="'.($item['media_fit']??'cover').'" data-df-media-focus="'.($item['media_focus']??'center').'" data-df-text-shadow="'.$item['shadow'].'" data-df-cta-palette="'.$item['palette'].'" data-df-cta-position="'.($item['position']??'default').'" data-df-cta-offset="'.DF_Personalization::ctaOffset($item['offset']??'0,0').'"';}
    public static function href(array $item,string $market): string {return DF_Personalization::externalCtaUrl($item['href'])!==null?$item['href']:str_replace(['market={market}','market=IT'],['market='.rawurlencode($market),'market='.rawurlencode($market)],$item['href']);}
    public static function mediaPath(string $hash,?string $dir=null): ?string {
        if(!self::validHash($hash))return null;$dir??=self::directory();if(is_link($dir))return null;
        foreach(['webp','mp4','webm','ogv'] as $ext){$file=$dir.'/'.$hash.'.'.$ext;if(!is_link($file)&&is_file($file)&&is_readable($file))return $file;}return null;
    }
    public static function gdReady(): bool {return function_exists('imagecreatefromstring')&&function_exists('imagewebp')&&function_exists('finfo_open')&&function_exists('gd_info')&&!empty(gd_info()['WebP Support']);}
    /** Validate and re-encode: never serve original upload bytes, filenames or metadata. */
    public static function encodeUpload(array $file): string {
        if(!self::gdReady())throw new RuntimeException('Upload richiede GD con WebP e Fileinfo');
        if(($file['error']??null)!==UPLOAD_ERR_OK||!is_string($file['tmp_name']??null)||!is_uploaded_file($file['tmp_name']))throw new InvalidArgumentException('Upload non valido');
        $path=$file['tmp_name'];$size=filesize($path);if($size===false||$size<1||$size>3*1024*1024)throw new InvalidArgumentException('Immagine: massimo 3 MB');
        $info=@getimagesize($path);$mime=(new finfo(FILEINFO_MIME_TYPE))->file($path);
        if(!$info||!in_array($mime,['image/jpeg','image/png','image/webp'],true)||$mime!==($info['mime']??null)||$info[0]<240||$info[1]<180||$info[0]>3000||$info[1]>3000||$info[0]*$info[1]>6000000)throw new InvalidArgumentException('Formato o dimensioni non ammessi');
        $bytes=file_get_contents($path);if($bytes===false)throw new RuntimeException('Lettura immagine fallita');
        $im=@imagecreatefromstring($bytes);if($im===false)throw new InvalidArgumentException('Immagine non decodificabile');
        ob_start();try{imagepalettetotruecolor($im);imagealphablending($im,false);imagesavealpha($im,true);$ok=@imagewebp($im,null,85);$encoded=ob_get_contents();}finally{ob_end_clean();imagedestroy($im);}
        if(!$ok||!is_string($encoded)||strlen($encoded)>3*1024*1024||substr($encoded,0,4)!=='RIFF'||substr($encoded,8,4)!=='WEBP')throw new RuntimeException('Conversione WebP non riuscita');return $encoded;
    }
    /** Bounded video uploads: store only approved container types; no executable or original filename is served. */
    public static function videoExtension(string $mime,string $prefix): ?string {
        if($mime==='video/mp4'&&strlen($prefix)>=12&&substr($prefix,4,4)==='ftyp')return 'mp4';
        if($mime==='video/webm'&&substr($prefix,0,4)==="\x1a\x45\xdf\xa3")return 'webm';
        if($mime==='video/ogg'&&substr($prefix,0,4)==='OggS')return 'ogv';
        return null;
    }
    public static function encodeMediaUpload(array $file): array {
        if(($file['error']??null)!==UPLOAD_ERR_OK||!is_string($file['tmp_name']??null)||!is_uploaded_file($file['tmp_name'])||!class_exists('finfo'))throw new InvalidArgumentException('Upload non valido');
        $path=$file['tmp_name'];$size=filesize($path);if($size===false||$size<1||$size>self::VIDEO_MAX)throw new InvalidArgumentException('Video: massimo 12 MB');
        $mime=(new finfo(FILEINFO_MIME_TYPE))->file($path);
        if(in_array($mime,['image/jpeg','image/png','image/webp'],true))return [self::encodeUpload($file),'webp'];
        $prefix=file_get_contents($path,false,null,0,32);$ext=is_string($prefix)&&is_string($mime)?self::videoExtension($mime,$prefix):null;
        if($ext===null)throw new InvalidArgumentException('Formato video non ammesso');
        $bytes=file_get_contents($path);if(!is_string($bytes)||strlen($bytes)!==$size)throw new RuntimeException('Lettura video fallita');
        return [$bytes,$ext];
    }
    private static function atomic(string $path,string $bytes): void {
        $tmp=tempnam(dirname($path),'.df-');if($tmp===false)throw new RuntimeException('Storage non disponibile');
        try{if(file_put_contents($tmp,$bytes)!==strlen($bytes)||!chmod($tmp,0600)||!rename($tmp,$path))throw new RuntimeException('Scrittura non riuscita');}finally{if(is_file($tmp))unlink($tmp);}
    }
    /** Change publication only; never translate, upload or alter the saved editorial content. */
    public static function setEnabled(string $id,string $revision,bool $enabled,?string $dir=null,?int $actor=null,?PDO $pdo=null): void {
        require_once dirname(__DIR__).'/services/HeroCampaignRuntime.php';
        if(DF_HeroCampaignRuntime::active($pdo)){
            if(($actor??0)<1)throw new LogicException('Hero actor required');
            DF_HeroCampaignRuntime::mutate($actor,function(array $items)use($id,$revision,$enabled,$dir):array{
                $row=$items[$id]??null;
                if(!self::validId($id)||!$row||!hash_equals(self::revision($row),$revision))throw new InvalidArgumentException('Creatività modificata altrove: ricarica');
                if($enabled){
                    if(!self::imageAvailable($row['image'],$dir))throw new InvalidArgumentException('Media non disponibile');
                    $active=0;foreach($items as $other=>$item){if($other===$id||!$item['enabled'])continue;if($item['slot']===$row['slot'])$active++;elseif($item['image']===$row['image'])throw new InvalidArgumentException('Media già attivo in un altro slot');}
                    if($active>=6)throw new InvalidArgumentException('Massimo 6 nuove creatività attive per slot');
                }
                if($row['enabled']===$enabled)return [$items,null];
                $items[$id]['enabled']=$enabled;return [$items,null];
            },$pdo);
            return;
        }
        $dir??=self::directory();
        if(!self::validId($id)||is_link($dir)||!is_dir($dir)||is_link($dir.'/catalog.lock'))throw new InvalidArgumentException('Catalogo o ID non valido');
        $lock=fopen($dir.'/catalog.lock','c');if(!$lock)throw new RuntimeException('Lock non disponibile');
        try{
            if(!flock($lock,LOCK_EX))throw new RuntimeException('Lock non disponibile');
            $items=self::readFile($dir);$row=$items[$id]??null;
            if(!$row||!hash_equals(self::revision($row),$revision))throw new InvalidArgumentException('Creatività modificata altrove: ricarica');
            if($enabled){
                if(!self::imageAvailable($row['image'],$dir))throw new InvalidArgumentException('Media non disponibile');
                $active=0;foreach($items as $other=>$item){if($other===$id||!$item['enabled'])continue;if($item['slot']===$row['slot'])$active++;elseif($item['image']===$row['image'])throw new InvalidArgumentException('Media già attivo in un altro slot');}
                if($active>=6)throw new InvalidArgumentException('Massimo 6 nuove creatività attive per slot');
            }
            if($row['enabled']===$enabled)return;
            $items[$id]['enabled']=$enabled;
            self::atomic($dir.'/catalog.json',json_encode($items,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    /** Permanent removal of a custom campaign; caller must authenticate and authorize. */
    public static function delete(string $id,string $revision,?string $dir=null,?int $actor=null,?PDO $pdo=null): void {
        require_once dirname(__DIR__).'/services/HeroCampaignRuntime.php';
        if(DF_HeroCampaignRuntime::active($pdo)){
            if(($actor??0)<1)throw new LogicException('Hero actor required');
            $obsolete=DF_HeroCampaignRuntime::mutate($actor,function(array $items)use($id,$revision,$dir):array{
                $row=$items[$id]??null;
                if(!self::validId($id)||!$row||!hash_equals(self::revision($row),$revision))throw new InvalidArgumentException('Creatività modificata altrove: ricarica');
                unset($items[$id]);$path=!in_array($row['image'],array_column($items,'image'),true)?self::mediaPath($row['image'],$dir):null;
                return [$items,$path];
            },$pdo);
            if(is_string($obsolete)&&is_file($obsolete)&&!@unlink($obsolete))error_log('DealFinder orphan campaign media cleanup failed');
            return;
        }
        $dir??=self::directory();
        if(!self::validId($id)||is_link($dir)||!is_dir($dir)||is_link($dir.'/catalog.lock'))throw new InvalidArgumentException('Catalogo o ID non valido');
        $lock=fopen($dir.'/catalog.lock','c');if(!$lock)throw new RuntimeException('Lock non disponibile');
        try{
            if(!flock($lock,LOCK_EX))throw new RuntimeException('Lock non disponibile');
            $items=self::readFile($dir);$row=$items[$id]??null;
            if(!$row||!hash_equals(self::revision($row),$revision))throw new InvalidArgumentException('Creatività modificata altrove: ricarica');
            unset($items[$id]);
            self::atomic($dir.'/catalog.json',json_encode($items,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
            if(!in_array($row['image'],array_column($items,'image'),true)&&($obsolete=self::mediaPath($row['image'],$dir))!==null){
                if(!@unlink($obsolete))error_log('DealFinder orphan campaign media cleanup failed');
            }
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    /** Caller must authenticate and authorize. Translations and media are validated before catalog commit. */
    public static function save(array $input,array $file,?callable $translate,?string $dir=null,?int $actor=null,?PDO $pdo=null): string {
        require_once dirname(__DIR__).'/services/HeroCampaignRuntime.php';
        if(DF_HeroCampaignRuntime::active($pdo))return self::saveSql($input,$file,$translate,$dir,$actor,$pdo);
        $dir??=self::directory();$slot=$input['slot']??null;if(!in_array($slot,self::SLOTS,true))throw new InvalidArgumentException('Slot non valido');
        $text=self::texts($input,$slot);$href=DF_Personalization::link($input['href']??null,true);$shadow=$input['shadow']??null;$palette=$input['palette']??null;$position=$input['position']??'default';$offset=DF_Personalization::ctaOffset($input['offset']??'0,0');if(!is_string($position)||!isset(DF_Personalization::ctaPositions()[$position]))throw new InvalidArgumentException('Posizione CTA non valida');
        if(!in_array($shadow,['off','soft','strong'],true)||!in_array($palette,['white','orange','navy','black','cream'],true)||!in_array($input['enabled']??null,['0','1'],true))throw new InvalidArgumentException('Aspetto non valido');
        $mediaFit=$input['media_fit']??'cover';$mediaFocus=$input['media_focus']??'center';if(!self::validMedia($mediaFit,$mediaFocus))throw new InvalidArgumentException('Ritaglio non valido');
        $id=$input['id']??'';if(!is_string($id)||($id!==''&&!self::validId($id)))throw new InvalidArgumentException('ID non valido');
        if(is_link($dir)||(!is_dir($dir)&&!mkdir($dir,0700,true)&&!is_dir($dir))||!is_writable($dir))throw new RuntimeException('Storage non disponibile');
        if(is_link($dir.'/catalog.lock'))throw new RuntimeException('Lock non valido');$lock=fopen($dir.'/catalog.lock','c');if(!$lock)throw new RuntimeException('Lock non disponibile');
        $created=null;$committed=false;
        try{
            if(!flock($lock,LOCK_EX))throw new RuntimeException('Lock non disponibile');$items=self::readFile($dir);$old=$id===''?null:($items[$id]??null);
            if($id!==''&&(!$old||!hash_equals(self::revision($old),(string)($input['revision']??''))))throw new InvalidArgumentException('Creatività modificata altrove: ricarica');
            if($id===''){if(count($items)>=self::MAX)throw new InvalidArgumentException('Limite catalogo raggiunto');$id='custom-'.bin2hex(random_bytes(12));}
            $image=$old['image']??'';$hasUpload=($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE;
            $rawUrl=$input['image_url']??'';if(!is_string($rawUrl))throw new InvalidArgumentException('URL immagine non valido');$rawUrl=trim($rawUrl);
            if($rawUrl!==''&&($hasUpload||DF_Personalization::externalImageUrl($rawUrl)===null))throw new InvalidArgumentException('Scegli un solo file o URL HTTPS valido');
            if($hasUpload){[$encoded,$ext]=self::encodeMediaUpload($file);$image=hash('sha256',$encoded);}elseif($rawUrl!=='')$image=$rawUrl;elseif(!self::imageAvailable($image,$dir))throw new InvalidArgumentException('Carica una immagine o inserisci un URL HTTPS');
            if($input['enabled']==='1')foreach($items as $other=>$row)if($other!==$id&&$row['enabled']&&$row['slot']!==$slot&&$row['image']===$image)throw new InvalidArgumentException('Immagine già attiva in un altro slot HERO');
            $texts=['it'=>$text];if($old&&$old['texts']['it']===$text&&$old['slot']===$slot)$texts=$old['texts'];
            if(($input['auto_translate']??null)==='1'&&count($texts)<7){if(!$translate)throw new RuntimeException('Traduzione non disponibile');foreach(DF_Personalization::LANGS as $lang)if(!isset($texts[$lang]))$texts[$lang]=self::texts($translate($text,$lang),$slot);}
            if($input['enabled']==='1'){$active=0;foreach($items as $other=>$row)if($other!==$id&&$row['slot']===$slot&&$row['enabled'])$active++;if($active>=6)throw new InvalidArgumentException('Massimo 6 nuove creatività attive per slot');}
            if($hasUpload&&self::mediaPath($image,$dir)===null){$created=$dir.'/'.$image.'.'.$ext;self::atomic($created,$encoded);}
            $items[$id]=['slot'=>$slot,'image'=>$image,'enabled'=>$input['enabled']==='1','texts'=>$texts,'href'=>$href,'shadow'=>$shadow,'palette'=>$palette,'position'=>$position,'offset'=>$offset,'media_fit'=>$mediaFit,'media_focus'=>$mediaFocus];
            self::atomic($dir.'/catalog.json',json_encode($items,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));$committed=true;
            if($old&&$old['image']!==$image&&!in_array($old['image'],array_column($items,'image'),true)){if(($obsolete=self::mediaPath($old['image'],$dir))!==null)@unlink($obsolete);}
            return $id;
        }finally{if(!$committed&&$created!==null&&is_file($created))@unlink($created);flock($lock,LOCK_UN);fclose($lock);}
    }
    private static function saveSql(array $input,array $file,?callable $translate,?string $dir,?int $actor,?PDO $pdo): string {
        if(($actor??0)<1)throw new LogicException('Hero actor required');
        $dir??=self::directory();$slot=$input['slot']??null;if(!in_array($slot,self::SLOTS,true))throw new InvalidArgumentException('Slot non valido');
        $text=self::texts($input,$slot);$href=DF_Personalization::link($input['href']??null,true);$shadow=$input['shadow']??null;$palette=$input['palette']??null;$position=$input['position']??'default';$offset=DF_Personalization::ctaOffset($input['offset']??'0,0');
        if(!is_string($position)||!isset(DF_Personalization::ctaPositions()[$position])||!in_array($shadow,['off','soft','strong'],true)||!in_array($palette,['white','orange','navy','black','cream'],true)||!in_array($input['enabled']??null,['0','1'],true))throw new InvalidArgumentException('Aspetto non valido');
        $mediaFit=$input['media_fit']??'cover';$mediaFocus=$input['media_focus']??'center';if(!self::validMedia($mediaFit,$mediaFocus))throw new InvalidArgumentException('Ritaglio non valido');
        $id=$input['id']??'';if(!is_string($id)||($id!==''&&!self::validId($id)))throw new InvalidArgumentException('ID non valido');
        if(is_link($dir)||(!is_dir($dir)&&!mkdir($dir,0700,true)&&!is_dir($dir))||!is_writable($dir))throw new RuntimeException('Storage media non disponibile');
        $created=null;$obsolete=null;
        $saved=DF_HeroCampaignRuntime::mutate($actor,function(array $items)use($input,$file,$translate,$dir,$slot,$text,$href,$shadow,$palette,$position,$offset,$mediaFit,$mediaFocus,$id,&$created,&$obsolete):array{
                $old=$id===''?null:($items[$id]??null);
                if($id!==''&&(!$old||!hash_equals(self::revision($old),(string)($input['revision']??''))))throw new InvalidArgumentException('Creatività modificata altrove: ricarica');
                $savedId=$id;if($savedId===''){if(count($items)>=self::MAX)throw new InvalidArgumentException('Limite catalogo raggiunto');$savedId='custom-'.bin2hex(random_bytes(12));}
                $image=$old['image']??'';$hasUpload=($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE;$rawUrl=$input['image_url']??'';
                if(!is_string($rawUrl))throw new InvalidArgumentException('URL immagine non valido');$rawUrl=trim($rawUrl);
                if($rawUrl!==''&&($hasUpload||DF_Personalization::externalImageUrl($rawUrl)===null))throw new InvalidArgumentException('Scegli un solo file o URL HTTPS valido');
                if($hasUpload){[$encoded,$ext]=self::encodeMediaUpload($file);$image=hash('sha256',$encoded);}elseif($rawUrl!=='')$image=$rawUrl;elseif(!self::imageAvailable($image,$dir))throw new InvalidArgumentException('Carica una immagine o inserisci un URL HTTPS');
                if($input['enabled']==='1')foreach($items as $other=>$row)if($other!==$savedId&&$row['enabled']&&$row['slot']!==$slot&&$row['image']===$image)throw new InvalidArgumentException('Immagine già attiva in un altro slot HERO');
                $texts=['it'=>$text];if($old&&$old['texts']['it']===$text&&$old['slot']===$slot)$texts=$old['texts'];
                if(($input['auto_translate']??null)==='1'&&count($texts)<7){if(!$translate)throw new RuntimeException('Traduzione non disponibile');foreach(DF_Personalization::LANGS as $lang)if(!isset($texts[$lang]))$texts[$lang]=self::texts($translate($text,$lang),$slot);}
                if($input['enabled']==='1'){$active=0;foreach($items as $other=>$row)if($other!==$savedId&&$row['slot']===$slot&&$row['enabled'])$active++;if($active>=6)throw new InvalidArgumentException('Massimo 6 nuove creatività attive per slot');}
                if($hasUpload&&self::mediaPath($image,$dir)===null){$created=$dir.'/'.$image.'.'.$ext;self::atomic($created,$encoded);}
                $items[$savedId]=['slot'=>$slot,'image'=>$image,'enabled'=>$input['enabled']==='1','texts'=>$texts,'href'=>$href,'shadow'=>$shadow,'palette'=>$palette,'position'=>$position,'offset'=>$offset,'media_fit'=>$mediaFit,'media_focus'=>$mediaFocus];
                if($old&&$old['image']!==$image&&!in_array($old['image'],array_column($items,'image'),true))$obsolete=self::mediaPath($old['image'],$dir);
                return [$items,$savedId];
            },$pdo);
        // Keep uploaded media on an ambiguous SQL commit; an orphan is safer than a committed row with a missing asset.
        if(is_string($obsolete)&&is_file($obsolete)&&!@unlink($obsolete))error_log('DealFinder orphan campaign media cleanup failed');
        return $saved;
    }
}
