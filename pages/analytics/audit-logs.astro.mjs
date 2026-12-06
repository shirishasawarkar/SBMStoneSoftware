import { c as createComponent, a as renderTemplate, r as renderComponent, m as maybeRenderHead } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$IndustrialLayout } from '../../chunks/IndustrialLayout_C2vXyyvg.mjs';
export { renderers } from '../../renderers.mjs';

var __freeze = Object.freeze;
var __defProp = Object.defineProperty;
var __template = (cooked, raw) => __freeze(__defProp(cooked, "raw", { value: __freeze(raw || cooked.slice()) }));
var _a;
const $$AuditLogs = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate(_a || (_a = __template(["", ` <script>
  const t = new Date();
  const d30 = new Date(t); d30.setDate(d30.getDate() - 30);
  document.getElementById('f-from').value = d30.toISOString().slice(0, 10);
  document.getElementById('f-to').value = t.toISOString().slice(0, 10);

  let logsCache = [];

  async function loadLogs() {
    const params = new URLSearchParams({
      module: document.getElementById('f-mod').value,
      action_type: document.getElementById('f-action').value,
      from: document.getElementById('f-from').value,
      to: document.getElementById('f-to').value,
      q: document.getElementById('f-q').value
    });
    document.getElementById('btn-export-csv').href = \`/api/analytics/audit-logs.php?\${params.toString()}&export=csv\`;

    const res = await fetch(\`/api/analytics/audit-logs.php?\${params.toString()}\`, { credentials: 'include' });
    const data = await res.json();
    logsCache = data.logs || [];

    const badgeColor = (act) => {
      if (['DELETE', 'CANCEL', 'REJECT'].includes(act)) return 'bg-red-100 text-red-700';
      if (act === 'OVERRIDE') return 'bg-amber-100 text-amber-800';
      if (act === 'APPROVE') return 'bg-emerald-100 text-emerald-700';
      return 'bg-slate-100 text-slate-700';
    };

    document.getElementById('logs-tbody').innerHTML = logsCache.map((l, idx) => \`
      <tr class="hover:bg-slate-50">
        <td class="px-4 py-3 text-xs text-slate-500 whitespace-nowrap">\${l.created_at}</td>
        <td class="px-4 py-3"><div class="font-semibold text-slate-900">\${l.user_name}</div><div class="text-xs text-slate-400">\${l.role_name || ''}</div></td>
        <td class="px-4 py-3"><span class="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-semibold text-[#004799]">\${l.module_name}</span></td>
        <td class="px-4 py-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-bold \${badgeColor(l.action_type)}">\${l.action_type}</span></td>
        <td class="px-4 py-3 text-slate-700">\${l.summary}\${l.reason ? \`<div class="text-xs text-slate-400">Reason: \${l.reason}</div>\` : ''}</td>
        <td class="px-4 py-3 text-right">
          \${(l.old_values || l.new_values) ? \`<button onclick="showDiff(\${idx})" class="text-xs font-semibold text-[#004799] hover:underline">View Diff</button>\` : '-'}
        </td>
      </tr>
    \`).join('') || '<tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">No audit logs found.</td></tr>';
  }

  window.showDiff = function(idx) {
    const l = logsCache[idx];
    document.getElementById('diff-old').textContent = l.old_values ? JSON.stringify(JSON.parse(l.old_values), null, 2) : '\u2014';
    document.getElementById('diff-new').textContent = l.new_values ? JSON.stringify(JSON.parse(l.new_values), null, 2) : '\u2014';
    document.getElementById('modal-diff').classList.remove('hidden');
  };

  document.getElementById('btn-close-diff').addEventListener('click', () => document.getElementById('modal-diff').classList.add('hidden'));
  ['f-mod', 'f-action', 'f-from', 'f-to'].forEach(id => document.getElementById(id).addEventListener('change', loadLogs));
  document.getElementById('f-q').addEventListener('input', loadLogs);

  loadLogs();
<\/script>`], ["", ` <script>
  const t = new Date();
  const d30 = new Date(t); d30.setDate(d30.getDate() - 30);
  document.getElementById('f-from').value = d30.toISOString().slice(0, 10);
  document.getElementById('f-to').value = t.toISOString().slice(0, 10);

  let logsCache = [];

  async function loadLogs() {
    const params = new URLSearchParams({
      module: document.getElementById('f-mod').value,
      action_type: document.getElementById('f-action').value,
      from: document.getElementById('f-from').value,
      to: document.getElementById('f-to').value,
      q: document.getElementById('f-q').value
    });
    document.getElementById('btn-export-csv').href = \\\`/api/analytics/audit-logs.php?\\\${params.toString()}&export=csv\\\`;

    const res = await fetch(\\\`/api/analytics/audit-logs.php?\\\${params.toString()}\\\`, { credentials: 'include' });
    const data = await res.json();
    logsCache = data.logs || [];

    const badgeColor = (act) => {
      if (['DELETE', 'CANCEL', 'REJECT'].includes(act)) return 'bg-red-100 text-red-700';
      if (act === 'OVERRIDE') return 'bg-amber-100 text-amber-800';
      if (act === 'APPROVE') return 'bg-emerald-100 text-emerald-700';
      return 'bg-slate-100 text-slate-700';
    };

    document.getElementById('logs-tbody').innerHTML = logsCache.map((l, idx) => \\\`
      <tr class="hover:bg-slate-50">
        <td class="px-4 py-3 text-xs text-slate-500 whitespace-nowrap">\\\${l.created_at}</td>
        <td class="px-4 py-3"><div class="font-semibold text-slate-900">\\\${l.user_name}</div><div class="text-xs text-slate-400">\\\${l.role_name || ''}</div></td>
        <td class="px-4 py-3"><span class="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-semibold text-[#004799]">\\\${l.module_name}</span></td>
        <td class="px-4 py-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-bold \\\${badgeColor(l.action_type)}">\\\${l.action_type}</span></td>
        <td class="px-4 py-3 text-slate-700">\\\${l.summary}\\\${l.reason ? \\\`<div class="text-xs text-slate-400">Reason: \\\${l.reason}</div>\\\` : ''}</td>
        <td class="px-4 py-3 text-right">
          \\\${(l.old_values || l.new_values) ? \\\`<button onclick="showDiff(\\\${idx})" class="text-xs font-semibold text-[#004799] hover:underline">View Diff</button>\\\` : '-'}
        </td>
      </tr>
    \\\`).join('') || '<tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">No audit logs found.</td></tr>';
  }

  window.showDiff = function(idx) {
    const l = logsCache[idx];
    document.getElementById('diff-old').textContent = l.old_values ? JSON.stringify(JSON.parse(l.old_values), null, 2) : '\u2014';
    document.getElementById('diff-new').textContent = l.new_values ? JSON.stringify(JSON.parse(l.new_values), null, 2) : '\u2014';
    document.getElementById('modal-diff').classList.remove('hidden');
  };

  document.getElementById('btn-close-diff').addEventListener('click', () => document.getElementById('modal-diff').classList.add('hidden'));
  ['f-mod', 'f-action', 'f-from', 'f-to'].forEach(id => document.getElementById(id).addEventListener('change', loadLogs));
  document.getElementById('f-q').addEventListener('input', loadLogs);

  loadLogs();
<\/script>`])), renderComponent($$result, "IndustrialLayout", $$IndustrialLayout, { "title": "System Audit Trail | SBM Stone", "activeNav": "audit-logs" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="space-y-6"> <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4"> <div> <h1 class="text-2xl font-bold text-slate-900">Immutable System Audit Trail</h1> <p class="text-sm text-slate-500">Chronological log of creates, edits, cancellations, overrides, and owner approvals.</p> </div> <a id="btn-export-csv" href="/api/analytics/audit-logs.php?export=csv" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 shadow-sm">
Export CSV
</a> </div> <!-- Filter Bar --> <div class="rounded-2xl bg-white p-4 border border-slate-200 shadow-sm grid grid-cols-1 sm:grid-cols-5 gap-3"> <select id="f-mod" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium"> <option value="">All Modules</option> <option value="weighbridge">Weighbridge</option> <option value="invoicing">Invoicing</option> <option value="accounts">Accounts</option> <option value="diesel">Diesel</option> <option value="spares">Spares</option> <option value="hr">HR &amp; Payroll</option> <option value="analytics">Analytics</option> </select> <select id="f-action" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-medium"> <option value="">All Actions</option> <option value="CREATE">CREATE</option> <option value="UPDATE">UPDATE</option> <option value="DELETE">DELETE</option> <option value="CANCEL">CANCEL</option> <option value="OVERRIDE">OVERRIDE</option> <option value="APPROVE">APPROVE</option> <option value="REJECT">REJECT</option> </select> <input id="f-from" type="date" class="rounded-xl border border-slate-300 px-3 py-2 text-xs"> <input id="f-to" type="date" class="rounded-xl border border-slate-300 px-3 py-2 text-xs"> <input id="f-q" type="text" placeholder="Search summary or reason..." class="rounded-xl border border-slate-300 px-3 py-2 text-xs"> </div> <!-- Logs Table --> <div class="rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden"> <div class="overflow-x-auto"> <table class="min-w-full divide-y divide-slate-200 text-sm"> <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500"> <tr> <th class="px-4 py-3 text-left">Timestamp</th> <th class="px-4 py-3 text-left">User</th> <th class="px-4 py-3 text-left">Module</th> <th class="px-4 py-3 text-left">Action</th> <th class="px-4 py-3 text-left">Summary</th> <th class="px-4 py-3 text-right">Diff</th> </tr> </thead> <tbody id="logs-tbody" class="divide-y divide-slate-100"></tbody> </table> </div> </div> </div>  <div id="modal-diff" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"> <div class="w-full max-w-2xl rounded-2xl bg-white p-6 shadow-xl"> <div class="flex items-center justify-between pb-3 border-b border-slate-100"> <h3 class="text-lg font-bold text-slate-900">Before / After JSON Diff</h3> <button type="button" id="btn-close-diff" class="text-slate-400 hover:text-slate-600 text-xl">&times;</button> </div> <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4"> <div> <h4 class="text-xs font-bold uppercase text-slate-500 mb-1">Old Values</h4> <pre id="diff-old" class="rounded-xl bg-slate-50 p-3 text-xs text-slate-700 overflow-auto max-h-64"></pre> </div> <div> <h4 class="text-xs font-bold uppercase text-slate-500 mb-1">New Values</h4> <pre id="diff-new" class="rounded-xl bg-slate-50 p-3 text-xs text-slate-700 overflow-auto max-h-64"></pre> </div> </div> </div> </div> ` }));
}, "C:/xampp/htdocs/SBM/frontend/src/pages/analytics/audit-logs.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/analytics/audit-logs.astro";
const $$url = "/SBM/analytics/audit-logs";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$AuditLogs,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
