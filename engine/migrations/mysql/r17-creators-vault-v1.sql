-- DealFinder R17 R12 — Creators credential vault schema v1
-- MANUAL MIGRATION ONLY. Never execute from a web request or deployment hook.
-- Preconditions: verified full backup and all six df_creators_* tables absent.
-- Initial authority is 'file'. No credential plaintext is inserted by this script.
CREATE TABLE df_creators_vault_schema (
    singleton_id TINYINT UNSIGNED NOT NULL,
    schema_version SMALLINT UNSIGNED NOT NULL,
    authority ENUM('file','mysql') NOT NULL DEFAULT 'file',
    authority_revision BIGINT UNSIGNED NOT NULL DEFAULT 0,
    updated_by BIGINT UNSIGNED NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (singleton_id)
) ENGINE=InnoDB;
INSERT INTO df_creators_vault_schema(singleton_id,schema_version) VALUES (1,1);
CREATE TABLE df_creators_vault_profiles (
    profile_id VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    credential_version VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    revision BIGINT UNSIGNED NOT NULL DEFAULT 0,
    client_id_cipher VARBINARY(2048) NULL,
    client_id_nonce BINARY(12) NULL,
    client_id_tag BINARY(16) NULL,
    client_secret_cipher VARBINARY(4096) NULL,
    client_secret_nonce BINARY(12) NULL,
    client_secret_tag BINARY(16) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (profile_id)
) ENGINE=InnoDB;
CREATE TABLE df_creators_vault_profile_revisions (
    profile_id VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    revision BIGINT UNSIGNED NOT NULL,
    credential_version VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    client_id_cipher VARBINARY(2048) NULL,
    client_id_nonce BINARY(12) NULL,
    client_id_tag BINARY(16) NULL,
    client_secret_cipher VARBINARY(4096) NULL,
    client_secret_nonce BINARY(12) NULL,
    client_secret_tag BINARY(16) NULL,
    actor_id BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (profile_id,revision),
    CONSTRAINT fk_df_creators_vault_revision_profile FOREIGN KEY (profile_id)
        REFERENCES df_creators_vault_profiles(profile_id) ON DELETE RESTRICT
) ENGINE=InnoDB;
CREATE TABLE df_creators_marketplace_profiles (
    marketplace_code CHAR(2) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    profile_id VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    revision BIGINT UNSIGNED NOT NULL DEFAULT 0,
    updated_by BIGINT UNSIGNED NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (marketplace_code),
    CONSTRAINT fk_df_creators_marketplace_profile FOREIGN KEY (profile_id)
        REFERENCES df_creators_vault_profiles(profile_id) ON DELETE RESTRICT
) ENGINE=InnoDB;
CREATE TABLE df_creators_marketplace_revisions (
    marketplace_code CHAR(2) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    revision BIGINT UNSIGNED NOT NULL,
    profile_id VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    actor_id BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (marketplace_code,revision),
    CONSTRAINT fk_df_creators_marketplace_revision_mapping FOREIGN KEY (marketplace_code)
        REFERENCES df_creators_marketplace_profiles(marketplace_code) ON DELETE RESTRICT,
    CONSTRAINT fk_df_creators_marketplace_revision_profile FOREIGN KEY (profile_id)
        REFERENCES df_creators_vault_profiles(profile_id) ON DELETE RESTRICT
) ENGINE=InnoDB;
CREATE TABLE df_creators_vault_audit (
    audit_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    actor_id BIGINT UNSIGNED NOT NULL,
    action VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    profile_id VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NULL,
    marketplace_code CHAR(2) CHARACTER SET ascii COLLATE ascii_bin NULL,
    revision BIGINT UNSIGNED NOT NULL,
    changed_fields VARCHAR(96) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (audit_id),
    KEY idx_df_creators_vault_audit_profile (profile_id,created_at),
    KEY idx_df_creators_vault_audit_market (marketplace_code,created_at)
) ENGINE=InnoDB;
