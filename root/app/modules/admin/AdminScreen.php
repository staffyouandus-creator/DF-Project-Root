<?php
declare(strict_types=1);
require_once __DIR__.'/AdminSecurity.php';
// Admin-only allowlist: load the requested dependency, not an entire module graph.
// No paths derived from a request, no authorization or DF_INTERNAL side effects.
spl_autoload_register(static function(string $class): void {
    $file=match($class){
        'DF_AdminNewsletterSupport'=>__DIR__.'/AdminNewsletterSupport.php',
        'DF_AdminNewsletterOperational'=>__DIR__.'/AdminNewsletterOperational.php',
        'DF_AdminNewsletterImport'=>__DIR__.'/AdminNewsletterImport.php',
        'DF_AdminLogMaintenance'=>__DIR__.'/AdminLogMaintenance.php',
        'DF_AdminApiCacheSupport'=>__DIR__.'/AdminApiCacheSupport.php',
        'DF_AdminApiCacheOperational'=>__DIR__.'/AdminApiCacheOperational.php',
        'DF_AdminCacheStateJob'=>__DIR__.'/AdminCacheStateJob.php',
        'DF_AdminBlogSupport'=>__DIR__.'/AdminBlogSupport.php',
        'DF_AdminSeoInventory'=>__DIR__.'/AdminSeoInventory.php',
        'DF_AdminSeoTraffic'=>__DIR__.'/AdminSeoTraffic.php',
        'DF_AdminSearchConsole'=>__DIR__.'/AdminSearchConsole.php',
        'DF_AdminBlogOverview'=>__DIR__.'/AdminBlogOverview.php',
        'DF_AdminBlogDrafts'=>__DIR__.'/AdminBlogDrafts.php',
        'DF_AdminBlogEditor'=>__DIR__.'/AdminBlogEditor.php',
        'DF_AdminSystem'=>__DIR__.'/AdminSystem.php',
        'DF_AdminAccounts'=>__DIR__.'/AdminAccounts.php',
        'DF_AdminOperationalConfig'=>__DIR__.'/AdminOperationalConfig.php',
        'DF_AdminEditorialTranslation'=>__DIR__.'/AdminEditorialTranslation.php',
        'DF_AdminDatabaseMaintenance'=>__DIR__.'/AdminDatabaseMaintenance.php',
        'DF_AdminMfaRecovery'=>__DIR__.'/AdminMfaRecovery.php',
        'DF_AdminMfaStepUp'=>__DIR__.'/AdminMfaStepUp.php',
        'DF_AdminNewsletterImportError'=>__DIR__.'/AdminNewsletterImport.php',
        'DF_AdminMfaRecoveryRejected'=>__DIR__.'/AdminMfaRecovery.php',
        'DF_HeroCampaigns'=>dirname(__DIR__,2).'/config/HeroCampaigns.php',
        'DF_Personalization'=>dirname(__DIR__,2).'/config/Personalization.php',
        'DF_SeoMetadataOverrides'=>dirname(__DIR__,2).'/seo/SeoMetadataOverrides.php',
        default=>null,
    };
    if($file!==null)require_once $file;
});
/** UI Tabler locale; font pubblico remoto solo nell’anteprima editoriale; tutte le variabili sono sottoposte a escaping. */
final class DF_AdminScreen {
    private static ?int $sensitiveSeconds=null;
    private static int $criticalWindow=300;
    private static string $criticalPolicyStatus='Non rilevata';
    public static function sessionIndicator(array $m,array $proof,array $config,int $now): void {
        self::$criticalWindow=DF_AdminSecurity::criticalSeconds($config);
        $flag=$config['annual_critical_mfa_enabled']??null;
        self::$criticalPolicyStatus=self::$criticalWindow===DF_AdminSecurity::ANNUAL_SECONDS?'Annuale attiva':(!array_key_exists('annual_critical_mfa_enabled',$config)?'Parametro annual_critical_mfa_enabled assente':($flag!==true?'Parametro annual_critical_mfa_enabled non booleano true':'Sessione annuale permanente non attiva'));
        self::$sensitiveSeconds=($m['role']??null)==='administrator'&&DF_AdminAccounts::verified($m,$proof,$config,$now)?max(0,DF_AdminSecurity::recentUntil($proof,$config)-$now):null;
    }
    private static function renewLink(string $section): string {
        $section=in_array($section,['dashboard','settings','promotions','newsletter','api-cache','blog','seo','security','system'],true)?$section:'dashboard';
        return '/admin/index.php?section=mfa-renew&amp;return='.self::e($section);
    }
    private static function mfaIndicator(string $section): string {
        if(self::$sensitiveSeconds===null)return '';
        if($section!=='security')return '<span class="btn btn-sm df-mfa-indicator" title="Autorizzazione operativa valida per la sessione">'.self::icon('security').'<span><strong>MFA verificata</strong><small>Sessione operativa</small></span></span>';
        $s=self::$sensitiveSeconds;$time=$s>=86400?intdiv($s,86400).' g '.intdiv($s%86400,3600).' h':($s>=3600?intdiv($s,3600).' h '.intdiv($s%3600,60).' min':sprintf('%02d:%02d',intdiv($s,60),$s%60));
        return '<a class="btn btn-sm df-mfa-indicator" href="'.self::renewLink($section).'" data-df-stepup-seconds="'.$s.'" data-df-expired="'.($s===0?'true':'false').'" title="Rinnova autorizzazione sensibile senza disconnetterti">'.self::icon('security').'<span><strong data-df-stepup-label>'.($s>0?'MFA · '.$time:'Rinnova MFA').'</strong><small data-df-stepup-caption>'.($s>0?'Sicurezza critica':'Verifica critica da rinnovare').'</small></span></a>';
    }
    public static function stepUp(array $m,string $return,string $error=''): void {
        $return=in_array($return,['dashboard','settings','promotions','newsletter','api-cache','blog','seo','security','system'],true)?$return:'dashboard';
        $body='<section class="card df-mfa-renew-card"><div class="card-body"><h2 class="card-title">Rinnova autorizzazione sensibile</h2><p>Inserisci un nuovo codice TOTP dell’autenticatore. Non devi uscire né reinserire la password. La sessione mantiene la scadenza massima originaria.</p>'.($error!==''?'<div class="alert alert-warning" role="alert">'.self::e($error).'</div>':'').self::form('mfa_stepup','<input type="hidden" name="return_section" value="'.self::e($return).'"><label class="form-label" for="df-stepup-code">Codice a 6 cifre</label><input class="form-control mb-3" id="df-stepup-code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required>','Rinnova MFA').'<a class="btn btn-outline-secondary mt-3" href="/admin/index.php?section='.self::e($return).'">Torna al modulo</a><p class="small text-secondary mt-3 mb-0">Dopo il rinnovo i moduli aperti in altre schede devono essere ricaricati. Salva i contenuti ordinari prima di cambiare pagina.</p></div></section>';
        self::shell('Autorizzazione operativa',$body,$m,$return);
    }
    private static function e(string $v): string {return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
    private static function icon(string $name): string {
        $paths=[
            'dashboard'=>'<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
            'newsletter'=>'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
            'api-cache'=>'<path d="M3 12h4l3-7 4 14 3-7h4"/>',
            'blog'=>'<path d="M5 3h10l4 4v14H5zM14 3v5h5M8 12h8M8 16h8"/>',
            'promotions'=>'<rect x="3" y="4" width="18" height="16" rx="2"/><path d="m3 16 5-5 4 4 4-6 5 7"/><circle cx="8" cy="8" r="1"/>',
            'offers'=>'<path d="M3 4h9l9 9-8 8-10-10z"/><circle cx="7.5" cy="8" r="1"/>',
            'settings'=>'<path d="M4 6h16M4 12h16M4 18h16"/><circle cx="9" cy="6" r="2"/><circle cx="15" cy="12" r="2"/><circle cx="10" cy="18" r="2"/>',
            'seo'=>'<circle cx="10" cy="10" r="6"/><path d="m15 15 5 5"/>',
            'system'=>'<rect x="3" y="4" width="18" height="7" rx="2"/><rect x="3" y="13" width="18" height="7" rx="2"/><path d="M7 7.5h.01M7 16.5h.01"/>',
            'security'=>'<path d="M12 3 4 6v6c0 5 8 9 8 9s8-4 8-9V6zM8 12l3 3 5-6"/>',
            'theme'=>'<path d="M20 15a8 8 0 0 1-11-11 8 8 0 1 0 11 11z"/>',
            'sun'=>'<circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M4.9 4.9l1.4 1.4m11.4 11.4 1.4 1.4m0-14.2-1.4 1.4M6.3 17.7l-1.4 1.4"/>',
            'menu'=>'<path d="M4 6h16M4 12h16M4 18h16"/>',
            'external'=>'<path d="M13 5h6v6M19 5l-9 9M19 13v6H5V5h6"/>',
            'up'=>'<path d="m5 12 7-7 7 7M12 5v14"/>',
            'gauge'=>'<path d="M4 17a9 9 0 1 1 16 0M12 13l4-5"/><circle cx="12" cy="13" r="1"/>',
            'database'=>'<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 4 16 4 16 0V5M4 12c0 4 16 4 16 0"/>',
            'history'=>'<path d="M3 12a9 9 0 1 0 3-7M3 4v8h8M12 7v5l3 2"/>',
            'calendar'=>'<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 10h18M8 14h2m4 0h2"/>',
            'check'=>'<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
            'warning'=>'<path d="M12 3 2 21h20L12 3zM12 9v5m0 3v1"/>',
            'globe'=>'<circle cx="12" cy="12" r="9"/><ellipse cx="12" cy="12" rx="4" ry="9"/><path d="M3 12h18"/>',
            'users'=>'<circle cx="9" cy="7" r="3"/><path d="M3 20v-3a6 6 0 0 1 12 0v3M16 5a3 3 0 0 1 0 6m2 3a5 5 0 0 1 3 5v1"/>',
            'chart'=>'<path d="M3 3v18h18M8 16v-5m5 5V7m5 9v-8"/>',
            'clock'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l4 2"/>',
            'logout'=>'<path d="M10 17l5-5-5-5M15 12H3M13 4h7v16h-7"/>',
        ];
        return '<svg class="df-admin-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'.($paths[$name]??$paths['dashboard']).'</svg>';
    }
    /** Visualizzazione esclusivamente di misure già disponibili, senza acquisizioni o stime. */
    private static function statNumber($v): bool {
        return (is_int($v)||is_float($v))&&is_finite((float)$v)&&$v>=0;
    }
    private static function statBar(string $label,$value,$max,string $tone='accent',bool $detail=false): string {
        if(!self::statNumber($value)||!self::statNumber($max)||$max<=0||$value>$max)return '';
        $tone=in_array($tone,['accent','positive','warning','neutral'],true)?$tone:'accent';
        $fmt=static fn($n)=>number_format($n,($n==floor($n)?0:1),',','.');
        $pct=number_format(100*$value/$max,1,',','.').'%';
        return '<div class="df-stat-meter df-stat-'.$tone.'"><progress aria-label="'.self::e($label.' — '.$pct.($max===1||$max===1.0?'':' · '.$fmt($value).' su '.$fmt($max))).'" max="'.self::e((string)$max).'" value="'.self::e((string)$value).'"></progress>'.($detail?'<small class="text-secondary">'.$pct.' · '.$fmt($value).' / '.$fmt($max).'</small>':'').'</div>';
    }
    private static function statMax(array $values): ?float {
        $values=array_filter($values,static fn($v)=>self::statNumber($v));return $values?(float)max($values):null;
    }
    private static function statSeries(string $title,array $values,string $note='Scala comune: massimo dei valori mostrati.',string $tone='accent'): string {
        if(!$values)return '';
        $max=self::statMax($values);$body='<figure class="df-stat-series"><figcaption>'.self::e($title).'</figcaption>';
        foreach($values as $label=>$v){$body.='<div class="df-stat-row"><span class="df-stat-label">'.self::e((string)$label).'</span><strong>'.(self::statNumber($v)?number_format($v,0,',','.'):'N/D').'</strong>'.self::statBar((string)$label,$v,$max,$tone).'</div>';}
        return $body.'<small class="text-secondary">'.self::e($note).'</small></figure>';
    }
    private static function brand(): string {
        return '<span class="df-admin-brand-mark" aria-hidden="true">DF</span><span><span class="df-admin-brand-name">Deal<span>Finder</span></span><span class="df-admin-brand-sub">Administration Center</span></span>';
    }
    private static function themeButton(): string {
        return '<button type="button" class="df-admin-theme-switch" data-df-theme aria-label="Tema scuro" aria-pressed="false" hidden><span class="df-theme-thumb" aria-hidden="true"></span><span class="df-theme-sun">'.self::icon('sun').'</span><span class="df-theme-moon">'.self::icon('theme').'</span><span class="visually-hidden" data-df-theme-label>Tema scuro</span></button>';
    }
    private static function decorate(string $body,string $section): string {
        // Compact, semantic line icons for KPIs only. Detail headers need no repeated illustrations.
        $map=['budget'=>'gauge','residuo'=>'gauge','cache'=>'database','tentativi'=>'chart','iscritti'=>'users','attivi'=>'check','disiscritti'=>'newsletter','pubblicati'=>'blog','programmati'=>'calendar','anomalie'=>'warning','da verificare'=>'warning','controlli superati'=>'check','url'=>'globe','sessione'=>'security','scadenza'=>'clock','mysql'=>'database','php'=>'system','opcache'=>'database','versione'=>'blog','account'=>'users','moduli'=>'dashboard','autorizzazioni'=>'security','robots'=>'search'];
        $used=[];
        return preg_replace_callback('~<div class="subheader">([^<]*)</div>(?:<span class="df-admin-metric-icon">.*?</span>)?~us',static function($m)use($map,&$used){
            $key=strtolower(html_entity_decode($m[1],ENT_QUOTES,'UTF-8'));$icon=null;
            foreach($map as $word=>$type)if(str_contains($key,$word)){$icon=$type;break;}
            if($icon===null||isset($used[$icon]))return '<div class="subheader">'.$m[1].'</div>';
            $used[$icon]=true;
            return '<div class="df-admin-stat-heading"><div class="subheader">'.$m[1].'</div><span class="df-premium-kpi-icon">'.self::icon($icon).'</span></div>';
        },$body)??$body;
    }
    private static function shell(string $title,string $body,?array $member=null,string $section='dashboard',bool $cancel=false): void {
        header('Content-Type: text/html; charset=UTF-8');
        if($member!==null)$body=self::decorate($body,$section);
        $title=self::e($title);
        $version=self::e((string)DF_ConfigRegistry::load('portal')['version']);
        $platformRelease=self::e((string)DF_ConfigRegistry::load('release')['platform_release']);
        $releaseStatus=self::e((string)DF_ConfigRegistry::load('release')['release_status']);
        $permanent=defined('DF_ADMIN_PERMANENT')&&DF_ADMIN_PERMANENT===true;
        $environment=$permanent?'Accesso permanente':'Accesso protetto';
        echo '<!doctype html><html lang="it" data-bs-theme="light"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>'.$title.' — DealFinder</title><link rel="stylesheet" href="/admin/assets/tabler/tabler.min.css"><link rel="stylesheet" href="/admin/assets/ui/admin-ui-v3420.css?v=370hf7"><script src="/admin/assets/ui/admin-ui-v3417.js?v=370hf17" defer></script>'.($section==='dashboard'&&$member!==null?'<link rel="stylesheet" href="/admin/assets/ui/dashboard-cockpit-v356.css?v=356hf2">':'').(in_array($section,['settings','promotions','offers'],true)?'<link rel="stylesheet" href="/admin/assets/ui/settings-manager-v356hf4.css?v=37094"><script src="/admin/assets/ui/settings-help-v3424.js?v=37094" defer></script>':'').($section==='newsletter'?'<script src="/admin/assets/ui/newsletter-real-v356.js?v=370hf9" defer></script><link rel="stylesheet" href="/admin/assets/ui/newsletter-real-v356.css?v=356hf2">':'').($section==='blog'?'<script src="/admin/assets/ui/editorial-v362.js" defer></script>':'').($section==='seo'?'<link rel="stylesheet" href="/admin/assets/ui/seo-intelligence-v356hf5.css">':'').($section==='api-cache'?'<script src="/admin/assets/ui/api-refresh-v351.js?v=3710" defer></script><script src="/admin/assets/ui/cache-state-job-v3710.js" defer></script>':'').($section==='security'?'<script src="/admin/assets/ui/mfa-recovery-hf3.js" defer></script>':'').($member!==null?'<link rel="stylesheet" href="/admin/assets/ui/admin-navigation-v356hf3.css"><script src="/admin/assets/ui/admin-navigation-v356hf3.js" defer></script><link rel="stylesheet" href="/admin/assets/ui/admin-premium-v356hf8.css?v=370hf10"><link rel="stylesheet" href="/admin/assets/ui/admin-compact-v37080.css?v=r17r2"><script src="/admin/assets/ui/admin-compact-v37080.js?v=375" defer></script>':'').'</head><body><a class="df-admin-skip" href="#main-content">Vai al contenuto principale</a>';
        if ($member===null) {
            echo '<div class="df-admin-auth"><header class="df-admin-auth-header"><div class="df-admin-brand">'.self::brand().'</div><div class="df-admin-top-actions">'.self::themeButton().($cancel?self::form('logout','','Annulla'):'').'</div></header><main id="main-content" tabindex="-1" class="df-admin-auth-main"><div class="df-admin-auth-content"><div class="df-admin-eyebrow">Area amministrativa riservata</div><h1 class="page-title mb-3">'.$title.'</h1>'.$body.'</div></main><footer class="df-admin-auth-footer text-secondary">DealFinder Administration · '.$platformRelease.' · '.$releaseStatus.' · Portale v'.$version.' · '.$environment.'</footer></div>';
        } else {
            echo '<div class="df-admin-layout" id="df-admin-page-top" tabindex="-1"><aside class="df-admin-sidebar"><div class="df-admin-brand">'.self::brand().'</div><div class="df-admin-sidebar-controls"><span>MENU AMMINISTRATIVO</span><button type="button" class="btn btn-sm df-admin-menu-toggle" data-df-menu aria-expanded="true" aria-controls="df-admin-nav" hidden>'.self::icon('menu').'<span>Menu</span></button></div><nav id="df-admin-nav" aria-label="Menu amministrativo"><ul class="df-admin-nav-list">';
            foreach(DF_AdminCatalog::modules() as $id=>$module) {
                if (!array_intersect($module['permissions'],DF_AdminCatalog::plannedPermissions($member['role']))) continue;
                $label=self::e($module['label']);
                $enabled=$id==='dashboard'||($id==='newsletter'&&DF_AdminSecurity::permits($member['role'],'newsletter.read'))||($id==='api-cache'&&DF_AdminApiCacheSupport::allows($member))||($id==='settings'&&DF_AdminSecurity::permits($member['role'],'settings.read'))||($id==='blog'&&DF_AdminBlogOverview::allows($member))||($id==='seo'&&DF_AdminSeoInventory::allows($member))||($id==='system'&&DF_AdminSystem::allows($member))||($id==='security'&&DF_AdminAccounts::allows($member));
                if($id==='settings'&&$enabled){
                    foreach(['promotions'=>'Promozioni e contenuti'] as $navId=>$navLabel){
                        $navActive=$section===$navId;
                        echo '<li><a class="df-admin-nav-item'.($navActive?' is-active':'').'" href="/admin/index.php?section='.$navId.'"'.($navActive?' aria-current="page"':'').'>'.self::icon($navId).'<span>'.self::e($navLabel).'</span></a></li>';
                    }
                }
                $active=$id===$section;
                $url=$id==='dashboard'?'/admin/index.php':'/admin/index.php?section='.$id;
                echo '<li>'.($enabled?'<a class="df-admin-nav-item'.($active?' is-active':'').'" href="'.$url.'"'.($active?' aria-current="page"':'').'>'.self::icon($id).'<span>'.$label.'</span>'.($id!=='dashboard'?'<small>'.($id==='security'?'Protetto':(in_array($id,['newsletter','api-cache'],true)?'Dati operativi':($id==='system'?'Lettura':($id==='blog'?(DF_AdminSecurity::permits($member['role'],'blog.edit')?'Redazione':'Lettura'):($id==='seo'?(DF_AdminSecurity::permits($member['role'],'seo.edit')?'Gestione':'Lettura'):'Protetto'))))).'</small>':'').'</a>':'<span class="df-admin-nav-item is-disabled" aria-disabled="true">'.self::icon($id).'<span>'.$label.'</span><small>Previsto</small></span>').'</li>';
            }
            echo '</ul></nav><div class="df-admin-sidebar-foot">'.self::icon('security').'<span>'.$environment.'<br><small>'.$platformRelease.' · '.$releaseStatus.'<br>Portale v'.$version.'</small></span></div></aside><div class="df-admin-workspace"><header class="df-admin-topbar"><nav aria-label="Percorso"><ol class="breadcrumb mb-0"><li class="breadcrumb-item">Amministrazione</li><li class="breadcrumb-item active" aria-current="page">'.self::e((['promotions'=>'Promozioni e contenuti','offers'=>'Offerte del portale'][$section]??DF_AdminCatalog::modules()[$section]['label']??'Dashboard')).'</li></ol></nav><div class="df-admin-top-actions">'.'<a class="btn btn-sm btn-outline-secondary df-admin-frontend" href="/" target="_blank" rel="noopener noreferrer">'.self::icon('external').'<span>Vai al sito</span><span class="visually-hidden"> (nuova scheda)</span></a>'.self::themeButton().self::mfaIndicator($section).'<span class="badge '.($permanent?'bg-green-lt':'bg-yellow-lt').'">'.($permanent?'Operativo':'Accesso protetto').'</span>'.self::form('logout','','Esci').'</div></header><main id="main-content" tabindex="-1" class="df-admin-main df-section-'.self::e($section).'"><div class="df-admin-eyebrow">CENTRO DI CONTROLLO</div><h1 class="page-title df-admin-title">'.$title.'</h1>'.$body.'</main><footer class="df-admin-footer text-secondary">DealFinder Administration · '.$platformRelease.' · '.$releaseStatus.' · Portale v'.$version.' · '.$environment.'</footer><a class="df-admin-scroll-top" href="#df-admin-page-top" aria-label="Torna in alto" title="Torna in alto" data-df-scroll-top>'.self::icon('up').'</a></div></div>';
        }
        echo '</body></html>';
    }
    private static function form(string $action,string $fields,string $label): string {
        return '<form method="post" action="/admin/index.php" class="'.($action==='logout'?'df-admin-logout':'card df-admin-form').'"><div class="'.($action==='logout'?'':'card-body').'"><input type="hidden" name="csrf" value="'.self::e(DF_AdminSecurity::csrf()).'"><input type="hidden" name="action" value="'.self::e($action).'">'.$fields.'<button type="submit" class="btn btn-primary">'.self::e($label).'</button></div></form>';
    }
    private static function field(string $name,string $label,string $type,string $auto,int $max): string {
        return '<div class="mb-3"><label class="form-label" for="'.self::e($name).'">'.self::e($label).'</label><input class="form-control" id="'.self::e($name).'" name="'.self::e($name).'" type="'.$type.'" autocomplete="'.$auto.'" maxlength="'.$max.'" required></div>';
    }
    public static function message(string $title,string $message): void { self::shell($title,'<div class="alert alert-warning" role="alert">'.self::e($message).'</div><a class="btn btn-outline-secondary" href="/admin/index.php">Torna all’accesso</a>'); }
    public static function mfaRecoveryError(string $reason): void {
        $messages=[
            'expired'=>'Autorizzazione non più valida: verifica la sessione e la scadenza prima di riprovare.',
            'pending'=>'La preparazione è assente o scaduta. Controlla lo stato nella sezione Sicurezza.',
            'password'=>'La conferma della password non è riuscita.',
            'recovery_format'=>'Formato del codice di recupero non valido. Usa 16 caratteri Base32 (A-Z e 2-7); spazi e trattini sono ignorati.',
            'totp_format'=>'Il codice del nuovo autenticatore deve essere di sei cifre.',
            'totp_invalid'=>'Il codice del nuovo autenticatore non corrisponde alla chiave preparata. Controlla la nuova voce e l’ora del telefono.',
            'totp_expired'=>'Il codice del nuovo autenticatore è scaduto durante la verifica.',
            'recovery_invalid'=>'Il codice di recupero non è stato riconosciuto. Potrebbe essere già utilizzato. Non provare altri codici alla cieca.',
            'db_engine'=>'Controllo preliminare delle tabelle InnoDB non superato o non disponibile. Nessuna sostituzione avviata.',
            'no_codes'=>'Nessun codice di recupero disponibile.',
            'account'=>'Lo stato dell’account o della sessione non consente la sostituzione.',
            'factor'=>'La configurazione MFA dell’account non è compatibile con il recupero.',
            'seed_integrity'=>'Il controllo crittografico preliminare del nuovo seed non è riuscito. Nessuna sostituzione avviata.',
            'seed_persistence'=>'Il controllo del seed memorizzato non è riuscito. La sostituzione non è stata confermata; verifica il log diagnostico e lo stato del recupero.'
        ];
        self::shell('Recupero MFA non completato','<div class="alert alert-warning" role="alert">'.self::e($messages[$reason]??'Verifica non riuscita.').'</div><p>Non utilizzare altri codici senza controllare lo stato del recupero e il log diagnostico.</p><a class="btn btn-outline-secondary" href="/admin/index.php?section=security">Torna a Sicurezza</a>');
    }
    public static function login(): void { self::shell('Accesso amministrativo',self::form('login',self::field('email','Email','email','username',249).self::field('password','Password','password','current-password',256),'Accedi')); }
    public static function setup(): void { self::shell('Configurazione iniziale','<p class="text-secondary">Solo per il primo account, con accesso protetto. Il token è temporaneo; non inviarlo a terzi. Password di almeno 16 caratteri.</p>'.self::form('setup',self::field('setup_token','Token di configurazione','password','off',64).self::field('password','Password amministrativa','password','new-password',256),'Configura account')); }
    public static function mfa(?string $message=null): void {
        $body=$message===null?'':'<div class="alert alert-warning" role="alert">'.self::e($message).'</div>';
        $body.='<p>Scegli uno dei due metodi di verifica.</p>'
            .self::form('mfa','<input type="hidden" name="factor" value="totp">'.self::field('code','Google Authenticator (6 cifre)','text','one-time-code',6),'Verifica autenticatore')
            .'<p class="mt-3">In alternativa, usa un codice di recupero monouso inutilizzato.</p>'
            .self::form('mfa','<input type="hidden" name="factor" value="recovery">'.self::field('recovery_code','Codice di recupero','text','off',64),'Verifica codice di recupero');
        self::shell('Verifica a due fattori',$body,null,'dashboard',true);
    }
    public static function enroll(?string $seed): void {
        $body='<p>Configura un’app TOTP. Nessun accesso al pannello sarà concesso da questa sessione.</p>';
        if ($seed===null) $body.=self::form('totp_prepare','','Genera chiave');
        else $body.='<div class="alert alert-warning"><p>Inserisci manualmente questa chiave nell’app (TOTP, 6 cifre, 30 secondi). Non condividerla.</p><code>'.self::e($seed).'</code></div>'.self::form('totp_enable',self::field('code','Codice di verifica','text','one-time-code',6),'Conferma TOTP');
        self::shell('Attiva autenticazione a due fattori',$body,null,'dashboard',true);
    }
    public static function enrolled(array $codes): void {
        $body='<div class="alert alert-success">TOTP configurato. La sessione è stata chiusa. Conserva i codici di recupero in un luogo sicuro: non saranno mostrati di nuovo.</div><ul class="list-group mb-3">';
        foreach($codes as $c) $body.='<li class="list-group-item"><code>'.self::e((string)$c).'</code></li>';
        self::shell('Configurazione completata',$body.'</ul><p>Modifica la configurazione privata in modalità staging per collaudare il nuovo accesso.</p>');
    }
    public static function mfaRecovered(array $codes): void {
        $body='<div class="alert alert-success">Nuovo autenticatore confermato. Le sessioni e i vecchi codici di recupero sono revocati. Conserva questi nuovi codici in un luogo sicuro: non saranno mostrati di nuovo.</div><ul class="list-group mb-3">';
        foreach($codes as $c)$body.='<li class="list-group-item"><code>'.self::e((string)$c).'</code></li>';
        self::shell('Recupero MFA completato',$body.'</ul><p>Accedi di nuovo con email, password e il nuovo autenticatore. Se il codice di conferma è ancora visualizzato nell’app, attendi quello successivo.</p><a class="btn btn-primary" href="/admin/index.php">Torna all’accesso</a>');
    }
    public static function dashboard(array $m,bool $passwordTest=false,bool $newsletterEnabled=false,array $readiness=[],array $cockpit=[]): void {
        if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
        if(($m['role']??null)==='administrator'&&$cockpit!==[]){self::cockpit($m,$readiness,$cockpit);return;}
        $session=DF_AdminSecurity::sessionPolicy();
        $modules=array_filter(DF_AdminCatalog::modules(),static fn(array $module): bool=> (bool)array_intersect($module['permissions'],DF_AdminCatalog::plannedPermissions($m['role'])));
        $showReadiness=$readiness!==[]&&($m['role']??null)==='administrator';
        $authorized=count(array_filter($readiness,static fn($row)=>$row['state']==='Accesso autorizzato'));
        $body='<div class="alert alert-info" role="status">Accesso con secondo fattore verificato. Le funzioni operative richiedono abilitazione esplicita.</div>';
        $body.='<div class="row row-cards mb-4"><div class="col-sm-6 col-xl-4"><div class="card df-admin-metric"><div class="card-body"><div class="df-admin-metric-head"><div class="subheader">Sessione</div><span class="df-admin-metric-icon">'.self::icon('security').'</span></div><div class="h2 mb-2">'.'MFA verificata'.'</div><span class="text-secondary">'.self::e(DF_AdminSecurity::durationLabel($session['idle_seconds'])).' inattività · '.self::e(DF_AdminSecurity::durationLabel($session['absolute_seconds'])).' massimo</span></div></div></div><div class="col-sm-6 col-xl-4"><div class="card df-admin-metric"><div class="card-body"><div class="df-admin-metric-head"><div class="subheader">Moduli visibili</div><span class="df-admin-metric-icon">'.self::icon('dashboard').'</span></div><div class="h1 mb-2">'.count($modules).'</div><span class="text-secondary">Catalogo previsto per il ruolo</span></div></div></div><div class="col-sm-6 col-xl-4"><div class="card df-admin-metric"><div class="card-body"><div class="df-admin-metric-head"><div class="subheader">'.($showReadiness?'Autorizzazioni operative':'Newsletter reale').'</div><span class="df-admin-metric-icon">'.self::icon('system').'</span></div><div class="h2 mb-2">'.($showReadiness?$authorized.' / '.count($readiness):($newsletterEnabled?'Autorizzata':'Non abilitata')).'</div><span class="text-secondary">'.($showReadiness?'Non indica la disponibilità dei servizi':'Disponibilità verificabile nel modulo').'</span></div></div></div></div>';
        $body.='<div class="row row-cards"><div class="col-lg-6"><section class="card h-100"><div class="card-header"><h2 class="card-title">Il tuo account</h2></div><div class="card-body"><div class="df-admin-account"><span class="avatar bg-orange-lt">'.self::icon('security').'</span><div class="df-admin-account-details"><div class="fw-bold">'.self::e($m['email']).'</div><span class="badge bg-green-lt">'.self::e($m['role']).'</span></div></div></div></section></div><div class="col-lg-6"><section class="card h-100"><div class="card-header"><h2 class="card-title">Stato operativo</h2></div><div class="card-body"><p class="text-secondary">La dashboard è disponibile. I moduli operativi e gli inventari di sola lettura sono accessibili ai ruoli autorizzati; le funzioni operative richiedono abilitazione esplicita.</p>'.($showReadiness?'':'<div class="df-admin-progress-label"><span>Newsletter reale</span><strong>'.($newsletterEnabled?'Accesso autorizzato':'Non abilitata').'</strong></div>').'<p class="small text-secondary mb-0 mt-3">Nessuna chiamata Amazon e nessun dato reale della newsletter in questa schermata.</p></div></section></div></div>';
        if($newsletterEnabled&&!$showReadiness)$body.='<div class="alert alert-info mt-3">Accesso alla newsletter reale autorizzato: verifica lo schema e la disponibilità nel modulo Newsletter.</div>';
        if($showReadiness) {
            $body.='<section class="card mt-3"><div class="card-header"><h2 class="card-title">Stato operativo e autorizzazioni</h2></div><div class="card-body"><p class="text-secondary small">Stato delle autorizzazioni della sessione, non esito di una connessione ai servizi. Nessun dato simulato viene mostrato come operativo.</p><div class="table-responsive"><table class="table table-vcenter"><thead><tr><th>Funzione</th><th>Disponibilità</th><th>Condizione</th></tr></thead><tbody>';
            foreach($readiness as $row) $body.='<tr><th scope="row">'.self::e($row['label']).'</th><td>'.self::e($row['state']).'</td><td class="small text-secondary">'.self::e($row['detail']).'</td></tr>';
            $body.='</tbody></table></div><p class="text-secondary small mb-0">PHP supportato, protezione hosting, connessioni, quote Amazon e operazioni effettive devono essere verificati separatamente prima dell’uso continuativo.</p></div></section>';
        }
        $body.='<section class="card mt-3"><div class="card-header"><h2 class="card-title">Versioni applicazioni — '.$platformRelease.' · '.$releaseStatus.'</h2></div><div class="table-responsive"><table class="table card-table table-vcenter"><thead><tr><th>Estensione</th><th>Frontend</th><th>Backend</th><th>Versione applicativa</th><th>Relazione e componenti</th></tr></thead><tbody>';
        foreach(DF_AdminSystem::applicationVersions() as $name=>$row) {
            $details=$row['application_relation'].' · FE: '.$row['frontend_note'].' · BE: '.$row['backend_note'];
            $body.='<tr><th scope="row">'.self::e($name).'</th><td>'.self::e($row['frontend_release']).'</td><td>'.self::e($row['backend_release']).'</td><td>'.self::e($row['application_version']).'</td><td class="text-secondary small">'.self::e($details).'</td></tr>';
        }
        $body.='</tbody></table></div><p class="card-footer text-secondary small mb-0">La release di piattaforma è comune; le versioni applicative autonome o ereditate restano distinte. Le versioni di librerie, schemi e asset restano separate.</p></section>';
        self::shell('Panoramica generale',$body,$m);
    }
    private static function cockpit(array $m,array $readiness,array $r): void {
        require_once __DIR__.'/AdminCockpitRenderer.php';
        $body=DF_AdminCockpitRenderer::render($m,$readiness,$r,Closure::fromCallable([self::class,'e']),Closure::fromCallable([self::class,'icon']),Closure::fromCallable([self::class,'statBar']),Closure::fromCallable([self::class,'statNumber']));
        self::shell('Panoramica generale',$body,$m);
    }

    public static function newsletterReal(array $m,array $r,array $f,bool $manage,?array $importResult=null,?bool $canImport=null): void {
        if(!DF_AdminSecurity::permits($m['role']??null,'newsletter.read')){http_response_code(403);self::message('Accesso negato','Modulo non autorizzato.');return;}
        require_once __DIR__.'/AdminNewsletterRenderer.php';
        $renderer=new DF_AdminNewsletterRenderer(['cfgSelect'=>Closure::fromCallable([self::class,'cfgSelect']),'csrf'=>Closure::fromCallable([DF_AdminSecurity::class,'csrf']),'e'=>Closure::fromCallable([self::class,'e']),'logMaintenance'=>Closure::fromCallable([self::class,'logMaintenance']),'statBar'=>Closure::fromCallable([self::class,'statBar'])]);
        $body=$renderer->render(($_SESSION['df_log_purge_notice']['scope']??null)==='newsletter',$m,$r,$f,$manage,$importResult,$canImport);
        self::shell('Newsletter Manager — dati reali',$body,$m,'newsletter');
    }
    private static function logMaintenance(string $scope): string {
        if(self::$sensitiveSeconds===null)return '';
        $notice=$_SESSION['df_log_purge_notice']??null;$msg='';
        if(is_array($notice)&&($notice['scope']??null)===$scope){$msg='<p class="alert alert-success" role="status">'.($scope==='api-catalog'?'Vista azzerata per la sessione.':('Pulizia completata: '.(int)($notice['count']??0).($scope==='api-cache'?' file svuotati.':' eventi rimossi.'))).'</p>';unset($_SESSION['df_log_purge_notice']);}
        $description=['security'=>'Solo gli eventi del tuo account. Le tracce delle pulizie restano nel registro.','newsletter'=>'Solo il registro delle operazioni, mai gli iscritti o i consensi. La traccia resta nel Registro sicurezza.','api-cache'=>'Solo i file diagnostici Creators API; cache, budget e contatori rimangono invariati. Le nuove richieste continueranno a generare eventi.','api-catalog'=>'Azzeramento della sola vista nella sessione corrente: mostra le nuove osservazioni successive. I dati precedenti rimangono disponibili alle logiche di recupero e rotazione delle offerte.'][$scope];
        $suffix=$scope==='api-catalog'?'-catalog':'';
        $out='<details class="df-log-maintenance card mb-3" id="df-log-maintenance'.$suffix.'"'.($msg!==''?' open':'').'><summary class="p-3 fw-bold">'.($scope==='api-catalog'?'Azzera vista osservazioni catalogo':'Gestisci / azzera registro').'</summary><div class="card-body pt-0">'.$msg.'<p class="small text-secondary">'.self::e($description).($scope==='api-catalog'?'':' Operazione irreversibile: conserva prima un backup se necessario.').'</p>';
        if(self::$sensitiveSeconds<=0)return $out.'<a class="btn btn-outline-secondary" href="'.self::renewLink($scope==='api-catalog'?'api-cache':$scope).'">Rinnova MFA per la pulizia</a></div></details>';
        if($scope==='api-catalog'){
            $fields='<input type="hidden" name="log_scope" value="api-catalog"><input type="hidden" name="log_period" value="all"><label class="form-label" for="df-catalog-password">Password attuale</label><input id="df-catalog-password" name="log_password" class="form-control mb-2" type="password" autocomplete="current-password" maxlength="256" required><label class="form-check mb-2"><input type="checkbox" class="form-check-input" name="confirm_purge" value="1" required> Confermo l’azzeramento della sola vista.</label>';
            return $out.self::form('log_purge',$fields,'Azzera vista catalogo').'</div></details>';
        }
        $fields='<input type="hidden" name="log_scope" value="'.self::e($scope).'"><label class="form-label" for="df-log-period'.$suffix.'">Periodo da cancellare</label><select class="form-select mb-3" id="df-log-period'.$suffix.'" name="log_period"><option value="30">Più vecchi di 30 giorni</option><option value="90">Più vecchi di 90 giorni</option><option value="all">Tutti gli eventi disponibili</option></select>'.self::field('log_password','Password attuale','password','current-password',256).'<label class="form-check mb-3"><input type="checkbox" class="form-check-input" name="confirm_purge" value="1" required> Confermo la cancellazione definitiva del periodo selezionato.</label>';
        return $out.self::form('log_purge',$fields,'Cancella log selezionati').'</div></details>';
    }
    private static function cfgField(string $key,string $label,string $control,string $description,string $tip): string {
        return '<div class="df-cfg-field"><label class="form-label mb-1" for="'.self::e($key).'">'.self::e($label).'</label><div id="'.self::e($key).'-desc" class="df-cfg-desc">'.self::e($description).'</div>'.str_replace('id="'.$key.'"','id="'.$key.'" aria-describedby="'.$key.'-desc '.$key.'-tip"',$control).'<div id="'.self::e($key).'-tip" class="df-cfg-tip">'.self::e($tip).'</div></div>';
    }
    private static function cfgSelect(string $id,string $name,array $options,string $value,string $disabled=''): string {
        $s='<select id="'.self::e($id).'" name="'.self::e($name).'" class="form-select"'.$disabled.'>';foreach($options as $k=>$label)$s.='<option value="'.self::e((string)$k).'"'.((string)$k===$value?' selected':'').'>'.self::e($label).'</option>';return $s.'</select>';
    }
    public static function settings(array $m,?array $operational=null,string $section='settings'): void {
        if(!DF_AdminSecurity::permits($m['role']??null,'settings.read')){http_response_code(403);self::message('Accesso negato','Modulo non autorizzato.');return;}
        $kinds=self::configurationKinds($section);
        $title=['settings'=>'Portal Configuration Manager','promotions'=>'Promozioni e contenuti','offers'=>'Offerte del portale'][$section];
        require_once __DIR__.'/AdminSettingsRenderer.php';
        $body=(new DF_AdminSettingsRenderer(['e'=>Closure::fromCallable([self::class,'e']),'cfgField'=>Closure::fromCallable([self::class,'cfgField']),'cfgSelect'=>Closure::fromCallable([self::class,'cfgSelect']),'statBar'=>Closure::fromCallable([self::class,'statBar']),'icon'=>Closure::fromCallable([self::class,'icon'])]))->render($operational,$kinds,$section);
        self::shell($title,$body,$m,$section);
    }
    public static function configurationKinds(string $section): array {
        return match($section){'settings'=>['provider','creators','tags','forward','offers'],'promotions'=>['editorial'],'offers'=>['offers'],default=>throw new InvalidArgumentException('Sezione non valida')};
    }
    private static function inventoryPagination(string $section,array $f,int $count,int $size): string {
        $max=max(1,(int)ceil($count/$size));$p=min($f['page'],$max);$out='<div class="card-footer d-flex flex-wrap gap-2 align-items-center"><span class="text-secondary me-auto">'.$count.' risultati · Pagina '.$p.' / '.$max.'</span>';
        foreach(array_unique([1,max(1,$p-1),$p,min($max,$p+1),$max]) as $n){$query=http_build_query(array_merge($f,['section'=>$section,'page'=>$n]),'','&',PHP_QUERY_RFC3986);$out.='<a class="btn btn-sm '.($n===$p?'btn-primary':'btn-outline-secondary').'" href="/admin/index.php?'.self::e($query).($section==='seo'?'#seo-inventory':'').'"'.($n===$p?' aria-current="page"':'').'>'.$n.'</a>';}
        return $out.'</div>';
    }
    private static function inventoryFilter(string $section,array $f,array $selects): string {
        $grid=$section==='blog'?'df-filter-field':'col-md';
        $out='<form method="get" action="/admin/index.php'.($section==='seo'?'#seo-inventory':'').'" class="'.($section==='blog'?'df-editorial-filters df83-blog-filters':'row g-2 align-items-end df87-seo-filters').'"><input type="hidden" name="section" value="'.$section.'"><div class="'.$grid.'"><label for="inv-q" class="form-label">'.($section==='blog'?'Cerca titolo o slug':'Cerca').'</label><input id="inv-q" class="form-control" name="q" maxlength="100" value="'.self::e($f['q']).'"></div>';
        foreach($selects as $k=>[$label,$opts])$out.='<div class="'.$grid.'"><label class="form-label" for="inv-'.$k.'">'.$label.'</label>'.self::cfgSelect('inv-'.$k,$k,[''=>($k==='sort'?'Predefinito':'Tutti')]+$opts,$f[$k],'').'</div>';
        return $out.'<div class="'.($section==='blog'?'df-filter-actions':'col-auto').'"><button class="btn btn-primary">Filtra</button> <a class="btn btn-outline-secondary" href="/admin/index.php?section='.$section.($section==='seo'?'#seo-inventory':'').'">Reset</a></div></form>';
    }

    private static function seoRenderer(): DF_AdminSeoRenderer {
        require_once __DIR__.'/AdminSeoRenderer.php';
        return new DF_AdminSeoRenderer(['cfgField'=>Closure::fromCallable([self::class,'cfgField']),'e'=>Closure::fromCallable([self::class,'e']),'inventoryFilter'=>Closure::fromCallable([self::class,'inventoryFilter']),'inventoryPagination'=>Closure::fromCallable([self::class,'inventoryPagination']),'statBar'=>Closure::fromCallable([self::class,'statBar']),'statSeries'=>Closure::fromCallable([self::class,'statSeries'])]);
    }
    public static function seo(array $m,array $snapshot,array $f,?array $traffic=null,?array $gsc=null): void {
        if(!DF_AdminSeoInventory::allows($m)){http_response_code(403);self::message('Accesso negato','Modulo non autorizzato.');return;}
        $body=self::seoRenderer()->seo($m,$snapshot,$f,$traffic,$gsc);
        self::shell('Advanced SEO Manager',$body,$m,'seo');
    }
    public static function seoDetail(array $m,array $snapshot,array $r,string $id,?array $preview=null,?array $gsc=null,bool $canWrite=false): void {
        if(!DF_AdminSeoInventory::allows($m)||($preview!==null&&!DF_AdminSeoInventory::allows($m,'edit'))){http_response_code(403);self::message('Accesso negato','Modulo non autorizzato.');return;}
        $body=self::seoRenderer()->seoDetail($m,$snapshot,$r,$id,$preview,$gsc,$canWrite);
        self::shell('Dettaglio SEO',$body,$m,'seo');
    }
    private static function blogRenderer(): DF_AdminBlogRenderer {
        require_once __DIR__.'/AdminBlogRenderer.php';
        return new DF_AdminBlogRenderer(['e'=>Closure::fromCallable([self::class,'e']),'inventoryFilter'=>Closure::fromCallable([self::class,'inventoryFilter']),'inventoryPagination'=>Closure::fromCallable([self::class,'inventoryPagination']),'statBar'=>Closure::fromCallable([self::class,'statBar']),'statSeries'=>Closure::fromCallable([self::class,'statSeries'])]);
    }
    public static function blogOverview(array $m,array $rows,array $f,bool $drafts=false,bool $editor=false): void {
        if(!DF_AdminBlogOverview::allows($m)){http_response_code(403);self::message('Accesso negato','Modulo non autorizzato.');return;}
        $body=self::blogRenderer()->blogOverview($m,$rows,$f,$drafts,$editor);
        self::shell('Panoramica Blog',$body,$m,'blog');
    }
    public static function blogArticleEditor(array $m,array $a,bool $recent,bool $updated=false): void {
        if(!DF_AdminBlogSupport::allows($m,'publish')||!DF_AdminBlogSupport::allows($m,'edit')){http_response_code(403);self::message('Accesso negato','Modulo non autorizzato.');return;}
        $body=self::blogRenderer()->blogArticleEditor($m,$a,$recent,$updated);
        self::shell('Editor articolo',$body,$m,'blog');
    }
    public static function blogDrafts(array $m,array $drafts,?array $row=null,string $notice='',bool $canPublish=false,array $publications=[]): void {
        if(!DF_AdminBlogSupport::allows($m,'edit')){http_response_code(403);self::message('Accesso negato','Modulo non autorizzato.');return;}
        if($row!==null){if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);require_once dirname(__DIR__).'/search-engine/shared/EditorialPublications.php';require_once dirname(__DIR__).'/search-engine/shared/EditorialMarkup.php';}
        $body=self::blogRenderer()->blogDrafts($m,$drafts,$row,$notice,$canPublish,$publications);
        self::shell('Redazione Blog',$body,$m,'blog');
    }
    public static function blogPreview(array $m,array $r): void {
        if(!DF_AdminBlogOverview::allows($m)){http_response_code(403);self::message('Accesso negato','Modulo non autorizzato.');return;}
        if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
        require_once dirname(__DIR__).'/search-engine/shared/EditorialMarkup.php';
        $body=self::blogRenderer()->blogPreview($m,$r);
        self::shell('Anteprima articolo',$body,$m,'blog');
    }
    public static function system(array $m,array $r): void {
        if(!DF_AdminSystem::allows($m)){http_response_code(403);self::message('Accesso negato','Modulo non autorizzato.');return;}
        require_once __DIR__.'/AdminSystemRenderer.php';
        $body=DF_AdminSystemRenderer::render($r,Closure::fromCallable([self::class,'e']),Closure::fromCallable([self::class,'statBar']));
        self::shell('System & Diagnostics Manager',$body,$m,'system');
    }

