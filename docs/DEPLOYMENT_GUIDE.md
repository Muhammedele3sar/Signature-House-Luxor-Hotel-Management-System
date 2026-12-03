# DEPLOYMENT & OPERATION GUIDE — SIGNATURE HOUSE LUXOR PMS

## 1. Prerequisites
- **Node.js:** v18+ (v22 recommended)
- **PHP:** 8.2+ with `pdo`, `pdo_pgsql`, `mbstring`, `openssl`, `curl`
- **Database:** PostgreSQL 15+ (or SQLite for local dev)

---

## 2. Frontend Launch (Production Build & Dev)

```bash
cd frontend

# Install packages
pnpm install

# Run local development server
pnpm dev

# Build for production deployment
pnpm build
```

The production output will be generated in `frontend/dist/`.

---

## 3. Backend Launch

```bash
cd backend

# Run automated verification test suite
php test_suite.php
```

---

## 4. Environment Configuration (`.env`)
```ini
APP_NAME="Signature House Luxor PMS"
APP_ENV=production
APP_TIMEZONE="Africa/Cairo"
APP_CURRENCY="EGP"

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=signature_pms
DB_USERNAME=pms_user
DB_PASSWORD=secret

WEBSITE_CHANNEL_KEY=shl_live_sec_99a8b712c4d5e6f7a8b9
BOOKING_COM_PROVIDER_KEY=
```
