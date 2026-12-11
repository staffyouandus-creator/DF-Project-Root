<?php
declare(strict_types=1);

require_once __DIR__.'/../bootstrap.php';
require_once __DIR__.'/portal-components.php';
require_once __DIR__.'/../services/PortalPresentationData.php';
require_once __DIR__.'/PortalProductRuntime.php';

/** Render the pre-resolved offer extras. */
function df_portal_offer_extra_render(array $data): array {
    $extras=[];
    foreach($data as $key=>$item) {
        if($key==='countdown') $extras[$key]='<small class="df-product-countdown" data-df-card-option="countdown" data-df-deal-end="'.$item['end'].'" data-df-deal-fresh-until="'.$item['fresh_until'].'" hidden>'.df_portal_h($item['label']).' <span></span></small>';
        elseif($key==='claimed') $extras[$key]='<span class="df-product-claimed" data-df-card-option="claimed"><small>'.df_portal_h($item['label']).' · '.$item['value'].'%</small><progress max="100" value="'.$item['value'].'" aria-label="'.df_portal_h($item['label']).'"></progress></span>';
        else $extras[$key]='<small class="df-product-extra '.$item['class'].'" data-df-card-option="'.$key.'">'.df_portal_h($item['text']).'</small>';
    }
    return $extras;
}
function df_portal_card_zone(array $items,string $zone,bool $demo=false): void {
    $rows=[];foreach($items as $key=>$markup){$default=DF_Personalization::cardPlacementDefaults()[$key];[$area,$row,$side]=explode('-',DF_Personalization::cardPlacement($key,$demo));if($area===$zone)$rows[(int)$row][$side][]='<span class="df-card-badge-item" data-df-card-move="'.$key.'" data-df-card-default="'.$default.'">'.$markup.'</span>';}
    $attrs='';if($zone==='image'){[$x,$y]=explode(',',$demo?'0,0':DF_Personalization::visualValue('card','discount_offset'));$side=isset($rows[1]['right'])?'right':'left';$attrs=' data-df-card-image-side="'.$side.'" style="--df-card-x:'.(int)$x.'px;--df-card-y:'.(int)$y.'px"';}
    ksort($rows);echo '<span class="df-card-badge-zone" data-df-card-zone="'.$zone.'"'.$attrs.'>';foreach($rows as $sides){echo '<span class="df-card-badge-row">';foreach(['full','left',...array_map(static fn($n)=>'c'.$n,range(1,10)),'right'] as $side)if(isset($sides[$side]))echo '<span class="df-card-badge-lane df-card-badge-'.(str_starts_with($side,'c')?'ordered':$side).'">'.implode('',$sides[$side]).'</span>';echo '</span>';}echo '</span>';
}
function df_portal_render_product_card(array $product, string $market,bool $homepage=false, bool $demo=false): void {
        $model = df_portal_product_card_data($product,$market,$homepage,$demo);
        DF_PortalProductRuntime::collect($model,$demo);
        $verified=$model['verified']; $href=$model['href']; $rank=$model['rank'];
        $commercial=$model['commercial']; $actions=$model['actions'];
        $reviewMarkup = '';
        echo '<article class="df-product-card' . ($verified?' is-verified':' is-preview') . '">';
        echo '<span class="df-product-rank rank-' . $rank . '" aria-label="' . df_portal_h(df_portal_catalog_text('Scheda')) . ' ' . $rank . '">' . $rank . '</span>';
        // The heart saves locally to DealFinder, NOT to the Amazon account.
        echo '<span class="df-product-actions">';
        echo '<button class="df-favorite" type="button" data-favorite="' . df_portal_h($model['identity']['favorite_key']) . '" aria-label="' . df_portal_h(df_portal_catalog_text('Salva nei preferiti DealFinder')) . '" title="' . df_portal_h(df_portal_catalog_text('Salva su questo dispositivo (non su Amazon)')) . '" aria-pressed="false">' . df_portal_icon('heart') . '</button>';
        if ($verified) {
            echo '<button class="df-product-share" type="button" data-share-url="' . df_portal_h($href) . '" data-share-title="' . df_portal_h($model['identity']['share_title']) . '" aria-label="' . df_portal_h(df_portal_catalog_text('Condividi prodotto')) . '" title="' . df_portal_h(df_portal_catalog_text('Condividi prodotto')) . '">' . df_portal_icon('share') . '</button>';
        }
        echo '</span>';
        // The main hit area and movable review link must be siblings, never nested anchors.
        echo '<div class="df-product-link">';
        echo '<span class="df-product-media"><img src="' . df_portal_h($model['media']['src']) . '" alt="' . df_portal_h($model['media']['alt']) . '" loading="lazy" decoding="async">';
        // Image labels are permitted only when an EXACT Amazon API deal badge matches.
        // Amazon's Choice / Bestseller / Exclusive are never guessed from ranking or text.
        $verifiedBadge = $model['image_badge'];
        if ($verifiedBadge !== '') {
            echo '<span class="df-product-image-label">' . df_portal_h($verifiedBadge) . '</span>';
        }
        $badgeItems=[];
        if($verified&&$commercial['discount']!==null)$badgeItems['discount']='<span class="df-discount df-product-discount-badge">'.df_portal_h($commercial['discount']).'</span>';
        if($verified)df_portal_card_zone($badgeItems,'image',$demo);
        echo '</span>';
        echo '<span class="df-product-info">';
        if($verified){
            if($commercial['deal_badge']!==null)$badgeItems['deal']='<span class="df-product-deal-badge" title="'.df_portal_h($commercial['deal_badge']).'">'.df_portal_h($commercial['deal_badge']).'</span>';
            if($commercial['brand']!==null)$badgeItems['brand']='<small class="df-product-brand" data-df-card-option="brand">'.df_portal_h($commercial['brand']).'</small>';
            $badgeItems+=df_portal_offer_extra_render($commercial['extras']);
            $review=$model['review'];
            if ($review!==null) {
                $rating=$review['rating']; $ratingsCount=$review['count']; $reviewUrl=$review['url'];
                $fillPercent=$review['fill_percent']; $reviewValidLink=$review['valid_link'];
                $reviewMarkup = ($reviewValidLink ? '<a class="df-product-reviews" href="' . df_portal_h($reviewUrl) . '" target="_blank" rel="sponsored noopener noreferrer"' : '<span class="df-product-reviews"')
                    . ' aria-label="' . $ratingsCount . ' ' . df_portal_h(df_portal_catalog_text('recensioni Amazon, valutazione')) . ' ' . df_portal_h(number_format($rating, 1, ',', '')) . ' ' . df_portal_h(df_portal_catalog_text('su 5')) . '"><span>' . df_portal_h(number_format($rating, 1, ',', ''))
                    . '</span> <span class="df-review-stars" aria-hidden="true"><span class="df-review-stars-empty">★★★★★</span><span class="df-review-stars-fill" style="width:' . $fillPercent . '%">★★★★★</span></span><small>(' . $ratingsCount . ')</small>'
                    . ($reviewValidLink ? '</a>' : '</span>');
            }
            if($reviewMarkup!=='')$badgeItems['reviews']=$reviewMarkup;

            // Stable default order also resolves collisions between custom placements.
            $badgeItems=array_intersect_key(array_replace(array_fill_keys(array_keys(DF_Personalization::cardPlacementDefaults()),''),$badgeItems),$badgeItems);
            df_portal_card_zone($badgeItems,'top',$demo);
        }else echo '<span class="df-product-badges"><span class="df-preview-label">'.df_portal_h(df_portal_catalog_text('ANTEPRIMA')).'</span></span>';
        echo '<strong class="df-product-title"><a class="df-product-primary" href="' . df_portal_h($href) . '" aria-label="' . df_portal_h($model['identity']['link_label']) . '"' . ($verified?' target="_blank" rel="sponsored noopener noreferrer"':'') . '>' . df_portal_h($model['identity']['title']) . '</a></strong>';
        if ($verified) {
            df_portal_card_zone($badgeItems,'before',$demo);
            echo '<span class="df-product-price-row df-product-commercial-price"><span class="df-product-price-main">';
            if($commercial['discount']!==null)echo '<span class="df-discount df-product-price-discount">'.df_portal_h($commercial['discount']).'</span>';
            echo '<span class="df-product-price">'.df_portal_h($commercial['price']).'</span></span>';
            if($commercial['savings']!==null)echo '<small class="df-product-extra df-product-saving" data-df-card-option="savings">'.df_portal_h($commercial['savings']).'</small>';
            echo '</span>';
            if($commercial['old_price']!==null){
                echo '<span class="df-product-reference-row">';
                if($commercial['basis']!==null)echo '<small class="df-product-extra df-product-basis" data-df-card-option="basis">'.df_portal_h($commercial['basis']).'</small>';
                echo '<del>'.df_portal_h($commercial['old_price']).'</del></span>';
            }
            df_portal_card_zone($badgeItems,'after',$demo);
            if ($commercial['merchant']!==null) echo '<small class="df-product-seller">' . df_portal_h(df_portal_catalog_text('Venditore:')) . ' ' . df_portal_h($commercial['merchant']) . '</small>';
            $timeText=$model['updated_text'];
            if ($timeText !== '') {
                echo '<small class="df-price-timestamp">' . df_portal_h(df_portal_catalog_text('Prezzo aggiornato:')) . ' ' . df_portal_h($timeText) . '</small>';
            }
        } else {
            echo '<span class="df-product-price-row df-product-price-unknown">' . df_portal_h(df_portal_catalog_text('Prezzo e sconto da verificare')) . '</span>';
        }
        echo '</span></div>';
        if ($verified) {
            echo '<a class="df-product-buy" data-df-card-text="card_buy_text" href="' . df_portal_h($href) . '" rel="sponsored noopener noreferrer" target="_blank" aria-label="' . df_portal_h($actions['buy_text']) . ': ' . df_portal_h($model['identity']['title']) . '">' . '<span data-df-card-label>' . df_portal_h($actions['buy_text']) . '</span> ' . df_portal_icon('chevron', 'df-store-arrow') . '</a>';
        }
        if($model['compare_href']!==''){$compare=$model['compare_href'];echo '<a class="df-product-compare" data-df-card-option="compare" data-df-card-text="card_compare_text" href="'.df_portal_h($compare).'">'.'<span data-df-card-label>'.df_portal_h($actions['compare_text']).'</span> '.df_portal_icon('chevron','df-store-arrow').'</a>';}
        echo '</article>';
}

