# SIGNATURE HOUSE LUXOR — PHP SESSION REMEDIATION PLAN

**Document Version:** 1.0.0  
**Status:** PROPOSED (Pending Review & Approval — Zero Implementation Applied)  
**Target Codebase:** Signature House Luxor (`public_html WEBSITE/public_html`)  
**Scope:** Architectural Remediation, Security Hardening, and Stabilization of Public Website PHP Sessions  

---

## 1. VERIFIED FINDINGS

Following an inspection of the current source code, every finding from the initial audit was re-evaluated against the actual codebase.

### Verification Status Table

| Item | Finding Description | Target Location | Code State | Verification Status |
|---|---|---|---|---|
| **V-01** | Unconditional session start on include | `inc/functions.php:33` | `safe_session_init();` runs directly on line 33 on every require | **VERIFIED** |
| **V-02** | Premature `session_write_close()` in maintenance mode | `inc/maintenance.php:48, 53` | Runs *only* when `setting('under_construction_enabled') === '1'`. When active, it closes the session prematurely during `functions.php` load | **VERIFIED & REFINED** |
| **V-03** | Admin session name override failure | `dashboard/auth.php:4-7` | `session_name(ADMIN_SESSION_NAME)` is blocked because `functions.php` initializes `sh_public_booking` prior to `auth.php` line 5 | **VERIFIED** |
| **V-04** | REST API session pollution | `api/v1/index.php:9` | Requires `functions.php`, creating unnecessary session locks and `Set-Cookie` headers on stateless REST endpoints | **VERIFIED** |
| **V-05** | Redundant initialization in public pages | `index.php:5`, `booking.php:12`, `apartment-details.php:5` | Redundant `safe_session_init('sh_public_booking')` after `functions.php` already invoked it | **VERIFIED** |
| **V-06** | Insecure session cookie defaults | `inc/functions.php:4-30` | `session_set_cookie_params()` is omitted; cookies default to `HttpOnly=false`, `Secure=false`, `SameSite=""` | **VERIFIED** |
| **V-07** | Absence of session ID rotation on submission | `booking.php`, `index.php`, `apartment-details.php` | Regenerates CSRF tokens (`bin2hex(...)`) upon submission, but does not rotate session IDs via `session_regenerate_id(true)` | **VERIFIED** |
| **V-08** | Third-party Responsive Filemanager session dependencies | `dashboard/tinymce/filemanager/*` | Uses custom `$_SESSION['RF']` keys and unmanaged `session_start()` calls; bound exclusively to the legacy dashboard | **VERIFIED** |

---

## 2. CORRECTED ROOT CAUSE ANALYSIS

### The `backend/tmp` Fatal Warning
- **Original Incident:** The PHP built-in web server was executed with CLI parameter `-d session.save_path='.../backend/tmp'`. Because `backend/tmp` did not physically exist at process launch time, PHP attempted an `open()` syscall on `.../backend/tmp/sess_...` which threw `ENOENT (2)`.
- **Contributing Environment Factor:** `display_errors` was active (`1`), dumping warning text into standard HTML output before `<!doctype html>`, throwing the browser into Quirks Mode and corrupting CSS header rendering.
- **Why the Emergency Fix Was Suboptimal:**
  - `functions.php` introduced an automatic fallback to `inc/sessions` or `sys_get_temp_dir()`, which mitigated the crash.
  - However, placing `safe_session_init()` unconditionally in global scope (`functions.php:33`) caused collateral issues:
    1. It polluted stateless API requests (`/api/v1/`).
    2. It prematurely initialized sessions before `dashboard/auth.php` could select `ADMIN_SESSION_NAME`.
    3. It executed before cookie security parameters could be applied.

---

## 3. PROPOSED ARCHITECTURE

### Design Principles
1. **Stateless APIs Remain Stateless:** REST API requests (`/api/v1/*`) and CLI scripts must never touch PHP sessions.
2. **Context-Aware Session Naming:** Public website operations use a single, dedicated session name (`sh_public_session`). Legacy dashboard operations (while they exist) use `sh_admin_session`.
3. **Guaranteed Writable, Standard Storage:** The session storage handler must prioritize system-managed temporary storage, falling back to a self-healing, protected local directory (`public_html/inc/sessions`) only if system storage is inaccessible.
4. **Zero Premature Write-Closures:** Active sessions must remain writable throughout the entire request execution life cycle until PHP automatically commits them on script shutdown or when explicit redirects are triggered.

### Target Architecture Diagram

