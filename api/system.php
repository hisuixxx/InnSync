<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$user = require_auth();
require_permission($user, 'admin.manage');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? 'readiness';

if ($method !== 'GET') {
    fail('system', 'system_route', 'failed', 'Only GET is allowed.', [], 405);
}

function system_table_exists(string $table): bool
{
    $sql = 'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = :schema AND table_name = :table';
    $stmt = db()->prepare($sql);
    $stmt->execute([
        ':schema' => DB_NAME,
        ':table' => $table,
    ]);

    return ((int)$stmt->fetchColumn()) > 0;
}

function system_column_exists(string $table, string $column): bool
{
    $sql = 'SELECT COUNT(*)
            FROM information_schema.columns
            WHERE table_schema = :schema
              AND table_name = :table
              AND column_name = :column';

    $stmt = db()->prepare($sql);
    $stmt->execute([
        ':schema' => DB_NAME,
        ':table' => $table,
        ':column' => $column,
    ]);

    return ((int)$stmt->fetchColumn()) > 0;
}

function system_role_key_generated(): bool
{
    $sql = 'SELECT EXTRA
            FROM information_schema.columns
            WHERE table_schema = :schema
              AND table_name = :table
              AND column_name = :column
            LIMIT 1';

    $stmt = db()->prepare($sql);
    $stmt->execute([
        ':schema' => DB_NAME,
        ':table' => 'roles',
        ':column' => 'role_key',
    ]);

    $extra = (string)($stmt->fetchColumn() ?: '');
    return stripos($extra, 'VIRTUAL GENERATED') !== false || stripos($extra, 'STORED GENERATED') !== false;
}

if ($action === 'readiness' || $action === 'readiness.check') {
    $checks = [];

    try {
        db()->query('SELECT 1');
        $checks[] = [
            'name' => 'db.connection',
            'ok' => true,
            'details' => 'Database connection is healthy.',
        ];
    } catch (Throwable $e) {
        $checks[] = [
            'name' => 'db.connection',
            'ok' => false,
            'details' => 'Database connection failed.',
            'error' => $e->getMessage(),
        ];
    }

    foreach (['audit_logs', 'permissions', 'role_permissions', 'roles', 'users'] as $table) {
        $checks[] = [
            'name' => 'table.' . $table,
            'ok' => system_table_exists($table),
            'details' => 'Required table exists.',
        ];
    }

    $requiredColumns = [
        ['audit_logs', 'module'],
        ['audit_logs', 'details_json'],
        ['audit_logs', 'entity_type'],
        ['audit_logs', 'entity_id'],
        ['roles', 'role_key'],
        ['users', 'role_id'],
    ];

    foreach ($requiredColumns as [$table, $column]) {
        $checks[] = [
            'name' => 'column.' . $table . '.' . $column,
            'ok' => system_column_exists($table, $column),
            'details' => 'Required column exists.',
        ];
    }

    $checks[] = [
        'name' => 'column.roles.role_key_generated',
        'ok' => system_role_key_generated(),
        'details' => 'roles.role_key is a generated column.',
    ];

    $requiredClasses = [
        '\\InnSync\\Services\\EventQueueService',
        '\\InnSync\\Services\\StreamService',
        '\\InnSync\\Services\\GuestNotificationService',
    ];

    foreach ($requiredClasses as $className) {
        $checks[] = [
            'name' => 'class.' . $className,
            'ok' => class_exists($className),
            'details' => 'Required realtime service class is loadable.',
        ];
    }

    $failed = array_values(array_filter($checks, static fn(array $check): bool => !$check['ok']));
    $passed = count($checks) - count($failed);

    if (!empty($failed)) {
        fail(
            'system',
            'readiness.check',
            'failed',
            'Readiness check failed. Review failing checks.',
            $failed,
            503
        );
    }

    ok('system', 'readiness.check', 'confirmed', 'Readiness check passed.', [
        'summary' => [
            'total' => count($checks),
            'passed' => $passed,
            'failed' => count($failed),
        ],
        'checks' => $checks,
    ]);
}

fail('system', 'system_route', 'failed', 'Unsupported system endpoint.', [], 404);
