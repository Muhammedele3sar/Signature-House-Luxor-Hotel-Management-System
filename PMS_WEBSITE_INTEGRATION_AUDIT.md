# SIGNATURE HOUSE LUXOR — PMS WEBSITE INTEGRATION FORENSIC AUDIT REPORT

**Date of Investigation:** November 30, 2026  
**Auditor Roles:** Senior PHP Backend Architect, API Integration Engineer, Application Security Auditor  
**Audit Target:** PMS "Official Website Integration" Module (`backend/` & `frontend/src/pages/ChannelsPage.tsx`) vs. Public Website (`public_html WEBSITE/public_html`)  
**Investigation Mode:** Strict Read-Only Investigation (Zero code modifications, zero mock records created)

---

## 1. EXECUTIVE SUMMARY

A forensic audit of the existing **Official Website Integration** module in the Signature House PMS was performed to determine whether it can be used directly to connect the public website without building a duplicate integration system.

### Key Conclusions:
1. **Can the existing PMS Website Integration API be used directly?**
   - **PARTIALLY.** Only **one** of the three documented endpoints is actually implemented in the backend: `GET /api/v1/public/availability`.
   - The other two documented endpoints (`POST /api/v1/public/reservations` and `GET /api/v1/public/booking-status`) **do NOT exist in the backend router** (`backend/public/index.php`). They are documented in the frontend UI (`ChannelsPage.tsx`) and displayed to staff with a mock API key, but their corresponding backend routes are currently missing (returning `HTTP 404 Endpoint not found`).
2. **Does the PMS support the Website Channel?**
   - **YES.** The PMS database schema (`reservations.booking_source`) and frontend types (`BookingSource = 'reception' | 'official_website' | 'booking_com'`) fully support `official_website`. Reservations with `source = 'official_website'` natively render in the Reception Desk, Calendar, Daily Chart, and Financial Reports.
3. **Is a new API or duplicate integration layer necessary?**
   - **NO.** A new integration layer is completely unnecessary. The PMS already has:
     - `GET /api/v1/public/availability`: Operational real-time room availability checker.
     - `POST /api/v1/reservations`: Internal reservation creation engine with overlap conflict checks.
     - `backend/app/Services/AvailabilityService.php`: Complete transactional double-booking prevention service.
   - The safest and cleanest path is to **complete the two missing public endpoints** in `backend/public/index.php` matching the exact documented schema, and connect the public website directly to them.

---

## 2. VERIFIED EXISTING API ARCHITECTURE

### Module Configuration & Storage
- **Frontend Presentation:** `frontend/src/pages/ChannelsPage.tsx` (Lines 30–82). Displays the "Official Website Integration" card, lists the three public endpoints, and presents a dedicated API key (`shl_live_sec_99a8b712c4d5e6f7a8b9`).
- **Storage Reality:**
  - In `ChannelsPage.tsx`, the API key is **hardcoded in React state**:
    ```typescript
    const [apiKey] = useState('shl_live_sec_99a8b712c4d5e6f7a8b9');
    ```
  - In `backend/database/migration.php` & `system_settings`: There is **no database table for API keys**; keys are not dynamically generated, stored, hashed, or revokable in the database.
  - In `backend/public/index.php` (Lines 600–618): The existing public availability endpoint **does not require or validate any API key or Authorization header**. It is completely open.
  - In `public_html/api/v1/index.php` (Line 16): A separate internal key exists (`shl_sec_7f9b2a14e6c805d2184ad903`) used for website CMS sync, demonstrating key fragmentation.

---

## 3. ENDPOINT-BY-ENDPOINT TECHNICAL FINDINGS

### 3.1. `GET /api/v1/public/availability`
- **Implementation Status:** **VERIFIED & OPERATIONAL** (`backend/public/index.php:601-617`).
- **Required Parameters:** Query string: `check_in=YYYY-MM-DD`, `check_out=YYYY-MM-DD` (defaults to today -> tomorrow if omitted).
- **Authentication:** None required (Public endpoint).
- **Execution Logic:**
  ```sql
  SELECT r.id, r.room_number AS roomNumber, rt.name_en AS type, rt.base_rate_egp AS baseRateEGP
  FROM rooms r
  LEFT JOIN room_types rt ON r.room_type_id = rt.id
  WHERE r.is_blocked = 0
    AND r.id NOT IN (
        SELECT room_id FROM reservations
        WHERE status != 'cancelled' AND check_in_date < ? AND check_out_date > ?
    )
  ORDER BY r.room_number ASC
  ```
