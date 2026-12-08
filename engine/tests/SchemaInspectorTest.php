<?php
declare(strict_types=1);

namespace DealFinder\Engine\Tests;

use DealFinder\Engine\Database\SchemaInspector;
use DealFinder\Engine\Database\SchemaMetadataReader;
use RuntimeException;

final class FakeMetadataReader implements SchemaMetadataReader
{
    public function __construct(public array $engines, public array $columns, public array $indexes)
    {
    }

    public function engine(string $table): ?string { return $this->engines[$table] ?? null; }
    public function columns(string $table): array { return $this->columns[$table] ?? []; }
    public function indexes(string $table): array { return $this->indexes[$table] ?? []; }
}

final class SchemaInspectorTest
{
    private static function assert(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    private static function validFixture(): array
    {
        $engines = [];
        $columns = [];
        $indexes = [];
        foreach (SchemaInspector::contracts() as $table => $contract) {
            $engines[$table] = 'InnoDB';
            foreach ($contract['columns'] as $name => $type) {
                $columns[$table][$name] = ['type' => $type, 'nullable' => false];
            }
            foreach ($contract['indexes'] as $name => $parts) {
                foreach ($parts as $i => [$nonUnique, $column]) {
                    $indexes[$table][$name][] = [
                        'non_unique' => $nonUnique,
                        'sequence' => $i + 1,
                        'column' => $column,
                        'sub_part' => null,
                    ];
                }
            }
        }
        return [$engines, $columns, $indexes];
    }

    public static function run(): int
    {
        $tests = 0;
        [$engines, $columns, $indexes] = self::validFixture();
        $ready = (new SchemaInspector(new FakeMetadataReader($engines, $columns, $indexes)))->inspect();
        self::assert($ready['overall'] === 'ready', 'Expected all tables ready');
        $tests++;

        $missing = (new SchemaInspector(new FakeMetadataReader([], [], [])))->inspect();
        self::assert($missing['overall'] === 'missing', 'Expected missing tables');
        $tests++;

        [$engines, $columns, $indexes] = self::validFixture();
        $engines['df_engine_schema_migrations'] = 'MyISAM';
        $engineReport = (new SchemaInspector(new FakeMetadataReader($engines, $columns, $indexes)))->inspect();
        self::assert($engineReport['tables']['df_engine_schema_migrations']['state'] === 'incompatible', 'Expected MyISAM rejection');
        $tests++;

        [$engines, $columns, $indexes] = self::validFixture();
        unset($columns['df_cache_snapshots']['payload_sha256']);
        $badColumn = (new SchemaInspector(new FakeMetadataReader($engines, $columns, $indexes)))->inspect();
        self::assert($badColumn['tables']['df_cache_snapshots']['state'] === 'incompatible', 'Expected missing column rejection');
        $tests++;

        [$engines, $columns, $indexes] = self::validFixture();
        unset($indexes['df_cache_operational_state']['PRIMARY']);
        $badPrimary = (new SchemaInspector(new FakeMetadataReader($engines, $columns, $indexes)))->inspect();
        self::assert($badPrimary['tables']['df_cache_operational_state']['state'] === 'incompatible', 'Expected missing primary key rejection');
        $tests++;

        [$engines, $columns, $indexes] = self::validFixture();
        unset($indexes['df_cache_operational_state']['idx_df_state_kind']);
        $badKindIndex = (new SchemaInspector(new FakeMetadataReader($engines, $columns, $indexes)))->inspect();
        self::assert(
            $badKindIndex['tables']['df_cache_operational_state']['state'] === 'incompatible'
            && in_array('idx_df_state_kind', $badKindIndex['tables']['df_cache_operational_state']['missing_indexes'], true),
            'Expected missing kind index rejection'
        );
        $tests++;

        return $tests;
    }
}
