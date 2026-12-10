-- CANDIDATE ONLY. Provision under maintenance alongside encrypted cache.
CREATE TABLE df_creators_token_authority (
 id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
 schema_version SMALLINT UNSIGNED NOT NULL,
 key_verifier BINARY(32) NOT NULL
) ENGINE=InnoDB;
