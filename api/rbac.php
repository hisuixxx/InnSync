<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function user_has_role(int $userId, string $roleKey): bool
{
    $stmt = db()->prepare('SELECT r.role_id FROM roles r JOIN user_roles ur ON ur.role_id = r.role_id WHERE ur.user_id = :user_id AND r.role_key = :role_key LIMIT 1');
    $stmt->execute([':user_id' => $userId, ':role_key' => $roleKey]);
    return (bool)$stmt->fetchColumn();
}

function require_role(string $roleKey)
{
    $user = require_auth();
    if ($user === null) {
        fail('auth', 'require_role', 'failed', 'Authentication required.', [], 401);
    }

    $has = false;
    try {
        $has = user_has_role((int)$user['user_id'], $roleKey);
    } catch (Throwable $e) {
        app_log_error('RBAC_CHECK_FAILED', $e->getMessage(), ['userId' => $user['user_id'] ?? null, 'role' => $roleKey]);
    }

    if (!$has) {
        fail('auth', 'require_role', 'failed', 'Insufficient privileges.', [], 403);
    }

    return $user;
}

function assign_role_to_user(int $userId, string $roleKey): bool
{
    $stmt = db()->prepare('SELECT role_id FROM roles WHERE role_key = :role_key LIMIT 1');
    $stmt->execute([':role_key' => $roleKey]);
    $roleId = $stmt->fetchColumn();
    if (!$roleId) return false;

    $ins = db()->prepare('INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (:user_id, :role_id)');
    return $ins->execute([':user_id' => $userId, ':role_id' => $roleId]);
}

?>