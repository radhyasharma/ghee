-- ═══════════════════════════════════════════════════
-- PAYODHARA — Migration: Generic Product Option Groups
-- (e.g. Bottle Type: Pet Bottle / Glass Bottle +₹50)
-- Run AFTER database.sql (and migration-customer-auth.sql),
-- via phpMyAdmin Import or SQL tab.
-- Safe to re-run: uses CREATE TABLE IF NOT EXISTS,
-- guarded ALTER, and idempotent INSERTs.
-- ═══════════════════════════════════════════════════

SET FOREIGN_KEY_CHECKS=0;

-- ─── OPTION GROUPS ───────────────────────────
-- A reusable group of choices (e.g. "Bottle Type", "Packaging")
CREATE TABLE IF NOT EXISTS `option_groups` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `slug` VARCHAR(80) NOT NULL UNIQUE,
  `display_type` ENUM('radio','select') NOT NULL DEFAULT 'radio',
  `is_required` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT(11) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── OPTION VALUES ───────────────────────────
-- Choices inside a group, with a price delta vs. base variant price
CREATE TABLE IF NOT EXISTS `option_values` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `group_id` INT(11) NOT NULL,
  `label` VARCHAR(100) NOT NULL,
  `price_delta` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `is_default` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` INT(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `group_idx` (`group_id`),
  CONSTRAINT `option_values_group_fk`
    FOREIGN KEY (`group_id`) REFERENCES `option_groups`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── CATEGORY → GROUP PIVOT ──────────────────
-- Attach a group to every product in a category (e.g. all Oils get Bottle Type)
CREATE TABLE IF NOT EXISTS `category_option_groups` (
  `category_id` INT(11) NOT NULL,
  `group_id` INT(11) NOT NULL,
  `sort_order` INT(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`category_id`, `group_id`),
  KEY `cog_group_idx` (`group_id`),
  CONSTRAINT `cog_cat_fk`
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE,
  CONSTRAINT `cog_group_fk`
    FOREIGN KEY (`group_id`) REFERENCES `option_groups`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── PRODUCT → GROUP PIVOT ───────────────────
-- Attach a group to one specific product (extra / override)
CREATE TABLE IF NOT EXISTS `product_option_groups` (
  `product_id` INT(11) NOT NULL,
  `group_id` INT(11) NOT NULL,
  `sort_order` INT(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`product_id`, `group_id`),
  KEY `pog_group_idx` (`group_id`),
  CONSTRAINT `pog_prod_fk`
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE,
  CONSTRAINT `pog_group_fk`
    FOREIGN KEY (`group_id`) REFERENCES `option_groups`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── ORDER ITEMS: snapshot of chosen options ─
-- Adds a JSON column. Idempotent guard so re-running the file does not error.
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME   = 'order_items'
    AND COLUMN_NAME  = 'selected_options'
);
SET @ddl := IF(@col_exists = 0,
  'ALTER TABLE `order_items` ADD COLUMN `selected_options` TEXT NULL AFTER `variant_name`',
  'SELECT 1');
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET FOREIGN_KEY_CHECKS=1;

-- ═══════════════════════════════════════════════════
-- SEED — Bottle Type for the Oils category (idempotent)
-- ═══════════════════════════════════════════════════

-- Insert the group only if it doesn't already exist (slug is UNIQUE).
INSERT INTO `option_groups` (`name`,`slug`,`display_type`,`is_required`,`sort_order`)
VALUES ('Bottle Type','bottle-type','radio',1,0)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

SET @bottle_group := (SELECT `id` FROM `option_groups` WHERE `slug` = 'bottle-type' LIMIT 1);

-- Insert "Pet Bottle" only if a value with that label doesn't exist in the group.
INSERT INTO `option_values` (`group_id`,`label`,`price_delta`,`is_default`,`sort_order`)
SELECT @bottle_group, 'Pet Bottle', 0.00, 1, 0
WHERE NOT EXISTS (
  SELECT 1 FROM `option_values` WHERE `group_id` = @bottle_group AND `label` = 'Pet Bottle'
);

-- Insert "Glass Bottle" (+₹50) only if not already there.
INSERT INTO `option_values` (`group_id`,`label`,`price_delta`,`is_default`,`sort_order`)
SELECT @bottle_group, 'Glass Bottle', 50.00, 0, 1
WHERE NOT EXISTS (
  SELECT 1 FROM `option_values` WHERE `group_id` = @bottle_group AND `label` = 'Glass Bottle'
);

-- Attach the Bottle Type group to the Oils category (slug = "oils").
INSERT IGNORE INTO `category_option_groups` (`category_id`, `group_id`, `sort_order`)
SELECT `id`, @bottle_group, 0 FROM `categories` WHERE `slug` = 'oils';
