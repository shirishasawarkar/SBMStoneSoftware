import { c as createComponent, r as renderComponent, b as renderScript, a as renderTemplate, m as maybeRenderHead } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell, a as $$MdButton, b as $$MdModal } from '../../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../../chunks/MdCard_CbqxAYEi.mjs';
import { $ as $$MdTextField } from '../../chunks/MdTextField_CN1yNA27.mjs';
export { renderers } from '../../renderers.mjs';

const $$Adjustments = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "Stock Adjustments \u2014 SBM Stone ERP", "activeNav": "adjustments" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg"> <section class="md-page-header"> <div> <h1>Authorized Stock Adjustments</h1> <p>Manual stock corrections and explicit negative-stock overrides require documented reason and approval.</p> </div> ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "filled", "dataAttributes": { "modal-open": "adj-modal" } }, { "default": async ($$result3) => renderTemplate`Request Adjustment` })} </section> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Adjustment Requests" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Stock Adjustments</caption> <thead> <tr> <th scope="col">Product</th> <th scope="col" class="md-table__num">Delta Qty</th> <th scope="col">Negative Override</th> <th scope="col">Reason</th> <th scope="col">Requested By</th> <th scope="col">Status</th> <th scope="col">Action</th> </tr> </thead> <tbody id="adj-tbody"> <tr><td colspan="7" class="md-table__empty">Loading adjustments...</td></tr> </tbody> </table> </div> ` })} </div> ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "adj-modal", "title": "Request Stock Adjustment" }, { "default": async ($$result3) => renderTemplate` <form id="adj-form" class="md-stack"> <div class="ctx-field"> <label for="adj-prod">Product</label> <select id="adj-prod" name="product_id" class="ctx-select" required></select> </div> ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "adj-qty", "name": "adjustment_qty", "label": "Adjustment Qty (positive or negative)", "type": "number", "step": "0.001", "required": true, "numeric": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "adj-reason", "name": "reason", "label": "Audit Reason (min 5 chars)", "required": true })} <label style="display:flex;align-items:center;gap:8px;font-size:0.875rem;"> <input id="adj-neg" type="checkbox" name="allow_negative">
Explicitly authorize negative stock balance if insufficient
</label> </form>  `, "footer": async ($$result3) => renderTemplate`<div> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "text", "dataAttributes": { "modal-close": "adj-modal" } }, { "default": async ($$result4) => renderTemplate`Cancel` })} ${renderComponent($$result3, "MdButton", $$MdButton, { "id": "adj-save-btn", "variant": "filled" }, { "default": async ($$result4) => renderTemplate`Submit Request` })} </div>` })} ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/inventory/adjustments.astro?astro&type=script&index=0&lang.ts")}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/inventory/adjustments.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/inventory/adjustments.astro";
const $$url = "/SBM/inventory/adjustments";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Adjustments,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
