# FULL PHP SESSION FORENSIC AUDIT REPORT — SIGNATURE HOUSE LUXOR

**Date of Investigation:** November 30, 2026  
**Auditor Roles:** Senior PHP Backend Engineer, Software Architect, Application Security Auditor, Debugging Specialist  
**Investigation Mode:** Strict Read-Only Forensic Audit  
**Target Codebase:** Signature House Luxor (`public_html WEBSITE/public_html` & `backend`)

---

## 1. EXECUTIVE SUMMARY

A forensic investigation of the PHP session architecture across the Signature House Luxor ecosystem was conducted to evaluate session management, persistence, security, and the root causes of recent runtime failures.

### Key Discoveries:
1. **Scope of PHP Session Use:** PHP native sessions are exclusively utilized within the public website and legacy dashboard (`public_html WEBSITE/public_html`). The PMS backend (`backend/`) is a stateless REST API that does not utilize PHP native sessions.
2. **Root Cause of the `backend/tmp` Fatal Warnings:**
   - The fatal warnings observed in user runtime logs (`session_start(): open(.../backend/tmp/sess_..., O_RDWR) failed: No such file or directory`) were directly caused by starting the local PHP server with a non-existent or misconfigured path (`-d session.save_path='.../backend/tmp'`) without verifying directory existence or filesystem permissions prior to invoking `session_start()`.
   - On Windows environments, path handling, backslash escaping, and permission inheritance compounded this failure, resulting in PHP emitting uncatchable level-2 E_WARNING messages directly into standard HTML output before `<!doctype html>`, which broke browser document rendering and layout modes.
3. **Session Name and Cookie Collision Flaw:**
   - `public_html/inc/functions.php` (line 33) calls `safe_session_init('sh_public_booking')` unconditionally upon every inclusion.
   - When administrative files (e.g., `dashboard/auth.php`) or public maintenance checks (`inc/maintenance.php`) include `functions.php`, a session is already active under the name `sh_public_booking`.
   - Consequently, attempts in `dashboard/auth.php` and `inc/maintenance.php` to set `session_name(ADMIN_SESSION_NAME)` (configured as `signature_house_luxor_admin`) fail silently because PHP ignores `session_name()` when a session is already active. This leads to accidental session sharing between public booking operations and admin authentication.
4. **Premature Session Closure Bug:**
   - In `inc/maintenance.php` (lines 48 & 53), `session_write_close()` is executed inside `maintenance_check_access()` during the initial include in `functions.php`.
   - As a result, any subsequent code attempting to modify `$_SESSION` on pages that include `functions.php` writes only to the in-memory array; these modifications are never committed to disk unless another `session_start()` is explicitly called.
5. **Security Posture:**
   - Public booking forms implement cryptographically strong CSRF tokens (`bin2hex(random_bytes(32))`) and timing-safe comparisons (`hash_equals`).
   - Admin authentication regenerates session IDs upon login (`session_regenerate_id(true)` in `dashboard/login.php`), preventing fixation attacks.
   - However, basic cookie attributes (`HttpOnly`, `Secure`, `SameSite`) are not consistently enforced via `session_set_cookie_params()`, relying on default server `php.ini` directives.

---

## 2. PROJECT SESSION ARCHITECTURE

The repository contains two distinct applications:

```
┌────────────────────────────────────────────────────────────────────────┐
│                   SIGNATURE HOUSE LUXOR ECOSYSTEM                      │
└────────────────────────────────────────────────────────────────────────┘
          │                                              │
          ▼                                              ▼
┌──────────────────────────────────┐   ┌─────────────────────────────────┐
│     PROJECT A: PUBLIC WEBSITE    │   │      PROJECT B: SIGNATURE PMS   │
│     & LEGACY CMS (public_html)   │   │         (backend + frontend)    │
│  - Native PHP, HTML5, CSS3, JS   │   │  - Backend: Native PHP REST API │
│  - Sessions: HEAVILY USED        │   │  - Frontend: React + TypeScript │
│    * Public CSRF                 │   │  - Database: PostgreSQL/SQLite  │
│    * Language Selection          │   │  - Sessions: NONE (Stateless)   │
│    * Rate Limiting               │   │    * API Keys                   │
│    * Admin Authentication        │   │    * Bearer Tokens              │
│    * Filemanager Auth Guard      │   │                                 │
└──────────────────────────────────┘   └─────────────────────────────────┘
```

