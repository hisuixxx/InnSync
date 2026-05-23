<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$user = require_auth();
require_permission($user, 'report.view');

function stream_try_fetch_one(string $sql): array
{
    try {
        $stmt = db()->query($sql);
        $row = $stmt ? $stmt->fetch() : false;
        return is_array($row) ? $row : [];
    } catch (Throwable $e) {
        return [];
    }
}

function stream_fallback_occupancy(): array
{
        return stream_try_fetch_one('SELECT CURDATE() AS usage_date,
                                    COALESCE(SUM(CASE WHEN LOWER(status) = "occupied" THEN 1 ELSE 0 END), 0) AS occupied_rooms,
                                    COUNT(*) AS total_rooms,
                                    CASE WHEN COUNT(*) = 0 THEN 0
                                        ELSE ROUND((SUM(CASE WHEN LOWER(status) = "occupied" THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2)
                                    END AS occupancy_rate_percent
                              FROM rooms
                              WHERE deleted_at IS NULL');
}

function stream_fallback_revenue(): array
{
    return stream_try_fetch_one('SELECT DATE(invoice_date) AS revenue_date,
                                       COALESCE(SUM(grand_total), 0) AS total_revenue,
                                       COALESCE(SUM(CASE WHEN reservation_id IS NULL THEN grand_total ELSE 0 END), 0) AS restaurant_revenue,
                                       COALESCE(SUM(CASE WHEN reservation_id IS NOT NULL THEN grand_total ELSE 0 END), 0) AS hotel_revenue
                                FROM invoices
                                GROUP BY DATE(invoice_date)
                                ORDER BY revenue_date DESC
                                LIMIT 1');
}

function stream_fallback_alerts(): array
{
    try {
         $stmt = db()->query('SELECT inventory_id,
                         item_name,
                         quantity_on_hand AS stock_quantity,
                         reorder_level,
                         unit,
                         CASE WHEN quantity_on_hand <= reorder_level THEN "alert" ELSE "ok" END AS stock_status
                     FROM inventory
                     WHERE quantity_on_hand <= reorder_level
                     ORDER BY quantity_on_hand ASC
                     LIMIT 5');
        return $stmt ? $stmt->fetchAll() : [];
    } catch (Throwable $e) {
        return [];
    }
}

header('Content-Type: text/event-stream; charset=utf-8');
header('Cache-Control: no-cache, no-transform');
header('Connection: keep-alive');

@ini_set('output_buffering', 'off');
@ini_set('zlib.output_compression', '0');
while (ob_get_level() > 0) {
    @ob_end_flush();
}
ob_implicit_flush(true);

$maxTicks = 12;
for ($i = 0; $i < $maxTicks; $i++) {
    if (connection_aborted()) {
        break;
    }

    $occupancy = stream_try_fetch_one('SELECT * FROM vw_occupancy_daily ORDER BY usage_date DESC LIMIT 1');
    if (!$occupancy) {
        $occupancy = stream_fallback_occupancy();
    }
    $occupancy = $occupancy ?: ['occupancy_rate_percent' => 0, 'occupied_rooms' => 0, 'total_rooms' => 0];

    $revenue = stream_try_fetch_one('SELECT * FROM vw_revenue_daily ORDER BY revenue_date DESC LIMIT 1');
    if (!$revenue) {
        $revenue = stream_fallback_revenue();
    }
    $revenue = $revenue ?: ['total_revenue' => 0, 'hotel_revenue' => 0, 'restaurant_revenue' => 0];

    $alerts = [];
    try {
        $alertsStmt = db()->query('SELECT * FROM vw_low_stock_alerts WHERE LOWER(stock_status) = "alert" ORDER BY stock_quantity ASC LIMIT 5');
        $alerts = $alertsStmt ? $alertsStmt->fetchAll() : [];
    } catch (Throwable $e) {
        $alerts = stream_fallback_alerts();
    }

    $payload = [
        'type' => 'dashboard_update',
        'timestamp' => gmdate('c'),
        'occupancy' => $occupancy,
        'latestRevenue' => $revenue,
        'topAlerts' => $alerts,
    ];

    echo "event: dashboard\n";
    echo 'data: ' . json_encode($payload, JSON_UNESCAPED_SLASHES) . "\n\n";
    @flush();

    sleep(5);
}

exit;
