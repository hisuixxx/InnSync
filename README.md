# InnSync HMS + RMS Full-Stack System

InnSync is a secure Hotel and Restaurant Management System with:
- HMS: reservations, room availability, check-in/check-out, customer data
- RMS: POS orders, KOT flow, table reservations, inventory alerts, menu browsing
- Public homepage: admin-controlled banner, announcements, featured rooms/menu, and guest feedback
No Node.js runtime or frontend build step is required. The system runs with PHP, MySQL, plain JavaScript, and CSS.

Role model: Admin, Front Desk, Kitchen Staff, and Guest.

## 1) Database Setup

1. Import the single consolidated database dump:
- `database/innsync_db.sql`

## 2) Run on Laragon

1. Place project in web root:
- `c:/laragon/www/InnSync`

2. Create environment file:
- Copy `.env.example` to `.env`
- Update `.env` values for your local database credentials

3. Ensure PHP + MySQL are running in Laragon.

4. Open app in browser:
- `http://localhost/InnSync/`

5. If `php` is not available in your terminal PATH, run:
- `run-app.bat`
- Then open `http://localhost/InnSync/`

6. If using Laragon Apache/Nginx directly, you can also open:
- `http://localhost/InnSync/`

## 3) Default Accounts

The consolidated database seed includes these local demo accounts:

- Admin: `admin@innsync.local`
- Front Desk: `frontdesk@innsync.local`
- Kitchen Staff: `kitchen@innsync.local`
- Guest: `guest1@innsync.local`

Passwords are intentionally not documented here. Change them after importing the database and keep them out of versioned docs.

## 4) API Endpoints

- Auth:
  - `POST /InnSync/api/auth.php?action=login`
  - `POST /InnSync/api/auth.php?action=logout`
  - `GET /InnSync/api/auth.php?action=me`
  - `GET /InnSync/api/auth.php?action=google.start`
  - `GET /InnSync/api/auth.php?action=google.callback`
- Public:
  - `GET /InnSync/api/public.php?action=homepage`
  - `GET /InnSync/api/public.php?action=rooms`
  - `GET /InnSync/api/public.php?action=menu`
  - `GET /InnSync/api/public.php?action=feedback.list`
  - `POST /InnSync/api/public.php?action=feedback.submit`
  - `GET /InnSync/api/public.php?action=feedback.admin.list`
  - `POST /InnSync/api/public.php?action=feedback.review`
  - `POST /InnSync/api/public.php?action=homepage.update`
- HMS:
  - `GET /InnSync/api/hms.php?action=availability`
  - `POST /InnSync/api/hms.php?action=reservation.create`
  - `POST /InnSync/api/hms.php?action=reservation.cancel`
  - `POST /InnSync/api/hms.php?action=checkin`
  - `POST /InnSync/api/hms.php?action=checkout`
  - `GET /InnSync/api/hms.php?action=reservations`
- RMS:
  - `GET /InnSync/api/rms.php?action=menu`
  - `POST /InnSync/api/rms.php?action=order.create`
  - `GET /InnSync/api/rms.php?action=tables`
  - `POST /InnSync/api/rms.php?action=table.reserve`
  - `GET /InnSync/api/rms.php?action=inventory.alerts`
- Billing:
  - `GET /InnSync/api/billing.php?action=invoice`
  - `POST /InnSync/api/billing.php?action=payment.record`
- Reports:
  - `GET /InnSync/api/reports.php?action=dashboard`
  - `GET /InnSync/api/reports.php?action=export.csv&type=revenue|occupancy|popular_menu|inventory_usage`
- Live stream:
  - `GET /InnSync/api/stream.php`
- PDF printing:
  - `GET /InnSync/api/print.php?action=invoice.pdf&invoiceId={id}`
  - `GET /InnSync/api/print.php?action=receipt.pdf&transactionId={id}`

## 5) Notes

- All DB calls use prepared statements to prevent SQL injection.
- Session and brute-force controls are enforced through API logic and DB procedures.
- Errors are logged in `logs/system.log`.
- Google OAuth can be configured via `api/config.php` environment values:
  - `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`
- TLS and cookie security behavior can be configured in `api/config.php`:
  - `DB_REQUIRE_TLS`, `DB_TLS_CA_PATH`, `DB_TLS_VERIFY_SERVER_CERT`
  - `SESSION_COOKIE_SAMESITE`, `SESSION_COOKIE_SECURE_ONLY`
- Runtime configuration is loaded from `.env` via `api/env.php` and `api/config.php`.

## 6) Smoke Tests

- File existence and documentation checks:
  - `php tests/smoke_tests.php`
- Optional endpoint smoke test:
  - `php tests/test_api_endpoints.php`
- If you want to load sample demo records first, import:
  - `database/sample_data.sql`
