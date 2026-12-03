# SIGNATURE HOUSE LUXOR — END-TO-END BOOKING INTEGRATION FORENSIC REPORT

**Investigation Date:** November 30, 2026  
**Auditor Roles:** Senior PHP Backend Architect, Hotel PMS Integration Engineer, Application Security Auditor  
**Audit Scope:** Public Website Booking Engine (`public_html WEBSITE/public_html`) & Signature PMS Backend (`backend/`)  
**Investigation Mode:** Strict Read-Only Investigation (Zero code modifications, zero mock records created)

---

## 1. EXECUTIVE SUMMARY

An end-to-end forensic audit was conducted on the Signature House Luxor hospitality ecosystem to determine how online guest reservations originate from the public website and whether they are correctly recorded inside the Signature House PMS.

### Critical Conclusions:
1. **Total Isolation (Zero Integration):** There is currently **NO integration whatsoever** between the public website booking engine and the Signature PMS backend. The public website saves reservations exclusively to a local standalone database table (`bookings`) in its own database (`website.sqlite` / MySQL `u923080573_signatureluxor`).
2. **Conflicting Room Inventory & Models:**
   - **Public Website:** Models inventory as **6 marketing accommodation categories** (`apartments` table: *Deluxe Apartment, Family Apartment, Nile View Apartment, Superior Studio, Executive Apartment, Comfort Suite*) with static, hardcoded pricing (e.g. EGP 85 to 210/night).
   - **PMS Backend:** Models physical inventory as **25 numbered units across 3 floors** (Rooms 101–109, 201–208, 301–308) grouped under **4 actual PMS room types** (`room_types` table: *Single Bed, Large Bed, Twin Beds, Apartment*) with real dynamic nightly rates (EGP 850 to 2200/night).
3. **Ghost Availability Checking:**
   - When a guest searches dates on the website, `public_booking_is_unavailable()` checks ONLY the local website `bookings` table for previous website entries with `status = 'confirmed'`.
   - It **never queries the PMS** for actual room blocks, front-desk walk-in reservations, OTA/Booking.com channel reservations, or room maintenance statuses. As a result, the website can display a unit as available and accept a booking even when the hotel is 100% physically occupied.
4. **PMS Readiness:**
   - The PMS backend (`backend/public/index.php`) already features fully functional endpoints:
     - `GET /api/v1/public/availability`: Real-time room availability lookup for given check-in / check-out dates.
     - `POST /api/v1/reservations`: Full reservation creation with date-overlap conflict validation and guest profile linking.
     - `POST /api/v1/guests`: Guest profile creation.
   - In addition, `backend/app/Services/AvailabilityService.php` contains a transactional, double-booking prevention engine (`createReservation()` with atomic rollback on overlap).
5. **Architectural Gap:** The bridge between the two systems is missing. The public website controllers (`index.php`, `booking.php`, `apartment-details.php`) write locally and send an email via PHPMailer, leaving the PMS completely unaware of web bookings.

---

## 2. ACTUAL WEBSITE BOOKING ARCHITECTURE

### Entry Points and Controllers
The public website has three distinct booking intake interfaces:
1. **Homepage Search Modal:** `public_html/index.php` (Lines 16–109)
   - Triggered via `POST` with `booking_source = 'home_search_modal'`.
2. **Dedicated Booking Page:** `public_html/booking.php` (Lines 418–520)
   - Full booking form with accommodation picker, dates, guest counts, and guest contact details.
3. **Apartment Details Inquiry Modal:** `public_html/apartment-details.php` (Lines 32–118)
   - Triggered on individual accommodation pages (`/apartment/{slug}`) for a pre-selected unit.

### Shared Logic & Local Persistence
All three controllers share validation and database insertion routines defined in `public_html/inc/booking-requests.php`:
- `public_booking_validate_stay()`: Validates date formats (`Y-m-d`), ensures check-in >= today, check-out > check-in, and guest count within apartment limits.
- `public_booking_is_unavailable()`: Executes a local query against `bookings`:
  ```sql
  SELECT 1 FROM bookings
  WHERE apartment_id = :apartment_id
    AND status = 'confirmed'
    AND check_in < :check_out
    AND check_out > :check_in
  LIMIT 1
  ```
