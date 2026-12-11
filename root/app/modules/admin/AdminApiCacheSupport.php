<?php
declare(strict_types=1);
require_once __DIR__.'/AdminSecurity.php';
/** Formatting and role checks for the operational dashboard. */
final class DF_AdminApiCacheSupport {
    public static function allows(array $member): bool {
        return DF_AdminSecurity::permits($member['role']??null,'api.read');
    }
    public static function percent(?float $ratio): string { return $ratio===null?'N/D':number_format($ratio*100,1,',','.').'%'; }
    public static function budgetRatio(array $budget): ?float {
        if ($budget['used_today']===null || $budget['soft_cap']<=0) return null;
        return $budget['used_today']/$budget['soft_cap'];
    }
}
