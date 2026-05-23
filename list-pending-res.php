<?php
// Test the API directly
require_once 'api/bootstrap.php';
require_once 'api/hms.php';

// Check pending reservations query
$query = "SELECT r.reservation_id, r.reservation_code, r.check_in, r.check_out, r.status, g.guest_id, g.first_name, g.last_name
           FROM reservations r
           JOIN guests g ON r.guest_id = g.guest_id
           WHERE r.status = 'pending'
           ORDER BY r.created_at DESC";

$stmt = db()->query($query);
$results = $stmt->fetchAll();

echo "Pending Reservations:\n";
echo json_encode($results, JSON_PRETTY_PRINT);
?>
