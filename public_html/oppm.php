<?php require __DIR__.'/lib.php'; if(!hv_config()){header('Location: setup.php');exit;} ?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>OPPM dự án — Hộp việc</title>
<link rel="icon" type="image/svg+xml" href="favicon.svg?v=20261008-logo"><link rel="icon" type="image/x-icon" sizes="16x16 32x32 48x48" href="favicon.ico?v=20261008-logo"><link rel="apple-touch-icon" sizes="180x180" href="img/apple-touch-icon.png?v=20261008-logo">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Source+Serif+4:opsz,wght@8..60,600&family=Be+Vietnam+Pro:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&display=swap">
<style>
/* Trang OPPM (One Page Project Manager): một ma trận cho mỗi dự án Hộp việc.
   Dòng = công việc; cột trái = mục tiêu; giữa = lịch tuần; phải = người phụ trách A/B/C và trạng thái. */
:root{
  --bg:#f3f4f2; --panel:#ffffff; --panel-2:#e9ebe7; --fg:#1b1f1d; --muted:#5f6764; --line:#d6dad5;
  --accent:#0f766e; --accent-ink:#ffffff; --warn:#b7791f; --bad:#b42318; --good:#1f7a3e; --now:#0f766e1f; --skip:#5f676414;
  --font-ui:"Be Vietnam Pro",system-ui,"Segoe UI",sans-serif; --font-title:"Source Serif 4",Georgia,serif; --font-num:"JetBrains Mono",ui-monospace,Consolas,monospace;
  --r:8px;
}
@media (prefers-color-scheme: dark){:root{
  --bg:#141716; --panel:#1d2120; --panel-2:#262b29; --fg:#e8eae7; --muted:#9aa39f; --line:#343a37;
  --accent:#2dd4bf; --accent-ink:#06211e; --warn:#f3b24a; --bad:#f87171; --good:#4ade80; --now:#2dd4bf1f; --skip:#9aa39f14;
  color-scheme:dark}}