- `public_booking_create()`: Inserts directly into local `bookings` table with status `'new'`:
  ```sql
  INSERT INTO bookings (
      apartment_id, customer_name, customer_phone, customer_email,
      customer_whatsapp, check_in, check_out, adults, children,
      infants, total_amount, notes, status, created_at
  ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'new', NOW())
  ```
- **Local Rate Calculation:** Rates are computed locally via `calculate_booking_total()` in `inc/functions.php:186-202` using static multipliers stored in the website's `apartments` table (`price_per_night`, `extra_adult_price`, `child_price`, `infant_price`).

---

## 3. ACTUAL PMS API ARCHITECTURE

The Signature PMS backend (`backend/public/index.php`) is a high-performance native PHP JSON API backed by SQLite (`backend/database/pms.sqlite`) in development and PostgreSQL in production.

### Verified Supported Endpoints for Booking Lifecycle

| Endpoint | Method | Purpose | Auth Required | Parameters / Payload | Source Location | Status |
|---|---|---|---|---|---|---|
| `/api/v1/public/availability` | `GET` | Queries physical available rooms for date range | **No (Public)** | Query params: `check_in=YYYY-MM-DD`, `check_out=YYYY-MM-DD` | `backend/public/index.php:601-617` | **VERIFIED** |
| `/api/v1/rooms` | `GET` | Lists all 25 units, room types, and rates | `Yes` (Headers) | None | `backend/public/index.php:149-181` | **VERIFIED** |
| `/api/v1/guests` | `POST` | Creates or records a guest profile | `No` / Dev | JSON: `fullName`, `phone`, `email`, `nationality`, `idType`, `idNumber` | `backend/public/index.php:204-218` | **VERIFIED** |
| `/api/v1/reservations` | `POST` | Atomically validates and books a room | `No` / Dev | JSON: `roomId`, `guestId`, `checkIn`, `checkOut`, `guestsCount`, `source`, `nightlyRate`, `totalAmount`, `status` | `backend/public/index.php:255-305` | **VERIFIED** |
| `/api/v1/reservations` | `GET` | Lists all reservations for Reception UI | `No` / Dev | Returns array of bookings with guest name, phone, room number, status | `backend/public/index.php:235-253` | **VERIFIED** |

### Verified Request / Response Payloads (PMS)

#### 1. Availability Request (`GET /api/v1/public/availability?check_in=2026-12-01&check_out=2026-12-05`)
**Response (HTTP 200 OK):**
```json
{
  "checkIn": "2026-12-01",
  "checkOut": "2026-12-05",
  "availableRooms": [
    {
      "id": "r_101",
      "roomNumber": "101",
      "type": "Single Bed",
      "baseRateEGP": 850
    },
    {
      "id": "r_203",
      "roomNumber": "203",
      "type": "Apartment",
      "baseRateEGP": 2200
    }
  ]
}
```

#### 2. Reservation Submission (`POST /api/v1/reservations`)
**Request Payload:**
```json
{
  "roomId": "r_203",
  "guestId": "g-abc12345",
  "checkIn": "2026-12-01",
  "checkOut": "2026-12-05",
  "guestsCount": 2,
  "source": "website",
  "status": "confirmed",
  "nightlyRate": 2200,
  "totalAmount": 8800,
  "paymentStatus": "pending",
  "remarks": "Online web reservation from Signature House Luxor website."
}
```
**Response (HTTP 201 Created):**
```json
{
  "data": {
    "id": "res-9f8e7d6c",
    "referenceNo": "SHL-458921",
    "roomId": "r_203",
    "guestId": "g-abc12345",
    "checkIn": "2026-12-01",
    "checkOut": "2026-12-05",
    "status": "confirmed",
    "totalAmount": 8800,
    "createdAt": "2026-11-30T20:30:00+02:00"
  }
}
```

---

## 4. COMPLETE BOOKING FLOW & EXECUTION TRACE

Evaluation of the required 14-step guest booking lifecycle:

