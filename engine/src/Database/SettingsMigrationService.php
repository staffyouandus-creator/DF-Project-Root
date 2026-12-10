<?php
declare(strict_types=1);

/** Explicit shadow import for typed settings; never changes runtime authority. */
final class DF_SettingsMigrationService {
    public function __construct(private DF_SettingsRepository $repository) {}
    private static function leaves(array $values, int $depth = 0): int {
        if ($depth > 16) throw new InvalidArgumentException('Settings nesting limit');
        $count = 0; foreach ($values as $value) { $count += is_array($value) ? self::leaves($value, $depth + 1) : 1; if ($count > 10000) throw new InvalidArgumentException('Settings size limit'); }
        return $count;
    }
    /** Caller must verify Admin role, MFA, CSRF and actor identity. Returns counts only. */
    public function importShadow(string $domain, Closure $readSource, int $expectedRevision, int $actorId, bool $explicitApproval): array {
        if (!$explicitApproval) throw new LogicException('Explicit shadow import approval required');
        if ($expectedRevision < 0 || $actorId <= 0) throw new InvalidArgumentException('Invalid migration revision or actor');
        $source = $readSource($domain);
        if (!is_array($source)) throw new InvalidArgumentException('Legacy settings source is not an array');
        $parts = DF_SettingsRepository::splitLocal($domain, $source);
        $owned = $parts['values']; $residualCount = self::leaves($parts['residual']);
        $current = $this->repository->read($domain);
        if ($current['revision'] !== $expectedRevision) throw new RuntimeException('Stale settings revision');
        if ($current['revision'] > 0) {
            if ($current['values'] !== $owned) throw new RuntimeException('SQL shadow differs; explicit reconciliation required');
            if ($readSource($domain) !== $source) throw new RuntimeException('Legacy source changed during shadow verification');
            return ['status'=>'identical','domain'=>$domain,'revision'=>$current['revision'],'imported_fields'=>0,'residual_fields'=>$residualCount];
        }
        if ($readSource($domain) !== $source) throw new RuntimeException('Legacy source changed before shadow import');
        $saved = $this->repository->replace($domain, $expectedRevision, $owned, $actorId);
        // SQL remains shadow-only. A file change during the write requires a fresh preflight.
        if ($readSource($domain) !== $source) return ['status'=>'source_changed_after_import','domain'=>$domain,'revision'=>$saved['revision'],'imported_fields'=>count($owned),'residual_fields'=>$residualCount];
        $verified = $this->repository->read($domain);
        if ($verified['revision'] !== $saved['revision'] || $verified['values'] !== $owned) throw new RuntimeException('Shadow import readback mismatch');
        return ['status'=>'imported','domain'=>$domain,'revision'=>$verified['revision'],'imported_fields'=>count($owned),'residual_fields'=>$residualCount];
    }
}
