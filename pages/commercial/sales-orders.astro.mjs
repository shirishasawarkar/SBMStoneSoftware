import { c as createComponent, r as renderComponent, b as renderScript, a as renderTemplate, m as maybeRenderHead } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell, a as $$MdButton, b as $$MdModal } from '../../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../../chunks/MdCard_CbqxAYEi.mjs';
import { $ as $$MdTextField } from '../../chunks/MdTextField_CN1yNA27.mjs';
export { renderers } from '../../renderers.mjs';

const $$SalesOrders = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "Sales Orders \u2014 SBM Stone ERP", "activeNav": "sales-orders" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg"> <section class="md-page-header"> <div> <h1>Sales Orders</h1> <p>Confirmed delivery orders linked optionally to customer forward bookings.</p> </div> ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "filled", "dataAttributes": { "modal-open": "so-modal" } }, { "default": async ($$result3) => renderTemplate`New Sales Order` })} </section> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Active Plant Sales Orders" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Sales Orders</caption> <thead> <tr> <th scope="col">Order #</th> <th scope="col">Date</th> <th scope="col">Customer</th> <th scope="col">Booking #</th> <th scope="col">Product</th> <th scope="col" class="md-table__num">Ordered Qty</th> <th scope="col">Delivery Site</th> <th scope="col">Status</th> </tr> </thead> <tbody id="so-tbody"> <tr><td colspan="8" class="md-table__empty">Loading sales orders...</td></tr> </tbody> </table> </div> ` })} </div> ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "so-modal", "title": "Create Sales Order" }, { "default": async ($$result3) => renderTemplate` <form id="so-form" class="md-stack"> <div class="ctx-field"> <label for="so-cust">Customer</label> <select id="so-cust" name="customer_id" class="ctx-select" required></select> </div> <div class="ctx-field"> <label for="so-bk">Booking (Optional)</label> <select id="so-bk" name="booking_id" class="ctx-select"></select> </div> <div class="ctx-field"> <label for="so-prod">Product</label> <select id="so-prod" name="product_id" class="ctx-select" required></select> </div> ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "so-date", "name": "order_date", "label": "Order Date", "type": "date", "required": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "so-qty", "name": "ordered_qty", "label": "Ordered Quantity", "type": "number", "step": "0.001", "required": true, "numeric": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "so-site", "name": "delivery_site", "label": "Delivery Site" })} </form>  `, "footer": async ($$result3) => renderTemplate`<div> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "text", "dataAttributes": { "modal-close": "so-modal" } }, { "default": async ($$result4) => renderTemplate`Cancel` })} ${renderComponent($$result3, "MdButton", $$MdButton, { "id": "so-save-btn", "variant": "filled" }, { "default": async ($$result4) => renderTemplate`Save Order` })} </div>` })} ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/commercial/sales-orders.astro?astro&type=script&index=0&lang.ts")}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/commercial/sales-orders.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/commercial/sales-orders.astro";
const $$url = "/SBM/commercial/sales-orders";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$SalesOrders,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
