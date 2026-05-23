<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/response.php';

// Install a global exception handler early so errors during DB connect
// or other bootstrap steps produce structured JSON responses instead of
// an uncaught PHP 500 page. Response helpers must be available first.
set_exception_handler(function (Throwable $e): void {
    app_log_error('UNHANDLED_EXCEPTION', $e->getMessage(), [
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'requestId' => request_id(),
    ]);
    fail('system', 'exception', 'failed', 'An unexpected error occurred.', [], 500);
});

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/utils.php';

if (is_file(__DIR__ . '/services/EventQueueService.php')) {
    require_once __DIR__ . '/services/EventQueueService.php';
}
if (is_file(__DIR__ . '/services/StreamService.php')) {
    require_once __DIR__ . '/services/StreamService.php';
}
if (is_file(__DIR__ . '/services/GuestNotificationService.php')) {
    require_once __DIR__ . '/services/GuestNotificationService.php';
}

date_default_timezone_set(APP_TIMEZONE);

header('X-Request-Id: ' . request_id());
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Note: exception handler already installed above to capture early errors.

// Backwards-compatible helper for controllers and scripts to obtain PDO
if (!function_exists('get_pdo')) {
    function get_pdo(): PDO
    {
        return db();
    }
}