```
                             HTTP Request
                                  │
                  ┌───────────────┴───────────────┐
                  ▼                               ▼
       [/api/v1/* or CLI SAPI]           [Public HTML Web Pages]
                  │                               │
       Does NOT Start Session          functions.php Loaded
       No Cookies Emitted                         │
       Zero Session Locks                         ▼
                                       safe_session_init()
                                                  │
                  ┌───────────────────────────────┴───────────────────────────────┐
                  ▼                                                               ▼
        [Security Attributes]                                          [Storage Resolution]
   - HttpOnly: true                                               - Primary: ini_get('session.save_path')
   - Secure: HTTPS-only                                           - Fallback 1: sys_get_temp_dir()
   - SameSite: Lax                                                - Fallback 2: inc/sessions (auto-created)
   - Name: sh_public_session
                  │
                  ▼
         Session Active & Writable Throughout Request
                  │
                  ├───────────────────────────────┬───────────────────────────────┐
                  ▼                               ▼                               ▼
          [CSRF Protection]               [Flash Messages]              [Language (i18n)]
       bin2hex(random_bytes(32))       home_booking_flash             $_SESSION['site_lang']
       Validated via hash_equals       Persisted across redirect      (en, ar, fr, de, zh)
```

---

## 4. FILE-BY-FILE CHANGE PLAN

*Note: All proposed changes below are specifications only. Zero edits have been performed.*

### 4.1. `public_html/inc/functions.php`
- **Target Lines:** 1–34
- **Proposed Action:**
  1. Remove unconditional `safe_session_init();` execution from line 33.
  2. Enhance `safe_session_init()` to:
     - Check `PHP_SAPI !== 'cli'`.
     - Check that the current URI does not match `/api/v1/`.
     - Execute `session_set_cookie_params()` with security options before `session_start()`.
     - Standardize session name parameter (default: `sh_public_session`).
- **Expected Impact:** Eliminates API session overhead, ensures secure cookie flags on all public sessions, and prevents naming collisions.

### 4.2. `public_html/inc/maintenance.php`
- **Target Lines:** 31–55
- **Proposed Action:**
  1. Remove `session_write_close()` from line 48 (inside the admin preview approval block).
  2. Keep `session_write_close()` on line 53 *only* before `http_response_code(503)` and `exit`.
- **Expected Impact:** When an administrator previews the site during maintenance mode, the session remains active and writable, preventing CSRF or flash message failures.

### 4.3. `public_html/inc/i18n.php`
- **Target Lines:** 4–8
- **Proposed Action:**
  1. Ensure `safe_session_init()` is called only if `session_status() === PHP_SESSION_NONE`.
  2. Retain session persistence for `$_SESSION['site_lang']`.
- **Expected Impact:** Language preference continues to persist smoothly across all pages without triggering redundant session calls.

### 4.4. `public_html/index.php`, `booking.php`, `apartment-details.php`
- **Target Lines:** Top-level session invocations
- **Proposed Action:**
  1. Retain explicit `safe_session_init('sh_public_session');` at the top of each page controller.
  2. Add `session_regenerate_id(true);` upon successful booking form validation immediately prior to committing the booking record.
- **Expected Impact:** Guarantees session availability specifically on pages that require CSRF and flash messaging, while rotating session IDs to mitigate session fixation.

### 4.5. `public_html/dashboard/auth.php` (Legacy Phase)
- **Target Lines:** 1–8
- **Proposed Action:**
  1. Set `session_name(ADMIN_SESSION_NAME);` *before* any inclusion of `functions.php`, or pass `ADMIN_SESSION_NAME` into `safe_session_init(ADMIN_SESSION_NAME)`.
- **Expected Impact:** Restores true isolation between public cookies and admin panel cookies while the dashboard remains temporarily active.

---

## 5. SECURITY IMPROVEMENTS

| Security Domain | Current State | Proposed Standard | Mitigation |
|---|---|---|---|
| **Cookie Flags** | `HttpOnly` missing, `Secure` missing, `SameSite` empty | `httponly => true`, `secure => is_https()`, `samesite => 'Lax'` | Prevents XSS token theft and MitM cookie snooping |
| **Session Fixation** | ID not rotated on booking completion | `session_regenerate_id(true)` called upon booking submission | Prevents attackers from pre-seeding session IDs for victims |
| **Strict Mode** | `session.use_strict_mode = 0` (PHP default) | `ini_set('session.use_strict_mode', '1')` in `safe_session_init()` | Rejects uninitialized, attacker-supplied session identifiers |
| **CSRF Validation** | Active via `bin2hex(random_bytes(32))` and `hash_equals` | Maintained without alteration | Preserves cryptographically sound form validation |
| **Error Exposure** | `display_errors` displayed raw paths | Ensure production runtime has `display_errors = 0` | Prevents filesystem path disclosure |

---

## 6. DASHBOARD REMOVAL IMPACT

The planned architectural transition removes the legacy website dashboard in favor of the central Signature House PMS.

### Obsolete Components (Marked for Elimination)
1. **`public_html/dashboard/auth.php` & `login.php` & `logout.php`:**
   - Entire admin session lifecycle (`signature_house_luxor_admin`, `$_SESSION['admin_user']`, `$_SESSION['admin_flash']`) can be safely decommissioned once CMS operations transition to PMS API.
