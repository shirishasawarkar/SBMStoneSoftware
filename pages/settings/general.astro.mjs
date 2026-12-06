import { c as createComponent, r as renderComponent, b as renderScript, a as renderTemplate, m as maybeRenderHead } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell, a as $$MdButton } from '../../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../../chunks/MdCard_CbqxAYEi.mjs';
import { $ as $$MdTextField } from '../../chunks/MdTextField_CN1yNA27.mjs';
export { renderers } from '../../renderers.mjs';

const $$General = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "General Settings \u2014 SBM Stone ERP", "activeNav": "general-settings" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg"> <section class="md-page-header"> <div> <h1>Company &amp; Plant Settings</h1> <p>Configure invoice numbering prefixes, challan prefixes, and default operational rules.</p> </div> </section> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Document Prefixes & Operational Defaults" }, { "default": async ($$result3) => renderTemplate` <form id="settings-form" class="md-stack"> <div class="md-grid"> ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "set-inv-prefix", "name": "invoice_prefix", "label": "Invoice Prefix", "placeholder": "INV-2627-" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "set-chl-prefix", "name": "challan_prefix", "label": "Challan Prefix", "placeholder": "CHL-" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "set-bk-prefix", "name": "booking_prefix", "label": "Booking Prefix", "placeholder": "BK-" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "set-gst-state", "name": "default_gst_state", "label": "Default GST State Code", "placeholder": "36" })} </div> <div class="md-row"> ${renderComponent($$result3, "MdButton", $$MdButton, { "id": "settings-save-btn", "type": "submit", "variant": "filled" }, { "default": async ($$result4) => renderTemplate`Save Settings` })} </div> </form> ` })} </div> ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/settings/general.astro?astro&type=script&index=0&lang.ts")}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/settings/general.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/settings/general.astro";
const $$url = "/SBM/settings/general";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$General,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
