<?php
declare(strict_types=1);
require_once __DIR__ . '/../api/db.php';

$roomCatalog = [
    ['room_id' => 1, 'room_number' => '101', 'room_type' => 'Family Room', 'price' => 2950, 'capacity' => 5],
    ['room_id' => 2, 'room_number' => '103', 'room_type' => 'Executive Suite', 'price' => 1950, 'capacity' => 2],
    ['room_id' => 3, 'room_number' => '202', 'room_type' => 'Family Room', 'price' => 2950, 'capacity' => 5],
    ['room_id' => 4, 'room_number' => '204', 'room_type' => 'Deluxe Room', 'price' => 1700, 'capacity' => 3],
    ['room_id' => 5, 'room_number' => '205', 'room_type' => 'Deluxe Room', 'price' => 1950, 'capacity' => 4],
    ['room_id' => 6, 'room_number' => '206', 'room_type' => 'Deluxe Room', 'price' => 1600, 'capacity' => 2],
    ['room_id' => 7, 'room_number' => '207', 'room_type' => 'Single Room', 'price' => 800, 'capacity' => 1],
    ['room_id' => 8, 'room_number' => '208', 'room_type' => 'Dormitory', 'price' => 2500, 'capacity' => 6],
    ['room_id' => 9, 'room_number' => '209', 'room_type' => 'Single Room', 'price' => 1000, 'capacity' => 2],
    ['room_id' => 10, 'room_number' => '301', 'room_type' => 'Single Room', 'price' => 1150, 'capacity' => 1],
];

try {
    $stmt = db()->prepare('
        INSERT IGNORE INTO rooms (room_id, room_number, room_type, price, capacity, category_id, status)
        VALUES (:room_id, :room_number, :room_type, :price, :capacity, :category_id, :status)
    ');
    
    $count = 0;
    foreach ($roomCatalog as $room) {
        $result = $stmt->execute([
            ':room_id' => (int)$room['room_id'],
            ':room_number' => (string)$room['room_number'],
            ':room_type' => (string)$room['room_type'],
            ':price' => (float)$room['price'],
            ':capacity' => (int)$room['capacity'],
            ':category_id' => 1,
            ':status' => 'available',
        ]);
        if ($result) $count++;
    }
    echo "Seeded $count rooms.\n";
} catch (Throwable $e) {
    echo "Failed to seed rooms: " . $e->getMessage() . "\n";
    exit(1);
}
