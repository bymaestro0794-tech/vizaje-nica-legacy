CREATE TABLE IF NOT EXISTS client_addresses (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    client_id BIGINT UNSIGNED NOT NULL,
    city VARCHAR(100) NOT NULL,
    street VARCHAR(150) NOT NULL,
    house VARCHAR(32) NOT NULL,
    entrance VARCHAR(32) NOT NULL DEFAULT '',
    apartment VARCHAR(32) NOT NULL DEFAULT '',
    floor VARCHAR(32) NOT NULL DEFAULT '',
    PRIMARY KEY (id),
    KEY client_addresses_client (client_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS checkout_first_addresses (
    order_id BIGINT UNSIGNED NOT NULL,
    client_id BIGINT UNSIGNED NOT NULL,
    address_json TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (order_id),
    KEY checkout_first_addresses_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
