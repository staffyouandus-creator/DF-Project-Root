-- DealFinder v3.7.12: controllo SOLA LETTURA di una v3.7.11 gia migrata.
-- Selezionare my_dealfinder. Qualunque BLOCK o errore: fermare l'aggiornamento.
-- Non verifica marker, chiave privata, completezza del backup o funzionamento HTTP.
SELECT
 CASE WHEN DATABASE()='my_dealfinder' THEN 'PASS' ELSE 'BLOCK' END AS database_atteso,
 CASE WHEN (SELECT COUNT(*) FROM information_schema.TABLES
 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE' AND ENGINE='InnoDB'
 AND TABLE_NAME IN ('df_runtime_authority','df_runtime_rate_scope','df_runtime_rate_bucket','df_runtime_circuit','df_api_cache','df_api_cache_maintenance','df_creators_token_authority','df_creators_token_cache','df_discovery_registry','df_public_comparator_cache','df_public_comparator_event_state','df_public_comparator_events'))=12 THEN 'PASS' ELSE 'BLOCK' END AS tabelle_runtime,
 CASE WHEN (SELECT COUNT(*) FROM df_runtime_authority)=1 AND EXISTS(SELECT 1 FROM df_runtime_authority WHERE id=1 AND schema_version=1 AND authority='mysql' AND revision>=2) THEN 'PASS' ELSE 'BLOCK' END AS autorita_runtime,
 CASE WHEN (SELECT COUNT(*) FROM df_creators_token_authority)=1 AND EXISTS(SELECT 1 FROM df_creators_token_authority WHERE id=1 AND schema_version=1) THEN 'PASS' ELSE 'BLOCK' END AS registro_token,
 CASE WHEN (SELECT COUNT(*) FROM df_discovery_registry)=3 AND
 EXISTS(SELECT 1 FROM df_discovery_registry WHERE domain='authority' AND revision=1 AND payload='{"schema":1,"authority":"mysql"}' AND payload_sha256=UNHEX(SHA2(payload,256))) AND
 (SELECT COUNT(*) FROM df_discovery_registry WHERE domain IN ('browse_nodes','marketplace_capabilities') AND revision>=1 AND payload_sha256=UNHEX(SHA2(payload,256)))=2 THEN 'PASS' ELSE 'BLOCK' END AS registro_discovery,
 CASE WHEN (SELECT COUNT(DISTINCT event_type) FROM df_users_audit_log WHERE event_type IN ('runtime.authority.activate','runtime.token.authority.activate','runtime.discovery.authority.activate'))=3 THEN 'PASS' ELSE 'BLOCK' END AS audit_attivazioni;
