<?php
require_once 'api/db.php';

$stmt = db()->query("SELECT reservation_id, reservation_code, status FROM reservations ORDER BY reservation_id DESC LIMIT 5");
echo "Recent Reservations:\n";
echo str_repeat("=", 60) . "\n";
while($row = $stmt->fetch()) {
    echo "ID: " . $row['reservation_id'] . " | Code: " . $row['reservation_code'] . " | Status: " . $row['status'] . "\n";
}
?>
