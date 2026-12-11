<?php
declare(strict_types=1);
/** Central taxonomy of Amazon.it categories and curated Amazon.it deal links.
 * Category thumbnail photos are editorial, not Amazon product images.
 * Do not infer API support for Amazon deal bubble-id collections.
 */
function df_portal_amazon_categories(string $creative): array {
    return [
        ['slug'=>'elettronica','label'=>'Elettronica','amazon_index'=>'Electronics','code'=>'electronics','keywords'=>'electronics','image'=>$creative . 'categories-no-text/electronics.webp','popular'=>true],
        ['slug'=>'moda','label'=>'Moda','amazon_index'=>'Fashion','code'=>'fashion','keywords'=>'moda abbigliamento','image'=>$creative . 'categories-no-text/fashion.webp','popular'=>true],
        ['slug'=>'casa','label'=>'Casa e cucina','amazon_index'=>'HomeAndKitchen','code'=>'kitchen','keywords'=>'casa arredamento','image'=>$creative . 'categories-no-text/home.webp','popular'=>true],
        ['slug'=>'cucina','label'=>'Cucina e utensili','amazon_index'=>'HomeAndKitchen','code'=>'kitchen','keywords'=>'utensili cucina','image'=>$creative . 'categories-no-text/kitchen.webp','popular'=>true],
        ['slug'=>'sport','label'=>'Sport e tempo libero','amazon_index'=>'SportsAndOutdoors','code'=>'sporting','keywords'=>'sport fitness','image'=>$creative . 'categories-no-text/fitness.webp','popular'=>true],
        ['slug'=>'giocattoli','label'=>'Giochi e giocattoli','amazon_index'=>'ToysAndGames','code'=>'toys','keywords'=>'giocattoli bambini','image'=>$creative . 'categories-no-text/toys.webp','popular'=>true],
        ['slug'=>'gaming','label'=>'Videogiochi','amazon_index'=>'VideoGames','code'=>'videogames','keywords'=>'gaming videogiochi','image'=>$creative . 'categories-no-text/gaming.webp','popular'=>true],
        ['slug'=>'bellezza','label'=>'Bellezza','amazon_index'=>'Beauty','code'=>'beauty','keywords'=>'bellezza prodotti','image'=>$creative . 'categories-no-text/beauty.webp','popular'=>true],
        ['slug'=>'abbigliamento','label'=>'Abbigliamento','amazon_index'=>'Apparel','code'=>'aps','keywords'=>'abbigliamento uomo donna','image'=>'/assets/img/portal/category-editorial/abbigliamento.webp','popular'=>false],
        ['slug'=>'elettrodomestici','label'=>'Grandi elettrodomestici','amazon_index'=>'Appliances','code'=>'aps','keywords'=>'lavatrice frigorifero','image'=>'/assets/img/portal/category-editorial/elettrodomestici.webp','popular'=>false],
        ['slug'=>'auto-moto','label'=>'Auto e moto','amazon_index'=>'Automotive','code'=>'aps','keywords'=>'accessori auto moto','image'=>'/assets/img/portal/category-editorial/auto-moto.webp','popular'=>false],
        ['slug'=>'prima-infanzia','label'=>'Prima infanzia','amazon_index'=>'Baby','code'=>'aps','keywords'=>'prima infanzia neonato','image'=>'/assets/img/portal/category-editorial/prima-infanzia.webp','popular'=>false],
        ['slug'=>'libri','label'=>'Libri','amazon_index'=>'Books','code'=>'aps','keywords'=>'libri bestseller','image'=>'/assets/img/portal/category-editorial/libri.webp','popular'=>false],
        ['slug'=>'informatica','label'=>'Informatica','amazon_index'=>'Computers','code'=>'aps','keywords'=>'computer notebook accessori','image'=>'/assets/img/portal/category-editorial/informatica.webp','popular'=>false],
        ['slug'=>'musica-digitale','label'=>'Musica digitale','amazon_index'=>'DigitalMusic','code'=>'aps','keywords'=>'musica digitale','image'=>'/assets/img/portal/category-editorial/musica-digitale.webp','popular'=>false],
        ['slug'=>'libri-stranieri','label'=>'Libri in altre lingue','amazon_index'=>'ForeignBooks','code'=>'aps','keywords'=>'libri lingua straniera','image'=>'/assets/img/portal/category-editorial/libri-stranieri.webp','popular'=>false],
        ['slug'=>'giardino','label'=>'Giardino e giardinaggio','amazon_index'=>'GardenAndOutdoor','code'=>'aps','keywords'=>'giardino giardinaggio','image'=>'/assets/img/portal/category-editorial/giardino.webp','popular'=>false],
        ['slug'=>'buoni-regalo','label'=>'Buoni regalo','amazon_index'=>'GiftCards','code'=>'aps','keywords'=>'buono regalo','image'=>'/assets/img/portal/category-editorial/buoni-regalo.webp','popular'=>false],
        ['slug'=>'alimentari','label'=>'Alimentari e cura della casa','amazon_index'=>'GroceryAndGourmetFood','code'=>'aps','keywords'=>'prodotti alimentari','image'=>'/assets/img/portal/category-editorial/alimentari.webp','popular'=>false],
        ['slug'=>'handmade','label'=>'Handmade','amazon_index'=>'Handmade','code'=>'aps','keywords'=>'oggetti artigianali','image'=>'/assets/img/portal/category-editorial/handmade.webp','popular'=>false],
        ['slug'=>'cura-persona','label'=>'Salute e cura della persona','amazon_index'=>'HealthPersonalCare','code'=>'aps','keywords'=>'cura persona','image'=>'/assets/img/portal/category-editorial/cura-persona.webp','popular'=>false],
        ['slug'=>'industria','label'=>'Industria e scienza','amazon_index'=>'Industrial','code'=>'aps','keywords'=>'strumenti laboratorio','image'=>'/assets/img/portal/category-editorial/industria.webp','popular'=>false],
        ['slug'=>'gioielli','label'=>'Gioielli','amazon_index'=>'Jewelry','code'=>'aps','keywords'=>'gioielli collane','image'=>'/assets/img/portal/category-editorial/gioielli.webp','popular'=>false],
        ['slug'=>'kindle','label'=>'Kindle Store','amazon_index'=>'KindleStore','code'=>'aps','keywords'=>'ebook kindle','image'=>'/assets/img/portal/category-editorial/kindle.webp','popular'=>false],
        ['slug'=>'illuminazione','label'=>'Illuminazione','amazon_index'=>'Lighting','code'=>'aps','keywords'=>'lampade illuminazione','image'=>'/assets/img/portal/category-editorial/illuminazione.webp','popular'=>false],
        ['slug'=>'valigeria','label'=>'Valigeria','amazon_index'=>'Luggage','code'=>'aps','keywords'=>'valigie trolley','image'=>'/assets/img/portal/category-editorial/valigeria.webp','popular'=>false],
        ['slug'=>'app-giochi','label'=>'App e giochi','amazon_index'=>'MobileApps','code'=>'aps','keywords'=>'app giochi','image'=>'/assets/img/portal/category-editorial/app-giochi.webp','popular'=>false],
        ['slug'=>'film-tv','label'=>'Film e TV','amazon_index'=>'MoviesAndTV','code'=>'aps','keywords'=>'film dvd blu ray','image'=>'/assets/img/portal/category-editorial/film-tv.webp','popular'=>false],
        ['slug'=>'musica','label'=>'CD e vinili','amazon_index'=>'Music','code'=>'aps','keywords'=>'vinili cd musicali','image'=>'/assets/img/portal/category-editorial/musica.webp','popular'=>false],
        ['slug'=>'strumenti-musicali','label'=>'Strumenti musicali e DJ','amazon_index'=>'MusicalInstruments','code'=>'aps','keywords'=>'chitarra strumenti musicali','image'=>'/assets/img/portal/category-editorial/strumenti-musicali.webp','popular'=>false],
        ['slug'=>'ufficio','label'=>'Cancelleria e ufficio','amazon_index'=>'OfficeProducts','code'=>'aps','keywords'=>'cancelleria ufficio','image'=>'/assets/img/portal/category-editorial/ufficio.webp','popular'=>false],
        ['slug'=>'animali','label'=>'Prodotti per animali','amazon_index'=>'PetSupplies','code'=>'aps','keywords'=>'accessori cane gatto','image'=>'/assets/img/portal/category-editorial/animali.webp','popular'=>false],
        ['slug'=>'scarpe-borse','label'=>'Scarpe e borse','amazon_index'=>'Shoes','code'=>'aps','keywords'=>'scarpe borse','image'=>'/assets/img/portal/category-editorial/scarpe-borse.webp','popular'=>false],
        ['slug'=>'software','label'=>'Software','amazon_index'=>'Software','code'=>'aps','keywords'=>'software computer','image'=>'/assets/img/portal/category-editorial/software.webp','popular'=>false],
        ['slug'=>'fai-da-te','label'=>'Fai da te','amazon_index'=>'ToolsAndHomeImprovement','code'=>'aps','keywords'=>'attrezzi fai da te','image'=>'/assets/img/portal/category-editorial/fai-da-te.webp','popular'=>false],
        ['slug'=>'orologi','label'=>'Orologi','amazon_index'=>'Watches','code'=>'aps','keywords'=>'orologi polso','image'=>'/assets/img/portal/category-editorial/orologi.webp','popular'=>false],
    ];
}
function df_portal_amazon_popular_categories(string $creative): array {
    return array_values(array_filter(df_portal_amazon_categories($creative), static fn(array $c): bool => !empty($c['popular'])));
}
function df_portal_collection_groups(): array {
    return [
        ['slug'=>'promozioni','label'=>'Promozioni','intro'=>'Offerte e selezioni ufficiali Amazon.it','links'=>[
            ['slug'=>'offerte-lampo','label'=>'Offerte lampo','description'=>'Promozioni a tempo limitato','url'=>'https://www.amazon.it/deals?bubble-id=deals-collection-lightning-deals','supplied_filter_url'=>true],
            ['slug'=>'offerte-top','label'=>'Offerte Top','description'=>'Selezione Offerte Top Amazon','url'=>'https://www.amazon.it/deals?bubble-id=deals-collection-bigdeal','supplied_filter_url'=>true],
            ['slug'=>'coupon','label'=>'Coupon','description'=>'Sconti applicabili quando disponibili','url'=>'https://www.amazon.it/deals?bubble-id=deals-collection-coupons','supplied_filter_url'=>true],
            ['slug'=>'prime-stellari','label'=>'Offerte Prime Stellari','description'=>'Promozioni speciali selezionate','url'=>'https://www.amazon.it/deals?bubble-id=deals-collection-doorbuster','supplied_filter_url'=>true],
        ]],
        ['slug'=>'prezzo','label'=>'Prezzi e ribassi','intro'=>'Selezioni per fascia di prezzo e risparmio','links'=>[
            ['slug'=>'sotto-20','label'=>'Offerte a meno di 20 €','description'=>'Offerte entro la fascia di prezzo indicata','url'=>'https://www.amazon.it/deals?bubble-id=deals-collection-deals-under-xx','supplied_filter_url'=>true],
            ['slug'=>'sotto-50','label'=>'Offerte a meno di 50 €','description'=>'Prezzo massimo indicato da Amazon','url'=>'https://www.amazon.it/deals?bubble-id=deals-collection-deals-under-50','supplied_filter_url'=>true],
            ['slug'=>'sotto-100','label'=>'Offerte a meno di 100 €','description'=>'Prezzo massimo indicato da Amazon','url'=>'https://www.amazon.it/deals?bubble-id=deals-collection-deals-under-100','supplied_filter_url'=>true],
            ['slug'=>'minimo-365','label'=>'Prezzo più basso in 365 giorni','description'=>'Selezione storica secondo Amazon','url'=>'https://www.amazon.it/deals?bubble-id=pd-deal-collection-lp365d','supplied_filter_url'=>true],
            ['slug'=>'oltre-30','label'=>'-30% e oltre','description'=>'Offerte ad alto ribasso','url'=>'https://www.amazon.it/deals?bubble-id=deals-collection-highdiscount','supplied_filter_url'=>true],
        ]],
        ['slug'=>'sconti-reparto','label'=>'Sconti per reparto','intro'=>'Ribassi elevati in specifici reparti Amazon','links'=>[
            ['slug'=>'bellezza-30','label'=>'Bellezza: -30% e oltre','description'=>'Promozioni del reparto Bellezza','url'=>'https://www.amazon.it/deals?bubble-id=deals-collection-highdiscount-beauty','supplied_filter_url'=>true],
            ['slug'=>'casa-25','label'=>'Casa e cucina: -25% e oltre','description'=>'Promozioni per casa e cucina','url'=>'https://www.amazon.it/deals?bubble-id=deals-collection-highdiscount-hk','supplied_filter_url'=>true],
            ['slug'=>'tecnologia-25','label'=>'Tecnologia: -25% e oltre','description'=>'Promozioni tecnologiche','url'=>'https://www.amazon.it/deals?bubble-id=deals-collection-highdiscount-tech','supplied_filter_url'=>true],
            ['slug'=>'giocattoli-30','label'=>'Giochi e giocattoli: -30% e oltre','description'=>'Selezione legata all’evento Black Friday','url'=>'https://www.amazon.it/blackfriday?bubble-id=deals-collection-highdiscount-toys','supplied_filter_url'=>true],
            ['slug'=>'cura-persona-25','label'=>'Cura della persona: -25% e oltre','description'=>'Sconti per la cura quotidiana','url'=>'https://www.amazon.it/deals?bubble-id=deals-collection-highdiscount-hpc','supplied_filter_url'=>true],
            ['slug'=>'regali-30','label'=>'Regali: -30% e oltre','description'=>'Idee regalo in promozione','url'=>'https://www.amazon.it/deals?bubble-id=deals-collection-highdiscount-gifting','supplied_filter_url'=>true],
        ]],
        ['slug'=>'top-reparto','label'=>'Offerte Top per reparto','intro'=>'Selezioni Top suddivise per tipologia','links'=>[
            ['slug'=>'top-informatica','label'=>'Offerte Top: Informatica','description'=>'Computer e accessori','url'=>'https://www.amazon.it/deals?bubble-id=deals-collection-bigdeal-computers','supplied_filter_url'=>true],
            ['slug'=>'top-bellezza','label'=>'Offerte Top: Bellezza','description'=>'Prodotti di bellezza','url'=>'https://www.amazon.it/deals?bubble-id=deals-collection-bigdeal-beauty','supplied_filter_url'=>true],
            ['slug'=>'top-casa','label'=>'Offerte Top: Casa e cucina','description'=>'Casa e cucina','url'=>'https://www.amazon.it/deals?bubble-id=deals-collection-bigdeal-homekitchen','supplied_filter_url'=>true],
            ['slug'=>'top-giocattoli','label'=>'Offerte Top: Giocattoli','description'=>'Giochi e giocattoli','url'=>'https://www.amazon.it/deals?bubble-id=deals-collection-bigdeal-toys','supplied_filter_url'=>true],
            ['slug'=>'top-smartphone','label'=>'Offerte Top: Smartphone','description'=>'Smartphone','url'=>'https://www.amazon.it/deals?bubble-id=deals-collection-bigdeal-mobilephones','supplied_filter_url'=>true],
            ['slug'=>'top-cura-persona','label'=>'Offerte Top: Cura della persona','description'=>'Cura della persona','url'=>'https://www.amazon.it/deals?bubble-id=deals-collection-bigdeal-hpc','supplied_filter_url'=>true],
            ['slug'=>'top-moda','label'=>'Offerte Top: Moda','description'=>'Abbigliamento e accessori','url'=>'https://www.amazon.it/deals?bubble-id=deals-collection-bigdeal-fashion','supplied_filter_url'=>true],
            ['slug'=>'top-sport','label'=>'Offerte Top: Sport','description'=>'Sport e tempo libero','url'=>'https://www.amazon.it/deals?bubble-id=deals-collection-bigdeal-sports','supplied_filter_url'=>true],
            ['slug'=>'top-tecnologia','label'=>'Offerte Top: Tecnologia','description'=>'Elettronica e accessori','url'=>'https://www.amazon.it/deals?bubble-id=deals-collection-bigdeal-tech','supplied_filter_url'=>true],
            ['slug'=>'top-videogiochi','label'=>'Offerte Top: Videogiochi','description'=>'Videogiochi','url'=>'https://www.amazon.it/deals?bubble-id=deals-collection-bigdeal-videogames','supplied_filter_url'=>true],
            ['slug'=>'top-fai-da-te','label'=>'Offerte Top: Fai da te','description'=>'Attrezzatura e utensili','url'=>'https://www.amazon.it/deals?bubble-id=deals-collection-bigdeal-diy','supplied_filter_url'=>true],
            ['slug'=>'top-homecinema','label'=>'Offerte Top: TV, Home Cinema e Film','description'=>'TV, audio e home cinema','url'=>'https://www.amazon.it/deals?bubble-id=deals-collection-bigdeal-homecinema','supplied_filter_url'=>true],
            ['slug'=>'top-minimo-365','label'=>'Offerte Top: Prezzo più basso in 365 giorni','description'=>'Top offerte con riferimento storico Amazon','url'=>'https://www.amazon.it/deals?bubble-id=deals-collection-bigdeal-lp365d','supplied_filter_url'=>true],
        ]],
    ];
}
function df_portal_collection_count(): int {
    return array_sum(array_map(static fn(array $g): int => count($g['links']), df_portal_collection_groups()));
}

/** Exact lookup; a single catalog drives index, menu, details and outbound links. */
function df_portal_collection_by_slug(string $slug): ?array {
    if ($slug === 'natale') return ['slug'=>'natale','label'=>'Natale','description'=>'Idee regalo, decorazioni e acquisti per le feste.','url'=>'https://www.amazon.it/b?node=212927046031','browse_node_id'=>'212927046031','group_slug'=>'stagionale','group_label'=>'Natale'];
    foreach (df_portal_collection_groups() as $group) {
        foreach ($group['links'] as $link) {
            if (($link['slug'] ?? '') === $slug) {
                return $link + ['group_slug'=>$group['slug'], 'group_label'=>$group['label']];
            }
        }
    }
    return null;
}
/** Editorial category imagery; never passed off as an actual Amazon product image. */
function df_portal_collection_image(string $slug): string {
    // Generated editorial images for collection navigation ONLY. Actual product
    // cards always use the remote product photo returned by the official API.
    if (df_portal_collection_by_slug($slug) === null) return '';
    return '/assets/img/portal/collection-editorial/' . $slug . '.webp';
}
