# Typography Guide — Signature House Luxor PMS

## 1. Font Stack
Loaded via Google Fonts in `frontend/index.html` with `preconnect` optimization:
- **Arabic (RTL):** `Cairo` (primary), `Alexandria` (display/fallback).
- **English (LTR):** `Plus Jakarta Sans` (primary), `Cairo` / `Alexandria` (fallback).
- **Display/Luxury:** `Playfair Display` (available via `font-luxury`).

```css
/* LTR */
font-family: 'Plus Jakarta Sans', 'Cairo', 'Alexandria', system-ui, sans-serif;

/* RTL */
[dir="rtl"] {
  font-family: 'Cairo', 'Alexandria', system-ui, sans-serif !important;
}
```

---

## 2. Type Scale & Hierarchy

| Role | Tailwind Classes | Usage |
|---|---|---|
| **H1 (Hero / Dashboard Title)** | `text-2xl font-black tracking-tight` | Main property header on Dashboard & Lock |
| **H2 (Page Title)** | `text-xl font-bold tracking-tight` | Top header of operational pages |
| **H3 (Section / Card Title)** | `text-sm font-bold` or `text-base font-bold` | Chart headers, modal titles, card headers |
| **KPI Metric Value** | `text-2xl font-black tracking-tight tabular-nums` | Occupancy %, Revenue, Unit counts |
| **Body / Table Cell** | `text-xs font-medium` / `text-xs font-semibold` | Data tables, form labels, descriptions |
| **Badge / Caption / Micro** | `text-[11px]` or `text-[10px] font-bold uppercase tracking-wider` | Status pills, floor tags, timestamps |

---

## 3. Numeric Alignment (`tabular-nums`)
All financial figures (`EGP`), room numbers (`101`–`308`), dates (`2026-11-25`), and reference IDs (`#SHL-...`) use `.tabular-nums` (`font-variant-numeric: tabular-nums`) and/or `font-mono` so columns align cleanly without horizontal jitter.
