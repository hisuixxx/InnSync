<?php
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET['action'] = 'test';

require_once 'api/bootstrap.php';

try {
    // Get Soft Drinks category ID
    $stmt = db()->prepare('SELECT category_id FROM menu_categories WHERE name = ? LIMIT 1');
    $stmt->execute(['Soft Drinks & Juices']);
    $cat = $stmt->fetch();
    
    if ($cat) {
        echo "Found Soft Drinks category ID: " . $cat['category_id'] . "\n";
        
        // Delete menu items in this category
        $delStmt = db()->prepare('DELETE FROM menu_items WHERE category_id = ?');
        $delStmt->execute([$cat['category_id']]);
        echo "Deleted " . $delStmt->rowCount() . " menu items from Soft Drinks category\n";
        
        // Delete the category itself
        $catDelStmt = db()->prepare('DELETE FROM menu_categories WHERE category_id = ?');
        $catDelStmt->execute([$cat['category_id']]);
        echo "Deleted Soft Drinks category\n";
        
        echo json_encode(['success' => true, 'message' => 'Soft Drinks category removed']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Soft Drinks category not found']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