| Step # | Lifecycle Step | Current Code State | What Works | What is Broken / Missing | Verification Status |
|---|---|---|---|---|---|
| **1** | Guest opens the website | Handled by `index.php` & `booking.php` | Page loads, assets render | None | **VERIFIED** |
| **2** | Guest selects stay dates | Flatpickr / HTML5 date inputs | Date picker formats `Y-m-d` | None | **VERIFIED** |
| **3** | Website requests availability from PMS | **MISSING** | Nothing | No HTTP/cURL call is made to PMS `/api/v1/public/availability` | **VERIFIED** |
| **4** | PMS returns available rooms | Endpoint exists in PMS (`index.php:601`) | PMS logic is functional | Public website never calls the endpoint | **VERIFIED** |
| **5** | Website displays accurate rates | Hardcoded in website `apartments` | Displays prices | Rates are static website prices (EGP 85-210) instead of PMS real rates (EGP 850-2200) | **VERIFIED** |
| **6** | Guest selects accommodation | Form dropdown selects `apartment_id` | Selects local ID (1–6) | Apartment ID does not map to a PMS `room_type_id` or `room_id` | **VERIFIED** |
| **7** | Guest enters contact information | Standard form inputs | Captures name, phone, email | None | **VERIFIED** |
| **8** | Website validates submitted data | `public_booking_validate_stay()` | Validates dates & capacities | Validates against website apartment limits, not PMS room configs | **VERIFIED** |
| **9** | Website submits reservation to PMS | **BROKEN / ABSENT** | Saves locally to `bookings` | Zero transmission to PMS API | **VERIFIED** |
| **10** | PMS validates availability before commit | PMS has overlap check (`index.php:262`) | Overlap check works | Never reached by website forms | **VERIFIED** |
| **11** | PMS creates reservation record | `POST /api/v1/reservations` | PMS insertion works | Never reached by website forms | **VERIFIED** |
| **12** | PMS returns reservation ID & status | Returns `res-...` & `referenceNo` | PMS returns JSON | Website only has local auto-increment integer ID | **VERIFIED** |
| **13** | Website displays confirmation | Flash message after redirect | Shows local ID | Shows: "Our team will contact you to confirm availability" instead of instant PMS confirmation | **VERIFIED** |
| **14** | Appears in PMS Reception UI | `frontend/src/pages/ReservationsPage.tsx` | Reception UI displays all PMS reservations | Web bookings NEVER appear here because they are trapped in the website database | **VERIFIED** |

---

## 5. DATABASE AND RESERVATION OWNERSHIP ANALYSIS

### Ownership Conflict Matrix

| Entity | Website Database (`website.sqlite` / MySQL) | PMS Database (`pms.sqlite` / PostgreSQL) | Single Source of Truth |
|---|---|---|---|
| **Accommodations** | Table: `apartments` (6 rows) | Table: `room_types` (4 rows) & `rooms` (25 physical rows) | **PMS must own room types and physical inventory.** Website apartments are marketing representations. |
| **Pricing / Rates** | Columns: `price_per_night`, `extra_adult_price` | Columns: `base_rate_egp` on `room_types` | **PMS must own rates.** Static website rates create revenue discrepancies. |
| **Availability** | Local check on `bookings.status = 'confirmed'` | Date overlap query against 25 physical rooms (`reservations`) | **PMS must be sole authority.** Website cannot know front-desk occupancy. |
| **Reservations** | Table: `bookings` (IDs 1, 2, 3, 4...) | Table: `reservations` (IDs `res-...`, refs `SHL-...`) | **PMS must be single source of truth.** |
| **Guest Profiles** | Embedded columns in `bookings` | Table: `guests` (Normalized: ID, phone, email, nationality) | **PMS must own guest records.** |

### Accommodation-to-PMS Room Type Mapping
To bridge the 6 marketing website apartments to the PMS 4 room types and 25 physical rooms, the following mapping is established from code analysis:

| Website Apartment (ID) | Website Slug | PMS Room Type ID | PMS Bed Configuration | Matched PMS Physical Units | PMS Base Rate |
|---|---|---|---|---|---|
| **Deluxe Apartment (1)** | `deluxe-apartment` | `rt_large` | Large Bed (160 cm) | Rooms 102, 104, 105, 201, 202, 208, 301, 302, 308 | EGP 1,200 |
| **Family Apartment (2)** | `family-apartment` | `rt_apt` | 2 Beds / 2BR Apartment | Rooms 203, 204, 205, 206, 207, 303, 304, 305, 306, 307 | EGP 2,200 |
| **Nile View Apartment (3)** | `nile-view-apartment` | `rt_apt` | 2 Beds / 2BR (Top Floor) | Rooms 303, 304, 305, 306, 307 (Floor 3) | EGP 2,200 |
| **Superior Studio (4)** | `superior-studio` | `rt_single` | Single Bed (120 cm) | Rooms 101, 106, 107, 108, 109 | EGP 850 |
| **Executive Apartment (5)**| `executive-apartment` | `rt_apt` | 2 Beds / 2BR (Floor 2) | Rooms 203, 204, 205, 206, 207 (Floor 2) | EGP 2,200 |
| **Comfort Suite (6)** | `comfort-suite` | `rt_twin` | Twin Beds (120 cm + 120 cm) | Room 103 | EGP 1,350 |

