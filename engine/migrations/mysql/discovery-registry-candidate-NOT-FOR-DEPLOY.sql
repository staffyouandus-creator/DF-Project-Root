-- Candidate schema only. No live DDL or implicit initialization.
CREATE TABLE df_discovery_registry (
 domain VARBINARY(32) NOT NULL PRIMARY KEY,
 revision BIGINT UNSIGNED NOT NULL,
 payload MEDIUMBLOB NOT NULL,
 payload_sha256 BINARY(32) NOT NULL
) ENGINE=InnoDB;
