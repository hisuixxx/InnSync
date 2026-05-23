# Real-Time Integration Quick Reference

**Purpose**: Quick copy-paste guide for integrating StreamService into API controllers  
**Audience**: Backend developers  
**Last Updated**: May 13, 2026  

---

## 🚀 Quick Start

### 1. Get StreamService Instance

```php
// At top of controller action
$streamService = new \InnSync\Services\StreamService();
```

### 2. Emit Event After Change

```php
// After updating database
$streamService->emitOrderStatusChanged($guestId, $orderId, 'ready');
```

### 3. Done!

Clients receive event automatically via stream.php

---

## 📝 Common Integration Patterns

### Pattern 1: Guest Receives Order Update

```php
// File: api/rms.php
if ($action === 'order.update') {
    // Validate input
    $orderId = intval($_POST['id']);
    $newStatus = $_POST['status']; // e.g., 'preparing'
    
    // Update database
    $stmt = db()->prepare("UPDATE orders SET status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$newStatus, $orderId]);
    
    // Get updated order
    $order = getOrderDetails($orderId);
    
    // ⭐ NEW: Emit event to guest
    $streamService = new \InnSync\Services\StreamService();
    $streamService->emitOrderStatusChanged(
        $order['guest_id'],
        $orderId,
        $newStatus,
        $order
    );
    
    // Response
    respond(200, 'Order updated', ['order' => $order]);
}
```

### Pattern 2: Kitchen Receives New Order

```php
// File: api/rms.php
if ($action === 'order.create') {
    // Validate input
    $guestId = intval($_POST['guest_id']);
    $items = $_POST['items']; // JSON array
    
    // Insert order
    $stmt = db()->prepare(
        "INSERT INTO orders (guest_id, items, status, created_at) 
         VALUES (?, ?, 'pending', NOW())"
    );
    $stmt->execute([$guestId, json_encode($items)]);
    $orderId = db()->lastInsertId();
    
    // Get guest location
    $guest = getGuestDetails($guestId);
    $location = $guest['location'] ?? 'main_kitchen';
    
    // ⭐ NEW: Emit event to kitchen
    $streamService = new \InnSync\Services\StreamService();
    $streamService->emitOrderCreatedToKitchen(
        $location,
        $orderId,
        [
            'room_number' => $guest['room_number'],
            'items' => $items,
            'priority' => $_POST['priority'] ?? 'normal'
        ]
    );
    
    // Response
    respond(200, 'Order created', ['id' => $orderId]);
}
```

### Pattern 3: Guest Receives Check-In Confirmation

```php
// File: api/hms.php
if ($action === 'reservation.checkin') {
    // Validate
    $reservationId = intval($_POST['reservation_id']);
    
    // Update database
    $stmt = db()->prepare(
        "UPDATE reservations SET status = 'CHECKED_IN', checked_in_at = NOW() 
         WHERE id = ?"
    );
    $stmt->execute([$reservationId]);
    
    // Get reservation
    $reservation = getReservationDetails($reservationId);
    
    // ⭐ NEW: Notify guest
    $streamService = new \InnSync\Services\StreamService();
    $streamService->notifyGuest(
        $reservation['guest_id'],
        'Check-In Confirmed',
        "Welcome! You've been checked in to Room {$reservation['room_number']}"
    );
    
    // ⭐ NEW: Notify front desk staff
    $streamService->emitCheckInNotification(
        $reservation['location'] ?? 'main_floor',
        $reservationId,
        [
            'room_number' => $reservation['room_number'],
            'guest_name' => $reservation['guest_name']
        ]
    );
    
    // Response
    respond(200, 'Checked in successfully');
}
```

### Pattern 4: Multiple Departments Notified

```php
// File: api/hms.php
if ($action === 'service.request') {
    // Validate
    $guestId = intval($_POST['guest_id']);
    $serviceType = $_POST['type']; // e.g., 'housekeeping', 'laundry'
    
    // Insert service request
    $stmt = db()->prepare(
        "INSERT INTO service_requests (guest_id, type, priority, created_at)
         VALUES (?, ?, ?, NOW())"
    );
    $stmt->execute([$guestId, $serviceType, $_POST['priority'] ?? 'normal']);
    $requestId = db()->lastInsertId();
    
    // Get guest info
    $guest = getGuestDetails($guestId);
    
    // ⭐ NEW: Multi-channel notifications
    $streamService = new \InnSync\Services\StreamService();
    
    // Confirm to guest
    $streamService->notifyGuest(
        $guestId,
        'Service Request Received',
        "Your $serviceType request has been submitted"
    );
    
    // Alert appropriate department
    if ($serviceType === 'housekeeping') {
        $streamService->emitServiceRequestToHousekeeping(
            $guest['location'] ?? 'main_floor',
            $requestId,
            [
                'room_number' => $guest['room_number'],
                'service_type' => $serviceType,
                'priority' => $_POST['priority'] ?? 'normal'
            ]
        );
    }
    
    // Alert admin if high priority
    if (($_POST['priority'] ?? 'normal') === 'urgent') {
        $streamService->emitAdminAlert(
            'Urgent Service Request',
            "Room {$guest['room_number']} requested urgent $serviceType",
            'warning'
        );
    }
    
    // Response
    respond(200, 'Service request submitted', ['id' => $requestId]);
}
```

