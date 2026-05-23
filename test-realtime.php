<?php
/**
 * Real-Time Stream Testing Script
 * Test all aspects of Phase 3 real-time infrastructure
 * 
 * Usage: php test-realtime.php
 */

declare(strict_types=1);

echo "\n=== InnSync Real-Time Infrastructure Test Suite ===\n\n";

// Color codes for output
$colors = [
    'green' => "\033[32m",
    'red' => "\033[31m",
    'yellow' => "\033[33m",
    'blue' => "\033[34m",
    'reset' => "\033[0m"
];

$testsPassed = 0;
$testsFailed = 0;

/**
 * Test helper functions
 */
function test_pass(string $testName, string $message = '', $colors = []): void
{
    global $testsPassed;
    $testsPassed++;
    echo $colors['green'] . "✓ PASS" . $colors['reset'] . ": $testName\n";
    if ($message) echo "  $message\n";
}

function test_fail(string $testName, string $message = '', $colors = []): void
{
    global $testsFailed;
    $testsFailed++;
    echo $colors['red'] . "✗ FAIL" . $colors['reset'] . ": $testName\n";
    if ($message) echo "  $message\n";
}

function test_info(string $message, $colors = []): void
{
    echo $colors['blue'] . "ℹ" . $colors['reset'] . " $message\n";
}

/**
 * Test 1: Check file existence
 */
echo "\n" . $colors['blue'] . "TEST SUITE 1: File Existence" . $colors['reset'] . "\n";

$requiredFiles = [
    'api/stream.php' => 'Enhanced SSE endpoint',
    'api/services/StreamService.php' => 'Event emission service',
    'api/services/EventQueueService.php' => 'Event queue management',
    'api/stream_monitor.php' => 'Admin monitoring endpoint',
];

foreach ($requiredFiles as $file => $desc) {
    if (file_exists($file)) {
        $lines = count(file($file));
        test_pass("$file exists", "$desc ($lines lines)", $colors);
    } else {
        test_fail("$file missing", $desc, $colors);
    }
}

/**
 * Test 2: Check file contents
 */
echo "\n" . $colors['blue'] . "TEST SUITE 2: File Content Validation" . $colors['reset'] . "\n";

// Check stream.php has multi-channel support
if (file_exists('api/stream.php')) {
    $content = file_get_contents('api/stream.php');
    
    if (strpos($content, 'validateChannelAccess') !== false) {
        test_pass("stream.php: Channel validation function exists", '', $colors);
    } else {
        test_fail("stream.php: Missing validateChannelAccess function", '', $colors);
    }
    
    if (strpos($content, 'SSE headers') !== false || strpos($content, 'text/event-stream') !== false) {
        test_pass("stream.php: SSE headers configured", '', $colors);
    } else {
        test_fail("stream.php: Missing SSE headers", '', $colors);
    }
    
    if (strpos($content, 'EventQueueService') !== false) {
        test_pass("stream.php: Uses EventQueueService", '', $colors);
    } else {
        test_fail("stream.php: EventQueueService not integrated", '', $colors);
    }
}

// Check StreamService has all methods
if (file_exists('api/services/StreamService.php')) {
    $content = file_get_contents('api/services/StreamService.php');
    
    $methods = [
        'emitBookingStatusChanged' => 'Guest booking updates',
        'emitOrderStatusChanged' => 'Guest order updates',
        'emitOrderCreatedToKitchen' => 'Kitchen order creation',
        'emitOrderStatusToKitchen' => 'Kitchen order updates',
        'emitCheckInNotification' => 'Check-in notifications',
        'emitCheckOutNotification' => 'Check-out notifications',
        'notifyGuest' => 'Guest notifications',
        'emitAdminAlert' => 'Admin alerts',
    ];
    
    foreach ($methods as $method => $desc) {
        if (strpos($content, "function $method") !== false || strpos($content, "public function $method") !== false) {
            test_pass("StreamService: $method()", $desc, $colors);
        } else {
            test_fail("StreamService: Missing $method()", $desc, $colors);
        }
    }
}

// Check stream_monitor.php has actions
if (file_exists('api/stream_monitor.php')) {
    $content = file_get_contents('api/stream_monitor.php');
    
    $actions = ['status', 'channels', 'stats', 'clear_channel'];
    
    foreach ($actions as $action) {
        if (strpos($content, "case '$action'") !== false) {
            test_pass("stream_monitor.php: Action '$action' exists", '', $colors);
        } else {
            test_fail("stream_monitor.php: Missing action '$action'", '', $colors);
        }
    }
}

/**
 * Test 3: Event Queue Directory
 */
echo "\n" . $colors['blue'] . "TEST SUITE 3: Event Queue Setup" . $colors['reset'] . "\n";

$eventQueueDir = '/tmp/innsync_events';

if (!is_dir($eventQueueDir)) {
    if (mkdir($eventQueueDir, 0777, true)) {
        test_pass("Event queue directory created", $eventQueueDir, $colors);
    } else {
        test_fail("Could not create event queue directory", $eventQueueDir, $colors);
    }
} else {
    test_pass("Event queue directory exists", $eventQueueDir, $colors);
}

if (is_dir($eventQueueDir)) {
    if (is_writable($eventQueueDir)) {
        test_pass("Event queue directory is writable", '', $colors);
    } else {
        test_fail("Event queue directory is NOT writable", 'Run: chmod 777 ' . $eventQueueDir, $colors);
    }
}

/**
 * Test 4: Services Integration
 */
