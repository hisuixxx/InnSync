<?php
try {
    $conn = new PDO("mysql:host=localhost;dbname=innsync_db", "root", "");
    // Create a guest if needed
    $guestStmt = $conn->prepare("INSERT INTO guests (first_name, last_name, email, contact_number) VALUES (?, ?, ?, ?)");
    $guestStmt->execute(["John", "Doe", "john@example.com", "09123456789"]);
    $guestId = (int)$conn->lastInsertId();
    // Create a pending reservation
    $resStmt = $conn->prepare("
        INSERT INTO reservations (guest_id, status, check_in, check_out, total_amount, adult_count, child_count, reservation_code, special_requests)
        VALUES (?, 'pending', DATE_ADD(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 3 DAY), 7500, 2, 0, ?, 'Please prepare a quiet room')
    ");
    $resCode = "RES-" . date('YmdHis') . "-" . rand(1000, 9999);
    $resStmt->execute([$guestId, $resCode]);
    $reservationId = (int)$conn->lastInsertId();
    echo "? Created test reservation #" . $reservationId . " (" . $resCode . ") for guest #" . $guestId . "\n";
    echo "? Status: pending\n";
    echo "? Guest: John Doe\n";
} catch (Exception $e) {
    echo "? Error: " . $e->getMessage();
}
?>