---

## 🎯 Complete Method Reference

### Guest Events

```php
$stream = new \InnSync\Services\StreamService();

// Booking status changed
$stream->emitBookingStatusChanged(
    int $guestId,
    int $reservationId,
    string $status,
    array $booking  // ['room_number' => '101', 'check_in_date' => '2026-05-20']
);

// Order status changed
$stream->emitOrderStatusChanged(
    int $guestId,
    int $orderId,
    string $status,
    array $order  // ['total_amount' => 1500, 'estimated_time' => 5]
);

// Direct notification
$stream->notifyGuest(
    int $guestId,
    string $title,
    string $message,
    string $type = 'info'  // 'info', 'success', 'warning', 'error'
);

// System announcement to all guests
$stream->broadcastGuestAnnouncement(
    string $title,
    string $message
);
```

### Kitchen Events

```php
$stream = new \InnSync\Services\StreamService();

// New order created
$stream->emitOrderCreatedToKitchen(
    string $location,
    int $orderId,
    array $order  // ['room_number' => '205', 'items' => [...], 'priority' => 'high']
);

// Order status update
$stream->emitOrderStatusToKitchen(
    string $location,
    int $orderId,
    string $status
);
```

### Front Desk Events

```php
$stream = new \InnSync\Services\StreamService();

// Guest checked in
$stream->emitCheckInNotification(
    string $location,
    int $reservationId,
    array $booking  // ['room_number' => '101', 'guest_name' => 'John']
);

// Guest checked out
$stream->emitCheckOutNotification(
    string $location,
    int $reservationId,
    array $booking  // ['room_number' => '101', 'guest_name' => 'John']
);
```

### Housekeeping Events

```php
$stream = new \InnSync\Services\StreamService();

// Service request created
$stream->emitServiceRequestToHousekeeping(
    string $location,
    int $requestId,
    array $request  // ['room_number' => '301', 'service_type' => 'cleaning']
);
```

### Admin Events

```php
$stream = new \InnSync\Services\StreamService();

// System alert
$stream->emitAdminAlert(
    string $title,
    string $message,
    string $severity = 'info'  // 'info', 'warning', 'error'
);

// Staff notification
$stream->notifyStaff(
    int $staffId,
    string $role,
    string $title,
    string $message
);

// Queue statistics
$stats = $stream->getQueueStats();
// Returns: { active_channels, channels, timestamp }

// Clear channel (admin only)
$stream->clearChannel(string $channel, 'admin');
```

---

## 🔍 Code Examples by Use Case

### Use Case: Order from Room 205 Arrives

```php
// 1. Guest submits order
$streamService->emitOrderCreatedToKitchen(
    'main_kitchen',
    $orderId,
    [
        'room_number' => '205',
        'items' => [
            ['name' => 'Grilled Fish', 'quantity' => 2],
            ['name' => 'Caesar Salad', 'quantity' => 1],
        ],
        'priority' => 'normal',
        'notes' => 'No onions'
    ]
);

// 2. Kitchen marks as preparing
$streamService->emitOrderStatusToKitchen('main_kitchen', $orderId, 'preparing');
$streamService->emitOrderStatusChanged($guestId, $orderId, 'preparing');

// 3. Kitchen marks as ready
$streamService->emitOrderStatusToKitchen('main_kitchen', $orderId, 'ready');
$streamService->emitOrderStatusChanged($guestId, $orderId, 'ready');
$streamService->notifyGuest($guestId, 'Order Ready', 'Your order is ready for pickup');

// 4. Delivered
$streamService->emitOrderStatusChanged($guestId, $orderId, 'delivered');
```

### Use Case: VIP Guest Checking In

```php
// 1. Reservation checked in
$streamService->emitCheckInNotification(
    'main_floor',
    $reservationId,
    ['room_number' => '501', 'guest_name' => 'Mr. Smith']
);

// 2. Notify guest
$streamService->notifyGuest(
    $guestId,
    'Welcome to InnSync Hotel',
    'Welcome Mr. Smith. Your room 501 is ready.'
);

// 3. Alert admin for VIP follow-up
$streamService->emitAdminAlert(
    'VIP Check-In',
    'Mr. and Mrs. Smith have checked in to Room 501',
    'info'
);

// 4. Notify housekeeping for turndown service later
$streamService->notifyStaff(
    $housekeepingStaffId,
    'housekeeping',
    'VIP Turndown Service',
    'Schedule turndown service for Room 501 at 9 PM'
);
```

