Migrations — Emelda's InnSync

Overview
This folder contains SQL migrations to initialize and seed the database. Use these in order on a fresh MySQL database.

Quick start (local):
1. Create DB:
```sql
CREATE DATABASE innsync_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE innsync_db;
```
2. Run initial schema (method A or B):

A) Using `mysql` client:
```bash
mysql -u root -p innsync_db < database/emeldas_innsync_schema.sql
mysql -u root -p innsync_db < database/migrations/002_seed_roles_permissions.sql
```

B) If your client supports `SOURCE`, you can run `database/migrations/001_initial_schema.sql` which references the canonical schema.

Notes
- These migrations are designed as starting scripts. For production, convert these into idempotent ALTER-based migrations (use a migration tool or write incremental SQL files).
- Always run migrations on a staging DB first.

Rollbacks & changes
- This repo does not include automated rollback scripts. To revert a migration, restore DB from backups or write complementary DROP/ALTER statements.

Best practices
- Use a migration tool (Phinx, Laravel migrations, or a CI-run script) for production deployments.
- Keep migration files small and focused (one schema change per file) to ease rollbacks.
