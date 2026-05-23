<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/dispatcher.php';

$user = require_auth();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

function guest_profile_by_user_id(int $userId): ?array
{
    $guestStmt = db()->prepare('SELECT g.guest_id, g.contact_number, g.address, g.id_proof, u.user_id, u.name, u.email
                                FROM guests g
                                JOIN users u ON u.user_id = g.user_id
                                WHERE g.user_id = :user_id
                                LIMIT 1');
    $guestStmt->execute([':user_id' => $userId]);
    $guest = $guestStmt->fetch();
    return $guest ?: null;
}

if ($method === 'GET' && $action === 'guest.profile') {
    if (strtolower((string)$user['role']) !== 'guest') {
        fail('hotel', 'guest.profile', 'failed', 'Guest access only.', [], 403);
    }

    $guest = guest_profile_by_user_id((int)$user['user_id']);
    if (!$guest) {
        fail('hotel', 'guest.profile', 'failed', 'Guest profile not found.', [], 404);
    }

    ok('hotel', 'guest.profile', 'confirmed', 'Guest profile loaded.', [
        'guest' => [
            'guestId' => (int)$guest['guest_id'],
            'userId' => (int)$guest['user_id'],
            'name' => (string)$guest['name'],
            'email' => (string)$guest['email'],
            'contactNumber' => (string)($guest['contact_number'] ?? ''),
            'address' => (string)($guest['address'] ?? ''),
            'idProof' => (string)($guest['id_proof'] ?? ''),
        ],
    ]);
}

if ($method === 'GET' && $action === 'guest.services.list') {
    if (strtolower((string)$user['role']) !== 'guest') {
        fail('hotel', 'guest.services.list', 'failed', 'Guest access only.', [], 403);
    }

    // Include image_url if available in the services table
    $stmt = db()->query('SELECT service_id, name, description, price, is_active, COALESCE(image_url, "") AS image_url FROM services WHERE is_active = 1 ORDER BY name ASC');
    $rows = array_map(static function (array $row): array {
        return [
            'serviceId' => (int)$row['service_id'],
            'name' => (string)$row['name'],
            'description' => (string)($row['description'] ?? ''),
            'price' => (float)($row['price'] ?? 0),
            'isActive' => (int)($row['is_active'] ?? 1),
            'imageUrl' => (string)($row['image_url'] ?? ''),
        ];
    }, $stmt->fetchAll(PDO::FETCH_ASSOC));

    ok('hotel', 'guest.services.list', 'confirmed', 'Guest services loaded.', [
        'rows' => $rows,
    ]);
}

if ($method === 'GET' && $action === 'guest.service.requests') {
    if (strtolower((string)$user['role']) !== 'guest') {
        fail('hotel', 'guest.service.requests', 'failed', 'Guest access only.', [], 403);
    }

    $guestStmt = db()->prepare('SELECT guest_id FROM guests WHERE user_id = :user_id LIMIT 1');
    $guestStmt->execute([':user_id' => (int)$user['user_id']]);
    $guestId = to_int($guestStmt->fetchColumn());
    if ($guestId === null) {
        fail('hotel', 'guest.service.requests', 'failed', 'Guest profile not found.', [], 404);
    }

    $limit = (int)($_GET['limit'] ?? 50);
    $limit = max(5, min($limit, 200));

    $sql = 'SELECT sr.request_id,
                   sr.request_date,
                   sr.status,
                   sr.notes,
                   s.name AS service_name,
                   s.price AS service_price,
                   COALESCE(res.reservation_code, CONCAT("RES-", res.reservation_id)) AS reservation_code,
                   res.check_in,
                   res.check_out
            FROM service_requests sr
            JOIN services s ON s.service_id = sr.service_id
            LEFT JOIN reservations res ON res.reservation_id = sr.reservation_id
            WHERE sr.guest_id = :guest_id
            ORDER BY sr.request_id DESC
            LIMIT :limit';

    $stmt = db()->prepare($sql);
    $stmt->bindValue(':guest_id', $guestId, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    $rows = array_map(static function (array $row): array {
        return [
            'requestId' => (int)$row['request_id'],
            'requestDate' => $row['request_date'] ?? null,
            'status' => strtolower((string)($row['status'] ?? 'pending')),
            'notes' => (string)($row['notes'] ?? ''),
            'serviceName' => (string)($row['service_name'] ?? ''),
            'servicePrice' => (float)($row['service_price'] ?? 0),
            'reservationCode' => (string)($row['reservation_code'] ?? ''),
            'checkIn' => $row['check_in'] ?? null,
            'checkOut' => $row['check_out'] ?? null,
        ];
    }, $stmt->fetchAll(PDO::FETCH_ASSOC));

    ok('hotel', 'guest.service.requests', 'confirmed', 'Guest service requests loaded.', [
        'rows' => $rows,
    ]);
}

if ($method === 'POST' && $action === 'guest.service.request') {
    if (strtolower((string)$user['role']) !== 'guest') {
        fail('hotel', 'guest.service.request', 'failed', 'Guest access only.', [], 403);
    }

    $payload = body_json();
    $errors = require_fields($payload, ['serviceId']);
    if ($errors) {
        fail('hotel', 'guest.service.request', 'failed', 'Validation failed.', $errors, 422);
    }

    $serviceId = to_int($payload['serviceId'] ?? null);
    $notes = trim((string)($payload['notes'] ?? ''));
    if ($serviceId === null) {
        fail('hotel', 'guest.service.request', 'failed', 'Invalid serviceId.', [], 422);
    }

    $guestStmt = db()->prepare('SELECT guest_id FROM guests WHERE user_id = :user_id LIMIT 1');
    $guestStmt->execute([':user_id' => (int)$user['user_id']]);
    $guestId = to_int($guestStmt->fetchColumn());
    if ($guestId === null) {
        fail('hotel', 'guest.service.request', 'failed', 'Guest profile not found.', [], 404);
    }

    $serviceStmt = db()->prepare('SELECT service_id, name, price FROM services WHERE service_id = :service_id AND is_active = 1 LIMIT 1');
    $serviceStmt->execute([':service_id' => $serviceId]);
    $service = $serviceStmt->fetch(PDO::FETCH_ASSOC);
    if (!$service) {
        fail('hotel', 'guest.service.request', 'failed', 'Service not available.', [], 404);
    }

    $reservationStmt = db()->prepare('SELECT reservation_id, reservation_code FROM reservations WHERE guest_id = :guest_id AND status IN ("checked_in", "paid", "completed") AND deleted_at IS NULL ORDER BY reservation_id DESC LIMIT 1');
    $reservationStmt->execute([':guest_id' => $guestId]);
    $reservation = $reservationStmt->fetch(PDO::FETCH_ASSOC);
    if (!$reservation) {
        fail('hotel', 'guest.service.request', 'failed', 'Service requests are available after your booking is approved.', [], 422);
    }

    $insert = db()->prepare('INSERT INTO service_requests (service_id, reservation_id, guest_id, request_date, status, notes, created_at) VALUES (:service_id, :reservation_id, :guest_id, NOW(), "pending", :notes, NOW())');
    $insert->execute([
        ':service_id' => $serviceId,
        ':reservation_id' => (int)$reservation['reservation_id'],
        ':guest_id' => $guestId,
        ':notes' => $notes !== '' ? $notes : null,
    ]);
    $requestId = (int)db()->lastInsertId();

    audit_log((int)$user['user_id'], 'GUEST_SERVICE_REQUEST', 'hotel', 'service_request', $requestId, [
        'serviceId' => $serviceId,
        'serviceName' => (string)$service['name'],
        'reservationId' => (int)$reservation['reservation_id'],
        'notes' => $notes,
    ]);

    ok('hotel', 'guest.service.request', 'confirmed', 'Service request submitted.', [
        'requestId' => $requestId,
        'serviceId' => $serviceId,
        'serviceName' => (string)$service['name'],
        'reservationId' => (int)$reservation['reservation_id'],
    ], [], 201);
}

// ── Admin: Services management ──────────────────────────────────────────────
if ($method === 'GET' && $action === 'services.list') {
    require_permission($user, 'services.manage');

    $hasImageUrl = db_column_exists('services', 'image_url');
    $imageExpr = $hasImageUrl ? 'COALESCE(image_url, "") AS image_url' : '"" AS image_url';
    $stmt = db()->query('SELECT service_id, name, description, price, is_active, ' . $imageExpr . ' FROM services ORDER BY name ASC');
    $rows = array_map(static function (array $row): array {
        return [
            'serviceId' => (int)$row['service_id'],
            'name' => (string)$row['name'],
            'description' => (string)($row['description'] ?? ''),
            'price' => (float)($row['price'] ?? 0),
            'isActive' => (int)($row['is_active'] ?? 1),
            'imageUrl' => (string)($row['image_url'] ?? ''),
        ];
    }, $stmt->fetchAll(PDO::FETCH_ASSOC));

    ok('hotel', 'services.list', 'ok', 'Services loaded.', ['rows' => $rows]);
}

if ($method === 'POST' && $action === 'services.create') {
    require_permission($user, 'services.manage');
    $payload = body_json();
    $errors = require_fields($payload, ['name']);
    if ($errors) fail('hotel', 'services.create', 'failed', 'Validation failed.', $errors, 422);

    $name = trim((string)($payload['name'] ?? ''));
    $desc = trim((string)($payload['description'] ?? ''));
    $price = is_numeric($payload['price'] ?? null) ? (float)$payload['price'] : 0.0;

    $check = db()->prepare('SELECT service_id FROM services WHERE LOWER(name) = :lname LIMIT 1');
    $check->execute([':lname' => strtolower($name)]);
    if ($check->fetchColumn()) {
        fail('hotel', 'services.create', 'failed', 'Service with same name exists.', [], 409);
    }

    $hasImageUrl = db_column_exists('services', 'image_url');
    $image = isset($payload['imageUrl']) ? trim((string)$payload['imageUrl']) : '';
    if ($hasImageUrl) {
        $insert = db()->prepare('INSERT INTO services (`name`, `description`, `price`, `is_active`, `image_url`) VALUES (:name, :desc, :price, 1, :image)');
        $insert->execute([':name' => $name, ':desc' => $desc, ':price' => $price, ':image' => $image]);
    } else {
        $insert = db()->prepare('INSERT INTO services (`name`, `description`, `price`, `is_active`) VALUES (:name, :desc, :price, 1)');
        $insert->execute([':name' => $name, ':desc' => $desc, ':price' => $price]);
    }
    $id = (int)db()->lastInsertId();

    audit_log((int)$user['user_id'], 'SERVICE_CREATE', 'hotel', 'service', $id);
    ok('hotel', 'services.create', 'created', 'Service created.', ['serviceId' => $id]);
}

if ($method === 'POST' && $action === 'services.update') {
    require_permission($user, 'services.manage');
    $payload = body_json();
    $errors = require_fields($payload, ['serviceId']);
    if ($errors) fail('hotel', 'services.update', 'failed', 'Validation failed.', $errors, 422);

    $sid = to_int($payload['serviceId']);
    if ($sid === null) fail('hotel', 'services.update', 'failed', 'Invalid serviceId.', [], 422);

    $name = isset($payload['name']) ? trim((string)$payload['name']) : null;
    $desc = isset($payload['description']) ? trim((string)$payload['description']) : null;
    $price = isset($payload['price']) && is_numeric($payload['price']) ? (float)$payload['price'] : null;
    $isActive = isset($payload['isActive']) ? (int)$payload['isActive'] : null;

    $parts = [];
    $params = [':sid' => $sid];
    if ($name !== null) { $parts[] = 'name = :name'; $params[':name'] = $name; }
    if ($desc !== null) { $parts[] = 'description = :desc'; $params[':desc'] = $desc; }
    if ($price !== null) { $parts[] = 'price = :price'; $params[':price'] = $price; }
    if ($isActive !== null) { $parts[] = 'is_active = :ia'; $params[':ia'] = $isActive ? 1 : 0; }
        $hasImageUrl = db_column_exists('services', 'image_url');
        // allow updating image_url when present
        $image = isset($payload['imageUrl']) ? trim((string)$payload['imageUrl']) : null;
        if ($hasImageUrl && $image !== null) { $parts[] = 'image_url = :image'; $params[':image'] = $image; }

    if (empty($parts)) fail('hotel', 'services.update', 'failed', 'Nothing to update.', [], 400);

    $sql = 'UPDATE services SET ' . implode(', ', $parts) . ' WHERE service_id = :sid';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    audit_log((int)$user['user_id'], 'SERVICE_UPDATE', 'hotel', 'service', $sid);
    ok('hotel', 'services.update', 'ok', 'Service updated.', ['serviceId' => $sid]);
}

// ── Admin: Service requests management ──────────────────────────────────────
if ($method === 'GET' && $action === 'service_requests') {
    require_permission($user, 'service_requests.manage');

    $limit = (int)($_GET['limit'] ?? 200);
    $limit = max(10, min($limit, 1000));

    $sql = 'SELECT sr.request_id, sr.request_date, sr.status, sr.notes, sr.guest_id, sr.reservation_id, s.service_id, s.name AS service_name, u.name AS guest_name, u.email AS guest_email
            FROM service_requests sr
            JOIN services s ON s.service_id = sr.service_id
            JOIN guests g ON g.guest_id = sr.guest_id
            JOIN users u ON u.user_id = g.user_id
            ORDER BY sr.request_id DESC
            LIMIT :limit';
    $stmt = db()->prepare($sql);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    $rows = array_map(static function (array $row): array {
        return [
            'requestId' => (int)$row['request_id'],
            'requestDate' => $row['request_date'] ?? null,
            'status' => strtolower((string)($row['status'] ?? 'pending')),
            'notes' => (string)($row['notes'] ?? ''),
            'serviceId' => (int)$row['service_id'],
            'serviceName' => (string)($row['service_name'] ?? ''),
            'guestId' => (int)$row['guest_id'],
            'guestName' => (string)($row['guest_name'] ?? ''),
            'guestEmail' => (string)($row['guest_email'] ?? ''),
            'reservationId' => (int)($row['reservation_id'] ?? 0),
        ];
    }, $stmt->fetchAll(PDO::FETCH_ASSOC));

    ok('hotel', 'service_requests', 'ok', 'Service requests loaded.', ['rows' => $rows]);
}

if ($method === 'POST' && $action === 'service_request.update_status') {
    require_permission($user, 'service_requests.manage');
    $payload = body_json();
    $errors = require_fields($payload, ['requestId', 'status']);
    if ($errors) fail('hotel', 'service_request.update_status', 'failed', 'Validation failed.', $errors, 422);

    $rid = to_int($payload['requestId']);
    $status = strtolower(trim((string)$payload['status']));
    $allowed = ['approved', 'in_progress', 'completed', 'rejected', 'cancelled'];
    if ($rid === null || !in_array($status, $allowed, true)) {
        fail('hotel', 'service_request.update_status', 'failed', 'Invalid input.', [], 422);
    }

    $stmt = db()->prepare('UPDATE service_requests SET status = :status, updated_at = NOW() WHERE request_id = :rid');
    $stmt->execute([':status' => $status, ':rid' => $rid]);

    if ($stmt->rowCount() === 0) fail('hotel', 'service_request.update_status', 'failed', 'Request not found.', [], 404);

    audit_log((int)$user['user_id'], 'SERVICE_REQUEST_STATUS_UPDATE', 'hotel', 'service_request', $rid);
    ok('hotel', 'service_request.update_status', 'ok', 'Service request status updated.', ['requestId' => $rid, 'status' => $status]);
}

if ($method === 'POST' && $action === 'guest.profile.update') {
    if (strtolower((string)$user['role']) !== 'guest') {
        fail('hotel', 'guest.profile.update', 'failed', 'Guest access only.', [], 403);
    }

    $payload = body_json();

    $name = trim((string)($payload['name'] ?? ''));
    $email = strtolower(trim((string)($payload['email'] ?? '')));
    $contactNumber = trim((string)($payload['contactNumber'] ?? ''));
    $address = trim((string)($payload['address'] ?? ''));

    if ($name === '' || $email === '') {
        fail('hotel', 'guest.profile.update', 'failed', 'Name and email are required.', [], 422);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        fail('hotel', 'guest.profile.update', 'failed', 'Invalid email format.', [], 422);
    }

    $emailCheck = db()->prepare('SELECT user_id FROM users WHERE email = :email AND user_id <> :user_id LIMIT 1');
    $emailCheck->execute([
        ':email' => $email,
        ':user_id' => (int)$user['user_id'],
    ]);
    if ($emailCheck->fetch()) {
        fail('hotel', 'guest.profile.update', 'failed', 'Email is already used by another account.', [], 409);
    }

    db()->beginTransaction();
    try {
        $nameParts = preg_split('/\s+/', trim($name), 2, PREG_SPLIT_NO_EMPTY) ?: [];
        $firstName = $nameParts[0] ?? $name;
        $lastName = $nameParts[1] ?? '';

        $userExists = db()->prepare('SELECT user_id FROM users WHERE user_id = :user_id LIMIT 1');
        $userExists->execute([':user_id' => (int)$user['user_id']]);
        if ($userExists->fetch()) {
            $updateUser = db()->prepare('UPDATE users
                                         SET name = :name,
                                             email = :email
                                         WHERE user_id = :user_id');
            $updateUser->execute([
                ':name' => $name,
                ':email' => $email,
                ':user_id' => (int)$user['user_id'],
            ]);
        } else {
            $insertUser = db()->prepare('INSERT INTO users (user_id, name, email, role, account_status, is_active)
                                         VALUES (:user_id, :name, :email, :role, :account_status, :is_active)');
            $insertUser->execute([
                ':user_id' => (int)$user['user_id'],
                ':name' => $name,
                ':email' => $email,
                ':role' => 'guest',
                ':account_status' => 'active',
                ':is_active' => 1,
            ]);
        }

        $guestExists = db()->prepare('SELECT guest_id FROM guests WHERE user_id = :user_id LIMIT 1');
        $guestExists->execute([':user_id' => (int)$user['user_id']]);
        if ($guestExists->fetch()) {
            $updateGuest = db()->prepare('UPDATE guests
                                          SET first_name = :first_name,
                                              last_name = :last_name,
                                              phone = :phone,
                                              contact_number = :contact_number,
                                              email = :email,
                                              address = :address
                                          WHERE user_id = :user_id');
            $updateGuest->execute([
                ':first_name' => $firstName,
                ':last_name' => $lastName,
                ':phone' => $contactNumber !== '' ? $contactNumber : null,
                ':contact_number' => $contactNumber !== '' ? $contactNumber : null,
                ':email' => $email,
                ':address' => $address !== '' ? $address : null,
                ':user_id' => (int)$user['user_id'],
            ]);
        } else {
            $insertGuest = db()->prepare('INSERT INTO guests (user_id, first_name, last_name, phone, contact_number, email, address)
                                          VALUES (:user_id, :first_name, :last_name, :phone, :contact_number, :email, :address)');
            $insertGuest->execute([
                ':user_id' => (int)$user['user_id'],
                ':first_name' => $firstName,
                ':last_name' => $lastName,
                ':phone' => $contactNumber !== '' ? $contactNumber : null,
                ':contact_number' => $contactNumber !== '' ? $contactNumber : null,
                ':email' => $email,
                ':address' => $address !== '' ? $address : null,
            ]);
        }

        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        throw $e;
    }

    audit_log((int)$user['user_id'], 'GUEST_PROFILE_UPDATE', 'hotel', 'guest', (int)$user['user_id']);

    ok('hotel', 'guest.profile.update', 'confirmed', 'Profile updated.', [
        'guest' => [
            'name' => $name,
            'email' => $email,
            'contactNumber' => $contactNumber,
            'address' => $address,
        ],
    ]);
}

if ($method === 'GET' && $action === 'guest.rooms.available') {
    if (strtolower((string)$user['role']) !== 'guest') {
        fail('hotel', 'guest.rooms.available', 'failed', 'Guest access only.', [], 403);
    }

    // Controller fallback: prefer HmsController->listRooms when available
    $ctrlRes = dispatch_to_controller('HmsController', 'listRooms', $_GET);
    if (is_array($ctrlRes) && isset($ctrlRes['rooms'])) {
        ok('hotel', 'guest.rooms.available', 'confirmed', 'Available rooms loaded (controller).', [
            'checkIn' => $_GET['checkIn'] ?? null,
            'checkOut' => $_GET['checkOut'] ?? null,
            'roomType' => $_GET['roomType'] ?? null,
            'rooms' => $ctrlRes['rooms'],
        ]);
        exit;
    }

    $checkIn = (string)($_GET['checkIn'] ?? '');
    $checkOut = (string)($_GET['checkOut'] ?? '');
    $roomType = trim((string)($_GET['roomType'] ?? ''));

    if ($checkIn === '' || $checkOut === '') {
        fail('hotel', 'guest.rooms.available', 'failed', 'checkIn and checkOut are required.', [], 422);
    }
    if ($checkOut <= $checkIn) {
        fail('hotel', 'guest.rooms.available', 'failed', 'checkOut must be later than checkIn.', [], 422);
    }

        $sql = 'SELECT r.room_id, r.room_number, r.room_type, r.price, r.capacity, r.status,
               r.category_id, r.rate_label, r.stay_time_label, r.is_air_conditioned,
               r.includes_breakfast, r.inclusions, r.room_description, r.image_url, r.additional_hour_rate,
                    rc.name AS category_name
                FROM rooms r
                LEFT JOIN room_categories rc ON rc.category_id = r.category_id
            WHERE r.deleted_at IS NULL
              AND r.room_id NOT IN (
                SELECT rr.room_id
                FROM reservation_rooms rr
                JOIN reservations res ON res.reservation_id = rr.reservation_id
                WHERE res.deleted_at IS NULL
                  AND res.status IN ("pending", "confirmed", "checked_in")
                  AND NOT (:check_out <= res.check_in OR :check_in >= res.check_out)
              )';

    $params = [
        ':check_in' => $checkIn,
        ':check_out' => $checkOut,
    ];

    if ($roomType !== '') {
        $sql .= ' AND r.room_type = :room_type ';
        $params[':room_type'] = $roomType;
    }

    $sql .= ' ORDER BY r.room_type ASC, CAST(r.room_number AS UNSIGNED) ASC, r.price ASC';
    $stmt = db()->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();

    ok('hotel', 'guest.rooms.available', 'confirmed', 'Available rooms loaded.', [
        'checkIn' => $checkIn,
        'checkOut' => $checkOut,
        'roomType' => $roomType,
        'rooms' => $stmt->fetchAll(),
    ]);
}

if ($method === 'POST' && $action === 'guest.booking.create') {
    if (strtolower((string)$user['role']) !== 'guest') {
        fail('hotel', 'guest.booking.create', 'failed', 'Guest access only.', [], 403);
    }

    $payload = body_json();
    $errors = require_fields($payload, ['checkIn', 'checkOut', 'roomId']);
    if ($errors) {
        fail('hotel', 'guest.booking.create', 'failed', 'Validation failed.', $errors, 422);
    }

    $guest = guest_profile_by_user_id((int)$user['user_id']);
    if (!$guest) {
        fail('hotel', 'guest.booking.create', 'failed', 'Guest profile not found.', [], 404);
    }

    $checkIn = (string)$payload['checkIn'];
    $checkOut = (string)$payload['checkOut'];
    $roomId = to_int($payload['roomId']);
    $roomNumber = trim((string)($payload['roomNumber'] ?? ''));
    $roomType = trim((string)($payload['roomType'] ?? ''));
    $roomPrice = (float)($payload['roomPrice'] ?? 0);
    $roomCapacity = max(1, to_int($payload['roomCapacity'] ?? 1) ?? 1);
    $adultCount = max(1, to_int($payload['adultCount'] ?? 1) ?? 1);
    $childCount = max(0, to_int($payload['childCount'] ?? 0) ?? 0);
    $specialRequests = trim((string)($payload['specialRequests'] ?? ''));
    $specialRequests = trim((string)($payload['specialRequests'] ?? ''));
    $specialRequests = trim((string)($payload['specialRequests'] ?? ''));
    $serviceType = trim((string)($payload['serviceType'] ?? ''));

    $serviceLabelMap = [
        'extra_bed' => 'Extra bed',
        'extra_pillow' => 'Extra pillow',
        'extra_blanket' => 'Extra blanket',
        'extra_towel' => 'Extra towel',
        'wake_up_call' => 'Wake-up call',
        'late_checkin_assistance' => 'Late check-in assistance',
    ];
    $servicePriceMap = [
        'extra_bed' => 250.00,
        'extra_pillow' => 50.00,
        'extra_blanket' => 50.00,
        'extra_towel' => 25.00,
        'wake_up_call' => 0.00,
        'late_checkin_assistance' => 100.00,
    ];
    $specialRequests = trim((string)($payload['specialRequests'] ?? ''));
    if ($serviceType !== '' && isset($serviceLabelMap[$serviceType])) {
        $serviceNote = sprintf('%s (%s)', $serviceLabelMap[$serviceType], number_format((float)$servicePriceMap[$serviceType], 2));
        $specialRequests = $specialRequests !== '' ? $specialRequests . ' | ' . $serviceNote : $serviceNote;
    }
    $specialRequests = trim((string)($payload['specialRequests'] ?? ''));
    $paymentMethod = trim((string)($payload['paymentMethod'] ?? ''));

    if ($roomId === null) {
        fail('hotel', 'guest.booking.create', 'failed', 'Invalid roomId.', [], 422);
    }
    if ($checkOut <= $checkIn) {
        fail('hotel', 'guest.booking.create', 'failed', 'checkOut must be later than checkIn.', [], 422);
    }

        $roomStmt = db()->prepare('SELECT room_id, category_id, room_number, room_type, price, capacity, status
                                                             FROM rooms
                                                             WHERE deleted_at IS NULL
                                                                 AND (
                                                                     room_id = :room_id
                                                                     OR room_number = :room_number
                                                                 )
                                                             LIMIT 1');
        $roomStmt->execute([
                ':room_id' => $roomId,
                ':room_number' => $roomNumber !== '' ? $roomNumber : (string)$roomId,
        ]);
        $roomRow = $roomStmt->fetch();
        if (!$roomRow) {
            if ($roomId === null || $roomNumber === '') {
                fail('hotel', 'guest.booking.create', 'failed', 'Selected room could not be found.', [], 404);
            }

            $provisionRoom = db()->prepare('INSERT INTO rooms (room_id, room_number, room_type, price, capacity, status)
                                            VALUES (:room_id, :room_number, :room_type, :price, :capacity, "available")
                                            ON DUPLICATE KEY UPDATE
                                              room_number = VALUES(room_number),
                                              room_type = VALUES(room_type),
                                              price = VALUES(price),
                                              capacity = VALUES(capacity)');
            $provisionRoom->execute([
                ':room_id' => $roomId,
                ':room_number' => $roomNumber,
                ':room_type' => $roomType !== '' ? $roomType : 'Guest Room',
                ':price' => $roomPrice > 0 ? $roomPrice : 0,
                ':capacity' => $roomCapacity,
            ]);

            $roomStmt->execute([
                ':room_id' => $roomId,
                ':room_number' => $roomNumber !== '' ? $roomNumber : (string)$roomId,
            ]);
            $roomRow = $roomStmt->fetch();
            if (!$roomRow) {
                fail('hotel', 'guest.booking.create', 'failed', 'Selected room could not be found.', [], 404);
            }
        }

    // ensure room is not already booked for the requested dates
    $conflictStmt = db()->prepare('SELECT COUNT(*) AS cnt
                                    FROM reservation_rooms rr
                                    JOIN reservations res ON res.reservation_id = rr.reservation_id
                                    WHERE rr.room_id = :room_id
                                      AND res.deleted_at IS NULL
                                      AND res.status IN ("pending", "confirmed", "checked_in")
                                      AND NOT (:check_out <= res.check_in OR :check_in >= res.check_out)
                                    LIMIT 1');
    $conflictStmt->execute([
        ':room_id' => $roomId,
        ':check_in' => $checkIn,
        ':check_out' => $checkOut,
    ]);
    $conflicts = (int)($conflictStmt->fetchColumn() ?? 0);
    if ($conflicts > 0) {
        fail('hotel', 'guest.booking.create', 'failed', 'Selected room is already booked for those dates.', [], 409);
    }

    db()->beginTransaction();
    try {
        $reservationCode = sprintf('RES-%s-%s', gmdate('YmdHis'), substr(bin2hex(random_bytes(4)), 0, 8));
        $roomRate = (float)($roomRow['price'] ?? $roomPrice ?? 0);
        $reservationTotal = round($roomRate * 1.1, 2);

        $reservationStmt = db()->prepare('INSERT INTO reservations (
                                              guest_id,
                                              created_by,
                                              status,
                                              check_in,
                                              check_out,
                                              checkin_date,
                                              checkout_date,
                                              reservation_code,
                                              total_amount,
                                              adult_count,
                                              child_count,
                                              source_channel,
                                              special_requests
                                          ) VALUES (
                                              :guest_id,
                                              :created_by,
                                              :status,
                                              :check_in,
                                              :check_out,
                                              :checkin_date,
                                              :checkout_date,
                                              :reservation_code,
                                              :total_amount,
                                              :adult_count,
                                              :child_count,
                                              :source_channel,
                                              :special_requests
                                          )');
        $reservationStmt->execute([
            ':guest_id' => (int)$guest['guest_id'],
            ':created_by' => (int)$user['user_id'],
            ':status' => 'pending',
            ':check_in' => $checkIn,
            ':check_out' => $checkOut,
            ':checkin_date' => $checkIn,
            ':checkout_date' => $checkOut,
            ':reservation_code' => $reservationCode,
            ':total_amount' => $reservationTotal,
            ':adult_count' => $adultCount,
            ':child_count' => $childCount,
            ':source_channel' => 'guest_portal',
            ':special_requests' => $specialRequests,
        ]);

        $reservationId = (int)db()->lastInsertId();

        $reservationRoomStmt = db()->prepare('INSERT INTO reservation_rooms (
                                                  reservation_id,
                                                  room_id,
                                                  category_id,
                                                  price,
                                                  num_guests
                                              ) VALUES (
                                                  :reservation_id,
                                                  :room_id,
                                                  :category_id,
                                                  :price,
                                                  :num_guests
                                              )');
        $reservationRoomStmt->execute([
            ':reservation_id' => $reservationId,
            ':room_id' => (int)$roomRow['room_id'],
            ':category_id' => (int)($roomRow['category_id'] ?? 0),
            ':price' => $roomRate,
            ':num_guests' => max(1, $adultCount + $childCount),
        ]);

        db()->commit();
        $reservation = [
            'reservation_id' => $reservationId,
            'reservation_code' => $reservationCode,
            'status' => 'pending',
            'room_id' => (int)$roomRow['room_id'],
        ];
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        throw $e;
    }

    audit_log((int)$user['user_id'], 'GUEST_BOOKING_CREATE', 'hotel', 'reservation', (int)($reservation['reservation_id'] ?? 0), [
        'roomId' => $roomId,
        'checkIn' => $checkIn,
        'checkOut' => $checkOut,
        'adultCount' => $adultCount,
        'childCount' => $childCount,
        'paymentMethod' => $paymentMethod,
    ]);

    ok('hotel', 'guest.booking.create', 'confirmed', 'Booking request sent successfully.', [
        'reservation' => $reservation,
    ], [], 201);
}

if ($method === 'POST' && $action === 'frontdesk.booking.create') {
    require_permission($user, 'reservation.create');
    $payload = body_json();

    $errors = require_fields($payload, ['checkIn', 'checkOut', 'roomId', 'guestFirstName']);
    if ($errors) {
        fail('hotel', 'frontdesk.booking.create', 'failed', 'Validation failed.', $errors, 422);
    }

    $checkIn = (string)$payload['checkIn'];
    $checkOut = (string)$payload['checkOut'];
    if ($checkOut <= $checkIn) {
        fail('hotel', 'frontdesk.booking.create', 'failed', 'checkOut must be later than checkIn.', [], 422);
    }

    $guestFirst = trim((string)($payload['guestFirstName'] ?? ''));
    $guestLast = trim((string)($payload['guestLastName'] ?? ''));
    $guestEmail = trim((string)($payload['guestEmail'] ?? ''));
    $guestPhone = trim((string)($payload['guestPhone'] ?? ''));

    // find existing guest by email if provided
    $guestId = null;
    if ($guestEmail !== '') {
        $gstmt = db()->prepare('SELECT guest_id FROM guests WHERE email = :email LIMIT 1');
        $gstmt->execute([':email' => $guestEmail]);
        $g = $gstmt->fetch();
        if ($g) {
            $guestId = (int)$g['guest_id'];
        }
    }

    if ($guestId === null) {
        // create guest record (no linked user)
        $ins = db()->prepare('INSERT INTO guests (first_name, last_name, phone, email) VALUES (:first_name, :last_name, :phone, :email)');
        $ins->execute([
            ':first_name' => $guestFirst,
            ':last_name' => $guestLast,
            ':phone' => $guestPhone,
            ':email' => $guestEmail,
        ]);
        $guestId = (int)db()->lastInsertId();
    }

    // verify room exists
    $roomId = to_int($payload['roomId']);
    $roomStmt = db()->prepare('SELECT room_id, category_id, room_number, price FROM rooms WHERE room_id = :rid LIMIT 1');
    $roomStmt->execute([':rid' => $roomId]);
    $roomRow = $roomStmt->fetch();
    if (!$roomRow) {
        fail('hotel', 'frontdesk.booking.create', 'failed', 'Selected room could not be found.', [], 404);
    }

    $adultCount = max(1, to_int($payload['adultCount'] ?? 1) ?? 1);
    $childCount = max(0, to_int($payload['childCount'] ?? 0) ?? 0);

    db()->beginTransaction();
    try {
        $reservationCode = sprintf('RES-%s-%s', gmdate('YmdHis'), substr(bin2hex(random_bytes(4)), 0, 8));
        $roomRate = (float)($roomRow['price'] ?? 0);
        $reservationTotal = round($roomRate * 1.1, 2);

        $reservationStmt = db()->prepare('INSERT INTO reservations (
                                              guest_id,
                                              created_by,
                                              status,
                                              check_in,
                                              check_out,
                                              checkin_date,
                                              checkout_date,
                                              reservation_code,
                                              total_amount,
                                              adult_count,
                                              child_count,
                                              source_channel,
                                              special_requests
                                          ) VALUES (
                                              :guest_id,
                                              :created_by,
                                              :status,
                                              :check_in,
                                              :check_out,
                                              :checkin_date,
                                              :checkout_date,
                                              :reservation_code,
                                              :total_amount,
                                              :adult_count,
                                              :child_count,
                                              :source_channel,
                                              :special_requests
                                          )');
        $reservationStmt->execute([
            ':guest_id' => $guestId,
            ':created_by' => (int)$user['user_id'],
            ':status' => 'pending',
            ':check_in' => $checkIn,
            ':check_out' => $checkOut,
            ':checkin_date' => $checkIn,
            ':checkout_date' => $checkOut,
            ':reservation_code' => $reservationCode,
            ':total_amount' => $reservationTotal,
            ':adult_count' => $adultCount,
            ':child_count' => $childCount,
            ':source_channel' => 'frontdesk',
            ':special_requests' => trim((string)($payload['specialRequests'] ?? '')),
        ]);

        $reservationId = (int)db()->lastInsertId();

        $reservationRoomStmt = db()->prepare('INSERT INTO reservation_rooms (
                                                  reservation_id,
                                                  room_id,
                                                  category_id,
                                                  price,
                                                  num_guests
                                              ) VALUES (
                                                  :reservation_id,
                                                  :room_id,
                                                  :category_id,
                                                  :price,
                                                  :num_guests
                                              )');
        $reservationRoomStmt->execute([
            ':reservation_id' => $reservationId,
            ':room_id' => (int)$roomRow['room_id'],
            ':category_id' => (int)($roomRow['category_id'] ?? 0),
            ':price' => $roomRate,
            ':num_guests' => max(1, $adultCount + $childCount),
        ]);

        db()->commit();
        $reservation = [
            'reservation_id' => $reservationId,
            'reservation_code' => $reservationCode,
            'status' => 'pending',
            'room_id' => (int)$roomRow['room_id'],
        ];
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        throw $e;
    }

    audit_log((int)$user['user_id'], 'FRONTDESK_BOOKING_CREATE', 'hotel', 'reservation', (int)($reservation['reservation_id'] ?? 0), [
        'guestId' => $guestId,
        'roomId' => $roomId,
        'checkIn' => $checkIn,
        'checkOut' => $checkOut,
    ]);

    ok('hotel', 'frontdesk.booking.create', 'confirmed', 'Reservation created.', [
        'reservation' => $reservation,
    ], [], 201);
}

if ($method === 'GET' && $action === 'room.bookings.recent') {
    require_permission($user, 'reservation.view');

    $limit = max(5, min((int)($_GET['limit'] ?? 25), 100));

    try {
        $sql = 'SELECT r.reservation_id,
                       r.reservation_code,
                       r.status,
                       r.check_in,
                       r.check_out,
                       r.total_amount,
                       r.created_at,
                       r.source_channel,
                       CONCAT(COALESCE(g.first_name, ""), " ", COALESCE(g.last_name, "")) AS guest_name,
                       g.email AS guest_email,
                       GROUP_CONCAT(DISTINCT rm.room_number ORDER BY rm.room_number SEPARATOR ", ") AS room_numbers,
                       GROUP_CONCAT(DISTINCT rm.room_type ORDER BY rm.room_number SEPARATOR ", ") AS room_types
                FROM reservations r
                LEFT JOIN guests g ON g.guest_id = r.guest_id
                LEFT JOIN reservation_rooms rr ON rr.reservation_id = r.reservation_id
                LEFT JOIN rooms rm ON rm.room_id = rr.room_id
                WHERE r.deleted_at IS NULL
                GROUP BY r.reservation_id, r.reservation_code, r.status, r.check_in, r.check_out,
                         r.total_amount, r.created_at, r.source_channel, g.first_name, g.last_name, g.email
                ORDER BY r.created_at DESC
                LIMIT :limit';

        $stmt = db()->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();
    } catch (Throwable $e) {
        $rows = [];
    }

    ok('hotel', 'room.bookings.recent', 'confirmed', 'Recent room bookings loaded.', ['rows' => $rows]);
}

// Get reservation details by id (admin/frontdesk)
if ($method === 'GET' && $action === 'reservation.get') {
    require_permission($user, 'reservation.view');

    $reservationId = to_int($_GET['reservationId'] ?? null);
    if ($reservationId === null) {
        fail('hotel', 'reservation.get', 'failed', 'reservationId is required.', [], 422);
    }

    try {
        $resStmt = db()->prepare('SELECT res.reservation_id, res.reservation_code, res.status, res.check_in, res.check_out, res.total_amount, res.adult_count, res.child_count, res.source_channel, res.special_requests, res.created_at, res.created_by, g.guest_id, g.first_name, g.last_name, g.email, g.phone, u.user_id AS created_by_user_id, u.name AS created_by_name
            FROM reservations res
            LEFT JOIN guests g ON g.guest_id = res.guest_id
            LEFT JOIN users u ON u.user_id = res.created_by
            WHERE res.reservation_id = :rid
            LIMIT 1');
        $resStmt->execute([':rid' => $reservationId]);
        $reservation = $resStmt->fetch();

        if (!$reservation) {
            fail('hotel', 'reservation.get', 'failed', 'Reservation not found.', [], 404);
        }

        // rooms
        $roomsStmt = db()->prepare('SELECT rr.room_id, rr.category_id, rr.price, rr.num_guests, rm.room_number, rm.room_type
            FROM reservation_rooms rr
            LEFT JOIN rooms rm ON rm.room_id = rr.room_id
            WHERE rr.reservation_id = :rid');
        $roomsStmt->execute([':rid' => $reservationId]);
        $rooms = $roomsStmt->fetchAll();

        $out = [
            'reservation' => [
                'reservationId' => (int)$reservation['reservation_id'],
                'reservationCode' => (string)($reservation['reservation_code'] ?? ''),
                'status' => (string)($reservation['status'] ?? ''),
                'checkIn' => $reservation['check_in'] ?? null,
                'checkOut' => $reservation['check_out'] ?? null,
                'totalAmount' => (float)($reservation['total_amount'] ?? 0),
                'adultCount' => (int)($reservation['adult_count'] ?? 0),
                'childCount' => (int)($reservation['child_count'] ?? 0),
                'sourceChannel' => (string)($reservation['source_channel'] ?? ''),
                'specialRequests' => (string)($reservation['special_requests'] ?? ''),
                'createdAt' => $reservation['created_at'] ?? null,
                'createdBy' => $reservation['created_by_user_id'] ? ['userId' => (int)$reservation['created_by_user_id'], 'name' => (string)$reservation['created_by_name']] : null,
            ],
            'guest' => $reservation['guest_id'] ? [
                'guestId' => (int)$reservation['guest_id'],
                'firstName' => (string)($reservation['first_name'] ?? ''),
                'lastName' => (string)($reservation['last_name'] ?? ''),
                'email' => (string)($reservation['email'] ?? ''),
                'phone' => (string)($reservation['phone'] ?? ''),
            ] : null,
            'rooms' => array_map(function ($r) {
                return [
                    'roomId' => (int)($r['room_id'] ?? 0),
                    'roomNumber' => (string)($r['room_number'] ?? ''),
                    'roomType' => (string)($r['room_type'] ?? ''),
                    'price' => (float)($r['price'] ?? 0),
                    'numGuests' => (int)($r['num_guests'] ?? 1),
                ];
            }, $rooms),
        ];

        ok('hotel', 'reservation.get', 'confirmed', 'Reservation loaded.', $out);
    } catch (Throwable $e) {
        fail('hotel', 'reservation.get', 'failed', 'Failed to load reservation: ' . $e->getMessage(), [], 500);
    }
}

if ($method === 'GET' && $action === 'guest.billing.history') {
    if (strtolower((string)$user['role']) !== 'guest') {
        fail('hotel', 'guest.billing.history', 'failed', 'Guest access only.', [], 403);
    }

    $guest = guest_profile_by_user_id((int)$user['user_id']);
    if (!$guest) {
        fail('hotel', 'guest.billing.history', 'failed', 'Guest profile not found.', [], 404);
    }

    $limit = (int)($_GET['limit'] ?? 30);
    $limit = max(5, min($limit, 200));

    $sql = 'SELECT i.invoice_id,
                   i.invoice_no,
                   i.invoice_date,
                   i.reservation_id,
                   i.status,
                   i.grand_total,
                   IFNULL(SUM(CASE WHEN pt.status = "paid" THEN pt.amount ELSE 0 END), 0) AS paid_total,
                   MAX(pt.paid_at) AS last_paid_at,
                   COALESCE(res.reservation_code, CONCAT("RES-", i.reservation_id)) AS reservation_code
            FROM invoices i
            LEFT JOIN payment_transactions pt ON pt.invoice_id = i.invoice_id
            LEFT JOIN reservations res ON res.reservation_id = i.reservation_id
            WHERE i.guest_id = :guest_id
            GROUP BY i.invoice_id, i.invoice_no, i.invoice_date, i.reservation_id, i.status, i.grand_total, res.reservation_code
            ORDER BY i.invoice_date DESC, i.invoice_id DESC
            LIMIT :limit';

    $stmt = db()->prepare($sql);
    $stmt->bindValue(':guest_id', (int)$guest['guest_id'], PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    $rows = [];
    foreach ($stmt->fetchAll() as $row) {
        $grandTotal = (float)($row['grand_total'] ?? 0);
        $paidTotal = (float)($row['paid_total'] ?? 0);
        $balance = max(0, $grandTotal - $paidTotal);
        $rows[] = [
            'invoiceId' => (int)$row['invoice_id'],
            'invoiceNo' => (string)$row['invoice_no'],
            'invoiceDate' => $row['invoice_date'] ?? null,
            'reservationId' => to_int($row['reservation_id'] ?? null),
            'reservationCode' => (string)($row['reservation_code'] ?? ''),
            'status' => (string)($row['status'] ?? 'unpaid'),
            'grandTotal' => $grandTotal,
            'paidTotal' => $paidTotal,
            'balance' => $balance,
            'canPayNow' => $balance > 0.00001,
            'lastPaidAt' => $row['last_paid_at'] ?? null,
        ];
    }

    ok('hotel', 'guest.billing.history', 'confirmed', 'Billing history loaded.', [
        'rows' => $rows,
    ]);
}

if ($method === 'POST' && $action === 'guest.billing.pay') {
    if (strtolower((string)$user['role']) !== 'guest') {
        fail('hotel', 'guest.billing.pay', 'failed', 'Guest access only.', [], 403);
    }

    $payload = body_json();
    $errors = require_fields($payload, ['invoiceId', 'method']);
    if ($errors) {
        fail('hotel', 'guest.billing.pay', 'failed', 'Validation failed.', $errors, 422);
    }

    $invoiceId = to_int($payload['invoiceId']);
    $methodName = strtolower(trim((string)$payload['method']));
    $allowedMethods = ['cash', 'card', 'digital_wallet'];
    if ($invoiceId === null) {
        fail('hotel', 'guest.billing.pay', 'failed', 'Invalid invoiceId.', [], 422);
    }
    if (!in_array($methodName, $allowedMethods, true)) {
        fail('hotel', 'guest.billing.pay', 'failed', 'Unsupported payment method.', [], 422);
    }

    $guest = guest_profile_by_user_id((int)$user['user_id']);
    if (!$guest) {
        fail('hotel', 'guest.billing.pay', 'failed', 'Guest profile not found.', [], 404);
    }

    $invoiceStmt = db()->prepare('SELECT invoice_id, reservation_id, grand_total, status
                                  FROM invoices
                                  WHERE invoice_id = :invoice_id
                                    AND guest_id = :guest_id
                                  LIMIT 1');
    $invoiceStmt->execute([
        ':invoice_id' => $invoiceId,
        ':guest_id' => (int)$guest['guest_id'],
    ]);
    $invoice = $invoiceStmt->fetch();
    if (!$invoice) {
        fail('hotel', 'guest.billing.pay', 'failed', 'Invoice not found for this account.', [], 404);
    }

    $sumStmt = db()->prepare('SELECT IFNULL(SUM(amount), 0) AS paid_total
                              FROM payment_transactions
                              WHERE invoice_id = :invoice_id
                                AND status = "paid"');
    $sumStmt->execute([':invoice_id' => $invoiceId]);
    $paidTotal = (float)($sumStmt->fetch()['paid_total'] ?? 0);
    $grandTotal = (float)$invoice['grand_total'];
    $balance = max(0, $grandTotal - $paidTotal);

    if ($balance <= 0.00001) {
        fail('hotel', 'guest.billing.pay', 'failed', 'Invoice is already fully paid.', [], 409);
    }

    $amount = $balance;

    db()->beginTransaction();
    try {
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

        $updateInvoice = db()->prepare('UPDATE invoices SET status = :status WHERE invoice_id = :invoice_id');
        $updateInvoice->execute([
            ':status' => 'paid',
            ':invoice_id' => $invoiceId,
        ]);

        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        throw $e;
    }

    audit_log((int)$user['user_id'], 'GUEST_BILLING_PAY', 'hotel', 'invoice', $invoiceId, [
        'amount' => $amount,
        'method' => $methodName,
    ]);

    ok('hotel', 'guest.billing.pay', 'confirmed', 'Payment completed.', [
        'transactionId' => $transactionId,
        'invoiceId' => $invoiceId,
        'amount' => $amount,
        'status' => 'paid',
    ]);
}

if ($method === 'GET' && $action === 'guest.dashboard') {
    if (strtolower((string)$user['role']) !== 'guest') {
        fail('hotel', 'guest.dashboard', 'failed', 'Guest access only.', [], 403);
    }

    $guestStmt = db()->prepare('SELECT g.guest_id, g.contact_number, g.address, g.id_proof, u.user_id, u.name, u.email
                                FROM guests g
                                JOIN users u ON u.user_id = g.user_id
                                WHERE g.user_id = :user_id
                                LIMIT 1');
    $guestStmt->execute([':user_id' => (int)$user['user_id']]);
    $guest = $guestStmt->fetch();

    if (!$guest) {
        fail('hotel', 'guest.dashboard', 'failed', 'Guest profile not found.', [], 404);
    }

    $resStmt = db()->prepare('SELECT res.reservation_id,
                                     COALESCE(res.reservation_code, CONCAT("RES-", res.reservation_id)) AS reservation_code,
                                     res.check_in,
                                     res.check_out,
                                     res.status,
                                     COALESCE(res.adult_count, 1) AS adult_count,
                                     COALESCE(res.child_count, 0) AS child_count,
                                     GROUP_CONCAT(r.room_number ORDER BY r.room_number SEPARATOR ", ") AS room_numbers
                              FROM reservations res
                              LEFT JOIN reservation_rooms rr ON rr.reservation_id = res.reservation_id
                              LEFT JOIN rooms r ON r.room_id = rr.room_id
                              WHERE res.guest_id = :guest_id
                                AND (res.deleted_at IS NULL OR res.deleted_at IS NULL)
                              GROUP BY res.reservation_id, res.reservation_code, res.check_in, res.check_out, res.status, res.adult_count, res.child_count
                              ORDER BY res.created_at DESC');
    $resStmt->execute([':guest_id' => (int)$guest['guest_id']]);

    ok('hotel', 'guest.dashboard', 'confirmed', 'Guest dashboard loaded.', [
        'guest' => [
            'guestId' => (int)$guest['guest_id'],
            'userId' => (int)$guest['user_id'],
            'name' => $guest['name'],
            'email' => $guest['email'],
            'contactNumber' => $guest['contact_number'],
            'address' => $guest['address'],
        ],
        'reservations' => $resStmt->fetchAll(),
    ]);
}

if ($method === 'POST' && $action === 'guest.request') {
    if (strtolower((string)$user['role']) !== 'guest') {
        fail('hotel', 'guest.request', 'failed', 'Guest access only.', [], 403);
    }

    $payload = body_json();
    $errors = require_fields($payload, ['type']);
    if ($errors) {
        fail('hotel', 'guest.request', 'failed', 'Validation failed.', $errors, 422);
    }

    $type = trim((string)$payload['type']);
    $allowedTypes = ['housekeeping', 'maintenance', 'concierge', 'billing'];
    if (!in_array($type, $allowedTypes, true)) {
        fail('hotel', 'guest.request', 'failed', 'Invalid request type.', [], 422);
    }

    $reservationId = to_int($payload['reservationId'] ?? null);
    $message = 'Guest request: ' . $type;
    if ($reservationId !== null) {
        $message .= ' (reservation #' . $reservationId . ')';
    }
    $message .= ' [table ' . $tableNumber . ']';

    $notificationId = insert_notification_message((int)$user['user_id'], $message, 'pending');
    audit_log((int)$user['user_id'], 'GUEST_REQUEST', 'hotel', 'notification', $notificationId, [
        'type' => $type,
        'reservationId' => $reservationId,
    ]);

    ok('hotel', 'guest.request', 'confirmed', 'Request submitted.', [
        'requestId' => $notificationId,
        'type' => $type,
    ], [], 201);
}

if ($method === 'POST' && ($action === 'guest.pos.request' || $action === 'guest.checkout')) {
    if (strtolower((string)$user['role']) !== 'guest') {
        fail('hotel', $action, 'failed', 'Guest access only.', [], 403);
    }

    $payload = body_json();
    $errors = require_fields($payload, ['items']);
    if ($errors) {
        fail('hotel', $action, 'failed', 'Validation failed.', $errors, 422);
    }

    if (!is_array($payload['items']) || count($payload['items']) === 0) {
        fail('hotel', $action, 'failed', 'At least one item is required.', [
            ['field' => 'items', 'message' => 'At least one item is required.'],
        ], 422);
    }

    $reservationId = to_int($payload['reservationId'] ?? null);
    $guestName = trim((string)($payload['guestName'] ?? 'Walk-in Customer'));
    $guestEmail = trim((string)($payload['guestEmail'] ?? ''));
    $guestPhone = trim((string)($payload['guestPhone'] ?? ''));
    $reservationLabel = trim((string)($payload['reservationLabel'] ?? 'Walk-in'));
    $tableNumber = trim((string)($payload['tableNumber'] ?? $payload['tableNo'] ?? ''));
    $notes = trim((string)($payload['notes'] ?? ''));
    $total = (float)($payload['total'] ?? 0);

    if ($tableNumber === '') {
        fail('hotel', $action, 'failed', 'Table number is required.', [
            ['field' => 'tableNumber', 'message' => 'Table number is required.'],
        ], 422);
    }

    $previewItems = [];
    foreach ($payload['items'] as $item) {
        if (!is_array($item)) {
            continue;
        }
        $name = trim((string)($item['name'] ?? 'Item'));
        $qty = max(1, to_int($item['quantity'] ?? 1) ?? 1);
        $category = trim((string)($item['category'] ?? 'general'));
        $price = (float)($item['unitPrice'] ?? 0);

        $previewItems[] = [
            'name' => $name,
            'quantity' => $qty,
            'category' => $category,
            'unitPrice' => $price,
        ];
    }

    if (count($previewItems) === 0) {
        fail('hotel', $action, 'failed', 'No valid items in request.', [], 422);
    }

    $itemNames = array_map(static fn(array $it): string => $it['name'], array_slice($previewItems, 0, 3));
    $message = 'Guest checkout: ' . implode(', ', $itemNames);
    if (count($previewItems) > 3) {
        $message .= ' +' . (count($previewItems) - 3) . ' more';
    }
    if ($reservationId !== null) {
        $message .= ' (reservation #' . $reservationId . ')';
    }

    $notificationId = insert_notification_message((int)$user['user_id'], $message, 'pending');
    audit_log((int)$user['user_id'], 'GUEST_CHECKOUT', 'hotel', 'notification', $notificationId, [
        'channel' => 'guest',
        'guestName' => $guestName,
        'guestEmail' => $guestEmail,
        'guestPhone' => $guestPhone,
        'reservationLabel' => $reservationLabel,
        'tableNumber' => $tableNumber,
        'reservationId' => $reservationId,
        'notes' => $notes,
        'total' => $total,
        'items' => $previewItems,
    ]);

    // Create order, invoices, and kitchen ticket
    $invoiceData = null;
    $transactionId = null;
    $orderId = null;
    $ticketNo = null;

    try {
        $guestId = null;
        if ($reservationId !== null) {
            $guestLookup = db()->prepare('SELECT guest_id FROM reservations WHERE reservation_id = :reservation_id LIMIT 1');
            $guestLookup->execute([':reservation_id' => $reservationId]);
            $guestRow = $guestLookup->fetch();
            if ($guestRow && array_key_exists('guest_id', $guestRow)) {
                $guestId = to_int($guestRow['guest_id']);
            }
        }

        $subtotal = 0.0;
        foreach ($previewItems as $item) {
            $subtotal += (float)$item['unitPrice'] * (int)$item['quantity'];
        }
        if ($subtotal <= 0) {
            $subtotal = $total;
        }

        $taxAmount = 0.0;
        $serviceCharge = 0.0;
        $discountAmount = 0.0;
        $grandTotal = $total > 0 ? $total : $subtotal + $taxAmount + $serviceCharge - $discountAmount;
        $invoiceNo = 'INV-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(2)));
        $ticketNo = 'KOT-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(2)));

        db()->beginTransaction();

        $orderInsert = db()->prepare('INSERT INTO orders (reservation_id, table_id, guest_id, order_date, order_type, table_no, ticket_no, status, subtotal, tax_amount, service_charge, discount_amount, total_amount, kot_status)
                                      VALUES (:reservation_id, NULL, :guest_id, NOW(), :order_type, :table_no, :ticket_no, "pending", :subtotal, :tax_amount, :service_charge, :discount_amount, :total_amount, "queued")');
        $orderInsert->execute([
            ':reservation_id' => $reservationId,
            ':guest_id' => $guestId,
            ':order_type' => 'restaurant',
            ':table_no' => $tableNumber,
            ':ticket_no' => $ticketNo,
            ':subtotal' => $subtotal,
            ':tax_amount' => $taxAmount,
            ':service_charge' => $serviceCharge,
            ':discount_amount' => $discountAmount,
            ':total_amount' => $grandTotal,
        ]);
        $orderId = (int)db()->lastInsertId();

        $invoiceInsert = db()->prepare('INSERT INTO invoices (invoice_no, invoice_date, guest_id, reservation_id, subtotal, tax_amount, service_charge, discount_amount, grand_total, status, created_by)
                                        VALUES (:invoice_no, NOW(), :guest_id, :reservation_id, :subtotal, :tax_amount, :service_charge, :discount_amount, :grand_total, :status, :created_by)');
        $invoiceInsert->execute([
            ':invoice_no' => $invoiceNo,
            ':guest_id' => $guestId,
            ':reservation_id' => $reservationId,
            ':subtotal' => $subtotal,
            ':tax_amount' => $taxAmount,
            ':service_charge' => $serviceCharge,
            ':discount_amount' => $discountAmount,
            ':grand_total' => $grandTotal,
            ':status' => 'paid',
            ':created_by' => (int)$user['user_id'],
        ]);

        $invoiceId = (int)db()->lastInsertId();
        $orderItemInsert = db()->prepare('INSERT INTO order_items (order_id, menu_id, quantity, unit_price, line_total)
                                          VALUES (:order_id, :menu_id, :quantity, :unit_price, :line_total)');
        foreach ($previewItems as $item) {
            $lineTotal = (float)$item['unitPrice'] * (int)$item['quantity'];
            $menuLookup = db()->prepare('SELECT menu_id, price FROM menu_items WHERE name = :name ORDER BY menu_id ASC LIMIT 1');
            $menuLookup->execute([':name' => $item['name']]);
            $menuRow = $menuLookup->fetch();
            $menuId = to_int($menuRow['menu_id'] ?? null);
            $menuPrice = (float)($menuRow['price'] ?? $item['unitPrice']);

            if ($menuId !== null) {
                $orderItemInsert->execute([
                    ':order_id' => $orderId,
                    ':menu_id' => $menuId,
                    ':quantity' => (int)$item['quantity'],
                    ':unit_price' => $menuPrice,
                    ':line_total' => $menuPrice * (int)$item['quantity'],
                ]);
            }

            insert_invoice_item($invoiceId, 'POS', $item['name'], (int)$item['quantity'], (float)$item['unitPrice'], $lineTotal);
        }

        $kitchenTicketInsert = db()->prepare('INSERT INTO kitchen_tickets (ticket_no, order_id, status, priority, sent_at)
                                              VALUES (:ticket_no, :order_id, "queued", 5, NOW())');
        $kitchenTicketInsert->execute([
            ':ticket_no' => $ticketNo,
            ':order_id' => $orderId,
        ]);

        $paymentInsert = db()->prepare('INSERT INTO payment_transactions (invoice_id, reservation_id, amount, payment_method, provider_reference, status, created_by)
                                        VALUES (:invoice_id, :reservation_id, :amount, :payment_method, :provider_reference, "paid", :created_by)');
        $paymentInsert->execute([
            ':invoice_id' => $invoiceId,
            ':reservation_id' => $reservationId,
            ':amount' => $grandTotal,
            ':payment_method' => 'cash',
            ':provider_reference' => 'GUEST-CHECKOUT-' . $notificationId,
            ':created_by' => (int)$user['user_id'],
        ]);
        $transactionId = (int)db()->lastInsertId();

        db()->commit();
        $invoiceData = [
            'invoiceId' => $invoiceId,
            'invoiceNo' => $invoiceNo,
            'status' => 'paid',
            'grandTotal' => $grandTotal,
            'transactionId' => $transactionId,
            'orderId' => $orderId,
            'ticketNo' => $ticketNo,
        ];
    } catch (Throwable $invoiceError) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        app_log_error('GUEST_INVOICE_CREATE_FAILED', $invoiceError->getMessage(), [
            'requestId' => $notificationId,
            'reservationId' => $reservationId,
            'userId' => (int)$user['user_id'],
        ]);
    }

    // Only return success if invoice was actually created
    if ($invoiceData === null) {
        fail('hotel', $action, 'failed', 'Order creation failed. Please try again.', [
            'requestId' => $notificationId,
            'error' => 'database_error',
        ], 500);
    }

    ok('hotel', $action, 'confirmed', 'Guest checkout completed.', [
        'requestId' => $notificationId,
        'reservationId' => $reservationId,
        'guestName' => $guestName,
        'guestEmail' => $guestEmail,
        'guestPhone' => $guestPhone,
        'reservationLabel' => $reservationLabel,
        'total' => $total,
        'itemsCount' => count($previewItems),
        'items' => $previewItems,
        'notes' => $notes,
        'invoice' => $invoiceData,
        'transactionId' => $transactionId,
    ], [], 201);
}

if ($method === 'GET' && $action === 'guest.transactions') {
    if (strtolower((string)$user['role']) !== 'guest') {
        fail('hotel', 'guest.transactions', 'failed', 'Guest access only.', [], 403);
    }

    $limit = (int)($_GET['limit'] ?? 50);
    $page = (int)($_GET['page'] ?? 1);
    $limit = max(5, min($limit, 300));
    $page = max(1, $page);
    $offset = ($page - 1) * $limit;

    $startDate = isset($_GET['startDate']) ? trim((string)$_GET['startDate']) : null;
    $endDate = isset($_GET['endDate']) ? trim((string)$_GET['endDate']) : null;
    $statusFilter = trim((string)($_GET['status'] ?? ''));

    // Get guest profile
    $guestStmt = db()->prepare('SELECT g.guest_id FROM guests g WHERE g.user_id = :user_id LIMIT 1');
    $guestStmt->execute([':user_id' => (int)$user['user_id']]);
    $guestRow = $guestStmt->fetch();
    $guestId = $guestRow ? (int)$guestRow['guest_id'] : null;

    // ── Restaurant orders (from audit_logs GUEST_POS_REQUEST + GUEST_CHECKOUT) ──
    $auditWhere = 'a.user_id = :user_id AND a.action IN ("GUEST_POS_REQUEST", "GUEST_CHECKOUT")';
    if ($startDate) $auditWhere .= ' AND a.created_at >= :startDate';
    if ($endDate)   $auditWhere .= ' AND a.created_at <= :endDate';

    $detailsExpr = audit_details_select_expr('a');
    $auditSql = "SELECT a.created_at, a.entity_id, a.action, $detailsExpr AS details_json
                 FROM audit_logs a
                 WHERE $auditWhere
                 ORDER BY a.log_id DESC
                 LIMIT :limit OFFSET :offset";

    $auditStmt = db()->prepare($auditSql);
    $auditStmt->bindValue(':user_id', (int)$user['user_id'], PDO::PARAM_INT);
    if ($startDate) $auditStmt->bindValue(':startDate', $startDate . ' 00:00:00', PDO::PARAM_STR);
    if ($endDate)   $auditStmt->bindValue(':endDate', $endDate . ' 23:59:59', PDO::PARAM_STR);
    $auditStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $auditStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $auditStmt->execute();

    $restaurantRows = [];
    foreach ($auditStmt->fetchAll() as $row) {
        $detailsRaw = $row['details_json'] ?? null;
        $details = [];
        if (is_string($detailsRaw) && $detailsRaw !== '') {
            $decoded = json_decode($detailsRaw, true);
            if (is_array($decoded)) $details = $decoded;
        } elseif (is_array($detailsRaw)) {
            $details = $detailsRaw;
        }

        $items = is_array($details['items'] ?? null) ? $details['items'] : [];
        $itemsCount = 0;
        $itemNames = [];
        foreach ($items as $item) {
            $itemsCount += max(1, to_int($item['quantity'] ?? 1) ?? 1);
            if (count($itemNames) < 3) $itemNames[] = (string)($item['name'] ?? 'Item');
        }

        $restaurantRows[] = [
            'type' => 'restaurant',
            'requestId' => to_int($row['entity_id'] ?? null),
            'createdAt' => $row['created_at'] ?? null,
            'status' => 'pending',
            'itemsCount' => $itemsCount,
            'itemPreview' => implode(', ', $itemNames),
            'total' => (float)($details['total'] ?? 0),
            'tableNo' => (string)($details['tableNo'] ?? ''),
            'reservationId' => to_int($details['reservationId'] ?? null),
        ];
    }

    // ── Room bookings (from reservations table) ──
    $roomRows = [];
    if ($guestId !== null) {
        $resWhere = 'res.guest_id = :guest_id AND (res.deleted_at IS NULL)';
        if ($startDate) $resWhere .= ' AND res.created_at >= :startDate';
        if ($endDate)   $resWhere .= ' AND res.created_at <= :endDate';
        if ($statusFilter !== '') $resWhere .= ' AND LOWER(res.status) = :status';

        $resSql = "SELECT res.reservation_id,
                          COALESCE(res.reservation_code, CONCAT('RES-', res.reservation_id)) AS reservation_code,
                          res.check_in, res.check_out, res.status, res.total_amount, res.created_at,
                          GROUP_CONCAT(r.room_number ORDER BY r.room_number SEPARATOR ', ') AS room_numbers,
                          GROUP_CONCAT(r.room_type ORDER BY r.room_number SEPARATOR ', ') AS room_types
                   FROM reservations res
                   LEFT JOIN reservation_rooms rr ON rr.reservation_id = res.reservation_id
                   LEFT JOIN rooms r ON r.room_id = rr.room_id
                   WHERE $resWhere
                   GROUP BY res.reservation_id, res.reservation_code, res.check_in, res.check_out,
                            res.status, res.total_amount, res.created_at
                   ORDER BY res.created_at DESC
                   LIMIT :limit";

        $resStmt = db()->prepare($resSql);
        $resStmt->bindValue(':guest_id', $guestId, PDO::PARAM_INT);
        if ($startDate) $resStmt->bindValue(':startDate', $startDate . ' 00:00:00', PDO::PARAM_STR);
        if ($endDate)   $resStmt->bindValue(':endDate', $endDate . ' 23:59:59', PDO::PARAM_STR);
        if ($statusFilter !== '') $resStmt->bindValue(':status', strtolower($statusFilter), PDO::PARAM_STR);
        $resStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $resStmt->execute();

        foreach ($resStmt->fetchAll() as $row) {
            $roomRows[] = [
                'type' => 'booking',
                'reservationId' => (int)$row['reservation_id'],
                'reservationCode' => $row['reservation_code'],
                'checkIn' => $row['check_in'],
                'checkOut' => $row['check_out'],
                'status' => strtolower((string)($row['status'] ?? 'pending')),
                'total' => (float)($row['total_amount'] ?? 0),
                'roomNumbers' => $row['room_numbers'] ?? '-',
                'roomTypes' => $row['room_types'] ?? '-',
                'createdAt' => $row['created_at'] ?? null,
            ];
        }
    }

    ok('hotel', 'guest.transactions', 'confirmed', 'Guest transactions loaded.', [
        'rows' => $restaurantRows,          // legacy field kept for compatibility
        'restaurantOrders' => $restaurantRows,
        'roomBookings' => $roomRows,
    ]);
}

if ($method === 'GET' && $action === 'cashier.checkouts') {
    require_permission($user, 'pos.order');

    $limit = (int)($_GET['limit'] ?? 80);
    $page = (int)($_GET['page'] ?? 1);
    $limit = max(5, min($limit, 300));
    $page = max(1, $page);
    $offset = ($page - 1) * $limit;

    $startDate = isset($_GET['startDate']) ? trim((string)$_GET['startDate']) : null;
    $endDate = isset($_GET['endDate']) ? trim((string)$_GET['endDate']) : null;
    $status = isset($_GET['status']) ? trim((string)$_GET['status']) : null;

    $where = 'a.action = "CASHIER_CHECKOUT"';
    if ($startDate) {
        $where .= ' AND a.created_at >= :startDate';
        $startDate = $startDate . ' 00:00:00';
    }
    if ($endDate) {
        $where .= ' AND a.created_at <= :endDate';
        $endDate = $endDate . ' 23:59:59';
    }
    if ($status) {
        // filter by notification queue status
        $where .= ' AND ' . notification_status_select_expr('n') . ' = :status';
    }

    $detailsExpr = audit_details_select_expr('a');
    $queueStatusExpr = notification_status_select_expr('n');

    $sql = "SELECT a.log_id,
                   a.created_at,
                   a.entity_id,
                   $detailsExpr AS details_json,
                   $queueStatusExpr AS queue_status,
                   COALESCE(u.name, 'System') AS cashier_name
            FROM audit_logs a
            LEFT JOIN notifications n ON n.notification_id = a.entity_id
            LEFT JOIN users u ON u.user_id = a.user_id
            WHERE $where
            ORDER BY a.log_id DESC
            LIMIT :limit OFFSET :offset";

    $stmt = db()->prepare($sql);
    if ($startDate) $stmt->bindValue(':startDate', $startDate, PDO::PARAM_STR);
    if ($endDate) $stmt->bindValue(':endDate', $endDate, PDO::PARAM_STR);
    if ($status) $stmt->bindValue(':status', $status, PDO::PARAM_STR);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    $rows = [];
    foreach ($stmt->fetchAll() as $row) {
        $detailsRaw = $row['details_json'] ?? null;
        $details = [];
        if (is_string($detailsRaw) && $detailsRaw !== '') {
            $decoded = json_decode($detailsRaw, true);
            if (is_array($decoded)) {
                $details = $decoded;
            }
        } elseif (is_array($detailsRaw)) {
            $details = $detailsRaw;
        }

        $items = is_array($details['items'] ?? null) ? $details['items'] : [];
        $itemsCount = 0;
        foreach ($items as $item) {
            $itemsCount += max(1, to_int($item['quantity'] ?? 1) ?? 1);
        }

        $rows[] = [
            'requestId' => to_int($row['entity_id'] ?? null),
            'createdAt' => $row['created_at'] ?? null,
            'cashierName' => $row['cashier_name'] ?? 'System',
            'status' => strtolower((string)($row['queue_status'] ?? 'pending')),
            'guestName' => (string)($details['guestName'] ?? 'Walk-in Customer'),
            'reservationLabel' => (string)($details['reservationLabel'] ?? 'Walk-in'),
            'total' => (float)($details['total'] ?? 0),
            'itemsCount' => $itemsCount,
        ];
    }

    ok('hotel', 'cashier.checkouts', 'confirmed', 'Cashier checkout queue loaded.', [
        'rows' => $rows,
    ]);
}

if ($method === 'GET' && $action === 'restaurant.panel') {
    require_permission($user, 'pos.order');

    $limit = (int)($_GET['limit'] ?? 120);
    $limit = max(10, min($limit, 300));

    $detailsExpr = audit_details_select_expr('a');
    $queueStatusExpr = notification_status_select_expr('n');

    $sql = "SELECT a.created_at,
                   a.entity_id,
                   $detailsExpr AS details_json,
                   $queueStatusExpr AS queue_status,
                   COALESCE(u.name, 'System') AS cashier_name
            FROM audit_logs a
            LEFT JOIN notifications n ON n.notification_id = a.entity_id
            LEFT JOIN users u ON u.user_id = a.user_id
            WHERE a.action = 'CASHIER_CHECKOUT'
            ORDER BY a.log_id DESC
            LIMIT :limit";

    $stmt = db()->prepare($sql);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    $rows = [];
    $topItems = [];
    foreach ($stmt->fetchAll() as $row) {
        $detailsRaw = $row['details_json'] ?? null;
        $details = [];
        if (is_string($detailsRaw) && $detailsRaw !== '') {
            $decoded = json_decode($detailsRaw, true);
            if (is_array($decoded)) {
                $details = $decoded;
            }
        } elseif (is_array($detailsRaw)) {
            $details = $detailsRaw;
        }

        $items = is_array($details['items'] ?? null) ? $details['items'] : [];
        $itemsCount = 0;
        $itemNames = [];
        foreach ($items as $item) {
            $quantity = max(1, to_int($item['quantity'] ?? 1) ?? 1);
            $itemsCount += $quantity;
            $name = trim((string)($item['name'] ?? 'Item'));
            if ($name !== '') {
                $topItems[$name] = ($topItems[$name] ?? 0) + $quantity;
                if (count($itemNames) < 3) {
                    $itemNames[] = $name;
                }
            }
        }

        $rows[] = [
            'requestId' => to_int($row['entity_id'] ?? null),
            'createdAt' => $row['created_at'] ?? null,
            'cashierName' => $row['cashier_name'] ?? 'System',
            'status' => strtolower((string)($row['queue_status'] ?? 'pending')),
            'guestName' => (string)($details['guestName'] ?? 'Walk-in Customer'),
            'reservationLabel' => (string)($details['reservationLabel'] ?? 'Walk-in'),
            'total' => (float)($details['total'] ?? 0),
            'itemsCount' => $itemsCount,
            'itemPreview' => implode(', ', $itemNames),
        ];
    }

    $totalOrders = count($rows);
    $totalSales = array_reduce($rows, static fn (float $sum, array $row): float => $sum + (float)($row['total'] ?? 0), 0.0);
    $averageTicket = $totalOrders > 0 ? $totalSales / $totalOrders : 0.0;
    $pendingOrders = count(array_filter($rows, static fn (array $row): bool => in_array((string)($row['status'] ?? 'pending'), ['pending', 'queued'], true)));

    arsort($topItems);
    $topItemsRows = [];
    foreach (array_slice($topItems, 0, 8, true) as $name => $quantity) {
        $topItemsRows[] = [
            'name' => $name,
            'quantity' => (int)$quantity,
        ];
    }

    ok('hotel', 'restaurant.panel', 'confirmed', 'Restaurant panel loaded.', [
        'summary' => [
            'totalOrders' => $totalOrders,
            'totalSales' => $totalSales,
            'averageTicket' => $averageTicket,
            'pendingOrders' => $pendingOrders,
        ],
        'rows' => $rows,
        'topItems' => $topItemsRows,
    ]);
}

if ($method === 'POST' && $action === 'cashier.checkout.process') {
    require_permission($user, 'pos.order');

    $payload = body_json();
    $errors = require_fields($payload, ['requestId']);
    if ($errors) {
        fail('hotel', 'cashier.checkout.process', 'failed', 'Validation failed.', $errors, 422);
    }

    $requestId = to_int($payload['requestId']);
    if ($requestId === null) {
        fail('hotel', 'cashier.checkout.process', 'failed', 'Invalid requestId.', [], 422);
    }

    if (update_notification_status($requestId, 'processed') === 0) {
        fail('hotel', 'cashier.checkout.process', 'failed', 'Checkout request not found.', [], 404);
    }

    audit_log((int)$user['user_id'], 'CASHIER_CHECKOUT_PROCESSED', 'hotel', 'notification', $requestId);

    ok('hotel', 'cashier.checkout.process', 'confirmed', 'Checkout marked as processed.', [
        'requestId' => $requestId,
        'status' => 'processed',
    ]);
}

if ($method === 'POST' && ($action === 'cashier.checkout' || $action === 'cashier.pos.request')) {
    require_permission($user, 'pos.order');

    $payload = body_json();
    $errors = require_fields($payload, ['items', 'guestName']);
    if ($errors) {
        fail('hotel', $action, 'failed', 'Validation failed.', $errors, 422);
    }

    if (!is_array($payload['items']) || count($payload['items']) === 0) {
        fail('hotel', $action, 'failed', 'At least one item is required.', [
            ['field' => 'items', 'message' => 'At least one item is required.'],
        ], 422);
    }

    $reservationId = to_int($payload['reservationId'] ?? null);
    $guestName = trim((string)($payload['guestName'] ?? 'Walk-in Customer'));
    $guestEmail = trim((string)($payload['guestEmail'] ?? ''));
    $guestPhone = trim((string)($payload['guestPhone'] ?? ''));
    $reservationLabel = trim((string)($payload['reservationLabel'] ?? 'Walk-in'));
    $notes = trim((string)($payload['notes'] ?? ''));
    $total = (float)($payload['total'] ?? 0);
    $tableNumber = trim((string)($payload['tableNumber'] ?? $payload['tableNo'] ?? ''));

    $previewItems = [];
    foreach ($payload['items'] as $item) {
        if (!is_array($item)) {
            continue;
        }
        $name = trim((string)($item['name'] ?? 'Item'));
        $qty = max(1, to_int($item['quantity'] ?? 1) ?? 1);
        $category = trim((string)($item['category'] ?? 'general'));
        $price = (float)($item['unitPrice'] ?? 0);

        $previewItems[] = [
            'name' => $name,
            'quantity' => $qty,
            'category' => $category,
            'unitPrice' => $price,
        ];
    }

    if (count($previewItems) === 0) {
        fail('hotel', $action, 'failed', 'No valid items in request.', [], 422);
    }

    $itemNames = array_map(static fn(array $it): string => $it['name'], array_slice($previewItems, 0, 3));
    $message = 'Cashier checkout: ' . implode(', ', $itemNames);
    if (count($previewItems) > 3) {
        $message .= ' +' . (count($previewItems) - 3) . ' more';
    }
    if ($reservationId !== null) {
        $message .= ' (reservation #' . $reservationId . ')';
    }

    $notificationId = insert_notification_message((int)$user['user_id'], $message, 'pending');
    audit_log((int)$user['user_id'], 'CASHIER_CHECKOUT', 'hotel', 'notification', $notificationId, [
        'channel' => 'cashier',
        'guestName' => $guestName,
        'guestEmail' => $guestEmail,
        'guestPhone' => $guestPhone,
        'reservationLabel' => $reservationLabel,
        'tableNumber' => $tableNumber,
        'reservationId' => $reservationId,
        'notes' => $notes,
        'total' => $total,
        'items' => $previewItems,
    ]);

    $invoiceData = null;
    $transactionId = null;
    try {
        $guestId = null;
        if ($reservationId !== null) {
            $guestLookup = db()->prepare('SELECT guest_id FROM reservations WHERE reservation_id = :reservation_id LIMIT 1');
            $guestLookup->execute([':reservation_id' => $reservationId]);
            $guestRow = $guestLookup->fetch();
            if ($guestRow && array_key_exists('guest_id', $guestRow)) {
                $guestId = to_int($guestRow['guest_id']);
            }
        }

        $subtotal = 0.0;
        foreach ($previewItems as $item) {
            $subtotal += (float)$item['unitPrice'] * (int)$item['quantity'];
        }
        if ($subtotal <= 0) {
            $subtotal = $total;
        }

        $taxAmount = 0.0;
        $serviceCharge = 0.0;
        $discountAmount = 0.0;
        $grandTotal = $total > 0 ? $total : $subtotal + $taxAmount + $serviceCharge - $discountAmount;
        $invoiceNo = 'INV-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(2)));
        $ticketNo = 'KOT-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(2)));

        db()->beginTransaction();

        $orderInsert = db()->prepare('INSERT INTO orders (reservation_id, table_id, guest_id, order_date, order_type, table_no, ticket_no, status, subtotal, tax_amount, service_charge, discount_amount, total_amount, kot_status)
                                      VALUES (:reservation_id, NULL, :guest_id, NOW(), :order_type, :table_no, :ticket_no, "pending", :subtotal, :tax_amount, :service_charge, :discount_amount, :total_amount, "queued")');
        $orderInsert->execute([
            ':reservation_id' => $reservationId,
            ':guest_id' => $guestId,
            ':order_type' => 'restaurant',
            ':table_no' => $tableNumber,
            ':ticket_no' => $ticketNo,
            ':subtotal' => $subtotal,
            ':tax_amount' => $taxAmount,
            ':service_charge' => $serviceCharge,
            ':discount_amount' => $discountAmount,
            ':total_amount' => $grandTotal,
        ]);
        $orderId = (int)db()->lastInsertId();

        $invoiceInsert = db()->prepare('INSERT INTO invoices (invoice_no, invoice_date, guest_id, reservation_id, subtotal, tax_amount, service_charge, discount_amount, grand_total, status, created_by)
                                        VALUES (:invoice_no, NOW(), :guest_id, :reservation_id, :subtotal, :tax_amount, :service_charge, :discount_amount, :grand_total, :status, :created_by)');
        $invoiceInsert->execute([
            ':invoice_no' => $invoiceNo,
            ':guest_id' => $guestId,
            ':reservation_id' => $reservationId,
            ':subtotal' => $subtotal,
            ':tax_amount' => $taxAmount,
            ':service_charge' => $serviceCharge,
            ':discount_amount' => $discountAmount,
            ':grand_total' => $grandTotal,
            ':status' => 'paid',
            ':created_by' => (int)$user['user_id'],
        ]);

        $invoiceId = (int)db()->lastInsertId();
        $orderItemInsert = db()->prepare('INSERT INTO order_items (order_id, menu_id, quantity, unit_price, line_total)
                                          VALUES (:order_id, :menu_id, :quantity, :unit_price, :line_total)');
        foreach ($previewItems as $item) {
            $lineTotal = (float)$item['unitPrice'] * (int)$item['quantity'];
            $menuLookup = db()->prepare('SELECT menu_id, price FROM menu_items WHERE name = :name ORDER BY menu_id ASC LIMIT 1');
            $menuLookup->execute([':name' => $item['name']]);
            $menuRow = $menuLookup->fetch();
            $menuId = to_int($menuRow['menu_id'] ?? null);
            $menuPrice = (float)($menuRow['price'] ?? $item['unitPrice']);

            if ($menuId !== null) {
                $orderItemInsert->execute([
                    ':order_id' => $orderId,
                    ':menu_id' => $menuId,
                    ':quantity' => (int)$item['quantity'],
                    ':unit_price' => $menuPrice,
                    ':line_total' => $menuPrice * (int)$item['quantity'],
                ]);
            }

            insert_invoice_item($invoiceId, 'POS', $item['name'], (int)$item['quantity'], (float)$item['unitPrice'], $lineTotal);
        }

        $ticketInsert = db()->prepare('INSERT INTO kitchen_tickets (ticket_no, order_id, status, priority, sent_at)
                                       VALUES (:ticket_no, :order_id, "queued", 5, NOW())');
        $ticketInsert->execute([
            ':ticket_no' => $ticketNo,
            ':order_id' => $orderId,
        ]);

        $paymentInsert = db()->prepare('INSERT INTO payment_transactions (invoice_id, reservation_id, amount, payment_method, provider_reference, status, created_by)
                                        VALUES (:invoice_id, :reservation_id, :amount, :payment_method, :provider_reference, "paid", :created_by)');
        $paymentInsert->execute([
            ':invoice_id' => $invoiceId,
            ':reservation_id' => $reservationId,
            ':amount' => $grandTotal,
            ':payment_method' => 'cash',
            ':provider_reference' => 'CASHIER-CHECKOUT-' . $notificationId,
            ':created_by' => (int)$user['user_id'],
        ]);
        $transactionId = (int)db()->lastInsertId();

        db()->commit();
        $invoiceData = [
            'invoiceId' => $invoiceId,
            'invoiceNo' => $invoiceNo,
            'status' => 'paid',
            'grandTotal' => $grandTotal,
            'transactionId' => $transactionId,
            'orderId' => $orderId,
            'ticketNo' => $ticketNo,
        ];
    } catch (Throwable $invoiceError) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        app_log_error('CASHIER_INVOICE_CREATE_FAILED', $invoiceError->getMessage(), [
            'requestId' => $notificationId,
            'reservationId' => $reservationId,
            'userId' => (int)$user['user_id'],
        ]);
    }

    // Only return success if invoice was actually created
    if ($invoiceData === null) {
        fail('hotel', $action, 'failed', 'Order creation failed. Please try again.', [
            'requestId' => $notificationId,
            'error' => 'database_error',
        ], 500);
    }

    ok('hotel', $action, 'confirmed', 'Cashier checkout completed.', [
        'requestId' => $notificationId,
        'reservationId' => $reservationId,
        'guestName' => $guestName,
        'guestEmail' => $guestEmail,
        'guestPhone' => $guestPhone,
        'reservationLabel' => $reservationLabel,
        'total' => $total,
        'itemsCount' => count($previewItems),
        'items' => $previewItems,
        'notes' => $notes,
        'invoice' => $invoiceData,
        'transactionId' => $transactionId,
    ], [], 201);
}

if ($method === 'GET' && $action === 'cashier.reservations') {
    require_permission($user, 'pos.order');

    $status = trim((string)($_GET['status'] ?? ''));
    $isFrontdesk = isset($_GET['frontdesk']) && $_GET['frontdesk'] === '1';
    $limit = (int)($_GET['limit'] ?? 200);
    $limit = max(20, min($limit, 500));

    $where = ' WHERE res.deleted_at IS NULL ';
    $params = [];

    if ($status !== '') {
        $where .= ' AND res.status = :status ';
        $params[':status'] = $status;
    } elseif ($isFrontdesk) {
        // For frontdesk: show confirmed + checked_in reservations
        $where .= ' AND res.status IN ("confirmed", "checked_in") ';
    } else {
        // Default: just confirmed
        $where .= ' AND res.status = "confirmed" ';
    }

    $sql = 'SELECT res.reservation_id,
                   COALESCE(res.reservation_code, CONCAT("RES-", res.reservation_id)) AS reservation_code,
                   res.check_in,
                   res.check_out,
                   res.status,
                   COALESCE(u.name, "Walk-in") AS guest_name,
                   GROUP_CONCAT(r.room_number ORDER BY r.room_number SEPARATOR ", ") AS room_numbers
            FROM reservations res
            LEFT JOIN guests g ON g.guest_id = res.guest_id
            LEFT JOIN users u ON u.user_id = g.user_id
            LEFT JOIN reservation_rooms rr ON rr.reservation_id = res.reservation_id
            LEFT JOIN rooms r ON r.room_id = rr.room_id
            ' . $where . '
            GROUP BY res.reservation_id, res.reservation_code, res.check_in, res.check_out, res.status, u.name
            ORDER BY res.created_at DESC
            LIMIT :limit';

    $stmt = db()->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    ok('hotel', 'cashier.reservations', 'confirmed', 'Cashier reservations loaded.', [
        'rows' => $stmt->fetchAll(),
        'isFrontdeskContext' => $isFrontdesk,
    ]);
}

if ($method === 'GET' && $action === 'room.statuses') {
    require_permission($user, 'pos.order');

    $stmt = db()->query('SELECT room_id, room_number, room_type, status, price, `rate`, pax, capacity, is_available, floor, image_url
                         FROM rooms
                         ORDER BY room_number ASC');

    ok('hotel', 'room.statuses', 'confirmed', 'Room statuses loaded.', [
        'rows' => $stmt ? $stmt->fetchAll() : [],
    ]);
}

if ($method === 'POST' && $action === 'room.status.update') {
    require_permission($user, 'pos.order');

    $payload = body_json();
    $errors = require_fields($payload, ['roomId', 'status']);
    if ($errors) {
        fail('hotel', 'room.status.update', 'failed', 'Validation failed.', $errors, 422);
    }

    $roomId = to_int($payload['roomId']);
    $status = strtolower(trim((string)$payload['status']));
    if ($roomId === null) {
        fail('hotel', 'room.status.update', 'failed', 'Invalid roomId.', [], 422);
    }

    $allowed = ['available', 'occupied', 'vacant_clean', 'dirty', 'maintenance', 'clean'];
    if (!in_array($status, $allowed, true)) {
        fail('hotel', 'room.status.update', 'failed', 'Invalid room status.', [], 422);
    }

    $roomStmt = db()->prepare('SELECT room_id, room_number FROM rooms WHERE room_id = :room_id LIMIT 1');
    $roomStmt->execute([':room_id' => $roomId]);
    $room = $roomStmt->fetch();
    if (!$room) {
        fail('hotel', 'room.status.update', 'failed', 'Room not found.', [], 404);
    }

    db()->beginTransaction();
    try {
        $update = db()->prepare('UPDATE rooms SET status = :status WHERE room_id = :room_id');
        $update->execute([
            ':status' => $status,
            ':room_id' => $roomId,
        ]);

        $log = db()->prepare('INSERT INTO room_status_logs (room_id, status, updated_at) VALUES (:room_id, :status, NOW())');
        $log->execute([
            ':room_id' => $roomId,
            ':status' => $status,
        ]);

        db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }

    audit_log((int)$user['user_id'], 'ROOM_STATUS_UPDATE', 'hotel', 'room', $roomId, [
        'status' => $status,
        'roomNumber' => $room['room_number'] ?? null,
    ]);

    ok('hotel', 'room.status.update', 'confirmed', 'Room status updated.', [
        'roomId' => $roomId,
        'status' => $status,
        'roomNumber' => $room['room_number'] ?? null,
    ]);
}

if ($method === 'POST' && $action === 'frontdesk.service.request') {
    require_permission($user, 'pos.order');

    $payload = body_json();
    $errors = require_fields($payload, ['roomNumber', 'serviceType']);
    if ($errors) {
        fail('hotel', 'frontdesk.service.request', 'failed', 'Validation failed.', $errors, 422);
    }

    $roomNumber = trim((string)$payload['roomNumber']);
    $serviceType = strtolower(trim((string)$payload['serviceType']));
    $allowedServices = [
        'housekeeping', 'laundry', 'maintenance', 'restaurant',
        'extra_bed', 'extra_pillow', 'extra_blanket', 'extra_towel',
        'wake_up_call', 'late_checkin_assistance'
    ];

    if ($roomNumber === '') {
        fail('hotel', 'frontdesk.service.request', 'failed', 'Room number is required.', [], 422);
    }
    if (!in_array($serviceType, $allowedServices, true)) {
        fail('hotel', 'frontdesk.service.request', 'failed', 'Invalid service type.', [], 422);
    }

    $message = 'Frontdesk service request: ' . strtoupper($serviceType) . ' for room ' . $roomNumber;
    $notificationId = insert_notification_message((int)$user['user_id'], $message, 'pending');
    audit_log((int)$user['user_id'], 'FRONTDESK_SERVICE_REQUEST', 'hotel', 'notification', $notificationId, [
        'roomNumber' => $roomNumber,
        'serviceType' => $serviceType,
    ]);

    // Map service slug => canonical service name and price
    $serviceNameMap = [
        'housekeeping' => 'Housekeeping',
        'laundry' => 'Laundry',
        'maintenance' => 'Maintenance',
        'restaurant' => 'Restaurant Follow-up',
        'extra_bed' => 'Extra bed',
        'extra_pillow' => 'Extra pillow',
        'extra_blanket' => 'Extra blanket',
        'extra_towel' => 'Extra towel',
        'wake_up_call' => 'Wake-up call',
        'late_checkin_assistance' => 'Late check-in assistance',
    ];
    $servicePriceMap = [
        'extra_bed' => 250.00,
        'extra_pillow' => 50.00,
        'extra_blanket' => 50.00,
        'extra_towel' => 25.00,
        'wake_up_call' => 0.00,
        'late_checkin_assistance' => 100.00,
    ];

    $serviceName = $serviceNameMap[$serviceType] ?? ucwords(str_replace('_', ' ', $serviceType));

    // Find existing service_id by name (case-insensitive), otherwise insert a new service row
    $svcStmt = db()->prepare('SELECT service_id FROM services WHERE LOWER(name) = :lname LIMIT 1');
    $svcStmt->execute([':lname' => strtolower($serviceName)]);
    $serviceId = $svcStmt->fetchColumn();
    if (!$serviceId) {
        $insertSvc = db()->prepare('INSERT INTO services (`name`, `description`, `price`) VALUES (:name, :desc, :price)');
        $insertSvc->execute([
            ':name' => $serviceName,
            ':desc' => $serviceName,
            ':price' => isset($servicePriceMap[$serviceType]) ? $servicePriceMap[$serviceType] : 0.00,
        ]);
        $serviceId = (int)db()->lastInsertId();
    }

    // Insert into service_requests for tracking
    $insReq = db()->prepare('INSERT INTO service_requests (service_id, reservation_id, guest_id, notes, status, request_date, created_at) VALUES (:service_id, NULL, NULL, :notes, "pending", NOW(), NOW())');
    $insReq->execute([
        ':service_id' => (int)$serviceId,
        ':notes' => null,
    ]);
    $serviceRequestId = (int)db()->lastInsertId();

    ok('hotel', 'frontdesk.service.request', 'confirmed', 'Service request submitted.', [
        'notificationId' => $notificationId,
        'requestId' => $serviceRequestId,
        'roomNumber' => $roomNumber,
        'serviceType' => $serviceType,
        'serviceId' => $serviceId,
    ], [], 201);
}

if ($method === 'POST' && $action === 'frontdesk.checkin') {
    require_permission($user, 'reservation.update');

    $payload = body_json();
    $errors = require_fields($payload, ['reservationId']);
    if ($errors) {
        fail('hotel', 'frontdesk.checkin', 'failed', 'Validation failed.', $errors, 422);
    }

    $reservationId = to_int($payload['reservationId']);
    if ($reservationId === null) {
        fail('hotel', 'frontdesk.checkin', 'failed', 'Invalid reservationId.', [], 422);
    }

    db()->beginTransaction();
    try {
        $roomStmt = db()->prepare('SELECT room_id FROM reservation_rooms WHERE reservation_id = :rid');
        $roomStmt->execute([':rid' => $reservationId]);
        $rooms = $roomStmt->fetchAll(PDO::FETCH_COLUMN, 0);

        $insertCheckin = db()->prepare('INSERT INTO checkins (reservation_id, room_id, checked_in_by) VALUES (:rid, :room_id, :checked_in_by)');
        $updateRoom = db()->prepare('UPDATE rooms SET status = "occupied" WHERE room_id = :room_id');
        foreach ($rooms as $rId) {
            $insertCheckin->execute([
                ':rid' => $reservationId,
                ':room_id' => (int)$rId,
                ':checked_in_by' => (int)$user['user_id'],
            ]);
            $updateRoom->execute([':room_id' => (int)$rId]);
        }

        $updateRes = db()->prepare('UPDATE reservations SET status = "checked_in" WHERE reservation_id = :rid');
        $updateRes->execute([':rid' => $reservationId]);

        db()->commit();
        $result = ['reservation_id' => $reservationId, 'status' => 'checked_in', 'rooms' => $rooms];
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        throw $e;
    }

    audit_log((int)$user['user_id'], 'FRONTDESK_CHECKIN', 'hotel', 'reservation', $reservationId);
    ok('hotel', 'frontdesk.checkin', 'confirmed', 'Reservation checked in.', [
        'checkIn' => $result,
    ]);
}

if ($method === 'POST' && $action === 'frontdesk.checkout') {
    require_permission($user, 'reservation.update');

    $payload = body_json();
    $errors = require_fields($payload, ['reservationId']);
    if ($errors) {
        fail('hotel', 'frontdesk.checkout', 'failed', 'Validation failed.', $errors, 422);
    }

    $reservationId = to_int($payload['reservationId']);
    if ($reservationId === null) {
        fail('hotel', 'frontdesk.checkout', 'failed', 'Invalid reservationId.', [], 422);
    }

    db()->beginTransaction();
    try {
        $roomStmt = db()->prepare('SELECT room_id FROM reservation_rooms WHERE reservation_id = :rid');
        $roomStmt->execute([':rid' => $reservationId]);
        $rooms = $roomStmt->fetchAll(PDO::FETCH_COLUMN, 0);

        $updateRoom = db()->prepare('UPDATE rooms SET status = "available" WHERE room_id = :room_id');
        foreach ($rooms as $rId) {
            $updateRoom->execute([':room_id' => (int)$rId]);
        }

        $checkoutStatus = supported_enum_value('reservations', 'status', ['checked_out', 'completed', 'paid'], 'paid');
        $updateRes = db()->prepare('UPDATE reservations SET status = :status WHERE reservation_id = :rid');
        $updateRes->execute([
            ':status' => $checkoutStatus,
            ':rid' => $reservationId,
        ]);

        $reservationStmt = db()->prepare('SELECT reservation_code, total_amount, guest_id FROM reservations WHERE reservation_id = :rid LIMIT 1');
        $reservationStmt->execute([':rid' => $reservationId]);
        $reservation = $reservationStmt->fetch();

        $invoice = [];
        if ($reservation) {
            $reservationCode = (string)($reservation['reservation_code'] ?? ('RES-' . $reservationId));
            $guestId = to_int($reservation['guest_id'] ?? null);
            $reservationTotal = max(0.0, (float)($reservation['total_amount'] ?? 0));

            $invoiceLookup = db()->prepare('SELECT invoice_id, invoice_no, grand_total FROM invoices WHERE reservation_id = :rid ORDER BY invoice_id DESC LIMIT 1');
            $invoiceLookup->execute([':rid' => $reservationId]);
            $existingInvoice = $invoiceLookup->fetch();

            if ($existingInvoice) {
                $invoiceId = (int)$existingInvoice['invoice_id'];
                $invoiceNo = (string)$existingInvoice['invoice_no'];
                $invoiceGrandTotal = (float)$existingInvoice['grand_total'];
            } else {
                $invoiceNo = 'INV-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(2)));
                $invoiceInsert = db()->prepare('INSERT INTO invoices (invoice_no, invoice_date, guest_id, reservation_id, subtotal, tax_amount, service_charge, discount_amount, grand_total, status, created_by)
                                                VALUES (:invoice_no, NOW(), :guest_id, :reservation_id, :subtotal, :tax_amount, :service_charge, :discount_amount, :grand_total, :status, :created_by)');
                $invoiceInsert->execute([
                    ':invoice_no' => $invoiceNo,
                    ':guest_id' => $guestId,
                    ':reservation_id' => $reservationId,
                    ':subtotal' => $reservationTotal,
                    ':tax_amount' => 0,
                    ':service_charge' => 0,
                    ':discount_amount' => 0,
                    ':grand_total' => $reservationTotal,
                    ':status' => 'unpaid',
                    ':created_by' => (int)$user['user_id'],
                ]);
                $invoiceId = (int)db()->lastInsertId();
                $invoiceGrandTotal = $reservationTotal;

                insert_invoice_item($invoiceId, 'ROOM', 'Room checkout - ' . $reservationCode, 1, $reservationTotal, $reservationTotal);
            }

            $sumStmt = db()->prepare('SELECT IFNULL(SUM(amount), 0) FROM payment_transactions WHERE invoice_id = :invoice_id AND status = "paid"');
            $sumStmt->execute([':invoice_id' => $invoiceId]);
            $paidBefore = (float)$sumStmt->fetchColumn();

            $transactionId = null;
            $balance = max(0, $invoiceGrandTotal - $paidBefore);
            if ($balance > 0) {
                $paymentInsert = db()->prepare('INSERT INTO payment_transactions (invoice_id, reservation_id, amount, payment_method, provider_reference, status, created_by)
                                                VALUES (:invoice_id, :reservation_id, :amount, :payment_method, :provider_reference, "paid", :created_by)');
                $paymentInsert->execute([
                    ':invoice_id' => $invoiceId,
                    ':reservation_id' => $reservationId,
                    ':amount' => $balance,
                    ':payment_method' => 'cash',
                    ':provider_reference' => 'FRONTDESK-CHECKOUT-' . $reservationId . '-' . date('YmdHis'),
                    ':created_by' => (int)$user['user_id'],
                ]);
                $transactionId = (int)db()->lastInsertId();
            }

            $sumStmt->execute([':invoice_id' => $invoiceId]);
            $paidAfter = (float)$sumStmt->fetchColumn();
            $status = $paidAfter >= $invoiceGrandTotal ? 'paid' : ($paidAfter > 0 ? 'partial' : 'unpaid');

            $updateInvoice = db()->prepare('UPDATE invoices SET status = :status WHERE invoice_id = :invoice_id');
            $updateInvoice->execute([
                ':status' => $status,
                ':invoice_id' => $invoiceId,
            ]);

            $invoice = [
                'invoiceId' => $invoiceId,
                'invoiceNo' => $invoiceNo,
                'grandTotal' => $invoiceGrandTotal,
                'paidTotal' => $paidAfter,
                'status' => $status,
                'transactionId' => $transactionId,
            ];
        }

        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        throw $e;
    }

    audit_log((int)$user['user_id'], 'FRONTDESK_CHECKOUT', 'hotel', 'reservation', $reservationId, [
        'invoice' => $invoice,
    ]);

    ok('hotel', 'frontdesk.checkout', 'confirmed', 'Reservation checked out.', [
        'checkout' => [
            'reservationId' => $reservationId,
            'status' => 'checked_out',
            'storedStatus' => $checkoutStatus,
        ],
        'invoice' => $invoice,
    ]);
}

if ($method === 'GET' && $action === 'restaurant.panel') {
    require_permission($user, 'pos.order');

    $limit = (int)($_GET['limit'] ?? 120);
    $limit = max(20, min($limit, 400));

    $detailsExpr = audit_details_select_expr('a');

    $sql = "SELECT a.log_id,
                   a.entity_id,
                   a.created_at,
                   $detailsExpr AS details_json,
                   'pending' AS queue_status
            FROM audit_logs a
            WHERE a.action = 'CASHIER_CHECKOUT'
            ORDER BY a.log_id DESC
            LIMIT :limit";

    $stmt = db()->prepare($sql);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    $rows = [];
    $topItemCounter = [];
    $totalSales = 0.0;
    $pendingOrders = 0;

    foreach ($stmt->fetchAll() as $row) {
        $detailsRaw = $row['details_json'] ?? null;
        $details = [];
        if (is_string($detailsRaw) && $detailsRaw !== '') {
            $decoded = json_decode($detailsRaw, true);
            if (is_array($decoded)) {
                $details = $decoded;
            }
        } elseif (is_array($detailsRaw)) {
            $details = $detailsRaw;
        }

        $items = is_array($details['items'] ?? null) ? $details['items'] : [];
        $restaurantItems = [];
        foreach ($items as $item) {
            $category = strtolower(trim((string)($item['category'] ?? '')));
            if (in_array($category, ['food', 'drink'], true)) {
                $restaurantItems[] = $item;
            }
        }

        if (count($restaurantItems) === 0) {
            continue;
        }

        $itemsCount = 0;
        $itemNames = [];
        foreach ($restaurantItems as $item) {
            $qty = max(1, to_int($item['quantity'] ?? 1) ?? 1);
            $name = trim((string)($item['name'] ?? 'Item'));
            $itemsCount += $qty;
            if ($name !== '') {
                $topItemCounter[$name] = ($topItemCounter[$name] ?? 0) + $qty;
                if (count($itemNames) < 3) {
                    $itemNames[] = $name;
                }
            }
        }

        $status = strtolower((string)($row['queue_status'] ?? 'pending'));
        if ($status !== 'processed') {
            $pendingOrders += 1;
        }

        $total = (float)($details['total'] ?? 0);
        $totalSales += $total;

        $rows[] = [
            'requestId' => to_int($row['entity_id'] ?? null),
            'createdAt' => $row['created_at'] ?? null,
            'status' => $status,
            'guestName' => (string)($details['guestName'] ?? 'Walk-in Customer'),
            'reservationLabel' => (string)($details['reservationLabel'] ?? 'Walk-in'),
            'tableNumber' => (string)($details['tableNumber'] ?? ''),
            'ticketNo' => (string)($details['ticketNo'] ?? ''),
            'itemsCount' => $itemsCount,
            'itemPreview' => implode(', ', $itemNames),
            'total' => $total,
        ];
    }

    arsort($topItemCounter);
    $topItems = [];
    foreach (array_slice($topItemCounter, 0, 10, true) as $name => $qty) {
        $topItems[] = [
            'name' => $name,
            'quantity' => $qty,
        ];
    }

    $totalOrders = count($rows);
    $averageTicket = $totalOrders > 0 ? ($totalSales / $totalOrders) : 0.0;

    ok('hotel', 'restaurant.panel', 'confirmed', 'Restaurant panel loaded.', [
        'summary' => [
            'totalOrders' => $totalOrders,
            'totalSales' => $totalSales,
            'averageTicket' => round($averageTicket, 2),
            'pendingOrders' => $pendingOrders,
        ],
        'rows' => $rows,
        'topItems' => $topItems,
    ]);
}

if ($method === 'GET' && $action === 'availability') {
    require_permission($user, 'reservation.create');

    $checkIn = $_GET['checkIn'] ?? null;
    $checkOut = $_GET['checkOut'] ?? null;
    if (!$checkIn || !$checkOut) {
        fail('hotel', 'availability', 'failed', 'checkIn and checkOut are required.', [
            ['field' => 'checkIn/checkOut', 'message' => 'Both dates are required.'],
        ], 422);
    }

    $sql = 'SELECT r.room_id, r.room_number, r.room_type, r.price, r.capacity, r.status
            FROM rooms r
            WHERE r.deleted_at IS NULL
              AND r.room_id NOT IN (
                SELECT rr.room_id
                FROM reservation_rooms rr
                JOIN reservations res ON res.reservation_id = rr.reservation_id
                WHERE res.deleted_at IS NULL
                  AND res.status IN ("pending", "confirmed", "checked_in")
                  AND NOT (:check_out <= res.check_in OR :check_in >= res.check_out)
              )
            ORDER BY r.price ASC';
    $stmt = db()->prepare($sql);
    $stmt->execute([
        ':check_in' => $checkIn,
        ':check_out' => $checkOut,
    ]);

    ok('hotel', 'availability', 'confirmed', 'Room availability loaded.', [
        'checkIn' => $checkIn,
        'checkOut' => $checkOut,
        'rooms' => $stmt->fetchAll(),
    ]);
}

if ($method === 'POST' && $action === 'reservation.create') {
    require_permission($user, 'reservation.create');
    $payload = body_json();

    $errors = require_fields($payload, ['guestId', 'checkIn', 'checkOut', 'roomId']);
    if ($errors) {
        fail('hotel', 'reservation.create', 'failed', 'Validation failed.', $errors, 422);
    }

    $guestId = to_int($payload['guestId']);
    $roomId = to_int($payload['roomId']);
    $adultCount = max(1, to_int($payload['adultCount'] ?? 1) ?? 1);
    $childCount = max(0, to_int($payload['childCount'] ?? 0) ?? 0);

    if ($guestId === null || $roomId === null) {
        fail('hotel', 'reservation.create', 'failed', 'Invalid guestId or roomId.', [], 422);
    }

    $checkIn = (string)$payload['checkIn'];
    $checkOut = (string)$payload['checkOut'];
    if ($checkOut <= $checkIn) {
        fail('hotel', 'reservation.create', 'failed', 'checkOut must be later than checkIn.', [], 422);
    }

    $guestStmt = db()->prepare('SELECT guest_id FROM guests WHERE guest_id = :gid LIMIT 1');
    $guestStmt->execute([':gid' => $guestId]);
    $guestRow = $guestStmt->fetch();
    if (!$guestRow) {
        fail('hotel', 'reservation.create', 'failed', 'Guest not found.', [], 404);
    }

    $roomStmt = db()->prepare('SELECT room_id, category_id, room_number, room_type, price, capacity, status
                             FROM rooms
                             WHERE deleted_at IS NULL
                               AND room_id = :room_id
                             LIMIT 1');
    $roomStmt->execute([':room_id' => $roomId]);
    $roomRow = $roomStmt->fetch();
    if (!$roomRow) {
        fail('hotel', 'reservation.create', 'failed', 'Selected room could not be found.', [], 404);
    }

    db()->beginTransaction();
    try {
        $reservationCode = sprintf('RES-%s-%s', gmdate('YmdHis'), substr(bin2hex(random_bytes(4)), 0, 8));
        $roomRate = (float)($roomRow['price'] ?? 0);
        $reservationTotal = round($roomRate * 1.1, 2);

        $reservationStmt = db()->prepare('INSERT INTO reservations (
                                              guest_id,
                                              created_by,
                                              status,
                                              check_in,
                                              check_out,
                                              checkin_date,
                                              checkout_date,
                                              reservation_code,
                                              total_amount,
                                              adult_count,
                                              child_count,
                                              source_channel,
                                              special_requests
                                          ) VALUES (
                                              :guest_id,
                                              :created_by,
                                              :status,
                                              :check_in,
                                              :check_out,
                                              :checkin_date,
                                              :checkout_date,
                                              :reservation_code,
                                              :total_amount,
                                              :adult_count,
                                              :child_count,
                                              :source_channel,
                                              :special_requests
                                          )');
        $reservationStmt->execute([
            ':guest_id' => (int)$guestId,
            ':created_by' => (int)$user['user_id'],
            ':status' => 'pending',
            ':check_in' => $checkIn,
            ':check_out' => $checkOut,
            ':checkin_date' => $checkIn,
            ':checkout_date' => $checkOut,
            ':reservation_code' => $reservationCode,
            ':total_amount' => $reservationTotal,
            ':adult_count' => $adultCount,
            ':child_count' => $childCount,
            ':source_channel' => 'staff',
            ':special_requests' => (string)($payload['specialRequests'] ?? ''),
        ]);

        $reservationId = (int)db()->lastInsertId();

        $reservationRoomStmt = db()->prepare('INSERT INTO reservation_rooms (
                                                  reservation_id,
                                                  room_id,
                                                  category_id,
                                                  price,
                                                  num_guests
                                              ) VALUES (
                                                  :reservation_id,
                                                  :room_id,
                                                  :category_id,
                                                  :price,
                                                  :num_guests
                                              )');
        $reservationRoomStmt->execute([
            ':reservation_id' => $reservationId,
            ':room_id' => (int)$roomRow['room_id'],
            ':category_id' => (int)($roomRow['category_id'] ?? 0),
            ':price' => $roomRate,
            ':num_guests' => max(1, $adultCount + $childCount),
        ]);

        db()->commit();
        $reservation = [
            'reservation_id' => $reservationId,
            'reservation_code' => $reservationCode,
            'status' => 'pending',
            'room_id' => (int)$roomRow['room_id'],
        ];
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        throw $e;
    }

    audit_log((int)$user['user_id'], 'RESERVATION_CREATE', 'hotel', 'reservation', (int)($reservation['reservation_id'] ?? 0), $payload);

    ok('hotel', 'reservation.create', 'confirmed', 'Reservation created.', [
        'reservation' => $reservation,
    ]);
}

if ($method === 'POST' && $action === 'reservation.cancel') {
    require_permission($user, 'reservation.cancel');
    $payload = body_json();
    $errors = require_fields($payload, ['reservationId']);
    if ($errors) {
        fail('hotel', 'reservation.cancel', 'failed', 'Validation failed.', $errors, 422);
    }

    $reservationId = to_int($payload['reservationId']);
    if ($reservationId === null) {
        fail('hotel', 'reservation.cancel', 'failed', 'Invalid reservationId.', [], 422);
    }

    db()->beginTransaction();
    try {
        $roomIdsStmt = db()->prepare('SELECT room_id FROM reservation_rooms WHERE reservation_id = :rid');
        $roomIdsStmt->execute([':rid' => $reservationId]);
        $roomIds = $roomIdsStmt->fetchAll();

        $stmt = db()->prepare('UPDATE reservations SET status = "cancelled", cancelled_at = NOW() WHERE reservation_id = :rid');
        $stmt->execute([':rid' => $reservationId]);

        foreach ($roomIds as $roomRow) {
            $updateRoom = db()->prepare('UPDATE rooms SET status = "available" WHERE room_id = :room_id');
            $updateRoom->execute([':room_id' => (int)$roomRow['room_id']]);
        }

        db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }

    audit_log((int)$user['user_id'], 'RESERVATION_CANCEL', 'hotel', 'reservation', $reservationId);
    ok('hotel', 'reservation.cancel', 'cancelled', 'Reservation cancelled.', ['reservationId' => $reservationId]);
}

if ($method === 'POST' && $action === 'reservation.archive') {
    require_permission($user, 'reservation.cancel');
    $payload = body_json();
    $errors = require_fields($payload, ['reservationId']);
    if ($errors) {
        fail('hotel', 'reservation.archive', 'failed', 'Validation failed.', $errors, 422);
    }

    $reservationId = to_int($payload['reservationId']);
    if ($reservationId === null) {
        fail('hotel', 'reservation.archive', 'failed', 'Invalid reservationId.', [], 422);
    }

    $archive = db()->prepare('UPDATE reservations
                              SET deleted_at = NOW(),
                                  cancelled_at = COALESCE(cancelled_at, NOW()),
                                  status = "cancelled"
                              WHERE reservation_id = :rid
                                AND deleted_at IS NULL');
    $archive->execute([':rid' => $reservationId]);

    if ($archive->rowCount() === 0) {
        fail('hotel', 'reservation.archive', 'failed', 'Reservation not found or already archived.', [], 404);
    }

    audit_log((int)$user['user_id'], 'RESERVATION_ARCHIVE', 'hotel', 'reservation', $reservationId);
    ok('hotel', 'reservation.archive', 'confirmed', 'Reservation archived (soft delete).', ['reservationId' => $reservationId]);
}

if ($method === 'GET' && $action === 'reservations.archived') {
    require_permission($user, 'reservation.update');

    [$page, $size, $offset] = paginate();
    $q = trim((string)($_GET['q'] ?? ''));

    $where = ' WHERE res.deleted_at IS NOT NULL ';

    if ($q !== '') {
        $where .= ' AND (u.name LIKE :q_name OR res.reservation_code LIKE :q_code) ';
    }

    $countSql = 'SELECT COUNT(*)
                 FROM reservations res
                 JOIN guests g ON g.guest_id = res.guest_id
                 JOIN users u ON u.user_id = g.user_id
                 ' . $where;
    $countStmt = db()->prepare($countSql);
    if ($q !== '') {
        $countStmt->bindValue(':q_name', '%' . $q . '%', PDO::PARAM_STR);
        $countStmt->bindValue(':q_code', '%' . $q . '%', PDO::PARAM_STR);
    }
    $countStmt->execute();
    $totalRows = (int)$countStmt->fetchColumn();

    $sql = 'SELECT res.reservation_id, res.reservation_code, res.check_in, res.check_out, res.status, res.deleted_at,
                   u.name AS guest_name,
                   GROUP_CONCAT(r.room_number ORDER BY r.room_number SEPARATOR ", ") AS room_numbers
            FROM reservations res
            JOIN guests g ON g.guest_id = res.guest_id
            JOIN users u ON u.user_id = g.user_id
            LEFT JOIN reservation_rooms rr ON rr.reservation_id = res.reservation_id
            LEFT JOIN rooms r ON r.room_id = rr.room_id
            ' . $where . '
            GROUP BY res.reservation_id, res.reservation_code, res.check_in, res.check_out, res.status, u.name, res.deleted_at
            ORDER BY res.deleted_at DESC
            LIMIT :size OFFSET :offset';

    $stmt = db()->prepare($sql);
    if ($q !== '') {
        $stmt->bindValue(':q_name', '%' . $q . '%', PDO::PARAM_STR);
        $stmt->bindValue(':q_code', '%' . $q . '%', PDO::PARAM_STR);
    }
    $stmt->bindValue(':size', $size, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    ok('hotel', 'reservations.archived', 'ok', 'Archived reservations loaded.', [
        'rows' => $stmt->fetchAll(),
        'page' => [
            'number' => $page,
            'size' => $size,
            'totalRows' => $totalRows,
            'totalPages' => (int)ceil($totalRows / max(1, $size)),
            'filters' => [
                'q' => $q,
            ],
        ],
    ]);
}

if ($method === 'POST' && $action === 'reservation.archive_all') {
    require_permission($user, 'reservation.cancel');

    $update = db()->prepare('UPDATE reservations SET deleted_at = NOW(), cancelled_at = COALESCE(cancelled_at, NOW()), status = "cancelled" WHERE deleted_at IS NULL');
    $update->execute();
    $count = $update->rowCount();

    audit_log((int)$user['user_id'], 'RESERVATION_ARCHIVE_ALL', 'hotel', 'reservation', null);
    ok('hotel', 'reservation.archive_all', 'ok', 'Archived reservations.', ['archivedCount' => $count]);
}

if ($method === 'POST' && $action === 'checkin') {
    require_permission($user, 'checkin.process');
    $payload = body_json();
    $errors = require_fields($payload, ['reservationId']);
    if ($errors) {
        fail('hotel', 'checkin', 'failed', 'Validation failed.', $errors, 422);
    }
    $reservationId = to_int($payload['reservationId']);
    if ($reservationId === null) {
        fail('hotel', 'checkin', 'failed', 'Invalid reservationId.', [], 422);
    }

    db()->beginTransaction();
    try {
        $roomStmt = db()->prepare('SELECT room_id FROM reservation_rooms WHERE reservation_id = :rid');
        $roomStmt->execute([':rid' => $reservationId]);
        $rooms = $roomStmt->fetchAll(PDO::FETCH_COLUMN, 0);

        $insertCheckin = db()->prepare('INSERT INTO checkins (reservation_id, room_id, checked_in_by) VALUES (:rid, :room_id, :checked_in_by)');
        $updateRoom = db()->prepare('UPDATE rooms SET status = "occupied" WHERE room_id = :room_id');
        foreach ($rooms as $rId) {
            $insertCheckin->execute([
                ':rid' => $reservationId,
                ':room_id' => (int)$rId,
                ':checked_in_by' => (int)$user['user_id'],
            ]);
            $updateRoom->execute([':room_id' => (int)$rId]);
        }

        $updateRes = db()->prepare('UPDATE reservations SET status = "checked_in" WHERE reservation_id = :rid');
        $updateRes->execute([':rid' => $reservationId]);

        db()->commit();
        $result = ['reservation_id' => $reservationId, 'status' => 'checked_in', 'rooms' => $rooms];
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        throw $e;
    }

    audit_log((int)$user['user_id'], 'CHECKIN', 'hotel', 'reservation', $reservationId);
    ok('hotel', 'checkin', 'confirmed', 'Guest check-in completed.', ['checkIn' => $result]);
}

if ($method === 'POST' && $action === 'checkout') {
    require_permission($user, 'checkout.process');
    $payload = body_json();
    $errors = require_fields($payload, ['reservationId']);
    if ($errors) {
        fail('hotel', 'checkout', 'failed', 'Validation failed.', $errors, 422);
    }
    $reservationId = to_int($payload['reservationId']);
    if ($reservationId === null) {
        fail('hotel', 'checkout', 'failed', 'Invalid reservationId.', [], 422);
    }

    db()->beginTransaction();
    try {
        $roomStmt = db()->prepare('SELECT room_id FROM reservation_rooms WHERE reservation_id = :rid');
        $roomStmt->execute([':rid' => $reservationId]);
        $rooms = $roomStmt->fetchAll(PDO::FETCH_COLUMN, 0);

        $updateRoom = db()->prepare('UPDATE rooms SET status = "available" WHERE room_id = :room_id');
        foreach ($rooms as $rId) {
            $updateRoom->execute([':room_id' => (int)$rId]);
        }

        $checkoutStatus = supported_enum_value('reservations', 'status', ['checked_out', 'completed', 'paid'], 'paid');
        $updateRes = db()->prepare('UPDATE reservations SET status = :status WHERE reservation_id = :rid');
        $updateRes->execute([
            ':status' => $checkoutStatus,
            ':rid' => $reservationId,
        ]);

        db()->commit();
        $invoice = [];
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        throw $e;
    }

    audit_log((int)$user['user_id'], 'CHECKOUT', 'hotel', 'reservation', $reservationId, ['invoice' => $invoice]);

    ok('hotel', 'checkout', 'confirmed', 'Guest checkout completed and invoice generated.', [
        'checkout' => [
            'reservationId' => $reservationId,
            'status' => 'checked_out',
            'storedStatus' => $checkoutStatus,
        ],
        'invoice' => $invoice,
    ]);
}

if ($method === 'GET' && $action === 'reservations') {
    require_permission($user, 'reservation.update');

    [$page, $size, $offset] = paginate();
    $q = trim((string)($_GET['q'] ?? ''));
    $status = trim((string)($_GET['status'] ?? ''));

    $where = ' WHERE res.deleted_at IS NULL ';

    if ($status !== '') {
        $where .= ' AND res.status = :status ';
    }
    if ($q !== '') {
        $where .= ' AND (u.name LIKE :q_name OR res.reservation_code LIKE :q_code) ';
    }

    $countSql = 'SELECT COUNT(*)
                 FROM reservations res
                 JOIN guests g ON g.guest_id = res.guest_id
                 JOIN users u ON u.user_id = g.user_id
                 ' . $where;
    $countStmt = db()->prepare($countSql);
    if ($status !== '') {
        $countStmt->bindValue(':status', $status, PDO::PARAM_STR);
    }
    if ($q !== '') {
        $countStmt->bindValue(':q_name', '%' . $q . '%', PDO::PARAM_STR);
        $countStmt->bindValue(':q_code', '%' . $q . '%', PDO::PARAM_STR);
    }
    $countStmt->execute();
    $totalRows = (int)$countStmt->fetchColumn();

    $sql = 'SELECT res.reservation_id, res.reservation_code, res.check_in, res.check_out, res.status,
                   u.name AS guest_name,
                   GROUP_CONCAT(r.room_number ORDER BY r.room_number SEPARATOR ", ") AS room_numbers
            FROM reservations res
            JOIN guests g ON g.guest_id = res.guest_id
            JOIN users u ON u.user_id = g.user_id
            LEFT JOIN reservation_rooms rr ON rr.reservation_id = res.reservation_id
            LEFT JOIN rooms r ON r.room_id = rr.room_id
            ' . $where . '
            GROUP BY res.reservation_id, res.reservation_code, res.check_in, res.check_out, res.status, u.name
            ORDER BY res.created_at DESC
            LIMIT :size OFFSET :offset';

    $stmt = db()->prepare($sql);
    if ($status !== '') {
        $stmt->bindValue(':status', $status, PDO::PARAM_STR);
    }
    if ($q !== '') {
        $stmt->bindValue(':q_name', '%' . $q . '%', PDO::PARAM_STR);
        $stmt->bindValue(':q_code', '%' . $q . '%', PDO::PARAM_STR);
    }
    $stmt->bindValue(':size', $size, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    ok('hotel', 'reservations', 'confirmed', 'Reservations loaded.', [
        'rows' => $stmt->fetchAll(),
        'page' => [
            'number' => $page,
            'size' => $size,
            'totalRows' => $totalRows,
            'totalPages' => (int)ceil($totalRows / max(1, $size)),
            'filters' => [
                'status' => $status,
                'q' => $q,
            ],
        ],
    ]);
}

if ($method === 'GET' && $action === 'rooms.list') {
    $categoryId = to_int($_GET['categoryId'] ?? null);
    $q = trim((string)($_GET['q'] ?? ''));
    $type = trim((string)($_GET['type'] ?? ''));
    $status = trim((string)($_GET['status'] ?? ''));

    $sql = 'SELECT r.room_id, r.room_number, r.room_type, r.capacity, r.price, r.status,
                   r.category_id, r.rate_label, r.stay_time_label, r.is_air_conditioned,
                   r.includes_breakfast, r.inclusions, r.room_description, r.image_url, r.additional_hour_rate,
                     rc.name AS category_name
                 FROM rooms r
                 LEFT JOIN room_categories rc ON rc.category_id = r.category_id
            WHERE 1 = 1';
    $params = [];

    if ($q !== '') {
        $sql .= ' AND (r.room_number LIKE :q_room OR r.room_type LIKE :q_type OR rc.name LIKE :q_category)';
        $params[':q_room'] = '%' . $q . '%';
        $params[':q_type'] = '%' . $q . '%';
        $params[':q_category'] = '%' . $q . '%';
    }
    if ($categoryId !== null) {
        $sql .= ' AND r.category_id = :category_id';
        $params[':category_id'] = $categoryId;
    }
    if ($type !== '') {
        $sql .= ' AND r.room_type = :type';
        $params[':type'] = $type;
    }
    if ($status !== '') {
        $sql .= ' AND r.status = :status';
        $params[':status'] = $status;
    }

    $sql .= ' ORDER BY r.room_number ASC';

    try {
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
    } catch (Throwable $e) {
        app_log_error('ROOMS_LIST_FAILED', $e->getMessage(), ['q' => $q, 'type' => $type, 'status' => $status]);
        $rows = [];
    }

    ok('hotel', 'rooms.list', 'confirmed', 'Rooms loaded.', ['rows' => $rows]);
}

if ($method === 'GET' && $action === 'room_categories.list') {
    try {
        $stmt = db()->query('SELECT category_id, name, description FROM room_categories ORDER BY name ASC');
        ok('hotel', 'room_categories.list', 'confirmed', 'Room categories loaded.', ['rows' => $stmt->fetchAll()]);
    } catch (Throwable $e) {
        app_log_error('ROOM_CATEGORIES_LIST_FAILED', $e->getMessage(), []);
        ok('hotel', 'room_categories.list', 'confirmed', 'Room categories loaded.', ['rows' => []]);
    }
}

if ($method === 'GET' && $action === 'rooms.get') {
    $roomId = to_int($_GET['id'] ?? null);
    if ($roomId === null) {
        fail('hotel', 'rooms.get', 'failed', 'Room ID is required.', [], 422);
    }

    $stmt = db()->prepare('SELECT r.room_id, r.room_number, r.room_type, r.capacity, r.price, r.status,
                                  r.category_id, r.rate_label, r.stay_time_label, r.is_air_conditioned,
                                  r.includes_breakfast, r.inclusions, r.room_description, r.image_url, r.additional_hour_rate,
                                  rc.name AS category_name
                          FROM rooms r
                              LEFT JOIN room_categories rc ON rc.category_id = r.category_id
                          WHERE r.room_id = :id');
    $stmt->execute([':id' => $roomId]);
    $room = $stmt->fetch();

    if (!$room) {
        fail('hotel', 'rooms.get', 'failed', 'Room not found.', [], 404);
    }

    ok('hotel', 'rooms.get', 'confirmed', 'Room loaded.', ['room' => $room]);
}

if ($method === 'POST' && $action === 'rooms.create') {
    if (strtolower((string)$user['role']) !== 'admin') {
        fail('hotel', 'rooms.create', 'failed', 'Admin access required.', [], 403);
    }
    $payload = body_json();
    $errors = require_fields($payload, ['roomNumber', 'roomType', 'capacity', 'price']);
    if ($errors) {
        fail('hotel', 'rooms.create', 'failed', 'Validation failed.', $errors, 422);
    }

    $categoryId = to_int($payload['categoryId'] ?? null);
    $roomNumber = trim((string)($payload['roomNumber'] ?? ''));
    $roomType = trim((string)($payload['roomType'] ?? ''));
    $rateLabel = trim((string)($payload['rateLabel'] ?? ''));
    $stayTimeLabel = trim((string)($payload['stayTimeLabel'] ?? ''));
    $capacity = to_int($payload['capacity'] ?? 1);
    $price = (float)($payload['price'] ?? 0);
    $additionalHourRate = $payload['additionalHourRate'] === null || $payload['additionalHourRate'] === ''
        ? null
        : (float)$payload['additionalHourRate'];
    $isAirConditioned = to_int($payload['isAirConditioned'] ?? 1) === 0 ? 0 : 1;
    $includesBreakfast = to_int($payload['includesBreakfast'] ?? 0) === 1 ? 1 : 0;
    $inclusions = trim((string)($payload['inclusions'] ?? ''));
    $roomDescription = trim((string)($payload['roomDescription'] ?? ''));
    $imageUrl = trim((string)($payload['imageUrl'] ?? ''));
    $status = trim((string)($payload['status'] ?? 'available'));

    if (!$roomNumber) {
        fail('hotel', 'rooms.create', 'failed', 'Room number cannot be empty.', [], 422);
    }

    if (!$roomType) {
        fail('hotel', 'rooms.create', 'failed', 'Room type cannot be empty.', [], 422);
    }

    if ($capacity < 1) {
        fail('hotel', 'rooms.create', 'failed', 'Capacity must be at least 1.', [], 422);
    }

    if ($price < 0) {
        fail('hotel', 'rooms.create', 'failed', 'Price cannot be negative.', [], 422);
    }

    try {
        $stmt = db()->prepare('INSERT INTO rooms (room_number, category_id, room_type, rate_label, stay_time_label, capacity, price, additional_hour_rate, is_air_conditioned, includes_breakfast, inclusions, room_description, image_url, status)
                              VALUES (:room_number, :category_id, :room_type, :rate_label, :stay_time_label, :capacity, :price, :additional_hour_rate, :is_air_conditioned, :includes_breakfast, :inclusions, :room_description, :image_url, :status)');
        $stmt->execute([
            ':room_number' => $roomNumber,
            ':category_id' => $categoryId,
            ':room_type' => $roomType,
            ':rate_label' => $rateLabel !== '' ? $rateLabel : null,
            ':stay_time_label' => $stayTimeLabel !== '' ? $stayTimeLabel : null,
            ':capacity' => $capacity,
            ':price' => $price,
            ':additional_hour_rate' => $additionalHourRate,
            ':is_air_conditioned' => $isAirConditioned,
            ':includes_breakfast' => $includesBreakfast,
            ':inclusions' => $inclusions !== '' ? $inclusions : null,
            ':room_description' => $roomDescription !== '' ? $roomDescription : null,
            ':image_url' => $imageUrl !== '' ? $imageUrl : null,
            ':status' => $status,
        ]);

        $roomId = (int)db()->lastInsertId();
        audit_log((int)$user['user_id'], 'ROOM_CREATE', 'hotel', 'rooms', $roomId, $payload);

        ok('hotel', 'rooms.create', 'confirmed', 'Room created successfully.', ['roomId' => $roomId]);
    } catch (Exception $e) {
        fail('hotel', 'rooms.create', 'failed', 'Failed to create room: ' . $e->getMessage(), [], 500);
    }
}

if ($method === 'POST' && $action === 'rooms.update') {
    if (strtolower((string)$user['role']) !== 'admin') {
        fail('hotel', 'rooms.update', 'failed', 'Admin access required.', [], 403);
    }
    $payload = body_json();
    $roomId = to_int($payload['roomId'] ?? null);
    if ($roomId === null) {
        fail('hotel', 'rooms.update', 'failed', 'Room ID is required.', [], 422);
    }

    $categoryId = to_int($payload['categoryId'] ?? null);
    $roomNumber = trim((string)($payload['roomNumber'] ?? ''));
    $roomType = trim((string)($payload['roomType'] ?? ''));
    $rateLabel = trim((string)($payload['rateLabel'] ?? ''));
    $stayTimeLabel = trim((string)($payload['stayTimeLabel'] ?? ''));
    $capacity = to_int($payload['capacity'] ?? 1);
    $price = (float)($payload['price'] ?? 0);
    $additionalHourRate = $payload['additionalHourRate'] === null || $payload['additionalHourRate'] === ''
        ? null
        : (float)$payload['additionalHourRate'];
    $isAirConditioned = to_int($payload['isAirConditioned'] ?? 1) === 0 ? 0 : 1;
    $includesBreakfast = to_int($payload['includesBreakfast'] ?? 0) === 1 ? 1 : 0;
    $inclusions = trim((string)($payload['inclusions'] ?? ''));
    $roomDescription = trim((string)($payload['roomDescription'] ?? ''));
    $imageUrl = trim((string)($payload['imageUrl'] ?? ''));
    $status = trim((string)($payload['status'] ?? 'available'));

    if (!$roomNumber) {
        fail('hotel', 'rooms.update', 'failed', 'Room number cannot be empty.', [], 422);
    }

    if (!$roomType) {
        fail('hotel', 'rooms.update', 'failed', 'Room type cannot be empty.', [], 422);
    }

    if ($capacity < 1) {
        fail('hotel', 'rooms.update', 'failed', 'Capacity must be at least 1.', [], 422);
    }

    if ($price < 0) {
        fail('hotel', 'rooms.update', 'failed', 'Price cannot be negative.', [], 422);
    }

    try {
        $stmt = db()->prepare('UPDATE rooms
                              SET room_number = :room_number,
                                  category_id = :category_id,
                                  room_type = :room_type,
                                  rate_label = :rate_label,
                                  stay_time_label = :stay_time_label,
                                  capacity = :capacity,
                                  price = :price,
                                  additional_hour_rate = :additional_hour_rate,
                                  is_air_conditioned = :is_air_conditioned,
                                  includes_breakfast = :includes_breakfast,
                                  inclusions = :inclusions,
                                  room_description = :room_description,
                                  image_url = :image_url,
                                  status = :status
                              WHERE room_id = :id');
        $stmt->execute([
            ':room_number' => $roomNumber,
            ':category_id' => $categoryId,
            ':room_type' => $roomType,
            ':rate_label' => $rateLabel !== '' ? $rateLabel : null,
            ':stay_time_label' => $stayTimeLabel !== '' ? $stayTimeLabel : null,
            ':capacity' => $capacity,
            ':price' => $price,
            ':additional_hour_rate' => $additionalHourRate,
            ':is_air_conditioned' => $isAirConditioned,
            ':includes_breakfast' => $includesBreakfast,
            ':inclusions' => $inclusions !== '' ? $inclusions : null,
            ':room_description' => $roomDescription !== '' ? $roomDescription : null,
            ':image_url' => $imageUrl !== '' ? $imageUrl : null,
            ':status' => $status,
            ':id' => $roomId,
        ]);

        audit_log((int)$user['user_id'], 'ROOM_UPDATE', 'hotel', 'rooms', $roomId, $payload);

        ok('hotel', 'rooms.update', 'confirmed', 'Room updated successfully.', ['roomId' => $roomId]);
    } catch (Exception $e) {
        fail('hotel', 'rooms.update', 'failed', 'Failed to update room: ' . $e->getMessage(), [], 500);
    }
}

if ($method === 'POST' && $action === 'rooms.delete') {
    if (strtolower((string)$user['role']) !== 'admin') {
        fail('hotel', 'rooms.delete', 'failed', 'Admin access required.', [], 403);
    }
    $roomId = to_int($_GET['id'] ?? null);
    if ($roomId === null) {
        fail('hotel', 'rooms.delete', 'failed', 'Room ID is required.', [], 422);
    }

    try {
        $stmt = db()->prepare('DELETE FROM rooms WHERE room_id = :id');
        $stmt->execute([':id' => $roomId]);

        audit_log((int)$user['user_id'], 'ROOM_DELETE', 'hotel', 'rooms', $roomId, []);

        ok('hotel', 'rooms.delete', 'confirmed', 'Room deleted successfully.', []);
    } catch (Exception $e) {
        fail('hotel', 'rooms.delete', 'failed', 'Failed to delete room: ' . $e->getMessage(), [], 500);
    }
}

// ===== RESERVATION APPROVAL/REJECTION ENDPOINTS =====

if ($method === 'GET' && $action === 'frontdesk.pending.reservations') {
    require_permission($user, 'reservations');
    
    $search = trim((string)($_GET['search'] ?? ''));
    $page = max(1, to_int($_GET['page'] ?? 1) ?? 1);
    $limit = max(1, to_int($_GET['limit'] ?? 20) ?? 20);
    $offset = ($page - 1) * $limit;
    
    try {
        $countStmt = db()->prepare('
            SELECT COUNT(*) as total
            FROM reservations res
            JOIN guests g ON g.guest_id = res.guest_id
            WHERE res.status = "pending" AND res.deleted_at IS NULL
        ');
        $countStmt->execute();
        $countRow = $countStmt->fetch();
        $total = (int)($countRow['total'] ?? 0);
        
        $dataStmt = db()->prepare('
            SELECT 
                res.reservation_id,
                res.reservation_code,
                res.status,
                res.check_in,
                res.check_out,
                res.total_amount,
                res.adult_count,
                res.child_count,
                res.special_requests,
                res.created_at,
                g.guest_id,
                g.first_name,
                g.last_name,
                g.email,
                g.contact_number,
                GROUP_CONCAT(r.room_number SEPARATOR ", ") as room_numbers,
                GROUP_CONCAT(rc.name SEPARATOR ", ") as room_categories,
                COUNT(DISTINCT rr.room_id) as room_count
            FROM reservations res
            JOIN guests g ON g.guest_id = res.guest_id
            LEFT JOIN reservation_rooms rr ON rr.reservation_id = res.reservation_id
            LEFT JOIN rooms r ON r.room_id = rr.room_id
            LEFT JOIN room_categories rc ON rc.category_id = r.category_id
            WHERE res.status = "pending" AND res.deleted_at IS NULL
            GROUP BY res.reservation_id
            ORDER BY res.created_at DESC
            LIMIT :offset, :limit
        ');
        $dataStmt->execute([
            ':offset' => $offset,
            ':limit' => $limit,
        ]);
        
        $rows = [];
        foreach ($dataStmt->fetchAll() as $row) {
            $rows[] = [
                'reservationId' => (int)$row['reservation_id'],
                'code' => (string)$row['reservation_code'],
                'status' => (string)$row['status'],
                'checkIn' => (string)$row['check_in'],
                'checkOut' => (string)$row['check_out'],
                'totalAmount' => (float)$row['total_amount'],
                'adultCount' => (int)($row['adult_count'] ?? 0),
                'childCount' => (int)($row['child_count'] ?? 0),
                'specialRequests' => (string)($row['special_requests'] ?? ''),
                'createdAt' => (string)$row['created_at'],
                'guest' => [
                    'guestId' => (int)$row['guest_id'],
                    'firstName' => (string)$row['first_name'],
                    'lastName' => (string)$row['last_name'],
                    'email' => (string)$row['email'],
                    'contactNumber' => (string)$row['contact_number'],
                ],
                'roomNumbers' => (string)($row['room_numbers'] ?? ''),
                'roomCategories' => (string)($row['room_categories'] ?? ''),
                'roomCount' => (int)($row['room_count'] ?? 0),
            ];
        }
        
        ok('hotel', 'frontdesk.pending.reservations', 'confirmed', 'Pending reservations loaded.', [
            'reservations' => $rows,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => ceil($total / $limit),
            ],
        ]);
    } catch (Exception $e) {
        fail('hotel', 'frontdesk.pending.reservations', 'failed', 'Failed to load reservations: ' . $e->getMessage(), [], 500);
    }
}

if ($method === 'POST' && $action === 'reservation.approve') {
    require_permission($user, 'reservations');
    
    $payload = body_json();
    $reservationId = to_int($payload['reservationId'] ?? null);
    $approverNotes = trim((string)($payload['notes'] ?? ''));
    
    if ($reservationId === null) {
        fail('hotel', 'reservation.approve', 'failed', 'Reservation ID is required.', [], 422);
    }
    
    try {
        db()->beginTransaction();
        
        // Auto-check-in on approval
        // - set reservations.status = checked_in
        // - create checkins rows
        // - set rooms.status = occupied
        $roomStmt = db()->prepare('SELECT room_id FROM reservation_rooms WHERE reservation_id = :rid');
        $roomStmt->execute([':rid' => $reservationId]);
        $rooms = $roomStmt->fetchAll(PDO::FETCH_COLUMN, 0);

        if (!$rooms || count($rooms) === 0) {
            fail('hotel', 'reservation.approve', 'failed', 'Reservation has no rooms assigned.', [], 422);
        }

        $insertCheckin = db()->prepare('INSERT INTO checkins (reservation_id, room_id, checked_in_by) VALUES (:rid, :room_id, :checked_in_by)');
        $updateRoom = db()->prepare('UPDATE rooms SET status = "occupied" WHERE room_id = :room_id');
        foreach ($rooms as $rId) {
            $insertCheckin->execute([
                ':rid' => $reservationId,
                ':room_id' => (int)$rId,
                ':checked_in_by' => (int)$user['user_id'],
            ]);
            $updateRoom->execute([':room_id' => (int)$rId]);
        }

        $updateRes = db()->prepare('UPDATE reservations SET status = :status WHERE reservation_id = :rid');
        $updateRes->execute([':rid' => $reservationId, ':status' => 'checked_in']);
        
        // Get reservation details for notification
        $resStmt = db()->prepare('
            SELECT res.reservation_id, res.reservation_code, g.guest_id, g.first_name, g.last_name, 
                   g.email, res.check_in, res.check_out
            FROM reservations res
            JOIN guests g ON g.guest_id = res.guest_id
            WHERE res.reservation_id = :rid
            LIMIT 1
        ');
        $resStmt->execute([':rid' => $reservationId]);
        $reservation = $resStmt->fetch();
        
        if ($reservation) {
            // Get user for notification
            $userStmt = db()->prepare('SELECT user_id FROM users WHERE email = :email LIMIT 1');
            $userStmt->execute([':email' => $reservation['email']]);
            $guestUser = $userStmt->fetch();
            
            if ($guestUser) {
                // Create notification
                $notifyMsg = "Your reservation {$reservation['reservation_code']} has been approved! Check-in: {$reservation['check_in']}, Check-out: {$reservation['check_out']}";
                if ($approverNotes) {
                    $notifyMsg .= "\n\nFront Desk Note: $approverNotes";
                }
                
                $notifyStmt = db()->prepare('
                    INSERT INTO notifications (user_id, type, message, created_at)
                    VALUES (:user_id, :type, :message, NOW())
                ');
                $notifyStmt->execute([
                    ':user_id' => (int)$guestUser['user_id'],
                    ':type' => 'reservation_approved',
                    ':message' => $notifyMsg,
                ]);
            }
        }
        
        db()->commit();
        audit_log((int)$user['user_id'], 'RESERVATION_APPROVE', 'hotel', 'reservation', $reservationId, [
            'approver_notes' => $approverNotes,
        ]);
        
        ok('hotel', 'reservation.approve', 'confirmed', 'Reservation approved.', [
            'reservationId' => $reservationId,
            'status' => 'checked_in',
        ]);
    } catch (Exception $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        fail('hotel', 'reservation.approve', 'failed', 'Failed to approve reservation: ' . $e->getMessage(), [], 500);
    }
}

if ($method === 'POST' && $action === 'reservation.reject') {
    require_permission($user, 'reservations');
    
    $payload = body_json();
    $reservationId = to_int($payload['reservationId'] ?? null);
    $rejectionReason = trim((string)($payload['reason'] ?? ''));
    
    if ($reservationId === null) {
        fail('hotel', 'reservation.reject', 'failed', 'Reservation ID is required.', [], 422);
    }
    if ($rejectionReason === '') {
        fail('hotel', 'reservation.reject', 'failed', 'Rejection reason is required.', [], 422);
    }
    
    try {
        db()->beginTransaction();
        
        // Update reservation status to rejected
        $updateRes = db()->prepare('UPDATE reservations SET status = "rejected", cancelled_at = NOW() WHERE reservation_id = :rid');
        $updateRes->execute([':rid' => $reservationId]);
        
        // Get reservation details for notification
        $resStmt = db()->prepare('
            SELECT res.reservation_id, res.reservation_code, g.guest_id, g.first_name, g.last_name, 
                   g.email, res.check_in, res.check_out
            FROM reservations res
            JOIN guests g ON g.guest_id = res.guest_id
            WHERE res.reservation_id = :rid
            LIMIT 1
        ');
        $resStmt->execute([':rid' => $reservationId]);
        $reservation = $resStmt->fetch();
        
        if ($reservation) {
            // Get user for notification
            $userStmt = db()->prepare('SELECT user_id FROM users WHERE email = :email LIMIT 1');
            $userStmt->execute([':email' => $reservation['email']]);
            $guestUser = $userStmt->fetch();
            
            if ($guestUser) {
                // Create notification
                $notifyMsg = "Your reservation {$reservation['reservation_code']} (Check-in: {$reservation['check_in']}) has been declined.\n\nReason: $rejectionReason";
                
                $notifyStmt = db()->prepare('
                    INSERT INTO notifications (user_id, type, message, created_at)
                    VALUES (:user_id, :type, :message, NOW())
                ');
                $notifyStmt->execute([
                    ':user_id' => (int)$guestUser['user_id'],
                    ':type' => 'reservation_rejected',
                    ':message' => $notifyMsg,
                ]);
            }
        }
        
        db()->commit();
        audit_log((int)$user['user_id'], 'RESERVATION_REJECT', 'hotel', 'reservation', $reservationId, [
            'rejection_reason' => $rejectionReason,
        ]);
        
        ok('hotel', 'reservation.reject', 'confirmed', 'Reservation rejected and guest notified.', [
            'reservationId' => $reservationId,
            'status' => 'rejected',
        ]);
    } catch (Exception $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        fail('hotel', 'reservation.reject', 'failed', 'Failed to reject reservation: ' . $e->getMessage(), [], 500);
    }
}
