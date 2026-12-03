# SECURITY GUIDELINES — SIGNATURE HOUSE LUXOR PMS

## 1. Authentication & Session Security
- Role-based access control (Admin, Manager, Receptionist) enforced at API and database boundaries.
- Rate limiting on authentication and public availability endpoints.
- All sensitive credentials and API keys stored in environment variables (`.env`), never in source code.

## 2. Concurrency & Double-Booking Prevention
- Critical operations on room inventory utilize database transactions with row-level locks (`SELECT ... FOR UPDATE`).
- Date overlap checking follows the half-open interval rule: `[check_in, check_out)`.

## 3. Data Privacy & Guest Protection
- In compliance with privacy standards, guest profiles capture only necessary operational identification.
- Audit logging records every critical mutation (who created, modified, or cancelled a reservation, and who recorded payments).