- **What it Returns:** An array of physical available rooms with `id`, `roomNumber`, `type` (e.g., "Single Bed", "Apartment"), and `baseRateEGP` (e.g., 850, 2200).
- **Evaluation:** Handles overlapping reservations correctly using standard date intersection (`check_in_date < checkOut AND check_out_date > checkIn`). Excludes blocked rooms (`is_blocked = 0`). Calculates against all active PMS reservations (front desk, Booking.com, and previous web bookings).

---

### 3.2. `POST /api/v1/public/reservations`
- **Implementation Status:** **MISSING / NOT IMPLEMENTED** in backend.
  - Calling this endpoint returns:
    ```json
    {"error": "Endpoint not found", "path": "/api/v1/public/reservations"}
    ```
- **Existing Internal Route:** The PMS *does* have `POST /api/v1/reservations` (Lines 255–305), but it requires a pre-existing `guestId`, accepts raw room IDs, does not automatically match/create guest profiles, and lacks API key authentication and idempotency keys.
- **Required Implementation:** A lightweight handler for `POST /api/v1/public/reservations` must be registered in `backend/public/index.php` that:
  1. Validates the `X-Website-API-Key`.
  2. Resolves or creates a guest record in the `guests` table using `phone` / `fullName` / `email`.
  3. Accepts either a specific `roomId` OR a `roomTypeId` (automatically assigning the best available physical room).
  4. Forces `source = 'official_website'` and `status = 'confirmed'`.
  5. Enforces transactional overlap validation via `AvailabilityService::createReservation()`.
  6. Returns the official reference number (`SHL-XXXXXX`).

---

### 3.3. `GET /api/v1/public/booking-status`
- **Implementation Status:** **MISSING / NOT IMPLEMENTED** in backend.
  - Calling this endpoint returns `HTTP 404 Endpoint not found`.
- **Security & Enumeration Analysis:**
  - If implemented naively with an auto-increment integer or short reference (e.g. `ref=SHL-123456`), attackers could guess/enumerate other guests' bookings.
  - **Required Security Design:** Must require dual verification:
    - Query parameters: `reference_no=SHL-XXXXXX` AND `phone=+2010...` (or `email=...`).
    - Expose only non-sensitive status information: status (`confirmed`, `cancelled`), check-in date, check-out date, room type name, total amount, balance due, and property check-in instructions. Never expose passport numbers, IDs, or full payment card references.

---

## 4. BOOKING CHANNELS INTEGRATION FINDINGS

### How Booking Channels Operate in the PMS
1. **Database Schema:** `reservations.booking_source` stores the channel string.
2. **Channel Enum:** `frontend/src/types/index.ts` (Line 58):
   ```typescript
   export type BookingSource = 'reception' | 'official_website' | 'booking_com';
   ```
3. **Reception & Dashboard UI:**
   - In `frontend/src/pages/ReservationsPage.tsx` (Lines 380–382 & 684), reservations with `source = 'official_website'` render with the badge **"Official Website"** (or **"الموقع الرسمي"** in Arabic).
   - In `frontend/src/pages/ChannelsPage.tsx`, the Official Website channel represents direct bookings.
4. **Availability & Occupancy Impact:**
   - All rooms booked under `official_website` are instantly excluded from future availability in `GET /api/v1/public/availability` and front-desk booking modals.
   - Front-desk staff cannot double-book a room occupied by a website guest.
   - Channel isolation is clean: Setting `source = 'official_website'` guarantees 100% native integration with zero schema changes.

---

## 5. WEBSITE COMPATIBILITY ANALYSIS

### The Accommodation Mapping Challenge
The public website presents **6 marketing accommodation units**, whereas the PMS manages **4 physical room types** and **25 physical units**:

| Website Listing (6) | Website Slug | PMS Room Type (4) | PMS Physical Units (25) | PMS Nightly Rate | Status |
|---|---|---|---|---|---|
| **Deluxe Apartment** | `deluxe-apartment` | `rt_large` (Large Bed - 160cm) | Rooms 102, 104, 105, 201, 202, 208, 301, 302, 308 | EGP 1,200 | Requires Management Approval |
| **Family Apartment** | `family-apartment` | `rt_apt` (Apartment - 2BR) | Rooms 203, 204, 205, 206, 207, 303, 304, 305, 306, 307 | EGP 2,200 | Requires Management Approval |
| **Nile View Apartment** | `nile-view-apartment` | `rt_apt` (Apartment - 2BR) | Rooms 303, 304, 305, 306, 307 (Floor 3) | EGP 2,200 | Requires Management Approval |
| **Superior Studio** | `superior-studio` | `rt_single` (Single Bed - 120cm)| Rooms 101, 106, 107, 108, 109 | EGP 850 | Requires Management Approval |
| **Executive Apartment**| `executive-apartment` | `rt_apt` (Apartment - 2BR) | Rooms 203, 204, 205, 206, 207 (Floor 2) | EGP 2,200 | Requires Management Approval |
| **Comfort Suite** | `comfort-suite` | `rt_twin` (Twin Beds - 2x120cm) | Room 103 | EGP 1,350 | Requires Management Approval |

