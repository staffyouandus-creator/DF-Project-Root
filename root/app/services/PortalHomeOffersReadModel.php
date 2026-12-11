<?php
declare(strict_types=1);
require_once __DIR__.'/PortalOfferValidation.php';
/** R17 read-only v1 projection: strict public allowlist. No refresh or persistence. */
final class DF_PortalHomeOffersReadModel {
    private const MARKETS=['IT'=>'EUR','DE'=>'EUR','FR'=>'EUR','ES'=>'EUR','UK'=>'GBP','NL'=>'EUR','PL'=>'PLN'];
    private static function txt(mixed $v,int $max):string {
        if(!is_string($v))return '';
        $v=trim(preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/','',$v)??'');
        if(preg_match('//u',$v)!==1)return '';
        preg_match('/^.{0,'.$max.'}/us',$v,$m);return $m[0]??'';
    }
    private static function url(mixed $v):bool {
        if(!is_string($v)||strlen($v)>4096||!str_starts_with($v,'https://')||preg_match('/[\x00-\x20\\\\]/',$v))return false;
        $p=parse_url($v);return is_array($p)&&!isset($p['user'])&&!isset($p['pass'])&&(!isset($p['port'])||$p['port']===443);
    }
    private static function num(mixed $v,float $max,bool $positive=false):?float {if(!is_int($v)&&!is_float($v))return null;$v=(float)$v;return is_finite($v)&&($positive?$v>0:$v>=0)&&$v<=$max?$v:null;}
    private static function integer(mixed $v):int{return is_int($v)&&$v>=0&&$v<=9007199254740991?$v:0;}
    public static function build(string $market,string $status,array $items,int $now,int $max=50,bool $allowUndiscounted=false):array {
        if(!isset(self::MARKETS[$market])||!in_array($status,['ready','empty','disabled','unavailable'],true)||$now<=0)throw new InvalidArgumentException('Invalid projection');
        $out=[];$seen=[];$updated=null;$currency=self::MARKETS[$market];
        if($status==='ready')foreach($items as $v){
            if(!is_array($v)||($v['verified']??null)!==true||($v['preview']??null)!==false)continue;
            $asin=$v['asin']??null;$at=$v['retrieved_at']??null;$discount=$v['discount']??null;
            if(!is_string($asin)||!preg_match('/^[A-Z0-9]{10}$/D',$asin)||isset($seen[$asin])||!is_int($at)||$at<=0||$at>$now||$now-$at>3300||!is_string($discount)||(!preg_match('/^-[1-9][0-9]?%$/D',$discount)&&!($allowUndiscounted&&$discount===''))||($v['price_currency']??$currency)!==$currency)continue;
            $pct=$discount===''?0:(int)substr($discount,1,-1);if(isset($v['discount_pct'])&&$v['discount_pct']!==$pct)continue;
            $title=self::txt($v['title']??null,500);$price=self::txt($v['price']??null,100);$url=$v['url']??null;$image=$v['image']??null;
            if($title===''||$price===''||!self::url($url)||!df_portal_offers_valid_url($url,$market)||!self::url($image)||!df_portal_offers_valid_image($image))continue;
            $host=strtolower((string)parse_url($image,PHP_URL_HOST));if(!in_array($host,['images-eu.ssl-images-amazon.com','images-na.ssl-images-amazon.com'],true)&&!preg_match('/^[a-z0-9-]+\.media-amazon\.com$/D',$host))continue;
            $review=$v['review_link']??'';if(!self::url($review)||!df_portal_offers_valid_review_url($review,$market))$review='';
            $item=['id'=>$asin,'asin'=>$asin,'title'=>$title,'image'=>$image,'image_alt'=>self::txt($v['image_alt']??$title,500),'url'=>$url,'query'=>self::txt($v['query']??$title,500),'store'=>self::txt($v['store']??'Amazon',80),'store_key'=>'amazon','verified'=>true,'preview'=>false,'rank'=>count($out)+1,'retrieved_at'=>$at,'discount'=>$discount,'discount_pct'=>$pct,'price'=>$price,'price_amount'=>self::num($v['price_amount']??null,PHP_FLOAT_MAX,true),'price_currency'=>$currency,'deal_end_at'=>self::integer($v['deal_end_at']??null),'deal_claimed'=>self::num($v['deal_claimed']??null,100),'review_rating'=>self::num($v['review_rating']??null,5,true),'review_count'=>self::integer($v['review_count']??null),'review_link'=>$review];
            foreach(['old_price'=>100,'deal_badge'=>100,'brand'=>160,'condition'=>40,'unit_price'=>100,'saving_display'=>100,'saving_basis_label'=>100,'availability_message'=>240,'availability_type'=>60,'deal_access_type'=>60,'offer_type'=>60,'merchant'=>160] as $k=>$limit){$s=self::txt($v[$k]??null,$limit);$item[$k]=$s===''?null:$s;}
            $out[]=$item;$seen[$asin]=true;$updated=max($updated??0,$at);if(count($out)>=max(1,min(50,$max)))break;
        }
        if($status==='ready'&&!$out)$status='empty';
        return ['schema_version'=>1,'market'=>$market,'status'=>$status,'available'=>$status==='ready','count'=>count($out),'updated_at'=>$updated,'offers'=>$out];
    }
}
