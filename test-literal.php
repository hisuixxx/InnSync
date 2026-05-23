<?php
try {
    $conn = new PDO("mysql:host=localhost;dbname=innsync_db", "root", "");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);
    // Get current sql_mode
    $modeStmt = $conn->query("SELECT @@sql_mode");
    $mode = $modeStmt->fetch(PDO::FETCH_NUM)[0];
    echo "Current SQL_MODE: $mode\n\n";
    // Try with explicit literal value instead of parameter
    $testUpdate = $conn->prepare("UPDATE reservations SET status = 'confirmed' WHERE reservation_id = 2");
    $success = $testUpdate->execute();
    if ($success) {
        echo "? Update successful with literal value\n";
    } else {
        print_r($testUpdate->errorInfo());
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
