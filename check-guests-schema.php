<?php
require_once 'api/db.php';

// Check guests table
$stmt = db()->query('DESCRIBE guests');
echo "Guests table columns:\n";
echo str_repeat("=", 60) . "\n";
while($row = $stmt->fetch()) {
    echo $row['Field'] . "\t(" . $row['Type'] . ")" . (($row['Key'] === 'PRI') ? ' [PRIMARY]' : '') . "\n";
}

echo "\n\nReservation_rooms table:\n";
echo str_repeat("=", 60) . "\n";
$stmt2 = db()->query('DESCRIBE reservation_rooms');
while($row = $stmt2->fetch()) {
    echo $row['Field'] . "\t(" . $row['Type'] . ")" . (($row['Key'] === 'PRI') ? ' [PRIMARY]' : '') . "\n";
}
?>
