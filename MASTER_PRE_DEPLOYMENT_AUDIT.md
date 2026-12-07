# SIGNATURE HOUSE LUXOR — MASTER PRE-DEPLOYMENT AUDIT

**Date:** 2026-12-06  
**Scope:** Read-Only Production-Readiness Audit (PMS Frontend, PMS Backend, Public Website, Hostinger Compatibility)

---

## A. Executive Summary

- **Overall Production Readiness:** **NOT READY** (Critical security & deployment blockers exist).
- **Most Critical Risks:**
  1. **Trusting Client-Supplied Auth Headers (`X-User-Id`, `X-User-Role`, `X-User-Permissions`)** without server-side token/session verification in `backend/public/index.php`.
  2. **Client-Side Authentication & Plaintext Passwords** stored in `frontend/src/context/AppContext.tsx` and browser `localStorage` (`shl_pms_users`).
  3. **Publicly Exposed Backup Archive** (`public_html WEBSITE/public_html/signaturehouseluxor_ssl_fixed_full.zip`, 4.78 MB) inside `public_html/`.
  4. **Overly Open CORS (`*`)** on `backend/public/index.php:6`.
- **Major Performance Issues:** Large `charts-vendor` bundle (486.78 kB) in `frontend/dist/assets/`, unindexed `reservations` overlap queries as data grows, and synchronous CSS generation via PHP (`assets/css/style.php`).
- **Deployment Blockers:** `backend/public/index.php:29-33` hardcodes `sqlite:` (`pms.sqlite`) instead of reading `.env` for PostgreSQL/MySQL; Hostinger shared hosting does not provide local PostgreSQL.

---

## B. Architecture Assessment

```mermaid
flowchart LR
    Guest["Public Guest Browser"] -->|"HTTP/HTTPS"| Web["Public Website (Native PHP 8.2 + HTML/CSS/JS)"]
    Web -->|"inc/pms-client.php (In-Process or HTTP)"| API["PMS Backend (backend/public/index.php)"]
    Admin["PMS Staff Browser"] -->|"React 19 + Vite SPA"| FE["PMS Frontend (frontend/dist)"]
    FE -->|"REST JSON (CORS *)"| API
    API -->|"PDO SQLite (Hardcoded)"| PMSDB[("backend/database/pms.sqlite")]
    Web -->|"PDO SQLite / MySQL"| WebDB[("inc/website.sqlite")]
```

---

## C. Security Findings

| Severity | Issue | Location | Impact | Remediation |
|---|---|---|---|---|
| **CRITICAL** | Unverified client identity headers (`X-User-Id`, `X-User-Role`, `X-User-Permissions`) | `backend/public/index.php:9, 463` | Any caller can spoof `X-User-Role: ADMIN` on API requests. | Issue signed JWT or PHP session tokens on `/api/v1/auth/login` and verify server-side on every protected route. |
| **CRITICAL** | Client-side auth & plaintext default passwords in `localStorage` | `frontend/src/context/AppContext.tsx:17,27,37`, `LoginPage.tsx:30`, `UsersPage.tsx:76` | Passwords exposed in JS bundle and browser storage. | Authenticate exclusively via `backend/public/index.php`, remove plaintext passwords from frontend, gate demo accounts behind `import.meta.env.DEV`. |
| **HIGH** | Wildcard CORS (`Access-Control-Allow-Origin: *`) | `backend/public/index.php:6` | Any external origin can issue cross-origin API calls. | Restrict origin to `https://signaturehouseluxor.com` and PMS domain. |
| **HIGH** | Publicly downloadable `.zip` archive in `public_html/` | `public_html WEBSITE/public_html/signaturehouseluxor_ssl_fixed_full.zip` | Exposes full site source/config if deployed to `public_html/`. | Remove `.zip` from `public_html/` before uploading to Hostinger. |
| **MEDIUM** | Plaintext password comparison fallback | `backend/public/index.php:96` | Weakens password storage guarantees. | Enforce `password_verify()` only. |
| **MEDIUM** | Unauthenticated `POST /api/v1/public/reservations` over HTTP | `backend/public/index.php` | Allows external spam/bot reservations if called directly. | Enforce `X-API-Key` validation on public channel endpoints. |

---

## D. Performance Findings (Measured)

