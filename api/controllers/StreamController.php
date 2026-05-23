<?php
// StreamController: wrapper to produce JSON snapshots for ajax clients (non-SSE)
class StreamController {
    protected $pdo;
    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    public function kitchen() {
        $stmt = $this->pdo->prepare('SELECT kt.ticket_id, kt.ticket_no, kt.status, kt.sent_at, kt.ready_at, kt.served_at, o.order_id, o.table_no FROM kitchen_tickets kt JOIN orders o ON o.order_id = kt.order_id WHERE kt.status IN ("queued","preparing") ORDER BY kt.sent_at ASC');
        $stmt->execute();
        return ['ok' => true, 'tickets' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
    }

    public function availability() {
        $stmt = $this->pdo->prepare('SELECT id, room_number, status FROM rooms');
        $stmt->execute();
        return ['ok' => true, 'rooms' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
    }
}
