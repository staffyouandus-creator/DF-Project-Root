-- DealFinder v3.7.14 / verifica preliminare del punto 2
-- SOLA LETTURA: selezionare la base dati DealFinder in phpMyAdmin.
-- Unicamente metadati information_schema: nessun valore di configurazione,
-- credenziale, token, indirizzo email, contenuto o riga commerciale.
-- I gruppi sono il perimetro di controllo noto, non un inventario esaustivo.
-- COMPLETO significa solo che le tabelle attese sono BASE TABLE InnoDB.
-- Non certifica colonne, indici, revisioni, autorita, reader/writer o marker.
-- ASSENTE per il Creators Vault e' previsto prima della sua migrazione.
-- Non eseguire DDL, riparazioni o attivazioni a fronte di questi risultati.
SELECT d.dominio,
       COUNT(*) AS tabelle_attese,
       COUNT(t.TABLE_NAME) AS tabelle_presenti,
       SUM(CASE WHEN t.TABLE_TYPE='BASE TABLE' AND UPPER(t.ENGINE)='INNODB' THEN 1 ELSE 0 END) AS tabelle_innodb,
       CASE
           WHEN DATABASE() IS NULL THEN 'DATABASE_NON_SELEZIONATO'
           WHEN COUNT(t.TABLE_NAME)=0 THEN 'ASSENTE'
           WHEN COUNT(t.TABLE_NAME)<COUNT(*) THEN 'PARZIALE'
           WHEN SUM(CASE WHEN t.TABLE_TYPE='BASE TABLE' AND UPPER(t.ENGINE)='INNODB' THEN 1 ELSE 0 END)<>COUNT(*) THEN 'INCOMPATIBILE'
           ELSE 'COMPLETO'
       END AS stato_schema
FROM (
    SELECT '01_configurazioni_tecniche' AS dominio, 'df_settings_scope' AS tabella
    UNION ALL SELECT '01_configurazioni_tecniche', 'df_settings'
    UNION ALL SELECT '01_configurazioni_tecniche', 'df_settings_revisions'
    UNION ALL SELECT '01_configurazioni_tecniche', 'df_settings_schema_version'
    UNION ALL SELECT '02_cms_personalizzazioni', 'df_cms_setting_revision'
    UNION ALL SELECT '02_cms_personalizzazioni', 'df_cms_setting_field'
    UNION ALL SELECT '03_seo', 'df_seo_metadata_state'
    UNION ALL SELECT '03_seo', 'df_seo_metadata'
    UNION ALL SELECT '03_seo', 'df_seo_metadata_history'
    UNION ALL SELECT '04_blog', 'df_blog_archive_state'
    UNION ALL SELECT '04_blog', 'df_blog_archive_scope'
    UNION ALL SELECT '04_blog', 'df_blog_archive_record'
    UNION ALL SELECT '04_blog', 'df_blog_archive_history'
    UNION ALL SELECT '05_hero', 'df_hero_campaign_state'
    UNION ALL SELECT '05_hero', 'df_hero_campaign_record'
    UNION ALL SELECT '05_hero', 'df_hero_campaign_history'
    UNION ALL SELECT '06_snapshot_stati_commerciali', 'df_engine_schema_migrations'
    UNION ALL SELECT '06_snapshot_stati_commerciali', 'df_cache_snapshots'
    UNION ALL SELECT '06_snapshot_stati_commerciali', 'df_cache_operational_state'
    UNION ALL SELECT '07_runtime_cache', 'df_runtime_authority'
    UNION ALL SELECT '07_runtime_cache', 'df_runtime_rate_scope'
    UNION ALL SELECT '07_runtime_cache', 'df_runtime_rate_bucket'
    UNION ALL SELECT '07_runtime_cache', 'df_runtime_circuit'
    UNION ALL SELECT '07_runtime_cache', 'df_api_cache'
    UNION ALL SELECT '07_runtime_cache', 'df_api_cache_maintenance'
    UNION ALL SELECT '08_token_oauth', 'df_creators_token_authority'
    UNION ALL SELECT '08_token_oauth', 'df_creators_token_cache'
    UNION ALL SELECT '09_discovery', 'df_discovery_registry'
    UNION ALL SELECT '09_discovery', 'df_public_comparator_cache'
    UNION ALL SELECT '09_discovery', 'df_public_comparator_event_state'
    UNION ALL SELECT '09_discovery', 'df_public_comparator_events'
    UNION ALL SELECT '10_newsletter', 'df_newsletter_subscribers'
    UNION ALL SELECT '10_newsletter', 'df_newsletter_audit'
    UNION ALL SELECT '11_admin_account', 'df_users'
    UNION ALL SELECT '11_admin_account', 'df_users_2fa'
    UNION ALL SELECT '11_admin_account', 'df_users_otps'
    UNION ALL SELECT '11_admin_account', 'df_users_remembered'
    UNION ALL SELECT '11_admin_account', 'df_users_audit_log'
    UNION ALL SELECT '11_admin_account', 'df_members'
    UNION ALL SELECT '12_creators_credentials_vault', 'df_creators_vault_schema'
    UNION ALL SELECT '12_creators_credentials_vault', 'df_creators_vault_profiles'
    UNION ALL SELECT '12_creators_credentials_vault', 'df_creators_vault_profile_revisions'
    UNION ALL SELECT '12_creators_credentials_vault', 'df_creators_marketplace_profiles'
    UNION ALL SELECT '12_creators_credentials_vault', 'df_creators_marketplace_revisions'
    UNION ALL SELECT '12_creators_credentials_vault', 'df_creators_vault_audit'
) AS d
LEFT JOIN information_schema.TABLES AS t
       ON t.TABLE_SCHEMA=DATABASE() AND t.TABLE_NAME=d.tabella
GROUP BY d.dominio
ORDER BY d.dominio;
