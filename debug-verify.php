<?php
/**
 * Debug script to test why double verification is failing
 * Run after login as admin in browser via: http://localhost/InnSync/debug-verify.php
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/api/db.php';

// Get the currently logged in admin users from session
session_start();
$userId = $_SESSION['user_id'] ?? null;

echo "<pre style='background:#1a1a1a;color:#00ff00;padding:20px;font-family:monospace;'>";
echo "=== Admin Double Verify Debug ===\n\n";

if (!$userId) {
    echo "ERROR: No user logged in. Please login as admin first.\n";
    echo "Then visit this debug page.\n";
    exit;
}

echo "Current user_id from session: $userId\n\n";

// Fetch stored password from database
$stmt = db()->prepare('SELECT user_id, email, role, password, password_hash FROM users WHERE user_id = :user_id LIMIT 1');
$stmt->execute([':user_id' => (int)$userId]);
$user = $stmt->fetch();

if (!$user) {
    echo "ERROR: User not found in database!\n";
    exit;
}

echo "=== Stored Password Data ===\n";
echo "email: " . $user['email'] . "\n";
echo "role: " . $user['role'] . "\n";
echo "password field: " . (empty($user['password']) ? "(empty)" : substr($user['password'], 0, 30) . "...") . "\n";
echo "password_hash field: " . (empty($user['password_hash']) ? "(empty)" : $user['password_hash']) . "\n\n";

// Determine which stored value is used
$stored = (string)($user['password_hash'] ?: $user['password']);
echo "Using stored value: " . (empty($stored) ? "(EMPTY!)" : substr($stored, 0, 40) . "...") . "\n";
echo "Is hashed (\$2y\$ or \$argon2): " . (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$argon2') ? "YES" : "NO") . "\n\n";

// Test various passwords
echo "=== Testing password_verify() ===\n\n";
$testPasswords = ['12345678', 'Admin@123', 'admin123', 'password', 'innsync-admin-verify'];

foreach ($testPasswords as $pwd) {
    if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$argon2')) {
        $result = password_verify($pwd, $stored);
    } else {
        $result = hash_equals($stored, $pwd);
    }
    echo "Test '$pwd': " . ($result ? "MATCH!" : "no match") . "\n";
}

// Also test secret
echo "\n=== Testing Secret Match ===\n";
$verifySecret = 'innsync-admin-verify';
foreach ($testPasswords as $pwd) {
    $result = ($verifySecret !== '' && hash_equals($verifySecret, $pwd));
    echo "Secret '$verifySecret' vs input '$pwd': " . ($result ? "MATCH!" : "no match") . "\n";
}

echo "\n=== Recommendation ===\n";
echo "If none of the password tests show MATCH, then:\n";
echo "1. Your stored password hash may be corrupted or wrong\n";
echo "2. Use the secret 'innsync-admin-verify' instead\n";
echo "3. Or set ADMIN_DOUBLE_VERIFY_PASSWORD=12345678 in your .env file\n";
echo "</pre>";
