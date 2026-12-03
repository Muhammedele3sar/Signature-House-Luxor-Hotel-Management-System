# DATABASE DESIGN SPECIFICATION — SIGNATURE HOUSE LUXOR PMS

## 1. Tables & Schema Definitions

### `floors`
- `id` (UUID, PK)
- `floor_number` (INT, UK) — `1` (Ground), `2`, `3`
- `name_en` (VARCHAR: "1st Floor (Ground)", "2nd Floor", "3rd Floor")
- `name_ar` (VARCHAR)
- `created_at`, `updated_at`

### `room_types`
- `id` (UUID, PK)
- `name_en` (VARCHAR: "Single Bed (120 cm)", "Large Bed (160 cm)", "Twin Beds (120 cm + 120 cm)", "Apartment (2 Beds / 2BR)")
- `name_ar` (VARCHAR)
- `bed_configuration` (VARCHAR)
- `standard_capacity` (INT)
- `base_price_egp` (DECIMAL(10,2))
- `created_at`, `updated_at`

### `rooms`
- `id` (UUID, PK)
- `room_number` (VARCHAR(10), UK) — `101`..`109`, `201`..`208`, `301`..`308` (Exactly 25 units)
- `floor_id` (UUID, FK -> floors.id)
- `room_type_id` (UUID, FK -> room_types.id)
- `housekeeping_status` (VARCHAR: `clean`, `dirty`, `inspecting`)
- `is_out_of_service` (BOOLEAN DEFAULT FALSE)
- `created_at`, `updated_at`

### `guests`
- `id` (UUID, PK)
- `full_name` (VARCHAR)
- `phone` (VARCHAR)
- `email` (VARCHAR, NULLABLE)
- `nationality` (VARCHAR, NULLABLE)
- `id_type` (VARCHAR: `passport`, `national_id`)
- `id_number` (VARCHAR, NULLABLE)
- `notes` (TEXT, NULLABLE)
- `created_at`, `updated_at`

### `reservations`
- `id` (UUID, PK)
- `reference_no` (VARCHAR(30), UK) — e.g., `SHL-20261125-0101`
- `guest_id` (UUID, FK -> guests.id)
- `room_id` (UUID, FK -> rooms.id)
- `check_in_date` (DATE)
- `check_out_date` (DATE)
- `guests_count` (INT)
- `booking_source` (VARCHAR: `reception`, `official_website`, `booking_com`)
- `status` (VARCHAR: `tentative`, `confirmed`, `checked_in`, `checked_out`, `cancelled`)
- `nightly_rate` (DECIMAL(10,2))
- `total_amount` (DECIMAL(10,2))
- `discount_amount` (DECIMAL(10,2) DEFAULT 0.00)
- `amount_paid` (DECIMAL(10,2) DEFAULT 0.00)
- `balance_due` (DECIMAL(10,2) DEFAULT 0.00)
- `payment_status` (VARCHAR: `pending`, `partial`, `paid`, `refunded`)
- `remarks` (TEXT, NULLABLE)
- `created_by` (UUID, FK -> users.id)
- `created_at`, `updated_at`

### `payments`
- `id` (UUID, PK)
- `reservation_id` (UUID, FK -> reservations.id)
- `amount` (DECIMAL(10,2))
- `currency` (VARCHAR(3) DEFAULT 'EGP')
- `payment_method` (VARCHAR: `cash`, `credit_card`, `bank_transfer`, `online`)
- `status` (VARCHAR: `completed`, `refunded`)
- `transaction_reference` (VARCHAR, NULLABLE)
- `receipt_number` (VARCHAR, UK)
- `recorded_by` (UUID, FK -> users.id)
- `created_at`, `updated_at`

### `expenses`
- `id` (UUID, PK)
- `title` (VARCHAR)
- `category` (VARCHAR: `utilities`, `maintenance`, `supplies`, `laundry`, `staff`, `other`)
- `amount` (DECIMAL(10,2))
- `currency` (VARCHAR(3) DEFAULT 'EGP')
- `expense_date` (DATE)
- `receipt_reference` (VARCHAR, NULLABLE)
- `recorded_by` (UUID, FK -> users.id)
- `created_at`, `updated_at`

### `audit_logs`
- `id` (UUID, PK)
- `user_id` (UUID, FK -> users.id)
- `action` (VARCHAR: `reservation_created`, `check_in`, `check_out`, `payment_recorded`, etc.)
- `entity_type` (VARCHAR)
- `entity_id` (UUID)
- `payload` (JSONB)
- `created_at`

---

## 2. Double-Booking Constraint
Prevent overlapping stays using:
```sql
-- Check for overlapping reservations:
SELECT COUNT(*) FROM reservations
WHERE room_id = :room_id
  AND status NOT IN ('cancelled')
  AND (check_in_date < :check_out_date AND check_out_date > :check_in_date);
```
Enforced via transactions with `SELECT ... FOR UPDATE` row-level locking.
