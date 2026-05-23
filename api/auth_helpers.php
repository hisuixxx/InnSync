<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function current_user(): ?array
{
    session_bootstrap('Lax');
    if (empty($_SESSION['user'])) return null;
    return $_SESSION['user'];
}

function establish_auth_session(array $user): void
{
    session_bootstrap('Lax');
    // Normalize user payload
    $payload = [
        'user_id' => (int)($user['user_id'] ?? $user['id'] ?? 0),
        'name' => $user['name'] ?? $user['full_name'] ?? null,
        'email' => $user['email'] ?? null,
        'role' => $user['role'] ?? null,
    ];
    $_SESSION['user'] = $payload;
}

function destroy_auth_session(): void
{
    session_bootstrap('Lax');
    unset($_SESSION['user']);
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function require_auth(): array
{
    $user = current_user();
    if ($user === null) {
        fail('security', 'require_auth', 'failed', 'Authentication required.', [], 401);
    }
    return $user;
}

?>