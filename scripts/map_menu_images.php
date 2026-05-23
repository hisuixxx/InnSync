<?php
declare(strict_types=1);
require_once __DIR__ . '/../api/bootstrap.php';

// Usage: php scripts/map_menu_images.php /path/to/images
// Filenames should be either menu_{id}_*.jpg or a slug of the menu name (e.g. breakfast-buffet.jpg)

$dir = $argv[1] ?? null;
if (!$dir || !is_dir($dir)) {
    echo "Usage: php scripts/map_menu_images.php /absolute/path/to/images\n";
    exit(1);
}

$files = array_values(array_filter(scandir($dir), function($f) use ($dir) {
    return is_file($dir . DIRECTORY_SEPARATOR . $f) && preg_match('/\.(jpe?g|png|gif|webp)$/i', $f);
}));
if (empty($files)) { echo "No images found in folder.\n"; exit(0); }

function slugify(string $s): string { $s = preg_replace('/[^a-z0-9]+/i','-', trim(strtolower($s))); return trim($s, '-'); }

$pdo = get_pdo();
$updated = 0;
foreach ($files as $f) {
    $path = $dir . DIRECTORY_SEPARATOR . $f;
    // try menu_{id}_ pattern
    if (preg_match('/menu[_-]?(\d+)/i', $f, $m)) {
        $id = (int)$m[1];
        $dest = 'uploads/' . basename($f);
        copy($path, __DIR__ . '/../public/' . $dest);
        $stmt = $pdo->prepare('UPDATE menu_items SET image_url = ? WHERE menu_id = ?');
        if ($stmt->execute([$dest, $id])) { echo "Mapped $f -> menu_id=$id\n"; $updated++; continue; }
    }

    // try slug match against menu.name
    $slug = slugify(pathinfo($f, PATHINFO_FILENAME));
    $stmt = $pdo->prepare('SELECT menu_id, name FROM menu_items');
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        if (slugify((string)$r['name']) === $slug) {
            $dest = 'uploads/' . basename($f);
            copy($path, __DIR__ . '/../public/' . $dest);
            $u = $pdo->prepare('UPDATE menu_items SET image_url = ? WHERE menu_id = ?');
            if ($u->execute([$dest, $r['menu_id']])) { echo "Mapped $f -> {$r['name']} (menu_id={$r['menu_id']})\n"; $updated++; break; }
        }
    }
}

echo "Completed. Updated $updated images.\n";
