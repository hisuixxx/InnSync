<?php
require_once 'api/db.php';

$email = 'testguest' . time() . '@example.com';
$passwordHash = password_hash('TestPass123!', PASSWORD_BCRYPT);
$fullName = 'Test Guest ' . date('H:i:s');

// Create user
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

$userId = (int)db()->lastInsertId();
echo "Created user ID: $userId\n";

// Create guest profile
$insertGuest = db()->prepare("
    INSERT INTO guests (user_id, contact_number, address) 
    VALUES (:user_id, :contact_number, :address)
");
$insertGuest->execute([
    ':user_id' => $userId,
    ':contact_number' => '09123456789',
    ':address' => '123 Test Street',
]);

$guestId = (int)db()->lastInsertId();
echo "Created guest ID: $guestId\n";

// Create test reservation
$checkIn = date('Y-m-d', strtotime('+1 day'));
$checkOut = date('Y-m-d', strtotime('+3 days'));
$resCode = sprintf('RES-%s-%s', gmdate('YmdHis'), substr(bin2hex(random_bytes(4)), 0, 8));

$insertRes = db()->prepare("
    INSERT INTO reservations (
        guest_id, 
        created_by, 
        status, 
        check_in, 
        check_out, 
        checkin_date, 
        checkout_date,
        reservation_code,
        total_amount,
        adult_count,
        child_count,
        source_channel,
        special_requests
    ) VALUES (
        :guest_id,
        :created_by,
        :status,
        :check_in,
        :check_out,
        :checkin_date,
        :checkout_date,
        :reservation_code,
        :total_amount,
        :adult_count,
        :child_count,
        :source_channel,
        :special_requests
    )
");

$insertRes->execute([
    ':guest_id' => $guestId,
    ':created_by' => 1, // System user
    ':status' => 'pending',
    ':check_in' => $checkIn,
    ':check_out' => $checkOut,
    ':checkin_date' => $checkIn,
    ':checkout_date' => $checkOut,
    ':reservation_code' => $resCode,
    ':total_amount' => 500.00,
    ':adult_count' => 2,
    ':child_count' => 0,
    ':source_channel' => 'test',
    ':special_requests' => 'Test reservation for approval testing',
]);

$resId = (int)db()->lastInsertId();
echo "Created reservation ID: $resId\n";

// Add reservation room
$insertResRoom = db()->prepare("
    INSERT INTO reservation_rooms (reservation_id, room_id, category_id, price, num_guests)
    VALUES (:reservation_id, :room_id, :category_id, :price, :num_guests)
");

$insertResRoom->execute([
    ':reservation_id' => $resId,
    ':room_id' => 1,
    ':category_id' => 1,
    ':price' => 500.00,
    ':num_guests' => 2,
]);

echo "\n✓ Test reservation created successfully!\n";
echo "Reservation ID: " . $resId . "\n";
echo "Code: " . $resCode . "\n";
echo "Guest ID: " . $guestId . "\n";
echo "Guest Email: " . $email . "\n";
echo "Check-in: " . $checkIn . "\n";
echo "Check-out: " . $checkOut . "\n";
?>
