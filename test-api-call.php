
<?php
// Test making a POST request to the menu.update API
// This simulates what the JavaScript does

$ch = curl_init();

curl_setopt_array($ch, [
    CURLOPT_URL => 'http://localhost/InnSync/api/rms.php?action=menu.update',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
    ],
    CURLOPT_POSTFIELDS => json_encode([
        'menuId' => 2,
        'name' => 'Beef Tapa',
        'description' => 'Garlic rice with marinated beef and egg',
        'price' => 220.00,
        'categoryId' => null,
        'imageUrl' => 'https://example.com/image.jpg',
        'availability' => 'available'
    ]),
    CURLOPT_COOKIE => session_name() . '=' . session_id(), // Try to pass session
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);

curl_close($ch);

echo "HTTP Code: $httpCode\n";
echo "Content-Type: $contentType\n\n";
echo "Response:\n";
echo $response . "\n\n";

$decoded = json_decode($response, true);
if ($decoded) {
    echo "Decoded:\n";
    echo json_encode($decoded, JSON_PRETTY_PRINT) . "\n";
}