### High-Level Session Workflow (Public Website)
1. Request arrives at `index.php`, `booking.php`, `apartment-details.php`, or any dashboard page.
2. `functions.php` is loaded.
3. `safe_session_init()` validates whether `session.save_path` is writable; if invalid, it falls back to `inc/sessions` or `sys_get_temp_dir()`.
4. `session_start()` is invoked under name `sh_public_booking`.
5. `i18n.php` checks/sets `$_SESSION['site_lang']`.
6. `maintenance.php` checks if the site is in construction mode and attempts to inspect `$_SESSION['admin_user']`.
7. Page controller executes business logic, reading/writing CSRF tokens and flash messages.

---

## 3. COMPLETE SESSION INITIALIZATION INVENTORY

| # | File Path | Line(s) | Function / Mechanism | Context & Trigger | Output State |
|---|-----------|---------|----------------------|-------------------|--------------|
| 1 | `public_html/inc/functions.php` | 4–30 | `safe_session_init(string $name)` | Core session initializer with fallback storage checking | Before output |
| 2 | `public_html/inc/functions.php` | 33 | `safe_session_init();` | Unconditional execution on file include | Before output |
| 3 | `public_html/inc/i18n.php` | 4–8 | `safe_session_init()` fallback to `@session_start()` | Language engine bootstrap | Before output |
| 4 | `public_html/inc/maintenance.php` | 32–35 | `session_name(ADMIN_SESSION_NAME); session_start();` | Maintenance access check | Before output |
| 5 | `public_html/dashboard/auth.php` | 4–7 | `session_name(ADMIN_SESSION_NAME); session_start();` | Admin dashboard authentication gate | Before output |
| 6 | `public_html/dashboard/tinymce/filemanager/config/config.php` | 5–7 | `if (session_id() == '') { session_start(); }` | Responsive Filemanager config | Before output |
| 7 | `public_html/dashboard/tinymce/filemanager/UploadHandler.php` | 243 | `@session_start(); return session_id();` | File upload handler chunking | Before output |
| 8 | `public_html/index.php` | 5 | `safe_session_init('sh_public_booking');` | Public homepage booking flow | Before output |
| 9 | `public_html/booking.php` | 12 | `safe_session_init('sh_public_booking');` | Public reservation booking page | Before output |
| 10 | `public_html/apartment-details.php` | 5 | `safe_session_init('sh_public_booking');` | Apartment detail inquiry form | Before output |

### Findings on Initialization:
- **Redundant Invocations:** `functions.php` executes `safe_session_init()` at line 33. When `index.php`, `booking.php`, or `apartment-details.php` include `functions.php`, the session is already active before their explicit `safe_session_init('sh_public_booking')` is reached.
- **Suppression Operator Usage:** `@session_start()` and `@session_save_path()` are used in `functions.php` (lines 18, 20, 26, 28) and `i18n.php` (line 7). While this suppresses runtime error messages from breaking headers, it masks underlying filesystem failures unless explicitly logged.

---

## 4. SESSION STORAGE FORENSICS

### Storage Locations Evaluated:

| Location | Path | Exists on Disk? | Writable by PHP? | Active in Code? | Active at Runtime? |
|---|---|---|---|---|---|
| **Local Inc Sessions** | `public_html/inc/sessions` | **YES** | **YES** | **YES** (via `functions.php`) | Configured fallback |
| **Backend Tmp** | `backend/tmp` | **YES** | **YES** | **NO** (CLI flag only) | Used previously when passed via `-d` |
| **Backend Sessions** | `backend/sessions` | **NO** | N/A | **NO** | Never referenced |
| **System Temp Dir** | `C:\Users\...\AppData\Local\Temp` | **YES** | **YES** | **YES** (secondary fallback) | Active when path invalid |
| **XAMPP Default Temp**| `D:\xampp\tmp` | **YES** | **YES** | Default `php.ini` | Default CLI/Web fallback |

