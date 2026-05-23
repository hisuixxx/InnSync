<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$user = require_auth();
require_permission($user, 'user.manage');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

function admin_limit(int $value, int $min, int $max): int
{
    return max($min, min($value, $max));
}

if ($method === 'GET' && $action === 'users.list') {
    $q = trim((string)($_GET['q'] ?? ''));
    $role = trim((string)($_GET['role'] ?? ''));
    $status = trim((string)($_GET['status'] ?? ''));
    $limit = admin_limit((int)($_GET['limit'] ?? 200), 20, 500);

    $where = [];
    $params = [];

    if ($q !== '') {
        $where[] = '(u.name LIKE :q_name OR u.email LIKE :q_email OR g.contact_number LIKE :q_contact OR s.position LIKE :q_position)';
        $params[':q_name'] = '%' . $q . '%';
        $params[':q_email'] = '%' . $q . '%';
        $params[':q_contact'] = '%' . $q . '%';
        $params[':q_position'] = '%' . $q . '%';
    }

    if ($role !== '') {
        $where[] = 'LOWER(u.role) = LOWER(:role)';
        $params[':role'] = $role;
    }

    if ($status !== '') {
        $where[] = 'LOWER(COALESCE(u.account_status, "active")) = LOWER(:status)';
        $params[':status'] = $status;
    }

    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
        $sql = 'SELECT u.user_id,
                 u.name,
                 u.email,
                 u.role,
                 COALESCE(u.account_status, "active") AS account_status,
                 u.created_at,
                 u.deleted_at,
                 g.guest_id,
                 COALESCE(g.contact_number, g.phone) AS contact_number,
                 g.address,
                 g.id_proof,
                 si.staff_id,
                 si.position AS staff_position
             FROM users u
             LEFT JOIN guests g ON g.user_id = u.user_id
             LEFT JOIN staff_info si ON si.user_id = u.user_id
            ' . $whereSql . '
            ORDER BY u.user_id DESC
            LIMIT :limit';

    $stmt = db()->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    $rows = array_map(static function (array $row): array {
        return [
            'userId' => (int)$row['user_id'],
            'name' => (string)($row['name'] ?? ''),
            'email' => (string)($row['email'] ?? ''),
            'role' => (string)($row['role'] ?? ''),
            'accountStatus' => (string)($row['account_status'] ?? 'active'),
            'createdAt' => $row['created_at'] ?? null,
            'deletedAt' => $row['deleted_at'] ?? null,
            'guestId' => $row['guest_id'] !== null ? (int)$row['guest_id'] : null,
            'contactNumber' => (string)($row['contact_number'] ?? ''),
            'address' => (string)($row['address'] ?? ''),
            'idProof' => (string)($row['id_proof'] ?? ''),
            'isVip' => (int)($row['is_vip'] ?? 0) === 1,
            'staffId' => $row['staff_id'] !== null ? (int)$row['staff_id'] : null,
            'staffPosition' => (string)($row['staff_position'] ?? ''),
        ];
    }, $stmt->fetchAll());

    ok('admin', 'users.list', 'confirmed', 'Users loaded.', [
        'rows' => $rows,
    ]);
}

// Admin: list reservations for dashboard
if ($method === 'GET' && $action === 'reservations.list') {
    require_permission($user, 'reservations');

    [$page, $size, $offset] = paginate();
    $limitOverride = to_int($_GET['limit'] ?? null);
    if ($limitOverride !== null) {
        $size = max(1, min($limitOverride, 1000));
        $page = 1;
        $offset = 0;
    }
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
                 LEFT JOIN guests g ON g.guest_id = res.guest_id
                 LEFT JOIN users u ON u.user_id = g.user_id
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
                                 res.source_channel, res.created_at,
                                 g.guest_id, g.first_name, g.last_name, g.email AS guest_email, g.phone AS guest_phone,
                                 COALESCE(NULLIF(TRIM(CONCAT(COALESCE(g.first_name, ""), " ", COALESCE(g.last_name, ""))), ""), u.name, "Guest") AS guest_name,
                                     GROUP_CONCAT(r.room_number ORDER BY r.room_number SEPARATOR ", ") AS room_numbers
            FROM reservations res
                        LEFT JOIN guests g ON g.guest_id = res.guest_id
                         LEFT JOIN users u ON u.user_id = g.user_id
            LEFT JOIN reservation_rooms rr ON rr.reservation_id = res.reservation_id
            LEFT JOIN rooms r ON r.room_id = rr.room_id
            ' . $where . '
                         GROUP BY res.reservation_id, res.reservation_code, res.check_in, res.check_out, res.status, res.source_channel, res.created_at, g.guest_id, g.first_name, g.last_name, g.email, g.phone, guest_name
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

    ok('admin', 'reservations.list', 'confirmed', 'Reservations loaded.', [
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

fail('admin', 'admin_route', 'failed', 'Unsupported admin endpoint.', [], 404);
