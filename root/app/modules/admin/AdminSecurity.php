<?php
declare(strict_types=1);
require_once __DIR__.'/AdminCatalog.php';
require_once __DIR__.'/AdminAccessDiagnostics.php';
require_once dirname(__DIR__,2).'/config/ConfigLocator.php';
/** Confine di sicurezza: accesso operativo sul percorso protetto, nessun fallback o autoattivazione. */
final class DF_AdminSecurity {
    public const COOKIE = 'DFADMINSESSID';
    public const PATH = '/admin/';
    public const ENTRY = '/admin/index.php';
    public static function configuration(): ?array {
        $path = DF_ConfigLocator::privatePath('admin.local.php');
        if ($path === null) return null;
        $data = require $path;
        return is_array($data) ? $data : null;
    }
    // Solo variabili CGI di autenticazione server, mai HTTP_REMOTE_USER o PHP_AUTH_USER.
    public static function basicIdentity(array $server, string $expected): bool {
        if (!preg_match('/^[A-Za-z0-9]{1,80}$/D', $expected)) return false;
        $found = false;
        foreach (['REMOTE_USER','REDIRECT_REMOTE_USER'] as $name) {
            if (!isset($server[$name]) || $server[$name] === '') continue;
            if (!is_string($server[$name]) || !hash_equals($expected, $server[$name])) return false;
            $found = true;
        }
        foreach (['AUTH_TYPE','REDIRECT_AUTH_TYPE'] as $name) {
            if (isset($server[$name]) && $server[$name] !== '' && strcasecmp((string)$server[$name], 'Basic') !== 0) return false;
        }
        return $found;
    }
    public static function mfaPolicy(array $c): string {
        return !array_key_exists('mfa_policy',$c) || $c['mfa_policy']==='required' ? 'required' : 'invalid';
    }
    // Decisione pura, testabile con versioni sintetiche; il gate passa sempre PHP_VERSION_ID reale.
    public static function permanentRuntimeAllowed(array $c, int $version): bool {
        if ($version>=80400 && $version<90000) return true;
        // Eccezione stretta per il runtime Altervista già in uso. Nessun fallback,
        // nessuna attivazione implicita: attestazioni manuali dopo verifica hosting.
        return $version===80030
            && ($c['legacy_runtime_risk_accepted']??false)===true
            && ($c['legacy_runtime_security_verified']??false)===true;
    }
    public static function permanentReady(array $c): bool {
        return ($c['mode']??null)==='permanent' && ($c['permanent_verified']??false)===true
            && ($c['access_until']??null)===0 && self::mfaPolicy($c)==='required'
            && self::permanentRuntimeAllowed($c, PHP_VERSION_ID);
    }
    public static function operationalMode(mixed $mode): bool { return in_array($mode,['staging','permanent'],true); }
    public static function accessDeadline(array $c): int {
        if (($c['mode']??null)==='permanent') return self::permanentReady($c)?PHP_INT_MAX:0;
        return is_int($c['access_until']??null)?$c['access_until']:0;
    }
    public static function allowed(?array $c, array $server, int $now): bool {
        if (!$c || !in_array($c['mode'] ?? null, ['setup','staging','permanent'], true)) return DF_AdminAccessDiagnostics::deny('gate.mode');
        $host = $c['host'] ?? null;
        $publicHost = parse_url((string)DF_ConfigRegistry::load('site')['base_url'],PHP_URL_HOST);
        if (!is_string($host) || !is_string($publicHost) || $host !== strtolower($publicHost) || ($server['HTTP_HOST'] ?? null) !== $host) return DF_AdminAccessDiagnostics::deny('gate.host');
        $path = parse_url((string)($server['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        if (!in_array($path, [self::PATH, self::ENTRY], true)) return DF_AdminAccessDiagnostics::deny('gate.path');
        if (!is_string($c['basic_user'] ?? null) || !self::basicIdentity($server,$c['basic_user'])) return DF_AdminAccessDiagnostics::deny('gate.basic');
        // Opt-in specifico Altervista: il proxy pubblico ha superato i test HTTP/HTTPS.
        // Non è una prova autonoma che l'origin sia inaccessibile direttamente.
        if (!in_array($server['HTTPS'] ?? null, ['on','1'], true)
            && (($c['proxy_https_verified'] ?? false) !== true || ($server['HTTP_X_FORWARDED_PROTO'] ?? null) !== 'https')) return DF_AdminAccessDiagnostics::deny('gate.https');
        $until = $c['access_until'] ?? null;
        if ($c['mode']==='permanent') {
            if (!self::permanentReady($c)) return DF_AdminAccessDiagnostics::deny('gate.permanent_requirements');
        } else {
            if (!is_int($until) || $until <= $now || $until > $now + 86400) return DF_AdminAccessDiagnostics::deny('gate.expiry');
            if ($c['mode'] !== 'staging' && $until > $now + 3600) return DF_AdminAccessDiagnostics::deny('gate.short_expiry');
        }
        $policy=self::mfaPolicy($c);
        if ($policy==='invalid') return DF_AdminAccessDiagnostics::deny('gate.mfa_policy');
        if (!is_string($c['totp_key_hex'] ?? null) || !preg_match('/^[a-f0-9]{64}$/D',$c['totp_key_hex'])) return DF_AdminAccessDiagnostics::deny('gate.totp_key_format');
        if ($c['mode'] === 'setup') {
            if (!is_string($c['setup_token_sha256'] ?? null) || !preg_match('/^[a-f0-9]{64}$/D',$c['setup_token_sha256'])) return DF_AdminAccessDiagnostics::deny('gate.setup_digest');
            if (!is_string($c['setup_email'] ?? null) || !filter_var($c['setup_email'],FILTER_VALIDATE_EMAIL)) return DF_AdminAccessDiagnostics::deny('gate.setup_email');
        }
        // I POST devono provenire dal documento HTTPS del dominio canonico.
        if (($server['REQUEST_METHOD'] ?? '') === 'POST' && ($server['HTTP_ORIGIN'] ?? null) !== 'https://'.$host) return DF_AdminAccessDiagnostics::deny('gate.origin');
        return true;
    }
    public static function tokenValid(string $token, string $digest): bool {
        return preg_match('/^[a-f0-9]{64}$/D',$token) === 1 && hash_equals($digest,hash('sha256',$token));
    }
    private static ?array $requestSessionPolicy = null;
    public const ANNUAL_SECONDS = 31536000;
    public static function sessionPolicy(?array $config = null): array {
        if ($config === null && self::$requestSessionPolicy !== null) return self::$requestSessionPolicy;
        $base=DF_ConfigRegistry::load('admin')['session'];
        if ($config !== null && self::permanentReady($config) && ($config['annual_session_enabled']??false)===true) {
            return ['idle_seconds'=>self::ANNUAL_SECONDS,'absolute_seconds'=>self::ANNUAL_SECONDS,'persistent'=>true];
        }
        return $base+['persistent'=>false];
    }
    public static function durationLabel(int $seconds): string {
        return $seconds>=86400 ? (int)($seconds/86400).' giorni' : ($seconds>=3600 ? (int)($seconds/3600).' ore' : (int)($seconds/60).' min');
    }
    public static function start(?string $sessionDirectory = null, ?array $config = null): void {
        self::$requestSessionPolicy=self::sessionPolicy($config??[]);
        DF_AdminAccessDiagnostics::mark('session.precheck');
        if (session_status() !== PHP_SESSION_NONE) throw new RuntimeException('Sessione inattesa');
        // Nome cookie e namespace dei file entrambi separati dal portale pubblico.
        DF_AdminAccessDiagnostics::mark('session.directory');
        $directory = $sessionDirectory ?? (__DIR__.'/runtime/sessions');
        if (!is_dir($directory) && !mkdir($directory,0700,true) && !is_dir($directory)) throw new RuntimeException('Directory sessioni non disponibile');
        $real = realpath($directory);
        if ($real === false || is_link($directory) || !is_writable($real)) throw new RuntimeException('Directory sessioni non valida');
        // Altervista rifiuta ini_set(): le opzioni native di session_start sono
        // verificate dopo l'avvio, prima di utilizzare qualunque stato di sessione.
        $options = ['use_strict_mode'=>1,'use_only_cookies'=>1,'use_cookies'=>1,
            'use_trans_sid'=>0,'gc_maxlifetime'=>self::sessionPolicy()['absolute_seconds'],'gc_probability'=>1,'gc_divisor'=>100];
        $cookie = ['lifetime'=>0,'path'=>self::PATH,'domain'=>'','secure'=>true,'httponly'=>true,'samesite'=>'Strict'];
        try {
            DF_AdminAccessDiagnostics::mark('session.handler');
            if (session_module_name() !== 'files' && @session_module_name('files') === false) throw new RuntimeException('Gestore sessioni non disponibile');
            DF_AdminAccessDiagnostics::mark('session.path');
            if (@session_save_path($real)===false || session_save_path()!==$real) throw new RuntimeException('Isolamento sessioni non disponibile');
            DF_AdminAccessDiagnostics::mark('session.name');
            if (@session_name(self::COOKIE)===false || session_name()!==self::COOKIE) throw new RuntimeException('Nome sessione non configurato');
            DF_AdminAccessDiagnostics::mark('session.cookie_params');
            if (!@session_set_cookie_params($cookie)) throw new RuntimeException('Cookie non configurato');
            DF_AdminAccessDiagnostics::mark('session.cache_limiter');
            if (@session_cache_limiter('')===false || session_cache_limiter()!=='') throw new RuntimeException('Cache sessione non configurata');
            DF_AdminAccessDiagnostics::mark('session.start');
            // Categorie statiche, senza memorizzare percorsi, ID, cookie o warning originali.
            set_error_handler(static function(int $level,string $message): bool {
                $m=strtolower($message);
                $reason=match(true){
                    str_contains($m,'permission denied')=>'permission',
                    str_contains($m,'no space left')||str_contains($m,'quota')=>'storage',
                    str_contains($m,'headers already sent')=>'headers',
                    str_contains($m,'failed to read')=>'read',
                    str_contains($m,'failed to write')=>'write',
                    str_contains($m,'open(')||str_contains($m,'failed to open')=>'open',
                    str_contains($m,'ini')||str_contains($m,'setting')=>'options',
                    default=>'other'
                };
                DF_AdminAccessDiagnostics::mark('session.warning_'.$reason);
                return true;
            }, E_WARNING|E_NOTICE);
            try {$started=@session_start($options);} finally {restore_error_handler();}
            if (!$started || session_status()!==PHP_SESSION_ACTIVE) throw new RuntimeException('Sessione non disponibile');
            DF_AdminAccessDiagnostics::mark('session.verify_policy');
            foreach ($options as $key=>$value) {
                if ((string)ini_get('session.'.$key) !== (string)$value) throw new RuntimeException('Impostazione sessione non applicata: '.$key);
            }
            if (session_module_name()!=='files' || session_save_path()!==$real || session_name()!==self::COOKIE || session_cache_limiter()!=='') throw new RuntimeException('Isolamento sessioni non disponibile');
            $actual = session_get_cookie_params();
            foreach ($cookie as $key=>$value) {
                if (!array_key_exists($key,$actual) || $actual[$key]!==$value) throw new RuntimeException('Cookie non conforme: '.$key);
            }
        } catch (Throwable $e) {
            // Una sessione aperta con parametri non conformi non deve raggiungere
            // PHP-Auth: abortire senza scrivere e non inviare cookie al client.
            if (session_status()===PHP_SESSION_ACTIVE) @session_abort();
            $_SESSION=[];
            header_remove('Set-Cookie');
            throw $e;
        }
    }
    public static function csrf(): string {
        if (!isset($_SESSION['df_admin_csrf'])) $_SESSION['df_admin_csrf'] = bin2hex(random_bytes(32));
        return $_SESSION['df_admin_csrf'];
    }
    public static function csrfValid(mixed $token): bool {
        $expected=$_SESSION['df_admin_csrf']??null;
        return is_string($token) && is_string($expected) && hash_equals($expected,$token);
    }
    public static function rotate(?int $issued = null): void {
        DF_AdminAccessDiagnostics::mark('session.rotate');
        if (!session_regenerate_id(true)) throw new RuntimeException('Rotazione sessione non riuscita');
        // PHP-Auth rigenera a sua volta il cookie: rendere esplicita la politica Strict.
        header_remove('Set-Cookie');
        DF_AdminAccessDiagnostics::mark('session.rotate_cookie');
        if (!setcookie(self::COOKIE,session_id(),['expires'=>self::sessionPolicy()['persistent'] && ($issued!==null || isset($_SESSION['df_admin_proof']['issued'])) ? (int)($issued??$_SESSION['df_admin_proof']['issued'])+self::ANNUAL_SECONDS : 0,'path'=>self::PATH,'domain'=>'','secure'=>true,'httponly'=>true,'samesite'=>'Strict'])) throw new RuntimeException('Cookie non rinnovato');
        unset($_SESSION['df_admin_csrf']); self::csrf();
        DF_AdminAccessDiagnostics::mark('session.rotated');
    }
    public static function clear(): void {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION=[];
            session_destroy();
            header_remove('Set-Cookie');
            setcookie(self::COOKIE,'',['expires'=>time()-3600,'path'=>self::PATH,'domain'=>'','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
        }
    }
    public static function fresh(array $proof, int $now, int $id): bool {
        $policy=self::sessionPolicy();
        return ($proof['id'] ?? null) === $id && is_int($proof['issued'] ?? null) && is_int($proof['last'] ?? null)
            && $proof['issued'] <= $proof['last'] && $proof['last'] <= $now
            && $now-$proof['issued'] < $policy['absolute_seconds'] && $now-$proof['last'] < $policy['idle_seconds'];
    }
    /** Step-up has its own clock. Legacy sessions use the original verified login. */
    public const RECENT_SECONDS=300;
    public static function criticalSeconds(array $config): int {
        return ($config['annual_critical_mfa_enabled']??false)===true && self::sessionPolicy($config)['persistent']===true
            ? self::ANNUAL_SECONDS : self::RECENT_SECONDS;
    }
    public static function recentAt(array $proof): int {
        $issued=$proof['issued']??null;$last=$proof['last']??null;
        $at=array_key_exists('mfa_at',$proof)?$proof['mfa_at']:$issued;
        return is_int($issued)&&is_int($last)&&is_int($at)&&$at>=$issued&&$at<=$last?$at:0;
    }
    public static function recentUntil(array $proof,array $config): int {
        $at=self::recentAt($proof);if($at<=0)return 0;
        $policy=self::sessionPolicy();
        return min($at+self::criticalSeconds($config),$proof['issued']+$policy['absolute_seconds'],$proof['last']+$policy['idle_seconds'],self::accessDeadline($config));
    }
    public static function renewedProof(array $proof,array $config,int $now,int $id): array {
        if(!self::operationalMode($config['mode']??null)||self::mfaPolicy($config)!=='required'||($proof['factor']??null)!=='totp'||!self::fresh($proof,$now,$id)||self::accessDeadline($config)<=$now||self::recentAt($proof)<=0)throw new InvalidArgumentException('Sessione scaduta');
        $proof['mfa_at']=$now;$proof['last']=$now;return $proof;
    }
    public static function permits(?string $role, string $permission): bool {
        return $role !== null && in_array($permission,DF_AdminCatalog::plannedPermissions($role),true);
    }
    public static function headers(bool $promotionFonts = false,bool $cacheJob = false): void {
        header('Cache-Control: private, no-store, max-age=0');
        header('X-Robots-Tag: noindex, nofollow, noarchive');
        // same-origin preserva Origin nei POST HTML legittimi, senza referrer verso altri siti.
        header('Referrer-Policy: same-origin');
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        // Only an authorized promotions view can load the public Roboto stylesheet and font files.
        // srcdoc inherits the parent CSP; scripts, form targets, and embedding of admin remain restricted.
        $styleSources="'self'".($promotionFonts?' https://fonts.googleapis.com':'');
        $fontSources="'self'".($promotionFonts?' https://fonts.gstatic.com':'');
        $framePolicy=$promotionFonts?"; frame-src 'self'; media-src 'self' https: blob:":'';
        $connectPolicy=$cacheJob?"; connect-src 'self'":'';
        $imageSources="'self' data:".($promotionFonts?' https:':'');
        header("Content-Security-Policy: default-src 'none'; style-src $styleSources; img-src $imageSources; font-src $fontSources; script-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'$framePolicy$connectPolicy");
    }
}
