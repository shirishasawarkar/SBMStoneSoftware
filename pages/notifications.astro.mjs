import { c as createComponent, r as renderComponent, b as renderScript, a as renderTemplate, m as maybeRenderHead } from '../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell, a as $$MdButton, b as $$MdModal } from '../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../chunks/MdCard_CbqxAYEi.mjs';
import { $ as $$MdSelect } from '../chunks/MdSelect_BaYg8eEP.mjs';
import { $ as $$MdTextField } from '../chunks/MdTextField_CN1yNA27.mjs';
export { renderers } from '../renderers.mjs';

const $$Index = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "Notifications & Reminders \u2014 SBM Stone ERP", "activeNav": "notifications" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg"> <section class="md-page-header"> <div> <h1>Notifications &amp; Reminder Delivery Logs</h1> <p>Monitor compliance expiry &amp; overdue payment alerts and dispatch manual customer reminders.</p> </div> <div class="md-row"> ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "tonal", "id": "run-reminders-btn" }, { "default": async ($$result3) => renderTemplate`Run Daily Reminders Now` })} ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "filled", "dataAttributes": { "modal-open": "cust-rem-modal" } }, { "default": async ($$result3) => renderTemplate`Send Customer Reminder` })} </div> </section> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "In-App Alert Inbox" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Notifications</caption> <thead> <tr> <th scope="col">Severity</th> <th scope="col">Category</th> <th scope="col">Title</th> <th scope="col">Details</th> <th scope="col">Status</th> <th scope="col">Action</th> </tr> </thead> <tbody id="notif-tbody"> <tr><td colspan="6" class="md-table__empty">Loading notifications...</td></tr> </tbody> </table> </div> ` })} ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Outbound Reminder Logs" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Notification Logs</caption> <thead> <tr> <th scope="col">Timestamp</th> <th scope="col">Channel</th> <th scope="col">Recipient</th> <th scope="col">Template</th> <th scope="col">Preview</th> <th scope="col">Status</th> </tr> </thead> <tbody id="nlog-tbody"> <tr><td colspan="6" class="md-table__empty">Loading delivery logs...</td></tr> </tbody> </table> </div> ` })} </div> ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "cust-rem-modal", "title": "Send Customer Payment Reminder" }, { "default": async ($$result3) => renderTemplate` <form id="cust-rem-form" class="md-stack"> <div class="md-form-grid"> ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "cr_cust", "name": "customer_id", "label": "Customer", "required": true, "options": [{ value: "", label: "Select customer..." }] })} ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "cr_chan", "name": "channel", "label": "Channel", "value": "BOTH", "options": [
    { value: "BOTH", label: "Email + SMS" },
    { value: "EMAIL", label: "Email Only" },
    { value: "SMS", label: "SMS Only" }
  ] })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "cr_note", "name": "note", "label": "Custom Note (optional)" })} </div> <div class="md-row md-row--end"> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "filled", "type": "submit" }, { "default": async ($$result4) => renderTemplate`Dispatch Reminder` })} </div> </form> ` })} ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/notifications/index.astro?astro&type=script&index=0&lang.ts")}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/notifications/index.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/notifications/index.astro";
const $$url = "/SBM/notifications";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Index,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
