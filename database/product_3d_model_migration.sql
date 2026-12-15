USE `bangiay2`;

-- Thêm cột lưu đường dẫn mô hình 3D (.glb) cho sản phẩm. Có thể chạy lại an toàn.
SET @model_3d_exists = (
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'products'
      AND column_name = 'model_3d_path'
);

SET @model_3d_sql = IF(
    @model_3d_exists = 0,
    'ALTER TABLE `products` ADD COLUMN `model_3d_path` VARCHAR(255) NULL DEFAULT NULL',
    'SELECT 1'
);

PREPARE add_model_3d FROM @model_3d_sql;
EXECUTE add_model_3d;
DEALLOCATE PREPARE add_model_3d;
