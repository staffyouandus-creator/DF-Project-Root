-- DealFinder R15 — canonical schema expected by DF_PortalCacheSchema.
-- The table may already exist on the AlterVista database.
-- IF NOT EXISTS does not validate an existing table: run the read-only schema inspector first.
-- Development artifact only. Never run this script on production in this tranche.

CREATE TABLE IF NOT EXISTS `df_cache_snapshots` (
  `cache_key` varbinary(255) NOT NULL,
  `kind` varchar(16) NOT NULL,
  `market` char(2) NOT NULL,
  `fetched_at` bigint unsigned NOT NULL,
  `expires_at` bigint unsigned NOT NULL,
  `payload` mediumblob NOT NULL,
  `payload_sha256` binary(32) NOT NULL,
  PRIMARY KEY (`cache_key`),
  KEY `idx_df_cache_expiry` (`expires_at`, `cache_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
