import{a as x,g as y}from"./api.ghXkpOjl.js";import"./url.BRmxfyip.js";const g=[{key:"weighbridge",label:"Weighbridge Operations",badge:"bg-sky-50 text-sky-700"},{key:"dispatch",label:"Sales Dispatch & Challans",badge:"bg-sky-50 text-sky-700"},{key:"production",label:"Crushing Shifts & Quarry",badge:"bg-teal-50 text-teal-700"},{key:"inventory",label:"Stockyard & Materials",badge:"bg-teal-50 text-teal-700"},{key:"invoicing",label:"GST Invoicing & GSTR-1",badge:"bg-indigo-50 text-indigo-700"},{key:"accounts",label:"Customer Dues & Cashbook",badge:"bg-indigo-50 text-indigo-700"},{key:"diesel_spares",label:"Diesel, Spares & Fleet",badge:"bg-cyan-50 text-cyan-700"},{key:"reports",label:"Reports & Exports",badge:"bg-indigo-50 text-indigo-700"},{key:"settings",label:"Plant & Admin Settings",badge:"bg-slate-100 text-slate-700"}];let l=[],r=1;function d(e){return String(e??"").replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;")}function p(e,t=!1){const n=document.getElementById("roles-alert");n&&(n.textContent=e,n.className=t?"rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-700":"rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800",n.classList.remove("hidden"))}function f(){const e=document.getElementById("roles-cards");e&&(e.innerHTML=l.map(t=>{const n=Number(t.id)===r,a=(t.permissions||[]).filter(o=>o.can_view).length;return`
          <button
            type="button"
            data-role-id="${t.id}"
            class="role-card-btn cursor-pointer text-left rounded-2xl border p-4 shadow-sm transition ${n?"border-[#004799] bg-blue-50/50 ring-2 ring-[#004799]/20":"border-slate-200 bg-white hover:border-slate-300"}"
          >
            <div class="flex items-center justify-between gap-2">
              <span class="text-xs font-bold ${n?"text-[#004799]":"text-slate-900"}">${d(t.role_name)}</span>
              <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600">${a}/${g.length}</span>
            </div>
            <p class="mt-1.5 text-[11px] text-slate-500 line-clamp-2">${d(t.description||"")}</p>
          </button>
        `}).join(""),e.querySelectorAll(".role-card-btn").forEach(t=>{t.addEventListener("click",()=>{r=Number(t.dataset.roleId||1),f(),h()})}))}function h(){const e=l.find(s=>Number(s.id)===r);if(!e)return;const t=Number(e.id)===1,n=document.getElementById("matrix-role-title"),a=document.getElementById("matrix-role-desc"),o=document.getElementById("matrix-readonly-pill"),c=document.getElementById("btn-save-perms");n&&(n.textContent=`${e.role_name} — Module Permissions`),a&&(a.textContent=e.description||""),o&&o.classList.toggle("hidden",!t),c&&c.classList.toggle("hidden",t);const m={};for(const s of e.permissions||[])s.module_name&&(m[s.module_name]=s);const u=document.getElementById("matrix-tbody");u&&(u.innerHTML=g.map(s=>{const v=m[s.key]||{},i=b=>{const _=t?!0:!!v[b];return`
            <td class="px-4 py-3 text-center">
              <input
                type="checkbox"
                data-mod="${s.key}"
                data-field="${b}"
                ${_?"checked":""}
                ${t?"disabled":""}
                class="perm-chk h-4 w-4 rounded border-slate-300 text-[#004799] focus:ring-[#004799] disabled:opacity-60"
              />
            </td>
          `};return`
          <tr class="hover:bg-slate-50/70">
            <td class="px-5 py-3">
              <div class="flex items-center gap-2">
                <span class="rounded-md px-2 py-0.5 text-[10px] font-bold uppercase ${s.badge}">${d(s.key)}</span>
                <span class="text-xs font-semibold text-slate-900">${d(s.label)}</span>
              </div>
            </td>
            ${i("can_view")}
            ${i("can_create")}
            ${i("can_edit")}
            ${i("can_delete")}
            ${i("can_approve")}
          </tr>
        `}).join(""))}async function k(){const e=await x("/api/settings/roles.php");if(!e?.success){p(y(e,"Only Owner can view or manage role permissions."),!0);return}l=Array.isArray(e.roles)?e.roles:[],l.length>0&&!l.some(t=>Number(t.id)===r)&&(r=Number(l[0].id)),f(),h()}document.getElementById("btn-save-perms")?.addEventListener("click",async()=>{if(r===1)return;const e=g.map(n=>{const a=o=>!!document.querySelector(`.perm-chk[data-mod="${n.key}"][data-field="${o}"]`)?.checked;return{module_name:n.key,can_view:a("can_view"),can_create:a("can_create"),can_edit:a("can_edit"),can_delete:a("can_delete"),can_approve:a("can_approve")}}),t=await x("/api/settings/permissions.php",{method:"POST",body:JSON.stringify({role_id:r,permissions:e})});if(!t?.success){p(y(t,"Failed to save permissions."),!0);return}p("Role permissions updated successfully."),await k()});k();
