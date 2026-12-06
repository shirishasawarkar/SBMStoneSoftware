import { c as createComponent, m as maybeRenderHead, d as addAttribute, a as renderTemplate, g as createAstro, r as renderComponent, b as renderScript } from '../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell, a as $$MdButton, b as $$MdModal } from '../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../chunks/MdCard_CbqxAYEi.mjs';
import { $ as $$MdChip } from '../chunks/MdChip_D1uaNUab.mjs';
import 'clsx';
/* empty css                                  */
import { $ as $$MdSelect } from '../chunks/MdSelect_BaYg8eEP.mjs';
import { $ as $$MdTextField } from '../chunks/MdTextField_CN1yNA27.mjs';
export { renderers } from '../renderers.mjs';

const $$Astro = createAstro();
const $$MdDataTable = createComponent(($$result, $$props, $$slots) => {
  const Astro2 = $$result.createAstro($$Astro, $$props, $$slots);
  Astro2.self = $$MdDataTable;
  const {
    caption,
    columns,
    rows,
    emptyMessage = "No records available yet."
  } = Astro2.props;
  return renderTemplate`${maybeRenderHead()}<div class="md-table-wrap" data-astro-cid-kgtp7qj3> <table class="md-table" data-astro-cid-kgtp7qj3> <caption class="sr-only" data-astro-cid-kgtp7qj3>${caption}</caption> <thead data-astro-cid-kgtp7qj3> <tr data-astro-cid-kgtp7qj3> ${columns.map((col) => renderTemplate`<th scope="col"${addAttribute([col.numeric && "md-table__num"], "class:list")} data-astro-cid-kgtp7qj3> ${col.label} </th>`)} </tr> </thead> <tbody data-astro-cid-kgtp7qj3> ${rows.length === 0 ? renderTemplate`<tr data-astro-cid-kgtp7qj3> <td${addAttribute(columns.length, "colspan")} class="md-table__empty" data-astro-cid-kgtp7qj3> ${emptyMessage} </td> </tr>` : rows.map((row) => renderTemplate`<tr data-astro-cid-kgtp7qj3> ${columns.map((col) => renderTemplate`<td${addAttribute([col.numeric && "md-table__num tabular-nums"], "class:list")} data-astro-cid-kgtp7qj3> ${row[col.key] ?? "\u2014"} </td>`)} </tr>`)} </tbody> </table> </div> `;
}, "C:/xampp/htdocs/SBM/frontend/src/components/ui/MdDataTable.astro", void 0);

