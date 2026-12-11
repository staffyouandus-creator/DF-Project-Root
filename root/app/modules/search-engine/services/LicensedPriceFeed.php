<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }
require_once __DIR__.'/EcbFxRateService.php';
/**
 * LOCAL authorized observations only (zero remote scraping or HTTP calls).
 * The administrator must first obtain permission for automated redistribution.
 * One product+market per observation. No fuzzy equivalence, invented costs,
 * or historical prices represented as current offers.
 */
final class DF_LicensedPriceFeed {
    private array $config;
    private array $markets;
    private DF_EcbFxRateService $fx;
    private int $now;
    private string $path;
    public function __construct(array $config, array $markets, ?DF_EcbFxRateService $fx=null, ?int $now=null, ?string $testPath=null) {
        $this->config=$config;
        $this->markets=$markets;
        $this->fx=$fx??new DF_EcbFxRateService();
        $this->now=$now??time();
        $name=(string)($config['filename']??'authorized-prices.json');
        if (!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_.-]{0,75}\.json$/D',$name) || str_contains($name,'..'))$name='authorized-prices.json';
        $this->path=$testPath??dirname(__DIR__).'/runtime/feeds/'.$name;
    }
    private static function amount($value):?float {
        if (!is_int($value) && !is_float($value)) return null;
        $v=(float)$value;
        return is_finite($v) && $v>=0 && $v<=1000000 ? $v:null;
    }
    /** Strict, backwards-safe parser. Unknown properties are ignored. */
    public function parse(array $record,array $allowedAsins,?array $fxRates):?array {
        $sourceId=(string)($record['source_id']??'');
        $sources=(array)($this->config['sources']??[]);
        if (!preg_match('/^[a-z][a-z0-9_-]{2,40}$/D',$sourceId)||($sources[$sourceId]??false)!==true)return null;
        $market=strtoupper((string)($record['market']??''));
        $asin=strtoupper((string)($record['asin']??''));
        if (!isset($this->markets[$market]) || !preg_match('/^[A-Z0-9]{10}$/D',$asin) || !in_array($asin,$allowedAsins,true))return null;
        if (($record['condition']??'')!=='new'||($record['availability']??'')!=='in_stock')return null;
        // A known inability to deliver to Italy invalidates the offer entirely.
        if (isset($record['delivery_country']) && $record['delivery_country']!=='IT')return null;
        if (($record['delivery_available']??null)===false)return null;
        $currency=strtoupper((string)($record['currency']??''));
        $expected=['IT'=>'EUR','DE'=>'EUR','FR'=>'EUR','ES'=>'EUR','UK'=>'GBP','NL'=>'EUR','BE'=>'EUR','IE'=>'EUR','PL'=>'PLN','SE'=>'SEK','TR'=>'TRY','US'=>'USD'];
        if (($expected[$market]??'')!==$currency) return null;
        $amount=self::amount($record['price']??null);
        if ($amount===null || $amount<=0)return null;
        $when=(string)($record['observed_at']??'');
        if (!preg_match('/^20\d\d-\d\d-\d\dT\d\d:\d\d:\d\dZ$/D',$when))return null;
        $ts=strtotime($when);
        $maxAge=max(5,min(1440,(int)($this->config['max_age_minutes']??60)))*60;
        if ($ts===false || $ts>$this->now+300 || $ts<$this->now-$maxAge)return null;
        $eur=$this->fx->toEuros($amount,$currency,$fxRates);
        if ($eur===null)return null;
        $out=[
            'amount'=>$amount,'currency'=>$currency,'amountEur'=>$eur,
            'displayEur'=>number_format($eur,2,',','.').' €',
            'retrievedAt'=>$when,
            'coupon'=>null,'couponVerified'=>false,
            'shipping'=>null,'shippingVerified'=>false,
            'total'=>null,'totalVerified'=>false,
        ];
        // Delivery eligibility for Italy is independently verified per offer;
        // knowing a marketplace's country is NOT proof it will deliver.
        if (($record['delivery_country']??'')!=='IT'||($record['delivery_available']??false)!==true)return ['market'=>$market,'asin'=>$asin,'offer'=>$out,'timestamp'=>$ts];
        // Only trusted, explicitly authorized source records may assert Prime.
        // Product-level eligibility is not a promise about this priced offer.
        if (($record['prime_product_eligible_verified']??false)===true) {
            $out['primeProductEligibleVerified']=true;
        }
        if (($record['prime_eligible_verified']??false)===true) {
            $out['primeEligibleVerified']=true;
        }
        $shipping=self::amount($record['shipping_amount']??null);
        if (($record['shipping_cost_complete']??false)===true && $shipping!==null){
            $shipEur=$this->fx->toEuros($shipping,$currency,$fxRates);
            if ($shipEur!==null){
                $out['shipping']=['amount'=>$shipping,'currency'=>$currency,'amountEur'=>$shipEur];
                $out['shippingVerified']=true;
            }
        }
        if (($record['coupon_information_complete']??false)===true){
            $coupon=self::amount($record['coupon_amount']??null);
            if ($coupon!==null && $coupon<=$amount){
                $couponEur=$this->fx->toEuros($coupon,$currency,$fxRates);
                if ($couponEur!==null){$out['coupon']=['amount'=>$coupon,'currency'=>$currency,'amountEur'=>$couponEur];$out['couponVerified']=true;}
            }
        }
        $foreign=in_array($market,['UK','TR','US'],true);
        if ($foreign && ($record['import_fees_complete']??false)===true){
            $fees=self::amount($record['import_fees_amount']??null);
            if ($fees!==null){
                $feesEur=$this->fx->toEuros($fees,$currency,$fxRates);
                if ($feesEur!==null){$out['importFees']=['amount'=>$fees,'currency'=>$currency,'amountEur'=>$feesEur];$out['importFeesVerified']=true;}
            }
        }
        // No explicit verified import fee? No 'delivered total' for UK/US/TR.
        if ($out['shippingVerified'] && $out['couponVerified'] && (!$foreign||($out['importFeesVerified']??false))){
            $sum=$eur-$out['coupon']['amountEur']+$out['shipping']['amountEur']+($out['importFees']['amountEur']??0);
            if ($sum>=0)$out['totalVerified']=true; // Browser calculates exact same sum.
        }
        return ['market'=>$market,'asin'=>$asin,'offer'=>$out,'timestamp'=>$ts];
    }
    public function enrich(array $output,array $asins):array {
        if (($this->config['enabled']??false)!==true||($this->config['redistribution_permitted']??false)!==true)return $output;
        if (empty($output['ok'])||!is_array($output['countries']??null))return $output;
        if (!is_file($this->path)||@filesize($this->path)>1048576)return $output;
        $raw=@file_get_contents($this->path,false,null,0,1048577);
        if (!is_string($raw)||strlen($raw)>1048576)return $output;
        try{$payload=json_decode($raw,true,8,JSON_THROW_ON_ERROR);}catch(Throwable $e){return $output;}
        if (!is_array($payload)||($payload['schema']??'')!=='dealfinder-licensed-prices-v1'||!is_array($payload['items']??null)||count($payload['items'])>1000)return $output;
        // Do not request an ECB rate for unrelated ASINs, already-priced
        // markets, or products that are not displayed in this comparison.
        $needed = [];
        foreach ($output['countries'] as $row) {
            $market = (string)($row['market']??'');
            if (!isset($this->markets[$market])) continue;
            foreach ($asins as $asin) {
                if (($row['items'][$asin]['amountEur']??null)===null) $needed[$market.'|'.$asin]=true;
            }
        }
        if (!$needed) return $output;
        $accepted=[];$fxRates=null;$ratesReady=false;
        foreach ($payload['items'] as $record){
            if (!is_array($record))continue;
            $market=strtoupper((string)($record['market']??''));
            $asin=strtoupper((string)($record['asin']??''));
            if (!isset($needed[$market.'|'.$asin]))continue;
            if (!$ratesReady && strtoupper((string)($record['currency']??''))!=='EUR'){$fxRates=$this->fx->rates();$ratesReady=true;}
            $found=$this->parse($record,$asins,$fxRates);
            if (!$found)continue;
            $key=$found['market'].'|'.$found['asin'];
            if (!isset($accepted[$key]) || $accepted[$key]['timestamp']<$found['timestamp'])$accepted[$key]=$found;
        }
        foreach ($output['countries'] as &$row){
            $market=(string)($row['market']??'');
            if (!isset($this->markets[$market]))continue;
            if (!is_array($row['items']??null))$row['items']=[];
            $merged=false;
            foreach ($asins as $asin){
                // An official API offer (or another validated result) always wins.
                if (($row['items'][$asin]['amountEur']??null)!==null)continue;
                $key=$market.'|'.$asin;
                if (!isset($accepted[$key]))continue;
                $row['items'][$asin]=$accepted[$key]['offer'];$merged=true;
            }
            if ($merged)$row['state']='completed';
        }unset($row);
        return $output;
    }
}
