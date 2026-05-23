<?php
// Simple AuthController skeleton (PDO + sessions)

class AuthController {
    protected $pdo;
    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function register(array $data) {
        // server-side validation omitted for brevity
        $email = strtolower(trim($data['email'] ?? ''));
        $password = $data['password'] ?? '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            return ['ok' => false, 'error' => 'Invalid input'];
        }
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $this->pdo->prepare('INSERT INTO users (email, password_hash, display_name, phone) VALUES (?, ?, ?, ?)');
        $stmt->execute([$email, $hash, $data['display_name'] ?? null, $data['phone'] ?? null]);
        $userId = $this->pdo->lastInsertId();
        // assign Guest role
        $roleStmt = $this->pdo->prepare('INSERT INTO user_roles (user_id, role_id) SELECT ?, id FROM roles WHERE name = ?');
        $roleStmt->execute([$userId, 'Guest']);
        return ['ok' => true, 'user_id' => $userId];
    }

    public function login(array $data) {
        $email = strtolower(trim($data['email'] ?? ''));
        $password = $data['password'] ?? '';
        $stmt = $this->pdo->prepare('SELECT id, password_hash FROM users WHERE email = ? AND is_active = 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return ['ok' => false, 'error' => 'Invalid credentials'];
        }
        // create session token
        $token = bin2hex(random_bytes(32));
        $sStmt = $this->pdo->prepare('INSERT INTO user_sessions (user_id, session_token, ip_address, user_agent) VALUES (?, ?, ?, ?)');
        $sStmt->execute([$user['id'], $token, $_SERVER['REMOTE_ADDR'] ?? null, $_SERVER['HTTP_USER_AGENT'] ?? null]);
        // set session cookie
        setcookie('innsync_session', $token, 0, '/', '', isset($_SERVER['HTTPS']), true);
        return ['ok' => true, 'token' => $token, 'user_id' => $user['id']];
    }

    public function logout(string $token) {
        $stmt = $this->pdo->prepare('DELETE FROM user_sessions WHERE session_token = ?');
        $stmt->execute([$token]);
        setcookie('innsync_session', '', time() - 3600, '/');
        return ['ok' => true];
    }
}
