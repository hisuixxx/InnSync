<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    // Ensure buffered queries when available to avoid "pending result sets" errors.
    // Prefer the Pdo\\Mysql class constant where available to avoid deprecated
    // global PDO constants being emitted as deprecation notices on newer PHP.
    $bufferedOption = null;
    if (class_exists('Pdo\\Mysql') && defined('Pdo\\Mysql::ATTR_USE_BUFFERED_QUERY')) {
        $bufferedOption = constant('Pdo\\Mysql::ATTR_USE_BUFFERED_QUERY');
    }
    if ($bufferedOption !== null) {
        $options[$bufferedOption] = true;
    }

    $sslCaOption = null;
    if (class_exists('Pdo\\Mysql') && defined('Pdo\\Mysql::ATTR_SSL_CA')) {
        $sslCaOption = constant('Pdo\\Mysql::ATTR_SSL_CA');
    } elseif (defined('PDO::MYSQL_ATTR_SSL_CA')) {
        $sslCaOption = PDO::MYSQL_ATTR_SSL_CA;
    }
    if ($sslCaOption !== null && DB_TLS_CA_PATH !== '') {
        $options[$sslCaOption] = DB_TLS_CA_PATH;
    }

    $sslVerifyOption = null;
    if (class_exists('Pdo\\Mysql') && defined('Pdo\\Mysql::ATTR_SSL_VERIFY_SERVER_CERT')) {
        $sslVerifyOption = constant('Pdo\\Mysql::ATTR_SSL_VERIFY_SERVER_CERT');
    } elseif (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
        $sslVerifyOption = PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT;
    }
    if ($sslVerifyOption !== null) {
        $options[$sslVerifyOption] = DB_TLS_VERIFY_SERVER_CERT;
    }

    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

    // Ensure connection uses a consistent utf8mb4 collation to avoid
    // "Illegal mix of collations" errors when literal strings are compared
    // against column values with a different server/table collation.
    // Prefer a broadly compatible collation here.
    try {
        $pdo->exec("SET NAMES 'utf8mb4' COLLATE 'utf8mb4_general_ci'");
    } catch (Throwable $e) {
        // Non-fatal: if the server doesn't accept the COLLATE clause,
        // fall back to a simpler SET NAMES statement.
        try {
            $pdo->exec("SET NAMES 'utf8mb4'");
        } catch (Throwable $e2) {
            // Swallow: further errors will surface as SQL exceptions elsewhere.
        }
    }

    if (DB_REQUIRE_TLS) {
        $sslStmt = $pdo->query("SHOW STATUS LIKE 'Ssl_cipher'");
        $sslRow = $sslStmt ? $sslStmt->fetch() : null;
        $cipher = is_array($sslRow) ? ($sslRow['Value'] ?? '') : '';
        if ($cipher === '' || $cipher === null) {
            throw new RuntimeException('Database TLS is required but secure transport is not active.');
        }
    }

    return $pdo;
}
