<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }

/** Strict cross-locale identity check; never infer identity from titles alone. */
final class DF_ProductIdentityMatcher {
    private static function ids(array $item): array {
        $ext=(array)($item['itemInfo']['externalIds']??[]);
        $out=[];
        foreach (['eans','upcs','isbns'] as $kind) {
            foreach ((array)($ext[$kind]['displayValues']??[]) as $v) {
                if (!is_string($v))continue;
                $value=strtoupper(preg_replace('/[^A-Za-z0-9]/','',$v));
                if (preg_match('/^[0-9]{8,14}$/D',$value) || ($kind==='isbns' && preg_match('/^[0-9]{9}[0-9X]$/D',$value)))$out[$kind.':'.$value]=true;
            }
        }
        return $out;
    }
    private static function part(array $item): string {
        $v=(string)($item['itemInfo']['manufactureInfo']['itemPartNumber']['displayValue']??'');
        $s=strtoupper(preg_replace('/[^A-Za-z0-9]/','',$v));
        return strlen($s)>=6 && strlen($s)<=32 && preg_match('/[A-Z]/',$s) && preg_match('/[0-9]/',$s) ? $s : '';
    }
    private static function brand(array $item): string {
        $v=(string)($item['itemInfo']['byLineInfo']['brand']['displayValue']??'');
        return strtolower(preg_replace('/[^A-Za-z0-9]/','',$v));
    }
    private static function condition(array $item): string {
        $title=strtolower((string)($item['itemInfo']['title']['displayValue']??''));
        if (preg_match('/ricondizionat|refurbished|renewed|reacondicionad|gebraucht|used|usato|reconditionn/i',$title))return 'used';
        return 'new';
    }
    public static function match(array $source, array $candidate): ?string {
        if (self::condition($source)!==self::condition($candidate))return null;
        $a=self::ids($source);$b=self::ids($candidate);
        if ($a && $b){return array_intersect_key($a,$b)?'global_id':null;}
        // Model-part evidence alone requires the same declared manufacturer brand.
        $partA=self::part($source);$partB=self::part($candidate);
        $brandA=self::brand($source);$brandB=self::brand($candidate);
        if ($partA!=='' && $partA===$partB && strlen($brandA)>2 && $brandA===$brandB) return 'brand_part_number';
        return null;
    }
    public static function searchTerm(array $item): string {
        $ids=array_keys(self::ids($item));
        if ($ids) return substr(explode(':',$ids[0],2)[1],0,40);
        if (($part=self::part($item))!=='')return $part;
        return '';
    }
    public static function hasEvidence(array $item): bool {return self::searchTerm($item)!=='';}
}
