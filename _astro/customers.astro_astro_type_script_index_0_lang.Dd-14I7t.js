import{a as l,g as i}from"./api.ghXkpOjl.js";import{r as p}from"./photoUpload.HS1EmjLA.js";import"./url.BRmxfyip.js";const r=document.getElementById("cust-tbody"),x=document.getElementById("cust-count-badge"),n=document.getElementById("cust-alert"),b=e=>`₹${Number(e||0).toLocaleString("en-IN",{minimumFractionDigits:2,maximumFractionDigits:2})}`;function m(e,s=!1){n.textContent=e,n.className=s?"rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700":"rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700",n.classList.remove("hidden")}async function d(){const e=encodeURIComponent(document.getElementById("cust-search").value.trim()),s=await l(`/masters/customers.php?q=${e}`);if(!s.success){r.innerHTML=`<tr><td colspan="6" class="px-4 py-8 text-center text-red-600">${i(s,"Failed to load customers.")}</td></tr>`;return}const o=s.customers||[];if(x.textContent=`${o.length} Active Customer${o.length===1?"":"s"}`,o.length===0){r.innerHTML='<tr><td colspan="6" class="px-4 py-10 text-center text-slate-400">No customers found. <a href="/masters/customers/new" class="font-semibold text-[#0066CC] hover:underline">Add your first customer</a>.</td></tr>';return}r.innerHTML=o.map(t=>`
          <tr class="hover:bg-slate-50/70">
            <td class="px-4 py-3.5">
              <div class="flex items-center gap-3">
                ${p(t.photo_path,t.customer_name)}
                <div>
                  <p class="font-semibold text-slate-900">${t.customer_name}</p>
                  <p class="text-xs text-slate-500">${t.contact_person||"No contact person"}${t.email?` · ${t.email}`:""}</p>
                </div>
              </div>
            </td>
            <td class="px-4 py-3.5">
              <p class="font-mono-num text-xs font-semibold text-slate-800">${t.mobile}</p>
              <p class="font-mono-num text-[11px] text-slate-500">WA: ${t.whatsapp_number||t.mobile} ${Number(t.whatsapp_opt_in)?"✓":"(Opted out)"}</p>
            </td>
            <td class="px-4 py-3.5 text-xs">
              <p class="font-mono-num font-medium text-slate-800">${t.gstin||"Unregistered"}</p>
              <p class="text-slate-500">${t.payment_terms||"15 Days"}</p>
            </td>
            <td class="px-4 py-3.5 text-right font-mono-num font-semibold text-slate-800">${b(t.credit_limit)}</td>
            <td class="px-4 py-3.5 text-center">
              <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 font-mono-num text-xs font-semibold text-slate-700">${t.sites_count??0}</span>
            </td>
            <td class="px-4 py-3.5 text-right">
              <div class="flex justify-end gap-1.5">
                <a href="/SBM/accounts/ledger?id=${t.id}" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-[#004799] hover:bg-slate-50">Khata</a>
                <a href="/masters/customers/new?id=${t.id}" class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">Edit</a>
                <button type="button" data-del-id="${t.id}" class="btn-del-cust cursor-pointer rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100">Archive</button>
              </div>
            </td>
          </tr>
        `).join(""),document.querySelectorAll(".btn-del-cust").forEach(t=>t.addEventListener("click",async()=>{const u=Number(t.dataset.delId);if(!confirm("Archive this customer?"))return;const a=await l("/masters/customers.php",{method:"DELETE",body:JSON.stringify({id:u})});a.success?(m("Customer archived."),d()):m(i(a,"Failed to archive customer."),!0)}))}let c;document.getElementById("cust-search")?.addEventListener("input",()=>{window.clearTimeout(c),c=window.setTimeout(d,250)});d();
