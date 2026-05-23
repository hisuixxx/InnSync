<?php
// SSE stream for Emelda's InnSync (alternate filename to avoid overwriting existing stream.php)
require_once __DIR__ . '/bootstrap.php';
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');

$action = $_GET['action'] ?? '';
set_time_limit(0);
$pdo = get_pdo(); // bootstrap should provide PDO instance

while (true) {
    try {
        if ($action === 'kitchen') {
            $stmt = $pdo->prepare('SELECT kt.ticket_id, kt.ticket_no, kt.status, kt.priority, kt.sent_at, kt.ready_at, kt.served_at, o.order_id, o.table_no FROM kitchen_tickets kt JOIN orders o ON o.order_id = kt.order_id WHERE kt.status IN ("queued","preparing") ORDER BY kt.sent_at ASC');
            $stmt->execute();
            $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $payload = json_encode(['tickets' => $tickets]);
            echo "event: kitchen\n";
            echo "data: {$payload}\n\n";
        } elseif ($action === 'availability') {
            $stmt = $pdo->prepare('SELECT id, room_number, status FROM rooms');
            $stmt->execute();
            $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo "event: availability\n";
            echo 'data: ' . json_encode(['rooms' => $rooms]) . "\n\n";
        }
        ob_flush();
        flush();
        sleep(3);
    } catch (Exception $e) {
        // On error, send a keep-alive comment
        echo ": ping\n\n";
        ob_flush();
        flush();
        sleep(5);
    }
}

?>