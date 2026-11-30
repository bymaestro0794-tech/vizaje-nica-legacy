-- Manual availability override for products with defective or unreliable 1C stock.
-- Products remain published and indexable; this flag only disables ordering.
SET @manual_oos_column_exists := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'products'
      AND COLUMN_NAME = 'is_manually_out_of_stock'
);

SET @manual_oos_column_sql := IF(
    @manual_oos_column_exists = 0,
    'ALTER TABLE `products` ADD COLUMN `is_manually_out_of_stock` TINYINT(1) NOT NULL DEFAULT 0 AFTER `on_stock`',
    'SELECT 1'
);

PREPARE manual_oos_column_stmt FROM @manual_oos_column_sql;
EXECUTE manual_oos_column_stmt;
DEALLOCATE PREPARE manual_oos_column_stmt;

-- These brand pages remain published, but neither 1C stock nor variants may make them orderable.
UPDATE `products` AS p
INNER JOIN `brands` AS b ON b.`id` = p.`brand_id`
SET p.`stock` = 0,
    p.`on_stock` = 0,
    p.`on_stockWH` = 0,
    p.`is_manually_out_of_stock` = 1
WHERE LOWER(TRIM(b.`title`)) IN ('makeup revolution', 'nouba', 'vera');

UPDATE `products_variable` AS pv
INNER JOIN `products` AS p ON p.`id` = pv.`product_id`
INNER JOIN `brands` AS b ON b.`id` = p.`brand_id`
SET pv.`qty` = 0,
    pv.`qtyWH` = 0
WHERE LOWER(TRIM(b.`title`)) IN ('makeup revolution', 'nouba', 'vera');
