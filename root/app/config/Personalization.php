<?php
declare(strict_types=1);
require_once __DIR__.'/ConfigLocator.php';
final class DF_Personalization {
    public const LANGS=['it','en','de','fr','es','nl','pl'];
    public const SLIDES=['europe','studio-tech','seasonal-ideas'];
    public const FILES=['forward'=>'amazon-forward.local.php','editorial'=>'portal-editorial.local.php'];
    public const FORWARD_NUMS=['search_percent'=>[0,100],'compare_percent'=>[0,100],'portal_percent'=>[0,100],'fallback_delay_ms'=>[500,10000]];
    public const TEXTS=['announcement'=>240,'heading'=>120,'description'=>240,'button'=>60];
    // Only descriptive copy in the four homepage section headers (not SEO/navigation).
    public const SECTIONS=['deals_description'=>'sectionDealsDesc','quick_description'=>'sectionQuickDesc','categories_description'=>'sectionCatsDesc','guides_description'=>'sectionGuidesDesc'];
    public const SECTION_IDS=['df-deals-title'=>'deals_description','df-quick-title'=>'quick_description','df-category-title'=>'categories_description','df-guides-title'=>'guides_description'];
    public const SECTION_CTAS=['deals_cta'=>'allOffers','quick_cta'=>'fullSearch','categories_cta'=>'allCategories','guides_cta'=>'allGuides'];
    // Identify each banner by its immutable destination, never by its rotating position.
    public const BANNER_ROUTES=['/blog/'=>'guides','/search/?market=IT'=>'tools'];
    public const SECTION_LINKS=['deals_href'=>'/offerte/?market={market}','quick_href'=>'/search/?market={market}','categories_href'=>'/categorie/?market={market}','guides_href'=>'/blog/'];
    public const TILES=['top-picks','discount','home','technology','kitchen','wellness','studio-smart','beauty','gaming'];
    public const HERO03_PAIRS=[['h03-fashion','h03-sport'],['h03-toys','h03-computing']];
    public static function hero03Tiles(): array {
        $base='/assets/img/portal/hero-art/category-';
        return [
            ['id'=>'h03-fashion','heading'=>'Moda','description'=>'Esplora','button'=>'Esplora','href'=>'/categorie/moda/?market=IT','image'=>$base.'moda.webp'],
            ['id'=>'h03-sport','heading'=>'Sport e tempo libero','description'=>'Esplora','button'=>'Esplora','href'=>'/categorie/sport/?market=IT','image'=>$base.'sport.webp'],
            ['id'=>'h03-toys','heading'=>'Giochi e giocattoli','description'=>'Esplora','button'=>'Esplora','href'=>'/categorie/giocattoli/?market=IT','image'=>$base.'giocattoli.webp'],
            ['id'=>'h03-computing','heading'=>'Informatica','description'=>'Esplora','button'=>'Esplora','href'=>'/categorie/informatica/?market=IT','image'=>$base.'informatica.webp'],
        ];
    }
    public static function allTileIds(): array {return array_merge(self::TILES,array_column(self::hero03Tiles(),'id'));}
    public static function creativeLabel(string $id): string {
        $map=['europe'=>'A','studio-tech'=>'B','seasonal-ideas'=>'C','black-friday'=>'D','tools'=>'A','h03-fashion'=>'B1','h03-sport'=>'B2','h03-toys'=>'C1','h03-computing'=>'C2','guides'=>'A','hero04-kitchen'=>'B','hero04-products'=>'C'];
        foreach(self::TILES as $index=>$tile)$map[$tile]=chr(65+$index);
        return $map[$id]??(str_starts_with($id,'custom-')?'X-'.strtoupper(substr($id,7)):$id);
    }
    public const TILE_ROUTES=['top-picks'=>'/offerte/','discount'=>'/offerte/','home'=>'/categorie/casa/','technology'=>'/categorie/elettronica/','kitchen'=>'/categorie/cucina/','wellness'=>'/categorie/casa/','beauty'=>'/categorie/bellezza/','gaming'=>'/categorie/gaming/'];
    public const HERO_SLOTS=['slide'=>'HERO-01','rail'=>'HERO-02','tools'=>'HERO-03','guides'=>'HERO-04','tools-left'=>'HERO-03A','tools-right'=>'HERO-03B'];
    /** HERO-04 built-ins have their own identities, never HERO-02 aliases. */
    public static function hero04Catalog(): array {
        return ['guides'=>['label'=>'A','id'=>'guides'], 'kitchen'=>['label'=>'B','id'=>'hero04-kitchen','image'=>'/assets/img/portal/hero-v323/home-kitchen-premium.webp'], 'products'=>['label'=>'C','id'=>'hero04-products']];
    }
    public static function hero04Fields(): array {return ['hero04_kitchen_description'=>100,'hero04_kitchen_cta'=>32,'hero04_products_cta'=>32,'hero04_products_source'=>80];}
    public static function hero04Text(string $key,string $lang,string $default): string {
        if(!isset(self::hero04Fields()[$key])||!in_array($lang,self::LANGS,true))return $default;
        try{return self::plain(self::editorialLocal()[$lang]['hero04'][$key]??null,self::hero04Fields()[$key]);}catch(InvalidArgumentException $e){return $default;}
    }
    public static function hero04KitchenDescription(string $lang): string {return ['it'=>'Elettrodomestici e accessori per la cucina.','en'=>'Kitchen appliances and accessories.','de'=>'Küchengeräte und Zubehör.','fr'=>'Appareils et accessoires de cuisine.','es'=>'Electrodomésticos y accesorios de cocina.','nl'=>'Keukenapparaten en accessoires.','pl'=>'Urządzenia i akcesoria kuchenne.'][$lang]??'Elettrodomestici e accessori per la cucina.';}
    public static function hero04ProductsCta(string $lang): string {return ['it'=>'Vedi tutto','en'=>'View all','de'=>'Alle ansehen','fr'=>'Tout voir','es'=>'Ver todo','nl'=>'Alles bekijken','pl'=>'Zobacz wszystko'][$lang]??'Vedi tutto';}

