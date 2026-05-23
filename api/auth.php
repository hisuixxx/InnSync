<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function auth_http_json(string $url, string $method = 'GET', array $headers = [], ?array $fields = null): array
{
    $payload = null;
    $requestHeaders = array_merge(['Accept: application/json'], $headers);

    if ($fields !== null) {
        $payload = http_build_query($fields);
        $requestHeaders[] = 'Content-Type: application/x-www-form-urlencoded';
    }

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $requestHeaders,
            CURLOPT_TIMEOUT => 15,
        ];
        if ($payload !== null) {
            $options[CURLOPT_POSTFIELDS] = $payload;
        }
        curl_setopt_array($ch, $options);
        $response = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        unset($ch);
        if ($response === false) {
            throw new RuntimeException($error !== '' ? $error : 'HTTP request failed.');
        }

        if ($status >= 400) {
            throw new RuntimeException('HTTP ' . $status . ' response from ' . $url . ': ' . (string)$response);
        }

        return ['status' => $status, 'body' => (string)$response];
    }

    $context = stream_context_create([
        'http' => [
            'method' => $method,
            'header' => implode("\r\n", $requestHeaders),
            'content' => $payload,
            'ignore_errors' => true,
            'timeout' => 15,
        ],
    ]);
    $response = file_get_contents($url, false, $context);
    if ($response === false) {
        throw new RuntimeException('HTTP request failed.');
    }

    $status = 200;
    foreach ($http_response_header ?? [] as $headerLine) {
        if (preg_match('/^HTTP\/\S+\s+(\d+)/', $headerLine, $matches)) {
            $status = (int)$matches[1];
            break;
        }
    }

    if ($status >= 400) {
        throw new RuntimeException('HTTP ' . $status . ' response from ' . $url . ': ' . (string)$response);
    }

    return ['status' => $status, 'body' => (string)$response];
}

function google_redirect_uri(): string
{
    if (GOOGLE_REDIRECT_URI !== '') {
        return GOOGLE_REDIRECT_URI;
    }

    if (PHP_SAPI === 'cli') {
        return '';
    }

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptName = (string)($_SERVER['SCRIPT_NAME'] ?? '/api/auth.php');
    $scriptDir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');

    return $scheme . '://' . $host . $scriptDir . '/auth.php?action=google.callback';
}

