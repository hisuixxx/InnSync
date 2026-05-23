<?php

declare(strict_types=1);

namespace InnSync\Services;

class GuestNotificationService
{
    private StreamService $streamService;

    public function __construct(?StreamService $streamService = null)
    {
        $this->streamService = $streamService ?? new StreamService();
    }

    public function emitBookingStatusChanged(int $guestId, int $reservationId, string $status, array $booking = []): bool
    {
        return $this->streamService->emitBookingStatusChanged($guestId, $reservationId, $status, $booking);
    }

    public function emitOrderStatusChanged(int $guestId, int $orderId, string $status, array $order = []): bool
    {
        return $this->streamService->emitOrderStatusChanged($guestId, $orderId, $status, $order);
    }

    public function emitServiceAvailability(int $guestId, string $serviceName, bool $available, array $meta = []): bool
    {
        return $this->streamService->notifyGuest(
            $guestId,
            'Service Update',
            $serviceName . ' is now ' . ($available ? 'available' : 'unavailable') . '.',
            $available ? 'success' : 'warning'
        );
    }

    public function emitBillingChanged(int $guestId, int $invoiceId, float $balance, array $meta = []): bool
    {
        return $this->streamService->notifyGuest(
            $guestId,
            'Billing Update',
            'Invoice #' . $invoiceId . ' has been updated. Remaining balance: ' . number_format($balance, 2),
            'info'
        );
    }

    public function notify(int $guestId, string $title, string $message, string $type = 'info'): bool
    {
        return $this->streamService->notifyGuest($guestId, $title, $message, $type);
    }
}
