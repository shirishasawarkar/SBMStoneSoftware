import { c as createComponent, r as renderComponent, b as renderScript, a as renderTemplate, m as maybeRenderHead } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell, a as $$MdButton, b as $$MdModal } from '../../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../../chunks/MdCard_CbqxAYEi.mjs';
import { $ as $$MdTextField } from '../../chunks/MdTextField_CN1yNA27.mjs';
export { renderers } from '../../renderers.mjs';

const $$Bills = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "Supplier Bills \u2014 SBM Stone ERP", "activeNav": "supplier-bills" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg"> <section class="md-page-header"> <div> <h1>Supplier Bills</h1> <p>Record raw boulder, diesel, spares, and transport vendor bills.</p> </div> ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "filled", "dataAttributes": { "modal-open": "bill-modal" } }, { "default": async ($$result3) => renderTemplate`New Supplier Bill` })} </section> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Vendor Payables" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Supplier Bills</caption> <thead> <tr> <th scope="col">Bill #</th> <th scope="col">Bill Date</th> <th scope="col">Due Date</th> <th scope="col">Supplier</th> <th scope="col" class="md-table__num">Total</th> <th scope="col" class="md-table__num">Paid</th> <th scope="col">Status</th> </tr> </thead> <tbody id="bills-tbody"> <tr><td colspan="7" class="md-table__empty">Loading supplier bills...</td></tr> </tbody> </table> </div> ` })} </div> ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "bill-modal", "title": "Record Supplier Bill" }, { "default": async ($$result3) => renderTemplate` <form id="bill-form" class="md-stack"> <div class="ctx-field"> <label for="sb-sup">Supplier</label> <select id="sb-sup" name="supplier_id" class="ctx-select" required></select> </div> ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "sb-num", "name": "bill_number", "label": "Supplier Bill #", "required": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "sb-date", "name": "bill_date", "label": "Bill Date", "type": "date", "required": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "sb-due", "name": "due_date", "label": "Due Date", "type": "date", "required": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "sb-inr", "name": "total_inr", "label": "Total Amount (\u20B9)", "type": "number", "step": "0.01", "required": true, "numeric": true })} </form>  `, "footer": async ($$result3) => renderTemplate`<div> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "text", "dataAttributes": { "modal-close": "bill-modal" } }, { "default": async ($$result4) => renderTemplate`Cancel` })} ${renderComponent($$result3, "MdButton", $$MdButton, { "id": "sb-save-btn", "variant": "filled" }, { "default": async ($$result4) => renderTemplate`Post Bill` })} </div>` })} ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/finance/bills.astro?astro&type=script&index=0&lang.ts")}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/finance/bills.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/finance/bills.astro";
const $$url = "/SBM/finance/bills";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Bills,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
