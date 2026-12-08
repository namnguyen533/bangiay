USE `bangiay2`;
SET NAMES utf8mb4;

START TRANSACTION;

CREATE TABLE IF NOT EXISTS `payments` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `order_id` bigint unsigned NOT NULL,
    `provider` varchar(40) NOT NULL DEFAULT 'vietqr',
    `method` varchar(40) NOT NULL DEFAULT 'banking',
    `transaction_id` varchar(191) DEFAULT NULL,
    `amount` decimal(12,2) NOT NULL,
    `status` enum('pending','paid','failed','expired','refunded') NOT NULL DEFAULT 'pending',
    `qr_content` text DEFAULT NULL,
    `raw_payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
    `failure_reason` varchar(255) DEFAULT NULL,
    `paid_at` timestamp NULL DEFAULT NULL,
    `expires_at` timestamp NULL DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_payments_order` (`order_id`),
    UNIQUE KEY `uq_payments_transaction` (`transaction_id`),
    KEY `idx_payments_status` (`status`),
    KEY `idx_payments_provider` (`provider`),
    CONSTRAINT `fk_payments_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `orders`
    MODIFY `payment_status` enum('unpaid','pending','paid','failed','refunded','partially_refunded','expired')
        CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unpaid';

COMMIT;
