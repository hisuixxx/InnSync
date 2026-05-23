# InnSync Complete Database Schema Documentation

**Generated**: May 1, 2026  
**Database**: `innsync_db` (MySQL/MariaDB, UTF8MB4)  
**Purpose**: Comprehensive hotel and restaurant management system

---

## TABLE OF CONTENTS
1. [Overview](#overview)
2. [Authentication & Users](#authentication--users)
3. [Guest & Staff Management](#guest--staff-management)
4. [Hotel Management System (HMS)](#hotel-management-system-hms)
5. [Restaurant Management System (RMS)](#restaurant-management-system-rms)
6. [Billing & Invoicing](#billing--invoicing)
7. [Inventory Management](#inventory-management)
8. [Services & Requests](#services--requests)
9. [Feedback & Reviews](#feedback--reviews)
10. [System & Settings](#system--settings)
11. [Database Views](#database-views)
12. [Relationships & Flow](#relationships--flow)

---

## OVERVIEW

InnSync is a centralized management platform for hospitality businesses combining:

| Module | Purpose | Key Tables |
|--------|---------|------------|
| **HMS** | Hotel room management | rooms, reservations, checkins, checkouts |
| **RMS** | Restaurant POS & orders | menu_items, orders, kitchen_tickets |
| **Billing** | Invoicing & payments | invoices, invoice_items, payments |
| **Auth** | User access control | users, roles, user_roles |
| **Inventory** | Stock management | inventory, inventory_transactions |
| **Reporting** | Analytics & audits | audit_logs, notifications, views |

---

## AUTHENTICATION & USERS

### 1. `roles` — User role definitions
Defines 4 core roles: Admin, Front Desk, Kitchen Staff, Guest

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `role_id` | INT UNSIGNED | PK, AUTO_INCREMENT | Unique role identifier |
| `name` | VARCHAR(32) | UNIQUE | Role name (e.g., 'Admin') |
| `description` | VARCHAR(255) | | Role description |
| `role_key` | VARCHAR(64) | VIRTUAL GENERATED | Lowercase underscore version ('admin', 'front_desk', 'kitchen_staff', 'guest') |

**Seed Data**:
- 'Admin' - Full system administrator
- 'Front Desk' - Manage reservations and payments
- 'Kitchen Staff' - Process restaurant orders
- 'Guest' - Browse, book, and order

---

### 2. `users` — User accounts
Master user table for all system users

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `user_id` | INT UNSIGNED | PK, AUTO_INCREMENT | Unique user identifier |
| `role_id` | INT UNSIGNED | FK → roles.role_id | Primary role assignment |
| `email` | VARCHAR(255) | UNIQUE | Login email |
| `password_hash` | VARCHAR(255) | | Bcrypt hashed password |
| `password` | VARCHAR(255) | NULLABLE | Legacy plain-text (being phased out) |
| `name` | VARCHAR(200) | | Display name |
| `account_status` | VARCHAR(32) | | 'active', 'inactive' |
| `is_active` | TINYINT | | 1=active, 0=inactive |
| `password_updated_at` | DATETIME | NULLABLE | Last password change |
| `deleted_at` | DATETIME | NULLABLE | Soft-delete timestamp |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Account creation time |
| `updated_at` | TIMESTAMP | DEFAULT NULL ON UPDATE | Last update time |

**Foreign Keys**:
- `role_id` → `roles.role_id` (ON DELETE RESTRICT, ON UPDATE CASCADE)

**Indexes**:
- UNIQUE on `email`
- INDEX on `role_id`

---

### 3. `user_roles` — Many-to-many role mapping
Allows users to have multiple roles

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `user_role_id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Mapping ID |
| `user_id` | INT UNSIGNED | FK → users.user_id | User ID |
| `role_id` | INT UNSIGNED | FK → roles.role_id | Role ID |

**Unique Constraint**: UNIQUE(user_id, role_id)

---

### 4. `login_attempts` — Login audit trail
Tracks login attempts for security and rate limiting

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `attempt_id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Record ID |
| `email` | VARCHAR(255) | | Email attempted |
| `ip_address` | VARCHAR(45) | | IPv4 or IPv6 |
| `attempted_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Attempt time |
| `is_success` | TINYINT | | 1=success, 0=failed |

**Purpose**: Track failed login attempts for account lockout implementation

---

## GUEST & STAFF MANAGEMENT

### 5. `guests` — Guest profiles
Stores guest information (can be linked or anonymous)

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `guest_id` | INT UNSIGNED | PK, AUTO_INCREMENT | Unique guest ID |
| `user_id` | INT UNSIGNED | FK → users.user_id, NULLABLE | Linked user account (NULL=anonymous) |
| `first_name` | VARCHAR(100) | | Guest first name |
| `last_name` | VARCHAR(100) | | Guest last name |
| `phone` | VARCHAR(32) | | Primary phone |
| `contact_number` | VARCHAR(32) | | Alternative contact |
| `email` | VARCHAR(255) | | Email address |
| `address` | VARCHAR(512) | | Street address |
| `id_proof` | VARCHAR(255) | NULLABLE | ID document reference (passport, license, etc.) |
| `gender` | ENUM('male','female','other') | NULLABLE | Gender |
| `age` | INT UNSIGNED | NULLABLE | Age |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Profile creation |

**Foreign Keys**:
- `user_id` → `users.user_id` (ON DELETE SET NULL, ON UPDATE CASCADE)

**Key Feature**: Guests can book as anonymous (user_id=NULL) or registered users

---

### 6. `staff_info` — Staff member details
Additional information for staff (non-guest) users

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `staff_id` | INT UNSIGNED | PK, AUTO_INCREMENT | Staff record ID |
| `user_id` | INT UNSIGNED | FK → users.user_id, UNIQUE | Linked user |
| `full_name` | VARCHAR(200) | | Full name |
| `position` | VARCHAR(100) | | Job position (optional) |
| `notes` | TEXT | | Additional notes |

**Foreign Keys**:
- `user_id` → `users.user_id` (ON DELETE CASCADE, ON UPDATE CASCADE)

---

## HOTEL MANAGEMENT SYSTEM (HMS)

### 7. `room_categories` — Room types/classifications
Defines room categories used by the hotel

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `category_id` | INT UNSIGNED | PK, AUTO_INCREMENT | Category ID |
| `name` | VARCHAR(100) | UNIQUE | Category name |
| `description` | TEXT | | Category description |
| `max_occupancy` | INT UNSIGNED | NULLABLE | Maximum guests |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Creation date |

**Standard Categories**:
- Single Room (1 pax)
- De Luxe Room (2-4 pax)
- Executive Suite (2 pax)
- Family Room (4-5 pax)
- Dormitory (6 pax shared)

---

### 8. `rooms` — Individual hotel rooms
Master table for all guest rooms

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `room_id` | INT UNSIGNED | PK, AUTO_INCREMENT | Room ID |
| `category_id` | INT UNSIGNED | FK → room_categories.category_id | Room type |
| `room_number` | VARCHAR(32) | UNIQUE | Display number ("101", "301", etc.) |
| `room_type` | VARCHAR(100) | | Type label ('Single Room', 'De Luxe') |
| `floor` | VARCHAR(32) | | Floor number |
| `is_available` | TINYINT | DEFAULT 1 | 1=available, 0=booked |
| `status` | VARCHAR(50) | | Current status (available, occupied, maintenance) |
| `rate` | DECIMAL(10,2) | DEFAULT 0.00 | Nightly rate (regular) |
| `price` | DECIMAL(10,2) | | Alternative rate column |
| `pax` | INT UNSIGNED | DEFAULT 1 | Standard occupancy |
| `capacity` | INT UNSIGNED | | Maximum guests |
| `rate_label` | VARCHAR(80) | | 'Regular Overnight', 'Transient Hall' |
| `stay_time_label` | VARCHAR(120) | | "Check-in 12:00 PM / Check-out 12:00 PM" |
| `is_air_conditioned` | TINYINT | DEFAULT 1 | 1=AC, 0=fan only |
| `includes_breakfast` | TINYINT | DEFAULT 0 | 1=breakfast included |
| `inclusions` | TEXT | | Amenities list |
| `room_description` | TEXT | | Detailed description |
| `image_url` | VARCHAR(255) | | Room image URL |
| `additional_hour_rate` | DECIMAL(10,2) | | Short-time/extension rate |
| `features` | JSON | | Amenities array (pillow quality, TV, mini-bar, etc.) |
| `deleted_at` | DATETIME | NULLABLE | Soft-delete timestamp |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Creation date |

**Foreign Keys**:
- `category_id` → `room_categories.category_id` (ON DELETE RESTRICT, ON UPDATE CASCADE)

**Indexes**:
- UNIQUE on `room_number`
- INDEX on `category_id`

---

### 9. `reservations` — Room bookings/reservations
Guest reservations for rooms

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `reservation_id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Booking ID |
| `guest_id` | INT UNSIGNED | FK → guests.guest_id | Guest making reservation |
| `created_by` | INT UNSIGNED | FK → users.user_id, NULLABLE | Staff member who created |
| `status` | ENUM | | pending, accepted, paid, checked_in, cancelled, rejected |
| `checkin_date` / `check_in` | DATE | | Check-in date |
| `checkout_date` / `check_out` | DATE | | Check-out date |
| `reservation_code` | VARCHAR(50) | | Booking reference (e.g., "RES-2026-001") |
| `total_amount` | DECIMAL(12,2) | DEFAULT 0.00 | Total booking cost |
| `adult_count` | INT UNSIGNED | | Number of adults |
| `child_count` | INT UNSIGNED | | Number of children |
| `source_channel` | VARCHAR(50) | | 'guest_portal', 'phone', 'admin', 'online' |
| `special_requests` | TEXT | | Guest notes (late checkout, extra bed, etc.) |
| `cancelled_at` | DATETIME | NULLABLE | Cancellation timestamp |
| `deleted_at` | DATETIME | NULLABLE | Soft-delete timestamp |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Booking creation |

**Foreign Keys**:
- `guest_id` → `guests.guest_id` (ON DELETE CASCADE, ON UPDATE CASCADE)
- `created_by` → `users.user_id` (ON DELETE SET NULL, ON UPDATE CASCADE)

**Indexes**:
- INDEX on `guest_id`
- INDEX on `status`

---

### 10. `reservation_rooms` — Many-to-many: Reservations ↔ Rooms
Rooms assigned to a reservation

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `reservation_room_id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Record ID |
| `reservation_id` | BIGINT UNSIGNED | FK → reservations.reservation_id | Reservation |
| `room_id` | INT UNSIGNED | FK → rooms.room_id, NULLABLE | Assigned room |
| `category_id` | INT UNSIGNED | FK → room_categories.category_id, NULLABLE | Room category (for unassigned) |
| `price` | DECIMAL(10,2) | DEFAULT 0.00 | Rate for this room/booking |
| `num_guests` | INT UNSIGNED | DEFAULT 1 | Guests in this room |

**Foreign Keys**:
- `reservation_id` → `reservations.reservation_id` (ON DELETE CASCADE, ON UPDATE CASCADE)
- `room_id` → `rooms.room_id` (ON DELETE SET NULL, ON UPDATE CASCADE)
- `category_id` → `room_categories.category_id` (ON DELETE SET NULL, ON UPDATE CASCADE)

---

### 11. `checkins` — Check-in records
Records when guests actually check in

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `checkin_id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Check-in record ID |
| `reservation_id` | BIGINT UNSIGNED | FK → reservations.reservation_id | Associated reservation |
| `room_id` | INT UNSIGNED | FK → rooms.room_id | Room assigned |
| `checked_in_by` | INT UNSIGNED | FK → users.user_id, NULLABLE | Staff member who checked in |
| `checkin_time` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Actual check-in time |

**Purpose**: Tracks actual arrival vs. reservation date

---

### 12. `checkouts` — Check-out records
Records when guests check out

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `checkout_id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Check-out record ID |
| `checkin_id` | BIGINT UNSIGNED | FK → checkins.checkin_id | Associated check-in |
| `checked_out_by` | INT UNSIGNED | FK → users.user_id, NULLABLE | Staff member processing |
| `checkout_time` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Actual check-out time |
| `final_amount` | DECIMAL(12,2) | DEFAULT 0.00 | Final charged amount |

---

### 13. `room_status_logs` — Room status audit trail
Tracks all changes to room status

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `log_id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Log entry ID |
| `room_id` | INT UNSIGNED | FK → rooms.room_id | Room affected |
| `status` | VARCHAR(50) | | New status (available, occupied, maintenance) |
| `note` | VARCHAR(512) | | Reason for change |
| `changed_by` | INT UNSIGNED | FK → users.user_id, NULLABLE | Staff who made change |
| `updated_at` | DATETIME | | Change timestamp |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Log creation |

**Foreign Keys**:
- `room_id` → `rooms.room_id` (ON DELETE CASCADE, ON UPDATE CASCADE)
- `changed_by` → `users.user_id` (ON DELETE SET NULL, ON UPDATE CASCADE)

---

## RESTAURANT MANAGEMENT SYSTEM (RMS)

### 14. `menu_categories` — Hierarchical menu structure
Defines menu categories with parent-child relationships

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `category_id` | INT UNSIGNED | PK, AUTO_INCREMENT | Category ID |
| `parent_id` | INT UNSIGNED | FK → menu_categories.category_id, NULLABLE | Parent category |
| `name` | VARCHAR(150) | | Category name |
| `description` | TEXT | | Category description |
| `is_active` | TINYINT | DEFAULT 1 | 1=active, 0=archived |

**Example Hierarchy**:
```
Foods (parent_id=NULL)
├── Value Meals (serve with juice)
├── Pizza
├── Burgers
├── Fries & Snacks
└── Pasta / Snack - Pasta

Drinks (parent_id=NULL)
├── Soft Drinks & Juices
├── Beer / Alcohol
├── Coffee - Hot (10 oz)
├── Coffee - Iced (16 oz)
├── Frappe (16 oz)
├── Milk Series (16 oz)
└── Matcha Series (16 oz Cold / 10 oz Hot)
```

---

### 15. `menu_items` — Individual menu items
Food and beverage items

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `menu_id` | INT UNSIGNED | PK, AUTO_INCREMENT | Item ID |
| `category_id` | INT UNSIGNED | FK → menu_categories.category_id, NULLABLE | Category |
| `name` | VARCHAR(255) | | Item name |
| `description` | TEXT | | Item description |
| `price` | DECIMAL(10,2) | DEFAULT 0.00 | Selling price |
| `is_available` | TINYINT | DEFAULT 1 | 1=available |
| `availability` | VARCHAR(50) | | 'available', 'out_of_stock', 'archived' |
| `image_url` | VARCHAR(255) | | Item image URL |
| `prep_time_mins` | INT UNSIGNED | NULLABLE | Estimated prep time |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Creation date |

**Foreign Keys**:
- `category_id` → `menu_categories.category_id` (ON DELETE SET NULL, ON UPDATE CASCADE)

**Indexes**:
- INDEX on `category_id`

---

### 16. `dining_tables` — Restaurant dining tables
Physical dining tables for reservations

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `table_id` | INT UNSIGNED | PK, AUTO_INCREMENT | Table ID |
| `name` | VARCHAR(100) | UNIQUE | Table display name |
| `table_no` | VARCHAR(50) | | Table number |
| `capacity` | INT UNSIGNED | DEFAULT 2 | Max seating |
| `is_available` | TINYINT | DEFAULT 1 | 1=available |
| `status` | VARCHAR(50) | | Current status |
| `deleted_at` | DATETIME | NULLABLE | Soft-delete |

---

### 17. `table_reservations` — Dining table reservations
Restaurant table reservations

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `table_res_id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Reservation ID |
| `table_id` | INT UNSIGNED | FK → dining_tables.table_id | Table |
| `guest_id` | INT UNSIGNED | FK → guests.guest_id, NULLABLE | Guest (optional) |
| `reservation_time` / `reservation_datetime` | DATETIME | | Reservation time |
| `party_size` / `num_guests` | INT UNSIGNED | DEFAULT 1 | Party size |
| `status` | ENUM | | pending, confirmed, cancelled |
| `notes` | TEXT | | Special requests |

---

### 18. `orders` — Food/drink orders
POS orders and room service orders

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `order_id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Order ID |
| `reservation_id` | BIGINT UNSIGNED | FK → reservations.reservation_id, NULLABLE | Associated room booking |
| `table_id` | INT UNSIGNED | FK → dining_tables.table_id, NULLABLE | Dine-in table |
| `guest_id` | INT UNSIGNED | FK → guests.guest_id, NULLABLE | Guest (for room service) |
| `order_date` | DATETIME | | Order timestamp |
| `order_type` | VARCHAR(50) | | 'dine_in', 'room_service', 'takeout' |
| `table_no` | VARCHAR(50) | | Table identifier |
| `ticket_no` | VARCHAR(50) | | Kitchen ticket number |
| `status` | ENUM | | pending, preparing, served, completed, paid |
| `subtotal` | DECIMAL(12,2) | | Before tax/charges |
| `tax_amount` | DECIMAL(12,2) | | Tax applied |
| `service_charge` | DECIMAL(12,2) | | Service charge |
| `discount_amount` | DECIMAL(12,2) | | Discount applied |
| `total_amount` | DECIMAL(12,2) | DEFAULT 0.00 | Final amount |
| `kot_status` | VARCHAR(50) | | Kitchen status: queued, preparing, served |
| `deleted_at` | DATETIME | NULLABLE | Soft-delete |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Creation time |

**Foreign Keys**:
- `reservation_id` → `reservations.reservation_id` (ON DELETE SET NULL, ON UPDATE CASCADE)
- `table_id` → `dining_tables.table_id` (ON DELETE SET NULL, ON UPDATE CASCADE)

**Indexes**:
- INDEX on `status`

---

### 19. `order_items` — Ordered menu items
Individual items within an order

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `id` / `order_item_id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Line item ID |
| `order_id` | BIGINT UNSIGNED | FK → orders.order_id | Associated order |
| `menu_id` | INT UNSIGNED | FK → menu_items.menu_id | Menu item ordered |
| `quantity` | INT UNSIGNED | DEFAULT 1 | Quantity |
| `unit_price` | DECIMAL(10,2) | DEFAULT 0.00 | Price at order time |
| `line_total` | DECIMAL(12,2) | | quantity × unit_price |
| `status` | ENUM | | pending, preparing, served, completed |

**Foreign Keys**:
- `order_id` → `orders.order_id` (ON DELETE CASCADE, ON UPDATE CASCADE)
- `menu_id` → `menu_items.menu_id` (ON DELETE RESTRICT, ON UPDATE CASCADE)

**Indexes**:
- INDEX on `order_id`

---

### 20. `kitchen_tickets` — Kitchen workflow tickets
Decouples POS order entry from kitchen preparation

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `ticket_id` | BIGINT UNSIGNED | PK | Ticket ID |
| `ticket_no` | VARCHAR(50) | | Display number for kitchen |
| `order_id` | BIGINT UNSIGNED | FK → orders.order_id | Associated order |
| `status` | ENUM('queued','preparing','served') | | Current status |
| `priority` | INT UNSIGNED | | Priority level (1=highest) |
| `sent_at` | DATETIME | | Sent to kitchen |
| `ready_at` | DATETIME | | Marked as ready |
| `served_at` | DATETIME | | Marked as served |

**Purpose**: Kitchen staff sees tickets (not full orders), manages workflow independently

---

## BILLING & INVOICING

### 21. `invoices` — Billing invoices
Master invoices for rooms, services, and orders

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `invoice_id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Invoice ID |
| `invoice_no` | VARCHAR(50) | | Sequential invoice number |
| `invoice_date` | DATE | | Invoice issue date |
| `reservation_id` | BIGINT UNSIGNED | FK → reservations.reservation_id, NULLABLE | Associated room booking |
| `guest_id` | INT UNSIGNED | FK → guests.guest_id, NULLABLE | Guest being billed |
| `issued_by` / `created_by` | INT UNSIGNED | FK → users.user_id, NULLABLE | Staff member |
| `subtotal` | DECIMAL(12,2) | | Before tax |
| `tax_amount` | DECIMAL(12,2) | | Tax |
| `service_charge` | DECIMAL(12,2) | | Service fee |
| `discount_amount` | DECIMAL(12,2) | | Discount |
| `grand_total` | DECIMAL(12,2) | DEFAULT 0.00 | Final amount |
| `is_paid` / `status` | TINYINT / VARCHAR(50) | | unpaid, partial, paid |
| `issued_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Creation time |

**Foreign Keys**:
- `reservation_id` → `reservations.reservation_id` (ON DELETE SET NULL, ON UPDATE CASCADE)
- `guest_id` → `guests.guest_id` (ON DELETE SET NULL, ON UPDATE CASCADE)
- `issued_by` → `users.user_id` (ON DELETE SET NULL, ON UPDATE CASCADE)

**Indexes**:
- INDEX on `reservation_id`

---

### 22. `invoice_items` — Invoice line items
Itemized charges on an invoice

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `invoice_item_id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Line item ID |
| `invoice_id` | BIGINT UNSIGNED | FK → invoices.invoice_id | Invoice |
| `line_type` | VARCHAR(50) | | 'room', 'food', 'service', 'tax', 'discount' |
| `description` | TEXT | | Item description |
| `quantity` | INT UNSIGNED | | Quantity |
| `unit_price` | DECIMAL(10,2) | | Unit price |
| `line_total` | DECIMAL(12,2) | | Line amount |

**Foreign Keys**:
- `invoice_id` → `invoices.invoice_id` (ON DELETE CASCADE, ON UPDATE CASCADE)

---

### 23. `payments` / `payment_transactions` — Payment records
Received payments for invoices

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `payment_id` / `transaction_id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Payment ID |
| `invoice_id` | BIGINT UNSIGNED | FK → invoices.invoice_id | Invoice paid |
| `reservation_id` | BIGINT UNSIGNED | FK → reservations.reservation_id, NULLABLE | Associated booking |
| `paid_by` / `created_by` | INT UNSIGNED | FK → users.user_id, NULLABLE | Receiving staff |
| `method` / `payment_method` | ENUM / VARCHAR(50) | | cash, card, online, digital_wallet |
| `amount` | DECIMAL(12,2) | | Payment amount |
| `external_reference` | VARCHAR(255) | | Payment gateway reference |
| `provider_reference` | VARCHAR(255) | | Payment processor ID |
| `status` | VARCHAR(50) | | pending, paid, failed |
| `paid_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Payment time |

**Foreign Keys**:
- `invoice_id` → `invoices.invoice_id` (ON DELETE CASCADE, ON UPDATE CASCADE)
- `paid_by` → `users.user_id` (ON DELETE SET NULL, ON UPDATE CASCADE)

**Indexes**:
- INDEX on `invoice_id`

---

## INVENTORY MANAGEMENT

### 24. `suppliers` — Vendor/supplier information
Supplier master list

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `supplier_id` | INT UNSIGNED | PK, AUTO_INCREMENT | Supplier ID |
| `name` | VARCHAR(255) | UNIQUE | Supplier name |
| `contact` | VARCHAR(255) | | Contact info |

---

### 25. `inventory` — Stock inventory
Master inventory items

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `inventory_id` | INT UNSIGNED | PK, AUTO_INCREMENT | Item ID |
| `name` | VARCHAR(255) | UNIQUE | Item name |
| `sku` | VARCHAR(100) | | Stock keeping unit |
| `quantity` | DECIMAL(12,2) | DEFAULT 0 | Current stock |
| `unit` | VARCHAR(32) | | pieces, kg, liters, etc. |
| `reorder_level` | DECIMAL(12,2) | DEFAULT 0 | Alert threshold |

---

### 26. `inventory_transactions` — Stock movements
Inventory activity log

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `tx_id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Transaction ID |
| `inventory_id` | INT UNSIGNED | FK → inventory.inventory_id | Item |
| `change` | DECIMAL(12,2) | | +/- quantity |
| `reason` | VARCHAR(255) | | order_placed, stock_received, waste, etc. |
| `ref_order_id` | BIGINT UNSIGNED | NULLABLE | Related order (if any) |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Transaction time |

**Foreign Keys**:
- `inventory_id` → `inventory.inventory_id` (ON DELETE CASCADE, ON UPDATE CASCADE)

**Indexes**:
- INDEX on `inventory_id`

---

## SERVICES & REQUESTS

### 27. `services` — Additional services
Hotel services catalog

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `service_id` | INT UNSIGNED | PK, AUTO_INCREMENT | Service ID |
| `name` | VARCHAR(255) | UNIQUE | Service name (e.g., 'Extra bed', 'Room cleaning') |
| `description` | TEXT | | Service description |
| `price` | DECIMAL(10,2) | DEFAULT 0.00 | Service price |

---

### 28. `service_requests` — Guest service requests
Guest requests for services

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `service_req_id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Request ID |
| `reservation_id` | BIGINT UNSIGNED | FK → reservations.reservation_id | Associated booking |
| `service_id` | INT UNSIGNED | FK → services.service_id | Service requested |
| `requested_by` | INT UNSIGNED | FK → users.user_id, NULLABLE | Guest or staff |
| `status` | ENUM | | pending, completed, cancelled |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Request time |

**Foreign Keys**:
- `reservation_id` → `reservations.reservation_id` (ON DELETE CASCADE, ON UPDATE CASCADE)
- `service_id` → `services.service_id` (ON DELETE RESTRICT, ON UPDATE CASCADE)

---

## FEEDBACK & REVIEWS

### 29. `feedback` — Guest feedback and ratings
Guest reviews and ratings

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `feedback_id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Feedback ID |
| `guest_id` | INT UNSIGNED | FK → guests.guest_id, NULLABLE | Guest (nullable for anonymous) |
| `reservation_id` | BIGINT UNSIGNED | FK → reservations.reservation_id, NULLABLE | Associated booking |
| `rating` | TINYINT UNSIGNED | | 1-5 stars |
| `title` | VARCHAR(255) | | Feedback title |
| `comment` | TEXT | | Detailed feedback |
| `status` | ENUM | | pending, approved, rejected |
| `reviewed_by` | INT UNSIGNED | FK → users.user_id, NULLABLE | Admin reviewer |
| `reviewed_at` | DATETIME | NULLABLE | Review time |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Feedback submission |

**Foreign Keys**:
- `guest_id` → `guests.guest_id` (ON DELETE SET NULL, ON UPDATE CASCADE)

---

## SYSTEM & SETTINGS

### 30. `notifications` — In-app notifications
User notifications

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `notification_id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Notification ID |
| `user_id` | INT UNSIGNED | FK → users.user_id, NULLABLE | Target user |
| `type` | VARCHAR(100) | | Notification type (order_ready, booking_confirmed) |
| `message` | TEXT | | Notification text |
| `payload` | JSON | | Additional data |
| `is_read` | TINYINT | DEFAULT 0 | 0=unread |
| `status` | VARCHAR(50) | | pending, processed |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Creation time |

**Foreign Keys**:
- `user_id` → `users.user_id` (ON DELETE SET NULL, ON UPDATE CASCADE)

**Indexes**:
- INDEX on `user_id`

---

### 31. `audit_logs` — System audit trail
Complete activity log for compliance

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `audit_id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Log ID |
| `entity` / `entity_type` | VARCHAR(100) | | 'user', 'reservation', 'order', 'invoice' |
| `entity_id` | VARCHAR(64) | | Entity being modified |
| `action` | VARCHAR(50) | | CREATE, UPDATE, DELETE, LOGIN, PAYMENT |
| `module` | VARCHAR(100) | | 'hotel', 'restaurant', 'billing', 'security' |
| `performed_by` | INT UNSIGNED | FK → users.user_id, NULLABLE | Staff member |
| `details` / `details_json` | JSON | | Operation details |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Log time |

**Foreign Keys**:
- `performed_by` → `users.user_id` (ON DELETE SET NULL, ON UPDATE CASCADE)

**Indexes**:
- INDEX on `performed_by`

---

### 32. `homepage_settings` — Public homepage configuration
CMS settings for public-facing pages

| Column | Type | Constraints | Purpose |
|--------|------|-----------|---------|
| `homepage_id` | INT UNSIGNED | PK | Settings ID (usually 1) |
| `banner_title` | VARCHAR(255) | | Header title |
| `banner_subtitle` | VARCHAR(255) | | Subtitle |
| `banner_image_url` | VARCHAR(255) | | Hero image |
| `announcement_text` | TEXT | | Homepage announcement |
| `featured_rooms_json` | JSON | | Array of featured room IDs |
| `featured_menu_json` | JSON | | Array of featured menu IDs |
| `is_active` | TINYINT | | 1=active |
| `updated_by` | INT UNSIGNED | FK → users.user_id, NULLABLE | Last updated by |
| `updated_at` | TIMESTAMP | | Last update time |

---

## DATABASE VIEWS

### Analytics Views (for reporting)

#### `vw_occupancy_daily` — Daily occupancy metrics
```sql
SELECT usage_date, occupied_rooms, total_rooms, occupancy_rate_percent
```
- **Purpose**: Track hotel occupancy rate by day

#### `vw_revenue_daily` — Daily revenue breakdown
```sql
SELECT revenue_date, total_revenue, restaurant_revenue, hotel_revenue
```
- **Purpose**: Segment revenue by hotel vs. restaurant

#### `vw_popular_menu_items` — Best-selling items
```sql
SELECT menu_id, menu_name, total_qty_sold, total_sales
```
- **Purpose**: Identify popular menu items and fast movers

#### `vw_inventory_usage` — Inventory movement
```sql
SELECT movement_date, inventory_id, item_name, used_qty, replenished_qty
```
- **Purpose**: Track inventory consumption patterns

#### `vw_low_stock_alerts` — Low stock warnings
```sql
SELECT inventory_id, item_name, stock_quantity, reorder_level, unit, stock_status
```
- **Purpose**: Items below reorder threshold

#### `vw_feedback_summary` — Feedback statistics
```sql
SELECT feedback_count, average_rating, pending_count, approved_count
```
- **Purpose**: Guest satisfaction metrics

---

## STORED PROCEDURES

### `sp_record_login_attempt`
Records login attempts for security tracking

### `sp_create_reservation`
Creates a reservation with associated rooms and pricing
- Parameters: guest_id, check_in, check_out, adult_count, child_count, source_channel, special_requests, room_id

### `sp_place_pos_order`
Creates an order with automatic kitchen ticket generation
- Parameters: guest_id, reservation_id, order_type, table_no

---

## RELATIONSHIPS & DATA FLOW

### Guest Journey (Room Booking)
```
User (login) 
  ↓
Guest (profile)
  ↓
Reservation (book room)
  ↓
Reservation Rooms (assign specific room)
  ↓
Checkin (physically arrives)
  ↓
Services (extra bed, housekeeping)
  ↓
Checkout (departs)
  ↓
Invoice (generate bill)
  ↓
Payment (settle account)
  ↓
Feedback (rate experience)
```

### Restaurant Order Flow
```
Menu Categories
  ↓
Menu Items
  ↓
Order (guest/cashier enters)
  ↓
Order Items (line items)
  ↓
Kitchen Tickets (sent to kitchen)
  ↓
Kitchen Staff (prepares)
  ↓
Order Status → Invoice Items
  ↓
Invoice → Payments
```

### Permission Model
```
Role (Admin, Front Desk, Kitchen, Guest)
  ↓
User (belongs to role(s))
  ↓
User Roles (many-to-many)
  ↓
Permission checks in API (RBAC)
```

---

## KEY INDEXES

For optimal query performance:

| Table | Column(s) | Type |
|-------|-----------|------|
| users | email | UNIQUE |
| users | role_id | INDEX |
| guests | user_id | INDEX |
| rooms | room_number | UNIQUE |
| rooms | category_id | INDEX |
| reservations | guest_id | INDEX |
| reservations | status | INDEX |
| orders | status | INDEX |
| menu_items | category_id | INDEX |
| invoices | reservation_id | INDEX |
| payments | invoice_id | INDEX |
| audit_logs | performed_by | INDEX |
| notifications | user_id | INDEX |

---

## DATA INTEGRITY CONSTRAINTS

- **Cascade Deletes**: Reservations → Rooms; Orders → Items
- **Restrict Deletes**: Room Categories, Menu Categories (no orphans)
- **Set NULL**: When linking user is deleted (for audit trail)
- **Soft Deletes**: `deleted_at` flag for data retention
- **Unique Constraints**: Email, room number, supplier name, inventory name, service name
- **Foreign Keys**: Enforce referential integrity on all relationships

---

## DATABASE CONFIGURATION

```sql
CREATE DATABASE `innsync_db` 
  CHARACTER SET utf8mb4 
  COLLATE utf8mb4_unicode_ci;
```

- **Character Set**: UTF8MB4 (full emoji/unicode support)
- **Collation**: utf8mb4_unicode_ci (case-insensitive)
- **Engine**: InnoDB (transactions, foreign keys)

---

## DOCUMENTATION SOURCE

This schema has been extracted from:
- SQL migration files (20260501-20260504)
- PHP API references (auth.php, hms.php, rms.php, billing.php, reports.php)
- Actual database queries and column references
- Application logic and business rules

**Last Updated**: May 1, 2026
