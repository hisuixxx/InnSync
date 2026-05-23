<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

function public_json_decode(mixed $value): array
{
    if (!is_string($value) || $value === '') {
        return [];
    }

    $decoded = json_decode($value, true);
    return is_array($decoded) ? $decoded : [];
}

function public_fetch_one(string $sql, array $params = []): ?array
{
    try {
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    } catch (Throwable $e) {
        app_log_error('PUBLIC_FETCH_ONE_FAILED', $e->getMessage(), ['sql' => $sql]);
        return null;
    }
}

function public_fetch_all(string $sql, array $params = []): array
{
    try {
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        app_log_error('PUBLIC_FETCH_ALL_FAILED', $e->getMessage(), ['sql' => $sql]);
        return [];
    }
}

function public_ensure_homepage_schema(): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $columns = [
        'featured_services_json' => 'ALTER TABLE homepage_settings ADD COLUMN featured_services_json JSON NULL AFTER featured_menu_json',
        'guest_amenities_json' => 'ALTER TABLE homepage_settings ADD COLUMN guest_amenities_json JSON NULL AFTER featured_services_json',
        'restaurant_highlights_json' => 'ALTER TABLE homepage_settings ADD COLUMN restaurant_highlights_json JSON NULL AFTER guest_amenities_json',
        'video_url' => 'ALTER TABLE homepage_settings ADD COLUMN video_url VARCHAR(500) NULL AFTER restaurant_highlights_json',
        'button_text' => 'ALTER TABLE homepage_settings ADD COLUMN button_text VARCHAR(100) NULL AFTER video_url',
    ];

    foreach ($columns as $column => $ddl) {
        try {
            $stmt = db()->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = :schema AND TABLE_NAME = "homepage_settings" AND COLUMN_NAME = :column');
            $stmt->execute([
                ':schema' => DB_NAME,
                ':column' => $column,
            ]);
            $exists = (int)$stmt->fetchColumn() > 0;
            if (!$exists) {
                db()->exec($ddl);
            }
        } catch (Throwable $e) {
            app_log_error('PUBLIC_HOME_SCHEMA_MIGRATION_FAILED', $e->getMessage(), ['column' => $column]);
        }
    }
}

