-- Preserve the original catalogue discount for each order line.
-- This lets the admin distinguish product discounts from promo discounts.
SET @order_product_discount_exists := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'orders_products'
      AND COLUMN_NAME = 'product_discount'
);

SET @order_product_discount_sql := IF(
    @order_product_discount_exists = 0,
    'ALTER TABLE `orders_products` ADD COLUMN `product_discount` DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER `price`',
    'SELECT 1'
);

PREPARE order_product_discount_statement FROM @order_product_discount_sql;
EXECUTE order_product_discount_statement;
DEALLOCATE PREPARE order_product_discount_statement;