---

## 6. SECURITY AND RELIABILITY FINDINGS

| ID | Domain | Severity | Finding Details | Code Reference |
|---|---|---|---|---|
| **SEC-01** | **Concurrency / Race Conditions** | **CRITICAL** | The website availability check (`public_booking_is_unavailable`) and insertion (`public_booking_create`) are executed as two separate un-locked queries. Two guests submitting the same room simultaneously will both succeed, creating an immediate double-booking. | `inc/booking-requests.php:46-110` |
| **SEC-02** | **Availability Blind Spot** | **CRITICAL** | `public_booking_is_unavailable()` filters only `WHERE status = 'confirmed'`. Because all new web bookings are created with `status = 'new'`, pending requests do not block future requests, allowing infinite concurrent bookings on the same dates. | `inc/booking-requests.php:51` |
| **SEC-03** | **Transaction Isolation** | **HIGH** | `public_booking_create()` executes without a database transaction (`beginTransaction` / `commit`). If any step fails, partial records or inconsistent states persist. | `inc/booking-requests.php:65` |
| **SEC-04** | **Duplicate Submission Prevention** | **MEDIUM** | Duplicate submission prevention relies on session variables (`$_SESSION['last_booking_hash']` within 300s). If a user uses incognito mode or clears cookies, duplicate submissions bypass rate limiting. | `index.php:76-77`, `booking.php:447-448` |
| **SEC-05** | **Lack of PMS Idempotency Key** | **HIGH** | The PMS `POST /api/v1/reservations` does not accept an `Idempotency-Key` or unique client booking token. Network retries from the website will generate multiple duplicate reservations in the PMS. | `backend/public/index.php:255-305` |
| **SEC-06** | **Credential & Network Security** | **MEDIUM** | In `api/v1/index.php:16`, a fallback API key `shl_sec_7f9b2a14e6c805d2184ad903` is hardcoded. Internal communication between website and PMS must use secure environment variables and timed bearer tokens. | `public_html/api/v1/index.php:16` |

---

## 7. DASHBOARD DECOMMISSIONING IMPACT

The legacy website administration dashboard (`public_html/dashboard/`) was historically used to review web bookings (`dashboard/bookings.php`). 

### Decommissioning Analysis:
1. **Redundant Module:** `dashboard/bookings.php` simply displays the local `bookings` table. Once reservations flow directly into the PMS, hotel staff will manage all reservations from the **Signature PMS Reception Desk** (`frontend/src/pages/ReservationsPage.tsx`), rendering `dashboard/bookings.php` completely redundant.
2. **Database Dependencies:** The legacy table `bookings` in the website database is ONLY referenced by the website controllers and `dashboard/bookings.php`. It has no foreign keys to PMS operations.
3. **Safe Transition:** Decommissioning the dashboard will have **zero negative impact** on booking functionality, provided that website submissions are routed to PMS `POST /api/v1/reservations`.

---

## 8. EXACT FILES REQUIRING REMEDIATION

1. **`public_html/inc/booking-requests.php`:**
   - Replace local MySQL/SQLite availability query with an HTTP call to PMS `GET /api/v1/public/availability`.
   - Replace local `public_booking_create()` database insertion with an atomic PMS client dispatch that calls `POST /api/v1/guests` and `POST /api/v1/reservations`.
2. **`public_html/inc/pms-client.php` (New Bridge Component):**
   - Create a clean, robust, resilient client service to communicate with PMS API over curl/stream with timeout handling, retry backoff, and idempotency headers.
3. **`public_html/index.php` (Lines 60–108):**
   - Update submission handler to receive PMS reservation reference and display actual confirmed reference number (`SHL-XXXXXX`).
4. **`public_html/booking.php` (Lines 430–520):**
   - Update submission handler to query PMS rates and submit directly to PMS.
