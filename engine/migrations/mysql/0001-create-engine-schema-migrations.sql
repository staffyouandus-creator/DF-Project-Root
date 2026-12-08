-- DealFinder R15 — schema migration ledger.
-- Development artifact only. Do not execute against production without an approved plan.
-- The migration runner must verify the table structure and immutable checksums.

CREATE TABLE IF NOT EXISTS `df_engine_schema_migrations` (
  `migration_id` varchar(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `checksum_sha256` binary(32) NOT NULL,
  `applied_at` datetime(6) NOT NULL,
  `execution_ms` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`migration_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
