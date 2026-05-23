<?php
header('Content-Type: application/json');

try {
    $pdo = new PDO('mysql:host=localhost;dbname=innsync_db', 'root', '');
    
    // Get all rooms by category
    $stmt = $pdo->query('
        SELECT 
            r.room_id, 
            r.room_number, 
            r.category_id,
            rc.name as category_name
        FROM rooms r
        LEFT JOIN room_categories rc ON r.category_id = rc.category_id
        ORDER BY rc.category_id, r.room_id
    ');
    $allRooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Group by category
    $grouped = [];
    foreach ($allRooms as $room) {
        $catId = $room['category_id'] ?? 'null';
        if (!isset($grouped[$catId])) {
            $grouped[$catId] = [];
        }
        $grouped[$catId][] = $room;
    }
    
    echo json_encode([
        'success' => true,
        'total_rooms' => count($allRooms),
        'rooms_by_category' => $grouped
    ], JSON_PRETTY_PRINT | JSON_NUMERIC_CHECK);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
