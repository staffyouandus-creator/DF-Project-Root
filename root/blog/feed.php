<?php
declare(strict_types=1);
if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
$guides=require dirname(__DIR__).'/app/modules/search-engine/content/all-guides.php';
header('Content-Type: application/rss+xml; charset=UTF-8');
header('Cache-Control: public, max-age=300, must-revalidate');
function rss_escape(string $s):string{return htmlspecialchars($s,ENT_XML1|ENT_QUOTES,'UTF-8');}
require_once dirname(__DIR__).'/app/config/Config.php';
$config=DF_ConfigRegistry::load('search');
$base=(string)($config['blog_url'] ?? 'https://dealfinder.altervista.org/blog/');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<rss version="2.0"><channel><title>DealFinder Blog</title><link>'.$base.'</link><description>Guide e analisi indipendenti sugli acquisti Amazon</description><language>it-IT</language>';
foreach(array_slice(array_reverse($guides,true),0,30,true) as $slug=>$post){
 $url=$base.'?article='.rawurlencode($slug);
 $when=new DateTimeImmutable($post['publishDate'].'T12:00:00',new DateTimeZone('Europe/Rome'));
 echo '<item><title>'.rss_escape($post['title']).'</title><link>'.rss_escape($url).'</link><guid isPermaLink="true">'.rss_escape($url).'</guid><description>'.rss_escape($post['summary']).'</description><pubDate>'.$when->format(DATE_RSS).'</pubDate></item>';
}
echo '</channel></rss>';
