API Endpoints — Emelda's InnSync

Auth (`api/auth.php`)
- `action=register` (POST)
  - body: {email, password, display_name, phone}
  - response: {ok: true, user: {id, email}}
- `action=login` (POST)
  - body: {email, password}
  - response: {ok: true, token/session}
- `action=google_callback` (GET/POST)
  - Google OAuth callback; create or match user by email.
- `action=logout` (POST)
  - invalidate `user_sessions` token

HMS (`api/hms.php`)
- `action=rooms.list` (GET)
  - query: {category_id?, status?}
  - response: paginated list
- `action=rooms.create|update|delete` (POST)
  - Admin only. Validate capacity and inputs.
- `action=reservations.create` (POST)
  - body: {guest_id or guest data, checkin_date, checkout_date, num_guests, category_id, special_requests}
  - server: find available rooms for date range, create reservation and reservation_rooms on accept path.
- `action=reservations.modify|cancel` (POST)
- `action=checkin` (POST) — Front Desk
- `action=checkout` (POST) — Front Desk; triggers invoice generation

RMS (`api/rms.php`)
- `action=menu.list` (GET)
  - returns available menu items (is_available=1) and categories
- `action=menu.create|update|delete` (POST) — Admin only
- `action=orders.create` (POST)
  - body: {reservation_id, guest_id, items:[{menu_item_id, qty}], table_number}
  - creates `orders`, `order_items`, produces `kot_tickets`, deducts inventory
- `action=orders.update_status` (POST)
  - Kitchen only actions for KOT status transitions
- `action=kitchen.tickets` (GET)
  - returns pending tickets for Kitchen Staff (SSE-friendly)
- `action=kitchen.ticket.update` (POST)
  - payload: {ticket_no, status}

Payments (`api/payments.php`)
- `action=invoice.generate` (POST)
  - combine reservation charges + unpaid order items into invoice
- `action=payments.pay` (POST)
  - record payment, update invoice status, mark reservation/order paid

Admin (`api/admin.php`)
- `action=analytics.daily_sales` (GET)
- `action=analytics.occupancy` (GET)
- `action=analytics.best_sellers` (GET)

Security endpoints
- `api/security.php?action=check_permission&perm=xxx` (GET)

General notes
- All write endpoints return `{ok: bool, data?, error?}` and log to `audit_logs`.
- Use `require_role()` or `require_permission()` at controller start.
- Use pagination and explicit `limit`+`offset` with sanity caps.
- Use HTTP status codes: 200 OK for valid JSON, 401 unauthorized, 403 forbidden, 400 bad request.

SSE / Streams (`api/stream.php`)
- `action=kitchen` - server pushes new tickets and ticket updates
- `action=availability` - room/menu availability events

Rate limiting
- Implement per-IP and per-user rate limits for sensitive endpoints (login, order creation) — store counters in Redis or DB.</n