### Forensic Verification of Storage Properties:
1. `public_html/inc/sessions` exists and is protected from HTTP direct access by `public_html/inc/.htaccess` (`Require all denied`). Permissions allow read/write by the PHP execution user.
2. `backend/tmp` exists on disk. A session file (`sess_dqngahj4pd2jatquq0qolbdnsc`) was created there during previous CLI server execution with the `-d session.save_path` switch.
3. Neither Linux-specific hardcoded paths (e.g., `/var/lib/php/sessions`) nor hardcoded absolute Windows paths exist in the application source code. All paths are resolved dynamically via `__DIR__` or PHP INI settings.

---

## 5. EXACT WARNING ROOT CAUSE INVESTIGATION

### The Observed Warning:
```text
Warning: session_start(): open(c:\Users\mohamed_nor\OneDrive\Desktop\Signature Guest House\backend\tmp\sess_dq0l805lcgn50r1f33553uj9e2, O_RDWR) failed: No such file or directory (2) in C:\Users\mohamed_nor\OneDrive\Desktop\Signature Guest House\public_html WEBSITE\public_html\index.php on line 7

Warning: session_start(): Failed to read session data: files (path: c:\Users\mohamed_nor\OneDrive\Desktop\Signature Guest House\backend\tmp) in C:\Users\mohamed_nor\OneDrive\Desktop\Signature Guest House\public_html WEBSITE\public_html\index.php on line 7
```

### Forensic Analysis & Evidence:
1. **Hypothesis 1: `session.save_path` CLI Parameter Injection (CONFIRMED):**
   - The PHP built-in development server process (Task ID `task-3110`) was launched using the following command string:
     `php -S 127.0.0.1:8080 -t 'public_html WEBSITE\public_html' -d session.save_path='c:\Users\mohamed_nor\OneDrive\Desktop\Signature Guest House\backend\tmp'`
   - At the time this process was initiated, the directory `backend\tmp` **did not physically exist on disk**.
   - When a browser requested `index.php`, PHP read the `session.save_path` override directive from the process environment (`backend\tmp`).
   - PHP's default file session handler attempted an `open()` system call with `O_RDWR` on `backend\tmp\sess_dq0l805lcgn50r1f33553uj9e2`.
   - The OS returned errno `2` (`ENOENT`: No such file or directory).

2. **Hypothesis 2: Line 7 Execution Before Validation (CONFIRMED):**
   - In the prior version of `public_html/index.php`, line 7 contained an unvalidated `session_start()`:
     ```php
     if (session_status() === PHP_SESSION_NONE) {
         session_name('sh_public_booking');
         session_start(); // Line 7 before refactoring
     }
     ```
   - Because `functions.php` had not yet implemented `safe_session_init()`, no pre-flight verification of `session_save_path()` was performed prior to executing `session_start()`.

3. **Hypothesis 3: Windows Backslash / Tab Character Parsing (SECONDARY CONTRIBUTING FACTOR):**
   - When passing `backend\tmp` in shell arguments without strict quotes, Windows shells often escape `\t` into a literal horizontal tab (`\x09`). If parsed as `backend<TAB>mp`, the path fails to resolve.

---

## 6. COMPLETE `$_SESSION` USAGE INVENTORY

