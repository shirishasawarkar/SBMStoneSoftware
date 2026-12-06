import { c as createComponent, r as renderComponent, b as renderScript, a as renderTemplate, m as maybeRenderHead } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell, a as $$MdButton, b as $$MdModal } from '../../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../../chunks/MdCard_CbqxAYEi.mjs';
import { $ as $$MdSelect } from '../../chunks/MdSelect_BaYg8eEP.mjs';
import { $ as $$MdTextField } from '../../chunks/MdTextField_CN1yNA27.mjs';
export { renderers } from '../../renderers.mjs';

const $$Payments = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "Payments & Allocations \u2014 SBM Stone ERP", "activeNav": "payments" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg"> <section class="md-page-header"> <div> <h1>Payments &amp; Allocations</h1> <p>Record customer receipts and supplier payouts, and settle invoices using receipts or customer advances.</p> </div> <div class="md-row"> ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "tonal", "dataAttributes": { "modal-open": "alloc-modal" } }, { "default": async ($$result3) => renderTemplate`Allocate to Invoice` })} ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "filled", "dataAttributes": { "modal-open": "pay-modal" } }, { "default": async ($$result3) => renderTemplate`Record Payment` })} </div> </section> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Receipts & Payouts" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Payments</caption> <thead> <tr> <th scope="col">Payment #</th> <th scope="col">Date</th> <th scope="col">Direction</th> <th scope="col">Party</th> <th scope="col">Mode</th> <th scope="col" class="md-table__num">Amount</th> <th scope="col" class="md-table__num">Unallocated</th> </tr> </thead> <tbody id="pay-tbody"> <tr><td colspan="7" class="md-table__empty">Loading payments...</td></tr> </tbody> </table> </div> ` })} </div> ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "pay-modal", "title": "Record Payment / Receipt" }, { "default": async ($$result3) => renderTemplate` <form id="pay-form" class="md-stack"> ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "py-dir", "name": "direction", "label": "Direction", "options": [
    { value: "RECEIPT_FROM_CUSTOMER", label: "Receipt from Customer" },
    { value: "PAYMENT_TO_SUPPLIER", label: "Payment to Supplier" }
  ], "value": "RECEIPT_FROM_CUSTOMER" })} <div class="ctx-field"> <label for="py-party">Customer / Supplier</label> <select id="py-party" name="party_id" class="ctx-select" required></select> </div> ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "py-date", "name": "payment_date", "label": "Date", "type": "date", "required": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "py-inr", "name": "amount_inr", "label": "Amount (\u20B9)", "type": "number", "step": "0.01", "required": true, "numeric": true })} ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "py-mode", "name": "payment_mode", "label": "Mode", "options": [
    { value: "NEFT_RTGS", label: "NEFT / RTGS" },
    { value: "UPI", label: "UPI" },
    { value: "CASH", label: "Cash" },
    { value: "CHEQUE", label: "Cheque" }
  ], "value": "NEFT_RTGS" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "py-ref", "name": "reference_no", "label": "Reference / UTR" })} </form>  `, "footer": async ($$result3) => renderTemplate`<div> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "text", "dataAttributes": { "modal-close": "pay-modal" } }, { "default": async ($$result4) => renderTemplate`Cancel` })} ${renderComponent($$result3, "MdButton", $$MdButton, { "id": "py-save-btn", "variant": "filled" }, { "default": async ($$result4) => renderTemplate`Save Payment` })} </div>` })} ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "alloc-modal", "title": "Allocate Receipt to Finalized Invoice" }, { "default": async ($$result3) => renderTemplate` <form id="alloc-form" class="md-stack"> <div class="ctx-field"> <label for="al-pay">Unallocated Customer Receipt</label> <select id="al-pay" name="payment_id" class="ctx-select" required></select> </div> <div class="ctx-field"> <label for="al-inv">Finalized Invoice</label> <select id="al-inv" name="target_id" class="ctx-select" required></select> </div> ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "al-inr", "name": "allocated_inr", "label": "Allocate Amount (\u20B9)", "type": "number", "step": "0.01", "required": true, "numeric": true })} </form>  `, "footer": async ($$result3) => renderTemplate`<div> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "text", "dataAttributes": { "modal-close": "alloc-modal" } }, { "default": async ($$result4) => renderTemplate`Cancel` })} ${renderComponent($$result3, "MdButton", $$MdButton, { "id": "al-save-btn", "variant": "filled" }, { "default": async ($$result4) => renderTemplate`Allocate` })} </div>` })} ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/finance/payments.astro?astro&type=script&index=0&lang.ts")}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/finance/payments.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/finance/payments.astro";
const $$url = "/SBM/finance/payments";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Payments,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
