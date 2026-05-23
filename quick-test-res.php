<?php
// Direct database test reservation creation
require_once 'api/db.php';

$email = 'testguest' . time() . '@example.com';
$username = 'testuser' . time();
$passwordHash = password_hash('TestPass123!', PASSWORD_BCRYPT);
$fullName = 'Test Guest ' . date('H:i:s');

// Create user with prepare/execute pattern
try {
    $insertUser = db()->prepare("
        INSERT INTO users (name, email, password, password_hash, role, account_status, created_at) 
        VALUES (:name, :email, :password, :password_hash, :role, :account_status, NOW())
    ");
    $insertUser->execute([
        ':name' => $fullName,
        ':email' => $email,
        ':password' => $passwordHash,
        ':password_hash' => $passwordHash,
        ':role' => 'guest',
        ':account_status' => 'active',
    ]);
} catch (Throwable $e) {
    // Fallback for legacy schema
    $insertUser = db()->prepare("
        INSERT INTO users (name, email, password, role, created_at) 
        VALUES (:name, :email, :password, :role, NOW())
    ");
    $insertUser->execute([
        ':name' => $fullName,
        ':email' => $email,
        ':password' => $passwordHash,
        ':role' => 'guest',
    ]);
}

$userId = (int)db()->lastInsertId();
echo "Created user ID: $userId\n";

// Create guest profile
$insertGuest = db()->prepare("
    INSERT INTO guests (user_id, contact_number, address, id_proof) 
    VALUES (:user_id, :contact_number, :address, NULL)
");
$insertGuest->execute([
    ':user_id' => $userId,
    ':contact_number' => '09123456789',
    ':address' => '123 Test Street',
]);

// Create test reservation
$checkIn = date('Y-m-d', strtotime('+1 day'));
$checkOut = date('Y-m-d', strtotime('+3 days'));

$insertRes = db()->prepare("
    INSERT INTO reservations (guest_id, room_id, check_in_date, check_out_date, status, created_at) 
    VALUES (:guest_id, :room_id, :check_in_date, :check_out_date, :status, NOW())
");
$insertRes->execute([
    ':guest_id' => $userId,
    ':room_id' => 1,
    ':check_in_date' => $checkIn,
    ':check_out_date' => $checkOut,
    ':status' => 'pending',
]);

$resId = (int)db()->lastInsertId();

echo "\n✓ Test reservation created successfully!\n";
echo "Reservation ID: " . $resId . "\n";
echo "Guest Email: " . $email . "\n";
echo "Check-in: " . $checkIn . "\n";
echo "Check-out: " . $checkOut . "\n";
?>
