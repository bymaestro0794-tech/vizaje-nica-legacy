ALTER TABLE promocodes
    ADD COLUMN creator_client_id INT NULL;

ALTER TABLE orders
    ADD COLUMN promo_creator_client_id INT NULL,
    ADD INDEX idx_orders_promo_creator (promo_creator_client_id, status, payment, pay_success);
