-- Remove any leftover helper procedures
DROP PROCEDURE IF EXISTS add_room_columns_if_missing;
DROP PROCEDURE IF EXISTS add_menu_image_column_if_missing;

-- Add room metadata columns
ALTER TABLE `rooms` ADD COLUMN `rate_label` VARCHAR(80) NULL AFTER `room_type`;
ALTER TABLE `rooms` ADD COLUMN `stay_time_label` VARCHAR(120) NULL AFTER `rate_label`;
ALTER TABLE `rooms` ADD COLUMN `is_air_conditioned` TINYINT(1) NOT NULL DEFAULT 1 AFTER `stay_time_label`;
ALTER TABLE `rooms` ADD COLUMN `includes_breakfast` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_air_conditioned`;
ALTER TABLE `rooms` ADD COLUMN `inclusions` TEXT NULL AFTER `includes_breakfast`;
ALTER TABLE `rooms` ADD COLUMN `room_description` TEXT NULL AFTER `inclusions`;
ALTER TABLE `rooms` ADD COLUMN `image_url` VARCHAR(255) NULL AFTER `room_description`;
ALTER TABLE `rooms` ADD COLUMN `additional_hour_rate` DECIMAL(10,2) NULL AFTER `image_url`;

-- Add image_url to menu_items
ALTER TABLE `menu_items` ADD COLUMN `image_url` VARCHAR(255) NULL AFTER `description`;

INSERT INTO room_categories (name, description)
SELECT 'Single Room', 'Single occupancy rooms with regular and transient options.'
WHERE NOT EXISTS (SELECT 1 FROM room_categories WHERE name = 'Single Room');

INSERT INTO room_categories (name, description)
SELECT 'De Luxe Room', 'De luxe rooms for 2 to 4 guests with regular and transient options.'
WHERE NOT EXISTS (SELECT 1 FROM room_categories WHERE name = 'De Luxe Room');

INSERT INTO room_categories (name, description)
SELECT 'Executive Suite', 'Executive suite rooms for 2 guests.'
WHERE NOT EXISTS (SELECT 1 FROM room_categories WHERE name = 'Executive Suite');

INSERT INTO room_categories (name, description)
SELECT 'Family Room', 'Family rooms for 4 to 5 guests.'
WHERE NOT EXISTS (SELECT 1 FROM room_categories WHERE name = 'Family Room');

INSERT INTO room_categories (name, description)
SELECT 'Dormitory', 'Dormitory rooms with shared setup.'
WHERE NOT EXISTS (SELECT 1 FROM room_categories WHERE name = 'Dormitory');

SET @single_cat := (SELECT room_category_id FROM room_categories WHERE name = 'Single Room' LIMIT 1);
SET @deluxe_cat := (SELECT room_category_id FROM room_categories WHERE name = 'De Luxe Room' LIMIT 1);
SET @suite_cat := (SELECT room_category_id FROM room_categories WHERE name = 'Executive Suite' LIMIT 1);
SET @family_cat := (SELECT room_category_id FROM room_categories WHERE name = 'Family Room' LIMIT 1);
SET @dorm_cat := (SELECT room_category_id FROM room_categories WHERE name = 'Dormitory' LIMIT 1);

UPDATE rooms
SET category_id = @single_cat
WHERE room_number IN ('207', '209', '301', '302', '303', '304');

UPDATE rooms
SET category_id = @deluxe_cat
WHERE room_number IN ('204', '205', '206', '305', '306', '307', '308', '309');

UPDATE rooms
SET category_id = @suite_cat
WHERE room_number IN ('103', '310');

UPDATE rooms
SET category_id = @family_cat
WHERE room_number IN ('101', '202');

UPDATE rooms
SET category_id = @dorm_cat
WHERE room_number IN ('208');

UPDATE rooms
SET
  rate_label = 'Regular Overnight',
  stay_time_label = 'Check-in 12:00 PM / Check-out 12:00 PM',
  includes_breakfast = 1,
  is_air_conditioned = 1,
  inclusions = 'Breakfast included with free coffee or soup',
  room_description = 'Single Room (1 pax) regular overnight rate with breakfast included.',
  image_url = 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?auto=format&fit=crop&w=1000&q=80',
  additional_hour_rate = 100.00
WHERE room_number IN ('301', '302', '303', '304');

UPDATE rooms
SET
  rate_label = 'Regular Overnight',
  stay_time_label = 'Check-in 12:00 PM / Check-out 12:00 PM',
  includes_breakfast = 1,
  is_air_conditioned = 1,
  inclusions = 'Breakfast included with free coffee or soup',
  room_description = 'De Luxe Room (2 pax) regular overnight rate with breakfast included.',
  image_url = 'https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?auto=format&fit=crop&w=1000&q=80',
  additional_hour_rate = 100.00
WHERE room_number IN ('305', '306', '307', '308', '309');

UPDATE rooms
SET
  rate_label = 'Regular Overnight',
  stay_time_label = 'Check-in 12:00 PM / Check-out 12:00 PM',
  includes_breakfast = 1,
  is_air_conditioned = 1,
  inclusions = 'Breakfast included with free coffee or soup',
  room_description = 'Executive Suite (2 pax) regular overnight rate with breakfast included.',
  image_url = 'https://images.unsplash.com/photo-1560448070-c3a9b6c0f0c4?auto=format&fit=crop&w=1000&q=80',
  additional_hour_rate = 100.00
WHERE room_number IN ('103', '310');

UPDATE rooms
SET
  rate_label = 'Regular Overnight',
  stay_time_label = 'Check-in 12:00 PM / Check-out 12:00 PM',
  includes_breakfast = 1,
  is_air_conditioned = 1,
  inclusions = 'Breakfast included with free coffee or soup',
  room_description = 'Family Room (4-5 pax) regular overnight rate with breakfast included.',
  image_url = 'https://images.unsplash.com/photo-1598928506311-c55ded91a20c?auto=format&fit=crop&w=1000&q=80',
  additional_hour_rate = 100.00
WHERE room_number IN ('101', '202');

UPDATE rooms
SET
  rate_label = 'Transient Hall',
  stay_time_label = 'Transient stay',
  includes_breakfast = 0,
  is_air_conditioned = 0,
  inclusions = 'Separate common comfort room',
  room_description = 'Single Room (1 pax) transient fan room with separate common comfort room.',
  image_url = 'https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?auto=format&fit=crop&w=1000&q=80',
  additional_hour_rate = 100.00
WHERE room_number = '207';

UPDATE rooms
SET
  rate_label = 'Transient Hall',
  stay_time_label = 'Transient stay',
  includes_breakfast = 0,
  is_air_conditioned = 1,
  inclusions = 'Separate common comfort room',
  room_description = 'Single Room (2 pax) transient air-conditioned room with separate common comfort room.',
  image_url = 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?auto=format&fit=crop&w=1000&q=80',
  additional_hour_rate = 100.00
WHERE room_number = '209';

UPDATE rooms
SET
  rate_label = 'Transient Hall',
  stay_time_label = 'Transient stay',
  includes_breakfast = 0,
  is_air_conditioned = 1,
  inclusions = 'Separate common comfort room',
  room_description = 'De Luxe Room transient category; pax and rate vary by room number.',
  image_url = 'https://images.unsplash.com/photo-1578683010236-d716f9a3f461?auto=format&fit=crop&w=1000&q=80',
  additional_hour_rate = 100.00
WHERE room_number IN ('204', '205', '206');

UPDATE rooms SET capacity = 3, price = 1700.00 WHERE room_number = '204';
UPDATE rooms SET capacity = 4, price = 1950.00 WHERE room_number = '205';
UPDATE rooms SET capacity = 2, price = 1600.00 WHERE room_number = '206';

UPDATE rooms
SET
  rate_label = 'Transient Hall',
  stay_time_label = 'Transient stay',
  includes_breakfast = 0,
  is_air_conditioned = 1,
  inclusions = 'No breakfast included',
  room_description = 'Dormitory (6 persons) air-conditioned room, no breakfast included.',
  image_url = 'https://images.unsplash.com/photo-1551882547-ff40c63fe5fa?auto=format&fit=crop&w=1000&q=80',
  additional_hour_rate = 100.00
WHERE room_number = '208';

UPDATE rooms
SET stay_time_label = 'Short time option: 3 hours at PHP 500. Extend/additional: PHP 100/hour',
    additional_hour_rate = 100.00
WHERE room_number IN ('207', '209', '301', '302', '303', '304');

UPDATE rooms
SET stay_time_label = 'Short time option: 3 hours at PHP 600. Extend/additional: PHP 100/hour',
    additional_hour_rate = 100.00
WHERE room_number IN ('204', '205', '206', '305', '306', '307', '308', '309');
