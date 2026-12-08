-- DealFinder R15 — canonical schema expected by DF_PortalOperationalStateMigration.
-- The table may already exist on the AlterVista database.
-- IF NOT EXISTS does not validate an existing table: run the read-only schema inspector first.
-- The kind index is present in the existing my_dealfinder database and is retained here.
-- Development artifact only. Never run this script on production in this tranche.

CREATE TABLE IF NOT EXISTS `df_cache_operational_state` (
  `state_key` varbinary(255) NOT NULL,
  `kind` varchar(16) NOT NULL,
  `payload` mediumblob NOT NULL,
  `payload_sha256` binary(32) NOT NULL,
  `file_mtime` bigint unsigned NOT NULL,
  `copied_at` bigint unsigned NOT NULL,
  PRIMARY KEY (`state_key`),
  KEY `idx_df_state_kind` (`kind`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
