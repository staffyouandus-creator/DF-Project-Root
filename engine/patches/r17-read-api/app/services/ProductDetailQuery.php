<?php
declare(strict_types=1);

require_once __DIR__.'/PortalOffers.php';
require_once __DIR__.'/PortalHomeOffersReadModel.php';

/**
 * Read-only product detail projection over the existing primary offer snapshot.
 * This is not a global product repository: no refresh, DDL, history synthesis,
 * coupon invention, cross-market identity merge or fallback.
 */
final class DF_PortalProductDetailQuery {
    private const CURRENCIES=['IT'=>'EUR','DE'=>'EUR','FR'=>'EUR','ES'=>'EUR','NL'=>'EUR','UK'=>'GBP','PL'=>'PLN'];

    public static function emptyResponse(string $asin,string $market,string $status): array {
        if(!in_array($status,['not_found','unavailable'],true))throw new InvalidArgumentException('Invalid product detail status');
        return [
            'schema_version'=>1,
            'scope'=>'primary_snapshot',
            'market'=>$market,
            'status'=>$status,
            'canonical_id'=>'asin:'.$asin,
            'updated_at'=>null,
            'product'=>null,
            'offers'=>[],
            'price_history'=>[],
            'coupons'=>[],
            'similar_products'=>[],
        ];
    }

    public static function publicResponse(string $asin,string $market): array {
        if(!preg_match('/^[A-Z0-9]{10}$/D',$asin)||!isset(self::CURRENCIES[$market])) {
            throw new InvalidArgumentException('Invalid product identity');
        }

        // Reuse the strict, no-refresh, authority-checked public snapshot reader.
        $snapshot=DF_PortalHomeOffersQuery::publicResponse($market);
        if(($snapshot['status']??null)==='disabled')return self::emptyResponse($asin,$market,'unavailable');
        if(($snapshot['status']??null)!=='ready')return self::emptyResponse($asin,$market,'not_found');

        $item=null;
        foreach(($snapshot['offers']??[]) as $candidate) {
            if(is_array($candidate)&&($candidate['asin']??null)===$asin){$item=$candidate;break;}
        }
        if($item===null)return self::emptyResponse($asin,$market,'not_found');

        $observed=$item['retrieved_at']??null;
        $title=$item['title']??null;
        $image=$item['image']??null;
        if(!is_int($observed)||$observed<=0||$observed>time()||!is_string($title)||trim($title)===''||!is_string($image)||$image==='') {
            throw new UnexpectedValueException('Primary product snapshot is invalid');
        }

        $product=[
            'canonical_id'=>'asin:'.$asin,
            'title'=>$title,
            'brand'=>is_string($item['brand']??null)&&trim($item['brand'])!==''?$item['brand']:null,
            'image'=>$image,
            'image_alt'=>is_string($item['image_alt']??null)&&trim($item['image_alt'])!==''?$item['image_alt']:$title,
            'description'=>null,
            'category'=>null,
        ];

        $offers=[];
        $amount=$item['price_amount']??null;
        $priceDisplay=$item['price']??null;
        if((is_int($amount)||is_float($amount))&&is_finite((float)$amount)&&(float)$amount>0
            &&($item['price_currency']??null)===self::CURRENCIES[$market]
            &&is_string($priceDisplay)&&trim($priceDisplay)!=='') {
            $merchant=$item['merchant']??null;
            $sellerName=is_string($merchant)&&trim($merchant)!==''?$merchant:null;
            $oldPrice=$item['old_price']??null;
            $oldPriceDisplay=is_string($oldPrice)&&trim($oldPrice)!==''?$oldPrice:null;
            $discount=$item['discount']??null;
            $discountDisplay=is_string($discount)&&preg_match('/^-[1-9][0-9]?%$/D',$discount)?$discount:null;
            $offers[]=[
                'offer_id'=>'primary:'.$market.':'.$asin,
                'market'=>$market,
                'seller_id'=>null,
                'seller_name'=>$sellerName,
                'price_amount'=>(float)$amount,
                'price_currency'=>self::CURRENCIES[$market],
                'price_display'=>$priceDisplay,
                'old_price_amount'=>null,
                'old_price_display'=>$oldPriceDisplay,
                'discount_percent'=>null,
                'discount_display'=>$discountDisplay,
                'availability'=>'unknown',
                'url'=>$item['url'],
                'source'=>'creators-api',
                'status'=>'verified',
                'observed_at'=>$observed,
                'verified_at'=>$observed,
            ];
        }

        return [
            'schema_version'=>1,
            'scope'=>'primary_snapshot',
            'market'=>$market,
            'status'=>'ready',
            'canonical_id'=>'asin:'.$asin,
            'updated_at'=>$observed,
            'product'=>$product,
            'offers'=>$offers,
            // The current snapshot does not persist price history, coupons or
            // product relationships. Empty means unavailable data, not fiction.
            'price_history'=>[],
            'coupons'=>[],
            'similar_products'=>[],
        ];
    }
}
