-- Auth & RBAC compatibility migration
-- Adds legacy-compatible columns and RBAC mapping tables used by existing PHP code
-- Safe for phpMyAdmin / MySQL 8+: uses ALTER TABLE ADD COLUMN IF NOT EXISTS

SET FOREIGN_KEY_CHECKS=0;

-- Ensure users table has legacy fields expected by api/auth.php
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `name` VARCHAR(200) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `password` VARCHAR(255) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `password_hash` VARCHAR(255) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `password_updated_at` DATETIME DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `role` VARCHAR(64) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `account_status` VARCHAR(32) DEFAULT 'active',
  ADD COLUMN IF NOT EXISTS `deleted_at` DATETIME DEFAULT NULL;

-- Add role_key to roles for compatibility with code expecting role_key
ALTER TABLE `roles`
  ADD COLUMN IF NOT EXISTS `role_key` VARCHAR(64) GENERATED ALWAYS AS (LOWER(REPLACE(name,' ', '_'))) VIRTUAL;

-- Create user_roles mapping (many-to-many) if not present
CREATE TABLE IF NOT EXISTS `user_roles` (
  `user_role_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `role_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`user_role_id`),
  UNIQUE KEY `ux_user_role` (`user_id`,`role_id`),
  KEY `idx_user_roles_user` (`user_id`),
  KEY `idx_user_roles_role` (`role_id`),
  CONSTRAINT `fk_user_roles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_user_roles_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Login attempts table used as fallback when stored procedure is missing
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `attempt_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(255) DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `attempted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `is_success` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`attempt_id`),
  KEY `idx_login_attempts_email` (`email`),
  KEY `idx_login_attempts_ip` (`ip_address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Optional: create a simple stored procedure sp_record_login_attempt if user wants it (wrapped in DROP/CREATE to be idempotent)
DROP PROCEDURE IF EXISTS `sp_record_login_attempt`;
DELIMITER $$
CREATE PROCEDURE `sp_record_login_attempt` (
  IN p_email VARCHAR(255),
  IN p_ip VARCHAR(45),
  IN p_success TINYINT(1)
)
BEGIN
  INSERT INTO login_attempts (email, ip_address, attempted_at, is_success) VALUES (p_email, p_ip, NOW(), p_success);
END$$
DELIMITER ;

-- Seed default roles keys for convenience
INSERT INTO `roles` (`name`,`description`)
  SELECT * FROM (SELECT 'Admin' AS name, 'Full system administrator' AS description) AS tmp
  WHERE NOT EXISTS (SELECT 1 FROM `roles` WHERE `name`='Admin');
INSERT INTO `roles` (`name`,`description`)
  SELECT * FROM (SELECT 'Front Desk' AS name, 'Manage reservations and payments' AS description) AS tmp
  WHERE NOT EXISTS (SELECT 1 FROM `roles` WHERE `name`='Front Desk');
INSERT INTO `roles` (`name`,`description`)
  SELECT * FROM (SELECT 'Kitchen Staff' AS name, 'Process and update food orders' AS description) AS tmp
  WHERE NOT EXISTS (SELECT 1 FROM `roles` WHERE `name`='Kitchen Staff');
INSERT INTO `roles` (`name`,`description`)
  SELECT * FROM (SELECT 'Guest' AS name, 'Guest / Customer role' AS description) AS tmp
  WHERE NOT EXISTS (SELECT 1 FROM `roles` WHERE `name`='Guest');

SET FOREIGN_KEY_CHECKS=1;

-- Notes:
-- 1) If your MySQL version doesn't support ADD COLUMN IF NOT EXISTS, run the ALTERs manually,
--    or run the full `20260501_3nf_schema.sql` first to ensure base schema exists.
-- 2) The `role_key` virtual column derives a lowercase underscore key from `name` for compatibility
--    (e.g., 'Front Desk' -> 'front_desk'). If your MySQL version doesn't support GENERATED columns,
--    remove that ALTER and instead add a normal VARCHAR `role_key` and populate it.
