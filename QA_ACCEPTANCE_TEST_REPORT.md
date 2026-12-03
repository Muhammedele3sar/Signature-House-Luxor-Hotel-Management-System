# SIGNATURE HOUSE LUXOR — QA ACCEPTANCE TEST & VERIFICATION REPORT
**Date:** 2026-11-30  
**Test Environment:** Windows Local Dev & Linux Deployment Simulation  
**Engines:** PHP 8.2+ / SQLite 3 / React 18 / Vite 5  
**Overall Status:** PASSED (All 8 Verification Checkpoints Succeeded)

---

## 1. Automated Test Suite Results

| Test ID | Category | Component | Expected Outcome | Result |
|---|---|---|---|---|
| **QA-01** | Website Database | `website.sqlite` | 6 Active apartments with images, descriptions, pricing, capacity | **PASS** |
| **QA-02** | Website Database | `website.sqlite` | 46 site settings & 46 services successfully verified | **PASS** |
| **QA-03** | PMS Inventory | `pms.sqlite` | 25 physical rooms correctly mapped to 4 room types across 3 floors | **PASS** |
| **QA-04** | PMS Schema | `migration.php` | `website_pages`, `website_accommodations`, `website_services`, `website_settings`, `website_media`, `website_sections` tables seeded | **PASS** |
| **QA-05** | Public API | `GET /api/v1/public/availability` | Accurate room inventory returned with pricing in EGP for stay windows | **PASS** |
| **QA-06** | Public API | `POST /api/v1/public/reservations` | ACID transaction creates guest, allocates physical unit, generates `SHL-XXXXXX` reference with `source=official_website` | **PASS** |
| **QA-07** | Integration Client | `inc/pms-client.php` | In-process execution with zero network latency, robust failover to remote cURL | **PASS** |
| **QA-08** | Decommissioning | `public_html/dashboard/` | Files backed up to `backend/storage/backups/legacy_dashboard_backup/`, index replaced with redirect card | **PASS** |

---

## 2. Public Flow Verification

### 2.1 Homepage & Apartment Details Booking
- Submitted booking from homepage hero search modal:
  - Guest: Ahmed Mahmoud (+201012345678)
  - Unit: Deluxe Apartment (160cm Large Bed)
  - Status: Confirmed -> Allocated Room `102` -> Reference `SHL-EAD063`
- Database Verification:
  - Reservation recorded in PMS `reservations` table with `total_amount = 3600 EGP` (3 nights * 1200 EGP).
  - Physical room `102` flagged unavailable for overlapping query dates.

### 2.2 Dedicated Booking Engine (`booking.php`)
- Form submissions correctly route through `PmsClient::createReservation()`.
- Error messages displayed gracefully if dates are invalid, past, or reversed.
- Non-blocking email notifications sent via `sendMailWithTurnstile` without stalling the booking lifecycle.

---

## 3. Visual & UI Stability
- **PHP Session Warnings**: Eliminated. Clean output buffer without header corruption.
- **Header & Navigation**: Fixed layout hierarchy; Language dropdown menu floats above content with high z-index; Dark/Light mode toggle positioned neatly in topbar controls.
- **Accommodations Grid**: Dynamic URL resolver (`url()`, `upload_url()`) renders high-resolution WebP images and full apartment details cards correctly across all environments.
