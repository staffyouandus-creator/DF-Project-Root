<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }
require_once __DIR__.'/../providers/CreatorsApiClient.php';
require_once __DIR__.'/EcbFxRateService.php';
require_once __DIR__.'/ProductIdentityMatcher.php';

/** Strict-ASIN batch with two optional identifier-verified regional discoveries. */
final class DF_BatchComparisonService {
    private array $config;
    private array $markets;
    private DF_CreatorsApiClient $client;
    private DF_EcbFxRateService $fx;

    public function __construct(array $providers, array $markets, ?DF_CreatorsApiClient $client = null, ?DF_EcbFxRateService $fx = null) {
        $this->config = (array)($providers['creators'] ?? []);
        $this->config['_df_application']='Compare';
        $this->markets = $markets;
        $this->client = $client ?? new DF_CreatorsApiClient($this->config);
        $this->fx = $fx ?? new DF_EcbFxRateService();
    }

    public function compare(array $asins, array $targets, string $sourceMarket='IT', string $query=''): array {
        $asins = array_values(array_unique(array_map('strtoupper', $asins)));
        if (count($asins) === 0 || count($asins) > 10) return ['ok'=>false,'reason'=>'invalid_asins'];
        foreach ($asins as $asin) if (!preg_match('/^[A-Z0-9]{10}$/D', $asin)) return ['ok'=>false,'reason'=>'invalid_asins'];
        $approved = array_values(array_unique(array_merge(
            array_map('strtoupper',(array)($this->config['approved_marketplaces'] ?? [])),
            array_map('strtoupper',(array)($this->config['api_attempt_marketplaces'] ?? []))
        )));
        $blocked = array_map('strtoupper',(array)($this->config['blocked_marketplaces'] ?? []));
        $configured = array_map('strtoupper',(array)($this->config['comparison']['marketplaces'] ?? []));
        $maxCountries = min(9, max(1,(int)($this->config['comparison']['max_live_marketplaces'] ?? 3)));
        $rows=[];$attempts=0; $fxLoaded=false; $fxRates=null;
        $sourceMarket=strtoupper($sourceMarket);
        if (!in_array($sourceMarket,require __DIR__.'/../data/comparison-markets.php',true))$sourceMarket='IT';
        $rawByMarket=[];
        $metaByMarket=[];
        $maxExtra=min(2,max(0,(int)($this->config['comparison']['max_extra_search_requests']??0)));

        $batchIds = $asins;
        sort($batchIds, SORT_STRING); // same ASIN set = same GetItems cache key
        $targets = array_values(array_unique(array_map(static fn($v)=>strtoupper(trim((string)$v)), $targets)));
        foreach (array_slice($targets,0,12) as $country) {
            if (!in_array($country,$approved,true) || in_array($country,$blocked,true) || !in_array($country,$configured,true)) {
                $rows[]=['market'=>$country,'state'=>'not_authorized','items'=>[]];continue;
            }
            if ($attempts >= $maxCountries) {$rows[]=['market'=>$country,'state'=>'limit_reached','items'=>[]];continue;}
            $market=$this->markets[$country] ?? null;
            $meta=$this->config['marketplace'][$country] ?? null;
            if (is_array($market) && trim((string)($market['tag']??''))==='') {
                $rows[]=['market'=>$country,'state'=>'not_configured','items'=>[]];continue;
            }
            if (!is_array($market) || !is_array($meta) || ($meta['domain']??'')!=='www.'.($market['domain']??'')) {
                $rows[]=['market'=>$country,'state'=>'not_configured','items'=>[]];continue;
            }
            $caps=strtolower((string)($this->config['capabilities']['marketplaces'][$country] ?? 'auto'));
            if ($caps==='disabled'||!$this->client->hasCredentials($country)) {
                $rows[]=['market'=>$country,'state'=>'not_authorized','items'=>[]];continue;
            }
            $attempts++;
            $payload=[
                'itemIds'=>$batchIds,'itemIdType'=>'ASIN',
                'marketplace'=>$meta['domain'],'partnerTag'=>$market['tag'],
                'resources'=>['itemInfo.title','itemInfo.externalIds','itemInfo.manufactureInfo','itemInfo.byLineInfo','images.primary.large','offersV2.listings.price'],
            ];
            if (!empty($meta['language']))$payload['languagesOfPreference']=[$meta['language']];
            if (!empty($meta['currency']))$payload['currencyOfPreference']=$meta['currency'];
            $result=$this->client->getItems($payload,$meta['domain'],$country,'comparison');
            if (empty($result['ok'])) {
                $reason = (string)($result['reason'] ?? '');
                $denied = in_array((int)($result['status'] ?? 0), [401,403], true)
                    || in_array((string)($result['amazon_reason'] ?? ''), ['InvalidPartnerTag','InvalidAssociate'], true);
                $state = $denied ? 'not_authorized'
                    : (in_array($reason,['daily_soft_cap','tps_soft_cap','search_budget_reserve','group_daily_soft_cap','group_tps_soft_cap','load_balancer_cooldown','load_balancer_unavailable'],true) ? 'budget_limited'
                    : ($reason==='circuit_open' ? 'temporarily_unavailable' : 'unavailable'));
                // An authorization error is NOT an Amazon store with no offer.
                $rows[]=['market'=>$country,'state'=>$state,'items'=>[]];
                continue;
            }
            $found=[];
            $data=(array)($result['data']??[]);
            // Official Creators API GetItems responses use `itemsResult.items`.
            // Retain the legacy `itemResults` alias only for old test fixtures.
            // Never treat an unrecognized response envelope as a successfully
            // completed country with zero offers.
            $container=$data['itemsResult']??$data['itemResults']??null;
            if (!is_array($container) || !isset($container['items']) || !is_array($container['items'])) {
                $rows[]=['market'=>$country,'state'=>'unavailable','items'=>[]];
                continue;
            }
            $items=$container['items'];
            $rawByMarket[$country]=[];
            foreach($items as $item) {
                if (!is_array($item)) continue;
                $asin=strtoupper((string)($item['asin']??''));
                if (!in_array($asin,$asins,true))continue;
                $rawByMarket[$country][$asin]=$item;
                $found[$asin]=$this->offer($item,$meta,$fxLoaded,$fxRates,isset($result['fetched_at'])?(int)$result['fetched_at']:null);
            }
            $metaByMarket[$country]=$meta;
            $rows[]=['market'=>$country,'state'=>'completed','items'=>$found];
        }
        // Creators API catalogs can use different ASINs for the same product.
        // An equivalent is accepted only with verified global ID or same
        // manufacturer+part-number. No title-similarity guessing is permitted.
        $newMatches=0;$extraRequests=0;
        $sourceRaw=$rawByMarket[$sourceMarket]??[];
        if ($maxExtra>0 && !empty($this->config['comparison']['verified_cross_asin_search'])
            && !empty($this->config['features']['search']) && $sourceRaw) {
            $sourceWithId=[];
            foreach ($sourceRaw as $sourceAsin=>$sourceItem) {
                if (DF_ProductIdentityMatcher::hasEvidence($sourceItem))$sourceWithId[$sourceAsin]=$sourceItem;
            }
            if ($sourceWithId) {
                foreach ($rows as &$row) {
                    $country=$row['market'];
                    if ($country===$sourceMarket || $row['state']!=='completed'||$extraRequests >= $maxExtra)continue;
                    $missing=[];
                    foreach ($sourceWithId as $sourceAsin=>$sourceItem) {
                        if (!isset($row['items'][$sourceAsin]) || ($row['items'][$sourceAsin]['amount']??null)===null)
                            $missing[$sourceAsin]=$sourceItem;
                    }
                    if (!$missing)continue;
                    $meta=$metaByMarket[$country]??null;$market=$this->markets[$country]??null;
                    if (!$meta || !$market)continue;
                    $keywords='';
                    // For a single-ASIN page, query by globally identifying
                    // EAN/UPC or manufacturer's exact part number.
                    if (count($asins)===1) $keywords=DF_ProductIdentityMatcher::searchTerm(reset($missing));
                    else {
                        // For a keyword gallery, one foreign SearchItems call
                        // per market rather than ten per product.
                        $keywords=trim($query);
                        if (strlen($keywords)>120 || !preg_match('/[A-Za-z0-9]{2}/',$keywords))$keywords='';
                    }
                    if ($keywords==='')continue;
                    $payload=[
                        'keywords'=>$keywords,'searchIndex'=>'All','itemPage'=>1,'itemCount'=>10,
                        'partnerTag'=>$market['tag'],'marketplace'=>$meta['domain'],
                        'resources'=>['itemInfo.title','itemInfo.externalIds','itemInfo.manufactureInfo','itemInfo.byLineInfo','offersV2.listings.price'],
                    ];
                    if (!empty($meta['language']))$payload['languagesOfPreference']=[$meta['language']];
                    if (!empty($meta['currency']))$payload['currencyOfPreference']=$meta['currency'];
                    $extraRequests++;
                    $response=$this->client->searchItems($payload,$meta['domain'],$country);
                    if (empty($response['ok']) && ($response['reason']??'')==='tps_soft_cap') {
                        $wait=(int)($response['retry_after_ms']??0);
                        if ($wait>0 && $wait<=1600) {
                            usleep($wait*1000);
                            $response=$this->client->searchItems($payload,$meta['domain'],$country);
                        }
                    }
                    if (empty($response['ok']))continue;
                    $candidates=(array)($response['data']['searchResult']['items']??[]);
                    $accepted=[];$ambiguous=[];$used=[];
                    foreach ($candidates as $candidate) {
                        if (!is_array($candidate))continue;
                        $candidateAsin=strtoupper((string)($candidate['asin']??''));
                        if (!preg_match('/^[A-Z0-9]{10}$/D',$candidateAsin))continue;
                        foreach ($missing as $sourceAsin=>$sourceItem) {
                            $basis=DF_ProductIdentityMatcher::match($sourceItem,$candidate);
                            if ($basis===null)continue;
                            // An alternate product cannot be mapped to multiple
                            // source products and vice versa.
                            if (isset($used[$candidateAsin]) && $used[$candidateAsin]!==$sourceAsin){$ambiguous[$sourceAsin]=true;$ambiguous[$used[$candidateAsin]]=true;continue;}
                            if (isset($accepted[$sourceAsin]) && $accepted[$sourceAsin]['asin']!==$candidateAsin){$ambiguous[$sourceAsin]=true;continue;}
                            $offer=$this->offer($candidate,$meta,$fxLoaded,$fxRates,isset($response['fetched_at'])?(int)$response['fetched_at']:null);
                            if ($offer['amount']===null || $offer['amountEur']===null)continue;
                            $offer['asin']=$candidateAsin;
                            $offer['identityMatch']=$basis;
                            $accepted[$sourceAsin]=['asin'=>$candidateAsin,'offer'=>$offer];
                            $used[$candidateAsin]=$sourceAsin;
                        }
                    }
                    foreach ($accepted as $sourceAsin=>$record) {
                        if (isset($ambiguous[$sourceAsin]))continue;
                        $row['items'][$sourceAsin]=$record['offer'];
                        $newMatches++;
                    }
                }
                unset($row);
            }
        }
        return ['ok'=>true,'asins'=>$asins,'countries'=>$rows,
            'match_policy'=>'exact_asin_or_verified_global_id_or_brand_part_number',
            'cross_market_matches'=>$newMatches,'extra_catalog_requests'=>$extraRequests,
            'display_currency'=>'EUR', 'fx_source'=>'ECB', 'fx_date'=>$fxRates['date']??null];
    }

