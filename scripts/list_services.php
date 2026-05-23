<?php
declare(strict_types=1);
require_once __DIR__ . '/../api/db.php';
$rows = db()->query('SELECT service_id, name, price FROM services ORDER BY service_id')->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    echo sprintf("%d\t%s\t%s\n", $r['service_id'], $r['name'], $r['price']);
}
