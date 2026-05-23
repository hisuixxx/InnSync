<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/pdf.php';

$user = require_auth();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method !== 'GET') {
    fail('reporting', 'print', 'failed', 'Only GET is allowed.', [], 405);
}

if ($action === 'invoice.pdf') {
    require_permission($user, 'billing.manage');
    $invoiceId = to_int($_GET['invoiceId'] ?? null);
    if ($invoiceId === null) {
        fail('billing', 'invoice.pdf', 'failed', 'invoiceId is required.', [], 422);
    }

    $invoiceStmt = db()->prepare('SELECT i.*, u.name AS guest_name
                                  FROM invoices i
                                  LEFT JOIN guests g ON g.guest_id = i.guest_id
                                  LEFT JOIN users u ON u.user_id = g.user_id
                                  WHERE i.invoice_id = :invoice_id');
    $invoiceStmt->execute([':invoice_id' => $invoiceId]);
    $invoice = $invoiceStmt->fetch();
    if (!$invoice) {
        fail('billing', 'invoice.pdf', 'failed', 'Invoice not found.', [], 404);
    }

    $lineTypeExpr = db_column_exists('invoice_items', 'line_type') ? 'line_type' : '"ITEM" AS line_type';
    $itemsStmt = db()->prepare('SELECT ' . $lineTypeExpr . ', description, quantity, unit_price, line_total
                                FROM invoice_items WHERE invoice_id = :invoice_id');
    $itemsStmt->execute([':invoice_id' => $invoiceId]);
    $items = $itemsStmt->fetchAll();

    $lines = [
        'Invoice No: ' . (string)$invoice['invoice_no'],
        'Date: ' . (string)$invoice['invoice_date'],
        'Guest: ' . (string)($invoice['guest_name'] ?? '-'),
        'Status: ' . (string)$invoice['status'],
        '----------------------------------------',
    ];

    foreach ($items as $item) {
        $lines[] = sprintf(
            '%s x%s @ %.2f = %.2f',
            (string)$item['description'],
            (string)$item['quantity'],
            (float)$item['unit_price'],
            (float)$item['line_total']
        );
    }

    $lines[] = '----------------------------------------';
    $lines[] = sprintf('Subtotal: %.2f', (float)$invoice['subtotal']);
    $lines[] = sprintf('Tax: %.2f', (float)$invoice['tax_amount']);
    $lines[] = sprintf('Service Charge: %.2f', (float)$invoice['service_charge']);
    $lines[] = sprintf('Discount: %.2f', (float)$invoice['discount_amount']);
    $lines[] = sprintf('Grand Total: %.2f', (float)$invoice['grand_total']);

    audit_log((int)$user['user_id'], 'INVOICE_PDF_PRINT', 'billing', 'invoice', $invoiceId);
    pdf_stream_lines('invoice_' . $invoiceId . '.pdf', 'InnSync Invoice', $lines);
}

if ($action === 'receipt.pdf') {
    require_permission($user, 'billing.manage');
    $transactionId = to_int($_GET['transactionId'] ?? null);
    if ($transactionId === null) {
        fail('billing', 'receipt.pdf', 'failed', 'transactionId is required.', [], 422);
    }

    $txnStmt = db()->prepare('SELECT pt.*, i.invoice_no, u.name AS cashier_name
                              FROM payment_transactions pt
                              LEFT JOIN invoices i ON i.invoice_id = pt.invoice_id
                              LEFT JOIN users u ON u.user_id = pt.created_by
                              WHERE pt.transaction_id = :transaction_id');
    $txnStmt->execute([':transaction_id' => $transactionId]);
    $txn = $txnStmt->fetch();
    if (!$txn) {
        fail('billing', 'receipt.pdf', 'failed', 'Transaction not found.', [], 404);
    }

    $lines = [
        'Receipt No: TXN-' . (string)$txn['transaction_id'],
        'Invoice No: ' . (string)($txn['invoice_no'] ?? '-'),
        'Date: ' . (string)$txn['paid_at'],
        'Payment Method: ' . (string)$txn['payment_method'],
        'Amount Paid: ' . number_format((float)$txn['amount'], 2, '.', ''),
        'Status: ' . (string)$txn['status'],
        'Cashier: ' . (string)($txn['cashier_name'] ?? '-'),
    ];

    audit_log((int)$user['user_id'], 'RECEIPT_PDF_PRINT', 'billing', 'payment_transaction', $transactionId);
    pdf_stream_lines('receipt_' . $transactionId . '.pdf', 'InnSync Payment Receipt', $lines);
}

if ($action === 'pos.receipt.pdf') {
    require_permission($user, 'billing.manage');
    $requestId = to_int($_GET['requestId'] ?? null);
    if ($requestId === null) {
        fail('billing', 'pos.receipt.pdf', 'failed', 'requestId is required.', [], 422);
    }

    $detailsExpr = audit_details_select_expr('a');

    $stmt = db()->prepare("SELECT a.action, a.entity_id, a.created_at, $detailsExpr AS details_json, COALESCE(u.name, 'System') AS cashier_name
                           FROM audit_logs a
                           LEFT JOIN users u ON u.user_id = a.user_id
                           WHERE a.entity_id = :entity_id
                             AND a.action IN ('CASHIER_POS_REQUEST', 'CASHIER_CHECKOUT', 'GUEST_POS_REQUEST')
                           ORDER BY a.log_id DESC
                           LIMIT 1");
    $stmt->execute([':entity_id' => $requestId]);
    $row = $stmt->fetch();

    if (!$row) {
        fail('billing', 'pos.receipt.pdf', 'failed', 'Receipt not found.', [], 404);
    }

    $details = [];
    $detailsRaw = $row['details_json'] ?? null;
    if (is_string($detailsRaw) && $detailsRaw !== '') {
        $decoded = json_decode($detailsRaw, true);
        if (is_array($decoded)) {
            $details = $decoded;
        }
    } elseif (is_array($detailsRaw)) {
        $details = $detailsRaw;
    }

    $items = is_array($details['items'] ?? null) ? $details['items'] : [];
    $guestName = (string)($details['guestName'] ?? 'Walk-in Customer');
    $guestEmail = (string)($details['guestEmail'] ?? '');
    $reservationLabel = (string)($details['reservationLabel'] ?? 'Walk-in');
    $lines = [
        'Receipt No: POS-' . (string)$requestId,
        'Date: ' . (string)($row['created_at'] ?? date('Y-m-d H:i:s')),
        'Bill To: ' . $guestName,
    ];

    if ($guestEmail !== '') {
        $lines[] = 'Email: ' . $guestEmail;
    }

    $lines[] = 'Ship To: ' . $reservationLabel;
    $lines[] = 'Cashier: ' . (string)($row['cashier_name'] ?? 'System');
    $lines[] = 'Source: ' . (string)$row['action'];
    $lines[] = '----------------------------------------';

    foreach ($items as $item) {
        $name = (string)($item['name'] ?? 'Item');
        $qty = (int)($item['quantity'] ?? 1);
        $unitPrice = (float)($item['unitPrice'] ?? 0);
        $lineTotal = $qty * $unitPrice;
        $lines[] = sprintf('%s x%s @ %.2f = %.2f', $name, $qty, $unitPrice, $lineTotal);
    }

    $lines[] = '----------------------------------------';
    $lines[] = sprintf('Subtotal: %.2f', array_reduce($items, static fn(float $sum, array $item): float => $sum + ((float)($item['unitPrice'] ?? 0) * (int)($item['quantity'] ?? 1)), 0.0));
    $lines[] = 'Tax: ' . number_format(max(0, (float)($details['tax'] ?? 0)), 2, '.', '');
    $lines[] = sprintf('Total: %.2f', (float)($details['total'] ?? 0));
    $notes = trim((string)($details['notes'] ?? ''));
    if ($notes !== '') {
        $lines[] = 'Notes: ' . $notes;
    }

    $lines[] = 'Payment Instructions: Pay at the cashier counter.';
    $lines[] = 'Terms: Keep this receipt for reference.';

    audit_log((int)$user['user_id'], 'POS_RECEIPT_PDF_PRINT', 'billing', 'pos_receipt', $requestId);
    pdf_stream_lines('pos_receipt_' . $requestId . '.pdf', 'InnSync POS Receipt', $lines);
}

fail('reporting', 'print', 'failed', 'Unsupported print endpoint.', [], 404);
