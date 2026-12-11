<?php
declare(strict_types=1);
require_once __DIR__.'/AdminSecurity.php';
/** Shared validation and CSV encoding; no synthetic records or session state. */
final class DF_AdminNewsletterSupport {
    public const LOCALES=['it','en','de','fr','es','nl','pl'];
    public static function filters(array $source): array {
        $q=$source['q']??'';$status=$source['status']??'';$locale=$source['locale']??'';$page=$source['page']??'1';$auditPage=$source['audit_page']??'1';
        if(!is_string($q)||strlen($q)>100||!is_string($status)||!in_array($status,['','active','unsubscribed'],true)||!is_string($locale)||!in_array($locale,array_merge([''],self::LOCALES),true)||!is_string($page)||!preg_match('/^[1-9][0-9]{0,3}$/D',$page)||!is_string($auditPage)||!preg_match('/^[1-9][0-9]{0,3}$/D',$auditPage)) throw new InvalidArgumentException('Filtro non valido');
        return ['q'=>trim($q),'status'=>$status,'locale'=>$locale,'page'=>(int)$page,'audit_page'=>(int)$auditPage];
    }
    public static function csvCell(string $s): string {
        // Protezione formula anche dopo spazi/control characters iniziali.
        return preg_match('/^[\x00-\x20]*[=+@-]|^[\t\r\n]/D',$s) ? "'".$s : $s;
    }
    public static function csv(array $rows): string {
        $fp=fopen('php://temp','w+b');if($fp===false)throw new RuntimeException('CSV non disponibile');
        $fields=['id','email','locale','status','source_page','consent_version','consent_at','created_at','updated_at'];
        try { fputcsv($fp,$fields,',','"','');foreach($rows as $r)fputcsv($fp,array_map(static fn($key)=>self::csvCell((string)$r[$key]),$fields),',','"','');rewind($fp);$csv=stream_get_contents($fp);if($csv===false)throw new RuntimeException('CSV non disponibile');return $csv; } finally { fclose($fp); }
    }
}
