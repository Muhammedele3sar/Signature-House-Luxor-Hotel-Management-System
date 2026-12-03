# SIGNATURE HOUSE LUXOR — WEBSITE MANAGEMENT ARCHITECTURE & INTEGRATION SPECIFICATION
**Version:** 2.0.0 (Production Consolidated)  
**Date:** 2026-11-30  
**Architect:** Senior Full-Stack & Systems Architect

---

## 1. Architectural Overview & Philosophy

The Signature House Luxor ecosystem is organized into a single authoritative administration plane and a lightweight, high-performance public guest presentation layer:

```
[ GUEST WEB LAYER ]
  Native PHP 8.x + HTML5 + CSS3 + Vanilla JS
  (public_html WEBSITE/public_html)
          │
          │ Server-to-Server / REST API
          ▼
[ PMS CENTRAL ENGINE ]
  Backend: PHP 8.x + SQLite (Dev) / PostgreSQL (Prod)
  Frontend: React 18 + TypeScript + Vite + Tailwind CSS
  (backend/ & frontend/)
```

### Core Tenets
1. **PMS as Single Source of Truth**: All room inventories, room types, dynamic availability, pricing, reservations, guest CRM profiles, and payment states reside exclusively in the PMS database.
2. **Preservation of Public Identity**: The public website maintains its bespoke luxury hotel design, responsive styling, and fast server-side rendering without heavy client-side frameworks.
3. **Graceful Degradation & In-Process Direct Bridge**: When running in unified hosting environments where the website and backend coexist, the PMS Client (`inc/pms-client.php`) dispatches requests directly in-process with zero network overhead, while remaining fully decoupled and capable of remote HTTP REST operations when deployed across distinct servers.
4. **Permanent Dashboard Decommission**: The vulnerable legacy website dashboard (`public_html/dashboard/`) is archived and replaced with an architectural consolidation notice, eliminating split-brain data entry.

---

## 2. Inventory & Physical Accommodation Mapping

The property features 25 physical rooms distributed across 3 floors, mapped to marketing accommodations:

| Marketing Accommodation | Slug | Capacity | PMS Room Type | Bed Config | Base Rate (EGP) | Physical Room Allocations |
|---|---|---|---|---|---|---|
| **Deluxe Apartment** | `deluxe-apartment` | 2 Adults, 1 Child | `rt_large` | 160 cm Large Bed | 1,200 | 102, 104, 105, 201, 202, 208, 301, 302, 308 (9 units) |
| **Family Apartment** | `family-apartment` | 4 Adults, 3 Children | `rt_apt` | 2 Bedrooms / 2 Beds | 2,200 | 203, 204, 205, 206, 207, 303, 304, 305, 306, 307 (10 units) |
| **Nile View Apartment** | `nile-view-apartment` | 3 Adults, 2 Children | `rt_apt` | 2 Bedrooms Premium | 2,200 | 303, 304, 305 (Upper floor river-facing) |
| **Superior Studio** | `superior-studio` | 2 Adults, 0 Children | `rt_single` | 120 cm Single Bed | 850 | 101, 106, 107, 108, 109 (5 units) |
| **Executive Apartment**| `executive-apartment` | 4 Adults, 2 Children | `rt_apt` | 2 Bedrooms Luxury | 2,200 | 306, 307 (Top floor executive) |
| **Comfort Suite** | `comfort-suite` | 2 Adults, 2 Children | `rt_twin` | Twin Beds (120+120cm) | 1,350 | 103 (1 unit) |

---

## 3. End-to-End Booking Lifecycle

```mermaid
sequenceDiagram
    autonumber
    actor Guest as Website Guest
    participant Web as public_html (index/booking.php)
    participant Client as inc/pms-client.php
    participant API as backend/public/index.php
    participant DB as PMS DB (pms.sqlite/PostgreSQL)

    Guest->>Web: Selects Apartment & Dates (Check-in / Check-out)
    Web->>Client: PmsClient::checkAvailability(in, out)
    Client->>API: GET /api/v1/public/availability
    API->>DB: Query rooms excluding overlapping active reservations
    DB-->>API: Available room units & types
    API-->>Client: 200 OK (JSON)
    Client-->>Web: Form shows real-time availability
    Guest->>Web: Submits Guest details & contact
    Web->>Client: PmsClient::createReservation(payload)
    Client->>API: POST /api/v1/public/reservations
    API->>DB: BEGIN TRANSACTION (ACID Overlap Check)
    API->>DB: Upsert Guest record (phone/email key)
    API->>DB: Insert Reservation (reference: SHL-XXXXXX, source: official_website)
    API->>DB: COMMIT TRANSACTION
    API-->>Client: 201 Created (reference_no, room_number, total_amount)
    Client-->>Web: Confirmation payload
    Web-->>Guest: Displays Instant Booking Confirmation #SHL-XXXXXX
```

---

## 4. API Endpoints Reference

### 4.1 `GET /api/v1/public/availability`
- **Parameters**: `check_in` (YYYY-MM-DD), `check_out` (YYYY-MM-DD)
- **Response**:
```json
{
  "checkIn": "2026-12-10",
  "checkOut": "2026-12-15",
  "availableRooms": [
    {
      "id": "r_101",
      "roomNumber": "101",
      "roomTypeId": "rt_single",
      "type": "Single Bed",
      "baseRateEGP": 850
    }
  ]
}
```

### 4.2 `POST /api/v1/public/reservations`
- **Payload**:
```json
{
  "customer_name": "Mahmoud Hassan",
  "customer_phone": "+201001234567",
  "customer_email": "m.hassan@example.com",
  "check_in": "2026-12-20",
  "check_out": "2026-12-25",
  "adults": 2,
  "apartment_slug": "deluxe-apartment",
  "notes": "Late check-in requested"
}
```
- **Response (201 Created)**:
```json
{
  "success": true,
  "message": "Reservation created successfully",
  "reservation": {
    "reference_no": "SHL-4B29E1",
    "room_number": "102",
    "room_type": "Large Bed",
    "check_in": "2026-12-20",
    "check_out": "2026-12-25",
    "nights": 5,
    "total_amount": 6000,
    "currency": "EGP",
    "status": "confirmed"
  }
}
```

### 4.3 `GET /api/v1/public/booking-status`
- **Parameters**: `reference_no` (e.g. `SHL-4B29E1`), `phone` (optional security verification)
- **Response**: Full confirmed reservation details, guest verification, room allocation, and financial balances.

---

## 5. Security & Session Integrity Hardening

1. **Session Resilience**:
   - Implemented self-healing `safe_session_init()` across all public entry points. Automatically creates and verifies write permissions on local storage paths (`inc/sessions/`) before falling back to system temp directories, suppressing error leaks.
2. **Double-Submit & Idempotency Protection**:
   - SHA-256 fingerprinting on `phone + apartment + dates` combined with strict 300-second debounce caching prevents duplicate bookings from rapid double-clicks.
3. **Decoupled API Execution**:
   - Public booking API endpoints do not initialize browser sessions or cookies, preventing session pollution or lock contention.
