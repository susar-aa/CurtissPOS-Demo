-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: curtiss_pos_demo
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `branch_id` int(10) unsigned DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `module` varchar(50) NOT NULL,
  `record_id` varchar(50) DEFAULT NULL,
  `old_values` longtext DEFAULT NULL,
  `new_values` longtext DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_audit_user` (`user_id`),
  KEY `idx_audit_branch` (`branch_id`),
  KEY `idx_audit_module` (`module`),
  KEY `idx_audit_created` (`created_at`),
  KEY `idx_audit_action` (`action`),
  KEY `idx_audit_branch_created` (`branch_id`,`created_at`),
  KEY `idx_audit_module_action` (`module`,`action`)
) ENGINE=InnoDB AUTO_INCREMENT=57022 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES (57016,1,2,'LOGIN_PIN_SUCCESS','auth','1',NULL,'{\"username\":\"superadmin\",\"login_method\":\"pin\",\"active_branch\":\"Colombo Branch\"}','CLI','CLI','2026-12-10 21:55:49'),(57017,1,2,'LOGIN_PIN_SUCCESS','auth','1',NULL,'{\"username\":\"superadmin\",\"login_method\":\"pin\",\"active_branch\":\"Colombo Branch\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-12-10 22:02:30'),(57018,1,2,'BRANCH_SWITCH','auth','2','{\"from\":\"Colombo Branch\"}','{\"to\":\"Colombo Branch\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-12-10 22:02:31'),(57019,1,2,'LOGIN_PIN_SUCCESS','auth','1',NULL,'{\"username\":\"superadmin\",\"login_method\":\"pin\",\"active_branch\":\"Colombo Branch\"}','CLI','CLI','2026-12-10 22:07:53'),(57020,1,2,'LOGIN_PIN_SUCCESS','auth','1',NULL,'{\"username\":\"superadmin\",\"login_method\":\"pin\",\"active_branch\":\"Colombo Branch\"}','CLI','CLI','2026-12-10 22:31:11'),(57021,1,2,'LOGIN_PIN_SUCCESS','auth','1',NULL,'{\"username\":\"superadmin\",\"login_method\":\"pin\",\"active_branch\":\"Colombo Branch\"}','::1','curl/8.21.0','2026-12-10 23:36:53');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bank_accounts`
--

DROP TABLE IF EXISTS `bank_accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bank_accounts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `bank_name` varchar(100) NOT NULL,
  `account_name` varchar(100) NOT NULL,
  `account_number` varchar(50) NOT NULL,
  `branch_id` int(10) unsigned DEFAULT NULL,
  `bank_branch_name` varchar(100) DEFAULT NULL,
  `opening_balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `show_on_pos` tinyint(1) NOT NULL DEFAULT 1,
  `account_id` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `account_number` (`account_number`),
  KEY `idx_bankacc_branch` (`branch_id`),
  KEY `idx_bankacc_status` (`status`),
  KEY `idx_ba_del_status_id` (`deleted_at`,`status`,`id`),
  KEY `idx_ba_branch_del` (`branch_id`,`deleted_at`),
  KEY `idx_ba_account_del` (`account_id`,`deleted_at`),
  KEY `idx_show_on_pos` (`show_on_pos`),
  CONSTRAINT `bank_accounts_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `bank_accounts_ibfk_2` FOREIGN KEY (`account_id`) REFERENCES `chart_of_accounts` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bank_accounts`
--

