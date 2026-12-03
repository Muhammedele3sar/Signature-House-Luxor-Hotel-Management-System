# PROJECT AUDIT — SIGNATURE HOUSE LUXOR PMS

**Audit Date:** November 25, 2026  
**Auditor:** Senior Engineering Team  
**Workspace:** `Signature Guest House`

---

## 1. Environment & Workspace Status
- **Current Repository State:** Initially uninitialized; freshly initialized Git repository.
- **Node.js Environment:** v22.20.0 installed.
- **Package Manager:** `pnpm` (11.22.0) and `npm` (10.9.3) available.
- **PHP Environment:** PHP 8.2.12 (cli) with extensions `pdo_mysql`, `pdo_sqlite`, `bcmath`, `curl`, `mbstring`, `openssl`, etc.
- **PostgreSQL CLI (`psql`):** Not detected in system PATH. Standard SQL and Laravel migrations will be authored strictly for PostgreSQL production targets, while configured with a zero-friction SQLite fallback for seamless local test runs.
- **Brand Assets:** No image or SVG logo file found in workspace root. Per Section 3 requirements, fallback neutral design tokens are employed until official assets are supplied.

---

## 2. Business Rules & Inventory Verification
- **Property Size:** Exactly 25 units.
- **Floor Mapping:**
  - **1st Floor (Physical Ground):** Rooms 101, 102, 103, 104, 105, 106, 107, 108, 109 (9 units).
  - **2nd Floor:** Rooms 201, 202, 203, 204, 205, 206, 207, 208 (8 units).
  - **3rd Floor:** Rooms 301, 302, 303, 304, 305, 306, 307, 308 (8 units).
- **Excluded Inventory:** All separate "Apartments (A Units)" (A001, A101, A102, A301, A401, A402, A501) are strictly omitted from inventory, calendar, and calculations.
- **Room Types & Bed Specs:**
  - 101: Single Bed (120 cm)
  - 102: Large Bed (160 cm)
  - 103: Twin Beds (120 cm + 120 cm)
  - 104, 105: Large Bed (160 cm)
  - 106, 107, 108, 109: Single Bed (120 cm)
  - 201, 202: Large Bed (160 cm)
  - 203, 204, 205, 206, 207: Apartment (2 Beds / 2BR)
  - 208: Large Bed (160 cm)
  - 301, 302: Large Bed (160 cm)
  - 303, 304, 305, 306, 307: Apartment (2 Beds / 2BR)
  - 308: Large Bed (160 cm)
- **Timezone:** `Africa/Cairo`
- **Currency:** `EGP`
- **Languages:** English (LTR) and Arabic (RTL)

---

## 3. External Dependencies & Unresolved Inputs
1. **Official Brand Logo:** Awaiting logo upload from client.
2. **Official Website Source Code:** HTML/CSS/JS files will be integrated via REST API once provided.
3. **Booking.com Credentials:** Channel adapter interface prepared with safe "Pending Configuration" status.
4. **Door Hardware:** LOCK feature designated as upcoming future roadmap item.