    private static function databaseNotice(): mixed {
        $notice=$_SESSION['df_database_cleanup_notice']??null;unset($_SESSION['df_database_cleanup_notice']);return $notice;
    }
    public static function security(array $m,array $r,?array $recovery=null): void {
        if(!DF_AdminAccounts::allows($m)){http_response_code(403);self::message('Accesso negato','Modulo non autorizzato.');return;}
        require_once __DIR__.'/AdminSecurityRenderer.php';
        $renderer=new DF_AdminSecurityRenderer(['databaseNotice'=>Closure::fromCallable([self::class,'databaseNotice']),'e'=>Closure::fromCallable([self::class,'e']),'field'=>Closure::fromCallable([self::class,'field']),'form'=>Closure::fromCallable([self::class,'form']),'logMaintenance'=>Closure::fromCallable([self::class,'logMaintenance']),'statBar'=>Closure::fromCallable([self::class,'statBar'])]);
        $body=$renderer->render(self::$sensitiveSeconds,self::$criticalWindow,self::$criticalPolicyStatus,$m,$r,$recovery);
        self::shell('Security & Account Manager',$body,$m,'security');
    }

    private static function apiCacheRenderer(): DF_AdminApiCacheRenderer {
        require_once __DIR__.'/AdminApiCacheRenderer.php';
        return new DF_AdminApiCacheRenderer(['e'=>Closure::fromCallable([self::class,'e']),'field'=>Closure::fromCallable([self::class,'field']),'form'=>Closure::fromCallable([self::class,'form']),'icon'=>Closure::fromCallable([self::class,'icon']),'logMaintenance'=>Closure::fromCallable([self::class,'logMaintenance']),'statBar'=>Closure::fromCallable([self::class,'statBar']),'statMax'=>Closure::fromCallable([self::class,'statMax'])]);
    }
    public static function apiCache(array $m,array $r): void {
        if (!DF_AdminApiCacheSupport::allows($m)) { http_response_code(403);self::message('Accesso negato','Modulo non autorizzato.');return; }
        $body=self::apiCacheRenderer()->apiCache($m,$r);
        self::shell('API & Cache Dashboard',$body,$m,'api-cache');
    }
}
