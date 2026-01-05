-- -------------------------------------------------------------
-- -------------------------------------------------------------
-- TablePlus 1.2.8
--
-- https://tableplus.com/
--
-- Database: mysql
-- Generation Time: 2026-01-05 12:50:44.784450
-- -------------------------------------------------------------
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `expense_details` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `expense_group_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `date` date NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `expense_details_expense_group_id_foreign` (`expense_group_id`),
  CONSTRAINT `expense_details_expense_group_id_foreign` FOREIGN KEY (`expense_group_id`) REFERENCES `expense_groups` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `expense_groups` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `invoice_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `invoice_id` bigint unsigned NOT NULL,
  `item_id` bigint unsigned NOT NULL,
  `quantity` int NOT NULL,
  `each_price` decimal(10,2) NOT NULL,
  `unit_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `invoice_items_invoice_id_foreign` (`invoice_id`),
  KEY `invoice_items_item_id_foreign` (`item_id`),
  KEY `invoice_items_unit_id_foreign` (`unit_id`),
  CONSTRAINT `invoice_items_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `invoice_items_item_id_foreign` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`),
  CONSTRAINT `invoice_items_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `invoices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `invoice_number` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `invoice_type` enum('sell','return') COLLATE utf8mb4_unicode_ci NOT NULL,
  `buyer_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `buyer_phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `buyer_address` text COLLATE utf8mb4_unicode_ci,
  `seller_id` bigint unsigned NOT NULL,
  `original_invoice_id` bigint unsigned DEFAULT NULL,
  `received_date` date DEFAULT NULL,
  `remark` text COLLATE utf8mb4_unicode_ci,
  `lost_amount` decimal(12,2) DEFAULT NULL,
  `receiver_id` bigint unsigned DEFAULT NULL,
  `total_price` decimal(12,2) NOT NULL,
  `discount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `net_total` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoices_invoice_number_unique` (`invoice_number`),
  KEY `invoices_seller_id_foreign` (`seller_id`),
  KEY `invoices_original_invoice_id_foreign` (`original_invoice_id`),
  KEY `invoices_receiver_id_foreign` (`receiver_id`),
  CONSTRAINT `invoices_original_invoice_id_foreign` FOREIGN KEY (`original_invoice_id`) REFERENCES `invoices` (`id`) ON DELETE SET NULL,
  CONSTRAINT `invoices_receiver_id_foreign` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`),
  CONSTRAINT `invoices_seller_id_foreign` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `input_date` date NOT NULL,
  `quantity` int NOT NULL,
  `unit_id` bigint unsigned NOT NULL,
  `each_price` decimal(12,2) NOT NULL,
  `total_cost_price` decimal(12,2) NOT NULL,
  `sell_price` decimal(12,2) NOT NULL,
  `left_stock` int NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `items_code_unique` (`code`),
  KEY `items_unit_id_foreign` (`unit_id`),
  CONSTRAINT `items_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `units` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `count` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role_id` bigint unsigned NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_role_id_foreign` (`role_id`),
  CONSTRAINT `users_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `livesell`.`cache` (`key`, `value`, `expiration`) VALUES
('laravel-cache-test@example.com|127.0.0.1', 'i:1;', 1766864173),
('laravel-cache-test@example.com|127.0.0.1:timer', 'i:1766864173;', 1766864173);

INSERT INTO `livesell`.`expense_details` (`id`, `expense_group_id`, `name`, `amount`, `date`, `description`, `created_at`, `updated_at`) VALUES
(2, 2, 'communication', 30000.00, '2026-01-14', 'test', '2026-01-04 16:49:57', '2026-01-04 16:49:57'),
(3, 4, 'january salary', 1000000.00, '2026-01-30', 'test', '2026-01-04 17:30:21', '2026-01-04 17:30:21');

INSERT INTO `livesell`.`expense_groups` (`id`, `name`, `description`, `created_at`, `updated_at`) VALUES
(2, 'wifi', 'wifi', '2026-01-04 16:49:38', '2026-01-04 16:49:38'),
(3, 'package', 'package', '2026-01-04 17:29:23', '2026-01-04 17:31:24'),
(4, 'salary', 'salary', '2026-01-04 17:29:59', '2026-01-04 17:29:59'),
(5, 'give away', 'test', '2026-01-04 17:43:13', '2026-01-04 17:43:13');

