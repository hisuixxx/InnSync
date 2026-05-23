<?php
/**
 * Stream Monitoring Endpoint
 * Admin-only endpoint to monitor real-time stream health and statistics
 * 
 * Endpoints:
 * GET /api/stream_monitor.php?action=status - Get stream status
 * GET /api/stream_monitor.php?action=channels - List active channels
 * GET /api/stream_monitor.php?action=stats - Get statistics
 * POST /api/stream_monitor.php?action=clear_channel&channel=guest:123 - Clear channel
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

// Authenticate user
try {
    $user = require_auth();
} catch (Throwable $e) {
    http_response_code(401);
    exit(json_encode(['error' => 'Unauthorized']));
}

// Require admin role
if (($user['role'] ?? null) !== 'admin') {
    http_response_code(403);
    exit(json_encode(['error' => 'Forbidden - Admin access required']));
}

header('Content-Type: application/json; charset=utf-8');

// Get action
$action = $_GET['action'] ?? 'status';

try {
    $eventQueueService = new \InnSync\Services\EventQueueService();
    $streamService = new \InnSync\Services\StreamService($eventQueueService);

    switch ($action) {
        case 'status':
            echo json_encode(getStreamStatus($eventQueueService));
            break;

        case 'channels':
            echo json_encode(getActiveChannels($eventQueueService));
            break;

        case 'stats':
            echo json_encode(getStreamStats($eventQueueService, $streamService));
            break;

        case 'clear_channel':
            echo json_encode(clearChannel($_GET['channel'] ?? '', $eventQueueService, $user));
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid action']);
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Internal server error',
        'message' => $e->getMessage(),
        'timestamp' => gmdate('c')
    ]);
}

/**
 * Get overall stream status
 */
function getStreamStatus($eventQueue): array
{
    try {
        $activeChannels = $eventQueue->getActiveChannels();

        return [
            'status' => 'operational',
            'timestamp' => gmdate('c'),
            'active_channels' => count($activeChannels),
            'channels' => $activeChannels,
            'uptime_seconds' => time() - $_SERVER['REQUEST_TIME'],
            'storage_type' => getStorageType(),
            'queue_health' => 'healthy'
        ];
    } catch (Throwable $e) {
        return [
            'status' => 'error',
            'timestamp' => gmdate('c'),
            'error' => $e->getMessage()
        ];
    }
}

/**
 * Get list of active channels with event counts
 */
function getActiveChannels($eventQueue): array
{
    try {
        $channels = $eventQueue->getActiveChannels();
        $channelStats = [];

        foreach ($channels as $channel) {
            $events = $eventQueue->dequeue($channel);
            $channelStats[] = [
                'channel' => $channel,
                'pending_events' => count($events),
                'channel_type' => getChannelType($channel),
                'created_at' => gmdate('c')
            ];
        }

        usort($channelStats, function ($a, $b) {
            return $b['pending_events'] <=> $a['pending_events'];
        });

        return [
            'timestamp' => gmdate('c'),
            'total_channels' => count($channelStats),
            'channels' => $channelStats
        ];
    } catch (Throwable $e) {
        return [
            'error' => $e->getMessage(),
            'timestamp' => gmdate('c')
        ];
    }
}

/**
 * Get detailed stream statistics
 */
function getStreamStats($eventQueue, $streamService): array
{
    try {
        $channels = $eventQueue->getActiveChannels();
        $eventCounts = [];
        $totalEvents = 0;

        // Count events by type
        $eventTypes = [];

        foreach ($channels as $channel) {
            $events = $eventQueue->dequeue($channel);
            foreach ($events as $event) {
                $type = $event['type'] ?? 'unknown';
                $eventTypes[$type] = ($eventTypes[$type] ?? 0) + 1;
                $totalEvents++;
            }
        }

        // Count by channel type
        $channelTypes = [];
        foreach ($channels as $channel) {
            $type = getChannelType($channel);
            $channelTypes[$type] = ($channelTypes[$type] ?? 0) + 1;
        }

        return [
            'timestamp' => gmdate('c'),
            'summary' => [
                'total_channels' => count($channels),
                'total_pending_events' => $totalEvents,
                'storage_type' => getStorageType()
            ],
            'by_channel_type' => $channelTypes,
            'by_event_type' => $eventTypes,
            'queue_stats' => $streamService->getQueueStats()
        ];
    } catch (Throwable $e) {
        return [
            'error' => $e->getMessage(),
            'timestamp' => gmdate('c')
        ];
    }
}

/**
 * Clear channel
 */
function clearChannel(string $channel, $eventQueue, array $user): array
{
    if (empty($channel)) {
        return ['error' => 'Channel name required'];
    }

    try {
        $eventQueue->clearChannel($channel);

        error_log("Admin {$user['id']} cleared channel: {$channel}");

        return [
            'success' => true,
            'message' => "Channel cleared: {$channel}",
            'timestamp' => gmdate('c')
        ];
    } catch (Throwable $e) {
        return [
            'error' => $e->getMessage(),
            'timestamp' => gmdate('c')
        ];
    }
}

/**
 * Get channel type (guest, kitchen, admin, etc.)
 */
function getChannelType(string $channel): string
{
    if (strpos($channel, ':') === false) {
        return 'unknown';
    }

    $parts = explode(':', $channel);
    return $parts[0];
}

/**
 * Get configured storage type
 */
function getStorageType(): string
{
    // This would check configuration
    // For now, assume file-based for dev, Redis for prod
    return function_exists('redis_connect') ? 'redis' : 'file';
}
