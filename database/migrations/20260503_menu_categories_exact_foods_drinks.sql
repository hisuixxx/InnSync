-- Seed the exact menu category hierarchy requested for the restaurant admin page.

-- Create the top-level parents if missing.
INSERT INTO menu_categories (name, parent_id)
SELECT 'Foods', NULL
WHERE NOT EXISTS (SELECT 1 FROM menu_categories WHERE name = 'Foods' AND parent_id IS NULL);

INSERT INTO menu_categories (name, parent_id)
SELECT 'Drinks', NULL
WHERE NOT EXISTS (SELECT 1 FROM menu_categories WHERE name = 'Drinks' AND parent_id IS NULL);

SET @foods_id := (SELECT category_id FROM menu_categories WHERE name = 'Foods' AND parent_id IS NULL LIMIT 1);
SET @drinks_id := (SELECT category_id FROM menu_categories WHERE name = 'Drinks' AND parent_id IS NULL LIMIT 1);

-- Foods children
INSERT INTO menu_categories (name, parent_id)
SELECT 'Value Meals (serve with juice)', @foods_id
WHERE NOT EXISTS (
  SELECT 1 FROM menu_categories WHERE name = 'Value Meals (serve with juice)' AND parent_id = @foods_id
);

INSERT INTO menu_categories (name, parent_id)
SELECT 'Pizza', @foods_id
WHERE NOT EXISTS (SELECT 1 FROM menu_categories WHERE name = 'Pizza' AND parent_id = @foods_id);

INSERT INTO menu_categories (name, parent_id)
SELECT 'Burgers', @foods_id
WHERE NOT EXISTS (SELECT 1 FROM menu_categories WHERE name = 'Burgers' AND parent_id = @foods_id);

INSERT INTO menu_categories (name, parent_id)
SELECT 'Fries & Snacks', @foods_id
WHERE NOT EXISTS (SELECT 1 FROM menu_categories WHERE name = 'Fries & Snacks' AND parent_id = @foods_id);

INSERT INTO menu_categories (name, parent_id)
SELECT 'Pasta / Snack - Pasta (serve with juice)', @foods_id
WHERE NOT EXISTS (
  SELECT 1 FROM menu_categories WHERE name = 'Pasta / Snack - Pasta (serve with juice)' AND parent_id = @foods_id
);

-- Drinks children
INSERT INTO menu_categories (name, parent_id)
SELECT 'Soft Drinks & Juices', @drinks_id
WHERE NOT EXISTS (SELECT 1 FROM menu_categories WHERE name = 'Soft Drinks & Juices' AND parent_id = @drinks_id);

INSERT INTO menu_categories (name, parent_id)
SELECT 'Beer / Alcohol', @drinks_id
WHERE NOT EXISTS (SELECT 1 FROM menu_categories WHERE name = 'Beer / Alcohol' AND parent_id = @drinks_id);

INSERT INTO menu_categories (name, parent_id)
SELECT 'Coffee - Hot (10 oz)', @drinks_id
WHERE NOT EXISTS (SELECT 1 FROM menu_categories WHERE name = 'Coffee - Hot (10 oz)' AND parent_id = @drinks_id);

INSERT INTO menu_categories (name, parent_id)
SELECT 'Coffee - Iced (16 oz)', @drinks_id
WHERE NOT EXISTS (SELECT 1 FROM menu_categories WHERE name = 'Coffee - Iced (16 oz)' AND parent_id = @drinks_id);

INSERT INTO menu_categories (name, parent_id)
SELECT 'Frappe (16 oz)', @drinks_id
WHERE NOT EXISTS (SELECT 1 FROM menu_categories WHERE name = 'Frappe (16 oz)' AND parent_id = @drinks_id);

INSERT INTO menu_categories (name, parent_id)
SELECT 'Milk Series (16 oz)', @drinks_id
WHERE NOT EXISTS (SELECT 1 FROM menu_categories WHERE name = 'Milk Series (16 oz)' AND parent_id = @drinks_id);

INSERT INTO menu_categories (name, parent_id)
SELECT 'Matcha Series (16 oz Cold / 10 oz Hot)', @drinks_id
WHERE NOT EXISTS (
  SELECT 1 FROM menu_categories WHERE name = 'Matcha Series (16 oz Cold / 10 oz Hot)' AND parent_id = @drinks_id
);

-- Map existing items to the closest requested categories.
SET @value_meals_id := (SELECT category_id FROM menu_categories WHERE name = 'Value Meals (serve with juice)' AND parent_id = @foods_id LIMIT 1);
SET @soft_drinks_id := (SELECT category_id FROM menu_categories WHERE name = 'Soft Drinks & Juices' AND parent_id = @drinks_id LIMIT 1);

UPDATE menu_items SET category_id = @value_meals_id WHERE menu_id IN (1, 2, 3);
UPDATE menu_items SET category_id = @soft_drinks_id WHERE menu_id = 4;

-- Remove the old placeholder children if they are no longer used.
DELETE FROM menu_categories WHERE name IN ('Breakfast', 'Main Course');
