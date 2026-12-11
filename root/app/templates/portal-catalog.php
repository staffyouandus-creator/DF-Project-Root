<?php
declare(strict_types=1);
require_once __DIR__ . '/../services/PortalCatalogBoundary.php';
require_once __DIR__ . '/../data/portal-shopping-guide.php';
require_once __DIR__ . '/../i18n/portal-catalog-guidance.php';
require_once __DIR__ . '/hero-visuals.php';
require_once __DIR__ . '/portal-components.php';

function df_portal_category_by_slug(array $page, string $slug): ?array {
    foreach ((array)($page['categories'] ?? []) as $item) {
        if (is_array($item) && (string)($item['slug'] ?? '') === $slug) return $item;
    }
    return null;
}

/** Static React/Next category-grid fragment, built in CI from the same view model.
 * No Node runtime, client fetch, new routing or public script is required. Any
 * different input or missing/corrupt build falls back to the original PHP renderer.
 */
function df_portal_catalog_category_compiled(array $cards): ?string {
    $path=__DIR__.'/category-grid-v1.json';
    if(!is_file($path))return null;
    $raw=@file_get_contents($path,false,null,0,262145);
    if(!is_string($raw)||strlen($raw)>262144||!hash_equals('d11ca697d7655ad9ac504cc279803393bb96aa3278b3753710f9e9b438d040ef',hash('sha256',$raw)))return null;
    try {
        $bundle=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
        if(!is_array($bundle)||($bundle['schema']??null)!==1||($bundle['renderer']??null)!=='next-static-category-grid-v1')return null;
        $key=hash('sha256',json_encode($cards,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
        $fragment=$bundle['fragments'][$key]??null;
        if(!is_array($fragment)||!is_string($fragment['html']??null)||!is_string($fragment['sha256']??null)||!hash_equals($fragment['sha256'],hash('sha256',$fragment['html'])))return null;
        return $fragment['html'];
    } catch (Throwable $e) { return null; }
}
function df_portal_catalog_category_cards(array $page, string $market): void {
    $cards=[];
    foreach ((array)($page['categories'] ?? []) as $category) {
        $slug = (string)($category['slug'] ?? '');
        if ($slug === '') continue;
        $cards[]=['href'=>'/categorie/'.rawurlencode($slug).'/?market='.rawurlencode($market),'ariaLabel'=>df_portal_catalog_text('Esplora le categorie').' '.df_portal_catalog_text((string)$category['label']),'image'=>(string)($category['image']??''),'label'=>(string)($category['label']??'')];
    }
    $compiled=df_portal_catalog_category_compiled($cards);
    if($compiled!==null){echo $compiled;return;}
    echo '<div class="df-category-grid df-catalog-category-grid">';
    foreach($cards as $card)echo df_portal_category_card($card['href'],$card['image'],$card['label'],$card['ariaLabel']);
    echo '</div>';
}

/** Static Next/React collection-index fragment. This is a build artifact, not a settings cache. */
function df_portal_catalog_collection_compiled(array $groups): ?string {
    $path=__DIR__.'/collection-index-v1.json';
    if(!is_file($path))return null;
    $raw=@file_get_contents($path,false,null,0,262145);
    if(!is_string($raw)||strlen($raw)>262144||!hash_equals('4eb07df39e1cc2491f038458e85fa0e046009855eec7ab7e72122a88d7790917',hash('sha256',$raw)))return null;
    try {
        $bundle=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
        if(!is_array($bundle)||($bundle['schema']??null)!==1||($bundle['renderer']??null)!=='next-static-collection-index-v1')return null;
        $key=hash('sha256',json_encode($groups,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
        $fragment=$bundle['fragments'][$key]??null;
        if(!is_array($fragment)||!is_string($fragment['html']??null)||!is_string($fragment['sha256']??null)||!hash_equals($fragment['sha256'],hash('sha256',$fragment['html'])))return null;
        return $fragment['html'];
    } catch (Throwable $e) { return null; }
}
function df_portal_catalog_collection_model(string $market): array {
    $groups=[];
    foreach(df_portal_collection_groups() as $group){
        $links=[];
        foreach($group['links'] as $link){
            $links[]=['href'=>'/collezioni/'.rawurlencode((string)$link['slug']).'/','image'=>df_portal_collection_image((string)$link['slug']),'label'=>$link['label'],'description'=>$link['description']];
        }
        $groups[]=['label'=>$group['label'],'intro'=>$market!=='IT'&&$group['slug']==='promozioni'?df_portal_t('megaCollectionsDesc'):$group['intro'],'links'=>$links];
    }
    return $groups;
}

/** Decorative, real editorial artwork, using the existing per-theme WebP assets. */
function df_portal_catalog_empty_art(string $type,string $slug): void {
    $src=df_portal_hero_visual_src($type,$slug);
    if ($src==='') return;
    $meta=df_hero_asset_metadata($src);
    $url=$src.($meta!==null?'?v='.rawurlencode($meta['revision']):'');
    $dimensions=$meta!==null?' width="'.(int)$meta['width'].'" height="'.(int)$meta['height'].'"':'';
    echo '<img class="df-catalog-empty-art" src="'.df_portal_h($url).'"'.$dimensions.' alt="" loading="lazy" decoding="async">';
}

/** Server-rendered buyer guidance with page-specific practical information. */
function df_portal_render_advice(string $heading, array $advice, string $kind='', string $slug=''): void {
    $guide = df_portal_rich_shopping_guide($kind,$slug,df_portal_lang());
    if ($guide !== null) {
        echo '<section class="df-shopping-guide df-shopping-guide--editorial" aria-labelledby="df-shopping-guide-title"><h2 id="df-shopping-guide-title">'.df_portal_h($guide[0]).'</h2><p class="df-shopping-guide-intro">'.df_portal_h($guide[1]).'</p><div class="df-shopping-guide-columns">';
        foreach (['Come scegliere il prodotto','Marchi e riferimenti da confrontare','Come valutare la convenienza'] as $i=>$title) {
            echo '<div class="df-shopping-guide-topic"><h3>'.df_portal_h($title).'</h3><p>'.df_portal_h($guide[$i+2]).'</p></div>';
        }
        echo '</div><p class="df-shopping-guide-disclaimer">Guida editoriale generale: gli esempi di marchi non indicano prodotti disponibili, testati o consigliati in esclusiva. Controlla le informazioni del produttore e le condizioni del venditore.</p></section>';
        return;
    }
    echo '<section class="df-shopping-guide" aria-label="Consigli per scegliere">';
    echo '<h2>' . df_portal_h($heading) . '</h2><ul>';
    foreach ($advice as $tip) echo '<li>' . df_portal_h((string)$tip) . '</li>';
    echo '</ul><p>Prima di acquistare, consulta la scheda del prodotto per verificare prezzo aggiornato, varianti, disponibilità e condizioni del venditore.</p></section>';
}

/** One heading, icon, typography and product grid across product catalog pages. */
function df_portal_render_alternatives(array $items,string $market,string $legal,string $note,string $emptyNote): void {
    echo '<section class="df-collection-alternatives" aria-labelledby="df-collection-alternatives-title"><h2 id="df-collection-alternatives-title" class="df-collection-alternatives-title is-gentle"><span class="df-collection-alternatives-icon" aria-hidden="true">'.df_portal_icon('sparkles').'</span><span>'.df_portal_h(df_portal_catalog_text('Altre occasioni da non perdere')).'</span></h2>';
    if ($items) {
        echo '<p class="df-collection-related-note">'.df_portal_h(df_portal_catalog_text($note)).'</p><div class="df-catalog-products">';
        foreach($items as $i=>$product){$product['rank']=$i+1;df_portal_render_product_card($product,$market);}
        echo '</div><p class="df-product-legal">'.df_portal_h($legal).'</p>';
    } else {
        // This section is a product grid, not a redirect to the Search tool.
        echo '<p class="df-collection-related-note">'.df_portal_h(df_portal_catalog_text($emptyNote)).'</p>';
    }
    echo '</section>';
}
function df_portal_render_collection_alternatives(string $slug,string $legal,array $excludeAsins=[]): void {
    $items=df_portal_catalog_collection_alternative_items($slug,$excludeAsins);
    df_portal_render_alternatives($items,'IT',$legal,'Altri prodotti pertinenti: non tutti sono in promozione o rispettano i criteri della collezione.','Al momento non ci sono altri prodotti verificati disponibili.');
}

function df_portal_render_catalog(array $page, string $view, string $slug, string $market, array $cachedProducts): void {
    $locale=df_portal_lang();
    if($locale==='it') { df_portal_render_catalog_italian($page,$view,$slug,$market,$cachedProducts); return; }
    ob_start();
    try { df_portal_render_catalog_italian($page,$view,$slug,$market,$cachedProducts); }
    finally { $html=(string)ob_get_clean(); }
    echo df_portal_catalog_localize_markup($html,$locale);
}
function df_portal_render_catalog_italian(array $page, string $view, string $slug, string $market, array $cachedProducts): void {
    $topUrl = '/offerte/?market=' . rawurlencode($market);
    $catUrl = '/categorie/?market=' . rawurlencode($market);
    $legal = 'Prezzi e disponibilità possono cambiare: verifica i dettagli prima di acquistare. Inoltre, come affiliato Amazon DealFinder può ricevere commissioni sugli acquisti idonei.';
    $crumbLabel = $view === 'natale' ? 'Natale' : ($view === 'offerte' ? 'Offerte' : ($view === 'collezioni' ? 'Collezioni' : 'Categorie'));
    $detailLabel = '';
    if ($slug !== '' && $view === 'collezioni') $detailLabel = (string)(df_portal_collection_by_slug($slug)['label'] ?? '');
    if ($slug !== '' && $view === 'categorie') $detailLabel = (string)(df_portal_category_by_slug($page, $slug)['label'] ?? '');
    $breadcrumb = '<nav class="df-catalog-breadcrumb" aria-label="Breadcrumb"><a href="/">Home</a><span aria-hidden="true">›</span>';
    if ($detailLabel !== '') {
        $breadcrumb .= '<a href="' . df_portal_h($view === 'collezioni' ? '/collezioni/' : $catUrl) . '">' . df_portal_h($crumbLabel) . '</a><span aria-hidden="true">›</span><span aria-current="page">' . df_portal_h($detailLabel) . '</span>';
    } else $breadcrumb .= '<span aria-current="page">' . df_portal_h($crumbLabel) . '</span>';
    $breadcrumb .= '</nav>';
    if ($view === 'natale') {
        $collection=df_portal_collection_by_slug('natale');
        $url=df_portal_collection_affiliate_url($collection,$market);
        $art=df_portal_hero_visual_src('collection','natale');
        df_portal_render_horizontal_hero(['modifier'=>'df-catalog-hero--collection df-catalog-hero--natale','type'=>'collection','slug'=>'natale','title'=>'Natale','description'=>'Idee regalo, decorazioni e acquisti per le feste.','image'=>$art,'id'=>'catalog-title','breadcrumb_html'=>$breadcrumb]);
        // The pending primary keyword attempt retains priority; otherwise the
        // normal preflight gives a missed alternative its turn on sparse visits.
        $selection=df_portal_catalog_natale_selection($market);
        $products=$selection['products'];$alternatives=$selection['alternatives'];
        echo '<section class="df-collection-related" aria-label="'.df_portal_h(df_portal_catalog_text('Natale')).'">';
        if ($products) {
            $keyword=($products[0]['_df_natale_origin']??'')==='keyword';
            echo '<p class="df-collection-related-note">'.df_portal_h($market!=='IT'?df_portal_christmas_keyword($market).' · '.df_portal_market_domain($market):df_portal_catalog_text($keyword?'Risultati della ricerca “Natale” su Amazon.it: non necessariamente appartenenti alla raccolta ufficiale.':'Selezione dal nodo Amazon.it indicato, nei limiti dei risultati restituiti dalle API.')).'</p>';
            echo '<div class="df-catalog-toolbar"><span>'.count($products).' '.df_portal_h(df_portal_catalog_text('prodotti disponibili')).'</span><span>Ordine per ribasso</span></div><div class="df-catalog-products">';
            foreach($products as $i=>$product){$product['rank']=$i+1;df_portal_render_product_card($product,$market);}
            echo '</div><p class="df-product-legal">'.df_portal_h($legal).'</p>';
        } else {
            echo '<div class="df-catalog-empty df-collection-empty df-catalog-empty--illustrated">';df_portal_catalog_empty_art('collection','natale');
            echo '<div class="df-catalog-empty-copy"><p>'.df_portal_h(df_portal_catalog_text('Al momento non sono disponibili prodotti verificati di questa raccolta.')).'</p>';
            if($url!==null) echo '<a class="df-collection-amazon-cta" href="'.df_portal_h($url).'" target="_blank" rel="sponsored noopener noreferrer">'.df_portal_h($market==='IT'?df_portal_catalog_text('Esplora la raccolta Natale su Amazon.it'):df_portal_catalog_text('Esplora i prodotti').' · '.df_portal_market_domain($market)).' <span aria-hidden="true">↗</span></a>';
            else echo '<span class="df-collection-outbound-disabled">'.df_portal_h(df_portal_catalog_text('Collegamento Amazon temporaneamente non disponibile')).'</span>';
            echo '</div></div>';
        }
        df_portal_render_alternatives($alternatives,$market,$legal,$market==='IT'?'Risultati della ricerca “Natale” su Amazon.it: non necessariamente appartenenti alla raccolta ufficiale.':df_portal_christmas_keyword($market).' · '.df_portal_market_domain($market),'Al momento non ci sono altri prodotti verificati disponibili.');
        df_portal_render_advice('Come scegliere: Natale',df_portal_catalog_guidance('collection','natale',df_portal_collection_advice('natale'),df_portal_lang()),'collection','natale');
        echo '</section><div class="df-catalog-bottom-links"><a href="/collezioni/">Tutte le collezioni</a><a href="/offerte/?market='.rawurlencode($market).'">Top offerte</a>';
        if ($products && $url!==null) echo '<a href="'.df_portal_h($url).'" target="_blank" rel="sponsored noopener noreferrer">'.df_portal_h($market==='IT'?df_portal_catalog_text('Esplora la raccolta Natale su Amazon.it'):df_portal_catalog_text('Esplora i prodotti').' · '.df_portal_market_domain($market)).' <span aria-hidden="true">↗</span></a>';
        echo '</div>';
    } elseif ($view === 'collezioni' && $slug === '') {
        df_portal_render_horizontal_hero(['modifier' => 'df-catalog-hero--collection', 'type' => 'collection', 'slug' => 'collections-index', 'kicker' => $market==='IT'?'SELEZIONI TEMATICHE / AMAZON.IT':df_portal_catalog_text('SELEZIONE DEALFINDER').' / '.strtoupper(df_portal_market_domain($market)), 'title' => df_portal_t('megaCollectionsTitle'), 'description' => 'Esplora le selezioni per prezzo, ribasso e tipologia: dalle occasioni a tempo alle raccolte dedicate a casa, tecnologia, moda e altri interessi. Scegli prima il criterio che conta per te e poi confronta i prodotti disponibili.', 'id' => 'catalog-title', 'breadcrumb_html' => $breadcrumb]);
        $compiled=df_portal_catalog_collection_compiled(df_portal_catalog_collection_model($market));
        if($compiled!==null){echo $compiled;}else{
            echo '<div class="df-collection-index">';
            foreach (df_portal_collection_groups() as $group) {
                echo '<section class="df-collection-index-group"><header class="section-header df-portal-section-header df-catalog-group-heading motion-item is-visible"><span class="section-kicker">COLLEZIONI</span><h2>' . df_portal_h($group['label']) . '</h2><span class="colored-line" aria-hidden="true"></span><p class="section-description">' . df_portal_h($market!=='IT'&&$group['slug']==='promozioni'?df_portal_t('megaCollectionsDesc'):$group['intro']) . '</p></header><div class="df-collection-index-links">';
                foreach ($group['links'] as $link) {
                    $url = '/collezioni/' . rawurlencode((string)$link['slug']) . '/';
                    $image = df_portal_collection_image((string)$link['slug']);
                    echo '<a class="df-collection-photo-card" href="' . df_portal_h($url) . '"><img class="df-collection-thumb" src="' . df_portal_h($image) . '" alt="" loading="lazy" decoding="async"><span class="df-collection-photo-copy"><strong>' . df_portal_h((string)$link['label']) . '</strong><small>' . df_portal_h((string)$link['description']) . '</small></span></a>';
                }
                echo '</div></section>';
            }
            echo '</div>';
        }
        df_portal_render_advice('Come orientarti tra le collezioni', [
            'Scegli una fascia di prezzo se hai un budget preciso; considera anche eventuali costi di spedizione.',
            'Per gli sconti elevati confronta prodotti dalle specifiche simili. Coupon e promozioni a tempo vanno controllati direttamente nella pagina Amazon.'
        ], 'index','collections-index');
        echo '<p class="df-collection-note">Le selezioni cambiano nel tempo. Prezzi e disponibilità sono da confermare sul negozio prima dell’acquisto; una raccolta DealFinder può differire dalle promozioni mostrate direttamente da Amazon.</p>';
        echo '<div class="df-catalog-bottom-links"><a href="' . df_portal_h($catUrl) . '">Tutte le categorie</a><a href="/offerte/?market='.rawurlencode($market).'">Top offerte</a></div>';
    } elseif ($view === 'collezioni') {
        $collection = df_portal_collection_by_slug($slug);
        if ($collection === null) return;
        $url = df_portal_collection_affiliate_url($collection,$market);
        $heroTips = df_portal_catalog_guidance('collection', $slug, df_portal_collection_advice($slug), df_portal_lang());
        $heroDescription = (string)($heroTips[0] ?? $collection['description']);
        df_portal_render_horizontal_hero(['modifier' => 'df-catalog-hero--collection', 'type' => 'collection', 'slug' => $slug, 'kicker' => 'COLLEZIONI / ' . (string)$collection['group_label'], 'title' => (string)$collection['label'], 'description' => $heroDescription, 'id' => 'catalog-collection-title', 'breadcrumb_html' => $breadcrumb]);
        $plan = df_portal_collection_search_plan($slug);
        $selection=df_portal_catalog_collection_selection($slug,$market);
        $products=$selection['products']??[];
        $filterDescription = empty($plan['supported'])
            ? 'Per questa selezione serve controllare le condizioni riportate su Amazon: la disponibilità di coupon e le indicazioni sul prezzo storico possono variare da articolo ad articolo.'
            : ((string)($plan['special'] ?? '') === 'lightning'
                ? 'Promozioni a tempo limitato quando disponibili: prima di acquistare controlla la scadenza dell’offerta, le quantità e il prezzo finale.'
                : ((string)($plan['special'] ?? '') === 'prime_access'
                    ? 'Prodotti con condizioni di accesso Prime quando disponibili: controlla direttamente su Amazon le eventuali condizioni aggiuntive della promozione.'
                    : (!empty($plan['strict_verified'])
                        ? 'La selezione privilegia articoli compatibili con la fascia di prezzo o con il ribasso indicato. Confronta sempre costo totale e caratteristiche.'
                        : 'Qui trovi una selezione di articoli pertinenti al tema, da confrontare per prezzo, caratteristiche e utilità reale.')));
        echo '<section class="df-collection-related" aria-labelledby="df-collection-related-title"><h2 id="df-collection-related-title" class="df-visually-hidden">Prodotti della selezione DealFinder</h2><p class="df-collection-related-note">' . df_portal_h($filterDescription) . '</p>';
        if ($products) {
            echo '<div class="df-catalog-toolbar"><span>' . count($products) . ' prodotti disponibili</span><span>Ordine per ribasso</span></div><div class="df-catalog-products">';
            foreach ($products as $i => $product) { $product['rank'] = $i+1; df_portal_render_product_card($product, $market); }
            echo '</div><p class="df-product-legal">' . df_portal_h($legal) . '</p>';
        } else {
            echo '<div class="df-catalog-empty df-collection-empty df-catalog-empty--illustrated">';
            df_portal_catalog_empty_art('collection',$slug);
            echo '<div class="df-catalog-empty-copy"><p>' . ($url !== null
                ? ($market==='IT'?df_portal_catalog_text('In questo momento non ci sono articoli da mostrare per questa selezione. Puoi consultare i criteri di scelta qui sotto oppure esplorare la raccolta su Amazon.it.'):df_portal_h(df_portal_catalog_text('Al momento non sono disponibili prodotti verificati di questa raccolta.')))
                : 'In questo momento non ci sono articoli da mostrare per questa selezione. Puoi consultare i criteri di scelta qui sotto.') . '</p>';
            if ($url !== null) {
                echo '<a class="df-collection-amazon-cta" href="' . df_portal_h($url) . '" target="_blank" rel="sponsored noopener noreferrer">' . df_portal_h($market==='IT'?df_portal_catalog_text('Vedi altre offerte qui su Amazon.it'):df_portal_catalog_text('Esplora i prodotti').' · '.df_portal_market_domain($market)) . ' <span aria-hidden="true">↗</span></a>';
            } else {
                echo '<span class="df-collection-outbound-disabled">Collegamento Amazon temporaneamente non disponibile</span>';
            }
            echo '</div></div>';
        }
        if($market==='IT')df_portal_render_collection_alternatives($slug,$legal,array_column($products,'asin'));
        else df_portal_render_alternatives($selection['alternatives']??[],$market,$legal,'Altri prodotti pertinenti: non tutti sono in promozione o rispettano i criteri della collezione.','Al momento non ci sono altri prodotti verificati disponibili.');
        df_portal_render_advice('Come scegliere: ' . (string)$collection['label'], df_portal_catalog_guidance('collection', $slug, df_portal_collection_advice($slug), df_portal_lang()), 'collection',$slug);
        echo '</section><div class="df-catalog-bottom-links"><a href="/collezioni/">Tutte le collezioni</a><a href="/offerte/?market='.rawurlencode($market).'">Top offerte</a>';
        // With products, preserve the existing affiliate destination as a quiet secondary link.
        if ($products && $url !== null) {
            echo '<a href="' . df_portal_h($url) . '" target="_blank" rel="sponsored noopener noreferrer">' . df_portal_h($market==='IT'?df_portal_catalog_text('Vedi altre offerte qui su Amazon.it'):df_portal_catalog_text('Esplora i prodotti').' · '.df_portal_market_domain($market)) . ' <span aria-hidden="true">↗</span></a>';
        }
        echo '</div>';
    } elseif ($view === 'offerte') {
        df_portal_render_horizontal_hero(['modifier' => 'df-catalog-hero--offers', 'type' => 'offers', 'slug' => 'offers-' . strtolower($market), 'kicker' => 'SELEZIONE DEALFINDER', 'title' => 'Le migliori offerte di oggi', 'description' => 'Scopri fino a 50 offerte selezionate su Amazon per il marketplace scelto, ordinate per ribasso percentuale. Le offerte cambiano nel tempo e la disponibilità può variare.', 'id' => 'catalog-title', 'breadcrumb_html' => $breadcrumb]);
        $products = array_slice($cachedProducts, 0, 50);
        if ($products) {
            echo '<div class="df-catalog-toolbar"><span>' . count($products) . ' offerte disponibili su Amazon.' . df_portal_h(substr(df_portal_market_domain($market),7)) . '</span><span>Ordinate per sconto verificato</span></div>';
            echo '<div class="df-catalog-products">';
            foreach ($products as $i=>$p) { $p['rank'] = $i+1; df_portal_render_product_card($p, $market); }
            echo '</div><p class="df-product-legal">' . df_portal_h($legal) . '</p>';
        } else {
            echo '<div class="df-catalog-empty df-catalog-empty--illustrated">'; df_portal_catalog_empty_art('offers','offers-'.strtolower($market));
            echo '<div class="df-catalog-empty-copy"><p>In questo momento non ci sono offerte verificate disponibili per Amazon.' . df_portal_h(substr(df_portal_market_domain($market),7)) . '. Puoi consultare le categorie o cercare prodotti sul marketplace selezionato.</p><a class="df-collection-amazon-cta" href="/search/?deal=daily&amp;market='.rawurlencode($market).'">Ricerca offerte Amazon</a></div></div>';
        }
        $alternatives=df_portal_catalog_offers_selection_alternatives($market,$products);
        df_portal_render_alternatives($alternatives,$market,$legal,'Altre offerte disponibili','Al momento non ci sono altre offerte verificate disponibili.');
        df_portal_render_advice('Come valutare un’offerta', ['Confronta il prezzo finale con prodotti dalle caratteristiche equivalenti: la percentuale di ribasso da sola non determina la convenienza.', 'Controlla varianti, valutazioni dei clienti e condizioni del venditore prima di decidere.'], 'index','offers');
        echo '<div class="df-catalog-bottom-links"><a href="' . df_portal_h($catUrl) . '">Esplora le categorie</a><a href="/search/?deal=daily&amp;market=' . rawurlencode($market) . '">Ricerca offerte Amazon</a></div>';
    } elseif ($slug === '') {
        df_portal_render_horizontal_hero(['modifier' => 'df-catalog-hero--category df-catalog-hero--soft', 'type' => 'category', 'slug' => 'categories-index', 'kicker' => 'ESPLORA', 'title' => df_portal_t('megaCategoriesTitle'), 'description' => 'Sfoglia i reparti merceologici e scegli quello più vicino alle tue esigenze. Nelle pagine di dettaglio trovi prodotti e consigli pratici per confrontare alternative.', 'id' => 'catalog-title', 'breadcrumb_html' => $breadcrumb]);
        df_portal_catalog_category_cards($page, $market);
        df_portal_render_advice('Come trovare il reparto giusto', [
            'Per dispositivi e accessori cerca prima il reparto tecnico più specifico: Informatica, Elettronica e Videogiochi non sono intercambiabili.',
            'Apri la categoria e confronta più articoli per caratteristiche, prezzo e compatibilità, anche quando non è presente uno sconto.'
        ], 'index','categories-index');
        echo '<div class="df-catalog-bottom-links"><a href="' . df_portal_h($topUrl) . '">Vedi le migliori offerte</a></div>';
    } else {
        $category = df_portal_category_by_slug($page, $slug);
        if ($category === null) return;
        $title = (string)($category['label'] ?? 'Categoria');
        $searchUrl = '/search/?market=' . rawurlencode($market) . '&q=' . rawurlencode((string)($category['keywords'] ?? $title));
        $heroTips = df_portal_catalog_guidance('category', $slug, df_portal_category_advice($slug), df_portal_lang());
        $heroDescription = (string)($heroTips[0] ?? 'Controlla caratteristiche e compatibilità prima di acquistare.');
        $heroModifier = 'df-catalog-hero--category';
        if (!in_array($slug, ['elettronica', 'informatica', 'gaming'], true)) $heroModifier .= ' df-catalog-hero--soft';
        df_portal_render_horizontal_hero(['modifier' => $heroModifier, 'type' => 'category', 'slug' => $slug, 'kicker' => 'CATEGORIE / ' . strtoupper($market), 'title' => $title, 'description' => $heroDescription, 'id' => 'catalog-title', 'breadcrumb_html' => $breadcrumb]);
        $products=df_portal_catalog_category_selection($market,$slug);
        if ($products) {
            echo '<div class="df-catalog-toolbar"><span>' . count($products) . ' prodotti disponibili</span><span>Occasioni in evidenza</span></div><div class="df-catalog-products">';
            foreach ($products as $i=>$p) { $p['rank'] = $i+1; df_portal_render_product_card($p, $market); }
            echo '</div><p class="df-product-legal">' . df_portal_h($legal) . '</p>';
        } else {
            echo '<div class="df-catalog-empty df-catalog-empty--illustrated">'; df_portal_catalog_empty_art('category',$slug);
            echo '<div class="df-catalog-empty-copy"><p>Al momento non ci sono prodotti da mostrare in questo reparto. Consulta i consigli qui sotto o prova una ricerca più specifica usando il pulsante dedicato.</p><a class="df-collection-amazon-cta" href="'.df_portal_h($searchUrl).'">Cerca altri prodotti della categoria</a></div></div>';
        }
        $alternatives=df_portal_catalog_category_selection_alternatives($market,$slug,$products);
        df_portal_render_alternatives($alternatives,$market,$legal,'Altri prodotti pertinenti: non tutti sono in promozione.','Al momento non ci sono altri prodotti verificati disponibili.');
        df_portal_render_advice('Cosa valutare in ' . $title, df_portal_catalog_guidance('category', $slug, df_portal_category_advice($slug), df_portal_lang()), 'category',$slug);
        echo '<div class="df-catalog-bottom-links"><a href="' . df_portal_h($searchUrl) . '">Cerca altri prodotti della categoria</a><a href="' . df_portal_h($catUrl) . '">Tutte le categorie</a><a href="' . df_portal_h($topUrl) . '">Top offerte</a></div>';
    }
}
