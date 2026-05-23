<?php
try {
    $conn = new PDO("mysql:host=localhost;dbname=innsync_db", "root", "");
    // Get detailed column info
    $stmt = $conn->query("DESCRIBE reservations");
    $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cols as $col) {
        if ($col['Field'] == 'status') {
            echo "Status column details:\n";
            echo "Type: " . $col['Type'] . "\n";
            echo "Null: " . $col['Null'] . "\n";
            echo "Key: " . $col['Key'] . "\n";
            echo "Default: " . $col['Default'] . "\n";
            echo "Extra: " . $col['Extra'] . "\n";
        }
    }
    echo "\n\nCurrent reservation status values:\n";
    $statusStmt = $conn->query("SELECT DISTINCT status FROM reservations");
    while ($row = $statusStmt->fetch(PDO::FETCH_NUM)) {
        echo "- '" . $row[0] . "'\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
