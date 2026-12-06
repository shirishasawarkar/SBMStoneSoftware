import { c as createComponent, r as renderComponent, b as renderScript, a as renderTemplate, m as maybeRenderHead } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell, a as $$MdButton, b as $$MdModal } from '../../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../../chunks/MdCard_CbqxAYEi.mjs';
import { $ as $$MdSelect } from '../../chunks/MdSelect_BaYg8eEP.mjs';
import { $ as $$MdTextField } from '../../chunks/MdTextField_CN1yNA27.mjs';
export { renderers } from '../../renderers.mjs';

const $$Documents = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "Compliance & Environmental Permits \u2014 SBM Stone ERP", "activeNav": "compliance" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg"> <section class="md-page-header"> <div> <h1>Compliance &amp; Environmental Certificates</h1> <p>Expiry dates stay strictly independent of renewal applications so overdue certificates always stay flagged.</p> </div> <div class="md-row"> ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "tonal", "dataAttributes": { "modal-open": "renewal-modal" } }, { "default": async ($$result3) => renderTemplate`Update Renewal` })} ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "filled", "dataAttributes": { "modal-open": "comp-modal" } }, { "default": async ($$result3) => renderTemplate`Register Certificate` })} </div> </section> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Statutory & Environmental Permits" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Compliance Documents</caption> <thead> <tr> <th scope="col">Type</th> <th scope="col">Doc #</th> <th scope="col">Title</th> <th scope="col">Expiry Date</th> <th scope="col">Expiry Status</th> <th scope="col">Renewal Status</th> <th scope="col">Attachment</th> </tr> </thead> <tbody id="comp-tbody"> <tr><td colspan="7" class="md-table__empty">Loading compliance documents...</td></tr> </tbody> </table> </div> ` })} </div> ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "comp-modal", "title": "Register Compliance Certificate" }, { "default": async ($$result3) => renderTemplate` <form id="comp-form" class="md-stack"> <div class="md-form-grid"> ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "cd_type", "name": "document_type", "label": "Permit / Document Type", "value": "CTO", "options": [
    { value: "CTO", label: "CTO (Consent to Operate)" },
    { value: "CTE", label: "CTE (Consent to Establish)" },
    { value: "QUARRY_LEASE", label: "QUARRY_LEASE" },
    { value: "EXPLOSIVES", label: "EXPLOSIVES" },
    { value: "WEIGHBRIDGE_STAMPING", label: "WEIGHBRIDGE_STAMPING" },
    { value: "POLLUTION_CHECK", label: "POLLUTION_CHECK" },
    { value: "INSURANCE", label: "INSURANCE" },
    { value: "OTHER", label: "OTHER" }
  ] })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "cd_num", "name": "document_number", "label": "Certificate Number", "required": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "cd_title", "name": "title", "label": "Document Title", "required": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "cd_auth", "name": "issuing_authority", "label": "Issuing Authority", "placeholder": "State Pollution Control Board" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "cd_idate", "name": "issue_date", "label": "Issue Date", "type": "date" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "cd_edate", "name": "expiry_date", "label": "Expiry Date", "type": "date", "required": true })} <div class="md-field"> <label class="md-field__label" for="cd_file">Attach PDF/JPEG/PNG (optional)</label> <input class="md-native-input" id="cd_file" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png"> </div> </div> <div class="md-row md-row--end"> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "filled", "type": "submit" }, { "default": async ($$result4) => renderTemplate`Save Certificate` })} </div> </form> ` })} ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "renewal-modal", "title": "Update Renewal Application Status" }, { "default": async ($$result3) => renderTemplate` <form id="renewal-form" class="md-stack"> <div class="md-form-grid"> ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "rn_doc", "name": "doc_id", "label": "Certificate", "required": true, "options": [{ value: "", label: "Select document..." }] })} ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "rn_status", "name": "renewal_status", "label": "Renewal Status", "value": "APPLIED", "options": [
    { value: "NONE", label: "NONE" },
    { value: "APPLIED", label: "APPLIED" },
    { value: "UNDER_REVIEW", label: "UNDER_REVIEW" },
    { value: "APPROVED", label: "APPROVED" },
    { value: "REJECTED", label: "REJECTED" }
  ] })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "rn_date", "name": "renewal_applied_at", "label": "Applied Date", "type": "date" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "rn_ref", "name": "renewal_reference", "label": "Application Reference #" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "rn_new_exp", "name": "new_expiry_date", "label": "New Expiry Date (only if APPROVED)", "type": "date" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "rn_notes", "name": "renewal_notes", "label": "Notes" })} </div> <div class="md-row md-row--end"> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "filled", "type": "submit" }, { "default": async ($$result4) => renderTemplate`Update Renewal` })} </div> </form> ` })} ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/compliance/documents.astro?astro&type=script&index=0&lang.ts")}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/compliance/documents.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/compliance/documents.astro";
const $$url = "/SBM/compliance/documents";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Documents,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
