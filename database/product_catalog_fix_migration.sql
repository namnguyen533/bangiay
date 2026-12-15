USE `bangiay2`;
SET NAMES utf8mb4;

-- =====================================================================
-- Sửa dữ liệu sản phẩm cho khớp tên – mẫu – màu – ảnh. Có thể chạy lại an toàn.
-- Ảnh lấy từ Unsplash (giấy phép Unsplash: dùng miễn phí), đã kiểm tra bằng mắt
-- đúng mẫu giày và đúng phối màu của từng sản phẩm.
-- =====================================================================

START TRANSACTION;

-- ---------------------------------------------------------------------
-- 1. Sản phẩm rác "giày gucci X luisvuton" -> Nike Free RN Flyknit Team Red
--    (khớp với ảnh giày Nike Free đỏ đang dùng). Chỉ chạy khi còn slug cũ.
-- ---------------------------------------------------------------------
SET @free_id = (SELECT `id` FROM `products`
                 WHERE `slug` LIKE 'gi-y-gucci-x-luisvuton%' OR `name` = 'giày gucci X luisvuton'
                 ORDER BY `id` LIMIT 1);

UPDATE `products`
SET `name`          = 'Nike Free RN Flyknit Team Red',
    `slug`          = 'nike-free-rn-flyknit-team-red',
    `brand_id`      = (SELECT `id` FROM `brands` WHERE `name` = 'Nike' LIMIT 1),
    `description`   = '<p>Giày chạy bộ Nike Free RN Flyknit phối màu Team Red: thân dệt Flyknit ôm sát, thoáng khí; đế Free với các rãnh linh hoạt mô phỏng chuyển động tự nhiên của bàn chân, phù hợp chạy bộ hằng ngày và tập luyện nhẹ.</p>',
    `model_3d_path` = NULL,
    `status`        = 'active'
WHERE `id` = @free_id;

DELETE FROM `product_categories` WHERE `product_id` = @free_id;
INSERT INTO `product_categories` (`product_id`, `category_id`)
SELECT @free_id, `id` FROM `categories` WHERE `name` = 'Giày Chạy Bộ (Running)' AND @free_id IS NOT NULL LIMIT 1;

UPDATE `product_variants`
SET `color`      = 'Đỏ',
    `sku`        = CONCAT('FREE-RN-RED-', `size`),
    `price`      = 3500000,
    `sale_price` = 2990000
WHERE `product_id` = @free_id;

-- ---------------------------------------------------------------------
-- 2. Puma Suede: không có ảnh Suede xanh Peacoat đúng mẫu -> đổi sang phối màu
--    Đen/Trắng khớp với ảnh Puma Suede Classic thật đang có.
-- ---------------------------------------------------------------------
UPDATE `products`
SET `name` = 'Puma Suede Classic XXI Black/White'
WHERE `slug` = 'puma-suede-classic-xxi-peacoat';

UPDATE `product_variants` v
JOIN `products` p ON p.`id` = v.`product_id`
SET v.`color` = 'Đen/Trắng',
    v.`sku`   = REPLACE(v.`sku`, 'PUMA-SD-BLU-', 'PUMA-SD-BLK-')
WHERE p.`slug` = 'puma-suede-classic-xxi-peacoat';

-- ---------------------------------------------------------------------
-- 3. Ultraboost: ảnh là Ultraboost đen (không phải bản "Light") -> bỏ chữ "Light"
-- ---------------------------------------------------------------------
UPDATE `products`
SET `name` = 'Adidas Ultraboost Core Black'
WHERE `slug` = 'adidas-ultraboost-light-core-black';

-- ---------------------------------------------------------------------
-- 4. Thay bộ ảnh sai mẫu / sai màu
--    AF1: bỏ ảnh AF1 Shadow    | Jordan 1: bỏ ảnh Bred Toe và Jordan 1 Low
--    Samba: bỏ ảnh New Balance và Converse đỏ | Puma: bỏ ảnh Puma Smash
--    Chuck 70: bỏ ảnh Converse đỏ và All Star thường
-- ---------------------------------------------------------------------
DELETE pi
FROM `product_images` pi
JOIN `products` p ON p.`id` = pi.`product_id`
WHERE p.`slug` IN (
    'nike-air-force-1-07-triple-white',
    'nike-air-jordan-1-retro-high-og',
    'adidas-samba-classic-og-white-black',
    'puma-suede-classic-xxi-peacoat',
    'converse-chuck-70-black',
    'nike-free-rn-flyknit-team-red'
);

