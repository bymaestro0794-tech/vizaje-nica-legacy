CREATE TABLE IF NOT EXISTS client_social_identities (
    provider VARCHAR(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    provider_subject VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    client_id BIGINT UNSIGNED NOT NULL,
    linked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (provider, provider_subject),
    UNIQUE KEY social_client_provider (client_id, provider)
) ENGINE=InnoDB;
