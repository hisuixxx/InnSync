UI Structure & Flows — Emelda's InnSync

Global UI
- Framework: Bootstrap (v5) for grid and responsive utilities. Vanilla JS (no Node) + optional small components.
- Header: logo, role-aware nav, user menu
- Footer: contact, policies
- Lazy-load large lists, pagination, and search with server-side filters.

Homepage (Guest view)
- Sections: Banner (Admin-editable), Announcements, Featured Rooms, Featured Menu, CTA buttons (Book Now, View Menu).
- Guests may browse rooms & menu without login. Booking/ordering requires login.
- Admin can edit homepage blocks via Admin > Homepage editor (WYSIWYG simple blocks with image upload).

Role Dashboards
- Admin Dashboard
  - KPIs: Today revenue, occupancy rate, pending reservations, pending KOTs
  - Charts: Sales trends (7/30/90 days), occupancy heatmap
  - Manage: Rooms, Menu, Users, Permissions, Audit Logs, Feedback
- Front Desk Dashboard
  - Today arrivals, pending check-ins, current occupied rooms, quick-search reservation by name/phone
  - Quick actions: Check-in, assign room, generate invoice, accept payment (cash/card), attach order to reservation
- Kitchen Dashboard
  - Live queue of KOT tickets, filters by status, mark item-level status (preparing/served)
  - Visual timeout/highlight for overdue KOTs
- Guest Dashboard
  - My bookings, active orders, order history, profile, ability to order food for booked reservation

UI Patterns
- Forms: client-side validation with HTML5 + JS; server returns field-level errors as JSON.
- Modals: confirm actions (void not allowed for transactions) — only mark as refunded if necessary, keep audit log.
- Notifications: in-app bell + persistent list; email for receipts.

Sample workflow (Booking -> Check-in -> Order -> Payment)
1. Guest searches rooms and selects category and dates.
2. System shows available rooms (real-time availability check), Guest books -> reservation created (status: pending).
3. Front Desk accepts reservation, assigns room and marks status accepted.
4. On arrival, Front Desk checks in guest (creates checkin record, updates room status to occupied).
5. Guest places order (orders.create) — order linked to reservation; kitchen receives KOT via SSE.
6. Kitchen updates item statuses; when all items served, order status flows to served/completed.
7. Front Desk generates invoice (room + food), collects payment via `payments.pay` endpoint; invoice marked paid.

Accessibility & Responsiveness
- Use semantic HTML, aria attributes for dynamic lists (KOT queue), and ``prefers-reduced-motion`` CSS support.

Files to implement
- `public/index.php` (homepage)
- `public/rooms.php`, `public/menu.php` (public browsing)
- `public/dashboard_admin.php`, `public/frontdesk.php`, `public/kitchen.php`, `public/guest.php`
- `public/assets/app.js`, `public/assets/styles.css` (global JS/CSS)
