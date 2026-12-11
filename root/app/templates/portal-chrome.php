<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/config/Personalization.php';
require_once __DIR__ . '/../config/Config.php';
require_once __DIR__ . '/contact.php';
require_once __DIR__ . '/portal-components.php';
require_once __DIR__ . '/portal-mega.php';
require_once __DIR__ . '/../i18n/portal-controller.php';

/** The portal header/footer are shared verbatim by the homepage, catalogs and Search. */
/** Blog has editorially reviewed IT/EN/DE/FR/ES content; NL/PL open English. */
function df_portal_blog_url(?string $portalLang=null): string {
    $portalLang=$portalLang??df_portal_lang();
    if($portalLang==='it') return '/blog/';
    return '/blog/?lang='.rawurlencode(in_array($portalLang,['nl','pl'],true)?'en':$portalLang);
}

function df_portal_render_header_shared(array $page, string $market, array $marketplaces, string $view, array $categories): void {
    $portalLang=df_portal_lang();
    $commercial=in_array($view,['home','offerte','categorie','collezioni','natale'],true);
    $navMarket=df_portal_market_for_lang($portalLang);
    $searchUrl=$commercial?'/search/?'.http_build_query(['market'=>$market,'ui_lang'=>$portalLang,'lang'=>in_array($portalLang,['nl','pl'],true)?'en':$portalLang],'','&',PHP_QUERY_RFC3986):'/search/';
    $page['announcement']=df_portal_t('announcement');
    if($portalLang !== 'it') {
        foreach($categories as &$entry) if(is_array($entry) && isset($entry['label'])) $entry['label']=df_portal_editorial_t((string)$entry['label'],$portalLang);
        unset($entry);
    }
    // Restore this browser's UI preference before the announcement is rendered.
    echo '<script>(function(){for(var i=0;i<2;i++){try{if(window[i===0?"localStorage":"sessionStorage"].getItem("df-announcement-dismissed")==="1"){document.documentElement.classList.add("df-announcement-dismissed");break;}}catch(e){}}})();</script>';
    echo '<a class="df-skip-main" href="#' . ($view === '404' ? 'main-content' : 'mainContent') . '" lang="' . df_portal_h($portalLang) . '">' . df_portal_h(df_portal_t('skipMain')) . '</a>';
    echo '<div class="df-announcement" data-announcement><div class="df-shell df-announcement-inner"><span class="df-announcement-icon">' . df_portal_icon('tag') . '</span><span>' . df_portal_h((string)($page['announcement'] ?? 'DealFinder')) . '</span><button class="df-announcement-close" type="button" aria-label="' . df_portal_h(df_portal_t('closeNotice')) . '" data-announcement-close>' . df_portal_icon('close') . '</button></div></div>';

    echo '<header class="df-header" id="home" lang="' . df_portal_h($portalLang) . '">';
    echo '<div class="df-header-main df-shell">';
    echo '<a class="df-brand" href="/" aria-label="DealFinder, homepage"><img class="df-brand-mark" src="/assets/img/brand/logo-mark.png?v=2.2.0" width="38" height="38" alt="" decoding="async"><span>DealFinder</span></a>';
    echo '<div class="df-header-shortcuts df-tool-shortcuts" aria-label="' . df_portal_h(df_portal_t('toolsNav')) . '">'
        . '<a class="df-tool-shortcut' . ($view === 'search' ? ' is-current' : '') . '" href="' . df_portal_h($searchUrl) . '"' . ($view === 'search' ? ' aria-current="page"' : '') . '><span class="df-shortcut-icon df-shortcut-search">' . df_portal_icon('discount') . '</span><span>' . df_portal_h(df_portal_t('search')) . '</span></a>'
        . '<a class="df-tool-shortcut' . ($view === 'compare' ? ' is-current' : '') . '" href="/compare/"' . ($view === 'compare' ? ' aria-current="page"' : '') . '><span class="df-shortcut-icon df-shortcut-compare">' . df_portal_icon('piggy') . '</span><span>' . df_portal_h(df_portal_t('compare')) . '</span></a>'
        . '</div>';
    echo '<form id="df-global-search-form" class="df-search-form" action="/search/" method="get" role="search"><label class="df-visually-hidden" for="df-global-search">' . df_portal_h(df_portal_t('searchPh')) . '</label><span class="df-search-symbol">' . df_portal_icon('search') . '</span><input id="df-global-search" type="search" name="q" maxlength="160" placeholder="' . df_portal_h(df_portal_t('searchPh')) . '" autocomplete="off">' . ($commercial?'<input type="hidden" name="market" value="'.df_portal_h($market).'"><input type="hidden" name="ui_lang" value="'.df_portal_h($portalLang).'"><input type="hidden" name="lang" value="'.df_portal_h(in_array($portalLang,['nl','pl'],true)?'en':$portalLang).'">':'') . '</form>';
    // Commerce locale selects its storefront; independent Search/Compare retain their own selection.
    $flags=['it'=>'it','en'=>'uk','de'=>'de','fr'=>'fr','es'=>'es','nl'=>'nl','pl'=>'pl'];
    // Custom, keyboard-accessible menu: native <option> cannot contain flag images.
    // Keep #df-portal-lang-select for integration compatibility and form semantics.
    echo '<div class="df-market-picker df-portal-language-picker" data-portal-language-picker>';
    echo '<button type="button" class="df-portal-language-trigger" id="df-portal-language-trigger" data-portal-lang-trigger aria-label="' . df_portal_h(df_portal_t('locale')) . '" aria-expanded="false" aria-haspopup="menu" aria-controls="df-portal-language-menu">';
    echo '<img data-portal-lang-flag src="/assets/img/flags/' . df_portal_h($flags[$portalLang]??'it') . '.svg" width="22" height="16" alt="">';
    echo '<span data-portal-lang-label>' . df_portal_h(strtoupper($portalLang)) . '</span>' . df_portal_icon('chevron') . '</button>';
    echo '<div class="df-portal-language-menu" id="df-portal-language-menu" role="menu" aria-labelledby="df-portal-language-trigger" hidden>';
    foreach (df_portal_locales() as $code=>$row) {
        echo '<button type="button" class="df-portal-language-option" role="menuitemradio" tabindex="-1" lang="' . df_portal_h($code) . '" aria-checked="' . ($portalLang===$code?'true':'false') . '" aria-current="' . ($portalLang===$code?'true':'false') . '" data-portal-lang-choice="' . df_portal_h($code) . '"><img src="/assets/img/flags/' . df_portal_h($flags[$code]??$code) . '.svg" width="21" height="15" alt=""><span>' . df_portal_h($row['name']) . '</span></button>';
    }
    echo '</div>';
    echo '<select id="df-portal-lang-select" class="df-portal-native-select" aria-label="' . df_portal_h(df_portal_t('locale')) . '" data-portal-lang-select tabindex="-1" aria-hidden="true">';
    foreach (df_portal_locales() as $code=>$row) {
        echo '<option value="' . df_portal_h($code) . '"' . ($portalLang===$code?' selected':'') . '>' . df_portal_h($row['name']) . '</option>';
    }
    echo '</select></div>';
    echo '<button class="df-account-button" type="button" data-account-open>' . df_portal_h(df_portal_t('login')) . '</button>';
    echo '</div>';

    echo '<nav class="df-nav" aria-label="' . df_portal_h(df_portal_t('mainNav')) . '"><div class="df-shell df-nav-inner">';
    $nav = [
        ['Home','/',$view === 'home' ? 'is-current' : '', 'home'],
        ['Offerte','/offerte/?market=' . rawurlencode($navMarket),$view === 'offerte' ? 'is-current' : '', 'deals'],
        ['Blog',df_portal_blog_url($portalLang),$view === 'blog' ? 'is-current' : '', 'blog'],
    ];
    // Search and Compare are prominent links in the main header, not duplicate nav entries.
    foreach (array_slice($nav,0,2) as $item) {
        echo '<a class="' . df_portal_h($item[2]) . '" href="' . df_portal_h($item[1]) . '">' . df_portal_h(df_portal_t($item[3])) . '</a>';
    }
    echo '<div class="df-nav-menu-item"><a href="/collezioni/?market=' . rawurlencode($navMarket) . '" class="df-nav-menu-trigger' . (in_array($view,['collezioni','natale'],true) ? ' is-current' : '') . '" role="button" data-mega-toggle="collezioni" aria-expanded="false" aria-controls="df-mega-collezioni">' . df_portal_h(df_portal_t('collections')) . ' ' . df_portal_icon('chevron', 'df-nav-chevron') . '</a></div>';
    echo '<div class="df-nav-menu-item"><a href="/categorie/?market=' . rawurlencode($navMarket) . '" class="df-nav-menu-trigger' . ($view === 'categorie' ? ' is-current' : '') . '" role="button" data-mega-toggle="categorie" aria-expanded="false" aria-controls="df-mega-categorie">' . df_portal_h(df_portal_t('categories')) . ' ' . df_portal_icon('chevron', 'df-nav-chevron') . '</a></div>';
    echo '<a class="' . df_portal_h($nav[2][2]) . '" href="' . df_portal_h($nav[2][1]) . '">' . df_portal_h(df_portal_t($nav[2][3])) . '</a>';
    echo '</div></nav>';
    df_portal_render_mega($categories, $navMarket);
    echo '</header>';


 }

