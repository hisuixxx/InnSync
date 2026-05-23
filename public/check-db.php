<?php
// Direct database check endpoint (bypass-auth for debugging)

header('Content-Type: application/json');

try {
    $pdo = new PDO('mysql:host=localhost;dbname=innsync', 'root', '');
    
    // Get counts
    $rooms = $pdo->query('SELECT COUNT(*) FROM rooms')->fetchColumn();
    $categories = $pdo->query('SELECT COUNT(*) FROM room_categories')->fetchColumn();
    $menu = $pdo->query('SELECT COUNT(*) FROM menu_items')->fetchColumn();
    $menuCats = $pdo->query('SELECT COUNT(*) FROM menu_categories')->fetchColumn();
    
    // Get sample short time rooms
    $stmt = $pdo->query('SELECT r.*, rc.name as category_name FROM rooms r 
                         LEFT JOIN room_categories rc ON r.category_id = rc.category_id 
                         WHERE r.category_id = 7 LIMIT 5');
    $shortTimeRooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => [
            'rooms_total' => $rooms,
            'room_categories' => $categories,
            'menu_items' => $menu,
            'menu_categories' => $menuCats,
            'short_time_rooms_sample' => $shortTimeRooms
        ]
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_PRETTY_PRINT);
}
?>
