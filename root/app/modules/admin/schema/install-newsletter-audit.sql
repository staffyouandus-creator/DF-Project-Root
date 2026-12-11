-- Migration v3.4.23: does not modify existing subscribers or authentication tables.
CREATE TABLE IF NOT EXISTS df_newsletter_audit (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    event_at DATETIME NOT NULL,
    actor_id INT UNSIGNED NOT NULL,
    action ENUM('export','unsubscribe','delete','import') NOT NULL,
    affected INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    KEY df_newsletter_audit_at (event_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