function df_portal_render_footer_shared(string $market, string $portalVersion): void {
    $portalLang=df_portal_lang();
    $flags=['it'=>'it','en'=>'uk','de'=>'de','fr'=>'fr','es'=>'es','nl'=>'nl','pl'=>'pl'];
    echo df_render_contact_form($portalLang, (string)($_SERVER['REQUEST_URI'] ?? '/'));

    echo '<footer class="df-footer"><div class="df-shell"><div class="df-footer-main">';
    echo '<div class="df-footer-brand"><a class="df-brand df-brand-footer" href="/"><img class="df-brand-mark" src="/assets/img/brand/logo-mark.png?v=2.2.0" width="38" height="38" alt="" decoding="async"><span>DealFinder</span></a><p>' . df_portal_h(df_portal_t('announcement')) . '</p><div class="df-social-links" aria-label="Social network"><span aria-label="Instagram">' . df_portal_icon('instagram') . '</span><span aria-label="TikTok">' . df_portal_icon('tiktok') . '</span><span aria-label="YouTube">' . df_portal_icon('youtube') . '</span><span aria-label="Facebook">' . df_portal_icon('facebook') . '</span></div></div>';
    // The compact original Compare footer taxonomy is shared by Home, Search and Compare.
    // Keep the newsletter independent from both navigation groups.
    $footerLabels = [
        'it' => ['Cerca sconti','Confronta prezzi','Privacy','Cookie','Preferenze cookie','Contatti'],
        'en' => ['Find deals','Compare prices','Privacy','Cookies','Cookie preferences','Contact'],
        'de' => ['Angebote finden','Preise vergleichen','Datenschutz','Cookies','Cookie-Einstellungen','Kontakt'],
        'fr' => ['Chercher des promotions','Comparer les prix','Confidentialité','Cookies','Préférences des cookies','Contact'],
        'es' => ['Buscar descuentos','Comparar precios','Privacidad','Cookies','Preferencias de cookies','Contacto'],
        'nl' => ['Aanbiedingen zoeken','Prijzen vergelijken','Privacy','Cookies','Cookievoorkeuren','Contact'],
        'pl' => ['Znajdź promocje','Porównaj ceny','Prywatność','Pliki cookie','Preferencje cookies','Kontakt'],
    ][$portalLang] ?? ['Find deals','Compare prices','Privacy','Cookies','Cookie preferences','Contact'];
    echo '<nav class="df-footer-column" aria-label="' . df_portal_h(df_portal_t('usefulLinks')) . '"><h2>' . df_portal_h(df_portal_t('usefulLinks')) . '</h2>';
    echo '<a href="' . df_portal_h(df_portal_blog_url($portalLang)) . '">' . df_portal_h(df_portal_t('blog')) . '</a>';
    echo '<a href="/search/">' . df_portal_h($footerLabels[0]) . '</a>';
    echo '<a href="/compare/">' . df_portal_h($footerLabels[1]) . '</a></nav>';
    echo '<nav class="df-footer-column" aria-label="' . df_portal_h(df_portal_t('information')) . '"><h2>' . df_portal_h(df_portal_t('information')) . '</h2>';
    echo '<a href="https://www.iubenda.com/privacy-policy/92881949" class="iubenda-black no-brand iubenda-noiframe iubenda-embed" title="Privacy Policy">' . df_portal_h($footerLabels[2]) . '</a>';
    echo '<a href="https://www.iubenda.com/privacy-policy/92881949/cookie-policy" class="iubenda-black no-brand iubenda-noiframe iubenda-embed" title="Cookie Policy">' . df_portal_h($footerLabels[3]) . '</a>';
    echo '<a href="#contatti">' . df_portal_h($footerLabels[5]) . '</a>';
    echo '<a href="/search/?cookie-preferences=1" class="iubenda-cs-preferences-link">' . df_portal_h($footerLabels[4]) . '</a></nav>';
    if (empty($_SESSION['df_newsletter_csrf'])) $_SESSION['df_newsletter_csrf'] = bin2hex(random_bytes(24));
    $csrf = (string)$_SESSION['df_newsletter_csrf'];
    $notice = isset($_GET['newsletter']) && is_string($_GET['newsletter']) ? $_GET['newsletter'] : '';
    $initialStatus = $notice === 'ok' ? df_portal_t('newsletterSuccess') : ($notice === 'error' ? df_portal_t('newsletterError') : '');
    echo '<div class="df-footer-newsletter" id="df-newsletter"><h2>' . df_portal_h(df_portal_t('newsletter')) . '</h2><p>' . df_portal_h(df_portal_t('newsletterBody')) . '</p>';
    echo '<form data-newsletter-form action="/tools/newsletter.php" method="post" accept-charset="UTF-8">';
    echo '<input type="hidden" name="csrf" value="' . df_portal_h($csrf) . '"><input type="hidden" name="lang" value="' . df_portal_h($portalLang) . '">';
    echo '<span class="df-newsletter-honeypot" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></span>';
    echo '<label class="df-visually-hidden" for="df-newsletter-email">' . df_portal_h(df_portal_t('newsletterEmailLabel')) . '</label>';
    echo '<input id="df-newsletter-email" aria-describedby="df-newsletter-privacy df-newsletter-status" name="email" type="email" maxlength="254" autocomplete="email" placeholder="' . df_portal_h(df_portal_t('emailPh')) . '" required><button type="submit">' . df_portal_h(df_portal_t('subscribe')) . '</button></form>';
    echo '<p id="df-newsletter-privacy" class="df-newsletter-privacy">' . df_portal_h(df_portal_t('newsletterConsent')) . ' <a href="https://www.iubenda.com/privacy-policy/92881949" target="_blank" rel="noopener noreferrer">' . df_portal_h(df_portal_t('privacy')) . '</a>.</p>';
    echo '<small id="df-newsletter-status" data-newsletter-status aria-live="polite" role="status">' . df_portal_h($initialStatus) . '</small>';
    echo '<script type="application/json" id="df-newsletter-dictionary">' . json_encode([
        'success'=>df_portal_t('newsletterSuccess'), 'invalid_email'=>df_portal_t('newsletterInvalid'),
        'rate_limited'=>df_portal_t('newsletterRate'), 'not_ready'=>df_portal_t('newsletterError'),
        'error'=>df_portal_t('newsletterError'), 'sending'=>df_portal_t('newsletterPending')
    ], JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) . '</script></div>';
    echo '</div><div class="df-footer-bottom"><small>© ' . date('Y') . ' DealFinder. ' . df_portal_h(df_portal_t('rights')) . ' <span class="df-portal-version" aria-label="' . df_portal_h(df_portal_t('portalVersion')) . '">' . df_portal_h(df_portal_t('versionShort')) . ' v' . df_portal_h($portalVersion) . '</span></small><span class="df-footer-market"><img src="/assets/img/flags/' . df_portal_h($flags[$portalLang] ?? 'it') . '.svg" width="19" height="14" alt=""><span>' . df_portal_h(strtoupper($portalLang)) . '</span></span></div></div></footer>';

    echo '<button class="scroll-top-btn" id="scrollTopBtn" type="button" title="' . df_portal_h(df_portal_t('scrollTop')) . '" aria-label="' . df_portal_h(df_portal_t('scrollTop')) . '"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="m6 14 6-6 6 6"></path></svg></button>';
    echo '<div class="df-action-toast" data-product-action-status role="status" aria-live="polite" hidden></div>';

    echo '<dialog class="df-account-dialog" data-account-dialog aria-labelledby="df-account-title" aria-describedby="df-account-description"><button type="button" class="df-dialog-close" data-account-close aria-label="' . df_portal_h(df_portal_t('closeDialog')) . '">' . df_portal_icon('close') . '</button><span class="df-dialog-mark">' . df_portal_icon('tag') . '</span><h2 id="df-account-title">' . df_portal_h(df_portal_t('accountTitle')) . '</h2><p id="df-account-description">' . df_portal_h(df_portal_t('accountBody')) . '</p><button type="button" class="df-dialog-ok" data-account-close>' . df_portal_h(df_portal_t('ok')) . '</button></dialog>';

    echo '<script>(function(w,d){var loader=function(){if(d.querySelector(\'script[data-df-iubenda-embed]\'))return;var s=d.createElement(\'script\'),tag=d.getElementsByTagName(\'script\')[0];s.src="https://cdn.iubenda.com/iubenda.js";s.async=true;s.setAttribute("data-df-iubenda-embed","");tag.parentNode.insertBefore(s,tag);};if(d.readyState==="complete"){loader();}else if(w.addEventListener){w.addEventListener("load",loader,false);}else if(w.attachEvent){w.attachEvent("onload",loader);}else{w.onload=loader;}})(window,document);</script>';
 }