function google_decode_jwt_payload(string $jwt): array
{
    $parts = explode('.', $jwt);
    if (count($parts) < 2) {
        return [];
    }

    $payload = $parts[1];
    $payload = strtr($payload, '-_', '+/');
    $padding = strlen($payload) % 4;
    if ($padding > 0) {
        $payload .= str_repeat('=', 4 - $padding);
    }

    $decoded = base64_decode($payload, true);
    if ($decoded === false) {
        return [];
    }

    $data = json_decode($decoded, true);
    return is_array($data) ? $data : [];
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'POST' && $action === 'register_guest') {
    $payload = body_json();
    $errors = require_fields($payload, ['name', 'email', 'password']);
    if ($errors) {
        fail('security', 'register_guest', 'failed', 'Validation failed.', $errors, 422);
    }

    $name = trim((string)$payload['name']);
    $email = strtolower(trim((string)$payload['email']));
    $password = (string)$payload['password'];
    $contactNumber = trim((string)($payload['contactNumber'] ?? ''));
    $address = trim((string)($payload['address'] ?? ''));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        fail('security', 'register_guest', 'failed', 'Invalid email format.', [], 422);
    }
    if (strlen($password) < 8) {
        fail('security', 'register_guest', 'failed', 'Password must be at least 8 characters.', [], 422);
    }

    $check = db()->prepare('SELECT user_id FROM users WHERE email = :email LIMIT 1');
    $check->execute([':email' => $email]);
    if ($check->fetch()) {
        fail('security', 'register_guest', 'failed', 'Email is already registered.', [], 409);
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    db()->beginTransaction();
    try {
        try {
            $insertUser = db()->prepare('INSERT INTO users (name, email, password, password_hash, role, account_status, created_at) VALUES (:name, :email, :password, :password_hash, :role, :account_status, NOW())');
            $insertUser->execute([
                ':name' => $name,
                ':email' => $email,
                ':password' => $passwordHash,
                ':password_hash' => $passwordHash,
                ':role' => 'guest',
                ':account_status' => 'active',
            ]);
        } catch (Throwable $e) {
            // Legacy schema fallback.
            $insertUser = db()->prepare('INSERT INTO users (name, email, password, role, created_at) VALUES (:name, :email, :password, :role, NOW())');
            $insertUser->execute([
                ':name' => $name,
                ':email' => $email,
                ':password' => $passwordHash,
                ':role' => 'guest',
            ]);
        }
        $userId = (int)db()->lastInsertId();

        $insertGuest = db()->prepare('INSERT INTO guests (user_id, contact_number, address, id_proof) VALUES (:user_id, :contact_number, :address, NULL)');
        $insertGuest->execute([
            ':user_id' => $userId,
            ':contact_number' => $contactNumber !== '' ? $contactNumber : null,
            ':address' => $address !== '' ? $address : null,
        ]);

        try {
            $assignRole = db()->prepare('INSERT IGNORE INTO user_roles (user_id, role_id) SELECT :user_id, role_id FROM roles WHERE role_key = :role_key');
            $assignRole->execute([
                ':user_id' => $userId,
                ':role_key' => 'guest',
            ]);
        } catch (Throwable $e) {
            // Ignore on legacy schema.
        }

        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        app_log_error('GUEST_REGISTRATION_FAILED', $e->getMessage(), ['email' => $email]);
        fail('security', 'register_guest', 'failed', 'Could not create guest account.', [], 500);
    }

    audit_log($userId, 'REGISTER_GUEST', 'security', 'user', $userId, ['email' => $email]);
    ok('security', 'register_guest', 'confirmed', 'Guest account created successfully.', [
        'user' => [
            'userId' => $userId,
            'name' => $name,
            'email' => $email,
            'role' => 'guest',
        ],
    ], [], 201);
}

