Optimized Queries & Views — Emelda's InnSync

Indexing strategy
- Index common lookups:
  - `users.email` (unique)
  - `rooms.category_id`, `rooms.status`
  - `reservations(guest_id)`, `reservations(status)`, `reservations(checkin_date)`
  - `orders(status)`, `orders(reservation_id)`
  - `order_items(order_id, menu_item_id)`
  - `inventory_items(name)`

Avoid `SELECT *` — list columns explicitly.

Example optimized queries

1) Occupancy rate for date range (fast)
SELECT r.checkin_date, COUNT(DISTINCT rr.room_id) AS rooms_booked
FROM reservations r
JOIN reservation_rooms rr ON rr.reservation_id = r.id
WHERE r.checkin_date BETWEEN ? AND ?
GROUP BY r.checkin_date;

- Ensure index on `reservations(checkin_date)` and on `reservation_rooms(reservation_id)`.

2) Daily sales for last N days (use payments table)
SELECT DATE(p.created_at) AS day, SUM(p.amount) AS total
FROM payments p
WHERE p.created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
GROUP BY DATE(p.created_at)
ORDER BY day ASC;

- Index on `payments(created_at)`.

3) Best-selling menu items
SELECT mi.id, mi.name, SUM(oi.quantity) AS qty, SUM(oi.total_price) AS sales
FROM order_items oi
JOIN menu_items mi ON mi.id = oi.menu_item_id
GROUP BY mi.id
ORDER BY qty DESC
LIMIT 10;

- Index on `order_items(menu_item_id)`.

4) Find available rooms for booking (category & date-range)
SELECT r.id, r.room_number, rc.name AS category
FROM rooms r
JOIN room_categories rc ON rc.id = r.category_id
WHERE r.category_id = ?
  AND r.id NOT IN (
    SELECT rr.room_id FROM reservation_rooms rr
    JOIN reservations res ON res.id = rr.reservation_id
    WHERE NOT (res.checkout_date <= ? OR res.checkin_date >= ?)
    AND res.status IN ('pending','accepted','paid')
  )
LIMIT 50;

Notes: Avoid LIKE for exact matches; use `=` and proper types. Use prepared statements.

Views for analytics (implementation in schema):
- `v_daily_sales`, `v_occupancy_rate`, `v_best_selling_items`

Transaction handling
- Wrap multi-step writes in DB transactions with appropriate isolation (REPEATABLE READ default ok for MySQL InnoDB). Use optimistic locking where concurrent edits possible (e.g., inventory updates).

Preventing contention
- Inventory deduction: SELECT ... FOR UPDATE on `inventory_items` when processing order to deduct stock, then insert into `inventory_transactions` and commit.

Pagination
- Use `LIMIT ? OFFSET ?` with server-side caps (max 100 per page).

Security
- All queries via PDO prepared statements.
- Use parametrized ORDER BY mapping to avoid injection in sorting.
