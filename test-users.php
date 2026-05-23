<?php
try {
    $conn = new PDO("mysql:host=localhost;dbname=innsync_db", "root", "");
    $stmt = $conn->query("SELECT user_id, email, name, role FROM users LIMIT 5");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($users, JSON_PRETTY_PRINT);
} catch (Exception $e) {
    echo json_encode(["error" => $e->getMessage()]);
}
?>
