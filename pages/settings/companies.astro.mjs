import { c as createComponent, r as renderComponent, b as renderScript, a as renderTemplate, m as maybeRenderHead } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell, a as $$MdButton, b as $$MdModal } from '../../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../../chunks/MdCard_CbqxAYEi.mjs';
import { $ as $$MdTextField } from '../../chunks/MdTextField_CN1yNA27.mjs';
export { renderers } from '../../renderers.mjs';

const $$Companies = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "Companies \u2014 SBM Stone ERP", "activeNav": "companies" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg"> <section class="md-page-header"> <div> <h1>Companies</h1> <p>Manage legal entities, GSTIN/PAN metadata, and base currency configuration.</p> </div> ${renderComponent($$result2, "MdButton", $$MdButton, { "id": "new-company-btn", "variant": "filled", "dataAttributes": { "modal-open": "company-modal" } }, { "default": async ($$result3) => renderTemplate`
New Company
` })} </section> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Registered Companies", "subtitle": "Scoped to your authorized memberships" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Companies</caption> <thead> <tr> <th scope="col">Code</th> <th scope="col">Trade Name</th> <th scope="col">Legal Name</th> <th scope="col">GSTIN</th> <th scope="col">Status</th> </tr> </thead> <tbody id="companies-tbody"> <tr><td colspan="5" class="md-table__empty">Loading companies...</td></tr> </tbody> </table> </div> ` })} </div> ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "company-modal", "title": "Create Company", "description": "Super Admin privileges are required to provision a new company." }, { "default": async ($$result3) => renderTemplate` <form id="company-form" class="md-stack"> ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "co-code", "name": "code", "label": "Company Code", "required": true, "placeholder": "SBM-02" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "co-legal", "name": "legal_name", "label": "Legal Name", "required": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "co-trade", "name": "trade_name", "label": "Trade Name", "required": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "co-gstin", "name": "gstin", "label": "GSTIN" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "co-pan", "name": "pan", "label": "PAN" })} </form>  `, "footer": async ($$result3) => renderTemplate`<div> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "text", "dataAttributes": { "modal-close": "company-modal" } }, { "default": async ($$result4) => renderTemplate`Cancel` })} ${renderComponent($$result3, "MdButton", $$MdButton, { "id": "co-save-btn", "variant": "filled" }, { "default": async ($$result4) => renderTemplate`Save Company` })} </div>` })} ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/settings/companies.astro?astro&type=script&index=0&lang.ts")}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/settings/companies.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/settings/companies.astro";
const $$url = "/SBM/settings/companies";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Companies,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
