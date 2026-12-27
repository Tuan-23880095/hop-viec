<?php require __DIR__.'/lib.php'; if(!hv_config()){header('Location: setup.php');exit;} ?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Hộp việc đội agent</title>
<link rel="icon" type="image/svg+xml" href="favicon.svg?v=20261008-logo"><link rel="icon" type="image/x-icon" sizes="16x16 32x32 48x48" href="favicon.ico?v=20261008-logo"><link rel="apple-touch-icon" sizes="180x180" href="img/apple-touch-icon.png?v=20261008-logo">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&display=swap">
<style>
/* Layout: a 3-tab operations board — Hộp việc (kanban theo trạng thái), Dự án, Tiêu hao.
   Summary strip on top, detail drawer on the right (stacks on phone). */
:root{
  --bg:#f3f4f2; --panel:#ffffff; --panel-2:#e9ebe7; --fg:#1b1f1d; --muted:#5f6764; --line:#d6dad5;
  --accent:#0f766e; --accent-ink:#ffffff; --warn:#b7791f; --bad:#b42318; --good:#1f7a3e;
  --c-claude:#c2410c; --c-gemini:#1d4ed8; --c-notebooklm:#15803d; --c-antigravity:#6d28d9; --c-spark:#b45309; --c-co-van:#9f1239; --c-ba-sau:#0f766e; --c-ba-sau-offline:#0F6B55; --c-tuan:#475569;
  --font-ui:"Be Vietnam Pro",system-ui,"Segoe UI",sans-serif; --font-num:"JetBrains Mono",ui-monospace,Consolas,monospace;
  --r:8px;
}
@media (prefers-color-scheme: dark){:root:not([data-theme="light"]){
  --bg:#141716; --panel:#1d2120; --panel-2:#262b29; --fg:#e8eae7; --muted:#9aa39f; --line:#343a37;
  --accent:#2dd4bf; --accent-ink:#06211e; --warn:#f3b24a; --bad:#f87171; --good:#4ade80;
  --c-claude:#fb923c; --c-gemini:#60a5fa; --c-notebooklm:#4ade80; --c-antigravity:#a78bfa; --c-spark:#fbbf24; --c-co-van:#fb7185; --c-ba-sau:#2dd4bf; --c-ba-sau-offline:#8FE0BD; --c-tuan:#94a3b8;
  color-scheme:dark}}
:root[data-theme="dark"]{
  --bg:#141716; --panel:#1d2120; --panel-2:#262b29; --fg:#e8eae7; --muted:#9aa39f; --line:#343a37;
  --accent:#2dd4bf; --accent-ink:#06211e; --warn:#f3b24a; --bad:#f87171; --good:#4ade80;
  --c-claude:#fb923c; --c-gemini:#60a5fa; --c-notebooklm:#4ade80; --c-antigravity:#a78bfa; --c-spark:#fbbf24; --c-co-van:#fb7185; --c-ba-sau:#2dd4bf; --c-ba-sau-offline:#8FE0BD; --c-tuan:#94a3b8;
  color-scheme:dark}
