-- MySQL dump 10.13  Distrib 8.0.35, for Linux (x86_64)
--
-- Host: 127.0.0.1    Database: livesell
-- ------------------------------------------------------
-- Server version	8.0.35

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
INSERT INTO `cache` VALUES ('laravel-cache-356a192b7913b04c54574d18c28d46e6395428ab','i:1;',1769014252),('laravel-cache-356a192b7913b04c54574d18c28d46e6395428ab:timer','i:1769014252;',1769014252),('laravel-cache-admin@gmail.com|129.212.233.235','i:1;',1767607343),('laravel-cache-admin@gmail.com|129.212.233.235:timer','i:1767607343;',1767607343),('laravel-cache-admin@gmail.com|170.64.211.58','i:1;',1769013960),('laravel-cache-admin@gmail.com|170.64.211.58:timer','i:1769013960;',1769013960);
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `deliveries`
--

DROP TABLE IF EXISTS `deliveries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `deliveries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `deliveries_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `deliveries`
--

LOCK TABLES `deliveries` WRITE;
/*!40000 ALTER TABLE `deliveries` DISABLE KEYS */;
INSERT INTO `deliveries` VALUES (2,'Royal Express','2026-01-08 01:45:51','2026-01-08 01:45:51');
/*!40000 ALTER TABLE `deliveries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `expense_details`
--

DROP TABLE IF EXISTS `expense_details`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `expense_details` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `expense_group_id` bigint unsigned NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `date` date NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `expense_details_expense_group_id_foreign` (`expense_group_id`),
  CONSTRAINT `expense_details_expense_group_id_foreign` FOREIGN KEY (`expense_group_id`) REFERENCES `expense_groups` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `expense_details`
--

