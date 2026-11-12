<style>
:root{
  color-scheme:light dark;
  --bg:#f5f5f7; --surface:#fff; --surface-2:#fafafb; --sidebar:#fbfbfc;
  --border:#e4e4e8; --border-strong:#d2d2d8;
  --text:#1c1c21; --text-2:#5f616c; --text-3:#8b8d98;
  --accent:#5856d6; --accent-hover:#4b49c4; --accent-soft:#eeeefd; --accent-text:#4644b8;
  --green:#137a45; --green-soft:#e6f4ec; --amber:#8a5800; --amber-soft:#fcf1d8;
  --red:#b42318; --red-soft:#fdecea; --gray:#5f616c; --gray-soft:#f0f0f3;
  --shadow:0 1px 2px rgba(16,16,28,.04),0 1px 1px rgba(16,16,28,.03);
  --shadow-lg:0 12px 32px rgba(16,16,28,.10),0 2px 6px rgba(16,16,28,.06);
  --ring:0 0 0 3px rgba(88,86,214,.22);
  --radius:12px; --radius-sm:8px;
  --mono:ui-monospace,"SF Mono",SFMono-Regular,Menlo,Consolas,monospace;
}
@media (prefers-color-scheme:dark){:root{
  --bg:#0e0f12; --surface:#16171b; --surface-2:#1b1c21; --sidebar:#121316;
  --border:#26272d; --border-strong:#34353d;
  --text:#ececf1; --text-2:#a2a4b0; --text-3:#7a7c88;
  --accent:#7d7aff; --accent-hover:#918fff; --accent-soft:#23234a; --accent-text:#a9a7ff;
  --green:#5fd394; --green-soft:#11291c; --amber:#f0c25a; --amber-soft:#2e240f;
  --red:#ff8b80; --red-soft:#331715; --gray:#a2a4b0; --gray-soft:#22232a;
  --shadow:0 1px 2px rgba(0,0,0,.3); --shadow-lg:0 12px 32px rgba(0,0,0,.45);
  --ring:0 0 0 3px rgba(125,122,255,.3);
}}
*{box-sizing:border-box}
html{-webkit-text-size-adjust:100%}
body{margin:0;background:var(--bg);color:var(--text);font:14px/1.5 -apple-system,BlinkMacSystemFont,"SF Pro Text","Segoe UI",Inter,Roboto,sans-serif;-webkit-font-smoothing:antialiased}
a{color:var(--accent-text);text-decoration:none}a:hover{text-decoration:underline}
.i{flex:none;display:block}
code,.mono{font-family:var(--mono);font-size:12.5px}
code{background:var(--gray-soft);padding:2px 6px;border-radius:5px}

