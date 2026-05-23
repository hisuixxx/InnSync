<?php
// HmsController skeleton: rooms and reservations
class HmsController {
    protected $pdo;
    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    public function listRooms($filters = []) {
        $sql = 'SELECT r.room_id, r.room_number, r.status, rc.name AS category, r.capacity, r.rate AS base_price FROM rooms r JOIN room_categories rc ON rc.category_id = r.category_id WHERE 1=1';
        $params = [];
        if (!empty($filters['category_id'])) { $sql .= ' AND r.category_id = ?'; $params[] = $filters['category_id']; }
        if (!empty($filters['status'])) { $sql .= ' AND r.status = ?'; $params[] = $filters['status']; }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return ['ok' => true, 'rooms' => $stmt->fetchAll(PDO::FETCH_ASSOC)];
    }

    public function createReservation($payload) {
        // Basic validation and availability check
        $this->pdo->beginTransaction();
        try {
            // Create guest if needed
            $guestId = $payload['guest_id'] ?? null;
            if (!$guestId) {
                $gStmt = $this->pdo->prepare('INSERT INTO guests (first_name,last_name,email,phone) VALUES (?, ?, ?, ?)');
                $gStmt->execute([$payload['first_name'], $payload['last_name'], $payload['email'], $payload['phone']]);
                $guestId = $this->pdo->lastInsertId();
            }
            $stmt = $this->pdo->prepare('INSERT INTO reservations (guest_id, reserved_by, status, checkin_date, checkout_date, num_guests, special_requests) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$guestId, $payload['reserved_by'] ?? null, 'pending', $payload['checkin_date'], $payload['checkout_date'], $payload['num_guests'] ?? 1, $payload['special_requests'] ?? null]);
            $resvId = $this->pdo->lastInsertId();
            // Assign rooms (simple algorithm: pick first available up to num rooms)
            $selectedRoomId = $payload['room_id'] ?? $payload['roomId'] ?? null;
            $selectedRoomNumber = $payload['room_number'] ?? $payload['roomNumber'] ?? null;

            if (!$selectedRoomId && !$selectedRoomNumber) {
                throw new Exception('Room selection is required');
            }

            $roomLookup = $this->pdo->prepare('SELECT room_id, category_id, rate FROM rooms WHERE room_id = ? OR room_number = ? LIMIT 1');
            $roomLookup->execute([$selectedRoomId ?: 0, $selectedRoomNumber ?: '']);
            $roomRow = $roomLookup->fetch(PDO::FETCH_ASSOC);
            if (!$roomRow) {
                throw new Exception('Selected room could not be found');
            }

            $checkIn = $payload['checkin_date'] ?? $payload['checkIn'] ?? null;
            $checkOut = $payload['checkout_date'] ?? $payload['checkOut'] ?? null;
            $rooms = $this->findAvailableRooms($roomRow['category_id'], $checkIn, $checkOut);
            if (empty($rooms)) throw new Exception('No rooms available');
            $assignStmt = $this->pdo->prepare('INSERT INTO reservation_rooms (reservation_id, room_id, price) VALUES (?, ?, ?)');
            foreach ($rooms as $r) {
                $assignStmt->execute([$resvId, $r['room_id'], $r['base_price']]);
            }
            $this->pdo->commit();
            return ['ok' => true, 'reservation_id' => $resvId];
        } catch (Exception $ex) {
            $this->pdo->rollBack();
            return ['ok' => false, 'error' => $ex->getMessage()];
        }
    }

    protected function findAvailableRooms($categoryId, $checkin, $checkout) {
        $sql = "SELECT r.room_id, r.rate AS base_price FROM rooms r JOIN room_categories rc ON rc.category_id = r.category_id WHERE r.category_id = ? AND r.room_id NOT IN (SELECT rr.room_id FROM reservation_rooms rr JOIN reservations res ON res.reservation_id = rr.reservation_id WHERE NOT (res.checkout_date <= ? OR res.checkin_date >= ?) AND res.status IN ('pending','accepted','paid')) LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$categoryId, $checkin, $checkout]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
