# Theme System Architecture — Signature House Luxor PMS

## 1. Overview
The theme engine (`frontend/src/context/AppContext.tsx`, `frontend/index.html`, and `frontend/src/components/ThemeSwitcher.tsx`) supports three modes:
1. **Light Mode (`light`)**
2. **Dark Mode (`dark`)**
3. **System Mode (`system`)** — dynamically tracks `window.matchMedia('(prefers-color-scheme: dark)')`.

---

## 2. Zero-Flash Initialization (FOUC Prevention)
An inline synchronous script in `frontend/index.html` (`<head>`) reads `localStorage.getItem('shl_pms_theme')` (defaulting to `'system'`) and `localStorage.getItem('shl_pms_lang')` before React mounts:
- Applies `.dark` or `.light` directly to `document.documentElement`.
- Sets `document.documentElement.style.colorScheme` so native scrollbars, date pickers, and form controls match the active theme immediately.
- Sets `dir="rtl" | "ltr"` and `lang="ar" | "en"` immediately.

---

## 3. State & Persistence
- **Storage Key:** `shl_pms_theme` (`'light' | 'dark' | 'system'`)
- **Context API:**
  - `theme`: Selected `ThemeMode` (`'light' | 'dark' | 'system'`).
  - `resolvedTheme`: Actual active appearance (`'light' | 'dark'`), used by Recharts tooltips, grid lines, and axes.
  - `setTheme(mode)`: Updates state and persists to `localStorage`.
  - `toggleTheme()`: Cycles between Light and Dark when needed.

---

## 4. UI Controls
`ThemeSwitcher.tsx` provides an accessible segmented control (`role="group"`, `aria-pressed`) with `Sun`, `Moon`, and `Monitor` icons:
- **Header (`compact` mode):** Compact 3-icon switcher always accessible on every authenticated route.
- **Login Page (`compact` mode):** Accessible before login.
- **Settings Page (full labeled mode):** Explicit Light / Dark / System selector with Arabic & English labels.