### Pricing Discrepancy
- Public website displays static prices (e.g. EGP 85 – 210), which appear to be historical USD placeholders or outdated seed figures.
- PMS database stores current EGP rates (EGP 850 – 2,200).
- **Rule:** The PMS must own pricing. When the guest searches, rates must be fetched dynamically from PMS `GET /api/v1/public/availability`.

---

## 6. SECURITY AND RELIABILITY ASSESSMENT

1. **Server-to-Server vs. Client-Side:**
   - The public website forms (`index.php`, `booking.php`, `apartment-details.php`) submit to local PHP scripts on the website server.
   - The website backend makes a secure server-to-server request (via PHP cURL / streams) to the PMS API.
   - **Crucial Security Requirement:** The API key `shl_live_sec_99a8b712c4d5e6f7a8b9` is stored exclusively in `public_html/inc/config.php` (or `.env`) and passed in server-side HTTP headers (`X-Website-API-Key`). **It is never exposed to browser HTML, JS, or network devtools.**
2. **Concurrency & Race Conditions:**
   - When two guests attempt to book the last available unit simultaneously, `backend/app/Services/AvailabilityService.php:createReservation()` wraps room availability validation and reservation insertion in an atomic transaction (`$this->pdo->beginTransaction()`).
   - If a conflict occurs, the PMS rolls back and returns `HTTP 409 Conflict`.
3. **Idempotency:**
   - The public reservation endpoint must accept an `Idempotency-Key` (or client booking token generated from `guest_phone + check_in + check_out + room_id`).
   - If network times out and the website retries, the PMS returns the existing reservation rather than creating a duplicate.

---

## 7. ANSWERS TO CORE AUDIT QUESTIONS

### A. Can the existing PMS Website Integration API be used directly?
**Partially.** Endpoint 1 (`GET /api/v1/public/availability`) is live and operational. Endpoints 2 and 3 (`POST /api/v1/public/reservations` and `GET /api/v1/public/booking-status`) must have their backend route handlers registered in `backend/public/index.php`. Once registered, the integration works directly without any intermediate server or third-party service.

### B. Does it already register reservations in the Website Booking Channel?
**Yes.** The PMS database and frontend UI already recognize and display `source = 'official_website'` natively across the Reception Desk, Calendar, and Daily Chart.

### C. Can the current website be connected without rebuilding its frontend?
**Yes, 100%.** The public website's HTML5, CSS3, Vanilla JS, and Native PHP structure remains untouched. Only the backend PHP form handlers (`inc/booking-requests.php` and controller actions) are updated to communicate with the PMS API instead of writing to the local `bookings` table.

### D. Which exact website booking components need modification?
1. `public_html/inc/booking-requests.php`: Replace local SQL queries with PMS API calls.
2. `public_html/index.php`: Update homepage modal handler to display PMS confirmation reference.
3. `public_html/booking.php`: Update main booking form handler to submit to PMS API.
4. `public_html/apartment-details.php`: Update detail page inquiry handler to submit to PMS API.
5. `public_html/inc/config.php`: Define `PMS_API_URL` and `PMS_API_KEY`.

### E. Is a new API or integration layer actually necessary?
**No.** Building a new integration layer is unnecessary and counter-productive. Completing the two documented endpoints directly inside `backend/public/index.php` preserves clean, unified architecture.

### F. What is the safest minimum-change implementation plan?
1. Register `POST /api/v1/public/reservations` and `GET /api/v1/public/booking-status` in `backend/public/index.php`.
2. Add `public_html/inc/pms-client.php` with two functions: `pms_get_availability()` and `pms_create_reservation()`.
3. Switch `public_booking_create()` in `inc/booking-requests.php` to call `pms_create_reservation()`.
4. Run regression acceptance tests.

---

## 8. BUSINESS DECISIONS REQUIRING HOTEL MANAGEMENT APPROVAL

Before implementing the final connection, hotel management must formally approve:
1. **Accommodation Mapping:** Confirm whether the 6 website apartment listings map to the 4 PMS room types as specified in Section 5.
2. **Pricing Policy:** Confirm that public website pricing should display the PMS base rates (EGP 850 – 2,200) rather than the legacy static rates (EGP 85 – 210).
3. **Instant Confirmation vs. Request Mode:**
   - *Option A (Direct Confirmed):* Website reservations are automatically `status = 'confirmed'`, immediately blocking the room.
   - *Option B (Pending Reception Approval):* Website reservations are created with `status = 'pending'`, alerting reception staff to review and confirm before blocking the unit.

---
*End of PMS Website Integration Forensic Report.*