*{box-sizing:border-box}
body{background:var(--bg);color:var(--fg);font-family:var(--font-ui);font-size:14px;line-height:1.45;padding-inline:16px;padding-block:12px 40px;margin:0 auto;max-width:1600px}
h1,h2{margin:0;font-weight:600;text-wrap:balance}
h1{font-family:var(--font-title);font-size:22px}
h2{font-size:15px}
.num{font-family:var(--font-num);font-variant-numeric:tabular-nums}
.hint{font-size:12px;color:var(--muted)}
button,select,input,textarea{font:inherit;color:inherit}
button{cursor:pointer;border:1px solid var(--line);background:var(--panel);border-radius:var(--r);padding:6px 10px}
button.primary{background:var(--accent);color:var(--accent-ink);border-color:transparent;font-weight:600}
button.ghost{background:transparent;border-color:transparent;color:var(--muted)}
button:disabled{opacity:.5;cursor:default}
select,input,textarea{background:var(--panel);border:1px solid var(--line);border-radius:var(--r);padding:6px 8px;min-width:0}
:focus-visible{outline:2px solid var(--accent);outline-offset:2px}
header{display:flex;flex-wrap:wrap;align-items:center;gap:10px 16px;padding-block:4px 12px;border-bottom:1px solid var(--line)}
.brand{display:flex;align-items:center;gap:10px;text-decoration:none;color:inherit}
.brand img{width:40px;height:40px;flex:none;background:#fff;border-radius:8px;padding:2px}
header .spacer{flex:1}
header select{max-width:min(520px,100%)}
.tools{display:flex;flex-wrap:wrap;gap:6px}
.head{display:grid;gap:4px;margin-block:14px 10px}
.strip{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px}
.chip{display:inline-flex;align-items:center;gap:6px;border:1px solid var(--line);background:var(--panel);border-radius:999px;padding:2px 10px;font-size:12px;white-space:nowrap}
.chip b{width:8px;height:8px;border-radius:50%;background:var(--c,var(--muted))}
.st-xong{--c:var(--good)} .st-chan,.st-tre{--c:var(--bad)} .st-den-han{--c:var(--warn)} .st-dang{--c:var(--accent)} .st-chua{--c:var(--muted)}
.wrap{overflow:auto;border:1px solid var(--line);border-radius:var(--r);background:var(--panel)}
table.m{border-collapse:separate;border-spacing:0;width:max-content;min-width:100%}
.m th,.m td{border-bottom:1px solid var(--line);border-right:1px solid var(--line);padding:4px 6px;text-align:center;vertical-align:middle}
.m thead th{background:var(--panel-2);font-weight:600;font-size:12px;position:sticky;top:0;z-index:2}
.m .grp{font-size:11px;letter-spacing:.06em;text-transform:uppercase;color:var(--muted)}
.m .vert{writing-mode:vertical-rl;transform:rotate(180deg);white-space:nowrap;font-size:12px;padding:6px 2px}
.m .c-no{width:34px;position:sticky;left:0;background:var(--panel);z-index:1}
.m .c-title{min-width:260px;max-width:380px;text-align:left;position:sticky;left:34px;background:var(--panel);z-index:1;border-left:4px solid var(--c,transparent)}
.m thead .c-no,.m thead .c-title{z-index:3;background:var(--panel-2)}
.m .c-obj{width:30px}
.m .c-wk{width:46px;font-size:16px;line-height:1}
.m .c-wk small{display:block;font-size:10px;line-height:1.1;color:var(--muted);font-family:var(--font-num)}
.m .c-own{width:30px;font-weight:700;font-family:var(--font-num)}
.m .c-st{min-width:120px;text-align:left}
.m .c-hv{min-width:70px}
.m .now{background:var(--now)}
.m .skip{background-image:repeating-linear-gradient(135deg,var(--skip) 0 6px,transparent 6px 12px)}
.m td.c-wk .dot{color:var(--c,var(--accent))}
.m td.c-wk .ms{color:var(--bad)}
.m .own-A{color:var(--accent)} .m .own-B{color:var(--fg)} .m .own-C{color:var(--muted)}
.m .objdot{display:inline-block;width:10px;height:10px;border-radius:50%;background:var(--fg)}
.m tr.flash td{animation:flash 2.4s ease-out}
@keyframes flash{0%,40%{background:var(--now)}}
@media (prefers-reduced-motion: reduce){.m tr.flash td{animation:none;background:var(--now)}}
.rowa{color:inherit;text-decoration:none}
.m tr:target td{background:var(--now)}
.m tr.sep td{background:var(--panel-2);height:6px;padding:0}
.edit .m td.cell{cursor:pointer}
.edit .m td.cell:hover{outline:2px solid var(--accent);outline-offset:-2px}
.m .c-title input{width:100%}
.rowtools{display:flex;gap:2px;margin-top:2px}
.rowtools button{padding:0 6px;font-size:12px}
.hvlink{color:inherit;text-decoration:none;font-size:15px;font-family:var(--font-ui)}
.grid2{display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:12px;margin-top:14px}
.card{background:var(--panel);border:1px solid var(--line);border-radius:var(--r);padding:12px;display:grid;gap:8px;align-content:start}
table.t{border-collapse:collapse;width:100%}
.t th,.t td{border-bottom:1px solid var(--line);padding:5px 6px;text-align:left;vertical-align:top}
.t th{font-size:12px;color:var(--muted);font-weight:600}
.t .r{text-align:right}
.bar{height:6px;background:var(--panel-2);border-radius:3px;overflow:hidden}
.bar i{display:block;height:100%;background:var(--accent)}
.legend{display:flex;flex-wrap:wrap;gap:6px 14px;font-size:12px;color:var(--muted);margin-top:8px}
.empty{display:grid;gap:8px;justify-items:start;padding:24px;background:var(--panel);border:1px dashed var(--line);border-radius:var(--r);margin-top:14px}
.login{max-width:340px;margin:12vh auto;display:grid;gap:12px;background:var(--panel);border:1px solid var(--line);border-radius:var(--r);padding:24px}
.login .mark{width:96px;height:96px;justify-self:center;background:#fff;border-radius:16px;padding:6px}
dialog{border:1px solid var(--line);border-radius:var(--r);background:var(--panel);color:var(--fg);padding:16px;width:min(900px,96vw)}
dialog::backdrop{background:#0007}
dialog textarea{width:100%;min-height:55vh;font-family:var(--font-num);font-size:12px}
dialog .acts{display:flex;gap:8px;justify-content:flex-end;margin-top:10px}
dialog label.tk{display:flex;gap:8px;align-items:flex-start;padding:4px 0;border-bottom:1px solid var(--line)}
#toast{position:fixed;bottom:16px;left:50%;transform:translateX(-50%);background:var(--fg);color:var(--bg);padding:8px 14px;border-radius:var(--r);font-size:13px;opacity:0;transition:opacity .2s;pointer-events:none}
#toast.on{opacity:1}
[hidden]{display:none!important}
@media print{
  @page{size:A4 landscape;margin:8mm}
  :root{--bg:#fff;--panel:#fff;--panel-2:#eef0ed;--fg:#000;--muted:#444;--line:#999}
  body{padding:0;max-width:none;font-size:10px}
  .noprint,.brand img,header .tools,header select,.rowtools,#toast,dialog{display:none!important}
  header{border:0;padding:0}
  .wrap{overflow:visible;border:0}
  .m thead th,.m .c-no,.m .c-title{position:static}
  .m th,.m td{padding:2px 3px}
  .m .c-title{min-width:0;max-width:none}
  .grid2{break-inside:avoid}
}
</style></head><body>
<div class="login" id="login" hidden><img class="mark" src="img/logo-sen.svg?v=20261008-logo" alt="Logo hoa sen đọng sương" width="96" height="96"><h2>Đăng nhập Hộp việc</h2><label class="hint">Mật khẩu<input type="password" id="pw" autocomplete="current-password" style="width:100%"></label><button class="primary" id="pw-go">Vào</button><div class="hint" id="pw-msg"></div></div>
<div id="app" hidden>
<header>
  <a class="brand" href="./"><img src="img/logo-sen.svg?v=20261008-logo" alt="Logo hoa sen đọng sương" width="40" height="40"><span><b>OPPM</b><span class="hint"> · Hộp việc</span></span></a>
  <select id="proj" aria-label="Chọn dự án"></select>
  <span class="spacer"></span>
  <div class="tools">
    <a class="noprint" id="back" href="./"><button class="ghost" type="button" tabindex="-1">← Việc của dự án</button></a>
    <button id="b-edit" type="button">Sửa</button>
    <button id="b-save" class="primary" type="button" hidden>Lưu</button>
    <button id="b-cancel" type="button" hidden>Huỷ</button>
    <button id="b-json" type="button">JSON</button>
    <button id="b-print" type="button">In A4</button>
  </div>
</header>
<main id="main"></main>
</div>
<dialog id="dj"><h2>Kế hoạch OPPM dạng JSON</h2><p class="hint">Sửa mục tiêu, người phụ trách, kinh phí, rủi ro, ngày bắt đầu, số tuần… rồi bấm Áp dụng; muốn ghi hẳn thì bấm Lưu trên trang.</p><textarea id="dj-t" spellcheck="false"></textarea><div class="hint" id="dj-msg"></div><div class="acts"><button type="button" id="dj-close">Đóng</button><button type="button" class="primary" id="dj-ok">Áp dụng</button></div></dialog>
<dialog id="dt"><h2>Gắn việc Hộp việc vào dòng</h2><p class="hint" id="dt-row"></p><div id="dt-list"></div><div class="acts"><button type="button" id="dt-close">Huỷ</button><button type="button" class="primary" id="dt-ok">Xong</button></div></dialog>
<div id="toast" role="status" aria-live="polite"></div>
<script>
"use strict";
const $=s=>document.querySelector(s);
const esc=s=>String(s??"").replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
const ST={xong:"Xong",chan:"Bị chặn",tre:"Trễ hạn","den-han":"Đến hạn tuần này",dang:"Đang làm",chua:"Chưa tới"};
const TST={moi:"Mới",dang_lam:"Đang làm",cho_duyet:"Chờ duyệt",chan:"Bị chặn",xong:"Xong"};
let projects=[], pid="", data=null, plan=null, editing=false, dirty=false, linkRow=null, flashRow=null;

function toast(m){const t=$("#toast");t.textContent=m;t.classList.add("on");clearTimeout(toast.h);toast.h=setTimeout(()=>t.classList.remove("on"),2600);}
async function api(action,method="GET",body=null,qs={}){
  const u=new URL("api.php",location.href);u.searchParams.set("action",action);Object.entries(qs).forEach(([k,v])=>v!==""&&v!=null&&u.searchParams.set(k,v));
  const r=await fetch(u,{method,headers:body?{"Content-Type":"application/json"}:{},body:body?JSON.stringify(body):null,credentials:"same-origin"});
  const j=await r.json().catch(()=>({error:"Phản hồi lỗi"}));
  if(r.status===401){showLogin();throw new Error(j.error||"Chưa đăng nhập");}
  if(!r.ok)throw new Error(j.error||("HTTP "+r.status));
  return j;
}
function showLogin(){$("#app").hidden=true;$("#login").hidden=false;$("#pw").focus();}
const clone=o=>JSON.parse(JSON.stringify(o));
const addDays=(iso,n)=>{const d=new Date(iso+"T00:00:00");d.setDate(d.getDate()+n);return d;};
const dm=d=>String(d.getDate()).padStart(2,"0")+"/"+String(d.getMonth()+1).padStart(2,"0");
function mondayOf(d){const x=new Date(d);const k=(x.getDay()+6)%7;x.setDate(x.getDate()-k);return x.toISOString().slice(0,10);}
function curWeek(){if(!plan)return 0;return Math.floor((new Date(data.today+"T00:00:00")-new Date(plan.start+"T00:00:00"))/864e5/7)+1;}

// Trạng thái dòng khi đang sửa (bản nháp chưa lưu): tính lại như máy chủ
function rowStatus(r){
  if(!editing&&data.rows&&data.rows[r.id])return data.rows[r.id];
  const tm=Object.fromEntries((data.tasks||[]).map(t=>[t.id,t])), ts=r.taskIds.map(i=>tm[i]).filter(Boolean);
  const n=ts.length, done=ts.filter(t=>t.status==="xong").length, cw=curWeek();
  const all=[...r.weeks,...r.milestones.map(m=>m.week)], first=all.length?Math.min(...all):0, last=all.length?Math.max(...all):0;
  let s; if(r.done||(n&&done===n))s="xong"; else if(ts.some(t=>t.status==="chan"))s="chan"; else if(last&&cw>last)s="tre"; else if(last&&cw===last)s="den-han"; else if(first&&cw>=first)s="dang"; else s="chua";
  return {status:s,tasks:n,tasksDone:done,review:ts.filter(t=>t.status==="cho_duyet").length};
}

async function loadProjects(){
  projects=await api("projects");
  projects.sort((a,b)=>(a.status==="mo"?0:1)-(b.status==="mo"?0:1)||String(b.created_at).localeCompare(String(a.created_at)));
  $("#proj").innerHTML=projects.map(p=>`<option value="${esc(p.id)}">${esc(p.name)}</option>`).join("");
  const q=new URLSearchParams(location.search).get("p");
  pid=(q&&projects.some(p=>p.id===q))?q:(projects[0]?.id||"");
  $("#proj").value=pid;
}
async function load(){
  if(!pid){$("#main").innerHTML=`<div class="empty"><b>Chưa có dự án nào trong Hộp việc.</b></div>`;return;}
  $("#back").href="./#du-an-"+encodeURIComponent(pid);
  data=await api("oppm","GET",null,{projectId:pid});
  const hm=decodeURIComponent(location.hash).match(/^#dong-([A-Za-z0-9_-]+)$/); flashRow=hm?hm[1]:null;
  plan=data.plan?clone(data.plan):null; editing=false; dirty=false; render();
}

function render(){
  document.body.classList.toggle("edit",editing);
  $("#b-edit").hidden=editing||!plan; $("#b-save").hidden=!editing; $("#b-cancel").hidden=!editing; $("#b-print").disabled=!plan;
  const p=data.project;
  let h=`<div class="head"><h1>${esc(p.name)}</h1><div class="hint">${p.due?`Hạn <span class="num">${esc(p.due)}</span> · `:""}${esc(p.goal||"")}</div></div>`;
  if(!plan){
    h+=`<div class="empty"><b>Dự án này chưa có kế hoạch OPPM.</b><span class="hint">Tạo khung trống rồi sửa trên trang, hoặc dán kế hoạch JSON (agent có thể ghi bằng công cụ MCP <code>oppm_set</code>).</span><div class="tools"><button class="primary" id="b-new" type="button">Tạo khung trống</button><button id="b-paste" type="button">Dán JSON</button></div></div>`;
    $("#main").innerHTML=h; $("#b-new").onclick=newPlan; $("#b-paste").onclick=openJson; return;
  }
  const cw=curWeek(), W=plan.weeks, skip=new Set(plan.skipWeeks||[]);
  const stats={}; plan.rows.forEach(r=>{const s=rowStatus(r).status;stats[s]=(stats[s]||0)+1;});
  const wkTxt=cw<1?`chưa bắt đầu (tuần 1 từ ${dm(addDays(plan.start,0))})`:cw>W?`đã qua tuần cuối (${W})`:`tuần ${cw}/${W}`;
  h+=`<div class="strip"><span class="chip"><b style="background:var(--accent)"></b>Hôm nay ${esc(data.today.split("-").reverse().join("/"))} · ${wkTxt}</span>`+
     ["tre","chan","den-han","dang","xong","chua"].filter(k=>stats[k]).map(k=>`<span class="chip st-${k}"><b></b>${ST[k]}: <span class="num">${stats[k]}</span></span>`).join("")+
     (dirty?`<span class="chip st-den-han"><b></b>Có thay đổi chưa lưu</span>`:"")+
     (data.updatedAt&&!editing?`<span class="hint" style="align-self:center">Lưu ${esc(data.updatedAt.slice(0,16).replace("T"," "))} bởi ${esc(data.updatedBy)}</span>`:"")+`</div>`;
  // ----- ma trận -----
  const O=plan.objectives, P=plan.owners;
  h+=`<div class="wrap"><table class="m"><thead><tr><th class="c-no" rowspan="2">#</th><th class="c-title" rowspan="2">Công việc</th>`+
     (O.length?`<th class="grp" colspan="${O.length}">Mục tiêu</th>`:"")+`<th class="grp" colspan="${W}">Lịch tuần</th>`+
     (P.length?`<th class="grp" colspan="${P.length}">Phụ trách</th>`:"")+`<th class="c-st" rowspan="2">Trạng thái</th><th class="c-hv" rowspan="2">Việc HV</th></tr><tr>`+
     O.map(o=>`<th class="c-obj" title="${esc(o.name)}"><span class="vert">${esc(o.id)}</span></th>`).join("")+
     [...Array(W)].map((_,i)=>{const w=i+1;return `<th class="c-wk${w===cw?" now":""}${skip.has(w)?" skip":""}" title="Tuần ${w}: ${dm(addDays(plan.start,i*7))}–${dm(addDays(plan.start,i*7+6))}${skip.has(w)?" (nghỉ)":""}">T${w}<small>${dm(addDays(plan.start,i*7))}</small></th>`}).join("")+
     P.map(o=>`<th class="c-own"><span class="vert">${esc(o.name)}</span></th>`).join("")+`</tr></thead><tbody>`;
  plan.rows.forEach((r,ri)=>{
    const s=rowStatus(r), ms=Object.fromEntries(r.milestones.map(m=>[m.week,m.label])), wk=new Set(r.weeks);
    h+=`<tr class="st-${s.status}${flashRow===r.id?" flash":""}" id="dong-${esc(r.id)}" data-r="${ri}"><td class="c-no num"><a href="#dong-${esc(r.id)}" class="rowa" title="Link tới dòng này">${ri+1}</a></td><td class="c-title">`+
       (editing?`<input data-k="title" value="${esc(r.title)}" aria-label="Tên công việc dòng ${ri+1}"><div class="rowtools"><button data-a="up" title="Lên">↑</button><button data-a="down" title="Xuống">↓</button><button data-a="link" title="Gắn việc Hộp việc">Gắn việc</button><button data-a="done" title="Đánh dấu xong khi không gắn việc">${r.done?"Bỏ xong":"Xong"}</button><button data-a="del" title="Xoá dòng">✕</button></div>`:esc(r.title))+`</td>`+
       O.map(o=>`<td class="c-obj cell" data-t="obj" data-v="${esc(o.id)}" title="${esc(o.id)}: ${esc(o.name)}">${r.obj.includes(o.id)?`<span class="objdot" aria-label="có"></span>`:""}</td>`).join("")+
       [...Array(W)].map((_,i)=>{const w=i+1;const c=ms[w]!=null?`<span class="ms" title="Mốc ${esc(ms[w])}">◆</span><small>${esc(ms[w])}</small>`:wk.has(w)?`<span class="dot">●</span>`:"";
         return `<td class="c-wk cell${w===cw?" now":""}${skip.has(w)?" skip":""}" data-t="wk" data-v="${w}">${c}</td>`}).join("")+
       P.map(o=>{const v=(r.raci||{})[o.id]||"";return `<td class="c-own cell own-${v}" data-t="own" data-v="${esc(o.id)}" title="${esc(o.name)}">${v}</td>`}).join("")+
       `<td class="c-st"><span class="chip st-${s.status}"><b></b>${ST[s.status]}</span>${s.review?`<div class="hint">${s.review} việc chờ duyệt</div>`:""}</td>`+
       `<td class="c-hv num">${s.tasks?r.taskIds.map(id=>{const t=(data.tasks||[]).find(x=>x.id===id);return t?`<a class="hvlink" href="./#viec-${esc(id)}" title="${esc(t.title)} — ${esc(TST[t.status]||t.status)}">${t.status==="xong"?"✓":"○"}</a>`:""}).join(" ")+`<div class="hint">${s.tasksDone}/${s.tasks}</div>`:`<span class="hint">—</span>`}</td></tr>`;
  });
  if(editing)h+=`<tr><td class="c-no"></td><td class="c-title"><button id="b-add" type="button">+ Thêm dòng</button></td><td colspan="${O.length+W+P.length+2}" style="text-align:left" class="hint">Bấm ô tuần: trống → ● → ◆ mốc (nhập nhãn) → trống. Bấm ô phụ trách: A → B → C → trống. Bấm ô mục tiêu để bật/tắt.</td></tr>`;
  h+=`</tbody></table></div><div class="legend"><span><b>●</b> tuần làm</span><span><b style="color:var(--bad)">◆</b> mốc cứng</span><span><b>A</b> chịu trách nhiệm chính · <b>B</b> làm cùng · <b>C</b> kiểm duyệt</span><span>Cột tô đậm = tuần hiện tại · gạch chéo = tuần nghỉ</span><span>Trạng thái theo các việc gắn vào dòng; dòng không gắn việc thì theo lịch.</span></div>`;
  // ----- mục tiêu, kinh phí, rủi ro -----
  h+=`<div class="grid2"><div class="card"><h2>Mục tiêu</h2>${O.length?O.map(o=>{const rs=plan.rows.filter(r=>r.obj.includes(o.id)),d=rs.filter(r=>rowStatus(r).status==="xong").length,pc=rs.length?Math.round(100*d/rs.length):0;
      return `<div><div style="display:flex;justify-content:space-between;gap:8px"><span><b>${esc(o.id)}</b> ${esc(o.name)}</span><span class="num hint">${d}/${rs.length}</span></div><div class="bar"><i style="width:${pc}%"></i></div></div>`}).join(""):`<span class="hint">Chưa khai báo mục tiêu.</span>`}</div>`;
  const tot=plan.budget.reduce((s,b)=>s+(+b.amount||0),0);
  h+=`<div class="card"><h2>Kinh phí</h2>${plan.budget.length?`<table class="t"><tr><th>Khoản</th><th class="r">${esc(plan.unit||"")}</th><th>Khi chi</th></tr>${plan.budget.map(b=>`<tr><td>${esc(b.name)}</td><td class="r num">${esc(b.amount)}</td><td class="hint">${esc(b.when)}</td></tr>`).join("")}<tr><th>Tổng</th><th class="r num">${Math.round(tot*100)/100}</th><th></th></tr></table>`:`<span class="hint">Chưa có.</span>`}</div>`;
  h+=`<div class="card"><h2>Rủi ro và biện pháp</h2>${plan.risks.length?`<table class="t"><tr><th>Rủi ro</th><th>Biện pháp</th></tr>${plan.risks.map(k=>`<tr><td>${esc(k.risk)}</td><td>${esc(k.action)}</td></tr>`).join("")}</table>`:`<span class="hint">Chưa có.</span>`}</div></div>`;
  const linked=new Set(plan.rows.flatMap(r=>r.taskIds)), free=(data.tasks||[]).filter(t=>!linked.has(t.id));
  h+=`<div class="card noprint" id="chua-gan" style="margin-top:12px"><h2>Việc trong Hộp việc chưa gắn vào dòng nào <span class="hint num">${free.length}</span></h2>${free.length?`<table class="t"><tr><th>Việc</th><th>Giao cho</th><th>Trạng thái</th><th>Hạn</th></tr>${free.map(t=>`<tr><td><a class="hvlink" style="font-size:inherit;color:var(--accent)" href="./#viec-${esc(t.id)}">${esc(t.title)} ↗</a></td><td>${esc(t.who)}</td><td>${esc(TST[t.status]||t.status)}</td><td class="num">${esc(t.due||"")}</td></tr>`).join("")}</table><span class="hint">Bấm Sửa → “Gắn việc” ở dòng cần gắn.</span>`:`<span class="hint">Mọi việc của dự án đều đã nằm trong ma trận.</span>`}</div>`;
  if(plan.note)h+=`<div class="card" style="margin-top:12px"><h2>Ghi chú</h2><div style="white-space:pre-wrap">${esc(plan.note)}</div></div>`;
  $("#main").innerHTML=h;
  if(editing)wireEdit();
  if(flashRow||location.hash==="#chua-gan"){const el=document.getElementById(flashRow?"dong-"+flashRow:"chua-gan");
    if(el)el.scrollIntoView({block:"center",behavior:matchMedia("(prefers-reduced-motion: reduce)").matches?"auto":"smooth"});flashRow=null;}
}

function wireEdit(){
  $("#b-add").onclick=()=>{plan.rows.push({id:"r"+Date.now().toString(36),title:"Công việc mới",obj:[],weeks:[],milestones:[],raci:{},taskIds:[],done:false});touch();};
  document.querySelectorAll(".m tbody tr[data-r]").forEach(tr=>{
    const r=plan.rows[+tr.dataset.r];
    tr.querySelector('input[data-k="title"]').oninput=e=>{r.title=e.target.value;dirty=true;};
    tr.querySelectorAll(".rowtools button").forEach(b=>b.onclick=()=>{
      const i=+tr.dataset.r,a=b.dataset.a;
      if(a==="up"&&i>0)[plan.rows[i-1],plan.rows[i]]=[plan.rows[i],plan.rows[i-1]];
      if(a==="down"&&i<plan.rows.length-1)[plan.rows[i+1],plan.rows[i]]=[plan.rows[i],plan.rows[i+1]];
      if(a==="del"){if(!confirm("Xoá dòng “"+r.title+"”?"))return;plan.rows.splice(i,1);}
      if(a==="done")r.done=!r.done;
      if(a==="link"){openLink(i);return;}
      touch();
    });
    tr.querySelectorAll("td.cell").forEach(td=>td.onclick=()=>{
      const t=td.dataset.t,v=td.dataset.v;
      if(t==="obj"){r.obj=r.obj.includes(v)?r.obj.filter(x=>x!==v):[...r.obj,v];}
      if(t==="own"){const cur=(r.raci||{})[v]||"",nx={"":"A",A:"B",B:"C",C:""}[cur];r.raci={...(r.raci||{})};if(nx)r.raci[v]=nx;else delete r.raci[v];}
      if(t==="wk"){const w=+v,m=r.milestones.find(x=>x.week===w);
        if(m){r.milestones=r.milestones.filter(x=>x.week!==w);}
        else if(r.weeks.includes(w)){const lb=prompt("Nhãn mốc (ví dụ 10/01, Nộp hồ sơ). Để trống = mốc không nhãn; Huỷ = bỏ ●",dm(addDays(plan.start,(w-1)*7+4)));
          r.weeks=r.weeks.filter(x=>x!==w); if(lb!==null)r.milestones=[...r.milestones,{week:w,label:lb.trim().slice(0,30)}].sort((a,b)=>a.week-b.week);}
        else r.weeks=[...r.weeks,w].sort((a,b)=>a-b);}
      touch();
    });
  });
}
function touch(){dirty=true;render();}

function newPlan(){
  plan={start:mondayOf(new Date()),weeks:8,skipWeeks:[],unit:"triệu đồng",objectives:[{id:"M1",name:"Mục tiêu 1"}],
        owners:[{id:"tuan",name:"Tuấn"},{id:"claude",name:"Claude"},{id:"ba-sau",name:"Ba Sáu"}],
        rows:[{id:"r1",title:"Công việc 1",obj:["M1"],weeks:[1],milestones:[],raci:{tuan:"A"},taskIds:[],done:false}],budget:[],risks:[],note:""};
  editing=true;dirty=true;render();
}
function openJson(){$("#dj-t").value=JSON.stringify(plan||{start:mondayOf(new Date()),weeks:8,objectives:[],owners:[],rows:[]},null,2);$("#dj-msg").textContent="";$("#dj").showModal();}
function openLink(i){
  linkRow=i; const r=plan.rows[i];
  $("#dt-row").textContent="Dòng "+(i+1)+": "+r.title;
  const ts=data.tasks||[];
  $("#dt-list").innerHTML=ts.length?ts.map(t=>`<label class="tk"><input type="checkbox" value="${esc(t.id)}" ${r.taskIds.includes(t.id)?"checked":""}><span>${esc(t.title)}<div class="hint">${esc(t.who)} · ${esc(TST[t.status]||t.status)}${t.due?" · hạn "+esc(t.due):""}</div></span></label>`).join(""):`<p class="hint">Dự án chưa có việc nào trong Hộp việc.</p>`;
  $("#dt").showModal();
}

async function save(){
  try{$("#b-save").disabled=true;data=await api("oppm","POST",{projectId:pid,plan});plan=clone(data.plan);editing=false;dirty=false;toast("Đã lưu kế hoạch OPPM");render();}
  catch(e){toast("Lưu thất bại: "+e.message);}
  finally{$("#b-save").disabled=false;}
}

function wire(){
  $("#proj").onchange=async e=>{if(dirty&&!confirm("Bỏ các thay đổi chưa lưu?")){e.target.value=pid;return;}pid=e.target.value;history.replaceState(null,"","?p="+encodeURIComponent(pid));flashRow=null;await load();};
  $("#b-edit").onclick=()=>{editing=true;render();};
  $("#b-cancel").onclick=()=>{if(dirty&&!confirm("Bỏ các thay đổi chưa lưu?"))return;plan=data.plan?clone(data.plan):null;editing=false;dirty=false;render();};
  $("#b-save").onclick=save;
  $("#b-json").onclick=openJson;
  $("#b-print").onclick=()=>window.print();
  $("#dj-close").onclick=()=>$("#dj").close();
  $("#dj-ok").onclick=()=>{try{const p=JSON.parse($("#dj-t").value);
      if(!/^\d{4}-\d{2}-\d{2}$/.test(p.start||""))throw new Error("start phải là YYYY-MM-DD");
      if(!(p.weeks>=1&&p.weeks<=52))throw new Error("weeks phải từ 1 đến 52");
      p.rows=(p.rows||[]).map((r,i)=>({id:r.id||"r"+(i+1),title:r.title||"",obj:r.obj||[],weeks:r.weeks||[],milestones:r.milestones||[],raci:r.raci||{},taskIds:r.taskIds||[],done:!!r.done}));
      ["objectives","owners","budget","risks","skipWeeks"].forEach(k=>p[k]=p[k]||[]);
      plan=p;editing=true;dirty=true;$("#dj").close();render();toast("Đã áp dụng — bấm Lưu để ghi");}
    catch(e){$("#dj-msg").textContent="JSON lỗi: "+e.message;}};
  $("#dt-close").onclick=()=>$("#dt").close();
  $("#dt-ok").onclick=()=>{plan.rows[linkRow].taskIds=[...$("#dt-list").querySelectorAll("input:checked")].map(i=>i.value);$("#dt").close();touch();};
  addEventListener("hashchange",()=>{const hm=decodeURIComponent(location.hash).match(/^#dong-([A-Za-z0-9_-]+)$/);if(hm&&plan&&!editing){flashRow=hm[1];render();}});
  addEventListener("beforeunload",e=>{if(dirty){e.preventDefault();e.returnValue="";}});
  $("#pw-go").onclick=async()=>{try{await api("login","POST",{password:$("#pw").value});$("#login").hidden=true;$("#app").hidden=false;$("#pw").value="";await loadProjects();await load();}catch(e){$("#pw-msg").textContent=e.message;}};
  $("#pw").addEventListener("keydown",e=>{if(e.key==="Enter")$("#pw-go").click()});
}

(async function start(){
  wire();
  const w=await fetch("api.php?action=whoami",{credentials:"same-origin"}).then(r=>r.json()).catch(()=>({}));
  if(!w.loggedIn){showLogin();return;}
  $("#app").hidden=false;
  try{await loadProjects();await load();}catch(e){$("#main").innerHTML=`<div class="empty"><b>Không tải được:</b> ${esc(e.message)}</div>`;}
})();
</script>
</body></html>
