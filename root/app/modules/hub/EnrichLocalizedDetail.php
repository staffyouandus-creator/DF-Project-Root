<?php
/** Additional NL/PL editorial guidance without modifying authoritative extension profiles. */
declare(strict_types=1);

function df_hub_enrich_localized_detail(array $page, string $lang): array
{
    if (!in_array($lang, ['nl', 'pl'], true) || ($page['type'] ?? '') !== 'extension') return $page;
    $html = (string)($page['main_html'] ?? '');
    if (!str_ends_with(trim($html), '</main>')) return $page;
    // Older preview cards contained a few untranslated technical badge IDs.
    // Replace only badge text; keep official product and marketplace names intact.
    $legacyBadges = [
        'nl'=>['filters'=>'Filters','marketplace'=>'Amazon-marktplaats','shortcuts'=>'Snelkoppelingen','account'=>'Account','context_menu'=>'Contextmenu','booking'=>'Booking.com','search_stays'=>'Verblijven zoeken','search_flights'=>'Vluchten zoeken'],
        'pl'=>['filters'=>'Filtry','marketplace'=>'Rynek Amazon','shortcuts'=>'Skróty','account'=>'Konto','context_menu'=>'Menu kontekstowe','booking'=>'Booking.com','search_stays'=>'Wyszukiwanie noclegów','search_flights'=>'Wyszukiwanie lotów'],
    ];
    foreach ($legacyBadges[$lang] as $originalBadge=>$translatedBadge) {
        $html = str_replace('<span class="detail-badge">'.$originalBadge.'</span>', '<span class="detail-badge">'.$translatedBadge.'</span>', $html);
    }
    $slug = (string)($page['slug'] ?? ($page['body_attrs']['data-extension-slug'] ?? ''));
    $title = (string)($page['title'] ?? '');
    $description = (string)($page['description'] ?? '');
    if ($title === '' || $description === '') return $page;
    $h = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    preg_match_all('~<span class="detail-badge">(.*?)</span>~su', $html, $badges);
    $features = array_values(array_unique(array_map('strip_tags', $badges[1] ?? [])));
    $features = array_slice($features, 0, 7);
    $isTravel = $slug === 'tripradar';
    $translations = [
      'nl' => [
       'eyebrow' => 'PRAKTISCHE GIDS', 'features' => 'Wat deze uitbreiding biedt',
       'featuresIntro' => 'Hieronder staan de onderdelen die op deze pagina worden genoemd. Welke gegevens zichtbaar zijn, hangt af van de ondersteunde website, het product en de geïnstalleerde versie.',
       'featurePrefix' => 'Controleer de beschikbare informatie voor', 'featureSuffix' => 'in de uitbreiding. Niet ieder gegeven wordt voor elke pagina of elk account getoond.',
       'stepsEyebrow' => 'AAN DE SLAG', 'stepsTitle' => 'Zo gebruikt u deze uitbreiding',
       'step1Title' => 'Installatie controleren', 'step1' => 'Open een van de officiële winkelvermeldingen bovenaan deze pagina. Controleer de ondersteunde browser, huidige versie, vereiste machtigingen en privacyverklaring vóór installatie.',
       'step2Title' => 'Een ondersteunde pagina openen',
       'step2Amazon' => 'Open de relevante Amazon-product- of zoekpagina. Controleer welk land en welke productvariant zijn geselecteerd; gegevens van verschillende modellen zijn niet zonder meer vergelijkbaar.',
       'step2Travel' => 'Open een ondersteunde reis- of accommodatiepagina. Let op data, bestemming, bezetting en annuleringsvoorwaarden voordat u prijzen vergelijkt.',
       'step3Title' => 'Resultaten bij de bron nakijken', 'step3' => 'Gebruik alleen de gegevens die daadwerkelijk beschikbaar zijn. Controleer de definitieve prijs, beschikbaarheid en voorwaarden bij de aanbieder voordat u een beslissing neemt.',
       'goodTitle' => 'Waar u op moet letten',
       'goodIntro' => 'De uitbreiding kan het vergelijken en volgen eenvoudiger maken, maar de getoonde informatie is geen garantie voor een besparing. Productvarianten, bezorgland, valuta, belastingen en accountinstellingen kunnen van invloed zijn op het resultaat.',
       'travelIntro' => 'Reisprijzen en beschikbaarheid zijn afhankelijk van reisdata, aantal reizigers, kamertype en voorwaarden. Vergelijk dezelfde reisvoorwaarden en controleer wijzigingen bij de aanbieder.',
       'faqEyebrow' => 'VEELGESTELDE VRAGEN','faqTitle'=>'Veelgestelde vragen over',
       'questions'=>[
        ['Wat kan deze uitbreiding doen?', 'summary'],
        ['Waar kan ik de uitbreiding downloaden?', 'Alleen de officiële winkelvermeldingen op deze pagina zijn als downloadbron bedoeld. Als er geen knop voor uw browser staat, controleer dan eerst of die browser officieel wordt ondersteund.'],
        ['Zijn de getoonde prijzen altijd actueel?', 'Nee. Prijzen, aanbiedingen, beschikbaarheid en bezorginformatie kunnen snel veranderen. De uiteindelijke gegevens op de website van de verkoper zijn leidend.'],
        ['Waarom ontbreken soms gegevens?', 'Niet iedere pagina of marktplaats biedt dezelfde informatie. De gebruikte browser, accountinstellingen en de geïnstalleerde versie kunnen eveneens verschil maken.'],
        ['Hoe zit het met privacy en machtigingen?', 'Bekijk voor installatie de actuele privacyverklaring, de machtigingen en de beschrijving in de officiële browserwinkel. Die bronnen beschrijven de geldende versie.'],
        ['Kan ik de resultaten direct gebruiken om te kopen?', 'Gebruik de gegevens als hulpmiddel voor een eerste beoordeling. Controleer altijd het juiste product, de totale kosten en de voorwaarden voordat u koopt.'],
       ],
       'note' => 'Let op: functies en beschikbaarheid kunnen per browser, land en versie veranderen.'
      ],
      'pl' => [
       'eyebrow' => 'PORADNIK PRAKTYCZNY', 'features' => 'Możliwości tego rozszerzenia',
       'featuresIntro' => 'Poniżej znajdują się funkcje wymienione na tej stronie. Dostępność danych zależy od obsługiwanej witryny, produktu i zainstalowanej wersji.',
       'featurePrefix' => 'Sprawdź dostępne informacje dotyczące', 'featureSuffix' => 'w rozszerzeniu. Nie każde dane są widoczne dla każdej strony lub konta.',
       'stepsEyebrow' => 'PIERWSZE KROKI', 'stepsTitle' => 'Jak korzystać z rozszerzenia',
       'step1Title' => 'Sprawdź instalację', 'step1' => 'Otwórz jedną z oficjalnych ofert sklepu z rozszerzeniami widocznych powyżej. Przed instalacją sprawdź obsługiwaną przeglądarkę, aktualną wersję, wymagane uprawnienia i zasady prywatności.',
       'step2Title' => 'Otwórz obsługiwaną stronę',
       'step2Amazon' => 'Otwórz odpowiednią stronę produktu lub wyszukiwania Amazon. Sprawdź wybrany kraj i wariant produktu — podobne nazwy nie oznaczają identycznego modelu.',
       'step2Travel' => 'Otwórz obsługiwaną stronę podróży lub noclegu. Porównuj te same terminy, liczbę osób, typ pokoju i warunki anulowania.',
       'step3Title' => 'Zweryfikuj wynik u dostawcy', 'step3' => 'Korzystaj tylko z faktycznie dostępnych danych. Przed podjęciem decyzji sprawdź cenę końcową, dostępność i warunki bezpośrednio u sprzedawcy lub usługodawcy.',
       'goodTitle' => 'Na co zwrócić uwagę',
       'goodIntro' => 'Rozszerzenie może ułatwić porównywanie lub obserwowanie ofert, ale samo nie gwarantuje oszczędności. Znaczenie mają wariant produktu, kraj dostawy, waluta, podatki i ustawienia konta.',
       'travelIntro' => 'Ceny i dostępność podróży zależą od terminu, liczby osób, rodzaju pokoju i warunków rezerwacji. Porównuj takie same warunki i sprawdzaj zmiany u usługodawcy.',
       'faqEyebrow' => 'NAJCZĘŚCIEJ ZADAWANE PYTANIA','faqTitle'=>'Pytania i odpowiedzi:',
       'questions'=>[
        ['Co umożliwia to rozszerzenie?', 'summary'],
        ['Skąd pobrać rozszerzenie?', 'Korzystaj wyłącznie z oficjalnych sklepów wskazanych na tej stronie. Brak przycisku dla Twojej przeglądarki może oznaczać, że nie potwierdzono dla niej oficjalnej wersji.'],
        ['Czy wyświetlane ceny są zawsze aktualne?', 'Nie. Ceny, dostępność, oferty i koszty dostawy mogą szybko się zmieniać. Wiążące są aktualne dane na stronie sprzedawcy.'],
        ['Dlaczego niektóre informacje są niedostępne?', 'Poszczególne strony i rynki udostępniają różny zakres danych. Znaczenie mogą mieć także przeglądarka, ustawienia konta i wersja rozszerzenia.'],
        ['Jak sprawdzić prywatność i uprawnienia?', 'Przed instalacją przeczytaj aktualne zasady prywatności, listę uprawnień i opis w oficjalnym sklepie z rozszerzeniami.'],
        ['Czy można kupić produkt na podstawie samego wyniku?', 'Traktuj wyniki jako pomoc we wstępnej ocenie. Zawsze zweryfikuj właściwy produkt, całkowity koszt i warunki przed zakupem.'],
       ],
       'note' => 'Uwaga: funkcje i dostępność mogą się różnić w zależności od przeglądarki, kraju i wersji.'
      ],
    ];
    $t = $translations[$lang];
    $markup = '<section class="section section-alt df-hub-detail-expanded"><div class="shell"><div class="section-head"><div><span class="eyebrow">'.$h($t['eyebrow']).'</span><h2>'.$h($t['features']).'</h2></div><p>'.$h($t['featuresIntro']).'</p></div>';
    if ($features) {
        $markup .= '<div class="features-grid">';
        foreach ($features as $i => $feature) {
            $markup .= '<article class="feature-box"><span>'.($i+1).'</span><h3>'.$h($feature).'</h3><p>'.$h($t['featurePrefix']).' '.$h($feature).' '.$h($t['featureSuffix']).'</p></article>';
        }
        $markup .= '</div>';
    }
    $markup .= '</div></section><section class="section detail-explainer"><div class="shell"><div class="section-head"><div><span class="eyebrow">'.$h($t['stepsEyebrow']).'</span><h2>'.$h($t['stepsTitle']).'</h2></div></div><div class="features-grid">';
    foreach ([[$t['step1Title'],$t['step1']],[$t['step2Title'],$isTravel?$t['step2Travel']:$t['step2Amazon']],[$t['step3Title'],$t['step3']]] as $i=>$step) {
        $markup.='<article class="feature-box"><span>'.($i+1).'</span><h3>'.$h($step[0]).'</h3><p>'.$h($step[1]).'</p></article>';
    }
    $markup .= '</div><div class="detail-note"><h3>'.$h($t['goodTitle']).'</h3><p>'.$h($isTravel?$t['travelIntro']:$t['goodIntro']).'</p><p>'.$h($t['note']).'</p></div></div></section>';
    $markup .= '<section class="section detail-faq-section"><div class="shell"><div class="section-head"><div><span class="eyebrow">'.$h($t['faqEyebrow']).'</span><h2>'.$h($t['faqTitle']).' '.$h($title).'</h2></div></div><div class="detail-faq-list">';
    foreach ($t['questions'] as [$question,$answer]) {
        $markup .= '<details class="detail-faq"><summary>'.$h($question).'</summary><div class="faq-answer">'.$h($answer==='summary'?$description:$answer).'</div></details>';
    }
    $markup .= '</div></div></section>';
    $page['main_html'] = substr_replace($html, $markup.'</main>', strrpos($html,'</main>'));
    // Keep noindex until full original-language editorial parity has been reviewed.
    $page['robots']='noindex,follow';
    return $page;
}
