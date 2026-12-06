import { c as createComponent, r as renderComponent, b as renderScript, a as renderTemplate, m as maybeRenderHead } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell, a as $$MdButton, b as $$MdModal } from '../../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../../chunks/MdCard_CbqxAYEi.mjs';
import { $ as $$MdChip } from '../../chunks/MdChip_D1uaNUab.mjs';
import { $ as $$MdSelect } from '../../chunks/MdSelect_BaYg8eEP.mjs';
import { $ as $$MdTextField } from '../../chunks/MdTextField_CN1yNA27.mjs';
export { renderers } from '../../renderers.mjs';

const $$Advances = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "Customer Advances \u2014 SBM Stone ERP", "activeNav": "advances" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg"> <section class="md-page-header"> <div> ${renderComponent($$result2, "MdChip", $$MdChip, { "tone": "tertiary" }, { "default": async ($$result3) => renderTemplate`Customer Liability (Separate from Revenue)` })} <h1 style="margin-top:var(--space-2);">Customer Advance Receipts</h1> <p>Advance deposits are held separately from earned invoice revenue until explicitly allocated in Phase 9.</p> </div> ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "filled", "dataAttributes": { "modal-open": "advance-modal" } }, { "default": async ($$result3) => renderTemplate`Record Advance` })} </section> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Advance Liability Ledger" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Customer Advances</caption> <thead> <tr> <th scope="col">Receipt #</th> <th scope="col">Date</th> <th scope="col">Customer</th> <th scope="col">Booking #</th> <th scope="col">Mode</th> <th scope="col" class="md-table__num">Received</th> <th scope="col" class="md-table__num">Unallocated</th> <th scope="col">Status</th> </tr> </thead> <tbody id="advances-tbody"> <tr><td colspan="8" class="md-table__empty">Loading advances...</td></tr> </tbody> </table> </div> ` })} </div> ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "advance-modal", "title": "Record Customer Advance" }, { "default": async ($$result3) => renderTemplate` <form id="advance-form" class="md-stack"> <div class="ctx-field"> <label for="adv-cust">Customer</label> <select id="adv-cust" name="customer_id" class="ctx-select" required></select> </div> <div class="ctx-field"> <label for="adv-bk">Booking (Optional)</label> <select id="adv-bk" name="booking_id" class="ctx-select"></select> </div> ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "adv-date", "name": "received_date", "label": "Received Date", "type": "date", "required": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "adv-inr", "name": "amount_inr", "label": "Advance Amount (\u20B9)", "type": "number", "step": "0.01", "required": true, "numeric": true })} ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "adv-mode", "name": "payment_mode", "label": "Payment Mode", "options": [
    { value: "NEFT_RTGS", label: "NEFT / RTGS" },
    { value: "UPI", label: "UPI" },
    { value: "CASH", label: "Cash" },
    { value: "CHEQUE", label: "Cheque" }
  ], "value": "NEFT_RTGS" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "adv-ref", "name": "reference_no", "label": "UTR / Reference No." })} </form>  `, "footer": async ($$result3) => renderTemplate`<div> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "text", "dataAttributes": { "modal-close": "advance-modal" } }, { "default": async ($$result4) => renderTemplate`Cancel` })} ${renderComponent($$result3, "MdButton", $$MdButton, { "id": "adv-save-btn", "variant": "filled" }, { "default": async ($$result4) => renderTemplate`Save Advance` })} </div>` })} ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/commercial/advances.astro?astro&type=script&index=0&lang.ts")}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/commercial/advances.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/commercial/advances.astro";
const $$url = "/SBM/commercial/advances";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Advances,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
