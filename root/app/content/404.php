<?php
declare(strict_types=1);
/* Shared responsive not-found page for Apache ErrorDocument and front-controller fallbacks. */
$request=(string)($_SERVER['REQUEST_URI'] ?? '/');
$lang = preg_match('~^/lang/(it|en|de|es|fr)(?:/|$)~', $request, $m) ? $m[1] : 'it';
$copy = [
    'it'=>['title'=>'Pagina non trovata','label'=>'PERCORSO NON TROVATO','headline'=>'Questa pagina si è persa.','body'=>'Il link potrebbe essere stato aggiornato oppure la pagina non è più disponibile. Riparti dagli strumenti DealFinder e torna verso offerte, categorie e confronti utili.','home'=>'Torna alla home','catalog'=>'Esplora le estensioni','compare'=>'Confronta prezzi','tip'=>'Oppure prova una scorciatoia utile'],
    'en'=>['title'=>'Page not found','label'=>'PAGE NOT FOUND','headline'=>'This page got lost.','body'=>'The link may have changed or the page is no longer available. Use DealFinder tools to get back to useful offers, categories and comparisons.','home'=>'Back to homepage','catalog'=>'Browse extensions','compare'=>'Compare prices','tip'=>'Or try a helpful shortcut'],
    'de'=>['title'=>'Seite nicht gefunden','label'=>'SEITE NICHT GEFUNDEN','headline'=>'Diese Seite hat sich verlaufen.','body'=>'Der Link wurde vielleicht geändert oder die Seite ist nicht mehr verfügbar. Starte mit DealFinder neu und kehre zu Angeboten, Kategorien und Vergleichen zurück.','home'=>'Zur Startseite','catalog'=>'Erweiterungen entdecken','compare'=>'Preise vergleichen','tip'=>'Oder probiere eine nützliche Abkürzung'],
    'es'=>['title'=>'Página no encontrada','label'=>'PÁGINA NO ENCONTRADA','headline'=>'Esta página se ha perdido.','body'=>'Es posible que el enlace haya cambiado o que la página ya no esté disponible. Vuelve a las ofertas, categorías y comparaciones útiles con DealFinder.','home'=>'Volver al inicio','catalog'=>'Ver extensiones','compare'=>'Comparar precios','tip'=>'O prueba un acceso directo útil'],
    'fr'=>['title'=>'Page introuvable','label'=>'PAGE INTROUVABLE','headline'=>'Cette page s’est perdue.','body'=>'Le lien a peut-être changé ou la page n’est plus disponible. Reprenez votre navigation avec DealFinder vers les offres, catégories et comparatifs utiles.','home'=>'Retour à l’accueil','catalog'=>'Découvrir les extensions','compare'=>'Comparer les prix','tip'=>'Ou essayez un raccourci utile'],
][$lang];
$h=static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$home=df_page_path($lang,'home');
$main='<main class="notfound-main"><div class="shell"><section class="notfound-panel" aria-labelledby="notfound-title"><div class="notfound-content">'
    .'<span class="eyebrow">'.$h($copy['label']).'</span><div class="notfound-code" aria-hidden="true"><span>404</span></div>'
    .'<h1 id="notfound-title">'.$h($copy['headline']).'</h1><p>'.$h($copy['body']).'</p>'
    .'<div class="notfound-actions"><a class="btn btn-primary" href="'.$h($home).'"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m3 11 9-8 9 8M5 10v10h14V10M9 20v-7h6v7"/></svg>'.$h($copy['home']).'</a><a class="btn btn-secondary" href="'.$h($home).'#catalog">'.$h($copy['catalog']).' →</a></div>'
    .'<div class="notfound-shortcut"><span>'.$h($copy['tip']).'</span><a href="/compare/">'.$h($copy['compare']).'<span aria-hidden="true">↗</span></a></div>'
    .'</div><div class="notfound-art" aria-hidden="true"><div class="notfound-visual-stack"><div class="notfound-digits"><span class="digit-card">4</span><span class="digit-card digit-core"><span class="digit-core-bag"></span></span><span class="digit-card">4</span></div><div class="notfound-floating-tags"><span>%</span><span>Deal</span><span>Shop</span></div><div class="notfound-mini-links"><span>Home</span><span>Offerte</span><span>Guide</span></div></div></div>'
    .'</section></div></main>';
return ['type'=>'404','lang'=>$lang,'title'=>$copy['title'].' | DealFinder','description'=>$copy['body'],'robots'=>'noindex,follow','canonical'=>'','alternates'=>[],'og'=>['type'=>'website','title'=>$copy['title'].' | DealFinder','description'=>$copy['body'],'image'=>'https://dealfinder.altervista.org/assets/img/brand/og-extension-hub.png'],'twitter'=>['card'=>'summary_large_image','title'=>$copy['title'].' | DealFinder','description'=>$copy['body']],'jsonld'=>[],'body_attrs'=>['class'=>'page-notfound'],'main_html'=>$main,'iubenda'=>false,'swiper'=>false];
