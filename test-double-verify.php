<?php
/**
 * DIRECT TEST: admin.double_verify endpoint
 * Run this to test the double verification directly
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/api/db.php';
require_once __DIR__ . '/api/bootstrap.php';

echo "<pre style='background:#111;color:#0f0;padding:20px;font-family:monospace;'>";
echo "=== Direct Double Verify Test ===\n\n";

// Simulate the auth.php double_verify logic with YOUR provided password
$provided = '12345678';  // User says this is their password

// Check 1: Verify secret
$verifySecret = trim(env_str('ADMIN_DOUBLE_VERIFY_PASSWORD', 'innsync-admin-verify'));
echo "VERIFY SECRET:\n";
echo "  Setting: '$verifySecret'\n";
echo "  Provided: '$provided'\n";
echo "  Equal: " . (hash_equals($verifySecret, $provided) ? "YES!" : "NO") . "\n\n";

// Check 2: Account password
$userId = 1; // admin user
$stmt = db()->prepare('SELECT password, password_hash FROM users WHERE user_id = :user_id LIMIT 1');
$stmt->execute([':user_id' => $userId]);
$storedUser = $stmt->fetch();

echo "ACCOUNT PASSWORD:\n";
if ($storedUser) {
    $stored = (string)($storedUser['password_hash'] ?: $storedUser['password']);
    $looksHashed = str_starts_with($stored, '$2y$') || str_starts_with($stored, '$argon2');
    echo "  Stored: " . (empty($stored) ? "(empty)" : substr($stored, 0, 30) . "...") . "\n";
    echo "  Is hashed: " . ($looksHashed ? "YES" : "NO") . "\n";
    
    if ($looksHashed) {
        $match = password_verify($provided, $stored);
    } else {
        $match = hash_equals($stored, $provided);
    }
    echo "  Matches '12345678': " . ($match ? "YES!" : "NO") . "\n";
} else {
    echo "  User not found!\n";
}

echo "\n=== RESULT ===\n";
$secretMatches = ($verifySecret !== '' && hash_equals($verifySecret, $provided));
if ($secretMatches) {
    echo "SUCCESS: Password matches the secret!\n";
} else {
    echo "FAIL: Password does NOT match secret.\n";
    echo "\nTry using the secret: '$verifySecret'\n";
}

echo "</pre>";