INSERT INTO `product_images` (`product_id`, `image_url`, `alt_text`, `color`, `sort_order`, `is_primary`)
SELECT p.`id`, img.`image_url`, img.`alt_text`, img.`color`, img.`sort_order`, img.`is_primary`
FROM `products` p
JOIN (
    SELECT 'nike-air-force-1-07-triple-white' AS `slug`,
           'https://images.unsplash.com/photo-1617659512089-6fdec6c54406?w=1600&auto=format&fit=crop&q=90' AS `image_url`,
           'Nike Air Force 1 ''07 Triple White - góc nghiêng' AS `alt_text`, 'Trắng' AS `color`, 0 AS `sort_order`, 1 AS `is_primary`
    UNION ALL SELECT 'nike-air-force-1-07-triple-white',
           'https://images.pexels.com/photos/10924124/pexels-photo-10924124.jpeg?auto=compress&cs=tinysrgb&w=1600&q=90',
           'Nike Air Force 1 ''07 Triple White - góc mang thực tế', 'Trắng', 1, 0

    UNION ALL SELECT 'nike-air-jordan-1-retro-high-og',
           'https://images.unsplash.com/photo-1669205073423-5da5a5280572?w=1600&auto=format&fit=crop&q=90',
           'Air Jordan 1 Retro High OG Chicago - góc nghiêng', 'Đỏ/Trắng/Đen', 0, 1
    UNION ALL SELECT 'nike-air-jordan-1-retro-high-og',
           'https://images.unsplash.com/photo-1686931463322-916e93213d86?w=1600&auto=format&fit=crop&q=90',
           'Air Jordan 1 Retro High OG Chicago - nhìn từ trên xuống', 'Đỏ/Trắng/Đen', 1, 0

    UNION ALL SELECT 'adidas-samba-classic-og-white-black',
           'https://images.unsplash.com/photo-1718220095476-7916e897fc55?w=1600&auto=format&fit=crop&q=90',
           'Adidas Samba OG White/Black - góc ngang', 'Trắng/Đen', 0, 1
    UNION ALL SELECT 'adidas-samba-classic-og-white-black',
           'https://images.unsplash.com/photo-1718220130188-428c7dc27fd2?w=1600&auto=format&fit=crop&q=90',
           'Adidas Samba OG White/Black - trọn đôi', 'Trắng/Đen', 1, 0
    UNION ALL SELECT 'adidas-samba-classic-og-white-black',
           'https://images.unsplash.com/photo-1761972693261-57adf95011d6?w=1600&auto=format&fit=crop&q=90',
           'Adidas Samba OG White/Black - ảnh studio', 'Trắng/Đen', 2, 0

    UNION ALL SELECT 'puma-suede-classic-xxi-peacoat',
           'https://images.pexels.com/photos/9537461/pexels-photo-9537461.jpeg?auto=compress&cs=tinysrgb&w=1600&q=90',
           'Puma Suede Classic Black/White - góc mang thực tế', 'Đen/Trắng', 0, 1

    UNION ALL SELECT 'converse-chuck-70-black',
           'https://images.unsplash.com/photo-1565379793984-e65b51b33b37?w=1600&auto=format&fit=crop&q=90',
           'Converse Chuck 70 Hi Black - trọn đôi', 'Đen', 0, 1

    UNION ALL SELECT 'nike-free-rn-flyknit-team-red',
           'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=1600&auto=format&fit=crop&q=90',
           'Nike Free RN Flyknit Team Red - góc nghiêng', 'Đỏ', 0, 1
) img ON img.`slug` = p.`slug`;

-- ---------------------------------------------------------------------
-- 5. Mô hình 3D đúng mẫu, đúng màu (file nằm trong uploads/products/models/).
--    Các đôi còn lại chưa có mô hình miễn phí đúng mẫu nên để trống.
--    Nguồn và tác giả: xem mục "Nguồn Tài Nguyên Bên Thứ Ba" trong README.
-- ---------------------------------------------------------------------
UPDATE `products` SET `model_3d_path` = 'uploads/products/models/nike-air-force-1-triple-white.glb'
WHERE `slug` = 'nike-air-force-1-07-triple-white';

UPDATE `products` SET `model_3d_path` = 'uploads/products/models/air-jordan-1-high-og-chicago.glb'
WHERE `slug` = 'nike-air-jordan-1-retro-high-og';

UPDATE `products` SET `model_3d_path` = 'uploads/products/models/converse-chuck-70-black.glb'
WHERE `slug` = 'converse-chuck-70-black';

COMMIT;
