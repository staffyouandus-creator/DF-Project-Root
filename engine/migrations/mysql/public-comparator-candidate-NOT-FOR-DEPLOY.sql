-- Candidate schema only. No live DDL. Keep comparator configuration disabled.
CREATE TABLE df_public_comparator_cache (
 key_hash BINARY(32) PRIMARY KEY,
 stored_at BIGINT UNSIGNED NOT NULL,
 expires_at BIGINT UNSIGNED NOT NULL,
 payload MEDIUMBLOB NOT NULL,
 payload_sha256 BINARY(32) NOT NULL,
 INDEX ix_comparator_cache_expiry(expires_at)
) ENGINE=InnoDB;
CREATE TABLE df_public_comparator_event_state (
 source VARBINARY(16) NOT NULL,
 event_name VARBINARY(48) NOT NULL,
 http SMALLINT UNSIGNED NOT NULL,
 last_at BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY(source,event_name,http),
 INDEX ix_comparator_event_state_last(last_at)
) ENGINE=InnoDB;
CREATE TABLE df_public_comparator_events (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 source VARBINARY(16) NOT NULL,
 event_name VARBINARY(48) NOT NULL,
 http SMALLINT UNSIGNED NOT NULL,
 event_at BIGINT UNSIGNED NOT NULL,
 INDEX ix_comparator_event_at(event_at)
) ENGINE=InnoDB;
