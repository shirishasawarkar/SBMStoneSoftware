# Phase 2 — Material Design 3 UI System

**Status:** `Completed` (see `PROJECT_STATUS.md`)

## 1. Objective
Build the reusable **Google Material Design 3 (MD3)** component library, responsive application shell, navigation system, and dashboard layout foundation in Astro + TypeScript.

## 2. Requirements
- Support desktop (`>=1024px` persistent navigation drawer), tablet (`600–1023px` collapsible rail), and mobile (`<600px` bottom navigation + modal drawer).
- Implement light and dark MD3 color schemes (`[data-theme="light"|"dark"]`).
- Build accessible reusable UI primitives: buttons, text/select/date/number inputs, data tables, cards, dialogs/modals, snackbars/toasts, status badges, and Company/Plant context switcher UI.
- Provide a clean ERP dashboard layout shell ready to wire to real Phase 3+ APIs (no fake operational metrics presented as live data).

## 3. Backend Tasks
- Add `GET /v1/meta/ui-bootstrap` (optional unauthenticated/public metadata or Phase 2 shell health metadata if needed without exposing tenant data).

## 4. Frontend Tasks
- Expand `src/styles/md3-tokens.css` with full light/dark surface, state-layer, elevation, and typography tokens (including `tabular-nums` utility classes for weights and INR currency).
- Build `AppShell.astro` (Top App Bar, Company/Plant switcher slot, Navigation Drawer/Rail/Bottom Bar, theme toggle).
- Build reusable Astro/TS components (`MdButton.astro`, `MdCard.astro`, `MdTextField.astro`, `MdSelect.astro`, `MdDataTable.astro`, `MdChip.astro`) and interactive TypeScript islands (`Snackbar.ts`, `ModalDialog.ts`, `DrawerToggle.ts`, `ThemeToggle.ts`).
- Build centralized typed API client (`src/lib/apiClient.ts`) handling `credentials: 'include'`, `X-CSRF-Token`, `X-Company-Id`, `X-Plant-Id`, and standard `ApiEnvelope` error parsing.

## 5. Database Tasks
- None (UI system phase; zero domain tables yet).

## 6. Security Requirements
- Escape all rendered text via Astro templates; avoid `set:html` on untrusted strings.
- Store UI preferences (theme light/dark) only in `localStorage`; never store secrets or sensitive permissions as security enforcement in browser storage.

## 7. Acceptance Criteria
- Responsive shell renders cleanly without horizontal overflow at `360px`, `768px`, and `1440px`.
- Keyboard navigation (`Tab`, `Escape` on modals/drawers, visible `:focus-visible` rings) and ARIA labels pass inspection.
- Reusable form controls, data table, modal, and snackbar function in a dedicated `/ui-kit` preview route.

## 8. Testing Requirements
- `npm run check` (`astro check`) and `npm run build` pass with 0 errors.
- Manual/browser viewport verification at mobile, tablet, and desktop widths plus keyboard-only focus navigation test.

## 9. Expected Deliverables
- Complete MD3 token & component library under `frontend/src/components/`
- Responsive `AppShell.astro` and `/ui-kit` component showcase page
- Typed `apiClient.ts` ready for Phase 3 authentication

## 10. Completion Checklist
- [x] MD3 light & dark tokens implemented
- [x] Responsive Drawer / Rail / Bottom Bar verified
- [x] Reusable form, table, modal, and snackbar components built
- [x] `astro check` and `astro build` pass
- [x] `PROJECT_STATUS.md` updated with test results
