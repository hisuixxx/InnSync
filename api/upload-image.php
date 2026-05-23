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

// type can be 'room', 'menu', or 'service'. id is optional; if provided and >0, the corresponding table row will be updated.
$type = $_POST['type'] ?? null; // 'room' or 'menu' or 'service'
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$table = null;
$idCol = null;
if ($type === 'room') { $table = 'rooms'; $idCol = 'room_id'; }
elseif ($type === 'menu') { $table = 'menu_items'; $idCol = 'menu_id'; }
elseif ($type === 'service') { $table = 'services'; $idCol = 'service_id'; }

if (!$type || !isset($_FILES['image'])) {
  http_response_code(400);
  json_response(['success' => false, 'message' => 'Missing required parameters: type and image']);
  exit;
}

// Validate file upload
$file = $_FILES['image'];
if ($file['error'] !== UPLOAD_ERR_OK) {
  http_response_code(400);
  json_response(['success' => false, 'message' => 'File upload failed']);
  exit;
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mimeType, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'])) {
  http_response_code(400);
  json_response(['success' => false, 'message' => 'Invalid image format. Allowed: JPEG, PNG, GIF, WebP']);
  exit;
}

if ($file['size'] > 5 * 1024 * 1024) {
  http_response_code(400);
  json_response(['success' => false, 'message' => 'Image too large (max 5MB)']);
  exit;
}

// Create uploads directory if it doesn't exist
$uploadsDir = __DIR__ . '/../public/uploads';
if (!is_dir($uploadsDir)) {
  mkdir($uploadsDir, 0755, true);
}

// Generate unique filename and determine extension
$ext = match($mimeType) {
  'image/jpeg' => 'jpg',
  'image/png' => 'png',
  'image/gif' => 'gif',
  'image/webp' => 'webp',
  default => 'jpg'
};

$filename = $type . '_' . ($id > 0 ? $id : 'new') . '_' . time() . '.' . $ext;
$filepath = $uploadsDir . '/' . $filename;
$publicPath = 'uploads/' . $filename;

// Resize & save main image (max width 1200) and create thumbnail (420x240)
$tmp = $file['tmp_name'];
switch ($ext) {
  case 'jpg': $src = @imagecreatefromjpeg($tmp); break;
  case 'png': $src = @imagecreatefrompng($tmp); break;
  case 'gif': $src = @imagecreatefromgif($tmp); break;
  case 'webp': $src = @imagecreatefromwebp($tmp); break;
  default: $src = @imagecreatefromjpeg($tmp); break;
}
if (!$src) {
  // fallback: move raw upload
  if (!move_uploaded_file($tmp, $filepath)) {
    http_response_code(500);
    json_response(['success' => false, 'message' => 'Failed to save image']);
    exit;
  }
  json_response(['success' => true, 'message' => 'Image uploaded (no resize)', 'image_url' => $publicPath]);
  exit;
}

$width = imagesx($src);
$height = imagesy($src);

// Main image: max width 1200, preserve aspect
$maxMainW = 1200;
if ($width > $maxMainW) {
  $newW = $maxMainW;
  $newH = (int)round($height * ($newW / $width));
} else {
  $newW = $width; $newH = $height;
}
$main = imagecreatetruecolor($newW, $newH);
// preserve PNG/WEBP transparency
if (in_array($ext, ['png','webp'])) {
  imagealphablending($main, false);
  imagesavealpha($main, true);
}
imagecopyresampled($main, $src, 0, 0, 0, 0, $newW, $newH, $width, $height);

$saved = false;
switch ($ext) {
  case 'jpg': $saved = imagejpeg($main, $filepath, 85); break;
  case 'png': $saved = imagepng($main, $filepath); break;
  case 'gif': $saved = imagegif($main, $filepath); break;
  case 'webp': $saved = imagewebp($main, $filepath, 80); break;
}
imagedestroy($main);

if (!$saved) {
  imagedestroy($src);
  http_response_code(500);
  json_response(['success' => false, 'message' => 'Failed to save processed image']);
  exit;
}

// Create thumbnail (420x240 crop/cover)
$thumbW = 420; $thumbH = 240;
$thumbPath = $uploadsDir . '/thumb_' . $filename;
$thumbPublic = 'uploads/thumb_' . $filename;

$ratio = max($thumbW / $width, $thumbH / $height);
$cropW = (int)round($thumbW / $ratio);
$cropH = (int)round($thumbH / $ratio);
$srcX = (int)round(max(0, ($width - $cropW) / 2));
$srcY = (int)round(max(0, ($height - $cropH) / 2));

$thumb = imagecreatetruecolor($thumbW, $thumbH);
if (in_array($ext, ['png','webp'])) {
  imagealphablending($thumb, false);
  imagesavealpha($thumb, true);
}
imagecopyresampled($thumb, $src, 0, 0, $srcX, $srcY, $thumbW, $thumbH, $cropW, $cropH);
switch ($ext) {
  case 'jpg': imagejpeg($thumb, $thumbPath, 85); break;
  case 'png': imagepng($thumb, $thumbPath); break;
  case 'gif': imagegif($thumb, $thumbPath); break;
  case 'webp': imagewebp($thumb, $thumbPath, 80); break;
}
imagedestroy($thumb);
imagedestroy($src);

// Optionally update database if we have a target table and a valid id (>0)
$response = ['success' => true, 'message' => 'Image uploaded successfully', 'image_url' => $publicPath, 'thumb_url' => $thumbPublic];
if ($table && $id > 0) {
  if (!db_column_exists($table, 'image_url')) {
    json_response($response);
    exit;
  }
  $pdo = get_pdo();
  $stmt = $pdo->prepare("UPDATE $table SET image_url = ? WHERE $idCol = ?");
  $success = $stmt->execute([$publicPath, $id]);
  if ($success) {
    json_response($response);
  } else {
    // Delete uploaded files if DB update fails
    @unlink($filepath);
    @unlink($thumbPath);
    http_response_code(500);
    json_response(['success' => false, 'message' => 'Failed to update database']);
  }
} else {
  // No DB update requested (new entity or just uploading file). Return image_url and thumb_url for client to save later.
  json_response($response);
}
