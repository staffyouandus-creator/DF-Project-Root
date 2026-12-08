<?php
declare(strict_types=1);

namespace DealFinder\Engine\Database;

use PDO;
use RuntimeException;

/** PDO implementation restricted to SELECTs against information_schema. */
final class PdoSchemaMetadataReader implements SchemaMetadataReader
{
    public function __construct(private PDO $pdo)
    {
    }

    private function assertTableName(string $table): void
    {
        if (!preg_match('/^df_[a-z0-9_]{1,60}$/D', $table)) {
            throw new RuntimeException('Invalid schema table identifier');
        }
    }

    public function engine(string $table): ?string
    {
        $this->assertTableName($table);
        $statement = $this->pdo->prepare(
            "SELECT ENGINE FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND TABLE_TYPE = 'BASE TABLE' LIMIT 1"
        );
        if (!$statement || !$statement->execute([$table])) {
            throw new RuntimeException('Schema metadata unavailable');
        }
        $value = $statement->fetchColumn();
        $statement->closeCursor();
        return $value === false ? null : (string) $value;
    }

    public function columns(string $table): array
    {
        $this->assertTableName($table);
        $statement = $this->pdo->prepare(
            'SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION'
        );
        if (!$statement || !$statement->execute([$table])) {
            throw new RuntimeException('Schema metadata unavailable');
        }
        $result = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $name = (string) ($row['COLUMN_NAME'] ?? '');
            if ($name === '') {
                continue;
            }
            $result[$name] = [
                'type' => strtolower((string) ($row['COLUMN_TYPE'] ?? '')),
                'nullable' => strtoupper((string) ($row['IS_NULLABLE'] ?? 'YES')) !== 'NO',
            ];
        }
        $statement->closeCursor();
        return $result;
    }

    public function indexes(string $table): array
    {
        $this->assertTableName($table);
        $statement = $this->pdo->prepare(
            'SELECT INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME, SUB_PART
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?
             ORDER BY INDEX_NAME, SEQ_IN_INDEX'
        );
        if (!$statement || !$statement->execute([$table])) {
            throw new RuntimeException('Schema metadata unavailable');
        }
        $result = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $name = (string) ($row['INDEX_NAME'] ?? '');
            $column = (string) ($row['COLUMN_NAME'] ?? '');
            if ($name === '' || $column === '') {
                continue;
            }
            $result[$name][] = [
                'non_unique' => (int) ($row['NON_UNIQUE'] ?? 1),
                'sequence' => (int) ($row['SEQ_IN_INDEX'] ?? 0),
                'column' => $column,
                'sub_part' => $row['SUB_PART'] === null ? null : (int) $row['SUB_PART'],
            ];
        }
        $statement->closeCursor();
        return $result;
    }
}
