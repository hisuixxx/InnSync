<?php
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET['action'] = 'test';

require_once 'api/bootstrap.php';

echo "=== VERIFICATION OF MENU CHANGES ===\n\n";

// Check Milk Tea category and items
$stmt = db()->prepare('SELECT category_id FROM menu_categories WHERE name = ? LIMIT 1');
$stmt->execute(['Milk Tea']);
$milkTea = $stmt->fetch();
if ($milkTea) {
    echo "✓ Milk Tea category exists (ID: " . $milkTea['category_id'] . ")\n";
    
    $itemStmt = db()->prepare('SELECT COUNT(*) as count FROM menu_items WHERE category_id = ?');
    $itemStmt->execute([$milkTea['category_id']]);
    $itemCount = $itemStmt->fetch();
    echo "  → Contains " . $itemCount['count'] . " menu items\n";
} else {
    echo "✗ Milk Tea category NOT found\n";
}

// Check Coolers category and items
$coolersStmt = db()->prepare('SELECT category_id FROM menu_categories WHERE name = ? LIMIT 1');
$coolersStmt->execute(['Coolers']);
$coolers = $coolersStmt->fetch();
if ($coolers) {
    echo "\n✓ Coolers category exists (ID: " . $coolers['category_id'] . ")\n";
    
    $coolItemStmt = db()->prepare('SELECT COUNT(*) as count FROM menu_items WHERE category_id = ?');
    $coolItemStmt->execute([$coolers['category_id']]);
    $coolItemCount = $coolItemStmt->fetch();
    echo "  → Contains " . $coolItemCount['count'] . " menu items\n";
} else {
    echo "\n✗ Coolers category NOT found\n";
}

// Check Soft Drinks category
$softStmt = db()->prepare('SELECT category_id FROM menu_categories WHERE name = ? LIMIT 1');
$softStmt->execute(['Soft Drinks & Juices']);
$softDrinks = $softStmt->fetch();
if ($softDrinks) {
    echo "\n✗ Soft Drinks category STILL EXISTS (ID: " . $softDrinks['category_id'] . ") - should be deleted!\n";
} else {
    echo "\n✓ Soft Drinks category successfully DELETED\n";
}

echo "\n=== END VERIFICATION ===\n";
