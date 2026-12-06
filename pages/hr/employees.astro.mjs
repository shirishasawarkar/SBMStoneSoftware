import { c as createComponent, r as renderComponent, b as renderScript, a as renderTemplate, m as maybeRenderHead } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell, a as $$MdButton, b as $$MdModal } from '../../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../../chunks/MdCard_CbqxAYEi.mjs';
import { $ as $$MdSelect } from '../../chunks/MdSelect_BaYg8eEP.mjs';
import { $ as $$MdTextField } from '../../chunks/MdTextField_CN1yNA27.mjs';
export { renderers } from '../../renderers.mjs';

const $$Employees = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "Employees & Labour \u2014 SBM Stone ERP", "activeNav": "hr-employees" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg"> <section class="md-page-header"> <div> <h1>Employees &amp; Quarry Labour</h1> <p>Manage staff, quarry labour, daily/monthly wage structures, and employee advances.</p> </div> <div class="md-row"> ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "tonal", "dataAttributes": { "modal-open": "emp-advance-modal" } }, { "default": async ($$result3) => renderTemplate`Issue Advance` })} ${renderComponent($$result2, "MdButton", $$MdButton, { "variant": "filled", "dataAttributes": { "modal-open": "emp-modal" } }, { "default": async ($$result3) => renderTemplate`New Employee` })} </div> </section> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Active Workforce Directory" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Employees</caption> <thead> <tr> <th scope="col">Code</th> <th scope="col">Name</th> <th scope="col">Category</th> <th scope="col">Designation</th> <th scope="col">Wage Type</th> <th scope="col" class="md-table__num">Base Rate</th> <th scope="col" class="md-table__num">OT / Hr</th> <th scope="col" class="md-table__num">Advance Bal</th> </tr> </thead> <tbody id="emp-tbody"> <tr><td colspan="8" class="md-table__empty">Loading employees...</td></tr> </tbody> </table> </div> ` })} </div> ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "emp-modal", "title": "Register Employee / Labour" }, { "default": async ($$result3) => renderTemplate` <form id="emp-form" class="md-stack"> <div class="md-form-grid"> ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "emp_code", "name": "employee_code", "label": "Employee Code", "required": true, "placeholder": "EMP-001" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "emp_name", "name": "full_name", "label": "Full Name", "required": true })} ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "emp_cat", "name": "category", "label": "Category", "value": "LABOUR", "options": [
    { value: "LABOUR", label: "LABOUR" },
    { value: "STAFF", label: "STAFF" },
    { value: "CONTRACT", label: "CONTRACT" }
  ] })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "emp_desig", "name": "designation", "label": "Designation", "placeholder": "Crusher Operator" })} ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "emp_wtype", "name": "wage_type", "label": "Wage Structure", "value": "DAILY", "options": [
    { value: "DAILY", label: "DAILY" },
    { value: "MONTHLY", label: "MONTHLY" }
  ] })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "emp_rate", "name": "base_rate_rupees", "label": "Base Rate / Salary (\u20B9)", "type": "number", "step": "0.01", "required": true, "placeholder": "650.00" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "emp_ot", "name": "overtime_hourly_rupees", "label": "Overtime Rate / Hr (\u20B9)", "type": "number", "step": "0.01", "value": "100.00" })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "emp_phone", "name": "phone", "label": "Phone" })} </div> <div class="md-row md-row--end"> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "filled", "type": "submit" }, { "default": async ($$result4) => renderTemplate`Save Employee` })} </div> </form> ` })} ${renderComponent($$result2, "MdModal", $$MdModal, { "id": "emp-advance-modal", "title": "Issue Employee Salary Advance" }, { "default": async ($$result3) => renderTemplate` <form id="emp-advance-form" class="md-stack"> <div class="md-form-grid"> ${renderComponent($$result3, "MdSelect", $$MdSelect, { "id": "adv_emp_id", "name": "employee_id", "label": "Employee", "required": true, "options": [{ value: "", label: "Select employee..." }] })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "adv_date", "name": "advance_date", "label": "Date", "type": "date", "required": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "adv_amt", "name": "amount_rupees", "label": "Advance Amount (\u20B9)", "type": "number", "step": "0.01", "required": true })} ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "adv_notes", "name": "notes", "label": "Notes", "placeholder": "Medical / festival advance" })} </div> <div class="md-row md-row--end"> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "filled", "type": "submit" }, { "default": async ($$result4) => renderTemplate`Disburse Advance` })} </div> </form> ` })} ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/hr/employees.astro?astro&type=script&index=0&lang.ts")}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/hr/employees.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/hr/employees.astro";
const $$url = "/SBM/hr/employees";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Employees,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
