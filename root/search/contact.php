<?php
declare(strict_types=1);
/** DealFinder contact handler; no local message storage. Requires PHP mail transport to be configured. */
define('DF_INTERNAL', true);
require_once dirname(__DIR__).'/app/modules/search-engine/shared/HubContact.php';
df_private_response();
header('X-Robots-Tag: noindex, nofollow');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Allow: POST'); http_response_code(405); exit; }
df_contact_session();
$lang = isset($_POST['lang']) && in_array($_POST['lang'], ['it','en','de','es','fr'], true) ? $_POST['lang'] : 'it';
require_once dirname(__DIR__).'/app/config/Config.php';
$config = DF_ConfigRegistry::load('search');
$searchPath = (string)($config['search_path'] ?? '/search/');
$comparePath = (string)($config['compare_path'] ?? '/compare/');
$blogPath = (string)($config['blog_path'] ?? '/blog/');
$allowedPaths = [$searchPath, $comparePath, $blogPath];
$return = is_string($_POST['return_url'] ?? null) ? $_POST['return_url'] : $searchPath;
$path = (string)(parse_url($return, PHP_URL_PATH) ?: '');
$url = in_array($path, $allowedPaths, true) ? $path : $searchPath;
// Preserva soltanto i parametri pertinenti alla pagina originale, senza URL esterni.
$params = [];
parse_str((string)(parse_url($return, PHP_URL_QUERY) ?: ''), $originalQuery);
foreach (['lang','market','q','asin','article','category'] as $key) {
    if (isset($originalQuery[$key]) && is_string($originalQuery[$key])) {
        $params[$key] = substr($originalQuery[$key], 0, 512);
    }
}
$params['lang'] = $lang;
$url .= '?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986);
$redirect = static function(string $state) use ($url): void { header('Location: '.$url.'&contact='.$state.'#contact',true,303); exit; };
if (!empty($_POST['website'])) $redirect('success'); // honeypot: do not reveal detection
$token = isset($_POST['csrf']) && is_string($_POST['csrf']) ? $_POST['csrf'] : '';
if ($token === '' || !isset($_SESSION['df_contact_csrf']) || !hash_equals($_SESSION['df_contact_csrf'],$token)) $redirect('invalid');
if (isset($_SESSION['df_contact_last']) && (time() - (int)$_SESSION['df_contact_last']) < 90) $redirect('rate');
$get = static function(string $key, int $max): string {
    if (!isset($_POST[$key]) || !is_string($_POST[$key])) return '';
    $value=trim(str_replace(["\r", "\0"], '', $_POST[$key]));
    return function_exists('mb_substr') ? mb_substr($value, 0, $max, 'UTF-8') : substr($value, 0, $max*4);
};
$name=$get('name',90); $email=$get('email',254); $subject=$get('subject',140); $message=$get('message',5000);
if (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($name)<2 || strlen($subject)<2 || strlen($message)<10 || ($_POST['privacy']??'') !== '1') $redirect('invalid');
$subjectSafe=preg_replace('/[\r\n]+/u',' ', $subject);
$nameSafe=preg_replace('/[\r\n]+/u',' ', $name);
// Envelope sender belongs to this domain; Reply-To is a validated user address.
$headers=['From: DealFinder <dealfinder@altervista.org>','Reply-To: '.$email,'Content-Type: text/plain; charset=UTF-8','X-Mailer: DealFinder Website'];
$body="Messaggio dal modulo DealFinder\n\nNome: {$nameSafe}\nEmail: {$email}\nLingua: {$lang}\nOggetto: {$subjectSafe}\n\n{$message}\n";
$sent=@mail('dealfinder@altervista.org','[DealFinder] '.$subjectSafe,$body,implode("\r\n",$headers));
if (!$sent) $redirect('error');
$_SESSION['df_contact_last']=time();
$_SESSION['df_contact_csrf']=bin2hex(random_bytes(24));
$redirect('success');
