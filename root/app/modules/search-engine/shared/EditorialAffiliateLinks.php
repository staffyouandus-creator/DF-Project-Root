<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }

/**
 * Collegamenti commerciali contestuali per le edizioni del blog tradotte.
 * Solo termini esplicitamente presenti nel testo: nessun ASIN ricostruito,
 * nessuna promessa di prezzo o disponibilita e nessun link a siti non Amazon.
 * I tag vengono letti esclusivamente dal catalogo marketplace condiviso.
 */
function dfg_localized_affiliate_terms(string $lang, string $slug): array {
    $terms = [
        'en' => [
            'che-cosa-e-asin' => [
                ['wireless headphones', 'wireless bluetooth headphones'],
                ['headphones', 'bluetooth headphones'],
            ],
            'casa-calda-autunno' => [
                ['throw', 'sofa throw blanket'],
                ['throws', 'sofa throw blanket'],
                ['lamps', 'LED lamps'],
                ['light strings', 'LED string lights'],
            ],
            'cucina-elettrodomestici' => [
                ['air fryer', 'air fryer'],
                ['coffee machine', 'coffee machine'],
                ['blender', 'kitchen blender'],
            ],
        ],
        'de' => [
            'che-cosa-e-asin' => [
                ['Bluetooth-Kopfhörer', 'Bluetooth Kopfhörer'],
                ['Kopfhörer', 'Bluetooth Kopfhörer'],
            ],
            'casa-calda-autunno' => [
                ['Decke', 'Wohndecke'],
                ['Lampen', 'LED Lampen'],
                ['Lichterketten', 'LED Lichterketten'],
            ],
            'cucina-elettrodomestici' => [
                ['Heißluftfritteuse', 'Heißluftfritteuse'],
                ['Kaffeemaschine', 'Kaffeemaschine'],
                ['Mixer', 'Küchenmixer'],
            ],
            'varianti-identiche' => [
                ['Notebooks', 'Notebooks'],
                ['Kameras', 'Digitalkameras'],
                ['SSD', 'SSD Speicher'],
            ],
            'resi-garanzia' => [
                ['Smartphone', 'Smartphone'],
                ['Tastatur', 'Tastatur Computer'],
            ],
            'nuovo-usato-renewed' => [
                ['Smartphones', 'Smartphone generalüberholt'],
                ['Smartphone', 'Smartphone generalüberholt'],
                ['Kopfhörern', 'Kopfhörer generalüberholt'],
                ['Kopfhörer', 'Kopfhörer generalüberholt'],
            ],
        ],
        'es' => [
            'che-cosa-e-asin' => [
                ['auriculares inalámbricos', 'auriculares inalámbricos Bluetooth'],
                ['auriculares Bluetooth', 'auriculares Bluetooth'],
            ],
            'casa-calda-autunno' => [
                ['manta', 'manta sofá'],
                ['lámparas', 'lámparas LED'],
                ['guirnaldas', 'guirnaldas luces'],
            ],
            'cucina-elettrodomestici' => [
                ['freidora de aire', 'freidora de aire'],
                ['cafetera', 'cafetera'],
                ['batidora', 'batidora cocina'],
            ],
        ],
        'fr' => [
            'che-cosa-e-asin' => [
                ['casques Bluetooth', 'casques Bluetooth'],
                ['casque Bluetooth', 'casque Bluetooth'],
            ],
            'casa-calda-autunno' => [
                ['plaid', 'plaid canapé'],
                ['lampes', 'lampes LED'],
                ['guirlandes', 'guirlandes lumineuses'],
            ],
            'cucina-elettrodomestici' => [
                ['friteuse à air', 'friteuse sans huile'],
                ['friteuse', 'friteuse sans huile'],
                ['machine à café', 'machine à café'],
                ['mixeur', 'mixeur cuisine'],
            ],
            'varianti-identiche' => [
                ['ordinateur portable', 'ordinateur portable'],
                ['appareil photo', 'appareil photo numérique'],
                ['SSD', 'SSD'],
            ],
            'resi-garanzia' => [
                ['clavier', 'clavier ordinateur'],
                ['adaptateur', 'adaptateur prise'],
            ],
            'nuovo-usato-renewed' => [
                ['smartphone reconditionné', 'smartphone reconditionné'],
                ['smartphone', 'smartphone reconditionné'],
                ['écouteurs', 'écouteurs reconditionnés'],
            ],
        ],
    ];
    $specific = $terms[$lang][$slug] ?? [];
    // Come nel Blog italiano, termini generici possono accompagnare le guide
    // che parlano effettivamente di una categoria di prodotto. Solo ricerche,
    // nessun ASIN dedotto. L'assenza di un tag blocca i link affiliati.
    $generic = [
      'en' => [['monitor','computer monitor'],['SSD','external SSD'],['headphones','bluetooth headphones'],['USB-C charger','USB-C charger'],['air fryer','air fryer'],['smartwatch','smartwatch'],['mirrorless camera','mirrorless camera'],['laptop','laptop'],['router','wifi router'],['power bank','power bank'],['smart plug','smart plug']],
      'de' => [['Monitor','Monitor PC'],['SSD','externe SSD'],['Kopfhörer','Bluetooth Kopfhörer'],['Ladegerät','USB-C Ladegerät'],['Heißluftfritteuse','Heißluftfritteuse'],['Smartwatch','Smartwatch'],['Kamera','Systemkamera'],['Notebook','Notebook'],['Router','WLAN Router'],['Powerbank','Powerbank'],['Steckdose','smarte Steckdose']],
      'es' => [['monitor','monitor ordenador'],['SSD','SSD externo'],['auriculares','auriculares Bluetooth'],['cargador','cargador USB-C'],['freidora de aire','freidora de aire'],['reloj inteligente','reloj inteligente'],['cámara','cámara sin espejo'],['portátil','ordenador portátil'],['router','router Wi-Fi'],['batería externa','batería externa'],['enchufe','enchufe inteligente']],
      'fr' => [['écran de 27 pouces','écran ordinateur'],['SSD','SSD externe'],['casque','casque Bluetooth'],['chargeur','chargeur USB-C'],['friteuse','friteuse sans huile'],['montre','montre connectée'],['appareil photo','appareil photo hybride'],['ordinateur portable','ordinateur portable'],['routeur','routeur Wi-Fi'],['batterie externe','batterie externe'],['prise','prise connectée']],
    ];
    foreach ($generic[$lang] ?? [] as $candidate) {
        if (!in_array($candidate[0], array_column($specific, 0), true)) $specific[]=$candidate;
    }
    return $specific;
}

