<?php
try {
    $conn = new PDO("mysql:host=localhost;dbname=innsync_db", "root", "");
    // Test the UPDATE statement directly
    $updateStmt = $conn->prepare("UPDATE reservations SET status = :status WHERE reservation_id = 2");
    $updateStmt->execute([":status" => "confirmed"]);
    $rows = $updateStmt->rowCount();
    echo "Rows updated: $rows\n";
    // Verify the update
    $verifyStmt = $conn->query("SELECT reservation_id, status FROM reservations WHERE reservation_id = 2");
    $res = $verifyStmt->fetch(PDO::FETCH_ASSOC);
    echo "Status now: " . $res['status'] . "\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    // Print detailed error info
    print_r($e->errorInfo);
}
?>
