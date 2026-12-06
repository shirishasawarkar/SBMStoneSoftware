import { c as createComponent, r as renderComponent, b as renderScript, a as renderTemplate, m as maybeRenderHead } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$AppShell, a as $$MdButton } from '../../chunks/AppShell_-0a6r_9S.mjs';
import { $ as $$MdCard } from '../../chunks/MdCard_CbqxAYEi.mjs';
import { $ as $$MdTextField } from '../../chunks/MdTextField_CN1yNA27.mjs';
export { renderers } from '../../renderers.mjs';

const $$Attendance = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate`${renderComponent($$result, "AppShell", $$AppShell, { "title": "Attendance Register \u2014 SBM Stone ERP", "activeNav": "hr-attendance" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="md-stack md-stack--lg"> <section class="md-page-header"> <div> <h1>Daily Attendance Register</h1> <p>Bulk-mark daily attendance, half days, leaves, and overtime hours per active plant.</p> </div> </section> ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Bulk Daily Attendance Entry" }, { "default": async ($$result3) => renderTemplate` <form id="bulk-att-form" class="md-stack"> <div class="md-form-grid"> ${renderComponent($$result3, "MdTextField", $$MdTextField, { "id": "att_date", "name": "attendance_date", "label": "Attendance Date", "type": "date", "required": true })} </div> <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Mark Attendance</caption> <thead> <tr> <th scope="col">Code</th> <th scope="col">Employee</th> <th scope="col">Category</th> <th scope="col">Status</th> <th scope="col">Overtime (hrs)</th> <th scope="col">Remarks</th> </tr> </thead> <tbody id="att-mark-tbody"> <tr><td colspan="6" class="md-table__empty">Loading workforce roster...</td></tr> </tbody> </table> </div> <div class="md-row md-row--end"> ${renderComponent($$result3, "MdButton", $$MdButton, { "variant": "filled", "type": "submit" }, { "default": async ($$result4) => renderTemplate`Save Daily Attendance` })} </div> </form> ` })} ${renderComponent($$result2, "MdCard", $$MdCard, { "variant": "outlined", "title": "Recent Attendance Log" }, { "default": async ($$result3) => renderTemplate` <div class="md-table-wrap"> <table class="md-table"> <caption class="sr-only">Attendance History</caption> <thead> <tr> <th scope="col">Date</th> <th scope="col">Code</th> <th scope="col">Employee</th> <th scope="col">Status</th> <th scope="col" class="md-table__num">OT Hours</th> <th scope="col">Remarks</th> </tr> </thead> <tbody id="att-log-tbody"> <tr><td colspan="6" class="md-table__empty">Loading attendance log...</td></tr> </tbody> </table> </div> ` })} </div> ` })} ${renderScript($$result, "C:/xampp/htdocs/SBM/frontend/src/pages/hr/attendance.astro?astro&type=script&index=0&lang.ts")}`;
}, "C:/xampp/htdocs/SBM/frontend/src/pages/hr/attendance.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/hr/attendance.astro";
const $$url = "/SBM/hr/attendance";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Attendance,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
