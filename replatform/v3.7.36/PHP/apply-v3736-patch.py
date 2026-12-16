#!/usr/bin/env python3
"""Apply the v3.7.36 detail-page bridge to the exact v3.7.35 source ROOT."""
from pathlib import Path
import shutil,sys
repo=Path(__file__).resolve().parents[3]
root=Path(sys.argv[1]).resolve()
def replace_once(path,old,new):
 p=root/path;s=p.read_text(encoding='utf-8')
 if s.count(old)!=1:raise SystemExit(f'Expected exactly one match in {path}, got {s.count(old)}')
 p.write_text(s.replace(old,new,1),encoding='utf-8')
# Add bridge include.
replace_once(Path('app/templates/portal-catalog.php'),
"require_once __DIR__ . '/portal-next-collection-index.php';\n",
"require_once __DIR__ . '/portal-next-collection-index.php';\nrequire_once __DIR__ . '/portal-next-collection-detail.php';\n")
# Keep the dynamic filter note identical in PHP fallback and the static route capture.
helper="""function df_portal_render_collection_alternatives(string $slug,string $legal,array $excludeAsins=[]): void {
    $items=df_portal_catalog_collection_alternative_items($slug,$excludeAsins);
    df_portal_render_alternatives($items,'IT',$legal,'Altri prodotti pertinenti: non tutti sono in promozione o rispettano i criteri della collezione.','Al momento non ci sono altri prodotti verificati disponibili.');
}
"""
helper_new=helper+"""
/** Keep the collection detail filter note identical in PHP fallback and Next static model capture. */
function df_portal_collection_filter_description(array $plan): string {
    return empty($plan['supported'])
        ? 'Per questa selezione serve controllare le condizioni riportate su Amazon: la disponibilità di coupon e le indicazioni sul prezzo storico possono variare da articolo ad articolo.'
        : ((string)($plan['special'] ?? '') === 'lightning'
            ? 'Promozioni a tempo limitato quando disponibili: prima di acquistare controlla la scadenza dell’offerta, le quantità e il prezzo finale.'
            : ((string)($plan['special'] ?? '') === 'prime_access'
                ? 'Prodotti con condizioni di accesso Prime quando disponibili: controlla direttamente su Amazon le eventuali condizioni aggiuntive della promozione.'
                : (!empty($plan['strict_verified'])
                    ? 'La selezione privilegia articoli compatibili con la fascia di prezzo o con il ribasso indicato. Confronta sempre costo totale e caratteristiche.'
                    : 'Qui trovi una selezione di articoli pertinenti al tema, da confrontare per prezzo, caratteristiche e utilità reale.')));
}
"""
replace_once(Path('app/templates/portal-catalog.php'),helper,helper_new)
# Replace only the existing collection-detail static/dynamic renderer block.
p=Path('app/templates/portal-catalog.php');s=p.read_text(encoding='utf-8')
fn=s.index('function df_portal_render_catalog_italian')
branch=s.index("    } elseif ($view === 'collezioni') {",fn)
start=s.index("        $heroDescription = (string)($heroTips[0] ?? $collection['description']);",branch)
end=s.index("    } elseif ($view === 'offerte') {",start)
newblock="""        $heroDescription = (string)($heroTips[0] ?? $collection['description']);
        $plan = df_portal_collection_search_plan($slug);
        $selection=df_portal_catalog_collection_selection($slug,$market);
        $products=$selection['products']??[];
        $filterDescription=df_portal_collection_filter_description($plan);

        // The dynamic commercial body is deliberately PHP-owned. It is captured
        // only after the same selection/alternative functions have run as before.
        $relatedRender=static function()use($products,$url,$slug,$market,$legal,$selection):void{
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
        };
        $heroRender=static function()use($slug,$collection,$heroDescription,$breadcrumb):void{
            df_portal_render_horizontal_hero(['modifier' => 'df-catalog-hero--collection', 'type' => 'collection', 'slug' => $slug, 'kicker' => 'COLLEZIONI / ' . (string)$collection['group_label'], 'title' => (string)$collection['label'], 'description' => $heroDescription, 'id' => 'catalog-collection-title', 'breadcrumb_html' => $breadcrumb]);
        };
        $adviceRender=static function()use($collection,$slug):void{
            df_portal_render_advice('Come scegliere: ' . (string)$collection['label'], df_portal_catalog_guidance('collection', $slug, df_portal_collection_advice($slug), df_portal_lang()), 'collection',$slug);
        };
        $bottomRender=static function()use($products,$url,$market):void{
            echo '<div class="df-catalog-bottom-links"><a href="/collezioni/">Tutte le collezioni</a><a href="/offerte/?market='.rawurlencode($market).'">Top offerte</a>';
            // With products, preserve the existing affiliate destination as a quiet secondary link.
            if ($products && $url !== null) {
                echo '<a href="' . df_portal_h($url) . '" target="_blank" rel="sponsored noopener noreferrer">' . df_portal_h($market==='IT'?df_portal_catalog_text('Vedi altre offerte qui su Amazon.it'):df_portal_catalog_text('Esplora i prodotti').' · '.df_portal_market_domain($market)) . ' <span aria-hidden="true">↗</span></a>';
            }
            echo '</div>';
        };

        $next=df_portal_next_collection_detail_fragment($slug,$market,df_portal_lang(),dirname(__DIR__,2));
        if($next!==null){
            $relatedHtml=df_portal_next_collection_detail_capture($relatedRender);
            $bottomHtml=df_portal_next_collection_detail_capture($bottomRender);
            $composed=df_portal_next_collection_detail_compose($next,$relatedHtml,$bottomHtml);
            if($composed!==null){echo $composed;}else{
                // Reuse the already-rendered dynamic slots; never repeat commercial reads.
                $heroRender();
                echo '<section class="df-collection-related" aria-labelledby="df-collection-related-title"><h2 id="df-collection-related-title" class="df-visually-hidden">Prodotti della selezione DealFinder</h2><p class="df-collection-related-note">' . df_portal_h($filterDescription) . '</p>';
                echo $relatedHtml;$adviceRender();echo '</section>';echo $bottomHtml;
            }
        }else{
            // Original PHP rendering remains the automatic fallback.
            $heroRender();
            echo '<section class="df-collection-related" aria-labelledby="df-collection-related-title"><h2 id="df-collection-related-title" class="df-visually-hidden">Prodotti della selezione DealFinder</h2><p class="df-collection-related-note">' . df_portal_h($filterDescription) . '</p>';
            $relatedRender();$adviceRender();echo '</section>';$bottomRender();
        }
"""
s=s[:start]+newblock+s[end:];p.write_text(s,encoding='utf-8')
# Typography refinement requested after v3.7.34; only font-weight changes.
css=Path('assets/css/portal-hero-compact.css');c=css.read_text(encoding='utf-8')
rule="/* v3.7.36 — requested lighter catalog title and DealFinder wordmark weights; no geometry changes. */\nbody.df-portal .df-catalog-hero.df-catalog-hero--art h1{font-weight:500}\nbody.df-portal .df-header .df-brand>span,body.df-portal .df-footer .df-brand-footer>span{font-weight:600}\n"
if 'v3.7.36 — requested lighter catalog title' not in c:css.write_text(c.rstrip()+"\n\n"+rule,encoding='utf-8')
# Cache-busting revision is the first 12 chars of exact CSS SHA-256.
import hashlib
rev=hashlib.sha256(css.read_bytes()).hexdigest()[:12]
replace_once(Path('app/config/css-assets.php'),"'portal-hero-compact' => ['path' => '/assets/css/portal-hero-compact.css', 'revision' => 'd71a3a8597c2'],",f"'portal-hero-compact' => ['path' => '/assets/css/portal-hero-compact.css', 'revision' => '{rev}'],")
# Bump only the Portal release manifest.
replace_once(Path('app/config/release-manifest.php'),"'version'=>'3.7.35'","'version'=>'3.7.36'")
replace_once(Path('app/config/release-manifest.php'),"        'Next.js Static Export — Indice Categorie e Collezioni',","        'Next.js Static Export — Indice Categorie e Collezioni',\n        'Next.js Static Export — Dettaglio Collezioni',")
replace_once(Path('app/config/release-manifest.php'),"        'Refinement tipografico DealFinder'","        'Refinement tipografico DealFinder'")
# Copy bridge from this repository into the exact ROOT.
bridge=repo/'replatform/v3.7.36/PHP/portal-next-collection-detail.php'
if not bridge.is_file():raise SystemExit('Missing bridge source: '+str(bridge))
target=root/'app/templates/portal-next-collection-detail.php'
if target.exists():raise SystemExit('Bridge target unexpectedly already exists')
shutil.copy2(bridge,target)
print('PATCHER PASS; portal hero CSS SHA256='+hashlib.sha256(css.read_bytes()).hexdigest()+'; revision='+rev)
