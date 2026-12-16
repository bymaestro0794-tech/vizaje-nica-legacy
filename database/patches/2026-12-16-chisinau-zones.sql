CREATE TABLE IF NOT EXISTS delivery_sectors (
 code VARCHAR(32) PRIMARY KEY,
 name_ro VARCHAR(80) NOT NULL,
 name_ru VARCHAR(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO delivery_sectors VALUES
 ('Centru','Centru','Центр'),('Botanica','Botanica','Ботаника'),
 ('Ciocana','Ciocana','Чеканы'),('Rîșcani','Rîșcani','Рышкановка'),('Buiucani','Buiucani','Буюканы');

CREATE TABLE IF NOT EXISTS delivery_neighborhoods (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 sector VARCHAR(32) NOT NULL,
 name_ro VARCHAR(100) NOT NULL,
 name_ru VARCHAR(100) NOT NULL,
 aliases TEXT NOT NULL,
 UNIQUE KEY sector_name (sector,name_ro),
 FOREIGN KEY (sector) REFERENCES delivery_sectors(code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS order_delivery_zones (
 order_id BIGINT UNSIGNED PRIMARY KEY,
 sector VARCHAR(32) NULL,
 neighborhood_id INT UNSIGNED NULL,
 source VARCHAR(16) NOT NULL,
 boundary_version VARCHAR(40) NOT NULL,
 address_hash CHAR(64) NOT NULL,
 latitude DECIMAL(10,7) NULL,
 longitude DECIMAL(10,7) NULL,
 needs_review TINYINT NOT NULL DEFAULT 0,
 updated_by BIGINT UNSIGNED NULL,
 updated_at DATETIME NOT NULL,
 KEY sector_filter (sector,neighborhood_id),
 KEY review_filter (needs_review),
 FOREIGN KEY (sector) REFERENCES delivery_sectors(code),
 FOREIGN KEY (neighborhood_id) REFERENCES delivery_neighborhoods(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO delivery_neighborhoods (sector,name_ro,name_ru,aliases) VALUES
 ('Centru','Telecentru','Телецентр','["Telecentru","Телецентр"]'),
 ('Buiucani','Sculeni','Скулянка','["Sculeni","Скулянка"]'),
 ('Botanica','Aeroport','Аэропорт','["Aeroport","Аэропорт"]');
