-- Add explicit phone verification and the stable 1C customer identifier.
-- Safe to apply more than once.
SET @vizaje_patch_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'clients' AND COLUMN_NAME = 'phone_verified_at') = 0,
    'ALTER TABLE `clients` ADD COLUMN `phone_verified_at` DATETIME NULL DEFAULT NULL',
    'SELECT 1'
);
PREPARE vizaje_patch_stmt FROM @vizaje_patch_sql;
EXECUTE vizaje_patch_stmt;
DEALLOCATE PREPARE vizaje_patch_stmt;

SET @vizaje_patch_sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'clients' AND COLUMN_NAME = 'workapp_customer_code') = 0,
    'ALTER TABLE `clients` ADD COLUMN `workapp_customer_code` VARCHAR(100) NULL DEFAULT NULL',
    'SELECT 1'
);
PREPARE vizaje_patch_stmt FROM @vizaje_patch_sql;
EXECUTE vizaje_patch_stmt;
DEALLOCATE PREPARE vizaje_patch_stmt;
