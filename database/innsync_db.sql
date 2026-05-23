-- ============================================================================
-- INNSYNC COMPLETE DATABASE SCHEMA + DEMO DATA
-- ============================================================================
-- This file creates ALL 32 tables and populates them with demo data
-- Database: innsync_db (MySQL 5.7+)
-- Compatible with phpMyAdmin import
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `innsync_db` CHARACTER SET utf8mb4 COLLATE=utf8mb4_unicode_ci;
USE `innsync_db`;

SET FOREIGN_KEY_CHECKS=0;

-- ============================================================================
-- DROP ALL EXISTING TABLES (Clean Import)
-- ============================================================================
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `homepage_settings`;
DROP TABLE IF EXISTS `inventory_transactions`;
DROP TABLE IF EXISTS `inventory`;
DROP TABLE IF EXISTS `suppliers`;
DROP TABLE IF EXISTS `service_requests`;
DROP TABLE IF EXISTS `services`;
DROP TABLE IF EXISTS `feedback`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `invoice_items`;
DROP TABLE IF EXISTS `invoices`;
DROP TABLE IF EXISTS `kitchen_tickets`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `table_reservations`;
DROP TABLE IF EXISTS `dining_tables`;
DROP TABLE IF EXISTS `menu_items`;
DROP TABLE IF EXISTS `menu_categories`;
DROP TABLE IF EXISTS `room_status_logs`;
DROP TABLE IF EXISTS `checkouts`;
DROP TABLE IF EXISTS `checkins`;
DROP TABLE IF EXISTS `reservation_rooms`;
DROP TABLE IF EXISTS `reservations`;
DROP TABLE IF EXISTS `rooms`;
DROP TABLE IF EXISTS `room_categories`;
DROP TABLE IF EXISTS `staff_info`;
DROP TABLE IF EXISTS `guests`;
DROP TABLE IF EXISTS `login_attempts`;
DROP TABLE IF EXISTS `role_permissions`;
DROP TABLE IF EXISTS `permissions`;
DROP TABLE IF EXISTS `user_roles`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `roles`;

-- ============================================================================
-- AUTHENTICATION & USER MANAGEMENT
-- ============================================================================

