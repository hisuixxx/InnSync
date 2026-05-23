-- InnSync upgrade script
-- Target: MySQL 8+
-- Purpose: security, integrity, analytics, and HMS/RMS operational enhancements

USE `innsync_db`;

START TRANSACTION;

-- -----------------------------------------------------------------------------
-- 1) SECURITY + ACCESS CONTROL
-- -----------------------------------------------------------------------------

ALTER TABLE `users`
  ADD COLUMN `password_hash` varchar(255) NULL AFTER `password`,
  ADD COLUMN `password_updated_at` timestamp NULL DEFAULT NULL AFTER `password_hash`,
  ADD COLUMN `account_status` varchar(20) NOT NULL DEFAULT 'active' AFTER `role`,
  ADD COLUMN `failed_login_count` int NOT NULL DEFAULT 0 AFTER `account_status`,
  ADD COLUMN `locked_until` datetime NULL DEFAULT NULL AFTER `failed_login_count`,
  ADD COLUMN `last_login_at` datetime NULL DEFAULT NULL AFTER `locked_until`,
  ADD COLUMN `deleted_at` datetime NULL DEFAULT NULL AFTER `last_login_at`;

CREATE TABLE IF NOT EXISTS `roles` (
  `role_id` int NOT NULL AUTO_INCREMENT,
  `role_key` varchar(50) NOT NULL,
  `role_name` varchar(100) NOT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`role_id`),
  UNIQUE KEY `uk_roles_role_key` (`role_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `permissions` (
  `permission_id` int NOT NULL AUTO_INCREMENT,
  `permission_key` varchar(80) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`permission_id`),
  UNIQUE KEY `uk_permissions_key` (`permission_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `role_permissions` (
  `role_id` int NOT NULL,
  `permission_id` int NOT NULL,
  PRIMARY KEY (`role_id`, `permission_id`),
  CONSTRAINT `fk_role_permissions_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_role_permissions_permission` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`permission_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `user_roles` (
  `user_id` int NOT NULL,
  `role_id` int NOT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`, `role_id`),
  CONSTRAINT `fk_user_roles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_user_roles_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `user_sessions` (
  `session_id` bigint NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `session_token_hash` varchar(255) NOT NULL,
  `ip_address` varchar(64) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `issued_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at` datetime NOT NULL,
  `last_activity_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `revoked_at` datetime DEFAULT NULL,
  PRIMARY KEY (`session_id`),
  UNIQUE KEY `uk_session_token_hash` (`session_token_hash`),
  KEY `idx_user_sessions_user_active` (`user_id`, `revoked_at`, `expires_at`),
  CONSTRAINT `fk_user_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `login_attempts` (
  `attempt_id` bigint NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  `ip_address` varchar(64) DEFAULT NULL,
  `attempted_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `is_success` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`attempt_id`),
  KEY `idx_login_attempts_email_time` (`email`, `attempted_at`),
  KEY `idx_login_attempts_ip_time` (`ip_address`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE `audit_logs`
  ADD COLUMN `module` varchar(50) NULL AFTER `action`,
  ADD COLUMN `entity_type` varchar(50) NULL AFTER `module`,
  ADD COLUMN `entity_id` bigint NULL AFTER `entity_type`,
  ADD COLUMN `ip_address` varchar(64) NULL AFTER `entity_id`,
  ADD COLUMN `details_json` json NULL AFTER `ip_address`;

-- -----------------------------------------------------------------------------
-- 2) HMS + RMS STRUCTURE ENHANCEMENTS
-- -----------------------------------------------------------------------------

ALTER TABLE `guests`
  ADD COLUMN `preferences_json` json NULL AFTER `id_proof`,
  ADD COLUMN `is_vip` tinyint(1) NOT NULL DEFAULT 0 AFTER `preferences_json`,
  ADD COLUMN `deleted_at` datetime NULL DEFAULT NULL AFTER `is_vip`;

ALTER TABLE `rooms`
  ADD COLUMN `floor_no` int NULL AFTER `room_number`,
  ADD COLUMN `deleted_at` datetime NULL DEFAULT NULL AFTER `status`;

