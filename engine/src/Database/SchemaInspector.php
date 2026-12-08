<?php
declare(strict_types=1);

namespace DealFinder\Engine\Database;

use Throwable;

/** Read-only structural inspection for the first R15 persistence tables. */
final class SchemaInspector
{
    public static function contracts(): array
    {
        return [
            'df_engine_schema_migrations' => [
                'columns' => [
                    'migration_id' => 'varchar(64)',
                    'checksum_sha256' => 'binary(32)',
                    'applied_at' => 'datetime(6)',
                    'execution_ms' => 'int unsigned',
                ],
                'indexes' => ['PRIMARY' => [[0, 'migration_id']]],
            ],
            'df_cache_snapshots' => [
                'columns' => [
                    'cache_key' => 'varbinary(255)',
                    'kind' => 'varchar(16)',
                    'market' => 'char(2)',
                    'fetched_at' => 'bigint unsigned',
                    'expires_at' => 'bigint unsigned',
                    'payload' => 'mediumblob',
                    'payload_sha256' => 'binary(32)',
                ],
                'indexes' => [
                    'PRIMARY' => [[0, 'cache_key']],
                    'idx_df_cache_expiry' => [[1, 'expires_at'], [1, 'cache_key']],
                ],
            ],
            'df_cache_operational_state' => [
                'columns' => [
                    'state_key' => 'varbinary(255)',
                    'kind' => 'varchar(16)',
                    'payload' => 'mediumblob',
                    'payload_sha256' => 'binary(32)',
                    'file_mtime' => 'bigint unsigned',
                    'copied_at' => 'bigint unsigned',
                ],
                'indexes' => [
                    'PRIMARY' => [[0, 'state_key']],
                    'idx_df_state_kind' => [[1, 'kind']],
                ],
            ],
        ];
    }

    public function __construct(private SchemaMetadataReader $reader)
    {
    }

    /** Does not read business rows and does not issue DDL/DML. */
    public function inspect(): array
    {
        $reports = [];
        foreach (self::contracts() as $table => $contract) {
            try {
                $engine = $this->reader->engine($table);
                if ($engine === null) {
                    $reports[$table] = [
                        'state' => 'missing',
                        'engine' => null,
                        'missing_columns' => array_keys($contract['columns']),
                        'unexpected_columns' => [],
                        'column_mismatches' => [],
                        'missing_indexes' => array_keys($contract['indexes']),
                        'index_mismatches' => [],
                        'unexpected_indexes' => [],
                    ];
                    continue;
                }

                $actualColumns = $this->reader->columns($table);
                $actualIndexes = $this->reader->indexes($table);
                $missingColumns = array_values(array_diff(array_keys($contract['columns']), array_keys($actualColumns)));
                $unexpectedColumns = array_values(array_diff(array_keys($actualColumns), array_keys($contract['columns'])));
                $columnMismatches = [];

                foreach ($contract['columns'] as $name => $expectedType) {
                    if (!isset($actualColumns[$name])) {
                        continue;
                    }
                    $actual = $actualColumns[$name];
                    if (($actual['type'] ?? null) !== $expectedType || ($actual['nullable'] ?? true) !== false) {
                        $columnMismatches[$name] = [
                            'expected_type' => $expectedType,
                            'actual_type' => $actual['type'] ?? null,
                            'expected_nullable' => false,
                            'actual_nullable' => $actual['nullable'] ?? null,
                        ];
                    }
                }

                $missingIndexes = [];
                $indexMismatches = [];
                foreach ($contract['indexes'] as $indexName => $expectedParts) {
                    if (!isset($actualIndexes[$indexName])) {
                        $missingIndexes[] = $indexName;
                        continue;
                    }
                    $actualParts = [];
                    foreach ($actualIndexes[$indexName] as $part) {
                        $actualParts[] = ($part['sub_part'] ?? null) !== null
                            ? [-1, (string) $part['column']]
                            : [(int) $part['non_unique'], (string) $part['column']];
                    }
                    if ($actualParts !== $expectedParts) {
                        $indexMismatches[$indexName] = [
                            'expected' => $expectedParts,
                            'actual' => $actualParts,
                        ];
                    }
                }

                $unexpectedIndexes = array_values(array_diff(array_keys($actualIndexes), array_keys($contract['indexes'])));
                $compatible = strcasecmp($engine, 'InnoDB') === 0
                    && $missingColumns === []
                    && $unexpectedColumns === []
                    && $columnMismatches === []
                    && $missingIndexes === []
                    && $indexMismatches === [];

                $reports[$table] = [
                    'state' => $compatible ? 'ready' : 'incompatible',
                    'engine' => $engine,
                    'missing_columns' => $missingColumns,
                    'unexpected_columns' => $unexpectedColumns,
                    'column_mismatches' => $columnMismatches,
                    'missing_indexes' => $missingIndexes,
                    'index_mismatches' => $indexMismatches,
                    'unexpected_indexes' => $unexpectedIndexes,
                ];
            } catch (Throwable $error) {
                $reports[$table] = [
                    'state' => 'unavailable',
                    'engine' => null,
                    'reason' => 'metadata_query_failed',
                ];
            }
        }

        $states = array_column($reports, 'state');
        $overall = in_array('unavailable', $states, true)
            ? 'unavailable'
            : (in_array('incompatible', $states, true)
                ? 'incompatible'
                : (in_array('missing', $states, true) ? 'missing' : 'ready'));

        return ['overall' => $overall, 'tables' => $reports];
    }
}