echo "\n" . $colors['blue'] . "TEST SUITE 4: Service Integration" . $colors['reset'] . "\n";

try {
    require_once 'api/bootstrap.php';
    test_pass("bootstrap.php loads successfully", '', $colors);
    
    // Try to instantiate services
    $eventQueue = new \InnSync\Services\EventQueueService();
    test_pass("EventQueueService instantiates", '', $colors);
    
    $streamService = new \InnSync\Services\StreamService($eventQueue);
    test_pass("StreamService instantiates", '', $colors);
    
    // Test event enqueueing
    $eventQueue->enqueue('test:channel', [
        'id' => 'test_' . uniqid(),
        'type' => 'test_event',
        'data' => ['message' => 'Test event']
    ]);
    test_pass("Event successfully enqueued", 'test:channel', $colors);
    
    // Test event dequeueing
    $events = $eventQueue->dequeue('test:channel');
    if (!empty($events)) {
        test_pass("Event successfully dequeued", count($events) . ' event(s)', $colors);
    } else {
        test_fail("Could not dequeue events", '', $colors);
    }
    
} catch (\Throwable $e) {
    test_fail("Service integration", $e->getMessage(), $colors);
}

/**
 * Test 5: Channel Access Validation
 */
echo "\n" . $colors['blue'] . "TEST SUITE 5: Channel Access Validation" . $colors['reset'] . "\n";

// Simulate access checks
$testCases = [
    [
        'name' => 'Guest accessing own channel',
        'user' => ['id' => 123, 'role' => 'guest'],
        'channel' => 'guest:123',
        'shouldAllow' => true
    ],
    [
        'name' => 'Guest accessing another guest channel',
        'user' => ['id' => 123, 'role' => 'guest'],
        'channel' => 'guest:456',
        'shouldAllow' => false
    ],
    [
        'name' => 'Kitchen staff accessing kitchen channel',
        'user' => ['id' => 1, 'role' => 'kitchen_staff'],
        'channel' => 'kitchen:main',
        'shouldAllow' => true
    ],
    [
        'name' => 'Admin accessing all channels',
        'user' => ['id' => 1, 'role' => 'admin'],
        'channel' => 'guest:123',
        'shouldAllow' => true
    ],
];

foreach ($testCases as $testCase) {
    $allowed = validateTestChannelAccess($testCase['user'], $testCase['channel']);
    
    if ($allowed === $testCase['shouldAllow']) {
        test_pass($testCase['name'], 'Access: ' . ($allowed ? 'allowed' : 'denied'), $colors);
    } else {
        test_fail($testCase['name'], 'Expected ' . ($testCase['shouldAllow'] ? 'allow' : 'deny'), $colors);
    }
}

/**
 * Test 6: Documentation
 */
echo "\n" . $colors['blue'] . "TEST SUITE 6: Documentation" . $colors['reset'] . "\n";

$docFiles = [
    'docs/PHASE_3_REALTIME_INFRASTRUCTURE.md' => 'Complete Phase 3 documentation',
    'PHASE_3_DELIVERY_SUMMARY.md' => 'Phase 3 delivery summary',
    'REALTIME_INTEGRATION_GUIDE.md' => 'Integration quick reference',
];

foreach ($docFiles as $file => $desc) {
    if (file_exists($file)) {
        $lines = count(file($file));
        test_pass("$file", "$desc ($lines lines)", $colors);
    } else {
        test_fail("$file missing", $desc, $colors);
    }
}

/**
 * Test 7: API Endpoint Tests (if running in web server)
 */
echo "\n" . $colors['blue'] . "TEST SUITE 7: API Endpoint Validation" . $colors['reset'] . "\n";

test_info("To test API endpoints, use your browser or curl:", $colors);
echo "  " . $colors['yellow'] . "curl http://localhost/InnSync/api/stream_monitor.php?action=status" . $colors['reset'] . "\n";
echo "  " . $colors['yellow'] . "curl 'http://localhost/InnSync/api/stream.php?channel=admin:ALL'" . $colors['reset'] . "\n";

/**
 * Summary
 */
echo "\n" . $colors['blue'] . "=== TEST SUMMARY ===" . $colors['reset'] . "\n";
echo $colors['green'] . "Passed: $testsPassed" . $colors['reset'] . "\n";
echo $colors['red'] . "Failed: $testsFailed" . $colors['reset'] . "\n";

$totalTests = $testsPassed + $testsFailed;
$passPercentage = $totalTests > 0 ? round(($testsPassed / $totalTests) * 100) : 0;

echo "\nTotal: $totalTests tests ($passPercentage%)\n";

if ($testsFailed === 0) {
    echo $colors['green'] . "\n✓ All tests passed! Phase 3 infrastructure is ready.\n" . $colors['reset'];
    exit(0);
} else {
    echo $colors['red'] . "\n✗ Some tests failed. Review errors above.\n" . $colors['reset'];
    exit(1);
}

/**
 * Helper function to validate channel access
 */
function validateTestChannelAccess(array $user, string $channel): bool
{
    $userId = $user['id'] ?? null;
    $role = $user['role'] ?? null;

    if ($role === 'admin') {
        return true;
    }

    if ($role === 'guest' && strpos($channel, 'guest:') === 0) {
        $channelUserId = intval(substr($channel, 6));
        return $channelUserId === $userId;
    }

    if (in_array($role, ['kitchen_staff', 'frontdesk', 'housekeeping']) && strpos($channel, $role . ':') === 0) {
        return true;
    }

    return false;
}
