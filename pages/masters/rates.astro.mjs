import { c as createComponent, r as renderComponent, b as renderScript, a as renderTemplate, m as maybeRenderHead } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell, a as $$MdButton, b as $$MdModal } from '../../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../../chunks/MdCard_CbqxAYEi.mjs';
import { $ as $$MdTextField } from '../../chunks/MdTextField_CN1yNA27.mjs';
export { renderers } from '../../renderers.mjs';

const $$Rates = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "Product Rates \u2014 SBM Stone ERP", "activeNav": "rates" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg"> <section class="md-page-header"> <div> <h1>Product Pricing &amp; Rate History</h1> <p>Effective-dated plant standard rates and customer-specific price overrides (stored in paise).</p> </div> ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "filled", "dataAttributes": { "modal-open": "rate-modal" } }, { "default": async ($$result3) => renderTemplate`Add Rate` })} </section> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Test Effective Rate Resolution" }, { "default": async ($$result3) => renderTemplate` <div class="md-row"> <select id="res-product" class="ctx-select" aria-label="Select product"></select> <select id="res-customer" class="ctx-select" aria-label="Select customer optional"></select> <input id="res-date" type="date" class="ctx-select" aria-label="Effective date"> ${renderComponent($$result3, "MdButton", $$MdButton, { "id": "res-btn", "variant": "tonal" }, { "default": async ($$result4) => renderTemplate`Resolve Rate` })} <strong id="res-output" class="tabular-nums"></strong> </div> ` })} ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Rate History" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Product Rates</caption> <thead> <tr> <th scope="col">Plant</th> <th scope="col">Product</th> <th scope="col">Customer Override</th> <th scope="col">Unit</th> <th scope="col" class="md-table__num">Rate</th> <th scope="col">Effective From</th> <th scope="col">Effective To</th> </tr> </thead> <tbody id="rates-tbody"> <tr><td colspan="7" class="md-table__empty">Loading rates...</td></tr> </tbody> </table> </div> ` })} </div> ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "rate-modal", "title": "Add Effective-Dated Rate" }, { "default": async ($$result3) => renderTemplate` <form id="rate-form" class="md-stack"> <div class="ctx-field"> <label for="rt-product">Product</label> <select id="rt-product" name="product_id" class="ctx-select" required></select> </div> <div class="ctx-field"> <label for="rt-customer">Customer (Leave blank for Plant Standard Rate)</label> <select id="rt-customer" name="customer_id" class="ctx-select"></select> </div> ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "rt-inr", "name": "rate_inr", "label": "Rate (\u20B9)", "type": "number", "step": "0.01", "required": true, "numeric": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "rt-from", "name": "effective_from", "label": "Effective From", "type": "date", "required": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "rt-to", "name": "effective_to", "label": "Effective To (Optional)", "type": "date" })} </form>  `, "footer": async ($$result3) => renderTemplate`<div> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "text", "dataAttributes": { "modal-close": "rate-modal" } }, { "default": async ($$result4) => renderTemplate`Cancel` })} ${renderComponent($$result3, "MdButton", $$MdButton, { "id": "rt-save-btn", "variant": "filled" }, { "default": async ($$result4) => renderTemplate`Save Rate` })} </div>` })} ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/masters/rates.astro?astro&type=script&index=0&lang.ts")}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/masters/rates.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/masters/rates.astro";
const $$url = "/SBM/masters/rates";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Rates,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
