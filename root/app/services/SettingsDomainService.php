<?php
declare(strict_types=1);
require_once __DIR__.'/PortalOperationalConfigShadow.php';
require_once __DIR__.'/SettingsRepository.php';
require_once dirname(__DIR__).'/config/Config.php';
/** R5 development boundary: the SQL-owned scalar subset and the remaining local map
 * must never be treated as two interchangeable authorities. No DDL or file mutation. */
final class DF_SettingsDomainService {
    public function __construct(private DF_SettingsRepository $repository) {}
    public static function supported(string $domain):bool {
        return in_array($domain,['offers','provider','forward'],true);
    }
    public static function canonical(mixed $v):mixed {
        if(!is_array($v))return $v;
        // PHP 8.0 compatibility: don't use array_is_list (8.1).
        $list=($v===[]||array_keys($v)===range(0,count($v)-1));
        if(!$list)ksort($v,SORT_STRING);
        foreach($v as $k=>$item)$v[$k]=self::canonical($item);
        return $v;
    }
    /** The archived owned leaves are ignored, including on an explicit SQL reset.
     * No fallback if SQL is unavailable/uninitialized or corrupt. */
    public function snapshot(string $domain,array $legacy):array {
        $parts=DF_SettingsRepository::splitLocal($domain,$legacy);
        $s=$this->repository->read($domain);
        if($s['revision']<1)throw new RuntimeException('Settings not initialized');
        $local=DF_ConfigRegistry::mergeOverrides($parts['residual'],DF_SettingsRepository::expand($domain,$s['values']));
        return ['revision'=>$s['revision'],'values'=>$s['values'],'residual'=>$parts['residual'],'local'=>$local];
    }
    public function effective(string $domain,array $defaults,array $legacy):array {
        $s=$this->snapshot($domain,$legacy);
        return DF_ConfigRegistry::mergeOverrides($defaults,$s['local']);
    }
    /** A token binds the form to both SQL revision and residual file contents.
     * HMAC rather than raw digest: residuals may include private fields. */
    public static function token(string $domain,array $snapshot,string $keyHex):string {
        if(!self::supported($domain)||!preg_match('/^[a-f0-9]{64}$/D',$keyHex)||!is_int($snapshot['revision']??null)||$snapshot['revision']<1)throw new InvalidArgumentException('Invalid settings revision');
        $key=hash_hkdf('sha256',hex2bin($keyHex),32,'DealFinder settings revision R5');
        $body=json_encode([$domain,$snapshot['revision'],self::canonical($snapshot['values']),self::canonical($snapshot['residual'])],JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES|JSON_PRESERVE_ZERO_FRACTION);
        return hash_hmac('sha256',$body,$key);
    }
    /** Reuses the actual Admin form validator. A change to residual fields is rejected
     * as a whole; no partial success, no SQL+filesystem dual commit. */
    public static function plan(string $domain,array $snapshot,mixed $input):array {
        require_once dirname(__DIR__).'/modules/admin/AdminOperationalConfig.php';
        $next=DF_AdminOperationalConfig::change($domain,$snapshot['local'],$input);
        $parts=DF_SettingsRepository::splitLocal($domain,$next);
        // Empty map ancestors introduced by an owned edit are harmless, but other
        // changes outside the now-owned Load Balancer policy are not permitted here.
        if(self::canonical(self::pruneOwnedAncestors($domain,$parts['residual']))!==self::canonical(self::pruneOwnedAncestors($domain,$snapshot['residual'])))throw new LogicException('Settings residual change requires separate migration');
        return $parts['values'];
    }
    private static function pruneOwnedAncestors(string $domain,array $map):array {
        $paths=$domain==='provider'?['diagnostics','creators.features','creators.budget','creators.cache','creators.comparison','endpoint_rate_limit','comparison_rate_limit','creators']:[];
        foreach($paths as $path){$pieces=explode('.',$path);$last=array_pop($pieces);$node=&$map;$valid=true;
            foreach($pieces as $p){if(!isset($node[$p])||!is_array($node[$p])){$valid=false;break;}$node=&$node[$p];}
            if($valid&&array_key_exists($last,$node)&&$node[$last]===[])unset($node[$last]);unset($node);
        }
        return $map;
    }
    /** Explicitly invoked under existing Admin lock, authorization callback and
     * fresh MFA. Repository enforces CAS and transactional audit. */
    public function save(string $domain,array $legacy,string $revision,mixed $input,string $keyHex,int $actor):array {
        $s=$this->snapshot($domain,$legacy);
        if(!hash_equals(self::token($domain,$s,$keyHex),$revision))throw new InvalidArgumentException('Configurazione cambiata');
        return $this->repository->replace($domain,$s['revision'],self::plan($domain,$s,$input),$actor);
    }
    public function restorePrevious(string $domain,array $legacy,string $revision,string $keyHex,int $actor):array {
        $s=$this->snapshot($domain,$legacy);
        if($s['revision']<=1||!hash_equals(self::token($domain,$s,$keyHex),$revision))throw new InvalidArgumentException('Configurazione cambiata');
        // Provider constraints depend on residual settings; don't restore an old
        // cap/flag until the previous revision is validated against that residual.
        return $this->repository->restore($domain,$s['revision'],$s['revision']-1,$actor,static function(array $values)use($domain,$s):void {
            require_once dirname(__DIR__).'/modules/admin/AdminOperationalConfig.php';
            $candidate=DF_ConfigRegistry::mergeOverrides($s['residual'],DF_SettingsRepository::expand($domain,$values));
            DF_AdminOperationalConfig::change($domain,$candidate,[]);
        });
    }
    /** Import exactly one uninitialized domain. The caller must enforce a writer
     * maintenance window, schema validation and explicit operator approval. */
    public function initialize(string $domain,Closure $readSource,int $actor):array {
        $before=$readSource($domain);if(!is_array($before))throw new RuntimeException('Settings source invalid');
        $parts=DF_SettingsRepository::splitLocal($domain,$before);
        if($readSource($domain)!==$before)throw new RuntimeException('Settings source changed');
        require_once dirname(__DIR__).'/modules/admin/AdminOperationalConfig.php';
        DF_AdminOperationalConfig::change($domain,$before,[]);
        $current=$this->repository->read($domain);
        if($current['revision']!==0){
            if($current['revision']!==1||$current['values']!==$parts['values'])throw new RuntimeException('Settings import conflicts with existing revision');
            return $current;
        }
        return $this->repository->replace($domain,0,$parts['values'],$actor);
    }
    /** Rollback material is current SQL, never the pre-cutover archive alone.
     * Return only to a protected maintenance caller; never log or expose it. */
    public function rollbackSource(string $domain,array $legacy):array {
        return $this->snapshot($domain,$legacy)['local'];
    }
}
