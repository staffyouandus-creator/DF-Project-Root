-- DealFinder R15 — MySQL read-only schema audit
-- Run in phpMyAdmin against the existing DealFinder database.
-- SELECT statements only: no INSERT/UPDATE/DELETE/DDL.
-- Does not read business records, passwords, tokens or customer data.

-- 1) Server and database version
SELECT VERSION() AS mysql_version, @@version_comment AS version_comment,
       DATABASE() AS selected_database, @@default_storage_engine AS default_storage_engine,
       @@character_set_server AS server_charset, @@collation_server AS server_collation;

-- 2) Inventory of all DealFinder tables (TABLE_ROWS may be approximate for InnoDB)
SELECT TABLE_NAME, ENGINE, TABLE_ROWS,
       ROUND(DATA_LENGTH / 1024 / 1024, 2) AS data_mb,
       ROUND(INDEX_LENGTH / 1024 / 1024, 2) AS index_mb,
       TABLE_COLLATION
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND LEFT(TABLE_NAME, 3) = 'df_'
ORDER BY TABLE_NAME;

-- 3) Columns of persistence, newsletter and authentication tables
SELECT TABLE_NAME, ORDINAL_POSITION, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE,
       COLUMN_DEFAULT, COLUMN_KEY, EXTRA
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
    'df_cache_snapshots', 'df_cache_operational_state', 'df_engine_schema_migrations',
    'df_newsletter_subscribers', 'df_newsletter_audit', 'df_users', 'df_users_2fa',
    'df_users_otps', 'df_users_remembered', 'df_users_audit_log', 'df_members'
  )
ORDER BY TABLE_NAME, ORDINAL_POSITION;

-- 4) Indexes and primary/unique keys of the same tables
SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME, SUB_PART, INDEX_TYPE
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
    'df_cache_snapshots', 'df_cache_operational_state', 'df_engine_schema_migrations',
    'df_newsletter_subscribers', 'df_newsletter_audit', 'df_users', 'df_users_2fa',
    'df_users_otps', 'df_users_remembered', 'df_users_audit_log', 'df_members'
  )
ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;
