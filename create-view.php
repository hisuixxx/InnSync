<?php
$_SERVER['REQUEST_METHOD'] = 'GET';

require_once 'api/bootstrap.php';

echo "Creating vw_low_stock_alerts view...\n\n";

try {
    $createViewSQL = "CREATE OR REPLACE VIEW vw_low_stock_alerts AS
    SELECT 
        inventory_id,
        item_name,
        quantity_on_hand AS stock_quantity,
        reorder_level,
        unit,
        CASE 
            WHEN quantity_on_hand <= reorder_level THEN 'alert'
            ELSE 'ok'
        END AS stock_status
    FROM inventory
    ORDER BY quantity_on_hand ASC";
    
    db()->exec($createViewSQL);
    echo "✓ View created successfully\n";
    
    // Test the view
    $stmt = db()->query("SELECT * FROM vw_low_stock_alerts LIMIT 5");
    $results = $stmt->fetchAll();
    echo "✓ View query test OK\n";
    echo "  Result count: " . count($results) . "\n";
    if (!empty($results)) {
        echo "  Sample: " . json_encode($results[0]) . "\n";
    }
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}
