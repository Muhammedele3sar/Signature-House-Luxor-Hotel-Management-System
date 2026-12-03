# UI/UX Audit Report — Signature House Luxor PMS

**Audit Date:** 2026-11-25  
**Scope:** Complete frontend architecture, styling, theme engine, typography, component consistency, accessibility, and responsiveness (`frontend/`).  
**Stack:** React 19.3.1, TypeScript 7.0.2, Vite 8.3.6, Tailwind CSS 3.4.19, Recharts 3.11.1, Lucide React 1.78.0.

---

## 1. Executive Summary

Signature House Luxor is a 25-unit hospitality Property Management System (PMS) with bilingual Arabic (RTL) and English (LTR) support. While core operational workflows (25-unit inventory, overlap prevention, daily booking chart, financial ledger, and credential login) are functional, the UI/UX audit revealed **architectural theme gaps**, **hardcoded color drift**, **missing System theme support**, **FOUC (theme flash on load)**, **mobile/tablet responsiveness gaps in the sidebar**, **inconsistent brand accents**, and **minor lint/accessibility issues**.

---

## 2. Identified Issues & Severity Matrix

| ID | Category | Severity | Affected Components / Files | Root Cause | Proposed Fix | Verification Criteria |
|---|---|---|---|---|---|---|
| **AUD-01** | Theme Engine | **High** | `AppContext.tsx`, `Header.tsx`, `index.html` | Only supports `'light' \| 'dark'`; no `'system'` mode (`prefers-color-scheme`), and no inline pre-render script in `index.html`, causing theme flash on initial load. | Add `'system'` to `ThemeMode`, compute `resolvedTheme`, listen to `matchMedia('(prefers-color-scheme: dark)')`, and inject an anti-flash inline script in `index.html`. | Selecting Light, Dark, or System persists across refresh; OS theme change updates System mode live; zero white flash on Dark load. |
| **AUD-02** | Design Tokens | **High** | `index.css`, `tailwind.config.js`, all pages | No centralized semantic CSS variables (`--background`, `--surface`, `--card`, `--border`, `--primary`, `--muted`, etc.). Colors are scattered as hardcoded hex values (`#0E131F`, `#0D1117`, `#0B0F17`, `#07090E`). | Define semantic CSS custom properties in `:root` (Light) and `.dark` (Dark) inside `index.css` and map them in `tailwind.config.js`. | All layout containers, cards, modals, inputs, and borders reference semantic tokens consistently. |
| **AUD-03** | Brand Consistency | **Medium** | `DashboardPage.tsx`, `Header.tsx` | `DashboardPage.tsx` uses `#1D4ED8` blue for primary action buttons, chart strokes, and floor progress bars, conflicting with Signature House Luxor Gold (`#C69A39`). | Unify primary brand accents to Luxor Gold (`#C69A39` / `brand-gold`) while reserving blue/emerald/amber/rose for semantic status indicators. | Primary CTAs, active nav states, and brand highlights consistently use Luxor Gold across all pages. |
| **AUD-04** | Responsive Layout | **High** | `App.tsx`, `Sidebar.tsx`, `Header.tsx` | `Sidebar.tsx` is a permanently visible `w-64` fixed column with no mobile drawer or toggle button, squeezing content on mobile/tablet viewports (`<1024px`). | Convert Sidebar to an off-canvas slide-over drawer on `< lg` screens with backdrop overlay and a hamburger toggle button in `Header.tsx`. | On 375px–768px viewports, main content uses 100% width and Sidebar opens/closes cleanly via Header button. |
| **AUD-05** | Typography | **Medium** | `index.css`, `ReservationsPage.tsx`, `PaymentsPage.tsx`, `DailyChartPage.tsx` | Financial figures, unit numbers, and dates lack `tabular-nums`, causing column jitter; heading hierarchy and font weights vary across pages. | Define a structured typography scale and apply `tabular-nums` to all currency, room, and date cells; standardize page header `H1`/`H2` sizing. | Numbers align vertically in tables and KPI cards; headings follow a consistent scale. |
| **AUD-06** | Accessibility (WCAG 2.2 AA) | **Medium** | `Header.tsx`, `Sidebar.tsx`, `index.css`, modals | Missing `aria-expanded` / `aria-haspopup` on dropdown triggers, missing `role="dialog"` / `aria-modal="true"` on modals, no global `focus-visible` ring, and no `prefers-reduced-motion` rule. | Add ARIA attributes to menus and dialogs, add Escape-to-close on modals/dropdowns, enforce `focus-visible` ring using `--ring`, and respect `prefers-reduced-motion`. | Keyboard tab navigation clearly highlights focused elements in both themes; Escape closes open menus. |
| **AUD-07** | Dead / Unused Code & Lint | **Low** | `App.css`, `UsersPage.tsx`, `ReservationsPage.tsx` | Unused Vite starter `App.css` remains in `src/`; `oxlint` reports 10 warnings (unused imports/vars in `UsersPage.tsx`, `setState` in `useEffect` in `ReservationsPage.tsx`). | Remove unused `App.css`, clean up unused imports/variables in `UsersPage.tsx`, and derive/sync search state cleanly in `ReservationsPage.tsx`. | `pnpm run lint` reports 0 errors and minimal/0 component warnings; `pnpm run build` passes cleanly. |

---

## 3. Verification Criteria Summary

- `npx tsc --noEmit` exits with code 0.
- `pnpm run build` exits with code 0.
- `pnpm run lint` exits with code 0 and zero unused-variable/set-state warnings.
- Live rendered inspection across Light, Dark, System, RTL (Arabic), LTR (English), Desktop, and Mobile viewports confirms zero contrast defects, zero clipped text, and working interactive controls.
