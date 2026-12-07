import{a as i,g as c}from"./api.ghXkpOjl.js";import{a as u}from"./photoUpload.HS1EmjLA.js";import"./url.BRmxfyip.js";const a=document.getElementById("veh-tbody"),b=document.getElementById("veh-count-badge"),o=document.getElementById("veh-alert");let x="";function p(t,s=!1){o.textContent=t,o.className=s?"rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700":"rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700",o.classList.remove("hidden")}function f(t){const s=[{label:"RC",date:t.rc_expiry},{label:"Ins",date:t.insurance_expiry},{label:"Fit",date:t.fitness_expiry},{label:"Permit",date:t.permit_expiry}].filter(l=>!!l.date);if(s.length===0)return'<span class="text-xs text-slate-400">Not set</span>';s.sort((l,h)=>String(l.date).localeCompare(String(h.date)));const r=s[0],e=t.expiry_status||"VALID";return`<span class="inline-flex rounded-full px-2.5 py-0.5 font-mono-num text-xs font-semibold ${e==="EXPIRED"?"bg-rose-100 text-rose-700":e==="EXPIRING_SOON"?"bg-amber-100 text-amber-800":"bg-emerald-50 text-emerald-700"}">${r.label}: ${r.date} (${e.replace("_"," ")})</span>`}async function n(){const t=encodeURIComponent(document.getElementById("veh-search").value.trim()),s=await i(`/masters/vehicles.php?ownership_type=${encodeURIComponent(x)}&q=${t}`);if(!s.success){a.innerHTML=`<tr><td colspan="6" class="px-4 py-8 text-center text-red-600">${c(s,"Failed to load vehicles.")}</td></tr>`;return}const r=s.vehicles||[];if(b.textContent=`${r.length} Registered Vehicle${r.length===1?"":"s"}`,r.length===0){a.innerHTML='<tr><td colspan="6" class="px-4 py-10 text-center text-slate-400">No vehicles registered. <a href="/masters/vehicles/new" class="font-semibold text-[#0066CC] hover:underline">Add your first vehicle</a>.</td></tr>';return}a.innerHTML=r.map(e=>`
          <tr class="hover:bg-slate-50/70">
            <td class="px-4 py-3.5">
              <div class="flex items-center gap-3">
                ${u(e.photo_path,e.registration_no)}
                <div>
                  <p class="font-mono-num font-bold text-slate-900">${e.registration_no}</p>
                  <p class="text-xs text-slate-500">${e.vehicle_type}</p>
                </div>
              </div>
            </td>
            <td class="px-4 py-3.5 text-xs">
              <span class="inline-flex rounded-full bg-blue-50 px-2.5 py-0.5 font-semibold text-[#004799]">${e.ownership_type}</span>
              ${e.linked_customer_name?`<p class="mt-1 text-slate-500">${e.linked_customer_name}</p>`:""}
              ${e.transporter_name?`<p class="mt-1 text-slate-500">${e.transporter_name}</p>`:""}
            </td>
            <td class="px-4 py-3.5 text-right font-mono-num text-xs">
              <p class="font-semibold text-slate-900">Tare: ${Number(e.tare_weight_mt||0).toFixed(3)} MT</p>
              <p class="text-slate-500">Cap: ${Number(e.load_capacity_mt||0).toFixed(3)} MT</p>
            </td>
            <td class="px-4 py-3.5 text-xs">
              <p class="font-medium text-slate-800">${e.driver_name||"-"}</p>
              <p class="font-mono-num text-slate-500">${e.driver_mobile||""}</p>
            </td>
            <td class="px-4 py-3.5">${f(e)}</td>
            <td class="px-4 py-3.5 text-right">
              <div class="flex justify-end gap-1.5">
                <a href="/masters/vehicles/new?id=${e.id}" class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">Edit</a>
                <button type="button" data-del-veh="${e.id}" class="btn-del-veh cursor-pointer rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100">Archive</button>
              </div>
            </td>
          </tr>
        `).join(""),document.querySelectorAll(".btn-del-veh").forEach(e=>e.addEventListener("click",async()=>{const d=Number(e.dataset.delVeh);if(!confirm("Archive this vehicle?"))return;const l=await i("/masters/vehicles.php",{method:"DELETE",body:JSON.stringify({id:d})});l.success?(p("Vehicle archived."),n()):p(c(l,"Failed to archive vehicle."),!0)}))}document.querySelectorAll(".veh-tab").forEach(t=>{t.addEventListener("click",()=>{x=t.dataset.ownerFilter||"",document.querySelectorAll(".veh-tab").forEach(s=>{s.className=s===t?"veh-tab cursor-pointer rounded-lg px-3.5 py-1.5 text-xs font-semibold bg-[#004799] text-white shadow-sm":"veh-tab cursor-pointer rounded-lg px-3.5 py-1.5 text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200"}),n()})});let m;document.getElementById("veh-search")?.addEventListener("input",()=>{window.clearTimeout(m),m=window.setTimeout(n,250)});n();
