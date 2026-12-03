# SIGNATURE HOUSE LUXOR — WEBSITE RESTRUCTURING AUDIT
**Date:** 2026-11-30  
**Status:** Complete Forensic Assessment  
**Target Systems:** Public Website (`public_html WEBSITE/public_html`) & PMS Backend (`backend/`)

---

## 1. Executive Summary

This restructuring audit establishes the authoritative baseline of all public website components, directory assets, databases, dependency pathways, and integrations with the Signature House PMS.

The goal is to consolidate administrative control into the central PMS (React + PHP backend), preserve the visual identity and lightweight nature of the native PHP public website (HTML5, CSS3, Vanilla JS), connect real-time booking availability and reservations directly to the PMS engine (`AvailabilityService`), and safely decommission the isolated legacy website dashboard without data loss.

---

## 2. Directory & Component Inventory

### 2.1 Public Website Inventory (`public_html WEBSITE/public_html`)

| Path / File | Purpose | Current Stack | Retain / Modify / Decommission |
|---|---|---|---|
| `index.php` | Main landing page, hero search, highlights | Native PHP, HTML5, Vanilla JS | **Modify**: integrate PMS booking modal & live inventory |
| `apartments.php` | Accommodations listing | Native PHP, HTML5 | **Preserve**: renders marketing listings cleanly |
| `apartment-details.php` | Individual apartment view + booking request | Native PHP, Flatpickr | **Modify**: replace local insert with PMS client submission |
| `booking.php` | Dedicated booking engine page | Native PHP, Step-by-step wizard | **Modify**: direct PMS availability & reservation bridge |
| `gallery.php`, `blog.php`, `faq.php`, `contact.php` | Marketing content pages | Native PHP, HTML5 | **Preserve**: retain responsive styling and CMS rendering |
| `inc/config.php` | Database credentials & site constants | Native PHP | **Modify**: add PMS API base URL & website API key |
| `inc/functions.php` | Core helpers, session init, URL generator | Native PHP | **Modify**: hardened session init, portable dynamic URLs |
| `inc/db.php` | Local SQLite/MySQL PDO connection | PDO | **Modify**: fallback mechanism & website content store |
| `inc/booking-requests.php` | Legacy booking insertion logic | Native PHP PDO | **Replace**: with `inc/pms-client.php` |
| `inc/pms-client.php` | Dedicated PMS REST API integration client | Native PHP cURL/Stream | **New Component**: connects website to PMS API |
| `assets/css/style.php` | Core stylesheet with dynamic CSS variables | PHP / CSS3 | **Preserve**: complete responsive styling |
| `dashboard/` | Legacy admin panel (CMS / bookings) | Native PHP + SQLite | **Decommission**: replaced by PMS Website Management |

### 2.2 PMS Inventory (`backend/` & `frontend/`)

| Path / File | Purpose | Current State | Required Work |
|---|---|---|---|
| `backend/public/index.php` | PMS API router & dispatcher | Active (Endpoints registered) | Add `POST /api/v1/public/reservations` & `GET /api/v1/public/booking-status` |
| `backend/app/Services/AvailabilityService.php` | ACID reservation & room availability engine | Operational | Connect to public reservation endpoint with idempotency |
| `backend/database/migration.php` | SQLite/PostgreSQL schema definitions | Operational | Add `website_pages`, `website_sections`, `website_media` tables |
| `frontend/src/pages/WebsiteManagementPage.tsx` | CMS UI inside React PMS | Missing | Create unified 8-tab CMS management page |
| `frontend/src/components/Sidebar.tsx` | Navigation sidebar | Active | Add Website Management item with `Globe` icon |
| `frontend/src/pages/ChannelsPage.tsx` | Booking channels management | Active | Link website status & API credentials |

---

## 3. Dependency Mapping

```
[Public Guest]
       |
       v
[Public Website: index.php / booking.php / apartment-details.php]
       |
       +---> [inc/pms-client.php] (Server-to-Server REST Client)
                   |
                   | (HTTP POST / GET with X-API-Key: shl_live_sec_...)
                   v
       [PMS Backend: backend/public/index.php]
                   |
                   +---> [AvailabilityService.php] (ACID Overlap Lock & Real Rooms)
                   |            |
                   |            v
                   |     [PMS DB: pms.sqlite / PostgreSQL]
                   |     (reservations, physical rooms r_101..r_308, guests)
                   |
                   +---> [WebsiteContentService / API]
                                |
                                v
                         [Website CMS Tables]
                         (pages, sections, media, site settings)
```

---

## 4. Architectural Decisions & Guardrails

1. **PMS as Single Source of Truth**:
   - Room rates, dates, inventory, physical allocations, and confirmation references reside exclusively in the PMS database.
   - The public website does not store parallel reservation truth.
2. **Preserve Approved Visual Design**:
   - No framework conversion (no React, Next.js, or Tailwind on public website).
   - Keep Native PHP, HTML5, responsive CSS3, and lightweight Vanilla JS.
3. **Fail-Safe & Idempotent API**:
   - All booking requests generate an idempotency key (`uuid` / `csrf_token`) to prevent accidental duplicate reservations on network retries.
4. **Clean Decommissioning**:
   - `public_html/dashboard/` will be safely archived to `backend/storage/backups/legacy_dashboard_backup/` and replaced with an automatic redirection to the PMS or a secure maintenance response.