*{box-sizing:border-box}
body{background:var(--bg);color:var(--fg);font-family:var(--font-ui);font-size:14px;line-height:1.45;padding-inline:16px;padding-block:12px 32px;max-width:1280px;margin:0 auto}
h1,h2,h3{margin:0;text-wrap:balance;font-weight:600}
h1{font-size:20px}
h2{font-size:15px}
.eyebrow{font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);font-weight:600}
.num{font-family:var(--font-num);font-variant-numeric:tabular-nums}
button,input,select,textarea{font:inherit;color:inherit}
button{cursor:pointer;border:1px solid var(--line);background:var(--panel);border-radius:var(--r);padding:6px 10px}
button.primary{background:var(--accent);color:var(--accent-ink);border-color:transparent;font-weight:600}
button.ghost{background:transparent;border-color:transparent;color:var(--muted)}
button:focus-visible,input:focus-visible,select:focus-visible,textarea:focus-visible,[tabindex]:focus-visible{outline:2px solid var(--accent);outline-offset:2px}
input,select,textarea{background:var(--panel);border:1px solid var(--line);border-radius:var(--r);padding:6px 8px;width:100%;min-width:0}
textarea{min-height:72px;resize:vertical}
label{display:grid;gap:4px;font-size:12px;color:var(--muted)}
header{display:flex;flex-wrap:wrap;align-items:center;gap:12px 20px;padding-block:6px 12px;border-bottom:1px solid var(--line)}
header .spacer{flex:1}
/* Logo hoa sen: nền trắng để rõ ở cả giao diện sáng lẫn tối */
.brand{display:flex;align-items:center;gap:10px}
.brand img{width:40px;height:40px;flex:none;background:#fff;border-radius:8px;padding:2px}
.login .mark{width:96px;height:96px;justify-self:center;background:#fff;border-radius:16px;padding:6px}
.tabs{display:flex;gap:4px}
.oppm-nav{font-size:13px;font-weight:600;color:var(--accent);text-decoration:none;padding:6px 10px;border:1px solid var(--line);border-radius:var(--r)}
.oppm-nav:hover{background:var(--panel-2)}
.oppm-link{display:flex;flex-wrap:wrap;gap:6px;font-size:12px}
.oppm-link a{color:var(--accent);text-decoration:none;border:1px solid var(--line);border-radius:999px;padding:2px 10px}
.oppm-link a:hover{background:var(--panel-2)}
.card .oppm-tag,.oppm-tag,.sp-tag{text-decoration:none;font-size:10px;font-weight:600;color:var(--accent);border:1px solid var(--line);border-radius:4px;padding:0 4px;margin-left:4px}
.tabs button{border-color:transparent;background:transparent;color:var(--muted);font-weight:500;padding:6px 10px}
.tabs button[aria-selected="true"]{background:var(--panel-2);color:var(--fg);font-weight:600}
.status{font-size:12px;color:var(--muted)}
.status.off{color:var(--warn)}
.strip{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin-block:14px}
.tile{background:var(--panel);border:1px solid var(--line);border-radius:var(--r);padding:10px 12px;display:grid;gap:2px}
.tile .v{font-size:22px;font-weight:600}
.tile .s{font-size:12px;color:var(--muted)}
main{display:grid;grid-template-columns:minmax(0,1fr);gap:16px}
@media(min-width:960px){main.with-drawer{grid-template-columns:minmax(0,1fr) 360px}}
section[hidden]{display:none!important}
.toolbar{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:10px}
.toolbar select{width:auto}
.splist{display:grid;gap:8px}.sp{background:var(--panel);border:1px solid var(--line);border-radius:var(--r);padding:10px 12px}.sp .lk{display:flex;flex-wrap:wrap;gap:6px;margin-top:6px}.sp .lk a{font-size:13px;border:1px solid var(--line);border-radius:6px;padding:2px 8px;text-decoration:none;color:var(--accent);overflow-wrap:anywhere}
.board{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:10px;align-items:start}
.col{background:var(--panel-2);border-radius:var(--r);padding:8px;display:grid;gap:8px;min-width:0}
.col h3{font-size:12px;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);display:flex;justify-content:space-between;padding:2px 4px}
.card{background:var(--panel);border:1px solid var(--line);border-left:4px solid var(--who,var(--line));border-radius:var(--r);padding:8px 10px;display:grid;gap:4px;cursor:pointer;min-width:0}
.card:hover{border-color:var(--accent)}
.card.sel{outline:2px solid var(--accent)}
.card .t{font-weight:500;overflow-wrap:anywhere}
.card .m{display:flex;flex-wrap:wrap;gap:6px;font-size:11px;color:var(--muted);align-items:center}
.chip{display:inline-block;padding:1px 7px;border-radius:999px;font-size:11px;font-weight:600;background:var(--panel-2);color:var(--fg)}
.chip.who{color:var(--who);border:1px solid var(--who)}
.chip.p3{color:var(--bad)}
.gap{display:flex;flex-wrap:wrap;gap:4px;align-items:center;margin-top:2px}
.gap button{padding:1px 7px;font-size:11px;border-radius:999px;line-height:1.6}
.gap button.g{color:var(--who);border-color:var(--who)}
.gap button.g:hover{background:var(--who);color:var(--panel)}
.gap .q{font-size:11px;font-weight:600;color:var(--warn)}
.gap .q.run{color:var(--good)}
.agbar{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px;margin:-4px 0 14px}
.ag{background:var(--panel);border:1px solid var(--line);border-left:4px solid var(--who);border-radius:var(--r);padding:8px 10px;display:grid;gap:2px;font-size:12px;min-width:0}
.ag .h{display:flex;justify-content:space-between;gap:8px;font-weight:600}
.ag .st{font-weight:600}
.ag .tt{color:var(--muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.chip.late{background:var(--bad);color:#fff}
.drawer{background:var(--panel);border:1px solid var(--line);border-radius:var(--r);padding:14px;display:grid;gap:10px;align-self:start;position:sticky;top:env(safe-area-inset-top,0px)}
.drawer .row{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.drawer .actions{display:flex;flex-wrap:wrap;gap:6px;justify-content:flex-end}
.result{background:var(--panel-2);border-radius:var(--r);padding:8px 10px;white-space:pre-wrap;overflow-wrap:anywhere;font-size:13px;max-height:320px;overflow:auto}
.empty{border:1px dashed var(--line);border-radius:var(--r);padding:28px 16px;text-align:center;color:var(--muted);display:grid;gap:6px}
table{width:100%;border-collapse:collapse;font-size:13px}
th,td{text-align:left;padding:6px 8px;border-bottom:1px solid var(--line);vertical-align:top}
th{font-size:11px;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);font-weight:600}
td.r,th.r{text-align:right}
.tablewrap{overflow-x:auto}
.plist{display:grid;gap:8px}
.proj{background:var(--panel);border:1px solid var(--line);border-radius:var(--r);padding:10px 12px;display:grid;grid-template-columns:minmax(0,1fr) auto;gap:4px 12px;align-items:center}
.proj .bar{grid-column:1/-1;height:6px;background:var(--panel-2);border-radius:3px;overflow:hidden}
.proj .bar i{display:block;height:100%;background:var(--accent)}
.usage-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:12px}
.panel{background:var(--panel);border:1px solid var(--line);border-radius:var(--r);padding:12px;display:grid;gap:10px;min-width:0}
.meter{display:grid;gap:3px}
.meter .lbl{display:flex;justify-content:space-between;font-size:12px}
.meter .trk{height:8px;background:var(--panel-2);border-radius:4px;overflow:hidden}
.meter .trk i{display:block;height:100%;background:var(--who,var(--accent))}
.meter.hot .trk i{background:var(--bad)}
.chart{display:grid;grid-auto-flow:column;grid-auto-columns:minmax(0,1fr);gap:4px;align-items:end;height:140px;border-bottom:1px solid var(--line);padding-top:4px}
.chart .d{display:grid;align-content:end;gap:1px;height:100%}
.chart .d i{display:block;min-height:1px}
.chart .d span{font-size:10px;color:var(--muted);text-align:center;font-family:var(--font-num)}
.legend{display:flex;flex-wrap:wrap;gap:10px;font-size:12px;color:var(--muted)}
.legend b{display:inline-block;width:10px;height:10px;border-radius:2px;background:var(--who);vertical-align:-1px;margin-right:4px}
.form{display:grid;gap:8px;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));background:var(--panel);border:1px solid var(--line);border-radius:var(--r);padding:12px;margin-bottom:12px}
.form .wide{grid-column:1/-1}
.form .actions{grid-column:1/-1;display:flex;gap:6px;justify-content:flex-end}
.toast{position:fixed;left:50%;bottom:calc(16px + env(safe-area-inset-bottom,0px));transform:translateX(-50%);background:var(--fg);color:var(--bg);padding:8px 14px;border-radius:999px;font-size:13px;opacity:0;transition:opacity .2s;pointer-events:none}
.toast.on{opacity:1}
.hint{font-size:12px;color:var(--muted)}
#train-box{display:grid;gap:12px}
.trmay,.trviec{background:var(--panel);border:1px solid var(--line);border-radius:var(--r);padding:12px 14px}
.trmay{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px 20px}
.trviec{display:grid;gap:8px;min-width:0}
.trdau{display:flex;flex-wrap:wrap;justify-content:space-between;gap:4px 12px;overflow-wrap:anywhere}
.trnut{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.trnut button{min-height:38px}
.trnut button:disabled{opacity:.5;cursor:default}
.who-claude{--who:var(--c-claude)}.who-gemini{--who:var(--c-gemini)}.who-notebooklm{--who:var(--c-notebooklm)}.who-antigravity{--who:var(--c-antigravity)}.who-spark{--who:var(--c-spark)}.who-ba-sau{--who:var(--c-ba-sau)}.who-ba-sau-offline{--who:var(--c-ba-sau-offline)}.who-co-van{--who:var(--c-co-van)}.who-tuan{--who:var(--c-tuan)}
.hdtim{display:flex;flex-wrap:wrap;gap:8px 12px;align-items:center;margin-bottom:12px}.hdtim input{flex:1 1 260px;max-width:480px}
#hd-box{display:grid;gap:10px;max-width:960px}
.hd{background:var(--panel);border:1px solid var(--line);border-radius:var(--r);padding:0}
.hd>summary{cursor:pointer;padding:12px 14px;display:grid;gap:2px;list-style:none}.hd>summary::-webkit-details-marker{display:none}
.hd>summary b{font-size:15px}.hd>summary b::before{content:"▸ ";color:var(--muted)}.hd[open]>summary b::before{content:"▾ "}
.hd .than{padding:0 14px 14px;display:grid;gap:10px}
.hd h4{margin:0;font-size:12px;text-transform:uppercase;letter-spacing:.04em;color:var(--muted)}
.hd ul,.hd ol{margin:4px 0 0;padding-left:20px;display:grid;gap:4px;font-size:14px}
.hd code{font-family:var(--font-num);background:var(--panel-2);padding:1px 5px;border-radius:4px;overflow-wrap:anywhere;cursor:copy}
.hd a{overflow-wrap:anywhere;color:var(--accent)}
.hd.flash{border-color:var(--accent)}
@media(prefers-reduced-motion:reduce){*{transition:none!important}}
body{margin:0}img{max-width:100%}[hidden]{display:none!important}
.tabs .badge{display:inline-block;min-width:18px;padding:0 5px;margin-left:4px;border-radius:999px;background:var(--warn);color:var(--panel);font-size:11px;font-weight:700;text-align:center}
.tile.link{cursor:pointer}.tile.link:hover{border-color:var(--accent)}
.rlist{display:grid;gap:10px;max-width:900px}
.rcard{background:var(--panel);border:1px solid var(--line);border-left:4px solid var(--who,var(--line));border-radius:var(--r);padding:12px 14px;display:grid;gap:8px;min-width:0;scroll-margin-top:12px}
.rcard.flash,.sp.flash{outline:2px solid var(--accent)}
.rcard .t{font-size:15px;font-weight:600;overflow-wrap:anywhere}
.rcard .m{display:flex;flex-wrap:wrap;gap:6px;font-size:12px;color:var(--muted);align-items:center}
.rblock{font-size:13px;min-width:0}
.rblock .eyebrow{margin-bottom:2px}
.rblock p{margin:0;white-space:pre-wrap;overflow-wrap:anywhere}
.rblock.clamp p{display:-webkit-box;-webkit-line-clamp:4;-webkit-box-orient:vertical;overflow:hidden}
.rblock.q{background:var(--panel-2);border-radius:var(--r);padding:6px 8px}
.rblock.q.need p{color:var(--warn);font-weight:600}
.rlinks{display:flex;flex-wrap:wrap;gap:6px}
.rlinks a{display:inline-flex;align-items:center;gap:4px;border:1px solid var(--line);border-radius:var(--r);padding:4px 10px;color:var(--accent);text-decoration:none;font-weight:600;font-size:13px;overflow-wrap:anywhere}
.rlinks a:hover{border-color:var(--accent)}
.ractions{display:flex;flex-wrap:wrap;gap:6px;align-items:center;border-top:1px solid var(--line);padding-top:8px}
.ractions .grow{flex:1}
button.ok{background:var(--good);color:var(--panel);border-color:transparent;font-weight:600}
button.link{border:0;background:none;color:var(--accent);padding:2px 0;font-weight:600;font-size:12px;justify-self:start;text-align:left}
.rdone{font-size:13px;color:var(--muted);display:grid;gap:4px}
.login{max-width:360px;margin:60px auto;display:grid;gap:10px;background:var(--panel);border:1px solid var(--line);border-radius:var(--r);padding:20px}
.gs-kpi{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px}
.gs-kpi div{background:var(--panel);border:1px solid var(--line);border-radius:var(--r);padding:10px 12px;display:grid;gap:2px}
.gs-kpi b{font-size:1.35rem;font-variant-numeric:tabular-nums}.gs-kpi span{font-size:.8rem;opacity:.75}
.pc-tom{display:flex;flex-wrap:wrap;gap:8px 18px;font-size:.95rem;margin:2px 0 10px}.pc-tom b{font-variant-numeric:tabular-nums}.pc-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:10px}.pc{border:1px solid var(--line);border-radius:var(--r);padding:8px 10px;display:grid;gap:2px;background:var(--panel);min-width:0}.pc h3{margin:0 0 4px;font-size:.9rem;overflow-wrap:anywhere}.pc .r{display:flex;justify-content:space-between;gap:8px;font-size:.85rem}.pc .r b{font-variant-numeric:tabular-nums;white-space:nowrap}.pc .r i{opacity:.6;font-style:normal;font-size:.75rem;margin-left:4px}.pc .nong b,.pc-tom .nong b{color:var(--warn)}.pc .qua b,.pc-tom .qua b{color:var(--bad)}
.gs-kpi .xau b{color:#b42318}.gs-moi{font-size:.85rem;opacity:.8}.gs-moi.off{color:#b42318;opacity:1;font-weight:600}
@media(min-width:900px){.gs-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
tr.gs-loi td{background:rgba(180,35,24,.07)}
.ban-grid{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(0,1fr);gap:12px}@media(max-width:900px){.ban-grid{grid-template-columns:1fr}}
.ban-ctl{display:flex;flex-wrap:wrap;gap:8px;align-items:center;font-size:.85rem}.ban-ctl select{max-width:180px}.ban-ctl label{display:flex;flex-direction:row;gap:4px;align-items:center;white-space:nowrap;margin:0}.ban-ctl input[type=checkbox]{width:auto;margin:0}
.ban-msg code{background:rgba(0,0,0,.06);padding:0 3px;border-radius:3px}
.ban-log{display:grid;gap:8px;max-height:60vh;overflow:auto;padding:2px}
.ban-msg{border:1px solid var(--line);border-radius:var(--r);padding:8px 10px;white-space:pre-wrap;word-break:break-word;line-height:1.5}
.ban-msg.u{background:rgba(15,107,85,.07);justify-self:end;max-width:92%}.ban-msg.a{background:var(--panel)}
.ban-msg .tt{font-size:.8rem;opacity:.7;margin-top:4px}.ban-msg .nguon{font-size:.8rem;margin-top:6px}.ban-msg .nguon a{margin-right:8px}
.ban-msg details{font-size:.82rem;opacity:.85;margin-top:4px}.ban-msg.loi{border-color:#b42318;color:#b42318}
.bso-log{display:grid;gap:4px;max-height:60vh;min-height:180px;overflow:auto;padding:4px 2px;font-size:14px;align-content:start}.bso-log .thay{font-weight:700;color:var(--accent);margin-top:10px;white-space:pre-wrap}.bso-log .tl{white-space:pre-wrap;overflow-wrap:anywhere}.bso-log .buoc{font-family:ui-monospace,Consolas,monospace;font-size:12px;color:var(--good);overflow-wrap:anywhere}.bso-log .kq{font-family:ui-monospace,Consolas,monospace;font-size:11px;color:var(--muted);white-space:pre-wrap;padding-left:14px;max-height:160px;overflow:auto;overflow-wrap:anywhere}.bso-log .he{font-size:12px;color:var(--muted);font-style:italic}.bso-log .loi{color:var(--bad);font-weight:600}.bso-hoi{border:2px solid var(--warn);border-radius:var(--r);padding:10px 12px;display:grid;gap:8px;margin:8px 0}.bso-hoi pre{white-space:pre-wrap;margin:0;font-size:13px;overflow-wrap:anywhere}.bso-goi{display:flex;flex-wrap:wrap;gap:6px}.bso-goi button{font-size:12px}
.ban-in{display:grid;gap:6px}.ban-in textarea{min-height:70px;width:100%;resize:vertical}
.ban-pre{white-space:pre-wrap;word-break:break-word;max-height:40vh;overflow:auto;font-size:.8rem;background:rgba(0,0,0,.03);border:1px solid var(--line);border-radius:var(--r);padding:8px}
.ban-ds{display:grid;gap:4px;max-height:30vh;overflow:auto}.ban-ds button{text-align:left;font-size:.85rem}
.ban-tram{font-size:.85rem}.ban-tram.off{color:#b42318;font-weight:600}
</style></head><body>
<div class="login" id="login" hidden><img class="mark" src="img/logo-sen.svg?v=20261212-logo" alt="Logo hoa sen đọng sương" width="96" height="96"><h2>Đăng nhập Hộp việc</h2><label>Mật khẩu<input type="password" id="pw" autocomplete="current-password"></label><button class="primary" id="pw-go">Vào</button><div class="hint" id="pw-msg"></div></div>
<div id="app">

<header>
  <div class="brand">
    <img src="img/logo-sen.svg?v=20261212-logo" alt="Logo hoa sen đọng sương" width="40" height="40">
    <div>
      <div class="eyebrow">Đội agent của Tuấn</div>
      <h1>Hộp việc</h1>
    </div>
  </div>
  <nav class="tabs" role="tablist">
    <button role="tab" aria-selected="true" data-tab="tasks" id="tab-tasks">Việc</button>
    <button role="tab" aria-selected="false" data-tab="review" id="tab-review">Chờ duyệt<span class="badge" id="review-badge" hidden></span></button>
    <button role="tab" aria-selected="false" data-tab="projects" id="tab-projects">Dự án</button>
    <button role="tab" aria-selected="false" data-tab="sanpham" id="tab-sanpham">Sản phẩm</button>
    <button role="tab" aria-selected="false" data-tab="usage" id="tab-usage">Tiêu hao</button>
    <button role="tab" aria-selected="false" data-tab="ban" id="tab-ban">Bàn làm việc</button>
    <button role="tab" aria-selected="false" data-tab="bso" id="tab-bso">Ba Sáu offline</button>
    <button role="tab" aria-selected="false" data-tab="giamsat" id="tab-giamsat">Giám sát</button>
    <button role="tab" aria-selected="false" data-tab="train" id="tab-train">Train</button>
    <button role="tab" aria-selected="false" data-tab="huongdan" id="tab-huongdan">Hướng dẫn</button>
  </nav>
  <a class="oppm-nav" id="oppm-nav" href="oppm.php" title="Ma trận OPPM của dự án">OPPM ↗</a>
  <a class="oppm-nav" id="thu-ky-nav" href="/thu-ky/" title="Nhật ký và lịch công việc">Thu Ký ↗</a>
  <div class="spacer"></div>
  <div class="status" id="conn">Đang tải…</div><button class="ghost" id="settings-btn" title="Cài đặt">⚙</button><button class="ghost" id="logout" title="Đăng xuất">Thoát</button>
</header>

<div class="form" id="settings" hidden>
  <label>Gemini API key (cho nút Gợi ý điền; lấy tại aistudio.google.com/app/apikey)<input type="password" id="set-key" placeholder="dán key mới; để trống nếu giữ nguyên" autocomplete="off"></label>
  <div class="hint">Model: <b>tự chọn</b>. Hộp việc hỏi Google các model key này dùng được, chọn bản flash mới nhất và tự đổi sang model khác khi một model hết lượt.<br><span id="set-model-info"></span></div>
  <div class="hint wide" id="set-info"></div>
  <div class="hint wide" id="set-test-out" hidden></div>
  <div class="actions"><button id="set-close">Đóng</button><button id="set-test">Kiểm tra key</button><button class="primary" id="set-save">Lưu cài đặt</button></div>
</div>
<div class="strip" id="strip"></div>
<div class="agbar" id="agbar" aria-live="polite"></div>

<main id="main">
  <section id="sec-tasks">
    <div class="form" id="newTask">
      <label class="wide">Việc mới
        <input id="nt-title" placeholder="VD: Viết literature review nháp cho đề tài T2025-03">
      </label>
      <label>Dự án<select id="nt-project"><option value="">— không —</option></select></label>
      <label>Nhóm<select id="nt-group"></select></label>
      <label>Giao cho<select id="nt-who"></select></label>
      <label>Ưu tiên<select id="nt-pri"><option value="1">Thấp</option><option value="2" selected>Vừa</option><option value="3">Cao</option></select></label>
      <label>Hạn<input type="date" id="nt-due"></label>
      <label class="wide">Mô tả / yêu cầu đầu ra<textarea id="nt-desc" placeholder="Agent cần trả về gì? Nguồn ở notebook nào? Giới hạn độ dài?"></textarea></label>
      <div class="hint wide" id="nt-reason" hidden></div>
      <div class="actions"><button id="nt-claude" title="Thêm việc thô, Claude quản gia sẽ phân loại trong phiên sáng">Nhờ Claude điền</button><button id="nt-suggest" title="Gemini phân tích mô tả và điền sẵn các ô (thầy duyệt rồi mới Thêm)">✨ Gợi ý điền</button><button class="primary" id="nt-add">Thêm việc</button></div>
    </div>
    <div class="toolbar">
      <select id="f-who"><option value="">Mọi agent</option></select>
      <select id="f-group"><option value="">Mọi nhóm</option></select>
      <select id="f-project"><option value="">Mọi dự án</option></select>
      <label style="display:flex;gap:6px;align-items:center;font-size:13px;color:var(--fg)"><input type="checkbox" id="f-done" style="width:auto"> hiện việc đã xong</label>
    </div>
    <div class="board" id="board"></div>
  </section>

  <section id="sec-review" hidden>
    <p class="hint" style="margin:0 0 10px">Kết quả agent đã nộp. <b>Duyệt</b> chuyển việc sang Xong; <b>Trả lại</b> chuyển việc về Mới (agent nhận lại ngay, việc từng ⚡ giao ngay thì vào lại hàng chờ) và chèn ghi chú của thầy lên đầu mô tả. Mỗi việc có link riêng (nút 🔗) để mở thẳng từ báo cáo hay tin nhắn.</p>
    <div class="rlist" id="rlist"></div>
    <div class="rdone" id="rdone" hidden></div>
  </section>

  <section id="sec-projects" hidden>
    <div class="form">
      <label>Tên dự án<input id="np-name" placeholder="VD: Đề tài T2025-03 mô hình laser"></label>
      <label>Nhóm<select id="np-group"></select></label>
      <label>Hạn<input type="date" id="np-due"></label>
      <label class="wide">Mục tiêu<textarea id="np-goal"></textarea></label>
      <div class="actions"><button class="primary" id="np-add">Thêm dự án</button></div>
    </div>
    <div class="plist" id="plist"></div>
  </section>

  <section id="sec-sanpham" hidden>
    <p class="hint" style="margin:0 0 10px">Mọi file, thư mục, PR mà agent đã nộp, lấy từ ô <b>Sản phẩm</b> (resultLink) và các đường dẫn trong kết quả. Bấm link để mở nơi lưu; bấm <b>Chi tiết</b> để xem việc.</p>
    <div class="toolbar">
      <input id="sp-q" placeholder="Tìm theo tên việc hoặc link…" style="width:auto;min-width:220px">
      <select id="sp-project"><option value="">Mọi dự án</option></select>
      <select id="sp-who"><option value="">Mọi agent</option></select>
      <label style="display:flex;gap:6px;align-items:center;font-size:13px;color:var(--fg)"><input type="checkbox" id="sp-xong" style="width:auto"> chỉ việc đã duyệt Xong</label>
    </div>
    <div class="splist" id="splist"></div>
  </section>

  <section id="sec-train" hidden><div id="train-box" aria-live="polite"></div></section>
  <section id="sec-huongdan" hidden>
    <div class="hdtim"><input type="search" id="hd-tim" placeholder="Tìm: train, điện thoại, .bat, 8766…" aria-label="Tìm trong hướng dẫn"><span class="hint">Mỗi công cụ một mục. Bấm vào địa chỉ hoặc đường dẫn để chép.</span></div>
    <div id="hd-box"></div>
  </section>

  <section id="sec-usage" hidden>
    <div class="usage-grid">
      <div class="panel">
        <h2>Tháng này so với hạn mức</h2>
        <div id="meters"></div>
        <p class="hint">Hạn mức sửa ở tài liệu <span class="num">config/budgets</span>; quản gia ghi số liệu ngày vào <span class="num">usage/YYYY-MM-DD</span>.</p>
      </div>
      <div class="panel">
        <h2>14 ngày gần nhất</h2>
        <div class="chart" id="chart"></div>
        <div class="legend" id="legend"></div>
      </div>
      <div class="panel" style="grid-column:1/-1">
        <h2>Ghi tiêu hao hôm nay</h2>
        <div class="form" style="margin:0;border:0;padding:0" id="usageForm"></div>
      </div>
      <div class="panel" style="grid-column:1/-1">
        <h2>Nhật ký ngày</h2>
        <div class="tablewrap"><table id="usageTable"></table></div>
      </div>
    </div>
  </section>

  <section id="sec-ban" hidden>
    <div class="panel" style="margin-bottom:12px">
      <div class="ban-ctl" style="justify-content:space-between">
        <h2 style="margin:0">Bàn làm việc — đội agent trên máy nhà</h2>
        <span class="ban-tram" id="ban-tram">Đang kiểm tra máy nhà…</span>
        <a class="oppm-nav" href="http://100.66.49.244:8766" target="_blank" rel="noopener" title="Bản đầy đủ chạy trên PC; mở được khi máy này đang bật NordVPN Meshnet (hoặc Tailscale: 100.67.181.36:8766)">Mở bàn đầy đủ ↗</a>
      </div>
      <p class="hint" style="margin:0">Yêu cầu gửi qua Hộp việc; trạm chuyển tiếp trên PC lấy về chạy bằng mô hình cục bộ rồi gửi kết quả lên dần. Không cần VPN. Cố vấn Claude/Anti và khoá API chỉ dùng ở bản đầy đủ.</p>
    </div>
        <div class="panel" id="dp-panel" style="margin-bottom:12px">
      <div class="ban-ctl" style="justify-content:space-between"><h2 style="margin:0">Quy trình thủ công (dự phòng khi Claude/Anti hết hạn mức)</h2><span class="ban-tram" id="dp-trang-thai"></span></div>
      <ol class="hint" style="margin:0;padding-left:18px">
        <li><b>Giao cho GPU</b> bằng form dưới: Ba Sáu (qwen3.6:27b) soạn trọn trên máy nhà, không tốn hạn mức.</li>
        <li><b>Phản biện</b> (tuỳ chọn): Hội đồng MetaGPT–CrewAI–ChatDev duyệt 2 vòng, Ba Sáu tự sửa theo phản biện.</li>
        <li><b>Kiểm chéo</b>: việc [GPU] tự được gemma4:26b (khác họ mô hình) kiểm khi Claude/Anti không kiểm được; câu hỏi trắc nghiệm thì dán vào ô "Kiểm đáp án" ở dưới.</li>
        <li><b>Duyệt</b> ở tab Chờ duyệt. Chưa đạt thì <b>Trả lại kèm ghi chú</b>: Ba Sáu tự làm lại theo ghi chú, lặp đến khi đạt.</li>
      </ol>
      <div class="ban-ctl"><input id="dp-ten" placeholder="Tên việc" style="flex:1;min-width:200px"><select id="dp-uu"><option value="3">Ưu tiên cao</option><option value="2" selected>Vừa</option><option value="1">Thấp</option></select></div>
      <textarea id="dp-yc" placeholder="Yêu cầu đầy đủ: sản phẩm gì, cho ai, độ dài, tiêu chí đạt…" style="min-height:60px;width:100%"></textarea>
      <div class="ban-ctl"><label><input type="checkbox" id="dp-mega">Hội đồng phản biện (Mega)</label><label><input type="checkbox" id="dp-html">Xuất A4 HTML</label>
        <button class="primary" id="dp-giao">⚡ Giao Ba Sáu làm ngay</button><button id="dp-chuyen" title="Chuyển các việc đang chờ của Claude/Antigravity sang Ba Sáu và giao ngay">Chuyển việc của Claude/Anti sang Ba Sáu</button></div>
    </div>
    <div class="ban-grid">
      <div class="panel">
        <h2>Chat với mô hình cục bộ</h2>
        <div class="ban-ctl">
          <select id="ban-model" title="Mô hình"><option value="qwen3.6:27b">qwen3.6:27b</option></select>
          <label><input type="checkbox" id="ban-web">Tìm web</label>
          <label><input type="checkbox" id="ban-docsau">Đọc sâu</label>
          <label><input type="checkbox" id="ban-think">Suy nghĩ</label>
          <select id="ban-ngan" title="Bộ não thứ hai"><option value="">Không dùng Bộ não</option></select>
          <select id="ban-nlm" title="Sổ tay NotebookLM"><option value="">Không hỏi NotebookLM</option></select>
          <button class="ghost" id="ban-nlm-tai" title="Tải danh sách sổ tay NotebookLM">↻ Sổ tay</button>
          <button class="ghost" id="ban-moi">Cuộc mới</button>
        </div>
        <div class="ban-log" id="ban-log"></div>
        <div class="ban-in">
          <textarea id="ban-cau" placeholder="Hỏi đội agent… (Ctrl+Enter để gửi)"></textarea>
          <div class="ban-ctl"><button class="primary" id="ban-gui">Gửi</button><button id="ban-huy" hidden>Huỷ</button><span class="hint" id="ban-cho"></span></div>
        </div>
      </div>
      <div style="display:grid;gap:12px;align-content:start">
        <div class="panel">
          <h2>Giao việc đội agent (CrewAI offline)</h2>
          <textarea id="doi-nv" placeholder="Nhiệm vụ cho đội 3 agent…" style="min-height:60px;width:100%"></textarea>
          <div class="ban-ctl"><label><input type="checkbox" id="doi-khongweb">Không tìm web</label><button class="primary" id="doi-giao">Giao việc</button><button class="ghost" id="doi-tai">↻ Danh sách</button></div>
          <div class="ban-ds" id="doi-ds"></div>
          <div id="doi-ct"></div>
        </div>
        <div class="panel">
          <h2>Kiểm đáp án (2 mô hình tự giải độc lập)</h2>
          <textarea id="kiem-de" placeholder="Đề (bắt buộc)" style="min-height:60px;width:100%"></textarea>
          <textarea id="kiem-bai" placeholder="Bài làm / đáp án cần kiểm (không bắt buộc)" style="min-height:50px;width:100%"></textarea>
          <div class="ban-ctl"><button class="primary" id="kiem-chay">Kiểm</button><span class="hint" id="kiem-cho"></span></div>
          <div id="kiem-kq"></div>
        </div>
      </div>
    </div>
  </section>

  <section id="sec-bso" hidden>
    <div class="panel" style="margin-bottom:12px">
      <div class="ban-ctl" style="justify-content:space-between">
        <h2 style="margin:0">Ba Sáu offline — trợ lý điều khiển máy nhà</h2>
        <span class="ban-tram" id="bso-tram">Đang kiểm tra máy nhà…</span>
      </div>
      <p class="hint" style="margin:0">Chạy trên 2×RTX 3060 (qwen3.6:27b), không tốn token Claude. Gõ việc cần làm trên máy nhà; mỗi lượt em làm tối đa 5 bước rồi báo cáo, bấm <b>Tiếp 5 bước</b> để làm tiếp. Việc rủi ro (ghi đè, xoá, chạy lệnh, dừng tiến trình) hiện hộp hỏi ngay trên trang này. Cùng một Ba Sáu offline với cửa sổ trên máy và việc giao trong tab Việc.</p>
    </div>
    <div class="panel">
      <div class="bso-log" id="bso-log" aria-live="polite"></div>
      <div class="bso-hoi" id="bso-hoi" role="alertdialog" aria-label="Ba Sáu offline xin phép" hidden></div>
      <div class="ban-in">
        <textarea id="bso-in" placeholder="Ví dụ: Tìm file có chữ 'hoa 11' trong D:\2026-Daykem (Enter để gửi, Shift+Enter xuống dòng)"></textarea>
        <div class="ban-ctl">
          <button class="primary" id="bso-gui">Gửi ⏎</button><button id="bso-tiep">Tiếp 5 bước</button><button id="bso-dung">Dừng</button><button id="bso-hoan">↶ Hoàn tác</button><button class="ghost" id="bso-moi">Việc mới</button>
          <label title="Chậm hơn, cho việc khó"><input type="checkbox" id="bso-ky"> Suy nghĩ kỹ</label><label title="Hỏi cả việc tạo / chuyển file"><input type="checkbox" id="bso-than"> Cẩn thận</label>
          <span class="hint" id="bso-tt"></span>
        </div>
        <div class="bso-goi" id="bso-goi"></div>
      </div>
    </div>
  </section>
  <section id="sec-giamsat" hidden>
    <div class="usage-grid gs-grid">
      <div class="panel" style="grid-column:1/-1">
        <h2>Máy nhà — mô hình cục bộ hôm nay</h2>
        <div class="gs-moi" id="gs-moi">Đang tải…</div>
        <div class="gs-kpi" id="gs-kpi"></div>
      </div>
      <div class="panel" style="grid-column:1/-1" id="gs-train-panel">
        <h2>Huấn luyện mô hình (train) trên GPU</h2>
        <div class="gs-moi" id="gs-train-tom">Đang tải…</div>
        <div class="gs-kpi" id="gs-train-kpi"></div>
        <div class="tablewrap"><table id="gs-train-buoc"></table></div>
        <h3 style="margin:14px 0 6px">Chương trình đang tính toán trên GPU</h3>
        <div class="tablewrap"><table id="gs-train-gpu"></table></div>
        <p class="hint">Mọi chương trình đang dùng GPU để tính (không kể chương trình chỉ vẽ cửa sổ như Explorer, Claude, Antigravity). Script riêng là việc không qua Ollama và không qua công cụ điều khiển train. Script có dòng <span class="num">so_buoc.tu_dong(...)</span> thì hiện đủ bước, loss, token ở bảng trên; script chưa có dòng đó thì chỉ biết nó đang chạy, ở card nào, từ lúc nào.</p>
        <h3 style="margin:14px 0 6px">Các lượt train gần đây</h3>
        <div class="tablewrap"><table id="gs-train-luot"></table></div>
        <p class="hint">Khi train, GPU nạp mô hình thẳng bằng Python, không qua Ollama, nên các ô "Lượt gọi", "Token ra" ở trên đứng yên dù GPU chạy hết công suất. Khung này lấy số từ sổ bước của công cụ điều khiển train. Một bước = một lần cập nhật trọng số sau khi học xong một lô mẫu. "Token đã học" là token đầu vào mô hình đã đọc, chỉ có ở lượt chạy từ 27/12/2026; lượt cũ chỉ có một dòng cho mỗi 5 bước.</p>
      </div>
      <div class="panel" style="grid-column:1/-1">
        <h2>Nhiệt độ &amp; phần cứng máy nhà</h2>
        <div class="pc-tom" id="gs-pc-tom"></div>
        <div class="pc-grid" id="gs-pc"></div>
        <p class="hint">Số đo từ LibreHardwareMonitor trên máy nhà, gửi kèm gói giám sát ~1 phút/lần. <b style="color:var(--warn)">Vàng</b> = nóng, <b style="color:var(--bad)">đỏ</b> = quá nóng (CPU ≥ 80/90°C, lõi GPU ≥ 80/87°C, điểm nóng GPU ≥ 90/100°C, SSD ≥ 70/80°C, cảm biến mainboard ≥ 60/75°C). "cao nhất" = cao nhất từ lúc LibreHardwareMonitor chạy.</p>
      </div>
      <div class="panel"><h2>Theo model (7 ngày)</h2><div class="tablewrap"><table id="gs-model"></table></div></div>
      <div class="panel"><h2>Theo agent (7 ngày)</h2><div class="tablewrap"><table id="gs-agent"></table></div>
        <p class="hint">Agent và việc lấy từ header <span class="num">X-Agent</span>, <span class="num">X-Viec</span> mà script gửi kèm khi gọi Ollama.</p></div>
      <div class="panel"><h2>Theo ngày</h2><div class="tablewrap"><table id="gs-ngay"></table></div></div>
      <div class="panel"><h2>Theo việc trong Hộp việc</h2><div class="tablewrap"><table id="gs-viec"></table></div></div>
      <div class="panel" style="grid-column:1/-1"><h2>Lượt gọi gần đây</h2><div class="tablewrap"><table id="gs-goi"></table></div></div>
    </div>
  </section>

  <aside class="drawer" id="drawer" hidden></aside>
</main>
<div class="toast" id="toast"></div>

<script>
const WHO = {
  claude:{n:"Claude quản gia",unit:"token",budget:"claude_tokens"},
  gemini:{n:"Gemini API",unit:"token",budget:"gemini_tokens"},
  notebooklm:{n:"NotebookLM",unit:"truy vấn",budget:"nlm_queries"},
  antigravity:{n:"Antigravity",unit:"credit",budget:"agy_credits"},
  spark:{n:"Gemini Spark",unit:"tác vụ",budget:"spark_tasks"},
  "ba-sau":{n:"Ba Sáu (máy nhà)",unit:"lượt",budget:"local_calls"},
  "ba-sau-offline":{n:"Ba Sáu offline (GPU, 0 token)",unit:"lượt",budget:"local_calls"},
  "co-van":{n:"Cố vấn (Opus)",unit:"token",budget:"opus_tokens"},
  tuan:{n:"Tuấn",unit:"",budget:""}
};
const USAGE_KEYS = ["claude_tokens","opus_tokens","gemini_tokens","agy_credits","nlm_queries","spark_tasks","local_calls"];
const USAGE_WHO = {claude_tokens:"claude",opus_tokens:"co-van",gemini_tokens:"gemini",agy_credits:"antigravity",nlm_queries:"notebooklm",spark_tasks:"spark",local_calls:"ba-sau"};
const USAGE_LABEL = {claude_tokens:"Claude (token)",opus_tokens:"Cố vấn Opus (token)",gemini_tokens:"Gemini API (token)",agy_credits:"Antigravity (credit)",nlm_queries:"NotebookLM (truy vấn)",spark_tasks:"Spark (tác vụ)",local_calls:"Ba Sáu – mô hình cục bộ (lượt)"};
const GROUPS = {"nghien-cuu":"Nghiên cứu & công bố","giang-day":"Giảng dạy & thực địa","edtech":"Lập trình EdTech","quan-ly":"Quản lý & báo cáo"};
const STATUS = {moi:"Mới",dang_lam:"Đang làm",cho_duyet:"Chờ duyệt",chan:"Bị chặn",xong:"Xong"};
const DEFAULT_BUDGETS = {claude_tokens:2000000,opus_tokens:300000,gemini_tokens:5000000,agy_credits:1000,nlm_queries:1200,spark_tasks:300,local_calls:30000};

let agents=[], hangDoi={}, oppmIdx={plans:{},tasks:{}};
const GAP=[["ba-sau","Ba Sáu"],["ba-sau-offline","Ba Sáu offline"],["claude","Claude"],["antigravity","Anti"]];
const AGST={ranh:["Rảnh","var(--good)"],dang_lam:["Đang làm","var(--accent)"],het_han_muc:["Hết hạn mức","var(--warn)"],chua_dang_nhap:["Chưa đăng nhập","var(--warn)"],tam_dung:["Tạm dừng","var(--warn)"],loi:["Lỗi","var(--bad)"],mat_ket_noi:["Mất kết nối máy nhà","var(--bad)"],chua_ket_noi:["Chưa chạy trạm giao ngay","var(--muted)"]};
let db=null, tasks=[], projects=[], usage=[], budgets=DEFAULT_BUDGETS, sel=null, tab="tasks", canWrite=true;
const $=s=>document.querySelector(s);
const esc=s=>String(s??"").replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
const fmt=n=>new Intl.NumberFormat("vi-VN").format(Math.round(n||0));
const today=()=>new Date().toISOString().slice(0,10);
const toast=m=>{const t=$("#toast");t.textContent=m;t.classList.add("on");clearTimeout(t._h);t._h=setTimeout(()=>t.classList.remove("on"),1800)};

function fillSelects(){
  const who=Object.entries(WHO).map(([k,v])=>`<option value="${k}">${v.n}</option>`).join("");
  const grp=Object.entries(GROUPS).map(([k,v])=>`<option value="${k}">${v}</option>`).join("");
  $("#nt-who").innerHTML=who; $("#f-who").insertAdjacentHTML("beforeend",who);
  $("#nt-group").innerHTML=grp; $("#np-group").innerHTML=grp; $("#f-group").insertAdjacentHTML("beforeend",grp);
  $("#usageForm").innerHTML=USAGE_KEYS.map(k=>`<label>${USAGE_LABEL[k]}<input type="number" min="0" id="u-${k}" placeholder="0"></label>`).join("")
    +`<label class="wide">Ghi chú<input id="u-note" placeholder="VD: 3 phiên quản gia, 1 lần hỏi cố vấn"></label><div class="actions"><button class="primary" id="u-save">Lưu cho hôm nay</button></div>`;
}
function projectOptions(){
  const o=projects.map(p=>`<option value="${p.id}">${esc(p.name)}</option>`).join("");
  const a=$("#nt-project").value, b=$("#f-project").value;
  $("#nt-project").innerHTML='<option value="">— không —</option>'+o;
  $("#f-project").innerHTML='<option value="">Mọi dự án</option>'+o;
  if(a&&projects.some(p=>p.id===a))$("#nt-project").value=a;
  if(b&&projects.some(p=>p.id===b))$("#f-project").value=b;
  syncOppmNav();
}

function renderStrip(){
  const open=tasks.filter(t=>t.status!=="xong");
  const late=open.filter(t=>t.due&&t.due<today()).length;
  const review=tasks.filter(t=>t.status==="cho_duyet").length;
  const m=monthTotals();
  const pct=k=>budgets[k]?Math.round(100*(m[k]||0)/budgets[k]):0;
  $("#strip").innerHTML=[
    ["Việc đang mở",open.length,late?`${late} quá hạn`:"không quá hạn",late?"bad":""],
    ["Chờ Tuấn duyệt",review,review?"bấm để duyệt →":"kết quả agent đã trả","review"],
    ["Claude tháng này",pct("claude_tokens")+"%",fmt(m.claude_tokens)+" / "+fmt(budgets.claude_tokens)+" token",pct("claude_tokens")>80?"bad":""],
    ["Gemini API",pct("gemini_tokens")+"%",fmt(m.gemini_tokens)+" token",""],
    ["NotebookLM hôm nay",(usage.find(u=>u.id===today())||{}).nlm_queries||0,"/ 50 truy vấn (free)",""]
  ].map(([l,v,s,c])=>`<div class="tile${c==="review"?" link":""}" ${c==="review"?'data-go="#duyet" tabindex="0" role="link"':""}><div class="eyebrow">${l}</div><div class="v num" style="${c==="bad"?"color:var(--bad)":(c==="review"&&v?"color:var(--warn)":"")}">${v}</div><div class="s">${s}</div></div>`).join("");
  const b=$("#review-badge");b.hidden=!review;b.textContent=review;
}
function monthTotals(){
  const ym=today().slice(0,7), out={};
  usage.filter(u=>u.id.startsWith(ym)).forEach(u=>USAGE_KEYS.forEach(k=>out[k]=(out[k]||0)+(+u[k]||0)));
  return out;
}

function renderBoard(){
  const fw=$("#f-who").value, fg=$("#f-group").value, fp=$("#f-project").value, showDone=$("#f-done").checked;
  const list=tasks.filter(t=>(!fw||t.who===fw)&&(!fg||t.group===fg)&&(!fp||t.projectId===fp)&&(showDone||t.status!=="xong"));
  const cols=Object.keys(STATUS).filter(s=>showDone||s!=="xong");
  if(!tasks.length){
    $("#board").innerHTML=`<div class="empty" style="grid-column:1/-1"><b>Chưa có việc nào.</b><span>Thêm việc ở trên, hoặc để Claude quản gia ghi vào kho (bộ sưu tập <span class="num">tasks</span>).</span></div>`;return;
  }
  $("#board").innerHTML=cols.map(s=>{
    const items=list.filter(t=>t.status===s).sort((a,b)=>(b.priority||2)-(a.priority||2)||String(a.due||"9").localeCompare(String(b.due||"9")));
    return `<div class="col"><h3><span>${STATUS[s]}</span><span class="num">${items.length}</span></h3>${items.map(card).join("")||'<div class="hint" style="padding:4px">—</div>'}</div>`;
  }).join("");
}
function card(t){
  const p=projects.find(p=>p.id===t.projectId);
  const late=t.due&&t.due<today()&&t.status!=="xong";
  return `<div class="card who-${esc(t.who)} ${sel===t.id?"sel":""}" data-id="${t.id}" tabindex="0">
    <div class="t">${esc(t.title)}</div>
    <div class="m"><span class="chip who">${esc((WHO[t.who]||{}).n||t.who)}</span>${t.priority==3?'<span class="chip p3">Cao</span>':""}${t.due?`<span class="chip ${late?"late":""} num">${esc(t.due)}</span>`:""}${p?`<span>${esc(p.name)}</span>`:""}${((oppmIdx.tasks||{})[t.id]||[]).slice(0,1).map(r=>`<a class="oppm-tag" href="${oppmUrl(r.projectId,r.rowId)}" title="OPPM dòng ${r.rowNo}: ${esc(r.title)}" onclick="event.stopPropagation()">OPPM·${r.rowNo}</a>`).join("")}</div>
    ${spTag(t)}${gapRow(t)}
  </div>`;
}

function gapInfo(t){
  if(!t.gapAt||!(t.status==="moi"||t.status==="dang_lam"))return null;
  const q=(hangDoi[t.gapWho]||[]).find(x=>x.id===t.id);
  return {who:t.gapWho,run:t.status==="dang_lam",pos:q?q.viTri:0};
}
function gapRow(t){
  if(!canWrite||t.status==="xong")return"";
  const g=gapInfo(t), ten=w=>(GAP.find(x=>x[0]===w)||[w,w])[1];
  if(g&&g.run)return `<div class="gap"><span class="q run">⚡ ${esc(ten(g.who))} đang làm</span></div>`;
  if(g)return `<div class="gap"><span class="q">⚡ Hàng chờ ${g.pos?"#"+g.pos+" ":""}của ${esc(ten(g.who))}</span><button data-gap-huy="${t.id}" title="Rút khỏi hàng chờ giao ngay">Huỷ</button></div>`;
  return `<div class="gap">${GAP.map(([w,n])=>`<button class="g who-${w}" data-gap="${w}" data-id="${t.id}" title="Giao ngay cho ${n}: làm liền nếu rảnh, bận thì xếp hàng">⚡ ${n}</button>`).join("")}</div>`;
}
function renderAgents(){
  const el=$("#agbar"); if(!el)return;
  if(!agents.length){el.innerHTML="";return;}
  el.innerHTML=agents.map(a=>{
    const [nhan,mau]=AGST[a.state]||[a.state,"var(--muted)"], ten=(GAP.find(x=>x[0]===a.who)||[a.who,a.who])[1];
    let phu=a.state==="dang_lam"&&a.taskTitle?a.taskTitle:(a.note||"");
    if(a.until)phu+=(phu?" · ":"")+"đến "+fmtWhen(a.until);
    return `<div class="ag who-${esc(a.who)}"><div class="h"><span>${esc(ten)}</span><span class="st" style="color:${mau}">${esc(nhan)}</span></div>
      <div class="tt" title="${esc(phu)}">${esc(phu)||"&nbsp;"}</div><div class="tt">${a.cho?`⚡ ${a.cho} việc đang chờ`:"Hàng chờ trống"}</div></div>`;
  }).join("");
}
async function loadAgents(){
  try{const r=await api("agents");agents=r.agents||[];hangDoi=r.hang_doi||{};renderAgents();}catch(e){}
}
async function giaoNgay(id,who){
  try{const r=await api("giao_ngay","POST",{id,who});const q=(r.hang_doi||[]).filter(x=>x.status==="moi");
    const ag=agents.find(a=>a.who===who);toast(ag&&ag.state==="ranh"&&q.length<=1?"Đã giao — agent sẽ nhận trong vài giây":"Đã xếp hàng chờ #"+((q.find(x=>x.id===id)||{}).viTri||q.length));
    await refresh();}catch(e){toast("Không giao được: "+e.message)}
}

function oppmUrl(pid,rid){return "oppm.php?p="+encodeURIComponent(pid)+(rid?"#dong-"+encodeURIComponent(rid):"");}
function oppmLinks(t){
  const rows=(oppmIdx.tasks||{})[t.id]||[];
  if(rows.length)return `<div class="oppm-link"><span class="hint">Trong OPPM:</span>${rows.map(r=>`<a href="${oppmUrl(r.projectId,r.rowId)}" title="Mở ma trận OPPM tại dòng này">Dòng ${r.rowNo} · ${esc(r.title)} ↗</a>`).join("")}</div>`;
  if(t.projectId&&(oppmIdx.plans||{})[t.projectId])return `<div class="oppm-link"><span class="hint">Dự án có OPPM nhưng việc này chưa gắn vào dòng nào.</span><a href="${oppmUrl(t.projectId)}#chua-gan">Gắn trong OPPM ↗</a></div>`;
  return "";
}
function renderDrawer(){
  const d=$("#drawer"), t=tasks.find(x=>x.id===sel);
  if(!t){d.hidden=true;$("#main").classList.remove("with-drawer");return;}
  d.hidden=false;$("#main").classList.add("with-drawer");
  const u=t.usage||{};
  d.innerHTML=`<div style="display:flex;justify-content:space-between;gap:8px;align-items:start"><h2 style="overflow-wrap:anywhere">${esc(t.title)}</h2><button class="ghost" id="d-close" aria-label="Đóng">✕</button></div>
  <div class="row">
    <label>Trạng thái<select id="d-status">${Object.entries(STATUS).map(([k,v])=>`<option value="${k}" ${t.status===k?"selected":""}>${v}</option>`).join("")}</select></label>
    <label>Giao cho<select id="d-who">${Object.entries(WHO).map(([k,v])=>`<option value="${k}" ${t.who===k?"selected":""}>${v.n}</option>`).join("")}</select></label>
    <label>Ưu tiên<select id="d-pri">${[1,2,3].map(n=>`<option value="${n}" ${(t.priority||2)==n?"selected":""}>${["","Thấp","Vừa","Cao"][n]}</option>`).join("")}</select></label>
    <label>Hạn<input type="date" id="d-due" value="${esc(t.due||"")}"></label>
  </div>
  ${oppmLinks(t)}
  <label>Mô tả / yêu cầu<textarea id="d-desc">${esc(t.desc||"")}</textarea></label>
  <div><div class="eyebrow">Kết quả agent trả về</div><div class="result">${t.result?esc(t.result):'<span class="hint">Chưa có. Agent sẽ ghi vào trường <span class="num">result</span>; link sản phẩm ở <span class="num">resultLink</span>.</span>'}</div>
  ${t.resultLink?`<div class="hint" style="margin-top:4px;overflow-wrap:anywhere">Sản phẩm: <a href="${esc(t.resultLink)}" target="_blank" rel="noopener">${esc(t.resultLink)}</a></div>`:""}</div>
  <div class="hint">Tiêu hao cho việc này: ${USAGE_KEYS.filter(k=>u[k]).map(k=>`<span class="num">${fmt(u[k])}</span> ${USAGE_LABEL[k].toLowerCase()}`).join(" · ")||"chưa ghi"}</div>
  <div class="hint num">id: ${esc(t.id)} · tạo ${esc((t.created_at||"").slice(0,16).replace("T"," "))}${t.updated_at?" · sửa "+esc(t.updated_at.slice(0,16).replace("T"," ")):""}</div>
  ${t.status==="cho_duyet"?`<button class="ok" id="d-review">Duyệt / trả lại việc này →</button>`:""}
  <div class="actions"><button id="d-del">Xoá</button><button class="primary" id="d-save">Lưu</button></div>`;
  $("#d-close").onclick=()=>{sel=null;renderBoard();renderDrawer();if(location.hash.startsWith("#viec-"))history.replaceState(null,"",location.pathname)};
  if($("#d-review"))$("#d-review").onclick=()=>{location.hash="#duyet-"+t.id};
  $("#d-save").onclick=async()=>{
    await write({action:"task",qs:{id:t.id}},{status:$("#d-status").value,who:$("#d-who").value,priority:+$("#d-pri").value,due:$("#d-due").value||"",desc:$("#d-desc").value},"Đã lưu");
  };
  $("#d-del").onclick=async()=>{
    if(d.dataset.confirm!==t.id){d.dataset.confirm=t.id;$("#d-del").textContent="Bấm lần nữa để xoá";return;}
    sel=null;await write({action:"task",method:"DELETE",qs:{id:t.id}},{id:t.id},"Đã xoá");
  };
}

// ---------- Chờ duyệt ----------
const rstate={}; let reviewedRecent=[]; let flashId=null;
function parseResult(r){
  r=String(r||"").trim(); const iV=r.search(/VẤN ĐỀ\s*:/), iQ=r.search(/CẦN QUYẾT ĐỊNH\s*:/);
  const ends=[iV,iQ].filter(i=>i>=0).sort((a,b)=>a-b);
  const kq=r.slice(0,ends.length?ends[0]:undefined).replace(/^KẾT QUẢ\s*:\s*/,"").trim();
  const vd=iV>=0?r.slice(iV,iQ>iV?iQ:undefined).replace(/^VẤN ĐỀ\s*:\s*/,"").trim():"";
  const qd=iQ>=0?r.slice(iQ,iV>iQ?iV:undefined).replace(/^CẦN QUYẾT ĐỊNH\s*:\s*/,"").trim():"";
  return {kq,vd,qd};
}
const needDecision=qd=>!!qd&&!/^không\b/i.test(qd);
function linkLabel(u){
  let m=u.match(/github\.com\/[^/]+\/([^/]+)\/pull\/(\d+)/); if(m) return "PR #"+m[2]+" ("+m[1]+")";
  if(/drive\.google\.com\/drive\/folders/.test(u)) return "Thư mục Drive";
  if(/docs\.google\.com\/spreadsheets/.test(u)) return "Google Sheet";
  if(/docs\.google\.com\/document/.test(u)) return "Google Doc";
  if(/docs\.google\.com\/presentation/.test(u)) return "Google Slides";
  if(/drive\.google\.com\/file/.test(u)) return "File Drive";
  try{return new URL(u).hostname.replace(/^www\./,"")}catch{return "Mở link"}
}
function taskLinks(t){
  const found=String(t.result||"").match(/https?:\/\/[^\s)"'\]<>]+/g)||[];
  return [...new Set([t.resultLink,...found].filter(Boolean).map(u=>u.replace(/[.,;:]+$/,"")))].filter(u=>/^https?:\/\//.test(u));
}
const permalink=(id)=>location.origin+location.pathname+"#duyet-"+id;
function fmtWhen(s){if(!s)return"";const d=new Date(s);return isNaN(d)?s:d.toLocaleString("vi-VN",{hour:"2-digit",minute:"2-digit",day:"2-digit",month:"2-digit"});}
function renderReview(){
  const box=$("#rlist"); if(!box) return;
  if(box.contains(document.activeElement)&&document.activeElement.tagName==="TEXTAREA") return; // đang gõ ghi chú: không vẽ lại
  const list=tasks.filter(t=>t.status==="cho_duyet").sort((a,b)=>(needDecision(parseResult(b.result).qd)-needDecision(parseResult(a.result).qd))||String(b.updated_at||"").localeCompare(String(a.updated_at||"")));
  if(!list.length){box.innerHTML=`<div class="empty"><b>Không còn việc nào chờ duyệt.</b><span>Khi agent nộp kết quả, việc sẽ hiện ở đây.</span></div>`;}
  else box.innerHTML=list.map(t=>{
    const st=rstate[t.id]||(rstate[t.id]={mode:"",note:"",open:false,busy:false,msg:""});
    const r=parseResult(t.result), need=needDecision(r.qd), p=projects.find(p=>p.id===t.projectId), links=taskLinks(t);
    let act;
    if(st.mode==="approve") act=`<span>Duyệt và chuyển sang <b>Xong</b>?</span><button class="ok" data-r="approve-go" ${st.busy?"disabled":""}>${st.busy?"Đang ghi…":"Xác nhận duyệt"}</button><button class="ghost" data-r="cancel">Huỷ</button>`;
    else if(st.mode==="return") act=`<label class="wide" style="flex-basis:100%">Cần sửa gì? (agent sẽ đọc ghi chú này)<textarea id="rn-${esc(t.id)}" data-r="note">${esc(st.note)}</textarea></label><button class="primary" data-r="return-go" ${st.busy?"disabled":""}>${st.busy?"Đang ghi…":"Gửi trả lại"}</button><button class="ghost" data-r="cancel">Huỷ</button>`;
    else act=`<button class="ok" data-r="approve">✓ Duyệt</button><button data-r="return">↩ Trả lại sửa</button><span class="grow"></span><button class="ghost" data-r="detail" title="Mở trong bảng Việc">Chi tiết</button><button class="ghost" data-r="copy" title="Chép link tới việc này">🔗 Link</button>`;
    return `<article class="rcard who-${esc(t.who)} ${flashId===t.id?"flash":""}" id="duyet-${esc(t.id)}" data-id="${esc(t.id)}">
      <div class="m"><span class="chip who">${esc((WHO[t.who]||{}).n||t.who)}</span>${need?'<span class="chip" style="color:var(--warn)">Cần thầy quyết định</span>':""}${t.due?`<span class="chip num ${t.due<today()?"late":""}">Hạn ${esc(t.due)}</span>`:""}${p?`<span>${esc(p.name)}</span>`:""}<span>nộp ${esc(fmtWhen(t.updated_at))}</span></div>
      <a class="t" href="#duyet-${esc(t.id)}" style="color:inherit;text-decoration:none">${esc(t.title)}</a>
      <div class="rblock ${st.open?"":"clamp"}"><div class="eyebrow">Kết quả</div><p>${esc(r.kq||"(agent chưa ghi kết quả)")}</p></div>
      ${st.open&&r.vd?`<div class="rblock"><div class="eyebrow">Vấn đề</div><p>${esc(r.vd)}</p></div>`:""}
      ${r.qd?`<div class="rblock q ${need?"need":""}"><div class="eyebrow">Cần quyết định</div><p>${esc(r.qd)}</p></div>`:""}
      <button class="link" data-r="toggle">${st.open?"Thu gọn":"Xem đầy đủ kết quả"+(r.vd?" và vấn đề":"")}</button>
      ${links.length?`<div class="rlinks">${links.map(u=>`<a href="${esc(u)}" target="_blank" rel="noopener">↗ ${esc(linkLabel(u))}</a>`).join("")}</div>`:""}
      <div class="ractions">${act}</div>
      ${st.msg?`<div class="hint" style="color:var(--bad)">${esc(st.msg)}</div>`:""}
    </article>`;
  }).join("");
  const d=$("#rdone"); d.hidden=!reviewedRecent.length;
  d.innerHTML=reviewedRecent.length?`<div class="eyebrow" style="margin-top:8px">Vừa xử lý</div>`+reviewedRecent.map(x=>`<div>${x.decision==="approve"?"✓ Đã duyệt":"↩ Đã trả lại"} — ${esc(x.title)} <span class="num">${esc(x.at)}</span></div>`).join(""):"";
}
async function reviewAct(id,decision){
  const st=rstate[id], t=tasks.find(x=>x.id===id); if(!st||!t) return;
  if(decision==="return"&&!st.note.trim()){st.msg="Ghi chú cần sửa gì trước khi trả lại.";renderReview();return;}
  st.busy=true;st.msg="";renderReview();
  try{
    await api("review","POST",{id,decision,note:decision==="return"?st.note:""});
    reviewedRecent.unshift({title:t.title,decision,at:new Date().toLocaleTimeString("vi-VN",{hour:"2-digit",minute:"2-digit"})});reviewedRecent=reviewedRecent.slice(0,8);
    delete rstate[id]; toast(decision==="approve"?"Đã duyệt — chuyển Xong":"Đã trả lại — chuyển Đang làm");
    if(location.hash==="#duyet-"+id) history.replaceState(null,"",location.pathname+"#duyet");
    await refresh();
  }catch(e){st.busy=false;st.msg="Ghi thất bại: "+e.message+". Bấm tải lại trang để kiểm tra trước khi thử lần nữa.";renderReview();}
}
// ---------- Tab Ba Sáu offline: gửi lệnh qua Hộp việc, trạm trên máy nhà chạy trên GPU rồi gửi diễn biến về ----------
let bsoSau=0, bsoTimer=null, bsoTT={};
const BSO_GOI=["Máy đang thế nào? GPU, RAM, ổ đĩa","Tìm file có chữ 'hoa 11' trong D:\\2026-Daykem","Thư mục Downloads có gì mới hôm nay?","Liệt kê các app trong Kho ứng dụng"];
function bsoDong(x){const d=document.createElement("div");d.className=x.loai;d.textContent=({thay:"Thầy: ",loi:"⚠ ",he:"· "}[x.loai]||"")+x.noiDung;return d;}
async function bsoTai(){
  let r;try{r=await api("bso_xem","GET",null,{sau:bsoSau});}catch(e){$("#bso-tram").textContent="Lỗi: "+e.message;return;}
  const log=$("#bso-log"),xuong=log.scrollTop+log.clientHeight>=log.scrollHeight-40;
  if(bsoSau===0){log.innerHTML="";if(!r.tin.length)log.appendChild(bsoDong({loai:"he",noiDung:"Chào thầy. Gõ việc cần làm trên máy nhà rồi bấm Gửi."}));}
  r.tin.forEach(x=>{log.appendChild(bsoDong(x));bsoSau=Math.max(bsoSau,x.id)});
  if(r.tin.length&&(xuong||bsoSau===r.tin[r.tin.length-1].id))log.scrollTop=log.scrollHeight;
  bsoTT=r.tt||{};const tram=r.tram||{},s=bsoTT.trangThai||"ranh",ban=s==="dang_lam"||s==="hoi",on=!!tram.trucTuyen;
  const tr=$("#bso-tram");tr.textContent=on?"● Máy nhà đang kết nối":"● Mất kết nối máy nhà (trạm Ba Sáu offline không chạy)";tr.style.color=on?"var(--good)":"var(--bad)";
  $("#bso-tt").textContent=s==="dang_lam"?(bsoTT.ghiChu||"Đang làm…"):s==="hoi"?"Đang chờ thầy trả lời":s==="loi"?("Lỗi: "+(bsoTT.ghiChu||"")):bsoTT.conViec?"Còn việc — bấm “Tiếp 5 bước” nếu muốn làm tiếp":"Sẵn sàng";
  $("#bso-gui").disabled=ban||!on;$("#bso-tiep").disabled=ban||!on||!bsoTT.conViec;$("#bso-dung").disabled=!ban;$("#bso-hoan").disabled=ban||!on;$("#bso-moi").disabled=ban;
  const h=$("#bso-hoi");
  if(s==="hoi"&&bsoTT.cauHoi){if(h.dataset.q!==bsoTT.cauHoi){h.dataset.q=bsoTT.cauHoi;h.innerHTML=`<b>Ba Sáu offline xin phép</b><pre>${esc(bsoTT.cauHoi)}</pre><div class="ban-ctl"><button class="primary" data-bso-tl="1">Có, đồng ý</button><button data-bso-tl="0">Không</button></div>`;}h.hidden=false;}
  else{h.hidden=true;h.dataset.q="";}
}
async function bsoLenh(lenh,thamSo={}){try{await api("bso_gui","POST",{lenh,thamSo});await bsoTai();}catch(e){toast(e.message)}}
function bsoChon(){return {nghiKy:$("#bso-ky").checked,canThan:$("#bso-than").checked};}
function bsoMo(){
  if(!$("#bso-goi").childElementCount)$("#bso-goi").innerHTML='<span class="hint">Gợi ý:</span>'+BSO_GOI.map(s=>`<button class="ghost" data-bso-goi="${esc(s)}">${esc(s)}</button>`).join("");
  bsoTai();
  if(!bsoTimer)bsoTimer=setInterval(()=>{if(tab==="bso"&&document.visibilityState==="visible"&&!$("#app").hidden)bsoTai()},1500);
}
$("#bso-gui").onclick=()=>{const v=$("#bso-in").value.trim();if(!v)return;$("#bso-in").value="";bsoLenh("gui",{viec:v,...bsoChon()});};
$("#bso-in").addEventListener("keydown",e=>{if(e.key==="Enter"&&!e.shiftKey&&!e.isComposing){e.preventDefault();$("#bso-gui").click();}});
$("#bso-tiep").onclick=()=>bsoLenh("tiep",bsoChon());
$("#bso-dung").onclick=()=>bsoLenh("dung");
$("#bso-hoan").onclick=()=>{if(confirm("Hoàn tác thao tác thay đổi gần nhất của Ba Sáu offline (chuyển / ghi đè / xoá / tạo file)?"))bsoLenh("hoan_tac");};
$("#bso-moi").onclick=async()=>{if(!confirm("Bắt đầu việc mới? Ba Sáu offline sẽ quên cuộc trò chuyện trước."))return;await bsoLenh("moi");bsoSau=0;await bsoTai();};
$("#bso-hoi").addEventListener("click",e=>{const b=e.target.closest("[data-bso-tl]");if(!b)return;$("#bso-hoi").hidden=true;bsoLenh("tra_loi",{co:b.dataset.bsoTl==="1"});});
$("#bso-goi").addEventListener("click",e=>{const b=e.target.closest("[data-bso-goi]");if(b){$("#bso-in").value=b.dataset.bsoGoi;$("#bso-in").focus();}});
function selectTab(name){
  tab=name;document.querySelectorAll(".tabs button").forEach(x=>x.setAttribute("aria-selected",x.dataset.tab===name));
  ["tasks","review","projects","sanpham","usage","ban","bso","giamsat","train","huongdan"].forEach(s=>$("#sec-"+s).hidden=s!==name);try{localStorage.setItem("hv-tab",name)}catch{};renderAll();if(name==="train"&&!$("#app").hidden)loadTrain();if(name==="huongdan"&&huongDan)renderHuongDan();if(name==="bso"&&!$("#app").hidden)bsoMo();
}
function syncOppmNav(){const fp=$("#f-project")?.value||"";$("#oppm-nav").href=fp?oppmUrl(fp):"oppm.php";}
function applyHash(){
  const h=decodeURIComponent(location.hash||"");
  if(h==="#train"){selectTab("train");return;}
  if(h==="#san-pham"||h.startsWith("#san-pham-")){spFlash=h.slice(10);selectTab("sanpham");return;}
  if(h==="#ba-sau-offline"){selectTab("bso");return;}
  if(h==="#huong-dan"||h.startsWith("#huong-dan-")){hdMo=h.slice(11);selectTab("huongdan");return;}
  if(h==="#duyet"){selectTab("review");window.scrollTo({top:0});return;}
  let m=h.match(/^#duyet-([A-Za-z0-9_-]+)$/);
  if(m){selectTab("review");flashId=m[1];renderReview();const c=document.getElementById("duyet-"+m[1]);
    if(c){c.scrollIntoView({block:"start",behavior:matchMedia("(prefers-reduced-motion: reduce)").matches?"auto":"smooth"});}
    else if(tasks.length){const t=tasks.find(x=>x.id===m[1]);toast(t?("Việc này đang ở trạng thái "+(STATUS[t.status]||t.status)):"Không tìm thấy việc này");}
    return;}
  m=h.match(/^#viec-([A-Za-z0-9_-]+)$/);
  if(m){selectTab("tasks");sel=m[1];renderBoard();renderDrawer();return;}
  m=h.match(/^#du-an-([A-Za-z0-9_-]+)$/);
  if(m){selectTab("tasks");const f=$("#f-project");if([...f.options].some(o=>o.value===m[1])){f.value=m[1];$("#f-done").checked=true;}renderBoard();syncOppmNav();return;}
}

function spTag(t){
  const l=taskLinks(t); if(!l.length)return"";
  return `<div class="m" style="margin-top:4px"><a class="sp-tag" href="${esc(l[0])}" target="_blank" rel="noopener" title="${esc(l[0])}" onclick="event.stopPropagation()">📎 ${esc(linkLabel(l[0]))}</a>${l.length>1?`<a class="sp-tag" href="#san-pham-${esc(t.id)}" title="Xem đủ ${l.length} link ở tab Sản phẩm" onclick="event.stopPropagation()">+${l.length-1}</a>`:""}</div>`;
}
let spFlash="";
function renderSanPham(){
  const box=$("#splist"); if(!box)return;
  const op=projects.map(p=>`<option value="${esc(p.id)}">${esc(p.name)}</option>`).join(""), sp=$("#sp-project"), sw=$("#sp-who");
  const a=sp.value; sp.innerHTML='<option value="">Mọi dự án</option>'+op; if([...sp.options].some(o=>o.value===a))sp.value=a;
  const b=sw.value; sw.innerHTML='<option value="">Mọi agent</option>'+Object.entries(WHO).map(([k,v])=>`<option value="${k}">${esc(v.n)}</option>`).join(""); sw.value=b;
  const q=$("#sp-q").value.trim().toLowerCase(), onlyDone=$("#sp-xong").checked;
  const list=tasks.map(t=>({t,l:taskLinks(t)})).filter(x=>x.l.length&&(!sp.value||x.t.projectId===sp.value)&&(!sw.value||x.t.who===sw.value)&&(!onlyDone||x.t.status==="xong")
    &&(!q||(x.t.title+" "+x.l.join(" ")).toLowerCase().includes(q)))
    .sort((x,y)=>String(y.t.updated_at||"").localeCompare(String(x.t.updated_at||"")));
  if(!list.length){box.innerHTML=`<div class="empty"><b>Chưa có sản phẩm nào khớp.</b><span>Khi agent nộp kết quả kèm link (Drive, Docs, PR…), link sẽ hiện ở đây.</span></div>`;return;}
  box.innerHTML=list.map(({t,l})=>{const p=projects.find(p=>p.id===t.projectId);
    return `<article class="sp who-${esc(t.who)}${spFlash===t.id?" flash":""}" id="san-pham-${esc(t.id)}"><div><b>${esc(t.title)}</b></div>
    <div class="hint"><span class="chip">${esc(STATUS[t.status]||t.status)}</span> ${esc((WHO[t.who]||{}).n||t.who)}${p?" · "+esc(p.name):""}${t.updated_at?" · cập nhật "+esc(fmtWhen(t.updated_at)):""} · <a href="#viec-${esc(t.id)}">Chi tiết</a></div>
    <div class="lk">${l.map(u=>`<a href="${esc(u)}" target="_blank" rel="noopener" title="${esc(u)}">📎 ${esc(linkLabel(u))}</a>`).join("")}</div></article>`;}).join("");
  if(spFlash){const c=document.getElementById("san-pham-"+spFlash);if(c)c.scrollIntoView({block:"center"});spFlash="";}
}
function renderProjects(){
  const el=$("#plist");
  if(!projects.length){el.innerHTML=`<div class="empty"><b>Chưa có dự án.</b><span>Dự án gom nhiều việc; tiến độ tính theo số việc đã xong.</span></div>`;return;}
  el.innerHTML=projects.map(p=>{
    const ts=tasks.filter(t=>t.projectId===p.id), done=ts.filter(t=>t.status==="xong").length, pct=ts.length?Math.round(100*done/ts.length):0;
    return `<div class="proj"><div><b>${esc(p.name)}</b> <span class="oppm-link" style="display:inline-flex"><a href="${oppmUrl(p.id)}" title="Ma trận OPPM của dự án">${(oppmIdx.plans||{})[p.id]?"OPPM ↗":"+ Lập OPPM"}</a><a href="#du-an-${esc(p.id)}" title="Lọc bảng việc theo dự án này">Xem việc</a></span><div class="hint">${esc(GROUPS[p.group]||p.group||"")}${p.due?" · hạn <span class='num'>"+esc(p.due)+"</span>":""}${p.goal?" · "+esc(p.goal):""}</div></div>
      <div class="num" style="text-align:right">${done}/${ts.length}<div class="hint">${pct}%</div></div><div class="bar"><i style="width:${pct}%"></i></div></div>`;
  }).join("");
}

function renderUsage(){
  const m=monthTotals();
  $("#meters").innerHTML=USAGE_KEYS.map(k=>{
    const b=budgets[k]||0, v=m[k]||0, pct=b?Math.min(100,Math.round(100*v/b)):0;
    return `<div class="meter who-${USAGE_WHO[k]} ${pct>=80?"hot":""}"><div class="lbl"><span>${USAGE_LABEL[k]}</span><span class="num">${fmt(v)} / ${fmt(b)} · ${pct}%</span></div><div class="trk"><i style="width:${pct}%"></i></div></div>`;
  }).join("");
  // chart: last 14 days, stacked share-of-budget per AI
  const days=[...Array(14)].map((_,i)=>{const d=new Date();d.setDate(d.getDate()-13+i);return d.toISOString().slice(0,10)});
  const rows=days.map(d=>usage.find(u=>u.id===d)||{id:d});
  const norm=(r,k)=>budgets[k]?(+r[k]||0)/budgets[k]*30:0; // % of a daily share of budget
  const max=Math.max(1,...rows.map(r=>USAGE_KEYS.reduce((s,k)=>s+norm(r,k),0)));
  $("#chart").innerHTML=rows.map(r=>`<div class="d" title="${r.id}">${USAGE_KEYS.map(k=>`<i class="who-${USAGE_WHO[k]}" style="height:${Math.round(100*norm(r,k)/max)}%;background:var(--who)"></i>`).join("")}<span>${r.id.slice(8)}</span></div>`).join("");
  $("#legend").innerHTML=USAGE_KEYS.map(k=>`<span class="who-${USAGE_WHO[k]}"><b></b>${USAGE_LABEL[k]}</span>`).join("")+`<span>Cột = % hạn mức ngày (hạn mức tháng / 30)</span>`;
  const sorted=[...usage].sort((a,b)=>b.id.localeCompare(a.id)).slice(0,31);
  $("#usageTable").innerHTML=`<tr><th>Ngày</th>${USAGE_KEYS.map(k=>`<th class="r">${USAGE_LABEL[k]}</th>`).join("")}<th>Ghi chú</th></tr>`+
    (sorted.map(u=>`<tr><td class="num">${esc(u.id)}</td>${USAGE_KEYS.map(k=>`<td class="r num">${fmt(u[k])}</td>`).join("")}<td>${esc(u.note||"")}</td></tr>`).join("")||`<tr><td colspan="8" class="hint">Chưa có ngày nào được ghi.</td></tr>`);
  const t=usage.find(u=>u.id===today())||{};
  USAGE_KEYS.forEach(k=>{const i=$("#u-"+k);if(i&&document.activeElement!==i)i.value=t[k]||""});
  if(document.activeElement!==$("#u-note"))$("#u-note").value=t.note||"";
}

// ---------- Quy trình thủ công (dự phòng khi Claude/Anti hết hạn mức) ----------
const DP_XAU=["het_han_muc","chua_dang_nhap","loi","mat_ket_noi","chua_ket_noi","tam_dung"];
function dpCho(){return tasks.filter(t=>["claude","antigravity"].includes(t.who)&&t.status==="moi")}
function dpVe(){
  const el=$("#dp-trang-thai");if(!el)return;
  const a=w=>(agents.find(x=>x.who===w)||{}).state||"chua_ket_noi", nhan=s=>(AGST[s]||[s])[0];
  const c=a("claude"),g=a("antigravity"),b=a("ba-sau"),ca2=DP_XAU.includes(c)&&DP_XAU.includes(g);
  el.textContent=`Claude: ${nhan(c)} · Anti: ${nhan(g)} · Ba Sáu: ${nhan(b)}`+(ca2?" — nên dùng quy trình thủ công":"");
  el.classList.toggle("off",ca2);
  const n=dpCho().length,bt=$("#dp-chuyen");bt.textContent=`Chuyển ${n} việc đang chờ của Claude/Anti sang Ba Sáu`;bt.disabled=!n;
}
async function dpGiao(){
  const ten=$("#dp-ten").value.trim(),yc=$("#dp-yc").value.trim();if(!ten||!yc){toast("Nhập tên việc và yêu cầu");return;}
  const them=[$("#dp-mega").checked?"mega: nhờ Hội đồng MetaGPT–CrewAI–ChatDev phản biện 2 vòng":"",$("#dp-html").checked?"html: xuất bản A4 HTML":""].filter(Boolean);
  $("#dp-giao").disabled=true;
  try{
    const t=await api("tasks","POST",{title:ten,who:"ba-sau",priority:+$("#dp-uu").value,
      desc:yc+(them.length?"\n\nYêu cầu thêm: "+them.join("; ")+".":"")+"\n\n[Quy trình thủ công] Tuấn giao trực tiếp cho Ba Sáu từ tab Bàn làm việc."});
    await api("giao_ngay","POST",{id:t.id,who:"ba-sau"});
    toast("Đã giao Ba Sáu — xem tiến độ ở thẻ Ba Sáu, kết quả về tab Chờ duyệt");$("#dp-ten").value="";$("#dp-yc").value="";await refresh();
  }catch(e){toast("Giao thất bại: "+e.message)}
  $("#dp-giao").disabled=false;
}
async function dpChuyen(){
  const ds=dpCho();if(!ds.length)return;
  if(!confirm(`Chuyển ${ds.length} việc đang chờ của Claude/Anti sang Ba Sáu (GPU) và giao ngay?`))return;
  const luc=new Date().toLocaleString("vi-VN",{hour:"2-digit",minute:"2-digit",day:"2-digit",month:"2-digit"});let ok=0;
  for(const t of ds){
    try{await api("task","POST",{who:"ba-sau",desc:(t.desc||"")+`\n\n[Dự phòng ${luc}] Chuyển từ ${t.who} sang Ba Sáu vì Claude/Anti không chạy được.`},{id:t.id});
      await api("giao_ngay","POST",{id:t.id,who:"ba-sau"});ok++;}catch(e){}
  }
  toast(`Đã chuyển ${ok}/${ds.length} việc sang Ba Sáu`);await refresh();
}

// ---------- Bàn làm việc từ xa (yêu cầu đi qua Hộp việc; trạm chuyển tiếp trên PC chạy rồi trả kết quả) ----------
let banDaMo=false, banChat=[], banDangChay=null;
try{banChat=JSON.parse(localStorage.getItem("hv-ban-chat")||"[]")}catch{banChat=[]}
const banLuu=()=>{try{localStorage.setItem("hv-ban-chat",JSON.stringify(banChat.slice(-40)))}catch{}};
const ngu=ms=>new Promise(r=>setTimeout(r,ms));
const banMd=t=>esc(t).replace(/\*\*([^*\n]+)\*\*/g,"<b>$1</b>").replace(/`([^`\n]+)`/g,"<code>$1</code>").replace(/^#{1,4} (.+)$/gm,"<b>$1</b>");
/** Gửi một yêu cầu cho máy nhà, chờ xong; onTick(dòng) mỗi lần có cập nhật. */
async function banYc(loai,thamSo,onTick){
  const {id}=await api("ban_gui","POST",{loai,thamSo});
  const batDau=Date.now();let cuoi=null;
  while(Date.now()-batDau<40*60*1000){
    await ngu(1500);
    try{cuoi=await api("ban_xem","GET",null,{id});}catch(e){continue;}
    if(onTick)onTick(cuoi);
    if(["xong","loi","huy"].includes(cuoi.trangThai))return cuoi;
  }
  throw new Error("Quá 40 phút chưa xong");
}
const banLoi=r=>{const k=r&&r.ketQua||{};return r&&r.trangThai==="huy"?"Đã huỷ":(k.loi||k.detail||(r&&r.trangThai==="loi"?"Lỗi (mã "+(r.ma||"?")+")":""))};
async function banTram(){
  try{const t=await api("ban_tram");const el=$("#ban-tram");
    el.textContent=t.trucTuyen?"● Máy nhà trực tuyến":"● Máy nhà chưa kết nối"+(t.tuoi!=null?" (lần cuối "+Math.round(t.tuoi/60)+" phút trước)":"")+" — bật trạm chuyển tiếp và Bàn làm việc trên PC";
    el.classList.toggle("off",!t.trucTuyen);return t.trucTuyen;}catch(e){return false}
}
function banVeChat(){
  $("#ban-log").innerHTML=banChat.map((m,i)=>{
    if(m.role==="user")return`<div class="ban-msg u">${esc(m.content)}</div>`;
    const s=m.st||{};
    const nguon=(s.nguon||[]).map((x,j)=>`<a href="${esc(x.url)}" target="_blank" rel="noopener">[${j+1}] ${esc((x.title||x.url||"").slice(0,60))}</a>`).join("");
    const bn=s.bo_nao?`<details><summary>Bộ não (${esc(s.bo_nao.ngan||"")}): ${(s.bo_nao.ds||[]).length} trích đoạn</summary>${(s.bo_nao.ds||[]).map(x=>`<div><b>${esc(x.file)}</b> ${esc(x.text)}</div>`).join("")}</details>`:"";
    const nlm=s.nlm?`<details><summary>NotebookLM</summary>${esc(s.nlm)}</details>`:"";
    const nghi=s.nghi?`<details><summary>Suy nghĩ của mô hình</summary>${esc(s.nghi)}</details>`:"";
    const tt=m.loi?"":(s.xong?`${esc(m.model||"")} · ${fmt(s.tok)} token · ${s.tps} tok/s`:(s.trang_thai||"Đang chờ máy nhà…"));
    return`<div class="ban-msg a ${m.loi?"loi":""}">${nghi}${banMd(m.content||"")}${m.loi?esc(m.loi):""}${nguon?`<div class="nguon">${nguon}</div>`:""}${bn}${nlm}<div class="tt">${tt}${s.xong&&!m.loi?` · <a href="#" data-kiem="${i}">✔ Kiểm đáp án</a>`:""}</div></div>`;
  }).join("")||`<div class="hint">Chưa có tin nhắn. Câu trả lời chạy trên 2×RTX 3060 ở nhà.</div>`;
  const lg=$("#ban-log");lg.scrollTop=lg.scrollHeight;
  lg.querySelectorAll("[data-kiem]").forEach(a=>a.onclick=ev=>{ev.preventDefault();const i=+a.dataset.kiem;
    $("#kiem-de").value=(banChat[i-1]||{}).content||"";$("#kiem-bai").value=banChat[i].content||"";banKiem();});
}
async function banGui(){
  const cau=$("#ban-cau").value.trim();if(!cau||banDangChay)return;
  banChat.push({role:"user",content:cau});const tl={role:"assistant",content:"",model:$("#ban-model").value,st:{}};banChat.push(tl);
  $("#ban-cau").value="";banVeChat();$("#ban-gui").disabled=true;$("#ban-huy").hidden=false;
  const ts={messages:banChat.slice(0,-1).filter(m=>!m.loi).map(m=>({role:m.role,content:m.content})).slice(-20),model:tl.model,
    web:$("#ban-web").checked,doc_sau:$("#ban-docsau").checked,think:$("#ban-think").checked,ngan_nao:$("#ban-ngan").value,notebook_id:$("#ban-nlm").value};
  try{
    const r=await banYc("chat",ts,row=>{banDangChay=row.id;const k=row.ketQua||{};tl.st=k;tl.content=k.t||"";
      $("#ban-cho").textContent=row.trangThai==="cho"?"Chờ máy nhà nhận…":"";banVeChat();});
    const k=r.ketQua||{};tl.st=k;tl.content=k.t||"";if(r.trangThai!=="xong"||k.loi)tl.loi=banLoi(r)||k.loi;
  }catch(e){tl.loi=e.message}
  banDangChay=null;$("#ban-gui").disabled=false;$("#ban-huy").hidden=true;$("#ban-cho").textContent="";banLuu();banVeChat();
}
async function banKiem(){
  const de=$("#kiem-de").value.trim();if(!de){toast("Nhập đề trước");return;}
  $("#kiem-chay").disabled=true;$("#kiem-kq").innerHTML="";
  try{
    const r=await banYc("kiem",{de,bai_lam:$("#kiem-bai").value.trim()},row=>{const k=row.ketQua||{};$("#kiem-cho").textContent=row.trangThai==="cho"?"Chờ máy nhà nhận…":(k.trang_thai||"");});
    const k=(r.ketQua||{}).ket_qua;
    if(!k){$("#kiem-kq").innerHTML=`<div class="hint">${esc(banLoi(r)||"Không có kết quả")}</div>`;}
    else $("#kiem-kq").innerHTML=`<div class="hint">${k.hang.length} câu · lệch ${k.lech.length} · ${k.giay} giây</div><div class="tablewrap"><table><tr><th>Câu</th><th>Bài làm</th><th>${esc(k.m1)}</th><th>${esc(k.m2)}</th><th>Chốt</th></tr>`+
      k.hang.map(h=>`<tr class="${h.khop?"":"gs-loi"}"><td>${esc(h.so)}</td><td>${esc(h.goc)}</td><td title="${esc(h.ly_do1)}">${esc(h.m1)}</td><td title="${esc(h.ly_do2)}">${esc(h.m2)}</td><td>${h.khop?"✅ ":h.chot?"⚠️ ":"❌ "}${esc(h.chot)}</td></tr>`).join("")+`</table></div>`;
  }catch(e){$("#kiem-kq").innerHTML=`<div class="hint">${esc(e.message)}</div>`}
  $("#kiem-chay").disabled=false;$("#kiem-cho").textContent="";
}
async function doiDs(){
  $("#doi-ds").innerHTML=`<div class="hint">Đang tải…</div>`;
  try{const r=await banYc("viec_ds",{});const ds=((r.ketQua||{}).viec)||[];
    $("#doi-ds").innerHTML=ds.slice(0,15).map(v=>`<button class="ghost" data-vid="${esc(v.id)}">${v.trang_thai==="đang chạy"?"⏳":v.trang_thai==="xong"?"✅":"⛔"} #${esc(v.id)} · ${esc(v.nhiem_vu.slice(0,70))}</button>`).join("")||`<div class="hint">${esc(banLoi(r)||"Chưa có việc.")}</div>`;
    $("#doi-ds").querySelectorAll("[data-vid]").forEach(b=>b.onclick=()=>doiXem(b.dataset.vid));
  }catch(e){$("#doi-ds").innerHTML=`<div class="hint">${esc(e.message)}</div>`}
}
async function doiXem(vid){
  $("#doi-ct").innerHTML=`<div class="hint">Đang tải việc #${esc(vid)}…</div>`;
  try{const r=await banYc("viec_xem",{vid});const k=r.ketQua||{};
    if(r.trangThai!=="xong"||k.detail){$("#doi-ct").innerHTML=`<div class="hint">${esc(banLoi(r))}</div>`;return;}
    $("#doi-ct").innerHTML=`<div class="ban-ctl"><b>#${esc(vid)}</b> ${k.dang_chay?"⏳ đang chạy":"đã dừng"} ${k.dang_chay?`<button id="doi-dung">Dừng</button>`:""}<button class="ghost" id="doi-lai">↻</button></div>`+
      (k.ket_qua?`<h3 style="margin:6px 0 2px;font-size:.9rem">Kết quả (${esc(k.duong_dan||"")})</h3><div class="ban-pre">${esc(k.ket_qua)}</div>`:"")+
      `<h3 style="margin:6px 0 2px;font-size:.9rem">Nhật ký (đoạn cuối)</h3><div class="ban-pre">${esc(k.log||"")}</div>`;
    $("#doi-lai").onclick=()=>doiXem(vid);
    if($("#doi-dung"))$("#doi-dung").onclick=async()=>{if(!confirm("Dừng việc #"+vid+"?"))return;await banYc("viec_dung",{vid});doiXem(vid);doiDs();};
  }catch(e){$("#doi-ct").innerHTML=`<div class="hint">${esc(e.message)}</div>`}
}
async function doiGiao(){
  const nv=$("#doi-nv").value.trim();if(!nv){toast("Nhập nhiệm vụ");return;}
  $("#doi-giao").disabled=true;
  try{const r=await banYc("giao_viec",{nhiem_vu:nv,khong_web:$("#doi-khongweb").checked});const k=r.ketQua||{};
    if(k.id){toast("Đã giao việc #"+k.id);$("#doi-nv").value="";doiDs();doiXem(k.id);}else toast(banLoi(r));
  }catch(e){toast(e.message)}
  $("#doi-giao").disabled=false;
}
async function banNlm(){
  try{const r=await banYc("nlm_ds",{});let kq=(r.ketQua||{}).kq;
    if(typeof kq==="string"){try{kq=JSON.parse(kq)}catch{}}
    const ds=Array.isArray(kq)?kq:(kq&&(kq.notebooks||kq.items||kq.data))||[];
    const sel=$("#ban-nlm"),cu=sel.value;
    sel.innerHTML=`<option value="">Không hỏi NotebookLM</option>`+ds.map(n=>{const id=n.id||n.notebook_id||n.notebookId;return id?`<option value="${esc(id)}">${esc((n.title||n.name||id).slice(0,50))}</option>`:""}).join("");
    sel.value=cu;if(!ds.length)toast(banLoi(r)||"Không đọc được danh sách sổ tay");
  }catch(e){toast(e.message)}
}
async function banKhoiDong(){
  banVeChat();
  $("#ban-gui").onclick=banGui;$("#ban-cau").onkeydown=e=>{if(e.key==="Enter"&&(e.ctrlKey||e.metaKey))banGui()};
  $("#ban-huy").onclick=async()=>{if(banDangChay)await api("ban_huy","POST",{id:banDangChay});};
  $("#ban-moi").onclick=()=>{if(banDangChay)return;banChat=[];banLuu();banVeChat();};
  $("#kiem-chay").onclick=banKiem;$("#doi-giao").onclick=doiGiao;$("#doi-tai").onclick=doiDs;$("#ban-nlm-tai").onclick=banNlm;
  if(!await banTram())return;
  try{const r=await banYc("trang_thai",{});const t=r.ketQua||{};
    if(t.models&&t.models.length){const s=$("#ban-model");s.innerHTML=t.models.map(m=>`<option>${esc(m)}</option>`).join("");s.value=t.models.includes("qwen3.6:27b")?"qwen3.6:27b":t.models[0];}
    if(t.ngan_nao){$("#ban-ngan").innerHTML=`<option value="">Không dùng Bộ não</option>`+t.ngan_nao.map(n=>`<option>${esc(n)}</option>`).join("");}
    $("#ban-web").disabled=$("#ban-docsau").disabled=!t.searxng;
    $("#ban-tram").textContent="● Máy nhà trực tuyến · Ollama "+(t.ollama?"✓":"✗")+" · SearXNG "+(t.searxng?"✓":"✗")+" · Bộ não "+(t.bo_nao?"✓":"tắt")+(t.gpu&&t.gpu.length?" · GPU "+t.gpu.map(g=>g.util+"% "+g.temp+"°C").join(" / "):"");
  }catch(e){}
  doiDs();
}
function renderBan(){dpVe();if(!banDaMo){banDaMo=true;$("#dp-giao").onclick=dpGiao;$("#dp-chuyen").onclick=dpChuyen;banKhoiDong();}else banTram();}

// ---------- Giám sát máy nhà (gói do trạm đếm Ollama đẩy lên ~1 phút/lần) ----------
let giamSat=null;
const gsN=v=>v==null?"–":fmt(v), gsGiay=s=>{s=+s||0;return s>=3600?(s/3600).toFixed(1)+" giờ":s>=60?Math.round(s/60)+" phút":s.toFixed(1)+" giây"};
function gsBang(id,rows,ten){
  $(id).innerHTML=`<tr><th>${ten}</th><th class="r">Lượt</th><th class="r">Token vào</th><th class="r">Token ra</th><th class="r" title="Phần token ra là suy nghĩ; đã nằm trong cột Token ra. Dấu – là lượt cũ, chưa tách.">Suy nghĩ</th><th class="r">Thời gian</th><th class="r">Token/giây</th><th class="r">Lỗi</th></tr>`+
    ((rows||[]).map(r=>`<tr class="${r.loi?"gs-loi":""}"><td>${esc(r.khoa||"(trống)")}</td><td class="r num">${gsN(r.luot)}</td><td class="r num">${gsN(r.vao)}</td><td class="r num">${gsN(r.ra)}</td><td class="r num">${gsN(r.nghi)}</td><td class="r num">${gsGiay(r.giay)}</td><td class="r num">${r.toc==null?"–":r.toc}</td><td class="r num">${gsN(r.loi)}</td></tr>`).join("")||`<tr><td colspan="8" class="hint">Chưa có dữ liệu.</td></tr>`);
}
const PC_TEN={nhiet:{"CPU Package":"Cả chip CPU","Core Max":"Nhân nóng nhất","Core Average":"Trung bình các nhân","GPU Core":"Lõi GPU","GPU Hot Spot":"Điểm nóng GPU","GPU Memory Junction":"Bộ nhớ VRAM","Composite Temperature":"Nhiệt độ ổ","Temperature":"Nhiệt độ ổ","CPU Core":"CPU (cảm biến main)"},
  tai:{"CPU Total":"Tải CPU","GPU Core":"Tải lõi GPU","GPU Memory Controller":"Tải bộ điều khiển VRAM","GPU Memory":"VRAM đã dùng","Memory":"RAM đã dùng","Used Space":"Dung lượng đã dùng"},
  cong_suat:{"CPU Package":"Công suất CPU","GPU Package":"Công suất GPU","GPU Power":"Công suất GPU"},
  du_lieu:{"Memory Used":"RAM đang dùng","Memory Available":"RAM còn trống","GPU Memory Used":"VRAM đang dùng","GPU Memory Total":"VRAM tổng"}};
const PC_LOAI={cpu:["🧠","CPU",1],gpu:["🎮","GPU",2],mainboard:["🧩","Mainboard",3],ram:["💾","RAM",4],ssd:["💽","Ổ đĩa",5],khac:["⚙","Khác",6]};
const PC_KIEU={nhiet:1,quat:2,tai:3,cong_suat:4,du_lieu:5};
function pcTen(c){const m=PC_TEN[c.k]||{};if(m[c.t])return m[c.t];if(c.k==="quat")return c.t.replace(/^GPU Fan /,"Quạt ").replace(/^Fan #/,"Quạt main ");if(c.k==="nhiet")return c.t.replace(/^Temperature #/,"Cảm biến main ");return c.t;}
function pcSo(v){return v==null?"–":Number(v).toLocaleString("vi-VN",{minimumFractionDigits:Math.abs(v)>=100?0:1,maximumFractionDigits:Math.abs(v)>=100?0:1});}
function renderPhanCung(pc){
  const box=$("#gs-pc"),tom=$("#gs-pc-tom");
  if(!pc){tom.textContent="Chưa có số đo phần cứng (trạm đếm Ollama trên máy nhà chưa gửi).";box.innerHTML="";return;}
  if(pc.loi){tom.textContent="⚠ "+pc.loi;box.innerHTML="";return;}
  const ds=(pc.thiet_bi||[]).slice().sort((a,b)=>(PC_LOAI[a.loai]||PC_LOAI.khac)[2]-(PC_LOAI[b.loai]||PC_LOAI.khac)[2]);
  const cao={};ds.forEach(tb=>tb.cb.filter(c=>c.k==="nhiet").forEach(c=>{const l=tb.loai;if(!cao[l]||c.v>cao[l].v)cao[l]=c;}));
  tom.innerHTML=Object.entries(cao).sort((a,b)=>(PC_LOAI[a[0]]||PC_LOAI.khac)[2]-(PC_LOAI[b[0]]||PC_LOAI.khac)[2])
    .map(([l,c])=>`<span class="${c.m||""}">${(PC_LOAI[l]||PC_LOAI.khac)[0]} ${(PC_LOAI[l]||PC_LOAI.khac)[1]} nóng nhất <b>${pcSo(c.v)}°C</b></span>`).join("")
    +`<span class="hint">đo lúc ${esc(fmtWhen(pc.luc))}</span>`;
  box.innerHTML=ds.map(tb=>{const [ic,ten]=PC_LOAI[tb.loai]||PC_LOAI.khac;
    const cb=tb.cb.slice().sort((a,b)=>(PC_KIEU[a.k]||9)-(PC_KIEU[b.k]||9));
    return `<div class="pc"><h3>${ic} ${esc(tb.ten)} <span class="hint">${esc(ten)}</span></h3>`+cb.map(c=>`<div class="r ${c.m||""}"><span>${esc(pcTen(c))}</span><b>${pcSo(c.v)} ${esc(c.dv)}${c.max!=null&&c.k==="nhiet"?`<i>cao nhất ${pcSo(c.max)}</i>`:""}</b></div>`).join("")+`</div>`;}).join("");
}
const TR_NHAN={dang_chay:"đang chạy",dang_khoi_dong:"đang khởi động",tam_dung:"tạm dừng",xong:"xong",loi:"lỗi",mat_tin:"mất tin (tiến trình đã tắt ngang hoặc im quá lâu)",chua:"chưa chạy"};
const trSo=(v,n)=>v==null?"–":Number(v).toLocaleString("vi-VN",{maximumFractionDigits:n,minimumFractionDigits:0});
const GPU_LOAI={khac:"script riêng chưa mở sổ bước (không có token, bước)",rieng_co_so:"script riêng có sổ bước (xem bảng bước ở trên)",train:"train qua công cụ điều khiển",ollama:"Ollama (token đã đếm ở trên)"};
function gpuBan(tr){return (((tr||{}).gpu||{}).tien_trinh||[]).filter(t=>t.loai==="khac");}
function renderGpuViec(g){
  const tb=$("#gs-train-gpu");
  if(!g){tb.innerHTML=`<tr><td class="hint">Trạm đếm trên máy nhà chưa gửi danh sách chương trình dùng GPU (bản trạm cũ).</td></tr>`;return;}
  if(g.loi){tb.innerHTML=`<tr><td class="hint">⚠ Không đọc được: ${esc(g.loi)}</td></tr>`;return;}
  const card=Object.fromEntries((g.card||[]).map(c=>[c.i,c]));
  tb.innerHTML=`<tr><th>Chương trình</th><th>Loại</th><th>Card</th><th class="r">Tải card</th><th class="r">VRAM card</th><th class="r">Công suất</th><th>Bắt đầu</th><th class="r">Đã chạy</th></tr>`+
    ((g.tien_trinh||[]).map(t=>{const cs=(t.card||[]).map(i=>card[i]).filter(Boolean);
      return `<tr><td>${esc(t.ten)}</td><td>${esc(GPU_LOAI[t.loai]||t.loai||"")}</td><td class="num">${esc((t.card||[]).join(", "))}</td><td class="r num">${cs.map(c=>trSo(c.tai,0)+"%").join(" · ")||"–"}</td><td class="r num">${cs.map(c=>trSo(c.vram_gb,1)+" GB").join(" · ")||"–"}</td><td class="r num">${cs.map(c=>trSo(c.w,0)+" W").join(" · ")||"–"}</td><td class="num">${esc((t.bat_dau||"").slice(5,16)||"–")}</td><td class="r num">${t.phut==null?"–":gsGiay(t.phut*60)}</td></tr>`;}).join("")
      ||`<tr><td colspan="8" class="hint">Không có chương trình nào đang tính toán trên GPU (lúc ${esc((g.luc||"").slice(11,16))}).</td></tr>`);
}
function renderTrain(tr,dem){
  const tom=$("#gs-train-tom"),kpi=$("#gs-train-kpi"),tb=$("#gs-train-buoc"),tl=$("#gs-train-luot");
  renderGpuViec(tr&&!tr.loi?tr.gpu:null);
  if(!tr){tom.textContent="Trạm đếm trên máy nhà chưa gửi tiến độ train (bản trạm cũ).";kpi.innerHTML=tb.innerHTML=tl.innerHTML="";return;}
  if(tr.loi){tom.textContent="⚠ Không đọc được tiến độ train: "+tr.loi;tom.classList.add("off");kpi.innerHTML=tb.innerHTML=tl.innerHTML="";return;}
  const d=tr.dang, luot=tr.luot||[], xem=luot.find(l=>l.ten===tr.xem)||d||{}, ct=tr.chi_tiet||{}, buoc=(ct.buoc||[]).slice().reverse();
  tom.classList.toggle("off",xem.tinh_trang==="loi"||xem.tinh_trang==="mat_tin");
  tom.textContent=d?"GPU đang train: "+d.ten+(d.mo_ta?" — "+d.mo_ta:"")+(dem&&dem.dang?" · ⚠ Ollama cũng đang sinh chữ, hai bên tranh VRAM":"")
    :gpuBan(tr).length?"GPU đang bận bởi script riêng, không qua Ollama và không qua công cụ train: "+gpuBan(tr).map(t=>t.ten+" (card "+(t.card||[]).join(", ")+")").join(", ")+". Xem bảng \"Chương trình đang tính toán trên GPU\" bên dưới."
    :luot.length?"Không có lượt train nào đang chạy. Lượt gần nhất: "+xem.ten+" ("+(TR_NHAN[xem.tinh_trang]||xem.tinh_trang)+", cập nhật "+(xem.cap_nhat||"").slice(5,16)+")":"Chưa có lượt train nào.";
  const pt=xem.tong_buoc?Math.round(100*xem.buoc/xem.tong_buoc):null;
  kpi.innerHTML=!xem.ten?"":[["Tình trạng",TR_NHAN[xem.tinh_trang]||xem.tinh_trang||"–",xem.tinh_trang==="loi"||xem.tinh_trang==="mat_tin"?"xau":""],
    ["Bước",xem.tong_buoc?xem.buoc+"/"+xem.tong_buoc+" ("+pt+"%)":xem.buoc!=null?String(xem.buoc):"–"],["Loss",trSo(xem.loss,4)],["Giây mỗi bước",trSo(xem.giay_buoc,1)],
    ["Đã chạy",xem.phut_da_chay==null?"–":gsGiay(xem.phut_da_chay*60)],["Còn khoảng",xem.con_phut==null?"–":xem.con_phut+" phút"],
    ["Token đã học",xem.token?gsN(xem.token):"–"],["Card dùng",xem.gpu===""||xem.gpu==null?"–":"GPU "+xem.gpu],["Nguồn sổ",xem.nguon||"công cụ train"]].map(([a,b,c])=>`<div class="${c||""}"><b>${esc(String(b))}</b><span>${a}</span></div>`).join("");
  tb.innerHTML=!xem.ten?"":`<tr><th>Lúc</th><th class="r">Bước</th><th class="r">Giây</th><th class="r">Mẫu</th><th class="r">Token học</th><th class="r">Loss</th><th class="r">Tốc độ học (lr)</th><th class="r">Grad</th><th class="r">Epoch</th></tr>`+
    (buoc.map(r=>`<tr><td class="num">${esc((r.luc||"").slice(5,19)||"–")}</td><td class="r num">${r.buoc}${r.tong?"/"+r.tong:""}</td><td class="r num">${trSo(r.giay,1)}</td><td class="r num">${trSo(r.mau,0)}</td><td class="r num">${r.token?gsN(r.token):"–"}</td><td class="r num">${trSo(r.loss,4)}${r.eval_loss!=null?" · kiểm "+trSo(r.eval_loss,4):""}</td><td class="r num">${r.lr==null?"–":Number(r.lr).toExponential(2)}</td><td class="r num">${trSo(r.grad,3)}</td><td class="r num">${trSo(r.epoch,2)}</td></tr>`).join("")||`<tr><td colspan="9" class="hint">Chưa có bước nào được ghi.</td></tr>`)
    +(ct.su_kien||[]).filter(e=>e.loai!=="bat_dau").slice(-5).reverse().map(e=>`<tr><td class="num">${esc((e.luc||"").slice(5,19))}</td><td colspan="8" class="hint">${e.loai==="kiem"?"Kiểm trên tập kiểm tra":"Lưu checkpoint"} sau bước ${e.buoc}: ${trSo(e.giay,1)} giây${e.eval_loss!=null?", loss kiểm "+trSo(e.eval_loss,4):""}</td></tr>`).join("");
  tl.innerHTML=`<tr><th>Lượt train</th><th>Nguồn sổ</th><th>Tình trạng</th><th class="r">Bước</th><th class="r">Loss cuối</th><th class="r">Giây/bước</th><th class="r">Thời gian</th><th class="r">Token học</th><th>Bắt đầu</th><th>Cập nhật</th></tr>`+
    (luot.map(l=>`<tr class="${l.tinh_trang==="loi"||l.tinh_trang==="mat_tin"?"gs-loi":""}"><td title="${esc(l.mo_ta||"")}">${esc(l.ten)}</td><td title="${esc(l.script||"")}">${esc(l.nguon||"công cụ train")}</td><td>${esc(TR_NHAN[l.tinh_trang]||l.tinh_trang||"")}${l.loi?" — "+esc(l.loi):""}</td><td class="r num">${l.buoc??"–"}${l.tong_buoc?"/"+l.tong_buoc:""}</td><td class="r num">${trSo(l.loss,4)}</td><td class="r num">${trSo(l.giay_buoc,1)}</td><td class="r num">${l.phut_da_chay==null?"–":gsGiay(l.phut_da_chay*60)}</td><td class="r num">${l.token?gsN(l.token):"–"}</td><td class="num">${esc((l.bat_dau||"").slice(5,16))}</td><td class="num">${esc((l.cap_nhat||"").slice(5,16))}</td></tr>`).join("")||`<tr><td colspan="10" class="hint">Chưa có lượt train nào.</td></tr>`);
}
function renderGiamSat(){
  const g=giamSat||{}, goi=g.goi||{}, d=goi.dem||{}, th=goi.tong_hop||{};
  const moi=$("#gs-moi");
  if(!g.goi){moi.textContent="Chưa nhận gói giám sát nào từ máy nhà.";moi.classList.add("off");}
  else{moi.textContent=(g.matKetNoi?"⚠ Mất kết nối máy nhà — ":"")+"Gói mới nhất: "+fmtWhen(g.luc)+" ("+gsGiay(g.tuoi)+" trước)";moi.classList.toggle("off",!!g.matKetNoi);}
  const hn=(th.theo_ngay||[]).find(r=>r.khoa===(d.ngay||new Date().toLocaleDateString("sv-SE")))||{};
  $("#gs-kpi").innerHTML=[["Đang sinh chữ",d.dang?d.dang+" việc · "+(d.toc||0)+" tok/s":(goi.train||{}).dang?"không (GPU đang train)":gpuBan(goi.train).length?"không (GPU bận: "+gpuBan(goi.train)[0].ten+")":"rảnh"],["Lượt gọi",gsN(d.luot)],["Token ra",gsN(d.ra)],["Trong đó suy nghĩ",gsN(hn.nghi)],["Token vào",gsN(d.vao)],
    ["Thời gian GPU",gsGiay(hn.giay)],["Lỗi",gsN(hn.loi||0),hn.loi?"xau":""]].map(([a,b,c])=>`<div class="${c||""}"><b>${b}</b><span>${a}</span></div>`).join("");
  renderPhanCung((goi.may||{}).phan_cung);renderTrain(goi.train,d);
  gsBang("#gs-model",th.theo_model,"Model");gsBang("#gs-agent",th.theo_agent,"Agent");gsBang("#gs-ngay",th.theo_ngay,"Ngày");gsBang("#gs-viec",th.theo_viec,"Việc");
  $("#gs-goi").innerHTML=`<tr><th>Lúc</th><th>Model</th><th>Agent</th><th>Việc</th><th class="r">Vào</th><th class="r">Ra</th><th class="r" title="Phần token ra là suy nghĩ; đã nằm trong cột Token ra. Dấu – là lượt cũ, chưa tách.">Suy nghĩ</th><th class="r">Giây</th><th>Kết quả</th></tr>`+
    ((goi.gan_day||[]).map(r=>{const loi=r.ma!==200||r.loi;return`<tr class="${loi?"gs-loi":""}"><td class="num">${esc((r.bat_dau||"").slice(5,16))}</td><td>${esc(r.model)}</td><td>${esc(r.agent||"–")}</td><td>${esc(r.viec||"")}</td><td class="r num">${gsN(r.vao)}</td><td class="r num">${gsN(r.ra)}</td><td class="r num">${gsN(r.nghi)}</td><td class="r num">${r.giay}</td><td>${loi?esc((r.ma!==200?r.ma+" ":"")+(r.loi||"")):"ok"}</td></tr>`}).join("")||`<tr><td colspan="9" class="hint">Chưa có lượt gọi.</td></tr>`);
}
async function loadGiamSat(){try{giamSat=await api("giam_sat");}catch(e){giamSat={err:e.message}}renderGiamSat();}

async function api(action,method="GET",body=null,qs={}){
  const u=new URL("api.php",location.href);u.searchParams.set("action",action);Object.entries(qs).forEach(([k,v])=>v!==""&&v!=null&&u.searchParams.set(k,v));
  const r=await fetch(u,{method,headers:body?{"Content-Type":"application/json"}:{},body:body?JSON.stringify(body):null,credentials:"same-origin"});
  const j=await r.json().catch(()=>({error:"Phản hồi lỗi"}));
  if(r.status===401){showLogin();throw new Error(j.error||"Chưa đăng nhập");}
  if(!r.ok)throw new Error(j.error||("HTTP "+r.status));
  return j;
}
async function write(ref,data,msg){ // ref = {action, method, qs}
  try{await api(ref.action,ref.method||"POST",data,ref.qs||{});if(msg)toast(msg);await refresh();}
  catch(e){toast("Ghi thất bại: "+e.message);}
}
// ---------- Tab Train: điều khiển việc train trên máy nhà ----------
const TRST={dang_khoi_dong:["Đang khởi động","var(--warn)"],dang_chay:["Đang chạy","var(--good)"],dang_dung:["Đang lưu để dừng","var(--warn)"],tam_dung:["Đã tạm dừng","var(--muted)"],xong:["Đã xong","var(--accent)"],loi:["Dừng vì lỗi","var(--bad)"],ngat:["Bị ngắt đột ngột","var(--bad)"],chua:["Chưa chạy lần nào","var(--muted)"]};
const TRLENH={chay:"Chạy",dung:"Tạm dừng",kiem_tra:"Kiểm tra dữ liệu",bat_ollama:"Bật Ollama",tat_ollama:"Tắt Ollama",nho_claude:"Nhờ Claude",nho_anti:"Nhờ Antigravity"};
const TRKQ={cho:"đang chờ máy nhà nhận",da_nhan:"máy nhà đang làm",xong:"xong",loi:"không làm được",het_han:"hết hạn",khong_ro:"không rõ kết quả"};
let train=null;
async function loadTrain(){try{train=await api("train");}catch(e){train={loi:e.message};}renderTrain();}
function renderTrain(){
  const el=$("#train-box"); if(!el)return;
  if(!train){el.innerHTML='<div class="hint">Đang tải…</div>';return;}
  if(train.loi){el.innerHTML=`<div class="empty"><b>Không đọc được trạng thái train</b><span>${esc(train.loi)}</span></div>`;return;}
  const m=train.tram||{}, on=train.ket_noi, cho=(l,v)=>(train.lenh||[]).some(x=>x.lenh===l&&x.viec===v&&(x.trang_thai==="cho"||x.trang_thai==="da_nhan"));
  const nut=(l,v,chu,ok,cls="")=>`<button data-tr="${l}" data-viec="${esc(v)}" class="${cls}" ${on&&ok&&!cho(l,v)?"":"disabled"}>${cho(l,v)?"Đang gửi…":chu}</button>`;
  const viec=m.viec||[];
  el.innerHTML=`<div class="trmay"><div><b style="color:${on?"var(--good)":"var(--bad)"}">${on?"Máy nhà đang kết nối":"Máy nhà chưa kết nối"}</b>
      <div class="hint">${on?(m.gpu||[]).map(g=>`Card ${esc(g.so)}: <span class="num">${esc(g.dung)}/${esc(g.tong)} GB</span>, ${esc(g.nhiet)}°C`).join(" · "):(train.luc?"Lần cuối thấy máy lúc "+esc(fmtWhen(train.luc))+". ":"")+"Mở máy và đăng nhập Windows, trang sẽ tự nhận."}</div></div>
    <div class="trnut">${m.ollama?nut("tat_ollama","","Tắt Ollama",true):nut("bat_ollama","","Bật Ollama",true)}<span class="hint">Ollama ${on?(m.ollama?"đang bật":"đang tắt"):"chưa rõ"}</span></div></div>
  ${viec.map(v=>{const [n,mau]=TRST[v.tinh_trang]||[v.tinh_trang,"var(--muted)"], chay=["dang_khoi_dong","dang_chay","dang_dung"].includes(v.tinh_trang), pt=v.tong?Math.min(100,100*v.da/v.tong):0;
    return `<div class="trviec"><div class="trdau"><b>${esc(v.ten)}</b><span style="color:${mau};font-weight:600">${esc(n)}${on?"":" (lần cuối thấy)"}</span></div>
      <div class="hint">${esc(v.mo_ta)}</div>
      ${v.tong?`<div class="meter"><div class="lbl"><span class="num">${fmt(v.da)}/${fmt(v.tong)} ${esc(v.don_vi)}</span><span class="num">${pt.toFixed(0)}%${v.con_phut!=null?`, còn khoảng ${fmt(v.con_phut)} phút`:""}</span></div><div class="trk"><i style="width:${pt}%"></i></div></div>`:""}
      ${v.chi_tiet?`<div class="hint" style="white-space:pre-line">${esc(v.chi_tiet)}</div>`:""}${v.loi?`<div style="color:var(--bad);font-size:13px">${esc(v.loi)}</div>`:""}
      <div class="trnut">${chay?nut("dung",v.ten,"⏸ Tạm dừng",v.tinh_trang!=="dang_dung","primary"):nut("chay",v.ten,["chua","xong"].includes(v.tinh_trang)?"▶ Chạy":"▶ Chạy tiếp",true,"primary")}
        ${nut("kiem_tra",v.ten,"Kiểm tra dữ liệu",!chay)}${nut("nho_claude",v.ten,"Nhờ Claude",true)}${nut("nho_anti",v.ten,"Nhờ Antigravity",true)}</div></div>`}).join("")||'<div class="empty"><b>Chưa có việc train nào</b><span>Danh sách việc lấy từ máy nhà.</span></div>'}
  <div class="hint">“Nhờ Claude” và “Nhờ Antigravity” mở cửa sổ trên màn hình máy nhà để xử lý lỗi hoặc làm bước kế tiếp. Chạy tiếp thì không cần.</div>
  <div class="tablewrap"><table><tr><th>Lúc</th><th>Lệnh</th><th>Việc</th><th>Kết quả</th></tr>${(train.lenh||[]).map(x=>`<tr><td class="num">${esc(fmtWhen(x.tao_luc))}</td><td>${esc(TRLENH[x.lenh]||x.lenh)}</td><td>${esc(x.viec)}</td><td style="white-space:pre-line">${x.trang_thai==="xong"&&x.ket_qua?"":`<b>${esc(TRKQ[x.trang_thai]||x.trang_thai)}</b> `}${esc(x.ket_qua)}</td></tr>`).join("")||'<tr><td colspan="4" class="hint">Chưa gửi lệnh nào.</td></tr>'}</table></div>`;
}
async function trainLenh(lenh,viec){
  const v=((train.tram||{}).viec||[]).find(x=>x.ten===viec)||{}; let dong_y=false;
  if(lenh==="chay"&&v.canh_bao){if(!confirm(v.canh_bao+"\n\nVẫn chạy?"))return;dong_y=true;}
  if(lenh==="tat_ollama"&&!confirm("Tắt Ollama thì Thợ GPU và các công cụ khác không gọi được mô hình. Vẫn tắt?"))return;
  try{train=await api("train","POST",{lenh,viec,dong_y});toast("Đã gửi lệnh, chờ máy nhà nhận");}catch(e){toast(e.message);}
  renderTrain();
}

// ---------- Tab Hướng dẫn: cách dùng mọi công cụ (dữ liệu ở huong_dan.php) ----------
const HDNHOM={web:"Trên web","may-nha":"Trên máy nhà","dien-thoai":"Từ điện thoại","nen-tang":"Nền tảng chạy ngầm"};
let huongDan=null, hdMo="", hdDangTai=null;
async function loadHuongDan(){if($("#app").hidden)return;if(!huongDan)hdDangTai=hdDangTai||api("huong_dan").catch(e=>({loi:e.message}));if(hdDangTai){const d=await hdDangTai;if(!huongDan)huongDan=d;hdDangTai=null;}if(huongDan.loi){const l=huongDan;huongDan=null;renderHuongDan(l);return;}renderHuongDan();}
function hdLink(x){return /^https?:\/\//.test(x)?`<a href="${esc(x)}" target="_blank" rel="noopener">${esc(x)}</a>`:`<code title="Bấm để chép">${esc(x)}</code>`;}
function renderHuongDan(loi){
  const el=$("#hd-box"); if(!el)return;
  if(loi){el.innerHTML=`<div class="empty"><b>Không đọc được hướng dẫn</b><span>${esc(loi.loi)}</span></div>`;return;}
  if(!huongDan){el.innerHTML='<div class="hint">Đang tải…</div>';return;}
  const dangMo=new Set([...el.querySelectorAll("details.hd[open]")].map(d=>d.id.slice(10)));
  const q=($("#hd-tim").value||"").trim().toLowerCase(), bo=x=>x.normalize("NFD").replace(/[\u0300-\u036f]/g,"").replace(/đ/g,"d");
  const ds=huongDan.filter(m=>!q||bo(JSON.stringify(m).toLowerCase()).includes(bo(q)));
  el.innerHTML=ds.map(m=>`<details class="hd" id="huong-dan-${esc(m.id)}" ${q||hdMo===m.id||dangMo.has(m.id)||ds.length===1?"open":""}>
    <summary><b>${esc(m.ten)}</b><span class="hint">${esc(HDNHOM[m.nhom]||m.nhom)} · ${esc(m.dung_de)}</span></summary>
    <div class="than">
      ${(m.mo||[]).length?`<div><h4>Mở địa chỉ</h4><ul>${m.mo.map(([n,d])=>`<li>${esc(n)}: ${hdLink(d)}</li>`).join("")}</ul></div>`:""}
      ${(m.bam||[]).length?`<div><h4>Bấm / chạy</h4><ul>${m.bam.map(([f,g])=>`<li>${hdLink(f)}<br><span class="hint">${esc(g)}</span></li>`).join("")}</ul></div>`:""}
      ${(m.buoc||[]).length?`<div><h4>Các bước</h4><ol>${m.buoc.map(b=>`<li>${esc(b)}</li>`).join("")}</ol></div>`:""}
      ${(m.loi||[]).length?`<div><h4>Khi gặp lỗi</h4><ul>${m.loi.map(([h,c])=>`<li><b>${esc(h)}:</b> ${esc(c)}</li>`).join("")}</ul></div>`:""}
      <div class="hint">Chi tiết: ${esc(m.nguon||"")} · Cập nhật ${esc(m.cap_nhat||"")} · <a href="#huong-dan-${esc(m.id)}">link mục này</a></div>
    </div></details>`).join("")||'<div class="empty"><b>Không có mục nào khớp</b><span>Thử từ khác, ví dụ "train" hoặc "bat".</span></div>';
  if(hdMo){el.querySelectorAll(".hd.flash").forEach(x=>x.classList.remove("flash"));const c=document.getElementById("huong-dan-"+hdMo);if(c){c.open=true;c.classList.add("flash");c.scrollIntoView({block:"start"});}hdMo="";}
}

async function refresh(){
  try{
    const [t,p,u,b,ag,oi]=await Promise.all([api("tasks","GET",null,{includeDone:"1"}),api("projects"),api("usage","GET",null,{days:40}),api("budgets"),api("agents").catch(()=>({})),api("oppm_index").catch(()=>({plans:{},tasks:{}}))]);
    agents=ag.agents||[];hangDoi=ag.hang_doi||{};oppmIdx={plans:oi.plans||{},tasks:oi.tasks||{}};
    tasks=t;projects=p;usage=u.days.map(d=>({id:d.day,...d}));budgets={...DEFAULT_BUDGETS,...b};
    projectOptions();renderAll();$("#conn").textContent="Cập nhật "+new Date().toLocaleTimeString("vi-VN",{hour:"2-digit",minute:"2-digit"});$("#conn").classList.remove("off");
  }catch(e){$("#conn").textContent=e.message;$("#conn").classList.add("off");}
}
function showLogin(){$("#login").hidden=false;$("#app").hidden=true;}
function setRO(){document.querySelectorAll("button.primary,#d-del").forEach(b=>b.disabled=true);$("#conn").textContent="Chỉ xem (không có quyền ghi)";$("#conn").classList.add("off")}

function renderAll(){renderStrip();renderAgents();if(tab==="tasks"){renderBoard();renderDrawer()}else{$("#drawer").hidden=true;$("#main").classList.remove("with-drawer")}if(tab==="review")renderReview();if(tab==="projects")renderProjects();if(tab==="sanpham")renderSanPham();if(tab==="usage")renderUsage();if(tab==="giamsat")loadGiamSat();if(tab==="ban")renderBan();if(tab==="train")renderTrain();if(tab==="huongdan"&&!huongDan)loadHuongDan();}

function wire(){
  document.querySelectorAll(".tabs button").forEach(b=>b.onclick=()=>{selectTab(b.dataset.tab);history.replaceState(null,"",location.pathname+({review:"#duyet",train:"#train",huongdan:"#huong-dan",sanpham:"#san-pham"}[b.dataset.tab]||""))});
  $("#hd-tim").addEventListener("input",()=>renderHuongDan());
  $("#hd-box").addEventListener("click",e=>{const c=e.target.closest("code");if(c&&navigator.clipboard)navigator.clipboard.writeText(c.textContent).then(()=>toast("Đã chép: "+c.textContent)).catch(()=>{});});
  $("#strip").addEventListener("click",e=>{const g=e.target.closest("[data-go]");if(g)location.hash=g.dataset.go});
  $("#strip").addEventListener("keydown",e=>{const g=e.target.closest("[data-go]");if(g&&e.key==="Enter")location.hash=g.dataset.go});
  window.addEventListener("hashchange",applyHash);
  $("#rlist").addEventListener("input",e=>{if(e.target.dataset.r==="note"){const id=e.target.closest(".rcard").dataset.id;rstate[id].note=e.target.value}});
  $("#rlist").addEventListener("click",async e=>{
    const b=e.target.closest("[data-r]");if(!b||b.dataset.r==="note")return;const id=b.closest(".rcard").dataset.id, st=rstate[id];if(!st)return;
    const a=b.dataset.r;
    if(a==="approve"||a==="return"){st.mode=a;st.msg="";renderReview();if(a==="return")setTimeout(()=>document.getElementById("rn-"+id)?.focus(),0);return;}
    if(a==="cancel"){st.mode="";st.msg="";renderReview();return;}
    if(a==="toggle"){st.open=!st.open;renderReview();return;}
    if(a==="approve-go"){await reviewAct(id,"approve");return;}
    if(a==="return-go"){await reviewAct(id,"return");return;}
    if(a==="detail"){location.hash="#viec-"+id;return;}
    if(a==="copy"){const u=permalink(id);try{await navigator.clipboard.writeText(u);toast("Đã chép link việc này")}catch{prompt("Chép link:",u)}return;}
  });
  ["#f-who","#f-group","#f-project","#f-done"].forEach(s=>$(s).onchange=()=>{renderBoard();syncOppmNav();});
  ["#sp-project","#sp-who","#sp-xong"].forEach(s=>$(s).onchange=renderSanPham);$("#sp-q").oninput=renderSanPham;
  $("#board").addEventListener("click",async e=>{
    const g=e.target.closest("[data-gap]");if(g){e.stopPropagation();g.disabled=true;await giaoNgay(g.dataset.id,g.dataset.gap);return;}
    const h=e.target.closest("[data-gap-huy]");if(h){e.stopPropagation();try{await api("huy_giao_ngay","POST",{id:h.dataset.gapHuy});toast("Đã rút khỏi hàng chờ");await refresh();}catch(err){toast(err.message)}return;}
  });
  $("#board").addEventListener("click",e=>{if(e.target.closest("[data-gap],[data-gap-huy]"))return;const c=e.target.closest(".card");if(!c)return;sel=c.dataset.id;renderBoard();renderDrawer()});
  $("#board").addEventListener("keydown",e=>{if(e.key==="Enter"){const c=e.target.closest(".card");if(c){sel=c.dataset.id;renderBoard();renderDrawer()}}});
  $("#train-box").addEventListener("click",e=>{const b=e.target.closest("[data-tr]");if(b&&!b.disabled){b.disabled=true;trainLenh(b.dataset.tr,b.dataset.viec).finally(renderTrain);}});
  $("#nt-add").onclick=async()=>{
    const title=$("#nt-title").value.trim();if(!title){toast("Nhập tên việc");return;}
    await write({action:"tasks"},{title,projectId:$("#nt-project").value,group:$("#nt-group").value,who:$("#nt-who").value,priority:+$("#nt-pri").value,due:$("#nt-due").value||"",desc:$("#nt-desc").value},"Đã thêm việc");
    $("#nt-title").value="";$("#nt-desc").value="";$("#nt-due").value="";
  };
  $("#nt-suggest").onclick=async()=>{
    const text=[$("#nt-title").value.trim(),$("#nt-desc").value.trim()].filter(Boolean).join("\n");
    if(!text){toast("Gõ mô tả thô vào ô Việc mới trước");return;}
    const b=$("#nt-suggest");b.disabled=true;b.textContent="Đang phân tích…";
    try{const r=await api("suggest","POST",{text});
      $("#nt-title").value=r.title||$("#nt-title").value;$("#nt-group").value=r.group;$("#nt-who").value=r.who;$("#nt-pri").value=String(r.priority||2);$("#nt-due").value=r.due||"";$("#nt-desc").value=r.desc||"";
      if(r.projectId&&[...$("#nt-project").options].some(o=>o.value===r.projectId))$("#nt-project").value=r.projectId;
      const rs=$("#nt-reason");rs.hidden=false;rs.style.color="";rs.textContent="Gợi ý ("+(r.model||"gemini")+", "+(r.tokens||0)+" token): "+(r.reason||"")+" — kiểm tra rồi bấm Thêm việc.";
    }catch(e){const rs=$("#nt-reason");rs.hidden=false;rs.style.color="var(--bad)";rs.textContent="Gợi ý thất bại: "+e.message;}finally{b.disabled=false;b.textContent="✨ Gợi ý điền";}
  };
  $("#nt-claude").onclick=async()=>{
    const text=[$("#nt-title").value.trim(),$("#nt-desc").value.trim()].filter(Boolean).join("\n");
    if(!text){toast("Gõ mô tả thô vào ô Việc mới trước");return;}
    await write({action:"tasks"},{title:text.split("\n")[0].slice(0,90),desc:"[Claude phân loại] "+text,who:"claude",priority:2,group:$("#nt-group").value,projectId:$("#nt-project").value},"Đã giao Claude quản gia phân loại (phiên sáng)");
    $("#nt-title").value="";$("#nt-desc").value="";
  };
  $("#settings-btn").onclick=async()=>{const p=$("#settings");p.hidden=!p.hidden;if(!p.hidden){try{const r=await api("settings");const g=r.gemini_auto||{};$("#set-model-info").textContent=g.last_ok?"Đang dùng: "+g.last_ok:(g.candidates&&g.candidates.length?"Sẽ thử: "+g.candidates.join(", "):"Chưa chọn (bấm Kiểm tra key).");$("#set-info").textContent=r.gemini_api_key_masked?"Key hiện có: "+r.gemini_api_key_masked:"Chưa có key.";}catch(e){$("#set-info").textContent=e.message}}};
  $("#set-close").onclick=()=>{$("#settings").hidden=true};
  $("#set-test").onclick=async()=>{const o=$("#set-test-out"),b=$("#set-test");o.hidden=false;o.style.color="";o.textContent="Đang gọi thử Gemini…";b.disabled=true;
    try{if($("#set-key").value.trim()){await api("settings","POST",{gemini_api_key:$("#set-key").value});$("#set-key").value="";}
      const r=await api("gemini_test");o.style.color=r.ok?"var(--good)":"var(--bad)";
      o.textContent=(r.ok?"✓ ":"✗ ")+r.message+(r.tried&&r.tried.length>1?" Đã thử: "+r.tried.join(", ")+".":"")+(r.models&&r.models.length?" Key dùng được: "+r.models.join(", ")+".":"");
      if(r.ok)$("#set-model-info").textContent="Đang dùng: "+r.model;
    }catch(e){o.style.color="var(--bad)";o.textContent="✗ "+e.message}finally{b.disabled=false}};
  $("#set-save").onclick=async()=>{try{await api("settings","POST",{gemini_api_key:$("#set-key").value});$("#set-key").value="";toast("Đã lưu cài đặt");$("#settings").hidden=true;}catch(e){toast(e.message)}};
  $("#np-add").onclick=async()=>{
    const name=$("#np-name").value.trim();if(!name){toast("Nhập tên dự án");return;}
    await write({action:"projects"},{name,group:$("#np-group").value,due:$("#np-due").value||"",goal:$("#np-goal").value},"Đã thêm dự án");
    $("#np-name").value="";$("#np-goal").value="";
  };
  document.addEventListener("click",async e=>{
    if(e.target.id!=="u-save")return;
    const data={day:today(),mode:"set",note:$("#u-note").value};
    USAGE_KEYS.forEach(k=>data[k]=+($("#u-"+k).value||0));
    await write({action:"usage"},data,"Đã lưu tiêu hao hôm nay");
  });
}

async function start(){
  fillSelects();wire();
  try{const t=localStorage.getItem("hv-tab");if(!location.hash&&t&&$("#tab-"+t))selectTab(t);}catch{}
  renderAll();
  $("#pw-go").onclick=async()=>{try{await api("login","POST",{password:$("#pw").value});$("#login").hidden=true;$("#app").hidden=false;$("#pw").value="";await refresh();applyHash();}catch(e){$("#pw-msg").textContent=e.message;}};
  $("#pw").addEventListener("keydown",e=>{if(e.key==="Enter")$("#pw-go").click()});
  $("#logout").onclick=async()=>{await api("logout","POST",{});showLogin();};
  const w=await fetch("api.php?action=whoami",{credentials:"same-origin"}).then(r=>r.json()).catch(()=>({}));
  if(!w.loggedIn){showLogin();return;}
  await refresh();
  applyHash();
  setInterval(()=>{if(document.visibilityState==="visible")refresh()},60000);
  if(tab==="train")loadTrain();
  if(tab==="huongdan")loadHuongDan();
  setInterval(()=>{if(tab==="train"&&document.visibilityState==="visible"&&!$("#app").hidden)loadTrain()},4000);
  let dauVet="";
  setInterval(async()=>{if(document.visibilityState!=="visible")return;await loadAgents();
    const v=JSON.stringify([agents.map(a=>[a.state,a.taskId,a.cho]),Object.values(hangDoi).flat().map(x=>[x.id,x.status])]);
    if(dauVet&&v!==dauVet)refresh();dauVet=v;},10000);
}
start();
</script>
</div></body></html>
