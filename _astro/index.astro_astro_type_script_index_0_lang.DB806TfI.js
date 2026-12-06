import{e as w,d as $}from"./whatsapp.BznlHLCw.js";const e=n=>"₹"+Number(n||0).toLocaleString("en-IN",{minimumFractionDigits:2,maximumFractionDigits:2});let h={};async function B(){const a=await(await fetch("/api/masters/customers.php")).json();if(a.success&&Array.isArray(a.customers)){const l=document.getElementById("filterCustomer");a.customers.forEach(o=>{const i=document.createElement("option");i.value=String(o.id),i.textContent=o.customer_name,l.appendChild(i)})}}async function x(){const n=new URLSearchParams,a=document.getElementById("filterFrom").value,l=document.getElementById("filterTo").value,o=document.getElementById("filterCustomer").value,i=document.getElementById("filterStatus").value;a&&n.set("from",a),l&&n.set("to",l),o&&n.set("customer_id",o),i&&n.set("status",i);const m=await(await fetch("/api/invoicing/invoices.php?"+n.toString())).json();if(!m.success)return;const d=m.kpis||{};document.getElementById("kpiMonthInvoiced").textContent=e(d.month_invoiced||0),document.getElementById("kpiMonthCount").textContent=`${d.month_count||0} invoices issued`,document.getElementById("kpiTotalGst").textContent=e(d.total_gst||0),document.getElementById("kpiUnbilledValue").textContent=e(d.unbilled_value||0),document.getElementById("kpiUnbilledCount").textContent=`${d.unbilled_count||0} dispatched DCs pending`,document.getElementById("kpiCancelledCount").textContent=String(d.cancelled_count||0);const u=document.getElementById("invoicesTbody"),v=m.invoices||[];if(v.length===0){u.innerHTML='<tr><td colspan="9" class="py-8 text-center text-slate-400">No GST invoices found.</td></tr>';return}u.innerHTML=v.map(t=>{const s=Number(t.cgst_amount||0)+Number(t.sgst_amount||0)+Number(t.igst_amount||0),r=t.status==="ISSUED"?'<span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">ISSUED</span>':'<span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">CANCELLED</span>';return`
          <tr class="hover:bg-slate-50/70">
            <td class="py-3 px-3 font-semibold text-slate-900">
              ${t.invoice_no}
              ${t.eway_bill_no?`<div class="text-[11px] text-slate-500">eWB: ${t.eway_bill_no}</div>`:""}
            </td>
            <td class="py-3 px-3 text-slate-600">${t.invoice_date}</td>
            <td class="py-3 px-3">
              <div class="font-medium text-slate-800">${t.customer_name}</div>
              <div class="text-[11px] text-slate-500">${t.customer_gstin||"Unregistered (B2C)"}</div>
            </td>
            <td class="py-3 px-3 text-xs text-slate-600">${t.supply_type==="INTER_STATE"?"IGST":"CGST+SGST"}</td>
            <td class="py-3 px-3 text-right font-medium">${e(t.taxable_value)}</td>
            <td class="py-3 px-3 text-right text-slate-600">${e(s)}</td>
            <td class="py-3 px-3 text-right font-bold text-slate-900">${e(t.grand_total)}</td>
            <td class="py-3 px-3">${r}</td>
            <td class="py-3 px-3 text-right space-x-1 whitespace-nowrap">
              <a href="/SBM/invoicing/print?id=${t.id}" target="_blank" class="inline-block px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">Print PDF</a>
              ${t.status==="ISSUED"?`
                <button data-wa='${JSON.stringify(t).replace(/'/g,"&apos;")}' class="btn-wa px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-semibold">WhatsApp</button>
                <button data-eway-id="${t.id}" data-eway-no="${t.eway_bill_no||""}" class="btn-eway px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold">e-Way</button>
                <button data-cancel-id="${t.id}" data-inv-no="${t.invoice_no}" class="btn-cancel px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold">Cancel</button>
              `:""}
            </td>
          </tr>
        `}).join(""),u.querySelectorAll(".btn-wa").forEach(t=>{t.addEventListener("click",()=>{const s=JSON.parse(t.dataset.wa||"{}"),r=s.customer_whatsapp||s.customer_phone||"";if(!r){alert("Customer WhatsApp/phone number not found.");return}const p=Number(s.cgst_amount||0)+Number(s.sgst_amount||0)+Number(s.igst_amount||0),f=w({customerName:s.customer_name,invoiceNo:s.invoice_no,invoiceDate:s.invoice_date,dueDate:s.due_date,billingPeriodFrom:s.billing_period_from,billingPeriodTo:s.billing_period_to,taxableValue:Number(s.taxable_value||0),gstAmount:p,grandTotal:Number(s.grand_total||0),business:h});try{window.open($(r,f),"_blank")}catch(b){alert(b.message)}})}),u.querySelectorAll(".btn-eway").forEach(t=>{t.addEventListener("click",()=>{document.getElementById("ewayInvId").value=t.dataset.ewayId||"",document.getElementById("ewayNo").value=t.dataset.ewayNo||"",document.getElementById("ewayModal")?.classList.remove("hidden")})}),u.querySelectorAll(".btn-cancel").forEach(t=>{t.addEventListener("click",async()=>{const s=t.dataset.cancelId,r=t.dataset.invNo,p=prompt(`Enter cancellation reason for ${r}:`);if(!p)return;const b=await(await fetch("/api/invoicing/invoices.php",{method:"DELETE",headers:{"Content-Type":"application/json"},body:JSON.stringify({id:Number(s),cancel_reason:p})})).json();b.success?x():alert(b.error||"Failed to cancel invoice")})})}async function _(){const n=document.getElementById("gstrMonth").value||new Date().toISOString().slice(0,7);document.getElementById("btnExportCsv").href=`/api/invoicing/gst-summary.php?month=${n}&export=csv`;const l=await(await fetch(`/api/invoicing/gst-summary.php?month=${n}`)).json();if(!l.success)return;const o=l.totals;document.getElementById("gstrTotals").innerHTML=`
        <div class="bg-slate-50 p-3 rounded-xl border border-slate-200"><div class="text-xs text-slate-500">Invoices</div><div class="text-lg font-bold">${o.invoice_count} (${o.b2b_count} B2B)</div></div>
        <div class="bg-slate-50 p-3 rounded-xl border border-slate-200"><div class="text-xs text-slate-500">Taxable</div><div class="text-lg font-bold">${e(o.taxable_value)}</div></div>
        <div class="bg-slate-50 p-3 rounded-xl border border-slate-200"><div class="text-xs text-slate-500">CGST</div><div class="text-lg font-bold">${e(o.cgst_amount)}</div></div>
        <div class="bg-slate-50 p-3 rounded-xl border border-slate-200"><div class="text-xs text-slate-500">SGST</div><div class="text-lg font-bold">${e(o.sgst_amount)}</div></div>
        <div class="bg-slate-50 p-3 rounded-xl border border-slate-200"><div class="text-xs text-slate-500">IGST</div><div class="text-lg font-bold">${e(o.igst_amount)}</div></div>
      `,document.getElementById("hsnTbody").innerHTML=(l.hsn_summary||[]).map(c=>`
        <tr>
          <td class="py-2 px-3 font-semibold">${c.hsn_code}</td>
          <td class="py-2 px-3">${c.billing_unit}</td>
          <td class="py-2 px-3 text-right">${Number(c.total_qty).toFixed(3)}</td>
          <td class="py-2 px-3 text-right">${e(c.taxable_value)}</td>
          <td class="py-2 px-3 text-right">${e(c.cgst_amount)}</td>
          <td class="py-2 px-3 text-right">${e(c.sgst_amount)}</td>
          <td class="py-2 px-3 text-right">${e(c.igst_amount)}</td>
          <td class="py-2 px-3 text-right font-semibold">${e(c.total_tax)}</td>
        </tr>
      `).join("")||'<tr><td colspan="8" class="py-4 text-center text-slate-400">No HSN data</td></tr>';const i=(c,m)=>c.map(d=>`
        <tr>
          <td class="py-2 px-3 font-semibold">${d.invoice_no}</td>
          <td class="py-2 px-3">${d.customer_name}${m?`<div class="text-[10px] text-slate-500">${d.customer_gstin}</div>`:""}</td>
          <td class="py-2 px-3 text-right">${e(d.taxable_value)}</td>
          <td class="py-2 px-3 text-right">${e(d.total_tax)}</td>
          <td class="py-2 px-3 text-right font-semibold">${e(d.grand_total)}</td>
        </tr>
      `).join("")||'<tr><td colspan="5" class="py-4 text-center text-slate-400">No invoices</td></tr>';document.getElementById("b2bTbody").innerHTML=i(l.b2b||[],!0),document.getElementById("b2cTbody").innerHTML=i(l.b2c||[],!1)}const g=document.getElementById("tabInvoices"),y=document.getElementById("tabGstr1"),E=document.getElementById("panelInvoices"),I=document.getElementById("panelGstr1");g.addEventListener("click",()=>{g.className="pb-3 text-sm font-semibold border-b-2 border-blue-600 text-blue-600",y.className="pb-3 text-sm font-semibold border-b-2 border-transparent text-slate-500 hover:text-slate-800",E.classList.remove("hidden"),I.classList.add("hidden")});y.addEventListener("click",()=>{y.className="pb-3 text-sm font-semibold border-b-2 border-blue-600 text-blue-600",g.className="pb-3 text-sm font-semibold border-b-2 border-transparent text-slate-500 hover:text-slate-800",I.classList.remove("hidden"),E.classList.add("hidden"),_()});document.getElementById("btnApplyFilters")?.addEventListener("click",x);document.getElementById("btnLoadGstr1")?.addEventListener("click",_);document.getElementById("btnCloseEway")?.addEventListener("click",()=>document.getElementById("ewayModal")?.classList.add("hidden"));document.getElementById("btnSaveEway")?.addEventListener("click",async()=>{const n=Number(document.getElementById("ewayInvId").value),a=document.getElementById("ewayNo").value,l=document.getElementById("ewayValidUntil").value,i=await(await fetch("/api/invoicing/invoices.php",{method:"PUT",headers:{"Content-Type":"application/json"},body:JSON.stringify({id:n,eway_bill_no:a,eway_valid_until:l})})).json();i.success?(document.getElementById("ewayModal")?.classList.add("hidden"),x()):alert(i.error||"Failed to update e-Way Bill")});(async()=>{document.getElementById("gstrMonth").value=new Date().toISOString().slice(0,7);const a=await(await fetch("/api/settings/dashboard-summary.php")).json();a.success&&a.business&&(h=a.business),await B(),await x()})();
