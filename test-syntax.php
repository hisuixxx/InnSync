<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');

try {
    echo "Testing stream.php syntax...\n";
    $code = file_get_contents('api/stream.php');
    if (!$code) {
        echo "Could not read stream.php\n";
    } else {
        echo "File read successfully (" . strlen($code) . " bytes)\n";
        // Try to syntax check it
        $result = php_check_syntax('api/stream.php');
        if ($result === true) {
            echo "✓ Syntax OK\n";
        } else {
            echo "✗ Syntax error at: " . $result . "\n";
        }
    }
} catch (Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

try {
    echo "\nTesting reports.php syntax...\n";
    $code = file_get_contents('api/reports.php');
    if (!$code) {
        echo "Could not read reports.php\n";
    } else {
        echo "File read successfully (" . strlen($code) . " bytes)\n";
    }
} catch (Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
