Emelda’s InnSync — System Specification

Overview
- Title: Emelda’s InnSync: Web-Based Hotel & Restaurant Management for Emelda’s Garden Hotel and Restaurant
- Tech stack: PHP (server-side), MySQL, HTML/CSS/JS (Bootstrap allowed). Pure PHP backend (no Node).
- Architecture: MVC (controllers -> models -> views), REST-style endpoints via `api/*.php` with `action` parameter and JSON responses. Server-Sent Events (SSE) or long-polling for real-time updates.

Strict Roles (only 4)
- Admin: full control (homepage content, rooms, menu, reports, users, audit logs)
- Front Desk: reservations, check-ins/check-outs, payments, combined room+food billing
- Kitchen Staff: view KOTs, update order statuses
- Guest: browse homepage, login/register (Google + manual), book rooms, order food

Auth & Security
- Manual auth: email/password w/ bcrypt (password_hash with PASSWORD_BCRYPT). Secure session cookies (HttpOnly, Secure, SameSite=Strict). Session records in DB `user_sessions`.
- Google OAuth 2.0 integration for login. Match or create user by email; map to Guest role by default.
- RBAC: `roles`, `permissions`, `role_permissions`, `user_roles` tables. `require_permission()` helper to gate endpoints.
- Input validation: prepared statements (PDO), server-side validation mirrors client validation. Escape output in views to prevent XSS.
- CSRF: single-use tokens for form POSTs or double-submit cookie pattern for non-SPA forms.

Real-time
- Use SSE (`/api/stream.php?action=...`) for kitchen live orders, room availability, and inventory changes. Fallback to periodic fetch where SSE not available.

Analytics & Views
- Use optimized DB VIEWS for analytics: `v_daily_sales`, `v_occupancy_rate`, `v_best_selling_items`.

Files added/placed
- `docs/Emeldas_InnSync_SPEC.md` (this file)
- `database/emeldas_innsync_schema.sql` (schema + sample seeded roles)
- `docs/ERD.mmd` (Mermaid ERD)
- `docs/API_ENDPOINTS.md` (endpoints, params, responses)
- `docs/UI_WIREFRAMES.md` (role screens & sample flows)
- `docs/OPTIMIZED_QUERIES.md` (view definitions and indexed queries)

Next steps
- Implement migration scripts and PHP MVC scaffolding (controllers, models, auth helpers). Run unit/integration tests locally where PHP CLI is available.