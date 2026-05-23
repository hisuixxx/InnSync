<?php
// Database setup script

try {
    // Connect to MySQL server (root level)
    $pdo = new PDO('mysql:host=localhost', 'root', '');
    
    // Drop and recreate database
    $pdo->exec('DROP DATABASE IF EXISTS innsync');
    $pdo->exec('CREATE DATABASE innsync CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
    
    echo "✓ Database created\n";
    
    // Connect to the new database
    $pdo = new PDO('mysql:host=localhost;dbname=innsync', 'root', '');
    
    // Read and execute the SQL file
    $sql = file_get_contents(__DIR__ . '/database/innsync_db.sql');
    
    // Split by semicolon and execute each statement
    $statements = array_filter(
        array_map('trim', explode(';', $sql)),
        fn($s) => strlen($s) > 0 && stripos($s, '/*!') !== 0
    );
    
    $count = 0;
    foreach ($statements as $statement) {
        if (strlen($statement) > 0) {
            $pdo->exec($statement);
            $count++;
        }
    }
    
    echo "✓ Executed {$count} SQL statements\n";
    
    // Verify data
    $roomCount = $pdo->query('SELECT COUNT(*) FROM rooms')->fetchColumn();
    $menuCount = $pdo->query('SELECT COUNT(*) FROM menu_items')->fetchColumn();
    $categoryCount = $pdo->query('SELECT COUNT(*) FROM menu_categories')->fetchColumn();
    
    echo "✓ Rooms: {$roomCount}\n";
    echo "✓ Menu items: {$menuCount}\n";
    echo "✓ Menu categories: {$categoryCount}\n";
    
    // Show room categories
    $roomCats = $pdo->query('SELECT * FROM room_categories')->fetchAll(PDO::FETCH_ASSOC);
    echo "\nRoom Categories:\n";
    foreach ($roomCats as $cat) {
        echo "  - [{$cat['category_id']}] {$cat['name']}\n";
    }
    
    echo "\n✓ Database setup complete!\n";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
