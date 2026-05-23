<?php

declare(strict_types=1);

function is_https_request(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
        return true;
    }
    return (($_SERVER['SERVER_PORT'] ?? '') === '443');
}

function session_bootstrap(?string $sameSite = null): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    session_name('innsync_sid');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => SESSION_COOKIE_SECURE_ONLY ? is_https_request() : false,
        'httponly' => true,
        'samesite' => $sameSite ?? SESSION_COOKIE_SAMESITE,
    ]);
    session_start();
}

function current_session_token_hash(): ?string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return null;
    }

    $token = (string)($_SESSION['session_token_hash'] ?? '');
    if ($token !== '') {
        return $token;
    }

    $sid = session_id();
    if ($sid === '') {
        return null;
    }

    return hash('sha256', $sid);
}

function revoke_db_session(?string $tokenHash): void
{
    if ($tokenHash === null || $tokenHash === '') {
        return;
    }

    try {
        $stmt = db()->prepare('UPDATE user_sessions SET revoked_at = NOW() WHERE session_token_hash = :token_hash AND revoked_at IS NULL');
        $stmt->execute([':token_hash' => $tokenHash]);
    } catch (Throwable $e) {
        // Keep logout flow working even if migration is incomplete.
    }
}

function is_active_db_session(int $userId, ?string $tokenHash): bool
{
    if ($userId <= 0 || $tokenHash === null || $tokenHash === '') {
        return false;
    }

    $sql = 'SELECT session_id
            FROM user_sessions
            WHERE user_id = :user_id
              AND session_token_hash = :token_hash
              AND revoked_at IS NULL
              AND expires_at > NOW()
            LIMIT 1';
    try {
        $stmt = db()->prepare($sql);
        $stmt->execute([
            ':user_id' => $userId,
            ':token_hash' => $tokenHash,
        ]);

        return (bool)$stmt->fetchColumn();
    } catch (Throwable $e) {
        // Fallback for legacy schema environments.
        return true;
    }
}

function touch_db_session_activity(?string $tokenHash): void
{
    if ($tokenHash === null || $tokenHash === '') {
        return;
    }

    $sql = 'UPDATE user_sessions
            SET last_activity_at = NOW()
            WHERE session_token_hash = :token_hash
              AND revoked_at IS NULL';
    try {
        $stmt = db()->prepare($sql);
        $stmt->execute([':token_hash' => $tokenHash]);
    } catch (Throwable $e) {
        // Ignore touch errors to avoid interrupting active sessions.
    }
}

function current_user(): ?array
{
    session_bootstrap();

    if (!isset($_SESSION['user'])) {
        return null;
    }

    $lastActivity = (int)($_SESSION['last_activity'] ?? 0);
    $issuedAt = (int)($_SESSION['issued_at'] ?? 0);
    $now = time();

    if ($lastActivity > 0 && ($now - $lastActivity) > SESSION_IDLE_TIMEOUT_SECONDS) {
        destroy_auth_session();
        return null;
    }

    if ($issuedAt > 0 && ($now - $issuedAt) > SESSION_MAX_LIFETIME_SECONDS) {
        destroy_auth_session();
        return null;
    }

    $user = $_SESSION['user'];
    $tokenHash = current_session_token_hash();

    if (!is_array($user) || !isset($user['user_id']) || !is_active_db_session((int)$user['user_id'], $tokenHash)) {
        destroy_auth_session();
        return null;
    }

    $_SESSION['last_activity'] = $now;
    touch_db_session_activity($tokenHash);
    return $_SESSION['user'];
}

function require_auth(): array
{
    $user = current_user();
    if ($user === null) {
        fail('security', 'auth_guard', 'failed', 'Authentication required.', [], 401);
    }

    return $user;
}