/* ---------- shell ---------- */
.side{position:fixed;inset:0 auto 0 0;width:248px;background:var(--sidebar);border-right:1px solid var(--border);display:flex;flex-direction:column;z-index:30;transition:transform .2s ease}
.side-brand{display:flex;align-items:center;gap:10px;padding:18px 18px 14px;color:var(--text)}
.side-brand:hover{text-decoration:none}
.mark{display:grid;place-items:center;width:30px;height:30px;border-radius:8px;background:linear-gradient(135deg,#6e6cf0,#4b49c4);color:#fff;font:700 11px/1 -apple-system,sans-serif;letter-spacing:.04em;box-shadow:inset 0 1px 0 rgba(255,255,255,.25)}
.side-brand b{display:block;font-size:14px;font-weight:650;letter-spacing:-.01em}
.side-brand small{display:block;color:var(--text-3);font-size:12px}
.side-nav{flex:1;overflow-y:auto;padding:6px 10px}
.side-label{color:var(--text-3);font-size:11px;font-weight:600;letter-spacing:.06em;text-transform:uppercase;padding:14px 10px 6px}
.side-nav a{display:flex;align-items:center;gap:10px;padding:7px 10px;border-radius:8px;color:var(--text-2);font-weight:500;margin-bottom:1px}
.side-nav a:hover{background:var(--gray-soft);color:var(--text);text-decoration:none}
.side-nav a[aria-current]{background:var(--surface);color:var(--text);box-shadow:var(--shadow),0 0 0 1px var(--border)}
.side-nav a[aria-current] .i{color:var(--accent)}
.side-nav .count{margin-left:auto;color:var(--text-3);font-size:12px;font-variant-numeric:tabular-nums}
.side-foot{border-top:1px solid var(--border);padding:12px 10px;display:flex;align-items:center;gap:8px}
.avatar{display:grid;place-items:center;width:30px;height:30px;border-radius:50%;background:var(--accent-soft);color:var(--accent-text);font-weight:650;font-size:12px;flex:none}
.side-foot .who{min-width:0;flex:1}
.side-foot .who a{display:block;color:var(--text);font-weight:550;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.side-foot .who small{color:var(--text-3);font-size:12px}
.side-foot form{margin:0}
.icon-btn{display:grid;place-items:center;width:32px;height:32px;border-radius:8px;border:0;background:transparent;color:var(--text-2);cursor:pointer}
.icon-btn:hover{background:var(--gray-soft);color:var(--text)}
.main{margin-left:248px;min-height:100vh}
.mobilebar{display:none}
.content{max-width:1160px;margin:0 auto;padding:28px 32px 64px}
.nav-toggle{position:absolute;opacity:0;pointer-events:none}
.scrim{display:none}

/* ---------- page header ---------- */
.page-head{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:24px}
.page-head h1{font-size:24px;line-height:1.2;font-weight:680;letter-spacing:-.02em;margin:0;display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.page-head .sub{color:var(--text-2);margin:6px 0 0}
.crumbs{display:inline-flex;align-items:center;gap:6px;color:var(--text-2);font-size:13px;margin-bottom:8px}
.crumbs:hover{color:var(--text);text-decoration:none}
.actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.actions form{margin:0}

/* ---------- buttons ---------- */
.btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:34px;padding:0 14px;border-radius:var(--radius-sm);border:1px solid var(--border-strong);background:var(--surface);color:var(--text);font:inherit;font-weight:560;cursor:pointer;white-space:nowrap;box-shadow:var(--shadow);transition:background .12s,border-color .12s}
.btn:hover{background:var(--surface-2);text-decoration:none}
.btn:focus-visible,input:focus,select:focus,textarea:focus{outline:0;box-shadow:var(--ring);border-color:var(--accent)}
.btn.primary{background:var(--accent);border-color:var(--accent);color:#fff;box-shadow:0 1px 2px rgba(88,86,214,.3),inset 0 1px 0 rgba(255,255,255,.15)}
.btn.primary:hover{background:var(--accent-hover)}
.btn.danger{color:var(--red)}
.btn.danger:hover{background:var(--red-soft);border-color:var(--red-soft)}
.btn.ghost{border-color:transparent;background:transparent;box-shadow:none;color:var(--text-2)}
.btn.ghost:hover{background:var(--gray-soft);color:var(--text)}
.btn.sm{height:28px;padding:0 10px;font-size:13px}
.btn.block{width:100%}

/* ---------- cards ---------- */
.card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);box-shadow:var(--shadow);margin-bottom:20px}
.card-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 20px;border-bottom:1px solid var(--border)}
.card-head h2{font-size:15px;font-weight:620;margin:0;letter-spacing:-.01em;display:flex;align-items:center;gap:8px}
.card-head .hint{margin:2px 0 0}
.card-body{padding:20px}
.card-foot{padding:14px 20px;border-top:1px solid var(--border);background:var(--surface-2);border-radius:0 0 var(--radius) var(--radius);display:flex;justify-content:flex-end;gap:8px}
.grid{display:grid;gap:20px}
.grid>*{min-width:0}
.cols-main{grid-template-columns:minmax(0,1fr) 340px;align-items:start}
.cols-2{grid-template-columns:repeat(auto-fit,minmax(320px,1fr))}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:16px;margin-bottom:24px}
.stat{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:16px 18px;box-shadow:var(--shadow)}
.stat .label{display:flex;align-items:center;gap:6px;color:var(--text-2);font-size:13px;font-weight:500}
.stat .value{font-size:28px;font-weight:680;letter-spacing:-.02em;margin-top:6px;font-variant-numeric:tabular-nums}
.stat .note{color:var(--text-3);font-size:12px}

