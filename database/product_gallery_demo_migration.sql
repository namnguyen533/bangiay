USE `bangiay2`;
SET NAMES utf8mb4;

START TRANSACTION;

ALTER TABLE `product_images`
    ADD COLUMN IF NOT EXISTS `color` VARCHAR(50) NULL AFTER `alt_text`;

DELETE pi
FROM `product_images` pi
JOIN `products` p ON p.`id` = pi.`product_id`
WHERE p.`slug` IN (
    'nike-air-force-1-07-triple-white',
    'adidas-ultraboost-light-core-black',
    'nike-air-jordan-1-retro-high-og',
    'adidas-samba-classic-og-white-black',
    'puma-suede-classic-xxi-peacoat',
    'converse-chuck-70-black'
);

INSERT INTO `product_images` (`product_id`, `image_url`, `alt_text`, `sort_order`, `is_primary`)
SELECT p.`id`, demo_images.`image_url`, demo_images.`alt_text`, demo_images.`sort_order`, demo_images.`is_primary`
FROM `products` p
JOIN (
    SELECT 'nike-air-force-1-07-triple-white' AS `slug`,
           'https://images.pexels.com/photos/12611637/pexels-photo-12611637.jpeg?auto=compress&cs=tinysrgb&w=1600&q=90' AS `image_url`,
           'Nike Air Force 1 Triple White - góc nghiêng' AS `alt_text`, 1 AS `sort_order`, 1 AS `is_primary`
    UNION ALL SELECT 'nike-air-force-1-07-triple-white',
           'https://images.pexels.com/photos/10924124/pexels-photo-10924124.jpeg?auto=compress&cs=tinysrgb&w=1600&q=90',
           'Nike Air Force 1 Triple White - góc mang thực tế', 2, 0
    UNION ALL SELECT 'adidas-ultraboost-light-core-black',
           'https://images.pexels.com/photos/5930091/pexels-photo-5930091.jpeg?auto=compress&cs=tinysrgb&w=1600&q=90',
           'Adidas Ultraboost Core Black - góc ngang', 1, 1
    UNION ALL SELECT 'nike-air-jordan-1-retro-high-og',
           'https://images.unsplash.com/photo-1552346154-21d32810aba3?w=1600&auto=format&fit=crop&q=90',
           'Air Jordan 1 Retro High OG - góc nghiêng', 1, 1
    UNION ALL SELECT 'nike-air-jordan-1-retro-high-og',
           'https://images.pexels.com/photos/12725055/pexels-photo-12725055.jpeg?auto=compress&cs=tinysrgb&w=1600&q=90',
           'Air Jordan 1 Retro High OG - góc gót và đế', 2, 0
    UNION ALL SELECT 'adidas-samba-classic-og-white-black',
           'https://images.pexels.com/photos/1464625/pexels-photo-1464625.jpeg?auto=compress&cs=tinysrgb&w=1600&q=90',
           'Adidas Samba Classic - góc nghiêng', 1, 1
    UNION ALL SELECT 'adidas-samba-classic-og-white-black',
           'https://images.unsplash.com/photo-1607522370275-f14206abe5d3?w=1600&auto=format&fit=crop&q=90',
           'Adidas Samba Classic - góc toàn cảnh', 2, 0
    UNION ALL SELECT 'converse-chuck-70-black',
           'https://images.pexels.com/photos/7745334/pexels-photo-7745334.jpeg?auto=compress&cs=tinysrgb&w=1600&q=90',
           'Converse Chuck 70 - góc nghiêng', 1, 1
    UNION ALL SELECT 'converse-chuck-70-black',
           'https://images.unsplash.com/photo-1607522370275-f14206abe5d3?w=1600&auto=format&fit=crop&q=90',
           'Converse Chuck 70 - góc toàn cảnh', 2, 0
    UNION ALL SELECT 'puma-suede-classic-xxi-peacoat',
           'https://images.pexels.com/photos/9537461/pexels-photo-9537461.jpeg?auto=compress&cs=tinysrgb&w=1600&q=90',
           'Puma Suede Classic đen - góc mang thực tế', 1, 1
    UNION ALL SELECT 'puma-suede-classic-xxi-peacoat',
           'https://images.unsplash.com/photo-1608231387042-66d1773070a5?w=1600&auto=format&fit=crop&q=90',
           'Puma Suede Classic - góc toàn cảnh', 2, 0
) AS demo_images ON demo_images.`slug` = p.`slug`
ORDER BY p.`id`, demo_images.`sort_order`;

UPDATE `product_images` pi
JOIN `product_variants` pv ON pv.`product_id` = pi.`product_id`
SET pi.`color` = pv.`color`
WHERE pi.`is_primary` = 1
  AND pv.`status` = 'active';

COMMIT;
