<?php
declare(strict_types=1);
/** DealFinder contact handler; no local message storage. Requires PHP mail transport to be configured. */
require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once dirname(__DIR__) . '/app/templates/contact.php';
df_private_response();
header('X-Robots-Tag: noindex, nofollow');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Allow: POST'); http_response_code(405); exit; }
df_contact_session();
$lang = isset($_POST['lang']) && is_string($_POST['lang']) && in_array($_POST['lang'], ['it','en','de','es','fr','nl','pl'], true) ? $_POST['lang'] : 'it';
// The public portal supports seven interface languages even though the legacy
// extension Hub supports five. Never derive this redirect through Hub routes.
$url = '/?ui_lang=' . rawurlencode($lang);
$requestedReturn = is_string($_POST['return_url'] ?? null) ? $_POST['return_url'] : '';
$parts = parse_url($requestedReturn);
$allowedReturn = is_array($parts) && !isset($parts['scheme']) && !isset($parts['host'])
    && preg_match('~^/(?:|offerte/|categorie/|collezioni/|search/|compare/|blog/|categorie/[a-z0-9-]+/|collezioni/[a-z0-9-]+/)$~D', (string)($parts['path'] ?? '')) === 1;
if ($allowedReturn) {
    $url = (string)$parts['path'];
    $query=[];
    parse_str((string)($parts['query'] ?? ''), $queryInput);
    if (isset($queryInput['market']) && is_string($queryInput['market']) && in_array(strtoupper($queryInput['market']), ['IT','DE','FR','ES','UK','NL','PL'], true)) {
        $query['market'] = strtoupper($queryInput['market']);
    }
    // Preserve only known-safe navigation parameters. No hosts or schemes.
    foreach (['ui_lang','lang'] as $key) {
        if (isset($queryInput[$key]) && is_string($queryInput[$key]) && in_array($queryInput[$key], ['it','en','de','fr','es','nl','pl'], true)) {
            $query[$key] = $queryInput[$key];
        }
    }
    foreach (['article','category'] as $key) {
        if (isset($queryInput[$key]) && is_string($queryInput[$key]) && preg_match('/^[a-zA-Z0-9-]{1,120}$/D', $queryInput[$key])) {
            $query[$key] = $queryInput[$key];
        }
    }
    if (isset($queryInput['page']) && is_string($queryInput['page']) && preg_match('/^[1-9][0-9]{0,2}$/D', $queryInput['page'])) {
        $query['page'] = $queryInput['page'];
    }
    if ($lang !== 'it' && !isset($query['ui_lang'])) $query['ui_lang'] = $lang;
    if ($query) $url .= '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
}
$redirect = static function(string $state) use ($url): void { header('Location: '.$url.(str_contains($url, '?') ? '&' : '?').'contact='.$state.'#contatti',true,303); exit; };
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
