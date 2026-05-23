-- Migration: Add Milk Tea & Coolers, Remove Soft Drinks
-- Date: 2026-05-08

-- Step 1: Delete menu items in Soft Drinks category (category_id 5)
DELETE FROM menu_items WHERE category_id = 5;

-- Step 2: Delete Soft Drinks category itself
DELETE FROM menu_categories WHERE category_id = 5;

-- Step 3: Add Milk Tea category (under Drinks - parent_id 2)
INSERT INTO menu_categories (category_id, parent_id, name, description, is_active) 
VALUES (19, 2, 'Milk Tea', 'Milk tea beverages', 1)
ON DUPLICATE KEY UPDATE description = VALUES(description), is_active = VALUES(is_active);

-- Step 4: Add Coolers category (under Drinks - parent_id 2)
INSERT INTO menu_categories (category_id, parent_id, name, description, is_active) 
VALUES (20, 2, 'Coolers', 'Cold beverages and coolers', 1)
ON DUPLICATE KEY UPDATE description = VALUES(description), is_active = VALUES(is_active);

-- Step 5: Add Milk Tea items
INSERT INTO menu_items (menu_id, category_id, name, description, price, is_available, availability, prep_time_mins) 
VALUES 
  (100, 19, 'Bobba Pearl Milk Tea — Chocolate', 'Chocolate milk tea with boba pearls', 79.00, 1, 'available', 5),
  (101, 19, 'Bobba Pearl Milk Tea — Hokkaido', 'Hokkaido milk tea with boba pearls', 79.00, 1, 'available', 5),
  (102, 19, 'Bobba Pearl Milk Tea — Okinawa', 'Okinawa milk tea with boba pearls', 79.00, 1, 'available', 5),
  (103, 19, 'Bobba Pearl Milk Tea — Taro', 'Taro milk tea with boba pearls', 79.00, 1, 'available', 5),
  (104, 19, 'Bobba Pearl Milk Tea — Wintermelon', 'Wintermelon milk tea with boba pearls', 79.00, 1, 'available', 5),
  (105, 19, 'Bobba Pearl Milk Tea — Matcha', 'Matcha milk tea with boba pearls', 79.00, 1, 'available', 5),
  (106, 19, 'Fruit Tea — Four Season', 'Four season fruit tea', 65.00, 1, 'available', 5),
  (107, 19, 'Fruit Tea — Green Apple', 'Green apple fruit tea', 65.00, 1, 'available', 5),
  (108, 19, 'Fruit Tea — Peach', 'Peach fruit tea', 65.00, 1, 'available', 5),
  (109, 19, 'Fruit Tea — Lychee', 'Lychee fruit tea', 65.00, 1, 'available', 5)
ON DUPLICATE KEY UPDATE description = VALUES(description), price = VALUES(price);

-- Step 6: Add Coolers items
INSERT INTO menu_items (menu_id, category_id, name, description, price, is_available, availability, prep_time_mins) 
VALUES 
  (110, 20, 'Halo-Halo', 'Mixed shaved ice with sweetened ingredients', 100.00, 1, 'available', 8),
  (111, 20, 'Mais con Yelo', 'Sweet corn with shaved ice', 85.00, 1, 'available', 5)
ON DUPLICATE KEY UPDATE description = VALUES(description), price = VALUES(price);