LOCK TABLES `expense_details` WRITE;
/*!40000 ALTER TABLE `expense_details` DISABLE KEYS */;
INSERT INTO `expense_details` VALUES (2,2,'communication',30000.00,'2026-01-14','test','2026-01-04 09:49:57','2026-01-04 09:49:57'),(3,4,'january salary',1000000.00,'2026-01-30','test','2026-01-04 10:30:21','2026-01-04 10:30:21');
/*!40000 ALTER TABLE `expense_details` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `expense_groups`
--

DROP TABLE IF EXISTS `expense_groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `expense_groups` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `expense_groups`
--

LOCK TABLES `expense_groups` WRITE;
/*!40000 ALTER TABLE `expense_groups` DISABLE KEYS */;
INSERT INTO `expense_groups` VALUES (2,'wifi','wifi','2026-01-04 09:49:38','2026-01-04 09:49:38'),(3,'package','package','2026-01-04 10:29:23','2026-01-04 10:31:24'),(4,'salary','salary','2026-01-04 10:29:59','2026-01-04 10:29:59'),(5,'give away','test','2026-01-04 10:43:13','2026-01-04 10:43:13'),(6,'Wifi','cjn','2026-01-05 04:54:06','2026-01-05 04:54:06');
/*!40000 ALTER TABLE `expense_groups` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoice_items`
--

DROP TABLE IF EXISTS `invoice_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoice_items`
--

LOCK TABLES `invoice_items` WRITE;
/*!40000 ALTER TABLE `invoice_items` DISABLE KEYS */;
INSERT INTO `invoice_items` VALUES (1,1,1,20,0.00,1,'2025-12-20 17:57:58','2025-12-20 17:57:58'),(2,2,1,5,0.00,1,'2025-12-20 17:57:58','2025-12-20 17:57:58'),(3,3,1,25,0.00,1,'2026-01-03 00:26:27','2026-01-03 00:26:27'),(4,3,2,25,0.00,1,'2026-01-03 00:26:27','2026-01-03 00:26:27'),(5,4,1,25,0.00,1,'2026-01-03 00:54:15','2026-01-03 00:54:15'),(6,4,2,25,0.00,1,'2026-01-03 00:54:15','2026-01-03 00:54:15'),(7,5,1,1,7.50,1,'2026-01-03 01:03:46','2026-01-04 09:49:30'),(8,6,5,50,2500.00,5,'2026-01-04 10:04:10','2026-01-04 10:04:10'),(9,7,6,100,55000.00,6,'2026-01-04 10:14:43','2026-01-04 10:14:43'),(10,7,5,10,2000.00,5,'2026-01-04 10:14:43','2026-01-04 10:14:43'),(11,10,5,10,0.00,5,'2026-01-04 10:26:16','2026-01-04 10:26:16'),(12,11,5,1,0.00,5,'2026-01-04 10:47:17','2026-01-04 10:47:17'),(13,12,8,5,1200.00,6,'2026-01-05 04:52:00','2026-01-05 09:00:57'),(14,13,9,1,21000.00,6,'2026-01-08 01:46:41','2026-01-08 01:46:41'),(15,14,10,10,21000.00,5,'2026-01-21 10:00:16','2026-01-21 10:04:51'),(16,14,8,10,15000.00,6,'2026-01-21 10:04:51','2026-01-21 10:04:51');
/*!40000 ALTER TABLE `invoice_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoices`
--

DROP TABLE IF EXISTS `invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `invoice_number` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `invoice_type` enum('sell','return') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `buyer_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `buyer_phone` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `buyer_address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `seller_id` bigint unsigned NOT NULL,
  `original_invoice_id` bigint unsigned DEFAULT NULL,
  `received_date` date DEFAULT NULL,
  `remark` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `lost_amount` decimal(12,2) DEFAULT NULL,
  `receiver_id` bigint unsigned DEFAULT NULL,
  `total_price` decimal(12,2) NOT NULL,
  `discount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `net_total` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `delivery_id` bigint unsigned DEFAULT NULL,
  `delivery_cost` decimal(8,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoices_invoice_number_unique` (`invoice_number`),
  KEY `invoices_seller_id_foreign` (`seller_id`),
  KEY `invoices_original_invoice_id_foreign` (`original_invoice_id`),
  KEY `invoices_receiver_id_foreign` (`receiver_id`),
  KEY `invoices_delivery_id_foreign` (`delivery_id`),
  CONSTRAINT `invoices_delivery_id_foreign` FOREIGN KEY (`delivery_id`) REFERENCES `deliveries` (`id`) ON DELETE SET NULL,
  CONSTRAINT `invoices_original_invoice_id_foreign` FOREIGN KEY (`original_invoice_id`) REFERENCES `invoices` (`id`) ON DELETE SET NULL,
  CONSTRAINT `invoices_receiver_id_foreign` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`),
  CONSTRAINT `invoices_seller_id_foreign` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoices`
--

LOCK TABLES `invoices` WRITE;
/*!40000 ALTER TABLE `invoices` DISABLE KEYS */;
INSERT INTO `invoices` VALUES (1,'INV-1001','sell','John Doe','099999999','Yangon',1,NULL,NULL,NULL,NULL,NULL,150.00,10.00,140.00,'2025-12-20 17:57:58','2025-12-20 17:57:58',NULL,NULL),(2,'INV-1001-R','return',NULL,NULL,NULL,1,1,'2025-12-21','Damaged items',20.00,1,30.00,0.00,30.00,'2025-12-20 17:57:58','2025-12-20 17:57:58',NULL,NULL),(3,'INV-1767425098','sell','dfdf','3333','test',1,NULL,NULL,'ရောင်းမည်',NULL,NULL,562.50,10.00,552.50,'2026-01-03 00:26:27','2026-01-03 00:26:27',NULL,NULL),(4,'RTN-1767426728','return','dfdf','3333','test',1,3,'2026-01-03','မယူဖြစ်တောပါသဖြင့်',10.00,1,562.50,10.00,542.50,'2026-01-03 00:54:15','2026-01-03 00:54:15',NULL,NULL),(5,'INV-1767427404','sell','11','11','11',1,NULL,'2026-01-04','',NULL,NULL,7.50,0.00,7.50,'2026-01-03 01:03:46','2026-01-04 09:49:30',NULL,NULL),(6,'INV-1767546220','sell','Raven Mccray','+1 (975) 921-7764','Non ad fugiat amet ',1,NULL,NULL,'Et sint doloremque ',NULL,NULL,125000.00,0.00,125000.00,'2026-01-04 10:04:10','2026-01-04 10:04:10',NULL,NULL),(7,'INV-1767546791','sell','win zaw oo','0988','test',1,NULL,NULL,'this is remark',NULL,NULL,5520000.00,0.00,5520000.00,'2026-01-04 10:14:43','2026-01-04 10:14:43',NULL,NULL),(10,'RTN-1767547565','return','win zaw oo','0988','test',1,7,'2026-01-04','',0.00,1,20000.00,0.00,20000.00,'2026-01-04 10:26:16','2026-01-04 10:26:16',NULL,NULL),(11,'RTN-1767548812','return','win zaw oo','0988','test',1,7,'2026-01-04','',20000.00,1,2000.00,0.00,-18000.00,'2026-01-04 10:47:17','2026-01-04 10:47:17',NULL,NULL),(12,'INV-1767613645','sell','Win Zaw Oo','09422483276','သာကေတ',1,NULL,'2026-01-05','',NULL,NULL,6000.00,0.00,6000.00,'2026-01-05 04:52:00','2026-01-05 14:03:14',NULL,NULL),(13,'INV-1767861956','sell','Kenshin','09267066397','သာကေတ',1,NULL,'2026-01-08','',NULL,NULL,21000.00,0.00,21000.00,'2026-01-08 01:46:41','2026-01-08 01:51:31',2,NULL),(14,'INV-1769014618','sell','Win Zaw Oo','09422483276','No.843/မာန်ပြေ(2)လမ်း အနောက်/သာကေတ။',1,NULL,'2026-01-21','',NULL,NULL,360000.00,0.00,363000.00,'2026-01-21 10:00:16','2026-01-21 10:04:51',2,3000.00);
/*!40000 ALTER TABLE `invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `items`
--

DROP TABLE IF EXISTS `items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `input_date` date NOT NULL,
  `quantity` int NOT NULL,
  `unit_id` bigint unsigned NOT NULL,
  `each_price` decimal(12,2) NOT NULL,
  `total_cost_price` decimal(20,2) NOT NULL,
  `sell_price` decimal(12,2) NOT NULL,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `left_stock` int NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `items_code_unique` (`code`),
  KEY `items_unit_id_foreign` (`unit_id`),
  CONSTRAINT `items_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `items`
--

LOCK TABLES `items` WRITE;
/*!40000 ALTER TABLE `items` DISABLE KEYS */;
INSERT INTO `items` VALUES (1,'Sample Item A','ITEM-001test','2025-12-18',100,1,111.00,11100.00,7.50,NULL,99,'2025-12-20 17:57:58','2026-01-04 09:49:30'),(2,'Sample Item B','ITEM-002','2025-12-21',50,1,10.00,500.00,15.00,NULL,50,'2025-12-20 17:57:58','2026-01-03 00:54:15'),(5,'အဖြူဘီရှည်','0001','2026-01-04',100,5,1000.00,100000.00,2000.00,NULL,51,'2026-01-04 09:57:30','2026-01-04 10:47:17'),(6,'အနက်ခံဂါဝန်','0002','2023-01-02',200,6,50000.00,10000000.00,55000.00,NULL,100,'2026-01-04 10:10:05','2026-01-04 10:33:20'),(8,'ပဒုမာချည်','0779','2026-01-05',1,6,10000.00,10000.00,12000.00,NULL,85,'2026-01-05 04:47:11','2026-01-21 10:04:51'),(9,'အင်ဒို','001','2026-01-08',100,6,20000.00,2000000.00,21000.00,NULL,0,'2026-01-08 01:43:18','2026-01-12 20:20:13'),(10,'အနက်ခံဂါဝန်','A0001','2026-01-21',100,5,20000.00,2000000.00,21000.00,'items/ztydF0R8hg0sfewibSrzLpfF7dWAEb1thhbTSzcF.jpg',90,'2026-01-21 09:49:58','2026-01-21 10:04:51');
/*!40000 ALTER TABLE `items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `logs`
--

DROP TABLE IF EXISTS `logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `action` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `loggable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `loggable_id` bigint unsigned NOT NULL,
  `old_data` json DEFAULT NULL,
  `new_data` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `logs_user_id_foreign` (`user_id`),
  CONSTRAINT `logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `logs`
--

LOCK TABLES `logs` WRITE;
/*!40000 ALTER TABLE `logs` DISABLE KEYS */;
INSERT INTO `logs` VALUES (1,1,'invoice_updated','App\\Models\\Invoice',12,'{\"id\": 12, \"remark\": \"\", \"discount\": \"0.00\", \"net_total\": \"6000.00\", \"seller_id\": 1, \"buyer_name\": \"Win Zaw Oo\", \"created_at\": \"2026-01-05T11:52:00.000000Z\", \"updated_at\": \"2026-01-05T16:00:57.000000Z\", \"buyer_phone\": \"09422483276\", \"delivery_id\": null, \"lost_amount\": null, \"receiver_id\": null, \"total_price\": \"6000.00\", \"invoice_type\": \"sell\", \"buyer_address\": \"သာကေတ\", \"delivery_cost\": null, \"received_date\": \"2026-01-05T00:00:00.000000Z\", \"invoice_number\": \"INV-1767613645\", \"original_invoice_id\": null}','{\"discount\": 0, \"net_total\": 6000, \"updated_at\": \"2026-01-05 21:03:14\", \"total_price\": 6000}','2026-01-05 14:03:14','2026-01-05 14:03:14'),(2,1,'invoice_created','App\\Models\\Invoice',13,NULL,'{\"id\": 13, \"remark\": \"\", \"discount\": 0, \"net_total\": 21003, \"seller_id\": 1, \"buyer_name\": \"Kenshin\", \"created_at\": \"2026-01-08T08:46:41.000000Z\", \"updated_at\": \"2026-01-08T08:46:41.000000Z\", \"buyer_phone\": \"09267066397\", \"delivery_id\": 2, \"total_price\": 21000, \"invoice_type\": \"sell\", \"buyer_address\": \"သာကေတ\", \"delivery_cost\": 3, \"invoice_number\": \"INV-1767861956\"}','2026-01-08 01:46:41','2026-01-08 01:46:41'),(3,1,'invoice_updated','App\\Models\\Invoice',13,'{\"id\": 13, \"remark\": \"\", \"discount\": \"0.00\", \"net_total\": \"21003.00\", \"seller_id\": 1, \"buyer_name\": \"Kenshin\", \"created_at\": \"2026-01-08T08:46:41.000000Z\", \"updated_at\": \"2026-01-08T08:46:41.000000Z\", \"buyer_phone\": \"09267066397\", \"delivery_id\": 2, \"lost_amount\": null, \"receiver_id\": null, \"total_price\": \"21000.00\", \"invoice_type\": \"sell\", \"buyer_address\": \"သာကေတ\", \"delivery_cost\": \"3.00\", \"received_date\": null, \"invoice_number\": \"INV-1767861956\", \"original_invoice_id\": null}','{\"discount\": 0, \"net_total\": 24000, \"updated_at\": \"2026-01-08 08:47:09\", \"total_price\": 21000, \"delivery_cost\": 3000, \"received_date\": \"2026-01-08 00:00:00\"}','2026-01-08 01:47:09','2026-01-08 01:47:09'),(4,1,'invoice_updated','App\\Models\\Invoice',13,'{\"id\": 13, \"remark\": \"\", \"discount\": \"0.00\", \"net_total\": \"24000.00\", \"seller_id\": 1, \"buyer_name\": \"Kenshin\", \"created_at\": \"2026-01-08T08:46:41.000000Z\", \"updated_at\": \"2026-01-08T08:47:09.000000Z\", \"buyer_phone\": \"09267066397\", \"delivery_id\": 2, \"lost_amount\": null, \"receiver_id\": null, \"total_price\": \"21000.00\", \"invoice_type\": \"sell\", \"buyer_address\": \"သာကေတ\", \"delivery_cost\": \"3000.00\", \"received_date\": \"2026-01-08T00:00:00.000000Z\", \"invoice_number\": \"INV-1767861956\", \"original_invoice_id\": null}','{\"discount\": 0, \"net_total\": 21000, \"updated_at\": \"2026-01-08 08:51:31\", \"total_price\": 21000, \"delivery_cost\": null}','2026-01-08 01:51:31','2026-01-08 01:51:31'),(5,1,'invoice_created','App\\Models\\Invoice',14,NULL,'{\"id\": 14, \"remark\": \"\", \"discount\": 0, \"net_total\": 2103000, \"seller_id\": 1, \"buyer_name\": \"Win Zaw Oo\", \"created_at\": \"2026-01-21T17:00:16.000000Z\", \"updated_at\": \"2026-01-21T17:00:16.000000Z\", \"buyer_phone\": \"09422483276\", \"delivery_id\": 2, \"total_price\": 2100000, \"invoice_type\": \"sell\", \"buyer_address\": \"No.843/မာန်ပြေ(2)လမ်း အနောက်/သာကေတ။\", \"delivery_cost\": 3000, \"invoice_number\": \"INV-1769014618\"}','2026-01-21 10:00:16','2026-01-21 10:00:16'),(6,1,'invoice_updated','App\\Models\\Invoice',14,'{\"id\": 14, \"remark\": \"\", \"discount\": \"0.00\", \"net_total\": \"2103000.00\", \"seller_id\": 1, \"buyer_name\": \"Win Zaw Oo\", \"created_at\": \"2026-01-21T17:00:16.000000Z\", \"updated_at\": \"2026-01-21T17:00:16.000000Z\", \"buyer_phone\": \"09422483276\", \"delivery_id\": 2, \"lost_amount\": null, \"receiver_id\": null, \"total_price\": \"2100000.00\", \"invoice_type\": \"sell\", \"buyer_address\": \"No.843/မာန်ပြေ(2)လမ်း အနောက်/သာကေတ။\", \"delivery_cost\": \"3000.00\", \"received_date\": null, \"invoice_number\": \"INV-1769014618\", \"original_invoice_id\": null}','{\"discount\": 0, \"net_total\": 363000, \"updated_at\": \"2026-01-21 17:04:51\", \"total_price\": 360000, \"delivery_cost\": 3000, \"received_date\": \"2026-01-21 00:00:00\"}','2026-01-21 10:04:51','2026-01-21 10:04:51');
/*!40000 ALTER TABLE `logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0000_12_21_005246_create_roles_table',1),(2,'0001_01_01_000000_create_users_table',1),(3,'0001_01_01_000001_create_cache_table',1),(4,'0001_01_01_000002_create_jobs_table',1),(5,'2025_12_21_005246_create_units_table',1),(6,'2025_12_21_005247_create_invoices_table',1),(7,'2025_12_21_005247_create_items_table',1),(8,'2025_12_21_005248_create_invoice_items_table',1),(9,'2026_01_03_080031_create_expense_groups_table',2),(10,'2026_01_03_080052_create_expense_details_table',2),(11,'2026_01_04_022747_add_each_price_to_invoice_items_table',3),(12,'2026_01_05_194158_create_settings_table',4),(13,'2026_01_05_194427_create_deliveries_table',4),(14,'2026_01_05_194609_add_delivery_to_invoices_table',4),(15,'2026_01_05_195417_create_logs_table',4),(16,'2026_01_05_203746_chagne_column_data_type_of_total_cost_price_in_items',4),(17,'2026_01_08_150825_add_image_to_items_table',5);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'admin',NULL,NULL),(2,'supervisor',NULL,NULL),(3,'staff',NULL,NULL);
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` VALUES ('7KM4eodHgy70NqRggpRBwiSRub8sYRT6UPiQWcU8',NULL,'111.90.143.101','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/108.0.5359.98 Safari/537.36','YTo0OntzOjY6Il90b2tlbiI7czo0MDoiQ2FpUExBb0ptR0Rqc2NTYjNucEhvRTVFYVQ4MU1uN2s3dmgxaGtTUCI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czo1NToiaHR0cHM6Ly93d3cucG9zLmNoZXJyeWxhbm5tYXJrZXRpbmdteWFubWFyLmNvbS9pbnZvaWNlcyI7fXM6OToiX3ByZXZpb3VzIjthOjI6e3M6MzoidXJsIjtzOjU1OiJodHRwczovL3d3dy5wb3MuY2hlcnJ5bGFubm1hcmtldGluZ215YW5tYXIuY29tL2ludm9pY2VzIjtzOjU6InJvdXRlIjtzOjEzOiJpbnZvaWNlcy5saXN0Ijt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1769090500),('Ah2fzvA2yjiYnqaIy6PFdcvyjkTksfAJM8sMvw0m',NULL,'111.90.143.101','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/108.0.5359.98 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoiNU96RVg5WXczVFBqUWpWSGFsZ1Z6VzFJUk5xeEQ1YWJpUmtOUGI2cyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NTI6Imh0dHBzOi8vd3d3LnBvcy5jaGVycnlsYW5ubWFya2V0aW5nbXlhbm1hci5jb20vbG9naW4iO3M6NToicm91dGUiO3M6NToibG9naW4iO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19',1769090501),('KQ3XWjdipFqtL0T4cCvmIFMzwP8FTjyouQQEyNqD',NULL,'111.90.143.101','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/108.0.5359.98 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoic1RIQWxZMzlBMzllUEFoeHZxU3hDYzRjcERvNFdqTWpNR0hwUTkzbiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NTI6Imh0dHBzOi8vd3d3LnBvcy5jaGVycnlsYW5ubWFya2V0aW5nbXlhbm1hci5jb20vbG9naW4iO3M6NToicm91dGUiO3M6NToibG9naW4iO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19',1769090501),('lNnQkPjurHRQyx5OmdnIP8nAb1eai2OyAbyGb16K',NULL,'111.90.143.101','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/108.0.5359.98 Safari/537.36','YTo0OntzOjY6Il90b2tlbiI7czo0MDoienZNUWowQVRMWklHQmN4YTVLQUxOYTVxYVhFTGszaVI1V3NNTU5yeiI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czo1NToiaHR0cHM6Ly93d3cucG9zLmNoZXJyeWxhbm5tYXJrZXRpbmdteWFubWFyLmNvbS9pbnZvaWNlcyI7fXM6OToiX3ByZXZpb3VzIjthOjI6e3M6MzoidXJsIjtzOjU1OiJodHRwczovL3d3dy5wb3MuY2hlcnJ5bGFubm1hcmtldGluZ215YW5tYXIuY29tL2ludm9pY2VzIjtzOjU6InJvdXRlIjtzOjEzOiJpbnZvaWNlcy5saXN0Ijt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1769090501),('nL44aBXDh3PJ0MXNZkRT52vUXtsGfbSCy9YIh1T5',1,'202.165.86.231','Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36','YTo1OntzOjY6Il90b2tlbiI7czo0MDoiU1ZnQkhveHA2ZFplaWExQlVXbGhBQkl0bkVOUjdQYWlVRFhTaEgyTSI7czozOiJ1cmwiO2E6MDp7fXM6OToiX3ByZXZpb3VzIjthOjI6e3M6MzoidXJsIjtzOjU2OiJodHRwczovL3d3dy5wb3MuY2hlcnJ5bGFubm1hcmtldGluZ215YW5tYXIuY29tL2Rhc2hib2FyZCI7czo1OiJyb3V0ZSI7czo5OiJkYXNoYm9hcmQiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO30=',1769091449);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `shop_name_title_one` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `shop_name_title_two` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `currency` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `thank_you_text` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES (3,'Dar Dar Collections','dar dar ','mmk','logos/RkNk2tPmfY7yqFrXjFraXI3hVZGB1K5AUjtRNOdp.jpg','09766350662','test','2026-01-05 14:00:05','2026-01-08 02:02:38');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `units`
--

DROP TABLE IF EXISTS `units`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `units` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `count` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `units`
--

LOCK TABLES `units` WRITE;
/*!40000 ALTER TABLE `units` DISABLE KEYS */;
INSERT INTO `units` VALUES (1,'Piece',1,NULL,NULL),(2,'Box',12,NULL,NULL),(3,'Carton',48,NULL,NULL),(4,'test',111,'2025-12-22 07:45:42','2025-12-22 07:45:48'),(5,'၃ထည်စီး',3,'2026-01-04 09:56:15','2026-01-04 09:56:15'),(6,'၅ထည်စီး',5,'2026-01-04 10:07:17','2026-01-04 10:07:17'),(7,'၁ထည်',1,'2026-01-04 10:07:33','2026-01-04 10:07:33');
/*!40000 ALTER TABLE `units` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `role_id` bigint unsigned NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_role_id_foreign` (`role_id`),
  CONSTRAINT `users_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Admin User','admin@example.com',1,NULL,'$2y$12$DDXC/gqkL8fgam7Pluh9meITKZaLwVPo2sWsbNtLFOeVjlO4SiE9a','l2KnjoIU8CP0wvwtyHsvZXFqeup2LxqvhTKvP1wpKsPqtJU0JAd6w4PSAqR4','2025-12-20 17:57:57','2025-12-20 17:57:57'),(2,'Staff User','staff@example.com',3,NULL,'$2y$12$sYBKkr5t.e.tIuFKoeTr.Oyi9UDTc/Qaw8wROuwBjGe/7YjkTl4ma',NULL,'2025-12-20 17:57:58','2025-12-20 17:57:58'),(3,'supervisor','supervisor@gmail.com',2,NULL,'$2y$12$wSWU0iDBk0HinjLCTsypF.uLM4g/LyYd.6XiufYZb6T9dyEVind/C',NULL,'2026-01-05 13:52:03','2026-01-05 13:52:03');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-01-22 21:17:32
