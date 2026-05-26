-- ═══════════════════════════════════════════════════
-- PAYODHARA — Migration: Generic Product Options
-- (e.g. "Bottle Type: Pet / Glass +₹50" for Oil category)
--
-- Run AFTER database.sql, via phpMyAdmin Import or SQL tab
-- This migration is idempotent — safe to re-run.
-- ═══════════════════════════════════════════════════

-- ─── PRODUCT OPTIONS (groups, e.g. "Bottle Type") ───
-- Either category_id OR product_id is set.
-- A category-level option is inherited by every product in that category.
-- A product-level option applies to that single product only.
CREATE TABLE IF NOT EXISTS `product_options` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `product_id` INT(11) NULL,
  `category_id` INT(11) NULL,
  `label` VARCHAR(80) NOT NULL,
  `is_required` TINYINT(1) DEFAULT 1,
  `sort_order` INT(11) DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `product_idx` (`product_id`),
  KEY `category_idx` (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── PRODUCT OPTION VALUES (e.g. "Pet Bottle", "Glass Bottle +₹50") ───
CREATE TABLE IF NOT EXISTS `product_option_values` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `option_id` INT(11) NOT NULL,
  `label` VARCHAR(80) NOT NULL,
  `price_modifier` DECIMAL(10,2) DEFAULT 0,
  `sort_order` INT(11) DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `option_idx` (`option_id`),
  CONSTRAINT `pov_option_fk` FOREIGN KEY (`option_id`)
    REFERENCES `product_options` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── Persist selected options on each order line ────
-- options_text is a human-readable summary like:
--   "Bottle Type: Glass Bottle (+₹50.00)"
-- so order history / emails / admin order-detail can display it
-- without having to look up option ids.
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'order_items'
    AND COLUMN_NAME = 'options_text'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE `order_items` ADD COLUMN `options_text` VARCHAR(500) NULL AFTER `variant_name`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ─── Seed: Bottle Type option for the Oil category ──
-- Looks up the Oil category (by name or slug) and inserts the option
-- only if it doesn't already exist. Safe to re-run.
INSERT INTO `product_options` (`category_id`, `label`, `is_required`, `sort_order`, `is_active`)
SELECT c.id, 'Bottle Type', 1, 0, 1
FROM `categories` c
WHERE (LOWER(c.name) = 'oil' OR LOWER(c.slug) = 'oil' OR LOWER(c.name) LIKE '%oil%')
  AND NOT EXISTS (
    SELECT 1 FROM `product_options` po
    WHERE po.category_id = c.id AND po.label = 'Bottle Type'
  )
LIMIT 1;

-- Pet Bottle (₹0)
INSERT INTO `product_option_values` (`option_id`, `label`, `price_modifier`, `sort_order`, `is_active`)
SELECT po.id, 'Pet Bottle', 0.00, 0, 1
FROM `product_options` po
JOIN `categories` c ON c.id = po.category_id
WHERE (LOWER(c.name) = 'oil' OR LOWER(c.slug) = 'oil' OR LOWER(c.name) LIKE '%oil%')
  AND po.label = 'Bottle Type'
  AND NOT EXISTS (
    SELECT 1 FROM `product_option_values` pov
    WHERE pov.option_id = po.id AND pov.label = 'Pet Bottle'
  );

-- Glass Bottle (+₹50)
INSERT INTO `product_option_values` (`option_id`, `label`, `price_modifier`, `sort_order`, `is_active`)
SELECT po.id, 'Glass Bottle', 50.00, 1, 1
FROM `product_options` po
JOIN `categories` c ON c.id = po.category_id
WHERE (LOWER(c.name) = 'oil' OR LOWER(c.slug) = 'oil' OR LOWER(c.name) LIKE '%oil%')
  AND po.label = 'Bottle Type'
  AND NOT EXISTS (
    SELECT 1 FROM `product_option_values` pov
    WHERE pov.option_id = po.id AND pov.label = 'Glass Bottle'
  );
