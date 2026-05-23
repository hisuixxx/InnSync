<?php

declare(strict_types=1);

namespace InnSync\Services;

use RuntimeException;

class EventQueueService
{
    private string $storageType;
    private string $baseDir;

    public function __construct(?string $storageType = null, ?string $baseDir = null)
    {
        $driver = $storageType ?? (string)(getenv('STREAM_QUEUE_DRIVER') ?: 'file');
        $this->storageType = strtolower($driver) === 'redis' ? 'redis' : 'file';
        $this->baseDir = rtrim($baseDir ?? (__DIR__ . '/../event_queue'), '/\\');

        if ($this->storageType === 'file' && !is_dir($this->baseDir)) {
            @mkdir($this->baseDir, 0777, true);
        }
    }

    public function enqueue(string $channel, array $event): bool
    {
        if ($this->storageType === 'redis') {
            return $this->enqueueFile($channel, $event);
        }

        return $this->enqueueFile($channel, $event);
    }

    public function dequeue(string $channel, int $limit = 100): array
    {
        if ($this->storageType === 'redis') {
            return $this->dequeueFile($channel, $limit);
        }

        return $this->dequeueFile($channel, $limit);
    }

    public function getActiveChannels(): array
    {
        if (!is_dir($this->baseDir)) {
            return [];
        }

        $entries = scandir($this->baseDir);
        if ($entries === false) {
            return [];
        }

        $channels = [];
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $fullPath = $this->baseDir . DIRECTORY_SEPARATOR . $entry;
            if (!is_dir($fullPath)) {
                continue;
            }

            $channels[] = $this->decodeChannelName($entry);
        }

        sort($channels);
        return $channels;
    }

    public function clearChannel(string $channel): bool
    {
        $channelDir = $this->channelDir($channel);
        if (!is_dir($channelDir)) {
            return true;
        }

        $files = glob($channelDir . DIRECTORY_SEPARATOR . '*.json') ?: [];
        foreach ($files as $file) {
            @unlink($file);
        }

        return true;
    }

    public function getQueueStats(): array
    {
        $channels = $this->getActiveChannels();
        $stats = [];
        $totalEvents = 0;

        foreach ($channels as $channel) {
            $count = $this->countEvents($channel);
            $stats[] = [
                'channel' => $channel,
                'pending_events' => $count,
            ];
            $totalEvents += $count;
        }

        return [
            'storage' => $this->storageType,
            'active_channels' => count($channels),
            'pending_events' => $totalEvents,
            'channels' => $stats,
            'timestamp' => gmdate('c'),
        ];
    }

    private function enqueueFile(string $channel, array $event): bool
    {
        $channelDir = $this->channelDir($channel);
        if (!is_dir($channelDir) && !@mkdir($channelDir, 0777, true) && !is_dir($channelDir)) {
            throw new RuntimeException('Could not create event queue directory for channel.');
        }

        if (!isset($event['id'])) {
            $event['id'] = uniqid('evt_', true);
        }
        if (!isset($event['timestamp'])) {
            $event['timestamp'] = gmdate('c');
        }

        $payload = json_encode($event, JSON_UNESCAPED_SLASHES);
        if ($payload === false) {
            return false;
        }

        $filename = sprintf('%s_%s.json', str_replace('.', '', (string)microtime(true)), bin2hex(random_bytes(4)));
        $path = $channelDir . DIRECTORY_SEPARATOR . $filename;

        return file_put_contents($path, $payload, LOCK_EX) !== false;
    }

    private function dequeueFile(string $channel, int $limit): array
    {
        $channelDir = $this->channelDir($channel);
        if (!is_dir($channelDir)) {
            return [];
        }

        $files = glob($channelDir . DIRECTORY_SEPARATOR . '*.json') ?: [];
        sort($files);
        $files = array_slice($files, 0, max(1, $limit));

        $events = [];
        foreach ($files as $file) {
            $raw = @file_get_contents($file);
            if ($raw === false || $raw === '') {
                @unlink($file);
                continue;
            }

            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $events[] = $decoded;
            }

            @unlink($file);
        }

        return $events;
    }

    private function countEvents(string $channel): int
    {
        $channelDir = $this->channelDir($channel);
        if (!is_dir($channelDir)) {
            return 0;
        }

        $files = glob($channelDir . DIRECTORY_SEPARATOR . '*.json') ?: [];
        return count($files);
    }

    private function channelDir(string $channel): string
    {
        return $this->baseDir . DIRECTORY_SEPARATOR . $this->encodeChannelName($channel);
    }

    private function encodeChannelName(string $channel): string
    {
        return preg_replace('/[^a-zA-Z0-9_\-]/', '_', $channel) ?? 'unknown';
    }

    private function decodeChannelName(string $encoded): string
    {
        return str_replace('_', ':', $encoded);
    }
}
