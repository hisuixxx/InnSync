<?php
// AdminController skeleton for analytics and management
class AdminController {
    protected $pdo;
    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    public function dailySales($days = 30) {
        $stmt = $this->pdo->prepare('SELECT DATE(p.created_at) as day, SUM(p.amount) as total FROM payments p WHERE p.created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY) GROUP BY DATE(p.created_at) ORDER BY day ASC');
        $stmt->execute([(int)$days]);
        return ['ok' => true, 'rows' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
    }

    public function occupancy($from, $to) {
        $stmt = $this->pdo->prepare('SELECT r.checkin_date, COUNT(DISTINCT rr.room_id) AS rooms_booked FROM reservations r JOIN reservation_rooms rr ON rr.reservation_id = r.id WHERE r.checkin_date BETWEEN ? AND ? GROUP BY r.checkin_date');
        $stmt->execute([$from, $to]);
        return ['ok' => true, 'rows' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
    }
}
