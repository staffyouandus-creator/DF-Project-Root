<?php
declare(strict_types=1);
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/contact.php';
require_once __DIR__ . '/../services/PortalMediaAssets.php';
require_once __DIR__.'/../seo/SeoMetadataOverrides.php';

function df_render_head(array $page): void {
    $type=$page['type'] ?? 'home'; $lang=$page['lang'] ?? 'it'; $slug=$page['slug'] ?? null;
    $cfg=df_config(); $base=rtrim($cfg['base_url'],'/');
    $canonical=($type==='404') ? '' : (($page['canonical'] ?? '') ?: $base.df_page_path($lang,$type,$slug));
    $alternates=($type==='404') ? [] : (isset($page['alternates']) && is_array($page['alternates']) ? $page['alternates'] : df_page_alternates($type,$lang,$slug));
    if ($canonical && stripos((string)($page['robots']??''),'noindex')===false) {
        $meta=DF_SeoMetadataOverrides::apply($canonical,(string)($page['title']??'DealFinder'),(string)($page['description']??''));
        if($meta['title']!==($page['title']??'DealFinder')||$meta['description']!==($page['description']??'')){
            $page['title']=$meta['title'];$page['description']=$meta['description'];
            foreach(['og','twitter'] as $k){$page[$k]['title']=$meta['title'];$page[$k]['description']=$meta['description'];}
        }
    }
    echo '<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    $criticalHero = (string)($page['critical_hero_image'] ?? '');
    if ($type === 'portal' && $criticalHero !== '' && df_hero_asset_metadata($criticalHero) !== null) {
        echo '<link rel="preload" as="image" href="'.df_h(df_hero_image_revision_url($criticalHero)).'" fetchpriority="high" data-df-hero-preload>';
    }
    echo '<title>'.df_h($page['title'] ?? 'DealFinder').'</title>';
    if (!empty($page['description'])) echo '<meta name="description" content="'.df_h($page['description']).'">';
    echo '<meta name="robots" content="'.df_h((string)($page['robots'] ?? ($type === '404' ? 'noindex,follow' : 'index,follow,max-image-preview:large'))).'">';
    if ($type==='portal') {
        $ogLocales=['it'=>'it_IT','en'=>'en_GB','de'=>'de_DE','fr'=>'fr_FR','es'=>'es_ES','nl'=>'nl_NL','pl'=>'pl_PL'];
        if (isset($ogLocales[$lang])) echo '<meta property="og:locale" content="'.df_h($ogLocales[$lang]).'">';
    }
    if ($canonical) echo '<link rel="canonical" href="'.df_h($canonical).'">';
    if ($type!=='404') foreach ($alternates as $code=>$href) echo '<link rel="alternate" hreflang="'.df_h($code).'" href="'.df_h($href).'">';
    $og=$page['og'] ?? [];
    foreach ([['property','og:type',$og['type']??'website'],['property','og:site_name',$og['site_name']??'DealFinder'],['property','og:title',$og['title']??($page['title']??'DealFinder')],['property','og:description',$og['description']??($page['description']??'')],['property','og:url',$og['url']??$canonical],['property','og:image',$og['image']??($base.'/assets/img/brand/og-extension-hub.png')]] as $m) if ($m[2] !== '') echo '<meta '.$m[0].'="'.$m[1].'" content="'.df_h((string)$m[2]).'">';
    $tw=$page['twitter'] ?? [];
    foreach ([['twitter:card',$tw['card']??'summary_large_image'],['twitter:title',$tw['title']??($page['title']??'DealFinder')],['twitter:description',$tw['description']??($page['description']??'')],['twitter:image',$tw['image']??($base.'/assets/img/brand/og-extension-hub.png')]] as $m) if ($m[1] !== '') echo '<meta name="'.$m[0].'" content="'.df_h((string)$m[1]).'">';
    if ($type!=='portal') echo '<script>try{var t=localStorage.getItem("df-theme");if(t==="dark"||t==="light")document.documentElement.dataset.theme=t;else if(matchMedia("(prefers-color-scheme: dark)").matches)document.documentElement.dataset.theme="dark"}catch(e){}</script>';
    if ($type!=='webapp') {
        echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
        echo '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;600;700;800&display=swap">';
    }
    if (!empty($page['swiper'])) echo '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@14.2.0/swiper-bundle.min.css">';
    if ($type!=='portal') {
        echo '<link rel="stylesheet" href="/hub/assets/css/hub-v9.2.4.css">';
        echo '<link rel="stylesheet" href="/hub/assets/css/hub-ui-parity-v9.2.5.css?controls=3">';
    }
    echo '<link rel="icon" href="/assets/img/brand/favicon-32.png" sizes="32x32"><link rel="icon" href="/assets/img/brand/favicon-16.png" sizes="16x16"><link rel="shortcut icon" href="/assets/img/brand/favicon.ico"><link rel="apple-touch-icon" href="/assets/img/brand/apple-touch-icon.png"><link rel="manifest" href="/site.webmanifest">';
    if (!empty($page['iubenda']) || $type==='webapp') {
        $policy=(int)$cfg['iubenda_policy_id']; $site=(int)$cfg['iubenda_site_id'];
        echo '<link rel="preload" as="script" href="https://cdn.iubenda.com/cs/iubenda_cs.js"><link rel="preload" as="script" href="https://cdn.iubenda.com/cs/tcf/stub-v2.js"><script src="https://cdn.iubenda.com/cs/tcf/stub-v2.js"></script>';
        echo '<script>window._iub=window._iub||[];_iub.csConfiguration={cookiePolicyId:'.$policy.',siteId:'.$site.',localConsentDomain:\'dealfinder.altervista.org\',timeoutLoadConfiguration:30000,lang:'.df_json($lang).',enableTcf:true,tcfVersion:2,tcfPurposes:{"2":"consent_only","3":"consent_only","4":"consent_only","5":"consent_only","6":"consent_only","7":"consent_only","8":"consent_only","9":"consent_only","10":"consent_only"},invalidateConsentWithoutLog:true,googleAdditionalConsentMode:true,consentOnContinuedBrowsing:false,floatingPreferencesButtonDisplay:false,banner:{position:\'top\',acceptButtonDisplay:true,customizeButtonDisplay:true,closeButtonDisplay:true,closeButtonRejects:true,fontSizeBody:\'14px\'}};</script>';
        echo '<script async src="https://cdn.iubenda.com/cs/iubenda_cs.js"></script><script class="_iub_cs_activate" data-iub-purposes="4" data-suppressedsrc="/assets/js/analytics-v9.1.0.js" defer type="text/plain"></script>';
    }
    foreach (($page['jsonld'] ?? []) as $obj) echo '<script type="application/ld+json">'.df_json($obj).'</script>';
}

