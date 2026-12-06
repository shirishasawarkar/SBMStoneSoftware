import { c as createComponent, a as renderTemplate, r as renderComponent, m as maybeRenderHead } from '../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$IndustrialLayout } from '../chunks/IndustrialLayout_C2vXyyvg.mjs';
export { renderers } from '../renderers.mjs';

var __freeze = Object.freeze;
var __defProp = Object.defineProperty;
var __template = (cooked, raw) => __freeze(__defProp(cooked, "raw", { value: __freeze(raw || cooked.slice()) }));
var _a;
const $$Index = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate(_a || (_a = __template(["", ` <script>
  let currentRunId = null;

  document.querySelectorAll('.hr-tab').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.hr-tab').forEach(b => {
        b.classList.remove('bg-[#004799]', 'text-white');
        b.classList.add('bg-white', 'text-slate-600');
      });
      btn.classList.add('bg-[#004799]', 'text-white');
      btn.classList.remove('bg-white', 'text-slate-600');
      document.querySelectorAll('.hr-panel').forEach(p => p.classList.add('hidden'));
      document.getElementById('tab-' + btn.dataset.tab).classList.remove('hidden');
    });
  });

  async function loadEmployees() {
    const res = await fetch('/api/hr/employees.php', { credentials: 'include' });
    const data = await res.json();
    const emps = data.employees || [];
    document.getElementById('emp-tbody').innerHTML = emps.map(e => \`
      <tr class="hover:bg-slate-50">
        <td class="px-4 py-3 font-semibold text-slate-900">\${e.full_name} <span class="text-xs text-slate-400">(\${e.emp_code})</span></td>
        <td class="px-4 py-3 text-slate-600">\${e.role_title}</td>
        <td class="px-4 py-3 text-slate-600">\${e.mobile}</td>
        <td class="px-4 py-3"><span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold">\${e.wage_type}</span></td>
        <td class="px-4 py-3 text-right font-semibold">\u20B9\${Number(e.base_salary).toLocaleString('en-IN')}</td>
        <td class="px-4 py-3 text-right text-amber-700 font-semibold">\u20B9\${Number(e.unrecovered_advance).toLocaleString('en-IN')}</td>
      </tr>
    \`).join('') || '<tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">No staff added yet.</td></tr>';

    document.getElementById('adv-emp').innerHTML = emps.map(e => \`<option value="\${e.id}">\${e.full_name} (\${e.role_title})</option>\`).join('');
  }

  async function loadAttendance() {
    const d = document.getElementById('att-date').value;
    const res = await fetch(\`/api/hr/attendance.php?date=\${d}\`, { credentials: 'include' });
    const data = await res.json();
    document.getElementById('att-tbody').innerHTML = (data.rows || []).map(r => \`
      <tr data-emp="\${r.employee_id}" class="att-row hover:bg-slate-50">
        <td class="px-4 py-3 font-semibold text-slate-900">\${r.full_name} <span class="text-xs text-slate-400">\${r.role_title}</span></td>
        <td class="px-4 py-3">
          <select class="att-shift rounded-lg border border-slate-300 px-2 py-1 text-xs">
            <option value="DAY" \${r.shift_name === 'DAY' ? 'selected' : ''}>DAY</option>
            <option value="NIGHT" \${r.shift_name === 'NIGHT' ? 'selected' : ''}>NIGHT</option>
            <option value="GENERAL" \${r.shift_name === 'GENERAL' ? 'selected' : ''}>GENERAL</option>
          </select>
        </td>
        <td class="px-4 py-3">
          <select class="att-status rounded-lg border border-slate-300 px-2 py-1 text-xs font-semibold">
            <option value="PRESENT" \${r.status === 'PRESENT' ? 'selected' : ''}>PRESENT</option>
            <option value="HALF_DAY" \${r.status === 'HALF_DAY' ? 'selected' : ''}>HALF DAY</option>
            <option value="ABSENT" \${r.status === 'ABSENT' ? 'selected' : ''}>ABSENT</option>
            <option value="LEAVE" \${r.status === 'LEAVE' ? 'selected' : ''}>LEAVE</option>
          </select>
        </td>
        <td class="px-4 py-3 text-right"><input type="number" step="0.5" min="0" value="\${r.overtime_hrs}" class="att-ot w-20 rounded-lg border border-slate-300 px-2 py-1 text-right text-xs" /></td>
        <td class="px-4 py-3 text-right"><input type="number" min="0" value="\${r.trips_count}" class="att-trips w-20 rounded-lg border border-slate-300 px-2 py-1 text-right text-xs" /></td>
      </tr>
    \`).join('');
  }

  async function loadAdvances() {
    const res = await fetch('/api/hr/advances.php', { credentials: 'include' });
    const data = await res.json();
    document.getElementById('adv-tbody').innerHTML = (data.advances || []).map(a => \`
      <tr class="hover:bg-slate-50">
        <td class="px-4 py-3 text-slate-700">\${a.advance_date}</td>
        <td class="px-4 py-3 font-semibold text-slate-900">\${a.full_name}</td>
        <td class="px-4 py-3 text-right font-bold">\u20B9\${Number(a.amount).toLocaleString('en-IN')}</td>
        <td class="px-4 py-3">\${a.payment_mode}</td>
        <td class="px-4 py-3">\${Number(a.is_recovered) === 1 ? '<span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">RECOVERED</span>' : '<span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700">PENDING</span>'}</td>
      </tr>
    \`).join('') || '<tr><td colspan="5" class="px-4 py-6 text-center text-slate-400">No advances recorded.</td></tr>';
  }

  async function loadPayroll() {
    const m = document.getElementById('pay-month').value;
    const res = await fetch(\`/api/hr/payroll.php?month=\${m}\`, { credentials: 'include' });
    const data = await res.json();
    currentRunId = data.run ? data.run.id : null;
    const payAllBtn = document.getElementById('btn-pay-all');
    if (data.run && data.run.status !== 'PAID') {
      payAllBtn.classList.remove('hidden');
    } else {
      payAllBtn.classList.add('hidden');
    }

    document.getElementById('pay-tbody').innerHTML = (data.items || []).map(i => \`
      <tr class="hover:bg-slate-50">
        <td class="px-4 py-3 font-semibold text-slate-900">\${i.full_name} <span class="text-xs text-slate-400">\${i.role_title}</span></td>
        <td class="px-4 py-3 text-right">\${i.days_present}</td>
        <td class="px-4 py-3 text-right">\u20B9\${Number(i.basic_earned).toLocaleString('en-IN')}</td>
        <td class="px-4 py-3 text-right">\u20B9\${(Number(i.overtime_amount) + Number(i.bhatta_amount)).toLocaleString('en-IN')}</td>
        <td class="px-4 py-3 text-right text-amber-700">\u20B9\${Number(i.advance_deducted).toLocaleString('en-IN')}</td>
        <td class="px-4 py-3 text-right font-bold text-slate-900">\u20B9\${Number(i.net_salary).toLocaleString('en-IN')}</td>
        <td class="px-4 py-3">
          <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold \${i.payment_status === 'PAID' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'}">\${i.payment_status}</span>
        </td>
      </tr>
    \`).join('') || '<tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">Click "Generate Payroll" for this month.</td></tr>';
  }

  document.getElementById('att-date').value = new Date().toISOString().slice(0, 10);
  document.getElementById('adv-date').value = new Date().toISOString().slice(0, 10);
  document.getElementById('pay-month').value = new Date().toISOString().slice(0, 7);

  document.getElementById('att-date').addEventListener('change', loadAttendance);
  document.getElementById('pay-month').addEventListener('change', loadPayroll);

  document.getElementById('btn-save-att').addEventListener('click', async () => {
    const records = Array.from(document.querySelectorAll('.att-row')).map(tr => ({
      employee_id: tr.dataset.emp,
      shift_name: tr.querySelector('.att-shift').value,
      status: tr.querySelector('.att-status').value,
      overtime_hrs: tr.querySelector('.att-ot').value,
      trips_count: tr.querySelector('.att-trips').value
    }));
    const res = await fetch('/api/hr/attendance.php', {
      method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ date: document.getElementById('att-date').value, records })
    });
    const d = await res.json();
    alert(d.message || d.error);
  });

  document.getElementById('form-adv').addEventListener('submit', async (e) => {
    e.preventDefault();
    const res = await fetch('/api/hr/advances.php', {
      method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        employee_id: document.getElementById('adv-emp').value,
        advance_date: document.getElementById('adv-date').value,
        amount: document.getElementById('adv-amt').value,
        payment_mode: document.getElementById('adv-mode').value,
        post_to_cashbook: true
      })
    });
    const d = await res.json();
    if (!d.success) { alert(d.error || 'Failed'); return; }
    e.target.reset();
    loadAdvances();
    loadEmployees();
  });

  document.getElementById('btn-gen-payroll').addEventListener('click', async () => {
    const res = await fetch('/api/hr/payroll.php', {
      method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ month: document.getElementById('pay-month').value })
    });
    const d = await res.json();
    if (!d.success) { alert(d.error || 'Failed'); return; }
    loadPayroll();
  });

  document.getElementById('btn-pay-all').addEventListener('click', async () => {
    if (!currentRunId || !confirm('Mark entire month payroll as PAID and recover advances?')) return;
    const res = await fetch('/api/hr/payroll.php', {
      method: 'PUT', credentials: 'include', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ payroll_run_id: currentRunId })
    });
    const d = await res.json();
    if (!d.success) { alert(d.error || 'Failed'); return; }
    loadPayroll();
    loadAdvances();
    loadEmployees();
  });

  document.getElementById('btn-add-emp').addEventListener('click', () => document.getElementById('modal-emp').classList.remove('hidden'));
  document.querySelectorAll('.btn-close').forEach(b => b.addEventListener('click', () => document.getElementById('modal-emp').classList.add('hidden')));

  document.getElementById('form-emp').addEventListener('submit', async (e) => {
    e.preventDefault();
    const res = await fetch('/api/hr/employees.php', {
      method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        full_name: document.getElementById('e-name').value,
        role_title: document.getElementById('e-role').value,
        mobile: document.getElementById('e-mobile').value,
        wage_type: document.getElementById('e-wage').value,
        base_salary: document.getElementById('e-salary').value,
        overtime_rate_hr: document.getElementById('e-ot').value,
        trip_bhatta_rate: document.getElementById('e-bhatta').value
      })
    });
    const d = await res.json();
    if (!d.success) { alert(d.error || 'Failed'); return; }
    document.getElementById('modal-emp').classList.add('hidden');
    e.target.reset();
    loadEmployees();
    loadAttendance();
  });

  loadEmployees();
  loadAttendance();
  loadAdvances();
  loadPayroll();
<\/script>`], ["", ` <script>
  let currentRunId = null;

  document.querySelectorAll('.hr-tab').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.hr-tab').forEach(b => {
        b.classList.remove('bg-[#004799]', 'text-white');
        b.classList.add('bg-white', 'text-slate-600');
      });
      btn.classList.add('bg-[#004799]', 'text-white');
      btn.classList.remove('bg-white', 'text-slate-600');
      document.querySelectorAll('.hr-panel').forEach(p => p.classList.add('hidden'));
      document.getElementById('tab-' + btn.dataset.tab).classList.remove('hidden');
    });
  });

  async function loadEmployees() {
    const res = await fetch('/api/hr/employees.php', { credentials: 'include' });
    const data = await res.json();
    const emps = data.employees || [];
    document.getElementById('emp-tbody').innerHTML = emps.map(e => \\\`
      <tr class="hover:bg-slate-50">
        <td class="px-4 py-3 font-semibold text-slate-900">\\\${e.full_name} <span class="text-xs text-slate-400">(\\\${e.emp_code})</span></td>
        <td class="px-4 py-3 text-slate-600">\\\${e.role_title}</td>
        <td class="px-4 py-3 text-slate-600">\\\${e.mobile}</td>
        <td class="px-4 py-3"><span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold">\\\${e.wage_type}</span></td>
        <td class="px-4 py-3 text-right font-semibold">\u20B9\\\${Number(e.base_salary).toLocaleString('en-IN')}</td>
        <td class="px-4 py-3 text-right text-amber-700 font-semibold">\u20B9\\\${Number(e.unrecovered_advance).toLocaleString('en-IN')}</td>
      </tr>
    \\\`).join('') || '<tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">No staff added yet.</td></tr>';

    document.getElementById('adv-emp').innerHTML = emps.map(e => \\\`<option value="\\\${e.id}">\\\${e.full_name} (\\\${e.role_title})</option>\\\`).join('');
  }

  async function loadAttendance() {
    const d = document.getElementById('att-date').value;
    const res = await fetch(\\\`/api/hr/attendance.php?date=\\\${d}\\\`, { credentials: 'include' });
    const data = await res.json();
    document.getElementById('att-tbody').innerHTML = (data.rows || []).map(r => \\\`
      <tr data-emp="\\\${r.employee_id}" class="att-row hover:bg-slate-50">
        <td class="px-4 py-3 font-semibold text-slate-900">\\\${r.full_name} <span class="text-xs text-slate-400">\\\${r.role_title}</span></td>
        <td class="px-4 py-3">
          <select class="att-shift rounded-lg border border-slate-300 px-2 py-1 text-xs">
            <option value="DAY" \\\${r.shift_name === 'DAY' ? 'selected' : ''}>DAY</option>
            <option value="NIGHT" \\\${r.shift_name === 'NIGHT' ? 'selected' : ''}>NIGHT</option>
            <option value="GENERAL" \\\${r.shift_name === 'GENERAL' ? 'selected' : ''}>GENERAL</option>
          </select>
        </td>
        <td class="px-4 py-3">
          <select class="att-status rounded-lg border border-slate-300 px-2 py-1 text-xs font-semibold">
            <option value="PRESENT" \\\${r.status === 'PRESENT' ? 'selected' : ''}>PRESENT</option>
            <option value="HALF_DAY" \\\${r.status === 'HALF_DAY' ? 'selected' : ''}>HALF DAY</option>
            <option value="ABSENT" \\\${r.status === 'ABSENT' ? 'selected' : ''}>ABSENT</option>
            <option value="LEAVE" \\\${r.status === 'LEAVE' ? 'selected' : ''}>LEAVE</option>
          </select>
        </td>
        <td class="px-4 py-3 text-right"><input type="number" step="0.5" min="0" value="\\\${r.overtime_hrs}" class="att-ot w-20 rounded-lg border border-slate-300 px-2 py-1 text-right text-xs" /></td>
        <td class="px-4 py-3 text-right"><input type="number" min="0" value="\\\${r.trips_count}" class="att-trips w-20 rounded-lg border border-slate-300 px-2 py-1 text-right text-xs" /></td>
      </tr>
    \\\`).join('');
  }

  async function loadAdvances() {
    const res = await fetch('/api/hr/advances.php', { credentials: 'include' });
    const data = await res.json();
    document.getElementById('adv-tbody').innerHTML = (data.advances || []).map(a => \\\`
      <tr class="hover:bg-slate-50">
        <td class="px-4 py-3 text-slate-700">\\\${a.advance_date}</td>
        <td class="px-4 py-3 font-semibold text-slate-900">\\\${a.full_name}</td>
        <td class="px-4 py-3 text-right font-bold">\u20B9\\\${Number(a.amount).toLocaleString('en-IN')}</td>
        <td class="px-4 py-3">\\\${a.payment_mode}</td>
        <td class="px-4 py-3">\\\${Number(a.is_recovered) === 1 ? '<span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">RECOVERED</span>' : '<span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700">PENDING</span>'}</td>
      </tr>
    \\\`).join('') || '<tr><td colspan="5" class="px-4 py-6 text-center text-slate-400">No advances recorded.</td></tr>';
  }

  async function loadPayroll() {
    const m = document.getElementById('pay-month').value;
    const res = await fetch(\\\`/api/hr/payroll.php?month=\\\${m}\\\`, { credentials: 'include' });
    const data = await res.json();
    currentRunId = data.run ? data.run.id : null;
    const payAllBtn = document.getElementById('btn-pay-all');
    if (data.run && data.run.status !== 'PAID') {
      payAllBtn.classList.remove('hidden');
    } else {
      payAllBtn.classList.add('hidden');
    }

    document.getElementById('pay-tbody').innerHTML = (data.items || []).map(i => \\\`
      <tr class="hover:bg-slate-50">
        <td class="px-4 py-3 font-semibold text-slate-900">\\\${i.full_name} <span class="text-xs text-slate-400">\\\${i.role_title}</span></td>
        <td class="px-4 py-3 text-right">\\\${i.days_present}</td>
        <td class="px-4 py-3 text-right">\u20B9\\\${Number(i.basic_earned).toLocaleString('en-IN')}</td>
        <td class="px-4 py-3 text-right">\u20B9\\\${(Number(i.overtime_amount) + Number(i.bhatta_amount)).toLocaleString('en-IN')}</td>
        <td class="px-4 py-3 text-right text-amber-700">\u20B9\\\${Number(i.advance_deducted).toLocaleString('en-IN')}</td>
        <td class="px-4 py-3 text-right font-bold text-slate-900">\u20B9\\\${Number(i.net_salary).toLocaleString('en-IN')}</td>
        <td class="px-4 py-3">
          <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold \\\${i.payment_status === 'PAID' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'}">\\\${i.payment_status}</span>
        </td>
      </tr>
    \\\`).join('') || '<tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">Click "Generate Payroll" for this month.</td></tr>';
  }

  document.getElementById('att-date').value = new Date().toISOString().slice(0, 10);
  document.getElementById('adv-date').value = new Date().toISOString().slice(0, 10);
  document.getElementById('pay-month').value = new Date().toISOString().slice(0, 7);

  document.getElementById('att-date').addEventListener('change', loadAttendance);
  document.getElementById('pay-month').addEventListener('change', loadPayroll);

  document.getElementById('btn-save-att').addEventListener('click', async () => {
    const records = Array.from(document.querySelectorAll('.att-row')).map(tr => ({
      employee_id: tr.dataset.emp,
      shift_name: tr.querySelector('.att-shift').value,
      status: tr.querySelector('.att-status').value,
      overtime_hrs: tr.querySelector('.att-ot').value,
      trips_count: tr.querySelector('.att-trips').value
    }));
    const res = await fetch('/api/hr/attendance.php', {
      method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ date: document.getElementById('att-date').value, records })
    });
    const d = await res.json();
    alert(d.message || d.error);
  });

  document.getElementById('form-adv').addEventListener('submit', async (e) => {
    e.preventDefault();
    const res = await fetch('/api/hr/advances.php', {
      method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        employee_id: document.getElementById('adv-emp').value,
        advance_date: document.getElementById('adv-date').value,
        amount: document.getElementById('adv-amt').value,
        payment_mode: document.getElementById('adv-mode').value,
        post_to_cashbook: true
      })
    });
    const d = await res.json();
    if (!d.success) { alert(d.error || 'Failed'); return; }
    e.target.reset();
    loadAdvances();
    loadEmployees();
  });

  document.getElementById('btn-gen-payroll').addEventListener('click', async () => {
    const res = await fetch('/api/hr/payroll.php', {
      method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ month: document.getElementById('pay-month').value })
    });
    const d = await res.json();
    if (!d.success) { alert(d.error || 'Failed'); return; }
    loadPayroll();
  });

  document.getElementById('btn-pay-all').addEventListener('click', async () => {
    if (!currentRunId || !confirm('Mark entire month payroll as PAID and recover advances?')) return;
    const res = await fetch('/api/hr/payroll.php', {
      method: 'PUT', credentials: 'include', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ payroll_run_id: currentRunId })
    });
    const d = await res.json();
    if (!d.success) { alert(d.error || 'Failed'); return; }
    loadPayroll();
    loadAdvances();
    loadEmployees();
  });

  document.getElementById('btn-add-emp').addEventListener('click', () => document.getElementById('modal-emp').classList.remove('hidden'));
  document.querySelectorAll('.btn-close').forEach(b => b.addEventListener('click', () => document.getElementById('modal-emp').classList.add('hidden')));

  document.getElementById('form-emp').addEventListener('submit', async (e) => {
    e.preventDefault();
    const res = await fetch('/api/hr/employees.php', {
      method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        full_name: document.getElementById('e-name').value,
        role_title: document.getElementById('e-role').value,
        mobile: document.getElementById('e-mobile').value,
        wage_type: document.getElementById('e-wage').value,
        base_salary: document.getElementById('e-salary').value,
        overtime_rate_hr: document.getElementById('e-ot').value,
        trip_bhatta_rate: document.getElementById('e-bhatta').value
      })
    });
    const d = await res.json();
    if (!d.success) { alert(d.error || 'Failed'); return; }
    document.getElementById('modal-emp').classList.add('hidden');
    e.target.reset();
    loadEmployees();
    loadAttendance();
  });

  loadEmployees();
  loadAttendance();
  loadAdvances();
  loadPayroll();
<\/script>`])), renderComponent($$result, "IndustrialLayout", $$IndustrialLayout, { "title": "Site HR, Attendance & Payroll | SBM Stone", "activeNav": "hr" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="space-y-6"> <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4"> <div> <h1 class="text-2xl font-bold text-slate-900">Site Staff, Shift Attendance &amp; Payroll</h1> <p class="text-sm text-slate-500">Manage operators, drivers, helpers, daily shift attendance, advances &amp; monthly payroll.</p> </div> <div class="flex gap-2"> <button id="btn-add-emp" type="button" class="rounded-xl bg-[#004799] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#00387a] shadow-sm">+ Add Staff</button> </div> </div> <!-- 4-Tab Bar --> <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-2"> <button data-tab="employees" class="hr-tab rounded-xl bg-[#004799] px-4 py-2 text-sm font-semibold text-white">Employees Directory</button> <button data-tab="attendance" class="hr-tab rounded-xl bg-white px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100">Daily Attendance Sheet</button> <button data-tab="advances" class="hr-tab rounded-xl bg-white px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100">Staff Advances</button> <button data-tab="payroll" class="hr-tab rounded-xl bg-white px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100">Monthly Payroll &amp; Payslip</button> </div> <!-- Tab 1: Employees --> <div id="tab-employees" class="hr-panel rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden"> <div class="overflow-x-auto"> <table class="min-w-full divide-y divide-slate-200 text-sm"> <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500"> <tr> <th class="px-4 py-3 text-left">Employee</th> <th class="px-4 py-3 text-left">Role</th> <th class="px-4 py-3 text-left">Mobile</th> <th class="px-4 py-3 text-left">Wage Type</th> <th class="px-4 py-3 text-right">Base Salary (₹)</th> <th class="px-4 py-3 text-right">Unrecovered Adv (₹)</th> </tr> </thead> <tbody id="emp-tbody" class="divide-y divide-slate-100"></tbody> </table> </div> </div> <!-- Tab 2: Daily Attendance --> <div id="tab-attendance" class="hr-panel hidden rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden"> <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 px-5 py-4 border-b border-slate-100"> <div class="flex items-center gap-3"> <label class="text-xs font-semibold text-slate-600">Date:</label> <input id="att-date" type="date" class="rounded-xl border border-slate-300 px-3 py-1.5 text-sm"> </div> <button id="btn-save-att" type="button" class="rounded-xl bg-[#004799] px-4 py-2 text-sm font-semibold text-white hover:bg-[#00387a]">Save Attendance</button> </div> <div class="overflow-x-auto"> <table class="min-w-full divide-y divide-slate-200 text-sm"> <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500"> <tr> <th class="px-4 py-3 text-left">Employee</th> <th class="px-4 py-3 text-left">Shift</th> <th class="px-4 py-3 text-left">Status</th> <th class="px-4 py-3 text-right">OT Hrs</th> <th class="px-4 py-3 text-right">Driver Trips</th> </tr> </thead> <tbody id="att-tbody" class="divide-y divide-slate-100"></tbody> </table> </div> </div> <!-- Tab 3: Staff Advances --> <div id="tab-advances" class="hr-panel hidden space-y-4"> <div class="rounded-2xl bg-white p-5 border border-slate-200 shadow-sm"> <h3 class="text-sm font-bold text-slate-900 mb-3">Record Staff Advance</h3> <form id="form-adv" class="grid grid-cols-1 sm:grid-cols-5 gap-3 items-end"> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Employee</label> <select id="adv-emp" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></select> </div> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Date</label> <input id="adv-date" type="date" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Amount (₹)</label> <input id="adv-amt" type="number" step="0.01" min="1" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Mode</label> <select id="adv-mode" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> <option value="CASH">Cash</option> <option value="UPI">UPI</option> <option value="BANK_TRANSFER">Bank Transfer</option> </select> </div> <button type="submit" class="rounded-xl bg-[#004799] px-4 py-2 text-sm font-semibold text-white hover:bg-[#00387a]">Save Advance</button> </form> </div> <div class="rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden"> <table class="min-w-full divide-y divide-slate-200 text-sm"> <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500"> <tr> <th class="px-4 py-3 text-left">Date</th> <th class="px-4 py-3 text-left">Employee</th> <th class="px-4 py-3 text-right">Amount (₹)</th> <th class="px-4 py-3 text-left">Mode</th> <th class="px-4 py-3 text-left">Recovery Status</th> </tr> </thead> <tbody id="adv-tbody" class="divide-y divide-slate-100"></tbody> </table> </div> </div> <!-- Tab 4: Monthly Payroll --> <div id="tab-payroll" class="hr-panel hidden rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden"> <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 px-5 py-4 border-b border-slate-100"> <div class="flex items-center gap-3"> <label class="text-xs font-semibold text-slate-600">Month:</label> <input id="pay-month" type="month" class="rounded-xl border border-slate-300 px-3 py-1.5 text-sm"> </div> <div class="flex items-center gap-2"> <button id="btn-gen-payroll" type="button" class="rounded-xl bg-[#004799] px-4 py-2 text-sm font-semibold text-white hover:bg-[#00387a]">Generate Payroll</button> <button id="btn-pay-all" type="button" class="hidden rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Mark All Paid</button> </div> </div> <div class="overflow-x-auto"> <table class="min-w-full divide-y divide-slate-200 text-sm"> <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500"> <tr> <th class="px-4 py-3 text-left">Employee</th> <th class="px-4 py-3 text-right">Days</th> <th class="px-4 py-3 text-right">Basic (₹)</th> <th class="px-4 py-3 text-right">OT + Bhatta (₹)</th> <th class="px-4 py-3 text-right">Adv Deducted (₹)</th> <th class="px-4 py-3 text-right">Net Salary (₹)</th> <th class="px-4 py-3 text-left">Status</th> </tr> </thead> <tbody id="pay-tbody" class="divide-y divide-slate-100"></tbody> </table> </div> </div> </div>  <div id="modal-emp" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"> <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl"> <div class="flex items-center justify-between pb-3 border-b border-slate-100"> <h3 class="text-lg font-bold text-slate-900">Add Site Staff</h3> <button type="button" class="btn-close text-slate-400 hover:text-slate-600 text-xl">&times;</button> </div> <form id="form-emp" class="mt-4 space-y-3"> <div class="grid grid-cols-2 gap-3"> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Full Name</label> <input id="e-name" type="text" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Role Title</label> <input id="e-role" type="text" placeholder="Jaw Operator" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> </div> <div class="grid grid-cols-2 gap-3"> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Mobile</label> <input id="e-mobile" type="text" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Wage Type</label> <select id="e-wage" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> <option value="MONTHLY">Monthly</option> <option value="DAILY">Daily</option> </select> </div> </div> <div class="grid grid-cols-3 gap-3"> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Base Salary</label> <input id="e-salary" type="number" step="0.01" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">OT Rate/Hr</label> <input id="e-ot" type="number" step="0.01" value="0" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Trip Bhatta</label> <input id="e-bhatta" type="number" step="0.01" value="0" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> </div> <div class="flex justify-end gap-2 pt-3"> <button type="button" class="btn-close rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Cancel</button> <button type="submit" class="rounded-xl bg-[#004799] px-4 py-2 text-sm font-semibold text-white">Save Staff</button> </div> </form> </div> </div> ` }));
}, "C:/xampp/htdocs/SBM/frontend/src/pages/hr/index.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/hr/index.astro";
const $$url = "/SBM/hr";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Index,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
