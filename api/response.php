<?php

declare(strict_types=1);

function request_id(): string
{
    static $rid = null;
    if ($rid !== null) {
        return $rid;
    }
    $rid = bin2hex(random_bytes(8));
    return $rid;
}

function json_response(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function ok(string $module, string $action, string $status, string $message, array $data = [], array $validation = [], int $statusCode = 200): void
{
    json_response([
        'success' => true,
        'module' => $module,
        'action' => $action,
        'status' => $status,
        'message' => $message,
        'validation' => [
            'isValid' => $validation['isValid'] ?? true,
            'errors' => $validation['errors'] ?? [],
            'warnings' => $validation['warnings'] ?? [],
        ],
        'data' => $data,
        'meta' => [
            'timestamp' => gmdate('c'),
            'requestId' => request_id(),
        ],
    ], $statusCode);
}

function fail(string $module, string $action, string $status, string $message, array $errors = [], int $statusCode = 400): void
{
    json_response([
        'success' => false,
        'module' => $module,
        'action' => $action,
        'status' => $status,
        'message' => $message,
        'validation' => [
            'isValid' => false,
            'errors' => $errors,
            'warnings' => [],
        ],
        'data' => (object)[],
        'meta' => [
            'timestamp' => gmdate('c'),
            'requestId' => request_id(),
        ],
    ], $statusCode);
}