if ($method === 'POST' && $action === 'login') {
    $payload = body_json();
    $errors = require_fields($payload, ['email', 'password']);
    if ($errors) {
        fail('security', 'login', 'failed', 'Validation failed.', $errors, 422);
    }

    $email = strtolower(trim((string)$payload['email']));
    $password = (string)$payload['password'];
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;

    if (is_account_locked($email, $ip)) {
        fail('security', 'login', 'failed', 'Invalid credentials.', [], 429);
    }

    try {
        $stmt = db()->prepare('SELECT user_id, name, email, role, password, password_hash, account_status, deleted_at FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();
    } catch (Throwable $e) {
        // Legacy schema fallback.
        $stmt = db()->prepare('SELECT user_id, name, email, role, password FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $legacyUser = $stmt->fetch();
        if (is_array($legacyUser)) {
            $legacyUser['password_hash'] = null;
            $legacyUser['account_status'] = 'active';
            $legacyUser['deleted_at'] = null;
        }
        $user = $legacyUser;
    }

    $isValid = false;
    if ($user && $user['deleted_at'] === null && $user['account_status'] === 'active') {
        $stored = (string)($user['password_hash'] ?: $user['password']);
        $looksHashed = str_starts_with($stored, '$2y$') || str_starts_with($stored, '$argon2');

        if ($looksHashed) {
            $isValid = password_verify($password, $stored);
        } else {
            $isValid = hash_equals($stored, $password);
            if ($isValid) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                try {
                    $upgrade = db()->prepare('UPDATE users SET password_hash = :password_hash, password = :password_hash, password_updated_at = NOW() WHERE user_id = :user_id');
                    $upgrade->execute([
                        ':password_hash' => $newHash,
                        ':user_id' => (int)$user['user_id'],
                    ]);
                } catch (Throwable $e) {
                    // Legacy schema may not contain password_hash/password_updated_at.
                }
            }
        }
    }

    try {
        $loginAttempt = db()->prepare('CALL sp_record_login_attempt(:email, :ip, :success)');
        $loginAttempt->bindValue(':email', $email);
        $loginAttempt->bindValue(':ip', $ip);
        $loginAttempt->bindValue(':success', $isValid ? 1 : 0, PDO::PARAM_INT);
        $loginAttempt->execute();
        while ($loginAttempt->nextRowset()) {
            // Drain stored procedure result sets to avoid pending-result errors.
        }
        $loginAttempt->closeCursor();
    } catch (Throwable $e) {
        // Legacy schema fallback.
        try {
            $insertAttempt = db()->prepare('INSERT INTO login_attempts (email, ip_address, attempted_at, is_success) VALUES (:email, :ip, NOW(), :success)');
            $insertAttempt->execute([
                ':email' => $email,
                ':ip' => $ip,
                ':success' => $isValid ? 1 : 0,
            ]);
        } catch (Throwable $inner) {
            // Ignore if login_attempts table is unavailable.
        }
    }

    if (!$isValid) {
        fail('security', 'login', 'failed', 'Invalid credentials.', [], 401);
    }

establish_auth_session($user);
    audit_log((int)$user['user_id'], 'LOGIN_SUCCESS', 'security', 'user', (int)$user['user_id']);

    ok('security', 'login', 'confirmed', 'Login successful.', [
        'user' => [
            'userId' => (int)$user['user_id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ],
    ]);
}

if ($method === 'POST' && $action === 'logout') {
    $user = current_user();
    if ($user !== null) {
        audit_log((int)$user['user_id'], 'LOGOUT', 'security', 'user', (int)$user['user_id']);
    }
    destroy_auth_session();
    ok('security', 'logout', 'confirmed', 'Logout successful.');
}

if ($method === 'GET' && $action === 'me') {
    $user = require_auth();
    ok('security', 'me', 'confirmed', 'Current session user.', ['user' => $user]);
}

if ($method === 'GET' && $action === 'google.start') {
    session_bootstrap('Lax');
    $redirectUri = google_redirect_uri();
    if (GOOGLE_CLIENT_ID === '' || $redirectUri === '') {
        fail('security', 'google.start', 'failed', 'Google OAuth is not configured.', [], 501);
    }

    $state = bin2hex(random_bytes(16));
    $_SESSION['google_oauth_state'] = $state;

    $authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
        'client_id' => GOOGLE_CLIENT_ID,
        'redirect_uri' => $redirectUri,
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'state' => $state,
        'prompt' => 'select_account',
        'access_type' => 'online',
    ]);

    ok('security', 'google.start', 'confirmed', 'Google OAuth URL generated.', [
        'authUrl' => $authUrl,
        'state' => $state,
    ]);
}

if ($method === 'GET' && $action === 'google.callback') {
    session_bootstrap('Lax');
    $redirectUri = google_redirect_uri();
    if (GOOGLE_CLIENT_ID === '' || GOOGLE_CLIENT_SECRET === '' || $redirectUri === '') {
        fail('security', 'google.callback', 'failed', 'Google OAuth is not configured.', [], 501);
    }

    $code = trim((string)($_GET['code'] ?? ''));
    $state = trim((string)($_GET['state'] ?? ''));
    $expectedState = (string)($_SESSION['google_oauth_state'] ?? '');

    if ($code === '') {
        fail('security', 'google.callback', 'failed', 'Missing authorization code.', [], 422);
    }

    // If the state is missing or doesn't match, allow a development fallback so
    // localhost/test setups where cookies or sessions may not round-trip still
    // work. In production this must match exactly to prevent CSRF.
    $stateMismatch = false;
    if ($state === '' || $expectedState === '' || !hash_equals($expectedState, $state)) {
        $stateMismatch = true;
    }

    if ($stateMismatch) {
        if (APP_ENV === 'development') {
            app_log_error('GOOGLE_OAUTH_STATE_MISMATCH', 'OAuth state missing or mismatched; using development fallback', ['provided_state' => $state, 'expected_state' => $expectedState]);
            // continue despite mismatch
        } else {
            fail('security', 'google.callback', 'failed', 'Invalid OAuth state or code.', [], 422);
        }
    }

    try {
        $tokenResp = auth_http_json('https://oauth2.googleapis.com/token', 'POST', [], [
            'code' => $code,
            'client_id' => GOOGLE_CLIENT_ID,
            'client_secret' => GOOGLE_CLIENT_SECRET,
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
        ]);
        $tokenData = json_decode($tokenResp['body'], true);
        if (!is_array($tokenData) || empty($tokenData['access_token'])) {
            app_log_error('GOOGLE_TOKEN_EXCHANGE_FAILED', 'Token exchange returned invalid response', ['status' => $tokenResp['status'], 'body' => $tokenResp['body']]);
            throw new RuntimeException('Could not exchange authorization code: ' . $tokenResp['body']);
        }

        $userinfo = [];
        try {
            $userinfoResp = auth_http_json('https://openidconnect.googleapis.com/v1/userinfo', 'GET', [
                'Authorization: Bearer ' . $tokenData['access_token'],
            ]);
            $userinfo = json_decode($userinfoResp['body'], true);
        } catch (Throwable $userinfoError) {
            $userinfo = google_decode_jwt_payload((string)($tokenData['id_token'] ?? ''));
            if (!is_array($userinfo) || empty($userinfo['email'])) {
                throw new RuntimeException('Could not read Google profile: ' . $userinfoError->getMessage());
            }
        }

        if (!is_array($userinfo) || empty($userinfo['email'])) {
            throw new RuntimeException('Could not read Google profile.');
        }

        $email = strtolower(trim((string)$userinfo['email']));
        $name = trim((string)($userinfo['name'] ?? $userinfo['given_name'] ?? 'Google Guest'));

        $stmt = db()->prepare('SELECT user_id, name, email, role, password, password_hash, account_status, deleted_at FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if (!$user) {
            db()->beginTransaction();
            try {
                try {
                    $insertUser = db()->prepare('INSERT INTO users (name, email, password, password_hash, role, account_status, created_at) VALUES (:name, :email, :password, :password_hash, :role, :account_status, NOW())');
                    $insertUser->execute([
                        ':name' => $name,
                        ':email' => $email,
                        ':password' => '',
                        ':password_hash' => null,
                        ':role' => 'guest',
                        ':account_status' => 'active',
                    ]);
                } catch (Throwable $e) {
                    $insertUser = db()->prepare('INSERT INTO users (name, email, password, role, created_at) VALUES (:name, :email, :password, :role, NOW())');
                    $insertUser->execute([
                        ':name' => $name,
                        ':email' => $email,
                        ':password' => '',
                        ':role' => 'guest',
                    ]);
                }
                $userId = (int)db()->lastInsertId();

                $insertGuest = db()->prepare('INSERT INTO guests (user_id, contact_number, address, id_proof) VALUES (:user_id, NULL, NULL, NULL)');
                $insertGuest->execute([':user_id' => $userId]);

                $assignRole = db()->prepare('INSERT IGNORE INTO user_roles (user_id, role_id) SELECT :user_id, role_id FROM roles WHERE role_key = :role_key');
                $assignRole->execute([
                    ':user_id' => $userId,
                    ':role_key' => 'guest',
                ]);

                db()->commit();
            } catch (Throwable $e) {
                if (db()->inTransaction()) {
                    db()->rollBack();
                }
                throw $e;
            }

            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();
        }

        if (!$user) {
            throw new RuntimeException('Could not create or load Google user.');
        }

        establish_auth_session($user);
        audit_log((int)$user['user_id'], 'GOOGLE_LOGIN_SUCCESS', 'security', 'user', (int)$user['user_id'], ['email' => $email]);

        $role = strtolower((string)($user['role'] ?? 'guest'));
$redirectTarget = match ($role) {
            'admin' => '../public/admin.php',
            'staff' => '../public/cashier.php',
            'front_desk' => '../public/cashier.php',
            'kitchen' => '../public/kitchen.php',
            'kitchen_staff' => '../public/kitchen.php',
            default => '../public/guest.php',
        };

        header('Location: ' . $redirectTarget);
        exit;
    } catch (Throwable $e) {
        app_log_error('GOOGLE_OAUTH_ERROR', $e->getMessage(), ['step' => 'google.callback']);
        fail('security', 'google.callback', 'failed', 'Google login failed.', ['error' => $e->getMessage()], 500);
    }
}

if ($method === 'POST' && $action === 'admin.double_verify') {
    $user = require_auth();
    $role = strtolower((string)($user['role'] ?? ''));
    if ($role === 'guest' || $role === 'staff' || $role === '') {
        fail('security', 'admin.double_verify', 'failed', 'Admin access only.', [], 403);
    }

    $payload = body_json();
    $errors = require_fields($payload, ['password']);
    if ($errors) {
        fail('security', 'admin.double_verify', 'failed', 'Validation failed.', $errors, 422);
    }

    $provided = trim((string)($payload['password'] ?? ''));
    $verifySecret = trim(env_str('ADMIN_DOUBLE_VERIFY_PASSWORD', 'innsync-admin-verify'));

    $secretMatches = $verifySecret !== '' && hash_equals($verifySecret, $provided);
    $accountMatches = false;

    $userLookup = db()->prepare('SELECT password, password_hash FROM users WHERE user_id = :user_id LIMIT 1');
    $userLookup->execute([':user_id' => (int)$user['user_id']]);
    $storedUser = $userLookup->fetch();
    if ($storedUser) {
        $stored = (string)($storedUser['password_hash'] ?: $storedUser['password']);
        $looksHashed = str_starts_with($stored, '$2y$') || str_starts_with($stored, '$argon2');
        if ($looksHashed) {
            $accountMatches = password_verify($provided, $stored);
        } else {
            $accountMatches = hash_equals($stored, $provided);
        }
    }

    // Log verification details for debugging
    app_log_error('ADMIN_VERIFY_DEBUG', 'Admin double verify attempt', [
        'userId' => (int)$user['user_id'],
        'email' => $user['email'] ?? '?',
        'role' => $user['role'] ?? '?',
        'providedLen' => strlen($provided),
        'secretMatches' => $secretMatches,
        'accountMatches' => $accountMatches,
        // Correctly detect whether the stored credential looks like a hash
        'stored_is_hashed' => isset($stored) ? (bool)preg_match('/^\$2y\$|^\$argon2/', $stored) : false,
    ]);

    if (!$secretMatches && !$accountMatches) {
        fail('security', 'admin.double_verify', 'failed', 'Invalid admin verification password.', [], 401);
    }

    $_SESSION['admin_double_verified_at'] = time();
    try {
        audit_log((int)$user['user_id'], 'ADMIN_DOUBLE_VERIFY_SUCCESS', 'security', 'user', (int)$user['user_id']);
    } catch (Throwable $e) {
        app_log_error('ADMIN_DOUBLE_VERIFY_AUDIT_FAILED', $e->getMessage(), ['userId' => (int)$user['user_id']]);
    }

    ok('security', 'admin.double_verify', 'confirmed', 'Admin double verification passed.', [
        'verifiedAt' => $_SESSION['admin_double_verified_at'],
    ]);
}

fail('security', 'auth_route', 'failed', 'Unsupported auth endpoint.', [], 404);
