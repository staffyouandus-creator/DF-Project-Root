<?php
declare(strict_types=1);
/** Public Portal 404 handler. Hub uses /hub/index.php and its independent router. */
http_response_code(404);
// This public entry point loads guarded private editorial configuration internally.
if (!defined('DF_INTERNAL')) define('DF_INTERNAL', true);
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/templates/portal-home.php';
$page = require __DIR__ . '/app/content/portal/it.php';
$market = 'IT';
$portalVersion = (string)(DF_ConfigRegistry::load('portal')['version'] ?? '3.7.10.6');
$portalLang = df_portal_lang();
$copy = [
 'it'=>['tag'=>'PAGINA NON TROVATA','heading'=>'Questa pagina si è persa.','description'=>'Il collegamento potrebbe essere cambiato oppure la pagina non è più disponibile. Riparti dagli strumenti DealFinder e torna verso offerte, categorie e confronti utili.','home'=>'Torna alla home','search'=>'Cerca offerte','compare'=>'Confronta prezzi','tip'=>'Oppure prova un accesso rapido'],
 'en'=>['tag'=>'PAGE NOT FOUND','heading'=>'This page got lost.','description'=>'The link may have changed or the page is no longer available. Restart from DealFinder tools and get back to useful offers, categories and comparisons.','home'=>'Back to home','search'=>'Find deals','compare'=>'Compare prices','tip'=>'Or try a quick shortcut'],
 'de'=>['tag'=>'SEITE NICHT GEFUNDEN','heading'=>'Diese Seite hat sich verlaufen.','description'=>'Der Link wurde vielleicht geändert oder die Seite ist nicht mehr verfügbar. Starte mit den DealFinder-Tools neu und kehre zu Angeboten, Kategorien und Vergleichen zurück.','home'=>'Zur Startseite','search'=>'Angebote suchen','compare'=>'Preise vergleichen','tip'=>'Oder nutze einen schnellen Einstieg'],
 'fr'=>['tag'=>'PAGE INTROUVABLE','heading'=>'Cette page s’est perdue.','description'=>'Le lien a peut-être changé ou la page n’est plus disponible. Reprenez avec les outils DealFinder et revenez aux offres, catégories et comparatifs utiles.','home'=>'Accueil','search'=>'Chercher des offres','compare'=>'Comparer les prix','tip'=>'Ou essayez un accès rapide'],
 'es'=>['tag'=>'PÁGINA NO ENCONTRADA','heading'=>'Esta página se ha perdido.','description'=>'Es posible que el enlace haya cambiado o que la página ya no esté disponible. Vuelve a las ofertas, categorías y comparaciones útiles con DealFinder.','home'=>'Volver al inicio','search'=>'Buscar ofertas','compare'=>'Comparar precios','tip'=>'O prueba un acceso rápido'],
 'nl'=>['tag'=>'PAGINA NIET GEVONDEN','heading'=>'Deze pagina is zoekgeraakt.','description'=>'De link kan zijn gewijzigd of de pagina is niet meer beschikbaar. Begin opnieuw met DealFinder en ga terug naar aanbiedingen, categorieën en vergelijkingen.','home'=>'Naar home','search'=>'Aanbiedingen zoeken','compare'=>'Prijzen vergelijken','tip'=>'Of probeer een snelle snelkoppeling'],
 'pl'=>['tag'=>'NIE ZNALEZIONO STRONY','heading'=>'Ta strona się zgubiła.','description'=>'Link mógł się zmienić albo strona nie jest już dostępna. Wróć do narzędzi DealFinder i ponownie przejdź do ofert, kategorii i porównań.','home'=>'Strona główna','search'=>'Szukaj ofert','compare'=>'Porównaj ceny','tip'=>'Albo skorzystaj ze skrótu'],
][$portalLang] ?? null;
if ($copy === null) $copy = ['tag'=>'PAGE NOT FOUND','heading'=>'Page not found','description'=>'Go back to the homepage.','home'=>'Home','search'=>'Search','compare'=>'Compare','tip'=>'Quick access'];
$page['title'] = $copy['heading'] . ' | DealFinder';
$page['description'] = $copy['description'];
$page['robots'] = 'noindex,follow';
$page['canonical'] = '';
$page['alternates'] = [];
$marketplaces = (array)($page['marketplaces'] ?? []);
$categories = (array)($page['categories'] ?? []);
df_contact_session();
?><!doctype html>
<html lang="<?=df_portal_h($portalLang)?>" data-market="IT">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=df_portal_h($page['title'])?></title>
<meta name="description" content="<?=df_portal_h($page['description'])?>">
<meta name="robots" content="noindex,follow">
<link rel="icon" href="/assets/img/brand/favicon-32.png" sizes="32x32">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;600;700;800;900&display=swap">
<?=df_shared_stylesheet_tag('portal-home-v2')?>
<?=df_shared_stylesheet_tag('portal-mega-v1')?>
<link rel="stylesheet" href="/search/assets/css/contact-hub.css?v=9.2.5">
<?=df_shared_stylesheet_tag('portal-chrome-parity-v1')?>
<?=df_shared_script_tag('portal-home-v2')?>
<?=df_shared_script_tag('portal-mega-v1')?>
<?=df_shared_script_tag('contact-hub-exact')?>
<style>
/* DealFinder v3.2.1-rc1: original 3D-style 404, independent of Hub error routing */
.df-notfound{padding:38px 0 55px;min-height:370px}
.df-notfound-card{position:relative;isolation:isolate;display:grid;grid-template-columns:minmax(0,1fr) minmax(300px,.86fr);align-items:center;gap:12px;max-width:1100px;min-height:330px;margin:0 auto;overflow:hidden;padding:32px clamp(26px,4.5vw,55px);border:0;border-radius:22px;background:radial-gradient(circle at 80% 66%,#144d93 0%,transparent 47%),linear-gradient(118deg,#091a38,#0b2e63 64%,#104a88);box-shadow:0 19px 44px rgba(7,26,52,.16);color:#fff}
.df-notfound-card::after{content:"";position:absolute;inset:auto -8% -38% 0;height:65%;border-radius:50% 50% 0 0;background:linear-gradient(140deg,rgba(9,119,204,.42),rgba(20,188,248,.08));transform:rotate(-7deg);pointer-events:none;z-index:0}
.df-notfound-content{position:relative;z-index:2;display:flex;flex-direction:column;align-items:flex-start;justify-content:center;gap:12px;min-width:0}
.df-notfound-kicker{display:inline-block;color:#ffb274;font-size:11px;font-weight:800;letter-spacing:.15em;line-height:1.2}
.df-notfound-code{margin:0;color:#fff;font-size:clamp(55px,7.5vw,104px);font-weight:950;line-height:.95;letter-spacing:-.065em;text-shadow:0 4px 20px rgba(1,10,31,.12)}
.df-notfound-code span{color:#ff8d37}
.df-notfound-card h1{margin:0;color:#fff;font-size:clamp(25px,2.65vw,36px);font-weight:850;line-height:1.13;letter-spacing:-.04em}
.df-notfound-card p{margin:0 0 8px;max-width:51ch;color:rgba(232,242,255,.90);font-size:13px;line-height:1.55}
.df-notfound-links{display:flex;flex-wrap:wrap;gap:9px}
.df-notfound-links a{display:inline-flex;align-items:center;justify-content:center;min-height:40px;padding:10px 15px;border:1px solid rgba(255,255,255,.35);border-radius:999px;background:rgba(255,255,255,.10);color:#fff;text-decoration:none;font-size:12px;font-weight:750;transition:transform .16s ease,background .16s ease,border-color .16s ease}
.df-notfound-links a:first-child{background:linear-gradient(180deg,#ff7c25,#f65a0b);border-color:#ff782a;box-shadow:0 9px 19px rgba(255,101,19,.22);color:#fff}
.df-notfound-links a:hover{transform:translateY(-2px);background:rgba(255,255,255,.19)}
.df-notfound-links a:first-child:hover{background:#ff510b}
.df-notfound-links a:focus-visible{outline:3px solid #fff;outline-offset:3px}
.df-notfound-visual{position:relative;z-index:1;display:flex;align-items:center;justify-content:center;height:100%;min-width:0;pointer-events:none}
.df-notfound-visual img{display:block;width:min(100%,480px);height:auto;max-height:315px;object-fit:contain;-webkit-mask-image:radial-gradient(ellipse 72% 80% at 53% 51%,#000 70%,transparent 100%);mask-image:radial-gradient(ellipse 72% 80% at 53% 51%,#000 70%,transparent 100%)}
@media(max-width:780px){.df-notfound{padding:22px 0 35px}.df-notfound-card{grid-template-columns:1fr;gap:8px;min-height:0;padding:25px}.df-notfound-visual{order:-1;height:165px}.df-notfound-visual img{max-height:200px;width:auto}.df-notfound-content{gap:10px}.df-notfound-code{font-size:68px}.df-notfound-card h1{font-size:28px}}
@media(max-width:420px){.df-notfound-card{padding:20px;border-radius:17px}.df-notfound-visual{height:145px}.df-notfound-visual img{max-height:175px}.df-notfound-links{width:100%}.df-notfound-links a{flex:1 1 125px}}
/* v3.2.3 RC1 — approved pastel 3D explorer, readable content and on-brand wave. */
.df-notfound-card{width:100vw;max-width:none;margin-left:calc(50% - 50vw);min-height:390px;padding:52px max(26px,calc((100vw - 1180px)/2));grid-template-columns:minmax(0,1fr) minmax(320px,.95fr);background:radial-gradient(ellipse at 82% 34%,rgba(255,199,157,.53),transparent 40%),linear-gradient(115deg,#fff9f1 0%,#f4e9ff 56%,#ffc9ad 100%);color:#2c2352;border-radius:0;box-shadow:none}
.df-notfound-card::after{content:none}
.df-notfound-card .df-notfound-content{gap:13px}
.df-notfound-breadcrumb{display:flex;align-items:center;gap:10px;color:#736c84;font-size:13px;font-weight:700;margin-bottom:6px}
.df-notfound-breadcrumb a{color:inherit;text-decoration:none}
.df-notfound-breadcrumb a:hover{text-decoration:underline}
.df-notfound-card .df-notfound-kicker{color:#e36516;font-size:12px}
.df-notfound-card h1{color:#2c2352;font-size:clamp(35px,3.9vw,58px);line-height:1.04;max-width:12ch}
.df-notfound-card p{color:#564c6e;font-size:15px;line-height:1.56;max-width:50ch}
.df-notfound-card .df-notfound-links a{color:#553d6e;background:#fff;border-color:rgba(115,91,132,.25);font-size:13px}
.df-notfound-card .df-notfound-links a:first-child{color:#fff;background:linear-gradient(180deg,#ff8b2f,#f66716);border-color:#f66716}
.df-notfound-card .df-notfound-links a:hover{color:#b94d10;background:#fff7f0}
.df-notfound-card .df-notfound-links a:first-child:hover{color:#fff;background:#e75c0e}
.df-notfound-visual img{width:100%;max-width:660px;max-height:390px;object-fit:contain;mask-image:none;-webkit-mask-image:none}
@media(max-width:780px){.df-notfound-card{min-height:0;padding:30px 24px;grid-template-columns:1fr}.df-notfound-card h1{font-size:clamp(30px,6vw,43px)}.df-notfound-visual{height:210px}.df-notfound-visual img{max-height:100%;width:auto;max-width:100%}}
@media(max-width:420px){.df-notfound-card{padding:26px 20px;border-radius:0}.df-notfound-visual{height:150px}.df-notfound-visual img{max-height:100%}.df-notfound-card h1{font-size:32px}}

</style>
</head><body class="df-portal df-portal-notfound">
<?php df_portal_render_header_shared($page,$market,$marketplaces,'404',$categories); ?>
<main class="df-main df-notfound" id="main-content" tabindex="-1"><div class="df-shell"><section class="df-notfound-card" aria-labelledby="df-notfound-title">
<div class="df-notfound-content">
<nav class="df-notfound-breadcrumb" aria-label="Breadcrumb"><a href="/">Home</a><span aria-hidden="true">›</span><span aria-current="page">404</span></nav>
<span class="df-notfound-kicker"><?=df_portal_h($copy['tag'])?></span>

<h1 id="df-notfound-title"><?=df_portal_h($copy['heading'])?></h1>
<p><?=df_portal_h($copy['description'])?></p>
<nav class="df-notfound-links" aria-label="<?=df_portal_h($copy['tag'])?>"><a href="/"><?=df_portal_h($copy['home'])?></a><a href="/search/"><?=df_portal_h($copy['search'])?></a><a href="/compare/"><?=df_portal_h($copy['compare'])?></a></nav>
</div>
<div class="df-notfound-visual" aria-hidden="true"><img src="/assets/img/portal/hero-art/notfound-404.webp" width="796" height="650" loading="eager" decoding="async" alt=""></div>
</section></div></main>
<?php df_portal_render_footer_shared($market,$portalVersion); ?>
</body></html>
