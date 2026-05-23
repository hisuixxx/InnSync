<?php
// Proper database setup with better error handling

try {
    $pdo = new PDO('mysql:host=localhost', 'root', '');
    
    // Drop and create database
    echo "Dropping old database...\n";
    $pdo->exec('DROP DATABASE IF EXISTS innsync_db');
    $pdo->exec('CREATE DATABASE innsync_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
    echo "✓ Database created\n\n";
    
    // Switch to new database
    $pdo = new PDO('mysql:host=localhost;dbname=innsync_db', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Read SQL file as raw content
    $sqlFile = __DIR__ . '/database/innsync_db.sql';
    if (!file_exists($sqlFile)) {
        throw new Exception("SQL file not found: $sqlFile");
    }
    
    $sql = file_get_contents($sqlFile);
    
    // Execute full SQL (PDO exec handles multiple statements)
    echo "Importing SQL schema and data...\n";
    $pdo->exec($sql);
    echo "✓ SQL import complete\n\n";
    
    // Verify
    echo "=== Database Verification ===\n";
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    echo count($tables) . " tables found:\n";
    foreach ($tables as $t) {
        echo "  - $t\n";
    }
    
    echo "\n=== Data Counts ===\n";
    $rows = [
        'users' => $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
        'rooms' => $pdo->query('SELECT COUNT(*) FROM rooms')->fetchColumn(),
        'room_categories' => $pdo->query('SELECT COUNT(*) FROM room_categories')->fetchColumn(),
        'menu_items' => $pdo->query('SELECT COUNT(*) FROM menu_items')->fetchColumn(),
        'menu_categories' => $pdo->query('SELECT COUNT(*) FROM menu_categories')->fetchColumn(),
    ];
    
    foreach ($rows as $table => $count) {
        echo "  $table: $count\n";
    }
    
    echo "\n=== Room Categories ===\n";
    $cats = $pdo->query('SELECT * FROM room_categories')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cats as $c) {
        echo "  [{$c['category_id']}] {$c['name']}\n";
    }
    
    echo "\n=== Sample Short Time Rooms (Category 7) ===\n";
    $shortTime = $pdo->query('SELECT * FROM rooms WHERE category_id = 7 LIMIT 3')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($shortTime as $r) {
        echo "  Room {$r['room_id']}: {$r['room_number']} - ₱{$r['price']}\n";
    }
    
    echo "\n✓ Setup successful!\n";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
    exit(1);
}
?>
