<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }
// Serve il catalogo lingue, non l'intero renderer Search.
require_once __DIR__.'/../i18n/LanguageCatalog.php';
/** Shared site navigation and footer used by search, compare, and editorial routes. */
function df_chrome_labels(string $lang):array {
    $labels=[
      'it'=>['Ricerca','Compara','Blog','Funzioni','FAQ','Contatti','Lingua','Tema','Apri menu'],
      'en'=>['Search','Compare','Blog','Features','FAQ','Contact','Language','Theme','Open menu'],
      'de'=>['Suche','Vergleich','Blog','Funktionen','FAQ','Kontakt','Sprache','Design','Menü öffnen'],
      'es'=>['Buscar','Comparar','Blog','Funciones','FAQ','Contacto','Idioma','Tema','Abrir menú'],
      'fr'=>['Recherche','Comparer','Blog','Fonctions','FAQ','Contact','Langue','Thème','Ouvrir le menu'],
      'nl'=>['Zoeken','Vergelijken','Blog','Functies','FAQ','Contact','Taal','Thema','Menu openen'],
      'pl'=>['Szukaj','Porównaj','Blog','Funkcje','FAQ','Kontakt','Język','Motyw','Otwórz menu'],
    ];
    return $labels[$lang]??$labels['it'];
}
/** Consistent functional SVG icons, independent of brand assets. */
function df_chrome_icon(string $key):string {
    $paths=[
       'search'=>'<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/>',
       'compare'=>'<path d="M4 19V9m5 10V5m5 14v-7m5 7V3"/><path d="M2 21h20"/>',
       'blog'=>'<path d="M4 4.5A2.5 2.5 0 0 1 6.5 2H20v17H6.5A2.5 2.5 0 0 0 4 21z"/><path d="M4 4.5V21m4-14h8m-8 4h8m-8 4h5"/>',
       'features'=>'<path d="M4 6h16M4 12h16M4 18h16"/><circle cx="9" cy="6" r="2" fill="currentColor" stroke="none"/><circle cx="15" cy="12" r="2" fill="currentColor" stroke="none"/><circle cx="10" cy="18" r="2" fill="currentColor" stroke="none"/>',
       'faq'=>'<circle cx="12" cy="12" r="9"/><path d="M9.4 9a2.6 2.6 0 1 1 3.9 2.2c-.9.6-1.3 1.1-1.3 2.3M12 17.6v.2"/>',
       'contact'=>'<rect x="2" y="5" width="20" height="14" rx="2"/><path d="m3 7 9 7 9-7"/>',
    ];
    $path=$paths[$key]??'';
    return '<svg class="df-nav-icon" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false" aria-hidden="true">'.$path.'</svg>';
}
function df_chrome_header(string $lang,string $active='search',string $prefix='',bool $showLanguagePicker=true):string {
    $h=static fn(string $v):string=>htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $l=df_chrome_labels($lang);
    require_once __DIR__.'/../../../config/Config.php';
    $config=DF_ConfigRegistry::load('search');
    $searchPath=(string)($config['search_path']??'/search/');
    $comparePath=(string)($config['compare_path']??'/compare/');
    $blogPath=(string)($config['blog_path']??'/blog/');
    $assetBase=rtrim((string)($config['assets_path']??'/search/assets'),'/').'/';
    $items=[
        ['search', $searchPath.'?lang='.$lang.'#tool', $l[0], 'navTool'],
        ['compare', $comparePath.'?lang='.$lang, $l[1], 'navCompare'],
        ['blog', $blogPath.($lang==='it'?'':'?lang='.$lang), $l[2], 'navArticles'],
        // Features and FAQ are sections of the search homepage only.
        ...($active==='search' ? [
            ['features', '#features', $l[3], 'navFeatures'],
            ['faq', '#faq', $l[4], 'navFaq'],
        ] : []),
        ['contact', '#contact', $l[5], 'navContact'],
    ];
    // Shared main routes; homepage-only anchors are not shown on comparison and editorial pages.
    $meta=df_enabled_language_meta();$current=$meta[$lang]??$meta['it'];
    // Shared navigation retains the original DealFinder Tool visual identity.
    $o='<a class="skip-link df-skip" href="#mainContent" title="Vai al contenuto principale">Vai al contenuto</a>';
    $o.='<nav aria-label="Navigazione principale" class="navbar navbar-expand-lg fixed-top site-header df-shared-header" id="siteHeader"><div class="container-xl">';
    $o.='<a aria-label="DealFinder Tool" class="navbar-brand brand-lockup" title="DealFinder – '.$h($l[0]).'" href="'.$h($searchPath.'?lang='.$lang).'"><img alt="" height="40" src="'.$h($assetBase.'img/brand/dealfinder-tool.png').'" width="40"><span>DealFinder <b>Tool</b></span></a>';
    $o.='<button aria-controls="mainNav" aria-expanded="false" aria-label="'.$h($l[8]).'" class="navbar-toggler" data-bs-target="#mainNav" data-bs-toggle="collapse" id="dfNavToggle" type="button"><span class="navbar-toggler-icon"></span></button>';
    $o.='<div class="collapse navbar-collapse" id="mainNav"><ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">';
    foreach($items as [$key,$url,$name,$i18n]){
        $sel=$key===$active?' aria-current="page"':'';
        $cmp=$key==='compare'?' data-compare-link':'';
        $o.='<li class="nav-item"><a class="nav-link"'.$cmp.' href="'.$h($url).'" title="'.$h($name).'"'.$sel.'>'.df_chrome_icon($key).'<span class="df-nav-label" data-i18n="'.$i18n.'">'.$h($name).'</span></a></li>';
    }
    if ($showLanguagePicker) {
    $o.='<li class="nav-item ms-lg-2 language-picker-wrap position-relative"><button aria-expanded="false" aria-haspopup="menu" aria-label="'.$h($l[6]).'" class="language-picker" id="languagePicker" type="button"><img alt="" class="language-flag" id="languageFlag" src="'.$h($assetBase.'img/flags/'.$current['flag'].'.svg').'"><span id="languagePickerLabel">'.strtoupper($lang).'</span><span aria-hidden="true" class="language-chevron accordion-chevron"></span></button><div class="language-menu" hidden id="languageMenu" role="menu">';
    foreach($meta as $code=>$entry){
        $o.='<button type="button" role="menuitem" data-lang="'.$h($code).'" title="'.$h($entry['label']).'" aria-label="'.$h($entry['label']).'" aria-current="'.($code===$lang?'true':'false').'"><img src="'.$h($assetBase.'img/flags/'.$entry['flag'].'.svg').'" alt=""><span>'.$h(strtoupper($code)).'</span></button>';
    }
    $o.='</div></li>';
    } else {
        // Full translations are not available yet: never display a false language control.
        $langLabel=['it'=>'Italiano','en'=>'English','de'=>'Deutsch','es'=>'Español','fr'=>'Français'][$lang]??'Italiano';
        $o.='<li class="nav-item ms-lg-2"><span class="df-chrome-language-static" lang="'.$h($lang).'" title="'.$h($langLabel).'"><img class="df-chrome-language-flag" src="'.$h($assetBase.'img/flags/'.$lang.'.svg').'" alt="" width="21" height="15">'.$h(strtoupper($lang)).'</span></li>';
    }
    $o.='<li class="nav-item ms-lg-1"><button aria-label="'.$h($l[7]).'" class="btn theme-toggle" id="themeToggle" title="'.$h($l[7]).'" type="button"><span aria-hidden="true" class="df-theme-icons" data-theme-icon><img class="df-theme-moon" alt="" width="22" height="22" src="'.$h($assetBase.'img/brand/theme-moon.svg').'"><img class="df-theme-sun" alt="" width="22" height="22" src="'.$h($assetBase.'img/brand/theme-sun.svg').'"></span></button></li></ul></div></div></nav>';
    return $o;
}
/** Componente Contatti identico al modulo dell'Hub v9.2.5. */
function df_chrome_contact(string $lang,string $prefix=''):string {
    require_once __DIR__.'/HubContact.php';
    return df_render_hub_contact($lang);
}

