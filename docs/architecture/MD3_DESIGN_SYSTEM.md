# Material Design 3 (MD3) Design System — SBM Stone ERP

SBM Stone follows **Google Material Design 3** principles tailored for an industrial Stone Crusher ERP: high legibility in bright weighbridge booths or mobile yards, clear hierarchy for dense operational tables, and zero visual clutter.

---

## 1. Color System (Industrial Basalt & Quarry Amber)

Defined as CSS custom properties in `frontend/src/styles/md3-tokens.css`:

- **Primary (`--md-sys-color-primary`):** Deep Quarry Slate-Blue (`#1D5C7A`) — trustworthy, high-contrast for primary actions (`Finalize Invoice`, `Record Weighment`).
- **Secondary (`--md-sys-color-secondary`):** Basalt Steel (`#4F616E`) — secondary actions, filters, navigation states.
- **Tertiary (`--md-sys-color-tertiary`):** Crusher Amber (`#8C5000` / container `#FFDCBE`) — operational highlights, weighbridge active badges, pending approvals.
- **Error (`--md-sys-color-error`):** `#BA1A1A` — validation errors, overdue compliance, negative stock blocks.
- **Surfaces:** Warm mineral off-white (`#F7F9FB` background, `#FFFFFF` `surface-container-lowest`, `#EEF2F5` `surface-container`, `#E6EBEF` `surface-container-high`).
- **Dark Mode Support:** Automatic `[data-theme="dark"]` / `prefers-color-scheme: dark` token overrides planned in Phase 2.

---

## 2. Typography & Tabular Numerals

- **Font Family:** `Inter` / `Roboto` / system sans-serif fallback for UI; `JetBrains Mono` / `Consolas` monospace with `font-variant-numeric: tabular-nums` for:
  - Weighbridge weights (`kg` / `MT`)
  - Currency values (`₹` formatted from integer paise)
  - Invoice numbers, GSTINs, vehicle plates, and timestamps

---

## 3. Shape, Elevation & Spacing

- **8dp Grid System:** Spacing scale `4px`, `8px`, `12px`, `16px`, `24px`, `32px`.
- **Shape Scale:**
  - `xs` (`4px`): status chips, dense table badges
  - `sm` (`8px`): inputs, buttons, menu items
  - `md` (`12px`): cards, dialogs, summary tiles
  - `lg` (`16px`): navigation drawers, bottom sheets
  - `full` (`9999px`): FABs, pill badges, segmented switches
- **Tonal Elevation:** Prefer MD3 surface container contrast (`surface-container-low` vs `surface-container-high`) and `1px solid var(--md-sys-color-outline-variant)` over heavy drop shadows.

---

## 4. Navigation & Responsive Layout Shell (Phase 2)

- **Mobile (`< 600px`):** Top App Bar + Bottom Navigation Bar (4–5 primary operational destinations) + Modal Navigation Drawer for full modules.
- **Tablet (`600px – 1024px`):** Collapsible Navigation Rail (80px) + Top App Bar with active Company/Plant switcher.
- **Desktop (`>= 1024px`):** Persistent Navigation Drawer (`256px`) grouped by ERP domain (Operations, Sales & Dispatch, Inventory & Production, Finance, HR & Fleet, Compliance & Reports) + Top App Bar with Company/Plant context pill.

---

## 5. Accessibility & Form Standards

- Minimum `4.5:1` text contrast and `3:1` UI control contrast.
- Minimum `48x48px` touch targets for weighbridge/mobile yard actions.
- Visible focus rings (`2px solid var(--md-sys-color-primary)`, `2px` offset) on every interactive element.
- Explicit `<label>` associations, `aria-describedby` helper/error text, and live-region (`aria-live="polite"`) feedback for async saves and calculations.
