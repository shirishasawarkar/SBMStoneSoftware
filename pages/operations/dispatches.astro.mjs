import { c as createComponent, r as renderComponent, b as renderScript, a as renderTemplate, m as maybeRenderHead } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell, a as $$MdButton, b as $$MdModal } from '../../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../../chunks/MdCard_CbqxAYEi.mjs';
import { $ as $$MdTextField } from '../../chunks/MdTextField_CN1yNA27.mjs';
export { renderers } from '../../renderers.mjs';

const $$Dispatches = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "Dispatches & Delivery \u2014 SBM Stone ERP", "activeNav": "dispatches" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg"> <section class="md-page-header"> <div> <h1>Dispatches &amp; Delivery</h1> <p>Issue multi-dispatch challans against bookings with server-locked balance checks.</p> </div> ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "filled", "dataAttributes": { "modal-open": "dispatch-modal" } }, { "default": async ($$result3) => renderTemplate`New Dispatch` })} </section> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Dispatch & Challan Register" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Dispatches</caption> <thead> <tr> <th scope="col">Dispatch #</th> <th scope="col">Challan #</th> <th scope="col">Date</th> <th scope="col">Customer</th> <th scope="col">Booking #</th> <th scope="col">Product</th> <th scope="col" class="md-table__num">Qty</th> <th scope="col" class="md-table__num">Amount</th> <th scope="col">Delivery</th> <th scope="col">Action</th> </tr> </thead> <tbody id="disp-tbody"> <tr><td colspan="10" class="md-table__empty">Loading dispatches...</td></tr> </tbody> </table> </div> ` })} </div> ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "dispatch-modal", "title": "Create Material Dispatch" }, { "default": async ($$result3) => renderTemplate` <form id="dispatch-form" class="md-stack"> <div class="ctx-field"> <label for="dp-cust">Customer</label> <select id="dp-cust" name="customer_id" class="ctx-select" required></select> </div> <div class="ctx-field"> <label for="dp-bk">Booking (Optional)</label> <select id="dp-bk" name="booking_id" class="ctx-select"></select> </div> <div class="ctx-field"> <label for="dp-prod">Product</label> <select id="dp-prod" name="product_id" class="ctx-select" required></select> </div> <div class="ctx-field"> <label for="dp-wb">Weighbridge Ticket (Optional)</label> <select id="dp-wb" name="weighbridge_entry_id" class="ctx-select"></select> </div> ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "dp-date", "name": "dispatch_date", "label": "Dispatch Date", "type": "date", "required": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "dp-qty", "name": "quantity", "label": "Quantity", "type": "number", "step": "0.001", "required": true, "numeric": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "dp-rate", "name": "rate_inr", "label": "Rate (\u20B9)", "type": "number", "step": "0.01", "required": true, "numeric": true })} </form>  `, "footer": async ($$result3) => renderTemplate`<div> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "text", "dataAttributes": { "modal-close": "dispatch-modal" } }, { "default": async ($$result4) => renderTemplate`Cancel` })} ${renderComponent($$result3, "MdButton", $$MdButton, { "id": "dp-save-btn", "variant": "filled" }, { "default": async ($$result4) => renderTemplate`Create Dispatch` })} </div>` })} ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/operations/dispatches.astro?astro&type=script&index=0&lang.ts")}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/operations/dispatches.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/operations/dispatches.astro";
const $$url = "/SBM/operations/dispatches";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Dispatches,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
