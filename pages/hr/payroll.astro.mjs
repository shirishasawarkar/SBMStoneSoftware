import { c as createComponent, r as renderComponent, b as renderScript, a as renderTemplate, m as maybeRenderHead } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell, a as $$MdButton, b as $$MdModal } from '../../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../../chunks/MdCard_CbqxAYEi.mjs';
import { $ as $$MdSelect } from '../../chunks/MdSelect_BaYg8eEP.mjs';
import { $ as $$MdTextField } from '../../chunks/MdTextField_CN1yNA27.mjs';
export { renderers } from '../../renderers.mjs';

const $$Payroll = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "Payroll & Wages \u2014 SBM Stone ERP", "activeNav": "hr-payroll" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg"> <section class="md-page-header"> <div> <h1>Payroll &amp; Wage Disbursement</h1> <p>Generate monthly/daily-wage payroll in exact paise, recover advances, approve, and disburse wages.</p> </div> <div class="md-row"> ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "tonal", "dataAttributes": { "modal-open": "pay-action-modal" } }, { "default": async ($$result3) => renderTemplate`Approve / Pay Run` })} ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "filled", "dataAttributes": { "modal-open": "payroll-run-modal" } }, { "default": async ($$result3) => renderTemplate`Generate Payroll` })} </div> </section> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Payroll Register" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Payroll Register</caption> <thead> <tr> <th scope="col">ID</th> <th scope="col">Period</th> <th scope="col">Code</th> <th scope="col">Employee</th> <th scope="col" class="md-table__num">Units</th> <th scope="col" class="md-table__num">OT Hrs</th> <th scope="col" class="md-table__num">Gross + OT</th> <th scope="col" class="md-table__num">Adv Rec</th> <th scope="col" class="md-table__num">Net Payable</th> <th scope="col">Status</th> </tr> </thead> <tbody id="payroll-tbody"> <tr><td colspan="10" class="md-table__empty">Loading payroll runs...</td></tr> </tbody> </table> </div> ` })} </div> ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "payroll-run-modal", "title": "Generate Employee Payroll" }, { "default": async ($$result3) => renderTemplate` <form id="payroll-run-form" class="md-stack"> <div class="md-form-grid"> ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "pr_month", "name": "period_month", "label": "Period Month (YYYY-MM)", "required": true, "placeholder": "2026-12" })} ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "pr_emp", "name": "employee_id", "label": "Employee", "required": true, "options": [{ value: "", label: "Select employee..." }] })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "pr_ded", "name": "other_deductions_rupees", "label": "Other Deductions (\u20B9)", "type": "number", "step": "0.01", "value": "0.00" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "pr_adv", "name": "advance_recovery_rupees", "label": "Advance Recovery (\u20B9)", "type": "number", "step": "0.01", "value": "0.00" })} </div> <div class="md-row md-row--end"> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "filled", "type": "submit" }, { "default": async ($$result4) => renderTemplate`Calculate &amp; Save Draft` })} </div> </form> ` })} ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "pay-action-modal", "title": "Approve or Pay Payroll Run" }, { "default": async ($$result3) => renderTemplate` <form id="pay-action-form" class="md-stack"> <div class="md-form-grid"> ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "pa_id", "name": "payroll_id", "label": "Payroll Record", "required": true, "options": [{ value: "", label: "Select payroll run..." }] })} ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "pa_action", "name": "action", "label": "Action", "value": "APPROVE", "options": [
    { value: "APPROVE", label: "Approve Draft (Lock & Recover Advance)" },
    { value: "PAY", label: "Mark Paid (Salary Disbursed)" }
  ] })} ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "pa_mode", "name": "payment_mode", "label": "Payment Mode (for Pay)", "value": "CASH", "options": [
    { value: "CASH", label: "CASH" },
    { value: "BANK_TRANSFER", label: "BANK_TRANSFER" },
    { value: "UPI", label: "UPI" },
    { value: "CHEQUE", label: "CHEQUE" }
  ] })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "pa_ref", "name": "payment_reference", "label": "Payment Reference", "placeholder": "UTR / Voucher #" })} </div> <div class="md-row md-row--end"> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "filled", "type": "submit" }, { "default": async ($$result4) => renderTemplate`Submit Transition` })} </div> </form> ` })} ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/hr/payroll.astro?astro&type=script&index=0&lang.ts")}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/hr/payroll.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/hr/payroll.astro";
const $$url = "/SBM/hr/payroll";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Payroll,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
