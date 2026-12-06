import { c as createComponent, r as renderComponent, b as renderScript, a as renderTemplate, m as maybeRenderHead } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell, a as $$MdButton, b as $$MdModal } from '../../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../../chunks/MdCard_CbqxAYEi.mjs';
import { $ as $$MdTextField } from '../../chunks/MdTextField_CN1yNA27.mjs';
export { renderers } from '../../renderers.mjs';

const $$Quotations = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "Quotations \u2014 SBM Stone ERP", "activeNav": "quotations" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg"> <section class="md-page-header"> <div> <h1>Commercial Quotations</h1> <p>Prepare customer quotes and convert accepted quotations into forward bookings.</p> </div> ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "filled", "dataAttributes": { "modal-open": "quote-modal" } }, { "default": async ($$result3) => renderTemplate`New Quotation` })} </section> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Plant Quotations" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Quotations</caption> <thead> <tr> <th scope="col">Quote #</th> <th scope="col">Customer</th> <th scope="col">Quote Date</th> <th scope="col">Valid Until</th> <th scope="col" class="md-table__num">Total (Incl. GST)</th> <th scope="col">Status</th> <th scope="col">Action</th> </tr> </thead> <tbody id="quotes-tbody"> <tr><td colspan="7" class="md-table__empty">Loading quotations...</td></tr> </tbody> </table> </div> ` })} </div> ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "quote-modal", "title": "Create Quotation" }, { "default": async ($$result3) => renderTemplate` <form id="quote-form" class="md-stack"> <div class="ctx-field"> <label for="qt-cust">Customer</label> <select id="qt-cust" name="customer_id" class="ctx-select" required></select> </div> ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "qt-date", "name": "quote_date", "label": "Quote Date", "type": "date", "required": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "qt-valid", "name": "valid_until", "label": "Valid Until", "type": "date", "required": true })} <div class="ctx-field"> <label for="qt-prod">Product</label> <select id="qt-prod" name="product_id" class="ctx-select" required></select> </div> ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "qt-qty", "name": "quantity", "label": "Quantity", "type": "number", "step": "0.001", "required": true, "numeric": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "qt-rate", "name": "rate_inr", "label": "Unit Rate (\u20B9)", "type": "number", "step": "0.01", "required": true, "numeric": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "qt-notes", "name": "notes", "label": "Notes" })} </form>  `, "footer": async ($$result3) => renderTemplate`<div> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "text", "dataAttributes": { "modal-close": "quote-modal" } }, { "default": async ($$result4) => renderTemplate`Cancel` })} ${renderComponent($$result3, "MdButton", $$MdButton, { "id": "qt-save-btn", "variant": "filled" }, { "default": async ($$result4) => renderTemplate`Create Quote` })} </div>` })} ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/commercial/quotations.astro?astro&type=script&index=0&lang.ts")}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/commercial/quotations.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/commercial/quotations.astro";
const $$url = "/SBM/commercial/quotations";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Quotations,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
