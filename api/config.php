<?php

declare(strict_types=1);

require_once __DIR__ . '/env.php';

load_env_file(dirname(__DIR__) . '/.env');

define('APP_NAME', env_str('APP_NAME', 'InnSync'));
define('APP_ENV', env_str('APP_ENV', 'development'));
define('APP_TIMEZONE', env_str('APP_TIMEZONE', 'Asia/Manila'));

$isProductionLike = APP_ENV !== 'development';

define('DB_HOST', env_str('DB_HOST', '127.0.0.1'));
define('DB_PORT', env_str('DB_PORT', '3306'));
define('DB_NAME', env_str('DB_NAME', 'innsync_db'));
define('DB_USER', env_str('DB_USER', 'root'));
define('DB_PASS', env_str('DB_PASS', ''));
define('DB_REQUIRE_TLS', env_bool('DB_REQUIRE_TLS', $isProductionLike));
define('DB_TLS_CA_PATH', env_str('DB_TLS_CA_PATH', ''));
define('DB_TLS_VERIFY_SERVER_CERT', env_bool('DB_TLS_VERIFY_SERVER_CERT', true));

define('SESSION_IDLE_TIMEOUT_SECONDS', env_int('SESSION_IDLE_TIMEOUT_SECONDS', 1800));
define('SESSION_MAX_LIFETIME_SECONDS', env_int('SESSION_MAX_LIFETIME_SECONDS', 28800));
define('SESSION_COOKIE_SAMESITE', env_str('SESSION_COOKIE_SAMESITE', 'Lax'));
define('SESSION_COOKIE_SECURE_ONLY', env_bool('SESSION_COOKIE_SECURE_ONLY', $isProductionLike));
define('BRUTE_FORCE_WINDOW_MINUTES', env_int('BRUTE_FORCE_WINDOW_MINUTES', 15));
define('BRUTE_FORCE_MAX_ATTEMPTS', env_int('BRUTE_FORCE_MAX_ATTEMPTS', 5));

define('CURRENCY_CODE', env_str('CURRENCY_CODE', 'PHP'));
define('VAT_RATE', env_float('VAT_RATE', 0.12));

define('GOOGLE_CLIENT_ID', env_str('GOOGLE_CLIENT_ID', ''));
define('GOOGLE_CLIENT_SECRET', env_str('GOOGLE_CLIENT_SECRET', ''));
define('GOOGLE_REDIRECT_URI', env_str('GOOGLE_REDIRECT_URI', ''));
