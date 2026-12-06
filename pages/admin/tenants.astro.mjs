import { c as createComponent, r as renderComponent, b as renderScript, a as renderTemplate, m as maybeRenderHead } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell, a as $$MdButton, b as $$MdModal } from '../../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../../chunks/MdCard_CbqxAYEi.mjs';
import { $ as $$MdSelect } from '../../chunks/MdSelect_BaYg8eEP.mjs';
import { $ as $$MdTextField } from '../../chunks/MdTextField_CN1yNA27.mjs';
export { renderers } from '../../renderers.mjs';

const $$Tenants = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "SaaS Tenants & Subscriptions \u2014 SBM Stone ERP", "activeNav": "saas-tenants" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg"> <section class="md-page-header"> <div> <h1>Tenants, Plans &amp; Quota Governance</h1> <p>Inspect active subscription quotas, onboard new crusher tenant companies, or change lifecycle status.</p> </div> <div class="md-row"> ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "tonal", "dataAttributes": { "modal-open": "status-modal" } }, { "default": async ($$result3) => renderTemplate`Change Tenant Status` })} ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "filled", "dataAttributes": { "modal-open": "provision-modal" } }, { "default": async ($$result3) => renderTemplate`Provision New Tenant` })} </div> </section> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Active Company Subscription & Usage" }, { "default": async ($$result3) => renderTemplate` <p id="sub-summary">Loading current company plan...</p> ` })} ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "All Tenants (Super-Admin Directory)" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Tenants Directory</caption> <thead> <tr> <th scope="col">ID</th> <th scope="col">Code</th> <th scope="col">Legal Name</th> <th scope="col">Plan</th> <th scope="col" class="md-table__num">Plants</th> <th scope="col" class="md-table__num">Users</th> <th scope="col">Status</th> </tr> </thead> <tbody id="tenants-tbody"> <tr><td colspan="7" class="md-table__empty">Loading tenants...</td></tr> </tbody> </table> </div> ` })} </div> ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "provision-modal", "title": "Provision New Tenant Company" }, { "default": async ($$result3) => renderTemplate` <form id="provision-form" class="md-stack"> <div class="md-form-grid"> ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "pv_code", "name": "company_code", "label": "Company Code", "required": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "pv_legal", "name": "legal_name", "label": "Legal Name", "required": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "pv_pcode", "name": "plant_code", "label": "Initial Plant Code", "value": "PLT-01", "required": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "pv_pname", "name": "plant_name", "label": "Initial Plant Name", "value": "Main Crusher Plant", "required": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "pv_oemail", "name": "owner_email", "label": "Owner Email", "type": "email", "required": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "pv_oname", "name": "owner_name", "label": "Owner Full Name", "required": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "pv_opass", "name": "owner_password", "label": "Owner Password (8+ chars)", "type": "password", "required": true })} ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "pv_plan", "name": "plan_id", "label": "Subscription Plan", "required": true, "options": [{ value: "1", label: "Starter (1 Plant)" }] })} </div> <div class="md-row md-row--end"> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "filled", "type": "submit" }, { "default": async ($$result4) => renderTemplate`Provision Tenant` })} </div> </form> ` })} ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "status-modal", "title": "Update Tenant Lifecycle Status" }, { "default": async ($$result3) => renderTemplate` <form id="status-form" class="md-stack"> <div class="md-form-grid"> ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "st_cid", "name": "company_id", "label": "Tenant Company", "required": true, "options": [{ value: "", label: "Select company..." }] })} ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "st_status", "name": "tenant_status", "label": "Lifecycle Status", "value": "ACTIVE", "options": [
    { value: "TRIAL", label: "TRIAL" },
    { value: "ACTIVE", label: "ACTIVE" },
    { value: "SUSPENDED", label: "SUSPENDED" },
    { value: "ARCHIVED", label: "ARCHIVED" }
  ] })} </div> <div class="md-row md-row--end"> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "filled", "type": "submit" }, { "default": async ($$result4) => renderTemplate`Apply Status` })} </div> </form> ` })} ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/admin/tenants.astro?astro&type=script&index=0&lang.ts")}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/admin/tenants.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/admin/tenants.astro";
const $$url = "/SBM/admin/tenants";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Tenants,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