LOCK TABLES `bank_accounts` WRITE;
/*!40000 ALTER TABLE `bank_accounts` DISABLE KEYS */;
INSERT INTO `bank_accounts` VALUES (1,'Commercial Bank','CurtissPOS (Pvt) Ltd','100023456789',1,'Kurunegala Main Branch',500000.00,'active',1,152,'2026-12-10 21:55:19',NULL,NULL),(2,'Sampath Bank','CurtissPOS Operations','001234567890',1,'Kurunegala City Branch',250000.00,'active',1,153,'2026-12-10 21:55:19',NULL,NULL);
/*!40000 ALTER TABLE `bank_accounts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bank_deposits`
--

DROP TABLE IF EXISTS `bank_deposits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bank_deposits` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `deposit_no` varchar(50) NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `bank_account_id` int(10) unsigned NOT NULL,
  `deposit_date` date NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `source_type` enum('active_drawer','closed_day','other_cash') NOT NULL DEFAULT 'active_drawer',
  `business_day_id` bigint(20) unsigned DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `journal_entry_id` bigint(20) unsigned DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `deposit_no` (`deposit_no`),
  KEY `business_day_id` (`business_day_id`),
  KEY `created_by` (`created_by`),
  KEY `idx_dep_bank` (`bank_account_id`),
  KEY `idx_dep_branch` (`branch_id`),
  KEY `idx_bd_ba_date` (`bank_account_id`,`deposit_date`),
  KEY `idx_bd_source_bday` (`source_type`,`business_day_id`),
  CONSTRAINT `bank_deposits_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `bank_deposits_ibfk_2` FOREIGN KEY (`bank_account_id`) REFERENCES `bank_accounts` (`id`),
  CONSTRAINT `bank_deposits_ibfk_3` FOREIGN KEY (`business_day_id`) REFERENCES `business_days` (`id`),
  CONSTRAINT `bank_deposits_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bank_deposits`
--

LOCK TABLES `bank_deposits` WRITE;
/*!40000 ALTER TABLE `bank_deposits` DISABLE KEYS */;
INSERT INTO `bank_deposits` VALUES (1,'DEP-2026-0001',1,1,'2026-12-05',100000.00,'',NULL,'COMB-SLIP-9921','Weekly cash safe deposit',9591,1,'2026-12-10 22:30:59');
/*!40000 ALTER TABLE `bank_deposits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bank_reconciliation_items`
--

DROP TABLE IF EXISTS `bank_reconciliation_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bank_reconciliation_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `reconciliation_id` bigint(20) unsigned NOT NULL,
  `journal_line_id` bigint(20) unsigned NOT NULL,
  `is_cleared` tinyint(1) NOT NULL DEFAULT 0,
  `cleared_date` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_bri_rec` (`reconciliation_id`),
  KEY `idx_bri_line` (`journal_line_id`),
  CONSTRAINT `bank_reconciliation_items_ibfk_1` FOREIGN KEY (`reconciliation_id`) REFERENCES `bank_reconciliations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bank_reconciliation_items_ibfk_2` FOREIGN KEY (`journal_line_id`) REFERENCES `journal_lines` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bank_reconciliation_items`
--

LOCK TABLES `bank_reconciliation_items` WRITE;
/*!40000 ALTER TABLE `bank_reconciliation_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `bank_reconciliation_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bank_reconciliations`
--

DROP TABLE IF EXISTS `bank_reconciliations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bank_reconciliations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `reconciliation_no` varchar(50) NOT NULL,
  `bank_account_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned DEFAULT NULL,
  `statement_start_date` date NOT NULL,
  `statement_end_date` date NOT NULL,
  `statement_opening_balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `statement_closing_balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `book_balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `cleared_balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `outstanding_deposits` decimal(12,2) NOT NULL DEFAULT 0.00,
  `outstanding_payments` decimal(12,2) NOT NULL DEFAULT 0.00,
  `reconciliation_difference` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('draft','completed') NOT NULL DEFAULT 'draft',
  `reconciled_at` datetime DEFAULT NULL,
  `reconciled_by` int(10) unsigned DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `reconciliation_no` (`reconciliation_no`),
  KEY `created_by` (`created_by`),
  KEY `reconciled_by` (`reconciled_by`),
  KEY `idx_brec_bank_status` (`bank_account_id`,`status`),
  CONSTRAINT `bank_reconciliations_ibfk_1` FOREIGN KEY (`bank_account_id`) REFERENCES `bank_accounts` (`id`),
  CONSTRAINT `bank_reconciliations_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `bank_reconciliations_ibfk_3` FOREIGN KEY (`reconciled_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bank_reconciliations`
--

LOCK TABLES `bank_reconciliations` WRITE;
/*!40000 ALTER TABLE `bank_reconciliations` DISABLE KEYS */;
/*!40000 ALTER TABLE `bank_reconciliations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bank_transfers`
--

DROP TABLE IF EXISTS `bank_transfers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bank_transfers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `transfer_no` varchar(50) NOT NULL,
  `branch_id` int(10) unsigned NOT NULL DEFAULT 1,
  `from_bank_account_id` int(10) unsigned NOT NULL,
  `to_bank_account_id` int(10) unsigned NOT NULL,
  `transfer_date` date NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `transfer_charges` decimal(12,2) NOT NULL DEFAULT 0.00,
  `charge_account_id` int(10) unsigned DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `journal_entry_id` bigint(20) unsigned DEFAULT NULL,
  `status` enum('completed','reversed') NOT NULL DEFAULT 'completed',
  `reversal_journal_entry_id` bigint(20) unsigned DEFAULT NULL,
  `reversed_at` datetime DEFAULT NULL,
  `reversed_by` int(10) unsigned DEFAULT NULL,
  `reversal_reason` text DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_transfer_no` (`transfer_no`),
  KEY `idx_bt_from_bank` (`from_bank_account_id`),
  KEY `idx_bt_to_bank` (`to_bank_account_id`),
  KEY `idx_bt_branch` (`branch_id`),
  KEY `idx_bt_date` (`transfer_date`),
  KEY `idx_bt_status` (`status`),
  KEY `idx_bt_journal_entry` (`journal_entry_id`),
  KEY `idx_bt_created_by` (`created_by`),
  KEY `idx_bt_branch_status_date` (`branch_id`,`status`,`transfer_date`),
  CONSTRAINT `fk_bt_from_bank` FOREIGN KEY (`from_bank_account_id`) REFERENCES `bank_accounts` (`id`),
  CONSTRAINT `fk_bt_to_bank` FOREIGN KEY (`to_bank_account_id`) REFERENCES `bank_accounts` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bank_transfers`
--

LOCK TABLES `bank_transfers` WRITE;
/*!40000 ALTER TABLE `bank_transfers` DISABLE KEYS */;
INSERT INTO `bank_transfers` VALUES (1,'BTR-2026-0001',1,1,2,'2026-12-07',50000.00,0.00,NULL,'CEFT-20261207-01','Operational float transfer to Sampath Bank',9592,'completed',NULL,NULL,NULL,NULL,1,'2026-12-10 22:30:59',NULL);
/*!40000 ALTER TABLE `bank_transfers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `branch_inventory`
--

DROP TABLE IF EXISTS `branch_inventory`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `branch_inventory` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `branch_id` int(10) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `quantity` decimal(12,2) NOT NULL DEFAULT 0.00,
  `in_transit_quantity` decimal(12,2) NOT NULL DEFAULT 0.00,
  `damaged_quantity` decimal(12,2) NOT NULL DEFAULT 0.00,
  `low_stock_threshold` decimal(12,2) NOT NULL DEFAULT 10.00,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_branch_product` (`branch_id`,`product_id`),
  KEY `fk_bi_product` (`product_id`),
  CONSTRAINT `fk_bi_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bi_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13290 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `branch_inventory`
--

LOCK TABLES `branch_inventory` WRITE;
/*!40000 ALTER TABLE `branch_inventory` DISABLE KEYS */;
INSERT INTO `branch_inventory` VALUES (13250,1,1,8.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 21:55:19'),(13251,2,13124,3.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 23:40:59'),(13252,1,2,5.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 21:55:19'),(13253,2,13125,2.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 23:40:59'),(13254,1,3,4.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 21:55:19'),(13255,2,13126,2.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 23:40:59'),(13256,1,4,6.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 21:55:19'),(13257,2,13127,2.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 23:40:59'),(13258,1,5,3.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 21:55:19'),(13259,2,13128,1.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 23:40:59'),(13260,1,6,12.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 21:55:19'),(13261,2,13129,4.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 23:40:59'),(13262,1,7,7.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 21:55:19'),(13263,2,13130,2.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 23:40:59'),(13264,1,8,10.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 21:55:19'),(13265,2,13131,3.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 23:40:59'),(13266,1,9,9.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 21:55:19'),(13267,2,13132,2.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 23:40:59'),(13268,1,10,8.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 21:55:19'),(13269,2,13133,2.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 23:40:59'),(13270,1,11,19.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 22:07:45'),(13271,2,13134,6.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 23:40:59'),(13272,1,12,18.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 21:55:19'),(13273,2,13135,5.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 23:40:59'),(13274,1,13,25.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 21:55:19'),(13275,2,13136,8.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 23:40:59'),(13276,1,14,6.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 21:55:19'),(13277,2,13137,2.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 23:40:59'),(13278,1,15,5.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 21:55:19'),(13279,2,13138,2.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 23:40:59'),(13280,1,16,15.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 21:55:19'),(13281,2,13139,5.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 23:40:59'),(13282,1,17,17.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 22:07:45'),(13283,2,13140,6.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 23:40:59'),(13284,1,18,22.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 21:55:19'),(13285,2,13141,8.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 23:40:59'),(13286,1,19,14.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 21:55:19'),(13287,2,13142,4.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 23:40:59'),(13288,1,20,10.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 21:55:19'),(13289,2,13143,3.00,0.00,0.00,3.00,'2026-12-10 21:55:19','2026-12-10 23:40:59');
/*!40000 ALTER TABLE `branch_inventory` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `branches`
--

DROP TABLE IF EXISTS `branches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `branches` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `code` varchar(20) NOT NULL,
  `address` text DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  KEY `idx_branches_status` (`status`),
  KEY `idx_branches_deleted` (`deleted_at`),
  KEY `idx_branches_del_stat_id` (`deleted_at`,`status`,`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `branches`
--

LOCK TABLES `branches` WRITE;
/*!40000 ALTER TABLE `branches` DISABLE KEYS */;
INSERT INTO `branches` VALUES (1,'Main Branch - Kurunegala','BR-001','Kurunegala, Sri Lanka','+94 37 222 3344','trycurtiss@gmail.com','active','2026-12-10 21:55:18','2026-12-10 21:55:18',NULL),(2,'Colombo Branch','BR-002','Colombo 03, Sri Lanka','+94 11 234 5678','trycurtiss@gmail.com','active','2026-12-10 21:55:18','2026-12-10 21:55:18',NULL);
/*!40000 ALTER TABLE `branches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `brands`
--

DROP TABLE IF EXISTS `brands`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `brands` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `branch_id` int(10) unsigned NOT NULL DEFAULT 1,
  `name` varchar(100) NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_brands_name` (`name`),
  KEY `idx_brands_status` (`status`),
  KEY `idx_brands_branch_name` (`branch_id`,`name`),
  KEY `idx_brands_branch_status` (`branch_id`,`status`),
  CONSTRAINT `fk_brands_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=165 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `brands`
--

LOCK TABLES `brands` WRITE;
/*!40000 ALTER TABLE `brands` DISABLE KEYS */;
INSERT INTO `brands` VALUES (1,1,'ASUS','active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(2,1,'Dell','active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(3,1,'HP','active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(4,1,'Lenovo','active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(5,1,'MSI','active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(6,1,'Intel','active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(7,1,'AMD','active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(8,1,'Corsair','active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(9,1,'Logitech','active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(10,1,'TP-Link','active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(155,2,'AMD','active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(156,2,'ASUS','active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(157,2,'Corsair','active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(158,2,'Dell','active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(159,2,'HP','active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(160,2,'Intel','active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(161,2,'Lenovo','active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(162,2,'Logitech','active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(163,2,'MSI','active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(164,2,'TP-Link','active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL);
/*!40000 ALTER TABLE `brands` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business_days`
--

DROP TABLE IF EXISTS `business_days`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business_days` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `branch_id` int(10) unsigned NOT NULL,
  `business_date` date NOT NULL,
  `opening_cash` decimal(12,2) NOT NULL DEFAULT 20000.00,
  `expected_cash` decimal(12,2) NOT NULL DEFAULT 0.00,
  `actual_cash` decimal(12,2) DEFAULT NULL,
  `card_settlement_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `shortage_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `overage_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `retained_cash` decimal(12,2) NOT NULL DEFAULT 20000.00,
  `cash_to_deposit` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('open','closed') NOT NULL DEFAULT 'open',
  `opened_by` int(10) unsigned NOT NULL,
  `closed_by` int(10) unsigned DEFAULT NULL,
  `opened_at` datetime NOT NULL DEFAULT current_timestamp(),
  `closed_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `cash_denominations` longtext DEFAULT NULL,
  `split_transfers` longtext DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `opened_by` (`opened_by`),
  KEY `closed_by` (`closed_by`),
  KEY `idx_bday_branch_status` (`branch_id`,`status`),
  KEY `idx_bday_date` (`business_date`),
  KEY `idx_bday_branch_status_id` (`branch_id`,`status`,`id`),
  KEY `idx_bday_branch_date` (`branch_id`,`business_date`),
  CONSTRAINT `business_days_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `business_days_ibfk_2` FOREIGN KEY (`opened_by`) REFERENCES `users` (`id`),
  CONSTRAINT `business_days_ibfk_3` FOREIGN KEY (`closed_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business_days`
--

LOCK TABLES `business_days` WRITE;
/*!40000 ALTER TABLE `business_days` DISABLE KEYS */;
INSERT INTO `business_days` VALUES (1,1,'2026-12-10',35000.00,35000.00,NULL,0.00,0.00,0.00,20000.00,0.00,'open',1,NULL,'2026-12-10 08:30:00',NULL,'Demo Business Day Open',NULL,NULL);
/*!40000 ALTER TABLE `business_days` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `card_machines`
--

DROP TABLE IF EXISTS `card_machines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `card_machines` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `branch_id` int(10) unsigned NOT NULL DEFAULT 1,
  `name` varchar(100) NOT NULL,
  `terminal_id` varchar(50) NOT NULL,
  `bank_account_id` int(10) unsigned NOT NULL,
  `bank_provider` varchar(100) NOT NULL,
  `fee_percentage` decimal(5,2) NOT NULL DEFAULT 0.00,
  `fixed_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_cm_branch_status` (`branch_id`,`status`),
  KEY `idx_cm_bank_account` (`bank_account_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `card_machines`
--

LOCK TABLES `card_machines` WRITE;
/*!40000 ALTER TABLE `card_machines` DISABLE KEYS */;
INSERT INTO `card_machines` VALUES (1,1,'Commercial Bank Counter 1','TID-10045821',1,'Commercial Bank',2.50,0.00,'active','2026-12-10 22:30:59','2026-12-10 22:30:59',NULL),(2,1,'Sampath Bank Counter 2','TID-20091234',2,'Sampath Bank',2.50,0.00,'active','2026-12-10 22:30:59','2026-12-10 22:30:59',NULL),(3,2,'Colombo Counter POS','TID-10088910',1,'Commercial Bank',2.50,0.00,'active','2026-12-10 22:30:59','2026-12-10 22:30:59',NULL);
/*!40000 ALTER TABLE `card_machines` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `card_processors`
--

DROP TABLE IF EXISTS `card_processors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `card_processors` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `processor_code` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `merchant_id` varchar(100) DEFAULT NULL,
  `default_bank_account_id` int(10) unsigned DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `processor_code` (`processor_code`),
  KEY `idx_cp_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `card_processors`
--

LOCK TABLES `card_processors` WRITE;
/*!40000 ALTER TABLE `card_processors` DISABLE KEYS */;
INSERT INTO `card_processors` VALUES (1,'COMB-POS','Commercial Bank POS','MERCH-CURTISS-01',1,'active','2026-12-10 22:30:59','2026-12-10 22:30:59'),(2,'SAMP-POS','Sampath Bank POS','MERCH-CURTISS-02',2,'active','2026-12-10 22:30:59','2026-12-10 22:30:59');
/*!40000 ALTER TABLE `card_processors` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `card_settlement_items`
--

DROP TABLE IF EXISTS `card_settlement_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `card_settlement_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `settlement_id` bigint(20) unsigned NOT NULL,
  `payment_id` bigint(20) unsigned NOT NULL,
  `gross_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_csi_settlement` (`settlement_id`),
  KEY `idx_csi_payment` (`payment_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `card_settlement_items`
--

LOCK TABLES `card_settlement_items` WRITE;
/*!40000 ALTER TABLE `card_settlement_items` DISABLE KEYS */;
INSERT INTO `card_settlement_items` VALUES (1,1,2130,62000.00),(2,1,2133,35300.00),(3,1,2137,299000.00);
/*!40000 ALTER TABLE `card_settlement_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `card_settlements`
--

DROP TABLE IF EXISTS `card_settlements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `card_settlements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `settlement_no` varchar(50) NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `processor_id` int(10) unsigned DEFAULT NULL,
  `bank_account_id` int(10) unsigned NOT NULL,
  `settlement_date` date NOT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `gross_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `processing_fee` decimal(12,2) NOT NULL DEFAULT 0.00,
  `net_bank_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('draft','posted','reversed') NOT NULL DEFAULT 'draft',
  `notes` text DEFAULT NULL,
  `journal_entry_id` bigint(20) unsigned DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `settlement_no` (`settlement_no`),
  KEY `idx_cs_branch` (`branch_id`),
  KEY `idx_cs_processor` (`processor_id`),
  KEY `idx_cs_bank_acc` (`bank_account_id`),
  KEY `idx_cs_status` (`status`),
  KEY `idx_cs_date` (`settlement_date`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `card_settlements`
--

LOCK TABLES `card_settlements` WRITE;
/*!40000 ALTER TABLE `card_settlements` DISABLE KEYS */;
INSERT INTO `card_settlements` VALUES (1,'CSET-2026-0001',1,1,1,'2026-12-02','BATCH-88412',396300.00,9907.50,386392.50,'','Weekly POS card batch settlement',9584,1,'2026-12-10 22:30:59','2026-12-10 22:30:59');
/*!40000 ALTER TABLE `card_settlements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cash_drawer_movements`
--

DROP TABLE IF EXISTS `cash_drawer_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cash_drawer_movements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_day_id` bigint(20) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `movement_type` varchar(50) NOT NULL,
  `source_type` varchar(50) DEFAULT NULL,
  `source_id` bigint(20) unsigned DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `direction` enum('in','out') NOT NULL,
  `reason` varchar(255) NOT NULL,
  `notes` text DEFAULT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `idx_cdm_bday` (`business_day_id`),
  KEY `idx_cdm_branch` (`branch_id`),
  KEY `idx_cdm_type` (`movement_type`),
  KEY `idx_cdm_source` (`source_type`,`source_id`),
  KEY `idx_cdm_bday_id` (`business_day_id`,`id`),
  KEY `idx_cdm_bday_type` (`business_day_id`,`movement_type`),
  CONSTRAINT `cash_drawer_movements_ibfk_1` FOREIGN KEY (`business_day_id`) REFERENCES `business_days` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cash_drawer_movements_ibfk_2` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `cash_drawer_movements_ibfk_3` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1135 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cash_drawer_movements`
--

LOCK TABLES `cash_drawer_movements` WRITE;
/*!40000 ALTER TABLE `cash_drawer_movements` DISABLE KEYS */;
INSERT INTO `cash_drawer_movements` VALUES (1134,1,1,'opening_float','business_day',1,35000.00,'in','Morning Register Float','Initial drawer cash',1,'2026-12-10 22:07:45');
/*!40000 ALTER TABLE `cash_drawer_movements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `branch_id` int(10) unsigned NOT NULL DEFAULT 1,
  `name` varchar(100) NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_categories_name` (`name`),
  KEY `idx_categories_status` (`status`),
  KEY `idx_categories_branch_name` (`branch_id`,`name`),
  KEY `idx_categories_branch_status` (`branch_id`,`status`),
  CONSTRAINT `fk_categories_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1013 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,1,'Laptops','active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(2,1,'Desktops & Workstations','active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(3,1,'Monitors','active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(4,1,'Processors & Motherboards','active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(5,1,'RAM & Storage','active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(6,1,'Graphics Cards','active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(7,1,'Peripherals & Accessories','active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(8,1,'Networking & UPS','active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(1005,2,'Desktops & Workstations','active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(1006,2,'Graphics Cards','active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(1007,2,'Laptops','active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(1008,2,'Monitors','active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(1009,2,'Networking & UPS','active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(1010,2,'Peripherals & Accessories','active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(1011,2,'Processors & Motherboards','active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(1012,2,'RAM & Storage','active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL);
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chart_of_accounts`
--

DROP TABLE IF EXISTS `chart_of_accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chart_of_accounts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `account_code` varchar(20) NOT NULL,
  `account_name` varchar(100) NOT NULL,
  `account_type` enum('asset','liability','equity','income','expense') NOT NULL,
  `parent_id` int(10) unsigned DEFAULT NULL,
  `branch_id` int(10) unsigned DEFAULT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `account_code` (`account_code`),
  KEY `parent_id` (`parent_id`),
  KEY `idx_coa_code` (`account_code`),
  KEY `idx_coa_type` (`account_type`),
  KEY `idx_coa_branch` (`branch_id`),
  KEY `idx_coa_stat_type` (`status`,`account_type`),
  KEY `idx_coa_branch_status` (`branch_id`,`status`),
  KEY `idx_coa_name` (`account_name`),
  CONSTRAINT `chart_of_accounts_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `chart_of_accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `chart_of_accounts_ibfk_2` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=154 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chart_of_accounts`
--

LOCK TABLES `chart_of_accounts` WRITE;
/*!40000 ALTER TABLE `chart_of_accounts` DISABLE KEYS */;
INSERT INTO `chart_of_accounts` VALUES (1,'1010','Cash in Hand','asset',NULL,NULL,1,'active','2026-10-01 18:51:44','2026-10-01 18:51:44'),(2,'1015','Petty Cash','asset',NULL,NULL,1,'active','2026-10-01 18:51:44','2026-10-01 18:51:44'),(3,'1020','Bank Account','asset',NULL,NULL,1,'active','2026-10-01 18:51:44','2026-10-01 18:51:44'),(4,'1030','Card Receivable','asset',NULL,NULL,1,'active','2026-10-01 18:51:44','2026-10-01 18:51:44'),(5,'1040','Customer Receivables (AR)','asset',NULL,NULL,1,'active','2026-10-01 18:51:44','2026-10-01 18:51:44'),(6,'1200','Inventory Asset','asset',NULL,NULL,1,'active','2026-10-01 18:51:44','2026-10-01 18:51:44'),(7,'1250','Damaged Inventory Loss','expense',NULL,NULL,1,'active','2026-10-01 18:51:44','2026-10-01 18:51:44'),(8,'2010','Gift Voucher Liability','liability',NULL,NULL,1,'active','2026-10-01 18:51:44','2026-10-01 18:51:44'),(9,'2020','Supplier Payables (AP)','liability',NULL,NULL,1,'active','2026-10-01 18:51:44','2026-10-01 18:51:44'),(10,'3010','Opening Balance Equity','equity',NULL,NULL,1,'active','2026-10-01 18:51:44','2026-10-01 18:51:44'),(11,'4010','Sales Revenue','income',NULL,NULL,1,'active','2026-10-01 18:51:44','2026-10-01 18:51:44'),(12,'4020','Sales Returns & Allowances','income',NULL,NULL,1,'active','2026-10-01 18:51:44','2026-10-01 18:51:44'),(13,'5010','Cost of Goods Sold (COGS)','expense',NULL,NULL,1,'active','2026-10-01 18:51:44','2026-10-01 18:51:44'),(14,'5020','Inventory Adjustments','expense',NULL,NULL,1,'active','2026-10-01 18:51:44','2026-10-01 18:51:44'),(15,'5030','Sales Discounts','expense',NULL,NULL,1,'active','2026-10-01 18:51:44','2026-10-01 18:51:44'),(16,'5040','Cash Shortage / Overage','expense',NULL,NULL,1,'active','2026-10-01 18:51:44','2026-10-01 18:51:44'),(17,'5100','General Operating Expenses','expense',NULL,NULL,1,'active','2026-10-01 18:51:44','2026-10-01 18:51:44'),(20,'5300','Inventory Adjustment Account','expense',16,NULL,1,'active','2026-10-01 18:51:44','2026-10-01 18:51:44'),(21,'5310','Damage & Wastage Expense Account','expense',16,NULL,1,'active','2026-10-01 18:51:44','2026-10-01 18:51:44'),(22,'1045','Supplier Credit / Receivable Account','asset',3,NULL,1,'active','2026-10-01 18:51:44','2026-10-01 18:51:44'),(23,'2025','Outstanding Cheques / Cheques Issued Account','liability',7,NULL,1,'active','2026-10-01 18:51:44','2026-10-01 18:51:44'),(24,'4050','Bank Interest / Other Income Account','income',NULL,NULL,1,'active','2026-10-01 18:51:45','2026-10-01 18:51:45'),(32,'5170','Card Processing Fees','expense',NULL,NULL,1,'active','2026-10-01 18:51:47','2026-10-01 18:51:47'),(33,'5110','Fuel & Transport Expense','expense',NULL,NULL,1,'active','2026-10-01 18:51:47','2026-10-01 18:51:47'),(34,'5120','Meals & Refreshment Expense','expense',NULL,NULL,1,'active','2026-10-01 18:51:47','2026-10-01 18:51:47'),(35,'5130','Utilities & Bills Expense','expense',NULL,NULL,1,'active','2026-10-01 18:51:47','2026-10-01 18:51:47'),(36,'5140','Repairs & Maintenance Expense','expense',NULL,NULL,1,'active','2026-10-01 18:51:47','2026-10-01 18:51:47'),(37,'5150','Accommodation & Travel Expense','expense',NULL,NULL,1,'active','2026-10-01 18:51:47','2026-10-01 18:51:47'),(38,'5160','General Office Expenses','expense',NULL,NULL,1,'active','2026-10-01 18:51:47','2026-10-01 18:51:47'),(49,'1012','Cash Drawer','asset',NULL,NULL,1,'active','2026-10-11 01:10:05','2026-10-11 01:10:05'),(50,'1048','Employee Salary Advances','asset',NULL,NULL,1,'active','2026-10-11 23:39:54','2026-10-11 23:39:54'),(51,'2050','Salaries & Wages Payable','liability',NULL,NULL,1,'active','2026-10-11 23:39:54','2026-10-11 23:39:54'),(52,'2055','EPF Payable','liability',NULL,NULL,1,'active','2026-10-11 23:39:54','2026-10-11 23:39:54'),(53,'2060','ETF Payable','liability',NULL,NULL,1,'active','2026-10-11 23:39:54','2026-10-11 23:39:54'),(54,'5200','Salaries & Wages Expense','expense',NULL,NULL,1,'active','2026-10-11 23:39:54','2026-10-11 23:39:54'),(55,'5210','Employer EPF & ETF Contribution Expense','expense',NULL,NULL,1,'active','2026-10-11 23:39:54','2026-10-11 23:39:54'),(56,'5220','Sales Commissions & Employee Allowances Expense','expense',NULL,NULL,1,'active','2026-10-11 23:39:54','2026-10-11 23:39:54'),(57,'1032','KOKO Payments Receivable','asset',NULL,NULL,1,'active','2026-10-12 00:40:02','2026-10-12 00:40:02'),(99,'2030','Accrued Expenses & Operating Payables','liability',NULL,NULL,1,'active','2026-10-17 21:53:36','2026-10-17 21:53:36'),(100,'5135','Rent & Property Expense','expense',NULL,NULL,1,'active','2026-10-17 21:53:36','2026-10-17 21:53:36'),(101,'5145','Cleaning & Sanitation Expense','expense',NULL,NULL,1,'active','2026-10-17 21:53:36','2026-10-17 21:53:36'),(102,'5180','Bank Charges & Transaction Fees','expense',NULL,NULL,1,'active','2026-10-17 21:53:36','2026-10-17 21:53:36'),(103,'5190','Advertising & Marketing Expense','expense',NULL,NULL,1,'active','2026-10-17 21:53:36','2026-10-17 21:53:36'),(104,'5195','Professional & Administrative Fees','expense',NULL,NULL,1,'active','2026-10-17 21:53:36','2026-10-17 21:53:36'),(113,'1035','Cheques in Hand','asset',NULL,NULL,1,'active','2026-10-21 01:43:37','2026-10-21 01:43:37'),(148,'3020','Owner Drawings / Personal Withdrawals','equity',NULL,NULL,1,'active','2026-11-19 05:28:44','2026-11-19 05:28:44'),(149,'5230','Staff Welfare & Consumables Expense','expense',NULL,NULL,1,'active','2026-11-19 05:28:44','2026-11-19 05:28:44'),(152,'1021','Commercial Bank - CurtissPOS (100023456789)','asset',NULL,NULL,0,'active','2026-12-10 21:55:18','2026-12-10 21:55:18'),(153,'1022','Sampath Bank - CurtissPOS (001234567890)','asset',NULL,NULL,0,'active','2026-12-10 21:55:18','2026-12-10 21:55:18');
/*!40000 ALTER TABLE `chart_of_accounts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customer_cheques`
--

DROP TABLE IF EXISTS `customer_cheques`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `customer_cheques` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `cheque_no` varchar(100) NOT NULL,
  `customer_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `bank_name` varchar(100) DEFAULT NULL,
  `cheque_date` date NOT NULL,
  `received_date` date NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payment_no` varchar(100) DEFAULT NULL,
  `customer_credit_ledger_id` bigint(20) unsigned DEFAULT NULL,
  `bank_account_id` int(10) unsigned DEFAULT NULL,
  `deposit_date` date DEFAULT NULL,
  `deposit_ref` varchar(100) DEFAULT NULL,
  `deposited_at` datetime DEFAULT NULL,
  `deposited_by` int(10) unsigned DEFAULT NULL,
  `cleared_date` date DEFAULT NULL,
  `bank_ref` varchar(100) DEFAULT NULL,
  `cleared_at` datetime DEFAULT NULL,
  `cleared_by` int(10) unsigned DEFAULT NULL,
  `journal_entry_id` bigint(20) unsigned DEFAULT NULL,
  `status` enum('in_hand','deposited','cleared','returned','cancelled') NOT NULL DEFAULT 'in_hand',
  `return_reason` varchar(255) DEFAULT NULL,
  `cancellation_reason` varchar(255) DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `cancelled_by` int(10) unsigned DEFAULT NULL,
  `returned_at` datetime DEFAULT NULL,
  `returned_by` int(10) unsigned DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_cust_chq_cust` (`customer_id`),
  KEY `idx_cust_chq_branch` (`branch_id`),
  KEY `idx_cust_chq_status` (`status`),
  KEY `idx_cc_status_del` (`status`,`deleted_at`),
  KEY `idx_cc_branch_status` (`branch_id`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_cheques`
--

LOCK TABLES `customer_cheques` WRITE;
/*!40000 ALTER TABLE `customer_cheques` DISABLE KEYS */;
INSERT INTO `customer_cheques` VALUES (1,'CHQ-445120',4,1,'Hatton National Bank','2026-12-18','2026-12-08',65000.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'',NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-12-10 22:30:59','2026-12-10 22:30:59',NULL);
/*!40000 ALTER TABLE `customer_cheques` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customer_credit_ledger`
--

DROP TABLE IF EXISTS `customer_credit_ledger`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `customer_credit_ledger` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` int(10) unsigned NOT NULL,
  `transaction_type` enum('credit_sale','payment','opening_balance','adjustment','cheque_return') NOT NULL DEFAULT 'payment',
  `payment_method` varchar(50) DEFAULT NULL,
  `bank_account_id` int(10) unsigned DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `invoice_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `amount_paid` decimal(12,2) NOT NULL DEFAULT 0.00,
  `amount_due` decimal(12,2) NOT NULL DEFAULT 0.00,
  `balance_after` decimal(12,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `branch_id` int(10) unsigned DEFAULT NULL,
  `user_id` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_ccl_branch` (`branch_id`),
  KEY `fk_ccl_user` (`user_id`),
  KEY `idx_ccl_customer` (`customer_id`),
  KEY `idx_ccl_type` (`transaction_type`),
  KEY `idx_ccl_cust_id` (`customer_id`,`id`),
  CONSTRAINT `fk_ccl_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ccl_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ccl_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_credit_ledger`
--

LOCK TABLES `customer_credit_ledger` WRITE;
/*!40000 ALTER TABLE `customer_credit_ledger` DISABLE KEYS */;
INSERT INTO `customer_credit_ledger` VALUES (1,4,'credit_sale','credit',NULL,'INV-2026-0003',65000.00,0.00,65000.00,65000.00,'Corporate credit invoice - 14 days terms',1,1,'2026-12-08 10:20:00');
/*!40000 ALTER TABLE `customer_credit_ledger` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customer_credit_notes`
--

DROP TABLE IF EXISTS `customer_credit_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `customer_credit_notes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `credit_note_no` varchar(50) NOT NULL,
  `sales_return_id` bigint(20) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `customer_id` int(10) unsigned NOT NULL DEFAULT 1,
  `original_sale_id` bigint(20) unsigned DEFAULT NULL,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `redeemed_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `remaining_balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('available','partially_redeemed','fully_redeemed','cancelled') NOT NULL DEFAULT 'available',
  `notes` text DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `credit_note_no` (`credit_note_no`),
  KEY `idx_ccn_branch` (`branch_id`),
  KEY `idx_ccn_customer` (`customer_id`),
  KEY `idx_ccn_status` (`status`),
  KEY `idx_ccn_return` (`sales_return_id`),
  KEY `idx_ccn_original_sale` (`original_sale_id`),
  KEY `idx_ccn_created_at` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=58 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_credit_notes`
--

LOCK TABLES `customer_credit_notes` WRITE;
/*!40000 ALTER TABLE `customer_credit_notes` DISABLE KEYS */;
INSERT INTO `customer_credit_notes` VALUES (1,'CN-2026-0001',1,1,2,1,18500.00,0.00,18500.00,'','Store credit note from Logitech G502 return',1,'2026-12-10 22:30:59',NULL);
/*!40000 ALTER TABLE `customer_credit_notes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customer_credit_redemptions`
--

DROP TABLE IF EXISTS `customer_credit_redemptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `customer_credit_redemptions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `credit_note_id` bigint(20) unsigned NOT NULL,
  `sale_id` bigint(20) unsigned NOT NULL,
  `payment_id` bigint(20) unsigned DEFAULT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `redeemed_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `previous_balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `balance_after` decimal(12,2) NOT NULL DEFAULT 0.00,
  `user_id` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ccr_note` (`credit_note_id`),
  KEY `idx_ccr_sale` (`sale_id`),
  KEY `idx_ccr_branch` (`branch_id`),
  KEY `idx_ccr_created_at` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_credit_redemptions`
--

LOCK TABLES `customer_credit_redemptions` WRITE;
/*!40000 ALTER TABLE `customer_credit_redemptions` DISABLE KEYS */;
/*!40000 ALTER TABLE `customer_credit_redemptions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `customers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `customer_code` varchar(50) NOT NULL,
  `name` varchar(150) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `whatsapp` varchar(30) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `card_barcode` varchar(100) DEFAULT NULL,
  `credit_limit` decimal(12,2) DEFAULT NULL,
  `credit_balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `is_walkin` tinyint(1) NOT NULL DEFAULT 0,
  `is_loyalty` tinyint(1) NOT NULL DEFAULT 0,
  `loyalty_discount_override` decimal(5,2) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `customer_code` (`customer_code`),
  UNIQUE KEY `card_barcode` (`card_barcode`),
  KEY `idx_cust_barcode` (`card_barcode`),
  KEY `idx_cust_phone` (`phone`),
  KEY `idx_cust_name` (`name`),
  KEY `idx_cust_status` (`status`),
  KEY `idx_cust_deleted` (`deleted_at`),
  KEY `idx_customers_loyalty` (`is_loyalty`),
  KEY `idx_cust_del_stat_id` (`deleted_at`,`status`,`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1088 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customers`
--

LOCK TABLES `customers` WRITE;
/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
INSERT INTO `customers` VALUES (1,'WALKIN','Walk-in Customer','0000000000',NULL,'Kurunegala, Sri Lanka',NULL,0.00,0.00,1,0,NULL,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(2,'CUST-001','Kasun Perera','0771122334','0771122334','No. 24, Kandy Road, Kurunegala',NULL,150000.00,0.00,0,1,NULL,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(3,'CUST-002','Nimali Silva','0714455667','0714455667','No. 12, Negombo Road, Kurunegala',NULL,100000.00,0.00,0,1,NULL,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(4,'CUST-003','TechCorp Solutions (Pvt) Ltd','0372233445','0778899001','No. 85, Bauddhaloka Mawatha, Kurunegala',NULL,500000.00,65000.00,0,0,NULL,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(5,'CUST-004','Tharindu Bandara','0763344556','0763344556','No. 9, Lake Round, Kurunegala',NULL,50000.00,0.00,0,1,NULL,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(6,'CUST-005','Dilshan Jayawardena','0779988776','0779988776','No. 52, Duplication Road, Colombo 03',NULL,200000.00,0.00,0,1,NULL,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL);
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `damaged_stock`
--

DROP TABLE IF EXISTS `damaged_stock`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `damaged_stock` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `branch_id` int(10) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `lot_id` int(10) unsigned DEFAULT NULL,
  `quantity` decimal(10,2) NOT NULL,
  `stock_type` enum('damaged','wastage','expired') NOT NULL DEFAULT 'damaged',
  `cost` decimal(12,2) DEFAULT NULL,
  `sales_return_id` bigint(20) unsigned DEFAULT NULL,
  `status` enum('active','disposed') NOT NULL DEFAULT 'active',
  `reason` varchar(255) DEFAULT NULL,
  `logged_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `disposed_at` datetime DEFAULT NULL,
  `disposed_by` int(10) unsigned DEFAULT NULL,
  `disposal_notes` text DEFAULT NULL,
  `journal_entry_id` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sales_return_id` (`sales_return_id`),
  KEY `logged_by` (`logged_by`),
  KEY `idx_damaged_branch` (`branch_id`),
  KEY `idx_damaged_product` (`product_id`),
  KEY `idx_ds_branch_id` (`branch_id`,`id`),
  KEY `idx_ds_branch_status_id` (`branch_id`,`status`,`id`),
  CONSTRAINT `damaged_stock_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `damaged_stock_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `damaged_stock_ibfk_3` FOREIGN KEY (`sales_return_id`) REFERENCES `sales_returns` (`id`) ON DELETE SET NULL,
  CONSTRAINT `damaged_stock_ibfk_4` FOREIGN KEY (`logged_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `damaged_stock`
--

LOCK TABLES `damaged_stock` WRITE;
/*!40000 ALTER TABLE `damaged_stock` DISABLE KEYS */;
INSERT INTO `damaged_stock` VALUES (1,1,18,13905,1.00,'damaged',4200.00,NULL,'','Audio cable snapped during unboxing',1,'2026-12-10 22:30:59',NULL,NULL,NULL,9595);
/*!40000 ALTER TABLE `damaged_stock` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `discount_rule_targets`
--

DROP TABLE IF EXISTS `discount_rule_targets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `discount_rule_targets` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `rule_id` int(10) unsigned NOT NULL,
  `target_type` enum('product','category','brand','supplier','lot','get_product','get_category') NOT NULL DEFAULT 'product',
  `target_id` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_target_lookup` (`rule_id`,`target_type`,`target_id`),
  KEY `idx_target_entity` (`target_type`,`target_id`),
  CONSTRAINT `discount_rule_targets_ibfk_1` FOREIGN KEY (`rule_id`) REFERENCES `discount_rules` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `discount_rule_targets`
--

LOCK TABLES `discount_rule_targets` WRITE;
/*!40000 ALTER TABLE `discount_rule_targets` DISABLE KEYS */;
/*!40000 ALTER TABLE `discount_rule_targets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `discount_rules`
--

DROP TABLE IF EXISTS `discount_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `discount_rules` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `rule_code` varchar(50) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `rule_type` enum('item','category','brand','supplier','invoice','quantity','bogo','bundle','customer','payment_method','coupon') NOT NULL DEFAULT 'item',
  `priority` int(11) NOT NULL DEFAULT 10,
  `is_exclusive` tinyint(1) NOT NULL DEFAULT 0,
  `is_stackable` tinyint(1) NOT NULL DEFAULT 1,
  `allow_manual_discount` tinyint(1) NOT NULL DEFAULT 1,
  `discount_mode` enum('percentage','fixed_amount','fixed_price','free_qty') NOT NULL DEFAULT 'percentage',
  `discount_value` decimal(12,2) NOT NULL DEFAULT 0.00,
  `max_discount_amount` decimal(12,2) DEFAULT NULL,
  `min_invoice_subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `min_quantity` decimal(12,2) NOT NULL DEFAULT 1.00,
  `get_quantity` decimal(12,2) NOT NULL DEFAULT 0.00,
  `get_discount_mode` enum('free','percentage','fixed_amount') DEFAULT NULL,
  `get_discount_value` decimal(12,2) DEFAULT NULL,
  `max_usage_total` int(11) DEFAULT NULL,
  `max_usage_per_customer` int(11) DEFAULT NULL,
  `max_usage_per_invoice` int(11) DEFAULT NULL,
  `usage_count` int(11) NOT NULL DEFAULT 0,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `days_of_week` varchar(50) DEFAULT NULL COMMENT 'Comma separated 1-7 (1=Mon, 7=Sun)',
  `branch_id` int(10) unsigned DEFAULT NULL COMMENT 'NULL for all branches',
  `customer_id` int(10) unsigned DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `coupon_code` varchar(50) DEFAULT NULL,
  `min_margin_percent` decimal(5,2) DEFAULT NULL,
  `status` enum('active','inactive','scheduled','expired','archived') NOT NULL DEFAULT 'active',
  `created_by` int(10) unsigned NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `rule_code` (`rule_code`),
  KEY `idx_disc_branch_status` (`branch_id`,`status`,`deleted_at`),
  KEY `idx_disc_dates` (`start_date`,`end_date`),
  KEY `idx_disc_coupon` (`coupon_code`),
  KEY `idx_disc_priority` (`priority`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `discount_rules`
--

LOCK TABLES `discount_rules` WRITE;
/*!40000 ALTER TABLE `discount_rules` DISABLE KEYS */;
INSERT INTO `discount_rules` VALUES (1,'TECH-WEEK-5','Tech Week 5% Off','5% storewide discount on orders above LKR 50,000','',10,0,1,1,'',5.00,NULL,50000.00,1.00,0.00,NULL,NULL,NULL,NULL,NULL,0,'2026-12-01','2026-12-31',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'active',1,'2026-12-10 22:07:45','2026-12-10 22:07:45',NULL),(2,'PERI-1000','Accessory Bundle LKR 1,000 Off','LKR 1,000 instant discount on peripheral orders over LKR 15,000','',20,0,1,1,'',1000.00,NULL,15000.00,1.00,0.00,NULL,NULL,NULL,NULL,NULL,0,'2026-12-01','2026-12-31',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'active',1,'2026-12-10 22:07:45','2026-12-10 22:07:45',NULL);
/*!40000 ALTER TABLE `discount_rules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employee_advances`
--

DROP TABLE IF EXISTS `employee_advances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employee_advances` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `advance_no` varchar(50) NOT NULL,
  `employee_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `recovered_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `remaining_amount` decimal(12,2) NOT NULL,
  `disbursement_date` date NOT NULL,
  `payment_method` varchar(50) NOT NULL DEFAULT 'Cash in Hand',
  `bank_account_id` int(10) unsigned DEFAULT NULL,
  `source_account_id` int(10) unsigned DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `recovery_period_id` int(10) unsigned DEFAULT NULL,
  `status` enum('active','fully_recovered','cancelled') NOT NULL DEFAULT 'active',
  `notes` text DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `cancelled_by` int(10) unsigned DEFAULT NULL,
  `cancel_reason` text DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `advance_no` (`advance_no`),
  KEY `idx_adv_emp` (`employee_id`),
  KEY `idx_adv_branch` (`branch_id`),
  KEY `idx_adv_status` (`status`),
  KEY `idx_emp_adv_branch_status` (`branch_id`,`status`),
  KEY `idx_emp_adv_emp_status` (`employee_id`,`status`),
  KEY `idx_emp_adv_br_stat_date` (`branch_id`,`status`,`disbursement_date`),
  CONSTRAINT `fk_adv_emp` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employee_advances`
--

LOCK TABLES `employee_advances` WRITE;
/*!40000 ALTER TABLE `employee_advances` DISABLE KEYS */;
INSERT INTO `employee_advances` VALUES (1,'ADV-2026-0001',2,1,15000.00,0.00,15000.00,'2026-12-06','cash',NULL,1,NULL,NULL,'active','December mid-month advance',NULL,NULL,NULL,1,'2026-12-10 22:30:59','2026-12-10 22:30:59');
/*!40000 ALTER TABLE `employee_advances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employee_attendance_exceptions`
--

DROP TABLE IF EXISTS `employee_attendance_exceptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employee_attendance_exceptions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `attendance_date` date NOT NULL,
  `exception_type` enum('absent','half_day','approved_leave','unapproved_leave') NOT NULL DEFAULT 'absent',
  `reason` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `is_excused` tinyint(1) NOT NULL DEFAULT 0,
  `deduction_type` enum('percentage','amount') NOT NULL DEFAULT 'percentage',
  `deduction_value` decimal(12,2) NOT NULL DEFAULT 0.00,
  `deduction_multiplier` decimal(5,2) NOT NULL DEFAULT 1.00,
  `recorded_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_emp_date` (`employee_id`,`attendance_date`),
  KEY `idx_branch_date` (`branch_id`,`attendance_date`),
  KEY `idx_date_type` (`attendance_date`,`exception_type`),
  CONSTRAINT `fk_att_emp` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employee_attendance_exceptions`
--

LOCK TABLES `employee_attendance_exceptions` WRITE;
/*!40000 ALTER TABLE `employee_attendance_exceptions` DISABLE KEYS */;
/*!40000 ALTER TABLE `employee_attendance_exceptions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employee_chat`
--

DROP TABLE IF EXISTS `employee_chat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employee_chat` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `branch_id` int(11) unsigned NOT NULL,
  `sender_id` int(11) unsigned NOT NULL,
  `message` text NOT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_chat_branch_sent` (`branch_id`,`sent_at`),
  KEY `idx_chat_sender` (`sender_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employee_chat`
--

LOCK TABLES `employee_chat` WRITE;
/*!40000 ALTER TABLE `employee_chat` DISABLE KEYS */;
/*!40000 ALTER TABLE `employee_chat` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employees`
--

DROP TABLE IF EXISTS `employees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employees` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `employee_code` varchar(30) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `whatsapp` varchar(30) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `nic` varchar(30) DEFAULT NULL,
  `job_role` varchar(50) NOT NULL DEFAULT 'Sales Rep',
  `is_sales_rep` tinyint(1) NOT NULL DEFAULT 1,
  `branch_id` int(10) unsigned NOT NULL,
  `joining_date` date DEFAULT NULL,
  `basic_salary` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `bank_name` varchar(100) DEFAULT NULL,
  `bank_account_name` varchar(150) DEFAULT NULL,
  `bank_account_no` varchar(50) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `employee_code` (`employee_code`),
  KEY `idx_emp_branch` (`branch_id`),
  KEY `idx_emp_status` (`status`),
  KEY `idx_emp_sales_rep` (`is_sales_rep`),
  KEY `idx_emp_deleted` (`deleted_at`),
  KEY `idx_emp_del_branch_id` (`deleted_at`,`branch_id`,`id`),
  KEY `idx_emp_del_stat_id` (`deleted_at`,`status`,`id`),
  KEY `idx_emp_name` (`full_name`),
  KEY `idx_emp_phone` (`phone`),
  KEY `idx_emp_nic` (`nic`),
  CONSTRAINT `fk_emp_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employees`
--

LOCK TABLES `employees` WRITE;
/*!40000 ALTER TABLE `employees` DISABLE KEYS */;
INSERT INTO `employees` VALUES (1,'EMP-001','Ruwantha Jayasinghe','0772345678','0772345678','Kurunegala, Sri Lanka','199412301234','Branch Manager',1,1,'2024-03-01',95000.00,'active','Commercial Bank','Ruwantha Jayasinghe','8001234567',NULL,'2026-12-10 22:07:45','2026-12-10 22:07:45',NULL),(2,'EMP-002','Kavindu Fernando','0713456789','0713456789','Mawathagama, Kurunegala','199823405678','Senior PC Technician',1,1,'2024-07-15',75000.00,'active','Sampath Bank','Kavindu Fernando','100234567890',NULL,'2026-12-10 22:07:45','2026-12-10 22:07:45',NULL),(3,'EMP-003','Sanduni Rathnayake','0764567890','0764567890','Wariyapola, Kurunegala','200056701234','POS Cashier',1,1,'2025-01-10',55000.00,'active','BOC','Sanduni Rathnayake','0078901234',NULL,'2026-12-10 22:07:45','2026-12-10 22:07:45',NULL),(4,'EMP-004','Shehan Wijesinghe','0775678901','0775678901','Nugegoda, Colombo','199634509876','Colombo Sales Executive',1,2,'2025-05-01',68000.00,'active','HNB','Shehan Wijesinghe','003012345678',NULL,'2026-12-10 22:07:45','2026-12-10 22:07:45',NULL);
/*!40000 ALTER TABLE `employees` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `epf_etf_remittances`
--

DROP TABLE IF EXISTS `epf_etf_remittances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `epf_etf_remittances` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `remittance_no` varchar(50) NOT NULL,
  `payroll_period_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `remittance_type` enum('EPF','ETF','Combined') NOT NULL DEFAULT 'Combined',
  `total_employee_epf` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_employer_epf` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_employer_etf` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(12,2) NOT NULL,
  `payment_date` date NOT NULL,
  `bank_account_id` int(10) unsigned DEFAULT NULL,
  `etf_bank_account_id` int(10) unsigned DEFAULT NULL,
  `account_id` int(10) unsigned DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `etf_reference_no` varchar(100) DEFAULT NULL,
  `cheque_no` varchar(50) DEFAULT NULL,
  `etf_cheque_no` varchar(50) DEFAULT NULL,
  `cheque_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `remittance_no` (`remittance_no`),
  KEY `idx_rem_period` (`payroll_period_id`),
  KEY `idx_rem_type` (`remittance_type`),
  KEY `idx_rem_br_date` (`branch_id`,`payment_date`),
  CONSTRAINT `fk_rem_period` FOREIGN KEY (`payroll_period_id`) REFERENCES `payroll_periods` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `epf_etf_remittances`
--

LOCK TABLES `epf_etf_remittances` WRITE;
/*!40000 ALTER TABLE `epf_etf_remittances` DISABLE KEYS */;
/*!40000 ALTER TABLE `epf_etf_remittances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `error_logs`
--

DROP TABLE IF EXISTS `error_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `error_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `error_level` varchar(20) NOT NULL,
  `message` text NOT NULL,
  `file` varchar(255) DEFAULT NULL,
  `line` int(10) unsigned DEFAULT NULL,
  `trace` longtext DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_error_level` (`error_level`),
  KEY `idx_error_created` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=28704 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `error_logs`
--

LOCK TABLES `error_logs` WRITE;
/*!40000 ALTER TABLE `error_logs` DISABLE KEYS */;
INSERT INTO `error_logs` VALUES (28701,NULL,'ERROR','PHP Error: session_regenerate_id(): Session ID cannot be regenerated after headers have already been sent','C:\\xampp\\htdocs\\CURTISS\\CurtissPOS Demo\\POS\\core\\Auth.php',136,'{\n    \"severity\": 2,\n    \"file\": \"C:\\\\xampp\\\\htdocs\\\\CURTISS\\\\CurtissPOS Demo\\\\POS\\\\core\\\\Auth.php\",\n    \"line\": 136\n}','CLI','2026-12-10 21:55:49'),(28702,NULL,'ERROR','PHP Error: session_regenerate_id(): Session ID cannot be regenerated after headers have already been sent','C:\\xampp\\htdocs\\CURTISS\\CurtissPOS Demo\\POS\\core\\Auth.php',136,'{\n    \"severity\": 2,\n    \"file\": \"C:\\\\xampp\\\\htdocs\\\\CURTISS\\\\CurtissPOS Demo\\\\POS\\\\core\\\\Auth.php\",\n    \"line\": 136\n}','CLI','2026-12-10 22:07:53'),(28703,NULL,'ERROR','PHP Error: session_regenerate_id(): Session ID cannot be regenerated after headers have already been sent','C:\\xampp\\htdocs\\CURTISS\\CurtissPOS Demo\\POS\\core\\Auth.php',136,'{\n    \"severity\": 2,\n    \"file\": \"C:\\\\xampp\\\\htdocs\\\\CURTISS\\\\CurtissPOS Demo\\\\POS\\\\core\\\\Auth.php\",\n    \"line\": 136\n}','CLI','2026-12-10 22:31:11');
/*!40000 ALTER TABLE `error_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `expense_attachments`
--

DROP TABLE IF EXISTS `expense_attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `expense_attachments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `expense_id` bigint(20) unsigned NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_type` varchar(50) NOT NULL,
  `file_size` int(10) unsigned NOT NULL,
  `uploaded_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_expa_expense_id` (`expense_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `expense_attachments`
--

LOCK TABLES `expense_attachments` WRITE;
/*!40000 ALTER TABLE `expense_attachments` DISABLE KEYS */;
/*!40000 ALTER TABLE `expense_attachments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `expense_categories`
--

DROP TABLE IF EXISTS `expense_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `expense_categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `code` varchar(50) NOT NULL,
  `account_id` int(10) unsigned NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  KEY `idx_expcat_status` (`status`),
  KEY `idx_expcat_account` (`account_id`),
  KEY `idx_expcat_del_status` (`deleted_at`,`status`,`name`),
  CONSTRAINT `expense_categories_ibfk_1` FOREIGN KEY (`account_id`) REFERENCES `chart_of_accounts` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `expense_categories`
--

LOCK TABLES `expense_categories` WRITE;
/*!40000 ALTER TABLE `expense_categories` DISABLE KEYS */;
INSERT INTO `expense_categories` VALUES (1,'Utilities & Internet','EXP-UTIL',35,'Electricity, water, fiber internet','active',NULL,'2026-12-10 21:55:19',NULL),(2,'Rent & Premises','EXP-RENT',100,'Showroom & warehouse rent','active',NULL,'2026-12-10 21:55:19',NULL),(3,'Office Supplies','EXP-OFF',38,'Stationery, thermal rolls, toner','active',NULL,'2026-12-10 21:55:19',NULL),(4,'Transport & Delivery','EXP-TRN',33,'Courier and fuel expenses','active',NULL,'2026-12-10 21:55:19',NULL);
/*!40000 ALTER TABLE `expense_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `expense_payments`
--

DROP TABLE IF EXISTS `expense_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `expense_payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `payment_no` varchar(50) NOT NULL,
  `expense_id` bigint(20) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `payment_date` date NOT NULL,
  `payment_method` varchar(50) NOT NULL DEFAULT 'cash_in_hand',
  `payment_account_id` int(10) unsigned NOT NULL,
  `bank_account_id` int(10) unsigned DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `business_day_id` bigint(20) unsigned DEFAULT NULL,
  `journal_entry_id` bigint(20) unsigned DEFAULT NULL,
  `status` enum('posted','reversed') NOT NULL DEFAULT 'posted',
  `reversed_at` datetime DEFAULT NULL,
  `reversed_by` int(10) unsigned DEFAULT NULL,
  `reversal_reason` text DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `payment_no` (`payment_no`),
  KEY `idx_expp_exp_id` (`expense_id`),
  KEY `idx_expp_branch_date` (`branch_id`,`payment_date`),
  KEY `idx_expp_method` (`payment_method`),
  KEY `idx_expp_bday` (`business_day_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `expense_payments`
--

LOCK TABLES `expense_payments` WRITE;
/*!40000 ALTER TABLE `expense_payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `expense_payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `expenses`
--

DROP TABLE IF EXISTS `expenses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `expenses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `expense_no` varchar(50) NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `expense_date` date NOT NULL,
  `category_id` int(10) unsigned NOT NULL,
  `account_id` int(10) unsigned NOT NULL,
  `payment_method` varchar(50) NOT NULL DEFAULT 'cash_drawer',
  `payment_account_id` int(10) unsigned DEFAULT NULL,
  `bank_account_id` int(10) unsigned DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `paid_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payee` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `vendor_supplier` varchar(150) DEFAULT NULL,
  `invoice_ref` varchar(100) DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('draft','posted','partially_paid','paid','reversed') NOT NULL DEFAULT 'posted',
  `business_day_id` bigint(20) unsigned DEFAULT NULL,
  `journal_entry_id` bigint(20) unsigned DEFAULT NULL,
  `reversal_journal_entry_id` bigint(20) unsigned DEFAULT NULL,
  `reversed_at` datetime DEFAULT NULL,
  `reversed_by` int(10) unsigned DEFAULT NULL,
  `reversal_reason` text DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `expense_no` (`expense_no`),
  KEY `idx_exp_branch_date` (`branch_id`,`expense_date`),
  KEY `idx_exp_status_date` (`status`,`expense_date`),
  KEY `idx_exp_category` (`category_id`),
  KEY `idx_exp_account` (`account_id`),
  KEY `idx_exp_pay_acc` (`payment_account_id`),
  KEY `idx_exp_method` (`payment_method`),
  KEY `idx_exp_bday` (`business_day_id`),
  KEY `idx_exp_del` (`deleted_at`)
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `expenses`
--

LOCK TABLES `expenses` WRITE;
/*!40000 ALTER TABLE `expenses` DISABLE KEYS */;
INSERT INTO `expenses` VALUES (1,'EXP-2026-0001',1,'2026-12-04',1,35,'cash',1,NULL,18500.00,18500.00,'CEB & SLT Mobitel','Monthly showroom electricity & fiber internet',NULL,NULL,NULL,NULL,'posted',NULL,9557,NULL,NULL,NULL,NULL,1,'2026-12-10 21:55:19',NULL,NULL),(2,'EXP-2026-0002',1,'2026-12-06',3,38,'petty_cash',2,NULL,4800.00,4800.00,'Kurunegala Stationers','80mm thermal POS rolls and printer toner',NULL,NULL,NULL,NULL,'posted',NULL,9558,NULL,NULL,NULL,NULL,1,'2026-12-10 21:55:19',NULL,NULL),(30,'EXP-2026-0003',1,'2026-11-15',2,100,'bank_transfer',152,1,85000.00,85000.00,'Kurunegala Arcade Holdings','November showroom monthly rent',NULL,NULL,NULL,NULL,'posted',NULL,9585,NULL,NULL,NULL,NULL,1,'2026-12-10 22:30:59',NULL,NULL),(31,'EXP-2026-0004',1,'2026-11-22',4,33,'cash',1,NULL,6500.00,6500.00,'PromptXpress & Fuel','Customer delivery & Colombo stock pickup',NULL,NULL,NULL,NULL,'posted',NULL,9586,NULL,NULL,NULL,NULL,1,'2026-12-10 22:30:59',NULL,NULL),(32,'EXP-2026-0005',1,'2026-11-28',3,38,'petty_cash',2,NULL,3900.00,3900.00,'Sarasavi Bookshop','Invoice paper, barcode labels & ribbons',NULL,NULL,NULL,NULL,'posted',NULL,9587,NULL,NULL,NULL,NULL,1,'2026-12-10 22:30:59',NULL,NULL),(33,'EXP-2026-0006',2,'2026-12-01',2,100,'bank_transfer',152,1,65000.00,65000.00,'Colombo Tech Plaza','Colombo branch monthly rent',NULL,NULL,NULL,NULL,'posted',NULL,9588,NULL,NULL,NULL,NULL,1,'2026-12-10 22:30:59',NULL,NULL),(34,'EXP-2026-0007',1,'2026-12-05',1,35,'bank_transfer',153,2,12400.00,12400.00,'Dialog Enterprise','Showroom 100Mbps Fiber & CCTV cloud',NULL,NULL,NULL,NULL,'posted',NULL,9589,NULL,NULL,NULL,NULL,1,'2026-12-10 22:30:59',NULL,NULL),(35,'EXP-2026-0008',1,'2026-12-09',4,33,'cash',1,NULL,4500.00,4500.00,'Lanka IOC Kurunegala','Delivery van fuel top-up',NULL,NULL,NULL,NULL,'posted',NULL,9590,NULL,NULL,NULL,NULL,1,'2026-12-10 22:30:59',NULL,NULL);
/*!40000 ALTER TABLE `expenses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `gift_vouchers`
--

DROP TABLE IF EXISTS `gift_vouchers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `gift_vouchers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `voucher_code` varchar(100) NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payment_method` varchar(50) NOT NULL DEFAULT 'Cash Drawer',
  `bank_account_id` int(10) unsigned DEFAULT NULL,
  `issue_date` date NOT NULL,
  `expiry_date` date NOT NULL,
  `status` enum('active','redeemed','expired','cancelled') NOT NULL DEFAULT 'active',
  `created_by` int(10) unsigned NOT NULL,
  `sale_id` bigint(20) unsigned DEFAULT NULL,
  `redeemed_sale_id` bigint(20) unsigned DEFAULT NULL,
  `redeemed_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `voucher_code` (`voucher_code`),
  KEY `fk_gv_created_by` (`created_by`),
  KEY `fk_gv_redeemed_sale` (`redeemed_sale_id`),
  KEY `idx_gv_code` (`voucher_code`),
  KEY `idx_gv_status` (`status`),
  KEY `idx_gv_expiry` (`expiry_date`),
  KEY `idx_gv_del_status_id` (`deleted_at`,`status`,`id`),
  KEY `idx_gv_code_del` (`voucher_code`,`deleted_at`),
  KEY `idx_gv_sale_id` (`sale_id`),
  CONSTRAINT `fk_gv_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_gv_redeemed_sale` FOREIGN KEY (`redeemed_sale_id`) REFERENCES `sales` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `gift_vouchers`
--

LOCK TABLES `gift_vouchers` WRITE;
/*!40000 ALTER TABLE `gift_vouchers` DISABLE KEYS */;
INSERT INTO `gift_vouchers` VALUES (1,'CURTISS-GV-10000',10000.00,'cash',NULL,'2026-12-05','2027-12-05','active',1,NULL,NULL,NULL,'Corporate gift voucher',NULL,'2026-12-10 22:07:45','2026-12-10 22:07:45'),(2,'CURTISS-GV-5000',5000.00,'bank_transfer',NULL,'2026-12-07','2027-12-07','active',1,NULL,NULL,NULL,'Holiday promo voucher',NULL,'2026-12-10 22:07:45','2026-12-10 22:07:45');
/*!40000 ALTER TABLE `gift_vouchers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `grn_items`
--

DROP TABLE IF EXISTS `grn_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `grn_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `grn_id` int(10) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `quantity` decimal(12,2) NOT NULL DEFAULT 0.00,
  `unit_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `selling_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `expiry_date` date DEFAULT NULL,
  `batch_number` varchar(100) DEFAULT NULL,
  `line_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `lot_id` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_gi_product` (`product_id`),
  KEY `fk_gi_lot` (`lot_id`),
  KEY `idx_gi_grn` (`grn_id`),
  KEY `idx_grn_items_expiry` (`expiry_date`),
  KEY `idx_grn_items_batch` (`batch_number`),
  CONSTRAINT `fk_gi_grn` FOREIGN KEY (`grn_id`) REFERENCES `grns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_gi_lot` FOREIGN KEY (`lot_id`) REFERENCES `product_lots` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_gi_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=518 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `grn_items`
--

LOCK TABLES `grn_items` WRITE;
/*!40000 ALTER TABLE `grn_items` DISABLE KEYS */;
INSERT INTO `grn_items` VALUES (516,1,1,2.00,185000.00,215000.00,NULL,NULL,370000.00,NULL),(517,2,16,10.00,14500.00,18500.00,NULL,NULL,145000.00,NULL);
/*!40000 ALTER TABLE `grn_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `grns`
--

DROP TABLE IF EXISTS `grns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `grns` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `grn_number` varchar(50) NOT NULL,
  `po_id` int(10) unsigned DEFAULT NULL,
  `supplier_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `supplier_invoice_no` varchar(100) NOT NULL,
  `supplier_invoice_date` date DEFAULT NULL,
  `received_date` date NOT NULL,
  `payment_due_date` date DEFAULT NULL,
  `actual_grn_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `paid_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payment_status` enum('unpaid','partially_paid','paid') NOT NULL DEFAULT 'unpaid',
  `supplier_invoice_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `difference_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `difference_reason` varchar(100) NOT NULL DEFAULT 'None',
  `notes` text DEFAULT NULL,
  `status` enum('Draft','Approved','Cancelled') NOT NULL DEFAULT 'Draft',
  `created_by` int(10) unsigned NOT NULL,
  `approved_by` int(10) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `grn_number` (`grn_number`),
  KEY `fk_grn_po` (`po_id`),
  KEY `fk_grn_created_by` (`created_by`),
  KEY `fk_grn_approved_by` (`approved_by`),
  KEY `idx_grn_supplier` (`supplier_id`),
  KEY `idx_grn_branch` (`branch_id`),
  KEY `idx_grn_invoice` (`supplier_invoice_no`),
  KEY `idx_grn_status` (`status`),
  KEY `idx_grns_payment_due_date` (`payment_due_date`),
  KEY `idx_grn_br_id` (`branch_id`,`id`),
  KEY `idx_grn_br_status` (`branch_id`,`status`),
  KEY `idx_grn_br_supp` (`branch_id`,`supplier_id`),
  KEY `idx_grn_br_stat_recdate` (`branch_id`,`status`,`received_date`),
  KEY `idx_grn_recdate` (`received_date`),
  CONSTRAINT `fk_grn_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_grn_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `fk_grn_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_grn_po` FOREIGN KEY (`po_id`) REFERENCES `purchase_orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_grn_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=495 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `grns`
--

LOCK TABLES `grns` WRITE;
/*!40000 ALTER TABLE `grns` DISABLE KEYS */;
INSERT INTO `grns` VALUES (1,'GRN-2026-0001',NULL,1,1,'TZ-INV-8821','2026-12-03','2026-12-03',NULL,370000.00,370000.00,'paid',370000.00,0.00,'None',NULL,'Approved',1,1,'2026-12-03 10:30:00','2026-12-10 21:55:19','2026-12-10 21:55:19'),(2,'GRN-2026-0002',NULL,3,1,'APX-INV-410','2026-12-05','2026-12-05',NULL,145000.00,75000.00,'',145000.00,0.00,'None',NULL,'Approved',1,1,'2026-12-05 14:15:00','2026-12-10 21:55:19','2026-12-10 22:07:45');
/*!40000 ALTER TABLE `grns` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `journal_entries`
--

DROP TABLE IF EXISTS `journal_entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `journal_entries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `entry_number` varchar(50) NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `entry_date` date NOT NULL,
  `source_type` varchar(50) NOT NULL DEFAULT 'manual',
  `source_id` bigint(20) unsigned DEFAULT NULL,
  `description` text NOT NULL,
  `total_debit` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_credit` decimal(12,2) NOT NULL DEFAULT 0.00,
  `posting_status` enum('draft','posted','reversed') NOT NULL DEFAULT 'posted',
  `reversed_journal_id` bigint(20) unsigned DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `entry_number` (`entry_number`),
  KEY `created_by` (`created_by`),
  KEY `idx_je_number` (`entry_number`),
  KEY `idx_je_branch` (`branch_id`),
  KEY `idx_je_source` (`source_type`,`source_id`),
  KEY `idx_je_date` (`entry_date`),
  KEY `idx_je_status_date` (`posting_status`,`entry_date`),
  KEY `idx_je_branch_status_date` (`branch_id`,`posting_status`,`entry_date`),
  KEY `idx_je_branch_source` (`branch_id`,`source_type`),
  KEY `idx_je_date_id` (`entry_date`,`id`),
  KEY `idx_je_stat_date_id` (`posting_status`,`entry_date`,`id`),
  CONSTRAINT `journal_entries_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `journal_entries_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9597 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `journal_entries`
--

LOCK TABLES `journal_entries` WRITE;
/*!40000 ALTER TABLE `journal_entries` DISABLE KEYS */;
INSERT INTO `journal_entries` VALUES (9550,'JE-2026-0001',1,'2026-12-01','opening_balance',1,'CurtissPOS Demo Opening Balances',16831900.00,16831900.00,'posted',NULL,1,'2026-12-10 21:55:19'),(9551,'JE-2026-0002',1,'2026-12-03','grn',1,'GRN-2026-0001 TechZone Distributors (Paid)',370000.00,370000.00,'posted',NULL,1,'2026-12-10 21:55:19'),(9552,'JE-2026-0003',1,'2026-12-05','grn',2,'GRN-2026-0002 Apex Peripherals LK (Credit)',145000.00,145000.00,'posted',NULL,1,'2026-12-10 21:55:19'),(9553,'JE-2026-0004',1,'2026-12-06','sale',1,'POS Sale INV-2026-0001',400000.00,400000.00,'posted',NULL,1,'2026-12-10 21:55:19'),(9554,'JE-2026-0005',1,'2026-12-07','sale',2,'POS Sale INV-2026-0002',70500.00,70500.00,'posted',NULL,1,'2026-12-10 21:55:19'),(9555,'JE-2026-0006',1,'2026-12-08','sale',3,'POS Sale INV-2026-0003',117800.00,117800.00,'posted',NULL,1,'2026-12-10 21:55:19'),(9556,'JE-2026-0007',1,'2026-12-09','sale',4,'POS Sale INV-2026-0004',224500.00,224500.00,'posted',NULL,1,'2026-12-10 21:55:19'),(9557,'JE-2026-0008',1,'2026-12-04','expense',1,'EXP-2026-0001 CEB Electricity & SLT Fiber',18500.00,18500.00,'posted',NULL,1,'2026-12-10 21:55:19'),(9558,'JE-2026-0009',1,'2026-12-06','expense',2,'EXP-2026-0002 Thermal Paper Rolls & Toner',4800.00,4800.00,'posted',NULL,1,'2026-12-10 21:55:19'),(9559,'JE-2026-0010',1,'2026-12-07','stock_adjustment',1,'ADJ-2026-0001 Physical count adjustment - Logitech K380',10500.00,10500.00,'posted',NULL,1,'2026-12-10 22:07:45'),(9560,'JE-2026-0011',1,'2026-12-08','stock_issue',1,'ISS-2026-0001 Showroom Demo PC Build',16500.00,16500.00,'posted',NULL,1,'2026-12-10 22:07:45'),(9561,'JE-2026-0012',1,'2026-12-08','sales_return',1,'RET-2026-0001 Return from INV-2026-0002',33000.00,33000.00,'posted',NULL,1,'2026-12-10 22:07:45'),(9562,'JE-2026-0013',1,'2026-12-09','supplier_payment',1,'SPAY-2026-0001 Partial payment to Apex Peripherals LK',75000.00,75000.00,'posted',NULL,1,'2026-12-10 22:07:45'),(9563,'JE-2026-0014',1,'2026-12-09','petty_cash',1,'PCV-2026-0001 Courier dispatch & packing tape',2200.00,2200.00,'posted',NULL,1,'2026-12-10 22:07:45'),(9564,'JE-2026-0015',1,'2026-11-12','sale',5,'POS Sale INV-2026-0005',112500.00,112500.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9565,'JE-2026-0016',1,'2026-11-14','sale',6,'POS Sale INV-2026-0006',62600.00,62600.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9566,'JE-2026-0017',1,'2026-11-16','sale',7,'POS Sale INV-2026-0007',504000.00,504000.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9567,'JE-2026-0018',2,'2026-11-18','sale',8,'POS Sale INV-2026-0008',62600.00,62600.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9568,'JE-2026-0019',1,'2026-11-20','sale',9,'POS Sale INV-2026-0009',75000.00,75000.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9569,'JE-2026-0020',1,'2026-11-22','sale',10,'POS Sale INV-2026-0010',554500.00,554500.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9570,'JE-2026-0021',1,'2026-11-24','sale',11,'POS Sale INV-2026-0011',64000.00,64000.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9571,'JE-2026-0022',2,'2026-11-26','sale',12,'POS Sale INV-2026-0012',564000.00,564000.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9572,'JE-2026-0023',1,'2026-11-28','sale',13,'POS Sale INV-2026-0013',83000.00,83000.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9573,'JE-2026-0024',1,'2026-11-30','sale',14,'POS Sale INV-2026-0014',138500.00,138500.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9574,'JE-2026-0025',1,'2026-12-01','sale',15,'POS Sale INV-2026-0015',34300.00,34300.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9575,'JE-2026-0026',1,'2026-12-02','sale',16,'POS Sale INV-2026-0016',291500.00,291500.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9576,'JE-2026-0027',2,'2026-12-03','sale',17,'POS Sale INV-2026-0017',64600.00,64600.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9577,'JE-2026-0028',1,'2026-12-04','sale',18,'POS Sale INV-2026-0018',198000.00,198000.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9578,'JE-2026-0029',1,'2026-12-05','sale',19,'POS Sale INV-2026-0019',87500.00,87500.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9579,'JE-2026-0030',1,'2026-12-06','sale',20,'POS Sale INV-2026-0020',665000.00,665000.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9580,'JE-2026-0031',1,'2026-12-07','sale',21,'POS Sale INV-2026-0021',400000.00,400000.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9581,'JE-2026-0032',2,'2026-12-08','sale',22,'POS Sale INV-2026-0022',77000.00,77000.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9582,'JE-2026-0033',1,'2026-12-09','sale',23,'POS Sale INV-2026-0023',154500.00,154500.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9583,'JE-2026-0034',1,'2026-12-10','sale',24,'POS Sale INV-2026-0024',197300.00,197300.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9584,'JE-2026-0035',1,'2026-12-02','card_settlement',1,'CSET-2026-0001 Commercial Bank Card Batch Settlement',396300.00,396300.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9585,'JE-2026-0036',1,'2026-11-15','expense',3,'EXP-2026-0003 November showroom monthly rent',85000.00,85000.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9586,'JE-2026-0037',1,'2026-11-22','expense',4,'EXP-2026-0004 Customer delivery & Colombo stock pickup',6500.00,6500.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9587,'JE-2026-0038',1,'2026-11-28','expense',5,'EXP-2026-0005 Invoice paper, barcode labels & ribbons',3900.00,3900.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9588,'JE-2026-0039',2,'2026-12-01','expense',6,'EXP-2026-0006 Colombo branch monthly rent',65000.00,65000.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9589,'JE-2026-0040',1,'2026-12-05','expense',7,'EXP-2026-0007 Showroom 100Mbps Fiber & CCTV cloud',12400.00,12400.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9590,'JE-2026-0041',1,'2026-12-09','expense',8,'EXP-2026-0008 Delivery van fuel top-up',4500.00,4500.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9591,'JE-2026-0042',1,'2026-12-05','bank_deposit',1,'DEP-2026-0001 Cash deposit to Commercial Bank',100000.00,100000.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9592,'JE-2026-0043',1,'2026-12-07','bank_transfer',1,'BTR-2026-0001 Internal transfer Commercial -> Sampath',50000.00,50000.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9593,'JE-2026-0044',1,'2026-11-30','payroll',1,'November 2026 Staff Salaries & EPF/ETF',285750.00,285750.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9594,'JE-2026-0045',1,'2026-12-06','employee_advance',1,'ADV-2026-0001 Salary Advance - Kavindu Fernando',15000.00,15000.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9595,'JE-2026-0046',1,'2026-12-07','damaged_stock',1,'Damaged Stock - HP H120 Headset (1 unit)',4200.00,4200.00,'posted',NULL,1,'2026-12-10 22:30:59'),(9596,'JE-2026-0047',1,'2026-12-08','supplier_return',1,'SRET-2026-0001 Return 1x Logitech G502 to Apex Peripherals',14500.00,14500.00,'posted',NULL,1,'2026-12-10 22:30:59');
/*!40000 ALTER TABLE `journal_entries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `journal_lines`
--

DROP TABLE IF EXISTS `journal_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `journal_lines` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `journal_entry_id` bigint(20) unsigned NOT NULL,
  `account_id` int(10) unsigned NOT NULL,
  `debit` decimal(12,2) NOT NULL DEFAULT 0.00,
  `credit` decimal(12,2) NOT NULL DEFAULT 0.00,
  `memo` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_jl_entry` (`journal_entry_id`),
  KEY `idx_jl_account` (`account_id`),
  KEY `idx_jl_acc_je` (`account_id`,`journal_entry_id`),
  KEY `idx_jl_je_acc` (`journal_entry_id`,`account_id`),
  KEY `idx_jl_acc_debit_credit` (`account_id`,`debit`,`credit`),
  CONSTRAINT `journal_lines_ibfk_1` FOREIGN KEY (`journal_entry_id`) REFERENCES `journal_entries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `journal_lines_ibfk_2` FOREIGN KEY (`account_id`) REFERENCES `chart_of_accounts` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=25643 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `journal_lines`
--

LOCK TABLES `journal_lines` WRITE;
/*!40000 ALTER TABLE `journal_lines` DISABLE KEYS */;
INSERT INTO `journal_lines` VALUES (25489,9550,1,150000.00,0.00,'Opening Cash in Hand'),(25490,9550,49,35000.00,0.00,'Opening Cash Drawer'),(25491,9550,2,25000.00,0.00,'Opening Petty Cash'),(25492,9550,152,500000.00,0.00,'Opening Commercial Bank'),(25493,9550,153,250000.00,0.00,'Opening Sampath Bank'),(25494,9550,6,15871900.00,0.00,'Opening Computer Shop Inventory'),(25495,9550,10,0.00,16831900.00,'Opening Balance Equity'),(25496,9551,6,370000.00,0.00,'Inventory Received - ASUS VivoBook 15'),(25497,9551,152,0.00,370000.00,'Paid via Commercial Bank'),(25498,9552,6,145000.00,0.00,'Inventory Received - Logitech G502'),(25499,9552,9,0.00,145000.00,'Accounts Payable - Apex Peripherals'),(25500,9553,152,215000.00,0.00,'Payment (bank_transfer) for INV-2026-0001'),(25501,9553,11,0.00,215000.00,'Sales Revenue INV-2026-0001'),(25502,9553,13,185000.00,0.00,'COGS INV-2026-0001'),(25503,9553,6,0.00,185000.00,'Inventory Reduction INV-2026-0001'),(25504,9554,49,39500.00,0.00,'Payment (cash) for INV-2026-0002'),(25505,9554,11,0.00,39500.00,'Sales Revenue INV-2026-0002'),(25506,9554,13,31000.00,0.00,'COGS INV-2026-0002'),(25507,9554,6,0.00,31000.00,'Inventory Reduction INV-2026-0002'),(25508,9555,5,65000.00,0.00,'Payment (credit) for INV-2026-0003'),(25509,9555,11,0.00,65000.00,'Sales Revenue INV-2026-0003'),(25510,9555,13,52800.00,0.00,'COGS INV-2026-0003'),(25511,9555,6,0.00,52800.00,'Inventory Reduction INV-2026-0003'),(25512,9556,49,119500.00,0.00,'Payment (cash) for INV-2026-0004'),(25513,9556,11,0.00,119500.00,'Sales Revenue INV-2026-0004'),(25514,9556,13,105000.00,0.00,'COGS INV-2026-0004'),(25515,9556,6,0.00,105000.00,'Inventory Reduction INV-2026-0004'),(25516,9557,35,18500.00,0.00,'Utilities & Internet'),(25517,9557,1,0.00,18500.00,'Paid from Cash in Hand'),(25518,9558,38,4800.00,0.00,'Office Supplies'),(25519,9558,2,0.00,4800.00,'Paid from Petty Cash'),(25520,9559,14,10500.00,0.00,'Inventory Adjustment - 1 unit'),(25521,9559,6,0.00,10500.00,'Inventory Asset reduction'),(25522,9560,38,16500.00,0.00,'Internal showroom demo build'),(25523,9560,6,0.00,16500.00,'Inventory issued for internal use'),(25524,9561,12,18500.00,0.00,'Sales Return - Logitech G502'),(25525,9561,49,0.00,18500.00,'Cash refund from Cash Drawer'),(25526,9561,6,14500.00,0.00,'Inventory restocked'),(25527,9561,13,0.00,14500.00,'COGS reversal'),(25528,9562,9,75000.00,0.00,'AP Settlement - GRN-2026-0002'),(25529,9562,152,0.00,75000.00,'Paid via Commercial Bank'),(25530,9563,33,2200.00,0.00,'Courier & packing materials'),(25531,9563,2,0.00,2200.00,'Paid from Petty Cash'),(25532,9564,4,62000.00,0.00,'Payment (card) for INV-2026-0005'),(25533,9564,11,0.00,62000.00,'Sales Revenue INV-2026-0005'),(25534,9564,13,50500.00,0.00,'COGS INV-2026-0005'),(25535,9564,6,0.00,50500.00,'Inventory Reduction INV-2026-0005'),(25536,9565,49,35400.00,0.00,'Payment (cash) for INV-2026-0006'),(25537,9565,11,0.00,35400.00,'Sales Revenue INV-2026-0006'),(25538,9565,13,27200.00,0.00,'COGS INV-2026-0006'),(25539,9565,6,0.00,27200.00,'Inventory Reduction INV-2026-0006'),(25540,9566,152,269000.00,0.00,'Payment (bank_transfer) for INV-2026-0007'),(25541,9566,11,0.00,269000.00,'Sales Revenue INV-2026-0007'),(25542,9566,13,235000.00,0.00,'COGS INV-2026-0007'),(25543,9566,6,0.00,235000.00,'Inventory Reduction INV-2026-0007'),(25544,9567,4,35300.00,0.00,'Payment (card) for INV-2026-0008'),(25545,9567,11,0.00,35300.00,'Sales Revenue INV-2026-0008'),(25546,9567,13,27300.00,0.00,'COGS INV-2026-0008'),(25547,9567,6,0.00,27300.00,'Inventory Reduction INV-2026-0008'),(25548,9568,49,42000.00,0.00,'Payment (cash) for INV-2026-0009'),(25549,9568,11,0.00,42000.00,'Sales Revenue INV-2026-0009'),(25550,9568,13,33000.00,0.00,'COGS INV-2026-0009'),(25551,9568,6,0.00,33000.00,'Inventory Reduction INV-2026-0009'),(25552,9569,152,298500.00,0.00,'Payment (bank_transfer) for INV-2026-0010'),(25553,9569,11,0.00,298500.00,'Sales Revenue INV-2026-0010'),(25554,9569,13,256000.00,0.00,'COGS INV-2026-0010'),(25555,9569,6,0.00,256000.00,'Inventory Reduction INV-2026-0010'),(25556,9570,49,36100.00,0.00,'Payment (cash) for INV-2026-0011'),(25557,9570,11,0.00,36100.00,'Sales Revenue INV-2026-0011'),(25558,9570,13,27900.00,0.00,'COGS INV-2026-0011'),(25559,9570,6,0.00,27900.00,'Inventory Reduction INV-2026-0011'),(25560,9571,4,299000.00,0.00,'Payment (card) for INV-2026-0012'),(25561,9571,11,0.00,299000.00,'Sales Revenue INV-2026-0012'),(25562,9571,13,265000.00,0.00,'COGS INV-2026-0012'),(25563,9571,6,0.00,265000.00,'Inventory Reduction INV-2026-0012'),(25564,9572,49,46000.00,0.00,'Payment (cash) for INV-2026-0013'),(25565,9572,11,0.00,46000.00,'Sales Revenue INV-2026-0013'),(25566,9572,13,37000.00,0.00,'COGS INV-2026-0013'),(25567,9572,6,0.00,37000.00,'Inventory Reduction INV-2026-0013'),(25568,9573,4,74500.00,0.00,'Payment (card) for INV-2026-0014'),(25569,9573,11,0.00,74500.00,'Sales Revenue INV-2026-0014'),(25570,9573,13,64000.00,0.00,'COGS INV-2026-0014'),(25571,9573,6,0.00,64000.00,'Inventory Reduction INV-2026-0014'),(25572,9574,49,19600.00,0.00,'Payment (cash) for INV-2026-0015'),(25573,9574,11,0.00,19600.00,'Sales Revenue INV-2026-0015'),(25574,9574,13,14700.00,0.00,'COGS INV-2026-0015'),(25575,9574,6,0.00,14700.00,'Inventory Reduction INV-2026-0015'),(25576,9575,152,155500.00,0.00,'Payment (bank_transfer) for INV-2026-0016'),(25577,9575,11,0.00,155500.00,'Sales Revenue INV-2026-0016'),(25578,9575,13,136000.00,0.00,'COGS INV-2026-0016'),(25579,9575,6,0.00,136000.00,'Inventory Reduction INV-2026-0016'),(25580,9576,49,36300.00,0.00,'Payment (cash) for INV-2026-0017'),(25581,9576,11,0.00,36300.00,'Sales Revenue INV-2026-0017'),(25582,9576,13,28300.00,0.00,'COGS INV-2026-0017'),(25583,9576,6,0.00,28300.00,'Inventory Reduction INV-2026-0017'),(25584,9577,4,106000.00,0.00,'Payment (card) for INV-2026-0018'),(25585,9577,11,0.00,106000.00,'Sales Revenue INV-2026-0018'),(25586,9577,13,92000.00,0.00,'COGS INV-2026-0018'),(25587,9577,6,0.00,92000.00,'Inventory Reduction INV-2026-0018'),(25588,9578,49,48500.00,0.00,'Payment (cash) for INV-2026-0019'),(25589,9578,11,0.00,48500.00,'Sales Revenue INV-2026-0019'),(25590,9578,13,39000.00,0.00,'COGS INV-2026-0019'),(25591,9578,6,0.00,39000.00,'Inventory Reduction INV-2026-0019'),(25592,9579,152,355000.00,0.00,'Payment (bank_transfer) for INV-2026-0020'),(25593,9579,11,0.00,355000.00,'Sales Revenue INV-2026-0020'),(25594,9579,13,310000.00,0.00,'COGS INV-2026-0020'),(25595,9579,6,0.00,310000.00,'Inventory Reduction INV-2026-0020'),(25596,9580,4,215000.00,0.00,'Payment (card) for INV-2026-0021'),(25597,9580,11,0.00,215000.00,'Sales Revenue INV-2026-0021'),(25598,9580,13,185000.00,0.00,'COGS INV-2026-0021'),(25599,9580,6,0.00,185000.00,'Inventory Reduction INV-2026-0021'),(25600,9581,49,43000.00,0.00,'Payment (cash) for INV-2026-0022'),(25601,9581,11,0.00,43000.00,'Sales Revenue INV-2026-0022'),(25602,9581,13,34000.00,0.00,'COGS INV-2026-0022'),(25603,9581,6,0.00,34000.00,'Inventory Reduction INV-2026-0022'),(25604,9582,49,82500.00,0.00,'Payment (cash) for INV-2026-0023'),(25605,9582,11,0.00,82500.00,'Sales Revenue INV-2026-0023'),(25606,9582,13,72000.00,0.00,'COGS INV-2026-0023'),(25607,9582,6,0.00,72000.00,'Inventory Reduction INV-2026-0023'),(25608,9583,4,108500.00,0.00,'Payment (card) for INV-2026-0024'),(25609,9583,11,0.00,108500.00,'Sales Revenue INV-2026-0024'),(25610,9583,13,88800.00,0.00,'COGS INV-2026-0024'),(25611,9583,6,0.00,88800.00,'Inventory Reduction INV-2026-0024'),(25612,9584,152,386392.50,0.00,'Net settled to Commercial Bank'),(25613,9584,32,9907.50,0.00,'Card Processing Fee (2.5%)'),(25614,9584,4,0.00,396300.00,'Clear Card Receivable'),(25615,9585,100,85000.00,0.00,'November showroom monthly rent'),(25616,9585,152,0.00,85000.00,'Paid via bank_transfer'),(25617,9586,33,6500.00,0.00,'Customer delivery & Colombo stock pickup'),(25618,9586,1,0.00,6500.00,'Paid via cash'),(25619,9587,38,3900.00,0.00,'Invoice paper, barcode labels & ribbons'),(25620,9587,2,0.00,3900.00,'Paid via petty_cash'),(25621,9588,100,65000.00,0.00,'Colombo branch monthly rent'),(25622,9588,152,0.00,65000.00,'Paid via bank_transfer'),(25623,9589,35,12400.00,0.00,'Showroom 100Mbps Fiber & CCTV cloud'),(25624,9589,153,0.00,12400.00,'Paid via bank_transfer'),(25625,9590,33,4500.00,0.00,'Delivery van fuel top-up'),(25626,9590,1,0.00,4500.00,'Paid via cash'),(25627,9591,152,100000.00,0.00,'Cash deposited to Commercial Bank'),(25628,9591,1,0.00,100000.00,'Cash in Hand deposited'),(25629,9592,153,50000.00,0.00,'Received in Sampath Bank'),(25630,9592,152,0.00,50000.00,'Transferred from Commercial Bank'),(25631,9593,54,240000.00,0.00,'Basic Salaries & Allowances'),(25632,9593,56,12000.00,0.00,'Sales Commissions'),(25633,9593,55,33750.00,0.00,'Employer EPF (12%) & ETF (3%)'),(25634,9593,152,0.00,234000.00,'Net Salaries Paid via Commercial Bank'),(25635,9593,52,0.00,45000.00,'EPF Payable (8% + 12%)'),(25636,9593,53,0.00,6750.00,'ETF Payable (3%)'),(25637,9594,50,15000.00,0.00,'Employee Salary Advance'),(25638,9594,1,0.00,15000.00,'Disbursed from Cash in Hand'),(25639,9595,7,4200.00,0.00,'Damaged Inventory Loss'),(25640,9595,6,0.00,4200.00,'Inventory Asset write-off'),(25641,9596,9,14500.00,0.00,'Reduce AP - Apex Peripherals'),(25642,9596,6,0.00,14500.00,'Inventory returned to supplier');
/*!40000 ALTER TABLE `journal_lines` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `koko_transactions`
--

DROP TABLE IF EXISTS `koko_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `koko_transactions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `sale_id` bigint(20) unsigned DEFAULT NULL,
  `invoice_no` varchar(50) NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `currency` varchar(10) NOT NULL DEFAULT 'LKR',
  `customer_phone` varchar(30) DEFAULT NULL,
  `customer_name` varchar(150) DEFAULT NULL,
  `koko_order_id` varchar(100) NOT NULL,
  `koko_payment_id` varchar(100) DEFAULT NULL,
  `koko_trn_id` varchar(100) DEFAULT NULL,
  `payment_url` text DEFAULT NULL,
  `qr_data` text DEFAULT NULL,
  `data_string` text DEFAULT NULL,
  `signature` text DEFAULT NULL,
  `response_signature` text DEFAULT NULL,
  `channel` enum('qr','link','sms','direct') NOT NULL DEFAULT 'qr',
  `status` enum('initiated','pending','paid','failed','cancelled','expired') NOT NULL DEFAULT 'pending',
  `response_payload` longtext DEFAULT NULL,
  `order_view_response` longtext DEFAULT NULL,
  `error_message` text DEFAULT NULL,
  `is_settled` tinyint(1) NOT NULL DEFAULT 0,
  `settled_at` datetime DEFAULT NULL,
  `settlement_bank_account_id` int(10) unsigned DEFAULT NULL,
  `settlement_ref` varchar(100) DEFAULT NULL,
  `settlement_journal_id` int(10) unsigned DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `koko_order_id` (`koko_order_id`),
  KEY `idx_koko_invoice` (`invoice_no`),
  KEY `idx_koko_order` (`koko_order_id`),
  KEY `idx_koko_status` (`status`),
  KEY `idx_koko_branch` (`branch_id`),
  KEY `idx_koko_sale` (`sale_id`),
  KEY `idx_koko_trn` (`koko_trn_id`),
  KEY `idx_koko_settled` (`is_settled`),
  KEY `idx_koko_branch_date` (`branch_id`,`created_at`),
  KEY `idx_koko_status_settled` (`status`,`is_settled`)
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `koko_transactions`
--

LOCK TABLES `koko_transactions` WRITE;
/*!40000 ALTER TABLE `koko_transactions` DISABLE KEYS */;
/*!40000 ALTER TABLE `koko_transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `monthly\_sales\_targets`
--

DROP TABLE IF EXISTS `monthly\_sales\_targets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `monthly\_sales\_targets` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `branch\_id` int(10) unsigned NOT NULL,
  `year` smallint(5) unsigned NOT NULL,
  `month` tinyint(3) unsigned NOT NULL,
  `target\_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `notes` varchar(255) DEFAULT NULL,
  `created\_by` int(10) unsigned NOT NULL,
  `updated\_by` int(10) unsigned DEFAULT NULL,
  `created\_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated\_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq\_branch\_year\_month` (`branch\_id`,`year`,`month`),
  KEY `idx\_mst\_branch\_year` (`branch\_id`,`year`),
  CONSTRAINT `fk\_mst\_branch` FOREIGN KEY (`branch\_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `monthly\_sales\_targets`
--

LOCK TABLES `monthly\_sales\_targets` WRITE;
/*!40000 ALTER TABLE `monthly\_sales\_targets` DISABLE KEYS */;
/*!40000 ALTER TABLE `monthly\_sales\_targets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `monthly_sales_targets`
--

DROP TABLE IF EXISTS `monthly_sales_targets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `monthly_sales_targets` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `branch_id` int(10) unsigned NOT NULL,
  `year` smallint(5) unsigned NOT NULL,
  `month` tinyint(3) unsigned NOT NULL,
  `target_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `notes` varchar(255) DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_branch_year_month` (`branch_id`,`year`,`month`),
  KEY `idx_mst_branch_year` (`branch_id`,`year`),
  CONSTRAINT `fk_mst_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `monthly_sales_targets`
--

LOCK TABLES `monthly_sales_targets` WRITE;
/*!40000 ALTER TABLE `monthly_sales_targets` DISABLE KEYS */;
INSERT INTO `monthly_sales_targets` VALUES (13,1,2026,11,2500000.00,'November 2026 Kurunegala target',1,NULL,'2026-12-10 22:30:59','2026-12-10 22:30:59'),(14,1,2026,12,3500000.00,'December 2026 Holiday Tech target',1,NULL,'2026-12-10 22:30:59','2026-12-10 22:30:59'),(15,2,2026,12,1800000.00,'December 2026 Colombo target',1,NULL,'2026-12-10 22:30:59','2026-12-10 22:30:59');
/*!40000 ALTER TABLE `monthly_sales_targets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `nav_wallpaper_cache`
--

DROP TABLE IF EXISTS `nav_wallpaper_cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `nav_wallpaper_cache` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `image_url` varchar(500) NOT NULL,
  `thumb_url` varchar(500) DEFAULT NULL,
  `photographer` varchar(255) DEFAULT NULL,
  `fetched_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `nav_wallpaper_cache`
--

LOCK TABLES `nav_wallpaper_cache` WRITE;
/*!40000 ALTER TABLE `nav_wallpaper_cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `nav_wallpaper_cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `payment_no` varchar(50) NOT NULL,
  `sale_id` bigint(20) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `bank_account_id` int(10) unsigned DEFAULT NULL,
  `processor_id` int(10) unsigned DEFAULT NULL,
  `card_machine_id` int(10) unsigned DEFAULT NULL,
  `card_fee_percentage` decimal(5,2) NOT NULL DEFAULT 0.00,
  `card_fee_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `card_net_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `koko_fee_percentage` decimal(5,2) NOT NULL DEFAULT 0.00,
  `koko_fee_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `koko_net_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `customer_id` int(10) unsigned NOT NULL,
  `payment_method` varchar(50) NOT NULL DEFAULT 'Cash in Hand',
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `reference_no` varchar(100) DEFAULT NULL,
  `voucher_id` int(10) unsigned DEFAULT NULL,
  `settlement_status` enum('unsettled','partially_settled','settled') NOT NULL DEFAULT 'unsettled',
  `settled_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `refunded_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `user_id` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `payment_no` (`payment_no`),
  KEY `fk_pay_voucher` (`voucher_id`),
  KEY `fk_pay_user` (`user_id`),
  KEY `idx_pay_sale` (`sale_id`),
  KEY `idx_pay_branch` (`branch_id`),
  KEY `idx_pay_customer` (`customer_id`),
  KEY `idx_pay_method` (`payment_method`),
  KEY `idx_pmt_processor` (`processor_id`),
  KEY `idx_pmt_settle_status` (`settlement_status`),
  KEY `idx_pmt_br_method` (`branch_id`,`payment_method`),
  KEY `idx_pmt_br_created` (`branch_id`,`created_at`),
  KEY `idx_pay_card_machine` (`card_machine_id`),
  CONSTRAINT `fk_pay_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `fk_pay_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  CONSTRAINT `fk_pay_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pay_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_pay_voucher` FOREIGN KEY (`voucher_id`) REFERENCES `gift_vouchers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2150 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
INSERT INTO `payments` VALUES (2127,'PAY-2026-0001',1,1,1,NULL,NULL,0.00,0.00,0.00,0.00,0.00,0.00,2,'bank_transfer',215000.00,NULL,NULL,'unsettled',0.00,0.00,1,'2026-12-06 11:15:00'),(2128,'PAY-2026-0002',2,1,NULL,NULL,NULL,0.00,0.00,0.00,0.00,0.00,0.00,1,'cash',39500.00,NULL,NULL,'unsettled',0.00,0.00,1,'2026-12-07 15:40:00'),(2129,'PAY-2026-0004',4,1,NULL,NULL,NULL,0.00,0.00,0.00,0.00,0.00,0.00,5,'cash',119500.00,NULL,NULL,'unsettled',0.00,0.00,1,'2026-12-09 16:05:00'),(2130,'PAY-2026-2130',5,1,1,1,1,2.50,1550.00,60450.00,0.00,0.00,0.00,2,'card',62000.00,NULL,NULL,'settled',62000.00,0.00,1,'2026-11-12 10:15:00'),(2131,'PAY-2026-2131',6,1,NULL,NULL,NULL,0.00,0.00,0.00,0.00,0.00,0.00,1,'cash',35400.00,NULL,NULL,'settled',0.00,0.00,1,'2026-11-14 14:20:00'),(2132,'PAY-2026-2132',7,1,1,NULL,NULL,0.00,0.00,0.00,0.00,0.00,0.00,3,'bank_transfer',269000.00,NULL,NULL,'settled',0.00,0.00,1,'2026-11-16 11:45:00'),(2133,'PAY-2026-2133',8,2,1,1,3,2.50,882.50,34417.50,0.00,0.00,0.00,6,'card',35300.00,NULL,NULL,'settled',35300.00,0.00,1,'2026-11-18 16:10:00'),(2134,'PAY-2026-2134',9,1,NULL,NULL,NULL,0.00,0.00,0.00,0.00,0.00,0.00,5,'cash',42000.00,NULL,NULL,'settled',0.00,0.00,1,'2026-11-20 09:50:00'),(2135,'PAY-2026-2135',10,1,1,NULL,NULL,0.00,0.00,0.00,0.00,0.00,0.00,4,'bank_transfer',298500.00,NULL,NULL,'settled',0.00,0.00,1,'2026-11-22 15:30:00'),(2136,'PAY-2026-2136',11,1,NULL,NULL,NULL,0.00,0.00,0.00,0.00,0.00,0.00,1,'cash',36100.00,NULL,NULL,'settled',0.00,0.00,1,'2026-11-24 13:15:00'),(2137,'PAY-2026-2137',12,2,1,1,3,2.50,7475.00,291525.00,0.00,0.00,0.00,6,'card',299000.00,NULL,NULL,'settled',299000.00,0.00,1,'2026-11-26 17:05:00'),(2138,'PAY-2026-2138',13,1,NULL,NULL,NULL,0.00,0.00,0.00,0.00,0.00,0.00,2,'cash',46000.00,NULL,NULL,'settled',0.00,0.00,1,'2026-11-28 12:40:00'),(2139,'PAY-2026-2139',14,1,1,1,1,2.50,1862.50,72637.50,0.00,0.00,0.00,3,'card',74500.00,NULL,NULL,'unsettled',0.00,0.00,1,'2026-11-30 15:20:00'),(2140,'PAY-2026-2140',15,1,NULL,NULL,NULL,0.00,0.00,0.00,0.00,0.00,0.00,1,'cash',19600.00,NULL,NULL,'settled',0.00,0.00,1,'2026-12-01 10:30:00'),(2141,'PAY-2026-2141',16,1,1,NULL,NULL,0.00,0.00,0.00,0.00,0.00,0.00,5,'bank_transfer',155500.00,NULL,NULL,'settled',0.00,0.00,1,'2026-12-02 14:55:00'),(2142,'PAY-2026-2142',17,2,NULL,NULL,NULL,0.00,0.00,0.00,0.00,0.00,0.00,6,'cash',36300.00,NULL,NULL,'settled',0.00,0.00,1,'2026-12-03 11:25:00'),(2143,'PAY-2026-2143',18,1,1,1,1,2.50,2650.00,103350.00,0.00,0.00,0.00,2,'card',106000.00,NULL,NULL,'unsettled',0.00,0.00,1,'2026-12-04 16:45:00'),(2144,'PAY-2026-2144',19,1,NULL,NULL,NULL,0.00,0.00,0.00,0.00,0.00,0.00,1,'cash',48500.00,NULL,NULL,'settled',0.00,0.00,1,'2026-12-05 13:05:00'),(2145,'PAY-2026-2145',20,1,1,NULL,NULL,0.00,0.00,0.00,0.00,0.00,0.00,4,'bank_transfer',355000.00,NULL,NULL,'settled',0.00,0.00,1,'2026-12-06 09:40:00'),(2146,'PAY-2026-2146',21,1,1,1,1,2.50,5375.00,209625.00,0.00,0.00,0.00,3,'card',215000.00,NULL,NULL,'unsettled',0.00,0.00,1,'2026-12-07 17:30:00'),(2147,'PAY-2026-2147',22,2,NULL,NULL,NULL,0.00,0.00,0.00,0.00,0.00,0.00,6,'cash',43000.00,NULL,NULL,'settled',0.00,0.00,1,'2026-12-08 14:10:00'),(2148,'PAY-2026-2148',23,1,NULL,NULL,NULL,0.00,0.00,0.00,0.00,0.00,0.00,1,'cash',82500.00,NULL,NULL,'settled',0.00,0.00,1,'2026-12-09 11:50:00'),(2149,'PAY-2026-2149',24,1,1,1,1,2.50,2712.50,105787.50,0.00,0.00,0.00,2,'card',108500.00,NULL,NULL,'unsettled',0.00,0.00,1,'2026-12-10 10:05:00');
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payroll_entries`
--

DROP TABLE IF EXISTS `payroll_entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payroll_entries` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `payroll_period_id` int(10) unsigned NOT NULL,
  `employee_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `basic_salary` decimal(12,2) NOT NULL DEFAULT 0.00,
  `working_days_in_period` decimal(5,2) NOT NULL DEFAULT 0.00,
  `attendance_days_present` decimal(5,2) NOT NULL DEFAULT 0.00,
  `attendance_days_absent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `attendance_days_half` decimal(5,2) NOT NULL DEFAULT 0.00,
  `attendance_days_leave` decimal(5,2) NOT NULL DEFAULT 0.00,
  `attendance_deduction` decimal(12,2) NOT NULL DEFAULT 0.00,
  `earned_basic_salary` decimal(12,2) NOT NULL DEFAULT 0.00,
  `allowances` decimal(12,2) NOT NULL DEFAULT 0.00,
  `bonuses` decimal(12,2) NOT NULL DEFAULT 0.00,
  `commissions` decimal(12,2) NOT NULL DEFAULT 0.00,
  `overtime_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `gross_salary` decimal(12,2) NOT NULL DEFAULT 0.00,
  `employee_epf_rate` decimal(5,2) NOT NULL DEFAULT 8.00,
  `employee_epf_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `salary_advances_deducted` decimal(12,2) NOT NULL DEFAULT 0.00,
  `other_deductions` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_deductions` decimal(12,2) NOT NULL DEFAULT 0.00,
  `net_salary` decimal(12,2) NOT NULL DEFAULT 0.00,
  `employer_epf_rate` decimal(5,2) NOT NULL DEFAULT 12.00,
  `employer_epf_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `employer_etf_rate` decimal(5,2) NOT NULL DEFAULT 3.00,
  `employer_etf_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `paid_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('draft','approved','partially_paid','paid','cancelled') NOT NULL DEFAULT 'draft',
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_pp_emp` (`payroll_period_id`,`employee_id`),
  KEY `idx_pe_emp` (`employee_id`),
  KEY `idx_pe_branch` (`branch_id`),
  KEY `idx_pe_status` (`status`),
  KEY `idx_pe_period_status` (`payroll_period_id`,`status`),
  CONSTRAINT `fk_pe_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  CONSTRAINT `fk_pe_period` FOREIGN KEY (`payroll_period_id`) REFERENCES `payroll_periods` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payroll_entries`
--

LOCK TABLES `payroll_entries` WRITE;
/*!40000 ALTER TABLE `payroll_entries` DISABLE KEYS */;
INSERT INTO `payroll_entries` VALUES (1,1,1,1,95000.00,26.00,26.00,0.00,0.00,0.00,0.00,95000.00,8000.00,0.00,5000.00,0.00,108000.00,8.00,7600.00,0.00,0.00,7600.00,100400.00,12.00,11400.00,3.00,2850.00,100400.00,'paid',NULL,'2026-12-10 22:30:59','2026-12-10 22:30:59'),(2,1,2,1,75000.00,26.00,26.00,0.00,0.00,0.00,0.00,75000.00,4000.00,0.00,4500.00,0.00,83500.00,8.00,6000.00,0.00,0.00,6000.00,77500.00,12.00,9000.00,3.00,2250.00,77500.00,'paid',NULL,'2026-12-10 22:30:59','2026-12-10 22:30:59'),(3,1,3,1,55000.00,26.00,26.00,0.00,0.00,0.00,0.00,55000.00,3000.00,0.00,2500.00,0.00,60500.00,8.00,4400.00,0.00,0.00,4400.00,56100.00,12.00,6600.00,3.00,1650.00,56100.00,'paid',NULL,'2026-12-10 22:30:59','2026-12-10 22:30:59');
/*!40000 ALTER TABLE `payroll_entries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payroll_payments`
--

DROP TABLE IF EXISTS `payroll_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payroll_payments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `payment_no` varchar(50) NOT NULL,
  `payroll_entry_id` int(10) unsigned NOT NULL,
  `employee_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_method` varchar(50) NOT NULL DEFAULT 'Cash',
  `payment_date` date NOT NULL,
  `bank_account_id` int(10) unsigned DEFAULT NULL,
  `account_id` int(10) unsigned DEFAULT NULL,
  `cheque_number` varchar(50) DEFAULT NULL,
  `cheque_date` date DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `payment_no` (`payment_no`),
  KEY `idx_pay_pe` (`payroll_entry_id`),
  KEY `idx_pay_emp` (`employee_id`),
  KEY `idx_pay_method` (`payment_method`),
  KEY `idx_pay_br_date` (`branch_id`,`payment_date`),
  CONSTRAINT `fk_pay_emp` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  CONSTRAINT `fk_pay_pe` FOREIGN KEY (`payroll_entry_id`) REFERENCES `payroll_entries` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payroll_payments`
--

LOCK TABLES `payroll_payments` WRITE;
/*!40000 ALTER TABLE `payroll_payments` DISABLE KEYS */;
INSERT INTO `payroll_payments` VALUES (1,'PPAY-2026-0001',1,1,1,100400.00,'bank_transfer','2026-11-30',1,NULL,NULL,NULL,'SAL-NOV-01',NULL,1,'2026-12-10 22:30:59'),(2,'PPAY-2026-0002',2,2,1,77500.00,'bank_transfer','2026-11-30',1,NULL,NULL,NULL,'SAL-NOV-02',NULL,1,'2026-12-10 22:30:59'),(3,'PPAY-2026-0003',3,3,1,56100.00,'bank_transfer','2026-11-30',1,NULL,NULL,NULL,'SAL-NOV-03',NULL,1,'2026-12-10 22:30:59');
/*!40000 ALTER TABLE `payroll_payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payroll_periods`
--

DROP TABLE IF EXISTS `payroll_periods`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payroll_periods` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `period_code` varchar(20) NOT NULL,
  `period_name` varchar(100) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `branch_id` int(10) unsigned DEFAULT NULL,
  `status` enum('draft','approved','completed','cancelled') NOT NULL DEFAULT 'draft',
  `total_basic` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_allowances` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_commissions` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_gross` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_employee_epf` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_employer_epf` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_employer_etf` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_deductions` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_net_salary` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_paid` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_by` int(10) unsigned NOT NULL,
  `approved_by` int(10) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pp_period_code` (`period_code`),
  KEY `idx_pp_status` (`status`),
  KEY `idx_pp_branch` (`branch_id`),
  KEY `idx_pp_br_stat_date` (`branch_id`,`status`,`start_date`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payroll_periods`
--

LOCK TABLES `payroll_periods` WRITE;
/*!40000 ALTER TABLE `payroll_periods` DISABLE KEYS */;
INSERT INTO `payroll_periods` VALUES (1,'PAY-2026-11','November 2026 Payroll','2026-11-01','2026-11-30',1,'',225000.00,15000.00,12000.00,252000.00,18000.00,27000.00,6750.00,18000.00,234000.00,234000.00,1,1,'2026-11-30 16:00:00','Kurunegala Branch November Salary','2026-12-10 22:30:59','2026-12-10 22:30:59');
/*!40000 ALTER TABLE `payroll_periods` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permissions`
--

DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permissions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `permission_code` varchar(80) NOT NULL,
  `module` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `permission_code` (`permission_code`)
) ENGINE=InnoDB AUTO_INCREMENT=141 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permissions`
--

LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` VALUES (1,'dashboard.view','dashboard','View main dashboard','2026-10-01 18:51:44'),(2,'branches.view','branches','View branch list and details','2026-10-01 18:51:44'),(3,'branches.manage','branches','Create and edit branches','2026-10-01 18:51:44'),(4,'users.view','users','View user accounts','2026-10-01 18:51:44'),(5,'users.manage','users','Create and manage user accounts and branch assignments','2026-10-01 18:51:44'),(6,'settings.view','settings','View system settings','2026-10-01 18:51:44'),(7,'settings.manage','settings','Update system configuration','2026-10-01 18:51:44'),(8,'audit.view','audit','View system audit logs','2026-10-01 18:51:44'),(9,'products.view','products','View products list and details','2026-10-01 18:51:44'),(10,'products.create','products','Create new products','2026-10-01 18:51:44'),(11,'products.edit','products','Edit existing product details','2026-10-01 18:51:44'),(12,'products.status','products','Activate or deactivate products','2026-10-01 18:51:44'),(13,'brands.manage','brands','Manage brands list and status','2026-10-01 18:51:44'),(14,'categories.manage','categories','Manage categories list and status','2026-10-01 18:51:44'),(15,'suppliers.manage','suppliers','Manage suppliers list and status','2026-10-01 18:51:44'),(16,'inventory.view','inventory','View branch inventory levels, lots and ledger history','2026-10-01 18:51:44'),(17,'inventory.manage','inventory','Manage opening stock and stock adjustments','2026-10-01 18:51:44'),(18,'inventory.lots','inventory','View product price and cost lots','2026-10-01 18:51:44'),(19,'po.view','purchasing','View Purchase Orders','2026-10-01 18:51:44'),(20,'po.create','purchasing','Create Purchase Orders','2026-10-01 18:51:44'),(21,'po.approve','purchasing','Approve and cancel Purchase Orders','2026-10-01 18:51:44'),(22,'grn.view','purchasing','View Goods Received Notes','2026-10-01 18:51:44'),(23,'grn.create','purchasing','Create Goods Received Notes','2026-10-01 18:51:44'),(24,'grn.approve','purchasing','Approve Goods Received Notes','2026-10-01 18:51:44'),(25,'customers.view','customers','View customer list, profile and credit history','2026-10-01 18:51:44'),(26,'customers.manage','customers','Create and edit customer accounts and barcode cards','2026-10-01 18:51:44'),(27,'customers.status','customers','Activate or deactivate customer accounts','2026-10-01 18:51:44'),(28,'pos.access','pos','Access POS billing screen','2026-10-01 18:51:44'),(29,'sales.create','pos','Create POS billing transactions','2026-10-01 18:51:44'),(30,'sales.hold','pos','Hold and resume POS invoices','2026-10-01 18:51:44'),(31,'sales.override_price','pos','Override product selling price manually','2026-10-01 18:51:44'),(32,'sales.discount','pos','Apply item and invoice level discounts','2026-10-01 18:51:44'),(33,'vouchers.view','vouchers','View gift vouchers list and redemption status','2026-10-01 18:51:44'),(34,'vouchers.manage','vouchers','Create and manage gift vouchers','2026-10-01 18:51:44'),(35,'vouchers.redeem','vouchers','Redeem gift vouchers during POS payment settlement','2026-10-01 18:51:44'),(36,'sales.reprint_receipt','pos','Reprint customer sales receipt','2026-10-01 18:51:44'),(37,'returns.view','returns','View sales returns and history','2026-10-01 18:51:45'),(38,'returns.create','returns','Process sales returns, refunds and exchanges','2026-10-01 18:51:45'),(39,'returns.no_invoice','returns','Process returns without original invoice','2026-10-01 18:51:45'),(40,'customers.pay','customers','Process customer credit outstanding collections','2026-10-01 18:51:45'),(41,'suppliers.view_payments','purchasing','View supplier outstanding balances and payment history','2026-10-01 18:51:45'),(42,'suppliers.pay','purchasing','Process payments to suppliers against approved GRNs','2026-10-01 18:51:45'),(43,'accounting.view','accounting','View Chart of Accounts, Journal Entries, and General Ledger','2026-10-01 18:51:44'),(44,'accounts.manage','accounting','Create and manage Chart of Accounts','2026-10-01 18:51:44'),(45,'accounting.post_manual','accounting','Create manual double-entry journal postings','2026-10-01 18:51:44'),(46,'accounting.reverse','accounting','Post journal reversal entries','2026-10-01 18:51:44'),(47,'accounting.backfill','accounting','Execute historical accounting backfill migration','2026-10-01 18:51:44'),(48,'start_business_day','cash_drawer','Start / Open new business day for branch','2026-10-01 18:51:44'),(49,'manual_cash_movement','cash_drawer','Perform manual drawer cash in and cash out','2026-10-01 18:51:44'),(50,'close_business_day','cash_drawer','Perform day closing and cash reconciliation','2026-10-01 18:51:44'),(51,'view_closed_days','cash_drawer','View closed business days log history','2026-10-01 18:51:44'),(52,'view_cash_drawer','cash_drawer','View active cash drawer status and movement history','2026-10-01 18:51:44'),(53,'view_petty_cash','petty_cash','View petty cash dashboard, balance and transactions','2026-10-01 18:51:44'),(54,'create_expense','petty_cash','Create petty cash expense vouchers','2026-10-01 18:51:44'),(55,'manage_expense_categories','petty_cash','Create and edit expense categories & COA mapping','2026-10-01 18:51:44'),(56,'reimburse_petty_cash','petty_cash','Reimburse / top-up petty cash fund from bank or drawer','2026-10-01 18:51:44'),(57,'adjust_petty_cash','petty_cash','Perform manual petty cash adjustments with accounting','2026-10-01 18:51:44'),(58,'reverse_petty_cash_voucher','petty_cash','Cancel / reverse petty cash expense vouchers','2026-10-01 18:51:44'),(59,'view_bank_accounts','banking','View company bank accounts and balances','2026-10-01 18:51:44'),(60,'manage_bank_accounts','banking','Create, edit and manage company bank accounts and COA mapping','2026-10-01 18:51:44'),(61,'make_bank_deposit','banking','Deposit cash into company bank account','2026-10-01 18:51:44'),(62,'view_bank_register','banking','View bank transaction activity register and running balances','2026-10-01 18:51:44'),(63,'manage_bank_reconciliation','banking','Create, edit and complete bank reconciliation sessions','2026-10-01 18:51:44'),(64,'post_bank_adjustment','banking','Post bank charges, interest and direct adjustments','2026-10-01 18:51:44'),(65,'view_stock_transfers','transfers','View branch stock transfer requests and history','2026-10-01 18:51:44'),(66,'create_stock_transfer','transfers','Create and send branch stock transfers','2026-10-01 18:51:44'),(67,'receive_stock_transfer','transfers','Receive and confirm branch stock transfers','2026-10-01 18:51:44'),(68,'manage_stock_adjustments','inventory','Post manual stock adjustments (increase and decrease)','2026-10-01 18:51:44'),(69,'manage_damaged_stock','inventory','Move stock to damaged or wastage and record disposal','2026-10-01 18:51:44'),(70,'manage_stock_audits','inventory','Create, count, review and post physical stock audits','2026-10-01 18:51:44'),(71,'view_stock_ledger','inventory','View full append-only stock movement ledger history','2026-10-01 18:51:44'),(72,'view_supplier_returns','supplier_returns','View supplier purchase returns and credit history','2026-10-01 18:51:44'),(73,'create_supplier_return','supplier_returns','Create supplier purchase returns against GRN','2026-10-01 18:51:44'),(74,'manage_supplier_credits','supplier_returns','Settle supplier credit via refund or future GRN offset','2026-10-01 18:51:44'),(75,'view_cheques','cheques','View supplier cheques management register','2026-10-01 18:51:44'),(76,'clear_cheque','cheques','Confirm supplier cheque clearing to bank','2026-10-01 18:51:44'),(77,'bounce_cheque','cheques','Mark supplier cheque as bounced/returned and restore AP','2026-10-01 18:51:44'),(78,'cancel_cheque','cheques','Cancel pending supplier cheque and reverse allocation','2026-10-01 18:51:44'),(79,'view_reports','reports','View central reports and analytics viewer','2026-10-01 18:51:45'),(80,'export_reports','reports','Export reports to Excel/CSV, PDF, and print format','2026-10-01 18:51:45'),(81,'view_financial_statements','reports','View financial statements (Trial Balance, P&L, Balance Sheet)','2026-10-01 18:51:45'),(82,'view_card_settlements','banking','View Card Settlements & Unsettled Card Reports','2026-10-01 18:51:47'),(83,'create_card_settlement','banking','Create and Edit Card Settlement Drafts','2026-10-01 18:51:47'),(84,'post_card_settlement','banking','Post Card Settlements to Bank & General Ledger','2026-10-01 18:51:47'),(85,'reverse_card_settlement','banking','Reverse Posted Card Settlements','2026-10-01 18:51:47'),(86,'manage_card_processors','banking','Manage Card Processor / Acquirer Masters','2026-10-01 18:51:47'),(87,'employees.view','employees','View Employees Directory','2026-10-11 23:40:25'),(88,'employees.manage','employees','Create & Edit Employees','2026-10-11 23:40:25'),(89,'payroll.view','payroll','View Payroll Ledgers & Periods','2026-10-11 23:40:25'),(90,'payroll.create','payroll','Create & Draft Payroll Periods','2026-10-11 23:40:25'),(91,'payroll.approve','payroll','Approve & Post Payroll Journals','2026-10-11 23:40:25'),(92,'payroll.pay','payroll','Disburse Salaries & Advances','2026-10-11 23:40:25'),(93,'payroll.remit','payroll','Remit Statutory EPF & ETF','2026-10-11 23:40:25'),(94,'expenses.view','expenses','View Expense List & Details','2026-10-17 21:53:36'),(95,'expenses.create','expenses','Record New Expense','2026-10-17 21:54:29'),(96,'expenses.edit_draft','expenses','Edit Draft Expense','2026-10-17 21:54:29'),(97,'expenses.post','expenses','Post Expense to Accounting','2026-10-17 21:54:29'),(98,'expenses.reverse','expenses','Reverse Posted Expense','2026-10-17 21:54:29'),(99,'expenses.export','expenses','Export Expense Records','2026-10-17 21:54:29'),(100,'expenses.view_reports','expenses','View Expense Analytics & Reports','2026-10-17 21:54:29'),(101,'expenses.manage_categories','expenses','Manage Expense Categories','2026-10-17 21:54:29'),(102,'barcode_labels.view','inventory','View Barcode & Price Tag Label Printing Generator','2026-11-05 00:27:32'),(103,'barcode_labels.print','inventory','Generate and Print TSC Thermal Barcode Labels & Setup Printer','2026-11-05 00:27:32'),(104,'discounts.view','discounts','View Discounts & Promotional Rules List','2026-11-05 00:27:32'),(105,'discounts.manage','discounts','Create, Edit, and Manage Discounts & Promotions','2026-11-05 00:27:32'),(106,'brands.view','brands','View Product Brands List','2026-11-05 00:27:32'),(107,'brands.delete','brands','Delete Brands to Trash Bin','2026-11-05 00:27:32'),(108,'categories.view','categories','View Product Categories List','2026-11-05 00:27:32'),(109,'categories.delete','categories','Delete Categories to Trash Bin','2026-11-05 00:27:32'),(110,'suppliers.view','suppliers','View Suppliers Directory and Profiles','2026-11-05 00:27:32'),(111,'suppliers.delete','suppliers','Delete Suppliers to Trash Bin','2026-11-05 00:27:32'),(112,'products.delete','products','Delete Products to Trash Bin and Restore','2026-11-05 00:27:32'),(113,'products.import','products','Import Products via CSV Batch Upload','2026-11-05 00:27:32'),(114,'products.export','products','Export Products Catalog to CSV','2026-11-05 00:27:32'),(115,'customers.delete','customers','Delete Customer Accounts','2026-11-05 00:27:32'),(116,'customers.import','customers','Import Customers via CSV Batch Upload','2026-11-05 00:27:32'),(117,'customers.export','customers','Export Customer Records to CSV','2026-11-05 00:27:32'),(118,'sales.view','pos','View Sales History Transactions and Invoices','2026-11-05 00:27:32'),(119,'sales.export','pos','Export Sales History to CSV','2026-11-05 00:27:32'),(120,'po.cancel','purchasing','Cancel Approved or Pending Purchase Orders','2026-11-05 00:27:32'),(121,'po.delete','purchasing','Delete Purchase Orders','2026-11-05 00:27:32'),(122,'grn.cancel','purchasing','Cancel or Reverse Goods Received Notes','2026-11-05 00:27:32'),(123,'expired_stock.view','inventory','View Expired & Near-Expiry Stock Batches','2026-11-05 00:27:32'),(124,'expired_stock.manage','inventory','Dispose or Write-off Expired Stock Batches','2026-11-05 00:27:32'),(125,'roles.view','users','View Roles & Permissions Matrix','2026-11-05 00:27:32'),(126,'roles.manage','users','Manage Roles and Edit Role Permissions','2026-11-05 00:27:32'),(127,'users.delete','users','Deactivate or Delete User Accounts','2026-11-05 00:27:32'),(128,'branches.delete','branches','Delete Branches','2026-11-05 00:27:32'),(129,'stock_issues.view','inventory','View Stock Usage & Internal Issues','2026-11-19 05:28:44'),(130,'stock_issues.create','inventory','Create Stock Usage & Internal Issues','2026-11-19 05:28:44'),(131,'stock_issues.approve','inventory','Approve Stock Usage & Internal Issues','2026-11-19 05:28:44'),(132,'stock_issues.print','inventory','Print Stock Issue Vouchers','2026-11-19 05:28:44'),(133,'stock_issues.reverse','inventory','Reverse / Cancel Stock Issues','2026-11-19 05:28:44'),(134,'attendance.view','attendance','View Daily Attendance & Exception Records','2026-11-21 00:24:52'),(135,'attendance.record','attendance','Record & Revert Employee Absences, Half Days & Leaves','2026-11-21 00:24:52'),(136,'attendance.manage','attendance','Manage Attendance Settings & Holiday Calendar','2026-11-21 00:24:52'),(137,'attendance.reports','attendance','View & Export Attendance Reports & Payroll Summaries','2026-11-21 00:24:52'),(138,'view_bank_transfers','banking','View bank-to-bank transfer history and vouchers','2026-11-24 18:15:24'),(139,'create_bank_transfer','banking','Create bank-to-bank fund transfers','2026-11-24 18:15:24'),(140,'reverse_bank_transfer','banking','Reverse posted bank-to-bank fund transfers','2026-11-24 18:15:24');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `petty_cash_adjustments`
--

DROP TABLE IF EXISTS `petty_cash_adjustments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `petty_cash_adjustments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `adjustment_no` varchar(50) NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `adjustment_type` enum('positive','negative') NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `reason` text NOT NULL,
  `journal_entry_id` bigint(20) unsigned DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `adjustment_no` (`adjustment_no`),
  KEY `created_by` (`created_by`),
  KEY `idx_pca_branch` (`branch_id`),
  KEY `idx_pca_branch_type_created` (`branch_id`,`adjustment_type`,`created_at`),
  CONSTRAINT `petty_cash_adjustments_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `petty_cash_adjustments_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `petty_cash_adjustments`
--

LOCK TABLES `petty_cash_adjustments` WRITE;
/*!40000 ALTER TABLE `petty_cash_adjustments` DISABLE KEYS */;
/*!40000 ALTER TABLE `petty_cash_adjustments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `petty_cash_reimbursements`
--

DROP TABLE IF EXISTS `petty_cash_reimbursements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `petty_cash_reimbursements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `reimbursement_no` varchar(50) NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `bank_account_id` int(10) unsigned DEFAULT NULL,
  `reimbursement_date` date NOT NULL,
  `source_type` varchar(50) NOT NULL DEFAULT 'bank',
  `amount` decimal(12,2) NOT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `journal_entry_id` bigint(20) unsigned DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `reimbursement_no` (`reimbursement_no`),
  KEY `created_by` (`created_by`),
  KEY `idx_pcr_branch_date` (`branch_id`,`reimbursement_date`),
  KEY `bank_account_id` (`bank_account_id`),
  KEY `idx_pcr_branch_date_source` (`branch_id`,`reimbursement_date`,`source_type`),
  CONSTRAINT `petty_cash_reimbursements_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `petty_cash_reimbursements_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `petty_cash_reimbursements_ibfk_3` FOREIGN KEY (`bank_account_id`) REFERENCES `bank_accounts` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `petty_cash_reimbursements`
--

LOCK TABLES `petty_cash_reimbursements` WRITE;
/*!40000 ALTER TABLE `petty_cash_reimbursements` DISABLE KEYS */;
/*!40000 ALTER TABLE `petty_cash_reimbursements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `petty_cash_vouchers`
--

DROP TABLE IF EXISTS `petty_cash_vouchers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `petty_cash_vouchers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `voucher_no` varchar(50) NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `voucher_date` date NOT NULL,
  `category_id` int(10) unsigned NOT NULL,
  `account_id` int(10) unsigned NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payee` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `receipt_ref` varchar(100) DEFAULT NULL,
  `status` enum('draft','posted','reversed') NOT NULL DEFAULT 'posted',
  `reversed_at` datetime DEFAULT NULL,
  `reversed_by` int(10) unsigned DEFAULT NULL,
  `reversal_reason` text DEFAULT NULL,
  `journal_entry_id` bigint(20) unsigned DEFAULT NULL,
  `reversal_journal_entry_id` bigint(20) unsigned DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `voucher_no` (`voucher_no`),
  KEY `category_id` (`category_id`),
  KEY `account_id` (`account_id`),
  KEY `created_by` (`created_by`),
  KEY `reversed_by` (`reversed_by`),
  KEY `idx_pcv_branch_date` (`branch_id`,`voucher_date`),
  KEY `idx_pcv_status` (`status`),
  KEY `idx_pcv_branch_date_status` (`branch_id`,`voucher_date`,`status`),
  KEY `idx_pcv_branch_status` (`branch_id`,`status`),
  KEY `idx_pcv_del_status` (`deleted_at`,`status`),
  CONSTRAINT `petty_cash_vouchers_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `petty_cash_vouchers_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `expense_categories` (`id`),
  CONSTRAINT `petty_cash_vouchers_ibfk_3` FOREIGN KEY (`account_id`) REFERENCES `chart_of_accounts` (`id`),
  CONSTRAINT `petty_cash_vouchers_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `petty_cash_vouchers_ibfk_5` FOREIGN KEY (`reversed_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=55 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `petty_cash_vouchers`
--

LOCK TABLES `petty_cash_vouchers` WRITE;
/*!40000 ALTER TABLE `petty_cash_vouchers` DISABLE KEYS */;
INSERT INTO `petty_cash_vouchers` VALUES (1,'PCV-2026-0001',1,'2026-12-09',4,33,2200.00,'PromptXpress Courier','Same-day parcel dispatch & bubble wrap',NULL,NULL,'posted',NULL,NULL,NULL,9563,NULL,1,'2026-12-10 22:07:45',NULL);
/*!40000 ALTER TABLE `petty_cash_vouchers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_import_batches`
--

DROP TABLE IF EXISTS `product_import_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_import_batches` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `batch_no` varchar(50) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `import_date` datetime NOT NULL,
  `import_mode` varchar(50) NOT NULL,
  `total_rows` int(10) unsigned NOT NULL DEFAULT 0,
  `created_count` int(10) unsigned NOT NULL DEFAULT 0,
  `updated_count` int(10) unsigned NOT NULL DEFAULT 0,
  `skipped_count` int(10) unsigned NOT NULL DEFAULT 0,
  `failed_count` int(10) unsigned NOT NULL DEFAULT 0,
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `batch_no` (`batch_no`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `product_import_batches_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_import_batches`
--

LOCK TABLES `product_import_batches` WRITE;
/*!40000 ALTER TABLE `product_import_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_import_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_lots`
--

DROP TABLE IF EXISTS `product_lots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_lots` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `lot_number` varchar(50) NOT NULL,
  `batch_number` varchar(100) DEFAULT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `selling_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `initial_quantity` decimal(12,2) NOT NULL DEFAULT 0.00,
  `remaining_quantity` decimal(12,2) NOT NULL DEFAULT 0.00,
  `expiry_date` date DEFAULT NULL,
  `source_type` enum('opening_stock','grn','transfer','adjustment') NOT NULL DEFAULT 'grn',
  `source_id` int(10) unsigned DEFAULT NULL,
  `status` enum('active','depleted','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_lot_product` (`product_id`),
  KEY `idx_lot_branch` (`branch_id`),
  KEY `idx_lot_status` (`status`),
  KEY `idx_lots_expiry` (`expiry_date`),
  KEY `idx_lots_batch` (`batch_number`),
  KEY `idx_lots_source` (`source_type`,`source_id`),
  KEY `idx_lots_branch_prod_status` (`branch_id`,`product_id`,`status`,`remaining_quantity`),
  KEY `idx_lots_expiry_fefo` (`branch_id`,`status`,`remaining_quantity`,`expiry_date`,`id`),
  KEY `idx_lots_price_alloc` (`branch_id`,`product_id`,`status`,`selling_price`,`expiry_date`),
  CONSTRAINT `fk_lot_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_lot_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13911 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_lots`
--

LOCK TABLES `product_lots` WRITE;
/*!40000 ALTER TABLE `product_lots` DISABLE KEYS */;
INSERT INTO `product_lots` VALUES (13871,'LOT-B1-1','BATCH-2026-01',1,1,185000.00,215000.00,8.00,8.00,NULL,'opening_stock',1,'active','2026-12-10 21:55:19','2026-12-10 21:55:19'),(13872,'LOT-B2-1','BATCH-2026-01',13124,2,185000.00,215000.00,3.00,3.00,NULL,'opening_stock',1,'active','2026-12-10 21:55:19','2026-12-10 23:40:59'),(13873,'LOT-B1-2','BATCH-2026-01',2,1,235000.00,269000.00,5.00,5.00,NULL,'opening_stock',2,'active','2026-12-10 21:55:19','2026-12-10 21:55:19'),(13874,'LOT-B2-2','BATCH-2026-01',13125,2,235000.00,269000.00,2.00,2.00,NULL,'opening_stock',2,'active','2026-12-10 21:55:19','2026-12-10 23:40:59'),(13875,'LOT-B1-3','BATCH-2026-01',3,1,265000.00,299000.00,4.00,4.00,NULL,'opening_stock',3,'active','2026-12-10 21:55:19','2026-12-10 21:55:19'),(13876,'LOT-B2-3','BATCH-2026-01',13126,2,265000.00,299000.00,2.00,2.00,NULL,'opening_stock',3,'active','2026-12-10 21:55:19','2026-12-10 23:40:59'),(13877,'LOT-B1-4','BATCH-2026-01',4,1,220000.00,255000.00,6.00,6.00,NULL,'opening_stock',4,'active','2026-12-10 21:55:19','2026-12-10 21:55:19'),(13878,'LOT-B2-4','BATCH-2026-01',13127,2,220000.00,255000.00,2.00,2.00,NULL,'opening_stock',4,'active','2026-12-10 21:55:19','2026-12-10 23:40:59'),(13879,'LOT-B1-5','BATCH-2026-01',5,1,310000.00,355000.00,3.00,3.00,NULL,'opening_stock',5,'active','2026-12-10 21:55:19','2026-12-10 21:55:19'),(13880,'LOT-B2-5','BATCH-2026-01',13128,2,310000.00,355000.00,1.00,1.00,NULL,'opening_stock',5,'active','2026-12-10 21:55:19','2026-12-10 23:40:59'),(13881,'LOT-B1-6','BATCH-2026-01',6,1,36000.00,43500.00,12.00,12.00,NULL,'opening_stock',6,'active','2026-12-10 21:55:19','2026-12-10 21:55:19'),(13882,'LOT-B2-6','BATCH-2026-01',13129,2,36000.00,43500.00,4.00,4.00,NULL,'opening_stock',6,'active','2026-12-10 21:55:19','2026-12-10 23:40:59'),(13883,'LOT-B1-7','BATCH-2026-01',7,1,64000.00,74500.00,7.00,7.00,NULL,'opening_stock',7,'active','2026-12-10 21:55:19','2026-12-10 21:55:19'),(13884,'LOT-B2-7','BATCH-2026-01',13130,2,64000.00,74500.00,2.00,2.00,NULL,'opening_stock',7,'active','2026-12-10 21:55:19','2026-12-10 23:40:59'),(13885,'LOT-B1-8','BATCH-2026-01',8,1,88000.00,99500.00,10.00,10.00,NULL,'opening_stock',8,'active','2026-12-10 21:55:19','2026-12-10 21:55:19'),(13886,'LOT-B2-8','BATCH-2026-01',13131,2,88000.00,99500.00,3.00,3.00,NULL,'opening_stock',8,'active','2026-12-10 21:55:19','2026-12-10 23:40:59'),(13887,'LOT-B1-9','BATCH-2026-01',9,1,72000.00,82500.00,9.00,9.00,NULL,'opening_stock',9,'active','2026-12-10 21:55:19','2026-12-10 21:55:19'),(13888,'LOT-B2-9','BATCH-2026-01',13132,2,72000.00,82500.00,2.00,2.00,NULL,'opening_stock',9,'active','2026-12-10 21:55:19','2026-12-10 23:40:59'),(13889,'LOT-B1-10','BATCH-2026-01',10,1,48000.00,56000.00,8.00,8.00,NULL,'opening_stock',10,'active','2026-12-10 21:55:19','2026-12-10 21:55:19'),(13890,'LOT-B2-10','BATCH-2026-01',13133,2,48000.00,56000.00,2.00,2.00,NULL,'opening_stock',10,'active','2026-12-10 21:55:19','2026-12-10 23:40:59'),(13891,'LOT-B1-11','BATCH-2026-01',11,1,16500.00,21000.00,20.00,19.00,NULL,'opening_stock',11,'active','2026-12-10 21:55:19','2026-12-10 22:07:45'),(13892,'LOT-B2-11','BATCH-2026-01',13134,2,16500.00,21000.00,6.00,6.00,NULL,'opening_stock',11,'active','2026-12-10 21:55:19','2026-12-10 23:40:59'),(13893,'LOT-B1-12','BATCH-2026-01',12,1,22500.00,27500.00,18.00,18.00,NULL,'opening_stock',12,'active','2026-12-10 21:55:19','2026-12-10 21:55:19'),(13894,'LOT-B2-12','BATCH-2026-01',13135,2,22500.00,27500.00,5.00,5.00,NULL,'opening_stock',12,'active','2026-12-10 21:55:19','2026-12-10 23:40:59'),(13895,'LOT-B1-13','BATCH-2026-01',13,1,11500.00,14800.00,25.00,25.00,NULL,'opening_stock',13,'active','2026-12-10 21:55:19','2026-12-10 21:55:19'),(13896,'LOT-B2-13','BATCH-2026-01',13136,2,11500.00,14800.00,8.00,8.00,NULL,'opening_stock',13,'active','2026-12-10 21:55:19','2026-12-10 23:40:59'),(13897,'LOT-B1-14','BATCH-2026-01',14,1,105000.00,119500.00,6.00,6.00,NULL,'opening_stock',14,'active','2026-12-10 21:55:19','2026-12-10 21:55:19'),(13898,'LOT-B2-14','BATCH-2026-01',13137,2,105000.00,119500.00,2.00,2.00,NULL,'opening_stock',14,'active','2026-12-10 21:55:19','2026-12-10 23:40:59'),(13899,'LOT-B1-15','BATCH-2026-01',15,1,92000.00,106000.00,5.00,5.00,NULL,'opening_stock',15,'active','2026-12-10 21:55:19','2026-12-10 21:55:19'),(13900,'LOT-B2-15','BATCH-2026-01',13138,2,92000.00,106000.00,2.00,2.00,NULL,'opening_stock',15,'active','2026-12-10 21:55:19','2026-12-10 23:40:59'),(13901,'LOT-B1-16','BATCH-2026-01',16,1,14500.00,18500.00,15.00,15.00,NULL,'opening_stock',16,'active','2026-12-10 21:55:19','2026-12-10 21:55:19'),(13902,'LOT-B2-16','BATCH-2026-01',13139,2,14500.00,18500.00,5.00,5.00,NULL,'opening_stock',16,'active','2026-12-10 21:55:19','2026-12-10 23:40:59'),(13903,'LOT-B1-17','BATCH-2026-01',17,1,10500.00,13800.00,18.00,17.00,NULL,'opening_stock',17,'active','2026-12-10 21:55:19','2026-12-10 22:07:45'),(13904,'LOT-B2-17','BATCH-2026-01',13140,2,10500.00,13800.00,6.00,6.00,NULL,'opening_stock',17,'active','2026-12-10 21:55:19','2026-12-10 23:40:59'),(13905,'LOT-B1-18','BATCH-2026-01',18,1,4200.00,5800.00,22.00,22.00,NULL,'opening_stock',18,'active','2026-12-10 21:55:19','2026-12-10 21:55:19'),(13906,'LOT-B2-18','BATCH-2026-01',13141,2,4200.00,5800.00,8.00,8.00,NULL,'opening_stock',18,'active','2026-12-10 21:55:19','2026-12-10 23:40:59'),(13907,'LOT-B1-19','BATCH-2026-01',19,1,16800.00,21500.00,14.00,14.00,NULL,'opening_stock',19,'active','2026-12-10 21:55:19','2026-12-10 21:55:19'),(13908,'LOT-B2-19','BATCH-2026-01',13142,2,16800.00,21500.00,4.00,4.00,NULL,'opening_stock',19,'active','2026-12-10 21:55:19','2026-12-10 23:40:59'),(13909,'LOT-B1-20','BATCH-2026-01',20,1,19500.00,24500.00,10.00,10.00,NULL,'opening_stock',20,'active','2026-12-10 21:55:19','2026-12-10 21:55:19'),(13910,'LOT-B2-20','BATCH-2026-01',13143,2,19500.00,24500.00,3.00,3.00,NULL,'opening_stock',20,'active','2026-12-10 21:55:19','2026-12-10 23:40:59');
/*!40000 ALTER TABLE `product_lots` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_suppliers`
--

DROP TABLE IF EXISTS `product_suppliers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_suppliers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `product_id` int(10) unsigned NOT NULL,
  `supplier_id` int(10) unsigned NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_product_supplier` (`product_id`,`supplier_id`),
  KEY `idx_product_suppliers_supplier` (`supplier_id`),
  KEY `idx_product_suppliers_product` (`product_id`)
) ENGINE=InnoDB AUTO_INCREMENT=25212 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_suppliers`
--

LOCK TABLES `product_suppliers` WRITE;
/*!40000 ALTER TABLE `product_suppliers` DISABLE KEYS */;
INSERT INTO `product_suppliers` VALUES (25161,1,1,1,'2026-12-10 22:07:45'),(25162,2,1,1,'2026-12-10 22:07:45'),(25163,4,1,1,'2026-12-10 22:07:45'),(25164,5,1,1,'2026-12-10 22:07:45'),(25165,8,1,1,'2026-12-10 22:07:45'),(25166,9,1,1,'2026-12-10 22:07:45'),(25167,10,1,1,'2026-12-10 22:07:45'),(25168,14,1,1,'2026-12-10 22:07:45'),(25169,15,1,1,'2026-12-10 22:07:45'),(25170,3,2,1,'2026-12-10 22:07:45'),(25171,6,2,1,'2026-12-10 22:07:45'),(25172,7,2,1,'2026-12-10 22:07:45'),(25173,11,2,1,'2026-12-10 22:07:45'),(25174,12,2,1,'2026-12-10 22:07:45'),(25175,13,2,1,'2026-12-10 22:07:45'),(25176,16,3,1,'2026-12-10 22:07:45'),(25177,17,3,1,'2026-12-10 22:07:45'),(25178,18,3,1,'2026-12-10 22:07:45'),(25179,19,4,1,'2026-12-10 22:07:45'),(25180,20,4,1,'2026-12-10 22:07:45'),(25192,13124,171,1,'2026-12-10 23:40:59'),(25193,13125,171,1,'2026-12-10 23:40:59'),(25194,13126,172,1,'2026-12-10 23:40:59'),(25195,13127,171,1,'2026-12-10 23:40:59'),(25196,13128,171,1,'2026-12-10 23:40:59'),(25197,13129,172,1,'2026-12-10 23:40:59'),(25198,13130,172,1,'2026-12-10 23:40:59'),(25199,13131,171,1,'2026-12-10 23:40:59'),(25200,13132,171,1,'2026-12-10 23:40:59'),(25201,13133,171,1,'2026-12-10 23:40:59'),(25202,13134,172,1,'2026-12-10 23:40:59'),(25203,13135,172,1,'2026-12-10 23:40:59'),(25204,13136,172,1,'2026-12-10 23:40:59'),(25205,13137,171,1,'2026-12-10 23:40:59'),(25206,13138,171,1,'2026-12-10 23:40:59'),(25207,13139,173,1,'2026-12-10 23:40:59'),(25208,13140,173,1,'2026-12-10 23:40:59'),(25209,13141,173,1,'2026-12-10 23:40:59'),(25210,13142,174,1,'2026-12-10 23:40:59'),(25211,13143,174,1,'2026-12-10 23:40:59');
/*!40000 ALTER TABLE `product_suppliers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `products` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `branch_id` int(10) unsigned NOT NULL DEFAULT 1,
  `barcode` varchar(50) NOT NULL,
  `sku` varchar(100) DEFAULT NULL,
  `brand_id` int(10) unsigned NOT NULL,
  `category_id` int(10) unsigned NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `name` varchar(200) NOT NULL,
  `supplier_id` int(10) unsigned NOT NULL,
  `cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `selling_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `opening_stock` decimal(10,2) NOT NULL DEFAULT 0.00,
  `low_stock_threshold` decimal(10,2) NOT NULL DEFAULT 10.00,
  `has_expiry` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_prod_brand` (`brand_id`),
  KEY `fk_prod_cat` (`category_id`),
  KEY `fk_prod_supplier` (`supplier_id`),
  KEY `idx_prod_barcode` (`barcode`),
  KEY `idx_prod_name` (`name`),
  KEY `idx_prod_status` (`status`),
  KEY `idx_prod_has_expiry` (`has_expiry`),
  KEY `idx_prod_sku` (`sku`),
  KEY `idx_prod_deleted_at` (`deleted_at`),
  KEY `idx_prod_del_status` (`deleted_at`,`status`),
  KEY `idx_prod_del_brand` (`deleted_at`,`brand_id`),
  KEY `idx_prod_del_cat` (`deleted_at`,`category_id`),
  KEY `idx_prod_del_supp` (`deleted_at`,`supplier_id`),
  KEY `idx_prod_branch_barcode` (`branch_id`,`barcode`),
  KEY `idx_prod_branch_sku` (`branch_id`,`sku`),
  KEY `idx_prod_branch_name` (`branch_id`,`name`),
  KEY `idx_prod_branch_status` (`branch_id`,`status`,`deleted_at`),
  CONSTRAINT `fk_prod_brand` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`),
  CONSTRAINT `fk_prod_cat` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  CONSTRAINT `fk_prod_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  CONSTRAINT `fk_products_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13144 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,1,'890100100001','LAP-ASU-VB15',1,1,'15.6\" FHD, Intel Core i5 13th Gen, 16GB DDR4, 512GB NVMe SSD','ASUS VivoBook 15 i5-1335U 16GB 512GB',1,185000.00,215000.00,11.00,3.00,0,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(2,1,'890100100002','LAP-DEL-INS15',2,1,'15.6\" FHD 120Hz, Intel Core i7 13th Gen, 16GB RAM, 512GB SSD','Dell Inspiron 3530 i7-1355U 16GB 512GB',1,235000.00,269000.00,7.00,3.00,0,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(3,1,'890100100003','LAP-HP-VIC15',3,1,'15.6\" 144Hz, AMD Ryzen 5 7535HS, 16GB DDR5, RTX 3050 6GB','HP Victus 15 Ryzen 5 RTX 3050 Gaming',2,265000.00,299000.00,6.00,3.00,0,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(4,1,'890100100004','LAP-LEN-TP14',4,1,'14\" WUXGA Business Laptop, Intel Core i5, 16GB RAM, 512GB SSD','Lenovo ThinkPad E14 Gen 5 i5 16GB',1,220000.00,255000.00,8.00,3.00,0,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(5,1,'890100100005','DSK-CUR-PRO1',1,2,'Custom Workstation: Core i7-14700, 32GB DDR5, 1TB Gen4 NVMe','Curtiss Pro Workstation i7 / 32GB / 1TB',1,310000.00,355000.00,4.00,3.00,0,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(6,1,'890100100006','MON-DEL-24FHD',2,3,'24\" 1920x1080 75Hz Anti-Glare Monitor with HDMI & VGA','Dell SE2422H 24\" Full HD IPS Monitor',2,36000.00,43500.00,16.00,3.00,0,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(7,1,'890100100007','MON-MSI-27G',5,3,'27\" FHD 1ms 180Hz G-Sync Compatible Gaming Display','MSI G274F 27\" 180Hz Rapid IPS Gaming Monitor',2,64000.00,74500.00,9.00,3.00,0,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(8,1,'890100100008','CPU-INT-14600K',6,4,'LGA1700 14th Gen Unlocked Desktop Processor up to 5.3GHz','Intel Core i5-14600K 14-Core Processor',1,88000.00,99500.00,13.00,3.00,0,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(9,1,'890100100009','CPU-AMD-7600X',7,4,'Socket AM5 12-Thread Unlocked Desktop CPU up to 5.3GHz','AMD Ryzen 5 7600X 6-Core AM5 Processor',1,72000.00,82500.00,11.00,3.00,0,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(10,1,'890100100010','MB-ASU-B760M',1,4,'LGA1700 Micro-ATX DDR5 Motherboard with Dual M.2 & WiFi 6','ASUS PRIME B760M-A WiFi D5 Motherboard',1,48000.00,56000.00,10.00,3.00,0,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(11,1,'890100100011','RAM-COR-16D5',8,5,'Single Stick 16GB DDR5 Desktop Memory Module','Corsair Vengeance 16GB DDR5 5200MHz',2,16500.00,21000.00,26.00,3.00,0,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(12,1,'890100100012','SSD-COR-1TB',8,5,'PCIe Gen4 x4 NVMe M.2 Solid State Drive (5000MB/s)','Corsair MP600 Core XT 1TB NVMe M.2 SSD',2,22500.00,27500.00,23.00,3.00,0,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(13,1,'890100100013','SSD-ASU-512',1,5,'High-speed 512GB M.2 NVMe SSD for Laptops & Desktops','ASUS TUF 512GB NVMe M.2 Gen3 SSD',2,11500.00,14800.00,33.00,3.00,0,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(14,1,'890100100014','GPU-MSI-4060',5,6,'8GB GDDR6 Ray Tracing Graphics Card Dual Fan','MSI GeForce RTX 4060 Ventus 2X 8GB OC',1,105000.00,119500.00,8.00,3.00,0,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(15,1,'890100100015','GPU-ASU-3060',1,6,'12GB GDDR6 PCIe 4.0 Graphics Card','ASUS Dual GeForce RTX 3060 V2 12GB',1,92000.00,106000.00,7.00,3.00,0,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(16,1,'890100100016','PER-LOG-G502',9,7,'25K DPI HERO Sensor, 11 Programmable Buttons, Tunable Weights','Logitech G502 HERO Gaming Mouse',3,14500.00,18500.00,20.00,3.00,0,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(17,1,'890100100017','PER-LOG-K380',9,7,'Compact Wireless Keyboard for Windows, Mac & Tablets','Logitech K380 Multi-Device Bluetooth Keyboard',3,10500.00,13800.00,24.00,3.00,0,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(18,1,'890100100018','PER-HP-HS100',3,7,'Over-ear Noise-Cancelling Mic Headset with 3.5mm + USB LED','HP H120 Stereo Gaming Headset',3,4200.00,5800.00,30.00,3.00,0,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(19,1,'890100100019','NET-TPL-AX23',10,8,'Dual-Band Gigabit Wi-Fi 6 Wireless Router','TP-Link Archer AX23 AX1800 Wi-Fi 6 Router',4,16800.00,21500.00,18.00,3.00,0,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(20,1,'890100100020','UPS-TPL-1200',10,8,'1200VA / 720W Backup UPS with AVR & Dual Outlets','Prolink/TP-Link 1200VA Line-Interactive UPS',4,19500.00,24500.00,13.00,3.00,0,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(13124,2,'890100100001','LAP-ASU-VB15',156,1007,'15.6\" FHD, Intel Core i5 13th Gen, 16GB DDR4, 512GB NVMe SSD','ASUS VivoBook 15 i5-1335U 16GB 512GB',171,185000.00,215000.00,3.00,3.00,0,'active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(13125,2,'890100100002','LAP-DEL-INS15',158,1007,'15.6\" FHD 120Hz, Intel Core i7 13th Gen, 16GB RAM, 512GB SSD','Dell Inspiron 3530 i7-1355U 16GB 512GB',171,235000.00,269000.00,2.00,3.00,0,'active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(13126,2,'890100100003','LAP-HP-VIC15',159,1007,'15.6\" 144Hz, AMD Ryzen 5 7535HS, 16GB DDR5, RTX 3050 6GB','HP Victus 15 Ryzen 5 RTX 3050 Gaming',172,265000.00,299000.00,2.00,3.00,0,'active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(13127,2,'890100100004','LAP-LEN-TP14',161,1007,'14\" WUXGA Business Laptop, Intel Core i5, 16GB RAM, 512GB SSD','Lenovo ThinkPad E14 Gen 5 i5 16GB',171,220000.00,255000.00,2.00,3.00,0,'active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(13128,2,'890100100005','DSK-CUR-PRO1',156,1005,'Custom Workstation: Core i7-14700, 32GB DDR5, 1TB Gen4 NVMe','Curtiss Pro Workstation i7 / 32GB / 1TB',171,310000.00,355000.00,1.00,3.00,0,'active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(13129,2,'890100100006','MON-DEL-24FHD',158,1008,'24\" 1920x1080 75Hz Anti-Glare Monitor with HDMI & VGA','Dell SE2422H 24\" Full HD IPS Monitor',172,36000.00,43500.00,4.00,3.00,0,'active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(13130,2,'890100100007','MON-MSI-27G',163,1008,'27\" FHD 1ms 180Hz G-Sync Compatible Gaming Display','MSI G274F 27\" 180Hz Rapid IPS Gaming Monitor',172,64000.00,74500.00,2.00,3.00,0,'active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(13131,2,'890100100008','CPU-INT-14600K',160,1011,'LGA1700 14th Gen Unlocked Desktop Processor up to 5.3GHz','Intel Core i5-14600K 14-Core Processor',171,88000.00,99500.00,3.00,3.00,0,'active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(13132,2,'890100100009','CPU-AMD-7600X',155,1011,'Socket AM5 12-Thread Unlocked Desktop CPU up to 5.3GHz','AMD Ryzen 5 7600X 6-Core AM5 Processor',171,72000.00,82500.00,2.00,3.00,0,'active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(13133,2,'890100100010','MB-ASU-B760M',156,1011,'LGA1700 Micro-ATX DDR5 Motherboard with Dual M.2 & WiFi 6','ASUS PRIME B760M-A WiFi D5 Motherboard',171,48000.00,56000.00,2.00,3.00,0,'active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(13134,2,'890100100011','RAM-COR-16D5',157,1012,'Single Stick 16GB DDR5 Desktop Memory Module','Corsair Vengeance 16GB DDR5 5200MHz',172,16500.00,21000.00,6.00,3.00,0,'active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(13135,2,'890100100012','SSD-COR-1TB',157,1012,'PCIe Gen4 x4 NVMe M.2 Solid State Drive (5000MB/s)','Corsair MP600 Core XT 1TB NVMe M.2 SSD',172,22500.00,27500.00,5.00,3.00,0,'active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(13136,2,'890100100013','SSD-ASU-512',156,1012,'High-speed 512GB M.2 NVMe SSD for Laptops & Desktops','ASUS TUF 512GB NVMe M.2 Gen3 SSD',172,11500.00,14800.00,8.00,3.00,0,'active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(13137,2,'890100100014','GPU-MSI-4060',163,1006,'8GB GDDR6 Ray Tracing Graphics Card Dual Fan','MSI GeForce RTX 4060 Ventus 2X 8GB OC',171,105000.00,119500.00,2.00,3.00,0,'active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(13138,2,'890100100015','GPU-ASU-3060',156,1006,'12GB GDDR6 PCIe 4.0 Graphics Card','ASUS Dual GeForce RTX 3060 V2 12GB',171,92000.00,106000.00,2.00,3.00,0,'active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(13139,2,'890100100016','PER-LOG-G502',162,1010,'25K DPI HERO Sensor, 11 Programmable Buttons, Tunable Weights','Logitech G502 HERO Gaming Mouse',173,14500.00,18500.00,5.00,3.00,0,'active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(13140,2,'890100100017','PER-LOG-K380',162,1010,'Compact Wireless Keyboard for Windows, Mac & Tablets','Logitech K380 Multi-Device Bluetooth Keyboard',173,10500.00,13800.00,6.00,3.00,0,'active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(13141,2,'890100100018','PER-HP-HS100',159,1010,'Over-ear Noise-Cancelling Mic Headset with 3.5mm + USB LED','HP H120 Stereo Gaming Headset',173,4200.00,5800.00,8.00,3.00,0,'active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(13142,2,'890100100019','NET-TPL-AX23',164,1009,'Dual-Band Gigabit Wi-Fi 6 Wireless Router','TP-Link Archer AX23 AX1800 Wi-Fi 6 Router',174,16800.00,21500.00,4.00,3.00,0,'active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(13143,2,'890100100020','UPS-TPL-1200',164,1009,'1200VA / 720W Backup UPS with AVR & Dual Outlets','Prolink/TP-Link 1200VA Line-Interactive UPS',174,19500.00,24500.00,3.00,3.00,0,'active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL);
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purchase_order_items`
--

DROP TABLE IF EXISTS `purchase_order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `purchase_order_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `po_id` int(10) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `quantity` decimal(12,2) NOT NULL DEFAULT 0.00,
  `received_quantity` decimal(12,2) NOT NULL DEFAULT 0.00,
  `unit_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `selling_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `line_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_poi_po` (`po_id`),
  KEY `idx_poi_product` (`product_id`),
  CONSTRAINT `fk_poi_po` FOREIGN KEY (`po_id`) REFERENCES `purchase_orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_poi_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchase_order_items`
--

LOCK TABLES `purchase_order_items` WRITE;
/*!40000 ALTER TABLE `purchase_order_items` DISABLE KEYS */;
INSERT INTO `purchase_order_items` VALUES (1,1,1,2.00,2.00,185000.00,215000.00,370000.00),(2,2,6,4.00,0.00,36000.00,43500.00,144000.00),(3,2,12,6.00,0.00,22500.00,27500.00,135000.00),(4,2,18,2.00,0.00,4500.00,5800.00,9000.00);
/*!40000 ALTER TABLE `purchase_order_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purchase_orders`
--

DROP TABLE IF EXISTS `purchase_orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `purchase_orders` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `po_number` varchar(50) NOT NULL,
  `supplier_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `order_date` date NOT NULL,
  `expected_date` date DEFAULT NULL,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `net_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `status` enum('Draft','Approved','Cancelled','Completed') NOT NULL DEFAULT 'Draft',
  `created_by` int(10) unsigned NOT NULL,
  `approved_by` int(10) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `po_number` (`po_number`),
  KEY `fk_po_created_by` (`created_by`),
  KEY `fk_po_approved_by` (`approved_by`),
  KEY `idx_po_supplier` (`supplier_id`),
  KEY `idx_po_branch` (`branch_id`),
  KEY `idx_po_status` (`status`),
  KEY `idx_po_deleted_at` (`deleted_at`),
  KEY `idx_po_br_del_id` (`branch_id`,`deleted_at`,`id`),
  KEY `idx_po_br_del_status` (`branch_id`,`deleted_at`,`status`),
  KEY `idx_po_br_del_supp` (`branch_id`,`deleted_at`,`supplier_id`),
  CONSTRAINT `fk_po_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_po_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `fk_po_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_po_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchase_orders`
--

LOCK TABLES `purchase_orders` WRITE;
/*!40000 ALTER TABLE `purchase_orders` DISABLE KEYS */;
INSERT INTO `purchase_orders` VALUES (1,'PO-2026-0001',1,1,'2026-12-01','2026-12-04',370000.00,0.00,370000.00,'ASUS VivoBook 15 restock order','',1,1,'2026-12-01 09:30:00','2026-12-10 22:07:45','2026-12-10 22:07:45',NULL),(2,'PO-2026-0002',2,1,'2026-12-09','2026-12-14',288000.00,0.00,288000.00,'Monitors & NVMe SSD upcoming shipment','Approved',1,1,'2026-12-09 11:00:00','2026-12-10 22:07:45','2026-12-10 22:07:45',NULL);
/*!40000 ALTER TABLE `purchase_orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `refunds`
--

DROP TABLE IF EXISTS `refunds`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `refunds` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sales_return_id` bigint(20) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `bank_account_id` int(10) unsigned DEFAULT NULL,
  `customer_id` int(10) unsigned DEFAULT NULL,
  `refund_method` varchar(50) NOT NULL DEFAULT 'cash',
  `amount` decimal(12,2) NOT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `replacement_voucher_id` int(10) DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `branch_id` (`branch_id`),
  KEY `customer_id` (`customer_id`),
  KEY `created_by` (`created_by`),
  KEY `idx_refund_return` (`sales_return_id`),
  KEY `idx_refund_method` (`refund_method`),
  KEY `bank_account_id` (`bank_account_id`),
  CONSTRAINT `refunds_ibfk_1` FOREIGN KEY (`sales_return_id`) REFERENCES `sales_returns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `refunds_ibfk_2` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `refunds_ibfk_3` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  CONSTRAINT `refunds_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `refunds_ibfk_5` FOREIGN KEY (`bank_account_id`) REFERENCES `bank_accounts` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `refunds`
--

LOCK TABLES `refunds` WRITE;
/*!40000 ALTER TABLE `refunds` DISABLE KEYS */;
/*!40000 ALTER TABLE `refunds` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `role_permissions`
--

DROP TABLE IF EXISTS `role_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `role_permissions` (
  `role_id` int(10) unsigned NOT NULL,
  `permission_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`permission_id`),
  KEY `fk_rp_permission` (`permission_id`),
  CONSTRAINT `fk_rp_permission` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `role_permissions`
--

LOCK TABLES `role_permissions` WRITE;
/*!40000 ALTER TABLE `role_permissions` DISABLE KEYS */;
INSERT INTO `role_permissions` VALUES (1,1),(1,2),(1,3),(1,4),(1,5),(1,6),(1,7),(1,8),(1,9),(1,10),(1,11),(1,12),(1,13),(1,14),(1,15),(1,16),(1,17),(1,18),(1,19),(1,20),(1,21),(1,22),(1,23),(1,24),(1,25),(1,26),(1,27),(1,28),(1,29),(1,30),(1,31),(1,32),(1,33),(1,34),(1,35),(1,36),(1,37),(1,38),(1,39),(1,40),(1,41),(1,42),(1,43),(1,44),(1,45),(1,46),(1,47),(1,48),(1,49),(1,50),(1,51),(1,52),(1,53),(1,54),(1,55),(1,56),(1,57),(1,58),(1,59),(1,60),(1,61),(1,62),(1,63),(1,64),(1,65),(1,66),(1,67),(1,68),(1,69),(1,70),(1,71),(1,72),(1,73),(1,74),(1,75),(1,76),(1,77),(1,78),(1,79),(1,80),(1,81),(1,82),(1,83),(1,84),(1,85),(1,86),(1,87),(1,88),(1,89),(1,90),(1,91),(1,92),(1,93),(1,94),(1,95),(1,96),(1,97),(1,98),(1,99),(1,100),(1,101),(1,129),(1,130),(1,131),(1,132),(1,133),(1,138),(1,139),(1,140),(2,1),(2,2),(2,3),(2,4),(2,5),(2,6),(2,7),(2,8),(2,9),(2,10),(2,11),(2,12),(2,13),(2,14),(2,15),(2,16),(2,17),(2,18),(2,19),(2,20),(2,21),(2,22),(2,23),(2,24),(2,25),(2,26),(2,27),(2,28),(2,29),(2,30),(2,31),(2,32),(2,33),(2,34),(2,35),(2,36),(2,37),(2,38),(2,39),(2,40),(2,41),(2,42),(2,43),(2,44),(2,45),(2,46),(2,47),(2,48),(2,49),(2,50),(2,51),(2,52),(2,53),(2,54),(2,55),(2,56),(2,57),(2,58),(2,59),(2,60),(2,61),(2,62),(2,63),(2,64),(2,65),(2,66),(2,67),(2,68),(2,69),(2,70),(2,71),(2,72),(2,73),(2,74),(2,75),(2,76),(2,77),(2,78),(2,79),(2,80),(2,81),(2,82),(2,83),(2,84),(2,85),(2,86),(2,87),(2,88),(2,89),(2,90),(2,91),(2,92),(2,93),(2,94),(2,95),(2,96),(2,97),(2,98),(2,99),(2,100),(2,101),(2,102),(2,103),(2,104),(2,105),(2,106),(2,107),(2,108),(2,109),(2,110),(2,111),(2,112),(2,113),(2,114),(2,115),(2,116),(2,117),(2,118),(2,119),(2,120),(2,121),(2,122),(2,123),(2,124),(2,125),(2,126),(2,127),(2,128),(2,129),(2,130),(2,131),(2,132),(2,133),(2,138),(2,139),(2,140),(3,1),(3,2),(3,4),(3,6),(3,9),(3,10),(3,11),(3,12),(3,13),(3,14),(3,15),(3,16),(3,17),(3,18),(3,19),(3,20),(3,21),(3,22),(3,23),(3,24),(3,25),(3,26),(3,27),(3,28),(3,29),(3,30),(3,31),(3,32),(3,33),(3,34),(3,35),(3,36),(3,37),(3,38),(3,39),(3,40),(3,41),(3,42),(3,43),(3,44),(3,45),(3,46),(3,47),(3,48),(3,49),(3,50),(3,51),(3,52),(3,53),(3,54),(3,55),(3,56),(3,57),(3,58),(3,59),(3,60),(3,61),(3,62),(3,63),(3,64),(3,65),(3,66),(3,67),(3,68),(3,69),(3,70),(3,71),(3,72),(3,73),(3,74),(3,75),(3,76),(3,77),(3,78),(3,79),(3,81),(3,82),(3,83),(3,84),(3,85),(3,86),(3,87),(3,88),(3,89),(3,90),(3,91),(3,92),(3,93),(3,94),(3,95),(3,97),(3,99),(3,100),(3,101),(3,102),(3,103),(3,104),(3,105),(3,106),(3,108),(3,110),(3,113),(3,114),(3,116),(3,117),(3,118),(3,119),(3,120),(3,122),(3,123),(3,124),(3,129),(3,130),(3,132),(4,12),(4,25),(4,26),(4,27),(4,28),(4,29),(4,30),(4,31),(4,32),(4,35),(4,36),(4,37),(4,38),(4,39),(4,40),(5,1),(5,6),(5,8),(5,9),(5,16),(5,18),(5,19),(5,22),(5,25),(5,26),(5,28),(5,29),(5,30),(5,33),(5,36),(5,40),(5,41),(5,42),(5,43),(5,44),(5,45),(5,46),(5,47),(5,48),(5,49),(5,50),(5,51),(5,52),(5,53),(5,54),(5,55),(5,56),(5,57),(5,58),(5,59),(5,60),(5,61),(5,62),(5,63),(5,64),(5,65),(5,66),(5,67),(5,68),(5,69),(5,70),(5,71),(5,72),(5,73),(5,74),(5,75),(5,76),(5,77),(5,78),(5,79),(5,80),(5,81),(5,82),(5,83),(5,84),(5,85),(5,86),(5,138),(5,139),(5,140),(6,1),(6,9),(6,16),(6,19),(6,22),(6,25),(6,79),(6,81);
/*!40000 ALTER TABLE `role_permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `code` varchar(30) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'Super Admin','super_admin','System owner & developer account with unrestricted global access','2026-10-01 18:51:44','2026-10-01 18:51:44'),(2,'Admin','admin','Shop owner with multi-branch management capabilities','2026-10-01 18:51:44','2026-10-01 18:51:44'),(3,'Manager','manager','Branch manager with branch-level operational control','2026-10-01 18:51:44','2026-10-01 18:51:44'),(4,'Cashier','cashier','POS billing operator with terminal transaction access','2026-10-01 18:51:44','2026-10-01 18:51:44'),(5,'Accountant','accountant','Financial and ledger record manager','2026-10-01 18:51:44','2026-10-01 18:51:44'),(6,'Special User','special_user','Restricted view user with configurable visibility percentages','2026-10-01 18:51:44','2026-10-01 18:51:44');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sale_discounts`
--

DROP TABLE IF EXISTS `sale_discounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sale_discounts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sale_id` bigint(20) unsigned NOT NULL,
  `sale_item_id` bigint(20) unsigned DEFAULT NULL COMMENT 'NULL for invoice-level discount',
  `rule_id` int(10) unsigned DEFAULT NULL,
  `coupon_code` varchar(50) DEFAULT NULL,
  `discount_name` varchar(150) NOT NULL,
  `rule_type` varchar(50) NOT NULL,
  `discount_mode` varchar(50) NOT NULL,
  `discount_rate` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sd_sale` (`sale_id`),
  KEY `idx_sd_item` (`sale_item_id`),
  KEY `idx_sd_rule` (`rule_id`),
  KEY `idx_sd_coupon` (`coupon_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sale_discounts`
--

LOCK TABLES `sale_discounts` WRITE;
/*!40000 ALTER TABLE `sale_discounts` DISABLE KEYS */;
/*!40000 ALTER TABLE `sale_discounts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sale_item_lots`
--

DROP TABLE IF EXISTS `sale_item_lots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sale_item_lots` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sale_item_id` bigint(20) unsigned NOT NULL,
  `sale_id` bigint(20) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `lot_id` int(10) unsigned NOT NULL,
  `quantity` decimal(12,2) NOT NULL,
  `unit_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sil_sale_item` (`sale_item_id`),
  KEY `idx_sil_sale` (`sale_id`),
  KEY `idx_sil_lot` (`lot_id`),
  KEY `idx_sil_product` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sale_item_lots`
--

LOCK TABLES `sale_item_lots` WRITE;
/*!40000 ALTER TABLE `sale_item_lots` DISABLE KEYS */;
/*!40000 ALTER TABLE `sale_item_lots` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sale_items`
--

DROP TABLE IF EXISTS `sale_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sale_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sale_id` bigint(20) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `lot_id` int(10) unsigned NOT NULL,
  `quantity` decimal(12,2) NOT NULL DEFAULT 1.00,
  `original_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `unit_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `unit_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_type` varchar(20) DEFAULT NULL,
  `discount_value` varchar(50) DEFAULT NULL,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `applied_rule_id` int(10) unsigned DEFAULT NULL,
  `promo_discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `promo_name` varchar(150) DEFAULT NULL,
  `line_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `line_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `is_gift_card` tinyint(1) NOT NULL DEFAULT 0,
  `gift_card_code` varchar(100) DEFAULT NULL,
  `gift_card_expiry` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_si_sale` (`sale_id`),
  KEY `idx_si_product` (`product_id`),
  KEY `idx_si_lot` (`lot_id`),
  KEY `idx_si_sale_lot` (`sale_id`,`lot_id`),
  KEY `idx_si_gift_card` (`is_gift_card`,`gift_card_code`),
  CONSTRAINT `fk_si_lot` FOREIGN KEY (`lot_id`) REFERENCES `product_lots` (`id`),
  CONSTRAINT `fk_si_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `fk_si_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10818 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sale_items`
--

LOCK TABLES `sale_items` WRITE;
/*!40000 ALTER TABLE `sale_items` DISABLE KEYS */;
INSERT INTO `sale_items` VALUES (10780,1,1,13871,1.00,215000.00,215000.00,185000.00,NULL,NULL,0.00,NULL,0.00,NULL,215000.00,185000.00,0,NULL,NULL),(10781,2,11,13891,1.00,21000.00,21000.00,16500.00,NULL,NULL,0.00,NULL,0.00,NULL,21000.00,16500.00,0,NULL,NULL),(10782,2,16,13901,1.00,18500.00,18500.00,14500.00,NULL,NULL,0.00,NULL,0.00,NULL,18500.00,14500.00,0,NULL,NULL),(10783,3,6,13881,1.00,43500.00,43500.00,36000.00,NULL,NULL,0.00,NULL,0.00,NULL,43500.00,36000.00,0,NULL,NULL),(10784,3,19,13907,1.00,21500.00,21500.00,16800.00,NULL,NULL,0.00,NULL,0.00,NULL,21500.00,16800.00,0,NULL,NULL),(10785,4,14,13897,1.00,119500.00,119500.00,105000.00,NULL,NULL,0.00,NULL,0.00,NULL,119500.00,105000.00,0,NULL,NULL),(10786,5,6,13881,1.00,43500.00,43500.00,36000.00,NULL,NULL,0.00,NULL,0.00,NULL,43500.00,36000.00,0,NULL,NULL),(10787,5,16,13901,1.00,18500.00,18500.00,14500.00,NULL,NULL,0.00,NULL,0.00,NULL,18500.00,14500.00,0,NULL,NULL),(10788,6,13,13895,2.00,14800.00,14800.00,11500.00,NULL,NULL,0.00,NULL,0.00,NULL,29600.00,23000.00,0,NULL,NULL),(10789,6,18,13905,1.00,5800.00,5800.00,4200.00,NULL,NULL,0.00,NULL,0.00,NULL,5800.00,4200.00,0,NULL,NULL),(10790,7,2,13873,1.00,269000.00,269000.00,235000.00,NULL,NULL,0.00,NULL,0.00,NULL,269000.00,235000.00,0,NULL,NULL),(10791,8,13142,13908,1.00,21500.00,21500.00,16800.00,NULL,NULL,0.00,NULL,0.00,NULL,21500.00,16800.00,0,NULL,NULL),(10792,8,13140,13904,1.00,13800.00,13800.00,10500.00,NULL,NULL,0.00,NULL,0.00,NULL,13800.00,10500.00,0,NULL,NULL),(10793,9,11,13891,2.00,21000.00,21000.00,16500.00,NULL,NULL,0.00,NULL,0.00,NULL,42000.00,33000.00,0,NULL,NULL),(10794,10,4,13877,1.00,255000.00,255000.00,220000.00,NULL,NULL,0.00,NULL,0.00,NULL,255000.00,220000.00,0,NULL,NULL),(10795,10,6,13881,1.00,43500.00,43500.00,36000.00,NULL,NULL,0.00,NULL,0.00,NULL,43500.00,36000.00,0,NULL,NULL),(10796,11,20,13909,1.00,24500.00,24500.00,19500.00,NULL,NULL,0.00,NULL,0.00,NULL,24500.00,19500.00,0,NULL,NULL),(10797,11,18,13905,2.00,5800.00,5800.00,4200.00,NULL,NULL,0.00,NULL,0.00,NULL,11600.00,8400.00,0,NULL,NULL),(10798,12,13126,13876,1.00,299000.00,299000.00,265000.00,NULL,NULL,0.00,NULL,0.00,NULL,299000.00,265000.00,0,NULL,NULL),(10799,13,12,13893,1.00,27500.00,27500.00,22500.00,NULL,NULL,0.00,NULL,0.00,NULL,27500.00,22500.00,0,NULL,NULL),(10800,13,16,13901,1.00,18500.00,18500.00,14500.00,NULL,NULL,0.00,NULL,0.00,NULL,18500.00,14500.00,0,NULL,NULL),(10801,14,7,13883,1.00,74500.00,74500.00,64000.00,NULL,NULL,0.00,NULL,0.00,NULL,74500.00,64000.00,0,NULL,NULL),(10802,15,17,13903,1.00,13800.00,13800.00,10500.00,NULL,NULL,0.00,NULL,0.00,NULL,13800.00,10500.00,0,NULL,NULL),(10803,15,18,13905,1.00,5800.00,5800.00,4200.00,NULL,NULL,0.00,NULL,0.00,NULL,5800.00,4200.00,0,NULL,NULL),(10804,16,8,13885,1.00,99500.00,99500.00,88000.00,NULL,NULL,0.00,NULL,0.00,NULL,99500.00,88000.00,0,NULL,NULL),(10805,16,10,13889,1.00,56000.00,56000.00,48000.00,NULL,NULL,0.00,NULL,0.00,NULL,56000.00,48000.00,0,NULL,NULL),(10806,17,13136,13896,1.00,14800.00,14800.00,11500.00,NULL,NULL,0.00,NULL,0.00,NULL,14800.00,11500.00,0,NULL,NULL),(10807,17,13142,13908,1.00,21500.00,21500.00,16800.00,NULL,NULL,0.00,NULL,0.00,NULL,21500.00,16800.00,0,NULL,NULL),(10808,18,15,13899,1.00,106000.00,106000.00,92000.00,NULL,NULL,0.00,NULL,0.00,NULL,106000.00,92000.00,0,NULL,NULL),(10809,19,11,13891,1.00,21000.00,21000.00,16500.00,NULL,NULL,0.00,NULL,0.00,NULL,21000.00,16500.00,0,NULL,NULL),(10810,19,12,13893,1.00,27500.00,27500.00,22500.00,NULL,NULL,0.00,NULL,0.00,NULL,27500.00,22500.00,0,NULL,NULL),(10811,20,5,13879,1.00,355000.00,355000.00,310000.00,NULL,NULL,0.00,NULL,0.00,NULL,355000.00,310000.00,0,NULL,NULL),(10812,21,1,13871,1.00,215000.00,215000.00,185000.00,NULL,NULL,0.00,NULL,0.00,NULL,215000.00,185000.00,0,NULL,NULL),(10813,22,13139,13902,1.00,18500.00,18500.00,14500.00,NULL,NULL,0.00,NULL,0.00,NULL,18500.00,14500.00,0,NULL,NULL),(10814,22,13143,13910,1.00,24500.00,24500.00,19500.00,NULL,NULL,0.00,NULL,0.00,NULL,24500.00,19500.00,0,NULL,NULL),(10815,23,9,13887,1.00,82500.00,82500.00,72000.00,NULL,NULL,0.00,NULL,0.00,NULL,82500.00,72000.00,0,NULL,NULL),(10816,24,6,13881,2.00,43500.00,43500.00,36000.00,NULL,NULL,0.00,NULL,0.00,NULL,87000.00,72000.00,0,NULL,NULL),(10817,24,19,13907,1.00,21500.00,21500.00,16800.00,NULL,NULL,0.00,NULL,0.00,NULL,21500.00,16800.00,0,NULL,NULL);
/*!40000 ALTER TABLE `sale_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales`
--

DROP TABLE IF EXISTS `sales`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sales` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `invoice_no` varchar(50) NOT NULL,
  `offline_uuid` varchar(64) DEFAULT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `customer_id` int(10) unsigned NOT NULL,
  `sales_rep_id` int(10) unsigned DEFAULT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_type` varchar(20) DEFAULT NULL,
  `discount_value` varchar(50) DEFAULT NULL,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `promo_discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `roundup_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('draft','held','completed','cancelled') NOT NULL DEFAULT 'draft',
  `started_at` datetime DEFAULT NULL,
  `ended_at` datetime DEFAULT NULL,
  `held_at` datetime DEFAULT NULL,
  `held_notes` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_no` (`invoice_no`),
  UNIQUE KEY `offline_uuid` (`offline_uuid`),
  KEY `fk_sales_user` (`user_id`),
  KEY `idx_sales_invoice` (`invoice_no`),
  KEY `idx_sales_branch` (`branch_id`),
  KEY `idx_sales_customer` (`customer_id`),
  KEY `idx_sales_status` (`status`),
  KEY `idx_sales_created` (`created_at`),
  KEY `idx_sales_rep_id` (`sales_rep_id`),
  KEY `idx_sales_branch_status_id` (`branch_id`,`status`,`id`),
  KEY `idx_sales_branch_created` (`branch_id`,`created_at`,`id`),
  KEY `idx_sales_br_stat_date` (`branch_id`,`status`,`created_at`),
  CONSTRAINT `fk_sales_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `fk_sales_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  CONSTRAINT `fk_sales_rep` FOREIGN KEY (`sales_rep_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sales_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2064 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales`
--

LOCK TABLES `sales` WRITE;
/*!40000 ALTER TABLE `sales` DISABLE KEYS */;
INSERT INTO `sales` VALUES (1,'INV-2026-0001',NULL,1,2,NULL,1,215000.00,NULL,NULL,0.00,0.00,0.00,215000.00,185000.00,'completed','2026-12-06 11:15:00','2026-12-06 11:15:00',NULL,NULL,'2026-12-06 11:15:00','2026-12-10 21:55:19'),(2,'INV-2026-0002',NULL,1,1,NULL,1,39500.00,NULL,NULL,0.00,0.00,0.00,39500.00,31000.00,'completed','2026-12-07 15:40:00','2026-12-07 15:40:00',NULL,NULL,'2026-12-07 15:40:00','2026-12-10 21:55:19'),(3,'INV-2026-0003',NULL,1,4,NULL,1,65000.00,NULL,NULL,0.00,0.00,0.00,65000.00,52800.00,'completed','2026-12-08 10:20:00','2026-12-08 10:20:00',NULL,NULL,'2026-12-08 10:20:00','2026-12-10 21:55:19'),(4,'INV-2026-0004',NULL,1,5,NULL,1,119500.00,NULL,NULL,0.00,0.00,0.00,119500.00,105000.00,'completed','2026-12-09 16:05:00','2026-12-09 16:05:00',NULL,NULL,'2026-12-09 16:05:00','2026-12-10 21:55:19'),(5,'INV-2026-0005',NULL,1,2,1,1,62000.00,NULL,NULL,0.00,0.00,0.00,62000.00,50500.00,'completed','2026-11-12 10:15:00','2026-11-12 10:15:00',NULL,NULL,'2026-11-12 10:15:00','2026-12-10 22:30:59'),(6,'INV-2026-0006',NULL,1,1,1,1,35400.00,NULL,NULL,0.00,0.00,0.00,35400.00,27200.00,'completed','2026-11-14 14:20:00','2026-11-14 14:20:00',NULL,NULL,'2026-11-14 14:20:00','2026-12-10 22:30:59'),(7,'INV-2026-0007',NULL,1,3,1,1,269000.00,NULL,NULL,0.00,0.00,0.00,269000.00,235000.00,'completed','2026-11-16 11:45:00','2026-11-16 11:45:00',NULL,NULL,'2026-11-16 11:45:00','2026-12-10 22:30:59'),(8,'INV-2026-0008',NULL,2,6,1,1,35300.00,NULL,NULL,0.00,0.00,0.00,35300.00,27300.00,'completed','2026-11-18 16:10:00','2026-11-18 16:10:00',NULL,NULL,'2026-11-18 16:10:00','2026-12-10 22:30:59'),(9,'INV-2026-0009',NULL,1,5,1,1,42000.00,NULL,NULL,0.00,0.00,0.00,42000.00,33000.00,'completed','2026-11-20 09:50:00','2026-11-20 09:50:00',NULL,NULL,'2026-11-20 09:50:00','2026-12-10 22:30:59'),(10,'INV-2026-0010',NULL,1,4,1,1,298500.00,NULL,NULL,0.00,0.00,0.00,298500.00,256000.00,'completed','2026-11-22 15:30:00','2026-11-22 15:30:00',NULL,NULL,'2026-11-22 15:30:00','2026-12-10 22:30:59'),(11,'INV-2026-0011',NULL,1,1,1,1,36100.00,NULL,NULL,0.00,0.00,0.00,36100.00,27900.00,'completed','2026-11-24 13:15:00','2026-11-24 13:15:00',NULL,NULL,'2026-11-24 13:15:00','2026-12-10 22:30:59'),(12,'INV-2026-0012',NULL,2,6,1,1,299000.00,NULL,NULL,0.00,0.00,0.00,299000.00,265000.00,'completed','2026-11-26 17:05:00','2026-11-26 17:05:00',NULL,NULL,'2026-11-26 17:05:00','2026-12-10 22:30:59'),(13,'INV-2026-0013',NULL,1,2,1,1,46000.00,NULL,NULL,0.00,0.00,0.00,46000.00,37000.00,'completed','2026-11-28 12:40:00','2026-11-28 12:40:00',NULL,NULL,'2026-11-28 12:40:00','2026-12-10 22:30:59'),(14,'INV-2026-0014',NULL,1,3,1,1,74500.00,NULL,NULL,0.00,0.00,0.00,74500.00,64000.00,'completed','2026-11-30 15:20:00','2026-11-30 15:20:00',NULL,NULL,'2026-11-30 15:20:00','2026-12-10 22:30:59'),(15,'INV-2026-0015',NULL,1,1,1,1,19600.00,NULL,NULL,0.00,0.00,0.00,19600.00,14700.00,'completed','2026-12-01 10:30:00','2026-12-01 10:30:00',NULL,NULL,'2026-12-01 10:30:00','2026-12-10 22:30:59'),(16,'INV-2026-0016',NULL,1,5,1,1,155500.00,NULL,NULL,0.00,0.00,0.00,155500.00,136000.00,'completed','2026-12-02 14:55:00','2026-12-02 14:55:00',NULL,NULL,'2026-12-02 14:55:00','2026-12-10 22:30:59'),(17,'INV-2026-0017',NULL,2,6,1,1,36300.00,NULL,NULL,0.00,0.00,0.00,36300.00,28300.00,'completed','2026-12-03 11:25:00','2026-12-03 11:25:00',NULL,NULL,'2026-12-03 11:25:00','2026-12-10 22:30:59'),(18,'INV-2026-0018',NULL,1,2,1,1,106000.00,NULL,NULL,0.00,0.00,0.00,106000.00,92000.00,'completed','2026-12-04 16:45:00','2026-12-04 16:45:00',NULL,NULL,'2026-12-04 16:45:00','2026-12-10 22:30:59'),(19,'INV-2026-0019',NULL,1,1,1,1,48500.00,NULL,NULL,0.00,0.00,0.00,48500.00,39000.00,'completed','2026-12-05 13:05:00','2026-12-05 13:05:00',NULL,NULL,'2026-12-05 13:05:00','2026-12-10 22:30:59'),(20,'INV-2026-0020',NULL,1,4,1,1,355000.00,NULL,NULL,0.00,0.00,0.00,355000.00,310000.00,'completed','2026-12-06 09:40:00','2026-12-06 09:40:00',NULL,NULL,'2026-12-06 09:40:00','2026-12-10 22:30:59'),(21,'INV-2026-0021',NULL,1,3,1,1,215000.00,NULL,NULL,0.00,0.00,0.00,215000.00,185000.00,'completed','2026-12-07 17:30:00','2026-12-07 17:30:00',NULL,NULL,'2026-12-07 17:30:00','2026-12-10 22:30:59'),(22,'INV-2026-0022',NULL,2,6,1,1,43000.00,NULL,NULL,0.00,0.00,0.00,43000.00,34000.00,'completed','2026-12-08 14:10:00','2026-12-08 14:10:00',NULL,NULL,'2026-12-08 14:10:00','2026-12-10 22:30:59'),(23,'INV-2026-0023',NULL,1,1,1,1,82500.00,NULL,NULL,0.00,0.00,0.00,82500.00,72000.00,'completed','2026-12-09 11:50:00','2026-12-09 11:50:00',NULL,NULL,'2026-12-09 11:50:00','2026-12-10 22:30:59'),(24,'INV-2026-0024',NULL,1,2,1,1,108500.00,NULL,NULL,0.00,0.00,0.00,108500.00,88800.00,'completed','2026-12-10 10:05:00','2026-12-10 10:05:00',NULL,NULL,'2026-12-10 10:05:00','2026-12-10 22:30:59');
/*!40000 ALTER TABLE `sales` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales_return_items`
--

DROP TABLE IF EXISTS `sales_return_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sales_return_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sales_return_id` bigint(20) unsigned NOT NULL,
  `sale_item_id` bigint(20) unsigned DEFAULT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `lot_id` int(10) unsigned NOT NULL,
  `quantity` decimal(10,2) NOT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  `cost_price` decimal(12,2) NOT NULL,
  `total_amount` decimal(12,2) NOT NULL,
  `item_condition` enum('good','damaged') NOT NULL DEFAULT 'good',
  `reason` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `product_id` (`product_id`),
  KEY `lot_id` (`lot_id`),
  KEY `idx_sri_return` (`sales_return_id`),
  KEY `idx_sri_sale_item` (`sale_item_id`),
  CONSTRAINT `sales_return_items_ibfk_1` FOREIGN KEY (`sales_return_id`) REFERENCES `sales_returns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sales_return_items_ibfk_2` FOREIGN KEY (`sale_item_id`) REFERENCES `sale_items` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sales_return_items_ibfk_3` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `sales_return_items_ibfk_4` FOREIGN KEY (`lot_id`) REFERENCES `product_lots` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=102 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales_return_items`
--

LOCK TABLES `sales_return_items` WRITE;
/*!40000 ALTER TABLE `sales_return_items` DISABLE KEYS */;
INSERT INTO `sales_return_items` VALUES (101,1,10782,16,13901,1.00,18500.00,14500.00,18500.00,'','Unopened box return');
/*!40000 ALTER TABLE `sales_return_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales_returns`
--

DROP TABLE IF EXISTS `sales_returns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sales_returns` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `return_no` varchar(50) NOT NULL,
  `sale_id` bigint(20) unsigned DEFAULT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `customer_id` int(10) unsigned DEFAULT NULL,
  `return_type` enum('return_only','exchange') NOT NULL DEFAULT 'return_only',
  `total_return_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_exchange_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `net_difference` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` varchar(20) NOT NULL DEFAULT 'completed',
  `exchange_sale_id` bigint(20) unsigned DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `return_no` (`return_no`),
  KEY `exchange_sale_id` (`exchange_sale_id`),
  KEY `customer_id` (`customer_id`),
  KEY `created_by` (`created_by`),
  KEY `idx_return_no` (`return_no`),
  KEY `idx_return_sale` (`sale_id`),
  KEY `idx_return_branch` (`branch_id`),
  KEY `idx_returns_branch_id` (`branch_id`,`id`),
  KEY `idx_returns_branch_created` (`branch_id`,`created_at`,`id`),
  CONSTRAINT `sales_returns_ibfk_1` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sales_returns_ibfk_2` FOREIGN KEY (`exchange_sale_id`) REFERENCES `sales` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sales_returns_ibfk_3` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `sales_returns_ibfk_4` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  CONSTRAINT `sales_returns_ibfk_5` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=66 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales_returns`
--

LOCK TABLES `sales_returns` WRITE;
/*!40000 ALTER TABLE `sales_returns` DISABLE KEYS */;
INSERT INTO `sales_returns` VALUES (1,'RET-2026-0001',2,1,1,'',18500.00,0.00,-18500.00,'completed',NULL,'Customer upgraded to wireless mouse',1,'2026-12-10 22:07:45');
/*!40000 ALTER TABLE `sales_returns` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `shop_holidays`
--

DROP TABLE IF EXISTS `shop_holidays`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `shop_holidays` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `holiday_date` date NOT NULL,
  `title` varchar(150) NOT NULL,
  `holiday_type` enum('poya','public_holiday','mercantile','special') NOT NULL DEFAULT 'public_holiday',
  `branch_id` int(10) unsigned DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_date_branch` (`holiday_date`,`branch_id`),
  KEY `idx_holiday_date` (`holiday_date`)
) ENGINE=InnoDB AUTO_INCREMENT=84 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `shop_holidays`
--

LOCK TABLES `shop_holidays` WRITE;
/*!40000 ALTER TABLE `shop_holidays` DISABLE KEYS */;
/*!40000 ALTER TABLE `shop_holidays` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_adjustments`
--

DROP TABLE IF EXISTS `stock_adjustments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stock_adjustments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `adjustment_number` varchar(50) NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `lot_id` int(10) unsigned NOT NULL,
  `stock_before` decimal(12,2) DEFAULT NULL,
  `stock_after` decimal(12,2) DEFAULT NULL,
  `adjustment_type` enum('increase','decrease') NOT NULL,
  `quantity` decimal(12,2) NOT NULL,
  `cost` decimal(12,2) NOT NULL,
  `reason` varchar(255) NOT NULL,
  `notes` text DEFAULT NULL,
  `journal_entry_id` bigint(20) unsigned DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `adjustment_number` (`adjustment_number`),
  KEY `lot_id` (`lot_id`),
  KEY `created_by` (`created_by`),
  KEY `idx_sa_branch` (`branch_id`),
  KEY `idx_sa_product` (`product_id`),
  KEY `idx_sa_created_at` (`created_at`),
  KEY `idx_sa_branch_id` (`branch_id`,`id`),
  KEY `idx_sa_branch_type_id` (`branch_id`,`adjustment_type`,`id`),
  CONSTRAINT `stock_adjustments_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `stock_adjustments_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `stock_adjustments_ibfk_3` FOREIGN KEY (`lot_id`) REFERENCES `product_lots` (`id`),
  CONSTRAINT `stock_adjustments_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=52 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_adjustments`
--

LOCK TABLES `stock_adjustments` WRITE;
/*!40000 ALTER TABLE `stock_adjustments` DISABLE KEYS */;
INSERT INTO `stock_adjustments` VALUES (1,'ADJ-2026-0001',1,17,13903,18.00,17.00,'decrease',1.00,10500.00,'Damaged in showroom display','Keycap damaged during demo',9559,1,'2026-12-10 22:07:45');
/*!40000 ALTER TABLE `stock_adjustments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_audit_items`
--

DROP TABLE IF EXISTS `stock_audit_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stock_audit_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `audit_id` bigint(20) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `lot_id` int(10) unsigned NOT NULL,
  `expected_quantity` decimal(12,2) NOT NULL,
  `counted_quantity` decimal(12,2) NOT NULL,
  `variance_quantity` decimal(12,2) NOT NULL,
  `cost` decimal(12,2) NOT NULL,
  `notes` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lot_id` (`lot_id`),
  KEY `idx_sai_audit` (`audit_id`),
  KEY `idx_sai_product` (`product_id`),
  KEY `idx_sai_audit_id` (`audit_id`,`id`),
  CONSTRAINT `stock_audit_items_ibfk_1` FOREIGN KEY (`audit_id`) REFERENCES `stock_audits` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_audit_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `stock_audit_items_ibfk_3` FOREIGN KEY (`lot_id`) REFERENCES `product_lots` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_audit_items`
--

LOCK TABLES `stock_audit_items` WRITE;
/*!40000 ALTER TABLE `stock_audit_items` DISABLE KEYS */;
INSERT INTO `stock_audit_items` VALUES (1,1,12,13893,18.00,18.00,0.00,22500.00,'Matched'),(2,1,13,13895,25.00,25.00,0.00,11500.00,'Matched'),(3,1,16,13901,15.00,15.00,0.00,14500.00,'Matched');
/*!40000 ALTER TABLE `stock_audit_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_audits`
--

DROP TABLE IF EXISTS `stock_audits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stock_audits` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `audit_number` varchar(50) NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `audit_date` date NOT NULL,
  `status` enum('draft','counting','review','posted') NOT NULL DEFAULT 'draft',
  `notes` text DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `posted_by` int(10) unsigned DEFAULT NULL,
  `posted_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `audit_number` (`audit_number`),
  KEY `created_by` (`created_by`),
  KEY `posted_by` (`posted_by`),
  KEY `idx_aud_branch` (`branch_id`),
  KEY `idx_aud_status` (`status`),
  KEY `idx_aud_branch_status_id` (`branch_id`,`status`,`id`),
  KEY `idx_aud_branch_id` (`branch_id`,`id`),
  CONSTRAINT `stock_audits_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `stock_audits_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `stock_audits_ibfk_3` FOREIGN KEY (`posted_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_audits`
--

LOCK TABLES `stock_audits` WRITE;
/*!40000 ALTER TABLE `stock_audits` DISABLE KEYS */;
INSERT INTO `stock_audits` VALUES (1,'AUD-2026-0001',1,'2026-12-05','posted','Monthly SSD & Peripherals cycle count',1,1,'2026-12-05 18:00:00','2026-12-10 22:30:59');
/*!40000 ALTER TABLE `stock_audits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_issue_items`
--

DROP TABLE IF EXISTS `stock_issue_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stock_issue_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `stock_issue_id` bigint(20) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `lot_id` int(10) unsigned NOT NULL,
  `quantity` decimal(12,2) NOT NULL,
  `unit_cost` decimal(12,2) NOT NULL,
  `total_cost` decimal(12,2) NOT NULL,
  `stock_before` decimal(12,2) NOT NULL DEFAULT 0.00,
  `stock_after` decimal(12,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_issue_items_issue` (`stock_issue_id`),
  KEY `idx_issue_items_product` (`product_id`),
  KEY `idx_issue_items_lot` (`lot_id`),
  CONSTRAINT `fk_issue_items_issue` FOREIGN KEY (`stock_issue_id`) REFERENCES `stock_issues` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_issue_items`
--

LOCK TABLES `stock_issue_items` WRITE;
/*!40000 ALTER TABLE `stock_issue_items` DISABLE KEYS */;
INSERT INTO `stock_issue_items` VALUES (1,1,11,13891,1.00,16500.00,16500.00,20.00,19.00,'Test bench upgrade','2026-12-10 22:07:45');
/*!40000 ALTER TABLE `stock_issue_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_issues`
--

DROP TABLE IF EXISTS `stock_issues`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stock_issues` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `issue_number` varchar(50) NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `issue_date` date NOT NULL,
  `issue_type` enum('company_usage','owner_personal','staff_usage','other_internal') NOT NULL,
  `department` varchar(100) DEFAULT NULL,
  `recipient_name` varchar(100) DEFAULT NULL,
  `account_id` int(10) unsigned NOT NULL,
  `reason` varchar(255) NOT NULL,
  `notes` text DEFAULT NULL,
  `total_qty` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('confirmed','reversed') NOT NULL DEFAULT 'confirmed',
  `journal_entry_id` bigint(20) unsigned DEFAULT NULL,
  `reversal_journal_entry_id` bigint(20) unsigned DEFAULT NULL,
  `reversal_reason` varchar(255) DEFAULT NULL,
  `reversed_by` int(10) unsigned DEFAULT NULL,
  `reversed_at` datetime DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `approved_by` int(10) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `issue_number` (`issue_number`),
  KEY `idx_stock_issues_branch` (`branch_id`),
  KEY `idx_stock_issues_date` (`issue_date`),
  KEY `idx_stock_issues_type` (`issue_type`),
  KEY `idx_stock_issues_status` (`status`),
  KEY `idx_stock_issues_account` (`account_id`),
  KEY `idx_stock_issues_creator` (`created_by`),
  KEY `idx_stock_issues_journal` (`journal_entry_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_issues`
--

LOCK TABLES `stock_issues` WRITE;
/*!40000 ALTER TABLE `stock_issues` DISABLE KEYS */;
INSERT INTO `stock_issues` VALUES (1,'ISS-2026-0001',1,'2026-12-08','','Showroom Tech Desk','Kasun (Technician)',38,'Demo PC Upgrade','16GB DDR5 stick installed in showroom test bench',1.00,16500.00,'',9560,NULL,NULL,NULL,NULL,1,1,'2026-12-08 11:20:00','2026-12-10 22:07:45','2026-12-10 22:07:45');
/*!40000 ALTER TABLE `stock_issues` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_ledger`
--

DROP TABLE IF EXISTS `stock_ledger`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stock_ledger` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `branch_id` int(10) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `lot_id` int(10) unsigned DEFAULT NULL,
  `movement_type` enum('opening_stock','purchase_grn','sale','customer_return','supplier_return','transfer_in','transfer_out','adjustment','damage_wastage','stock_issue','stock_issue_reversal') NOT NULL,
  `quantity` decimal(12,2) NOT NULL,
  `balance_after` decimal(12,2) NOT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `user_id` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_sl_lot` (`lot_id`),
  KEY `idx_sl_branch` (`branch_id`),
  KEY `idx_sl_product` (`product_id`),
  KEY `idx_sl_movement` (`movement_type`),
  KEY `idx_sl_branch_prod` (`branch_id`,`product_id`,`id`),
  KEY `idx_sl_branch_mvt` (`branch_id`,`movement_type`,`id`),
  KEY `idx_sl_ref_mvt` (`reference_no`,`movement_type`),
  CONSTRAINT `fk_sl_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `fk_sl_lot` FOREIGN KEY (`lot_id`) REFERENCES `product_lots` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sl_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=22017 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_ledger`
--

LOCK TABLES `stock_ledger` WRITE;
/*!40000 ALTER TABLE `stock_ledger` DISABLE KEYS */;
INSERT INTO `stock_ledger` VALUES (21977,1,1,13871,'opening_stock',8.00,8.00,'OPEN-B1-1','Initial Demo Stock',1,'2026-12-10 21:55:19'),(21978,2,13124,13872,'opening_stock',3.00,3.00,'OPEN-B2-1','Initial Demo Stock',1,'2026-12-10 21:55:19'),(21979,1,2,13873,'opening_stock',5.00,5.00,'OPEN-B1-2','Initial Demo Stock',1,'2026-12-10 21:55:19'),(21980,2,13125,13874,'opening_stock',2.00,2.00,'OPEN-B2-2','Initial Demo Stock',1,'2026-12-10 21:55:19'),(21981,1,3,13875,'opening_stock',4.00,4.00,'OPEN-B1-3','Initial Demo Stock',1,'2026-12-10 21:55:19'),(21982,2,13126,13876,'opening_stock',2.00,2.00,'OPEN-B2-3','Initial Demo Stock',1,'2026-12-10 21:55:19'),(21983,1,4,13877,'opening_stock',6.00,6.00,'OPEN-B1-4','Initial Demo Stock',1,'2026-12-10 21:55:19'),(21984,2,13127,13878,'opening_stock',2.00,2.00,'OPEN-B2-4','Initial Demo Stock',1,'2026-12-10 21:55:19'),(21985,1,5,13879,'opening_stock',3.00,3.00,'OPEN-B1-5','Initial Demo Stock',1,'2026-12-10 21:55:19'),(21986,2,13128,13880,'opening_stock',1.00,1.00,'OPEN-B2-5','Initial Demo Stock',1,'2026-12-10 21:55:19'),(21987,1,6,13881,'opening_stock',12.00,12.00,'OPEN-B1-6','Initial Demo Stock',1,'2026-12-10 21:55:19'),(21988,2,13129,13882,'opening_stock',4.00,4.00,'OPEN-B2-6','Initial Demo Stock',1,'2026-12-10 21:55:19'),(21989,1,7,13883,'opening_stock',7.00,7.00,'OPEN-B1-7','Initial Demo Stock',1,'2026-12-10 21:55:19'),(21990,2,13130,13884,'opening_stock',2.00,2.00,'OPEN-B2-7','Initial Demo Stock',1,'2026-12-10 21:55:19'),(21991,1,8,13885,'opening_stock',10.00,10.00,'OPEN-B1-8','Initial Demo Stock',1,'2026-12-10 21:55:19'),(21992,2,13131,13886,'opening_stock',3.00,3.00,'OPEN-B2-8','Initial Demo Stock',1,'2026-12-10 21:55:19'),(21993,1,9,13887,'opening_stock',9.00,9.00,'OPEN-B1-9','Initial Demo Stock',1,'2026-12-10 21:55:19'),(21994,2,13132,13888,'opening_stock',2.00,2.00,'OPEN-B2-9','Initial Demo Stock',1,'2026-12-10 21:55:19'),(21995,1,10,13889,'opening_stock',8.00,8.00,'OPEN-B1-10','Initial Demo Stock',1,'2026-12-10 21:55:19'),(21996,2,13133,13890,'opening_stock',2.00,2.00,'OPEN-B2-10','Initial Demo Stock',1,'2026-12-10 21:55:19'),(21997,1,11,13891,'opening_stock',20.00,20.00,'OPEN-B1-11','Initial Demo Stock',1,'2026-12-10 21:55:19'),(21998,2,13134,13892,'opening_stock',6.00,6.00,'OPEN-B2-11','Initial Demo Stock',1,'2026-12-10 21:55:19'),(21999,1,12,13893,'opening_stock',18.00,18.00,'OPEN-B1-12','Initial Demo Stock',1,'2026-12-10 21:55:19'),(22000,2,13135,13894,'opening_stock',5.00,5.00,'OPEN-B2-12','Initial Demo Stock',1,'2026-12-10 21:55:19'),(22001,1,13,13895,'opening_stock',25.00,25.00,'OPEN-B1-13','Initial Demo Stock',1,'2026-12-10 21:55:19'),(22002,2,13136,13896,'opening_stock',8.00,8.00,'OPEN-B2-13','Initial Demo Stock',1,'2026-12-10 21:55:19'),(22003,1,14,13897,'opening_stock',6.00,6.00,'OPEN-B1-14','Initial Demo Stock',1,'2026-12-10 21:55:19'),(22004,2,13137,13898,'opening_stock',2.00,2.00,'OPEN-B2-14','Initial Demo Stock',1,'2026-12-10 21:55:19'),(22005,1,15,13899,'opening_stock',5.00,5.00,'OPEN-B1-15','Initial Demo Stock',1,'2026-12-10 21:55:19'),(22006,2,13138,13900,'opening_stock',2.00,2.00,'OPEN-B2-15','Initial Demo Stock',1,'2026-12-10 21:55:19'),(22007,1,16,13901,'opening_stock',15.00,15.00,'OPEN-B1-16','Initial Demo Stock',1,'2026-12-10 21:55:19'),(22008,2,13139,13902,'opening_stock',5.00,5.00,'OPEN-B2-16','Initial Demo Stock',1,'2026-12-10 21:55:19'),(22009,1,17,13903,'opening_stock',18.00,18.00,'OPEN-B1-17','Initial Demo Stock',1,'2026-12-10 21:55:19'),(22010,2,13140,13904,'opening_stock',6.00,6.00,'OPEN-B2-17','Initial Demo Stock',1,'2026-12-10 21:55:19'),(22011,1,18,13905,'opening_stock',22.00,22.00,'OPEN-B1-18','Initial Demo Stock',1,'2026-12-10 21:55:19'),(22012,2,13141,13906,'opening_stock',8.00,8.00,'OPEN-B2-18','Initial Demo Stock',1,'2026-12-10 21:55:19'),(22013,1,19,13907,'opening_stock',14.00,14.00,'OPEN-B1-19','Initial Demo Stock',1,'2026-12-10 21:55:19'),(22014,2,13142,13908,'opening_stock',4.00,4.00,'OPEN-B2-19','Initial Demo Stock',1,'2026-12-10 21:55:19'),(22015,1,20,13909,'opening_stock',10.00,10.00,'OPEN-B1-20','Initial Demo Stock',1,'2026-12-10 21:55:19'),(22016,2,13143,13910,'opening_stock',3.00,3.00,'OPEN-B2-20','Initial Demo Stock',1,'2026-12-10 21:55:19');
/*!40000 ALTER TABLE `stock_ledger` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_transfer_items`
--

DROP TABLE IF EXISTS `stock_transfer_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stock_transfer_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `transfer_id` bigint(20) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `dest_product_id` int(10) unsigned DEFAULT NULL,
  `source_lot_id` int(10) unsigned NOT NULL,
  `dest_lot_id` int(10) unsigned DEFAULT NULL,
  `quantity` decimal(12,2) NOT NULL,
  `cost` decimal(12,2) NOT NULL,
  `selling_price` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `source_lot_id` (`source_lot_id`),
  KEY `dest_lot_id` (`dest_lot_id`),
  KEY `idx_sti_transfer` (`transfer_id`),
  KEY `idx_sti_product` (`product_id`),
  KEY `idx_sti_dest_prod` (`dest_product_id`),
  CONSTRAINT `stock_transfer_items_ibfk_1` FOREIGN KEY (`transfer_id`) REFERENCES `stock_transfers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_transfer_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `stock_transfer_items_ibfk_3` FOREIGN KEY (`source_lot_id`) REFERENCES `product_lots` (`id`),
  CONSTRAINT `stock_transfer_items_ibfk_4` FOREIGN KEY (`dest_lot_id`) REFERENCES `product_lots` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_transfer_items`
--

LOCK TABLES `stock_transfer_items` WRITE;
/*!40000 ALTER TABLE `stock_transfer_items` DISABLE KEYS */;
INSERT INTO `stock_transfer_items` VALUES (1,1,13,13136,13895,13896,3.00,11500.00,14800.00);
/*!40000 ALTER TABLE `stock_transfer_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_transfers`
--

DROP TABLE IF EXISTS `stock_transfers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stock_transfers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `transfer_number` varchar(50) NOT NULL,
  `from_branch_id` int(10) unsigned NOT NULL,
  `to_branch_id` int(10) unsigned NOT NULL,
  `transfer_date` date NOT NULL,
  `status` enum('draft','sent','received','cancelled') NOT NULL DEFAULT 'draft',
  `notes` text DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `sent_by` int(10) unsigned DEFAULT NULL,
  `sent_at` datetime DEFAULT NULL,
  `received_by` int(10) unsigned DEFAULT NULL,
  `received_at` datetime DEFAULT NULL,
  `cancelled_by` int(10) unsigned DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `transfer_number` (`transfer_number`),
  KEY `created_by` (`created_by`),
  KEY `sent_by` (`sent_by`),
  KEY `received_by` (`received_by`),
  KEY `cancelled_by` (`cancelled_by`),
  KEY `idx_st_from` (`from_branch_id`),
  KEY `idx_st_to` (`to_branch_id`),
  KEY `idx_st_status` (`status`),
  KEY `idx_st_from_status_id` (`from_branch_id`,`status`,`id`),
  KEY `idx_st_to_status_id` (`to_branch_id`,`status`,`id`),
  CONSTRAINT `stock_transfers_ibfk_1` FOREIGN KEY (`from_branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `stock_transfers_ibfk_2` FOREIGN KEY (`to_branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `stock_transfers_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `stock_transfers_ibfk_4` FOREIGN KEY (`sent_by`) REFERENCES `users` (`id`),
  CONSTRAINT `stock_transfers_ibfk_5` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`),
  CONSTRAINT `stock_transfers_ibfk_6` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_transfers`
--

LOCK TABLES `stock_transfers` WRITE;
/*!40000 ALTER TABLE `stock_transfers` DISABLE KEYS */;
INSERT INTO `stock_transfers` VALUES (1,'TRF-2026-0001',1,2,'2026-12-06','received','Colombo branch SSD restock',1,1,'2026-12-06 10:00:00',1,'2026-12-06 16:30:00',NULL,NULL,'2026-12-10 22:07:45');
/*!40000 ALTER TABLE `stock_transfers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `supplier_cheques`
--

DROP TABLE IF EXISTS `supplier_cheques`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `supplier_cheques` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `supplier_payment_id` bigint(20) unsigned DEFAULT NULL,
  `supplier_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `cheque_number` varchar(100) NOT NULL,
  `cheque_date` date NOT NULL,
  `bank_name` varchar(100) NOT NULL,
  `bank_account_id` int(10) unsigned DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('pending','cleared','bounced','cancelled') NOT NULL DEFAULT 'pending',
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `cleared_at` datetime DEFAULT NULL,
  `cleared_by` int(10) unsigned DEFAULT NULL,
  `cleared_date` date DEFAULT NULL,
  `bank_ref` varchar(100) DEFAULT NULL,
  `bounced_at` datetime DEFAULT NULL,
  `bounced_by` int(10) unsigned DEFAULT NULL,
  `bounced_reason` varchar(255) DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `cancelled_by` int(10) unsigned DEFAULT NULL,
  `cancellation_reason` varchar(255) DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `journal_entry_id` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `supplier_payment_id` (`supplier_payment_id`),
  KEY `branch_id` (`branch_id`),
  KEY `created_by` (`created_by`),
  KEY `idx_cheque_supplier` (`supplier_id`),
  KEY `idx_cheque_status` (`status`),
  KEY `idx_sc_del_status_id` (`deleted_at`,`status`,`id`),
  KEY `idx_sc_del_branch_status` (`deleted_at`,`branch_id`,`status`),
  KEY `idx_sc_cheque_num` (`cheque_number`),
  KEY `idx_sc_cheque_date` (`cheque_date`),
  KEY `idx_sc_bank_chq` (`bank_account_id`,`cheque_number`),
  CONSTRAINT `supplier_cheques_ibfk_1` FOREIGN KEY (`supplier_payment_id`) REFERENCES `supplier_payments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `supplier_cheques_ibfk_2` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  CONSTRAINT `supplier_cheques_ibfk_3` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `supplier_cheques_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `supplier_cheques_ibfk_5` FOREIGN KEY (`bank_account_id`) REFERENCES `bank_accounts` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `supplier_cheques`
--

LOCK TABLES `supplier_cheques` WRITE;
/*!40000 ALTER TABLE `supplier_cheques` DISABLE KEYS */;
INSERT INTO `supplier_cheques` VALUES (1,1,3,1,'CHQ-900112','2026-12-20','Commercial Bank',1,70000.00,'',1,'2026-12-10 22:30:59',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `supplier_cheques` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `supplier_credit_settlements`
--

DROP TABLE IF EXISTS `supplier_credit_settlements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `supplier_credit_settlements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `settlement_number` varchar(50) NOT NULL,
  `supplier_credit_id` bigint(20) unsigned NOT NULL,
  `supplier_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `settlement_date` date NOT NULL,
  `settlement_type` enum('bank_refund','cash_refund','future_grn_offset') NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `bank_account_id` int(10) unsigned DEFAULT NULL,
  `target_grn_id` int(10) unsigned DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `journal_entry_id` bigint(20) unsigned DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `settlement_number` (`settlement_number`),
  KEY `bank_account_id` (`bank_account_id`),
  KEY `target_grn_id` (`target_grn_id`),
  KEY `created_by` (`created_by`),
  KEY `idx_scs_credit` (`supplier_credit_id`),
  KEY `idx_scs_supplier` (`supplier_id`),
  KEY `idx_scs_branch_credit` (`branch_id`,`supplier_credit_id`,`id`),
  CONSTRAINT `supplier_credit_settlements_ibfk_1` FOREIGN KEY (`supplier_credit_id`) REFERENCES `supplier_credits` (`id`),
  CONSTRAINT `supplier_credit_settlements_ibfk_2` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  CONSTRAINT `supplier_credit_settlements_ibfk_3` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `supplier_credit_settlements_ibfk_4` FOREIGN KEY (`bank_account_id`) REFERENCES `bank_accounts` (`id`),
  CONSTRAINT `supplier_credit_settlements_ibfk_5` FOREIGN KEY (`target_grn_id`) REFERENCES `grns` (`id`),
  CONSTRAINT `supplier_credit_settlements_ibfk_6` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `supplier_credit_settlements`
--

LOCK TABLES `supplier_credit_settlements` WRITE;
/*!40000 ALTER TABLE `supplier_credit_settlements` DISABLE KEYS */;
/*!40000 ALTER TABLE `supplier_credit_settlements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `supplier_credits`
--

DROP TABLE IF EXISTS `supplier_credits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `supplier_credits` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `credit_number` varchar(50) NOT NULL,
  `supplier_id` int(10) unsigned NOT NULL,
  `supplier_return_id` bigint(20) unsigned DEFAULT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `credit_date` date NOT NULL,
  `total_credit_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `remaining_credit_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('active','fully_settled','void') NOT NULL DEFAULT 'active',
  `notes` text DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `credit_number` (`credit_number`),
  KEY `supplier_return_id` (`supplier_return_id`),
  KEY `created_by` (`created_by`),
  KEY `idx_scrd_supplier` (`supplier_id`),
  KEY `idx_scrd_status` (`status`),
  KEY `idx_scrd_supp_status` (`supplier_id`,`status`),
  KEY `idx_scrd_branch_status` (`branch_id`,`status`,`id`),
  CONSTRAINT `supplier_credits_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  CONSTRAINT `supplier_credits_ibfk_2` FOREIGN KEY (`supplier_return_id`) REFERENCES `supplier_returns` (`id`) ON DELETE SET NULL,
  CONSTRAINT `supplier_credits_ibfk_3` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `supplier_credits_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `supplier_credits`
--

LOCK TABLES `supplier_credits` WRITE;
/*!40000 ALTER TABLE `supplier_credits` DISABLE KEYS */;
/*!40000 ALTER TABLE `supplier_credits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `supplier_opening_balances`
--

DROP TABLE IF EXISTS `supplier_opening_balances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `supplier_opening_balances` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `supplier_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL DEFAULT 1,
  `entry_date` date NOT NULL,
  `balance_type` enum('owe_supplier','supplier_owes_us') NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `paid_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `reference_no` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `journal_entry_id` bigint(20) unsigned DEFAULT NULL,
  `status` enum('posted','reversed') NOT NULL DEFAULT 'posted',
  `reversed_by` int(10) unsigned DEFAULT NULL,
  `reversed_at` datetime DEFAULT NULL,
  `reversal_notes` text DEFAULT NULL,
  `reversal_journal_id` bigint(20) unsigned DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `supplier_id` (`supplier_id`),
  KEY `branch_id` (`branch_id`),
  KEY `status` (`status`),
  KEY `idx_sob_supp_status` (`supplier_id`,`status`),
  KEY `idx_sob_supp_branch_status` (`supplier_id`,`branch_id`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `supplier_opening_balances`
--

LOCK TABLES `supplier_opening_balances` WRITE;
/*!40000 ALTER TABLE `supplier_opening_balances` DISABLE KEYS */;
/*!40000 ALTER TABLE `supplier_opening_balances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `supplier_payment_grns`
--

DROP TABLE IF EXISTS `supplier_payment_grns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `supplier_payment_grns` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `supplier_payment_id` bigint(20) unsigned NOT NULL,
  `grn_id` int(10) unsigned NOT NULL,
  `allocated_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_spg_payment` (`supplier_payment_id`),
  KEY `idx_spg_grn` (`grn_id`),
  CONSTRAINT `supplier_payment_grns_ibfk_1` FOREIGN KEY (`supplier_payment_id`) REFERENCES `supplier_payments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `supplier_payment_grns_ibfk_2` FOREIGN KEY (`grn_id`) REFERENCES `grns` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `supplier_payment_grns`
--

LOCK TABLES `supplier_payment_grns` WRITE;
/*!40000 ALTER TABLE `supplier_payment_grns` DISABLE KEYS */;
INSERT INTO `supplier_payment_grns` VALUES (22,1,2,75000.00);
/*!40000 ALTER TABLE `supplier_payment_grns` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `supplier_payments`
--

DROP TABLE IF EXISTS `supplier_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `supplier_payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `payment_no` varchar(50) NOT NULL,
  `supplier_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `bank_account_id` int(10) unsigned DEFAULT NULL,
  `payment_date` date NOT NULL,
  `payment_method` varchar(50) NOT NULL DEFAULT 'Cash in Hand',
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `reference_no` varchar(100) DEFAULT NULL,
  `bank_name` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `payment_no` (`payment_no`),
  KEY `created_by` (`created_by`),
  KEY `idx_sp_supplier` (`supplier_id`),
  KEY `idx_sp_branch` (`branch_id`),
  KEY `bank_account_id` (`bank_account_id`),
  CONSTRAINT `supplier_payments_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  CONSTRAINT `supplier_payments_ibfk_2` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `supplier_payments_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `supplier_payments_ibfk_4` FOREIGN KEY (`bank_account_id`) REFERENCES `bank_accounts` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `supplier_payments`
--

LOCK TABLES `supplier_payments` WRITE;
/*!40000 ALTER TABLE `supplier_payments` DISABLE KEYS */;
INSERT INTO `supplier_payments` VALUES (1,'SPAY-2026-0001',3,1,1,'2026-12-09','bank_transfer',75000.00,'FT-20261209-441','Commercial Bank','Partial settlement for GRN-2026-0002',1,'2026-12-10 22:07:45');
/*!40000 ALTER TABLE `supplier_payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `supplier_return_items`
--

DROP TABLE IF EXISTS `supplier_return_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `supplier_return_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `supplier_return_id` bigint(20) unsigned NOT NULL,
  `grn_item_id` bigint(20) unsigned DEFAULT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `lot_id` int(10) unsigned NOT NULL,
  `quantity` decimal(12,2) NOT NULL,
  `unit_cost` decimal(12,2) NOT NULL,
  `total_amount` decimal(12,2) NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lot_id` (`lot_id`),
  KEY `idx_srti_return` (`supplier_return_id`),
  KEY `idx_srti_product` (`product_id`),
  KEY `idx_srti_grn_item` (`grn_item_id`),
  CONSTRAINT `supplier_return_items_ibfk_1` FOREIGN KEY (`supplier_return_id`) REFERENCES `supplier_returns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `supplier_return_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `supplier_return_items_ibfk_3` FOREIGN KEY (`lot_id`) REFERENCES `product_lots` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `supplier_return_items`
--

LOCK TABLES `supplier_return_items` WRITE;
/*!40000 ALTER TABLE `supplier_return_items` DISABLE KEYS */;
INSERT INTO `supplier_return_items` VALUES (1,1,2,16,13901,1.00,14500.00,14500.00,'DOA sensor defect');
/*!40000 ALTER TABLE `supplier_return_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `supplier_returns`
--

DROP TABLE IF EXISTS `supplier_returns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `supplier_returns` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `return_number` varchar(50) NOT NULL,
  `supplier_id` int(10) unsigned NOT NULL,
  `grn_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `return_date` date NOT NULL,
  `total_return_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `applied_to_payable` decimal(12,2) NOT NULL DEFAULT 0.00,
  `credit_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `journal_entry_id` bigint(20) unsigned DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `return_number` (`return_number`),
  KEY `created_by` (`created_by`),
  KEY `idx_srtn_supplier` (`supplier_id`),
  KEY `idx_srtn_grn` (`grn_id`),
  KEY `idx_srtn_branch` (`branch_id`),
  KEY `idx_srtn_date` (`return_date`),
  KEY `idx_sret_branch_id` (`branch_id`,`id`),
  KEY `idx_sret_branch_supp` (`branch_id`,`supplier_id`,`id`),
  KEY `idx_sret_branch_date` (`branch_id`,`return_date`,`id`),
  CONSTRAINT `supplier_returns_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  CONSTRAINT `supplier_returns_ibfk_2` FOREIGN KEY (`grn_id`) REFERENCES `grns` (`id`),
  CONSTRAINT `supplier_returns_ibfk_3` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `supplier_returns_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `supplier_returns`
--

LOCK TABLES `supplier_returns` WRITE;
/*!40000 ALTER TABLE `supplier_returns` DISABLE KEYS */;
INSERT INTO `supplier_returns` VALUES (1,'SRET-2026-0001',3,2,1,'2026-12-08',14500.00,14500.00,0.00,'Factory DOA mouse returned to supplier',9596,1,'2026-12-10 22:30:59');
/*!40000 ALTER TABLE `supplier_returns` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `suppliers`
--

DROP TABLE IF EXISTS `suppliers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `suppliers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `branch_id` int(10) unsigned NOT NULL DEFAULT 1,
  `supplier_code` varchar(50) DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `whatsapp` varchar(30) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `bank_name` varchar(150) DEFAULT NULL,
  `bank_account_name` varchar(150) DEFAULT NULL,
  `bank_account_no` varchar(50) DEFAULT NULL,
  `bank_branch` varchar(150) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_suppliers_name` (`name`),
  KEY `idx_suppliers_status` (`status`),
  KEY `idx_supplier_code` (`supplier_code`),
  KEY `idx_suppliers_del_name` (`deleted_at`,`name`),
  KEY `idx_suppliers_del_status` (`deleted_at`,`status`),
  KEY `idx_suppliers_branch_name` (`branch_id`,`name`),
  KEY `idx_suppliers_branch_status` (`branch_id`,`status`),
  CONSTRAINT `fk_suppliers_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=175 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `suppliers`
--

LOCK TABLES `suppliers` WRITE;
/*!40000 ALTER TABLE `suppliers` DISABLE KEYS */;
INSERT INTO `suppliers` VALUES (1,1,'SUP-001','TechZone Distributors (Pvt) Ltd','0112456789','0772456789','No. 45, Unity Plaza, Colombo 04',NULL,NULL,NULL,NULL,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(2,1,'SUP-002','Lanka IT Wholesale','0112987654','0772987654','No. 120, Galle Road, Colombo 03',NULL,NULL,NULL,NULL,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(3,1,'SUP-003','Apex Peripherals LK','0372224455','0712224455','No. 18, Colombo Road, Kurunegala',NULL,NULL,NULL,NULL,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(4,1,'SUP-004','MetroLink Systems','0112556677','0765556677','No. 88, Union Place, Colombo 02',NULL,NULL,NULL,NULL,'active','2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(171,2,'B2-SUP-001','TechZone Distributors (Pvt) Ltd','0112456789','0772456789','No. 45, Unity Plaza, Colombo 04',NULL,NULL,NULL,NULL,'active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(172,2,'B2-SUP-002','Lanka IT Wholesale','0112987654','0772987654','No. 120, Galle Road, Colombo 03',NULL,NULL,NULL,NULL,'active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(173,2,'B2-SUP-003','Apex Peripherals LK','0372224455','0712224455','No. 18, Colombo Road, Kurunegala',NULL,NULL,NULL,NULL,'active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL),(174,2,'B2-SUP-004','MetroLink Systems','0112556677','0765556677','No. 88, Union Place, Colombo 02',NULL,NULL,NULL,NULL,'active','2026-12-10 23:40:59','2026-12-10 23:40:59',NULL);
/*!40000 ALTER TABLE `suppliers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `system_settings`
--

DROP TABLE IF EXISTS `system_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `system_settings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(80) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_group` varchar(50) NOT NULL DEFAULT 'general',
  `description` varchar(255) DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`),
  KEY `idx_settings_group` (`setting_group`)
) ENGINE=InnoDB AUTO_INCREMENT=137 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `system_settings`
--

LOCK TABLES `system_settings` WRITE;
/*!40000 ALTER TABLE `system_settings` DISABLE KEYS */;
INSERT INTO `system_settings` VALUES (124,'business_name','CurtissPOS','company',NULL,1,'2026-12-10 21:55:19'),(125,'business_address','Kurunegala, Sri Lanka','company',NULL,1,'2026-12-10 21:55:19'),(126,'business_email','trycurtiss@gmail.com','company',NULL,1,'2026-12-10 21:55:19'),(127,'business_website','trycurtiss.com','company',NULL,1,'2026-12-10 21:55:19'),(128,'business_phone','+94 37 222 3344','company',NULL,1,'2026-12-10 21:55:19'),(129,'business_whatsapp','+94 77 123 4567','company',NULL,1,'2026-12-10 21:55:19'),(130,'business_reg_no','PV-00248912','company',NULL,1,'2026-12-10 21:55:19'),(131,'currency_symbol','LKR','general',NULL,1,'2026-12-10 21:55:19'),(132,'receipt_footer_note','Thank you for shopping at CurtissPOS! Warranty terms apply.','pos',NULL,1,'2026-12-10 21:55:19'),(133,'koko_merchant_name','CurtissPOS','payment_gateways',NULL,1,'2026-12-10 21:55:19'),(134,'sms_sender_id','CurtissPOS','notifications',NULL,1,'2026-12-10 21:55:19'),(135,'branch_1_label_shop_name_custom','CurtissPOS','branch_1',NULL,1,'2026-12-10 21:55:19'),(136,'branch_2_label_shop_name_custom','CurtissPOS Colombo','branch_2',NULL,1,'2026-12-10 21:55:19');
/*!40000 ALTER TABLE `system_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_branches`
--

DROP TABLE IF EXISTS `user_branches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_branches` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `assigned_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_branch` (`user_id`,`branch_id`),
  KEY `fk_ub_branch` (`branch_id`),
  CONSTRAINT `fk_ub_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ub_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=59 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_branches`
--

LOCK TABLES `user_branches` WRITE;
/*!40000 ALTER TABLE `user_branches` DISABLE KEYS */;
INSERT INTO `user_branches` VALUES (55,1,1,1,'2026-12-10 21:55:19'),(56,1,2,0,'2026-12-10 21:55:19'),(57,2,1,1,'2026-12-10 21:55:19'),(58,3,1,1,'2026-12-10 21:55:19');
/*!40000 ALTER TABLE `user_branches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_roles`
--

DROP TABLE IF EXISTS `user_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_roles` (
  `user_id` int(10) unsigned NOT NULL,
  `role_id` int(10) unsigned NOT NULL,
  `assigned_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`,`role_id`),
  KEY `idx_ur_role` (`role_id`),
  CONSTRAINT `fk_ur_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ur_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_roles`
--

LOCK TABLES `user_roles` WRITE;
/*!40000 ALTER TABLE `user_roles` DISABLE KEYS */;
INSERT INTO `user_roles` VALUES (1,1,'2026-12-10 21:55:19'),(2,3,'2026-12-10 21:55:19'),(3,4,'2026-12-10 21:55:19');
/*!40000 ALTER TABLE `user_roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `pin_hash` varchar(255) DEFAULT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `role_id` int(10) unsigned NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_users_role` (`role_id`),
  KEY `idx_users_status` (`status`),
  KEY `idx_users_deleted` (`deleted_at`),
  KEY `idx_users_del_name` (`deleted_at`,`full_name`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'superadmin','trycurtiss@gmail.com','$2y$10$IXqB7cIeR/ONBfQTfSQBFuWZTOxsPHH83kDqx93xMcnCzWgsuMXIm','$2y$10$IXqB7cIeR/ONBfQTfSQBFuWZTOxsPHH83kDqx93xMcnCzWgsuMXIm','Curtiss Superadmin','0771234567',1,'active','2026-12-10 23:36:53','2026-12-10 21:55:19','2026-12-10 23:36:53',NULL),(2,'manager','manager@trycurtiss.com','$2y$10$sjQ4oS/ga1ppSBu2ZxkIj.kVLhzcf3isOau8t55EkE5NY9M0RqC9S','$2y$10$aCdP9xt.dNjiQv1HSjL3Ue1IKV5VG/i0EwUbnRMgZuMG6y..5JNy.','Demo Manager','0772345678',3,'active',NULL,'2026-12-10 21:55:19','2026-12-10 21:55:19',NULL),(3,'cashier','cashier@trycurtiss.com','$2y$10$sjQ4oS/ga1ppSBu2ZxkIj.kVLhzcf3isOau8t55EkE5NY9M0RqC9S','$2y$10$Tpj2AIBZUvOOPX75vieNqeQMD/cUuMwSjU00nTevz96rgMt4rbXEe','Demo Cashier','0773456789',4,'active',NULL,'2026-12-10 21:55:19','2026-12-10 21:55:19',NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'curtiss_pos_demo'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-10 23:41:18