2. **Third-Party Responsive Filemanager (`dashboard/tinymce/filemanager/`):**
   - Eliminates all legacy `$_SESSION['RF']` session variables (`verify`, `language`, `fldr`, `subfolder`, `clipboard`).
   - Removes standalone `session_start()` in `filemanager/config/config.php` and `UploadHandler.php`.
3. **Maintenance Mode Admin Preview Dependency:**
   - In `inc/maintenance.php`, checking `$_SESSION['admin_user']` will no longer be necessary. Maintenance mode state can be toggled via PMS API through `site_settings`.

### Retained Public Components (Must Remain Active)
- Public booking CSRF token (`$_SESSION['public_booking_csrf']`).
- Public booking anti-spam rate limiting (`$_SESSION['last_booking_hash']`, `$_SESSION['last_booking_time']`).
- Booking confirmation flash messaging (`$_SESSION['booking_flash_message']`, `$_SESSION['home_booking_flash']`).
- Visitor language preference (`$_SESSION['site_lang']`).

---

## 7. REGRESSION TEST MATRIX

| Test ID | Test Scenario | Execution Method | Expected Result |
|---|---|---|---|
| **REG-01** | Homepage Load | `GET /` | Returns `HTTP 200`, session initialized with name `sh_public_session`, valid CSRF input in modal |
| **REG-02** | Dedicated Booking Page | `GET /booking/` | Returns `HTTP 200`, session active, valid hidden CSRF field |
| **REG-03** | CSRF Form Validation | `POST /booking/` (with invalid token) | Form rejected with `419` or validation error, zero database writes |
| **REG-04** | Valid Booking Submission | `POST /booking/` (valid fields & CSRF) | Booking inserted, session ID rotated, flash message saved, 302 redirect |
| **REG-05** | Flash Message Persistence | Follow redirect to `/booking/?success=1` | Flash banner renders booking request ID; reloading clears message |
| **REG-06** | Rate Limiting Cooldown | Immediate resubmission of same form | Duplicate submission blocked by `last_booking_hash` within 300s window |
| **REG-07** | Language Switching | `GET /?lang=ar` then `GET /booking/` | Language remains `ar` across requests via `$_SESSION['site_lang']` |
| **REG-08** | Browser Cookie Attributes | Inspect `Set-Cookie` header | Contains `HttpOnly; SameSite=Lax` (and `Secure` if served via HTTPS) |
| **REG-09** | Maintenance Preview State | Enable maintenance mode, test admin preview | Admin preview renders correctly without terminating session for subsequent requests |
| **REG-10** | REST API Statelessness | `GET /api/v1/health` | Returns `HTTP 200 JSON`, **no** `Set-Cookie` header present |
| **REG-11** | Portable Storage Fallback | Test on environment where `session.save_path` is unconfigured | Session handler seamlessly creates and writes to `inc/sessions/` |

---

## 8. IMPLEMENTATION SEQUENCE

When approved for execution, remediation should follow this strict order:

```
Step 1: Backup Target Files
   └── Create timestamped copies of functions.php, maintenance.php, and booking controllers.

Step 2: Update safe_session_init() in inc/functions.php
   └── Add cookie security flags, exclude CLI/API, remove unconditional line-33 invocation.

Step 3: Refactor inc/maintenance.php
   └── Remove premature session_write_close() call in admin preview pathway.

Step 4: Update Public Controllers (index.php, booking.php, apartment-details.php)
   └── Ensure explicit safe_session_init() and session ID regeneration on successful POST.

Step 5: Execute Regression Suite (REG-01 through REG-11)
   └── Verify all test cases pass locally under PHP built-in server and Apache/XAMPP.

Step 6: Decommission Legacy Dashboard Sessions (When CMS moves to PMS)
   └── Remove dashboard/auth.php and Filemanager session hooks.
```

---

## 9. ROLLBACK STRATEGY

- Every target file will have a `.bak` copy created prior to editing.
- If any session failure or regression occurs during testing:
  1. Revert `functions.php` and `maintenance.php` from backup copies immediately.
  2. Restart the local PHP web server.
  3. Purge test session files in `public_html/inc/sessions/`.
  4. Verify homepage renders without errors.

---

## 10. RISKS AND UNRESOLVED QUESTIONS

1. **Hostinger Environment Validation:**
   - *Risk:* Hostinger's production LiteSpeed server may have custom session garbage collection rules or enforce specific session paths outside web roots.
   - *Resolution:* The proposed storage hierarchy checks `ini_get('session.save_path')` first, ensuring that if Hostinger provides a pre-configured storage path, it will be used automatically.
2. **Dashboard Phase-out Timeline:**
   - *Question:* Should dashboard session isolation be hardened immediately (Step 4.5), or will dashboard removal occur in the very next deployment step?
   - *Recommendation:* If the dashboard is being decommissioned in the immediate transformation phase, skip maintaining dual session names and remove the dashboard outright.

---
*End of Technical Remediation Plan.*
