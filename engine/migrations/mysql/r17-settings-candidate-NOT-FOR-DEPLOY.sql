-- Candidate only. Never executed on AlterVista by an application or CI.
-- Confirm schema names, existing migration ledger, backup and approval before any live DDL.
CREATE TABLE df_settings_scope (
  domain VARBINARY(32) NOT NULL PRIMARY KEY,
  revision BIGINT UNSIGNED NOT NULL DEFAULT 0,
  payload_sha256 BINARY(32) NULL
) ENGINE=InnoDB;
CREATE TABLE df_settings (
  domain VARBINARY(32) NOT NULL,
  setting_key VARBINARY(96) NOT NULL,
  value_type ENUM('bool','int','float','string') NOT NULL,
  value_json VARBINARY(128) NOT NULL,
  PRIMARY KEY(domain,setting_key),
  FOREIGN KEY(domain) REFERENCES df_settings_scope(domain)
) ENGINE=InnoDB;
CREATE TABLE df_settings_revisions (
  domain VARBINARY(32) NOT NULL,
  revision BIGINT UNSIGNED NOT NULL,
  actor_id BIGINT UNSIGNED NOT NULL,
  payload VARBINARY(4096) NOT NULL,
  payload_sha256 BINARY(32) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(domain,revision),
  FOREIGN KEY(domain) REFERENCES df_settings_scope(domain)
) ENGINE=InnoDB;
INSERT INTO df_settings_scope(domain) VALUES ('offers'),('provider');