/* ---------- tables ---------- */
.table-wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse}
th{text-align:left;font-size:12px;font-weight:550;color:var(--text-3);padding:10px 20px;border-bottom:1px solid var(--border);white-space:nowrap;background:var(--surface-2)}
td{padding:12px 20px;border-bottom:1px solid var(--border);vertical-align:middle}
tbody tr:last-child td{border-bottom:0}
tbody tr:hover td{background:var(--surface-2)}
td.num{font-variant-numeric:tabular-nums;text-align:right}
.cell-title{color:var(--text);font-weight:560}
.cell-sub{display:block;color:var(--text-3);font-size:12.5px;margin-top:1px}
.row-link{color:inherit}.row-link:hover{text-decoration:none}.row-link:hover .cell-title{color:var(--accent-text)}

/* ---------- pills / tags ---------- */
.pill{display:inline-flex;align-items:center;gap:6px;height:22px;padding:0 9px;border-radius:999px;font-size:12px;font-weight:560;white-space:nowrap}
.pill .dot{width:6px;height:6px;border-radius:50%;background:currentColor}
.pill.green{background:var(--green-soft);color:var(--green)}
.pill.amber{background:var(--amber-soft);color:var(--amber)}
.pill.red{background:var(--red-soft);color:var(--red)}
.pill.gray{background:var(--gray-soft);color:var(--gray)}
.tag{display:inline-flex;align-items:center;gap:4px;height:22px;padding:0 8px;border-radius:6px;background:var(--accent-soft);color:var(--accent-text);font-size:12px;font-weight:560}
.muted{color:var(--text-2)}.faint{color:var(--text-3)}

/* ---------- forms ---------- */
.form-section{display:grid;grid-template-columns:240px minmax(0,1fr);gap:24px;padding:24px 20px;border-bottom:1px solid var(--border)}
.form-section:last-of-type{border-bottom:0}
.form-section h3{font-size:14px;font-weight:620;margin:0 0 4px}
.form-section p{color:var(--text-2);font-size:13px;margin:0}
.fields{display:grid;gap:16px}
.row{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(200px,1fr))}
.row.three{grid-template-columns:repeat(3,minmax(0,1fr))}
::placeholder{color:var(--text-3);opacity:.75}
label{display:block;font-weight:560;font-size:13px;margin:0 0 6px;color:var(--text)}
.hint{font-weight:400;color:var(--text-3);font-size:12.5px;margin-top:4px;display:block}
input[type=text],input[type=email],input[type=password],input[type=date],input[type=number],input[type=search],input[type=file],select,textarea{
  width:100%;height:36px;padding:0 11px;border:1px solid var(--border-strong);border-radius:var(--radius-sm);background:var(--surface);color:var(--text);font:inherit;transition:border-color .12s,box-shadow .12s}