const $$UiKit = createComponent(($$result, $$props, $$slots) => {
  const sampleColumns = [
    { key: "code", label: "SKU" },
    { key: "material", label: "Aggregate Size" },
    { key: "hsn", label: "HSN" },
    { key: "rate", label: "Sample Rate (\u20B9/MT)", numeric: true },
    { key: "weight", label: "Sample Load (kg)", numeric: true }
  ];
  const sampleRows = [
    { code: "AGG-20", material: "20mm Crushed Stone", hsn: "25171010", rate: "680.00", weight: "18,450" },
    { code: "AGG-10", material: "10mm Baby Jelly", hsn: "25171010", rate: "710.00", weight: "16,200" },
    { code: "MSAND", material: "Manufactured Sand", hsn: "25059000", rate: "920.00", weight: "21,100" }
  ];
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "SBM Stone ERP \u2014 Material Design 3 UI Kit", "activeNav": "ui-kit", "requireAuth": false, "data-astro-cid-rcljs46i": true }, { "default": ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg" data-astro-cid-rcljs46i> <section class="md-page-header" data-astro-cid-rcljs46i> <div data-astro-cid-rcljs46i> ${renderComponent($$result2, "MdChip", $$MdChip, { "tone": "primary", "data-astro-cid-rcljs46i": true }, { "default": ($$result3) => renderTemplate`Design System Reference` })} <h1 style="margin-top:var(--space-2);" data-astro-cid-rcljs46i>Material Design 3 UI Kit</h1> <p data-astro-cid-rcljs46i>
Interactive showcase of reusable MD3 buttons, chips, accessible forms, tabular-numeral
          data tables, modal dialogs, and snackbars.
</p> </div> <div class="md-row" data-astro-cid-rcljs46i> ${renderComponent($$result2, "MdButton", $$MdButton, { "href": "/", "variant": "outlined", "data-astro-cid-rcljs46i": true }, { "default": ($$result3) => renderTemplate`Back to Dashboard` })} </div> </section> <div class="md-grid" data-astro-cid-rcljs46i> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Buttons & Feedback", "subtitle": "MD3 variants and live snackbar triggers", "data-astro-cid-rcljs46i": true }, { "default": ($$result3) => renderTemplate` <div class="md-stack" data-astro-cid-rcljs46i> <div class="md-row" data-astro-cid-rcljs46i> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "filled", "id": "toast-info-btn", "data-astro-cid-rcljs46i": true }, { "default": ($$result4) => renderTemplate`Filled / Info Toast` })} ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "tonal", "id": "toast-success-btn", "data-astro-cid-rcljs46i": true }, { "default": ($$result4) => renderTemplate`Tonal / Success Toast` })} ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "outlined", "dataAttributes": { "modal-open": "uikit-demo-modal" }, "data-astro-cid-rcljs46i": true }, { "default": ($$result4) => renderTemplate`
Open Modal
` })} ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "text", "data-astro-cid-rcljs46i": true }, { "default": ($$result4) => renderTemplate`Text Action` })} ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "danger", "id": "toast-error-btn", "data-astro-cid-rcljs46i": true }, { "default": ($$result4) => renderTemplate`Danger / Error Toast` })} </div> <div class="md-row" data-astro-cid-rcljs46i> ${renderComponent($$result3, "MdChip", $$MdChip, { "tone": "neutral", "data-astro-cid-rcljs46i": true }, { "default": ($$result4) => renderTemplate`Neutral` })} ${renderComponent($$result3, "MdChip", $$MdChip, { "tone": "primary", "data-astro-cid-rcljs46i": true }, { "default": ($$result4) => renderTemplate`Primary` })} ${renderComponent($$result3, "MdChip", $$MdChip, { "tone": "secondary", "data-astro-cid-rcljs46i": true }, { "default": ($$result4) => renderTemplate`Secondary` })} ${renderComponent($$result3, "MdChip", $$MdChip, { "tone": "tertiary", "data-astro-cid-rcljs46i": true }, { "default": ($$result4) => renderTemplate`Weighbridge Active` })} ${renderComponent($$result3, "MdChip", $$MdChip, { "tone": "success", "data-astro-cid-rcljs46i": true }, { "default": ($$result4) => renderTemplate`Healthy` })} ${renderComponent($$result3, "MdChip", $$MdChip, { "tone": "error", "data-astro-cid-rcljs46i": true }, { "default": ($$result4) => renderTemplate`Overdue` })} </div> </div> ` })} ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Accessible Form & Weight Preview", "subtitle": "Demonstrates label associations, helper/error text, and tabular numerals", "data-astro-cid-rcljs46i": true }, { "default": ($$result3) => renderTemplate` <form id="uikit-weight-form" class="md-stack" novalidate data-astro-cid-rcljs46i> <div class="form-two-col" data-astro-cid-rcljs46i> ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "demo-gross", "name": "gross_kg", "label": "Gross Weight (kg)", "type": "number", "value": "28450", "numeric": true, "required": true, "helperText": "Total loaded truck weight", "data-astro-cid-rcljs46i": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "demo-tare", "name": "tare_kg", "label": "Tare Weight (kg)", "type": "number", "value": "10200", "numeric": true, "required": true, "helperText": "Empty vehicle weight", "data-astro-cid-rcljs46i": true })} </div> ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "demo-unit", "name": "unit", "label": "Material Category", "options": [
    { value: "20MM", label: "20mm Aggregate" },
    { value: "10MM", label: "10mm Aggregate" },
    { value: "MSAND", label: "M-Sand" }
  ], "value": "20MM", "helperText": "UI preview only \u2014 DB persistence begins in Phase 5+", "data-astro-cid-rcljs46i": true })} <div class="net-preview" data-astro-cid-rcljs46i> <span data-astro-cid-rcljs46i>Calculated Net Weight:</span> <strong id="demo-net-output" class="tabular-nums" data-astro-cid-rcljs46i>18,250 kg (18.250 MT)</strong> </div> </form> ` })} </div> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Data Table (Tabular Numerals & Responsive Scroll)", "subtitle": "Static UI kit preview fixtures for layout verification", "data-astro-cid-rcljs46i": true }, { "default": ($$result3) => renderTemplate` <div class="md-stack" data-astro-cid-rcljs46i> ${renderComponent($$result3, "MdDataTable", $$MdDataTable, { "caption": "Sample Aggregate Rate Table", "columns": sampleColumns, "rows": sampleRows, "data-astro-cid-rcljs46i": true })} ${renderComponent($$result3, "MdDataTable", $$MdDataTable, { "caption": "Empty State Table Example", "columns": sampleColumns, "rows": [], "emptyMessage": "No dispatches recorded for this filter.", "data-astro-cid-rcljs46i": true })} </div> ` })} </div> ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "uikit-demo-modal", "title": "MD3 Modal Dialog Preview", "description": "Supports Escape key dismissal, backdrop click close, and focus restoration to the opener button.", "data-astro-cid-rcljs46i": true }, { "default": ($$result3) => renderTemplate` <p style="margin:0;color:var(--md-sys-color-on-surface-variant);" data-astro-cid-rcljs46i>
Confirming sensitive actions (invoice finalization, stock adjustment approval, booking cancellation)
      will use this dialog pattern in Phases 6–12.
</p>  `, "footer": ($$result3) => renderTemplate`<div data-astro-cid-rcljs46i> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "text", "dataAttributes": { "modal-close": "uikit-demo-modal" }, "data-astro-cid-rcljs46i": true }, { "default": ($$result4) => renderTemplate`
Cancel
` })} ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "filled", "id": "modal-confirm-btn", "data-astro-cid-rcljs46i": true }, { "default": ($$result4) => renderTemplate`
Confirm Preview
` })} </div>` })} ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/ui-kit.astro?astro&type=script&index=0&lang.ts")} `;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/ui-kit.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/ui-kit.astro";
const $$url = "/SBM/ui-kit";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$UiKit,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
