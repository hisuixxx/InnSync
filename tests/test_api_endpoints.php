<?php
// Simple API smoke tests for Emelda's InnSync
// Usage: php tests/test_api_endpoints.php

$base = getenv('INNSYNC_BASE') ?: 'http://localhost/InnSync';

function check($url, $method = 'GET', $data = null) {
    $ch = curl_init();
    $opts = [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HEADER => true,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
        CURLOPT_TIMEOUT => 10,
    ];
    if ($data !== null) {
        $opts[CURLOPT_POSTFIELDS] = json_encode($data);
        $opts[CURLOPT_HTTPHEADER][] = 'Content-Type: application/json';
    }
    curl_setopt_array($ch, $opts);
    $resp = curl_exec($ch);
    $err = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    echo "URL: $url -> HTTP $code" . PHP_EOL;
    if ($err) echo "Error: $err\n";
    return [$code, $resp];
}

$endpoints = [
    "$base/api/auth.php?action=me",
    "$base/api/hms.php?action=rooms.list",
    "$base/api/rms.php?action=menu.list",
    "$base/api/stream.php?action=availability",
];

foreach ($endpoints as $ep) {
    [$code, $resp] = check($ep);
    echo substr($resp, 0, 400) . PHP_EOL . str_repeat('-', 60) . PHP_EOL;
}

echo "Smoke tests complete.\n";
