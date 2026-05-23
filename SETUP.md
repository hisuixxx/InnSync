# InnSync Setup Guide - localhost/InnSync

## Prerequisites
- PHP 8.0+
- MySQL/MariaDB running on localhost:3306
- Database: `innsync_db` (created with root user, no password)
- Node.js is not required.

## Quick Setup

### 1. Initialize Database
```bash
# From the database directory, import the SQL files in order:
mysql -u root < database/innsync_db.sql
mysql -u root < database/seed_admin.sql
mysql -u root < database/innsync_upgrade.sql
```

### 2. Verify .env Configuration
The `.env` file should have these settings for localhost development:
```
APP_ENV=development
DB_HOST=localhost
DB_USER=root
DB_PASS=
DB_NAME=innsync_db
SESSION_COOKIE_SECURE_ONLY=false
```

### 3. Run on localhost/InnSync
Place the project in your Laragon web root and open:
**http://localhost/InnSync/**

If you prefer the PHP built-in server for local testing, you can still run:
```bash
php -S localhost:3000 -t public
```

The application will also be available at: **http://localhost:3000**

### 4. Default Login Credentials
```
Email: admin@innsync.local
Password: Admin@12345
```

## Available Pages

After login, you have access to:

1. **Dashboard** - Real-time metrics, livestatus, and alerts
2. **Hotel** - Guest reservations and room management
3. **Restaurant** - Menu, POS orders, and table management
4. **Billing** - Invoice management and payment recording
5. **Reports** - Revenue trending and CSV exports
6. **Front Desk** - Reservations, check-in/out, payments, and guest support (check `/public/cashier.php`)
7. **Guest Portal** - Guest-facing reservation and order page (check `/public/guest.php`)
8. **Kitchen** - Live order preparation queue (check `/public/kitchen.php`)

## Troubleshooting

### "Invalid JSON response"
- Check if database is running: `mysql -u root -e "SELECT 1"`
- Verify database tables exist: `mysql -u root innsync_db -e "SHOW TABLES"`

### Login fails with 401
- Ensure `database/seed_admin.sql` was imported
- Check user exists: `mysql -u root innsync_db -e "SELECT * FROM users"`

### Database connection error
- Verify MySQL is running
- Check credentials in `.env` match your MySQL setup
- Ensure `innsync_db` database exists

### CORS or fetch errors
- Ensure PHP server is running: `php -S localhost:3000 -t public`
- Check browser console for error details