/** Identifica esclusivamente mercati con tag affiliato effettivo nel catalogo. */
function dfg_localized_affiliate_market(string $lang): ?array {
    $marketCode = ['en'=>'UK', 'de'=>'DE', 'es'=>'ES', 'fr'=>'FR'][$lang] ?? null;
    if ($marketCode === null) return null;
    require_once __DIR__.'/AffiliateTags.php';
    $markets = df_affiliate_market_catalog('blog');
    $market = $markets[$marketCode] ?? null;
    if (!is_array($market)) return null;
    $tag = trim((string)($market['tag'] ?? ''));
    $domain = (string)($market['domain'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_-]{4,40}-(?:20|21)$/D', $tag)) return null;
    if (!in_array($domain, ['amazon.co.uk','amazon.de','amazon.es','amazon.fr'], true)) return null;
    return ['domain'=>$domain, 'tag'=>$tag];
}

/** Genera URL di ricerca: non trasformare termini editoriali in ASIN non verificati. */
function dfg_localized_affiliate_url(string $query, array $market): string {
    return 'https://www.'.$market['domain'].'/s?'.http_build_query(
        ['k'=>$query,'tag'=>$market['tag']], '', '&', PHP_QUERY_RFC3986
    );
}

/**
 * Stessa logica degli articoli italiani: sostituzione contestuale limitata,
 * un collegamento per termine e al massimo 12 collegamenti per articolo.
 */
function dfg_localized_affiliate_paragraphs(
    string $body, string $slug, string $lang, int &$linkedCount, array &$usedTerms
): string {
    $escape=static fn(string $s):string=>htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $paragraphs=preg_split('/\R{2,}/u', trim($body));
    if (!is_array($paragraphs)) return '<p>'.$escape($body).'</p>';
    $market=dfg_localized_affiliate_market($lang);
    $terms=$market===null?[]:dfg_localized_affiliate_terms($lang,$slug);
    $output='';
    $labels=[
      'en'=>'Affiliate link', 'de'=>'Affiliate-Link',
      'es'=>'Enlace de afiliado', 'fr'=>'Lien affilié',
    ];
    foreach ($paragraphs as $paragraph) {
        $paragraph=trim(preg_replace('/\s+/u', ' ', $paragraph) ?? $paragraph);
        if ($paragraph==='') continue;
        $matches=[];
        if ($linkedCount < 12) {
            foreach ($terms as $i => [$phrase,$search]) {
                if (isset($usedTerms[$i])) continue;
                $pattern='/(?<![\p{L}\p{N}])'.preg_quote($phrase,'/').'(?![\p{L}\p{N}])/iu';
                if (preg_match($pattern, $paragraph, $match, PREG_OFFSET_CAPTURE)!==1) continue;
                $matches[]=[
                    'offset'=>$match[0][1], 'length'=>strlen($match[0][0]),
                    'id'=>$i, 'query'=>$search,
                ];
            }
        }
        usort($matches,static fn($a,$b)=>($a['offset']<=>$b['offset'])?:($b['length']<=>$a['length']));
        $text=''; $cursor=0;
        foreach ($matches as $match) {
            if ($linkedCount>=12) break;
            $at=$match['offset']; $length=$match['length'];
            if ($at<$cursor || isset($usedTerms[$match['id']])) continue;
            $text.=$escape(substr($paragraph,$cursor,$at-$cursor));
            $phrase=substr($paragraph,$at,$length);
            $url=dfg_localized_affiliate_url($match['query'],$market);
            $retailer='Amazon'.substr($market['domain'],strlen('amazon'));
            $accessible=$phrase.' · '.$retailer.' · '.$labels[$lang];
            $text.='<a class="dfg-inline-affiliate" href="'.$escape($url).'" target="_blank" rel="sponsored nofollow noopener noreferrer" title="'.$escape($retailer.' · '.$labels[$lang]).'" aria-label="'.$escape($accessible).'">'.$escape($phrase).'<svg viewBox="0 0 24 24" width="12" height="12" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M20 14v6H4V4h6"/></svg></a>';
            $cursor=$at+$length; $usedTerms[$match['id']]=true; $linkedCount++;
        }
        $output.='<p>'.$text.$escape(substr($paragraph,$cursor)).'</p>';
    }
    return $output;
}
