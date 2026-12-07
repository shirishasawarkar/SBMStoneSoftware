import{a as y}from"./authSession.DVTQiB60.js";import{o as g,s as f,r as v}from"./erpPage.Co8yDJu5.js";import{s as A}from"./Snackbar.D8KaqL_s.js";import"./url.BRmxfyip.js";const a=document.getElementById("att_date");a&&!a.value&&(a.value=new Date().toISOString().slice(0,10));const n=document.getElementById("att-mark-tbody"),m=document.getElementById("att-log-tbody");async function u(){if(!(!n||!m))try{const[r,o]=await Promise.all([y.get("/v1/employees?active=1&per_page=100"),y.get(`/v1/attendance?date=${encodeURIComponent(a?.value??"")}&per_page=100`)]),s=Array.isArray(r.data)?r.data:[],l=Array.isArray(o.data)?o.data:[],t=new Map;for(const e of l)t.set(Number(e.employee_id),e);if(n.innerHTML="",s.length===0)n.innerHTML='<tr><td colspan="6" class="md-table__empty">No active employees in this plant.</td></tr>';else for(const e of s){const p=Number(e.id),i=t.get(p),c=document.createElement("tr");c.dataset.employeeId=String(p);const d=String(i?.status??"PRESENT"),E=String(i?.overtime_hours??"0.00"),S=String(i?.remarks??"");c.innerHTML=`
            <td>${String(e.employee_code??"")}</td>
            <td>${String(e.full_name??"")}</td>
            <td>${String(e.category??"")}</td>
            <td>
              <select class="md-native-input att-status" aria-label="Status for ${String(e.full_name??"")}">
                <option value="PRESENT"${d==="PRESENT"?" selected":""}>PRESENT</option>
                <option value="HALF_DAY"${d==="HALF_DAY"?" selected":""}>HALF_DAY</option>
                <option value="ABSENT"${d==="ABSENT"?" selected":""}>ABSENT</option>
                <option value="LEAVE"${d==="LEAVE"?" selected":""}>LEAVE</option>
              </select>
            </td>
            <td><input class="md-native-input att-ot" type="number" step="0.25" min="0" value="${E}" style="max-width:6rem;" /></td>
            <td><input class="md-native-input att-rem" type="text" value="${S}" placeholder="Optional note" /></td>
          `,n.appendChild(c)}v(m,l,[{key:"attendance_date"},{key:"employee_code"},{key:"full_name"},{key:"status"},{key:"overtime_hours",numeric:!0},{key:"remarks"}],"No attendance saved for selected date yet.")}catch{v(m,[],[{key:"id"}],"Unable to load attendance.")}}g(u);a?.addEventListener("change",u);document.getElementById("bulk-att-form")?.addEventListener("submit",async r=>{if(r.preventDefault(),!n||!a)return;const o=Array.from(n.querySelectorAll("tr[data-employee-id]"));if(o.length===0){A("No employees to save attendance for.","info");return}const s=o.map(t=>({employee_id:Number(t.dataset.employeeId),status:t.querySelector(".att-status")?.value??"PRESENT",overtime_hours:t.querySelector(".att-ot")?.value||"0.00",remarks:t.querySelector(".att-rem")?.value||null}));await f("POST","/v1/attendance/bulk",{attendance_date:a.value,records:s},"Daily attendance saved.")&&await u()});
