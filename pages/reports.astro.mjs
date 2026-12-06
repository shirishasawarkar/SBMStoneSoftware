import { c as createComponent, r as renderComponent, b as renderScript, a as renderTemplate, m as maybeRenderHead } from '../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell, a as $$MdButton } from '../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../chunks/MdCard_CbqxAYEi.mjs';
import { $ as $$MdSelect } from '../chunks/MdSelect_BaYg8eEP.mjs';
import { $ as $$MdTextField } from '../chunks/MdTextField_CN1yNA27.mjs';
export { renderers } from '../renderers.mjs';

const $$Index = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "Reports & Party Statements \u2014 SBM Stone ERP", "activeNav": "reports" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg"> <section class="md-page-header"> <div> <h1>Operational, GST &amp; Party Statements</h1> <p>Indexed reconciliation reports with formula-safe CSV export and RBAC plant scoping.</p> </div> <div class="md-row"> ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "tonal", "id": "btn-export-csv" }, { "default": async ($$result3) => renderTemplate`Export Active Report CSV` })} </div> </section> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Filters & Report View" }, { "default": async ($$result3) => renderTemplate` <div class="md-form-grid"> ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "rpt_type", "name": "report_type", "label": "Report", "value": "production", "options": [
    { value: "production", label: "Production & Yield Report" },
    { value: "sales", label: "Sales & Dispatch Summary" },
    { value: "inventory", label: "Inventory Stock Valuation" },
    { value: "financial/gst", label: "GST Sales Register" },
    { value: "plant-comparison", label: "Crusher Unit Summary" }
  ] })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "rpt_from", "name": "from", "label": "From Date", "type": "date" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "rpt_to", "name": "to", "label": "To Date", "type": "date" })} </div> <div class="md-row md-row--end" style="margin-top:var(--space-3);"> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "filled", "id": "btn-run-report" }, { "default": async ($$result4) => renderTemplate`Run Report` })} </div> ` })} ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Report Results" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Report Table</caption> <thead id="rpt-thead"></thead> <tbody id="rpt-tbody"> <tr><td class="md-table__empty">Select a report and click Run Report.</td></tr> </tbody> </table> </div> ` })} ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Customer / Supplier Ledger Statement" }, { "default": async ($$result3) => renderTemplate` <form id="stmt-form" class="md-stack"> <div class="md-form-grid"> ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "st_ptype", "name": "partyType", "label": "Party Type", "value": "CUSTOMER", "options": [
    { value: "CUSTOMER", label: "CUSTOMER" },
    { value: "SUPPLIER", label: "SUPPLIER" }
  ] })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "st_pid", "name": "partyId", "label": "Party ID", "type": "number", "min": "1", "value": "1", "required": true })} <div class="md-row" style="align-items:end;"> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "filled", "type": "submit" }, { "default": async ($$result4) => renderTemplate`Load Statement` })} </div> </div> </form> <div class="md-table-wrap" style="margin-top:var(--space-3);"> <table class="md-table"> <caption class="sr-only">Party Statement</caption> <thead> <tr> <th scope="col">Date</th> <th scope="col">Ref #</th> <th scope="col">Type</th> <th scope="col" class="md-table__num">Debit</th> <th scope="col" class="md-table__num">Credit</th> <th scope="col" class="md-table__num">Balance</th> </tr> </thead> <tbody id="stmt-tbody"> <tr><td colspan="6" class="md-table__empty">Select a party to load statement.</td></tr> </tbody> </table> </div> <p id="stmt-summary" style="margin-top:var(--space-2);font-weight:700;"></p> ` })} </div> ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/reports/index.astro?astro&type=script&index=0&lang.ts")}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/reports/index.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/reports/index.astro";
const $$url = "/SBM/reports";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Index,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
