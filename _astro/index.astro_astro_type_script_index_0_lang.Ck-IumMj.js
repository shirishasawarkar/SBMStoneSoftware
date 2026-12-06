let y=[],v=null;document.getElementById("pIssueDate").value=new Date().toISOString().slice(0,10);async function b(){const n=await(await fetch("/api/masters/materials.php")).json();if(n.success&&Array.isArray(n.materials)){const s=document.getElementById("pMaterial");n.materials.forEach(l=>{const d=document.createElement("option");d.value=String(l.id),d.textContent=l.material_name,s.appendChild(d)})}}async function u(){const n=await(await fetch("/api/royalty/permits.php")).json();if(!n.success)return;const s=n.permits||[],l=document.getElementById("permitsGrid"),d=document.getElementById("passPermitFilter"),r=document.getElementById("tpPermit");if(d.innerHTML='<option value="">All Permits</option>',r.innerHTML="",s.length===0){l.innerHTML='<div class="col-span-full bg-white rounded-2xl border border-slate-200 p-6 text-center text-slate-400">No royalty permits added yet. Click "+ Add Permit" to get started.</div>';return}l.innerHTML=s.map(e=>{const c=Math.min(100,Number(e.used_percent||0)),t=e.status==="EXPIRED"||e.status==="EXHAUSTED"?"bg-rose-500":e.is_low_quota?"bg-amber-500":"bg-blue-600",o=e.status!=="ACTIVE"?`<span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">${e.status}</span>`:e.is_low_quota||e.is_expiring?`<span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">${e.is_low_quota?"Low Quota":"Expiring Soon"}</span>`:'<span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">ACTIVE</span>',m=document.createElement("option");if(m.value=String(e.id),m.textContent=e.permit_no,d.appendChild(m),e.status==="ACTIVE"){const i=document.createElement("option");i.value=String(e.id),i.textContent=`${e.permit_no} (Rem: ${Number(e.remaining_qty_mt).toFixed(1)} MT)`,r.appendChild(i)}return`
          <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3">
            <div class="flex items-start justify-between gap-2">
              <div>
                <div class="font-bold text-slate-900">${e.permit_no}</div>
                <div class="text-xs text-slate-500">${e.material_name} · Valid till ${e.valid_until}</div>
              </div>
              ${o}
            </div>
            <div>
              <div class="flex justify-between text-xs font-medium text-slate-600 mb-1">
                <span>Used: ${Number(e.used_qty_mt).toFixed(2)} MT</span>
                <span>Approved: ${Number(e.approved_qty_mt).toFixed(2)} MT</span>
              </div>
              <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                <div class="${t} h-full rounded-full transition-all" style="width: ${c}%"></div>
              </div>
            </div>
            <div class="flex justify-between items-center pt-1 border-t border-slate-100 text-xs">
              <span class="text-slate-500">Remaining Quota</span>
              <span class="font-bold text-slate-900 text-sm">${Number(e.remaining_qty_mt).toFixed(3)} MT</span>
            </div>
          </div>
        `}).join("")}async function p(){const a=new URLSearchParams({include_unlinked:"1"}),n=document.getElementById("passSearch").value.trim(),s=document.getElementById("passPermitFilter").value;n&&a.set("search",n),s&&a.set("permit_id",s);const d=await(await fetch("/api/royalty/passes.php?"+a.toString())).json();if(!d.success)return;y=d.unlinked_challans||[];const r=document.getElementById("tpDc");r.innerHTML='<option value="">-- Manual Entry (No DC) --</option>',y.forEach(t=>{const o=document.createElement("option");o.value=String(t.id),o.textContent=`${t.dc_no} · ${t.vehicle_number} · ${t.customer_name} (${Number(t.net_weight_mt).toFixed(2)} MT)`,r.appendChild(o)});const e=document.getElementById("passesTbody"),c=d.passes||[];if(c.length===0){e.innerHTML='<tr><td colspan="9" class="py-8 text-center text-slate-400">No transit passes found.</td></tr>';return}e.innerHTML=c.map(t=>`
        <tr class="hover:bg-slate-50/70">
          <td class="py-3 px-4 font-semibold text-slate-900">${t.pass_no}</td>
          <td class="py-3 px-4 text-xs text-slate-600">${(t.pass_date||"").slice(0,16)}</td>
          <td class="py-3 px-4 text-xs font-medium text-slate-700">${t.permit_no}</td>
          <td class="py-3 px-4">
            <div class="font-medium text-slate-800">${t.vehicle_number}</div>
            ${t.dc_no?`<div class="text-[11px] text-blue-600">${t.dc_no}</div>`:""}
          </td>
          <td class="py-3 px-4 text-xs text-slate-600">
            <div>${t.customer_name||"-"}</div>
            <div class="text-slate-400">${t.destination||""}</div>
          </td>
          <td class="py-3 px-4 text-right font-semibold">${Number(t.qty_mt).toFixed(3)}</td>
          <td class="py-3 px-4 text-right">₹${Number(t.royalty_amount||0).toFixed(2)}</td>
          <td class="py-3 px-4">
            <span class="px-2 py-0.5 rounded-full text-xs font-semibold ${t.status==="ISSUED"?"bg-emerald-50 text-emerald-700":"bg-rose-50 text-rose-700"}">${t.status}</span>
          </td>
          <td class="py-3 px-4 text-right">
            ${t.status==="ISSUED"?`<button data-cancel-id="${t.id}" class="btn-cancel-pass px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold">Cancel</button>`:""}
          </td>
        </tr>
      `).join(""),e.querySelectorAll(".btn-cancel-pass").forEach(t=>{t.addEventListener("click",async()=>{if(!confirm("Cancel this transit pass and restore permit quota?"))return;const o=Number(t.dataset.cancelId),i=await(await fetch("/api/royalty/passes.php",{method:"DELETE",headers:{"Content-Type":"application/json"},body:JSON.stringify({id:o})})).json();i.success?(u(),p()):alert(i.error||"Failed to cancel pass")})})}document.getElementById("tpDc")?.addEventListener("change",a=>{const n=Number(a.target.value),s=y.find(l=>Number(l.id)===n);s?(document.getElementById("tpVehicle").value=s.vehicle_number||"",document.getElementById("tpQty").value=String(s.net_weight_mt||""),document.getElementById("tpDest").value=s.site_name||"",v=Number(s.customer_id)):v=null});document.getElementById("btnOpenPermitModal")?.addEventListener("click",()=>document.getElementById("permitModal")?.classList.remove("hidden"));document.getElementById("btnClosePermitModal")?.addEventListener("click",()=>document.getElementById("permitModal")?.classList.add("hidden"));document.getElementById("btnOpenPassModal")?.addEventListener("click",()=>document.getElementById("passModal")?.classList.remove("hidden"));document.getElementById("btnClosePassModal")?.addEventListener("click",()=>document.getElementById("passModal")?.classList.add("hidden"));document.getElementById("btnSavePermit")?.addEventListener("click",async()=>{const a={permit_no:document.getElementById("pNo").value,issue_date:document.getElementById("pIssueDate").value,valid_until:document.getElementById("pValidUntil").value,approved_qty_mt:Number(document.getElementById("pApprovedQty").value||0),fee_paid:Number(document.getElementById("pFeePaid").value||0),material_id:document.getElementById("pMaterial").value||null,remarks:document.getElementById("pRemarks").value},s=await(await fetch("/api/royalty/permits.php",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(a)})).json();s.success?(document.getElementById("permitModal")?.classList.add("hidden"),u()):alert(s.error||"Failed to save permit")});document.getElementById("btnSavePass")?.addEventListener("click",async()=>{const a={permit_id:Number(document.getElementById("tpPermit").value),dc_id:Number(document.getElementById("tpDc").value)||null,customer_id:v,pass_no:document.getElementById("tpNo").value,vehicle_number:document.getElementById("tpVehicle").value,qty_mt:Number(document.getElementById("tpQty").value||0),royalty_amount:Number(document.getElementById("tpAmount").value||0),destination:document.getElementById("tpDest").value},s=await(await fetch("/api/royalty/passes.php",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(a)})).json();s.success?(document.getElementById("passModal")?.classList.add("hidden"),u(),p()):alert(s.error||"Failed to issue transit pass")});document.getElementById("btnFilterPasses")?.addEventListener("click",p);b();u();p();
