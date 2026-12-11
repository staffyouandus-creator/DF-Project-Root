<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }
function df_category_localizations(array $data): array {
    $names = [
        'nl' => ['IT'=>'Italië','DE'=>'Duitsland','FR'=>'Frankrijk','ES'=>'Spanje','UK'=>'Verenigd Koninkrijk','US'=>'Verenigde Staten','CA'=>'Canada','MX'=>'Mexico','BR'=>'Brazilië','AU'=>'Australië','IN'=>'India','JP'=>'Japan','SG'=>'Singapore','NL'=>'Nederland','SE'=>'Zweden','PL'=>'Polen','BE'=>'België','IE'=>'Ierland','TR'=>'Turkije','EG'=>'Egypte','AE'=>'Verenigde Arabische Emiraten','SA'=>'Saoedi-Arabië','ZA'=>'Zuid-Afrika'],
        'pl' => ['IT'=>'Włochy','DE'=>'Niemcy','FR'=>'Francja','ES'=>'Hiszpania','UK'=>'Wielka Brytania','US'=>'Stany Zjednoczone','CA'=>'Kanada','MX'=>'Meksyk','BR'=>'Brazylia','AU'=>'Australia','IN'=>'Indie','JP'=>'Japonia','SG'=>'Singapur','NL'=>'Holandia','SE'=>'Szwecja','PL'=>'Polska','BE'=>'Belgia','IE'=>'Irlandia','TR'=>'Turcja','EG'=>'Egipt','AE'=>'Zjednoczone Emiraty Arabskie','SA'=>'Arabia Saudyjska','ZA'=>'RPA'],
    ];
    $labels = [
        'nl'=>[['aps','Alle categorieën'],['electronics','Elektronica'],['computers','Computers'],['kitchen','Wonen en keuken'],['beauty','Verzorging'],['office-products','Kantoor'],['pets','Huisdieren'],['sporting','Sport'],['toys','Speelgoed'],['videogames','Videospellen'],['stripbooks','Boeken'],['fashion','Mode']],
        'pl'=>[['aps','Wszystkie kategorie'],['electronics','Elektronika'],['computers','Komputery'],['kitchen','Dom i kuchnia'],['beauty','Uroda'],['office-products','Biuro'],['pets','Zwierzęta'],['sporting','Sport'],['toys','Zabawki'],['videogames','Gry wideo'],['stripbooks','Książki'],['fashion','Moda']],
    ];
    foreach (['nl','pl'] as $lang) {
        $data['countryNames'][$lang]=$names[$lang];
        $data['fallbackCategories'][$lang]=$labels[$lang];
    }
    return $data;
}
