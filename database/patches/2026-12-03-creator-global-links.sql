ALTER TABLE legacy_creator_referral_links
    ADD COLUMN is_global TINYINT UNSIGNED NULL,
    ADD UNIQUE INDEX uq_legacy_creator_global_link (client_id, is_global);

ALTER TABLE orders
    ADD COLUMN creator_pending_attribution_id BIGINT UNSIGNED NULL,
    ADD INDEX idx_orders_creator_pending_attribution (creator_pending_attribution_id);
