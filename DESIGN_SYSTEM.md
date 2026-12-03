# Design System — Signature House Luxor PMS

## 1. Brand Identity
Signature House Luxor combines **Luxor heritage warmth** (`#C69A39` Gold) with **modern SaaS precision** (clean neutral surfaces, crisp borders, and high-contrast typography).

- **Primary Brand Gold:** `#C69A39` (Light) / `#DFB75A` (Dark)
- **Gold Gradient:** `linear-gradient(135deg, #DFB75A 0%, #C69A39 50%, #A47B25 100%)`
- **Navigation Chrome:** Deep Onyx (`#0E131F` / `#080B12`) preserved consistently across themes for executive visual anchoring.
- **Logo:** `/logo.jpg` preserved across Sidebar, Login, and Printable Daily Booking Chart.

---

## 2. Semantic Color Tokens (`index.css` + `tailwind.config.js`)

| Token | Light Value | Dark Value | Usage |
|---|---|---|---|
| `--background` | `#F8FAFC` (`248 250 252`) | `#07090E` (`7 9 14`) | Page canvas background |
| `--foreground` | `#0F172A` (`15 23 42`) | `#F1F5F9` (`241 245 249`) | Primary body & heading text |
| `--surface` | `#FFFFFF` (`255 255 255`) | `#0E131F` (`14 19 31`) | Primary structural surfaces |
| `--surface-secondary` | `#F1F5F9` (`241 245 249`) | `#111827` (`17 24 39`) | Inputs, table headers, nested panels |
| `--surface-elevated` | `#FFFFFF` (`255 255 255`) | `#161E2E` (`22 30 46`) | Elevated hover / active surfaces |
| `--card` / `--card-foreground` | `#FFFFFF` / `#0F172A` | `#0E131F` / `#F8FAFC` | KPI cards, panels, containers |
| `--popover` / `--popover-foreground` | `#FFFFFF` / `#0F172A` | `#111827` / `#F8FAFC` | Dropdowns, tooltips, menus |
| `--primary` / `--primary-foreground` | `#C69A39` / `#0B0F17` | `#DFB75A` / `#0B0F17` | Brand CTAs, active highlights |
| `--muted` / `--muted-foreground` | `#F1F5F9` / `#64748B` | `#161E2E` / `#94A3B8` | Subtitles, metadata, placeholders |
| `--border` / `--input` | `#E2E8F0` (`226 232 240`) | `#1E293B` (`30 41 59`) | Card borders, dividers, form inputs |
| `--ring` | `#C69A39` | `#DFB75A` | Keyboard `:focus-visible` outlines |
| `--success` | `#059669` | `#10B981` | Settled, Clean, Confirmed |
| `--warning` | `#D97706` | `#F59E0B` | Dirty, Tentative, Pending |
| `--danger` | `#E11D48` | `#F43F5E` | Balance Due, Expenses, Errors |
| `--info` | `#2563EB` | `#3B82F6` | Arrivals, User Avatar, Info badges |

---

## 3. Reusable Component Classes (`@layer components`)
- `.pms-card` — Standardized card container (`bg-card text-card-foreground rounded-2xl border border-border shadow-xs`).
- `.pms-input` — Standardized form input (`bg-surface-secondary border-border rounded-xl focus:border-primary focus:ring-2 focus:ring-ring/20`).
- `.pms-btn-primary` — Primary Luxor Gold gradient CTA with accessible dark foreground (`#0B0F17`).
