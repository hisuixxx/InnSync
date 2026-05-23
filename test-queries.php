<?php
$_SERVER['REQUEST_METHOD'] = 'GET';

require_once 'api/bootstrap.php';

echo "Testing dashboard data retrieval...\n\n";

// Test 1: Occupancy query
try {
    $stmt = db()->query("SELECT CURDATE() AS usage_date,
                        COALESCE(SUM(CASE WHEN LOWER(status) = 'occupied' THEN 1 ELSE 0 END), 0) AS occupied_rooms,
                        COUNT(*) AS total_rooms,
                        CASE WHEN COUNT(*) = 0 THEN 0
                             ELSE ROUND((SUM(CASE WHEN LOWER(status) = 'occupied' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2)
                        END AS occupancy_rate_percent
                 FROM rooms
                 WHERE deleted_at IS NULL");
    $result = $stmt->fetch();
    echo "✓ Occupancy query OK\n";
    echo "  Result: " . json_encode($result) . "\n\n";
} catch (Throwable $e) {
    echo "✗ Occupancy query FAILED\n";
    echo "  Error: " . $e->getMessage() . "\n\n";
}

// Test 2: Revenue query
try {
    $stmt = db()->query('SELECT COALESCE(DATE(invoice_date), DATE(created_at)) AS revenue_date,
                                COALESCE(SUM(grand_total), 0) AS total_revenue,
                                COALESCE(SUM(CASE WHEN reservation_id IS NULL THEN grand_total ELSE 0 END), 0) AS restaurant_revenue,
                                COALESCE(SUM(CASE WHEN reservation_id IS NOT NULL THEN grand_total ELSE 0 END), 0) AS hotel_revenue
                         FROM invoices
                         GROUP BY COALESCE(DATE(invoice_date), DATE(created_at))
                         ORDER BY revenue_date DESC
                         LIMIT 1');
    $result = $stmt->fetch();
    echo "✓ Revenue query OK\n";
    echo "  Result: " . json_encode($result) . "\n\n";
} catch (Throwable $e) {
    echo "✗ Revenue query FAILED\n";
    echo "  Error: " . $e->getMessage() . "\n\n";
}

// Test 3: Alerts query with double quotes
try {
    $stmt = db()->query("SELECT * FROM vw_low_stock_alerts WHERE LOWER(stock_status) = 'alert' ORDER BY stock_quantity ASC LIMIT 5");
    $results = $stmt->fetchAll();
    echo "✓ Alerts query OK\n";
    echo "  Count: " . count($results) . "\n";
    if (!empty($results)) {
        echo "  First item: " . json_encode($results[0]) . "\n";
    }
    echo "\n";
} catch (Throwable $e) {
    echo "✗ Alerts query FAILED\n";
    echo "  Error: " . $e->getMessage() . "\n\n";
}

echo "All tests completed.\n";
