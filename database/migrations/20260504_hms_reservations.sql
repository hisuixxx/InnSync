-- HMS reservations & rooms migration (phpMyAdmin-friendly)
SET FOREIGN_KEY_CHECKS=0;

CREATE TABLE IF NOT EXISTS `room_categories` (
  `category_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `max_occupancy` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `ux_room_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rooms` (
  `room_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `room_number` VARCHAR(32) NOT NULL,
  `floor` VARCHAR(32) DEFAULT NULL,
  `is_available` TINYINT(1) NOT NULL DEFAULT 1,
  `rate` DECIMAL(10,2) DEFAULT 0.00,
  `pax` INT UNSIGNED DEFAULT 1,
  `features` JSON DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`room_id`),
  UNIQUE KEY `ux_rooms_number` (`room_number`),
  KEY `idx_rooms_category` (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `reservations` (
  `reservation_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `guest_id` INT UNSIGNED NOT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `status` ENUM('pending','accepted','paid','cancelled','rejected') NOT NULL DEFAULT 'pending',
  `checkin_date` DATE NOT NULL,
  `checkout_date` DATE NOT NULL,
  `total_amount` DECIMAL(12,2) DEFAULT 0.00,
  `special_requests` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`reservation_id`),
  KEY `idx_reservations_guest` (`guest_id`),
  KEY `idx_reservations_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `reservation_rooms` (
  `reservation_room_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reservation_id` BIGINT UNSIGNED NOT NULL,
  `room_id` INT UNSIGNED DEFAULT NULL,
  `category_id` INT UNSIGNED DEFAULT NULL,
  `price` DECIMAL(10,2) DEFAULT 0.00,
  `num_guests` INT UNSIGNED DEFAULT 1,
  PRIMARY KEY (`reservation_room_id`),
  KEY `idx_resroom_res` (`reservation_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS=1;

-- Note: This file is safe to paste into phpMyAdmin; FK constraints are intentionally omitted to avoid import ordering issues.
