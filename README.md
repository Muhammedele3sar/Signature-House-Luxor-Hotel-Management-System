# Signature House Luxor — Property Management System (PMS)

[![Architecture](https://img.shields.io/badge/Architecture-Modular%20PHP%20%2B%20React%20SPA-blue.svg)](#technology-stack)
[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4.svg)](#backend)
[![React](https://img.shields.io/badge/React-19%20%7C%20TypeScript-61DAFB.svg)](#frontend)
[![Database](https://img.shields.io/badge/Database-PostgreSQL%20%7C%20SQLite-336791.svg)](#database-architecture)
[![AI Engine](https://img.shields.io/badge/AI%20Engine-Groq%20LPU%20(Qwen)-F55034.svg)](#ai--intelligence-engine)
[![License](https://img.shields.io/badge/License-Proprietary-red.svg)](#license)

A high-performance, enterprise-grade Property Management System (PMS) built specifically for **Signature House Luxor, Egypt** (25 luxury hotel units across 3 physical floors).

---

## Table of Contents
1. [Core Property Specifications](#core-property-specifications)
2. [Technology Stack](#technology-stack)
3. [System Architecture](#system-architecture)
4. [AI & Intelligence Engine](#ai--intelligence-engine)
5. [Database Architecture](#database-architecture)
6. [Getting Started & Installation](#getting-started--installation)
7. [Security & Environment Setup](#security--environment-setup)
8. [Testing & Quality Assurance](#testing--quality-assurance)
9. [Documentation Index](#documentation-index)
10. [License](#license)

---

## Core Property Specifications
- **Property Location:** Luxor, Egypt
- **Managed Inventory:** Exactly **25 units** across 3 physical floors:
  - **Floor 1 (Ground):** Rooms 101–109 (9 units: Single, Double, Twin configurations)
  - **Floor 2:** Rooms 201–208 (8 units: Double configurations & Family Suites)
  - **Floor 3:** Rooms 301–308 (8 units: Double configurations & Family Suites)
- **Primary Currency:** Egyptian Pound (EGP) with real-time multi-currency support (USD, EUR, GBP, SAR)
- **Timezone:** `Africa/Cairo` (UTC+2)
- **Bilingual Interface:** English (LTR) & Arabic (RTL) with instant language switching

---

## Technology Stack

### Frontend
- **Framework:** React 19 + TypeScript (Strict Type Safety)
- **Build Tool:** Vite 8
- **Styling:** Tailwind CSS with Royal Gold & Navy theme identity
- **State & Context:** React Context API (`AppContext`, `AiContext`)
- **Icons:** Lucide React
- **Package Manager:** pnpm

### Backend
- **Core:** PHP 8.2+ Native (No heavy framework overhead, high-speed execution)
- **Architecture:** Clean Service-Oriented Architecture (SOA)
- **Routing & Endpoints:** RESTful JSON APIs (`/api/v1/`)
- **Database Abstraction:** PHP Data Objects (PDO) with ANSI SQL compatibility
- **Security:** Strict header-based authentication, SQL parameterization, prompt-injection filters

---

## System Architecture

```
┌─────────────────────────────────────────────────────────────┐
│               Frontend: React 19 + TypeScript               │
│    (Dashboard, Front Desk, Reservations, AI Chat, Ledger)   │
└──────────────────────────────┬──────────────────────────────┘
                               │ HTTPS / REST JSON
                               ▼
┌─────────────────────────────────────────────────────────────┐
│                 Backend: PHP Native REST API                │
│ ┌─────────────────────────┐     ┌─────────────────────────┐ │
│ │   Auth & Permissions    │     │   SecurityFilter.php    │ │
│ └────────────┬────────────┘     └────────────┬────────────┘ │
│              ▼                               ▼              │
│ ┌─────────────────────────┐     ┌─────────────────────────┐ │
│ │  AvailabilityService.php│     │    AiOrchestrator.php   │ │
│ └────────────┬────────────┘     └────────────┬────────────┘ │
└──────────────┼───────────────────────────────┼──────────────┘
               │ PDO (ANSI SQL)                │ LPU Inference
               ▼                               ▼
┌─────────────────────────────┐  ┌────────────────────────────┐
│   PostgreSQL / SQLite DB    │  │    Groq Cloud API (Qwen)   │
└─────────────────────────────┘  └────────────────────────────┘
```

---

## AI & Intelligence Engine
- **Provider:** Groq LPU Inference Cloud
- **Active Model:** `qwen/qwen3.8-27b`
- **Capabilities:**
  - Real-time hotel operations intelligence (occupancy calculation, ARR/ADR, revenue analysis).
  - Multi-intent Arabic & English dialogue processing.
  - Transparent Chain-of-Thought (Thinking steps) inspection.
  - Built-in operational tool registry with RBAC permission enforcement.

---

## Database Architecture
The database layer is written in portable ANSI SQL to seamlessly support:
1. **Production:** PostgreSQL (high concurrency, row-level locking via `SELECT ... FOR UPDATE`).
2. **Local Development:** SQLite (`backend/database/pms.sqlite` zero-configuration setup).

### Core Tables
- `rooms` & `room_types` & `floors` — Hotel physical inventory mapping.
- `guests` — Guest profiles, stay histories, and contact info.
- `reservations` — Booking records, dates, rates, and settlement statuses.
- `payments` — Multi-channel financial receipts (Cash, InstaPay, Vodafone Cash, POS, Cards, Bank Wire).
- `expenses` — Operational ledger categorizing maintenance, utilities, supplies, and laundry.
- `ai_conversations` & `ai_messages` & `ai_audit_logs` — AI conversational state and security traces.

---

## Getting Started & Installation

### Prerequisites
- Node.js 18+ and pnpm (`npm install -g pnpm`)
- PHP 8.2+ with `pdo`, `pdo_sqlite`, `pdo_pgsql`, `curl`, and `mbstring` extensions
- (Optional) PostgreSQL 14+ for production environments

### 1. Clone the Repository
```bash
git clone https://github.com/Muhammedele3sar/Signature-House-Luxor-Hotel-Management-System.git
cd Signature-House-Luxor-Hotel-Management-System
```

### 2. Backend Configuration
```bash
cd backend
cp .env.example .env
# Edit .env with your environment settings and API keys
```

### 3. Frontend Installation & Build
```bash
cd ../frontend
pnpm install
pnpm run build
# Or start dev server:
pnpm run dev
```

---

## Security & Environment Setup
- **Secrets Management:** Real `.env` files, production credentials, and database dumps are excluded from version control via `.gitignore`.
- **Environment Template:** Refer to `backend/.env.example` for all configurable keys.
- **RBAC Roles:**
  - `ADMIN`: Full property, financial, user, and system access.
  - `MANAGER`: Daily operations, reservations, reports, and payments.
  - `RECEPTIONIST`: Front desk, room check-in/out, and receipt logging.

---

## Testing & Quality Assurance

### Run Backend Unit & Integration Tests
```bash
cd backend
php test_suite.php
```

### Run Frontend Build & Typechecks
```bash
cd frontend
pnpm run build
```

---

## Documentation Index
Comprehensive project documentation is available in the [`docs/`](docs/) directory:
- [API Documentation](docs/API_DOCUMENTATION.md)
- [Database Design & Schema](docs/DATABASE_DESIGN.md)
- [Security Guidelines](docs/SECURITY_GUIDELINES.md)
- [Deployment Guide](docs/DEPLOYMENT_GUIDE.md)
- [System Blueprint](docs/SYSTEM_BLUEPRINT.md)
- [Brand Identity Guide](docs/BRAND_IDENTITY.md)

---

## License
Proprietary — All rights reserved © 2026 Signature House Luxor.
