<?php
try {
    $conn = new PDO("mysql:host=localhost;dbname=innsync_db", "root", "");
    // Get the ENUM values for the status column
    $stmt = $conn->query("SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME='reservations' AND COLUMN_NAME='status'");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Status column definition:\n";
    echo $row['COLUMN_TYPE'] . "\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
