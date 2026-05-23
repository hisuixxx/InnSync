<?php
require_once __DIR__ . '/../api/db.php';

try {
    $pdo = db();
    
    // Step 1: Delete items in Soft Drinks (category 5)
    $pdo->exec("DELETE FROM menu_items WHERE category_id = 5");
    
    // Step 2: Delete Soft Drinks category
    $pdo->exec("DELETE FROM menu_categories WHERE category_id = 5");
    
    // Step 3: Add Milk Tea category
    $stmt = $pdo->prepare("INSERT INTO menu_categories (category_id, parent_id, name, description, is_active) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE name = VALUES(name)");
    $stmt->execute([19, 2, 'Milk Tea', 'Milk tea beverages', 1]);
    
    // Step 4: Add Coolers category
    $stmt->execute([20, 2, 'Coolers', 'Cold beverages and coolers', 1]);
    
    // Step 5: Add Milk Tea items
    $milkTeaItems = [
        [100, 19, 'Bobba Pearl Milk Tea — Chocolate', 'Chocolate milk tea with boba pearls', 79.00],
        [101, 19, 'Bobba Pearl Milk Tea — Hokkaido', 'Hokkaido milk tea with boba pearls', 79.00],
        [102, 19, 'Bobba Pearl Milk Tea — Okinawa', 'Okinawa milk tea with boba pearls', 79.00],
        [103, 19, 'Bobba Pearl Milk Tea — Taro', 'Taro milk tea with boba pearls', 79.00],
        [104, 19, 'Bobba Pearl Milk Tea — Wintermelon', 'Wintermelon milk tea with boba pearls', 79.00],
        [105, 19, 'Bobba Pearl Milk Tea — Matcha', 'Matcha milk tea with boba pearls', 79.00],
        [106, 19, 'Fruit Tea — Four Season', 'Four season fruit tea', 65.00],
        [107, 19, 'Fruit Tea — Green Apple', 'Green apple fruit tea', 65.00],
        [108, 19, 'Fruit Tea — Peach', 'Peach fruit tea', 65.00],
        [109, 19, 'Fruit Tea — Lychee', 'Lychee fruit tea', 65.00],
    ];
    
    $stmtItems = $pdo->prepare("INSERT INTO menu_items (menu_id, category_id, name, description, price, is_available, availability, prep_time_mins) VALUES (?, ?, ?, ?, ?, 1, 'available', 5) ON DUPLICATE KEY UPDATE name = VALUES(name)");
    
    foreach ($milkTeaItems as $item) {
        $stmtItems->execute($item);
    }
    
    // Step 6: Add Coolers items
    $coolersItems = [
        [110, 20, 'Halo-Halo', 'Mixed shaved ice with sweetened ingredients', 100.00],
        [111, 20, 'Mais con Yelo', 'Sweet corn with shaved ice', 85.00],
    ];
    
    foreach ($coolersItems as $item) {
        $stmtItems->execute($item);
    }
    
    // Verify
    $count = $pdo->query("SELECT COUNT(*) FROM menu_categories WHERE name IN ('Milk Tea', 'Coolers')")->fetchColumn();
    $itemCount = $pdo->query("SELECT COUNT(*) FROM menu_items WHERE category_id IN (19, 20)")->fetchColumn();
    
    echo json_encode([
        'success' => true,
        'message' => 'Categories and items updated',
        'categories_added' => $count,
        'items_added' => $itemCount
    ]);
} catch (Throwable $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