| File Path | Line | Key | Type | Purpose | Behavior if Session Unavailable |
|---|---|---|---|---|---|
| `public_html/index.php` | 7, 8, 35, 98, 1549 | `public_booking_csrf` | String (Hex) | CSRF prevention for homepage booking modal | Booking submission fails validation (`419`) |
| `public_html/index.php` | 11, 12, 99 | `home_booking_flash` | String | Flash notification of successful reservation | User receives no visual success message |
| `public_html/index.php` | 76, 96 | `last_booking_hash` | String (SHA256) | Duplicate submission prevention | Rate limiting bypassed |
| `public_html/index.php` | 77, 97 | `last_booking_time` | Integer (Timestamp) | Rate limiting (300s window) | Rate limiting bypassed |
| `public_html/booking.php` | 14, 15, 376, 467, 1014 | `public_booking_csrf` | String (Hex) | CSRF prevention on dedicated booking form | Form rejected with token mismatch |
| `public_html/booking.php` | 356, 510 | `booking_flash_success` | Boolean | Flash status flag for reservation form | User sees no confirmation banner |
| `public_html/booking.php` | 357, 511 | `booking_flash_message` | String | Flash message text with Booking ID | Booking ID not displayed on redirect |
| `public_html/booking.php` | 447, 465 | `last_booking_hash` | String (SHA256) | Spam / rapid submission prevention | Anti-spam restriction fails open |
| `public_html/booking.php` | 448, 466 | `last_booking_time` | Integer (Timestamp) | 5-minute cooldown timer | Cooldown timer fails open |
| `public_html/apartment-details.php` | 7, 8, 34, 107, 324 | `public_booking_csrf` | String (Hex) | CSRF prevention on unit detail page | Reservation fails CSRF verification |
| `public_html/apartment-details.php` | 28, 29, 108 | `apartment_booking_flash` | String | Flash message text for apartment booking | No confirmation message shown |
| `public_html/apartment-details.php` | 85, 105 | `last_booking_hash` | String (SHA256) | Anti-spam hash check | Anti-spam bypassed |
| `public_html/apartment-details.php` | 86, 106 | `last_booking_time` | Integer (Timestamp) | Anti-spam timestamp check | Anti-spam bypassed |
| `public_html/inc/i18n.php` | 64, 71, 72, 75 | `site_lang` | String (`en`,`ar`,`fr`,`de`,`zh`) | Active user language code | Falls back to default (`en`) or cookie |
| `public_html/inc/maintenance.php` | 37 | `admin_user` | Array | Checks admin login for maintenance preview | Admin locked out of preview mode |
| `public_html/dashboard/auth.php` | 11 | `admin_user` | Array (User Record) | Tracks authenticated administrator state | Redirected to login page (`/dashboard/login/`) |
| `public_html/dashboard/auth.php` | 59, 60, 63, 68 | `csrf` | String (Hex) | Admin panel CSRF protection token | Form submission rejected (`419 Invalid request token`) |
| `public_html/dashboard/auth.php` | 76, 84, 85 | `admin_flash` | Array of Objects | Admin UI toast notifications | Notifications not displayed |
| `public_html/dashboard/login.php` | 34 | `admin_user` | Array | Writes authenticated credentials on login | User cannot establish admin session |
| `public_html/dashboard/tinymce/.../auth-guard.php`| 26 | `admin_user` | Array | Unsets admin session if user deleted/inactive | Security invalidation bypassed |
| `public_html/dashboard/tinymce/.../config.php` | 347 | `RF['VIEW']` | String | Responsive Filemanager view preference | UI resets to default view |
| `public_html/dashboard/tinymce/.../utils.php` | 5, 21 | `RF['verify']` | String | Validates filemanager iframe legitimacy | Filemanager denies access |
| `public_html/dashboard/tinymce/.../dialog.php` | 23–235 | `RF['language']`, `fldr`, `subfolder`, `sort_by` | Mixed | Filemanager browsing state & folder navigation | Filemanager resets to root folder |

---

## 7. SESSION NAME AND ISOLATION ANALYSIS

### Configured Session Identifiers:
1. **Public Site Session:** `sh_public_booking` (set in `safe_session_init()`, `index.php`, `booking.php`, `apartment-details.php`).
2. **Admin Panel Session:** `signature_house_luxor_admin` (defined as constant `ADMIN_SESSION_NAME` in `inc/config.php` line 10, referenced in `dashboard/auth.php` and `inc/maintenance.php`).
3. **Default Fallback Session:** `PHPSESSID` (standard PHP INI default).

