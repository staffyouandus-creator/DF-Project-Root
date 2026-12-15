-- DealFinder v3.7.29 — preflight autorità/persistenze
-- SOLO SELECT: nessun DDL, DML, reset, purge, modifica o chiamata provider.
-- Non restituisce email, token, chiavi, verifier, payload o dati personali.
-- Database atteso: my_dealfinder — MySQL 8.0.45.

SELECT DATABASE() AS database_name, VERSION() AS mysql_version,
       UTC_TIMESTAMP() AS rilevazione_utc, UNIX_TIMESTAMP() AS rilevazione_epoch;

SELECT expected.table_name, COALESCE(t.TABLE_TYPE,'MISSING') AS table_type,
       COALESCE(t.ENGINE,'MISSING') AS engine
FROM (
    SELECT 'df_runtime_authority' AS table_name UNION ALL
    SELECT 'df_creators_token_authority' UNION ALL SELECT 'df_creators_token_cache' UNION ALL
    SELECT 'df_discovery_registry' UNION ALL
    SELECT 'df_blog_archive_state' UNION ALL SELECT 'df_blog_archive_scope' UNION ALL
    SELECT 'df_blog_archive_record' UNION ALL SELECT 'df_blog_archive_history' UNION ALL
    SELECT 'df_hero_campaign_state' UNION ALL SELECT 'df_hero_campaign_record' UNION ALL
    SELECT 'df_hero_campaign_history' UNION ALL
    SELECT 'df_creators_vault_schema' UNION ALL SELECT 'df_creators_vault_profiles' UNION ALL
    SELECT 'df_creators_marketplace_profiles' UNION ALL
    SELECT 'df_creators_vault_profile_revisions' UNION ALL
    SELECT 'df_creators_marketplace_revisions' UNION ALL SELECT 'df_creators_vault_audit' UNION ALL
    SELECT 'df_settings_schema_version' UNION ALL SELECT 'df_users_audit_log' UNION ALL
    SELECT 'df_newsletter_subscribers' UNION ALL SELECT 'df_newsletter_audit' UNION ALL
    SELECT 'df_cache_snapshots' UNION ALL SELECT 'df_api_cache' UNION ALL
    SELECT 'df_authority_receipts'
) AS expected
LEFT JOIN information_schema.TABLES t
  ON t.TABLE_SCHEMA=DATABASE() AND t.TABLE_NAME=expected.table_name
ORDER BY expected.table_name;

SELECT id,schema_version,authority,revision FROM df_runtime_authority WHERE id=1;
SELECT migration_key,schema_version FROM df_settings_schema_version ORDER BY migration_key;
SELECT id,schema_version,OCTET_LENGTH(key_verifier) AS verifier_bytes
FROM df_creators_token_authority ORDER BY id;

SELECT domain,revision,OCTET_LENGTH(payload) AS payload_bytes,
       (payload_sha256=UNHEX(SHA2(payload,256))) AS hash_ok,
       CASE WHEN domain='authority'
            THEN (payload=CONVERT('{"schema":1,"authority":"mysql"}' USING binary))
            ELSE NULL END AS authority_ledger_ok
FROM df_discovery_registry ORDER BY domain;

SELECT id,schema_version,authority,generation,(payload_sha256 IS NOT NULL) AS digest_present
FROM df_blog_archive_state WHERE id=1;
SELECT id,schema_version,authority,generation,(payload_sha256 IS NOT NULL) AS digest_present
FROM df_hero_campaign_state WHERE id=1;

SELECT singleton_id,schema_version,authority,authority_revision
FROM df_creators_vault_schema WHERE singleton_id=1;
SELECT COUNT(*) AS profili_vault FROM df_creators_vault_profiles;
SELECT COUNT(*) AS associazioni_marketplace FROM df_creators_marketplace_profiles;

SELECT status,COUNT(*) AS totale FROM df_newsletter_subscribers
GROUP BY status ORDER BY status;
SELECT COUNT(*) AS eventi_audit_newsletter,MAX(event_at) AS ultimo_evento_utc
FROM df_newsletter_audit;

WITH tipi AS (
    SELECT 'runtime.authority.activate' AS event_type UNION ALL
    SELECT 'runtime.authority.rollback' UNION ALL
    SELECT 'runtime.token.authority.activate' UNION ALL
    SELECT 'runtime.discovery.authority.activate' UNION ALL
    SELECT 'blog.authority.activate' UNION ALL
    SELECT 'blog.authority.deactivate' UNION ALL
    SELECT 'hero_campaign.authority.activate' UNION ALL
    SELECT 'hero_campaign.authority.deactivate'
)
SELECT tipi.event_type,COUNT(a.id) AS totale,MAX(a.event_at) AS ultimo_epoch
FROM tipi LEFT JOIN df_users_audit_log a ON a.event_type=tipi.event_type
GROUP BY tipi.event_type ORDER BY tipi.event_type;

SELECT COUNT(*) AS snapshot_totali,
       COALESCE(SUM(expires_at>=UNIX_TIMESTAMP() AND fetched_at<=UNIX_TIMESTAMP()),0) AS snapshot_freschi,
       MAX(fetched_at) AS ultimo_snapshot_epoch
FROM df_cache_snapshots;
SELECT kind,market,COUNT(*) AS totali,
       SUM(expires_at>=UNIX_TIMESTAMP() AND fetched_at<=UNIX_TIMESTAMP()) AS freschi,
       MAX(fetched_at) AS ultimo_epoch
FROM df_cache_snapshots GROUP BY kind,market ORDER BY kind,market;
SELECT namespace,COUNT(*) AS totali,SUM(expires_at>=UNIX_TIMESTAMP()) AS freschi,
       MAX(stored_at) AS ultimo_epoch
FROM df_api_cache GROUP BY namespace ORDER BY namespace;

SELECT EVENT_OBJECT_TABLE,TRIGGER_NAME,EVENT_MANIPULATION
FROM information_schema.TRIGGERS
WHERE TRIGGER_SCHEMA=DATABASE()
  AND EVENT_OBJECT_TABLE IN (
    'df_runtime_authority','df_creators_token_authority','df_discovery_registry',
    'df_blog_archive_state','df_blog_archive_scope','df_hero_campaign_state',
    'df_creators_vault_schema','df_settings_schema_version','df_users_audit_log',
    'df_newsletter_subscribers','df_newsletter_audit'
  )
ORDER BY EVENT_OBJECT_TABLE,TRIGGER_NAME;

-- Nota: questo script controlla il database aperto in phpMyAdmin.
-- Non può da solo confrontarlo con la connessione privata usata da DF_Newsletter::connection().
-- La verifica same-database Newsletter sarà esposta nel preflight Admin dedicato.
