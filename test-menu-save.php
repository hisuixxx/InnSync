<?php
$_SERVER['REQUEST_METHOD'] = 'POST';
$_GET['action'] = 'menu.update';

// Simulate admin user session
$_SESSION['user_id'] = 1;
$_SESSION['email'] = 'admin@innsync.local';
$_SESSION['name'] = 'Admin User';
$_SESSION['role'] = 'admin';

// Set up global post data
$jsonPayload = json_encode([
    'menuId' => 2,
    'name' => 'Beef Tapa Test',
    'description' => 'Garlic rice with marinated beef and egg',
    'price' => 220.00,
    'categoryId' => null,
    'imageUrl' => 'https://example.com/image.jpg',
    'availability' => 'available'
]);

// Override the input stream with post data
$_POST = json_decode($jsonPayload, true);

require_once 'api/bootstrap.php';

echo "Testing menu.update API...\n\n";

// Manually simulate the API call
$user = ['user_id' => 1, 'email' => 'admin@innsync.local', 'role' => 'admin'];
$payload = $_POST;

echo "Payload: " . json_encode($payload, JSON_PRETTY_PRINT) . "\n\n";

try {
    $menuId = (int)($payload['menuId'] ?? null);
    $name = trim((string)($payload['name'] ?? ''));
    $description = trim((string)($payload['description'] ?? ''));
    $price = (float)($payload['price'] ?? 0);
    $categoryId = (int)($payload['categoryId'] ?? null);
    $imageUrl = trim((string)($payload['imageUrl'] ?? ''));
    $availability = trim((string)($payload['availability'] ?? 'available'));

    echo "Extracted values:\n";
    echo "  menuId: $menuId\n";
    echo "  name: $name\n";
    echo "  price: $price\n";
    echo "  categoryId: " . ($categoryId ?: 'null') . "\n\n";

    // Test the database update
    if ($categoryId === null || $categoryId === 0) {
        $currentStmt = db()->prepare('SELECT category_id FROM menu_items WHERE menu_id = :id LIMIT 1');
        $currentStmt->execute([':id' => $menuId]);
        $currentCategoryId = $currentStmt->fetchColumn();
        echo "Current category_id from DB: " . ($currentCategoryId ?: 'null') . "\n";
        if ($currentCategoryId !== false && $currentCategoryId !== null) {
            $categoryId = (int)$currentCategoryId;
            echo "Using existing category_id: $categoryId\n\n";
        }
    }

    $stmt = db()->prepare('UPDATE menu_items SET name = :name, description = :description, price = :price, category_id = :category_id, image_url = :image_url, availability = :availability WHERE menu_id = :id');
    $result = $stmt->execute([
        ':name' => $name,
        ':description' => $description,
        ':price' => $price,
        ':category_id' => $categoryId ?: null,
        ':image_url' => $imageUrl !== '' ? $imageUrl : null,
        ':availability' => $availability,
        ':id' => $menuId,
    ]);

    echo "✓ Update executed successfully\n";
    
    // Verify the update
    $verifyStmt = db()->prepare('SELECT * FROM menu_items WHERE menu_id = ? LIMIT 1');
    $verifyStmt->execute([$menuId]);
    $updated = $verifyStmt->fetch();
    echo "\nUpdated menu item:\n";
    echo json_encode($updated, JSON_PRETTY_PRINT) . "\n";

} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}
