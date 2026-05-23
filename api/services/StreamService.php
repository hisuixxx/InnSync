<?php

declare(strict_types=1);

namespace InnSync\Services;

class StreamService
{
    private EventQueueService $eventQueue;

    public function __construct(?EventQueueService $eventQueue = null)
    {
        $this->eventQueue = $eventQueue ?? new EventQueueService();
    }

    public function emitBookingStatusChanged(int $guestId, int $reservationId, string $status, array $booking = []): bool
    {
        return $this->emit('guest:' . $guestId, 'booking_updated', [
            'reservation_id' => $reservationId,
            'status' => $status,
            'booking' => $booking,
        ]);
    }

    public function emitOrderStatusChanged(int $guestId, int $orderId, string $status, array $order = []): bool
    {
        return $this->emit('guest:' . $guestId, 'order_status', [
            'order_id' => $orderId,
            'status' => $status,
            'order' => $order,
        ]);
    }

    public function emitOrderCreatedToKitchen(string $location, int $orderId, array $order = []): bool
    {
        return $this->emit('kitchen:' . $location, 'order_created', [
            'order_id' => $orderId,
            'order' => $order,
        ]);
    }

    public function emitOrderStatusToKitchen(string $location, int $orderId, string $status): bool
    {
        return $this->emit('kitchen:' . $location, 'order_status_changed', [
            'order_id' => $orderId,
            'status' => $status,
        ]);
    }

    public function emitCheckInNotification(string $location, int $reservationId, array $booking = []): bool
    {
        return $this->emit('frontdesk:' . $location, 'guest_checkin', [
            'reservation_id' => $reservationId,
            'booking' => $booking,
        ]);
    }

    public function emitCheckOutNotification(string $location, int $reservationId, array $booking = []): bool
    {
        return $this->emit('frontdesk:' . $location, 'guest_checkout', [
            'reservation_id' => $reservationId,
            'booking' => $booking,
        ]);
    }

    public function emitServiceRequestToHousekeeping(string $location, int $requestId, array $request = []): bool
    {
        return $this->emit('housekeeping:' . $location, 'service_request', [
            'request_id' => $requestId,
            'request' => $request,
        ]);
    }

    public function notifyGuest(int $guestId, string $title, string $message, string $type = 'info'): bool
    {
        return $this->emit('guest:' . $guestId, 'new_notification', [
            'title' => $title,
            'message' => $message,
            'type' => $type,
        ]);
    }

    public function broadcastGuestAnnouncement(string $title, string $message): bool
    {
        return $this->emit('guest:all', 'announcement', [
            'title' => $title,
            'message' => $message,
        ]);
    }

    public function emitAdminAlert(string $title, string $message, string $severity = 'info'): bool
    {
        return $this->emit('admin:ALL', 'alert', [
            'title' => $title,
            'message' => $message,
            'severity' => $severity,
        ]);
    }

    public function notifyStaff(int $staffId, string $role, string $title, string $message): bool
    {
        return $this->emit($role . ':' . $staffId, 'staff_notification', [
            'title' => $title,
            'message' => $message,
            'role' => $role,
            'staff_id' => $staffId,
        ]);
    }

    public function getQueueStats(): array
    {
        return $this->eventQueue->getQueueStats();
    }

    public function clearChannel(string $channel, string $requestedBy = 'system'): bool
    {
        if ($requestedBy !== 'admin' && $requestedBy !== 'system') {
            return false;
        }

        return $this->eventQueue->clearChannel($channel);
    }

    private function emit(string $channel, string $type, array $data = []): bool
    {
        $event = [
            'id' => uniqid('evt_', true),
            'type' => $type,
            'channel' => $channel,
            'data' => $data,
            'timestamp' => gmdate('c'),
        ];

        return $this->eventQueue->enqueue($channel, $event);
    }
}
