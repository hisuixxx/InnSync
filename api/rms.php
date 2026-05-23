<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/dispatcher.php';

    try {
        $user = require_auth();
        $method = $_SERVER['REQUEST_METHOD'];
        $action = $_GET['action'] ?? '';

if ($method === 'GET' && ($action === 'menu' || $action === 'menu.list')) {
    // Prefer controller implementation if available
    $ctrlRes = dispatch_to_controller('RmsController', 'listMenu', $_GET);
    if (is_array($ctrlRes)) {
        ok('restaurant', 'menu', 'confirmed', 'Menu loaded (controller).', ['rows' => $ctrlRes['items'] ?? []]);
        exit;
    }
    if (strtolower((string)$user['role']) !== 'guest') {
        require_permission($user, 'pos.order');
    }

    $q = trim((string)($_GET['q'] ?? ''));
        $categoryId = to_int($_GET['categoryId'] ?? null);
        $categoryIds = array_values(array_filter(array_map('trim', explode(',', (string)($_GET['categoryIds'] ?? ''))), static fn (string $value): bool => $value !== ''));
        $sql = 'SELECT mi.menu_id, mi.name, mi.description, mi.price, mi.availability, mi.image_url, mc.category_id, mc.name AS category
            FROM menu_items mi
            LEFT JOIN menu_categories mc ON mc.category_id = mi.category_id
            WHERE mi.availability <> "archived"';
    $params = [];

    if ($q !== '') {
        $sql .= ' AND (mi.name LIKE :q_name OR mc.name LIKE :q_category)';
        $params[':q_name'] = '%' . $q . '%';
        $params[':q_category'] = '%' . $q . '%';
    }

    if (!empty($categoryIds)) {
        $ids = array_map('intval', $categoryIds);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql .= " AND mi.category_id IN ({$placeholders})";
        foreach ($ids as $i => $v) {
            $params[$i + 1] = $v;
        }
    } elseif ($categoryId !== null) {
        // If provided category id is a parent (has children), include children IDs too
        try {
            $childStmt = db()->prepare('SELECT category_id FROM menu_categories WHERE parent_id = :parent_id');
            $childStmt->execute([':parent_id' => $categoryId]);
            $children = $childStmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (Throwable $e) {
            $children = [];
        }

        if (!empty($children)) {
            // include the parent itself as well
            $ids = array_map('intval', array_merge([$categoryId], $children));
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $sql .= " AND mi.category_id IN ({$placeholders})";
            foreach ($ids as $i => $v) {
                $params[$i + 1] = $v; // positional params
            }
        } else {
            $sql .= ' AND mi.category_id = :category_id';
            $params[':category_id'] = $categoryId;
        }
    }

    $sql .= ' ORDER BY mc.name ASC, mi.name ASC';

    try {
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
    } catch (Throwable $e) {
        app_log_error('MENU_LIST_FAILED', $e->getMessage(), ['q' => $q]);
        $rows = [];
    }

    ok('restaurant', 'menu', 'confirmed', 'Menu loaded.', ['rows' => $rows]);
}

if ($method === 'GET' && $action === 'menu_categories.list') {
    try {
        // Return hierarchical categories: parents with children arrays
        $stmt = db()->query('SELECT category_id, name, parent_id FROM menu_categories ORDER BY COALESCE(parent_id, category_id) ASC, category_id ASC');
        $all = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $parentOrder = ['Foods' => 0, 'Drinks' => 1];
        $childOrder = [
            'Foods' => [
                'Value Meals (serve with juice)' => 0,
                'Pizza' => 1,
                'Burgers' => 2,
                'Fries & Snacks' => 3,
                'Pasta / Snack - Pasta (serve with juice)' => 4,
            ],
            'Drinks' => [
                'Soft Drinks & Juices' => 0,
                'Beer / Alcohol' => 1,
                'Coffee - Hot (10 oz)' => 2,
                'Coffee - Iced (16 oz)' => 3,
                'Frappe (16 oz)' => 4,
                'Milk Series (16 oz)' => 5,
                'Matcha Series (16 oz Cold / 10 oz Hot)' => 6,
            ],
        ];

        $parents = [];
        $orphans = [];
        foreach ($all as $r) {
            $r['category_id'] = (int)$r['category_id'];
            $r['parent_id'] = $r['parent_id'] !== null ? (int)$r['parent_id'] : null;
            if ($r['parent_id'] === null) {
                $r['children'] = [];
                $parents[$r['category_id']] = $r;
            } else {
                $orphans[] = $r;
            }
        }

        foreach ($orphans as $child) {
            if (isset($parents[$child['parent_id']])) {
                $parents[$child['parent_id']]['children'][] = $child;
            } else {
                // parent missing (or multi-level) — promote child as top-level
                $child['children'] = [];
                $parents[$child['category_id']] = $child;
            }
        }

        uasort($parents, function (array $left, array $right) use ($parentOrder): int {
            $leftRank = $parentOrder[$left['name']] ?? 99;
            $rightRank = $parentOrder[$right['name']] ?? 99;
            if ($leftRank === $rightRank) {
                return strcmp($left['name'], $right['name']);
            }
            return $leftRank <=> $rightRank;
        });

        foreach ($parents as &$parent) {
            $parentName = $parent['name'];
            usort($parent['children'], function (array $left, array $right) use ($childOrder, $parentName): int {
                $orderMap = $childOrder[$parentName] ?? [];
                $leftRank = $orderMap[$left['name']] ?? 99;
                $rightRank = $orderMap[$right['name']] ?? 99;
                if ($leftRank === $rightRank) {
                    return strcmp($left['name'], $right['name']);
                }
                return $leftRank <=> $rightRank;
            });
        }
        unset($parent);

        $rows = array_values($parents);
        ok('restaurant', 'menu_categories.list', 'confirmed', 'Menu categories loaded.', ['rows' => $rows]);
    } catch (Throwable $e) {
        app_log_error('MENU_CATEGORIES_LIST_FAILED', $e->getMessage(), []);
        ok('restaurant', 'menu_categories.list', 'confirmed', 'Menu categories loaded.', ['rows' => []]);
    }
}

if ($method === 'GET' && $action === 'menu.get') {
    $menuId = to_int($_GET['id'] ?? null);
    if ($menuId === null) {
        fail('restaurant', 'menu.get', 'failed', 'Menu ID is required.', [], 422);
    }

    $stmt = db()->prepare('SELECT mi.menu_id, mi.name, mi.description, mi.price, mi.availability, mi.image_url, mi.category_id, mc.name AS category
                          FROM menu_items mi
                          LEFT JOIN menu_categories mc ON mc.category_id = mi.category_id
                          WHERE mi.menu_id = :id');
    $stmt->execute([':id' => $menuId]);
    $item = $stmt->fetch();

    if (!$item) {
        fail('restaurant', 'menu.get', 'failed', 'Menu item not found.', [], 404);
    }

    ok('restaurant', 'menu.get', 'confirmed', 'Menu item loaded.', ['item' => $item]);
}

if ($method === 'POST' && $action === 'menu.create') {
    if (strtolower((string)$user['role']) !== 'admin') {
        fail('restaurant', 'menu.create', 'failed', 'Admin access required.', [], 403);
    }
    $payload = body_json();
    $errors = require_fields($payload, ['name', 'price']);
    if ($errors) {
        fail('restaurant', 'menu.create', 'failed', 'Validation failed.', $errors, 422);
    }

    $name = trim((string)($payload['name'] ?? ''));
    $description = trim((string)($payload['description'] ?? ''));
    $priceRaw = $payload['price'] ?? 0;
    $price = is_numeric($priceRaw) ? (float)$priceRaw : 0.0;
    $categoryId = to_int($payload['categoryId'] ?? null);
    $imageUrl = trim((string)($payload['imageUrl'] ?? ''));
    $availability = trim((string)($payload['availability'] ?? 'available'));

    if (!$name) {
        fail('restaurant', 'menu.create', 'failed', 'Menu item name cannot be empty.', [], 422);
    }

    if ($price <= 0) {
        fail('restaurant', 'menu.create', 'failed', 'Price must be greater than 0.', [], 422);
    }

    try {
        $stmt = db()->prepare('INSERT INTO menu_items (name, description, price, category_id, image_url, availability)
                              VALUES (:name, :description, :price, :category_id, :image_url, :availability)');
        $stmt->execute([
            ':name' => $name,
            ':description' => $description,
            ':price' => $price,
            ':category_id' => $categoryId,
            ':image_url' => $imageUrl !== '' ? $imageUrl : null,
            ':availability' => $availability,
        ]);

        $menuId = (int)db()->lastInsertId();
        audit_log((int)$user['user_id'], 'MENU_ITEM_CREATE', 'restaurant', 'menu_items', $menuId, $payload);

        ok('restaurant', 'menu.create', 'confirmed', 'Menu item created successfully.', ['menuId' => $menuId]);
    } catch (Exception $e) {
        fail('restaurant', 'menu.create', 'failed', 'Failed to create menu item: ' . $e->getMessage(), [], 500);
    }
}

if ($method === 'POST' && $action === 'menu.update') {
    if (strtolower((string)$user['role']) !== 'admin') {
        fail('restaurant', 'menu.update', 'failed', 'Admin access required.', [], 403);
    }
    $payload = body_json();
    $menuId = to_int($payload['menuId'] ?? null);
    if ($menuId === null) {
        fail('restaurant', 'menu.update', 'failed', 'Menu ID is required.', [], 422);
    }

    $name = trim((string)($payload['name'] ?? ''));
    $description = trim((string)($payload['description'] ?? ''));
    $price = (float)($payload['price'] ?? 0);
    $categoryId = to_int($payload['categoryId'] ?? null);
    $imageUrl = trim((string)($payload['imageUrl'] ?? ''));
    $availability = trim((string)($payload['availability'] ?? 'available'));

    if (!$name) {
        fail('restaurant', 'menu.update', 'failed', 'Menu item name cannot be empty.', [], 422);
    }

    if ($price <= 0) {
        fail('restaurant', 'menu.update', 'failed', 'Price must be greater than 0.', [], 422);
    }

    try {
        if ($categoryId === null) {
            $currentStmt = db()->prepare('SELECT category_id FROM menu_items WHERE menu_id = :id LIMIT 1');
            $currentStmt->execute([':id' => $menuId]);
            $currentCategoryId = $currentStmt->fetchColumn();
            if ($currentCategoryId !== false && $currentCategoryId !== null) {
                $categoryId = (int)$currentCategoryId;
            }
        }

        $stmt = db()->prepare('UPDATE menu_items SET name = :name, description = :description, price = :price, category_id = :category_id, image_url = :image_url, availability = :availability
                              WHERE menu_id = :id');
        $stmt->execute([
            ':name' => $name,
            ':description' => $description,
            ':price' => $price,
            ':category_id' => $categoryId,
            ':image_url' => $imageUrl !== '' ? $imageUrl : null,
            ':availability' => $availability,
            ':id' => $menuId,
        ]);

        audit_log((int)$user['user_id'], 'MENU_ITEM_UPDATE', 'restaurant', 'menu_items', $menuId, $payload);

        ok('restaurant', 'menu.update', 'confirmed', 'Menu item updated successfully.', ['menuId' => $menuId]);
    } catch (Exception $e) {
        fail('restaurant', 'menu.update', 'failed', 'Failed to update menu item: ' . $e->getMessage(), [], 500);
    }
}

if ($method === 'POST' && $action === 'menu.delete') {
    if (strtolower((string)$user['role']) !== 'admin') {
        fail('restaurant', 'menu.delete', 'failed', 'Admin access required.', [], 403);
    }
    $menuId = to_int($_GET['id'] ?? null);
    if ($menuId === null) {
        fail('restaurant', 'menu.delete', 'failed', 'Menu ID is required.', [], 422);
    }

    try {
        $stmt = db()->prepare('DELETE FROM menu_items WHERE menu_id = :id');
        $stmt->execute([':id' => $menuId]);

        audit_log((int)$user['user_id'], 'MENU_ITEM_DELETE', 'restaurant', 'menu_items', $menuId, []);

        ok('restaurant', 'menu.delete', 'confirmed', 'Menu item deleted successfully.', []);
    } catch (Exception $e) {
        fail('restaurant', 'menu.delete', 'failed', 'Failed to delete menu item: ' . $e->getMessage(), [], 500);
    }
}

if ($method === 'POST' && $action === 'order.create') {
    // Prefer controller implementation if available
    $ctrlRes = dispatch_to_controller('RmsController', 'createOrder', body_json());
    if (is_array($ctrlRes)) {
        if ($ctrlRes['ok'] ?? false) {
            ok('restaurant', 'order.create', 'pending', 'POS order placed and sent to kitchen.', ['order' => $ctrlRes]);
        } else {
            fail('restaurant', 'order.create', 'failed', $ctrlRes['error'] ?? 'Order failed', [], 500);
        }
        exit;
    }
    $isGuest = strtolower((string)$user['role']) === 'guest';
    if (!$isGuest) {
        require_permission($user, 'pos.order');
    }

    $payload = body_json();
    $orderType = (string)($payload['orderType'] ?? $payload['type'] ?? '');
    $guestIdPayload = to_int($payload['guestId'] ?? null);

    $required = ['items'];
    if ($orderType === '') {
        $required[] = 'orderType';
    }

    $errors = require_fields($payload, $required);
    if ($errors) {
        fail('restaurant', 'order.create', 'failed', 'Validation failed.', $errors, 422);
    }

    if ($isGuest && $orderType !== 'room_service') {
        fail('restaurant', 'order.create', 'failed', 'Guest orders must be room_service.', [], 422);
    }

    if (!is_array($payload['items']) || count($payload['items']) === 0) {
        fail('restaurant', 'order.create', 'failed', 'At least one item is required.', [
            ['field' => 'items', 'message' => 'At least one item is required.'],
        ], 422);
    }

    db()->beginTransaction();
    try {
        $guestId = $guestIdPayload;
        if ($isGuest) {
            $guestStmt = db()->prepare('SELECT guest_id FROM guests WHERE user_id = :user_id LIMIT 1');
            $guestStmt->execute([':user_id' => (int)$user['user_id']]);
            $guestRow = $guestStmt->fetch();
            if (!$guestRow) {
                fail('restaurant', 'order.create', 'failed', 'Guest profile not found.', [], 404);
            }
            $guestId = (int)$guestRow['guest_id'];
        }

        $stmt = db()->prepare('CALL sp_place_pos_order(:guest_id, :reservation_id, :order_type, :table_no)');
        $stmt->execute([
            ':guest_id' => $guestId,
            ':reservation_id' => to_int($payload['reservationId'] ?? null),
            ':order_type' => $orderType,
            ':table_no' => (string)($payload['tableNo'] ?? $payload['table_number'] ?? ''),
        ]);

        $order = $stmt->fetch() ?: [];
        $stmt->closeCursor();
        $orderId = (int)($order['order_id'] ?? 0);
        if ($orderId <= 0) {
            throw new RuntimeException('Failed to create order header.');
        }

        $insertItem = db()->prepare('INSERT INTO order_items (order_id, menu_id, quantity) VALUES (:order_id, :menu_id, :quantity)');

        foreach ($payload['items'] as $item) {
            $menuId = to_int($item['menuId'] ?? null);
            $qty = max(1, to_int($item['quantity'] ?? 1) ?? 1);
            if ($menuId === null) {
                throw new RuntimeException('Invalid menu item in payload.');
            }

            $insertItem->execute([
                ':order_id' => $orderId,
                ':menu_id' => $menuId,
                ':quantity' => $qty,
            ]);
        }

        db()->commit();

        $totalsStmt = db()->prepare('SELECT order_id, subtotal, tax_amount, service_charge, discount_amount, total_amount, status, kot_status FROM orders WHERE order_id = :order_id');
        $totalsStmt->execute([':order_id' => $orderId]);
        $totals = $totalsStmt->fetch() ?: [];

        $itemsStmt = db()->prepare('SELECT oi.order_item_id, oi.menu_id, mi.name AS item_name, oi.quantity, oi.unit_price, oi.line_total
                                    FROM order_items oi
                                    JOIN menu_items mi ON mi.menu_id = oi.menu_id
                                    WHERE oi.order_id = :order_id');
        $itemsStmt->execute([':order_id' => $orderId]);

        audit_log((int)$user['user_id'], 'ORDER_CREATE', 'restaurant', 'order', $orderId, $payload);

        ok('restaurant', 'order.create', 'pending', 'POS order placed and sent to kitchen.', [
            'order' => [
                'orderId' => $orderId,
                'ticketNo' => $order['ticket_no'] ?? null,
                'status' => $totals['status'] ?? 'pending',
                'kotStatus' => $totals['kot_status'] ?? 'queued',
                'items' => $itemsStmt->fetchAll(),
                'totals' => [
                    'subtotal' => (float)($totals['subtotal'] ?? 0),
                    'tax' => (float)($totals['tax_amount'] ?? 0),
                    'serviceCharge' => (float)($totals['service_charge'] ?? 0),
                    'discount' => (float)($totals['discount_amount'] ?? 0),
                    'grandTotal' => (float)($totals['total_amount'] ?? 0),
                ],
            ],
        ]);
    } catch (Throwable $e) {
        db()->rollBack();
        app_log_error('ORDER_CREATE_ERROR', $e->getMessage(), ['requestId' => request_id()]);
        fail('restaurant', 'order.create', 'failed', 'Could not create order.', [], 500);
    }
}

if ($method === 'GET' && $action === 'tables') {
    require_permission($user, 'pos.order');

    $stmt = db()->query('SELECT table_id, table_no, capacity, status FROM dining_tables WHERE deleted_at IS NULL ORDER BY table_no ASC');
    ok('restaurant', 'tables', 'confirmed', 'Table availability loaded.', ['rows' => $stmt->fetchAll()]);
}

if ($method === 'POST' && $action === 'table.reserve') {
    require_permission($user, 'pos.order');

    $payload = body_json();
    $errors = require_fields($payload, ['tableId', 'partySize', 'reservationDatetime']);
    if ($errors) {
        fail('restaurant', 'table.reserve', 'failed', 'Validation failed.', $errors, 422);
    }

    $stmt = db()->prepare('INSERT INTO table_reservations (table_id, guest_id, reservation_datetime, party_size, status, notes) VALUES (:table_id, :guest_id, :reservation_datetime, :party_size, "confirmed", :notes)');
    $stmt->execute([
        ':table_id' => to_int($payload['tableId']),
        ':guest_id' => to_int($payload['guestId'] ?? null),
        ':reservation_datetime' => (string)$payload['reservationDatetime'],
        ':party_size' => max(1, to_int($payload['partySize']) ?? 1),
        ':notes' => (string)($payload['notes'] ?? ''),
    ]);

    $reservationId = (int)db()->lastInsertId();
    audit_log((int)$user['user_id'], 'TABLE_RESERVE', 'restaurant', 'table_reservation', $reservationId, $payload);

    ok('restaurant', 'table.reserve', 'confirmed', 'Table reservation created.', [
        'tableReservationId' => $reservationId,
    ]);
}

if ($method === 'GET' && $action === 'inventory.alerts') {
    require_permission($user, 'inventory.manage');

    $stmt = db()->query('SELECT * FROM vw_low_stock_alerts WHERE stock_status = "alert" ORDER BY stock_quantity ASC');
    ok('restaurant', 'inventory.alerts', 'confirmed', 'Low stock alerts loaded.', ['rows' => $stmt->fetchAll()]);
}

if ($method === 'GET' && $action === 'kitchen.tickets') {
    // Prefer controller implementation
    $ctrlRes = dispatch_to_controller('RmsController', 'kitchenTickets', $_GET);
    if (is_array($ctrlRes)) {
        ok('restaurant', 'kitchen.tickets', 'confirmed', 'Kitchen tickets loaded (controller).', ['rows' => $ctrlRes['tickets'] ?? []]);
        exit;
    }
    $role = strtolower((string)($user['role'] ?? ''));
    if (!in_array($role, ['admin', 'kitchen', 'kitchen_staff'], true)) {
        require_permission($user, 'kot.manage');
    }

    $limit = (int)($_GET['limit'] ?? 80);
    $limit = max(10, min($limit, 250));
    $status = trim((string)($_GET['status'] ?? ''));

    $sql = 'SELECT kt.ticket_id,
                   kt.ticket_no,
                   kt.status AS ticket_status,
                   kt.priority,
                   kt.sent_at,
                   kt.ready_at,
                   kt.served_at,
                   o.order_id,
                   o.order_date,
                   o.status AS order_status,
                   o.kot_status,
                   o.order_type,
                   o.table_no,
                   COALESCE(u.name, "Walk-in") AS guest_name,
                   COALESCE(res.reservation_code, CONCAT("RES-", o.reservation_id)) AS reservation_code,
                   0 AS items_count,
                   "" AS item_preview,
                   0 AS order_total
            FROM kitchen_tickets kt
            JOIN orders o ON o.order_id = kt.order_id
            LEFT JOIN guests g ON g.guest_id = o.guest_id
            LEFT JOIN users u ON u.user_id = g.user_id
            LEFT JOIN reservations res ON res.reservation_id = o.reservation_id
            WHERE o.deleted_at IS NULL';
    if ($status !== '') {
        $sql .= ' AND kt.status = :status';
    }
    $sql .= ' ORDER BY kt.sent_at DESC, kt.ticket_id DESC
              LIMIT :limit';

    $stmt = db()->prepare($sql);
    if ($status !== '') {
        $stmt->bindValue(':status', $status, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();

    $orderIds = array_values(array_unique(array_map(static fn(array $row): int => (int)$row['order_id'], $rows)));
    if ($orderIds) {
        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
        $itemsStmt = db()->prepare('SELECT oi.order_id,
                                           COUNT(oi.order_item_id) AS items_count,
                                           GROUP_CONCAT(CONCAT(mi.name, " x", oi.quantity) ORDER BY oi.order_item_id SEPARATOR ", ") AS item_preview,
                                           COALESCE(SUM(oi.line_total), 0) AS order_total
                                    FROM order_items oi
                                    LEFT JOIN menu_items mi ON mi.menu_id = oi.menu_id
                                    WHERE oi.order_id IN (' . $placeholders . ')
                                    GROUP BY oi.order_id');
        foreach ($orderIds as $index => $orderId) {
            $itemsStmt->bindValue($index + 1, $orderId, PDO::PARAM_INT);
        }
        $itemsStmt->execute();
        $itemsByOrder = [];
        foreach ($itemsStmt->fetchAll() as $itemRow) {
            $itemsByOrder[(int)$itemRow['order_id']] = $itemRow;
        }

        foreach ($rows as &$row) {
            $summary = $itemsByOrder[(int)$row['order_id']] ?? null;
            if ($summary) {
                $row['items_count'] = (int)$summary['items_count'];
                $row['item_preview'] = $summary['item_preview'] ?: 'No items';
                $row['order_total'] = (float)$summary['order_total'];
            }
        }
        unset($row);
    }

    ok('restaurant', 'kitchen.tickets', 'confirmed', 'Kitchen tickets loaded.', [
        'rows' => $rows,
    ]);
}

if ($method === 'POST' && $action === 'kitchen.ticket.update') {
    // Prefer controller implementation
    $payload = body_json();
    $ctrlRes = dispatch_to_controller('RmsController', 'updateTicketStatus', $payload);
    if (is_array($ctrlRes)) {
        if ($ctrlRes['ok'] ?? false) {
            ok('restaurant', 'kitchen.ticket.update', 'confirmed', 'Kitchen ticket updated (controller).', ['ticketId' => $payload['ticketNo'] ?? null, 'status' => $payload['status'] ?? null]);
        } else {
            fail('restaurant', 'kitchen.ticket.update', 'failed', $ctrlRes['error'] ?? 'Update failed', [], 500);
        }
        exit;
    }
    $role = strtolower((string)($user['role'] ?? ''));
    if (!in_array($role, ['admin', 'kitchen', 'kitchen_staff'], true)) {
        require_permission($user, 'kot.manage');
    }

    $payload = body_json();
    $errors = require_fields($payload, ['ticketId', 'status']);
    if ($errors) {
        fail('restaurant', 'kitchen.ticket.update', 'failed', 'Validation failed.', $errors, 422);
    }

    $ticketId = to_int($payload['ticketId']);
    $status = strtolower(trim((string)$payload['status']));
    if ($ticketId === null) {
        fail('restaurant', 'kitchen.ticket.update', 'failed', 'Invalid ticketId.', [], 422);
    }
    if (!in_array($status, ['queued', 'preparing', 'served'], true)) {
        fail('restaurant', 'kitchen.ticket.update', 'failed', 'Invalid ticket status.', [], 422);
    }

    $ticketStmt = db()->prepare('SELECT kt.ticket_id, kt.order_id, kt.status AS ticket_status, o.order_id AS linked_order_id
                                 FROM kitchen_tickets kt
                                 JOIN orders o ON o.order_id = kt.order_id
                                 WHERE kt.ticket_id = :ticket_id
                                 LIMIT 1');
    $ticketStmt->execute([':ticket_id' => $ticketId]);
    $ticket = $ticketStmt->fetch();
    if (!$ticket) {
        fail('restaurant', 'kitchen.ticket.update', 'failed', 'Kitchen ticket not found.', [], 404);
    }

    db()->beginTransaction();
    try {
        if ($status === 'served') {
            $updateTicket = db()->prepare('UPDATE kitchen_tickets
                                           SET status = :status,
                                               ready_at = COALESCE(ready_at, NOW()),
                                               served_at = NOW()
                                           WHERE ticket_id = :ticket_id');
        } elseif ($status === 'preparing') {
            $updateTicket = db()->prepare('UPDATE kitchen_tickets
                                           SET status = :status,
                                               ready_at = COALESCE(ready_at, NOW())
                                           WHERE ticket_id = :ticket_id');
        } else {
            $updateTicket = db()->prepare('UPDATE kitchen_tickets
                                           SET status = :status
                                           WHERE ticket_id = :ticket_id');
        }
        $updateTicket->execute([
            ':status' => $status,
            ':ticket_id' => $ticketId,
        ]);

        $updateOrder = db()->prepare('UPDATE orders
                                      SET kot_status = :kot_status,
                                          status = CASE WHEN :kot_status = "served" THEN "processed" ELSE status END
                                      WHERE order_id = :order_id');
        $updateOrder->execute([
            ':kot_status' => $status,
            ':order_id' => (int)$ticket['linked_order_id'],
        ]);

        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        throw $e;
    }

    audit_log((int)$user['user_id'], 'KITCHEN_TICKET_UPDATE', 'restaurant', 'kitchen_ticket', $ticketId, [
        'status' => $status,
    ]);

    ok('restaurant', 'kitchen.ticket.update', 'confirmed', 'Kitchen ticket updated.', [
        'ticketId' => $ticketId,
        'status' => $status,
    ]);
}

    fail('restaurant', 'rms_route', 'failed', 'Unsupported RMS endpoint.', [], 404);
} catch (Throwable $e) {
    app_log_error('RMS_UNHANDLED_EXCEPTION', $e->getMessage(), ['file' => __FILE__, 'line' => $e->getLine(), 'trace' => $e->getTraceAsString()]);
    fail('restaurant', 'rms_route', 'failed', 'Internal server error.', [], 500);
}