    public static function hero04SourceCatalog(string $market='IT'): array {
        require_once dirname(__DIR__).'/data/portal-taxonomy.php';
        $out=['__auto__'=>['label'=>'Selezione casuale automatica','kind'=>'auto','slug'=>'']];
        if(function_exists('df_portal_amazon_categories'))foreach(df_portal_amazon_categories('') as $category){
            $slug=(string)($category['slug']??'');$label=trim((string)($category['label']??''));
            if($slug!==''&&$label!=='')$out['categorie/'.$slug]=['label'=>'Categoria · '.$label,'kind'=>'categorie','slug'=>$slug];
        }
        if(in_array($market,['IT','UK','DE','FR','ES','NL','PL'],true)&&function_exists('df_portal_collection_groups'))foreach(df_portal_collection_groups() as $group)foreach((array)($group['links']??[]) as $link){
            $slug=(string)($link['slug']??'');$label=trim((string)($link['label']??''));
            if($slug!==''&&$label!=='')$out['collezioni/'.$slug]=['label'=>'Collezione · '.$label,'kind'=>'collezioni','slug'=>$slug];
        }
        return $out;
    }
    public static function hero04ProductsSource(string $lang,string $market='IT'): string {
        if(!in_array($lang,self::LANGS,true))return '__auto__';
        $value=self::editorialLocal()['_visual']['shared']['hero04_products_source']??null;
        $catalog=self::hero04SourceCatalog($market);
        return is_string($value)&&isset($catalog[$value])?$value:'__auto__';
    }
    public static function hero04Kitchen(string $lang,string $market): array {
        return ['title'=>df_portal_catalog_text(df_portal_editorial_t('Cucina e utensili',$lang),$lang),'description'=>self::hero04Text('hero04_kitchen_description',$lang,self::hero04KitchenDescription($lang)),'cta'=>self::hero04Text('hero04_kitchen_cta',$lang,df_portal_editorial_t('Esplora',$lang)), 'image'=>self::hero04Catalog()['kitchen']['image'],'alt'=>'','href'=>'/categorie/cucina/?market='.rawurlencode($market)];
    }
    public static function promotionCode(string $id): string {return 'PROMO-'.strtoupper($id);}
    // Visual overrides are global to a creative, never translated or tied to its current slot.
    public static function visualFields(): array {
        $out=array_fill_keys(array_map(static fn($n)=>'visual_rotation_hero0'.$n,[1,2,3,4]),40);foreach(['tile_top_picks','hero04_products'] as $id)foreach(['metric','gradient'] as $kind)$out['visual_'.$id.'_'.$kind]=40;
        foreach(array_merge(['slide','guides','tools','hero04_kitchen','hero04_products','hero03_b','hero03_c','seasonal'],array_map(static fn($id)=>'tile_'.str_replace('-','_',$id),self::TILES)) as $id)$out['visual_'.$id.'_enabled']=40;
        $out['visual_card_discount_offset']=40;foreach(self::cardFields()+self::cardPlacementFields() as $key=>$label)$out[$key]=40;foreach(array_merge(['slide','guides','tools'],array_map(static fn($id)=>'tile_'.str_replace('-','_',$id),self::allTileIds())) as $id)foreach(['shadow','palette','image','position','offset'] as $kind)$out['visual_'.$id.'_'.$kind]=40;foreach(['hero04_kitchen','hero04_products'] as $id)foreach(['shadow','palette','position','offset'] as $kind)$out['visual_'.$id.'_'.$kind]=40;return $out;
    }
    public static function isVisual(string $key): bool {return isset(self::visualFields()[$key]);}
    public static function visualKey(string $id,string $kind): string {return 'visual_'.str_replace('-','_',$id).'_'.$kind;}
    public static function visualImageLibrary(): array {
        return [
            'slide'=>['europe'=>'/assets/img/portal/mockup/it/hero-clean/main-orange.webp','studio-tech'=>'/assets/img/portal/creative-v321/hero-tech-portrait.webp','seasonal-ideas'=>'/assets/img/portal/creative-v321/hero-gifts-portrait.webp','black-friday'=>'/assets/img/portal/mockup/it/hero-clean/main-red.webp'],
            'tile'=>['top-picks'=>'/assets/img/portal/mockup/it/hero-portrait/top-picks-portrait.webp','discount'=>'/assets/img/portal/mockup/it/hero-portrait/discount-portrait.webp','home'=>'/assets/img/portal/mockup/it/hero-portrait/home-portrait.webp','technology'=>'/assets/img/portal/mockup/it/hero-portrait/technology-portrait.webp','kitchen'=>'/assets/img/portal/mockup/it/hero-portrait/kitchen-portrait.webp','wellness'=>'/assets/img/portal/mockup/it/hero-portrait/wellness-portrait.webp','studio-smart'=>'/assets/img/portal/creative-v321/feature-smart-portrait.webp','beauty'=>'/assets/img/portal/hero-art/category-bellezza.webp','gaming'=>'/assets/img/portal/hero-art/category-gaming.webp'],
            'mini'=>array_column(self::hero03Tiles(),'image','id'),
            'banner'=>['guides'=>'/assets/img/portal/mockup/it/feature/banner-guides.webp','tools'=>'/assets/img/portal/mockup/it/feature/banner-offers.webp','kitchen'=>'/assets/img/portal/hero-v323/home-kitchen-premium.webp'],
        ];
    }
    /** Browser-only external media: no HTTP request, DNS lookup or proxy on the server. */
    public static function externalImageUrl(mixed $value): ?string {
        if(!is_string($value)||strlen($value)>2048||!str_starts_with($value,'https://')||preg_match('/[\x00-\x20\x7f\\\\]/',$value)||!filter_var($value,FILTER_VALIDATE_URL))return null;
        $parts=parse_url($value);if(!is_array($parts)||isset($parts['user'],$parts['pass'])||isset($parts['user'])||isset($parts['pass'])||isset($parts['fragment'])||isset($parts['port'])&&$parts['port']!==443)return null;
        $host=strtolower($parts['host']??'');if(!preg_match('/\A(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}\z/D',$host)||preg_match('/\.(?:local|localhost|internal|lan|home|test|invalid|example)\z/i',$host))return null;
        return $value;
    }
    public static function externalVisualOptions(): array {
        $out=[];foreach((array)(self::editorialLocal()['_visual']??[]) as $slot)if(is_array($slot))foreach($slot as $key=>$value)if(is_string($key)&&str_ends_with($key,'_image')&&($url=self::externalImageUrl($value))!==null)$out[$url]='URL esterno · '.parse_url($url,PHP_URL_HOST);
        return $out;
    }
    public static function customVisualDirectory(): string {return __DIR__.'/editorial-media';}
    public static function customVisualToken(string $hash): string {return 'custom:'.$hash;}
    public static function customVisualUrl(string $hash): string {return '/hero-media.php?kind=editorial&id='.$hash;}
    public static function customVisualHash(mixed $value): ?string {
        return is_string($value)&&preg_match('/\Acustom:([a-f0-9]{64})\z/D',$value,$m)?$m[1]:null;
    }
    public static function customVisualPathByHash(string $hash): ?string {
        if(!preg_match('/\A[a-f0-9]{64}\z/D',$hash))return null;
        $file=self::customVisualDirectory().'/'.$hash.'.webp';
        return !is_link(self::customVisualDirectory())&&!is_link($file)&&is_file($file)&&is_readable($file)?$file:null;
    }
    public static function customVisualLabel(string $hash): string {return 'Immagine caricata · '.strtoupper(substr($hash,0,8));}
    public static function customVisualOptions(): array {
        $out=[];
        foreach(self::usedCustomVisualHashes() as $hash){if(self::customVisualPathByHash($hash)===null)continue;$out[self::customVisualToken($hash)]=self::customVisualLabel($hash);}return $out;
    }
    public static function customVisualMap(): array {
        $out=[];
        foreach(self::usedCustomVisualHashes() as $hash){if(self::customVisualPathByHash($hash)===null)continue;$out[self::customVisualToken($hash)]=self::customVisualUrl($hash);}return $out;
    }
    public static function usedCustomVisualHashes(): array {
        $local=self::editorialLocal();$found=[];
        $walker=static function(mixed $node) use (&$walker,&$found): void {
            if(!is_array($node))return;
            foreach($node as $value){
                if(is_array($value)){$walker($value);continue;}
                if(is_string($value)&&preg_match('/\Acustom:([a-f0-9]{64})\z/D',$value,$m))$found[$m[1]]=true;
            }
        };
        $walker($local['_visual']??[]);
        return array_keys(array_filter($found,static fn(bool $inUse): bool=>$inUse));
    }
    public static function customVisualInUse(string $hash): bool {return in_array($hash,self::usedCustomVisualHashes(),true);}
    public static function saveCustomVisualUpload(array $file,array &$created): string {
        require_once __DIR__.'/HeroCampaigns.php';
        $encoded=DF_HeroCampaigns::encodeUpload($file);$hash=hash('sha256',$encoded);$dir=self::customVisualDirectory();
        if(is_link($dir)||(!is_dir($dir)&&!mkdir($dir,0700,true)&&!is_dir($dir))||!is_writable($dir))throw new RuntimeException('Storage immagini non disponibile');
        $path=$dir.'/'.$hash.'.webp';
        if(self::customVisualPathByHash($hash)===null){
            if(file_exists($path)||is_link($path))throw new RuntimeException('Storage immagini non disponibile');
            $tmp=tempnam($dir,'.df-');if($tmp===false)throw new RuntimeException('Storage immagini non disponibile');
            try{if(file_put_contents($tmp,$encoded)!==strlen($encoded)||!chmod($tmp,0600)||!rename($tmp,$path))throw new RuntimeException('Scrittura immagine non riuscita');}
            finally{if(is_file($tmp))@unlink($tmp);}
            $created[]=$path;
        }
        return self::customVisualToken($hash);
    }
    public static function absorbEditorialUploads(array $input,array $files,array &$created): array {
        if(!isset($files['error'])||!is_array($files['error']))throw new InvalidArgumentException('Upload immagine non valido');
        foreach($files['error'] as $key=>$error){
            if($error===UPLOAD_ERR_NO_FILE)continue;
            if(!is_string($key)||!str_ends_with($key,'_image')||!isset(self::visualFields()[$key])||($input['actions'][$key]??null)!=='set')throw new InvalidArgumentException('Upload immagine non valido');
            if($error!==UPLOAD_ERR_OK)throw new InvalidArgumentException('Upload immagine non valido');
            $file=[];foreach(['name','type','tmp_name','error','size'] as $part){if(!is_array($files[$part]??null)||!array_key_exists($key,$files[$part])||!is_scalar($files[$part][$key]))throw new InvalidArgumentException('Upload immagine non valido');$file[$part]=$files[$part][$key];}
            $input[$key]=self::saveCustomVisualUpload($file,$created);

        }
        return $input;
    }
    public static function isCtaOffset(string $key): bool {return self::isVisual($key)&&str_ends_with($key,'_offset');}
    public static function ctaOffset(mixed $value): string {
        if(!is_string($value)||!preg_match('/\A(-?[0-9]{1,3}),(-?[0-9]{1,3})\z/D',$value,$m)||abs((int)$m[1])>300||abs((int)$m[2])>300)throw new InvalidArgumentException('Coordinate CTA non valide (da -300 a 300 px)');
        return (int)$m[1].','.(int)$m[2];
    }
    public static function ctaPositions(): array {return ['default'=>'Posizione originale','top'=>'In alto','bottom'=>'In basso','left'=>'A sinistra','right'=>'A destra'];}
    public static function visualChoices(string $key,bool $includeStored=true): array {
        if(!self::isVisual($key))return [];
        if(str_ends_with($key,'_metric'))return ['default'=>'Solo prezzo','discount'=>'Solo sconto (prezzo se assente)','both'=>'Prezzo + sconto','none'=>'Nessuno'];
        if(str_ends_with($key,'_gradient'))return self::gradientChoices();
        if(isset(self::cardPlacementFields()[$key]))return self::cardPlacementChoices($key);
        if(str_ends_with($key,'_enabled')||isset(self::cardFields()[$key]))return ['default'=>'Attiva','off'=>'Disattiva'];
        if(str_ends_with($key,'_position'))return self::ctaPositions();
        if(str_starts_with($key,'visual_rotation_'))return ['default'=>'Casuale nella stessa HERO','ordered'=>'Ordine del catalogo'];
        if(str_ends_with($key,'_shadow'))return ['default'=>'Stile originale','off'=>'Nessuna ombra','soft'=>'Ombra morbida','strong'=>'Ombra intensa'];
        if(str_ends_with($key,'_palette'))return ['default'=>'Stile originale','white'=>'Bianco / arancio scuro','orange'=>'Arancio scuro / bianco','navy'=>'Blu notte / bianco','black'=>'Nero / bianco','cream'=>'Crema / blu notte'];
        $type=str_starts_with($key,'visual_slide_')?'slide':(str_starts_with($key,'visual_tile_h03_')?'mini':(str_starts_with($key,'visual_tile_')?'tile':'banner'));
        $labels=['europe'=>'Confronto Europa','studio-tech'=>'Tecnologia','seasonal-ideas'=>'Idee regalo','black-friday'=>'Black Friday','top-picks'=>'Scelte top','discount'=>'Risparmio','home'=>'Casa','technology'=>'Tecnologia smart','kitchen'=>'Cucina','wellness'=>'Benessere','studio-smart'=>'Ricerca','beauty'=>'Bellezza','gaming'=>'Gaming','guides'=>'Guide','tools'=>'Strumenti'];
        $library=self::visualImageLibrary()[$type];
        if($key==='visual_tools_image')$library=array_intersect_key($library,['tools'=>true]);
        if($key==='visual_guides_image')$library=array_intersect_key($library,['guides'=>true,'kitchen'=>true]);
        $out=['default'=>'Immagine originale'];foreach($library as $id=>$path)$out[$id]=$type==='mini'?self::creativeLabel($id):($labels[$id]??$id);if($includeStored&&str_ends_with($key,'_image'))$out+=self::customVisualOptions()+self::externalVisualOptions();return $out;
    }
    public static function cardFields(): array {return ['visual_card_brand'=>'Marca','visual_card_savings'=>'Risparmio monetario','visual_card_availability'=>'Disponibilità','visual_card_prime'=>'Condizioni Prime','visual_card_countdown'=>'Scadenza offerta','visual_card_claimed'=>'Percentuale riscattata','visual_card_compare'=>'Confronto europeo','visual_card_condition'=>'Condizione','visual_card_unit'=>'Prezzo per unità','visual_card_basis'=>'Tipo prezzo di riferimento'];}
    /** Shared, closed-enumeration layout; existing visibility overrides remain independent. */
    public static function cardPlacementDefaults(): array {return ['discount'=>'image-1-left','deal'=>'top-1-full','brand'=>'top-2-full','unit'=>'after-1-full','condition'=>'after-2-full','availability'=>'after-3-full','prime'=>'after-4-full','countdown'=>'after-5-full','claimed'=>'after-6-full','reviews'=>'before-1-full'];}
    public static function cardPlacementFields(): array {
        $out=[];foreach(self::cardPlacementDefaults() as $key=>$position)$out['visual_card_layout_'.$key]='Posizione · '.(match($key){'deal'=>'Badge offerta','discount'=>'Badge sconto','reviews'=>'Valutazione e recensioni',default=>self::cardFields()['visual_card_'.$key]});return $out;
    }
    public static function cardPlacementChoices(string $key=''): array {
        $out=['default'=>'Posizione originale'];foreach(['top'=>'Sopra titolo','before'=>'Prima del prezzo','after'=>'Dopo il prezzo'] as $zone=>$label)for($row=1;$row<=10;$row++)foreach(['left'=>'Sinistra','right'=>'Destra','full'=>'Riga intera']+array_combine(array_map(static fn($n)=>'c'.$n,range(1,10)),array_map(static fn($n)=>'Elemento '.$n,range(1,10))) as $side=>$sideLabel)$out["$zone-$row-$side"]="$label · $row · $sideLabel";if($key==='visual_card_layout_discount')$out+=['image-1-left'=>'Immagine · angolo inferiore sinistro','image-1-right'=>'Immagine · angolo inferiore destro'];return $out;
    }
    public static function cardPlacement(string $key,bool $demo=false): string {
        $default=self::cardPlacementDefaults()[$key]??'after-8-full';$v=$demo?'default':self::visualValue('card','layout_'.$key);return $v==='default'?$default:$v;
    }
    public static function cardEnabled(string $field): bool {return self::visualValue('card',$field)!=='off';}
    public static function creativeEnabled(string $id,string $slide='europe'): bool {return self::visualValue($id,'enabled',$slide)!=='off';}
    public static function gradientChoices(): array {return ['default'=>'Automatico · 3 giorni (predefinito)','auto3'=>'Rotazione ogni 3 giorni','auto5'=>'Rotazione ogni 5 giorni','ruby'=>'Rubino','ocean'=>'Blu oceano','emerald'=>'Smeraldo','violet'=>'Viola','sunset'=>'Arancio tramonto','teal'=>'Petrolio'];}
    public static function gradientResolved(string $mode,string $id,?DateTimeImmutable $day=null): string {
        if($mode==='default')$mode='auto3';
        if(!in_array($mode,['auto3','auto5'],true))return isset(self::gradientChoices()[$mode])?$mode:'default';
        $day=($day??new DateTimeImmutable('now',new DateTimeZone('Europe/Rome')))->setTimezone(new DateTimeZone('Europe/Rome'));
        $days=(int)(new DateTimeImmutable($day->format('Y-m-d'),new DateTimeZone('UTC')))->format('U')/86400;
        $colors=['ruby','ocean','emerald','violet','sunset','teal'];$offset=$id==='hero04-products'?3:0;
        return $colors[((int)floor($days/($mode==='auto3'?3:5))+$offset)%count($colors)];
    }
    public static function gradientAttributes(string $id): string {return ' data-df-product-gradient="'.self::gradientResolved(self::visualValue($id,'gradient'),$id).'"';}
    /** Global rotation preferences, independent of language and selected creative. */
    public static function heroRotation(string $slot): string {
        $key='visual_rotation_'.strtolower(str_replace('-','',$slot));
        $v=self::editorialLocal()['_visual']['shared'][$key]??'default';
        return is_string($v)&&array_key_exists($v,self::visualChoices($key))?$v:'default';
    }
    /** Single source for built-in bottom variants; custom rows use the campaign catalog. */
    public static function bottomVariants(string $slot,array $tileIds,bool $hasProducts): array {
        $out=[];
        if($slot==='HERO-03'){
            $out=[];if(self::creativeEnabled('tools'))$out[]=[];foreach(self::HERO03_PAIRS as $i=>$pair)if(self::creativeEnabled($i===0?'hero03_b':'hero03_c'))$out[]=$pair;
        }elseif($slot==='HERO-04'){
            $out=array_keys(array_filter(self::hero04Catalog(),static fn($row)=>self::creativeEnabled($row['id'])));
            // Products remains a creative even without three valid cached products; editorial fallback is rendered. 
        }
        return $out;
    }
    public static function visualValue(string $id,string $kind,string $slide='europe'): string {
        $key=self::visualKey($id,$kind);if(!self::isVisual($key)||($id==='slide'&&!in_array($slide,self::SLIDES,true)))return 'default';
        $v=self::editorialLocal();foreach(self::editorialPath('it',$slide,$key) as $part)$v=is_array($v)?($v[$part]??null):null;
        if(self::isCtaOffset($key)){try{return self::ctaOffset($v);}catch(InvalidArgumentException $e){return '0,0';}}
        if(str_ends_with($key,'_image')&&self::externalImageUrl($v)!==null)return $v;
        if(str_ends_with($key,'_image')&&($hash=self::customVisualHash($v))!==null)return self::customVisualPathByHash($hash)!==null?(string)$v:'default';
        return is_string($v)&&array_key_exists($v,self::visualChoices($key))?$v:'default';
    }
    public static function visualImage(string $id,string $fallback,string $slide='europe'): string {
        $type=$id==='slide'?'slide':(str_starts_with($id,'tile_h03-')?'mini':(str_starts_with($id,'tile_')?'tile':'banner'));
        $value=self::visualValue($id,'image',$slide);if(self::externalImageUrl($value)!==null)return $value;$hash=self::customVisualHash($value);
        if($hash!==null&&self::customVisualPathByHash($hash)!==null)return self::customVisualUrl($hash);
        return self::visualImageLibrary()[$type][$value]??$fallback;
    }
    public static function visualAttributes(string $id,string $slide='europe'): string {
        // Every value comes from a closed enumeration, not arbitrary CSS or HTML.
        return ' data-df-text-shadow="'.self::visualValue($id,'shadow',$slide).'" data-df-cta-palette="'.self::visualValue($id,'palette',$slide).'" data-df-cta-position="'.self::visualValue($id,'position',$slide).'" data-df-cta-offset="'.self::visualValue($id,'offset',$slide).'"';
    }
    public static function tileFields(): array {
        $out=[];foreach(self::allTileIds() as $id)foreach(['heading'=>48,'description'=>100,'button'=>32,'href'=>self::LINK_MAX] as $key=>$max)$out['tile_'.str_replace('-','_',$id).'_'.$key]=$max;return $out;
    }
    public static function tileKey(string $id,string $key): string {return 'tile_'.str_replace('-','_',$id).'_'.$key;}
    public static function tileDefaultLink(array $tile): string {return isset(self::TILE_ROUTES[$tile['id']??''])?self::TILE_ROUTES[$tile['id']].'?market={market}':str_replace('market=IT','market={market}',$tile['href']??'/');}
    public static function tileOverride(string $id,string $lang,string $field): ?string {
        $k=self::tileKey($id,$field);$max=self::tileFields()[$k]??null;if($max===null||!in_array($lang,self::LANGS,true))return null;
        try{return self::fieldValue($k,self::editorialLocal()[$lang]['tiles'][$k]??null,$max);}catch(InvalidArgumentException $e){return null;}
    }
    public const LINK_MAX=512;
    public const BANNER_LIMITS=['title'=>48,'description'=>100,'cta'=>32];
    public static function bannerFields(): array {
        $fields=[];foreach(self::BANNER_ROUTES as $id)foreach(self::BANNER_LIMITS as $key=>$max)$fields['banner_'.$id.'_'.$key]=$max;return $fields;
    }
    public static function cardTextFields(): array {return ['card_buy_text'=>60,'card_compare_text'=>60];}
    public static function cardTextDefault(string $key,string $lang): string {
        $labels=[
            'card_buy_text'=>['it'=>'Vedi su Amazon','en'=>'View on Amazon','de'=>'Auf Amazon ansehen','fr'=>'Voir sur Amazon','es'=>'Ver en Amazon','nl'=>'Bekijk op Amazon','pl'=>'Zobacz na Amazon'],
            'card_compare_text'=>['it'=>'Confronta il prezzo in Europa','en'=>'Compare the price in Europe','de'=>'Preis in Europa vergleichen','fr'=>'Comparer le prix en Europe','es'=>'Comparar el precio en Europa','nl'=>'Vergelijk de prijs in Europa','pl'=>'Porównaj cenę w Europie'],
        ];return $labels[$key][$lang]??$labels[$key]['it']??'';
    }
    public static function cardText(string $key,string $lang,bool $demo=false): string {
        $default=self::cardTextDefault($key,$lang);if($demo||!isset(self::cardTextFields()[$key]))return $default;
        try{return self::plain(self::editorialLocal()[$lang]['card'][$key]??null,self::cardTextFields()[$key]);}catch(InvalidArgumentException $e){return $default;}
    }
    public static function sharedFields(): array {return self::cardTextFields()+array_fill_keys(array_keys(self::SECTIONS),240)+array_fill_keys(array_keys(self::SECTION_CTAS),32)+self::bannerFields()+self::tileFields()+self::hero04Fields()+array_fill_keys(array_keys(self::SECTION_LINKS),self::LINK_MAX)+['banner_guides_href'=>self::LINK_MAX,'banner_tools_href'=>self::LINK_MAX];}
    public static function fields(): array {return self::TEXTS+['href'=>self::LINK_MAX]+self::sharedFields()+self::visualFields();}
    public static function editorialPath(string $lang,string $slide,string $key): array {
        if($key==='hero04_products_source')return ['_visual','shared',$key];
        if(self::isVisual($key))return ['_visual',str_starts_with($key,'visual_slide_')?$slide:'shared',$key];
        if($key==='announcement')return [$lang,$key];
        if(isset(self::cardTextFields()[$key]))return [$lang,'card',$key];
        if(isset(self::SECTIONS[$key])||isset(self::SECTION_CTAS[$key])||isset(self::SECTION_LINKS[$key]))return [$lang,'sections',$key];
        if(isset(self::bannerFields()[$key])||in_array($key,['banner_guides_href','banner_tools_href'],true))return [$lang,'banners',$key];
        if(isset(self::hero04Fields()[$key]))return [$lang,'hero04',$key];
        if(isset(self::tileFields()[$key]))return [$lang,'tiles',$key];
        return [$lang,'slides',$slide,$key];
    }
    private static function updateField(array &$data,array $path,string $mode,?string $value): void {
        $key=array_pop($path);$node=&$data;
        foreach($path as $part){
            if(!array_key_exists($part,$node)){if($mode==='reset')return;$node[$part]=[];}
            if(!is_array($node[$part]))throw new InvalidArgumentException('Struttura locale non valida');
            $node=&$node[$part];
        }
        if($mode==='reset')unset($node[$key]);else $node[$key]=$value;
    }
    /** Effective published defaults from the same distributed catalogs; never reads private values. */
    public static function editorialDefaults(): array {
        require_once dirname(__DIR__).'/bootstrap.php';
        require_once dirname(__DIR__).'/i18n/portal-controller.php';
        $page=require dirname(__DIR__).'/content/portal/it.php';
        $catalog=df_portal_locales();$out=[];
        foreach(self::LANGS as $lang)foreach($page['hero_slides'] as $slide){
            $id=$slide['id'];if(!in_array($id,self::SLIDES,true))continue;
            $entry=['announcement'=>$catalog[$lang]['announcement']];
            foreach(self::cardTextFields() as $key=>$max)$entry[$key]=self::cardTextDefault($key,$lang);
            foreach(['heading','description','button'] as $key){
                $v=df_portal_catalog_text(df_portal_editorial_t($slide[$key],$lang),$lang);
                if($key!=='button')$v=df_portal_catalog_text(df_portal_editorial_t($v,$lang),$lang);
                // Existing catalog line breaks are layout markup, never editable HTML.
                $entry[$key]=str_replace('<br>',' ',$v);
            }
            $entry['href']=str_replace('market=IT','market={market}',$slide['href']);
            foreach(self::SECTION_LINKS as $key=>$href)$entry[$key]=$key==='guides_href'&&$lang!=='it'?'/blog/?lang='.(in_array($lang,['nl','pl'],true)?'en':$lang):$href;
            foreach(self::SECTIONS+self::SECTION_CTAS as $key=>$catalogKey)$entry[$key]=$catalog[$lang][$catalogKey];
            foreach($page['hero_bottom'] as $banner){$bannerId=self::BANNER_ROUTES[$banner['href']]??null;if($bannerId===null)continue;foreach(self::BANNER_LIMITS as $key=>$max)$entry['banner_'.$bannerId.'_'.$key]=df_portal_catalog_text(df_portal_editorial_t($banner[$key],$lang),$lang);$entry['banner_'.$bannerId.'_href']=str_replace('market=IT','market={market}',$banner['href']);}
            foreach(array_merge($page['hero_tiles'],self::hero03Tiles()) as $tile){foreach(['heading','description','button'] as $key){$v=df_portal_catalog_text(df_portal_editorial_t($tile[$key],$lang),$lang);if($key==='button')$v=df_portal_catalog_text($v,$lang);$entry[self::tileKey($tile['id'],$key)]=str_replace('<br>',' ',$v);}$entry[self::tileKey($tile['id'],'href')]=self::tileDefaultLink($tile);}
            $entry['hero04_kitchen_description']=self::hero04KitchenDescription($lang);
            $entry['hero04_kitchen_cta']=df_portal_editorial_t('Esplora',$lang);
            $entry['hero04_products_cta']=self::hero04ProductsCta($lang);
            $entry['hero04_products_source']='__auto__';
            $entry+=array_fill_keys(array_keys(self::visualFields()),'default');foreach(self::visualFields() as $key=>$max)if(self::isCtaOffset($key))$entry[$key]='0,0';
            $out[$lang.'|'.$id]=$entry;
        }
        return $out;
    }
    public static function sectionDescription(string $id,string $lang,string $default): string {
        $key=self::SECTION_IDS[$id]??null;if($key===null||!in_array($lang,self::LANGS,true))return $default;
        $local=self::editorialLocal();
        try{return self::plain($local[$lang]['sections'][$key]??null,240);}catch(InvalidArgumentException $e){return $default;}
    }
    public static function sectionCta(string $id,string $lang,string $default): string {
        $descriptionKey=self::SECTION_IDS[$id]??null;if($descriptionKey===null||!in_array($lang,self::LANGS,true))return $default;
        $key=str_replace('_description','_cta',$descriptionKey);$local=self::editorialLocal();
        try{return self::plain($local[$lang]['sections'][$key]??null,32);}catch(InvalidArgumentException $e){return $default;}
    }
    public static function banner(array $banner,string $lang): array {
        $id=self::BANNER_ROUTES[$banner['href']??'']??null;if($id===null||!in_array($lang,self::LANGS,true))return $banner;
        $local=self::editorialLocal();foreach(self::BANNER_LIMITS as $key=>$max){try{$banner[$key]=self::plain($local[$lang]['banners']['banner_'.$id.'_'.$key]??null,$max);}catch(InvalidArgumentException $e){}}
        return $banner;
    }
    public static function isLink(string $key): bool {return $key==='href'||(isset(self::tileFields()[$key])&&str_ends_with($key,'_href'))||isset(self::SECTION_LINKS[$key])||in_array($key,['banner_guides_href','banner_tools_href'],true);}
    public static function allowsExternalLink(string $key): bool {return self::isLink($key);}
    /** Public editorial destinations; optional external HTTPS links for explicitly authorized CTA fields. */
    public static function externalCtaUrl(mixed $value): ?string {
        if(!is_string($value)||strlen($value)>self::LINK_MAX||preg_match('/[{}<>"\x27]/',$value))return null;
        $parts=parse_url($value);if(!is_array($parts))return null;
        $base=explode('#',$value,2)[0];if(self::externalImageUrl($base)===null)return null;
        // Same-site absolute links must use the existing public-path allowlist instead.
        if(strtolower($parts['host']??'')==='dealfinder.altervista.org')return null;
        return $value;
    }
    public static function link(mixed $value,bool $allowExternal=false): string {
        if(!is_string($value)||strlen($value)>self::LINK_MAX||$value===''||preg_match('/[\x00-\x20\x7f<>"\\\\]/',$value))throw new InvalidArgumentException('Link non valido');
        $resolved=str_replace('market={market}','market=IT',$value);
        if(str_contains($resolved,'{')||str_contains($resolved,'}')||preg_match('/%(?![0-9a-fA-F]{2})|%(?:0[0-9a-f]|1[0-9a-f]|7f|5c)/i',$resolved))throw new InvalidArgumentException('Link non valido');
        if($allowExternal&&self::externalCtaUrl($value)!==null)return $value;
        if(!preg_match('~\A/(?:(?:search|compare|hub|offerte|blog|natale)/|(?:categorie|collezioni)/(?:[a-z0-9-]+/)?)?(?:\?[A-Za-z0-9%._\~!$&()*+,;=:@/?-]*)?(?:#[A-Za-z0-9_-]+)?\z~D',$resolved))throw new InvalidArgumentException($allowExternal?'Usare un percorso pubblico DealFinder o un URL HTTPS esterno valido':'Usare un percorso pubblico DealFinder');
        return $value;
    }
    public static function fieldValue(string $key,mixed $value,int $max,bool $includeStored=true): string {if(self::isCtaOffset($key))return self::ctaOffset($value);if($key==='hero04_products_source'){if(!is_string($value)||!isset(self::hero04SourceCatalog('IT')[$value]))throw new InvalidArgumentException('Sorgente HERO-04 non valida');return $value;}if(self::isVisual($key)){if(str_ends_with($key,'_image')&&self::externalImageUrl($value)!==null)return $value;if(str_ends_with($key,'_image')&&($hash=self::customVisualHash($value))!==null&&self::customVisualPathByHash($hash)!==null)return (string)$value;if(!is_string($value)||!array_key_exists($value,self::visualChoices($key,$includeStored)))throw new InvalidArgumentException('Opzione grafica non valida');return $value;}return self::isLink($key)?self::link($value,self::allowsExternalLink($key)):self::plain($value,$max);}
    public static function linkOverride(string $lang,string $slide,string $key,string $default,string $market): string {
        if(!in_array($lang,self::LANGS,true)||!in_array($slide,self::SLIDES,true)||!self::isLink($key))return $default;
        $value=self::editorialLocal();foreach(self::editorialPath($lang,$slide,$key) as $part){if(!is_array($value)||!array_key_exists($part,$value))return $default;$value=$value[$part];}
        try{$url=self::link($value,self::allowsExternalLink($key));return self::externalCtaUrl($url)!==null?$url:str_replace('market={market}','market='.rawurlencode($market),$url);}catch(InvalidArgumentException $e){return $default;}
    }
    public static function sectionLink(string $id,string $lang,string $default,string $market): string {
        $key=self::SECTION_IDS[$id]??null;return $key===null?$default:self::linkOverride($lang,'europe',str_replace('_description','_href',$key),$default,$market);
    }
    public static function bannerLink(array $banner,string $lang,string $default,string $market): string {
        $id=self::BANNER_ROUTES[$banner['href']??'']??null;return $id===null?$default:self::linkOverride($lang,'europe','banner_'.$id.'_href',$default,$market);
    }
    private static function editorialLocal(): array {static $local=null;return $local??=self::load('editorial');}
    public static function plain(mixed $v,int $max): string {
        if(!is_string($v)||!preg_match('//u',$v)||preg_match('/[\x00-\x1f\x7f<>]/u',$v)||preg_match_all('/./us',$v)>$max||trim($v)!==$v||$v==='')throw new InvalidArgumentException('Testo non valido');return $v;
    }
    public static function change(string $kind,array $data,array $input): array {
        if($kind==='forward'){
            if(array_diff(array_keys($input),array_merge(array_keys(self::FORWARD_NUMS),['enabled','loader_enabled','default_locale'])))throw new InvalidArgumentException();
            $shareKeys=['search_percent','compare_percent','portal_percent'];$shares=array_filter(array_intersect_key($input,array_flip($shareKeys)),static fn($v)=>$v!=='');if($shares&&count($shares)!==3)throw new InvalidArgumentException('Inserire tutte le percentuali');
            foreach($input as $k=>$v){if($v==='')continue;if(isset(self::FORWARD_NUMS[$k])){[$min,$max]=self::FORWARD_NUMS[$k];if(!is_string($v)||!preg_match('/^(0|[1-9][0-9]{0,4})$/D',$v)||(int)$v<$min||(int)$v>$max)throw new InvalidArgumentException();$data[$k]=(int)$v;}elseif($k==='default_locale'){if(!in_array($v,self::LANGS,true))throw new InvalidArgumentException();$data[$k]=$v;}else{if(!in_array($v,['0','1'],true))throw new InvalidArgumentException();$data[$k]=$v==='1';}}
            if($shares&&array_sum(array_intersect_key($data,array_flip($shareKeys)))!==100)throw new InvalidArgumentException('La somma deve essere 100');
        }elseif($kind==='editorial'){
            if(array_diff(array_keys($input),array_merge(['lang','slide','reset','actions'],array_keys(self::fields()))))throw new InvalidArgumentException();
            $lang=$input['lang']??'';$slide=$input['slide']??'';if(!in_array($lang,self::LANGS,true)||!in_array($slide,self::SLIDES,true))throw new InvalidArgumentException();
            if(array_key_exists('actions',$input)){
                $actions=$input['actions'];$fields=self::fields();
                if(isset($input['reset'])||!is_array($actions)||array_diff(array_keys($actions),array_keys($fields)))throw new InvalidArgumentException();
                foreach($actions as $k=>$mode){
                    if(!in_array($mode,['keep','set','reset'],true))throw new InvalidArgumentException();
                    if($mode==='keep')continue;
                    $value=$mode==='set'?self::fieldValue($k,$input[$k]??null,$fields[$k]):null;
                    $path=self::editorialPath($lang,$slide,$k);
                    if($mode==='set'&&str_ends_with($k,'_image')&&(self::customVisualHash($value)!==null||self::externalImageUrl($value)!==null)){
                        // A newly selected upload must remain independent of other integrated creatives.
                        foreach((array)($data['_visual']??[]) as $slot=>$slotFields)if(is_array($slotFields))foreach($slotFields as $other=>$stored){if($stored===$value&&[$slot,$other]!==[$path[1],$path[2]])throw new InvalidArgumentException('Immagine già utilizzata in un’altra creatività');}
                    }
                    self::updateField($data,$path,$mode,$value);
                }
                // Preserve the mosaic: at least one regular built-in per slot must remain active.
                $sets=[array_map(static fn($s)=>['visual_slide_enabled',$s],self::SLIDES),array_map(static fn($id)=>[self::visualKey('tile_'.$id,'enabled'),'europe'],self::TILES),[['visual_tools_enabled','europe'],['visual_hero03_b_enabled','europe'],['visual_hero03_c_enabled','europe']],[['visual_guides_enabled','europe'],['visual_hero04_kitchen_enabled','europe'],['visual_hero04_products_enabled','europe']]];
                foreach($sets as $set){$active=false;foreach($set as [$key,$s]){ $v=$data;foreach(self::editorialPath('it',$s,$key) as $p)$v=is_array($v)?($v[$p]??null):null;if($v!=='off'){$active=true;break;}}if(!$active)throw new InvalidArgumentException('Mantenere almeno una creatività integrata attiva per ogni HERO');}
                return $data;
            }
            if(array_intersect(array_keys($input),array_keys(self::sharedFields()+self::visualFields()+['href'=>self::LINK_MAX]))||!in_array($input['reset']??'',['','1'],true))throw new InvalidArgumentException();
            foreach(self::TEXTS as $k=>$max){$v=$input[$k]??'';if($v===''){if(($input['reset']??'')==='1'){if($k==='announcement')unset($data[$lang]['announcement']);else unset($data[$lang]['slides'][$slide][$k]);}continue;}if($k==='announcement')$data[$lang][$k]=self::plain($v,$max);else $data[$lang]['slides'][$slide][$k]=self::plain($v,$max);}
        }else throw new InvalidArgumentException();return $data;
    }
    public static function load(string $kind): array {
        $file=self::FILES[$kind]??null;if(!$file)return [];
        if($kind==='editorial'){require_once dirname(__DIR__).'/services/SettingsRuntime.php';if(DF_SettingsRuntime::cmsActive())return DF_SettingsRuntime::cmsOverrides('editorial');}
        $p=DF_ConfigLocator::privatePath($file);
        if($kind==='forward'){
            require_once dirname(__DIR__).'/services/SettingsRuntime.php';
            if(DF_SettingsRuntime::active('forward')){
                $v=$p===null?[]:require $p;if(!is_array($v))throw new RuntimeException('Invalid residual forward settings');
                return DF_SettingsRuntime::overrides('forward',$v);
            }
        }
        if(!$p)return [];try{$v=require $p;return is_array($v)?$v:[];}catch(Throwable $e){return [];}
    }
    public static function forward(array $base,array $local): array {
        $keys=array_merge(array_keys(self::FORWARD_NUMS),['enabled','loader_enabled','default_locale']);$input=[];
        foreach(array_intersect_key($local,array_flip($keys)) as $k=>$v){if(isset(self::FORWARD_NUMS[$k])&&!is_int($v))return $base;if(in_array($k,['enabled','loader_enabled'],true)&&!is_bool($v))return $base;$input[$k]=is_bool($v)?($v?'1':'0'):(is_int($v)?(string)$v:$v);}
        try{return array_replace($base,self::change('forward',[],$input));}catch(Throwable $e){return $base;}
    }
    public static function editorial(string $lang,?string $slide=null): array {
        $local=self::editorialLocal();$src=$slide===null?($local[$lang]??[]):($local[$lang]['slides'][$slide]??[]);if(!is_array($src)||!in_array($lang,self::LANGS,true)||($slide!==null&&!in_array($slide,self::SLIDES,true)))return [];
        $out=[];foreach(self::TEXTS as $k=>$max){if(($slide===null)!==($k==='announcement')||!isset($src[$k]))continue;try{$out[$k]=self::plain($src[$k],$max);}catch(Throwable $e){}}return $out;
    }
}
