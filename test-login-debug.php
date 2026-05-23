<?php
try {
    $conn = new PDO("mysql:host=localhost;dbname=innsync_db", "root", "");
    // Debug: Check password fields
    $stmt = $conn->query("SELECT user_id, email, name, password, password_hash FROM users WHERE email = 'frontdesk@innsync.local'");
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "User found: " . json_encode($user) . "\n\n";
    // Test password_verify
    $pwd = "FrontDesk@12345";
    $stored = $user['password_hash'] ?: $user['password'];
    echo "Stored value: " . $stored . "\n";
    echo "Stored is hashed: " . (str_starts_with($stored, '$2y$') ? 'yes' : 'no') . "\n";
    echo "Stored is argon2: " . (str_starts_with($stored, '$argon2') ? 'yes' : 'no') . "\n";
    if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$argon2')) {
        $result = password_verify($pwd, $stored);
        echo "password_verify result: " . ($result ? 'true' : 'false') . "\n";
    } else {
        $result = hash_equals($stored, $pwd);
        echo "hash_equals result: " . ($result ? 'true' : 'false') . "\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