ALTER TABLE `reservations`
  ADD COLUMN `reservation_code` varchar(30) NULL AFTER `reservation_id`,
  ADD COLUMN `adult_count` int NOT NULL DEFAULT 1 AFTER `check_out`,
  ADD COLUMN `child_count` int NOT NULL DEFAULT 0 AFTER `adult_count`,
  ADD COLUMN `source_channel` varchar(40) DEFAULT 'direct' AFTER `child_count`,
  ADD COLUMN `special_requests` text NULL AFTER `source_channel`,
  ADD COLUMN `cancelled_at` datetime NULL DEFAULT NULL AFTER `special_requests`,
  ADD COLUMN `deleted_at` datetime NULL DEFAULT NULL AFTER `cancelled_at`;

ALTER TABLE `reservations`
  ADD UNIQUE KEY `uk_reservation_code` (`reservation_code`),
  ADD KEY `idx_reservation_date_status` (`check_in`, `check_out`, `status`);

ALTER TABLE `orders`
  ADD COLUMN `order_type` varchar(20) NOT NULL DEFAULT 'dine_in' AFTER `reservation_id`,
  ADD COLUMN `table_no` varchar(20) NULL AFTER `order_type`,
  ADD COLUMN `kot_status` varchar(20) NOT NULL DEFAULT 'pending' AFTER `status`,
  ADD COLUMN `subtotal` decimal(12,2) NOT NULL DEFAULT 0 AFTER `kot_status`,
  ADD COLUMN `tax_amount` decimal(12,2) NOT NULL DEFAULT 0 AFTER `subtotal`,
  ADD COLUMN `service_charge` decimal(12,2) NOT NULL DEFAULT 0 AFTER `tax_amount`,
  ADD COLUMN `discount_amount` decimal(12,2) NOT NULL DEFAULT 0 AFTER `service_charge`,
  ADD COLUMN `total_amount` decimal(12,2) NOT NULL DEFAULT 0 AFTER `discount_amount`,
  ADD COLUMN `deleted_at` datetime NULL DEFAULT NULL AFTER `total_amount`;

ALTER TABLE `order_items`
  ADD COLUMN `unit_price` decimal(10,2) NOT NULL DEFAULT 0 AFTER `quantity`,
  ADD COLUMN `line_total` decimal(12,2) NOT NULL DEFAULT 0 AFTER `unit_price`;

