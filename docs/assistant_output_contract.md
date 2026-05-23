# InnSync Assistant Output Contract

This contract defines API response shapes for hotel and restaurant operations.
All actions must validate inputs before processing.

## Global Response Envelope

```json
{
  "success": true,
  "module": "hotel|restaurant|billing|security|reporting",
  "action": "create_reservation",
  "status": "confirmed|pending|cancelled|failed",
  "message": "Human-readable summary",
  "validation": {
    "isValid": true,
    "errors": [],
    "warnings": []
  },
  "data": {},
  "meta": {
    "timestamp": "2026-04-19T10:30:00Z",
    "requestId": "uuid",
    "processingMs": 42
  }
}
```

## Hotel: Reservation Details

```json
{
  "module": "hotel",
  "action": "create_reservation",
  "status": "confirmed",
  "data": {
    "reservation": {
      "reservationId": 101,
      "reservationCode": "RSV-20260419-48291",
      "guestId": 88,
      "guestName": "Guest Name",
      "checkIn": "2026-04-22",
      "checkOut": "2026-04-25",
      "adultCount": 2,
      "childCount": 1,
      "roomAssignments": [
        {
          "roomId": 10,
          "roomNumber": "305",
          "roomType": "Deluxe",
          "nightlyRate": 4500
        }
      ],
      "specialRequests": "Late check-in",
      "createdAt": "2026-04-19T10:00:00Z"
    }
  }
}
```

## Restaurant: Order Summary

```json
{
  "module": "restaurant",
  "action": "create_order",
  "status": "pending",
  "data": {
    "order": {
      "orderId": 5501,
      "ticketNo": "KOT-20260419-005501",
      "orderType": "dine_in",
      "tableNo": "T12",
      "items": [
        {
          "menuId": 12,
          "itemName": "Seafood Pasta",
          "quantity": 2,
          "unitPrice": 380,
          "lineTotal": 760
        }
      ],
      "totals": {
        "subtotal": 760,
        "tax": 91.2,
        "serviceCharge": 76,
        "discount": 0,
        "grandTotal": 927.2
      },
      "kotStatus": "queued"
    }
  }
}
```

## Billing: Combined Room + Food

```json
{
  "module": "billing",
  "action": "generate_invoice",
  "status": "confirmed",
  "data": {
    "invoice": {
      "invoiceId": 99001,
      "invoiceNo": "INV-20260419-840194",
      "guestId": 88,
      "reservationId": 101,
      "breakdown": {
        "roomCharges": 13500,
        "serviceCharges": 1200,
        "foodCharges": 2300,
        "subtotal": 17000,
        "tax": 2040,
        "otherFees": 0,
        "discount": 0,
        "grandTotal": 19040
      },
      "payments": [
        {
          "method": "card",
          "amount": 10000,
          "status": "paid"
        },
        {
          "method": "digital_wallet",
          "amount": 9040,
          "status": "paid"
        }
      ],
      "balance": 0,
      "printable": {
        "pdfReady": true,
        "receiptReady": true
      }
    }
  }
}
```

## Required Status Rules

- Reservation lifecycle: pending -> confirmed -> checked_in -> checked_out or cancelled.
- Restaurant order lifecycle: pending -> queued -> preparing -> ready -> served or cancelled.
- Payment status: pending, paid, failed, refunded, partial.
- Validation must fail on conflicting room/table schedules, missing required fields, invalid amounts, and unauthorized role actions.

## Security Rules

- Use parameterized queries for every operation.
- Reject unauthorized actions based on role-permission mapping.
- Include requestId in audit entries for traceability.
- Return generic authentication errors to avoid account enumeration.

## Pagination, Search, Filter Pattern

```json
{
  "data": {
    "rows": []
  },
  "page": {
    "number": 1,
    "size": 20,
    "totalRows": 124,
    "totalPages": 7,
    "sort": [
      {
        "field": "created_at",
        "direction": "desc"
      }
    ],
    "filters": {
      "status": "confirmed",
      "q": "guest name"
    }
  }
}
```

## Reporting Output Pattern

```json
{
  "module": "reporting",
  "action": "daily_summary",
  "status": "confirmed",
  "data": {
    "occupancyRatePercent": 78.5,
    "hotelRevenue": 82000,
    "restaurantRevenue": 36500,
    "topMenuItems": [
      { "menuId": 12, "name": "Seafood Pasta", "qty": 84 }
    ],
    "lowStockAlerts": [
      { "inventoryId": 8, "item": "Shrimp", "stock": 3, "reorderLevel": 10 }
    ]
  }
}
```