    private function offer(array $item,array $meta,bool &$fxLoaded,?array &$fxRates,?int $fetchedAt=null): array {
        $title=substr((string)($item['itemInfo']['title']['displayValue']??''),0,240);
        $image=(string)($item['images']['primary']['large']['url']??$item['images']['primary']['medium']['url']??'');
        $imageHost=parse_url($image,PHP_URL_HOST);
        if (!is_string($imageHost)||strtolower($imageHost)!=='m.media-amazon.com'||parse_url($image,PHP_URL_SCHEME)!=='https')$image='';
        $url=(string)($item['detailPageURL']??'');
        $parts=parse_url($url);
        $validUrl=is_array($parts)&&strtolower((string)($parts['scheme']??''))==='https'
            &&strtolower((string)($parts['host']??''))===strtolower($meta['domain']);
        $listingPrice=(array)($item['offersV2']['listings'][0]['price']??[]);
        $money=$listingPrice['money']??null;
        $saving=$listingPrice['savings']['percentage']??null;
        // Official OffersV2 unit price is optional and describes this exact listing.
        // Never compute it by guessing quantities from product names.
        $ppu=(array)($listingPrice['pricePerUnit']??[]);
        $unitPrice=null;
        if (isset($ppu['amount'],$ppu['currency'],$ppu['displayAmount'])
            && is_numeric($ppu['amount']) && is_finite((float)$ppu['amount']) && (float)$ppu['amount']>=0
            && strlen((string)$ppu['displayAmount']) <= 90 && strlen((string)$ppu['currency'])===3
            && strtoupper((string)$ppu['currency'])===strtoupper((string)($listingPrice['money']['currency']??''))) {
            $unitPrice=['amount'=>(float)$ppu['amount'],
                'currency'=>strtoupper((string)$ppu['currency']),
                'display'=>trim((string)$ppu['displayAmount']),
                'source'=>'amazon_offers_v2'];
        }
        $savingPercent=is_numeric($saving)&&is_finite((float)$saving)&&(float)$saving>0&&(float)$saving<100?(float)$saving:null;
        $hasPrice=is_array($money)&&is_numeric($money['amount']??null)
            &&is_string($money['displayAmount']??null)&&(float)$money['amount']>=0;
        $common=['title'=>$title,'image'=>$image,'url'=>$validUrl?$url:'',
            'retrievedAt'=>$fetchedAt!==null && $fetchedAt>0 && $fetchedAt<=time()?gmdate('Y-m-d\TH:i:s\Z',$fetchedAt):null];
        if (!$hasPrice)return $common+['amount'=>null,'currency'=>null,'amountEur'=>null];
        $currency=strtoupper((string)($money['currency']??''));$amount=(float)$money['amount'];
        if ($currency!=='EUR' && !$fxLoaded){$fxRates=$this->fx->rates();$fxLoaded=true;}
        $converted=$this->fx->toEuros($amount,$currency,$fxRates);
        return $common+[
            'amount'=>$amount,'currency'=>$currency,'amountEur'=>$converted,
            'displayEur'=>$converted!==null?number_format($converted,2,',','.').' €':null,
            'fxDate'=>$currency==='EUR'?null:($converted!==null?($fxRates['date']??null):null),
            'display'=>substr($money['displayAmount'],0,80),
            // Official Amazon OfferV2 reference-price savings, never a coupon.
            'discountPercent'=>$savingPercent,
            'unitPrice'=>$unitPrice,
            'coupon'=>null,'couponVerified'=>false,
            'shipping'=>null,'shippingVerified'=>false,'total'=>null,'totalVerified'=>false,
        ];
    }
}
