-- ═══════════════════════════════════════════════════
-- PAYODHARA — Migration: Customer Auth via WhatsApp OTP
-- Run AFTER database.sql, via phpMyAdmin Import or SQL tab
-- ═══════════════════════════════════════════════════

-- ─── CUSTOMERS ──────────────────────────────
DROP TABLE IF EXISTS `customers`;
CREATE TABLE `customers` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `whatsapp_number` VARCHAR(20) NOT NULL UNIQUE,
  `name` VARCHAR(120),
  `email` VARCHAR(140),
  `default_address_line1` VARCHAR(200),
  `default_address_line2` VARCHAR(200),
  `default_city` VARCHAR(100),
  `default_state` VARCHAR(100),
  `default_pincode` VARCHAR(10),
  `is_verified` TINYINT(1) DEFAULT 1,
  `last_login_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `phone_idx` (`whatsapp_number`),
  KEY `email_idx` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── WHATSAPP OTP ──────────────────────────
DROP TABLE IF EXISTS `whatsapp_otp`;
CREATE TABLE `whatsapp_otp` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `whatsapp_number` VARCHAR(20) NOT NULL,
  `otp_hash` VARCHAR(255) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `attempts` INT(11) DEFAULT 0,
  `used` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `phone_idx` (`whatsapp_number`),
  KEY `expires_idx` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── Link orders to customers ──────────────
ALTER TABLE `orders`
  ADD COLUMN `customer_id` INT(11) NULL AFTER `id`,
  ADD INDEX `customer_idx` (`customer_id`);

-- ─── Extra SMTP settings entries ───────────
INSERT INTO `settings` (`key_name`,`value`) VALUES
('smtp_host',''),
('smtp_port','587'),
('smtp_user',''),
('smtp_pass',''),
('smtp_encryption','tls'),
('smtp_from_email','orders@payodharafoods.com'),
('smtp_from_name','Payodhara Foods'),
('order_notification_email','sharma.manish53@gmail.com')
ON DUPLICATE KEY UPDATE value = value;
