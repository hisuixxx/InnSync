<?php
require_once 'api/bootstrap.php';

// Create test guest if doesn't exist
$email = 'testguest' . time() . '@example.com';
$result = db()->query("
    INSERT INTO users (username, email, password, full_name, role) 
    VALUES (?, ?, ?, ?, ?)
", [
    'testuser' . time(),
    $email,
    password_hash('TestPass123!', PASSWORD_BCRYPT),
    'Test Guest',
    'guest'
]);

if (!$result->success) {
    die("Error creating user: " . $result->error);
}

$userId = db()->lastInsertId();

// Create guest profile
$guestResult = db()->query("
    INSERT INTO guests (user_id, phone, id_number, nationality, address) 
    VALUES (?, ?, ?, ?, ?)
", [
    $userId,
    '09123456789',
    'ID-12345678',
    'Philippine',
    '123 Test Street'
]);

if (!$guestResult->success) {
    die("Error creating guest: " . $guestResult->error);
}

// Create test reservation
$checkIn = date('Y-m-d', strtotime('+1 day'));
$checkOut = date('Y-m-d', strtotime('+3 days'));

$resResult = db()->query("
    INSERT INTO reservations (guest_id, room_id, check_in_date, check_out_date, status, number_of_guests, special_requests, created_at) 
    VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
", [
    $userId,
    1,
    $checkIn,
    $checkOut,
    'pending',
    2,
    'Test reservation for approval testing'
]);

if (!$resResult->success) {
    die("Error creating reservation: " . $resResult->error);
}

$reservationId = db()->lastInsertId();

echo "✓ Test reservation created successfully!\n";
echo "Reservation ID: " . $reservationId . "\n";
echo "Guest Email: " . $email . "\n";
echo "Check-in: " . $checkIn . "\n";
echo "Check-out: " . $checkOut . "\n";
?>