### Isolation Analysis & Cookie Collisions:
- **Flaw Identified:** When a user visits the admin panel (`/dashboard/`), `dashboard/auth.php` includes `inc/functions.php`. Because `functions.php` immediately calls `safe_session_init('sh_public_booking')`, the session cookie emitted to the browser is named **`sh_public_booking`**, NOT `signature_house_luxor_admin`.
- **Impact:**
  - The admin login data `$_SESSION['admin_user']` is stored inside the `sh_public_booking` session file.
  - If the user later visits `inc/maintenance.php`, `maintenance.php` looks for `ADMIN_SESSION_NAME` (`signature_house_luxor_admin`), but because a session is already active under `sh_public_booking`, it reads from the active session. This creates an unmanaged dependency between public sessions and administrative privileges.
  - Session cookie parameters (`path`, `domain`, `secure`, `httponly`) are not scoped to `/dashboard/`. Both admin and public cookies share the root path (`/`).

---

## 8. SESSION SECURITY AUDIT

| Finding ID | Severity | Area | Technical Description | Evidence |
|---|---|---|---|---|
| **SEC-01** | **MEDIUM** | Cookie Flags | Missing explicit `HttpOnly`, `Secure`, and `SameSite` flags on session cookies. | `session_set_cookie_params()` is never called in `safe_session_init()` or `auth.php`. Runtime shows `session.cookie_httponly = ""` and `session.cookie_secure = 0`. |
| **SEC-02** | **MEDIUM** | Session Isolation | Dashboard and Public site share the same session namespace (`sh_public_booking`) due to execution order in `functions.php`. | `functions.php:33` starts session before `dashboard/auth.php:5` can apply `ADMIN_SESSION_NAME`. |
| **SEC-03** | **LOW** | Fixation Protection | Public booking pages do not rotate session IDs after booking creation; only admin login calls `session_regenerate_id()`. | `booking.php:467` regenerates CSRF token, but does not call `session_regenerate_id(true)`. |
| **SEC-04** | **LOW** | Error Exposure | PHP errors were configured to display (`display_errors = 1`), causing session filesystem warnings to print raw paths to end-users. | User screenshot demonstrates full Windows path disclosure in browser output. |
| **SEC-05** | **INFORMATIONAL**| Strict Mode | `session.use_strict_mode` is disabled (`0`) in default PHP configuration. | `D:\xampp\php\php.ini: session.use_strict_mode=0`. Uninitialized user-provided session IDs are accepted. |

---

## 9. ENVIRONMENT AND CONFIGURATION AUDIT

### Local Environment (Windows / XAMPP):
- **PHP Version:** `8.2.12` (CLI / Built-in Server).
- **Default `session.save_path`:** `D:\xampp\tmp` (Active and writable).
- **Loaded `php.ini`:** `D:\xampp\php\php.ini`.
- **`session.auto_start`:** `0` (Off).
- **`session.cookie_lifetime`:** `0` (Browser session).
- **`session.cookie_httponly`:** `""` (Disabled).
- **`session.cookie_secure`:** `""` (Disabled).
- **`session.use_only_cookies`:** `1` (Enabled).
- **`session.gc_maxlifetime`:** `1440` seconds (24 minutes).

### Production Hostinger Environment (Projected / Required):
- **Web Server:** LiteSpeed / Apache.
- **Routing:** Governed by `public_html/.htaccess`.
- **PHP Version:** PHP 8.1+ / 8.2.
- **Storage:** Standard system session path (`/tmp` or user-isolated cPanel/Hostinger sessions).
- **HTTPS:** Enforced via `.htaccess` (Line 19–27).

---

## 10. CROSS-PAGE SESSION DEPENDENCY MAP

```
[Request: Homepage (/)]
   └── index.php
         ├── require_once inc/functions.php
         │     ├── safe_session_init() ────────► [Starts 'sh_public_booking' session]
         │     ├── require_once inc/db.php
         │     ├── require_once inc/i18n.php ──► [Reads/Writes $_SESSION['site_lang']]
         │     └── require_once inc/maintenance.php
         │           └── maintenance_check_access()
         │                 └── session_write_close() ──► [CRITICAL: Session closed here!]
         ├── safe_session_init('sh_public_booking') ────► [No-op, already active/closed]
         ├── Generates $_SESSION['public_booking_csrf'] ─► [In-memory only if closed!]
         └── Sets $_SESSION['home_booking_flash'] ───────► [In-memory only if closed!]

[Request: Dashboard (/dashboard/)]
   └── dashboard/index.php
         └── require_once dashboard/auth.php
               ├── require_once inc/functions.php
               │     └── safe_session_init() ────► [Starts 'sh_public_booking'!]
               └── session_name(ADMIN_NAME) ─────► [FAILED: Ignored because session active!]
```

