Deployment & Security Notes — Emelda's InnSync

Overview
This document lists recommended production deployment steps, hardening, and runtime configuration.

Environment
- PHP 8.1+ (FPM recommended)
- MySQL 8+ (or compatible)
- Web server: Nginx reverse-proxy to PHP-FPM; Apache with PHP-FPM also acceptable.
- Use HTTPS (Let's Encrypt recommended).

PHP & server hardening
- Disable PHP functions that are not needed: `exec`, `shell_exec`, `system`, `passthru`.
- Set `display_errors = Off` in production; log errors to file with `error_log`.
- Use `session.cookie_httponly = 1`, `session.cookie_secure = 1` (HTTPS), and `session.cookie_samesite = Strict`.
- Run PHP-FPM under a dedicated user with minimal privileges.

Database
- Use a separate DB user with only necessary privileges (no GRANT OPTION for app user).
- Enable `slow_query_log` and monitor slow queries; add indexes as needed.
- Backups: daily logical backups (mysqldump) and point-in-time binary backups.

Secrets
- Store secrets (DB password, OAuth client secrets) in environment variables or a .env file outside the webroot. Do not commit secrets.

Scaling
- Use a dedicated DB server. Scale web tier horizontally behind a load balancer.
- Use Redis or Memcached for session storage if scaling to multiple web servers.
- Offload heavy background tasks (reporting, exports) to cron workers.

Realtime
- SSE works well behind proxies if `Cache-Control: no-cache` and proper buffering disabled. For scaling, consider WebSocket or a pub/sub (Redis) to fan-out events across processes.

CI/CD
- Run security linting and PHP unit tests in CI.
- Run DB migrations in a controlled deploy window; have backups and a rollback plan.

Logs & Monitoring
- Centralize logs (filebeat / ELK or similar).
- Monitor key metrics: response times, DB connections, disk space, CPU, slow queries, application errors.

Optional
- Consider containerization (Docker) for reproducible deployments.
- Use HTTPS, HSTS headers, and CSP to reduce XSS risk.
