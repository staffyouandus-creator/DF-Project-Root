-- CANDIDATE ONLY. No production DDL or automatic token import.
CREATE TABLE df_creators_token_cache (
 key_hash BINARY(32) NOT NULL PRIMARY KEY,
 key_version TINYINT UNSIGNED NOT NULL,
 stored_at BIGINT UNSIGNED NOT NULL,
 expires_at BIGINT UNSIGNED NOT NULL,
 nonce BINARY(12) NOT NULL,
 auth_tag BINARY(16) NOT NULL,
 ciphertext MEDIUMBLOB NOT NULL,
 INDEX ix_creators_token_expiry(expires_at,key_hash)
) ENGINE=InnoDB;
