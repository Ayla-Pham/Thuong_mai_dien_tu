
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
DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `activity_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `actor_name` varchar(100) NOT NULL,
  `actor_role` enum('admin','staff') NOT NULL,
  `module` varchar(30) NOT NULL,
  `action` varchar(40) NOT NULL,
  `target_id` int(10) unsigned DEFAULT NULL,
  `target_label` varchar(150) DEFAULT NULL,
  `summary` varchar(255) NOT NULL,
  `changes` json DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_al_user` (`user_id`),
  KEY `idx_al_created` (`created_at`),
  KEY `idx_al_user` (`user_id`,`created_at`),
  KEY `idx_al_module` (`module`,`target_id`),
  CONSTRAINT `fk_al_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `email_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `email_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `to_email` varchar(150) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `body_html` mediumtext NOT NULL,
  `type` enum('order_confirmed','order_completed','password_reset','other') NOT NULL DEFAULT 'other',
  `status` enum('mock','sent','failed') NOT NULL DEFAULT 'mock',
  `error_message` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_el_created` (`created_at`),
  KEY `idx_el_to` (`to_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `email_logs` WRITE;
/*!40000 ALTER TABLE `email_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `email_logs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `password_resets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_resets` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `token_hash` (`token_hash`),
  KEY `idx_pr_user` (`user_id`,`created_at`),
  CONSTRAINT `fk_pr_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `password_resets` WRITE;
/*!40000 ALTER TABLE `password_resets` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_resets` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `authors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `authors` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `bio` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `authors` WRITE;
/*!40000 ALTER TABLE `authors` DISABLE KEYS */;
INSERT INTO `authors` VALUES (1,'Nguyễn Nhật Ánh','nguyen-nhat-anh','Nhà văn nổi tiếng với các tác phẩm tuổi thơ.');
INSERT INTO `authors` VALUES (2,'Nam Cao','nam-cao','Nhà văn hiện thực xuất sắc của văn học Việt Nam.');
INSERT INTO `authors` VALUES (3,'Dale Carnegie','dale-carnegie','Tác giả sách kỹ năng sống nổi tiếng thế giới.');
INSERT INTO `authors` VALUES (4,'Robert C. Martin','robert-c-martin','Tác giả Clean Code, chuyên gia phần mềm.');
INSERT INTO `authors` VALUES (5,'Tô Hoài','to-hoai','Tác giả Dế Mèn phiêu lưu ký.');
INSERT INTO `authors` VALUES (6,'Robert Kiyosaki','robert-kiyosaki','Tác giả Cha giàu cha nghèo.');
INSERT INTO `authors` VALUES (7,'T?c Gi? M?i','t-c-gi-m-i',NULL);
/*!40000 ALTER TABLE `authors` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cart_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cart_items` (
  `user_id` int(10) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `quantity` int(10) unsigned NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`user_id`,`product_id`),
  KEY `fk_ci_prod` (`product_id`),
  CONSTRAINT `fk_ci_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ci_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cart_items` WRITE;
/*!40000 ALTER TABLE `cart_items` DISABLE KEYS */;
INSERT INTO `cart_items` VALUES (2,13,1,'2026-12-15 14:55:13');
/*!40000 ALTER TABLE `cart_items` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `parent_id` int(10) unsigned DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `fk_cat_parent` (`parent_id`),
  CONSTRAINT `fk_cat_parent` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,NULL,'Sách','sach','Tất cả các loại sách');
INSERT INTO `categories` VALUES (2,1,'Văn học','van-hoc','Tiểu thuyết, truyện ngắn, thơ');
INSERT INTO `categories` VALUES (3,1,'Kinh tế - Kỹ năng','kinh-te-ky-nang','Sách kinh doanh và phát triển bản thân');
INSERT INTO `categories` VALUES (4,1,'Thiếu nhi','thieu-nhi','Truyện tranh, truyện cổ tích');
INSERT INTO `categories` VALUES (5,1,'Công nghệ thông tin','cong-nghe-thong-tin','Lập trình, cơ sở dữ liệu, mạng');
INSERT INTO `categories` VALUES (6,NULL,'Văn phòng phẩm','van-phong-pham','Dụng cụ học tập và làm việc');
INSERT INTO `categories` VALUES (7,6,'Bút - Viết','but-viet','Bút bi, bút chì, bút highlight');
INSERT INTO `categories` VALUES (8,6,'Sổ - Vở','so-vo','Sổ tay, vở học sinh');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `chat_conversations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chat_conversations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `customer_unread` int(10) unsigned NOT NULL DEFAULT 0,
  `admin_unread` int(10) unsigned NOT NULL DEFAULT 0,
  `last_auto_reply_at` datetime DEFAULT NULL,
  `last_message_at` datetime NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  KEY `idx_cc_last` (`last_message_at`),
  CONSTRAINT `fk_cc_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=563 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `chat_conversations` WRITE;
/*!40000 ALTER TABLE `chat_conversations` DISABLE KEYS */;
INSERT INTO `chat_conversations` VALUES (1,2,0,0,'2026-11-11 10:43:04','2026-11-11 10:44:22','2026-11-11 03:42:53');
/*!40000 ALTER TABLE `chat_conversations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `chat_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chat_messages` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `conversation_id` int(10) unsigned NOT NULL,
  `sender` enum('customer','admin','auto') NOT NULL,
  `body` varchar(1000) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_cm_conv` (`conversation_id`,`id`),
  CONSTRAINT `fk_cm_conv` FOREIGN KEY (`conversation_id`) REFERENCES `chat_conversations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `chat_messages` WRITE;
/*!40000 ALTER TABLE `chat_messages` DISABLE KEYS */;
INSERT INTO `chat_messages` VALUES (1,1,'customer','hello','2026-11-11 10:43:04');
INSERT INTO `chat_messages` VALUES (2,1,'auto','Xin chào! Cảm ơn bạn đã nhắn tin cho BookStore 📚. Chúng tôi đã nhận được tin nhắn và sẽ phản hồi trong thời gian sớm nhất (giờ làm việc 8:00 - 21:00 hằng ngày).','2026-11-11 10:43:04');
INSERT INTO `chat_messages` VALUES (3,1,'admin','hahaha','2026-11-11 10:44:22');
/*!40000 ALTER TABLE `chat_messages` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `coupons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `coupons` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `reward_id` int(10) unsigned DEFAULT NULL,
  `code` varchar(30) NOT NULL,
  `discount_type` enum('percent','fixed') NOT NULL,
  `discount_value` decimal(12,0) NOT NULL,
  `max_discount` decimal(12,0) DEFAULT NULL,
  `min_order` decimal(12,0) NOT NULL DEFAULT 0,
  `usage_limit` int(10) unsigned DEFAULT NULL,
  `used_count` int(10) unsigned NOT NULL DEFAULT 0,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  KEY `fk_cp_reward` (`reward_id`),
  KEY `idx_cp_user_reward` (`user_id`,`reward_id`),
  CONSTRAINT `fk_cp_reward` FOREIGN KEY (`reward_id`) REFERENCES `loyalty_rewards` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `coupons` WRITE;
/*!40000 ALTER TABLE `coupons` DISABLE KEYS */;
INSERT INTO `coupons` VALUES (1,NULL,NULL,'WELCOME10','percent',10,30000,100000,100,1,'2026-01-01','2026-12-31',1);
INSERT INTO `coupons` VALUES (2,NULL,NULL,'GIAM20K','fixed',20000,NULL,150000,NULL,0,'2026-01-01','2026-12-31',1);
INSERT INTO `coupons` VALUES (4,2,1,'MS1B56192A','fixed',15000,NULL,50000,1,0,'2026-12-14','2027-01-13',1);
/*!40000 ALTER TABLE `coupons` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `loyalty_rewards`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `loyalty_rewards` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(100) NOT NULL,
  `discount_type` enum('percent','fixed') NOT NULL,
  `discount_value` decimal(12,0) NOT NULL,
  `max_discount` decimal(12,0) DEFAULT NULL,
  `min_order` decimal(12,0) NOT NULL DEFAULT 0,
  `points_cost` int(10) unsigned NOT NULL,
  `valid_days` smallint(5) unsigned NOT NULL DEFAULT 30,
  `total_limit` int(10) unsigned DEFAULT NULL,
  `redeemed_count` int(10) unsigned NOT NULL DEFAULT 0,
  `per_user_limit` int(10) unsigned DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  CONSTRAINT `chk_lr_points` CHECK (`points_cost` > 0)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `loyalty_rewards` WRITE;
/*!40000 ALTER TABLE `loyalty_rewards` DISABLE KEYS */;
INSERT INTO `loyalty_rewards` VALUES (1,'Voucher 15.000đ','fixed',15000,NULL,50000,100,30,NULL,1,NULL,NULL,NULL,1,'2026-12-14 13:08:17');
INSERT INTO `loyalty_rewards` VALUES (2,'Voucher 40.000đ','fixed',40000,NULL,150000,250,30,NULL,0,NULL,NULL,NULL,1,'2026-12-14 13:08:17');
INSERT INTO `loyalty_rewards` VALUES (3,'Giảm 15% đơn hàng','percent',15,100000,200000,500,30,NULL,0,NULL,NULL,NULL,1,'2026-12-14 13:08:17');
/*!40000 ALTER TABLE `loyalty_rewards` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int(10) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `product_name` varchar(200) NOT NULL,
  `unit_price` decimal(12,0) NOT NULL,
  `quantity` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_oi_order` (`order_id`),
  KEY `idx_oi_prod` (`product_id`),
  CONSTRAINT `fk_oi_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_oi_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `order_items` WRITE;
/*!40000 ALTER TABLE `order_items` DISABLE KEYS */;
INSERT INTO `order_items` VALUES (1,1,6,'Đắc Nhân Tâm',75000,1);
INSERT INTO `order_items` VALUES (2,1,8,'Quẳng Gánh Lo Đi Và Vui Sống',80000,1);
INSERT INTO `order_items` VALUES (3,1,12,'Bút bi Thiên Long TL-027',5000,3);
INSERT INTO `order_items` VALUES (4,2,1,'Mắt Biếc',95000,1);
INSERT INTO `order_items` VALUES (5,2,14,'Sổ tay lò xo A5 kẻ ngang',45000,1);
INSERT INTO `order_items` VALUES (6,3,6,'Đắc Nhân Tâm',75000,2);
INSERT INTO `order_items` VALUES (7,4,6,'Đắc Nhân Tâm',75000,1);
INSERT INTO `order_items` VALUES (8,5,15,'Vở học sinh Campus 96 trang (lốc 5)',63000,1);
INSERT INTO `order_items` VALUES (9,6,13,'Bút highlight Stabilo (bộ 4 màu)',55000,1);
INSERT INTO `order_items` VALUES (14,11,11,'Truyện Cổ Tích Việt Nam',55000,1);
INSERT INTO `order_items` VALUES (20,17,3,'Tôi Thấy Hoa Vàng Trên Cỏ Xanh',99000,1);
INSERT INTO `order_items` VALUES (22,19,6,'Đắc Nhân Tâm',75000,1);
INSERT INTO `order_items` VALUES (23,19,15,'Vở học sinh Campus 96 trang (lốc 5)',63000,1);
INSERT INTO `order_items` VALUES (24,20,6,'Đắc Nhân Tâm',75000,1);
INSERT INTO `order_items` VALUES (25,21,15,'Vở học sinh Campus 96 trang (lốc 5)',63000,1);
INSERT INTO `order_items` VALUES (32,28,12,'Bút bi Thiên Long TL-027',5000,1);
/*!40000 ALTER TABLE `order_items` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `order_return_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_return_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `return_id` int(10) unsigned NOT NULL,
  `order_item_id` int(10) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `product_name` varchar(200) NOT NULL,
  `unit_price` decimal(12,0) NOT NULL,
  `quantity` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_ri_return` (`return_id`),
  KEY `fk_ri_prod` (`product_id`),
  KEY `idx_ri_oitem` (`order_item_id`),
  CONSTRAINT `fk_ri_oitem` FOREIGN KEY (`order_item_id`) REFERENCES `order_items` (`id`),
  CONSTRAINT `fk_ri_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  CONSTRAINT `fk_ri_return` FOREIGN KEY (`return_id`) REFERENCES `order_returns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `order_return_items` WRITE;
/*!40000 ALTER TABLE `order_return_items` DISABLE KEYS */;
INSERT INTO `order_return_items` VALUES (1,1,24,6,'Đắc Nhân Tâm',75000,1);
/*!40000 ALTER TABLE `order_return_items` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `order_returns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_returns` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `return_code` varchar(24) NOT NULL,
  `order_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `reason` enum('damaged','wrong_item','missing','change_mind') NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `evidence_image` varchar(100) DEFAULT NULL,
  `refund_method` enum('bank_transfer','gateway','cash') NOT NULL DEFAULT 'bank_transfer',
  `refund_bank_info` varchar(255) NOT NULL,
  `refund_ref` varchar(100) DEFAULT NULL,
  `refund_amount` decimal(12,0) NOT NULL DEFAULT 0,
  `restock` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('pending','approved','rejected','refunded','cancelled') NOT NULL DEFAULT 'pending',
  `admin_note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `return_code` (`return_code`),
  KEY `fk_ret_user` (`user_id`),
  KEY `idx_ret_order` (`order_id`),
  KEY `idx_ret_status` (`status`,`id`),
  CONSTRAINT `fk_ret_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  CONSTRAINT `fk_ret_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `order_returns` WRITE;
/*!40000 ALTER TABLE `order_returns` DISABLE KEYS */;
INSERT INTO `order_returns` VALUES (1,'TH2026121421074510',20,2,'wrong_item','retttttttt','d47679378a6e478c3c0b64be92478d8d.jpg','bank_transfer','555555555555',NULL,95000,1,'refunded',NULL,'2026-12-14 14:07:45','2026-12-14 14:10:00');
/*!40000 ALTER TABLE `order_returns` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `orders` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `coupon_id` int(10) unsigned DEFAULT NULL,
  `order_code` varchar(20) NOT NULL,
  `receiver_name` varchar(100) NOT NULL,
  `receiver_phone` varchar(20) NOT NULL,
  `shipping_address` varchar(255) NOT NULL,
  `shipping_ward` varchar(100) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `subtotal` decimal(12,0) NOT NULL,
  `discount_amount` decimal(12,0) NOT NULL DEFAULT 0,
  `shipping_fee` decimal(12,0) NOT NULL DEFAULT 0,
  `total` decimal(12,0) NOT NULL,
  `payment_method` enum('cod','bank_transfer','vnpay') NOT NULL DEFAULT 'cod',
  `payment_status` enum('unpaid','paid','failed') NOT NULL DEFAULT 'unpaid',
  `payment_proof` varchar(100) DEFAULT NULL,
  `payment_proof_note` varchar(255) DEFAULT NULL,
  `payment_expires_at` datetime DEFAULT NULL,
  `status` enum('pending','confirmed','shipping','completed','cancelled') NOT NULL DEFAULT 'pending',
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_code` (`order_code`),
  KEY `fk_ord_coupon` (`coupon_id`),
  KEY `idx_ord_user` (`user_id`),
  KEY `idx_ord_status` (`status`),
  CONSTRAINT `fk_ord_coupon` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ord_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
INSERT INTO `orders` VALUES (1,2,NULL,'DH20261101001','Nguyễn Văn An','0911111111','12 Lê Lợi, Q.1, TP.HCM',NULL,NULL,170000,0,20000,190000,'cod','paid',NULL,NULL,NULL,'completed','2026-11-04 14:19:37','2026-11-04 07:19:37','2026-12-14 13:50:39');
INSERT INTO `orders` VALUES (2,2,NULL,'DH20261102001','Nguyễn Văn An','0911111111','12 Lê Lợi, Q.1, TP.HCM',NULL,NULL,140000,0,20000,160000,'bank_transfer','paid',NULL,NULL,NULL,'shipping',NULL,'2026-11-04 07:19:37','2026-11-04 07:38:49');
INSERT INTO `orders` VALUES (3,2,2,'DH2026111110301351','Nguyễn Văn An','0911111111','12 Lê Lợi, Q.1',NULL,NULL,150000,20000,20000,150000,'cod','unpaid',NULL,NULL,NULL,'cancelled',NULL,'2026-11-11 03:30:13','2026-11-11 03:30:51');
INSERT INTO `orders` VALUES (4,2,NULL,'DH2026111110315852','Nguyễn Văn An','0911111111','12 Lê Lợi, Q.1',NULL,NULL,75000,0,20000,95000,'cod','paid',NULL,NULL,NULL,'completed','2026-11-11 10:34:11','2026-11-11 03:31:58','2026-12-14 13:50:39');
INSERT INTO `orders` VALUES (5,2,NULL,'DH2026111110451097','Nguyễn Văn An','0911111111','12 Lê Lợi, Q.1',NULL,NULL,63000,0,20000,83000,'cod','unpaid',NULL,NULL,NULL,'pending',NULL,'2026-11-11 03:45:10','2026-11-11 03:45:10');
INSERT INTO `orders` VALUES (6,2,NULL,'DH2026111110541681','Nguyễn Văn An','0911111111','12 Lê Lợi, Q.1',NULL,NULL,55000,0,20000,75000,'bank_transfer','unpaid',NULL,NULL,NULL,'pending',NULL,'2026-11-11 03:54:16','2026-11-11 03:54:16');
INSERT INTO `orders` VALUES (11,2,NULL,'DH2026111110594718','Nguyễn Văn An','0911111111','12 Lê Lợi, Q.1',NULL,NULL,55000,0,20000,75000,'bank_transfer','unpaid',NULL,NULL,NULL,'pending',NULL,'2026-11-11 03:59:47','2026-11-11 04:00:40');
INSERT INTO `orders` VALUES (17,2,NULL,'DH2026111111121869','Nguyễn Văn An','0911111111','12 Lê Lợi, Q.1',NULL,NULL,99000,0,20000,119000,'bank_transfer','unpaid',NULL,NULL,NULL,'pending',NULL,'2026-11-11 04:12:18','2026-11-11 04:19:22');
INSERT INTO `orders` VALUES (19,2,1,'DH2026121420450960','Nguyễn Văn An','0911111111','12 Lê Lợi, Q.1',NULL,NULL,138000,13800,20000,144200,'bank_transfer','unpaid',NULL,NULL,NULL,'pending',NULL,'2026-12-14 13:45:09','2026-12-14 13:45:09');
INSERT INTO `orders` VALUES (20,2,NULL,'DH2026121420542599','Nguyễn Văn An','0911111111','12 Lê Lợi, Q.1',NULL,NULL,75000,0,20000,95000,'bank_transfer','unpaid',NULL,'Khách đã báo chuyển khoản','2026-12-15 20:54:25','completed','2026-12-14 21:05:03','2026-12-14 13:54:25','2026-12-14 14:05:26');
INSERT INTO `orders` VALUES (21,2,NULL,'DH2026121420593344','Nguyễn Văn An','0911111111','12 Lê Lợi, Q.1',NULL,NULL,63000,0,20000,83000,'bank_transfer','paid',NULL,'Khách đã báo chuyển khoản','2026-12-15 20:59:33','pending',NULL,'2026-12-14 13:59:33','2026-12-14 14:02:26');
INSERT INTO `orders` VALUES (28,2,NULL,'DH2026121520210875','Nguyễn Văn An','0911111111','12 Lê Lợi, Q.1, Phường Nhiêu Lộc, TP. Hồ Chí Minh','Phường Nhiêu Lộc',NULL,5000,0,15000,20000,'cod','unpaid',NULL,NULL,NULL,'cancelled',NULL,'2026-12-15 13:21:08','2026-12-15 13:21:16');
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `payment_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payment_transactions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int(10) unsigned NOT NULL,
  `provider` enum('vnpay','vnpay_demo','bank_transfer','cod') NOT NULL,
  `txn_ref` varchar(64) NOT NULL,
  `gateway_txn_no` varchar(64) DEFAULT NULL,
  `bank_code` varchar(30) DEFAULT NULL,
  `amount` decimal(12,0) NOT NULL,
  `status` enum('pending','success','failed','cancelled') NOT NULL DEFAULT 'pending',
  `response_code` varchar(20) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `raw_payload` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_paytx_order` (`order_id`,`id`),
  KEY `idx_paytx_ref` (`txn_ref`),
  CONSTRAINT `fk_paytx_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `payment_transactions` WRITE;
/*!40000 ALTER TABLE `payment_transactions` DISABLE KEYS */;
INSERT INTO `payment_transactions` VALUES (1,20,'bank_transfer','DH2026121420542599_CK_1797256554',NULL,'VCB',95000,'pending',NULL,'Khách báo đã chuyển khoản',NULL,'2026-12-14 13:55:54');
INSERT INTO `payment_transactions` VALUES (2,20,'bank_transfer','DH2026121420542599_CK_1797256565',NULL,'VCB',95000,'pending',NULL,'Khách báo đã chuyển khoản',NULL,'2026-12-14 13:56:05');
INSERT INTO `payment_transactions` VALUES (3,20,'bank_transfer','DH2026121420542599_CK_1797256581',NULL,'VCB',95000,'pending',NULL,'Khách báo đã chuyển khoản',NULL,'2026-12-14 13:56:21');
INSERT INTO `payment_transactions` VALUES (4,21,'bank_transfer','DH2026121420593344_CK_1797256884',NULL,'VCB',83000,'pending',NULL,'Khách báo đã chuyển khoản',NULL,'2026-12-14 14:01:24');
INSERT INTO `payment_transactions` VALUES (5,21,'bank_transfer','DH2026121420593344_ADMIN',NULL,NULL,83000,'success','ADMIN','Admin xác nhận đã thu tiền',NULL,'2026-12-14 14:02:26');
INSERT INTO `payment_transactions` VALUES (6,20,'bank_transfer','DH2026121420542599_ADMIN',NULL,NULL,95000,'success','ADMIN','Admin xác nhận đã thu tiền',NULL,'2026-12-14 14:05:08');
INSERT INTO `payment_transactions` VALUES (7,20,'bank_transfer','DH2026121420542599_ADMIN',NULL,NULL,95000,'success','ADMIN','Admin xác nhận đã thu tiền',NULL,'2026-12-14 14:05:14');
INSERT INTO `payment_transactions` VALUES (8,20,'bank_transfer','DH2026121420542599_ADMIN',NULL,NULL,95000,'success','ADMIN','Admin xác nhận đã thu tiền',NULL,'2026-12-14 14:05:23');
/*!40000 ALTER TABLE `payment_transactions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `point_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `point_transactions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `points` int(11) NOT NULL,
  `reason` enum('order','review','redeem','refund') NOT NULL,
  `ref_id` int(10) unsigned NOT NULL,
  `note` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ptx` (`user_id`,`reason`,`ref_id`),
  KEY `idx_ptx_user` (`user_id`,`id`),
  CONSTRAINT `fk_ptx_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `point_transactions` WRITE;
/*!40000 ALTER TABLE `point_transactions` DISABLE KEYS */;
INSERT INTO `point_transactions` VALUES (1,2,170,'order',1,'Hoàn thành đơn DH20261101001','2026-12-14 13:08:17');
INSERT INTO `point_transactions` VALUES (2,2,75,'order',4,'Hoàn thành đơn DH2026111110315852','2026-12-14 13:08:17');
INSERT INTO `point_transactions` VALUES (4,2,-100,'redeem',4,'Đổi «Voucher 15.000đ» - mã MS1B56192A','2026-12-14 13:43:07');
INSERT INTO `point_transactions` VALUES (5,2,90,'order',20,'Hoàn thành đơn DH2026121420542599 (x1.2)','2026-12-14 14:05:03');
INSERT INTO `point_transactions` VALUES (6,2,-90,'refund',1,'Thu hồi điểm do trả hàng TH2026121421074510','2026-12-14 14:10:00');
/*!40000 ALTER TABLE `point_transactions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `product_authors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_authors` (
  `product_id` int(10) unsigned NOT NULL,
  `author_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`product_id`,`author_id`),
  KEY `fk_pa_author` (`author_id`),
  CONSTRAINT `fk_pa_author` FOREIGN KEY (`author_id`) REFERENCES `authors` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pa_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `product_authors` WRITE;
/*!40000 ALTER TABLE `product_authors` DISABLE KEYS */;
INSERT INTO `product_authors` VALUES (1,1);
INSERT INTO `product_authors` VALUES (2,1);
INSERT INTO `product_authors` VALUES (3,1);
INSERT INTO `product_authors` VALUES (4,2);
INSERT INTO `product_authors` VALUES (5,5);
INSERT INTO `product_authors` VALUES (6,3);
INSERT INTO `product_authors` VALUES (7,6);
INSERT INTO `product_authors` VALUES (8,3);
INSERT INTO `product_authors` VALUES (9,4);
INSERT INTO `product_authors` VALUES (10,4);
/*!40000 ALTER TABLE `product_authors` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `product_tags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_tags` (
  `product_id` int(10) unsigned NOT NULL,
  `tag_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`product_id`,`tag_id`),
  KEY `fk_pt_tag` (`tag_id`),
  CONSTRAINT `fk_pt_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pt_tag` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `product_tags` WRITE;
/*!40000 ALTER TABLE `product_tags` DISABLE KEYS */;
INSERT INTO `product_tags` VALUES (1,1);
INSERT INTO `product_tags` VALUES (1,2);
INSERT INTO `product_tags` VALUES (2,1);
INSERT INTO `product_tags` VALUES (3,1);
INSERT INTO `product_tags` VALUES (4,3);
INSERT INTO `product_tags` VALUES (5,1);
INSERT INTO `product_tags` VALUES (5,3);
INSERT INTO `product_tags` VALUES (5,7);
INSERT INTO `product_tags` VALUES (6,4);
INSERT INTO `product_tags` VALUES (7,5);
INSERT INTO `product_tags` VALUES (8,4);
INSERT INTO `product_tags` VALUES (9,6);
INSERT INTO `product_tags` VALUES (10,6);
INSERT INTO `product_tags` VALUES (11,7);
INSERT INTO `product_tags` VALUES (12,8);
INSERT INTO `product_tags` VALUES (12,9);
INSERT INTO `product_tags` VALUES (13,8);
INSERT INTO `product_tags` VALUES (13,9);
INSERT INTO `product_tags` VALUES (14,8);
INSERT INTO `product_tags` VALUES (15,8);
INSERT INTO `product_tags` VALUES (15,10);
INSERT INTO `product_tags` VALUES (16,8);
INSERT INTO `product_tags` VALUES (16,9);
/*!40000 ALTER TABLE `product_tags` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `products` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `category_id` int(10) unsigned NOT NULL,
  `publisher_id` int(10) unsigned DEFAULT NULL,
  `type` enum('book','stationery') NOT NULL DEFAULT 'book',
  `name` varchar(200) NOT NULL,
  `slug` varchar(220) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(12,0) NOT NULL,
  `sale_price` decimal(12,0) DEFAULT NULL,
  `stock` int(10) unsigned NOT NULL DEFAULT 0,
  `image` varchar(255) DEFAULT NULL,
  `pages` smallint(5) unsigned DEFAULT NULL,
  `publish_year` year(4) DEFAULT NULL,
  `sold_count` int(10) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `idx_prod_cat` (`category_id`),
  KEY `idx_prod_pub` (`publisher_id`),
  KEY `idx_prod_price` (`price`),
  FULLTEXT KEY `ft_prod_name` (`name`),
  CONSTRAINT `fk_prod_cat` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  CONSTRAINT `fk_prod_pub` FOREIGN KEY (`publisher_id`) REFERENCES `publishers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,2,1,'book','Mắt Biếc','mat-biec','-Câu chuyện tình yêu đầy day dứt của Ngạn dành cho Hà Lan.\r\n-Hứa hẹn sẽ mang lại cho quý độc giả đầy đủ những cung bậc cảm xúc của một câu chuyện tình\r\n-Mắt biếc là một tác phẩm được nhiều người bình chọn là hay nhất của nhà văn Nguyễn Nhật Ánh',110000,95000,60,'fbf90cafbce760ce.jpg',300,2019,320,1,'2026-11-04 07:19:37');
INSERT INTO `products` VALUES (2,2,1,'book','Cho Tôi Xin Một Vé Đi Tuổi Thơ','cho-toi-xin-mot-ve-di-tuoi-tho','-Hành trình trở về tuổi thơ trong trẻo.\r\n-Những trò chơi dễ thương thời bé, tính cách thật thà, thẳng thắn\r\n-Không chỉ thích hợp với người đọc trẻ, cuốn sách còn có thể hấp dẫn và thực sự có ích cho người lớn',90000,NULL,50,'d7c70846ff6e21e1.jpg',220,2018,280,1,'2026-11-04 07:19:37');
INSERT INTO `products` VALUES (3,2,1,'book','Tôi Thấy Hoa Vàng Trên Cỏ Xanh','toi-thay-hoa-vang-tren-co-xanh','-Tuổi thơ miền quê nghèo đầy cảm xúc.\r\n-Những mẩu chuyện lôi cuốn với từng tỉ mỉ thú vị, cảm động\r\n-Cách kể chuyện bằng chính giọng trong sáng hồn nhiên của trẻ con',125000,99000,45,'b572fd89328c3aab.jpg',378,2020,411,1,'2026-11-04 07:19:37');
INSERT INTO `products` VALUES (4,2,3,'book','Chí Phèo','chi-pheo','-Tác phẩm kinh điển của Nam Cao.\r\n-Là một tấn bi kịch của một người nông dân nghèo bị tha hóa trong xã hội\r\n-Có giá trị hiện thực và nhân đạo sâu sắc, mới mẻ.',60000,NULL,60,'9e50d8cc65a8e30d.jpg',120,2017,150,1,'2026-11-04 07:19:37');
INSERT INTO `products` VALUES (5,2,2,'book','Dế Mèn Phiêu Lưu Ký','de-men-phieu-luu-ky','-Kể về cuộc phiêu lưu của chú Dế Mèn cùng các bạn bè.\r\n-Khuyến khích những người trẻ tuổi dám mơ ước, dám hành động\r\n-Là một trong những sáng tác tâm đắc nhất của nhà văn Tô Hoài',70000,59000,80,'71f48f11ec9cd046.webp',160,2021,260,1,'2026-11-04 07:19:37');
INSERT INTO `products` VALUES (6,3,3,'book','Đắc Nhân Tâm','dac-nhan-tam','-Nghệ thuật thu phục lòng người.\r\n-Khơi gợi những tiềm năng ẩn khuất, giúp phát triển lên một tầm cao mới.\r\n-Liên tục đứng đầu danh mục sách bán chạy nhất do thời báo NewYork Times bình chọn suốt 10 năm liền',86000,75000,100,'22705cec57663495.webp',320,2020,522,1,'2026-11-04 07:19:37');
INSERT INTO `products` VALUES (7,3,4,'book','Cha Giàu Cha Nghèo','cha-giau-cha-ngheo','-Bài học tài chính cá nhân.\r\n-Cách sử dụng tài chính một cách hợp lý\r\n-Chia sẻ bí quyết thành công tài chính',98000,NULL,70,'fc1300e522aa7d10.jpg',340,2019,380,1,'2026-11-04 07:19:37');
INSERT INTO `products` VALUES (8,3,3,'book','Quẳng Gánh Lo Đi Và Vui Sống','quang-ganh-lo-di-va-vui-song','-Cách sống tích cực, bớt lo âu.\r\n-Tập hợp các quy tắc giúp bạn giải quyết những cảm xúc tiêu cực\r\n-Cách để chiến đấu với lo lắng',80000,NULL,45,'009605761b292443.webp',380,2018,190,1,'2026-11-04 07:19:37');
INSERT INTO `products` VALUES (9,5,4,'book','Clean Code','clean-code','Cẩm nang viết code sạch cho lập trình viên.',350000,315000,25,'dbeeb69cbabc7601.webp',464,2022,90,1,'2026-11-04 07:19:37');
INSERT INTO `products` VALUES (10,5,4,'book','Clean Architecture','clean-architecture','Nguyên tắc thiết kế kiến trúc phần mềm.',380000,NULL,15,'be18337669d3837b.webp',432,2022,60,1,'2026-11-04 07:19:37');
INSERT INTO `products` VALUES (11,4,2,'book','Truyện Cổ Tích Việt Nam','truyen-co-tich-viet-nam','-Tuyển tập truyện cổ tích cho bé.\r\n-Giúp các bé khám phá thế giới kỳ diệu của những câu chuyện cổ tích',55000,50000,90,'82e2a0a9fdaf9285.webp',100,2021,141,1,'2026-11-04 07:19:37');
INSERT INTO `products` VALUES (12,7,NULL,'stationery','Bút bi Thiên Long TL-027','but-bi-thien-long-tl-027','Bút bi mực xanh, nét 0.5mm, viết êm.',5000,NULL,499,'bbb8bfeac27239f8.jpg',NULL,NULL,800,1,'2026-11-04 07:19:37');
INSERT INTO `products` VALUES (13,7,NULL,'stationery','Bút highlight Stabilo (bộ 4 màu)','but-highlight-stabilo-bo-4-mau','-Bộ 4 bút dạ quang nhiều màu.\r\n-Dễ dàng đánh dấu văn bản\r\n-Không phù hợp cho trẻ em dưới 3 tuổi',65000,55000,120,'846cd4abd0a2f8c9.webp',NULL,NULL,211,1,'2026-11-04 07:19:37');
INSERT INTO `products` VALUES (14,8,NULL,'stationery','Sổ tay lò xo A5 kẻ ngang','so-tay-lo-xo-a5-ke-ngang','-Sổ tay bìa cứng 200 trang.\r\n-Chất liệu chống lóa, bảo vệ cho đôi mắt\r\n-Dễ sử dụng với mọi đối tượng',45000,NULL,149,'4686a3d6802a86ae.jpg',200,NULL,330,1,'2026-11-04 07:19:37');
INSERT INTO `products` VALUES (15,8,NULL,'stationery','Vở học sinh Campus 96 trang (lốc 5)','vo-hoc-sinh-campus-96-trang-loc-5','-Lốc 5 quyển vở kẻ ô ly.\r\n-Độ trắng giấy không hại mắt, giấy viết không lem\r\n-Dễ dàng lật và viết',70000,63000,196,'46df247074e0f999.webp',96,NULL,453,1,'2026-11-04 07:19:37');
INSERT INTO `products` VALUES (16,7,NULL,'stationery','Bút chì màu Wood Free CP04 (12 màu/hộp)','but-chi-mau-wood-free-cp04-12-mau-hop','- Chì mềm, mịn, dễ chuốt, khó gãy.\r\n- Lõi chì chất lượng cao cấp màu ra đậm, đều hơn, màu sắc tươi sáng.\r\n- An toàn, không độc hại',25500,NULL,30,'c17e8dccb24cfde4.webp',NULL,NULL,0,1,'2026-12-13 01:14:37');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `publishers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `publishers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(120) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `publishers` WRITE;
/*!40000 ALTER TABLE `publishers` DISABLE KEYS */;
INSERT INTO `publishers` VALUES (1,'NXB Trẻ','nxb-tre');
INSERT INTO `publishers` VALUES (2,'NXB Kim Đồng','nxb-kim-dong');
INSERT INTO `publishers` VALUES (3,'NXB Tổng hợp TP.HCM','nxb-tong-hop-tphcm');
INSERT INTO `publishers` VALUES (4,'NXB Thế Giới','nxb-the-gioi');
/*!40000 ALTER TABLE `publishers` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `purchase_invoice_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `purchase_invoice_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `invoice_id` int(10) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `quantity` int(10) unsigned NOT NULL,
  `unit_cost` decimal(12,0) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_pii_invoice` (`invoice_id`),
  KEY `fk_pii_product` (`product_id`),
  CONSTRAINT `fk_pii_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `purchase_invoices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pii_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `purchase_invoice_items` WRITE;
/*!40000 ALTER TABLE `purchase_invoice_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `purchase_invoice_items` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `purchase_invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `purchase_invoices` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `supplier_id` int(10) unsigned NOT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `invoice_no` varchar(50) NOT NULL,
  `invoice_date` date NOT NULL,
  `total` decimal(14,0) NOT NULL DEFAULT 0,
  `note` varchar(255) DEFAULT NULL,
  `status` enum('received','cancelled') NOT NULL DEFAULT 'received',
  `file_path` varchar(100) DEFAULT NULL,
  `file_name` varchar(150) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_supplier_invoice` (`supplier_id`,`invoice_no`),
  KEY `fk_pi_user` (`created_by`),
  KEY `idx_pi_date` (`invoice_date`),
  CONSTRAINT `fk_pi_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  CONSTRAINT `fk_pi_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `purchase_invoices` WRITE;
/*!40000 ALTER TABLE `purchase_invoices` DISABLE KEYS */;
/*!40000 ALTER TABLE `purchase_invoices` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reviews` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `product_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `rating` tinyint(3) unsigned NOT NULL,
  `comment` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_review` (`product_id`,`user_id`),
  KEY `fk_rv_user` (`user_id`),
  CONSTRAINT `fk_rv_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rv_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chk_rating` CHECK (`rating` between 1 and 5)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `reviews` WRITE;
/*!40000 ALTER TABLE `reviews` DISABLE KEYS */;
INSERT INTO `reviews` VALUES (1,6,2,1,'Sách rất hay, đáng đọc.','2026-11-11 03:35:00');
INSERT INTO `reviews` VALUES (2,1,2,5,'Cảm động, giao hàng nhanh.','2026-11-04 07:19:37');
/*!40000 ALTER TABLE `reviews` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settings` (
  `name` varchar(50) NOT NULL,
  `value` text NOT NULL,
  PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES ('bank_account_name','CONG TY BOOKSTORE');
INSERT INTO `settings` VALUES ('bank_account_no','0123456789');
INSERT INTO `settings` VALUES ('bank_code','VCB');
INSERT INTO `settings` VALUES ('bank_name','Vietcombank');
INSERT INTO `settings` VALUES ('chat_auto_reply_enabled','1');
INSERT INTO `settings` VALUES ('chat_auto_reply_text','Xin chào! Cảm ơn bạn đã nhắn tin cho BookStore 📚. Chúng tôi đã nhận được tin nhắn và sẽ phản hồi trong thời gian sớm nhất (giờ làm việc 8:00 - 21:00 hằng ngày).');
INSERT INTO `settings` VALUES ('free_ship_from','300000');
INSERT INTO `settings` VALUES ('shop_address','266/82/52 Tô Hiến Thành, Phường Hòa Hưng, TP. Hồ Chí Minh');
INSERT INTO `settings` VALUES ('vnpay_demo_enabled','1');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `shipping_wards`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `shipping_wards` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `district` varchar(60) NOT NULL DEFAULT '',
  `area` enum('inner','outer') NOT NULL DEFAULT 'inner',
  `zone` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `fee` int(10) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  KEY `idx_sw_area` (`area`,`is_active`,`zone`)
) ENGINE=InnoDB AUTO_INCREMENT=111 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `shipping_wards` WRITE;
/*!40000 ALTER TABLE `shipping_wards` DISABLE KEYS */;
INSERT INTO `shipping_wards` VALUES (1,'Phường Sài Gòn','Quận 1','inner',2,20000,1);
INSERT INTO `shipping_wards` VALUES (2,'Phường Tân Định','Quận 1','inner',1,15000,1);
INSERT INTO `shipping_wards` VALUES (3,'Phường Bến Thành','Quận 1','inner',2,20000,1);
INSERT INTO `shipping_wards` VALUES (4,'Phường Cầu Ông Lãnh','Quận 1','inner',2,20000,1);
INSERT INTO `shipping_wards` VALUES (5,'Phường Bàn Cờ','Quận 3','inner',1,15000,1);
INSERT INTO `shipping_wards` VALUES (6,'Phường Xuân Hòa','Quận 3','inner',1,15000,1);
INSERT INTO `shipping_wards` VALUES (7,'Phường Nhiêu Lộc','Quận 3','inner',1,15000,1);
INSERT INTO `shipping_wards` VALUES (8,'Phường Xóm Chiếu','Quận 4','inner',2,20000,1);
INSERT INTO `shipping_wards` VALUES (9,'Phường Khánh Hội','Quận 4','inner',2,20000,1);
INSERT INTO `shipping_wards` VALUES (10,'Phường Vĩnh Hội','Quận 4','inner',2,20000,1);
INSERT INTO `shipping_wards` VALUES (11,'Phường Chợ Quán','Quận 5','inner',1,15000,1);
INSERT INTO `shipping_wards` VALUES (12,'Phường An Đông','Quận 5','inner',1,15000,1);
INSERT INTO `shipping_wards` VALUES (13,'Phường Chợ Lớn','Quận 5','inner',2,20000,1);
INSERT INTO `shipping_wards` VALUES (14,'Phường Bình Tây','Quận 6','inner',2,20000,1);
INSERT INTO `shipping_wards` VALUES (15,'Phường Bình Tiên','Quận 6','inner',2,20000,1);
INSERT INTO `shipping_wards` VALUES (16,'Phường Bình Phú','Quận 6','inner',3,25000,1);
INSERT INTO `shipping_wards` VALUES (17,'Phường Phú Lâm','Quận 6','inner',2,20000,1);
INSERT INTO `shipping_wards` VALUES (18,'Phường Tân Thuận','Quận 7','inner',3,25000,1);
INSERT INTO `shipping_wards` VALUES (19,'Phường Phú Thuận','Quận 7','inner',3,25000,1);
INSERT INTO `shipping_wards` VALUES (20,'Phường Tân Mỹ','Quận 7','inner',3,25000,1);
INSERT INTO `shipping_wards` VALUES (21,'Phường Tân Hưng','Quận 7','inner',3,25000,1);
INSERT INTO `shipping_wards` VALUES (22,'Phường Chánh Hưng','Quận 8','inner',2,20000,1);
INSERT INTO `shipping_wards` VALUES (23,'Phường Phú Định','Quận 8','inner',3,25000,1);
INSERT INTO `shipping_wards` VALUES (24,'Phường Bình Đông','Quận 8','inner',3,25000,1);
INSERT INTO `shipping_wards` VALUES (25,'Phường Diên Hồng','Quận 10','inner',1,15000,1);
INSERT INTO `shipping_wards` VALUES (26,'Phường Vườn Lài','Quận 10','inner',1,15000,1);
INSERT INTO `shipping_wards` VALUES (27,'Phường Hòa Hưng','Quận 10','inner',1,15000,1);
INSERT INTO `shipping_wards` VALUES (28,'Phường Minh Phụng','Quận 11','inner',1,15000,1);
INSERT INTO `shipping_wards` VALUES (29,'Phường Bình Thới','Quận 11','inner',1,15000,1);
INSERT INTO `shipping_wards` VALUES (30,'Phường Hòa Bình','Quận 11','inner',1,15000,1);
INSERT INTO `shipping_wards` VALUES (31,'Phường Phú Thọ','Quận 11','inner',1,15000,1);
INSERT INTO `shipping_wards` VALUES (32,'Phường Đông Hưng Thuận','Quận 12','inner',4,30000,1);
INSERT INTO `shipping_wards` VALUES (33,'Phường Trung Mỹ Tây','Quận 12','inner',4,30000,1);
INSERT INTO `shipping_wards` VALUES (34,'Phường Tân Thới Hiệp','Quận 12','inner',4,30000,1);
INSERT INTO `shipping_wards` VALUES (35,'Phường Thới An','Quận 12','inner',4,30000,1);
INSERT INTO `shipping_wards` VALUES (36,'Phường An Phú Đông','Quận 12','inner',4,30000,1);
INSERT INTO `shipping_wards` VALUES (37,'Phường An Lạc','Quận Bình Tân','inner',3,25000,1);
INSERT INTO `shipping_wards` VALUES (38,'Phường Bình Tân','Quận Bình Tân','inner',3,25000,1);
INSERT INTO `shipping_wards` VALUES (39,'Phường Tân Tạo','Quận Bình Tân','inner',4,30000,1);
INSERT INTO `shipping_wards` VALUES (40,'Phường Bình Trị Đông','Quận Bình Tân','inner',3,25000,1);
INSERT INTO `shipping_wards` VALUES (41,'Phường Bình Hưng Hòa','Quận Bình Tân','inner',3,25000,1);
INSERT INTO `shipping_wards` VALUES (42,'Phường Gia Định','Quận Bình Thạnh','inner',2,20000,1);
INSERT INTO `shipping_wards` VALUES (43,'Phường Bình Thạnh','Quận Bình Thạnh','inner',2,20000,1);
INSERT INTO `shipping_wards` VALUES (44,'Phường Bình Lợi Trung','Quận Bình Thạnh','inner',3,25000,1);
INSERT INTO `shipping_wards` VALUES (45,'Phường Thạnh Mỹ Tây','Quận Bình Thạnh','inner',3,25000,1);
INSERT INTO `shipping_wards` VALUES (46,'Phường Bình Quới','Quận Bình Thạnh','inner',3,25000,1);
INSERT INTO `shipping_wards` VALUES (47,'Phường Hạnh Thông','Quận Gò Vấp','inner',3,25000,1);
INSERT INTO `shipping_wards` VALUES (48,'Phường An Nhơn','Quận Gò Vấp','inner',3,25000,1);
INSERT INTO `shipping_wards` VALUES (49,'Phường Gò Vấp','Quận Gò Vấp','inner',3,25000,1);
INSERT INTO `shipping_wards` VALUES (50,'Phường An Hội Đông','Quận Gò Vấp','inner',3,25000,1);
INSERT INTO `shipping_wards` VALUES (51,'Phường Thông Tây Hội','Quận Gò Vấp','inner',3,25000,1);
INSERT INTO `shipping_wards` VALUES (52,'Phường An Hội Tây','Quận Gò Vấp','inner',3,25000,1);
INSERT INTO `shipping_wards` VALUES (53,'Phường Đức Nhuận','Quận Phú Nhuận','inner',1,15000,1);
INSERT INTO `shipping_wards` VALUES (54,'Phường Cầu Kiệu','Quận Phú Nhuận','inner',1,15000,1);
INSERT INTO `shipping_wards` VALUES (55,'Phường Phú Nhuận','Quận Phú Nhuận','inner',1,15000,1);
INSERT INTO `shipping_wards` VALUES (56,'Phường Tân Sơn Hòa','Quận Tân Bình','inner',2,20000,1);
INSERT INTO `shipping_wards` VALUES (57,'Phường Tân Sơn Nhất','Quận Tân Bình','inner',2,20000,1);
INSERT INTO `shipping_wards` VALUES (58,'Phường Tân Hòa','Quận Tân Bình','inner',1,15000,1);
INSERT INTO `shipping_wards` VALUES (59,'Phường Bảy Hiền','Quận Tân Bình','inner',2,20000,1);
INSERT INTO `shipping_wards` VALUES (60,'Phường Tân Bình','Quận Tân Bình','inner',2,20000,1);
INSERT INTO `shipping_wards` VALUES (61,'Phường Tân Sơn','Quận Tân Bình','inner',2,20000,1);
INSERT INTO `shipping_wards` VALUES (62,'Phường Tây Thạnh','Quận Tân Phú','inner',3,25000,1);
INSERT INTO `shipping_wards` VALUES (63,'Phường Tân Sơn Nhì','Quận Tân Phú','inner',2,20000,1);
INSERT INTO `shipping_wards` VALUES (64,'Phường Phú Thọ Hòa','Quận Tân Phú','inner',2,20000,1);
INSERT INTO `shipping_wards` VALUES (65,'Phường Tân Phú','Quận Tân Phú','inner',2,20000,1);
INSERT INTO `shipping_wards` VALUES (66,'Phường Phú Thạnh','Quận Tân Phú','inner',2,20000,1);
INSERT INTO `shipping_wards` VALUES (67,'Phường Hiệp Bình','TP Thủ Đức','inner',4,30000,1);
INSERT INTO `shipping_wards` VALUES (68,'Phường Thủ Đức','TP Thủ Đức','inner',4,30000,1);
INSERT INTO `shipping_wards` VALUES (69,'Phường Tam Bình','TP Thủ Đức','inner',4,30000,1);
INSERT INTO `shipping_wards` VALUES (70,'Phường Linh Xuân','TP Thủ Đức','inner',4,30000,1);
INSERT INTO `shipping_wards` VALUES (71,'Phường Tăng Nhơn Phú','TP Thủ Đức','inner',4,30000,1);
INSERT INTO `shipping_wards` VALUES (72,'Phường Long Bình','TP Thủ Đức','inner',4,30000,1);
INSERT INTO `shipping_wards` VALUES (73,'Phường Long Phước','TP Thủ Đức','inner',4,30000,1);
INSERT INTO `shipping_wards` VALUES (74,'Phường Long Trường','TP Thủ Đức','inner',4,30000,1);
INSERT INTO `shipping_wards` VALUES (75,'Phường Cát Lái','TP Thủ Đức','inner',4,30000,1);
INSERT INTO `shipping_wards` VALUES (76,'Phường Bình Trưng','TP Thủ Đức','inner',3,25000,1);
INSERT INTO `shipping_wards` VALUES (77,'Phường Phước Long','TP Thủ Đức','inner',4,30000,1);
INSERT INTO `shipping_wards` VALUES (78,'Phường An Khánh','TP Thủ Đức','inner',3,25000,1);
INSERT INTO `shipping_wards` VALUES (79,'Xã Bình Hưng','Huyện Bình Chánh','outer',5,40000,1);
INSERT INTO `shipping_wards` VALUES (80,'Xã Bình Chánh','Huyện Bình Chánh','outer',5,40000,1);
INSERT INTO `shipping_wards` VALUES (81,'Xã Tân Nhựt','Huyện Bình Chánh','outer',5,40000,1);
INSERT INTO `shipping_wards` VALUES (82,'Xã Bình Lợi','Huyện Bình Chánh','outer',5,40000,1);
INSERT INTO `shipping_wards` VALUES (83,'Xã Vĩnh Lộc','Huyện Bình Chánh','outer',5,40000,1);
INSERT INTO `shipping_wards` VALUES (84,'Xã Tân Vĩnh Lộc','Huyện Bình Chánh','outer',5,40000,1);
INSERT INTO `shipping_wards` VALUES (85,'Xã Hưng Long','Huyện Bình Chánh','outer',5,40000,1);
INSERT INTO `shipping_wards` VALUES (86,'Xã Hóc Môn','Huyện Hóc Môn','outer',5,40000,1);
INSERT INTO `shipping_wards` VALUES (87,'Xã Bà Điểm','Huyện Hóc Môn','outer',5,40000,1);
INSERT INTO `shipping_wards` VALUES (88,'Xã Đông Thạnh','Huyện Hóc Môn','outer',5,40000,1);
INSERT INTO `shipping_wards` VALUES (89,'Xã Xuân Thới Sơn','Huyện Hóc Môn','outer',5,40000,1);
INSERT INTO `shipping_wards` VALUES (90,'Xã Nhà Bè','Huyện Nhà Bè','outer',5,40000,1);
INSERT INTO `shipping_wards` VALUES (91,'Xã Củ Chi','Huyện Củ Chi','outer',6,55000,1);
INSERT INTO `shipping_wards` VALUES (92,'Xã Tân An Hội','Huyện Củ Chi','outer',6,55000,1);
INSERT INTO `shipping_wards` VALUES (93,'Xã Thái Mỹ','Huyện Củ Chi','outer',6,55000,1);
INSERT INTO `shipping_wards` VALUES (94,'Xã An Nhơn Tây','Huyện Củ Chi','outer',6,55000,1);
INSERT INTO `shipping_wards` VALUES (95,'Xã Nhuận Đức','Huyện Củ Chi','outer',6,55000,1);
INSERT INTO `shipping_wards` VALUES (96,'Xã Phú Hòa Đông','Huyện Củ Chi','outer',6,55000,1);
INSERT INTO `shipping_wards` VALUES (97,'Xã Bình Mỹ','Huyện Củ Chi','outer',6,55000,1);
INSERT INTO `shipping_wards` VALUES (98,'Xã Hiệp Phước','Huyện Nhà Bè','outer',6,55000,1);
INSERT INTO `shipping_wards` VALUES (99,'Xã Bình Khánh','Huyện Cần Giờ','outer',6,55000,1);
INSERT INTO `shipping_wards` VALUES (100,'Xã An Thới Đông','Huyện Cần Giờ','outer',6,55000,1);
INSERT INTO `shipping_wards` VALUES (101,'Xã Cần Giờ','Huyện Cần Giờ','outer',6,55000,1);
INSERT INTO `shipping_wards` VALUES (102,'Xã Thạnh An','Huyện Cần Giờ','outer',6,55000,1);
/*!40000 ALTER TABLE `shipping_wards` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `suppliers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `suppliers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `tax_code` varchar(20) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `suppliers` WRITE;
/*!40000 ALTER TABLE `suppliers` DISABLE KEYS */;
INSERT INTO `suppliers` VALUES (1,'Công ty Phát hành Sách Phương Nam','0281234567','sales@phuongnam.vn','940 Ba Tháng Hai, Q.11, TP.HCM','0301234567',1,'2026-11-11 03:06:11');
INSERT INTO `suppliers` VALUES (2,'Văn phòng phẩm Thiên Long (đại lý)','0287654321','daily@thienlong.vn','12 Tân Thới Nhất, Q.12, TP.HCM','0309876543',1,'2026-11-11 03:06:11');
/*!40000 ALTER TABLE `suppliers` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `tags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tags` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `tags` WRITE;
/*!40000 ALTER TABLE `tags` DISABLE KEYS */;
INSERT INTO `tags` VALUES (8,'học tập');
INSERT INTO `tags` VALUES (10,'kinh ?i?n');
INSERT INTO `tags` VALUES (3,'kinh điển');
INSERT INTO `tags` VALUES (4,'kỹ năng sống');
INSERT INTO `tags` VALUES (6,'lập trình');
INSERT INTO `tags` VALUES (5,'tài chính');
INSERT INTO `tags` VALUES (7,'thiếu nhi');
INSERT INTO `tags` VALUES (2,'tình yêu');
INSERT INTO `tags` VALUES (1,'tuổi thơ');
INSERT INTO `tags` VALUES (9,'viết');
/*!40000 ALTER TABLE `tags` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `user_activities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_activities` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `action` enum('view','search') NOT NULL,
  `product_id` int(10) unsigned DEFAULT NULL,
  `keyword` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_ua_prod` (`product_id`),
  KEY `idx_ua_user` (`user_id`,`created_at`),
  CONSTRAINT `fk_ua_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ua_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `user_activities` WRITE;
/*!40000 ALTER TABLE `user_activities` DISABLE KEYS */;
INSERT INTO `user_activities` VALUES (2,2,'view',15,NULL,'2026-12-14 13:13:00');
INSERT INTO `user_activities` VALUES (3,2,'view',15,NULL,'2026-12-14 13:19:18');
INSERT INTO `user_activities` VALUES (4,2,'view',15,NULL,'2026-12-14 13:19:20');
INSERT INTO `user_activities` VALUES (5,2,'view',6,NULL,'2026-12-14 13:29:56');
INSERT INTO `user_activities` VALUES (6,2,'view',6,NULL,'2026-12-14 13:30:24');
INSERT INTO `user_activities` VALUES (7,2,'view',6,NULL,'2026-12-14 13:30:27');
INSERT INTO `user_activities` VALUES (8,2,'view',6,NULL,'2026-12-14 13:30:40');
INSERT INTO `user_activities` VALUES (9,2,'view',6,NULL,'2026-12-14 13:49:37');
INSERT INTO `user_activities` VALUES (10,2,'view',6,NULL,'2026-12-14 13:49:40');
INSERT INTO `user_activities` VALUES (12,2,'view',15,NULL,'2026-12-14 13:59:19');
INSERT INTO `user_activities` VALUES (13,2,'view',12,NULL,'2026-12-15 12:58:38');
INSERT INTO `user_activities` VALUES (14,2,'view',12,NULL,'2026-12-15 12:58:40');
INSERT INTO `user_activities` VALUES (15,2,'view',13,NULL,'2026-12-15 13:21:26');
INSERT INTO `user_activities` VALUES (16,2,'view',13,NULL,'2026-12-15 13:21:28');
/*!40000 ALTER TABLE `user_activities` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `role` enum('customer','admin','staff') NOT NULL DEFAULT 'customer',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `points` int(10) unsigned NOT NULL DEFAULT 0,
  `lifetime_points` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Quản trị viên','admin@bookstore.vn','$2y$10$IOX3uNxfLMG8dA6VTv1.1uo0IPAZzc1MMF3uCCssj6O5mmNWnMIl6','0900000000','TP.HCM','admin',1,0,0,'2026-11-04 07:19:37');
INSERT INTO `users` VALUES (2,'Nguyễn Văn An','an@example.com','$2y$10$Refp5DDfkY6basULrB.EveaI7.S/0xxLDVe.76Z9c0LGPJROsIvhG','0911111111','12 Lê Lợi, Q.1','customer',1,145,245,'2026-11-04 07:19:37');
INSERT INTO `users` VALUES (5,'NV1','nv1@gmail.com','$2y$10$MsNyK/ltV7DzTVZZvWjTAuDJDB0MnS9iPjKqgG2VRekEKM17MtMh6','0856222145',NULL,'staff',1,0,0,'2026-12-15 14:00:57');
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

