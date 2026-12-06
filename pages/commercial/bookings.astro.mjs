import { c as createComponent, r as renderComponent, b as renderScript, a as renderTemplate, m as maybeRenderHead } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell, a as $$MdButton, b as $$MdModal } from '../../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../../chunks/MdCard_CbqxAYEi.mjs';
import { $ as $$MdTextField } from '../../chunks/MdTextField_CN1yNA27.mjs';
export { renderers } from '../../renderers.mjs';

const $$Bookings = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "Customer Bookings \u2014 SBM Stone ERP", "activeNav": "bookings" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg"> <section class="md-page-header"> <div> <h1>Customer Bookings</h1> <p>Track forward quantity commitments, multi-dispatch progress, and cancellations.</p> </div> ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "filled", "dataAttributes": { "modal-open": "booking-modal" } }, { "default": async ($$result3) => renderTemplate`New Booking` })} </section> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Active Plant Bookings" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Customer Bookings</caption> <thead> <tr> <th scope="col">Booking #</th> <th scope="col">Customer</th> <th scope="col">Product</th> <th scope="col" class="md-table__num">Booked</th> <th scope="col" class="md-table__num">Dispatched</th> <th scope="col" class="md-table__num">Cancelled</th> <th scope="col" class="md-table__num">Remaining</th> <th scope="col" class="md-table__num">Agreed Rate</th> <th scope="col">Status</th> </tr> </thead> <tbody id="bookings-tbody"> <tr><td colspan="9" class="md-table__empty">Loading bookings...</td></tr> </tbody> </table> </div> ` })} </div> ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "booking-modal", "title": "Create Customer Booking" }, { "default": async ($$result3) => renderTemplate` <form id="booking-form" class="md-stack"> <div class="ctx-field"> <label for="bk-cust">Customer</label> <select id="bk-cust" name="customer_id" class="ctx-select" required></select> </div> <div class="ctx-field"> <label for="bk-prod">Product</label> <select id="bk-prod" name="product_id" class="ctx-select" required></select> </div> ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "bk-date", "name": "booking_date", "label": "Booking Date", "type": "date", "required": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "bk-qty", "name": "booked_qty", "label": "Booked Quantity", "type": "number", "step": "0.001", "required": true, "numeric": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "bk-rate", "name": "rate_inr", "label": "Agreed Rate (\u20B9)", "type": "number", "step": "0.01", "required": true, "numeric": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "bk-notes", "name": "notes", "label": "Notes" })} </form>  `, "footer": async ($$result3) => renderTemplate`<div> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "text", "dataAttributes": { "modal-close": "booking-modal" } }, { "default": async ($$result4) => renderTemplate`Cancel` })} ${renderComponent($$result3, "MdButton", $$MdButton, { "id": "bk-save-btn", "variant": "filled" }, { "default": async ($$result4) => renderTemplate`Save Booking` })} </div>` })} ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/commercial/bookings.astro?astro&type=script&index=0&lang.ts")}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/commercial/bookings.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/commercial/bookings.astro";
const $$url = "/SBM/commercial/bookings";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Bookings,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
