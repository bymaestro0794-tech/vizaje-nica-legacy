CREATE TABLE IF NOT EXISTS client_ticket_rewards (
    client_id INT UNSIGNED NOT NULL,
    promo_id INT UNSIGNED NOT NULL,
    promo_code VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (client_id, promo_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
