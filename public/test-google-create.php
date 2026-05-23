<?php
// Test Google OAuth user creation
header('Content-Type: application/json');

try {
    $pdo = new PDO('mysql:host=localhost;dbname=innsync_db', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Clean up test user if exists
    $pdo->prepare('DELETE FROM users WHERE email = ?')->execute(['test-google-' . time() . '@test.com']);
    
    // Test creating a new user like Google OAuth does (without role_id)
    $email = 'test-google-' . time() . '@test.com';
    $name = 'Test Google User';
    
    $insertUser = $pdo->prepare('INSERT INTO users (name, email, password, password_hash, role, account_status, created_at) VALUES (:name, :email, :password, :password_hash, :role, :account_status, NOW())');
    $insertUser->execute([
        ':name' => $name,
        ':email' => $email,
        ':password' => '',
        ':password_hash' => null,
        ':role' => 'guest',
        ':account_status' => 'active',
    ]);
    
    $userId = $pdo->lastInsertId();
    
    // Verify the user was created
    $checkUser = $pdo->prepare('SELECT user_id, name, email, role_id, role, account_status FROM users WHERE user_id = ?');
    $checkUser->execute([$userId]);
    $user = $checkUser->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'message' => 'Google OAuth user creation test successful!',
        'user_created' => $user
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'code' => $e->getCode()
    ], JSON_PRETTY_PRINT);
}
?>
