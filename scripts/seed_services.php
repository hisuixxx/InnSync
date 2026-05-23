<?php
declare(strict_types=1);

require_once __DIR__ . '/../api/db.php';

try {
    $sql = "INSERT INTO services (`name`, `description`, `price`) VALUES
    ('Extra bed','Extra bed',250.00),
    ('Extra pillow','Extra pillow',50.00),
    ('Extra blanket','Extra blanket',50.00),
    ('Extra towel','Extra towel',25.00),
    ('Wake-up call','Wake-up call',0.00),
    ('Late check-in assistance','Late check-in assistance',100.00)
    ON DUPLICATE KEY UPDATE `price`=VALUES(`price`), `description`=VALUES(`description`);";

    $stmt = db()->prepare($sql);
    $stmt->execute();
    echo "Services seeded successfully.\n";
} catch (Throwable $e) {
    echo "Failed to seed services: " . $e->getMessage() . "\n";
    exit(1);
}