### Use Case: Emergency Maintenance Issue

```php
// 1. Guest submits urgent maintenance request
$streamService->emitServiceRequestToHousekeeping(
    'main_floor',
    $requestId,
    [
        'room_number' => '302',
        'service_type' => 'maintenance',
        'priority' => 'urgent'
    ]
);

// 2. Notify guest
$streamService->notifyGuest(
    $guestId,
    'Maintenance Request Received',
    'Our team will be there shortly',
    'info'
);

// 3. Alert admin
$streamService->emitAdminAlert(
    'Urgent Maintenance Request',
    'Room 302 - Urgent maintenance issue reported',
    'error'
);

// 4. Notify housekeeping/maintenance team
$streamService->notifyStaff(
    $maintenanceTeamLeadId,
    'housekeeping',
    'Urgent: Room 302 Maintenance',
    'Immediate attention required'
);
```

---

## 📊 Integration Checklist

### Before Deploying New Feature

- [ ] Identify which channels are involved (guest, kitchen, frontdesk, etc.)
- [ ] Create StreamService instance
- [ ] Call appropriate emit method after database update
- [ ] Test with stream_monitor.php?action=status
- [ ] Verify client receives event
- [ ] Test with multiple concurrent users
- [ ] Check error logs for exceptions

### Testing Locally

```javascript
// 1. Open browser console
console.log('Testing real-time...');

// 2. Monitor stream
fetch('/InnSync/api/stream_monitor.php?action=status')
  .then(r => r.json())
  .then(d => console.log('Stream status:', d));

// 3. Make API call that should emit event
// (e.g., update order status)

// 4. Check monitor again
fetch('/InnSync/api/stream_monitor.php?action=channels')
  .then(r => r.json())
  .then(d => console.log('Active channels:', d));
```

---

## 🐛 Troubleshooting

### Event Not Appearing in Queue

1. Check error logs: `tail -f /var/log/php-errors.log`
2. Verify StreamService can write to /tmp/innsync_events/
3. Test: `curl http://localhost/InnSync/api/stream_monitor.php?action=status`
4. Verify file permissions: `ls -la /tmp/innsync_events/`

### Client Not Receiving Events

1. Check browser console for network errors
2. Verify stream.php is receiving requests
3. Test: Open `/InnSync/api/stream.php?channel=guest:1` in browser
4. Should see SSE data starting with `id: ...`

### Too Many Events Accumulating

1. Run: `curl 'http://localhost/InnSync/api/stream_monitor.php?action=clear_channel&channel=guest:1' -X POST`
2. Check if clients are still connected
3. Consider switching to Redis backend

---

## 💡 Pro Tips

### Tip 1: Check If Connection Available

```php
// Before emitting, verify event queue is working
try {
    $streamService = new \InnSync\Services\StreamService();
    $stats = $streamService->getQueueStats();
    // Safe to emit events
} catch (Exception $e) {
    error_log("Stream service error: " . $e->getMessage());
    // Gracefully degrade - events won't be sent
}
```

### Tip 2: Avoid Duplicate Events

```php
// ❌ Don't emit same event multiple times
foreach ($ordersToUpdate as $order) {
    $streamService->emitOrderStatusChanged($guestId, $order['id'], 'ready');
}

// ✅ Better: Batch emit
$streamService = new \InnSync\Services\StreamService();
foreach ($ordersToUpdate as $order) {
    $streamService->emitOrderStatusChanged($guestId, $order['id'], 'ready');
}
```

### Tip 3: Include Context Data

```php
// ❌ Minimal data
$streamService->emitOrderStatusChanged($guestId, $orderId, 'ready');

// ✅ Full context (client can update UI immediately)
$streamService->emitOrderStatusChanged(
    $guestId,
    $orderId,
    'ready',
    [
        'estimated_time' => 0,
        'total_amount' => 1500,
        'items' => $items
    ]
);
```

### Tip 4: Prioritize Important Events

```php
// For urgent events, emit with severity
$streamService->emitAdminAlert(
    'Critical System Alert',
    'Database connection lost',
    'error'  // Red alert
);

// For routine events, use info
$streamService->emitAdminAlert(
    'Daily Report',
    'Backup completed successfully',
    'info'   // Blue info
);
```

---

## 📚 Related Documentation

- Full Technical Guide: `docs/PHASE_3_REALTIME_INFRASTRUCTURE.md`
- Event Architecture: `docs/REALTIME_ARCHITECTURE.md`
- Phase 3 Summary: `PHASE_3_DELIVERY_SUMMARY.md`

---

**Last Updated**: May 13, 2026  
**Version**: 1.0  
**Maintained By**: InnSync Development Team