function df_lang_link(string $lang, string $type, ?string $slug): string { return '' . df_page_path($lang,$type,$slug); }
function df_nav_icon(string $type): string {
    $paths = [
        'shopping' => '<path d="M3 5h2l2.2 11H19l2-8H6"/><circle cx="9" cy="20" r="1"/><circle cx="18" cy="20" r="1"/>',
        'travel' => '<path d="m3 11 18-7-6 18-3.4-7.3L3 11Z"/><path d="m11.6 14.7 4.7-4.7"/>',
        'extensions' => '<rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/>',
        'guides' => '<path d="M12 6c-3-2-6-2-9-1v14c3-1 6-1 9 1 3-2 6-2 9-1V5c-3-1-6-1-9 1Zm0 0v14"/>',
        'tool' => '<rect x="3.5" y="4" width="17" height="15" rx="2.5"/><path d="M8 9h3m-3 4h8M12 9h4"/>',
        'faq' => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 0 1 5 0c0 1.7-2.5 2.1-2.5 4"/><circle cx="12" cy="17" r=".8" fill="currentColor" stroke="none"/>',
        'contact' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/>',
    ];
    return '<svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">'.($paths[$type] ?? '').'</svg>';
}
function df_render_header(array $page): void {
    $lang=$page['lang'] ?? 'it'; $type=$page['type'] ?? 'home'; $slug=$page['slug'] ?? null;
    $cfg=df_config(); $ui=df_ui()[$lang] ?? df_ui()['it']; $home=''.df_page_path($lang,'home');
    $labels=$ui['nav']; $menuCopy=['it'=>['Apri menu','Chiudi menu'],'en'=>['Open menu','Close menu'],'de'=>['Menü öffnen','Menü schließen'],'es'=>['Abrir menú','Cerrar menú'],'fr'=>['Ouvrir le menu','Fermer le menu'],'nl'=>['Menu openen','Menu sluiten'],'pl'=>['Otwórz menu','Zamknij menu']];
    $navItems=[
        ['extensions',$labels[2],$home.'#catalog'],
        ['guides',$labels[3],$home.'#choose'],
        ['faq',$labels[5],$home.'#faq'],
        ['contact',$labels[6],$home.'#contatti'],
        ['tool',$labels[4],(''.df_page_path($lang,'webapp'))],
    ];
    echo '<header class="site-header" data-site-header><div class="shell header-inner">';
    echo '<a aria-label="DealFinder Home" class="brand" href="'.df_h($home).'"><img width="39" height="39" alt="" src="/assets/img/brand/logo-mark.png?v=2.2.0"><span>DealFinder</span></a>';
    echo '<nav class="nav" aria-label="Primary navigation">';
    foreach($navItems as $item) echo '<a href="'.df_h($item[2]).'">'.df_nav_icon($item[0]).'<span>'.df_h($item[1]).'</span></a>';
    echo '</nav><div class="header-actions">';
    $themeLabels=['it'=>'Cambia tema','en'=>'Toggle theme','de'=>'Design wechseln','es'=>'Cambiar tema','fr'=>'Changer le thème','nl'=>'Thema wisselen','pl'=>'Zmień motyw'];
    $themeLabel=$themeLabels[$lang] ?? $themeLabels['it'];
    echo '<div class="lang-wrap"><button class="lang-btn" data-lang-toggle type="button" aria-controls="df-language-menu" aria-expanded="false" aria-label="'.df_h($cfg['language_names'][$lang]).'"><img class="lang-flag" width="22" height="16" alt="" src="/assets/img/flags/'.df_h($cfg['language_flags'][$lang]).'.svg"><span class="lang-code">'.strtoupper(df_h($lang)).'</span><span class="lang-chevron" aria-hidden="true"></span></button><div id="df-language-menu" class="lang-menu">';
    foreach($cfg['languages'] as $l) echo '<a data-lang-link href="'.df_h(df_lang_link($l,$type,$slug)).'" aria-label="'.df_h($cfg['language_names'][$l]).'" lang="'.df_h($l).'"'.($lang===$l?' aria-current="page"':'').'><img width="22" height="16" alt="" src="/assets/img/flags/'.df_h($cfg['language_flags'][$l]).'.svg"><span>'.strtoupper(df_h($l)).'</span></a>';
    echo '</div></div>';
    echo '<button aria-label="'.df_h($themeLabel).'" title="'.df_h($themeLabel).'" class="icon-btn df-hub-theme-toggle" data-theme-toggle type="button"><span class="theme-moon"><img width="19" height="19" src="/assets/img/ui/theme-moon.svg" alt=""></span><span class="theme-sun"><img width="19" height="19" src="/assets/img/ui/theme-sun.svg" alt=""></span></button>';
    echo '<button class="icon-btn mobile-menu-toggle" type="button" aria-controls="df-mobile-nav" aria-expanded="false" aria-label="'.df_h($menuCopy[$lang][0]).'" data-mobile-nav-toggle><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>';
    echo '</div></div>';
    echo '<nav class="mobile-nav" id="df-mobile-nav" data-mobile-nav aria-label="Mobile navigation" hidden><div class="shell mobile-nav-inner">';
    foreach($navItems as $item) echo '<a href="'.df_h($item[2]).'">'.df_nav_icon($item[0]).'<span>'.df_h($item[1]).'</span><svg class="mobile-nav-arrow" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 5 7 7-7 7"/></svg></a>';
    echo '</div></nav></header>';
}
function df_render_footer(array $page): void {
    $lang=$page['lang'] ?? 'it'; $cfg=df_config(); $ui=df_ui()[$lang] ?? df_ui()['it'];
    $t=[
        'it'=>['blog'=>'Blog','compare'=>'Confronta prezzi','discount'=>'Ricerca sconti','contact'=>'Contatti','disclosure'=>'In qualità di Affiliati Amazon, DealFinder riceve un guadagno dagli acquisti idonei, senza alcun costo aggiuntivo per te.','prices'=>'Prezzi e disponibilità possono cambiare: verifica sempre le informazioni sul marketplace prima di acquistare.','links'=>'Link utili','info'=>'Informazioni','independent'=>'Progetto indipendente: non gestito né sponsorizzato da Amazon.'],
        'en'=>['blog'=>'Blog','compare'=>'Compare prices','discount'=>'Find discounts','contact'=>'Contact','disclosure'=>'As an Amazon Associate, DealFinder earns from qualifying purchases at no additional cost to you.','prices'=>'Prices and availability may change. Always check the marketplace before buying.','links'=>'Useful links','info'=>'Information','independent'=>'An independent project: not operated or sponsored by Amazon.'],
        'de'=>['blog'=>'Blog','compare'=>'Preise vergleichen','discount'=>'Rabatte finden','contact'=>'Kontakt','disclosure'=>'Als Amazon-Partner verdient DealFinder an qualifizierten Käufen, ohne zusätzliche Kosten für dich.','prices'=>'Preise und Verfügbarkeit können sich ändern. Prüfe die Angaben vor dem Kauf im Shop.','links'=>'Nützliche Links','info'=>'Informationen','independent'=>'Ein unabhängiges Projekt: weder von Amazon betrieben noch gesponsert.'],
        'es'=>['blog'=>'Blog','compare'=>'Comparar precios','discount'=>'Buscar descuentos','contact'=>'Contacto','disclosure'=>'Como afiliado de Amazon, DealFinder obtiene ingresos por compras que cumplen los requisitos, sin coste adicional para ti.','prices'=>'Los precios y la disponibilidad pueden cambiar. Verifica los datos en la tienda antes de comprar.','links'=>'Enlaces útiles','info'=>'Información','independent'=>'Proyecto independiente: no gestionado ni patrocinado por Amazon.'],
        'fr'=>['blog'=>'Blog','compare'=>'Comparer les prix','discount'=>'Rechercher des réductions','contact'=>'Contact','disclosure'=>'En tant que partenaire Amazon, DealFinder perçoit une commission sur les achats éligibles, sans coût supplémentaire pour vous.','prices'=>'Les prix et la disponibilité peuvent évoluer. Vérifiez les informations sur la boutique avant tout achat.','links'=>'Liens utiles','info'=>'Informations','independent'=>'Projet indépendant : ni géré ni sponsorisé par Amazon.'],
        'nl'=>['blog'=>'Blog','compare'=>'Prijzen vergelijken','discount'=>'Kortingen zoeken','contact'=>'Contact','disclosure'=>'Als Amazon-partner ontvangt DealFinder een vergoeding voor in aanmerking komende aankopen, zonder extra kosten voor jou.','prices'=>'Prijzen en beschikbaarheid kunnen veranderen. Controleer de voorwaarden op de marktplaats vóór aankoop.','links'=>'Handige links','info'=>'Informatie','independent'=>'Een onafhankelijk project: niet beheerd of gesponsord door Amazon.'],
        'pl'=>['blog'=>'Blog','compare'=>'Porównaj ceny','discount'=>'Szukaj promocji','contact'=>'Kontakt','disclosure'=>'Jako partner Amazon DealFinder może otrzymać wynagrodzenie za kwalifikujące się zakupy, bez dodatkowych kosztów dla kupującego.','prices'=>'Ceny i dostępność mogą się zmieniać. Przed zakupem sprawdź aktualne informacje w sklepie.','links'=>'Przydatne linki','info'=>'Informacje','independent'=>'Niezależny projekt: niezarządzany ani niesponsorowany przez Amazon.'],
    ][$lang] ?? [];
    $home=''.df_page_path($lang,'home');
    echo '<footer class="footer footer-shared df-hub-footer-v925" role="contentinfo"><div class="shell">';
    echo '<div class="footer-main">';
    echo '<div class="footer-intro"><a class="footer-identity" href="'.df_h($home).'"><img src="/assets/img/brand/logo-mark.png?v=2.2.0" width="48" height="48" alt=""><span><strong>DealFinder</strong><small>'.df_h($ui['footer']).'</small></span></a>';
    echo '<p class="footer-affiliate">'.df_h($t['disclosure']).' '.df_h($t['prices']).'</p></div>';
    echo '<nav class="footer-nav-column" aria-label="'.df_h($t['links']).'"><h2>'.df_h($t['links']).'</h2><ul>';
    echo '<li><a href="/blog/">'.df_h($t['blog']).'</a></li>';
    echo '<li><a href="/search/">'.df_h($t['discount']).'</a></li>';
    echo '<li><a href="/compare/">'.df_h($t['compare']).'</a></li>';
    echo '</ul></nav>';
    echo '<nav class="footer-nav-column" aria-label="'.df_h($t['info']).'"><h2>'.df_h($t['info']).'</h2><ul>';
    // Iubenda official embed links: retain real hrefs as a non-JS fallback.
    echo '<li><a href="https://www.iubenda.com/privacy-policy/92881949" class="iubenda-white no-brand iubenda-noiframe iubenda-embed" title="Privacy Policy">Privacy Policy</a></li>';
    echo '<li><a href="https://www.iubenda.com/privacy-policy/92881949/cookie-policy" class="iubenda-white no-brand iubenda-noiframe iubenda-embed" title="Cookie Policy">Cookie Policy</a></li>';
    echo '<li><a href="'.df_h($home).'#contatti">'.df_h($t['contact']).'</a></li>';
    echo '<li><a class="iubenda-advertising-preferences-link" href="#" role="button">'.df_h($ui['privacy_prefs']).'</a></li>';
    echo '</ul></nav></div>';
    echo '<div class="footer-legal"><small>© 2014–'.date('Y').' DealFinder · '.df_h($t['independent']).'</small></div></div></footer>';
    // Exactly one shared Iubenda embed loader for both policy widgets.
    echo '<script>(function(w,d){var loader=function(){if(d.querySelector(\'script[data-df-iubenda-embed]\'))return;var s=d.createElement(\'script\'),tag=d.getElementsByTagName(\'script\')[0];s.src="https://cdn.iubenda.com/iubenda.js";s.async=true;s.setAttribute("data-df-iubenda-embed","");tag.parentNode.insertBefore(s,tag);};if(d.readyState==="complete"){loader();}else if(w.addEventListener){w.addEventListener("load",loader,false);}else if(w.attachEvent){w.attachEvent("onload",loader);}else{w.onload=loader;}})(window,document);</script>';
}
function df_render_client_data(array $page): void {
    $lang=$page['lang'] ?? 'it'; $loc=df_locale($lang); $clientLoc=['catalog'=>$loc['catalog'] ?? []];
    $only=(($page['type'] ?? '')==='extension') ? ($page['slug'] ?? null) : null;
    echo '<script>window.DF_SITE_DATA='.df_json(['version'=>DF_VERSION]).';window.DF_EXTENSIONS_DATA='.df_json(df_minimal_client_extensions($only)).';window.DF_I18N_DATA='.df_json($clientLoc).';</script>';
}
function df_render_scripts(array $page): void {
    $type=$page['type'] ?? 'home';
    if ($type==='webapp') { echo '<script defer src="/hub/assets/js/hub-v9.3.0.js"></script>'; return; }
    df_render_client_data($page);
    echo '<script defer src="/hub/assets/js/i18n-v9.1.0.js"></script>';
    if (!empty($page['swiper'])) echo '<script defer src="https://cdn.jsdelivr.net/npm/swiper@14.2.0/swiper-bundle.min.js"></script>';
    echo '<script defer src="/hub/assets/js/hub-v9.3.0.js"></script><script defer src="/hub/assets/js/store-media-v9.1.0.js"></script>';
}
function df_render_page(array $page): void {
    $type=$page['type'] ?? 'home'; $lang=$page['lang'] ?? 'it';
    $attrs=''; foreach (($page['body_attrs'] ?? []) as $k=>$v) $attrs.=' '.df_h((string)$k).'="'.df_h((string)$v).'"';
    if ($type==='home') df_contact_session();
    echo '<!doctype html><html lang="'.df_h($lang).'"><head>'; df_render_head($page); echo '</head><body'.$attrs.'>';
    df_render_header($page); $main=$page['main_html']; if ($type==='home') $main=str_replace('</main>', df_render_contact_form($lang).'</main>', $main); echo $main; df_render_footer($page);
    if ($type!=='webapp') { $ui=df_ui()[$lang] ?? df_ui()['it']; echo '<button aria-label="'.df_h($ui['back']).'" class="back-top"><svg viewBox="0 0 24 24"><path d="m6 15 6-6 6 6" fill="none" stroke="currentColor" stroke-width="2"/></svg></button>'; }
    if ($type==='extension') echo '<div class="lightbox" data-lightbox hidden><button aria-label="Close" class="lightbox-close" data-lightbox-close type="button">×</button><img alt="" data-lightbox-img></div>';
    df_render_scripts($page); echo '</body></html>';
}
