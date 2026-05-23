<?php
// Simulate the API call
$ch = curl_init('http://localhost/InnSync/api/auth.php?action=login');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(["email" => "frontdesk@innsync.local", "password" => "FrontDesk@12345"]));
curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
echo "HTTP Code: $httpCode\n";
echo "Response length: " . strlen($response) . "\n";
echo "Response (first 500 chars):\n";
echo substr($response, 0, 500) . "\n";
?>