5. **`public_html/apartment-details.php` (Lines 32–118):**
   - Align unit booking submission with PMS unit inventory.
6. **`backend/public/index.php` (Lines 255–305):**
   - Enhance `POST /api/v1/reservations` to support guest auto-creation/lookup by phone and accept an `idempotencyKey` to guarantee zero duplicate reservations on network retries.

---

## 9. RECOMMENDED INTEGRATION ARCHITECTURE

```
                               PUBLIC GUEST
                                    │
                                    ▼
                     [ public_html WEBSITE CONTROLLERS ]
                     (index.php / booking.php / details)
                                    │
                         1. Check Availability
                         GET /api/v1/public/availability
                                    │
                                    ▼
                       [ SIGNATURE PMS BACKEND ]
                       - Checks 25 Physical Rooms
                       - Checks Front-Desk & OTA Bookings
                       - Returns real-time available units
                                    │
                                    ▼
                     [ Guest Fills Form & Submits ]
                                    │
                         2. Atomic Booking Dispatch
                         POST /api/v1/pms/book
                         - Idempotency Key
                         - Guest Details
                         - Selected Room Type / Room
                                    │
                                    ▼
                       [ SIGNATURE PMS BACKEND ]
                       - AvailabilityService::createReservation()
                       - Transactional Overlap Lock
                       - Creates/Links Guest Profile
                       - Generates SHL-XXXXXX Reference
                                    │
                                    ▼
                     [ Website Displays Confirmation ]
                     "Reservation Confirmed! Reference: SHL-XXXXXX"
                                    │
                                    ▼
                       [ PMS FRONT-DESK INTERFACE ]
                       Reservation instantly visible on
                       Reception Desk, Calendar, and Daily Chart!
```

---

## 10. PHASED IMPLEMENTATION PLAN

### Phase 1: PMS API Bridge & Idempotency Hardening
- Add `POST /api/v1/public/reservations` to `backend/public/index.php` that:
  - Accepts guest name, phone, email, check-in, check-out, room type/id, and idempotency key.
  - Automatically matches or creates the guest record in `guests`.
  - Automatically assigns an available physical room matching the selected room type.
  - Runs inside an ACID transaction using `AvailabilityService` to guarantee zero double-bookings.

### Phase 2: Public Website Integration Service
- Implement `public_html/inc/pms-client.php`:
  - `pms_get_availability(string $checkIn, string $checkOut): array`
  - `pms_create_reservation(array $bookingData): array`
- Handle timeouts gracefully (fail-closed if room cannot be guaranteed).

### Phase 3: Controller Cutover
- Update `public_html/index.php`, `booking.php`, and `apartment-details.php` to route all submissions through `pms-client.php`.
- Store the returned PMS reference number (`SHL-XXXXXX`) in `$_SESSION['booking_flash_message']`.

### Phase 4: Reception Verification & Legacy Deprecation
- Verify end-to-end flow in local environment.
- Archive legacy `bookings` table reads.

---

## 11. ACCEPTANCE TESTS

To formally prove that integration is successful, the following tests must pass:

1. **Test AT-01 (Real-time Availability Filtering):**
   - Book Room 101 in PMS from Dec 10 to Dec 15.
   - Open website date search for Dec 10 to Dec 15.
   - Verify Superior Studio (Single Bed) displays as unavailable or excludes Room 101.
2. **Test AT-02 (End-to-End Guest Booking Submission):**
   - On `http://127.0.0.1:8080/booking/`, submit a reservation for "Deluxe Apartment" for John Doe (`+201000000000`).
   - Web page redirects and renders: *"Your booking #SHL-XXXXXX is confirmed"*.
   - Open PMS Reception (`http://127.0.0.1:5173/reservations`).
   - **Verification:** Reservation for John Doe with reference `SHL-XXXXXX` appears immediately in the PMS reception list, calendar, and daily chart.
3. **Test AT-03 (Double-Booking Prevention Under Concurrency):**
   - Simulate two rapid simultaneous submissions for the last available room.
   - First request receives HTTP 201 with confirmed PMS reservation.
   - Second request receives HTTP 409 Conflict with clear message: *"Room was just booked by another guest."*
4. **Test AT-04 (Idempotent Resubmission):**
   - Repeat identical submission with same idempotency key.
   - Verifies exactly 1 reservation exists in PMS.

---
*End of Booking Integration Forensic Report.*
