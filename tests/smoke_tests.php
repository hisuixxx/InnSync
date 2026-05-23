<?php
// Dependency-free smoke test runner for Emelda's InnSync
// Run: php tests/smoke_tests.php

$root = dirname(__DIR__);
$checks = [];

function add_check(array &$checks, string $name, bool $passed, string $detail = ''): void {
    $checks[] = [$name, $passed, $detail];
}

function contains_file(string $path, string $needle): bool {
    return is_file($path) && strpos((string)file_get_contents($path), $needle) !== false;
}

add_check($checks, 'Canonical schema exists', is_file($root . '/database/emeldas_innsync_schema.sql'));
add_check($checks, 'Sample data exists', is_file($root . '/database/sample_data.sql'));
add_check($checks, 'Migration scaffold exists', is_file($root . '/database/migrations/003_idempotent_alterations.sql'));
add_check($checks, 'API dispatcher exists', is_file($root . '/api/dispatcher.php'));
add_check($checks, 'SSE endpoint exists', is_file($root . '/api/stream_sse.php'));
add_check($checks, 'Smoke API script exists', is_file($root . '/tests/test_api_endpoints.php'));
add_check($checks, 'README mentions no Node', contains_file($root . '/README.md', 'No Node.js runtime'));
add_check($checks, 'README mentions sample data', contains_file($root . '/README.md', 'database/sample_data.sql'));
add_check($checks, 'README mentions smoke tests', contains_file($root . '/README.md', 'tests/smoke_tests.php'));

$failures = 0;
echo "InnSync Smoke Tests\n";
echo str_repeat('=', 32) . "\n";
foreach ($checks as [$name, $passed, $detail]) {
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $name;
    if ($detail !== '') {
        echo ' - ' . $detail;
    }
    echo "\n";
    if (!$passed) {
        $failures++;
    }
}

echo str_repeat('=', 32) . "\n";
echo $failures === 0 ? "All smoke checks passed.\n" : ($failures . " smoke check(s) failed.\n");
exit($failures === 0 ? 0 : 1);
