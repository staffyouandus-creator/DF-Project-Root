-- CANDIDATE ONLY. No production DDL or implicit initialization.
CREATE TABLE df_api_cache (
 namespace VARBINARY(32) NOT NULL,
 key_hash BINARY(32) NOT NULL,
 stored_at BIGINT UNSIGNED NOT NULL,
 expires_at BIGINT UNSIGNED NOT NULL,
 payload MEDIUMBLOB NOT NULL,
 payload_sha256 BINARY(32) NOT NULL,
 PRIMARY KEY(namespace,key_hash),
 INDEX ix_api_cache_expiry(expires_at,namespace,key_hash)
) ENGINE=InnoDB;
CREATE TABLE df_api_cache_maintenance (
 id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
 last_cleanup BIGINT UNSIGNED NOT NULL
) ENGINE=InnoDB;