function df_chrome_footer(string $lang,string $prefix=''):string {
    $h=static fn(string $v):string=>htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $l=df_chrome_labels($lang);
    require_once __DIR__.'/../../../config/Config.php';
    $config=DF_ConfigRegistry::load('search');
    $searchPath=(string)($config['search_path']??'/search/');
    $comparePath=(string)($config['compare_path']??'/compare/');
    $blogPath=(string)($config['blog_path']??'/blog/');
    $assetBase=rtrim((string)($config['assets_path']??'/search/assets'),'/').'/';
    $labels=[
      'it'=>['Link utili','Informazioni','Cerca sconti','Confronta prezzi','Privacy','Cookie','Contatti','In qualità di Affiliati Amazon, DealFinder riceve un guadagno dagli acquisti idonei, senza alcun costo aggiuntivo per te. Prezzi e disponibilità possono cambiare: verifica sempre i dati sul marketplace prima di acquistare.','© 2014–2026 DealFinder, progetto indipendente: non gestito né sponsorizzato da Amazon.'],
      'en'=>['Useful links','Information','Find deals','Compare prices','Privacy','Cookies','Contact','As an Amazon Associate, DealFinder earns from qualifying purchases at no additional cost to you. Prices and availability may change: always verify the details on the marketplace before purchasing.','© 2014–2026 DealFinder, an independent project: not operated or sponsored by Amazon.'],
      'de'=>['Nützliche Links','Informationen','Angebote finden','Preise vergleichen','Datenschutz','Cookies','Kontakt','Als Amazon-Partner erhält DealFinder eine Vergütung für qualifizierte Käufe, ohne zusätzliche Kosten für Sie. Preise und Verfügbarkeit können sich ändern: Prüfen Sie alle Angaben vor dem Kauf direkt auf dem Marktplatz.','© 2014–2026 DealFinder, ein unabhängiges Projekt: weder von Amazon betrieben noch gesponsert.'],
      'es'=>['Enlaces útiles','Información','Buscar descuentos','Comparar precios','Privacidad','Cookies','Contacto','Como afiliado de Amazon, DealFinder obtiene ingresos por las compras que cumplan los requisitos, sin coste adicional para ti. Los precios y la disponibilidad pueden cambiar: comprueba siempre los datos en el marketplace antes de comprar.','© 2014–2026 DealFinder, proyecto independiente: no gestionado ni patrocinado por Amazon.'],
      'fr'=>['Liens utiles','Informations','Chercher des promotions','Comparer les prix','Confidentialité','Cookies','Contact','En tant que Partenaire Amazon, DealFinder reçoit une commission sur les achats éligibles, sans coût supplémentaire pour vous. Les prix et la disponibilité peuvent évoluer : vérifiez toujours les informations sur la place de marché avant tout achat.','© 2014–2026 DealFinder, projet indépendant : ni géré ni sponsorisé par Amazon.'],
    ][$lang]??[];
    // Keep the copyright current without modifying the localized disclosure.
    $labels[8]=str_replace('2014–2026','2014–'.date('Y'),(string)($labels[8]??''));
    $version=(string)($config['version']??'');
    // Accesso permanente alle preferenze: il banner compare soltanto quando necessario.
    $cookiePreferencesLabels=['it'=>'Preferenze cookie','en'=>'Cookie preferences','de'=>'Cookie-Einstellungen','es'=>'Preferencias de cookies','fr'=>'Préférences des cookies'];
    $cookiePreferencesLabel=$cookiePreferencesLabels[$lang]??$cookiePreferencesLabels['it'];
    // Keep a direct route back to the main portal, including on Compare and Blog.
    // The portal accepts the same five language codes used by these pages.
    $homePath=rtrim((string)($config['base_path'] ?? ''),'/').'/';
    $homeLabels=['it'=>'Home','en'=>'Home','de'=>'Startseite','es'=>'Inicio','fr'=>'Accueil'];
    $homeLabel=$homeLabels[$lang]??$homeLabels['it'];
    $links=[
      [$homePath.'?lang='.rawurlencode($lang),$homeLabel],
      [$blogPath.($lang==='it'?'':'?lang='.$lang),$l[2]],
      [$searchPath.'?lang='.$lang.'#tool',$labels[2]],
      [$comparePath.'?lang='.$lang,$labels[3]],
    ];
    $policyLinks=[
      ['https://www.iubenda.com/privacy-policy/92881949',$labels[4],true],
      ['https://www.iubenda.com/privacy-policy/92881949/cookie-policy',$labels[5],true],
      ['#contact',$labels[6],false],
      // Anche le pagine senza CMP locale (per esempio il blog) possono riaprire le scelte.
      [$searchPath.'?cookie-preferences=1',$cookiePreferencesLabel,false],
    ];
    $o=df_chrome_contact($lang,'');
    $o.='<footer class="site-footer df-shared-footer df-nav-footer" role="contentinfo"><div class="container-xl">';
    $o.='<div class="df-footer-main navFooterLine navFooterLinkLine navFooterDescLine">';
    $o.='<div class="df-footer-identity"><div class="footer-brand"><img alt="" height="48" src="'.$h($assetBase.'img/brand/dealfinder-tool.png').'" width="48"><div><strong>DealFinder Tool</strong><small>Web tool · v'.$h($version).'</small></div></div><p id="footerAffiliateStatement" class="df-footer-affiliate">'.$h($labels[7]).'</p></div>';
    $o.='<nav class="df-footer-nav" aria-label="'.$h($labels[0]).'"><h2>'.$h($labels[0]).'</h2><ul>';
    foreach($links as [$url,$label])$o.='<li><a href="'.$h($url).'" title="'.$h($label).'">'.$h($label).'</a></li>';
    $o.='</ul></nav><nav class="df-footer-nav" aria-label="'.$h($labels[1]).'"><h2>'.$h($labels[1]).'</h2><ul>';
    foreach($policyLinks as [$url,$label,$external]){
        $isIubenda=str_starts_with($url,'https://www.iubenda.com/privacy-policy/92881949');
        $isPreferences=$url===$searchPath.'?cookie-preferences=1';
        $attrs=$isIubenda?' class="iubenda-black no-brand iubenda-noiframe iubenda-embed"':($isPreferences?' class="iubenda-cs-preferences-link"':'');
        $o.='<li><a href="'.$h($url).'" title="'.$h($label).'"'.$attrs.'>'.$h($label).'</a></li>';
    }
    $o.='</ul></nav></div><div class="df-footer-legal navFooterLine"><small>'.$h($labels[8]).'</small></div></div></footer>';
    // Subpage controller for the identical original contact form; homepage uses app.js.
    $o.='<script defer src="'.$h($assetBase.'js/contact-hub-exact.js?v='.$version).'"></script>';
    // Both policies use one shared iubenda loader. Links still work without JS.
    $o.='<script>(function(w,d){var loader=function(){var s=d.createElement("script"),tag=d.getElementsByTagName("script")[0];s.src="https://cdn.iubenda.com/iubenda.js";tag.parentNode.insertBefore(s,tag);};if(w.addEventListener){w.addEventListener("load",loader,false);}else if(w.attachEvent){w.attachEvent("onload",loader);}else{w.onload=loader;}})(window,document);</script>';
    return $o;
}

/** Subpages reuse the exact search homepage scroll-to-top control. */
function df_chrome_scroll_top(string $lang='it'):string {
    $aria=['it'=>'Torna in cima','en'=>'Back to top','de'=>'Nach oben','es'=>'Volver arriba','fr'=>'Retour en haut'];
    $label=htmlspecialchars($aria[$lang]??$aria['it'],ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    return '<button aria-label="'.$label.'" title="'.$label.'" class="scroll-top-btn" id="scrollTopBtn" type="button"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="m6 14 6-6 6 6"></path></svg></button>';
}
