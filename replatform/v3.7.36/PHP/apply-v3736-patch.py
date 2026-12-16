#!/usr/bin/env python3
"""Apply the v3.7.36 PHP integration to the exact sanitized v3.7.35 baseline."""
import hashlib,pathlib,sys
root=pathlib.Path(sys.argv[1]);bridge=pathlib.Path(sys.argv[2])
def digest(p):return hashlib.sha256(p.read_bytes()).hexdigest()
catalog=root/'app/templates/portal-catalog.php'
manifest=root/'app/config/release-manifest.php'
if digest(catalog)!='127c2acfd0b94ab3c641d59847e54e0b5b0a30b67d6929df123dce1a7c4cddc4':raise SystemExit('portal-catalog.php is not the expected v3.7.35 baseline')
if digest(manifest)!='9de0d9a812d3f1fa1fa20428050178f7a99d5612ac205ed8c3f00d91f2a1e562':raise SystemExit('release-manifest.php is not the expected v3.7.35 baseline')
s=catalog.read_text()
anchor="require_once __DIR__ . '/portal-next-collection-index.php';"
if s.count(anchor)!=1:raise SystemExit('collection index include anchor mismatch')
s=s.replace(anchor,anchor+"\nrequire_once __DIR__ . '/portal-next-collection-detail.php';",1)
old="""function df_portal_render_collection_alternatives(string $slug,string $legal,array $excludeAsins=[]): void {
    $items=df_portal_catalog_collection_alternative_items($slug,$excludeAsins);
    df_portal_render_alternatives($items,'IT',$legal,'Altri prodotti pertinenti: non tutti sono in promozione o rispettano i criteri della collezione.','Al momento non ci sono altri prodotti verificati disponibili.');
}
"""
new="""function df_portal_render_collection_alternatives(string $slug,string $legal,array $excludeAsins=[]): void {
    $items=df_portal_catalog_collection_alternative_items($slug,$excludeAsins);
    df_portal_render_alternatives($items,'IT',$legal,'Altri prodotti pertinenti: non tutti sono in promozione o rispettano i criteri della collezione.','Al momento non ci sono altri prodotti verificati disponibili.');
}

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
if s.count(old)!=1:raise SystemExit('filter helper anchor mismatch')
s=s.replace(old,new,1)
start_anchor="    } elseif ($view === 'collezioni') {\n        $collection = df_portal_collection_by_slug($slug);"
start=s.find(start_anchor,s.find('function df_portal_render_catalog_italian'))
if start<0:raise SystemExit('collection detail branch start not found')
end=s.find("    } elseif ($view === 'offerte') {",start)
if end<0:raise SystemExit('collection detail branch end not found')
new_branch="""    } elseif ($view === 'collezioni') {
        $collection = df_portal_collection_by_slug($slug);
        if ($collection === null) return;
        $url = df_portal_collection_affiliate_url($collection,$market);
        $heroTips = df_portal_catalog_guidance('collection', $slug, df_portal_collection_advice($slug), df_portal_lang());
        $heroDescription = (string)($heroTips[0] ?? $collection['description']);
        $plan = df_portal_collection_search_plan($slug);
        $selection=df_portal_catalog_collection_selection($slug,$market);
        $products=$selection['products']??[];
        $filterDescription=df_portal_collection_filter_description($plan);

        // The dynamic commercial body is deliberately PHP-owned.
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
                // Reuse captured dynamic slots; never repeat commercial reads.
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
s=s[:start]+new_branch+s[end:]
catalog.write_text(s)
bridge_target=root/'app/templates/portal-next-collection-detail.php'
if bridge_target.exists():raise SystemExit('bridge already exists in baseline')
bridge_target.write_bytes(bridge.read_bytes())
m=manifest.read_text()
if m.count("'version'=>'3.7.35'")!=1:raise SystemExit('manifest version anchor mismatch')
m=m.replace("'version'=>'3.7.35'","'version'=>'3.7.36'",1)
component="'Next.js Static Export — Indice Categorie e Collezioni',"
if m.count(component)!=1:raise SystemExit('manifest component anchor mismatch')
m=m.replace(component,component+"\n        'Next.js Static Export — Dettaglio Collezioni',",1)
manifest.write_text(m)

# Requested typography refinement only: lower title/brand font weights, no geometry changes.
css=root/'assets/css/portal-hero-compact.css'
css_text=css.read_text()
marker='/* v3.7.36 — requested lighter catalog title and DealFinder wordmark weights; no geometry changes. */'
if marker in css_text:raise SystemExit('v3.7.36 typography patch already applied')
css_text += '\\n\\n'+marker+'\\n'
css_text += 'body.df-portal .df-catalog-hero.df-catalog-hero--art h1{font-weight:500}\\n'
css_text += 'body.df-portal .df-header .df-brand>span,body.df-portal .df-footer .df-brand-footer>span{font-weight:600}\\n'
css.write_text(css_text)
css_assets=root/'app/config/css-assets.php'
asset_text=css_assets.read_text()
old_revision="'portal-hero-compact' => ['path' => '/assets/css/portal-hero-compact.css', 'revision' => 'd71a3a8597c2'],"
new_revision="'portal-hero-compact' => ['path' => '/assets/css/portal-hero-compact.css', 'revision' => '"+hashlib.sha256(css.read_bytes()).hexdigest()[:12]+"'],"
if asset_text.count(old_revision)!=1:raise SystemExit('CSS asset revision anchor mismatch')
css_assets.write_text(asset_text.replace(old_revision,new_revision,1))
print('PASS: exact v3.7.35 baseline patched to v3.7.36; CSS changes are font-weight only; no SQL or routing files changed')
