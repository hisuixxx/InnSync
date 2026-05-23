<?php
// Test guest creation without first_name (like Google OAuth flow)
header('Content-Type: application/json');

try {
    $pdo = new PDO('mysql:host=localhost;dbname=innsync_db', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create a test user
    $email = 'test-guest-' . time() . '@example.com';
    
    $insertUser = $pdo->prepare('INSERT INTO users (name, email, password, password_hash, role, account_status, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())');
    $insertUser->execute(['Test Guest', $email, '', null, 'guest', 'active']);
    $userId = $pdo->lastInsertId();
    
    // Now create guest record without first_name (just like Google OAuth does)
    $insertGuest = $pdo->prepare('INSERT INTO guests (user_id, contact_number, address, id_proof) VALUES (?, NULL, NULL, NULL)');
    $insertGuest->execute([$userId]);
    $guestId = $pdo->lastInsertId();
    
    // Verify
    $check = $pdo->prepare('SELECT g.guest_id, g.user_id, g.first_name, g.last_name, u.name, u.role_id, u.role FROM guests g JOIN users u ON g.user_id = u.user_id WHERE g.guest_id = ?');
    $check->execute([$guestId]);
    $guest = $check->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'message' => 'Google OAuth guest creation test PASSED!',
        'guest_data' => $guest
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'code' => $e->getCode()
    ], JSON_PRETTY_PRINT);
}
?>
