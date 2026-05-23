USE `innsync_db`;

-- Replace password in production before deployment.
-- Default login (admin):
-- email: admin@innsync.local
-- password: Admin@12345
--
-- Default login (cashier):
-- email: cashier@innsync.local
-- password: Cashier@12345

INSERT INTO `users` (`name`, `email`, `password`, `role`, `created_at`)
VALUES (
  'InnSync Admin',
  'admin@innsync.local',
  'Admin@12345',
  'admin',
  NOW()
)
ON DUPLICATE KEY UPDATE
  `name` = VALUES(`name`),
  `role` = VALUES(`role`);

INSERT INTO `users` (`name`, `email`, `password`, `role`, `created_at`)
VALUES (
  'Default Cashier',
  'cashier@innsync.local',
  'Cashier@12345',
  'staff',
  NOW()
)
ON DUPLICATE KEY UPDATE
  `name` = VALUES(`name`),
  `role` = VALUES(`role`);
