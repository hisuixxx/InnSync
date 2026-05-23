<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$user = require_auth();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'GET' && $action === 'invoice') {
    require_permission($user, 'billing.manage');

    $invoiceId = to_int($_GET['invoiceId'] ?? null);
    if ($invoiceId === null) {
        fail('billing', 'invoice', 'failed', 'invoiceId is required.', [], 422);
    }

    $invoiceStmt = db()->prepare('SELECT i.*, u.name AS guest_name
                                  FROM invoices i
                                  LEFT JOIN guests g ON g.guest_id = i.guest_id
                                  LEFT JOIN users u ON u.user_id = g.user_id
                                  WHERE i.invoice_id = :invoice_id');
    $invoiceStmt->execute([':invoice_id' => $invoiceId]);
    $invoice = $invoiceStmt->fetch();

    if (!$invoice) {
        fail('billing', 'invoice', 'failed', 'Invoice not found.', [], 404);
    }

    $lineTypeExpr = db_column_exists('invoice_items', 'line_type') ? 'line_type' : '"ITEM" AS line_type';
    $itemsStmt = db()->prepare('SELECT invoice_item_id, ' . $lineTypeExpr . ', description, quantity, unit_price, line_total
                                FROM invoice_items
                                WHERE invoice_id = :invoice_id');
    $itemsStmt->execute([':invoice_id' => $invoiceId]);

    $paymentsStmt = db()->prepare('SELECT transaction_id, amount, payment_method, provider_reference, status, paid_at
                                   FROM payment_transactions
                                   WHERE invoice_id = :invoice_id
                                   ORDER BY paid_at DESC');
    $paymentsStmt->execute([':invoice_id' => $invoiceId]);
    $payments = $paymentsStmt->fetchAll();

    $paidTotal = 0.0;
    foreach ($payments as $paymentRow) {
        if (strtolower((string)($paymentRow['status'] ?? '')) === 'paid') {
            $paidTotal += (float)($paymentRow['amount'] ?? 0);
        }
    }
    $grandTotal = (float)$invoice['grand_total'];
    $balance = max(0, $grandTotal - $paidTotal);

    ok('billing', 'invoice', 'confirmed', 'Invoice loaded.', [
        'invoice' => [
            'invoiceId' => (int)$invoice['invoice_id'],
            'invoiceNo' => $invoice['invoice_no'],
            'invoiceDate' => $invoice['invoice_date'],
            'reservationId' => to_int($invoice['reservation_id'] ?? null),
            'status' => $invoice['status'],
            'guestName' => $invoice['guest_name'],
            'breakdown' => [
                'subtotal' => (float)$invoice['subtotal'],
                'tax' => (float)$invoice['tax_amount'],
                'serviceCharge' => (float)$invoice['service_charge'],
                'discount' => (float)$invoice['discount_amount'],
                'grandTotal' => $grandTotal,
                'paidTotal' => $paidTotal,
                'balance' => $balance,
            ],
            'items' => $itemsStmt->fetchAll(),
            'payments' => $payments,
        ],
    ]);
}

if ($method === 'GET' && $action === 'latest.invoice') {
    require_permission($user, 'billing.manage');

    $invoiceStmt = db()->query('SELECT i.*, u.name AS guest_name
                                FROM invoices i
                                LEFT JOIN guests g ON g.guest_id = i.guest_id
                                LEFT JOIN users u ON u.user_id = g.user_id
                                ORDER BY i.invoice_date DESC, i.invoice_id DESC
                                LIMIT 1');
    $invoice = $invoiceStmt ? $invoiceStmt->fetch() : false;

    if (!$invoice) {
        ok('billing', 'latest.invoice', 'confirmed', 'No invoices found.', [
            'invoice' => null,
        ]);
    }

    $lineTypeExpr = db_column_exists('invoice_items', 'line_type') ? 'line_type' : '"ITEM" AS line_type';
    $itemsStmt = db()->prepare('SELECT invoice_item_id, ' . $lineTypeExpr . ', description, quantity, unit_price, line_total
                                FROM invoice_items
                                WHERE invoice_id = :invoice_id');
    $itemsStmt->execute([':invoice_id' => (int)$invoice['invoice_id']]);

    $paymentsStmt = db()->prepare('SELECT transaction_id, amount, payment_method, provider_reference, status, paid_at
                                   FROM payment_transactions
                                   WHERE invoice_id = :invoice_id
                                   ORDER BY paid_at DESC');
    $paymentsStmt->execute([':invoice_id' => (int)$invoice['invoice_id']]);
    $payments = $paymentsStmt->fetchAll();

    $paidTotal = 0.0;
    foreach ($payments as $paymentRow) {
        if (strtolower((string)($paymentRow['status'] ?? '')) === 'paid') {
            $paidTotal += (float)($paymentRow['amount'] ?? 0);
        }
    }
    $grandTotal = (float)$invoice['grand_total'];
    $balance = max(0, $grandTotal - $paidTotal);

    ok('billing', 'latest.invoice', 'confirmed', 'Latest invoice loaded.', [
        'invoice' => [
            'invoiceId' => (int)$invoice['invoice_id'],
            'invoiceNo' => $invoice['invoice_no'],
            'invoiceDate' => $invoice['invoice_date'],
            'reservationId' => to_int($invoice['reservation_id'] ?? null),
            'status' => $invoice['status'],
            'guestName' => $invoice['guest_name'],
            'breakdown' => [
                'subtotal' => (float)$invoice['subtotal'],
                'tax' => (float)$invoice['tax_amount'],
                'serviceCharge' => (float)$invoice['service_charge'],
                'discount' => (float)$invoice['discount_amount'],
                'grandTotal' => $grandTotal,
                'paidTotal' => $paidTotal,
                'balance' => $balance,
            ],
            'items' => $itemsStmt->fetchAll(),
            'payments' => $payments,
        ],
    ]);
}

if ($method === 'POST' && $action === 'payment.record') {
    require_permission($user, 'billing.manage');
    $payload = body_json();

    $errors = require_fields($payload, ['invoiceId', 'amount', 'method']);
    if ($errors) {
        fail('billing', 'payment.record', 'failed', 'Validation failed.', $errors, 422);
    }

    $invoiceId = to_int($payload['invoiceId']);
    $amount = (float)$payload['amount'];
    $methodName = strtolower((string)$payload['method']);

    $allowedMethods = ['cash', 'card', 'digital_wallet'];
    if (!in_array($methodName, $allowedMethods, true)) {
        fail('billing', 'payment.record', 'failed', 'Unsupported payment method.', [], 422);
    }
    if ($amount <= 0) {
        fail('billing', 'payment.record', 'failed', 'Amount must be greater than zero.', [], 422);
    }

    $invoiceStmt = db()->prepare('SELECT invoice_id, reservation_id, grand_total FROM invoices WHERE invoice_id = :invoice_id');
    $invoiceStmt->execute([':invoice_id' => $invoiceId]);
    $invoice = $invoiceStmt->fetch();
    if (!$invoice) {
        fail('billing', 'payment.record', 'failed', 'Invoice not found.', [], 404);
    }

    $insert = db()->prepare('INSERT INTO payment_transactions (invoice_id, reservation_id, amount, payment_method, provider_reference, status, created_by)
                             VALUES (:invoice_id, :reservation_id, :amount, :payment_method, :provider_reference, "paid", :created_by)');
    $insert->execute([
        ':invoice_id' => $invoiceId,
        ':reservation_id' => $invoice['reservation_id'],
        ':amount' => $amount,
        ':payment_method' => $methodName,
        ':provider_reference' => (string)($payload['reference'] ?? ''),
        ':created_by' => (int)$user['user_id'],
    ]);
    $transactionId = (int)db()->lastInsertId();

    $sumStmt = db()->prepare('SELECT IFNULL(SUM(amount), 0) AS paid_total FROM payment_transactions WHERE invoice_id = :invoice_id AND status = "paid"');
    $sumStmt->execute([':invoice_id' => $invoiceId]);
    $paidTotal = (float)($sumStmt->fetch()['paid_total'] ?? 0);
    $grandTotal = (float)$invoice['grand_total'];
    $balance = max(0, $grandTotal - $paidTotal);

    $newStatus = 'partial';
    if ($balance <= 0.00001) {
        $newStatus = 'paid';
    }

    $updateInvoice = db()->prepare('UPDATE invoices SET status = :status WHERE invoice_id = :invoice_id');
    $updateInvoice->execute([
        ':status' => $newStatus,
        ':invoice_id' => $invoiceId,
    ]);

    audit_log((int)$user['user_id'], 'PAYMENT_RECORD', 'billing', 'invoice', $invoiceId, ['amount' => $amount, 'method' => $methodName]);

    ok('billing', 'payment.record', 'confirmed', 'Payment recorded.', [
        'transactionId' => $transactionId,
        'invoiceId' => $invoiceId,
        'paidTotal' => $paidTotal,
        'grandTotal' => $grandTotal,
        'balance' => $balance,
        'status' => $newStatus,
    ]);
}

if ($method === 'GET' && $action === 'recent.transactions') {
    $role = strtolower((string)($user['role'] ?? ''));
    if (!in_array($role, ['admin', 'staff', 'front_desk', 'cashier'], true)) {
        require_permission($user, 'billing.manage');
    }

    $limit = (int)($_GET['limit'] ?? 20);
    $limit = max(5, min($limit, 100));

    $sql = 'SELECT pt.transaction_id,
                   pt.invoice_id,
                   pt.reservation_id,
                   pt.amount,
                   pt.payment_method,
                   pt.status,
                   pt.paid_at,
                                     pt.provider_reference,
                   i.invoice_no,
                   i.status AS invoice_status,
                   COALESCE(u.name, "Walk-in") AS guest_name,
                   CASE
                                         WHEN pt.provider_reference LIKE "CASHIER-CHECKOUT-%" THEN "restaurant"
                                         WHEN pt.provider_reference LIKE "GUEST-CHECKOUT-%" THEN "restaurant"
                                         WHEN pt.reservation_id IS NOT NULL THEN "room"
                     WHEN o.order_id IS NOT NULL THEN "restaurant"
                     ELSE "restaurant"
                   END AS transaction_type,
                   o.table_no,
                   o.order_id
            FROM payment_transactions pt
            LEFT JOIN invoices i ON i.invoice_id = pt.invoice_id
            LEFT JOIN guests g ON g.guest_id = i.guest_id
            LEFT JOIN users u ON u.user_id = g.user_id
            LEFT JOIN orders o ON o.reservation_id IS NULL AND o.total_amount = pt.amount
                                  AND ABS(TIMESTAMPDIFF(SECOND, o.order_date, pt.paid_at)) < 10
            ORDER BY pt.paid_at DESC
            LIMIT :limit';

    $stmt = db()->prepare($sql);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    ok('billing', 'recent.transactions', 'confirmed', 'Recent transactions loaded.', [
        'rows' => $stmt->fetchAll(),
    ]);
}

fail('billing', 'billing_route', 'failed', 'Unsupported billing endpoint.', [], 404);
