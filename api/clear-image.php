<?php
require_once __DIR__ . '/bootstrap.php';

$sessionUser = current_user();
if (!$sessionUser || strtolower($sessionUser['role']) !== 'admin') {
  http_response_code(403);
  json_response(['success' => false, 'message' => 'Unauthorized']);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  json_response(['success' => false, 'message' => 'Method not allowed']);
  exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$type = $input['type'] ?? null; // 'room' or 'menu'
$id = (int)($input['id'] ?? 0);
$table = $type === 'room' ? 'rooms' : ($type === 'menu' ? 'menu_items' : null);
$idCol = $type === 'room' ? 'room_id' : ($type === 'menu' ? 'menu_id' : null);

if (!$table || !$id) {
  http_response_code(400);
  json_response(['success' => false, 'message' => 'Missing required parameters: type, id']);
  exit;
}

try {
  $pdo = get_pdo();
  $stmt = $pdo->prepare("UPDATE $table SET image_url = NULL WHERE $idCol = ?");
  $success = $stmt->execute([$id]);

  if ($success) {
    json_response([
      'success' => true,
      'message' => 'Image cleared successfully'
    ]);
  } else {
    http_response_code(500);
    json_response(['success' => false, 'message' => 'Failed to clear image']);
  }
} catch (Exception $e) {
  http_response_code(500);
  json_response(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
