-- CANDIDATE ONLY. No production DDL or implicit initialization.
CREATE TABLE df_runtime_authority (
 id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
 schema_version SMALLINT UNSIGNED NOT NULL,
 authority ENUM('legacy','mysql') NOT NULL,
 revision BIGINT UNSIGNED NOT NULL
) ENGINE=InnoDB;
