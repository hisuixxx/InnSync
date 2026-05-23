<?php
try {
    $conn = new PDO("mysql:host=localhost;dbname=innsync_db", "root", "");
    $stmt = $conn->query("SELECT user_id, email, name, password, password_hash FROM users WHERE role = 'front_desk'");
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    echo json_encode($user, JSON_PRETTY_PRINT);
} catch (Exception $e) {
    echo json_encode(["error" => $e->getMessage()]);
}
?>
