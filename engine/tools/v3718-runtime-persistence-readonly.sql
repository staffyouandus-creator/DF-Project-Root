-- DealFinder v3.7.18 — read-only runtime persistence schema audit
-- Run in phpMyAdmin with the existing DealFinder database selected.
-- SELECT statements against INFORMATION_SCHEMA only.
-- No INSERT/UPDATE/DELETE/DDL, no session variables, no payloads, no credentials,
-- no tokens, no email addresses, no subscriber rows and no commercial records.
-- TABLE_ROWS for InnoDB is approximate. This script checks schema metadata only;
-- it does NOT prove which runtime factory/selector is active.

-- 1) Server and selected database
SELECT VERSION() AS mysql_version,
       @@version_comment AS version_comment,
       DATABASE() AS selected_database,
       @@default_storage_engine AS default_storage_engine,
       @@character_set_server AS server_charset,
       @@collation_server AS server_collation;

-- 2) Presence and engine of previously promoted and still-candidate domains
SELECT expected.domain,
       expected.table_name,
       t.TABLE_TYPE,
       t.ENGINE,
       t.TABLE_ROWS AS approximate_rows,
       CASE
         WHEN DATABASE() IS NULL THEN 'DATABASE_NON_SELEZIONATO'
         WHEN t.TABLE_NAME IS NULL THEN 'ASSENTE'
         WHEN t.TABLE_TYPE <> 'BASE TABLE' THEN 'NON_BASE_TABLE'
         WHEN UPPER(COALESCE(t.ENGINE, '')) <> 'INNODB' THEN 'ENGINE_INCOMPATIBILE'
         ELSE 'PRESENTE_INNODB'
       END AS schema_presence
FROM (
  SELECT 'settings' AS domain, 'df_settings_scope' AS table_name
  UNION ALL SELECT 'settings', 'df_settings'
  UNION ALL SELECT 'settings', 'df_settings_revisions'
  UNION ALL SELECT 'settings', 'df_settings_schema_version'
  UNION ALL SELECT 'cms', 'df_cms_setting_revision'
  UNION ALL SELECT 'cms', 'df_cms_setting_field'
  UNION ALL SELECT 'seo', 'df_seo_metadata_state'
  UNION ALL SELECT 'seo', 'df_seo_metadata'
  UNION ALL SELECT 'seo', 'df_seo_metadata_history'
  UNION ALL SELECT 'blog', 'df_blog_archive_state'
  UNION ALL SELECT 'blog', 'df_blog_archive_scope'
  UNION ALL SELECT 'blog', 'df_blog_archive_record'
  UNION ALL SELECT 'blog', 'df_blog_archive_history'
  UNION ALL SELECT 'hero', 'df_hero_campaign_state'
  UNION ALL SELECT 'hero', 'df_hero_campaign_record'
  UNION ALL SELECT 'hero', 'df_hero_campaign_history'
  UNION ALL SELECT 'commercial_r16', 'df_engine_schema_migrations'
  UNION ALL SELECT 'commercial_r16', 'df_cache_snapshots'
  UNION ALL SELECT 'commercial_r16', 'df_cache_operational_state'
  UNION ALL SELECT 'runtime_candidate', 'df_runtime_authority'
  UNION ALL SELECT 'runtime_candidate', 'df_runtime_rate_scope'
  UNION ALL SELECT 'runtime_candidate', 'df_runtime_rate_bucket'
  UNION ALL SELECT 'runtime_candidate', 'df_runtime_circuit'
  UNION ALL SELECT 'runtime_candidate', 'df_api_cache'
  UNION ALL SELECT 'runtime_candidate', 'df_api_cache_maintenance'
  UNION ALL SELECT 'token_authority', 'df_creators_token_authority'
  UNION ALL SELECT 'token_authority', 'df_creators_token_cache'
  UNION ALL SELECT 'discovery', 'df_discovery_registry'
  UNION ALL SELECT 'discovery', 'df_public_comparator_cache'
  UNION ALL SELECT 'discovery', 'df_public_comparator_event_state'
  UNION ALL SELECT 'discovery', 'df_public_comparator_events'
  UNION ALL SELECT 'newsletter', 'df_newsletter_subscribers'
  UNION ALL SELECT 'newsletter', 'df_newsletter_audit'
  UNION ALL SELECT 'admin_accounts', 'df_users'
  UNION ALL SELECT 'admin_accounts', 'df_users_2fa'
  UNION ALL SELECT 'admin_accounts', 'df_users_otps'
  UNION ALL SELECT 'admin_accounts', 'df_users_remembered'
  UNION ALL SELECT 'admin_accounts', 'df_users_audit_log'
  UNION ALL SELECT 'admin_accounts', 'df_members'
  UNION ALL SELECT 'creators_vault', 'df_creators_vault_schema'
  UNION ALL SELECT 'creators_vault', 'df_creators_vault_profiles'
  UNION ALL SELECT 'creators_vault', 'df_creators_vault_profile_revisions'
  UNION ALL SELECT 'creators_vault', 'df_creators_marketplace_profiles'
  UNION ALL SELECT 'creators_vault', 'df_creators_marketplace_revisions'
  UNION ALL SELECT 'creators_vault', 'df_creators_vault_audit'
) AS expected
LEFT JOIN information_schema.TABLES AS t
  ON t.TABLE_SCHEMA = DATABASE()
 AND t.TABLE_NAME = expected.table_name
ORDER BY expected.domain, expected.table_name;

-- 3) Exact columns for runtime/candidate and authority tables.
-- Column names/types only; no row values or payloads.
SELECT TABLE_NAME, ORDINAL_POSITION, COLUMN_NAME, COLUMN_TYPE,
       IS_NULLABLE, COLUMN_DEFAULT, COLUMN_KEY, EXTRA
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
    'df_settings_schema_version',
    'df_blog_archive_state',
    'df_seo_metadata_state',
    'df_hero_campaign_state',
    'df_engine_schema_migrations',
    'df_cache_snapshots',
    'df_cache_operational_state',
    'df_runtime_authority',
    'df_runtime_rate_scope',
    'df_runtime_rate_bucket',
    'df_runtime_circuit',
    'df_api_cache',
    'df_api_cache_maintenance',
    'df_creators_token_authority',
    'df_creators_token_cache',
    'df_discovery_registry',
    'df_public_comparator_cache',
    'df_public_comparator_event_state',
    'df_public_comparator_events'
  )
ORDER BY TABLE_NAME, ORDINAL_POSITION;

-- 4) Primary/unique and supporting indexes for the same tables.
SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX,
       COLUMN_NAME, SUB_PART, INDEX_TYPE
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
    'df_settings_schema_version',
    'df_blog_archive_state',
    'df_seo_metadata_state',
    'df_hero_campaign_state',
    'df_engine_schema_migrations',
    'df_cache_snapshots',
    'df_cache_operational_state',
    'df_runtime_authority',
    'df_runtime_rate_scope',
    'df_runtime_rate_bucket',
    'df_runtime_circuit',
    'df_api_cache',
    'df_api_cache_maintenance',
    'df_creators_token_authority',
    'df_creators_token_cache',
    'df_discovery_registry',
    'df_public_comparator_cache',
    'df_public_comparator_event_state',
    'df_public_comparator_events'
  )
ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;
