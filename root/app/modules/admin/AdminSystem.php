<?php
declare(strict_types=1);
require_once __DIR__.'/AdminSecurity.php';
/** Passive local checks. No credentials, absolute paths, log contents, writes or network requests. */
final class DF_AdminSystem {
    public static function allows(array $member): bool {return DF_AdminSecurity::permits($member['role']??null,'system.read');}
    public static function releaseManifest(): array {
        $manifest=DF_ConfigRegistry::load('release');
        if(!is_array($manifest)||!is_string($manifest['platform_release']??null)||!in_array($manifest['release_status']??null,['Development','Alpha','Beta','Release Candidate','Stable'],true)||!is_array($manifest['extensions']??null))throw new RuntimeException('Registro release non valido');
        return $manifest;
    }
    public static function applicationVersions(): array {
        $manifest=self::releaseManifest();
        $sources=[
            'portal'=>['version'=>DF_ConfigRegistry::load('portal')['version']??null,'label'=>'Portale'],
            'search'=>['version'=>DF_ConfigRegistry::load('search')['version']??null,'label'=>'Search'],
            'site'=>['version'=>DF_ConfigRegistry::load('site')['version']??null,'label'=>'Hub'],
        ];
        $clean=static fn($v)=>is_string($v)&&preg_match('/^[0-9]+\.[0-9]+\.[0-9]+(?:\.[0-9]+)?$/D',$v)?$v:'N/D';
        $platform=$manifest['platform_release'];$rows=[];
        foreach($manifest['extensions'] as $name=>$spec){
            $front=$spec['frontend_release']??null;$back=$spec['backend_release']??null;$source=$spec['application_source']??null;$relation=$spec['application_relation']??null;
            if($front!==$platform||$back!==$platform||!isset($sources[$source])||!in_array($relation,['independent','shared','inherited'],true))throw new RuntimeException('Versionamento non allineato: '.$name);
            $rows[$name]=[
                'frontend_release'=>$front,'backend_release'=>$back,
                'application_version'=>$clean($sources[$source]['version']),
                'application_relation'=>match($relation){'independent'=>'autonoma','shared'=>'condivisa con '.$sources[$source]['label'],default=>'ereditata da '.$sources[$source]['label']},
                'frontend_note'=>(string)($spec['frontend_note']??''),'backend_note'=>(string)($spec['backend_note']??'')
            ];
        }
        return $rows;
    }
    public static function report(array $member, PDO $pdo): array {
        if (!self::allows($member)) throw new InvalidArgumentException('Accesso negato');
        require_once __DIR__.'/AdminPreflight.php';
        if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
        $root=dirname(__DIR__,3);
        $p=DF_AdminPreflight::inspect();
        $extensions=$p['extensions'];
        foreach (['curl','fileinfo','gd','imagick','sodium','Zend OPcache'] as $extension) $extensions[$extension]=extension_loaded($extension);
        $db=null;
        try {$value=$pdo->getAttribute(PDO::ATTR_SERVER_VERSION);if(is_string($value)&&preg_match('/^[0-9]+\.[0-9]+(?:\.[0-9]+)?/D',$value,$match))$db=$match[0];}catch(Throwable $e){}
        $directories=[];
        foreach (['Configurazioni'=>'app/config','Cache applicativa'=>'app/cache','Contenuti Blog'=>'app/modules/search-engine/content','Sessioni amministrative'=>'app/modules/admin/runtime/sessions','Asset amministrativi'=>'admin/assets/ui'] as $label=>$relative) {
            $path=$root.'/'.$relative;$exists=is_dir($path)&&!is_link($path);
            $directories[$label]=['exists'=>$exists,'readable'=>$exists&&is_readable($path),'writable'=>$exists&&is_writable($path)];
        }
        $config=[];
        foreach (['portal','release','admin','site','search','ui','http-policy','media-assets','hero-assets','css-assets','js-assets','amazon-forward','comparison-sources'] as $section) {
            try {$config[$section]=is_array(DF_ConfigRegistry::load($section));} catch(Throwable $e){$config[$section]=false;}
        }
        // providers.php executes private overrides; check only its distributed file presence.
        $config['providers (file presente, non caricato)']=is_file($root.'/app/config/providers.php')&&is_readable($root.'/app/config/providers.php');
        // Filesystem capacity is not the hosting account quota. Do not scan private or runtime files.
        $free=function_exists("disk_free_space")?@disk_free_space($root):false;$total=function_exists("disk_total_space")?@disk_total_space($root):false;
        $manifest=self::releaseManifest();
        return ['version'=>DF_ConfigRegistry::load('portal')['version'],'platform_release'=>$manifest['platform_release'],'release_status'=>$manifest['release_status'],'php'=>$p['php_version'],'target'=>$p['php_target'],'sapi'=>$p['sapi'],'php_supported'=>$p['php_supported'],'mysql'=>$db,'extensions'=>$extensions,'pdo_mysql'=>$p['pdo_mysql_driver'],'catalog'=>$p['catalog_valid'],'dependencies'=>$p['dependencies_installed_by_release'],'application_versions'=>self::applicationVersions(),'dependency_versions'=>$p['candidate_dependencies'],'config'=>$config,'directories'=>$directories,'disk_free'=>is_numeric($free)&&$free>=0?(float)$free:null,'disk_total'=>is_numeric($total)&&$total>0?(float)$total:null,'opcache'=>extension_loaded('Zend OPcache')&&filter_var(ini_get('opcache.enable'),FILTER_VALIDATE_BOOLEAN),'time'=>gmdate('Y-m-d H:i:s')];
    }
}
