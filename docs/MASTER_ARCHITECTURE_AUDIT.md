# Master Architecture Audit
## Signature House Luxor — Integrated Hospitality Management Ecosystem

### 1. Executive Summary
This document establishes the verified architectural baseline of both Project A (Public Website + CMS) and Project B (Signature PMS). The objective is to unify these two discrete systems into a unified hospitality management platform where:
- The **Public Website** remains Native PHP + HTML5/CSS3/Vanilla JS with an upgraded, luxury visual design system and dynamic background architecture.
- The **Signature PMS** (React + TypeScript frontend, Native PHP backend, SQLite/PostgreSQL operational storage) acts as the single administrative pane of glass, embedding a dedicated **Website Management (CMS)** module.
- Server-to-server secure REST APIs bridge the two systems without exposing database credentials, maintaining strict separation of concerns and operational data integrity.

---

### 2. Project A (Website) Technical Baseline
- **Location:** `public_html WEBSITE/public_html`
- **Core Technology:** Native PHP 8.2 procedural modules (`inc/functions.php`, `inc/header.php`, `inc/footer.php`).
- **Database:** MySQL/MariaDB schema (`u923080573_signatureluxor`) with SQLite fallback (`inc/website.sqlite`).
- **Tables (12 verified):**
  - `apartments` (6 luxury unit types: Deluxe, Family, Nile View, Superior, Executive, Comfort).
  - `apartment_images` (photo galleries per unit).
  - `apartment_services` (amenity associations).
  - `services` (46 property/unit services).
  - `gallery` (15 categorized public media items).
  - `blog_posts` (4 published tourist/destination articles).
  - `bookings` (public website reservations).
  - `booking_status_history` (audit trail for booking status changes).
  - `contact_messages` (guest contact form submissions).
  - `faqs` (5 structured hospitality FAQs).
  - `admin_users` (legacy CMS operators with JSON permissions).
  - `site_settings` (46 configuration records for contact, branding, social channels, and maintenance mode).
- **Public Entry Points:** `index.php`, `apartments.php`, `apartment-details.php`, `booking.php`, `gallery.php`, `blog.php`, `faq.php`, `contact.php`, `sitemap.php`, `robots.txt`.
- **Legacy Admin:** `dashboard/` with RBAC, CSRF token validation, and login attempt rate-limiting.

---

### 3. Project B (Signature PMS) Technical Baseline
- **Location:** `frontend/` (React 19 + TypeScript + Vite + Tailwind CSS), `backend/` (Native PHP).
- **Core Technology:** Modular single-page application with centralized context (`AppContext`, `AiContext`).
- **Operational Data Model:**
  - 25 physical room units across 3 floors.
  - Live reservation engine with atomic double-booking prevention (`isDateRangeAvailable`).
  - Financial ledger (payments, expenses, multi-currency support EGP/USD).
  - Guest profiles, audit logging, and role-based permissions (`ADMIN`, `MANAGER`, `RECEPTIONIST`).
  - Groq/Qwen & Local AI Orchestrator (`SIGNATURE AI`) for operational intelligence and autonomous booking.

---

### 4. Key Architectural Decisions
1. **Single Source of Truth for Reservations:** The PMS operational engine is authoritative for reservations and availability. When a visitor books on the website, the request passes through the secure integration API into the PMS reservation pipeline.
2. **CMS Administration via PMS:** All website content editing (apartments, blog, gallery, services, settings, homepage hero, and appearance) will be orchestrated directly from the PMS UI via the new `website_management` module.
3. **Zero Frontend Secret Exposure:** Communication between the PMS frontend and the Website backend will route through authenticated server-to-server API endpoints using API keys stored in server environment variables.
4. **Preservation of Technology:** Public website remains 100% Native PHP with enhanced background layer CSS and responsive layout. No framework churn.
