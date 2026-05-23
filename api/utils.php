<?php

declare(strict_types=1);

function body_json(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function require_fields(array $source, array $required): array
{
    $errors = [];
    foreach ($required as $key) {
        if (!array_key_exists($key, $source) || $source[$key] === '' || $source[$key] === null) {
            $errors[] = [
                'field' => $key,
                'message' => 'This field is required.',
            ];
        }
    }

    return $errors;
}

function to_int(mixed $value): ?int
{
    if ($value === null || $value === '') {
        return null;
    }
    if (!is_numeric($value)) {
        return null;
    }
    return (int)$value;
}

function paginate(int $defaultSize = 20, int $maxSize = 100): array
{
    $page = max(1, (int)($_GET['page'] ?? 1));
    $size = (int)($_GET['size'] ?? $defaultSize);
    $size = max(1, min($size, $maxSize));
    $offset = ($page - 1) * $size;

    return [$page, $size, $offset];
}

function app_log_error(string $code, string $message, array $context = []): void
{
    $line = json_encode([
        'time' => date('c'),
        'code' => $code,
        'message' => $message,
        'context' => $context,
    ], JSON_UNESCAPED_SLASHES);

    if ($line === false) {
        return;
    }

    @file_put_contents(__DIR__ . '/../logs/system.log', $line . PHP_EOL, FILE_APPEND);
}

function db_column_exists(string $table, string $column): bool
{
    static $cache = [];

    if (!preg_match('/^[A-Za-z0-9_]+$/', $table) || !preg_match('/^[A-Za-z0-9_]+$/', $column)) {
        return false;
    }

    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    try {
        $stmt = db()->prepare('SELECT COUNT(*)
                               FROM INFORMATION_SCHEMA.COLUMNS
                               WHERE TABLE_SCHEMA = DATABASE()
                                 AND TABLE_NAME = :table
                                 AND COLUMN_NAME = :column');
        $stmt->execute([
            ':table' => $table,
            ':column' => $column,
        ]);
        $cache[$key] = ((int)$stmt->fetchColumn()) > 0;
    } catch (Throwable $e) {
        $cache[$key] = false;
    }

    return $cache[$key];
}

function audit_details_select_expr(string $alias = 'a'): string
{
    if (!preg_match('/^[A-Za-z0-9_]+$/', $alias)) {
        $alias = 'a';
    }

    $columns = [];
    if (db_column_exists('audit_logs', 'details_json')) {
        $columns[] = $alias . '.details_json';
    }
    if (db_column_exists('audit_logs', 'new_values')) {
        $columns[] = $alias . '.new_values';
    }

    if (count($columns) === 0) {
        return 'NULL';
    }
    if (count($columns) === 1) {
        return $columns[0];
    }

    return 'COALESCE(' . implode(', ', $columns) . ')';
}

function notification_status_select_expr(string $alias = 'n'): string
{
    if (!preg_match('/^[A-Za-z0-9_]+$/', $alias)) {
        $alias = 'n';
    }

    if (db_column_exists('notifications', 'status')) {
        return 'COALESCE(' . $alias . '.status, \'pending\')';
    }
    if (db_column_exists('notifications', 'is_read')) {
        return 'CASE WHEN COALESCE(' . $alias . '.is_read, 0) = 1 THEN \'processed\' ELSE \'pending\' END';
    }

    return "'pending'";
}

function insert_notification_message(?int $userId, string $message, string $status = 'pending'): int
{
    $columns = ['user_id', 'message'];
    $placeholders = [':user_id', ':message'];
    $params = [
        ':user_id' => $userId,
        ':message' => $message,
    ];

    if (db_column_exists('notifications', 'status')) {
        $columns[] = 'status';
        $placeholders[] = ':status';
        $params[':status'] = $status;
    } elseif (db_column_exists('notifications', 'is_read')) {
        $columns[] = 'is_read';
        $placeholders[] = ':is_read';
        $params[':is_read'] = $status === 'processed' ? 1 : 0;
    }
    if (db_column_exists('notifications', 'created_at')) {
        $columns[] = 'created_at';
        $placeholders[] = 'NOW()';
    }

    $sql = 'INSERT INTO notifications (`' . implode('`, `', $columns) . '`) VALUES (' . implode(', ', $placeholders) . ')';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return (int)db()->lastInsertId();
}

function update_notification_status(int $notificationId, string $status): int
{
    if (db_column_exists('notifications', 'status')) {
        $update = db()->prepare('UPDATE notifications SET status = :status WHERE notification_id = :notification_id');
        $update->execute([
            ':status' => $status,
            ':notification_id' => $notificationId,
        ]);

        return $update->rowCount();
    }

    if (db_column_exists('notifications', 'is_read')) {
        $readValue = $status === 'processed' ? 1 : 0;
        $set = 'is_read = :is_read';
        $params = [
            ':is_read' => $readValue,
            ':notification_id' => $notificationId,
        ];
        if (db_column_exists('notifications', 'read_at')) {
            $set .= ', read_at = ' . ($readValue === 1 ? 'NOW()' : 'NULL');
        }

        $update = db()->prepare('UPDATE notifications SET ' . $set . ' WHERE notification_id = :notification_id');
        $update->execute($params);

        return $update->rowCount();
    }

    return 0;
}

function db_enum_values(string $table, string $column): array
{
    static $cache = [];

    if (!preg_match('/^[A-Za-z0-9_]+$/', $table) || !preg_match('/^[A-Za-z0-9_]+$/', $column)) {
        return [];
    }

    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    try {
        $stmt = db()->prepare('SELECT COLUMN_TYPE
                               FROM INFORMATION_SCHEMA.COLUMNS
                               WHERE TABLE_SCHEMA = DATABASE()
                                 AND TABLE_NAME = :table
                                 AND COLUMN_NAME = :column
                               LIMIT 1');
        $stmt->execute([
            ':table' => $table,
            ':column' => $column,
        ]);
        $columnType = (string)($stmt->fetchColumn() ?: '');
        if (preg_match_all("/'((?:[^'\\\\]|\\\\.)*)'/", $columnType, $matches)) {
            $cache[$key] = array_map(static fn(string $value): string => stripcslashes($value), $matches[1]);
        } else {
            $cache[$key] = [];
        }
    } catch (Throwable $e) {
        $cache[$key] = [];
    }

    return $cache[$key];
}

function supported_enum_value(string $table, string $column, array $preferred, string $fallback): string
{
    $values = db_enum_values($table, $column);
    if (count($values) === 0) {
        return $preferred[0] ?? $fallback;
    }

    foreach ($preferred as $value) {
        if (in_array($value, $values, true)) {
            return $value;
        }
    }

    return in_array($fallback, $values, true) ? $fallback : $values[0];
}

function insert_invoice_item(int $invoiceId, string $lineType, string $description, int $quantity, float $unitPrice, float $lineTotal): void
{
    if (db_column_exists('invoice_items', 'line_type')) {
        $stmt = db()->prepare('INSERT INTO invoice_items (invoice_id, line_type, description, quantity, unit_price, line_total)
                               VALUES (:invoice_id, :line_type, :description, :quantity, :unit_price, :line_total)');
        $stmt->execute([
            ':invoice_id' => $invoiceId,
            ':line_type' => $lineType,
            ':description' => $description,
            ':quantity' => $quantity,
            ':unit_price' => $unitPrice,
            ':line_total' => $lineTotal,
        ]);
        return;
    }

    $stmt = db()->prepare('INSERT INTO invoice_items (invoice_id, description, quantity, unit_price, line_total)
                           VALUES (:invoice_id, :description, :quantity, :unit_price, :line_total)');
    $stmt->execute([
        ':invoice_id' => $invoiceId,
        ':description' => $description,
        ':quantity' => $quantity,
        ':unit_price' => $unitPrice,
        ':line_total' => $lineTotal,
    ]);
}

function audit_log(?int $userId, string $action, string $module, ?string $entityType = null, ?int $entityId = null, array $details = []): void
{
    try {
        $sql = 'INSERT INTO audit_logs (user_id, action, module, entity_type, entity_id, ip_address, details_json) VALUES (:user_id, :action, :module, :entity_type, :entity_id, :ip_address, :details_json)';
        $stmt = db()->prepare($sql);
        $stmt->execute([
            ':user_id' => $userId,
            ':action' => $action,
            ':module' => $module,
            ':entity_type' => $entityType,
            ':entity_id' => $entityId,
            ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            ':details_json' => json_encode($details, JSON_UNESCAPED_SLASHES),
        ]);
        return;
    } catch (Throwable $e) {
        // Fall back to legacy schema shape.
    }

    try {
        $columns = ['user_id', 'action'];
        $placeholders = [':user_id', ':action'];
        $params = [
            ':user_id' => $userId,
            ':action' => $action,
        ];

        if (db_column_exists('audit_logs', 'module')) {
            $columns[] = 'module';
            $placeholders[] = ':module';
            $params[':module'] = $module;
        }
        if (db_column_exists('audit_logs', 'entity_type')) {
            $columns[] = 'entity_type';
            $placeholders[] = ':entity_type';
            $params[':entity_type'] = $entityType;
        }
        if (db_column_exists('audit_logs', 'entity_id')) {
            $columns[] = 'entity_id';
            $placeholders[] = ':entity_id';
            $params[':entity_id'] = $entityId;
        }
        if (db_column_exists('audit_logs', 'ip_address')) {
            $columns[] = 'ip_address';
            $placeholders[] = ':ip_address';
            $params[':ip_address'] = $_SERVER['REMOTE_ADDR'] ?? null;
        }
        if (db_column_exists('audit_logs', 'details_json')) {
            $columns[] = 'details_json';
            $placeholders[] = ':details_json';
            $params[':details_json'] = json_encode($details, JSON_UNESCAPED_SLASHES);
        } elseif (db_column_exists('audit_logs', 'new_values')) {
            $columns[] = 'new_values';
            $placeholders[] = ':new_values';
            $params[':new_values'] = json_encode($details, JSON_UNESCAPED_SLASHES);
        }
        if (db_column_exists('audit_logs', 'created_at')) {
            $columns[] = 'created_at';
            $placeholders[] = 'NOW()';
        }

        $sql = 'INSERT INTO audit_logs (`' . implode('`, `', $columns) . '`) VALUES (' . implode(', ', $placeholders) . ')';
        $fallback = db()->prepare($sql);
        $fallback->execute($params);
    } catch (Throwable $e) {
        // Logging must never break request flow.
    }
}
