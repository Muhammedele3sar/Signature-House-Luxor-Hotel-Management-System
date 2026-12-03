# SYSTEM BLUEPRINT — SIGNATURE HOUSE LUXOR PMS

## 1. Architectural Philosophy
The system is built as a commercial-grade, decoupled Property Management System tailored specifically to the operational reality of Signature House Luxor (25 units).

```
                      +---------------------------------------+
                      |       Signature House Luxor PMS       |
                      +---------------------------------------+
                                          |
          +-------------------------------+-------------------------------+
          |                                                               |
+-----------------------+                                       +-----------------------+
|  Frontend Application |                                       |  Backend Application  |
|  (React 18 + TS +     | <=========== RESTful API ===========> |  (PHP 8.2 + Laravel   |
|   Vite + TailwindCSS) |         (Sanctum Bearer Token)        |   Clean Architecture) |
+-----------------------+                                       +-----------------------+
          |                                                               |
          +--- Design Tokens (Neutral / Themeable)                        +--- Service Layer
          +--- Bilingual i18n (EN LTR / AR RTL)                           +--- Transaction Boundaries
          +--- 13 Core Functional Modules                                 +--- Channel Adapters
          +--- Reactive State & Print Engine                              +--- PostgreSQL / SQLite
```

## 2. Core Functional Modules
1. **Authentication & RBAC:** Granular role access (Admin, Manager, Receptionist).
2. **Main Dashboard:** Real-time property occupancy, revenue, arrivals, departures, outstanding balances.
3. **Room Management:** 25 units mapped across 3 floors; maintenance and housekeeping statuses.
4. **Reservation Engine:** Overlap prevention, half-open date interval `[check_in, check_out)`, multi-source booking.
5. **Interactive Calendar:** Visual timeline, color-coded status bars, click-to-book, date/floor filtering.
6. **Daily Booking Chart:** High-fidelity digital recreation of the physical front desk sheet with print layout.
7. **Guest CRM:** Guest profiles, historical stays, ID documentation, notes.
8. **Front Desk Workspace:** Express check-in/out, walk-in reservations, key room swapping.
9. **Financial Management:** Multi-method payments, partial payment tracking, balances, operating expenses.
10. **Reports & Analytics:** Occupancy analysis, revenue attribution, exportable CSV/PDF.
11. **System Configuration:** Property profile, rates, currency, timezone, audit trails.
12. **Future Integrations (LOCK):** QR access control placeholder clearly labeled "Coming Later".
13. **Channel Integration Hub:** REST API for existing website and Booking.com connector adapter.
