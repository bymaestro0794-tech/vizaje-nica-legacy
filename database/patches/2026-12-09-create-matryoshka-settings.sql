CREATE TABLE IF NOT EXISTS `matryoshka_settings` (
    `id` TINYINT UNSIGNED NOT NULL,
    `enabled` TINYINT(1) NOT NULL DEFAULT 0,
    `scope_mode` ENUM('all', 'selected') NOT NULL DEFAULT 'all',
    `include_match` ENUM('any', 'all') NOT NULL DEFAULT 'any',
    `include_brand_ids_json` TEXT NOT NULL,
    `include_category_ids_json` TEXT NOT NULL,
    `exclude_brand_ids_json` TEXT NOT NULL,
    `exclude_category_ids_json` TEXT NOT NULL,
    `tiers_json` TEXT NOT NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `matryoshka_settings` (
    `id`, `enabled`, `scope_mode`, `include_match`,
    `include_brand_ids_json`, `include_category_ids_json`,
    `exclude_brand_ids_json`, `exclude_category_ids_json`, `tiers_json`
) VALUES (
    1, 0, 'all', 'any',
    '[]', '[]', '[]', '[]',
    '[{"quantity":1,"percent":10},{"quantity":2,"percent":20}]'
);
