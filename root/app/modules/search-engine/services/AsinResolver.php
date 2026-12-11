<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }

/** Offline-only normalizer: no URL visits, redirect follows or Amazon requests. */
final class DF_AsinResolver {
    public static function recognize(string $input, array $marketplaces): array {
        $s = trim($input);
        if ($s === '' || strlen($s) > 2048 || preg_match('/[\x00-\x1F\x7F\\\\]/', $s)) {
            return ['type'=>'invalid', 'reason'=>'invalid_input'];
        }
        if (preg_match('/^[A-Z0-9]{10}$/iD', $s)) {
            return ['type'=>'asin','asin'=>strtoupper($s),'market'=>''];
        }
        if (preg_match('/^B0[A-Z0-9]{9,}$/iD', $s)) {
            return ['type'=>'invalid', 'reason'=>'invalid_asin_length'];
        }
        if (!preg_match('~^https?://~i', $s)) {
            return preg_match('~^[A-Za-z][A-Za-z0-9+.-]*:~', $s)
                ? ['type'=>'invalid','reason'=>'unsupported_scheme']
                : ['type'=>'keyword','query'=>$s];
        }
        if (!filter_var($s, FILTER_VALIDATE_URL)) return ['type'=>'invalid','reason'=>'invalid_url'];
        $parts = parse_url($s);
        if (!is_array($parts) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            return ['type'=>'invalid','reason'=>'unsafe_url'];
        }
        $host = strtolower((string)$parts['host']);
        $scheme = strtolower((string)($parts['scheme'] ?? ''));
        if (!in_array($scheme,['https','http'],true)) return ['type'=>'invalid','reason'=>'unsupported_scheme'];
        $code='';
        foreach ($marketplaces as $marketCode=>$market) {
            $domain=strtolower((string)($market['domain']??''));
            if ($domain!=='' && in_array($host,[$domain,'www.'.$domain,'m.'.$domain,'smile.'.$domain],true)) {
                $code=(string)$marketCode; break;
            }
        }
        if ($code==='') return ['type'=>'invalid','reason'=>'unsupported_domain'];
        $path=(string)($parts['path']??'');
        if (!preg_match('~/(?:dp|gp/product|gp/aw/d|gp/offer-listing)/([A-Z0-9]{10})(?:/|$)~iD',$path,$match)) {
            return ['type'=>'invalid','reason'=>'not_product_url'];
        }
        return ['type'=>'asin','asin'=>strtoupper($match[1]),'market'=>$code];
    }
}
