# InnSync Database Setup

## Consolidated Database Schema

All tables, relationships, and demo data are now consolidated into a single file for easy import.

### File Structure
- **innsync_db.sql** - Complete database schema with all 32+ tables, foreign keys, indexes, and demo data
- **migrations_archived/** - Legacy migration files (kept for reference only)

## Import Instructions

### Option 1: Using phpMyAdmin (Recommended)
1. Open phpMyAdmin in your browser: `http://localhost/phpmyadmin`
2. Create a new database named `innsync_db` (if it doesn't exist)
3. Select the database from the left panel
4. Click the **Import** tab
5. Click **Choose File** and select `innsync_db.sql`
6. Ensure **UTF-8** character encoding is selected
7. Click **Go** to import

### Option 2: Using MySQL Command Line
```bash
mysql -u root -p < innsync_db.sql
```

Or if no password:
```bash
mysql -u root < innsync_db.sql
```

### Option 3: Using Laragon
1. Click Laragon **Database** button to open phpMyAdmin
2. Follow **Option 1** above

## Demo Data Included

The SQL file includes:

### Users
- **Admin** (admin@innsync.local / Admin@12345)
- **Front Desk** (frontdesk@innsync.local / FrontDesk@12345)
- **Kitchen Staff** (kitchen@innsync.local / Kitchen@12345)
- **Guest** (juan.cruz@email.com / Guest@12345)

### Rooms
- Single Rooms (5 rooms)
- De Luxe Rooms (8 rooms)
- Executive Suites (2 rooms)
- Family Rooms (2 rooms)
- Dormitory (2 rooms)
- Transients Hall (6 rooms)
- Short Time Rooms (6 rooms)

### Menu Items
- 71 menu items across 18 categories
- Breakfast, mains, beverages, drinks, and specialty items
- Complete pricing and description data

### Services
- Room Service, Laundry, Transport, Tours
- Extra Bed, Short Time options

## Verification After Import

After successful import, verify the database:

```sql
USE innsync_db;
SHOW TABLES;  -- Should display 32 tables
SELECT COUNT(*) FROM users;  -- Should show 4 users
SELECT COUNT(*) FROM rooms;  -- Should show 31 rooms
SELECT COUNT(*) FROM menu_items;  -- Should show 71 menu items
```

## Notes

- **Character Set**: utf8mb4 (supports all Unicode characters)
- **Foreign Key Checks**: Disabled during import, automatically re-enabled
- **Default Engine**: InnoDB with proper referential integrity
- **No Errors**: All schema creation uses `IF NOT EXISTS` to prevent conflicts
- **Demo Data**: Uses `ON DUPLICATE KEY UPDATE` for safe re-imports

## Troubleshooting

### Error: "Database already exists"
- Drop the existing database first: `DROP DATABASE innsync_db;`
- Then re-import the SQL file

### Error: "Table already exists"
- This is safe to ignore—the import will skip and update existing tables
- Or drop the entire database and re-import

### Error: "Foreign key constraint fails"
- Ensure `FOREIGN_KEY_CHECKS` is set to 0 during import
- The SQL file handles this automatically

## Support

If you encounter issues during import, check:
1. MySQL/MariaDB is running in Laragon
2. phpMyAdmin is accessible
3. No syntax errors are shown (all should pass)
4. Character encoding is UTF-8

---

**Last Updated**: May 4, 2026
**Database Version**: 1.0 (Consolidated)
