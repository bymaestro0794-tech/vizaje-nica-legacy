ALTER TABLE site_theme_settings ADD COLUMN IF NOT EXISTS box_raffle_settings TEXT NULL;
ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS box_raffle_ticket CHAR(24) NULL,
    ADD UNIQUE INDEX IF NOT EXISTS uq_orders_box_raffle_ticket (box_raffle_ticket);