CREATE TABLE IF NOT EXISTS `dining_tables` (
  `table_id` int NOT NULL AUTO_INCREMENT,
  `table_no` varchar(20) NOT NULL,
  `capacity` int NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'available',
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`table_id`),
  UNIQUE KEY `uk_dining_table_no` (`table_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `table_reservations` (
  `table_reservation_id` int NOT NULL AUTO_INCREMENT,
  `table_id` int NOT NULL,
  `guest_id` int DEFAULT NULL,
  `reservation_datetime` datetime NOT NULL,
  `party_size` int NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'confirmed',
  `notes` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`table_reservation_id`),
  KEY `idx_table_res_datetime` (`table_id`, `reservation_datetime`),
  CONSTRAINT `fk_table_res_table` FOREIGN KEY (`table_id`) REFERENCES `dining_tables` (`table_id`),
  CONSTRAINT `fk_table_res_guest` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`guest_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `kitchen_tickets` (
  `ticket_id` bigint NOT NULL AUTO_INCREMENT,
  `order_id` int NOT NULL,
  `ticket_no` varchar(30) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'queued',
  `priority` varchar(20) NOT NULL DEFAULT 'normal',
  `sent_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ready_at` datetime DEFAULT NULL,
  `served_at` datetime DEFAULT NULL,
  PRIMARY KEY (`ticket_id`),
  UNIQUE KEY `uk_ticket_no` (`ticket_no`),
  KEY `idx_kitchen_status_sent` (`status`, `sent_at`),
  CONSTRAINT `fk_kitchen_ticket_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE `inventory_items`
  ADD COLUMN `reorder_level` int NOT NULL DEFAULT 0 AFTER `stock_quantity`,
  ADD COLUMN `cost_per_unit` decimal(10,2) NOT NULL DEFAULT 0 AFTER `unit`,
  ADD COLUMN `is_active` tinyint(1) NOT NULL DEFAULT 1 AFTER `cost_per_unit`,
  ADD COLUMN `deleted_at` datetime DEFAULT NULL AFTER `is_active`;

CREATE TABLE IF NOT EXISTS `inventory_movements` (
  `movement_id` bigint NOT NULL AUTO_INCREMENT,
  `inventory_id` int NOT NULL,
  `movement_type` varchar(20) NOT NULL,
  `quantity` decimal(12,3) NOT NULL,
  `reference_type` varchar(50) DEFAULT NULL,
  `reference_id` bigint DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`movement_id`),
  KEY `idx_inventory_movements_item_time` (`inventory_id`, `created_at`),
  CONSTRAINT `fk_inventory_movements_item` FOREIGN KEY (`inventory_id`) REFERENCES `inventory_items` (`inventory_id`),
  CONSTRAINT `fk_inventory_movements_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `menu_item_ingredients` (
  `menu_id` int NOT NULL,
  `inventory_id` int NOT NULL,
  `quantity_per_item` decimal(12,3) NOT NULL,
  PRIMARY KEY (`menu_id`, `inventory_id`),
  CONSTRAINT `fk_mii_menu` FOREIGN KEY (`menu_id`) REFERENCES `menu_items` (`menu_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_mii_inventory` FOREIGN KEY (`inventory_id`) REFERENCES `inventory_items` (`inventory_id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `invoices` (
  `invoice_id` bigint NOT NULL AUTO_INCREMENT,
  `reservation_id` int DEFAULT NULL,
  `guest_id` int DEFAULT NULL,
  `invoice_no` varchar(40) NOT NULL,
  `invoice_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `currency` char(3) NOT NULL DEFAULT 'PHP',
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0,
  `tax_amount` decimal(12,2) NOT NULL DEFAULT 0,
  `service_charge` decimal(12,2) NOT NULL DEFAULT 0,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0,
  `grand_total` decimal(12,2) NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `notes` text,
  `created_by` int DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`invoice_id`),
  UNIQUE KEY `uk_invoice_no` (`invoice_no`),
  KEY `idx_invoice_guest_date` (`guest_id`, `invoice_date`),
  CONSTRAINT `fk_invoices_reservation` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`reservation_id`),
  CONSTRAINT `fk_invoices_guest` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`guest_id`),
  CONSTRAINT `fk_invoices_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `invoice_items` (
  `invoice_item_id` bigint NOT NULL AUTO_INCREMENT,
  `invoice_id` bigint NOT NULL,
  `line_type` varchar(20) NOT NULL,
  `reference_table` varchar(50) DEFAULT NULL,
  `reference_id` bigint DEFAULT NULL,
  `description` varchar(255) NOT NULL,
  `quantity` decimal(12,2) NOT NULL DEFAULT 1,
  `unit_price` decimal(12,2) NOT NULL DEFAULT 0,
  `line_total` decimal(12,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (`invoice_item_id`),
  KEY `idx_invoice_items_invoice` (`invoice_id`),
  CONSTRAINT `fk_invoice_items_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`invoice_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `payment_transactions` (
  `transaction_id` bigint NOT NULL AUTO_INCREMENT,
  `invoice_id` bigint DEFAULT NULL,
  `reservation_id` int DEFAULT NULL,
  `order_id` int DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_method` varchar(30) NOT NULL,
  `provider_reference` varchar(120) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'paid',
  `paid_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  PRIMARY KEY (`transaction_id`),
  KEY `idx_payment_txn_date` (`paid_at`),
  KEY `idx_payment_txn_status` (`status`),
  CONSTRAINT `fk_payment_txn_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`invoice_id`),
  CONSTRAINT `fk_payment_txn_reservation` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`reservation_id`),
  CONSTRAINT `fk_payment_txn_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`),
  CONSTRAINT `fk_payment_txn_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------------------------
-- 3) PERFORMANCE INDEXING
-- -----------------------------------------------------------------------------

ALTER TABLE `orders`
  ADD KEY `idx_orders_status_date` (`status`, `order_date`),
  ADD KEY `idx_orders_kot` (`kot_status`, `order_date`);

ALTER TABLE `order_items`
  ADD KEY `idx_order_items_order_menu` (`order_id`, `menu_id`);

ALTER TABLE `menu_items`
  ADD KEY `idx_menu_availability` (`availability`);

ALTER TABLE `payments`
  ADD KEY `idx_payments_date_status` (`payment_date`, `payment_status`);

ALTER TABLE `inventory_items`
  ADD KEY `idx_inventory_reorder` (`stock_quantity`, `reorder_level`);

-- -----------------------------------------------------------------------------
-- 4) DEFAULT ROLES + PERMISSIONS
-- -----------------------------------------------------------------------------

INSERT INTO `roles` (`role_key`, `role_name`, `is_system`)
VALUES
  ('admin', 'Administrator', 1),
  ('staff', 'Staff', 1),
  ('guest', 'Guest', 1)
ON DUPLICATE KEY UPDATE `role_name` = VALUES(`role_name`);

INSERT INTO `permissions` (`permission_key`, `description`)
VALUES
  ('reservation.create', 'Create room reservations'),
  ('reservation.update', 'Modify room reservations'),
  ('reservation.cancel', 'Cancel room reservations'),
  ('checkin.process', 'Perform guest check-in'),
  ('checkout.process', 'Perform guest check-out'),
  ('billing.manage', 'Generate and manage invoices'),
  ('pos.order', 'Create POS orders'),
  ('kot.manage', 'Manage kitchen tickets'),
  ('inventory.manage', 'Manage stock and inventory movement'),
  ('report.view', 'View dashboards and reports'),
  ('user.manage', 'Manage users and roles')
ON DUPLICATE KEY UPDATE `description` = VALUES(`description`);

INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.role_id, p.permission_id
FROM `roles` r
JOIN `permissions` p
WHERE r.role_key = 'admin';

INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.role_id, p.permission_id
FROM `roles` r
JOIN `permissions` p
WHERE r.role_key = 'staff'
  AND p.permission_key IN (
    'reservation.create',
    'reservation.update',
    'checkin.process',
    'checkout.process',
    'billing.manage',
    'pos.order',
    'kot.manage',
    'inventory.manage',
    'report.view'
  );

INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.role_id, p.permission_id
FROM `roles` r
JOIN `permissions` p
WHERE r.role_key = 'guest'
  AND p.permission_key IN ('reservation.create', 'report.view');

INSERT IGNORE INTO `user_roles` (`user_id`, `role_id`)
SELECT u.user_id, r.role_id
FROM `users` u
JOIN `roles` r ON LOWER(u.role) = r.role_key;

-- -----------------------------------------------------------------------------
-- 5) TRIGGERS
-- -----------------------------------------------------------------------------

DROP TRIGGER IF EXISTS `trg_order_items_set_pricing`;
DELIMITER $$
CREATE TRIGGER `trg_order_items_set_pricing`
BEFORE INSERT ON `order_items`
FOR EACH ROW
BEGIN
  DECLARE v_price DECIMAL(10,2);
  SELECT `price` INTO v_price FROM `menu_items` WHERE `menu_id` = NEW.`menu_id`;
  SET NEW.`unit_price` = IFNULL(NEW.`unit_price`, v_price);
  IF NEW.`unit_price` = 0 THEN
    SET NEW.`unit_price` = IFNULL(v_price, 0);
  END IF;
  SET NEW.`line_total` = NEW.`quantity` * NEW.`unit_price`;
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS `trg_order_items_deduct_inventory`;
DELIMITER $$
CREATE TRIGGER `trg_order_items_deduct_inventory`
AFTER INSERT ON `order_items`
FOR EACH ROW
BEGIN
  INSERT INTO `inventory_movements` (`inventory_id`, `movement_type`, `quantity`, `reference_type`, `reference_id`, `notes`)
  SELECT mii.inventory_id, 'out', (mii.quantity_per_item * NEW.quantity), 'order_item', NEW.order_item_id,
         CONCAT('Auto deduction for order #', NEW.order_id)
  FROM `menu_item_ingredients` mii
  WHERE mii.menu_id = NEW.menu_id;

  UPDATE `inventory_items` ii
  JOIN `menu_item_ingredients` mii ON ii.inventory_id = mii.inventory_id
  SET ii.stock_quantity = ii.stock_quantity - (mii.quantity_per_item * NEW.quantity)
  WHERE mii.menu_id = NEW.menu_id;
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS `trg_order_items_recalc_order_total`;
DELIMITER $$
CREATE TRIGGER `trg_order_items_recalc_order_total`
AFTER INSERT ON `order_items`
FOR EACH ROW
BEGIN
  UPDATE `orders` o
  SET o.subtotal = (
      SELECT IFNULL(SUM(oi.line_total), 0)
      FROM `order_items` oi
      WHERE oi.order_id = NEW.order_id
    ),
    o.total_amount = (o.subtotal + o.tax_amount + o.service_charge - o.discount_amount)
  WHERE o.order_id = NEW.order_id;
END$$
DELIMITER ;

-- -----------------------------------------------------------------------------
-- 6) PROCEDURES
-- -----------------------------------------------------------------------------

DROP PROCEDURE IF EXISTS `sp_record_login_attempt`;
DELIMITER $$
CREATE PROCEDURE `sp_record_login_attempt`(
  IN p_email varchar(255),
  IN p_ip varchar(64),
  IN p_success tinyint
)
BEGIN
  INSERT INTO `login_attempts` (`email`, `ip_address`, `is_success`)
  VALUES (p_email, p_ip, p_success);

  IF p_success = 0 THEN
    UPDATE `users`
    SET failed_login_count = failed_login_count + 1,
        locked_until = CASE WHEN failed_login_count + 1 >= 5 THEN DATE_ADD(NOW(), INTERVAL 15 MINUTE) ELSE locked_until END
    WHERE email = p_email;
  ELSE
    UPDATE `users`
    SET failed_login_count = 0,
        locked_until = NULL,
        last_login_at = NOW()
    WHERE email = p_email;
  END IF;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS `sp_create_reservation`;
DELIMITER $$
CREATE PROCEDURE `sp_create_reservation`(
  IN p_guest_id int,
  IN p_check_in date,
  IN p_check_out date,
  IN p_adult_count int,
  IN p_child_count int,
  IN p_source_channel varchar(40),
  IN p_special_requests text,
  IN p_room_id int
)
BEGIN
  DECLARE v_code varchar(30);
  DECLARE v_reservation_id int;

  SET v_code = CONCAT('RSV-', DATE_FORMAT(NOW(), '%Y%m%d'), '-', LPAD(FLOOR(RAND() * 99999), 5, '0'));

  INSERT INTO `reservations` (
    `reservation_code`, `guest_id`, `check_in`, `check_out`, `adult_count`, `child_count`,
    `source_channel`, `special_requests`, `status`
  )
  VALUES (
    v_code, p_guest_id, p_check_in, p_check_out, p_adult_count, p_child_count,
    p_source_channel, p_special_requests, 'confirmed'
  );

  SET v_reservation_id = LAST_INSERT_ID();

  INSERT INTO `reservation_rooms` (`reservation_id`, `room_id`)
  VALUES (v_reservation_id, p_room_id);

  UPDATE `rooms` SET `status` = 'reserved' WHERE `room_id` = p_room_id;

  SELECT v_reservation_id AS reservation_id, v_code AS reservation_code, 'confirmed' AS status;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS `sp_check_in`;
DELIMITER $$
CREATE PROCEDURE `sp_check_in`(
  IN p_reservation_id int
)
BEGIN
  INSERT INTO `checkins` (`reservation_id`) VALUES (p_reservation_id);

  UPDATE `reservations`
  SET `status` = 'checked_in'
  WHERE `reservation_id` = p_reservation_id;

  UPDATE `rooms` r
  JOIN `reservation_rooms` rr ON rr.room_id = r.room_id
  SET r.status = 'occupied'
  WHERE rr.reservation_id = p_reservation_id;

  SELECT p_reservation_id AS reservation_id, 'checked_in' AS status;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS `sp_checkout_and_generate_invoice`;
DELIMITER $$
CREATE PROCEDURE `sp_checkout_and_generate_invoice`(
  IN p_reservation_id int,
  IN p_created_by int
)
BEGIN
  DECLARE v_guest_id int;
  DECLARE v_invoice_id bigint;
  DECLARE v_invoice_no varchar(40);
  DECLARE v_room_total decimal(12,2);
  DECLARE v_service_total decimal(12,2);
  DECLARE v_food_total decimal(12,2);
  DECLARE v_subtotal decimal(12,2);
  DECLARE v_tax decimal(12,2);
  DECLARE v_grand_total decimal(12,2);

  INSERT INTO `checkouts` (`reservation_id`) VALUES (p_reservation_id);

  UPDATE `reservations`
  SET `status` = 'checked_out'
  WHERE `reservation_id` = p_reservation_id;

  UPDATE `rooms` r
  JOIN `reservation_rooms` rr ON rr.room_id = r.room_id
  SET r.status = 'available'
  WHERE rr.reservation_id = p_reservation_id;

  SELECT `guest_id` INTO v_guest_id FROM `reservations` WHERE `reservation_id` = p_reservation_id;

  SELECT IFNULL(SUM(DATEDIFF(res.check_out, res.check_in) * rm.price), 0)
  INTO v_room_total
  FROM `reservations` res
  JOIN `reservation_rooms` rr ON rr.reservation_id = res.reservation_id
  JOIN `rooms` rm ON rm.room_id = rr.room_id
  WHERE res.reservation_id = p_reservation_id;

  SELECT IFNULL(SUM(sr.quantity * s.price), 0)
  INTO v_service_total
  FROM `service_requests` sr
  JOIN `services` s ON s.service_id = sr.service_id
  WHERE sr.reservation_id = p_reservation_id;

  SELECT IFNULL(SUM(o.total_amount), 0)
  INTO v_food_total
  FROM `orders` o
  WHERE o.reservation_id = p_reservation_id;

  SET v_subtotal = v_room_total + v_service_total + v_food_total;
  SET v_tax = ROUND(v_subtotal * 0.12, 2);
  SET v_grand_total = v_subtotal + v_tax;

  SET v_invoice_no = CONCAT('INV-', DATE_FORMAT(NOW(), '%Y%m%d'), '-', LPAD(FLOOR(RAND() * 999999), 6, '0'));

  INSERT INTO `invoices` (
    `reservation_id`, `guest_id`, `invoice_no`, `subtotal`, `tax_amount`, `grand_total`, `status`, `created_by`
  ) VALUES (
    p_reservation_id, v_guest_id, v_invoice_no, v_subtotal, v_tax, v_grand_total, 'issued', p_created_by
  );

  SET v_invoice_id = LAST_INSERT_ID();

  INSERT INTO `invoice_items` (`invoice_id`, `line_type`, `description`, `quantity`, `unit_price`, `line_total`)
  VALUES
    (v_invoice_id, 'room', 'Room charges', 1, v_room_total, v_room_total),
    (v_invoice_id, 'service', 'Hotel services', 1, v_service_total, v_service_total),
    (v_invoice_id, 'food', 'Restaurant charges', 1, v_food_total, v_food_total);

  SELECT v_invoice_id AS invoice_id, v_invoice_no AS invoice_no, v_grand_total AS grand_total, 'issued' AS status;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS `sp_place_pos_order`;
DELIMITER $$
CREATE PROCEDURE `sp_place_pos_order`(
  IN p_guest_id int,
  IN p_reservation_id int,
  IN p_order_type varchar(20),
  IN p_table_no varchar(20)
)
BEGIN
  DECLARE v_order_id int;
  DECLARE v_ticket_no varchar(30);

  INSERT INTO `orders` (`guest_id`, `reservation_id`, `order_type`, `table_no`, `status`, `kot_status`)
  VALUES (p_guest_id, p_reservation_id, p_order_type, p_table_no, 'pending', 'queued');

  SET v_order_id = LAST_INSERT_ID();
  SET v_ticket_no = CONCAT('KOT-', DATE_FORMAT(NOW(), '%Y%m%d'), '-', LPAD(v_order_id, 6, '0'));

  INSERT INTO `kitchen_tickets` (`order_id`, `ticket_no`, `status`)
  VALUES (v_order_id, v_ticket_no, 'queued');

  SELECT v_order_id AS order_id, v_ticket_no AS ticket_no, 'queued' AS status;
END$$
DELIMITER ;

-- -----------------------------------------------------------------------------
-- 7) VIEWS FOR DASHBOARD + REPORTS
-- -----------------------------------------------------------------------------

CREATE OR REPLACE VIEW `vw_room_availability` AS
SELECT
  r.room_id,
  r.room_number,
  r.room_type,
  r.price,
  r.capacity,
  r.status,
  CASE WHEN r.status = 'available' AND r.deleted_at IS NULL THEN 'available' ELSE 'unavailable' END AS availability_status
FROM `rooms` r
WHERE r.deleted_at IS NULL;

CREATE OR REPLACE VIEW `vw_low_stock_alerts` AS
SELECT
  ii.inventory_id,
  ii.item_name,
  ii.stock_quantity,
  ii.reorder_level,
  ii.unit,
  CASE WHEN ii.stock_quantity <= ii.reorder_level THEN 'alert' ELSE 'ok' END AS stock_status
FROM `inventory_items` ii
WHERE ii.deleted_at IS NULL;

CREATE OR REPLACE VIEW `vw_billing_breakdown` AS
SELECT
  i.invoice_id,
  i.invoice_no,
  i.invoice_date,
  g.guest_id,
  u.name AS guest_name,
  i.subtotal,
  i.tax_amount,
  i.service_charge,
  i.discount_amount,
  i.grand_total,
  i.status
FROM `invoices` i
LEFT JOIN `guests` g ON g.guest_id = i.guest_id
LEFT JOIN `users` u ON u.user_id = g.user_id
WHERE i.deleted_at IS NULL;

CREATE OR REPLACE VIEW `vw_occupancy_daily` AS
SELECT
  d.usage_date,
  COUNT(DISTINCT rr.room_id) AS occupied_rooms,
  (SELECT COUNT(*) FROM `rooms` r WHERE r.deleted_at IS NULL) AS total_rooms,
  ROUND((COUNT(DISTINCT rr.room_id) / NULLIF((SELECT COUNT(*) FROM `rooms` r2 WHERE r2.deleted_at IS NULL), 0)) * 100, 2) AS occupancy_rate_percent
FROM (
  SELECT DATE(check_in) AS usage_date FROM reservations
  UNION
  SELECT DATE(check_out) AS usage_date FROM reservations
) d
JOIN `reservations` res
  ON d.usage_date >= res.check_in AND d.usage_date < res.check_out
JOIN `reservation_rooms` rr ON rr.reservation_id = res.reservation_id
WHERE res.status IN ('confirmed', 'checked_in', 'checked_out')
GROUP BY d.usage_date;

CREATE OR REPLACE VIEW `vw_revenue_daily` AS
SELECT
  DATE(pt.paid_at) AS revenue_date,
  SUM(pt.amount) AS total_revenue,
  SUM(CASE WHEN pt.order_id IS NOT NULL THEN pt.amount ELSE 0 END) AS restaurant_revenue,
  SUM(CASE WHEN pt.reservation_id IS NOT NULL THEN pt.amount ELSE 0 END) AS hotel_revenue
FROM `payment_transactions` pt
WHERE pt.status = 'paid'
GROUP BY DATE(pt.paid_at);

CREATE OR REPLACE VIEW `vw_popular_menu_items` AS
SELECT
  mi.menu_id,
  mi.name AS menu_name,
  SUM(oi.quantity) AS total_qty_sold,
  SUM(oi.line_total) AS total_sales
FROM `order_items` oi
JOIN `menu_items` mi ON mi.menu_id = oi.menu_id
GROUP BY mi.menu_id, mi.name
ORDER BY total_qty_sold DESC;

CREATE OR REPLACE VIEW `vw_inventory_usage` AS
SELECT
  DATE(im.created_at) AS movement_date,
  ii.inventory_id,
  ii.item_name,
  SUM(CASE WHEN im.movement_type = 'out' THEN im.quantity ELSE 0 END) AS used_qty,
  SUM(CASE WHEN im.movement_type = 'in' THEN im.quantity ELSE 0 END) AS replenished_qty
FROM `inventory_movements` im
JOIN `inventory_items` ii ON ii.inventory_id = im.inventory_id
GROUP BY DATE(im.created_at), ii.inventory_id, ii.item_name;

COMMIT;

-- -----------------------------------------------------------------------------
-- Usage notes for app layer
-- - Use parameterized queries for all SQL calls.
-- - Never use plain-text `users.password`; migrate to `users.password_hash`.
-- - Enforce idle timeout by revoking `user_sessions` after inactivity.
-- -----------------------------------------------------------------------------
