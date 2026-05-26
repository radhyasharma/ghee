-- ═══════════════════════════════════════════════════
-- PAYODHARA — Database Schema
-- Import this in Hostinger phpMyAdmin once, before first use
-- ═══════════════════════════════════════════════════

SET FOREIGN_KEY_CHECKS=0;
SET sql_mode = 'NO_AUTO_VALUE_ON_ZERO';

-- ─── CATEGORIES ──────────────────────────────
DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(140) NOT NULL UNIQUE,
  `description` TEXT,
  `image` VARCHAR(255),
  `sort_order` INT(11) DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `slug_idx` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── PRODUCTS ────────────────────────────────
DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `category_id` INT(11),
  `name` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(220) NOT NULL UNIQUE,
  `short_description` VARCHAR(500),
  `description` TEXT,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `compare_at_price` DECIMAL(10,2) DEFAULT NULL,
  `sku` VARCHAR(80),
  `stock` INT(11) DEFAULT 0,
  `image` VARCHAR(255),
  `gallery` TEXT, -- JSON array of additional image filenames
  `tag_label` VARCHAR(50),  -- e.g. "Bestseller", "New", "Trending"
  `rating_avg` DECIMAL(3,2) DEFAULT 0,
  `rating_count` INT(11) DEFAULT 0,
  `is_featured` TINYINT(1) DEFAULT 0,
  `is_new` TINYINT(1) DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `meta_title` VARCHAR(200),
  `meta_description` VARCHAR(500),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `slug_idx` (`slug`),
  KEY `category_idx` (`category_id`),
  KEY `featured_idx` (`is_featured`),
  KEY `new_idx` (`is_new`),
  CONSTRAINT `products_category_fk` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── PRODUCT VARIANTS (sizes/weights) ────────
DROP TABLE IF EXISTS `product_variants`;
CREATE TABLE `product_variants` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `product_id` INT(11) NOT NULL,
  `name` VARCHAR(80) NOT NULL,             -- e.g. "500 ml", "1 kg"
  `price` DECIMAL(10,2) NOT NULL,
  `compare_at_price` DECIMAL(10,2) DEFAULT NULL,
  `sku` VARCHAR(80),
  `stock` INT(11) DEFAULT 0,
  `sort_order` INT(11) DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `product_idx` (`product_id`),
  CONSTRAINT `variants_product_fk` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── ORDERS ──────────────────────────────────
DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `order_number` VARCHAR(40) NOT NULL UNIQUE,
  `customer_name` VARCHAR(120) NOT NULL,
  `customer_email` VARCHAR(140) NOT NULL,
  `customer_phone` VARCHAR(20) NOT NULL,
  `address_line1` VARCHAR(200) NOT NULL,
  `address_line2` VARCHAR(200),
  `city` VARCHAR(100) NOT NULL,
  `state` VARCHAR(100) NOT NULL,
  `pincode` VARCHAR(10) NOT NULL,
  `subtotal` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `shipping_charge` DECIMAL(10,2) DEFAULT 0,
  `discount` DECIMAL(10,2) DEFAULT 0,
  `total` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `payment_method` ENUM('cod','razorpay') NOT NULL DEFAULT 'cod',
  `payment_status` ENUM('pending','paid','failed','refunded') DEFAULT 'pending',
  `razorpay_order_id` VARCHAR(80),
  `razorpay_payment_id` VARCHAR(80),
  `razorpay_signature` VARCHAR(255),
  `order_status` ENUM('placed','confirmed','packed','shipped','delivered','cancelled','returned') DEFAULT 'placed',
  `tracking_number` VARCHAR(80),
  `notes` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `order_number_idx` (`order_number`),
  KEY `email_idx` (`customer_email`),
  KEY `status_idx` (`order_status`),
  KEY `payment_status_idx` (`payment_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── ORDER ITEMS ─────────────────────────────
DROP TABLE IF EXISTS `order_items`;
CREATE TABLE `order_items` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `order_id` INT(11) NOT NULL,
  `product_id` INT(11),
  `variant_id` INT(11),
  `product_name` VARCHAR(200) NOT NULL,
  `variant_name` VARCHAR(80),
  `unit_price` DECIMAL(10,2) NOT NULL,
  `quantity` INT(11) NOT NULL,
  `line_total` DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `order_idx` (`order_id`),
  CONSTRAINT `items_order_fk` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── ADMIN USERS ─────────────────────────────
DROP TABLE IF EXISTS `admin_users`;
CREATE TABLE `admin_users` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(60) NOT NULL UNIQUE,
  `email` VARCHAR(140) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(120),
  `role` ENUM('superadmin','manager') DEFAULT 'manager',
  `is_active` TINYINT(1) DEFAULT 1,
  `last_login_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── CONTACT MESSAGES ────────────────────────
DROP TABLE IF EXISTS `contact_messages`;
CREATE TABLE `contact_messages` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(140) NOT NULL,
  `phone` VARCHAR(20),
  `subject` VARCHAR(200),
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `read_idx` (`is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── NEWSLETTER ──────────────────────────────
DROP TABLE IF EXISTS `newsletter_subscribers`;
CREATE TABLE `newsletter_subscribers` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(140) NOT NULL UNIQUE,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── SETTINGS (key-value store for site config) ──
DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `key_name` VARCHAR(80) NOT NULL,
  `value` TEXT,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`key_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ═══════════════════════════════════════════════════
-- SEED DATA
-- ═══════════════════════════════════════════════════

-- Default admin: username=admin, password=admin123 (CHANGE IMMEDIATELY)
INSERT INTO `admin_users` (`username`,`email`,`password_hash`,`full_name`,`role`) VALUES
('admin','admin@payodhara.com','$2y$10$DkuZGWXyIIgjlPmaZ8e8wOZbPbi9wHHSkqXxnmdU3OIfo10YQVIOC','Site Administrator','superadmin');
-- ^ password_hash above is for: admin123

-- Default settings
INSERT INTO `settings` (`key_name`,`value`) VALUES
('site_name','Payodhara'),
('site_email','care@payodhara.com'),
('site_phone','+91 9876543210'),
('shipping_charge','60'),
('free_shipping_above','999'),
('razorpay_key_id',''),
('razorpay_key_secret',''),
('razorpay_enabled','0'),
('cod_enabled','1'),
('currency_symbol','₹');

-- Sample categories
INSERT INTO `categories` (`name`,`slug`,`description`,`sort_order`) VALUES
('A2 Ghee','ghee','Bilona-method A2 ghee from grass-fed Gir cows',1),
('Atta & Flours','atta','Stoneground heritage grains',2),
('Cold-Pressed Oils','oils','Wood-mill (kachchi ghani) oils',3),
('Pickles','pickles','Sun-dried, naturally fermented pickles',4),
('Honey','honey','Raw, unprocessed forest honey',5),
('Healthy Breakfast','breakfast','Wholesome morning staples',6),
('Immunity Boosters','immunity','Ayurvedic preparations',7);

-- Sample products
INSERT INTO `products` (`category_id`,`name`,`slug`,`short_description`,`description`,`price`,`compare_at_price`,`sku`,`stock`,`tag_label`,`rating_avg`,`rating_count`,`is_featured`,`is_new`) VALUES
(1,'Gir Cow A2 Ghee · Bilona Made','gir-cow-a2-ghee','Hand-churned from cultured curd of grass-fed Gir cows','Our A2 Ghee comes from curd, not milk or malai, using the traditional Bilona method—slow-churned, never mass-produced. Sourced from free-grazing Gir cows raised stress-free and hormone-free.',1120.00,1350.00,'GHE-A2-500',45,'Bestseller',4.91,2793,1,0),
(2,'Khapli (Emmer) Wheat Atta','khapli-wheat-atta','Stoneground · High Fibre · Diabetic-friendly','Ancient emmer wheat, traditionally ground on stone wheels at low speeds to retain bran and germ. Higher protein, lower glycemic index than modern wheat.',414.00,499.00,'ATA-KHA-2K',120,'Must Try',4.66,411,1,0),
(3,'Stone-Pressed Black Mustard Oil','black-mustard-oil','Kachchi Ghani · Pungent · Pure','Cold-pressed using a wooden ghani (mortar) at low temperatures. Retains all nutrients, natural pungency, and the deep aroma of authentic mustard oil.',324.00,390.00,'OIL-MUS-1L',80,'Trending',4.92,205,1,0),
(5,'Wild Forest Honey','wild-forest-honey','Cold-extracted · Unprocessed · Multifloral','Harvested ethically from forest beehives. Unheated, unfiltered, unpasteurised—just as nature made it.',489.00,589.00,'HON-WIL-500',60,'Raw & Wild',4.72,537,1,0),
(7,'Amlaprash (Chyawanprash)','amlaprash','With 40 herbs & A2 ghee · Ayurvedic','Hand-prepared in small batches following the original Charaka Samhita recipe. With wild amla, A2 ghee, raw honey, and 40+ Ayurvedic herbs.',547.00,659.00,'AMP-500',35,'Ayurvedic',4.90,525,1,0),
(3,'Stone-Pressed Groundnut Oil','groundnut-oil','Wood Mill · Unrefined · Nutty','Slow-pressed peanut oil with rich nutty flavour. High smoke point makes it perfect for Indian cooking.',369.00,445.00,'OIL-GRO-1L',95,'Nutty & Rich',4.91,105,1,0),
(4,'Green Chilly Pickle · Sun-Dried','green-chilly-pickle','Naturally fermented · 14-day cure','Slow sun-cured chillies in mustard oil and traditional spices. No vinegar, no preservatives.',289.00,349.00,'PIC-GRC-300',40,'New Arrival',4.92,13,0,1),
(6,'High Protein Oats · Cocoa','protein-oats-cocoa','Vegan · Gluten-free · 12g protein','Steel-cut oats fortified with plant protein, cocoa, and dates. A nourishing breakfast in five minutes.',580.00,699.00,'OAT-COC-6P',70,'New Arrival',5.00,9,0,1),
(2,'Multigrain Atta · 7-Grain Blend','multigrain-atta','Stoneground · Diabetic-friendly','Wheat, jowar, bajra, ragi, oats, channa dal, and soyabean—stone-milled together for a balanced, fibre-rich roti.',660.00,795.00,'ATA-MUL-5K',50,'New',5.00,4,0,1),
(4,'Red Chilly Pickle · Sun-Dried','red-chilly-pickle','Slow fermented · Hand-cut','Whole red chillies cured slowly in mustard oil with hand-pounded spices. A staple for parathas and dal-rice.',289.00,349.00,'PIC-RDC-300',38,'New',4.80,5,0,1),
(3,'Stone-Pressed Olive Oil','olive-oil','Extra-virgin · Mediterranean','Cold-pressed extra-virgin olive oil sourced from small Mediterranean farms.',822.00,990.00,'OIL-OLI-500',25,'New',5.00,1,0,1),
(2,'Sattu Atta · Roasted Bengal Gram','sattu-atta','Plant protein · Cooling','Traditional Bihar-style roasted bengal gram flour. High protein, naturally cooling for summer drinks and parathas.',240.00,290.00,'ATA-SAT-1K',85,'New',5.00,3,0,1);

-- Sample variants
INSERT INTO `product_variants` (`product_id`,`name`,`price`,`compare_at_price`,`sku`,`stock`,`sort_order`) VALUES
(1,'500 ml',1120.00,1350.00,'GHE-A2-500',30,1),
(1,'1 ltr',1975.00,2380.00,'GHE-A2-1L',20,2),
(1,'2 ltr (twin pack)',3950.00,4760.00,'GHE-A2-2L',10,3),
(2,'2 kg',414.00,499.00,'ATA-KHA-2K',80,1),
(2,'5 kg',995.00,1199.00,'ATA-KHA-5K',40,2),
(3,'1 ltr',324.00,390.00,'OIL-MUS-1L',60,1),
(3,'5 ltr (tin)',1599.00,1899.00,'OIL-MUS-5L',20,2),
(4,'500 g',489.00,589.00,'HON-WIL-500',60,1),
(5,'500 g',547.00,659.00,'AMP-500',25,1),
(5,'1 kg',1037.00,1249.00,'AMP-1K',10,2),
(6,'1 ltr',369.00,445.00,'OIL-GRO-1L',95,1),
(7,'300 g',289.00,349.00,'PIC-GRC-300',40,1),
(8,'Pack of 6',580.00,699.00,'OAT-COC-6P',70,1),
(9,'5 kg',660.00,795.00,'ATA-MUL-5K',50,1),
(10,'300 g',289.00,349.00,'PIC-RDC-300',38,1),
(11,'500 ml',822.00,990.00,'OIL-OLI-500',25,1),
(12,'1 kg',240.00,290.00,'ATA-SAT-1K',85,1);

SET FOREIGN_KEY_CHECKS=1;
