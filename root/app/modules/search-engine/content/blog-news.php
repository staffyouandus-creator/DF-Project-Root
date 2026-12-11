<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }
/** Curated items only. Dates are Europe/Rome calendar days; 'until' is exclusive. */
function dfg_news_visible(array $items, DateTimeImmutable $now):array {
    $today=$now->setTimezone(new DateTimeZone('Europe/Rome'))->format('Y-m-d');
    return array_values(array_filter($items,static function($n)use($today):bool {
        if(!is_array($n)||!is_string($n['published']??null)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$n['published']))return false;
        $until=$n['display_until']??null;
        if($until!==null&&(!is_string($until)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$until)||$today >= $until))return false;
        return $today >= $n['published'];
    }));
}
return [
 ['published'=>'2026-09-25','display_until'=>'2026-11-25','label'=>'25 settembre 2026 · Amazon Europe',
  'title'=>'Imballaggi Amazon in Europa: cosa cambia per chi riceve gli ordini',
  'href'=>'?article=amazon-imballaggi-europa'],
 ['published'=>'2026-09-24','display_until'=>'2026-11-24','label'=>'24 settembre 2026 · Amazon Europe',
  'title'=>'Consegne in giornata Amazon.nl: area interessata e condizioni',
  'href'=>'?article=amazon-nl-consegna-in-giornata'],
 ['published'=>'2026-06-04','display_until'=>'2026-11-04','label'=>'4 giugno 2026 · Amazon Europe',
  'title'=>'Che cosa succede ai prodotti restituiti nei centri resi europei',
  'href'=>'?article=amazon-resi-seconda-vita'],
 // Sample event shown only until 00:00 Europe/Rome on Oct 8, 2026.
 ['published'=>'2026-09-15','display_until'=>'2026-10-08','label'=>'6–7 ottobre 2026 · Evento concluso dopo la scadenza',
  'title'=>'Festa delle Offerte Prime 2026: comunicazione ufficiale',
  'href'=>'https://www.aboutamazon.eu/news/retail/prime-big-deal-days-2026','external'=>true],
];
