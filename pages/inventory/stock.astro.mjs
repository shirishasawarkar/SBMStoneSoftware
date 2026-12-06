import { c as createComponent, r as renderComponent, b as renderScript, a as renderTemplate, m as maybeRenderHead } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell, a as $$MdButton, b as $$MdModal } from '../../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../../chunks/MdCard_CbqxAYEi.mjs';
import { $ as $$MdTextField } from '../../chunks/MdTextField_CN1yNA27.mjs';
export { renderers } from '../../renderers.mjs';

const $$Stock = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "Stock & Ledger \u2014 SBM Stone ERP", "activeNav": "inventory" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg"> <section class="md-page-header"> <div> <h1>Plant Inventory &amp; Stock Ledger</h1> <p>Live raw boulder and finished aggregate balances backed by an immutable append-only ledger.</p> </div> ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "filled", "dataAttributes": { "modal-open": "inward-modal" } }, { "default": async ($$result3) => renderTemplate`Record Inward Stock` })} </section> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Current Plant Stock" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Current Stock</caption> <thead> <tr> <th scope="col">SKU</th> <th scope="col">Material</th> <th scope="col">Category</th> <th scope="col">Unit</th> <th scope="col" class="md-table__num">Current Qty</th> </tr> </thead> <tbody id="inv-tbody"> <tr><td colspan="5" class="md-table__empty">Loading inventory...</td></tr> </tbody> </table> </div> ` })} ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Immutable Stock Transaction Ledger" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Stock Transactions</caption> <thead> <tr> <th scope="col">Timestamp</th> <th scope="col">Product</th> <th scope="col">Type</th> <th scope="col" class="md-table__num">Delta</th> <th scope="col" class="md-table__num">Balance After</th> <th scope="col">Reason / Ref</th> </tr> </thead> <tbody id="ledger-tbody"> <tr><td colspan="6" class="md-table__empty">Loading ledger...</td></tr> </tbody> </table> </div> ` })} </div> ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "inward-modal", "title": "Record Inward Stock (Raw / Purchase)" }, { "default": async ($$result3) => renderTemplate` <form id="inward-form" class="md-stack"> <div class="ctx-field"> <label for="inw-prod">Product</label> <select id="inw-prod" name="product_id" class="ctx-select" required></select> </div> ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "inw-qty", "name": "quantity", "label": "Quantity", "type": "number", "step": "0.001", "required": true, "numeric": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "inw-reason", "name": "reason", "label": "Supplier / Ticket Reference", "value": "Raw boulder inward receipt" })} </form>  `, "footer": async ($$result3) => renderTemplate`<div> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "text", "dataAttributes": { "modal-close": "inward-modal" } }, { "default": async ($$result4) => renderTemplate`Cancel` })} ${renderComponent($$result3, "MdButton", $$MdButton, { "id": "inw-save-btn", "variant": "filled" }, { "default": async ($$result4) => renderTemplate`Post Inward` })} </div>` })} ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/inventory/stock.astro?astro&type=script&index=0&lang.ts")}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/inventory/stock.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/inventory/stock.astro";
const $$url = "/SBM/inventory/stock";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Stock,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