---

## 11. DUPLICATE AND LEGACY CODE FINDINGS

1. **`dashboard/tinymce/filemanager/config/config.php` (Line 5–7):**
   - Contains standalone `if (session_id() == '') { session_start(); }`.
   - This represents third-party legacy code (Responsive Filemanager 9.14.0). It does not use `safe_session_init()` or respect application-level session names, but operates under whatever session was initialized by `auth-guard.php`.
2. **`dashboard/tinymce/filemanager/UploadHandler.php` (Line 243):**
   - Calls `@session_start()`. Redundant when invoked from within the authenticated dashboard context.
3. **Multiple Declarations of `safe_session_init()`:**
   - Explicitly guarded with `if (!function_exists('safe_session_init'))` in `functions.php`, but also conditionally referenced in `i18n.php`.

---

## 12. CONFIRMED PROBLEMS

1. **PROB-01 (Fatal Warning Root Cause):** Passing `-d session.save_path='.../backend/tmp'` via the CLI when launching `php -S` caused PHP to fail file operations on non-existent directories.
2. **PROB-02 (Session Write Lockout via Maintenance Check):** In `public_html/inc/maintenance.php` (lines 48 & 53), `session_write_close()` is executed inside `maintenance_check_access()` which runs during `functions.php` initialization. This closes the session prematurely, preventing subsequent writes to `$_SESSION['public_booking_csrf']` and flash messages from persisting across redirects unless `session_start()` is called again.
3. **PROB-03 (Admin / Public Session Name Collision):** Calling `safe_session_init('sh_public_booking')` in `functions.php` line 33 prevents `dashboard/auth.php` from establishing `signature_house_luxor_admin` as the session cookie name.
4. **PROB-04 (Insecure Cookie Defaults):** Neither `safe_session_init()` nor `dashboard/auth.php` configure `session_set_cookie_params()` with `httponly => true`, `secure => true`, or `samesite => 'Lax'`.

---

## 13. SUSPECTED PROBLEMS REQUIRING RUNTIME VERIFICATION

1. **SUSP-01 (Hostinger Session Locking):** Under high-concurrency public traffic, file-based PHP sessions can cause request blocking if AJAX requests or asset requests lock the session file without calling `session_write_close()`.
2. **SUSP-02 (Cookie Domain Scope Across Subdomains):** If the production environment serves the API from `api.signaturehouseluxor.com` or PMS from a subdomain, cookie domain defaults will prevent cross-subdomain authentication sharing.

---

## 14. MISSING INFORMATION

- The exact production PHP INI configuration on Hostinger (`session.save_path`, garbage collection frequency `session.gc_probability`).
- Whether Hostinger utilizes Redis or Memcached for session management, or relies exclusively on the local filesystem.

---

## 15. RECOMMENDED REMEDIATION PLAN (FOR FUTURE EXECUTION)

*Note: Per the read-only audit instructions, the following remediation steps are documented for planning purposes only and have NOT been implemented in code.*

1. **Decouple Session Start from `functions.php`:**
   - Remove the automatic, unconditional `safe_session_init()` call at line 33 of `functions.php`.
   - Allow calling scripts (`index.php`, `dashboard/auth.php`, `booking.php`) to initialize sessions with their intended scope and name.
2. **Fix `inc/maintenance.php` Premature Write Close:**
   - Only call `session_write_close()` if `maintenance.php` is running standalone or if it actually halts execution with 503. Do not close active sessions during standard page execution.