- **Frontend Production Build (`npm run build`):**
  - `charts-vendor-XnXDtqTX.js`: **486.78 kB** (136.26 kB gzip)
  - `react-vendor-BD1V179O.js`: **246.30 kB** (78.57 kB gzip)
  - `index-nIKYAprn.js`: **128.55 kB** (38.70 kB gzip)
  - `index-BXmAOiD1.css`: **62.79 kB** (11.18 kB gzip)
  - Route-level `React.lazy` + `Suspense` is already active (e.g., `WebsiteManagementPage` 35.35 kB, `ReservationsPage` 35.10 kB).
- **Backend & DB:** `reservations(room_id, status, check_in_date, check_out_date)` lacks composite indexes; `style.php` executes PHP + DB settings query on CSS requests without long-lived `Cache-Control`.

---

## E. Scalability Findings

- **Concurrency:** `POST /api/v1/public/reservations` uses a DB transaction (`beginTransaction` / `commit`), which prevents basic overlap on SQLite, but under concurrent load on PostgreSQL/MySQL requires `SELECT ... FOR UPDATE` or row-level locking on `rooms`.
- **Sessions:** `safe_session_init()` in `public_html/inc/functions.php` uses local file storage (`inc/sessions/`), suitable for single-node Hostinger hosting, not multi-node horizontal scaling.

---

## F. SEO Findings (Public Website Only)

- **Technical SEO:** `robots.txt` is properly configured (`Disallow: /dashboard/`, `/inc/`), `sitemap.php` exists, canonical URLs and JSON-LD `LodgingBusiness` / `WebSite` / `BreadcrumbList` are generated in `inc/header.php` & `inc/seo.php`.
- **On-Page & Local SEO:** 5-language support (`en`, `ar`, `fr`, `de`, `zh`) with RTL (`dir="rtl"`) and Luxor location/map schema are implemented.
- **Improvement:** `<meta property="og:locale">` in `inc/header.php:47` is hardcoded to `en_US` instead of matching `current_lang()`.

---

## G. Hostinger Compatibility Matrix

| Component | Standard Hostinger Web Hosting | Notes / Blockers |
|---|---|---|
| **Public Website (`public_html/`)** | **Compatible** | PHP 8.2 + `.htaccess` + SQLite/MySQL supported. |
| **PMS Frontend (`frontend/dist/`)** | **Compatible** | Static SPA files; upload `dist/` contents to subdomain/folder. |
| **PMS Backend (`backend/`)** | **Compatible (with SQLite/MySQL)** | Currently hardcoded to SQLite (`pms.sqlite`). |
| **PostgreSQL** | **Not Supported Locally** | Standard Hostinger shared plans do not run local PostgreSQL; requires external managed PostgreSQL or Hostinger VPS, plus `.env` PDO wiring in `backend/public/index.php`. |

---

## H. Website & PMS Integration Findings

- `GET /api/v1/public/availability`, `POST /api/v1/public/reservations`, and `GET /api/v1/public/booking-status` are implemented in `backend/public/index.php`.
- `public_html/inc/pms-client.php` bridges `index.php`, `apartment-details.php`, and `booking.php` directly to the PMS reservation engine, generating `SHL-XXXXXX` references.

---

## I. Prioritized Remediation Roadmap

- **P0 (Critical Security):** Replace `X-User-*` header trust with server-verified session/JWT auth; remove plaintext passwords & demo logins in production; restrict CORS; delete `.zip` from `public_html/`.
- **P1 (Deployment Blockers):** Wire `backend/public/index.php` to read DB driver/credentials from `.env` (supporting MySQL/PostgreSQL/SQLite); configure `VITE_API_URL` for production.
- **P2 (Performance):** Add composite index on `reservations(room_id, check_in_date, check_out_date)`; enable static CSS caching for `style.php`.
- **P3 (SEO):** Make `og:locale` dynamic in `inc/header.php`.
- **P4 (Monitoring):** Add structured error logging and automated daily DB backups.

---

## J. Final Go-Live Assessment

**Decision: NOT READY FOR PRODUCTION**  
Critical authentication/authorization gaps (`X-User-*` header spoofing, client-side plaintext passwords, wildcard CORS) and the hardcoded SQLite connection in `backend/public/index.php` must be resolved before deploying to production.