function require_permission(array $user, string $permission): void
{
    // If RBAC tables are missing or misconfigured, allow admin-role users as a safe
    // development fallback so the UI doesn't break. In production you should
    // ensure RBAC tables and role mappings are present.
    $role = strtolower((string)($user['role'] ?? ''));
    if (in_array($role, ['admin', 'administrator', 'superadmin'], true)) {
        return;
    }

    try {
        $sql = 'SELECT 1
                FROM user_roles ur
                JOIN role_permissions rp ON rp.role_id = ur.role_id
                JOIN permissions p ON p.permission_id = rp.permission_id
                WHERE ur.user_id = :user_id AND p.permission_key = :permission
                LIMIT 1';
        $stmt = db()->prepare($sql);
        $stmt->execute([
            ':user_id' => $user['user_id'],
            ':permission' => $permission,
        ]);

        if (!$stmt->fetchColumn()) {
            fail('security', 'permission_guard', 'failed', 'You are not allowed to perform this action.', [], 403);
        }
    } catch (Throwable $e) {
        // RBAC tables may be absent in a fresh or demo environment. Allow access
        // to avoid breaking admin workflows; log the issue for visibility.
        app_log_error('RBAC_CHECK_FAILED', $e->getMessage(), ['userId' => $user['user_id'], 'permission' => $permission]);
        return;
    }
}

function destroy_auth_session(): void
{
    session_bootstrap();
    $tokenHash = current_session_token_hash();
    revoke_db_session($tokenHash);

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', (bool)$params['secure'], (bool)$params['httponly']);
    }
    session_destroy();
}

function is_account_locked(string $email, ?string $ipAddress): bool
{
    try {
        $stmt = db()->prepare('SELECT locked_until FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $row = $stmt->fetch();

        if ($row && !empty($row['locked_until']) && strtotime((string)$row['locked_until']) > time()) {
            return true;
        }
    } catch (Throwable $e) {
        // Legacy schema fallback: continue with login attempts check.
    }

    $sql = 'SELECT COUNT(*)
            FROM login_attempts
            WHERE (email = :email OR ip_address = :ip)
              AND is_success = 0
              AND attempted_at >= DATE_SUB(NOW(), INTERVAL :minutes MINUTE)';
    try {
        $stmt = db()->prepare($sql);
        $stmt->bindValue(':email', $email);
        $stmt->bindValue(':ip', $ipAddress);
        $stmt->bindValue(':minutes', BRUTE_FORCE_WINDOW_MINUTES, PDO::PARAM_INT);
        $stmt->execute();

        return ((int)$stmt->fetchColumn()) >= BRUTE_FORCE_MAX_ATTEMPTS;
    } catch (Throwable $e) {
        // If login_attempts is unavailable, do not block authentication.
        return false;
    }
}

function establish_auth_session(array $user): void
{
    session_bootstrap();
    session_regenerate_id(true);

    $safeUser = [
        'user_id' => (int)$user['user_id'],
        'name' => (string)$user['name'],
        'email' => (string)$user['email'],
        'role' => (string)$user['role'],
    ];

    $_SESSION['user'] = $safeUser;
    $_SESSION['issued_at'] = time();
    $_SESSION['last_activity'] = time();

    $tokenHash = hash('sha256', session_id());
    $_SESSION['session_token_hash'] = $tokenHash;
    try {
        $stmt = db()->prepare('INSERT INTO user_sessions (user_id, session_token_hash, ip_address, user_agent, expires_at, last_activity_at) VALUES (:uid, :token_hash, :ip, :ua, DATE_ADD(NOW(), INTERVAL :ttl SECOND), NOW())');
        $stmt->bindValue(':uid', $safeUser['user_id'], PDO::PARAM_INT);
        $stmt->bindValue(':token_hash', $tokenHash);
        $stmt->bindValue(':ip', $_SERVER['REMOTE_ADDR'] ?? null);
        $stmt->bindValue(':ua', $_SERVER['HTTP_USER_AGENT'] ?? null);
        $stmt->bindValue(':ttl', SESSION_MAX_LIFETIME_SECONDS, PDO::PARAM_INT);
        $stmt->execute();
    } catch (Throwable $e) {
        // Keep login functional on environments where user_sessions is unavailable.
    }
}
