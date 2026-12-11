<?php
declare(strict_types=1);
/** Diagnostica temporanea opt-in. Nessun valore della richiesta, segreto o messaggio di eccezione. */
final class DF_AdminAccessDiagnostics {
    private static bool $enabled=false;
    private static bool $reported=false;
    private static string $id='';
    private static string $method='other';
    private static array $steps=[];
    private const MAX_BYTES=262144;
    public static function configure(?array $config,array $server): void {
        self::$enabled=false; self::$reported=false; self::$id=''; self::$steps=[];
        if (($config['access_diagnostics']??false)!==true || !in_array($config['mode']??null,['setup','staging'],true)) return;
        if (!in_array(parse_url((string)($server['REQUEST_URI']??''),PHP_URL_PATH),['/admin/','/admin/index.php'],true)) return;
        try { self::$id=bin2hex(random_bytes(12)); } catch (Throwable $e) { return; }
        $method=$server['REQUEST_METHOD']??'';
        self::$method=in_array($method,['GET','POST','HEAD'],true)?$method:'other';
        self::$enabled=true;
    }
    public static function mark(string $step): void {
        // Solo etichette letterali del codice applicativo; mai parametri utente.
        if (self::$enabled && count(self::$steps)<64) self::$steps[]=$step;
    }
    public static function deny(string $step): bool { self::mark($step); return false; }
    public static function correlate(): void {
        if (self::$enabled && !headers_sent()) header('X-DF-Diagnostic-ID: '.self::$id);
    }
    public static function retryAfter(Throwable $e): ?int {
        if (!$e instanceof \Delight\Auth\TooManyRequestsException) return null;
        $seconds=$e->getCode();
        return is_int($seconds)&&$seconds>0&&$seconds<=86400?$seconds:null;
    }
    private static function exception(Throwable $e): array {
        $kind=match(true) {
            $e instanceof PDOException=>'pdo',
            $e instanceof \Delight\Auth\DatabaseError=>'auth_database',
            $e instanceof \Delight\Auth\TooManyRequestsException=>'auth_throttling',
            $e instanceof \Delight\Auth\AuthError=>'auth_internal',
            $e instanceof \Delight\Auth\AuthException=>'auth_rejected',
            $e instanceof InvalidArgumentException=>'invalid_argument',
            $e instanceof RuntimeException=>'runtime',
            $e instanceof TypeError=>'type_error',
            $e instanceof Error=>'php_error',
            default=>'other',
        };
        // Una sola posizione fra file noti, senza percorsi assoluti o stack trace.
        $sources=['AdminSecurity.php','AdminStore.php','AdminSeedCipher.php','AdminAuthGateway.php','AdminController.php','AdminPreflight.php','AdminDependencies.php','AdminMfaRecovery.php'];
        $source=null;
        foreach($sources as $file) if ($e->getFile()===__DIR__.'/'.$file) {$source=$file;break;}
        if ($e->getFile()===__DIR__.'/dependencies/vendor/delight-im/auth/src/Auth.php') $source='PHP-Auth/Auth.php';
        if ($e->getFile()===__DIR__.'/dependencies/vendor/delight-im/otp/src/Otp.php') $source='PHP-OTP/Otp.php';
        $result=['category'=>$kind];
        if ($source!==null) {$result['source']=$source;$result['line']=$e->getLine();}
        $retry=self::retryAfter($e);if($retry!==null)$result['retry_after_seconds']=$retry;
        return $result;
    }
    public static function report(string $outcome,int $status,?Throwable $error=null): void {
        if (!self::$enabled || self::$reported) return;
        self::$reported=true;
        try {
            $record=['utc'=>gmdate('Y-m-d\TH:i:s\Z'),'id'=>self::$id,'method'=>self::$method,'status'=>$status,'outcome'=>$outcome,'steps'=>self::$steps];
            if($error!==null)$record['exception']=self::exception($error);
            $line=json_encode($record,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES)."\n";
            if (!self::append($line)) @error_log('DealFinder admin diagnostics: '.rtrim($line));
        } catch(Throwable $ignored) { /* La diagnostica non modifica l'esito auth. */ }
    }
    private static function append(string $line): bool {
        $dir=__DIR__.'/runtime';
        if (!is_dir($dir) && !@mkdir($dir,0700,true) && !is_dir($dir)) return false;
        if (is_link($dir)||realpath($dir)!==$dir) return false;
        $path=$dir.'/admin-access-diagnostics.jsonl';
        if (is_link($path)||(file_exists($path)&&!is_file($path))) return false;
        $f=@fopen($path,'c+b');if($f===false)return false;
        try {
            if(!@flock($f,LOCK_EX|LOCK_NB))return false;
            $stat=fstat($f);$actual=@lstat($path);
            if(!$stat||!$actual||($stat['mode']&0170000)!==0100000||$stat['ino']!==$actual['ino']||$stat['dev']!==$actual['dev']||($stat['nlink']??0)!==1)return false;
            if($stat['size']+strlen($line)>self::MAX_BYTES)return false;
            if(fseek($f,0,SEEK_END)!==0)return false;
            return fwrite($f,$line)===strlen($line)&&fflush($f);
        } finally {fclose($f);}
    }
}
