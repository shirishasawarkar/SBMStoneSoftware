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
  let vehiclesList = [];
  let machinesList = [];

  async function loadMasters() {
    try {
      const [vRes, mRes] = await Promise.all([
        fetch('/api/masters/vehicles.php', { credentials: 'include' }),
        fetch('/api/settings/plant-machines.php', { credentials: 'include' })
      ]);
      const vData = await vRes.json();
      const mData = await mRes.json();
      vehiclesList = vData.vehicles || vData.data || [];
      machinesList = mData.machines || mData.data || [];
      populateTargetOptions();
    } catch (e) {}
  }

  function populateTargetOptions() {
    const type = document.getElementById('iss-target-type').value;
    const sel = document.getElementById('iss-target-id');
    sel.innerHTML = '<option value="">-- Select --</option>';
    const list = type === 'MACHINE' ? machinesList : vehiclesList;
    list.forEach(item => {
      const opt = document.createElement('option');
      opt.value = item.id;
      opt.textContent = type === 'MACHINE' ? item.machine_name : (item.registration_no + ' (' + item.vehicle_type + ')');
      sel.appendChild(opt);
    });
  }

  async function fetchLastReading() {
    const type = document.getElementById('iss-target-type').value;
    const id = document.getElementById('iss-target-id').value;
    if (!id) return;
    const res = await fetch(\`/api/diesel/issues.php?last_reading=1&target_type=\${type}&target_id=\${id}\`, { credentials: 'include' });
    const data = await res.json();
    document.getElementById('iss-prev').value = data.last_reading !== null ? data.last_reading : '';
    updateEfficiencyPreview();
  }

  function updateEfficiencyPreview() {
    const type = document.getElementById('iss-target-type').value;
    const liters = parseFloat(document.getElementById('iss-liters').value || '0');
    const prev = parseFloat(document.getElementById('iss-prev').value || 'NaN');
    const curr = parseFloat(document.getElementById('iss-curr').value || 'NaN');
    const box = document.getElementById('iss-preview');
    if (liters > 0 && !isNaN(prev) && !isNaN(curr) && curr >= prev) {
      const delta = curr - prev;
      const eff = type === 'MACHINE' ? (delta > 0 ? liters / delta : 0) : (liters > 0 ? delta / liters : 0);
      const unit = type === 'MACHINE' ? 'L/hr' : 'km/L';
      box.textContent = \`Delta: \${delta.toFixed(2)} | Live Efficiency: \${eff.toFixed(2)} \${unit}\`;
      box.classList.remove('hidden');
    } else {
      box.classList.add('hidden');
    }
  }

  async function loadTankData() {
    const res = await fetch('/api/diesel/tank.php', { credentials: 'include' });
    const data = await res.json();
    if (!data.success) return;
    const s = data.summary;
    document.getElementById('kpi-tank-balance').textContent = Number(s.live_balance).toLocaleString('en-IN', { minimumFractionDigits: 2 }) + ' L';
    document.getElementById('kpi-days-left').textContent = s.days_remaining !== null ? \`\${s.days_remaining} days left\` : 'N/A';
    document.getElementById('kpi-today-issued').textContent = Number(s.today_issued).toFixed(2) + ' L';
    document.getElementById('kpi-avg-day').textContent = \`30d Avg: \${Number(s.avg_per_day).toFixed(2)} L/day\`;
    document.getElementById('kpi-spend-30d').textContent = '\u20B9' + Number(s.spend_30d).toLocaleString('en-IN', { minimumFractionDigits: 2 });
    document.getElementById('kpi-anomalies').textContent = s.anomaly_count;

    const pct = Math.min(100, Math.max(5, (s.live_balance / 10000) * 100));
    document.getElementById('tank-gauge-bar').style.width = pct + '%';

    const pBody = document.getElementById('purchases-tbody');
    pBody.innerHTML = (data.purchases || []).map(p => \`
      <tr class="hover:bg-slate-50">
        <td class="px-4 py-3 text-slate-700">\${p.purchase_date}</td>
        <td class="px-4 py-3 text-slate-700">\${p.supplier_name || 'Tank Refill'} \${p.bill_no ? '(' + p.bill_no + ')' : ''}</td>
        <td class="px-4 py-3 text-right font-semibold">\${Number(p.liters_added).toFixed(2)} L</td>
        <td class="px-4 py-3 text-right">\u20B9\${Number(p.rate_per_liter).toFixed(2)}</td>
        <td class="px-4 py-3 text-right font-semibold">\u20B9\${Number(p.total_amount).toLocaleString('en-IN')}</td>
        <td class="px-4 py-3"><span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">\${p.payment_mode}</span></td>
      </tr>
    \`).join('') || '<tr><td colspan="6" class="px-4 py-6 text-center text-slate-400">No refills yet.</td></tr>';

    loadIssues();
  }

  async function loadIssues() {
    const targetType = document.getElementById('filter-target').value;
    const anomOnly = document.getElementById('filter-anomaly').checked ? '1' : '0';
    const res = await fetch(\`/api/diesel/issues.php?target_type=\${targetType}&anomaly_only=\${anomOnly}\`, { credentials: 'include' });
    const data = await res.json();
    const tbody = document.getElementById('issues-tbody');
    tbody.innerHTML = (data.issues || []).map(i => \`
      <tr class="\${Number(i.is_anomaly) === 1 ? 'bg-amber-50/70' : 'hover:bg-slate-50'}">
        <td class="px-4 py-3 text-slate-700">\${i.issue_date}</td>
        <td class="px-4 py-3 font-semibold text-slate-900">\${i.target_type === 'MACHINE' ? (i.machine_name || 'Machine') : (i.vehicle_number || 'Vehicle')}</td>
        <td class="px-4 py-3 text-right font-bold text-slate-900">\${Number(i.liters_issued).toFixed(2)} L</td>
        <td class="px-4 py-3 text-right text-slate-600">\${i.prev_reading ?? '-'} &rarr; \${i.curr_reading ?? '-'}</td>
        <td class="px-4 py-3 text-right">\${i.usage_delta !== null ? Number(i.usage_delta).toFixed(1) + ' ' + i.meter_type : '-'}</td>
        <td class="px-4 py-3 text-right font-semibold">\${i.efficiency_value !== null ? Number(i.efficiency_value).toFixed(2) + (i.meter_type === 'HOURS' ? ' L/hr' : ' km/L') : '-'}</td>
        <td class="px-4 py-3">\${Number(i.is_anomaly) === 1 ? '<span class="rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-bold text-red-700">ANOMALY</span>' : '<span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">NORMAL</span>'}</td>
      </tr>
    \`).join('') || '<tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">No diesel issues recorded.</td></tr>';
  }

  document.getElementById('btn-open-issue').addEventListener('click', () => document.getElementById('modal-issue').classList.remove('hidden'));
  document.getElementById('btn-open-refill').addEventListener('click', () => {
    document.getElementById('ref-date').value = new Date().toISOString().slice(0, 10);
    document.getElementById('modal-refill').classList.remove('hidden');
  });
  document.querySelectorAll('.btn-close-modal').forEach(btn => btn.addEventListener('click', () => {
    document.getElementById('modal-issue').classList.add('hidden');
    document.getElementById('modal-refill').classList.add('hidden');
  }));

  document.getElementById('iss-target-type').addEventListener('change', populateTargetOptions);
  document.getElementById('iss-target-id').addEventListener('change', fetchLastReading);
  ['iss-liters', 'iss-prev', 'iss-curr'].forEach(id => document.getElementById(id).addEventListener('input', updateEfficiencyPreview));
  document.getElementById('filter-target').addEventListener('change', loadIssues);
  document.getElementById('filter-anomaly').addEventListener('change', loadIssues);

  document.getElementById('form-issue').addEventListener('submit', async (e) => {
    e.preventDefault();
    const targetType = document.getElementById('iss-target-type').value;
    const targetId = document.getElementById('iss-target-id').value;
    const payload = {
      target_type: targetType,
      vehicle_id: targetType === 'VEHICLE' ? targetId : null,
      machine_id: targetType === 'MACHINE' ? targetId : null,
      liters_issued: document.getElementById('iss-liters').value,
      meter_type: targetType === 'MACHINE' ? 'HOURS' : 'KM',
      prev_reading: document.getElementById('iss-prev').value,
      curr_reading: document.getElementById('iss-curr').value,
      issued_to_name: document.getElementById('iss-to').value,
      remarks: document.getElementById('iss-remarks').value
    };
    const res = await fetch('/api/diesel/issues.php', {
      method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (!data.success) { alert(data.error || 'Failed'); return; }
    document.getElementById('modal-issue').classList.add('hidden');
    e.target.reset();
    loadTankData();
  });

  document.getElementById('form-refill').addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = {
      purchase_date: document.getElementById('ref-date').value,
      bill_no: document.getElementById('ref-bill').value,
      liters_added: document.getElementById('ref-liters').value,
      rate_per_liter: document.getElementById('ref-rate').value,
      payment_mode: document.getElementById('ref-mode').value,
      post_to_cashbook: document.getElementById('ref-cashbook').checked
    };
    const res = await fetch('/api/diesel/tank.php', {
      method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (!data.success) { alert(data.error || 'Failed'); return; }
    document.getElementById('modal-refill').classList.add('hidden');
    e.target.reset();
    loadTankData();
  });

  loadMasters();
  loadTankData();
<\/script>`], ["", ` <script>
  let vehiclesList = [];
  let machinesList = [];

  async function loadMasters() {
    try {
      const [vRes, mRes] = await Promise.all([
        fetch('/api/masters/vehicles.php', { credentials: 'include' }),
        fetch('/api/settings/plant-machines.php', { credentials: 'include' })
      ]);
      const vData = await vRes.json();
      const mData = await mRes.json();
      vehiclesList = vData.vehicles || vData.data || [];
      machinesList = mData.machines || mData.data || [];
      populateTargetOptions();
    } catch (e) {}
  }

  function populateTargetOptions() {
    const type = document.getElementById('iss-target-type').value;
    const sel = document.getElementById('iss-target-id');
    sel.innerHTML = '<option value="">-- Select --</option>';
    const list = type === 'MACHINE' ? machinesList : vehiclesList;
    list.forEach(item => {
      const opt = document.createElement('option');
      opt.value = item.id;
      opt.textContent = type === 'MACHINE' ? item.machine_name : (item.registration_no + ' (' + item.vehicle_type + ')');
      sel.appendChild(opt);
    });
  }

  async function fetchLastReading() {
    const type = document.getElementById('iss-target-type').value;
    const id = document.getElementById('iss-target-id').value;
    if (!id) return;
    const res = await fetch(\\\`/api/diesel/issues.php?last_reading=1&target_type=\\\${type}&target_id=\\\${id}\\\`, { credentials: 'include' });
    const data = await res.json();
    document.getElementById('iss-prev').value = data.last_reading !== null ? data.last_reading : '';
    updateEfficiencyPreview();
  }

  function updateEfficiencyPreview() {
    const type = document.getElementById('iss-target-type').value;
    const liters = parseFloat(document.getElementById('iss-liters').value || '0');
    const prev = parseFloat(document.getElementById('iss-prev').value || 'NaN');
    const curr = parseFloat(document.getElementById('iss-curr').value || 'NaN');
    const box = document.getElementById('iss-preview');
    if (liters > 0 && !isNaN(prev) && !isNaN(curr) && curr >= prev) {
      const delta = curr - prev;
      const eff = type === 'MACHINE' ? (delta > 0 ? liters / delta : 0) : (liters > 0 ? delta / liters : 0);
      const unit = type === 'MACHINE' ? 'L/hr' : 'km/L';
      box.textContent = \\\`Delta: \\\${delta.toFixed(2)} | Live Efficiency: \\\${eff.toFixed(2)} \\\${unit}\\\`;
      box.classList.remove('hidden');
    } else {
      box.classList.add('hidden');
    }
  }

  async function loadTankData() {
    const res = await fetch('/api/diesel/tank.php', { credentials: 'include' });
    const data = await res.json();
    if (!data.success) return;
    const s = data.summary;
    document.getElementById('kpi-tank-balance').textContent = Number(s.live_balance).toLocaleString('en-IN', { minimumFractionDigits: 2 }) + ' L';
    document.getElementById('kpi-days-left').textContent = s.days_remaining !== null ? \\\`\\\${s.days_remaining} days left\\\` : 'N/A';
    document.getElementById('kpi-today-issued').textContent = Number(s.today_issued).toFixed(2) + ' L';
    document.getElementById('kpi-avg-day').textContent = \\\`30d Avg: \\\${Number(s.avg_per_day).toFixed(2)} L/day\\\`;
    document.getElementById('kpi-spend-30d').textContent = '\u20B9' + Number(s.spend_30d).toLocaleString('en-IN', { minimumFractionDigits: 2 });
    document.getElementById('kpi-anomalies').textContent = s.anomaly_count;

    const pct = Math.min(100, Math.max(5, (s.live_balance / 10000) * 100));
    document.getElementById('tank-gauge-bar').style.width = pct + '%';

    const pBody = document.getElementById('purchases-tbody');
    pBody.innerHTML = (data.purchases || []).map(p => \\\`
      <tr class="hover:bg-slate-50">
        <td class="px-4 py-3 text-slate-700">\\\${p.purchase_date}</td>
        <td class="px-4 py-3 text-slate-700">\\\${p.supplier_name || 'Tank Refill'} \\\${p.bill_no ? '(' + p.bill_no + ')' : ''}</td>
        <td class="px-4 py-3 text-right font-semibold">\\\${Number(p.liters_added).toFixed(2)} L</td>
        <td class="px-4 py-3 text-right">\u20B9\\\${Number(p.rate_per_liter).toFixed(2)}</td>
        <td class="px-4 py-3 text-right font-semibold">\u20B9\\\${Number(p.total_amount).toLocaleString('en-IN')}</td>
        <td class="px-4 py-3"><span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">\\\${p.payment_mode}</span></td>
      </tr>
    \\\`).join('') || '<tr><td colspan="6" class="px-4 py-6 text-center text-slate-400">No refills yet.</td></tr>';

    loadIssues();
  }

  async function loadIssues() {
    const targetType = document.getElementById('filter-target').value;
    const anomOnly = document.getElementById('filter-anomaly').checked ? '1' : '0';
    const res = await fetch(\\\`/api/diesel/issues.php?target_type=\\\${targetType}&anomaly_only=\\\${anomOnly}\\\`, { credentials: 'include' });
    const data = await res.json();
    const tbody = document.getElementById('issues-tbody');
    tbody.innerHTML = (data.issues || []).map(i => \\\`
      <tr class="\\\${Number(i.is_anomaly) === 1 ? 'bg-amber-50/70' : 'hover:bg-slate-50'}">
        <td class="px-4 py-3 text-slate-700">\\\${i.issue_date}</td>
        <td class="px-4 py-3 font-semibold text-slate-900">\\\${i.target_type === 'MACHINE' ? (i.machine_name || 'Machine') : (i.vehicle_number || 'Vehicle')}</td>
        <td class="px-4 py-3 text-right font-bold text-slate-900">\\\${Number(i.liters_issued).toFixed(2)} L</td>
        <td class="px-4 py-3 text-right text-slate-600">\\\${i.prev_reading ?? '-'} &rarr; \\\${i.curr_reading ?? '-'}</td>
        <td class="px-4 py-3 text-right">\\\${i.usage_delta !== null ? Number(i.usage_delta).toFixed(1) + ' ' + i.meter_type : '-'}</td>
        <td class="px-4 py-3 text-right font-semibold">\\\${i.efficiency_value !== null ? Number(i.efficiency_value).toFixed(2) + (i.meter_type === 'HOURS' ? ' L/hr' : ' km/L') : '-'}</td>
        <td class="px-4 py-3">\\\${Number(i.is_anomaly) === 1 ? '<span class="rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-bold text-red-700">ANOMALY</span>' : '<span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">NORMAL</span>'}</td>
      </tr>
    \\\`).join('') || '<tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">No diesel issues recorded.</td></tr>';
  }

  document.getElementById('btn-open-issue').addEventListener('click', () => document.getElementById('modal-issue').classList.remove('hidden'));
  document.getElementById('btn-open-refill').addEventListener('click', () => {
    document.getElementById('ref-date').value = new Date().toISOString().slice(0, 10);
    document.getElementById('modal-refill').classList.remove('hidden');
  });
  document.querySelectorAll('.btn-close-modal').forEach(btn => btn.addEventListener('click', () => {
    document.getElementById('modal-issue').classList.add('hidden');
    document.getElementById('modal-refill').classList.add('hidden');
  }));

  document.getElementById('iss-target-type').addEventListener('change', populateTargetOptions);
  document.getElementById('iss-target-id').addEventListener('change', fetchLastReading);
  ['iss-liters', 'iss-prev', 'iss-curr'].forEach(id => document.getElementById(id).addEventListener('input', updateEfficiencyPreview));
  document.getElementById('filter-target').addEventListener('change', loadIssues);
  document.getElementById('filter-anomaly').addEventListener('change', loadIssues);

  document.getElementById('form-issue').addEventListener('submit', async (e) => {
    e.preventDefault();
    const targetType = document.getElementById('iss-target-type').value;
    const targetId = document.getElementById('iss-target-id').value;
    const payload = {
      target_type: targetType,
      vehicle_id: targetType === 'VEHICLE' ? targetId : null,
      machine_id: targetType === 'MACHINE' ? targetId : null,
      liters_issued: document.getElementById('iss-liters').value,
      meter_type: targetType === 'MACHINE' ? 'HOURS' : 'KM',
      prev_reading: document.getElementById('iss-prev').value,
      curr_reading: document.getElementById('iss-curr').value,
      issued_to_name: document.getElementById('iss-to').value,
      remarks: document.getElementById('iss-remarks').value
    };
    const res = await fetch('/api/diesel/issues.php', {
      method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (!data.success) { alert(data.error || 'Failed'); return; }
    document.getElementById('modal-issue').classList.add('hidden');
    e.target.reset();
    loadTankData();
  });

  document.getElementById('form-refill').addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = {
      purchase_date: document.getElementById('ref-date').value,
      bill_no: document.getElementById('ref-bill').value,
      liters_added: document.getElementById('ref-liters').value,
      rate_per_liter: document.getElementById('ref-rate').value,
      payment_mode: document.getElementById('ref-mode').value,
      post_to_cashbook: document.getElementById('ref-cashbook').checked
    };
    const res = await fetch('/api/diesel/tank.php', {
      method: 'POST', credentials: 'include', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (!data.success) { alert(data.error || 'Failed'); return; }
    document.getElementById('modal-refill').classList.add('hidden');
    e.target.reset();
    loadTankData();
  });

  loadMasters();
  loadTankData();
<\/script>`])), renderComponent($$result, "IndustrialLayout", $$IndustrialLayout, { "title": "Diesel & Theft Control | SBM Stone", "activeNav": "diesel" }, { "default": async ($$result2) => renderTemplate` ${maybeRenderHead()}<div class="space-y-6"> <!-- Header --> <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4"> <div> <h1 class="text-2xl font-bold text-slate-900">Diesel Tank &amp; Fuel Theft Control</h1> <p class="text-sm text-slate-500">Live in-house tank balance, vehicle/machine meter tracking, and anomaly detection.</p> </div> <div class="flex items-center gap-2.5"> <button id="btn-open-refill" type="button" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 shadow-sm">
+ Refill Tank
</button> <button id="btn-open-issue" type="button" class="rounded-xl bg-[#004799] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#00387a] shadow-sm">
+ Issue Diesel
</button> </div> </div> <!-- KPI Cards --> <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4"> <div class="rounded-2xl bg-white p-5 border border-slate-200 shadow-sm"> <div class="flex items-center justify-between"> <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Live Tank Balance</span> <span id="kpi-days-left" class="text-xs font-semibold px-2 py-0.5 rounded-full bg-blue-50 text-[#004799]">-- days</span> </div> <div id="kpi-tank-balance" class="mt-2 text-2xl font-bold text-slate-900">0.00 L</div> <div class="mt-3 h-2 w-full rounded-full bg-slate-100 overflow-hidden"> <div id="tank-gauge-bar" class="h-full bg-[#004799] transition-all duration-300" style="width: 50%"></div> </div> </div> <div class="rounded-2xl bg-white p-5 border border-slate-200 shadow-sm"> <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Today's Issued</span> <div id="kpi-today-issued" class="mt-2 text-2xl font-bold text-slate-900">0.00 L</div> <p id="kpi-avg-day" class="mt-1 text-xs text-slate-500">30d Avg: 0.00 L/day</p> </div> <div class="rounded-2xl bg-white p-5 border border-slate-200 shadow-sm"> <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">30-Day Fuel Spend</span> <div id="kpi-spend-30d" class="mt-2 text-2xl font-bold text-slate-900">₹0.00</div> <p class="mt-1 text-xs text-slate-500">Tank refills in last 30 days</p> </div> <div class="rounded-2xl bg-white p-5 border border-slate-200 shadow-sm"> <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Abnormal Usage Alerts</span> <div class="mt-2 flex items-center gap-2"> <span id="kpi-anomalies" class="text-2xl font-bold text-red-600">0</span> <span class="rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-semibold text-red-700">30d Anomalies</span> </div> <p class="mt-1 text-xs text-slate-500">Outside expected km/L or L/hr</p> </div> </div> <!-- Filter & Register --> <div class="rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden"> <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 px-5 py-4 border-b border-slate-100"> <h2 class="text-base font-bold text-slate-900">Diesel Issue Register</h2> <div class="flex items-center gap-2"> <select id="filter-target" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700"> <option value="">All Targets</option> <option value="VEHICLE">Vehicles Only</option> <option value="MACHINE">Machines Only</option> </select> <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-red-700 cursor-pointer"> <input id="filter-anomaly" type="checkbox" class="rounded border-slate-300 text-red-600">
Anomalies Only
</label> </div> </div> <div class="overflow-x-auto"> <table class="min-w-full divide-y divide-slate-200 text-sm"> <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500"> <tr> <th class="px-4 py-3 text-left">Date</th> <th class="px-4 py-3 text-left">Vehicle / Machine</th> <th class="px-4 py-3 text-right">Liters</th> <th class="px-4 py-3 text-right">Prev &rarr; Curr</th> <th class="px-4 py-3 text-right">Delta</th> <th class="px-4 py-3 text-right">Efficiency</th> <th class="px-4 py-3 text-left">Status</th> </tr> </thead> <tbody id="issues-tbody" class="divide-y divide-slate-100"> <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">Loading diesel register...</td></tr> </tbody> </table> </div> </div> <!-- Refill History --> <div class="rounded-2xl bg-white border border-slate-200 shadow-sm overflow-hidden"> <div class="px-5 py-4 border-b border-slate-100"> <h2 class="text-base font-bold text-slate-900">Tank Refill History</h2> </div> <div class="overflow-x-auto"> <table class="min-w-full divide-y divide-slate-200 text-sm"> <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500"> <tr> <th class="px-4 py-3 text-left">Date</th> <th class="px-4 py-3 text-left">Supplier / Bill</th> <th class="px-4 py-3 text-right">Liters</th> <th class="px-4 py-3 text-right">Rate/L</th> <th class="px-4 py-3 text-right">Total (₹)</th> <th class="px-4 py-3 text-left">Mode</th> </tr> </thead> <tbody id="purchases-tbody" class="divide-y divide-slate-100"> <tr><td colspan="6" class="px-4 py-6 text-center text-slate-400">Loading refills...</td></tr> </tbody> </table> </div> </div> </div>  <div id="modal-issue" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"> <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl"> <div class="flex items-center justify-between pb-3 border-b border-slate-100"> <h3 class="text-lg font-bold text-slate-900">Issue Diesel</h3> <button type="button" class="btn-close-modal text-slate-400 hover:text-slate-600 text-xl">&times;</button> </div> <form id="form-issue" class="mt-4 space-y-3"> <div class="grid grid-cols-2 gap-3"> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Target Type</label> <select id="iss-target-type" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> <option value="VEHICLE">Vehicle</option> <option value="MACHINE">Plant Machine / DG</option> </select> </div> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Select Vehicle / Machine</label> <select id="iss-target-id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></select> </div> </div> <div class="grid grid-cols-3 gap-3"> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Liters Issued</label> <input id="iss-liters" type="number" step="0.01" min="0.1" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Prev Reading</label> <input id="iss-prev" type="number" step="0.01" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-slate-50"> </div> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Curr Reading</label> <input id="iss-curr" type="number" step="0.01" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> </div> <div id="iss-preview" class="rounded-xl bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-700 hidden"></div> <div class="grid grid-cols-2 gap-3"> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Issued To (Driver/Operator)</label> <input id="iss-to" type="text" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Remarks</label> <input id="iss-remarks" type="text" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> </div> <div class="flex justify-end gap-2 pt-3"> <button type="button" class="btn-close-modal rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Cancel</button> <button type="submit" class="rounded-xl bg-[#004799] px-4 py-2 text-sm font-semibold text-white hover:bg-[#00387a]">Save Issue</button> </div> </form> </div> </div>  <div id="modal-refill" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"> <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl"> <div class="flex items-center justify-between pb-3 border-b border-slate-100"> <h3 class="text-lg font-bold text-slate-900">Refill Diesel Tank</h3> <button type="button" class="btn-close-modal text-slate-400 hover:text-slate-600 text-xl">&times;</button> </div> <form id="form-refill" class="mt-4 space-y-3"> <div class="grid grid-cols-2 gap-3"> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Purchase Date</label> <input id="ref-date" type="date" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Bill No</label> <input id="ref-bill" type="text" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> </div> <div class="grid grid-cols-2 gap-3"> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Liters Added</label> <input id="ref-liters" type="number" step="0.01" min="1" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Rate / Liter (₹)</label> <input id="ref-rate" type="number" step="0.01" min="1" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> </div> </div> <div class="grid grid-cols-2 gap-3"> <div> <label class="block text-xs font-semibold text-slate-600 mb-1">Payment Mode</label> <select id="ref-mode" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"> <option value="CREDIT">Credit</option> <option value="CASH">Cash</option> <option value="UPI">UPI</option> <option value="BANK_TRANSFER">Bank Transfer</option> </select> </div> <div class="flex items-end pb-2"> <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700"> <input id="ref-cashbook" type="checkbox" checked class="rounded border-slate-300">
Post Cash to Cashbook
</label> </div> </div> <div class="flex justify-end gap-2 pt-3"> <button type="button" class="btn-close-modal rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Cancel</button> <button type="submit" class="rounded-xl bg-[#004799] px-4 py-2 text-sm font-semibold text-white hover:bg-[#00387a]">Save Refill</button> </div> </form> </div> </div> ` }));
}, "C:/xampp/htdocs/SBM/frontend/src/pages/diesel/index.astro", void 0);

const $$file = "C:/xampp/htdocs/SBM/frontend/src/pages/diesel/index.astro";
const $$url = "/SBM/diesel";

const _page = /*#__PURE__*/Object.freeze(/*#__PURE__*/Object.defineProperty({
  __proto__: null,
  default: $$Index,
  file: $$file,
  url: $$url
}, Symbol.toStringTag, { value: 'Module' }));

const page = () => _page;

export { page };