INSERT INTO `livesell`.`invoice_items` (`id`, `invoice_id`, `item_id`, `quantity`, `each_price`, `unit_id`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 20, 0.00, 1, '2025-12-21 00:57:58', '2025-12-21 00:57:58'),
(2, 2, 1, 5, 0.00, 1, '2025-12-21 00:57:58', '2025-12-21 00:57:58'),
(3, 3, 1, 25, 0.00, 1, '2026-01-03 07:26:27', '2026-01-03 07:26:27'),
(4, 3, 2, 25, 0.00, 1, '2026-01-03 07:26:27', '2026-01-03 07:26:27'),
(5, 4, 1, 25, 0.00, 1, '2026-01-03 07:54:15', '2026-01-03 07:54:15'),
(6, 4, 2, 25, 0.00, 1, '2026-01-03 07:54:15', '2026-01-03 07:54:15'),
(7, 5, 1, 1, 7.50, 1, '2026-01-03 08:03:46', '2026-01-04 16:49:30'),
(8, 6, 5, 50, 2500.00, 5, '2026-01-04 17:04:10', '2026-01-04 17:04:10'),
(9, 7, 6, 100, 55000.00, 6, '2026-01-04 17:14:43', '2026-01-04 17:14:43'),
(10, 7, 5, 10, 2000.00, 5, '2026-01-04 17:14:43', '2026-01-04 17:14:43'),
(11, 10, 5, 10, 0.00, 5, '2026-01-04 17:26:16', '2026-01-04 17:26:16'),
(12, 11, 5, 1, 0.00, 5, '2026-01-04 17:47:17', '2026-01-04 17:47:17');

INSERT INTO `livesell`.`invoices` (`id`, `invoice_number`, `invoice_type`, `buyer_name`, `buyer_phone`, `buyer_address`, `seller_id`, `original_invoice_id`, `received_date`, `remark`, `lost_amount`, `receiver_id`, `total_price`, `discount`, `net_total`, `created_at`, `updated_at`) VALUES
(1, 'INV-1001', 'sell', 'John Doe', '099999999', 'Yangon', 1, NULL, NULL, NULL, NULL, NULL, 150.00, 10.00, 140.00, '2025-12-21 00:57:58', '2025-12-21 00:57:58'),
(2, 'INV-1001-R', 'return', NULL, NULL, NULL, 1, 1, '2025-12-21', 'Damaged items', 20.00, 1, 30.00, 0.00, 30.00, '2025-12-21 00:57:58', '2025-12-21 00:57:58'),
(3, 'INV-1767425098', 'sell', 'dfdf', '3333', 'test', 1, NULL, NULL, 'ရောင်းမည်', NULL, NULL, 562.50, 10.00, 552.50, '2026-01-03 07:26:27', '2026-01-03 07:26:27'),
(4, 'RTN-1767426728', 'return', 'dfdf', '3333', 'test', 1, 3, '2026-01-03', 'မယူဖြစ်တောပါသဖြင့်', 10.00, 1, 562.50, 10.00, 542.50, '2026-01-03 07:54:15', '2026-01-03 07:54:15'),
(5, 'INV-1767427404', 'sell', '11', '11', '11', 1, NULL, '2026-01-04', '', NULL, NULL, 7.50, 0.00, 7.50, '2026-01-03 08:03:46', '2026-01-04 16:49:30'),
(6, 'INV-1767546220', 'sell', 'Raven Mccray', '+1 (975) 921-7764', 'Non ad fugiat amet ', 1, NULL, NULL, 'Et sint doloremque ', NULL, NULL, 125000.00, 0.00, 125000.00, '2026-01-04 17:04:10', '2026-01-04 17:04:10'),
(7, 'INV-1767546791', 'sell', 'win zaw oo', '0988', 'test', 1, NULL, NULL, 'this is remark', NULL, NULL, 5520000.00, 0.00, 5520000.00, '2026-01-04 17:14:43', '2026-01-04 17:14:43'),
(10, 'RTN-1767547565', 'return', 'win zaw oo', '0988', 'test', 1, 7, '2026-01-04', '', 0.00, 1, 20000.00, 0.00, 20000.00, '2026-01-04 17:26:16', '2026-01-04 17:26:16'),
(11, 'RTN-1767548812', 'return', 'win zaw oo', '0988', 'test', 1, 7, '2026-01-04', '', 20000.00, 1, 2000.00, 0.00, -18000.00, '2026-01-04 17:47:17', '2026-01-04 17:47:17');

