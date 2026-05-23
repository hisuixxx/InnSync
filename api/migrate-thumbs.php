<?php
require_once __DIR__ . '/bootstrap.php';

$user = current_user();
if (!$user || strtolower($user['role'] ?? '') !== 'admin') {
    http_response_code(403);
    json_response(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Simple migration: for each service/menu row with image_url, generate a thumbnail file
// using the same logic as uploads (thumb_<filename>) if it doesn't already exist.

$uploadsDir = __DIR__ . '/../public/uploads';
if (!is_dir($uploadsDir)) mkdir($uploadsDir, 0755, true);

$pdo = get_pdo();
$tables = [
    ['table' => 'services', 'id_col' => 'service_id', 'img_col' => 'image_url'],
    ['table' => 'menu_items', 'id_col' => 'menu_id', 'img_col' => 'image_url'],
];

$report = ['processed' => 0, 'created' => 0, 'errors' => []];

foreach ($tables as $spec) {
    $sql = sprintf('SELECT %s, %s FROM %s WHERE %s IS NOT NULL AND %s != ""', $spec['id_col'], $spec['img_col'], $spec['table'], $spec['img_col'], $spec['img_col']);
    $stmt = $pdo->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        $report['processed']++;
        $img = trim((string)$row[$spec['img_col']]);
        if ($img === '') continue;
        // Normalize: strip leading slash
        $imgPath = ltrim($img, '/');
        // If it's a full URL, try to parse path part
        if (preg_match('#^https?://#i', $imgPath)) {
            $parts = parse_url($imgPath);
            $imgPath = ltrim($parts['path'] ?? $imgPath, '/');
        }
        // Expect uploads/<file>
        $filename = basename($imgPath);
        if (!$filename) continue;
        $fileOnDisk = $uploadsDir . '/' . $filename;
        $thumbOnDisk = $uploadsDir . '/thumb_' . $filename;
        if (file_exists($thumbOnDisk)) continue; // already created
        if (!file_exists($fileOnDisk)) {
            $report['errors'][] = "Missing file for {$spec['table']} id={$row[$spec['id_col']]}: $fileOnDisk";
            continue;
        }

        // create thumbnail (420x240) using GD
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $fileOnDisk);
        finfo_close($finfo);
        $ext = 'jpg';
        switch ($mime) {
            case 'image/png': $ext = 'png'; break;
            case 'image/gif': $ext = 'gif'; break;
            case 'image/webp': $ext = 'webp'; break;
            case 'image/jpeg': default: $ext = 'jpg'; break;
        }

        switch ($ext) {
            case 'png': $src = @imagecreatefrompng($fileOnDisk); break;
            case 'gif': $src = @imagecreatefromgif($fileOnDisk); break;
            case 'webp': $src = @imagecreatefromwebp($fileOnDisk); break;
            default: $src = @imagecreatefromjpeg($fileOnDisk); break;
        }
        if (!$src) {
            $report['errors'][] = "Cannot open image for {$spec['table']} id={$row[$spec['id_col']]}";
            continue;
        }
        $width = imagesx($src); $height = imagesy($src);
        $thumbW = 420; $thumbH = 240;
        $ratio = max($thumbW / $width, $thumbH / $height);
        $cropW = (int)round($thumbW / $ratio);
        $cropH = (int)round($thumbH / $ratio);
        $srcX = (int)round(max(0, ($width - $cropW) / 2));
        $srcY = (int)round(max(0, ($height - $cropH) / 2));
        $thumb = imagecreatetruecolor($thumbW, $thumbH);
        if (in_array($ext, ['png','webp'])) { imagealphablending($thumb, false); imagesavealpha($thumb, true); }
        imagecopyresampled($thumb, $src, 0,0,$srcX,$srcY, $thumbW,$thumbH, $cropW,$cropH);
        $saved = false;
        switch ($ext) {
            case 'jpg': $saved = imagejpeg($thumb, $thumbOnDisk, 85); break;
            case 'png': $saved = imagepng($thumb, $thumbOnDisk); break;
            case 'gif': $saved = imagegif($thumb, $thumbOnDisk); break;
            case 'webp': $saved = imagewebp($thumb, $thumbOnDisk, 80); break;
        }
        imagedestroy($thumb); imagedestroy($src);
        if ($saved) $report['created']++; else $report['errors'][] = "Failed to save thumb for {$spec['table']} id={$row[$spec['id_col']]}";
    }
}

json_response(['success' => true, 'message' => 'Migration complete', 'report' => $report]);
