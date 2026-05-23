<?php
require_once 'api/db.php';

$stmt = db()->query('DESCRIBE reservations');
echo "Reservations table columns:\n";
echo str_repeat("=", 60) . "\n";
while($row = $stmt->fetch()) {
    echo $row['Field'] . "\t(" . $row['Type'] . ")" . (($row['Key'] === 'PRI') ? ' [PRIMARY]' : '') . "\n";
}
?>