-- Table: roles
CREATE TABLE IF NOT EXISTS `roles` (
  `role_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(32) NOT NULL UNIQUE,
  `description` VARCHAR(255),
  `role_key` VARCHAR(64) GENERATED ALWAYS AS (LOWER(REPLACE(name, ' ', '_'))) STORED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`role_id`),
  UNIQUE KEY `ux_roles_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: users
CREATE TABLE IF NOT EXISTS `users` (
  `user_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id` INT UNSIGNED NOT NULL DEFAULT 4,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255),
  `password` VARCHAR(255),
  `name` VARCHAR(200) NOT NULL,
  `role` VARCHAR(64),
  `account_status` VARCHAR(32) DEFAULT 'active',
  `is_active` TINYINT DEFAULT 1,
  `password_updated_at` DATETIME,
  `deleted_at` DATETIME,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `ux_users_email` (`email`),
  KEY `idx_users_role_id` (`role_id`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: user_roles
CREATE TABLE IF NOT EXISTS `user_roles` (
  `user_role_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `role_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_role_id`),
  UNIQUE KEY `ux_user_roles` (`user_id`, `role_id`),
  KEY `idx_user_roles_role_id` (`role_id`),
  CONSTRAINT `fk_user_roles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_user_roles_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: permissions
CREATE TABLE IF NOT EXISTS `permissions` (
  `permission_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `permission_key` VARCHAR(100) NOT NULL,
  `description` VARCHAR(255),
  PRIMARY KEY (`permission_id`),
  UNIQUE KEY `uk_permissions_key` (`permission_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: role_permissions
CREATE TABLE IF NOT EXISTS `role_permissions` (
  `role_permission_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id` INT UNSIGNED NOT NULL,
  `permission_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`role_permission_id`),
  UNIQUE KEY `ux_role_permission` (`role_id`, `permission_id`),
  CONSTRAINT `fk_role_permissions_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_role_permissions_permission` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`permission_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: login_attempts
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `attempt_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(255) NOT NULL,
  `ip_address` VARCHAR(45),
  `attempted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `is_success` TINYINT DEFAULT 0,
  PRIMARY KEY (`attempt_id`),
  KEY `idx_login_attempts_email` (`email`),
  KEY `idx_login_attempts_attempted_at` (`attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- GUEST & STAFF MANAGEMENT
-- ============================================================================

-- Table: guests
CREATE TABLE IF NOT EXISTS `guests` (
  `guest_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED,
  `first_name` VARCHAR(100),
  `last_name` VARCHAR(100),
  `phone` VARCHAR(32),
  `contact_number` VARCHAR(32),
  `email` VARCHAR(255),
  `address` VARCHAR(512),
  `id_proof` VARCHAR(255),
  `gender` ENUM('male','female','other'),
  `age` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`guest_id`),
  KEY `idx_guests_user_id` (`user_id`),
  KEY `idx_guests_email` (`email`),
  CONSTRAINT `fk_guests_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: staff_info
CREATE TABLE IF NOT EXISTS `staff_info` (
  `staff_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL UNIQUE,
  `full_name` VARCHAR(200),
  `position` VARCHAR(100),
  `notes` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`staff_id`),
  UNIQUE KEY `ux_staff_info_user_id` (`user_id`),
  CONSTRAINT `fk_staff_info_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- HOTEL MANAGEMENT SYSTEM (HMS)
-- ============================================================================

-- Table: room_categories
CREATE TABLE IF NOT EXISTS `room_categories` (
  `category_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL UNIQUE,
  `description` TEXT,
  `max_occupancy` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `ux_room_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: rooms
CREATE TABLE IF NOT EXISTS `rooms` (
  `room_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `room_number` VARCHAR(32) NOT NULL UNIQUE,
  `room_type` VARCHAR(100),
  `floor` VARCHAR(32),
  `is_available` TINYINT DEFAULT 1,
  `status` VARCHAR(50) DEFAULT 'available',
  `rate` DECIMAL(10,2) DEFAULT 0.00,
  `price` DECIMAL(10,2),
  `pax` INT UNSIGNED DEFAULT 1,
  `capacity` INT UNSIGNED,
  `rate_label` VARCHAR(80),
  `stay_time_label` VARCHAR(120),
  `is_air_conditioned` TINYINT DEFAULT 1,
  `includes_breakfast` TINYINT DEFAULT 0,
  `inclusions` TEXT,
  `room_description` TEXT,
  `image_url` VARCHAR(255),
  `additional_hour_rate` DECIMAL(10,2),
  `features` JSON,
  `deleted_at` DATETIME,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`room_id`),
  UNIQUE KEY `ux_rooms_room_number` (`room_number`),
  KEY `idx_rooms_category_id` (`category_id`),
  KEY `idx_rooms_status` (`status`),
  CONSTRAINT `fk_rooms_category` FOREIGN KEY (`category_id`) REFERENCES `room_categories` (`category_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: reservations
CREATE TABLE IF NOT EXISTS `reservations` (
  `reservation_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `guest_id` INT UNSIGNED NOT NULL,
  `created_by` INT UNSIGNED,
  `status` ENUM('pending','accepted','paid','checked_in','cancelled','rejected') DEFAULT 'pending',
  `check_in` DATE NOT NULL,
  `check_out` DATE NOT NULL,
  `checkin_date` DATE,
  `checkout_date` DATE,
  `reservation_code` VARCHAR(50),
  `total_amount` DECIMAL(12,2) DEFAULT 0.00,
  `adult_count` INT UNSIGNED DEFAULT 1,
  `child_count` INT UNSIGNED DEFAULT 0,
  `source_channel` VARCHAR(50),
  `special_requests` TEXT,
  `cancelled_at` DATETIME,
  `deleted_at` DATETIME,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`reservation_id`),
  KEY `idx_reservations_guest_id` (`guest_id`),
  KEY `idx_reservations_status` (`status`),
  KEY `idx_reservations_check_in` (`check_in`),
  CONSTRAINT `fk_reservations_guest` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`guest_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reservations_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: reservation_rooms
CREATE TABLE IF NOT EXISTS `reservation_rooms` (
  `reservation_room_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reservation_id` BIGINT UNSIGNED NOT NULL,
  `room_id` INT UNSIGNED,
  `category_id` INT UNSIGNED,
  `price` DECIMAL(10,2) DEFAULT 0.00,
  `num_guests` INT UNSIGNED DEFAULT 1,
  PRIMARY KEY (`reservation_room_id`),
  KEY `idx_reservation_rooms_reservation_id` (`reservation_id`),
  KEY `idx_reservation_rooms_room_id` (`room_id`),
  CONSTRAINT `fk_reservation_rooms_reservation` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`reservation_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reservation_rooms_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`room_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_reservation_rooms_category` FOREIGN KEY (`category_id`) REFERENCES `room_categories` (`category_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: checkins
CREATE TABLE IF NOT EXISTS `checkins` (
  `checkin_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reservation_id` BIGINT UNSIGNED NOT NULL,
  `room_id` INT UNSIGNED NOT NULL,
  `checked_in_by` INT UNSIGNED,
  `checkin_time` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`checkin_id`),
  KEY `idx_checkins_reservation_id` (`reservation_id`),
  KEY `idx_checkins_room_id` (`room_id`),
  CONSTRAINT `fk_checkins_reservation` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`reservation_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_checkins_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`room_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_checkins_user` FOREIGN KEY (`checked_in_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: checkouts
CREATE TABLE IF NOT EXISTS `checkouts` (
  `checkout_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `checkin_id` BIGINT UNSIGNED NOT NULL,
  `checked_out_by` INT UNSIGNED,
  `checkout_time` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `final_amount` DECIMAL(12,2) DEFAULT 0.00,
  PRIMARY KEY (`checkout_id`),
  KEY `idx_checkouts_checkin_id` (`checkin_id`),
  CONSTRAINT `fk_checkouts_checkin` FOREIGN KEY (`checkin_id`) REFERENCES `checkins` (`checkin_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_checkouts_user` FOREIGN KEY (`checked_out_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: room_status_logs
CREATE TABLE IF NOT EXISTS `room_status_logs` (
  `log_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `room_id` INT UNSIGNED NOT NULL,
  `status` VARCHAR(50),
  `note` VARCHAR(512),
  `changed_by` INT UNSIGNED,
  `updated_at` DATETIME,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`log_id`),
  KEY `idx_room_status_logs_room_id` (`room_id`),
  CONSTRAINT `fk_room_status_logs_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`room_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_room_status_logs_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- RESTAURANT MANAGEMENT SYSTEM (RMS)
-- ============================================================================

-- Table: menu_categories
CREATE TABLE IF NOT EXISTS `menu_categories` (
  `category_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `parent_id` INT UNSIGNED,
  `name` VARCHAR(150) NOT NULL,
  `description` TEXT,
  `is_active` TINYINT DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`category_id`),
  KEY `idx_menu_categories_parent_id` (`parent_id`),
  CONSTRAINT `fk_menu_categories_parent` FOREIGN KEY (`parent_id`) REFERENCES `menu_categories` (`category_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: menu_items
CREATE TABLE IF NOT EXISTS `menu_items` (
  `menu_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED,
  `name` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `price` DECIMAL(10,2) DEFAULT 0.00,
  `is_available` TINYINT DEFAULT 1,
  `availability` VARCHAR(50) DEFAULT 'available',
  `image_url` VARCHAR(255),
  `prep_time_mins` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`menu_id`),
  KEY `idx_menu_items_category_id` (`category_id`),
  CONSTRAINT `fk_menu_items_category` FOREIGN KEY (`category_id`) REFERENCES `menu_categories` (`category_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: dining_tables
CREATE TABLE IF NOT EXISTS `dining_tables` (
  `table_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL UNIQUE,
  `table_no` VARCHAR(50),
  `capacity` INT UNSIGNED DEFAULT 2,
  `is_available` TINYINT DEFAULT 1,
  `status` VARCHAR(50) DEFAULT 'available',
  `deleted_at` DATETIME,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`table_id`),
  UNIQUE KEY `ux_dining_tables_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: table_reservations
CREATE TABLE IF NOT EXISTS `table_reservations` (
  `table_res_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `table_id` INT UNSIGNED NOT NULL,
  `guest_id` INT UNSIGNED,
  `reservation_time` DATETIME NOT NULL,
  `party_size` INT UNSIGNED DEFAULT 1,
  `status` ENUM('pending','confirmed','cancelled') DEFAULT 'pending',
  `notes` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`table_res_id`),
  KEY `idx_table_reservations_table_id` (`table_id`),
  KEY `idx_table_reservations_guest_id` (`guest_id`),
  CONSTRAINT `fk_table_reservations_table` FOREIGN KEY (`table_id`) REFERENCES `dining_tables` (`table_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_table_reservations_guest` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`guest_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: orders
CREATE TABLE IF NOT EXISTS `orders` (
  `order_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reservation_id` BIGINT UNSIGNED,
  `table_id` INT UNSIGNED,
  `guest_id` INT UNSIGNED,
  `order_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `order_type` VARCHAR(50),
  `table_no` VARCHAR(50),
  `ticket_no` VARCHAR(50),
  `status` ENUM('pending','preparing','served','completed','paid') DEFAULT 'pending',
  `subtotal` DECIMAL(12,2) DEFAULT 0.00,
  `tax_amount` DECIMAL(12,2) DEFAULT 0.00,
  `service_charge` DECIMAL(12,2) DEFAULT 0.00,
  `discount_amount` DECIMAL(12,2) DEFAULT 0.00,
  `total_amount` DECIMAL(12,2) DEFAULT 0.00,
  `kot_status` VARCHAR(50),
  `deleted_at` DATETIME,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`order_id`),
  KEY `idx_orders_status` (`status`),
  KEY `idx_orders_table_id` (`table_id`),
  KEY `idx_orders_created_at` (`created_at`),
  CONSTRAINT `fk_orders_reservation` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`reservation_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_orders_table` FOREIGN KEY (`table_id`) REFERENCES `dining_tables` (`table_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_orders_guest` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`guest_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: order_items
CREATE TABLE IF NOT EXISTS `order_items` (
  `order_item_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `menu_id` INT UNSIGNED NOT NULL,
  `quantity` INT UNSIGNED DEFAULT 1,
  `unit_price` DECIMAL(10,2) DEFAULT 0.00,
  `line_total` DECIMAL(12,2) DEFAULT 0.00,
  `status` ENUM('pending','preparing','served','completed') DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`order_item_id`),
  KEY `idx_order_items_order_id` (`order_id`),
  KEY `idx_order_items_menu_id` (`menu_id`),
  CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_order_items_menu` FOREIGN KEY (`menu_id`) REFERENCES `menu_items` (`menu_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: kitchen_tickets
CREATE TABLE IF NOT EXISTS `kitchen_tickets` (
  `ticket_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_no` VARCHAR(50),
  `order_id` BIGINT UNSIGNED NOT NULL,
  `status` ENUM('queued','preparing','served') DEFAULT 'queued',
  `priority` INT UNSIGNED DEFAULT 5,
  `sent_at` DATETIME,
  `ready_at` DATETIME,
  `served_at` DATETIME,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ticket_id`),
  KEY `idx_kitchen_tickets_order_id` (`order_id`),
  KEY `idx_kitchen_tickets_status` (`status`),
  CONSTRAINT `fk_kitchen_tickets_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- BILLING & INVOICING
-- ============================================================================

-- Table: invoices
CREATE TABLE IF NOT EXISTS `invoices` (
  `invoice_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_no` VARCHAR(50),
  `invoice_date` DATE,
  `reservation_id` BIGINT UNSIGNED,
  `guest_id` INT UNSIGNED,
  `created_by` INT UNSIGNED,
  `subtotal` DECIMAL(12,2) DEFAULT 0.00,
  `tax_amount` DECIMAL(12,2) DEFAULT 0.00,
  `service_charge` DECIMAL(12,2) DEFAULT 0.00,
  `discount_amount` DECIMAL(12,2) DEFAULT 0.00,
  `grand_total` DECIMAL(12,2) DEFAULT 0.00,
  `status` VARCHAR(50) DEFAULT 'unpaid',
  `is_paid` TINYINT DEFAULT 0,
  `issued_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`invoice_id`),
  KEY `idx_invoices_invoice_no` (`invoice_no`),
  KEY `idx_invoices_reservation_id` (`reservation_id`),
  KEY `idx_invoices_guest_id` (`guest_id`),
  CONSTRAINT `fk_invoices_reservation` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`reservation_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_invoices_guest` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`guest_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_invoices_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: invoice_items
CREATE TABLE IF NOT EXISTS `invoice_items` (
  `invoice_item_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_id` BIGINT UNSIGNED NOT NULL,
  `description` VARCHAR(255),
  `quantity` INT UNSIGNED DEFAULT 1,
  `unit_price` DECIMAL(10,2) DEFAULT 0.00,
  `line_total` DECIMAL(12,2) DEFAULT 0.00,
  PRIMARY KEY (`invoice_item_id`),
  KEY `idx_invoice_items_invoice_id` (`invoice_id`),
  CONSTRAINT `fk_invoice_items_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`invoice_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: payments
CREATE TABLE IF NOT EXISTS `payments` (
  `payment_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_id` BIGINT UNSIGNED,
  `amount` DECIMAL(12,2) DEFAULT 0.00,
  `payment_method` VARCHAR(50),
  `transaction_id` VARCHAR(100),
  `payment_date` DATETIME,
  `payment_status` VARCHAR(50) DEFAULT 'processing',
  `notes` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`payment_id`),
  KEY `idx_payments_invoice_id` (`invoice_id`),
  CONSTRAINT `fk_payments_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`invoice_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: payment_transactions
CREATE TABLE IF NOT EXISTS `payment_transactions` (
  `transaction_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_id` BIGINT UNSIGNED NOT NULL,
  `reservation_id` BIGINT UNSIGNED DEFAULT NULL,
  `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `payment_method` VARCHAR(50) NOT NULL,
  `provider_reference` VARCHAR(255) DEFAULT NULL,
  `status` VARCHAR(50) NOT NULL DEFAULT 'paid',
  `created_by` INT UNSIGNED DEFAULT NULL,
  `paid_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`transaction_id`),
  KEY `idx_payment_transactions_invoice_id` (`invoice_id`),
  KEY `idx_payment_transactions_reservation_id` (`reservation_id`),
  KEY `idx_payment_transactions_created_by` (`created_by`),
  KEY `idx_payment_transactions_paid_at` (`paid_at`),
  CONSTRAINT `fk_payment_transactions_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`invoice_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_payment_transactions_reservation` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`reservation_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_payment_transactions_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- INVENTORY MANAGEMENT
-- ============================================================================

-- Table: suppliers
CREATE TABLE IF NOT EXISTS `suppliers` (
  `supplier_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(200) NOT NULL,
  `contact_person` VARCHAR(100),
  `phone` VARCHAR(32),
  `email` VARCHAR(255),
  `address` TEXT,
  `is_active` TINYINT DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`supplier_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: inventory
CREATE TABLE IF NOT EXISTS `inventory` (
  `inventory_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `supplier_id` INT UNSIGNED,
  `item_name` VARCHAR(255) NOT NULL,
  `quantity_on_hand` INT UNSIGNED DEFAULT 0,
  `unit` VARCHAR(32),
  `reorder_level` INT UNSIGNED DEFAULT 10,
  `last_ordered_at` DATETIME,
  `last_received_at` DATETIME,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`inventory_id`),
  KEY `idx_inventory_supplier_id` (`supplier_id`),
  CONSTRAINT `fk_inventory_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`supplier_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: inventory_transactions
CREATE TABLE IF NOT EXISTS `inventory_transactions` (
  `transaction_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `inventory_id` INT UNSIGNED NOT NULL,
  `transaction_type` VARCHAR(32),
  `quantity_change` INT SIGNED,
  `new_quantity` INT UNSIGNED,
  `reference_type` VARCHAR(50),
  `reference_id` BIGINT UNSIGNED,
  `notes` TEXT,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`transaction_id`),
  KEY `idx_inventory_transactions_inventory_id` (`inventory_id`),
  KEY `idx_inventory_transactions_created_at` (`created_at`),
  CONSTRAINT `fk_inventory_transactions_inventory` FOREIGN KEY (`inventory_id`) REFERENCES `inventory` (`inventory_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_inventory_transactions_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SERVICES & SUPPORT
-- ============================================================================

-- Table: services
CREATE TABLE IF NOT EXISTS `services` (
  `service_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `description` TEXT,
  `price` DECIMAL(10,2) DEFAULT 0.00,
  `is_active` TINYINT DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`service_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: service_requests
CREATE TABLE IF NOT EXISTS `service_requests` (
  `request_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `service_id` INT UNSIGNED NOT NULL,
  `reservation_id` BIGINT UNSIGNED,
  `guest_id` INT UNSIGNED,
  `request_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `status` VARCHAR(50) DEFAULT 'pending',
  `notes` TEXT,
  `assigned_to` INT UNSIGNED,
  `completed_at` DATETIME,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`request_id`),
  KEY `idx_service_requests_service_id` (`service_id`),
  KEY `idx_service_requests_status` (`status`),
  CONSTRAINT `fk_service_requests_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`service_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_service_requests_reservation` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`reservation_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_service_requests_guest` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`guest_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_service_requests_user` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- FEEDBACK & REVIEWS
-- ============================================================================

-- Table: feedback
CREATE TABLE IF NOT EXISTS `feedback` (
  `feedback_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `guest_id` INT UNSIGNED,
  `reservation_id` BIGINT UNSIGNED,
  `rating` INT UNSIGNED,
  `message` TEXT,
  `status` ENUM('pending','approved','rejected','archived') DEFAULT 'pending',
  `reviewed_by` INT UNSIGNED,
  `review_notes` TEXT,
  `reviewed_at` DATETIME,
  `deleted_at` DATETIME,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`feedback_id`),
  KEY `idx_feedback_guest_id` (`guest_id`),
  KEY `idx_feedback_status` (`status`),
  KEY `idx_feedback_created_at` (`created_at`),
  CONSTRAINT `fk_feedback_guest` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`guest_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_feedback_reservation` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`reservation_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_feedback_user` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SYSTEM & SETTINGS
-- ============================================================================

-- Table: homepage_settings
CREATE TABLE IF NOT EXISTS `homepage_settings` (
  `homepage_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `banner_title` VARCHAR(255),
  `banner_subtitle` VARCHAR(255),
  `banner_image_url` VARCHAR(255),
  `announcement_text` TEXT,
  `featured_rooms_json` JSON,
  `featured_menu_json` JSON,
  `guest_amenities_json` JSON,
  `restaurant_highlights_json` JSON,
  `is_active` TINYINT DEFAULT 1,
  `updated_by` INT UNSIGNED,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`homepage_id`),
  CONSTRAINT `fk_homepage_settings_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: audit_logs
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `log_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED,
  `action` VARCHAR(100),
  `module` VARCHAR(50),
  `entity_type` VARCHAR(100),
  `entity_id` BIGINT UNSIGNED,
  `old_values` JSON,
  `new_values` JSON,
  `details_json` JSON,
  `ip_address` VARCHAR(45),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`log_id`),
  KEY `idx_audit_logs_user_id` (`user_id`),
  KEY `idx_audit_logs_created_at` (`created_at`),
  CONSTRAINT `fk_audit_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: notifications
CREATE TABLE IF NOT EXISTS `notifications` (
  `notification_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED,
  `type` VARCHAR(50),
  `title` VARCHAR(255),
  `message` TEXT,
  `is_read` TINYINT DEFAULT 0,
  `read_at` DATETIME,
  `action_url` VARCHAR(255),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`notification_id`),
  KEY `idx_notifications_user_id` (`user_id`),
  KEY `idx_notifications_is_read` (`is_read`),
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS=1;

-- ============================================================================
-- DEMO DATA POPULATION
-- ============================================================================

START TRANSACTION;

-- Insert Roles
INSERT INTO `roles` (`role_id`, `name`, `description`) VALUES
  (1, 'Admin', 'Full system administrator'),
  (2, 'Front Desk', 'Manage reservations and payments'),
  (3, 'Kitchen Staff', 'Process restaurant orders'),
  (4, 'Guest', 'Browse, book, and order')
ON DUPLICATE KEY UPDATE `name`=VALUES(`name`), `description`=VALUES(`description`);

-- Insert Demo Users
INSERT INTO `users` (`user_id`, `role_id`, `email`, `name`, `role`, `password`, `password_hash`, `account_status`, `is_active`) VALUES
  (1, 1, 'admin@innsync.local', 'InnSync Admin', 'admin', 'Admin@12345', 'Admin@12345', 'active', 1),
  (2, 2, 'frontdesk@innsync.local', 'Front Desk Officer', 'front_desk', 'FrontDesk@12345', 'FrontDesk@12345', 'active', 1),
  (3, 3, 'kitchen@innsync.local', 'Kitchen Manager', 'kitchen_staff', 'Kitchen@12345', 'Kitchen@12345', 'active', 1),
  (4, 4, 'juan.cruz@email.com', 'Juan Cruz', 'guest', 'Guest@12345', 'Guest@12345', 'active', 1)
ON DUPLICATE KEY UPDATE `role_id`=VALUES(`role_id`), `name`=VALUES(`name`), `role`=VALUES(`role`), `password`=VALUES(`password`), `password_hash`=VALUES(`password_hash`);

-- Insert User Roles (many-to-many)
INSERT INTO `user_roles` (`user_id`, `role_id`) VALUES
  (1, 1),
  (2, 2),
  (3, 3),
  (4, 4)
ON DUPLICATE KEY UPDATE `role_id`=VALUES(`role_id`);

-- Seed permissions
INSERT IGNORE INTO `permissions` (`permission_key`, `description`) VALUES
  ('pos.order', 'Place POS orders'),
  ('billing.manage', 'Manage billing and invoices'),
  ('reservation.view', 'View reservations'),
  ('reservation.update', 'Approve/reject reservations'),
  ('report.view', 'View reports'),
  ('admin.manage', 'Administer system settings'),
  ('room.manage', 'Manage rooms'),
  ('menu.manage', 'Manage menu items'),
  ('housekeeping', 'Manage housekeeping tasks');

-- Assign all permissions to Admin (role_id = 1)
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
  SELECT 1, permission_id FROM `permissions`;

-- Front Desk (role_id = 2) permissions
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
  SELECT 2, permission_id FROM `permissions`
  WHERE permission_key IN ('reservation.view', 'reservation.update', 'billing.manage', 'report.view', 'housekeeping');

-- Kitchen Staff (role_id = 3) permissions
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
  SELECT 3, permission_id FROM `permissions`
  WHERE permission_key IN ('pos.order');

-- Guest (role_id = 4) permissions
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
  SELECT 4, permission_id FROM `permissions`
  WHERE permission_key IN ('pos.order', 'reservation.view');

-- Insert Guest Profile
INSERT INTO `guests` (`guest_id`, `user_id`, `first_name`, `last_name`, `phone`, `email`) VALUES
  (1, 4, 'Juan', 'Cruz', '09123456789', 'juan.cruz@email.com')
ON DUPLICATE KEY UPDATE `first_name`=VALUES(`first_name`), `last_name`=VALUES(`last_name`), `phone`=VALUES(`phone`);

-- Insert Room Categories
INSERT INTO `room_categories` (`category_id`, `name`, `description`, `max_occupancy`) VALUES
  (1, 'Single Room', 'Cozy single occupancy room', 1),
  (2, 'De Luxe Room', 'Spacious room with premium amenities', 2),
  (3, 'Executive Suite', 'Executive suite with living area', 2),
  (4, 'Family Room', 'Large room suitable for families', 4),
  (5, 'Dormitory', 'Shared dormitory bed', 6)
ON DUPLICATE KEY UPDATE `description`=VALUES(`description`), `max_occupancy`=VALUES(`max_occupancy`);

-- Insert Sample Rooms
INSERT INTO `rooms` (`room_id`, `category_id`, `room_number`, `room_type`, `floor`, `is_available`, `status`, `rate`, `price`, `pax`, `capacity`, `is_air_conditioned`, `includes_breakfast`, `image_url`) VALUES
  (1, 1, '101', 'Single Room', '1', 1, 'available', 1500.00, 1500.00, 1, 1, 1, 0, '/img/single.jpg'),
  (2, 2, '102', 'De Luxe Room', '1', 1, 'available', 2500.00, 2500.00, 2, 2, 1, 0, '/img/de%20luxe.jpg'),
  (3, 2, '103', 'De Luxe Room', '1', 1, 'available', 2500.00, 2500.00, 2, 2, 1, 0, '/img/de%20luxe.jpg'),
  (4, 3, '201', 'Executive Suite', '2', 1, 'available', 3500.00, 3500.00, 2, 2, 1, 1, '/img/executive%20suite.jpg'),
  (5, 4, '301', 'Family Room', '3', 1, 'available', 4500.00, 4500.00, 4, 4, 1, 1, '/img/family.jpg'),
  (6, 5, '401', 'Dormitory', '4', 1, 'available', 800.00, 800.00, 1, 6, 1, 0, '/img/dormitory.jpg')
ON DUPLICATE KEY UPDATE `status`=VALUES(`status`), `rate`=VALUES(`rate`), `price`=VALUES(`price`), `image_url`=VALUES(`image_url`);

-- Insert Menu Categories
INSERT INTO `menu_categories` (`category_id`, `parent_id`, `name`, `description`, `is_active`) VALUES
  (1, NULL, 'Foods', 'Food and main dishes', 1),
  (2, NULL, 'Drinks', 'Beverages and drinks', 1),
  (3, 1, 'Breakfast', 'Morning breakfast items', 1),
  (4, 1, 'Main Courses', 'Lunch and dinner mains', 1),
  (5, 2, 'Soft Drinks', 'Non-alcoholic beverages', 1),
  (6, 2, 'Coffee & Tea', 'Hot beverages', 1)
ON DUPLICATE KEY UPDATE `description`=VALUES(`description`), `is_active`=VALUES(`is_active`);

-- Insert Menu Items
INSERT INTO `menu_items` (`menu_id`, `category_id`, `name`, `description`, `price`, `is_available`, `availability`, `prep_time_mins`) VALUES
  (1, 3, 'Longsilog', 'Filipino breakfast favorite - fried rice with marinated beef', 180.00, 1, 'available', 15),
  (2, 4, 'Beef Tapa', 'Garlic rice with marinated beef and egg', 220.00, 1, 'available', 18),
  (3, 4, 'Chicken Adobo', 'House special adobo with jasmine rice', 260.00, 1, 'available', 20),
  (4, 5, 'Iced Coffee', 'Fresh brewed coffee over ice', 120.00, 1, 'available', 5),
  (5, 14, 'Hot Espresso', '1-shot single espresso', 100.00, 1, 'available', 3),
  (6, 5, 'Fresh Lemonade', 'Fresh squeezed lemon with ice', 80.00, 1, 'available', 2),
  (7, 4, 'Sinigang', 'Traditional Filipino sour soup with meat', 250.00, 1, 'available', 25),
  (8, 3, 'Pandesal with Cheese', 'Warm buttered rolls with melted cheese', 60.00, 1, 'available', 10)
ON DUPLICATE KEY UPDATE `description`=VALUES(`description`), `price`=VALUES(`price`), `prep_time_mins`=VALUES(`prep_time_mins`);

-- Add additional menu categories for the provided restaurant menu
INSERT INTO `menu_categories` (`category_id`, `parent_id`, `name`, `description`, `is_active`) VALUES
  (7, 1, 'Value Meals', 'Value meals served with juice', 1),
  (8, 1, 'Pizza', 'Pizza (12 inch)', 1),
  (9, 1, 'Burgers', 'Burgers and combos', 1),
  (10, 1, 'Fries & Snacks', 'Fries, nachos, and snacks', 1),
  (11, 1, 'Pasta', 'Pasta and noodle dishes', 1),
  (12, 2, 'Soft Drinks & Juices', 'Soft drinks and juice', 1),
  (13, 2, 'Beer / Alcohol', 'Beer and alcoholic beverages', 1),
  (14, 6, 'Coffee — Hot (10 oz)', 'Hot coffee (10 oz)', 1),
  (15, 6, 'Coffee — Iced (16 oz)', 'Iced coffee (16 oz)', 1),
  (16, 6, 'Frappe (16 oz)', 'Frappe beverages', 1),
  (17, 6, 'Milk Series (16 oz)', 'Milk-based drinks', 1),
  (18, 6, 'Matcha Series', 'Matcha based drinks', 1)
ON DUPLICATE KEY UPDATE `description`=VALUES(`description`), `is_active`=VALUES(`is_active`);

-- Insert new menu items from provided list
INSERT INTO `menu_items` (`menu_id`, `category_id`, `name`, `description`, `price`, `is_available`, `availability`, `prep_time_mins`) VALUES
  (9, 7, 'Fried chicken with rice (Value Meal)', 'Served with juice', 150.00, 1, 'available', 18),
  (10, 7, 'Shanghai Roll with rice (Value Meal)', 'Served with juice', 120.00, 1, 'available', 15),
  (11, 7, 'Siomai with rice (Value Meal)', 'Served with juice', 110.00, 1, 'available', 12),
  (12, 7, 'Fried Siomai with rice (Value Meal)', 'Served with juice', 150.00, 1, 'available', 15),
  (13, 7, 'Sinigang na Isda with rice (Value Meal)', 'Served with juice', 150.00, 1, 'available', 20),
  (14, 7, 'Chicken Teriyaki with rice (Value Meal)', 'Served with juice', 150.00, 1, 'available', 18),

  (15, 8, 'Classic Ham and Cheese (12")', NULL, 150.00, 1, 'available', 12),
  (16, 8, 'Hawaiian (12")', NULL, 180.00, 1, 'available', 12),
  (17, 8, 'Pepperoni and Cheese (12")', NULL, 220.00, 1, 'available', 12),

  (18, 9, 'Classic Cheese Burger', NULL, 75.00, 1, 'available', 8),
  (19, 9, 'Classic Cheese Burger with Fries', NULL, 130.00, 1, 'available', 12),
  (20, 9, 'Crispy Chicken Burger', NULL, 95.00, 1, 'available', 10),
  (21, 9, 'Crispy Chicken Burger with Fries', NULL, 150.00, 1, 'available', 14),

  (22, 10, 'French Fries', NULL, 60.00, 1, 'available', 6),
  (23, 10, 'French Fries with chicken', NULL, 140.00, 1, 'available', 10),
  (24, 10, 'Flavored Fries (Cheese / BBQ / Sour Cream)', NULL, 75.00, 1, 'available', 8),
  (25, 10, 'Nachos', NULL, 150.00, 1, 'available', 10),
  (26, 10, 'Chicken Pops', NULL, 100.00, 1, 'available', 8),
  (27, 10, 'Chicken Pops (add-on with pasta)', NULL, 120.00, 1, 'available', 5),

  (28, 11, 'Spaghetti', NULL, 90.00, 1, 'available', 12),
  (29, 11, 'Spaghetti with chicken', NULL, 150.00, 1, 'available', 16),
  (30, 11, 'Carbonara', NULL, 90.00, 1, 'available', 12),
  (31, 11, 'Carbonara with chicken', NULL, 160.00, 1, 'available', 16),
  (32, 11, 'Beefy Spaghetti', NULL, 75.00, 1, 'available', 10),
  (33, 11, 'Beefy Spaghetti with Chicken Pops', NULL, 120.00, 1, 'available', 13),
  (34, 11, 'Beefy Carbonara', NULL, 75.00, 1, 'available', 10),
  (35, 11, 'Beefy Carbonara with Chicken Pops', NULL, 120.00, 1, 'available', 13),
  (36, 11, 'Tuna Pasta', NULL, 95.00, 1, 'available', 12),
  (37, 11, 'Tuna Pasta with chicken', NULL, 180.00, 1, 'available', 18),
  (38, 11, 'Spicy Tuna Pasta', NULL, 95.00, 1, 'available', 12),
  (39, 11, 'Spicy Tuna Pasta with chicken', NULL, 180.00, 1, 'available', 18),
  (40, 11, 'Spicy Hot Tuna Pasta', NULL, 120.00, 1, 'available', 14),
  (41, 11, 'Spicy Hot Tuna Pasta with Chicken Pops', NULL, 180.00, 1, 'available', 16),

  (42, 12, 'Coke / Royal / Sprite', NULL, 25.00, 1, 'available', 1),
  (43, 12, 'DM Juice', NULL, 45.00, 1, 'available', 1),

  (44, 13, 'San Mig Light / Apple', NULL, 60.00, 1, 'available', 1),
  (45, 13, 'Red Horse (500 ml)', NULL, 65.00, 1, 'available', 1),
  (46, 13, 'SMB (small)', NULL, 65.00, 1, 'available', 1),
  (47, 13, 'Red Horse (1 Liter)', NULL, 120.00, 1, 'available', 1),

  (48, 14, 'Americano (Hot) (10 oz)', NULL, 50.00, 1, 'available', 3),
  (49, 14, 'Hazelnut (Hot) (10 oz)', NULL, 65.00, 1, 'available', 3),
  (50, 14, 'Almond (Hot) (10 oz)', NULL, 65.00, 1, 'available', 3),
  (51, 14, 'Cafe Latte (Hot) (10 oz)', NULL, 90.00, 1, 'available', 4),
  (52, 14, 'Spanish Latte (Hot) (10 oz)', NULL, 95.00, 1, 'available', 4),

  (53, 15, 'Americano (Iced) (16 oz)', NULL, 65.00, 1, 'available', 3),
  (54, 15, 'Hazelnut (Iced) (16 oz)', NULL, 70.00, 1, 'available', 3),
  (55, 15, 'Almond Coffee (Iced) (16 oz)', NULL, 75.00, 1, 'available', 3),
  (56, 15, 'Iced Latte (16 oz)', NULL, 90.00, 1, 'available', 4),
  (57, 15, 'Spanish Latte (Iced) (16 oz)', NULL, 95.00, 1, 'available', 4),
  (58, 15, 'Crunchy Peanut Latte (16 oz)', NULL, 120.00, 1, 'available', 5),
  (59, 15, 'Nutella Latte (16 oz)', NULL, 120.00, 1, 'available', 5),
  (60, 15, 'Mocha Latte (16 oz)', NULL, 120.00, 1, 'available', 5),

  (61, 16, 'Oreo Frappuccino (16 oz)', NULL, 140.00, 1, 'available', 4),
  (62, 16, 'Mocha Frappuccino (16 oz)', NULL, 140.00, 1, 'available', 4),
  (63, 16, 'Espresso Frappuccino (16 oz)', NULL, 140.00, 1, 'available', 4),

  (64, 17, 'Milo Saurus (16 oz)', NULL, 95.00, 1, 'available', 3),
  (65, 17, 'Milky Oreo (16 oz)', NULL, 95.00, 1, 'available', 3),
  (66, 17, 'Mango Latte (Milk Series) (16 oz)', NULL, 95.00, 1, 'available', 3),
  (67, 17, 'Strawberry Latte (Milk Series) (16 oz)', NULL, 95.00, 1, 'available', 3),
  (68, 17, 'Blueberry Latte (Milk Series) (16 oz)', NULL, 95.00, 1, 'available', 3),

  (69, 18, 'Matcha Latte (Cold/Hot)', NULL, 95.00, 1, 'available', 3),
  (70, 18, 'Sweet Matcha (Cold/Hot)', NULL, 95.00, 1, 'available', 3),
  (71, 18, 'Dirty Matcha (Cold/Hot)', NULL, 95.00, 1, 'available', 3)
ON DUPLICATE KEY UPDATE `description`=VALUES(`description`), `price`=VALUES(`price`), `prep_time_mins`=VALUES(`prep_time_mins`);

-- Add Extra Bed service and Short Time pricing as services
INSERT INTO `services` (`service_id`, `name`, `description`, `price`, `is_active`) VALUES
  (5, 'Extra Bed', 'Extra bed for rooms', 250.00, 1),
  (6, 'Short Time - Single Room (3 Hours)', 'Short time single room (3 hours)', 500.00, 1),
  (7, 'Short Time - De Luxe Room (3 Hours)', 'Short time de luxe room (3 hours)', 600.00, 1),
  (8, 'Short Time - Additional Hour', 'Extend/Additional Hours', 100.00, 1)
ON DUPLICATE KEY UPDATE `description`=VALUES(`description`), `price`=VALUES(`price`), `is_active`=VALUES(`is_active`);

-- Add Transients Hall and Short Time room categories
INSERT INTO `room_categories` (`category_id`, `name`, `description`, `max_occupancy`) VALUES
  (6, 'Transients Hall', 'Separate transients hall with shared comfort room', 4),
  (7, 'Short Time', 'Rooms available for short time bookings', 2)
ON DUPLICATE KEY UPDATE `description`=VALUES(`description`), `max_occupancy`=VALUES(`max_occupancy`);

-- Insert additional rooms matching provided accommodation pricing
INSERT INTO `rooms` (`room_id`, `category_id`, `room_number`, `room_type`, `floor`, `is_available`, `status`, `rate`, `price`, `pax`, `capacity`, `is_air_conditioned`, `includes_breakfast`, `image_url`) VALUES
  (301, 1, '301', 'Single Room', '3', 1, 'available', 1150.00, 1150.00, 1, 1, 0, 1, '/img/single.jpg'),
  (302, 1, '302', 'Single Room', '3', 1, 'available', 1150.00, 1150.00, 1, 1, 0, 1, '/img/single.jpg'),
  (303, 1, '303', 'Single Room', '3', 1, 'available', 1150.00, 1150.00, 1, 1, 0, 1, '/img/single.jpg'),
  (304, 1, '304', 'Single Room', '3', 1, 'available', 1150.00, 1150.00, 1, 1, 0, 1, '/img/single.jpg'),

  (305, 2, '305', 'De Luxe Room', '3', 1, 'available', 1600.00, 1600.00, 2, 2, 1, 1, '/img/de%20luxe.jpg'),
  (306, 2, '306', 'De Luxe Room', '3', 1, 'available', 1600.00, 1600.00, 2, 2, 1, 1, '/img/de%20luxe.jpg'),
  (307, 2, '307', 'De Luxe Room', '3', 1, 'available', 1600.00, 1600.00, 2, 2, 1, 1, '/img/de%20luxe.jpg'),
  (308, 2, '308', 'De Luxe Room', '3', 1, 'available', 1600.00, 1600.00, 2, 2, 1, 1, '/img/de%20luxe.jpg'),
  (309, 2, '309', 'De Luxe Room', '3', 1, 'available', 1600.00, 1600.00, 2, 2, 1, 1, '/img/de%20luxe.jpg'),

  (103, 3, '103', 'Executive Suite', '1', 1, 'available', 1950.00, 1950.00, 2, 2, 1, 1, '/img/executive%20suite.jpg'),
  (310, 3, '310', 'Executive Suite', '3', 1, 'available', 1950.00, 1950.00, 2, 2, 1, 1, '/img/executive%20suite.jpg'),

  (101, 4, '101', 'Family Room', '1', 1, 'available', 2950.00, 2950.00, 4, 4, 1, 1, '/img/family.jpg'),
  (202, 4, '202', 'Family Room', '2', 1, 'available', 2950.00, 2950.00, 4, 5, 1, 1, '/img/family.jpg'),

  (2071, 6, '207F', 'Single Room (Fan)', '2', 1, 'available', 800.00, 800.00, 1, 1, 0, 0, '/img/single.jpg'),
  (2072, 6, '207AC', 'Single Room (Air-conditioned)', '2', 1, 'available', 1000.00, 1000.00, 1, 1, 1, 0, '/img/single.jpg'),
  (204, 6, '204', 'De Luxe Room', '2', 1, 'available', 1700.00, 1700.00, 3, 3, 1, 0, '/img/de%20luxe.jpg'),
  (205, 6, '205', 'De Luxe Room', '2', 1, 'available', 1950.00, 1950.00, 4, 4, 1, 0, '/img/205%20De%20Luxe.jpg'),
  (206, 6, '206', 'De Luxe Room', '2', 1, 'available', 1600.00, 1600.00, 2, 2, 1, 0, '/img/de%20luxe.jpg'),
  (208, 6, '208', 'Dormitory (Air‑conditioned)', '2', 1, 'available', 2500.00, 2500.00, 6, 6, 1, 0, '/img/dormitory.jpg'),

  (401, 7, '401', 'Short Time - Single', '4', 1, 'available', 500.00, 500.00, 1, 1, 1, 0, '/img/single.jpg'),
  (402, 7, '402', 'Short Time - Single', '4', 1, 'available', 500.00, 500.00, 1, 1, 1, 0, '/img/single.jpg'),
  (403, 7, '403', 'Short Time - Double', '4', 1, 'available', 600.00, 600.00, 2, 2, 1, 0, '/img/de%20luxe.jpg'),
  (404, 7, '404', 'Short Time - Double', '4', 1, 'available', 600.00, 600.00, 2, 2, 1, 0, '/img/de%20luxe.jpg'),
  (405, 7, '405', 'Short Time - De Luxe', '4', 1, 'available', 750.00, 750.00, 2, 2, 1, 0, '/img/de%20luxe.jpg'),
  (406, 7, '406', 'Short Time - De Luxe', '4', 1, 'available', 750.00, 750.00, 2, 2, 1, 0, '/img/de%20luxe.jpg')
ON DUPLICATE KEY UPDATE `status`=VALUES(`status`), `rate`=VALUES(`rate`), `price`=VALUES(`price`), `image_url`=VALUES(`image_url`);

-- Insert Dining Tables
INSERT INTO `dining_tables` (`table_id`, `name`, `table_no`, `capacity`, `is_available`, `status`) VALUES
  (1, 'Table 1', '1', 2, 1, 'available'),
  (2, 'Table 2', '2', 2, 1, 'available'),
  (3, 'Table 3', '3', 4, 1, 'available'),
  (4, 'Table 4', '4', 4, 1, 'available')
ON DUPLICATE KEY UPDATE `capacity`=VALUES(`capacity`), `is_available`=VALUES(`is_available`), `status`=VALUES(`status`);

-- Insert Services
INSERT INTO `services` (`service_id`, `name`, `description`, `price`, `is_active`) VALUES
  (1, 'Room Service', 'In-room dining service', 0.00, 1),
  (2, 'Laundry Service', 'Same-day laundry and pressing', 150.00, 1),
  (3, 'Transport/Shuttle', 'Hotel transfer service', 300.00, 1),
  (4, 'Tour Package', 'Local area tour guide', 500.00, 1)
ON DUPLICATE KEY UPDATE `description`=VALUES(`description`), `price`=VALUES(`price`);

-- Insert Homepage Settings
INSERT INTO `homepage_settings` (`homepage_id`, `banner_title`, `banner_subtitle`, `announcement_text`, `featured_rooms_json`, `featured_menu_json`, `guest_amenities_json`, `restaurant_highlights_json`, `is_active`) VALUES
  (1, 'Spend Your Best Holiday at Our Hotel', 'Experience comfort, exceptional dining, and world-class amenities.', 'Discover the perfect blend of luxury and warmth at Imelda\'s Garden.', JSON_ARRAY(), JSON_ARRAY(), JSON_ARRAY('24/7 concierge and front desk assistance', 'Room service and in-room dining requests', 'Pool access, lounge areas, and event spaces', 'Secure billing, receipts, and payment options'), JSON_ARRAY(JSON_OBJECT('title', 'Breakfast Selections', 'description', 'Freshly prepared options for both guests and walk-in customers.'), JSON_OBJECT('title', 'Evening Dining', 'description', 'Signature dishes and curated menus managed through InnSync POS.')), 1)
ON DUPLICATE KEY UPDATE `banner_title`=VALUES(`banner_title`), `banner_subtitle`=VALUES(`banner_subtitle`), `announcement_text`=VALUES(`announcement_text`), `guest_amenities_json`=VALUES(`guest_amenities_json`), `restaurant_highlights_json`=VALUES(`restaurant_highlights_json`);

COMMIT;

-- ============================================================================
-- Import Complete
-- ============================================================================
