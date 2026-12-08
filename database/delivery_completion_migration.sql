USE `bangiay2`;

ALTER TABLE `orders`
  MODIFY COLUMN `order_status` ENUM(
    'pending','confirmed','processing','shipping','delivered','completed','cancelled','returned','return_requested'
  ) NOT NULL DEFAULT 'pending';

SET @delivered_at_exists = (
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'orders'
      AND column_name = 'delivered_at'
);

SET @delivered_at_sql = IF(
    @delivered_at_exists = 0,
    'ALTER TABLE `orders` ADD COLUMN `delivered_at` DATETIME NULL',
    'SELECT 1'
);

PREPARE add_delivered_at FROM @delivered_at_sql;
EXECUTE add_delivered_at;
DEALLOCATE PREPARE add_delivered_at;

UPDATE `orders`
SET `completed_at` = COALESCE(`updated_at`, `created_at`, NOW())
WHERE `order_status` = 'completed'
  AND `completed_at` IS NULL;
