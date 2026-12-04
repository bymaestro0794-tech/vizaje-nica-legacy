-- Apply after the legacy creator referral links patch.
ALTER TABLE legacy_creator_referral_links
    MODIFY link_type ENUM('homepage','product','category','brand','profile') NOT NULL;

CREATE TABLE IF NOT EXISTS creator_public_profiles (
    client_id INT NOT NULL PRIMARY KEY,
    slug VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    display_name VARCHAR(100) NOT NULL,
    description VARCHAR(500) NOT NULL DEFAULT '',
    photo_url VARCHAR(2048) NOT NULL DEFAULT '',
    instagram_url VARCHAR(2048) NOT NULL DEFAULT '',
    referral_link_id BIGINT UNSIGNED NULL,
    published TINYINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS creator_profile_collections (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    title VARCHAR(160) NOT NULL,
    cover_url VARCHAR(2048) NOT NULL DEFAULT '',
    video_url VARCHAR(2048) NOT NULL DEFAULT '',
    product_ids TEXT NOT NULL,
    published TINYINT UNSIGNED NOT NULL DEFAULT 0,
    pinned TINYINT UNSIGNED NOT NULL DEFAULT 0,
    open_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
    product_click_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
    KEY creator_collections_client (client_id, published, pinned, id),
    CONSTRAINT creator_collections_profile FOREIGN KEY (client_id)
        REFERENCES creator_public_profiles (client_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
