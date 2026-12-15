-- Manual availability override for individual variants. Preserve 1C quantities.
SET @variant_oos_exists := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'products_variable'
      AND COLUMN_NAME = 'is_manually_out_of_stock'
);
SET @variant_oos_sql := IF(@variant_oos_exists = 0,
    'ALTER TABLE `products_variable` ADD COLUMN `is_manually_out_of_stock` TINYINT(1) NOT NULL DEFAULT 0 AFTER `qty`',
    'SELECT 1');
PREPARE variant_oos_stmt FROM @variant_oos_sql;
EXECUTE variant_oos_stmt;
DEALLOCATE PREPARE variant_oos_stmt;