INSERT INTO `livesell`.`items` (`id`, `name`, `code`, `input_date`, `quantity`, `unit_id`, `each_price`, `total_cost_price`, `sell_price`, `left_stock`, `created_at`, `updated_at`) VALUES
(1, 'Sample Item A', 'ITEM-001test', '2025-12-18', 100, 1, 111.00, 11100.00, 7.50, 99, '2025-12-21 00:57:58', '2026-01-04 16:49:30'),
(2, 'Sample Item B', 'ITEM-002', '2025-12-21', 50, 1, 10.00, 500.00, 15.00, 50, '2025-12-21 00:57:58', '2026-01-03 07:54:15'),
(3, 'test', '2222', '2026-01-12', 22, 4, 22.00, 484.00, 222.00, 22, '2026-01-03 07:42:18', '2026-01-03 11:24:54'),
(4, 'test', 'ဘီရှည်', '2026-01-04', 11, 1, 10.00, 110.00, 1000.00, 11, '2026-01-04 16:54:14', '2026-01-04 16:54:14'),
(5, 'အဖြူဘီရှည်', '0001', '2026-01-04', 100, 5, 1000.00, 100000.00, 2000.00, 51, '2026-01-04 16:57:30', '2026-01-04 17:47:17'),
(6, 'အနက်ခံဂါဝန်', '0002', '2023-01-02', 200, 6, 50000.00, 10000000.00, 55000.00, 100, '2026-01-04 17:10:05', '2026-01-04 17:33:20');

INSERT INTO `livesell`.`migrations` (`id`, `migration`, `batch`) VALUES
(1, '0000_12_21_005246_create_roles_table', 1),
(2, '0001_01_01_000000_create_users_table', 1),
(3, '0001_01_01_000001_create_cache_table', 1),
(4, '0001_01_01_000002_create_jobs_table', 1),
(5, '2025_12_21_005246_create_units_table', 1),
(6, '2025_12_21_005247_create_invoices_table', 1),
(7, '2025_12_21_005247_create_items_table', 1),
(8, '2025_12_21_005248_create_invoice_items_table', 1),
(9, '2026_01_03_080031_create_expense_groups_table', 2),
(10, '2026_01_03_080052_create_expense_details_table', 2),
(11, '2026_01_04_022747_add_each_price_to_invoice_items_table', 3);

INSERT INTO `livesell`.`roles` (`id`, `name`, `created_at`, `updated_at`) VALUES
(1, 'admin', NULL, NULL),
(2, 'supervisor', NULL, NULL),
(3, 'staff', NULL, NULL);

INSERT INTO `livesell`.`sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES ('jgHOTxJVQiNRbnlGXWWjgxC4sl11Q8ghimEvXXE2', 1, '127.0.0.1', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', 'YTo1OntzOjY6Il90b2tlbiI7czo0MDoiU2JyRjBWd3NEYVZ4dFFlZ25xYlYxQkVGV0JONFRHRWJQUEVUb1laaSI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjk6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9wcm9maWxlIjtzOjU6InJvdXRlIjtzOjc6InByb2ZpbGUiO31zOjM6InVybCI7YTowOnt9czo1MDoibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiO2k6MTt9', 1767549693);

INSERT INTO `livesell`.`units` (`id`, `name`, `count`, `created_at`, `updated_at`) VALUES
(1, 'Piece', 1, NULL, NULL),
(2, 'Box', 12, NULL, NULL),
(3, 'Carton', 48, NULL, NULL),
(4, 'test', 111, '2025-12-22 14:45:42', '2025-12-22 14:45:48'),
(5, '၃ထည်စီး', 3, '2026-01-04 16:56:15', '2026-01-04 16:56:15'),
(6, '၅ထည်စီး', 5, '2026-01-04 17:07:17', '2026-01-04 17:07:17'),
(7, '၁ထည်', 1, '2026-01-04 17:07:33', '2026-01-04 17:07:33');

INSERT INTO `livesell`.`users` (`id`, `name`, `email`, `role_id`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Admin User', 'admin@example.com', 1, NULL, '$2y$12$DDXC/gqkL8fgam7Pluh9meITKZaLwVPo2sWsbNtLFOeVjlO4SiE9a', NULL, '2025-12-21 00:57:57', '2025-12-21 00:57:57'),
(2, 'Staff User', 'staff@example.com', 3, NULL, '$2y$12$sYBKkr5t.e.tIuFKoeTr.Oyi9UDTc/Qaw8wROuwBjGe/7YjkTl4ma', NULL, '2025-12-21 00:57:58', '2025-12-21 00:57:58');

SET FOREIGN_KEY_CHECKS = 1;