function public_homepage_settings(): array
{
    public_ensure_homepage_schema();
    $row = public_fetch_one('SELECT homepage_id, banner_title, banner_subtitle, banner_image_url, announcement_text, featured_rooms_json, featured_menu_json, featured_services_json, guest_amenities_json, restaurant_highlights_json, video_url, button_text
                             FROM homepage_settings
                             WHERE is_active = 1
                             ORDER BY updated_at DESC, homepage_id DESC
                             LIMIT 1');

    if ($row) {
        $row['featured_rooms_json'] = public_json_decode($row['featured_rooms_json'] ?? null);
        $row['featured_menu_json'] = public_json_decode($row['featured_menu_json'] ?? null);
        $row['featured_services_json'] = public_json_decode($row['featured_services_json'] ?? null);
        $row['guest_amenities_json'] = public_json_decode($row['guest_amenities_json'] ?? null);
        $row['restaurant_highlights_json'] = public_json_decode($row['restaurant_highlights_json'] ?? null);
        return $row;
    }

    return [
        'homepage_id' => null,
        'banner_title' => 'Stay, Dine, Relax',
        'banner_subtitle' => 'Welcome to Emelda\'s Garden Hotel and Restaurant',
        'banner_image_url' => null,
        'announcement_text' => 'Preview rooms and menu below. Booking requires login, but feedback is anonymous and published immediately.',
        'featured_rooms_json' => [],
        'featured_menu_json' => [],
        'featured_services_json' => [],
        'guest_amenities_json' => [],
        'restaurant_highlights_json' => [],
        'video_url' => null,
        'button_text' => 'BOOK A RESERVATION',
    ];
}

function public_room_cards(array $featuredIds = []): array
{
    if (!empty($featuredIds)) {
        $placeholders = implode(',', array_fill(0, count($featuredIds), '?'));
        return public_fetch_all("SELECT r.room_id, r.room_number, r.room_type, r.price, r.capacity, r.status,
                                        r.category_id, r.rate_label, r.stay_time_label, r.is_air_conditioned,
                                        r.includes_breakfast, r.inclusions, r.room_description, r.image_url, r.additional_hour_rate,
                                        rc.name AS category_name
                                 FROM rooms r
                                 LEFT JOIN room_categories rc ON rc.category_id = r.category_id
                                 WHERE r.deleted_at IS NULL AND r.room_id IN ({$placeholders})
                                 ORDER BY r.room_number ASC", array_values($featuredIds));
    }

    return public_fetch_all('SELECT r.room_id, r.room_number, r.room_type, r.price, r.capacity, r.status,
                                   r.category_id, r.rate_label, r.stay_time_label, r.is_air_conditioned,
                                   r.includes_breakfast, r.inclusions, r.room_description, r.image_url, r.additional_hour_rate,
                                   rc.name AS category_name
                             FROM rooms r
                         LEFT JOIN room_categories rc ON rc.category_id = r.category_id
                             WHERE r.deleted_at IS NULL
                             ORDER BY r.status = "available" DESC, r.room_number ASC
                             LIMIT 6');
}

function public_menu_cards(array $featuredIds = []): array
{
    if (!empty($featuredIds)) {
        $placeholders = implode(',', array_fill(0, count($featuredIds), '?'));
        return public_fetch_all("SELECT mi.menu_id, mi.name, mi.description, mi.price, mi.availability, mi.image_url, mc.name AS category_name
                                 FROM menu_items mi
                                 LEFT JOIN menu_categories mc ON mc.category_id = mi.category_id
                                 WHERE mi.menu_id IN ({$placeholders})
                                 ORDER BY mi.name ASC", array_values($featuredIds));
    }

    return public_fetch_all('SELECT mi.menu_id, mi.name, mi.description, mi.price, mi.availability, mi.image_url, mc.name AS category_name
                             FROM menu_items mi
                             LEFT JOIN menu_categories mc ON mc.category_id = mi.category_id
                             WHERE mi.availability <> "archived"
                             ORDER BY mi.availability = "available" DESC, mc.name ASC, mi.name ASC
                             LIMIT 6');
}

function public_feedback_summary(): array
{
    $summary = public_fetch_one('SELECT COUNT(*) AS feedback_count,
                                       COALESCE(ROUND(AVG(rating), 2), 0) AS average_rating,
                                       COALESCE(SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END), 0) AS pending_count,
                                       COALESCE(SUM(CASE WHEN status = "approved" THEN 1 ELSE 0 END), 0) AS approved_count
                                FROM feedback');
    return $summary ?: ['feedback_count' => 0, 'average_rating' => 0, 'pending_count' => 0, 'approved_count' => 0];
}

function public_feedback_rows(int $limit = 3): array
{
    return public_fetch_all('SELECT f.feedback_id, f.rating, NULL AS title, f.message AS comment, f.status, f.created_at,
                                    COALESCE(u.name, "Anonymous") AS guest_name
                             FROM feedback f
                             LEFT JOIN guests g ON g.guest_id = f.guest_id
                             LEFT JOIN users u ON u.user_id = g.user_id
                             ORDER BY f.created_at DESC
                             LIMIT :limit', [':limit' => $limit]);
}

function public_require_guest_user(): array
{
    $user = require_auth();
    if (strtolower((string)($user['role'] ?? '')) !== 'guest') {
        fail('public', 'feedback.submit', 'failed', 'Guest access only.', [], 403);
    }
    return $user;
}

if ($method === 'GET' && $action === 'homepage') {
    $settings = public_homepage_settings();
    $rooms = public_room_cards(array_values(array_filter(array_map('intval', $settings['featured_rooms_json'] ?? []))));
    $menu = public_menu_cards(array_values(array_filter(array_map('intval', $settings['featured_menu_json'] ?? []))));

    ok('public', 'homepage', 'confirmed', 'Homepage content loaded.', [
        'settings' => $settings,
        'featuredRooms' => $rooms,
        'featuredMenu' => $menu,
        'feedbackSummary' => public_feedback_summary(),
        'feedbackRows' => public_feedback_rows(3),
    ]);
}

if ($method === 'GET' && $action === 'rooms') {
    $status = trim((string)($_GET['status'] ?? ''));
    $categoryId = to_int($_GET['categoryId'] ?? null);

    $sql = 'SELECT r.room_id, r.room_number, r.room_type, r.price, r.capacity, r.status,
                   r.category_id, r.rate_label, r.stay_time_label, r.is_air_conditioned,
                   r.includes_breakfast, r.inclusions, r.room_description, r.image_url, r.additional_hour_rate,
                     rc.category_id, rc.name AS category_name
            FROM rooms r
                 LEFT JOIN room_categories rc ON rc.category_id = r.category_id
            WHERE r.deleted_at IS NULL';
    $params = [];

    if ($status !== '' && strtolower($status) !== 'all') {
        $sql .= ' AND r.status = ?';
        $params[] = $status;
    }
    if ($categoryId !== null) {
        $sql .= ' AND r.category_id = ?';
        $params[] = $categoryId;
    }

    $sql .= ' ORDER BY r.status = "available" DESC, rc.name ASC, r.room_number ASC';

    ok('public', 'rooms', 'confirmed', 'Public room list loaded.', [
        'rows' => public_fetch_all($sql, $params),
    ]);
}

if ($method === 'GET' && $action === 'menu') {
    $categoryId = to_int($_GET['categoryId'] ?? null);
    $availability = trim((string)($_GET['availability'] ?? ''));

    $sql = 'SELECT mi.menu_id, mi.name, mi.description, mi.price, mi.availability, mi.image_url, mc.category_id, mc.name AS category_name
            FROM menu_items mi
            LEFT JOIN menu_categories mc ON mc.category_id = mi.category_id
            WHERE 1=1';
    $params = [];

    if ($availability !== '' && strtolower($availability) !== 'all') {
        $sql .= ' AND mi.availability = ?';
        $params[] = $availability;
    }
    if ($categoryId !== null) {
        // If categoryId is a parent, include child categories
        try {
            $childStmt = db()->prepare('SELECT category_id FROM menu_categories WHERE parent_id = :parent_id');
            $childStmt->execute([':parent_id' => $categoryId]);
            $children = $childStmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (Throwable $e) {
            $children = [];
        }
        if (!empty($children)) {
            $ids = array_map('intval', array_merge([$categoryId], $children));
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $sql .= " AND mi.category_id IN ({$placeholders})";
            foreach ($ids as $v) $params[] = $v;
        } else {
            $sql .= ' AND mi.category_id = ?';
            $params[] = $categoryId;
        }
    }

    $sql .= ' ORDER BY mc.name ASC, mi.name ASC';

    ok('public', 'menu', 'confirmed', 'Public menu loaded.', [
        'rows' => public_fetch_all($sql, $params),
    ]);
}

if ($method === 'GET' && $action === 'feedback.list') {
    $limit = max(5, min((int)($_GET['limit'] ?? 20), 100));
    ok('public', 'feedback.list', 'confirmed', 'Feedback loaded.', [
        'summary' => public_feedback_summary(),
        'rows' => public_feedback_rows($limit),
    ]);
}

if ($method === 'GET' && $action === 'feedback.admin.list') {
    $user = require_auth();
    require_permission($user, 'feedback.manage');

    $limit = max(5, min((int)($_GET['limit'] ?? 50), 200));
    $rows = public_fetch_all('SELECT f.feedback_id, f.rating, NULL AS title, f.message AS comment, f.status, f.created_at, f.reviewed_at,
                                    COALESCE(u.name, "Anonymous") AS guest_name, ru.name AS reviewed_by_name
                              FROM feedback f
                              LEFT JOIN guests g ON g.guest_id = f.guest_id
                              LEFT JOIN users u ON u.user_id = g.user_id
                              LEFT JOIN users ru ON ru.user_id = f.reviewed_by
                              ORDER BY f.created_at DESC
                              LIMIT :limit', [':limit' => $limit]);

    ok('public', 'feedback.admin.list', 'confirmed', 'All feedback loaded.', [
        'summary' => public_feedback_summary(),
        'rows' => $rows,
    ]);
}

if ($method === 'POST' && $action === 'feedback.review') {
    $user = require_auth();
    require_permission($user, 'feedback.manage');

    $payload = body_json();
    $errors = require_fields($payload, ['feedbackId', 'status']);
    if ($errors) {
        fail('public', 'feedback.review', 'failed', 'Validation failed.', $errors, 422);
    }

    $feedbackId = to_int($payload['feedbackId']);
    $status = strtolower(trim((string)$payload['status']));
    if ($feedbackId === null) {
        fail('public', 'feedback.review', 'failed', 'Invalid feedbackId.', [], 422);
    }
    if (!in_array($status, ['approved', 'rejected', 'pending'], true)) {
        fail('public', 'feedback.review', 'failed', 'Invalid feedback status.', [], 422);
    }

    $stmt = db()->prepare('UPDATE feedback SET status = :status, reviewed_by = :reviewed_by, reviewed_at = NOW() WHERE feedback_id = :feedback_id');
    $stmt->execute([
        ':status' => $status,
        ':reviewed_by' => (int)$user['user_id'],
        ':feedback_id' => $feedbackId,
    ]);

    if ($stmt->rowCount() === 0) {
        fail('public', 'feedback.review', 'failed', 'Feedback not found.', [], 404);
    }

    audit_log((int)$user['user_id'], 'FEEDBACK_REVIEW', 'public', 'feedback', $feedbackId, ['status' => $status]);

    ok('public', 'feedback.review', 'confirmed', 'Feedback status updated.', [
        'feedbackId' => $feedbackId,
        'status' => $status,
    ]);
}

if ($method === 'POST' && $action === 'feedback.submit') {
    $payload = body_json();
    $errors = require_fields($payload, ['rating', 'comment']);
    if ($errors) {
        fail('public', 'feedback.submit', 'failed', 'Validation failed.', $errors, 422);
    }

    $rating = to_int($payload['rating']);
    $comment = trim((string)$payload['comment']);

    if ($rating === null || $rating < 1 || $rating > 5) {
        fail('public', 'feedback.submit', 'failed', 'Rating must be between 1 and 5.', [], 422);
    }
    if ($comment === '') {
        fail('public', 'feedback.submit', 'failed', 'Comment is required.', [], 422);
    }

    $anonGuestStmt = db()->prepare('INSERT INTO guests (user_id, contact_number, address, id_proof) VALUES (NULL, NULL, NULL, NULL)');
    $anonGuestStmt->execute();
    $anonymousGuestId = (int)db()->lastInsertId();

    $stmt = db()->prepare('INSERT INTO feedback (guest_id, rating, message, status) VALUES (:guest_id, :rating, :message, "approved")');
    $stmt->execute([
        ':guest_id' => $anonymousGuestId,
        ':rating' => $rating,
        ':message' => $comment,
    ]);
    $feedbackId = (int)db()->lastInsertId();

    audit_log(null, 'FEEDBACK_CREATE', 'public', 'feedback', $feedbackId, [
        'rating' => $rating,
        'anonymous' => true,
    ]);

    ok('public', 'feedback.submit', 'confirmed', 'Feedback submitted and published.', [
        'feedbackId' => $feedbackId,
        'status' => 'approved',
    ], [], 201);
}

if ($method === 'POST' && $action === 'homepage.update') {
    $user = require_auth();
    require_permission($user, 'homepage.manage');
    public_ensure_homepage_schema();

    $payload = body_json();
    $errors = require_fields($payload, ['bannerTitle']);
    if ($errors) {
        fail('public', 'homepage.update', 'failed', 'Validation failed.', $errors, 422);
    }

    $stmt = db()->prepare('INSERT INTO homepage_settings (homepage_id, banner_title, banner_subtitle, banner_image_url, announcement_text, featured_rooms_json, featured_menu_json, featured_services_json, guest_amenities_json, restaurant_highlights_json, video_url, button_text, is_active, updated_by)
                           VALUES (1, :banner_title, :banner_subtitle, :banner_image_url, :announcement_text, :featured_rooms_json, :featured_menu_json, :featured_services_json, :guest_amenities_json, :restaurant_highlights_json, :video_url, :button_text, 1, :updated_by)
                           ON DUPLICATE KEY UPDATE
                             banner_title = VALUES(banner_title),
                             banner_subtitle = VALUES(banner_subtitle),
                             banner_image_url = VALUES(banner_image_url),
                             announcement_text = VALUES(announcement_text),
                             featured_rooms_json = VALUES(featured_rooms_json),
                             featured_menu_json = VALUES(featured_menu_json),
                             featured_services_json = VALUES(featured_services_json),
                             guest_amenities_json = VALUES(guest_amenities_json),
                             restaurant_highlights_json = VALUES(restaurant_highlights_json),
                             video_url = VALUES(video_url),
                             button_text = VALUES(button_text),
                             updated_by = VALUES(updated_by),
                             is_active = 1');
    $stmt->execute([
        ':banner_title' => trim((string)$payload['bannerTitle']),
        ':banner_subtitle' => trim((string)($payload['bannerSubtitle'] ?? '')) ?: null,
        ':banner_image_url' => trim((string)($payload['bannerImageUrl'] ?? '')) ?: null,
        ':announcement_text' => trim((string)($payload['announcementText'] ?? '')) ?: null,
        ':featured_rooms_json' => json_encode(array_values(array_filter(array_map('intval', (array)($payload['featuredRoomIds'] ?? [])))), JSON_UNESCAPED_SLASHES),
        ':featured_menu_json' => json_encode(array_values(array_filter(array_map('intval', (array)($payload['featuredMenuIds'] ?? [])))), JSON_UNESCAPED_SLASHES),
        ':featured_services_json' => json_encode(array_values(array_filter(array_map(static function ($item) {
            if (!is_array($item)) {
                return null;
            }
            $title = trim((string)($item['title'] ?? ''));
            $description = trim((string)($item['description'] ?? ''));
            $imageUrl = trim((string)($item['imageUrl'] ?? ''));
            if ($title === '' && $description === '') {
                return null;
            }
            return ['title' => $title, 'description' => $description, 'imageUrl' => $imageUrl];
        }, (array)($payload['featuredServices'] ?? [])))), JSON_UNESCAPED_SLASHES),
        ':guest_amenities_json' => json_encode(array_values(array_filter(array_map('trim', (array)($payload['guestAmenities'] ?? [])))), JSON_UNESCAPED_SLASHES),
        ':restaurant_highlights_json' => json_encode(array_values(array_filter(array_map(static function ($item) {
            if (!is_array($item)) {
                return null;
            }
            $title = trim((string)($item['title'] ?? ''));
            $description = trim((string)($item['description'] ?? ''));
            if ($title === '' && $description === '') {
                return null;
            }
            return ['title' => $title, 'description' => $description];
        }, (array)($payload['restaurantHighlights'] ?? [])))), JSON_UNESCAPED_SLASHES),
        ':video_url' => trim((string)($payload['videoUrl'] ?? '')) ?: null,
        ':button_text' => trim((string)($payload['buttonText'] ?? 'BOOK A RESERVATION')) ?: 'BOOK A RESERVATION',
        ':updated_by' => (int)$user['user_id'],
    ]);

    audit_log((int)$user['user_id'], 'HOMEPAGE_UPDATE', 'public', 'homepage_settings', 1, ['bannerTitle' => $payload['bannerTitle']]);

    ok('public', 'homepage.update', 'confirmed', 'Homepage updated.', ['homepageId' => 1]);
}

fail('public', 'public_route', 'failed', 'Unsupported public endpoint.', [], 404);
