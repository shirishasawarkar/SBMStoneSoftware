import { c as createComponent, a as renderTemplate, r as renderComponent, m as maybeRenderHead } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$IndustrialLayout } from '../../chunks/IndustrialLayout_C2vXyyvg.mjs';
export { renderers } from '../../renderers.mjs';

var __freeze = Object.freeze;
var __defProp = Object.defineProperty;
var __template = (cooked, raw) => __freeze(__defProp(cooked, "raw", { value: __freeze(raw || cooked.slice()) }));
var _a;
const $$Approvals = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate(_a || (_a = __template(["", ` <script>
  let currentStatus = 'PENDING';

  document.querySelectorAll('.app-tab').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.app-tab').forEach(b => {
        b.classList.remove('bg-[#004799]', 'text-white');
        b.classList.add('bg-white', 'text-slate-600');
      });
      btn.classList.add('bg-[#004799]', 'text-white');
      btn.classList.remove('bg-white', 'text-slate-600');
      currentStatus = btn.dataset.status;
      loadApprovals();
    });
  });

  async function loadApprovals() {
    const res = await fetch(\`/api/analytics/approvals.php?status=\${currentStatus}\`, { credentials: 'include' });
    const data = await res.json();
    document.getElementById('pend-badge').textContent = data.pending_count ?? 0;

    const grid = document.getElementById('approvals-grid');
    grid.innerHTML = (data.requests || []).map(r => \`
      <div class="rounded-2xl bg-white p-5 border border-slate-200 shadow-sm space-y-3">
        <div class="flex items-start justify-between gap-2">
          <div>
            <span class="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-bold text-[#004799]">\${r.request_type.replace('_', ' ')}</span>
            <span class="ml-2 text-xs text-slate-400">\${r.created_at}</span>
          </div>
          \${r.requested_amount ? \`<span class="text-base font-bold text-slate-900">\u20B9\${Number(r.requested_amount).toLocaleString('en-IN')}</span>\` : ''}
        </div>
        <div>
          <p class="text-sm font-semibold text-slate-900">\${r.reference_no ? r.reference_no + ' \u2014 ' : ''}\${r.reason}</p>
          <p class="text-xs text-slate-500 mt-1">Requested by: <span class="font-semibold">\${r.requested_by_name}</span> (\${r.module_name})</p>
        </div>
        \${r.status === 'PENDING' ? \`
          <div class="pt-2 border-t border-slate-100 flex items-center gap-2">
            <input id="note-\${r.id}" type="text" placeholder="Optional remark..." class="flex-1 rounded-xl border border-slate-300 px-3 py-1.5 text-xs" />
            <button onclick="decide(\${r.id}, 'APPROVED')" class="rounded-xl bg-emerald-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700">Approve</button>
            <button onclick="decide(\${r.id}, 'REJECTED')" class="rounded-xl bg-red-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-red-700">Reject</button>
          </div>
        \` : \`
          <div class="pt-2 border-t border-slate-100 text-xs text-slate-500">
            <span class="font-bold \${r.status === 'APPROVED' ? 'text-emerald-700' : 'text-red-700'}">\${r.status}</span>
            by \${r.reviewed_by_name || 'Owner'} \${r.review_notes ? '\u2014 "' + r.review_notes + '"' : ''}
          </div>
        \`}
      </div>
    \`).join('') || '<div class="col-span-2 rounded-2xl bg-white p-10 text-center text-slate-400 border border-slate-200">No approval requests in this tab.</div>';
  }

  window.decide = async function(id, status) {
    const note = document.getElementById('note-' + id)?.value || '';
    const res = await fetch('/api/analytics/approvals.php', {
      method: 'PUT', credentials: 'include', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id, status, review_notes: note })
    });
    const d = await res.json();
    if (!d.success) { alert(d.error || 'Failed'); return; }
    loadApprovals();
  };

  document.getElementById('btn-new-req').addEventListener('click', () => document.getElementById('modal-req').classList.remove('hidden'));
  document.querySelectorAll('.btn-close').forEach(b => b.addEventListener('click', () => document.getElementById('modal-req').classList.add('hidden')));

  document.getElementById('form-req').addEventListener('submit', async (e) => {
    e.preventDefault();
    const res = await fetch('/api/analytics/approvals.php', {
      method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        request_type: document.getElementById('r-type').value,
        module_name: document.getElementById('r-mod').value,
        reference_no: document.getElementById('r-ref').value,
        requested_amount: document.getElementById('r-amt').value,
        reason: document.getElementById('r-reason').value
      })
    });
    const d = await res.json();
    if (!d.success) { alert(d.error || 'Failed'); return; }
    document.getElementById('modal-req').classList.add('hidden');
    e.target.reset();
    loadApprovals();
  });

  loadApprovals();
<\/script>`], ["", ` <script>
  let currentStatus = 'PENDING';

  document.querySelectorAll('.app-tab').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.app-tab').forEach(b => {
        b.classList.remove('bg-[#004799]', 'text-white');
        b.classList.add('bg-white', 'text-slate-600');
      });
      btn.classList.add('bg-[#004799]', 'text-white');
      btn.classList.remove('bg-white', 'text-slate-600');
      currentStatus = btn.dataset.status;
      loadApprovals();
    });
  });

  async function loadApprovals() {
    const res = await fetch(\\\`/api/analytics/approvals.php?status=\\\${currentStatus}\\\`, { credentials: 'include' });
    const data = await res.json();
    document.getElementById('pend-badge').textContent = data.pending_count ?? 0;

    const grid = document.getElementById('approvals-grid');
    grid.innerHTML = (data.requests || []).map(r => \\\`
      <div class="rounded-2xl bg-white p-5 border border-slate-200 shadow-sm space-y-3">
        <div class="flex items-start justify-between gap-2">
          <div>
            <span class="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-bold text-[#004799]">\\\${r.request_type.replace('_', ' ')}</span>
            <span class="ml-2 text-xs text-slate-400">\\\${r.created_at}</span>
          </div>
          \\\${r.requested_amount ? \\\`<span class="text-base font-bold text-slate-900">\u20B9\\\${Number(r.requested_amount).toLocaleString('en-IN')}</span>\\\` : ''}
        </div>
        <div>
          <p class="text-sm font-semibold text-slate-900">\\\${r.reference_no ? r.reference_no + ' \u2014 ' : ''}\\\${r.reason}</p>
          <p class="text-xs text-slate-500 mt-1">Requested by: <span class="font-semibold">\\\${r.requested_by_name}</span> (\\\${r.module_name})</p>
        </div>
        \\\${r.status === 'PENDING' ? \\\`
          <div class="pt-2 border-t border-slate-100 flex items-center gap-2">
            <input id="note-\\\${r.id}" type="text" placeholder="Optional remark..." class="flex-1 rounded-xl border border-slate-300 px-3 py-1.5 text-xs" />
            <button onclick="decide(\\\${r.id}, 'APPROVED')" class="rounded-xl bg-emerald-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700">Approve</button>
            <button onclick="decide(\\\${r.id}, 'REJECTED')" class="rounded-xl bg-red-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-red-700">Reject</button>
          </div>
        \\\` : \\\`
          <div class="pt-2 border-t border-slate-100 text-xs text-slate-500">
            <span class="font-bold \\\${r.status === 'APPROVED' ? 'text-emerald-700' : 'text-red-700'}">\\\${r.status}</span>
            by \\\${r.reviewed_by_name || 'Owner'} \\\${r.review_notes ? '\u2014 "' + r.review_notes + '"' : ''}
          </div>
        \\\`}
      </div>
    \\\`).join('') || '<div class="col-span-2 rounded-2xl bg-white p-10 text-center text-slate-400 border border-slate-200">No approval requests in this tab.</div>';
  }

  window.decide = async function(id, status) {
    const note = document.getElementById('note-' + id)?.value || '';
    const res = await fetch('/api/analytics/approvals.php', {
      method: 'PUT', credentials: 'include', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id, status, review_notes: note })
    });
    const d = await res.json();
    if (!d.success) { alert(d.error || 'Failed'); return; }
    loadApprovals();
  };

  document.getElementById('btn-new-req').addEventListener('click', () => document.getElementById('modal-req').classList.remove('hidden'));
  document.querySelectorAll('.btn-close').forEach(b => b.addEventListener('click', () => document.getElementById('modal-req').classList.add('hidden')));

  document.getElementById('form-req').addEventListener('submit', async (e) => {
    e.preventDefault();
    const res = await fetch('/api/analytics/approvals.php', {
      method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        request_type: document.getElementById('r-type').value,
        module_name: document.getElementById('r-mod').value,
        reference_no: document.getElementById('r-ref').value,
        requested_amount: document.getElementById('r-amt').value,
        reason: document.getElementById('r-reason').value
      })
    });
    const d = await res.json();
    if (!d.success) { alert(d.error || 'Failed'); return; }
    document.getElementById('modal-req').classList.add('hidden');
    e.target.reset();
    loadApprovals();
  });

  loadApprovals();
<\/script>`])), renderComponent($$result, "IndustrialLayout", $$IndustrialLayout, { "title": "Owner Approval Center | SBM Stone", "activeNav": "approvals" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="space-y-6"> <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4"> <div> <h1 class="text-2xl font-bold text-slate-900">Owner Approval Center</h1> <p class="text-sm text-slate-500">Review and approve/reject credit overrides, rate overrides, slip cancellations &amp; high expenses.</p> </div> <button id="btn-new-req" type="button" class="rounded-xl bg-[#004799] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#00387a] shadow-sm">
+ Submit Approval Request
</button> </div> <!-- Filter Tabs --> <div class="flex gap-2 border-b border-slate-200 pb-2"> <button data-status="PENDING" class="app-tab rounded-xl bg-[#004799] px-4 py-2 text-sm font-semibold text-white">Pending (<span id="pend-badge">0</span>)</button> <button data-status="APPROVED" class="app-tab rounded-xl bg-white px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100">Approved</button> <button data-status="REJECTED" class="app-tab rounded-xl bg-white px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100">Rejected</button> </div> <!-- Cards Grid --> <div id="approvals-grid" class="grid grid-cols-1 md:grid-cols-2 gap-4"></div> </div>  <div id="modal-req" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"> <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl"> <div class="flex items-center justify-between pb-3 border-b border-slate-100"> <h3 class="text-lg font-bold text-slate-900">Submit Approval Request</h3> <button type="button" class="btn-close text-slate-400 hover:text-slate-600 text-xl">&times;</button> </div> <form id="form-req" class="mt-4 space-y-3"> <div class="grid grid-cols-2 gap-3"> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Request Type</label> <select id="r-type" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> <option value="CREDIT_OVERRIDE">Credit Override</option> <option value="RATE_OVERRIDE">Rate Override</option> <option value="SLIP_CANCEL">Slip Cancel</option> <option value="INVOICE_CANCEL">Invoice Cancel</option> <option value="HIGH_EXPENSE">High Expense</option> <option value="STOCK_ADJUSTMENT">Stock Adjustment</option> <option value="OTHER">Other</option> </select> </div> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Module</label> <input id="r-mod" type="text" value="weighbridge" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> </div> <div class="grid grid-cols-2 gap-3"> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Reference No</label> <input id="r-ref" type="text" placeholder="e.g. DC-2026-0041" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Amount (₹)</label> <input id="r-amt" type="number" step="0.01" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> </div> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Reason</label> <textarea id="r-reason" rows="2" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea> </div> <div class="flex justify-end gap-2 pt-3"> <button type="button" class="btn-close rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Cancel</button> <button type="submit" class="rounded-xl bg-[#004799] px-4 py-2 text-sm font-semibold text-white">Submit Request</button> </div> </form> </div> </div> ` }));
}, "C:/xampp/htdocs/SBM/frontend/src/pages/analytics/approvals.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/analytics/approvals.astro";
const $$url = "/SBM/analytics/approvals";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Approvals,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
