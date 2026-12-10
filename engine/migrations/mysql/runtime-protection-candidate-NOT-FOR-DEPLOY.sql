-- CANDIDATE ONLY. No production DDL or implicit initialization.
CREATE TABLE df_runtime_rate_scope (
 scope VARBINARY(64) NOT NULL PRIMARY KEY
) ENGINE=InnoDB;
CREATE TABLE df_runtime_rate_bucket (
 scope VARBINARY(64) NOT NULL,
 client_hash BINARY(32) NOT NULL,
 window_start BIGINT UNSIGNED NOT NULL,
 requests INT UNSIGNED NOT NULL,
 PRIMARY KEY(scope,client_hash),
 INDEX ix_runtime_rate_expiry(scope,window_start),
 FOREIGN KEY(scope) REFERENCES df_runtime_rate_scope(scope)
) ENGINE=InnoDB;
CREATE TABLE df_runtime_circuit (
 scope VARBINARY(64) NOT NULL PRIMARY KEY,
 reason VARBINARY(32) NOT NULL,
 open_until BIGINT UNSIGNED NOT NULL,
 updated_at BIGINT UNSIGNED NOT NULL
) ENGINE=InnoDB;
