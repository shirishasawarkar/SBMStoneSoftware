import { c as createComponent, a as renderTemplate, r as renderComponent, m as maybeRenderHead } from '../../chunks/astro/server_B4gL-SG5.mjs';
import 'piccolore';
import 'html-escaper';
import { $ as $$IndustrialLayout } from '../../chunks/IndustrialLayout_C2vXyyvg.mjs';
export { renderers } from '../../renderers.mjs';

var __freeze = Object.freeze;
var __defProp = Object.defineProperty;
var __template = (cooked, raw) => __freeze(__defProp(cooked, "raw", { value: __freeze(raw || cooked.slice()) }));
var _a;
const $$Freight = createComponent(async ($$result, $$props, $$slots) => {
  return renderTemplate(_a || (_a = __template(["", ` <script>
  async function loadFreight() {
    const [sRes, uRes, supRes] = await Promise.all([
      fetch('/api/fleet/freight.php', { credentials: 'include' }),
      fetch('/api/fleet/freight.php?unsettled_trips=1', { credentials: 'include' }),
      fetch('/api/masters/suppliers.php', { credentials: 'include' })
    ]);
    const sData = await sRes.json();
    const uData = await uRes.json();
    const supData = await supRes.json();

    const sups = supData.suppliers || supData.data || [];
    document.getElementById('f-supplier').innerHTML = '<option value="">-- Select Transporter --</option>' +
      sups.map(s => \`<option value="\${s.id}">\${s.supplier_name}</option>\`).join('');

    document.getElementById('kpi-unpaid').textContent = '\u20B9' + Number(sData.summary?.unpaid_total || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 });
    document.getElementById('kpi-month').textContent = '\u20B9' + Number(sData.summary?.month_total || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 });
    const unsettled = uData.unsettled_trips || [];
    document.getElementById('kpi-unsettled').textContent = unsettled.length;

    document.getElementById('unsettled-tbody').innerHTML = unsettled.map(t => \`
      <tr class="hover:bg-slate-50">
        <td class="px-4 py-3 text-slate-700">\${t.trip_date}</td>
        <td class="px-4 py-3 font-semibold text-slate-900">\${t.ref_no} <span class="text-xs text-slate-400">(\${t.ref_type})</span></td>
        <td class="px-4 py-3 font-semibold">\${t.vehicle_number}</td>
        <td class="px-4 py-3 text-slate-600">\${t.transporter_name || '-'}</td>
        <td class="px-4 py-3 text-right">\${Number(t.qty_mt).toFixed(3)}</td>
        <td class="px-4 py-3 text-right">
          <button type="button" onclick='openSettleModal(\${JSON.stringify(t)})' class="rounded-lg bg-[#004799] px-3 py-1 text-xs font-semibold text-white hover:bg-[#00387a]">Settle</button>
        </td>
      </tr>
    \`).join('') || '<tr><td colspan="6" class="px-4 py-6 text-center text-slate-400">All hired trips are settled!</td></tr>';

    document.getElementById('settlements-tbody').innerHTML = (sData.settlements || []).map(s => \`
      <tr class="hover:bg-slate-50">
        <td class="px-4 py-3 text-slate-700">\${s.trip_date}</td>
        <td class="px-4 py-3"><div class="font-semibold text-slate-900">\${s.supplier_name || 'Transporter'}</div><div class="text-xs text-slate-500">\${s.vehicle_number}</div></td>
        <td class="px-4 py-3 text-slate-600">\${s.ref_no || s.ref_type}</td>
        <td class="px-4 py-3 text-right">\u20B9\${Number(s.gross_freight).toLocaleString('en-IN')}</td>
        <td class="px-4 py-3 text-right text-amber-700">\u20B9\${(Number(s.diesel_advance) + Number(s.cash_advance)).toLocaleString('en-IN')}</td>
        <td class="px-4 py-3 text-right font-bold text-slate-900">\u20B9\${Number(s.net_payable).toLocaleString('en-IN')}</td>
        <td class="px-4 py-3">
          \${s.payment_status === 'PAID'
            ? \`<span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">PAID (\${s.paid_date || ''})</span>\`
            : \`<button type="button" onclick="markPaid(\${s.id})" class="rounded-lg border border-emerald-600 px-2.5 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">Mark Paid</button>\`}
        </td>
      </tr>
    \`).join('') || '<tr><td colspan="7" class="px-4 py-6 text-center text-slate-400">No settlements yet.</td></tr>';
  }

  window.openSettleModal = function(t) {
    document.getElementById('f-ref-type').value = t.ref_type;
    document.getElementById('f-ref-id').value = t.ref_id;
    document.getElementById('f-veh-id').value = t.vehicle_id || '';
    document.getElementById('f-date').value = t.trip_date;
    document.getElementById('f-veh-no').value = t.vehicle_number;
    document.getElementById('f-ref-no').value = t.ref_no;
    document.getElementById('f-qty').value = t.qty_mt;
    if (t.supplier_id) document.getElementById('f-supplier').value = t.supplier_id;
    document.getElementById('modal-freight').classList.remove('hidden');
  };

  window.markPaid = async function(id) {
    if (!confirm('Mark this freight settlement as PAID?')) return;
    const res = await fetch('/api/fleet/freight.php', {
      method: 'PUT', credentials: 'include', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id, paid_date: new Date().toISOString().slice(0, 10), post_to_cashbook: true })
    });
    const d = await res.json();
    if (!d.success) { alert(d.error || 'Failed'); return; }
    loadFreight();
  };

  document.getElementById('btn-manual-freight').addEventListener('click', () => {
    document.getElementById('form-freight').reset();
    document.getElementById('f-ref-type').value = 'MANUAL';
    document.getElementById('f-date').value = new Date().toISOString().slice(0, 10);
    document.getElementById('modal-freight').classList.remove('hidden');
  });
  document.querySelectorAll('.btn-close').forEach(b => b.addEventListener('click', () => document.getElementById('modal-freight').classList.add('hidden')));

  document.getElementById('form-freight').addEventListener('submit', async (e) => {
    e.preventDefault();
    const res = await fetch('/api/fleet/freight.php', {
      method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        trip_date: document.getElementById('f-date').value,
        supplier_id: document.getElementById('f-supplier').value,
        vehicle_id: document.getElementById('f-veh-id').value || null,
        vehicle_number: document.getElementById('f-veh-no').value,
        ref_type: document.getElementById('f-ref-type').value,
        ref_id: document.getElementById('f-ref-id').value || null,
        ref_no: document.getElementById('f-ref-no').value,
        qty_mt: document.getElementById('f-qty').value,
        rate_basis: document.getElementById('f-basis').value,
        freight_rate: document.getElementById('f-rate').value,
        diesel_advance: document.getElementById('f-diesel-adv').value,
        cash_advance: document.getElementById('f-cash-adv').value
      })
    });
    const d = await res.json();
    if (!d.success) { alert(d.error || 'Failed'); return; }
    document.getElementById('modal-freight').classList.add('hidden');
    loadFreight();
  });

  loadFreight();
<\/script>`], ["", ` <script>
  async function loadFreight() {
    const [sRes, uRes, supRes] = await Promise.all([
      fetch('/api/fleet/freight.php', { credentials: 'include' }),
      fetch('/api/fleet/freight.php?unsettled_trips=1', { credentials: 'include' }),
      fetch('/api/masters/suppliers.php', { credentials: 'include' })
    ]);
    const sData = await sRes.json();
    const uData = await uRes.json();
    const supData = await supRes.json();

    const sups = supData.suppliers || supData.data || [];
    document.getElementById('f-supplier').innerHTML = '<option value="">-- Select Transporter --</option>' +
      sups.map(s => \\\`<option value="\\\${s.id}">\\\${s.supplier_name}</option>\\\`).join('');

    document.getElementById('kpi-unpaid').textContent = '\u20B9' + Number(sData.summary?.unpaid_total || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 });
    document.getElementById('kpi-month').textContent = '\u20B9' + Number(sData.summary?.month_total || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 });
    const unsettled = uData.unsettled_trips || [];
    document.getElementById('kpi-unsettled').textContent = unsettled.length;

    document.getElementById('unsettled-tbody').innerHTML = unsettled.map(t => \\\`
      <tr class="hover:bg-slate-50">
        <td class="px-4 py-3 text-slate-700">\\\${t.trip_date}</td>
        <td class="px-4 py-3 font-semibold text-slate-900">\\\${t.ref_no} <span class="text-xs text-slate-400">(\\\${t.ref_type})</span></td>
        <td class="px-4 py-3 font-semibold">\\\${t.vehicle_number}</td>
        <td class="px-4 py-3 text-slate-600">\\\${t.transporter_name || '-'}</td>
        <td class="px-4 py-3 text-right">\\\${Number(t.qty_mt).toFixed(3)}</td>
        <td class="px-4 py-3 text-right">
          <button type="button" onclick='openSettleModal(\\\${JSON.stringify(t)})' class="rounded-lg bg-[#004799] px-3 py-1 text-xs font-semibold text-white hover:bg-[#00387a]">Settle</button>
        </td>
      </tr>
    \\\`).join('') || '<tr><td colspan="6" class="px-4 py-6 text-center text-slate-400">All hired trips are settled!</td></tr>';

    document.getElementById('settlements-tbody').innerHTML = (sData.settlements || []).map(s => \\\`
      <tr class="hover:bg-slate-50">
        <td class="px-4 py-3 text-slate-700">\\\${s.trip_date}</td>
        <td class="px-4 py-3"><div class="font-semibold text-slate-900">\\\${s.supplier_name || 'Transporter'}</div><div class="text-xs text-slate-500">\\\${s.vehicle_number}</div></td>
        <td class="px-4 py-3 text-slate-600">\\\${s.ref_no || s.ref_type}</td>
        <td class="px-4 py-3 text-right">\u20B9\\\${Number(s.gross_freight).toLocaleString('en-IN')}</td>
        <td class="px-4 py-3 text-right text-amber-700">\u20B9\\\${(Number(s.diesel_advance) + Number(s.cash_advance)).toLocaleString('en-IN')}</td>
        <td class="px-4 py-3 text-right font-bold text-slate-900">\u20B9\\\${Number(s.net_payable).toLocaleString('en-IN')}</td>
        <td class="px-4 py-3">
          \\\${s.payment_status === 'PAID'
            ? \\\`<span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">PAID (\\\${s.paid_date || ''})</span>\\\`
            : \\\`<button type="button" onclick="markPaid(\\\${s.id})" class="rounded-lg border border-emerald-600 px-2.5 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">Mark Paid</button>\\\`}
        </td>
      </tr>
    \\\`).join('') || '<tr><td colspan="7" class="px-4 py-6 text-center text-slate-400">No settlements yet.</td></tr>';
  }

  window.openSettleModal = function(t) {
    document.getElementById('f-ref-type').value = t.ref_type;
    document.getElementById('f-ref-id').value = t.ref_id;
    document.getElementById('f-veh-id').value = t.vehicle_id || '';
    document.getElementById('f-date').value = t.trip_date;
    document.getElementById('f-veh-no').value = t.vehicle_number;
    document.getElementById('f-ref-no').value = t.ref_no;
    document.getElementById('f-qty').value = t.qty_mt;
    if (t.supplier_id) document.getElementById('f-supplier').value = t.supplier_id;
    document.getElementById('modal-freight').classList.remove('hidden');
  };

  window.markPaid = async function(id) {
    if (!confirm('Mark this freight settlement as PAID?')) return;
    const res = await fetch('/api/fleet/freight.php', {
      method: 'PUT', credentials: 'include', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id, paid_date: new Date().toISOString().slice(0, 10), post_to_cashbook: true })
    });
    const d = await res.json();
    if (!d.success) { alert(d.error || 'Failed'); return; }
    loadFreight();
  };

  document.getElementById('btn-manual-freight').addEventListener('click', () => {
    document.getElementById('form-freight').reset();
    document.getElementById('f-ref-type').value = 'MANUAL';
    document.getElementById('f-date').value = new Date().toISOString().slice(0, 10);
    document.getElementById('modal-freight').classList.remove('hidden');
  });
  document.querySelectorAll('.btn-close').forEach(b => b.addEventListener('click', () => document.getElementById('modal-freight').classList.add('hidden')));

  document.getElementById('form-freight').addEventListener('submit', async (e) => {
    e.preventDefault();
    const res = await fetch('/api/fleet/freight.php', {
      method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        trip_date: document.getElementById('f-date').value,
        supplier_id: document.getElementById('f-supplier').value,
        vehicle_id: document.getElementById('f-veh-id').value || null,
        vehicle_number: document.getElementById('f-veh-no').value,
        ref_type: document.getElementById('f-ref-type').value,
        ref_id: document.getElementById('f-ref-id').value || null,
        ref_no: document.getElementById('f-ref-no').value,
        qty_mt: document.getElementById('f-qty').value,
        rate_basis: document.getElementById('f-basis').value,
        freight_rate: document.getElementById('f-rate').value,
        diesel_advance: document.getElementById('f-diesel-adv').value,
        cash_advance: document.getElementById('f-cash-adv').value
      })
    });
    const d = await res.json();
    if (!d.success) { alert(d.error || 'Failed'); return; }
    document.getElementById('modal-freight').classList.add('hidden');
    loadFreight();
  });

  loadFreight();
<\/script>`])), renderComponent($$result, "IndustrialLayout", $$IndustrialLayout, { "title": "Hired Transporter Freight | SBM Stone", "activeNav": "freight" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="space-y-6"> <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4"> <div> <h1 class="text-2xl font-bold text-slate-900">Hired Transporter Freight &amp; Settlements</h1> <p class="text-sm text-slate-500">Settle hired tipper/hyva trips from Dispatch DCs &amp; Inward Slips, deduct diesel/cash advances, and track payments.</p> </div> <button id="btn-manual-freight" type="button" class="rounded-xl bg-[#004799] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#00387a] shadow-sm">
+ Manual Freight Entry
</button> </div> <!-- Summary KPIs --> <div class="grid grid-cols-1 sm:grid-cols-3 gap-4"> <div class="rounded-2xl bg-white p-5 border border-slate-200 shadow-sm"> <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Unpaid Freight</span> <div id="kpi-unpaid" class="mt-2 text-2xl font-bold text-red-600">₹0.00</div> </div> <div class="rounded-2xl bg-white p-5 border border-slate-200 shadow-sm"> <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">This Month Freight</span> <div id="kpi-month" class="mt-2 text-2xl font-bold text-slate-900">₹0.00</div> </div> <div class="rounded-2xl bg-white p-5 border border-slate-200 shadow-sm"> <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Unsettled Hired Trips</span> <div id="kpi-unsettled" class="mt-2 text-2xl font-bold text-[#004799]">0</div> </div> </div> <!-- Unsettled Hired Trips --> <div class="rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden"> <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between"> <h2 class="text-base font-bold text-slate-900">Settle Unbilled Hired Trips</h2> <span class="text-xs text-slate-500">Pulled from Dispatch DCs &amp; Inward Slips</span> </div> <div class="overflow-x-auto"> <table class="min-w-full divide-y divide-slate-200 text-sm"> <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500"> <tr> <th class="px-4 py-3 text-left">Date</th> <th class="px-4 py-3 text-left">Ref No</th> <th class="px-4 py-3 text-left">Vehicle</th> <th class="px-4 py-3 text-left">Transporter</th> <th class="px-4 py-3 text-right">Qty (MT)</th> <th class="px-4 py-3 text-right">Action</th> </tr> </thead> <tbody id="unsettled-tbody" class="divide-y divide-slate-100"> <tr><td colspan="6" class="px-4 py-6 text-center text-slate-400">Loading unsettled trips...</td></tr> </tbody> </table> </div> </div> <!-- Settlement Register --> <div class="rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden"> <div class="px-5 py-4 border-b border-slate-100"> <h2 class="text-base font-bold text-slate-900">Freight Settlement Register</h2> </div> <div class="overflow-x-auto"> <table class="min-w-full divide-y divide-slate-200 text-sm"> <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500"> <tr> <th class="px-4 py-3 text-left">Date</th> <th class="px-4 py-3 text-left">Transporter / Vehicle</th> <th class="px-4 py-3 text-left">Ref</th> <th class="px-4 py-3 text-right">Gross (₹)</th> <th class="px-4 py-3 text-right">Advances (₹)</th> <th class="px-4 py-3 text-right">Net Payable (₹)</th> <th class="px-4 py-3 text-left">Status</th> </tr> </thead> <tbody id="settlements-tbody" class="divide-y divide-slate-100"></tbody> </table> </div> </div> </div>  <div id="modal-freight" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"> <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl"> <div class="flex items-center justify-between pb-3 border-b border-slate-100"> <h3 class="text-lg font-bold text-slate-900">Settle Hired Freight</h3> <button type="button" class="btn-close text-slate-400 hover:text-slate-600 text-xl">&times;</button> </div> <form id="form-freight" class="mt-4 space-y-3"> <input id="f-ref-type" type="hidden" value="MANUAL"> <input id="f-ref-id" type="hidden" value=""> <input id="f-veh-id" type="hidden" value=""> <div class="grid grid-cols-2 gap-3"> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Trip Date</label> <input id="f-date" type="date" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Transporter (Supplier)</label> <select id="f-supplier" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></select> </div> </div> <div class="grid grid-cols-3 gap-3"> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Vehicle No</label> <input id="f-veh-no" type="text" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm uppercase"> </div> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Ref No</label> <input id="f-ref-no" type="text" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Qty (MT)</label> <input id="f-qty" type="number" step="0.001" value="0" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> </div> <div class="grid grid-cols-2 gap-3"> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Rate Basis</label> <select id="f-basis" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> <option value="PER_MT">Per MT</option> <option value="PER_TRIP">Per Trip (Fixed)</option> </select> </div> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Freight Rate (₹)</label> <input id="f-rate" type="number" step="0.01" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> </div> <div class="grid grid-cols-2 gap-3"> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Diesel Advance (₹)</label> <input id="f-diesel-adv" type="number" step="0.01" value="0" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Cash Advance (₹)</label> <input id="f-cash-adv" type="number" step="0.01" value="0" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> </div> <div class="flex justify-end gap-2 pt-3"> <button type="button" class="btn-close rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Cancel</button> <button type="submit" class="rounded-xl bg-[#004799] px-4 py-2 text-sm font-semibold text-white">Save Settlement</button> </div> </form> </div> </div> ` }));
}, "C:/xampp/htdocs/SBM/frontend/src/pages/fleet/freight.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/fleet/freight.astro";
const $$url = "/SBM/fleet/freight";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Freight,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
