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
  let partsCache = [];

  document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.tab-btn').forEach(b => {
        b.classList.remove('bg-[#004799]', 'text-white');
        b.classList.add('bg-white', 'text-slate-600');
      });
      btn.classList.add('bg-[#004799]', 'text-white');
      btn.classList.remove('bg-white', 'text-slate-600');
      document.querySelectorAll('.tab-panel').forEach(p => p.classList.add('hidden'));
      document.getElementById('tab-' + btn.dataset.tab).classList.remove('hidden');
    });
  });

  async function loadSpares() {
    const [pRes, tRes, mRes] = await Promise.all([
      fetch('/api/spares/parts.php', { credentials: 'include' }),
      fetch('/api/spares/transactions.php', { credentials: 'include' }),
      fetch('/api/settings/plant-machines.php', { credentials: 'include' })
    ]);
    const pData = await pRes.json();
    const tData = await tRes.json();
    const mData = await mRes.json();

    partsCache = pData.parts || [];
    const partSel = document.getElementById('t-part');
    partSel.innerHTML = partsCache.map(p => \`<option value="\${p.id}">\${p.part_name} (\${p.current_qty} \${p.unit})</option>\`).join('');

    const machSel = document.getElementById('t-machine');
    machSel.innerHTML = '<option value="">-- None --</option>' + (mData.machines || mData.data || []).map(m => \`<option value="\${m.id}">\${m.machine_name}</option>\`).join('');

    document.getElementById('parts-tbody').innerHTML = partsCache.map(p => \`
      <tr class="\${Number(p.is_low_stock) === 1 ? 'bg-red-50/40' : 'hover:bg-slate-50'}">
        <td class="px-4 py-3 font-semibold text-slate-900">\${p.part_name}</td>
        <td class="px-4 py-3 text-slate-600">\${p.category.replace('_', ' ')}</td>
        <td class="px-4 py-3 text-right font-bold">\${Number(p.current_qty).toFixed(2)} \${p.unit}</td>
        <td class="px-4 py-3 text-right text-slate-500">\${Number(p.reorder_level).toFixed(2)}</td>
        <td class="px-4 py-3 text-right">\u20B9\${Number(p.avg_unit_cost).toFixed(2)}</td>
        <td class="px-4 py-3">\${Number(p.is_low_stock) === 1 ? '<span class="rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-bold text-red-700">LOW STOCK</span>' : '<span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">OK</span>'}</td>
      </tr>
    \`).join('') || '<tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">No spare parts added.</td></tr>';

    document.getElementById('txns-tbody').innerHTML = (tData.transactions || []).map(t => \`
      <tr class="hover:bg-slate-50">
        <td class="px-4 py-3 text-slate-700">\${t.txn_date}</td>
        <td class="px-4 py-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold \${t.txn_type === 'PURCHASE_IN' ? 'bg-blue-50 text-[#004799]' : 'bg-amber-50 text-amber-800'}">\${t.txn_type}</span></td>
        <td class="px-4 py-3 font-semibold text-slate-900">\${t.part_name}</td>
        <td class="px-4 py-3 text-right font-semibold">\${t.qty} \${t.unit}</td>
        <td class="px-4 py-3 text-slate-600">\${t.machine_name || t.vehicle_number || t.supplier_name || '-'}</td>
        <td class="px-4 py-3 text-right">\u20B9\${Number(t.total_cost).toLocaleString('en-IN')}</td>
      </tr>
    \`).join('') || '<tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">No transactions yet.</td></tr>';

    document.getElementById('repl-tbody').innerHTML = (pData.upcoming_replacements || []).map(r => \`
      <tr class="hover:bg-slate-50">
        <td class="px-4 py-3 font-semibold text-slate-900">\${r.part_name}</td>
        <td class="px-4 py-3 text-slate-600">\${r.machine_name || r.vehicle_number || 'Plant'}</td>
        <td class="px-4 py-3 text-slate-600">\${r.last_issued_date}</td>
        <td class="px-4 py-3 font-semibold">\${r.next_replacement_date}</td>
        <td class="px-4 py-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-bold \${Number(r.days_left) < 0 ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800'}">\${Number(r.days_left) < 0 ? 'OVERDUE' : r.days_left + ' days'}</span></td>
      </tr>
    \`).join('') || '<tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">No upcoming replacements due within 15 days.</td></tr>';
  }

  document.getElementById('btn-add-part').addEventListener('click', () => document.getElementById('modal-part').classList.remove('hidden'));
  document.getElementById('btn-purchase-in').addEventListener('click', () => {
    document.getElementById('t-type').value = 'PURCHASE_IN';
    document.getElementById('txn-modal-title').textContent = 'Purchase In Spare Part';
    document.getElementById('t-date').value = new Date().toISOString().slice(0, 10);
    document.getElementById('t-purchase-fields').classList.remove('hidden');
    document.getElementById('t-issue-fields').classList.add('hidden');
    document.getElementById('modal-txn').classList.remove('hidden');
  });
  document.getElementById('btn-issue-out').addEventListener('click', () => {
    document.getElementById('t-type').value = 'ISSUE_OUT';
    document.getElementById('txn-modal-title').textContent = 'Issue Spare to Machine / Vehicle';
    document.getElementById('t-date').value = new Date().toISOString().slice(0, 10);
    document.getElementById('t-purchase-fields').classList.add('hidden');
    document.getElementById('t-issue-fields').classList.remove('hidden');
    document.getElementById('modal-txn').classList.remove('hidden');
  });
  document.querySelectorAll('.btn-close').forEach(b => b.addEventListener('click', () => {
    document.getElementById('modal-part').classList.add('hidden');
    document.getElementById('modal-txn').classList.add('hidden');
  }));

  document.getElementById('form-part').addEventListener('submit', async (e) => {
    e.preventDefault();
    const res = await fetch('/api/spares/parts.php', {
      method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        part_name: document.getElementById('p-name').value,
        category: document.getElementById('p-cat').value,
        unit: document.getElementById('p-unit').value,
        opening_qty: document.getElementById('p-qty').value,
        reorder_level: document.getElementById('p-reorder').value,
        expected_life_days: document.getElementById('p-life').value
      })
    });
    const d = await res.json();
    if (!d.success) { alert(d.error || 'Failed'); return; }
    document.getElementById('modal-part').classList.add('hidden');
    e.target.reset();
    loadSpares();
  });

  document.getElementById('form-txn').addEventListener('submit', async (e) => {
    e.preventDefault();
    const res = await fetch('/api/spares/transactions.php', {
      method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        txn_type: document.getElementById('t-type').value,
        part_id: document.getElementById('t-part').value,
        txn_date: document.getElementById('t-date').value,
        qty: document.getElementById('t-qty').value,
        unit_cost: document.getElementById('t-cost').value,
        machine_id: document.getElementById('t-machine').value || null,
        remarks: document.getElementById('t-remarks').value
      })
    });
    const d = await res.json();
    if (!d.success) { alert(d.error || 'Failed'); return; }
    document.getElementById('modal-txn').classList.add('hidden');
    e.target.reset();
    loadSpares();
  });

  loadSpares();
<\/script>`], ["", ` <script>
  let partsCache = [];

  document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.tab-btn').forEach(b => {
        b.classList.remove('bg-[#004799]', 'text-white');
        b.classList.add('bg-white', 'text-slate-600');
      });
      btn.classList.add('bg-[#004799]', 'text-white');
      btn.classList.remove('bg-white', 'text-slate-600');
      document.querySelectorAll('.tab-panel').forEach(p => p.classList.add('hidden'));
      document.getElementById('tab-' + btn.dataset.tab).classList.remove('hidden');
    });
  });

  async function loadSpares() {
    const [pRes, tRes, mRes] = await Promise.all([
      fetch('/api/spares/parts.php', { credentials: 'include' }),
      fetch('/api/spares/transactions.php', { credentials: 'include' }),
      fetch('/api/settings/plant-machines.php', { credentials: 'include' })
    ]);
    const pData = await pRes.json();
    const tData = await tRes.json();
    const mData = await mRes.json();

    partsCache = pData.parts || [];
    const partSel = document.getElementById('t-part');
    partSel.innerHTML = partsCache.map(p => \\\`<option value="\\\${p.id}">\\\${p.part_name} (\\\${p.current_qty} \\\${p.unit})</option>\\\`).join('');

    const machSel = document.getElementById('t-machine');
    machSel.innerHTML = '<option value="">-- None --</option>' + (mData.machines || mData.data || []).map(m => \\\`<option value="\\\${m.id}">\\\${m.machine_name}</option>\\\`).join('');

    document.getElementById('parts-tbody').innerHTML = partsCache.map(p => \\\`
      <tr class="\\\${Number(p.is_low_stock) === 1 ? 'bg-red-50/40' : 'hover:bg-slate-50'}">
        <td class="px-4 py-3 font-semibold text-slate-900">\\\${p.part_name}</td>
        <td class="px-4 py-3 text-slate-600">\\\${p.category.replace('_', ' ')}</td>
        <td class="px-4 py-3 text-right font-bold">\\\${Number(p.current_qty).toFixed(2)} \\\${p.unit}</td>
        <td class="px-4 py-3 text-right text-slate-500">\\\${Number(p.reorder_level).toFixed(2)}</td>
        <td class="px-4 py-3 text-right">\u20B9\\\${Number(p.avg_unit_cost).toFixed(2)}</td>
        <td class="px-4 py-3">\\\${Number(p.is_low_stock) === 1 ? '<span class="rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-bold text-red-700">LOW STOCK</span>' : '<span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">OK</span>'}</td>
      </tr>
    \\\`).join('') || '<tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">No spare parts added.</td></tr>';

    document.getElementById('txns-tbody').innerHTML = (tData.transactions || []).map(t => \\\`
      <tr class="hover:bg-slate-50">
        <td class="px-4 py-3 text-slate-700">\\\${t.txn_date}</td>
        <td class="px-4 py-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold \\\${t.txn_type === 'PURCHASE_IN' ? 'bg-blue-50 text-[#004799]' : 'bg-amber-50 text-amber-800'}">\\\${t.txn_type}</span></td>
        <td class="px-4 py-3 font-semibold text-slate-900">\\\${t.part_name}</td>
        <td class="px-4 py-3 text-right font-semibold">\\\${t.qty} \\\${t.unit}</td>
        <td class="px-4 py-3 text-slate-600">\\\${t.machine_name || t.vehicle_number || t.supplier_name || '-'}</td>
        <td class="px-4 py-3 text-right">\u20B9\\\${Number(t.total_cost).toLocaleString('en-IN')}</td>
      </tr>
    \\\`).join('') || '<tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">No transactions yet.</td></tr>';

    document.getElementById('repl-tbody').innerHTML = (pData.upcoming_replacements || []).map(r => \\\`
      <tr class="hover:bg-slate-50">
        <td class="px-4 py-3 font-semibold text-slate-900">\\\${r.part_name}</td>
        <td class="px-4 py-3 text-slate-600">\\\${r.machine_name || r.vehicle_number || 'Plant'}</td>
        <td class="px-4 py-3 text-slate-600">\\\${r.last_issued_date}</td>
        <td class="px-4 py-3 font-semibold">\\\${r.next_replacement_date}</td>
        <td class="px-4 py-3"><span class="rounded-full px-2.5 py-0.5 text-xs font-bold \\\${Number(r.days_left) < 0 ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800'}">\\\${Number(r.days_left) < 0 ? 'OVERDUE' : r.days_left + ' days'}</span></td>
      </tr>
    \\\`).join('') || '<tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">No upcoming replacements due within 15 days.</td></tr>';
  }

  document.getElementById('btn-add-part').addEventListener('click', () => document.getElementById('modal-part').classList.remove('hidden'));
  document.getElementById('btn-purchase-in').addEventListener('click', () => {
    document.getElementById('t-type').value = 'PURCHASE_IN';
    document.getElementById('txn-modal-title').textContent = 'Purchase In Spare Part';
    document.getElementById('t-date').value = new Date().toISOString().slice(0, 10);
    document.getElementById('t-purchase-fields').classList.remove('hidden');
    document.getElementById('t-issue-fields').classList.add('hidden');
    document.getElementById('modal-txn').classList.remove('hidden');
  });
  document.getElementById('btn-issue-out').addEventListener('click', () => {
    document.getElementById('t-type').value = 'ISSUE_OUT';
    document.getElementById('txn-modal-title').textContent = 'Issue Spare to Machine / Vehicle';
    document.getElementById('t-date').value = new Date().toISOString().slice(0, 10);
    document.getElementById('t-purchase-fields').classList.add('hidden');
    document.getElementById('t-issue-fields').classList.remove('hidden');
    document.getElementById('modal-txn').classList.remove('hidden');
  });
  document.querySelectorAll('.btn-close').forEach(b => b.addEventListener('click', () => {
    document.getElementById('modal-part').classList.add('hidden');
    document.getElementById('modal-txn').classList.add('hidden');
  }));

  document.getElementById('form-part').addEventListener('submit', async (e) => {
    e.preventDefault();
    const res = await fetch('/api/spares/parts.php', {
      method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        part_name: document.getElementById('p-name').value,
        category: document.getElementById('p-cat').value,
        unit: document.getElementById('p-unit').value,
        opening_qty: document.getElementById('p-qty').value,
        reorder_level: document.getElementById('p-reorder').value,
        expected_life_days: document.getElementById('p-life').value
      })
    });
    const d = await res.json();
    if (!d.success) { alert(d.error || 'Failed'); return; }
    document.getElementById('modal-part').classList.add('hidden');
    e.target.reset();
    loadSpares();
  });

  document.getElementById('form-txn').addEventListener('submit', async (e) => {
    e.preventDefault();
    const res = await fetch('/api/spares/transactions.php', {
      method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        txn_type: document.getElementById('t-type').value,
        part_id: document.getElementById('t-part').value,
        txn_date: document.getElementById('t-date').value,
        qty: document.getElementById('t-qty').value,
        unit_cost: document.getElementById('t-cost').value,
        machine_id: document.getElementById('t-machine').value || null,
        remarks: document.getElementById('t-remarks').value
      })
    });
    const d = await res.json();
    if (!d.success) { alert(d.error || 'Failed'); return; }
    document.getElementById('modal-txn').classList.add('hidden');
    e.target.reset();
    loadSpares();
  });

  loadSpares();
<\/script>`])), renderComponent($$result, "IndustrialLayout", $$IndustrialLayout, { "title": "Spare Parts & Wear Maintenance | SBM Stone", "activeNav": "spares" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="space-y-6"> <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4"> <div> <h1 class="text-2xl font-bold text-slate-900">Spare Parts &amp; Wear-Part Maintenance</h1> <p class="text-sm text-slate-500">Jaw plates, cone mantles, screen meshes, conveyor belts, reorder alerts &amp; replacement schedules.</p> </div> <div class="flex flex-wrap items-center gap-2"> <button id="btn-add-part" type="button" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 shadow-sm">+ Add Spare Part</button> <button id="btn-purchase-in" type="button" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 shadow-sm">+ Purchase In</button> <button id="btn-issue-out" type="button" class="rounded-xl bg-[#004799] px-3.5 py-2 text-sm font-semibold text-white hover:bg-[#00387a] shadow-sm">+ Issue to Machine/Vehicle</button> </div> </div> <!-- Tabs --> <div class="flex gap-2 border-b border-slate-200 pb-2"> <button data-tab="stock" class="tab-btn rounded-xl bg-[#004799] px-4 py-2 text-sm font-semibold text-white">Stock &amp; Reorder Alerts</button> <button data-tab="history" class="tab-btn rounded-xl bg-white px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100">Issue / Purchase History</button> <button data-tab="schedule" class="tab-btn rounded-xl bg-white px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100">Wear-Part Replacement Schedule</button> </div> <!-- Tab 1: Stock --> <div id="tab-stock" class="tab-panel rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden"> <div class="overflow-x-auto"> <table class="min-w-full divide-y divide-slate-200 text-sm"> <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500"> <tr> <th class="px-4 py-3 text-left">Part Name</th> <th class="px-4 py-3 text-left">Category</th> <th class="px-4 py-3 text-right">Current Stock</th> <th class="px-4 py-3 text-right">Reorder Level</th> <th class="px-4 py-3 text-right">Avg Cost (₹)</th> <th class="px-4 py-3 text-left">Status</th> </tr> </thead> <tbody id="parts-tbody" class="divide-y divide-slate-100"> <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Loading spare parts...</td></tr> </tbody> </table> </div> </div> <!-- Tab 2: History --> <div id="tab-history" class="tab-panel hidden rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden"> <div class="overflow-x-auto"> <table class="min-w-full divide-y divide-slate-200 text-sm"> <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500"> <tr> <th class="px-4 py-3 text-left">Date</th> <th class="px-4 py-3 text-left">Type</th> <th class="px-4 py-3 text-left">Part</th> <th class="px-4 py-3 text-right">Qty</th> <th class="px-4 py-3 text-left">Machine / Vehicle / Supplier</th> <th class="px-4 py-3 text-right">Total (₹)</th> </tr> </thead> <tbody id="txns-tbody" class="divide-y divide-slate-100"></tbody> </table> </div> </div> <!-- Tab 3: Schedule --> <div id="tab-schedule" class="tab-panel hidden rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden"> <div class="overflow-x-auto"> <table class="min-w-full divide-y divide-slate-200 text-sm"> <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500"> <tr> <th class="px-4 py-3 text-left">Part Name</th> <th class="px-4 py-3 text-left">Installed On</th> <th class="px-4 py-3 text-left">Last Issued</th> <th class="px-4 py-3 text-left">Next Due Date</th> <th class="px-4 py-3 text-left">Urgency</th> </tr> </thead> <tbody id="repl-tbody" class="divide-y divide-slate-100"></tbody> </table> </div> </div> </div>  <div id="modal-part" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"> <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl"> <div class="flex items-center justify-between pb-3 border-b border-slate-100"> <h3 class="text-lg font-bold text-slate-900">Add Spare Part</h3> <button type="button" class="btn-close text-slate-400 hover:text-slate-600 text-xl">&times;</button> </div> <form id="form-part" class="mt-4 space-y-3"> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Part Name</label> <input id="p-name" type="text" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> <div class="grid grid-cols-2 gap-3"> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Category</label> <select id="p-cat" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> <option value="JAW_PLATE">Jaw Plate</option> <option value="CONE_MANTLE">Cone Mantle</option> <option value="SCREEN_MESH">Screen Mesh</option> <option value="CONVEYOR_BELT">Conveyor Belt</option> <option value="BEARING">Bearing</option> <option value="LUBRICANT">Lubricant</option> <option value="HYDRAULIC">Hydraulic</option> <option value="ELECTRICAL">Electrical</option> <option value="OTHER">Other</option> </select> </div> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Unit</label> <input id="p-unit" type="text" value="PCS" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> </div> <div class="grid grid-cols-3 gap-3"> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Opening Qty</label> <input id="p-qty" type="number" step="0.01" value="0" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Reorder Level</label> <input id="p-reorder" type="number" step="0.01" value="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Life (Days)</label> <input id="p-life" type="number" placeholder="e.g. 45" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> </div> <div class="flex justify-end gap-2 pt-3"> <button type="button" class="btn-close rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Cancel</button> <button type="submit" class="rounded-xl bg-[#004799] px-4 py-2 text-sm font-semibold text-white">Save Part</button> </div> </form> </div> </div>  <div id="modal-txn" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"> <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl"> <div class="flex items-center justify-between pb-3 border-b border-slate-100"> <h3 id="txn-modal-title" class="text-lg font-bold text-slate-900">Spare Transaction</h3> <button type="button" class="btn-close text-slate-400 hover:text-slate-600 text-xl">&times;</button> </div> <form id="form-txn" class="mt-4 space-y-3"> <input id="t-type" type="hidden" value="PURCHASE_IN"> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Select Spare Part</label> <select id="t-part" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></select> </div> <div class="grid grid-cols-2 gap-3"> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Date</label> <input id="t-date" type="date" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Quantity</label> <input id="t-qty" type="number" step="0.01" min="0.01" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> </div> <div id="t-purchase-fields"> <label class="block text-xs font-semibold text-slate-600 mb-1">Unit Cost (₹)</label> <input id="t-cost" type="number" step="0.01" value="0" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> <div id="t-issue-fields" class="hidden"> <label class="block text-xs font-semibold text-slate-600 mb-1">Plant Machine (Optional)</label> <select id="t-machine" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></select> </div> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Remarks</label> <input id="t-remarks" type="text" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> <div class="flex justify-end gap-2 pt-3"> <button type="button" class="btn-close rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Cancel</button> <button type="submit" class="rounded-xl bg-[#004799] px-4 py-2 text-sm font-semibold text-white">Save</button> </div> </form> </div> </div> ` }));
}, "C:/xampp/htdocs/SBM/frontend/src/pages/spares/index.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/spares/index.astro";
const $$url = "/SBM/spares";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Index,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
