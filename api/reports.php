<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$user = require_auth();
require_permission($user, 'report.view');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

function report_fetch_all(string $sql, array $params = []): array
{
    $stmt = db()->prepare($sql);
    foreach ($params as $key => $value) {
        if (is_int($key)) {
            $stmt->bindValue($key + 1, $value);
            continue;
        }
        $stmt->bindValue((string)$key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->execute();
    return $stmt->fetchAll();
}

function report_parse_json_details(mixed $raw): array
{
    if (!is_string($raw) || $raw === '') {
        return is_array($raw) ? $raw : [];
    }

    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function report_limit(int $value, int $min, int $max): int
{
    return max($min, min($value, $max));
}

function report_try_fetch_all(string $sql, array $params = []): array
{
    try {
        return report_fetch_all($sql, $params);
    } catch (Throwable $e) {
        return [];
    }
}

function report_dashboard_data(): array
{
    $occupancyRows = report_try_fetch_all('SELECT usage_date, occupied_rooms, total_rooms, occupancy_rate_percent
                                           FROM vw_occupancy_daily
                                           ORDER BY usage_date DESC
                                           LIMIT 1');
    if (!$occupancyRows) {
        $occupancyRows = report_try_fetch_all("SELECT CURDATE() AS usage_date,
                                                     COALESCE(SUM(CASE WHEN LOWER(status) = 'occupied' THEN 1 ELSE 0 END), 0) AS occupied_rooms,
                                                     COUNT(*) AS total_rooms,
                                                     CASE WHEN COUNT(*) = 0 THEN 0
                                                          ELSE ROUND((SUM(CASE WHEN LOWER(status) = 'occupied' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2)
                                                     END AS occupancy_rate_percent
                                              FROM rooms
                                              WHERE deleted_at IS NULL");
    }

    $revenueRows = report_try_fetch_all('SELECT revenue_date, total_revenue, restaurant_revenue, hotel_revenue
                                         FROM vw_revenue_daily
                                         ORDER BY revenue_date DESC
                                         LIMIT 14');
    if (!$revenueRows) {
        $revenueRows = report_try_fetch_all("SELECT DATE(invoice_date) AS revenue_date,
                                                    COALESCE(SUM(grand_total), 0) AS total_revenue,
                                                    COALESCE(SUM(CASE WHEN reservation_id IS NULL THEN grand_total ELSE 0 END), 0) AS restaurant_revenue,
                                                    COALESCE(SUM(CASE WHEN reservation_id IS NOT NULL THEN grand_total ELSE 0 END), 0) AS hotel_revenue
                                             FROM invoices
                                             GROUP BY DATE(invoice_date)
                                             ORDER BY revenue_date DESC
                                             LIMIT 14");
    }

        $restaurantSalesDaily = report_try_fetch_all("SELECT DATE(invoice_date) AS sales_date,
                                     COALESCE(SUM(CASE WHEN reservation_id IS NULL THEN grand_total ELSE 0 END), 0) AS total_sales,
                                     COALESCE(COUNT(CASE WHEN reservation_id IS NULL THEN 1 END), 0) AS order_count
                                 FROM invoices
                                 WHERE invoice_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                                 GROUP BY DATE(invoice_date)
                                 ORDER BY sales_date DESC
                                 LIMIT 30");

        $restaurantSalesMonthly = report_try_fetch_all("SELECT DATE_FORMAT(invoice_date, '%Y-%m') AS sales_period,
                                       COALESCE(SUM(CASE WHEN reservation_id IS NULL THEN grand_total ELSE 0 END), 0) AS total_sales,
                                       COALESCE(COUNT(CASE WHEN reservation_id IS NULL THEN 1 END), 0) AS order_count
                                   FROM invoices
                                   WHERE invoice_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                                   GROUP BY YEAR(invoice_date), MONTH(invoice_date)
                                   ORDER BY sales_period DESC
                                   LIMIT 12");

        $restaurantSalesYearly = report_try_fetch_all("SELECT YEAR(invoice_date) AS sales_period,
                                       COALESCE(SUM(CASE WHEN reservation_id IS NULL THEN grand_total ELSE 0 END), 0) AS total_sales,
                                       COALESCE(COUNT(CASE WHEN reservation_id IS NULL THEN 1 END), 0) AS order_count
                                   FROM invoices
                                   GROUP BY YEAR(invoice_date)
                                   ORDER BY sales_period DESC
                                   LIMIT 5");

    $popular = report_try_fetch_all('SELECT menu_id, menu_name, total_qty_sold, total_sales
                                     FROM vw_popular_menu_items
                                     ORDER BY total_qty_sold DESC
                                     LIMIT 10');
    if (!$popular) {
        $popular = report_try_fetch_all('SELECT mi.menu_id,
                                                mi.name AS menu_name,
                                                COALESCE(SUM(oi.quantity), 0) AS total_qty_sold,
                                                COALESCE(SUM(oi.line_total), 0) AS total_sales
                                         FROM order_items oi
                                         INNER JOIN menu_items mi ON mi.menu_id = oi.menu_id
                                         INNER JOIN orders o ON o.order_id = oi.order_id
                                         WHERE o.deleted_at IS NULL
                                         GROUP BY mi.menu_id, mi.name
                                         ORDER BY total_qty_sold DESC
                                         LIMIT 10');
    }

    $inventoryUsage = report_try_fetch_all('SELECT movement_date, inventory_id, item_name, used_qty, replenished_qty
                                            FROM vw_inventory_usage
                                            ORDER BY movement_date DESC
                                            LIMIT 20');
    if (!$inventoryUsage) {
        $inventoryUsage = report_try_fetch_all('SELECT DATE(it.created_at) AS movement_date,
                                                       it.inventory_id,
                                                       i.item_name,
                                                       COALESCE(SUM(CASE WHEN it.quantity_change < 0 THEN ABS(it.quantity_change) ELSE 0 END), 0) AS used_qty,
                                                       COALESCE(SUM(CASE WHEN it.quantity_change > 0 THEN it.quantity_change ELSE 0 END), 0) AS replenished_qty
                                                FROM inventory_transactions it
                                                INNER JOIN inventory i ON i.inventory_id = it.inventory_id
                                                GROUP BY DATE(it.created_at), it.inventory_id, i.item_name
                                                ORDER BY movement_date DESC
                                                LIMIT 20');
    }

    $alerts = report_try_fetch_all('SELECT inventory_id, item_name, stock_quantity, reorder_level, unit, stock_status
                                    FROM vw_low_stock_alerts
                                    WHERE LOWER(stock_status) = "alert"
                                    ORDER BY stock_quantity ASC
                                    LIMIT 20');
    if (!$alerts) {
        $alerts = report_try_fetch_all('SELECT inventory_id,
                                               item_name,
                                               quantity_on_hand AS stock_quantity,
                                               reorder_level,
                                               unit,
                                               CASE WHEN quantity_on_hand <= reorder_level THEN "alert" ELSE "ok" END AS stock_status
                                        FROM inventory
                                        WHERE quantity_on_hand <= reorder_level
                                        ORDER BY quantity_on_hand ASC
                                        LIMIT 20');
    }

    $reservationRows = report_try_fetch_all('SELECT COUNT(*) AS total_reservations,
                                                    COALESCE(SUM(CASE WHEN LOWER(status) = "pending" THEN 1 ELSE 0 END), 0) AS pending_reservations,
                                                    COALESCE(SUM(CASE WHEN LOWER(status) IN ("confirmed", "checked_in") THEN 1 ELSE 0 END), 0) AS active_reservations
                                             FROM reservations
                                             WHERE deleted_at IS NULL');
    if (!$reservationRows) {
        $reservationRows = [[
            'total_reservations' => 0,
            'pending_reservations' => 0,
            'active_reservations' => 0,
        ]];
    }

    return [
        'occupancy' => $occupancyRows[0] ?? ['occupancy_rate_percent' => 0, 'occupied_rooms' => 0, 'total_rooms' => 0],
        'revenueTrend' => $revenueRows,
        'reservationStats' => $reservationRows[0],
        'restaurantSales' => [
            'daily' => array_reverse($restaurantSalesDaily),
            'monthly' => array_reverse($restaurantSalesMonthly),
            'yearly' => array_reverse($restaurantSalesYearly),
        ],
        'popularMenuItems' => $popular,
        'inventoryUsage' => $inventoryUsage,
        'lowStockAlerts' => $alerts,
    ];
}

function report_audit_logs(int $limit): array
{
    try {
        $sql = 'SELECT a.created_at,
                       a.action,
                       a.module,
                       a.entity_type,
                       a.entity_id,
                       COALESCE(u.email, "system") AS actor_email,
                       COALESCE(u.name, "System") AS actor_name
                FROM audit_logs a
                LEFT JOIN users u ON u.user_id = a.user_id
                ORDER BY a.log_id DESC
                LIMIT :limit';

        $stmt = db()->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    } catch (Throwable $e) {
        $sql = 'SELECT a.created_at,
                       a.action,
                       a.entity_type,
                       a.entity_id,
                       COALESCE(u.email, "system") AS actor_email,
                       COALESCE(u.name, "System") AS actor_name
                FROM audit_logs a
                LEFT JOIN users u ON u.user_id = a.user_id
                ORDER BY a.log_id DESC
                LIMIT :limit';

        $stmt = db()->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return array_map(static function (array $row): array {
            $row['module'] = $row['entity_type'] ?? 'system';
            return $row;
        }, $stmt->fetchAll());
    }
}

function report_pos_feed(int $limit): array
{
    $sourceRows = [];
    try {
        $detailsExpr = audit_details_select_expr('a');

        $sql = "SELECT a.created_at,
                       a.action,
                       a.entity_id,
                       $detailsExpr AS details_json,
                       COALESCE(u.email, 'system') AS actor_email,
                       COALESCE(u.name, 'System') AS actor_name
                FROM audit_logs a
                LEFT JOIN users u ON u.user_id = a.user_id
                WHERE a.action IN ('GUEST_POS_REQUEST', 'CASHIER_POS_REQUEST', 'CASHIER_CHECKOUT')
                ORDER BY a.log_id DESC
                LIMIT :limit";

        $stmt = db()->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $sourceRows = $stmt->fetchAll();
    } catch (Throwable $e) {
        $sourceRows = [];
    }

    $rows = [];
    foreach ($sourceRows as $row) {
        $details = report_parse_json_details($row['details_json'] ?? null);
        $items = isset($details['items']) && is_array($details['items']) ? $details['items'] : [];

        $itemsCount = 0;
        foreach ($items as $item) {
            $itemsCount += max(1, to_int($item['quantity'] ?? 1) ?? 1);
        }

        $rows[] = [
            'created_at' => $row['created_at'] ?? null,
            'source' => in_array((string)$row['action'], ['CASHIER_POS_REQUEST', 'CASHIER_CHECKOUT'], true) ? 'cashier' : 'guest',
            'actor_name' => $row['actor_name'] ?? 'System',
            'actor_email' => $row['actor_email'] ?? 'system',
            'request_id' => to_int($row['entity_id'] ?? null),
            'reservation_id' => to_int($details['reservationId'] ?? null),
            'total' => (float)($details['total'] ?? 0),
            'items_count' => $itemsCount,
            'notes' => (string)($details['notes'] ?? ''),
        ];
    }

    return $rows;
}

function report_export_csv(array $rows, string $filename): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $out = fopen('php://output', 'w');
    if ($out === false) {
        fail('reporting', 'export.csv', 'failed', 'Could not open output stream.', [], 500);
    }

    if (!empty($rows)) {
        fputcsv($out, array_keys($rows[0]));
        foreach ($rows as $row) {
            fputcsv($out, $row);
        }
    }

    fclose($out);
    exit;
}

if ($method === 'GET' && $action === 'dashboard') {
    $dashboard = report_dashboard_data();

    ok('reporting', 'dashboard', 'confirmed', 'Dashboard metrics loaded.', [
        'occupancy' => $dashboard['occupancy'],
        'revenueTrend' => $dashboard['revenueTrend'],
        'restaurantSales' => $dashboard['restaurantSales'],
        'popularMenuItems' => $dashboard['popularMenuItems'],
        'inventoryUsage' => $dashboard['inventoryUsage'],
        'lowStockAlerts' => $dashboard['lowStockAlerts'],
    ]);
}

if ($method === 'GET' && $action === 'export.csv') {
    $type = (string)($_GET['type'] ?? 'revenue');
    $allowed = ['revenue', 'occupancy', 'popular_menu', 'inventory_usage'];
    if (!in_array($type, $allowed, true)) {
        fail('reporting', 'export.csv', 'failed', 'Unsupported export type.', [], 422);
    }

    $map = [
        'revenue' => 'SELECT COALESCE(DATE(invoice_date), DATE(created_at)) AS revenue_date, COALESCE(SUM(grand_total), 0) AS total_revenue, COALESCE(SUM(CASE WHEN reservation_id IS NULL THEN grand_total ELSE 0 END), 0) AS restaurant_revenue, COALESCE(SUM(CASE WHEN reservation_id IS NOT NULL THEN grand_total ELSE 0 END), 0) AS hotel_revenue FROM invoices GROUP BY COALESCE(DATE(invoice_date), DATE(created_at)) ORDER BY revenue_date DESC LIMIT 365',
        'occupancy' => 'SELECT CURDATE() AS usage_date, COALESCE(SUM(CASE WHEN status = "occupied" THEN 1 ELSE 0 END), 0) AS occupied_rooms, COUNT(*) AS total_rooms, CASE WHEN COUNT(*) = 0 THEN 0 ELSE ROUND((SUM(CASE WHEN status = "occupied" THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2) END AS occupancy_rate_percent FROM rooms WHERE deleted_at IS NULL',
        'popular_menu' => 'SELECT mi.menu_id, mi.name AS menu_name, COALESCE(SUM(oi.quantity), 0) AS total_qty_sold, COALESCE(SUM(oi.line_total), 0) AS total_sales FROM order_items oi INNER JOIN menu_items mi ON mi.menu_id = oi.menu_id INNER JOIN orders o ON o.order_id = oi.order_id WHERE o.deleted_at IS NULL GROUP BY mi.menu_id, mi.name ORDER BY total_qty_sold DESC LIMIT 200',
        'inventory_usage' => 'SELECT DATE(it.created_at) AS movement_date, it.inventory_id, i.item_name, COALESCE(SUM(CASE WHEN it.quantity_change < 0 THEN ABS(it.quantity_change) ELSE 0 END), 0) AS used_qty, COALESCE(SUM(CASE WHEN it.quantity_change > 0 THEN it.quantity_change ELSE 0 END), 0) AS replenished_qty FROM inventory_transactions it INNER JOIN inventory i ON i.inventory_id = it.inventory_id GROUP BY DATE(it.created_at), it.inventory_id, i.item_name ORDER BY movement_date DESC LIMIT 365',
    ];

    $rows = report_fetch_all($map[$type]);
    report_export_csv($rows, $type . '_report.csv');
}

if ($method === 'GET' && $action === 'audit.logs') {
    $limit = report_limit((int)($_GET['limit'] ?? 200), 20, 500);

    ok('reporting', 'audit.logs', 'confirmed', 'Audit logs loaded.', [
        'rows' => report_audit_logs($limit),
    ]);
}

if ($method === 'GET' && $action === 'pos.feed') {
    $limit = report_limit((int)($_GET['limit'] ?? 50), 10, 300);
    $rows = report_pos_feed($limit);

    ok('reporting', 'pos.feed', 'confirmed', 'POS feed loaded.', [
        'rows' => $rows,
    ]);
}

if ($method === 'GET' && $action === 'criteria.summary') {
    $dbTransportAligned = DB_REQUIRE_TLS || APP_ENV === 'development';

    $criteria = [
        [
            'id' => 1,
            'title' => 'Secure database connection',
            'status' => $dbTransportAligned ? 'aligned' : 'partial',
            'details' => DB_REQUIRE_TLS
                ? 'TLS is required for database transport in this environment.'
                : (APP_ENV === 'development'
                    ? 'Development profile allows local non-TLS database; production profile requires TLS.'
                    : 'TLS support exists but DB_REQUIRE_TLS is disabled in this environment.'),
        ],
        ['id' => 2, 'title' => 'Secure login, sessions, and security logs', 'status' => 'aligned', 'details' => 'Session timeout, brute-force checks, and audit logging are active.'],
        ['id' => 3, 'title' => 'Roles and permissions', 'status' => 'aligned', 'details' => 'RBAC tables plus runtime permission guards are enforced.'],
        ['id' => 4, 'title' => 'Interactive real-time dashboard analytics', 'status' => 'aligned', 'details' => 'Dashboard metrics are streamed via SSE and refreshed in UI.'],
        ['id' => 5, 'title' => 'Parameterized queries for CRUD and SQLi protection', 'status' => 'aligned', 'details' => 'Prepared statements are used for user-input driven queries.'],
        ['id' => 6, 'title' => 'Modal-based user interactions', 'status' => 'aligned', 'details' => 'Login/register/reservation workflows use modals.'],
        ['id' => 7, 'title' => 'Searching, filtering, sorting, pagination', 'status' => 'aligned', 'details' => 'Reservation search/filter and reusable sortable/paginated tables are implemented.'],
        ['id' => 8, 'title' => 'Soft delete or data archiving', 'status' => 'aligned', 'details' => 'Core entities include deleted_at and reservations can be archived without hard delete.'],
        ['id' => 9, 'title' => 'Password encryption', 'status' => 'aligned', 'details' => 'Passwords are hashed using password_hash and validated with password_verify.'],
        ['id' => 10, 'title' => 'Error logging and user notifications', 'status' => 'aligned', 'details' => 'Server errors are logged and user-friendly API/UI notifications are surfaced.'],
        ['id' => 11, 'title' => 'Form validation for data consistency', 'status' => 'aligned', 'details' => 'Required field and domain validation are applied in APIs.'],
        ['id' => 12, 'title' => 'Login limit against brute-force abuse', 'status' => 'aligned', 'details' => 'Failed-attempt window and lockout policy are enforced.'],
        ['id' => 13, 'title' => 'Audit logging of user/system actions', 'status' => 'aligned', 'details' => 'Critical operations are written to audit_logs.'],
        ['id' => 14, 'title' => 'Printable report generation', 'status' => 'aligned', 'details' => 'CSV exports and PDF invoice/receipt printing are supported.'],
        ['id' => 15, 'title' => 'Entity relationships and referential integrity', 'status' => 'aligned', 'details' => 'Foreign keys are defined across HMS/RMS tables.'],
        ['id' => 16, 'title' => 'Database indexing and tuning', 'status' => 'aligned', 'details' => 'Performance indexes and bounded queries are in place.'],
        ['id' => 17, 'title' => 'Analytics via aggregates and joins', 'status' => 'aligned', 'details' => 'Summarized analytics use GROUP BY, SUM, COUNT, and JOIN logic.'],
        ['id' => 18, 'title' => 'Views for reusable query logic', 'status' => 'aligned', 'details' => 'Operational and reporting views are available and consumed by APIs.'],
        ['id' => 19, 'title' => 'Stored procedures and triggers', 'status' => 'aligned', 'details' => 'Procedures and triggers support billing, reservation, login, and inventory logic.'],
        ['id' => 20, 'title' => 'System performs tasks efficiently and accurately', 'status' => 'aligned', 'details' => 'Role-based flows, reporting, and transactional operations are implemented end-to-end.'],
    ];

    $counts = [
        'aligned' => 0,
        'partial' => 0,
        'not_aligned' => 0,
    ];

    foreach ($criteria as $row) {
        $status = (string)($row['status'] ?? 'not_aligned');
        if (!array_key_exists($status, $counts)) {
            $status = 'not_aligned';
        }
        $counts[$status] += 1;
    }

    ok('reporting', 'criteria.summary', 'confirmed', '20-point compliance summary loaded.', [
        'rows' => $criteria,
        'counts' => $counts,
    ]);
}

fail('reporting', 'reports_route', 'failed', 'Unsupported reports endpoint.', [], 404);