3. **Enforce Cookie Security via `session_set_cookie_params()`:**
   - Update `safe_session_init()` to set:
     ```php
     session_set_cookie_params([
         'lifetime' => 0,
         'path' => '/',
         'domain' => '',
         'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
         'httponly' => true,
         'samesite' => 'Lax',
     ]);
     ```
4. **Isolate Dashboard Sessions:**
   - Ensure `dashboard/auth.php` sets `session_name(ADMIN_SESSION_NAME)` before any session is initiated.
5. **Never Pass Custom `session.save_path` Flags to `php -S` Without Pre-creation:**
   - Ensure local dev startup scripts use standard system temporary storage or verify directory presence before process start.

---

## 16. PRIORITIZED ACTION ITEMS

| Priority | Action Item | Target File(s) | Impact |
|---|---|---|---|
| **P1** | Eliminate premature `session_write_close()` in maintenance check | `inc/maintenance.php` | Fixes CSRF and flash message persistence across public forms |
| **P2** | Isolate admin session name from public booking session | `inc/functions.php`, `dashboard/auth.php` | Prevents admin auth leakage into public session cookies |
| **P3** | Add strict cookie parameters (`HttpOnly`, `SameSite=Lax`, `Secure`) | `inc/functions.php`, `dashboard/auth.php` | Mitigates XSS-based session hijacking |
| **P4** | Add session ID regeneration on booking submission | `booking.php`, `index.php` | Eliminates session fixation risks in booking flow |

---

## 17. EVIDENCE APPENDIX

### Exhibit A: `public_html/inc/functions.php` (Lines 3–33)
```php
if (!function_exists('safe_session_init')) {
    function safe_session_init(string $name = 'sh_public_booking'): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $sessionDir = __DIR__ . '/sessions';
        if (!is_dir($sessionDir)) {
            @mkdir($sessionDir, 0777, true);
        }

        $sp = session_save_path();
        if ($sp === '' || !@is_dir($sp) || !@is_writable($sp)) {
            if (is_dir($sessionDir) && is_writable($sessionDir)) {
                @session_save_path($sessionDir);
            } else {
                @session_save_path(sys_get_temp_dir());
            }
        }

        if (session_status() === PHP_SESSION_NONE) {
            if (!empty($name)) {
                @session_name($name);
            }
            @session_start();
        }
    }
}

safe_session_init();
```

### Exhibit B: `public_html/inc/maintenance.php` (Lines 31–54)
```php
    // Use exactly the same PHP session name as the existing dashboard login.
    if (session_status() === PHP_SESSION_NONE) {
        session_name(ADMIN_SESSION_NAME);
        session_start();
    }

    $admin = $_SESSION['admin_user'] ?? null;
    $adminId = is_array($admin) ? (int) ($admin['id'] ?? 0) : 0;

    if ($adminId > 0) {
        $userQuery = $pdo->prepare(
            "SELECT id FROM admin_users WHERE id = ? AND status = 'active' LIMIT 1"
        );
        $userQuery->execute([$adminId]);

        if ($userQuery->fetchColumn()) {
            $GLOBALS['signature_house_maintenance_preview'] = true;
            session_write_close();
            return;
        }
    }

    session_write_close();
```

### Exhibit C: `public_html/dashboard/auth.php` (Lines 1–7)
```php
<?php
require_once __DIR__ . '/../inc/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name(ADMIN_SESSION_NAME);
    session_start();
}
```

### Exhibit D: Runtime Diagnostic Values (`scratch/php_session_info.php`)
```text
PHP_VERSION: 8.2.12
session.save_path: D:\xampp\tmp
session.auto_start: 0
session.name: PHPSESSID
session.gc_maxlifetime: 1440
session.cookie_lifetime: 0
session.cookie_secure: 0
session.cookie_httponly: 
session.cookie_samesite: 
session.use_strict_mode: 0
session.use_only_cookies: 1
session.save_handler: files
output_buffering: 0
error_reporting: 22527
display_errors: 1
sys_get_temp_dir: C:\Users\MOHAME~1\AppData\Local\Temp
PHP loaded ini: D:\xampp\php\php.ini
```

---
*End of Forensic Audit Report.*
