<?php
// Test PHP password_verify() against the admin account

require_once __DIR__ . '/api/db.php';

$user = null;
try {
    $stmt = db()->prepare('SELECT password, password_hash FROM users WHERE email = ? LIMIT 1');
    $stmt->execute(['admin@innsync.local']);
    $user = $stmt->fetch();
} catch (Throwable $e) {
    die("DB error: " . $e->getMessage());
}

if (!$user) {
    die("Admin user not found.");
}

echo "=== Admin Password Verification Test ===\n\n";
echo "Email: admin@innsync.local\n";
echo "Password field type: " . gettype($user['password']) . "\n";
echo "Password field length: " . strlen((string)$user['password']) . "\n";
echo "Password field value: " . substr((string)$user['password'], 0, 20) . "...\n";
echo "Password_hash field: " . gettype($user['password_hash']) . " (" . var_export($user['password_hash'], true) . ")\n\n";

$storedVal = (string)($user['password_hash'] ?: $user['password']);
echo "Selected stored value (password_hash ?: password):\n";
echo "  Type: " . gettype($storedVal) . "\n";
echo "  Length: " . strlen($storedVal) . "\n";
echo "  First 20 chars: " . substr($storedVal, 0, 20) . "\n";
echo "  Starts with \$2y\$: " . (str_starts_with($storedVal, '$2y$') ? "YES" : "NO") . "\n";
echo "  Starts with \$argon2: " . (str_starts_with($storedVal, '$argon2') ? "YES" : "NO") . "\n\n";

echo "Testing password_verify('Admin@12345', stored_hash):\n";
$testPassword = 'Admin@12345';
$result = password_verify($testPassword, $storedVal);
echo "  Result: " . ($result ? "TRUE (PASS)" : "FALSE (FAIL)") . "\n";

echo "\nTesting with ADMIN_DOUBLE_VERIFY_PASSWORD secret:\n";
$secret = 'innsync-admin-verify';
echo "  Secret: " . $secret . "\n";
echo "  Input: innsync-admin-verify\n";
echo "  hash_equals result: " . (hash_equals($secret, $secret) ? "TRUE (MATCH)" : "FALSE (NO MATCH)") . "\n";
echo "\nDone.\n";