input[type=file]{padding:6px 8px;height:auto}
textarea{height:auto;min-height:88px;padding:9px 11px;font-family:var(--mono);font-size:12.5px;line-height:1.55;resize:vertical}
textarea.prose{font-family:inherit;font-size:14px}
select{appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%238b8d98' stroke-width='2.4'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 11px center;padding-right:30px}
.checks{display:flex;flex-wrap:wrap;gap:8px}
.check{display:inline-flex;align-items:center;gap:8px;height:34px;padding:0 12px;border:1px solid var(--border-strong);border-radius:var(--radius-sm);font-weight:500;cursor:pointer;margin:0;background:var(--surface)}
.check:has(input:checked){border-color:var(--accent);background:var(--accent-soft);color:var(--accent-text)}
.check input{accent-color:var(--accent);margin:0}
.search{position:relative;flex:1;min-width:220px}
.search .i{position:absolute;left:11px;top:50%;transform:translateY(-50%);color:var(--text-3)}
.search input{padding-left:34px}
.toolbar{display:flex;gap:8px;flex-wrap:wrap;padding:14px 20px;border-bottom:1px solid var(--border)}
.toolbar select{width:auto;min-width:140px}

/* ---------- misc ---------- */
.flash{display:flex;align-items:center;gap:10px;padding:11px 14px;border-radius:var(--radius-sm);margin-bottom:20px;background:var(--green-soft);color:var(--green);font-weight:500}
.flash.err,.error{background:var(--red-soft);color:var(--red)}
.error{display:flex;gap:10px;align-items:flex-start;padding:11px 14px;border-radius:var(--radius-sm);margin:0 0 16px;font-weight:500}
.empty{padding:44px 20px;text-align:center;color:var(--text-2)}
.empty .i{margin:0 auto 10px;color:var(--text-3)}
.empty b{display:block;color:var(--text);font-size:15px;margin-bottom:4px}
dl.kv{display:grid;grid-template-columns:max-content minmax(0,1fr);gap:10px 16px;margin:0;font-size:13.5px}
dl.kv dt{color:var(--text-2)}dl.kv dd{margin:0;word-break:break-word}
.keybox{display:flex;align-items:center;gap:10px;padding:12px 14px;border:1px dashed var(--border-strong);border-radius:var(--radius-sm);background:var(--surface-2);font:600 14px/1.4 var(--mono);letter-spacing:.02em;user-select:all;word-break:break-all}
pre{background:var(--surface-2);border:1px solid var(--border);padding:14px 16px;border-radius:var(--radius-sm);overflow-x:auto;font:12.5px/1.6 var(--mono);margin:0}
.list{list-style:none;margin:0;padding:0}
.list li{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 20px;border-bottom:1px solid var(--border)}
.list li:last-child{border-bottom:0}
.lock-row{display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid var(--border)}
.lock-row:last-child{border-bottom:0}
.lock-row .i{color:var(--text-3)}
.lock-row .k{color:var(--text-2);width:64px;flex:none}
.lock-row .v{min-width:0;word-break:break-all}
details.danger{border-color:var(--red-soft)}
details>summary{cursor:pointer;list-style:none;padding:16px 20px;font-weight:600}
details>summary::-webkit-details-marker{display:none}
details[open]>summary{border-bottom:1px solid var(--border)}
.auth{min-height:100vh;display:grid;place-items:center;padding:24px 16px}
.auth-card{width:100%;max-width:400px}
.auth-brand{display:flex;flex-direction:column;align-items:center;gap:12px;margin-bottom:22px;text-align:center}
.auth-brand .mark{width:44px;height:44px;border-radius:12px;font-size:14px}
.auth-brand h1{font-size:22px;letter-spacing:-.02em;margin:0}
.auth-brand p{color:var(--text-2);margin:0}
.auth .card-body .btn{margin-top:4px}

/* ---------- responsive ---------- */
@media (max-width:1080px){.cols-main{grid-template-columns:minmax(0,1fr)}}
@media (max-width:640px){.row.three{grid-template-columns:minmax(0,1fr)}.stats{grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:12px}.stat .value{font-size:24px}}
@media (max-width:900px){
  .side{transform:translateX(-100%);box-shadow:var(--shadow-lg)}
  .nav-toggle:checked~.side{transform:none}
  .nav-toggle:checked~.scrim{display:block;position:fixed;inset:0;background:rgba(0,0,0,.35);z-index:20}
  .main{margin-left:0}
  .mobilebar{display:flex;align-items:center;gap:10px;height:56px;padding:0 12px;background:var(--surface);border-bottom:1px solid var(--border);position:sticky;top:0;z-index:10;font-weight:650}
  .content{padding:20px 16px 48px}
  .form-section{grid-template-columns:1fr;gap:12px}
  th,td{padding:10px 14px}
}
</style>
