-- Migration: add hierarchical categories for menu (parent_id)
-- Adds `parent_id` to `menu_categories`, creates top-level 'Foods' and 'Drinks'
-- and maps existing categories under them when appropriate.

-- Ensure no leftover helper procedures remain
DROP PROCEDURE IF EXISTS add_parent_id_if_missing;

-- Add parent_id column (plain ALTER). If this errors because the column already exists,
-- phpMyAdmin will show the error but the remaining statements may still run depending on import mode.
ALTER TABLE `menu_categories` ADD COLUMN `parent_id` INT NULL AFTER `name`;

-- Create top-level categories if they don't exist
INSERT INTO menu_categories (name)
SELECT 'Foods' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM menu_categories WHERE name = 'Foods');
INSERT INTO menu_categories (name)
SELECT 'Drinks' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM menu_categories WHERE name = 'Drinks');

-- Map obvious drink categories to Drinks (names containing 'drink' or common drink series)
UPDATE menu_categories mc
JOIN (SELECT category_id FROM menu_categories WHERE name = 'Drinks' LIMIT 1) d ON 1=1
SET mc.parent_id = d.category_id
WHERE mc.parent_id IS NULL AND (
  LOWER(mc.name) LIKE '%drink%' OR
  LOWER(mc.name) LIKE '%frappe%' OR
  LOWER(mc.name) LIKE '%coffee%' OR
  LOWER(mc.name) LIKE '%milk series%' OR
  LOWER(mc.name) LIKE '%matcha%'
);

-- Map remaining categories (non-Drinks) to Foods if they don't already have a parent
UPDATE menu_categories mc
JOIN (SELECT category_id FROM menu_categories WHERE name = 'Foods' LIMIT 1) f ON 1=1
SET mc.parent_id = f.category_id
WHERE mc.parent_id IS NULL AND mc.name <> 'Foods' AND mc.name <> 'Drinks';

-- Ensure parent_id for top-level categories is NULL
UPDATE menu_categories SET parent_id = NULL WHERE name IN ('Foods','Drinks');

-- Add FK constraint (may error if already present)
ALTER TABLE `menu_categories` ADD CONSTRAINT `fk_menu_categories_parent` FOREIGN KEY (`parent_id`) REFERENCES `menu_categories`(`category_id`) ON DELETE SET NULL;
