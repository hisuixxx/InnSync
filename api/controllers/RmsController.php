<?php
// RmsController skeleton: menu and orders
class RmsController {
    protected $pdo;
    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    public function listMenu(array $q = []) {
        return null;
    }

    public function createOrder(array $payload) {
        // payload: reservation_id (opt), guest_id, items [{menu_item_id, quantity}], table_number
        $this->pdo->beginTransaction();
        try {
            $tableNo = (string)($payload['tableNo'] ?? $payload['table_number'] ?? '');
            $orderType = (string)($payload['orderType'] ?? $payload['type'] ?? 'restaurant');
            $stmt = $this->pdo->prepare('INSERT INTO orders (reservation_id, guest_id, order_type, table_no, status, kot_status, subtotal, tax_amount, service_charge, discount_amount, total_amount) VALUES (?, ?, ?, ?, "pending", "queued", 0, 0, 0, 0, 0)');
            $stmt->execute([$payload['reservation_id'] ?? null, $payload['guest_id'] ?? null, $orderType, $tableNo !== '' ? $tableNo : null]);
            $orderId = $this->pdo->lastInsertId();
            $total = 0;
            $oiStmt = $this->pdo->prepare('INSERT INTO order_items (order_id, menu_id, quantity, unit_price, line_total) VALUES (?, ?, ?, ?, ?)');
            $priceStmt = $this->pdo->prepare('SELECT menu_id, price, availability FROM menu_items WHERE menu_id = ? FOR UPDATE');
            foreach ($payload['items'] as $it) {
                $menuId = (int)($it['menu_id'] ?? $it['menu_item_id'] ?? 0);
                if ($menuId <= 0) {
                    throw new Exception('Invalid menu item');
                }
                $priceStmt->execute([$menuId]);
                $mi = $priceStmt->fetch(PDO::FETCH_ASSOC);
                if (!$mi || (($mi['availability'] ?? '') === 'archived')) throw new Exception('Item not available');
                $unit = $mi['price'];
                $qty = (int)$it['quantity'];
                $line = $unit * $qty;
                $oiStmt->execute([$orderId, $mi['menu_id'], $qty, $unit, $line]);
                $total += $line;
                // Inventory deduction TODO: lock and deduct
            }
            $this->pdo->prepare('UPDATE orders SET subtotal = ?, total_amount = ? WHERE order_id = ?')->execute([$total, $total, $orderId]);
            // create kitchen ticket
            $ticketNo = 'KOT-' . time() . '-' . $orderId;
            $this->pdo->prepare('INSERT INTO kitchen_tickets (order_id, ticket_no, status, priority, sent_at) VALUES (?, ?, ?, ?, NOW())')->execute([$orderId, $ticketNo, 'queued', 5]);
            $this->pdo->commit();
            return ['ok' => true, 'order_id' => (int)$orderId, 'ticket_no' => $ticketNo];
        } catch (Exception $ex) {
            $this->pdo->rollBack();
            return ['ok' => false, 'error' => $ex->getMessage()];
        }
    }

    public function kitchenTickets() {
        $stmt = $this->pdo->prepare('SELECT kt.ticket_id, kt.ticket_no, kt.status, kt.priority, kt.sent_at, kt.ready_at, kt.served_at, o.order_id, o.guest_id, o.table_no, o.status AS order_status, o.kot_status, o.subtotal, o.total_amount FROM kitchen_tickets kt JOIN orders o ON o.order_id = kt.order_id WHERE kt.status IN ("queued","preparing","served") ORDER BY kt.sent_at DESC, kt.ticket_id DESC');
        $stmt->execute();
        $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $orderIds = array_values(array_unique(array_map(static fn (array $row): int => (int)($row['order_id'] ?? 0), $tickets)));
        $itemsByOrder = [];

        if ($orderIds) {
            $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
            $itemsStmt = $this->pdo->prepare('SELECT oi.order_id,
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
            foreach ($itemsStmt->fetchAll(PDO::FETCH_ASSOC) as $itemRow) {
                $itemsByOrder[(int)$itemRow['order_id']] = $itemRow;
            }
        }

        foreach ($tickets as &$ticket) {
            $summary = $itemsByOrder[(int)($ticket['order_id'] ?? 0)] ?? null;
            $ticket['items_count'] = (int)($summary['items_count'] ?? 0);
            $ticket['item_preview'] = (string)($summary['item_preview'] ?? 'No items');
            $ticket['order_total'] = (float)($summary['order_total'] ?? ($ticket['total_amount'] ?? 0));
            $ticket['status'] = strtolower((string)($ticket['status'] ?? 'pending'));
            $ticket['ticket_status'] = $ticket['status'];
        }
        unset($ticket);

        return ['ok' => true, 'tickets' => $tickets];
    }

    public function updateTicketStatus(array $payload) {
        $ticketNo = (string)($payload['ticketNo'] ?? $payload['ticket_no'] ?? '');
        $status = strtolower(trim((string)($payload['status'] ?? '')));
        if ($ticketNo === '') {
            return ['ok' => false, 'error' => 'missing ticket number'];
        }
        $allowed = ['queued','preparing','served'];
        if (!in_array($status, $allowed)) return ['ok'=>false,'error'=>'invalid status'];
        $stmt = $this->pdo->prepare('UPDATE kitchen_tickets SET status = ?, ready_at = CASE WHEN ? = "preparing" THEN COALESCE(ready_at, NOW()) ELSE ready_at END, served_at = CASE WHEN ? = "served" THEN NOW() ELSE served_at END WHERE ticket_no = ?');
        $stmt->execute([$status, $status, $status, $ticketNo]);
        if ($status === 'served') {
            $orderStmt = $this->pdo->prepare('UPDATE orders o JOIN kitchen_tickets kt ON kt.order_id = o.order_id SET o.kot_status = "served", o.status = "processed" WHERE kt.ticket_no = ?');
            $orderStmt->execute([$ticketNo]);
        } elseif ($status === 'preparing') {
            $orderStmt = $this->pdo->prepare('UPDATE orders o JOIN kitchen_tickets kt ON kt.order_id = o.order_id SET o.kot_status = "preparing" WHERE kt.ticket_no = ?');
            $orderStmt->execute([$ticketNo]);
        }
        return ['ok' => true, 'ticket_no' => $ticketNo, 'status' => $status];
    }
}
