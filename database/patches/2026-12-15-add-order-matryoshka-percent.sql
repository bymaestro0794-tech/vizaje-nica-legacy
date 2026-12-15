-- Snapshot the applied progressive discount for order administration.
SET @matryoshka_percent_exists := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders'
      AND COLUMN_NAME = 'matryoshka_percent'
);
SET @matryoshka_percent_sql := IF(@matryoshka_percent_exists = 0,
    'ALTER TABLE `orders` ADD COLUMN `matryoshka_percent` DECIMAL(5,2) NULL DEFAULT NULL',
    'SELECT 1');
PREPARE matryoshka_percent_stmt FROM @matryoshka_percent_sql;
EXECUTE matryoshka_percent_stmt;
DEALLOCATE PREPARE matryoshka_percent_stmt;
