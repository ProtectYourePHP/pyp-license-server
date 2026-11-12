<style>
:root{color-scheme:light dark;--bg:#f5f6f8;--card:#fff;--fg:#1b2130;--mut:#5d6677;--line:#dfe3ea;--soft:#eef1f5;
--acc:#2652d9;--acc-fg:#fff;--ok:#0b7a4b;--ok-bg:#e3f5ec;--warn:#946200;--warn-bg:#fcf1d6;--err:#b42318;--err-bg:#fde8e6;
--mono:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace}
@media (prefers-color-scheme:dark){:root{--bg:#111419;--card:#191d24;--fg:#e5e8ee;--mut:#98a1b0;--line:#2b313b;--soft:#20252e;
--acc:#7c9dff;--acc-fg:#0d1220;--ok:#6fd8a1;--ok-bg:#163126;--warn:#f1c35a;--warn-bg:#352a12;--err:#ff8a7f;--err-bg:#3a1a18}}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--fg);font:15px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
a{color:var(--acc);text-decoration:none}a:hover{text-decoration:underline}
.wrap{max-width:1120px;margin:0 auto;padding:0 16px}
main.wrap{padding-top:24px;padding-bottom:48px}
.top{background:var(--card);border-bottom:1px solid var(--line)}
.top-in{display:flex;align-items:center;gap:24px;min-height:56px;flex-wrap:wrap}
.brand{display:flex;align-items:center;gap:10px;color:var(--fg);font-weight:650}
.logo{background:var(--acc);color:var(--acc-fg);border-radius:6px;padding:2px 7px;font-size:13px;letter-spacing:.04em}
.nav{display:flex;gap:4px;flex:1;flex-wrap:wrap}
.nav a,.me a{color:var(--mut);padding:6px 10px;border-radius:6px}
.nav a[aria-current],.me a[aria-current]{background:var(--soft);color:var(--fg)}
.me{display:flex;align-items:center;gap:8px;font-size:14px}
.me form{margin:0}
h1{font-size:22px;margin:0 0 4px}h2{font-size:16px;margin:0 0 12px}
.sub{color:var(--mut);margin:0 0 20px}
.head{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:20px}
.head .sub{margin:0}
.card{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:20px;margin-bottom:20px}
.card.flush{padding:0;overflow:hidden}
.grid{display:grid;gap:20px}
.g2{grid-template-columns:repeat(auto-fit,minmax(320px,1fr))}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin-bottom:20px}
.stat{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:14px 16px}
.stat b{display:block;font-size:26px;font-weight:650;font-variant-numeric:tabular-nums}
.stat span{color:var(--mut);font-size:13px}
.table-wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse;font-size:14px}
th,td{text-align:left;padding:10px 14px;border-bottom:1px solid var(--line);vertical-align:top}
th{font-weight:600;color:var(--mut);font-size:12px;text-transform:uppercase;letter-spacing:.04em;background:var(--soft)}
tr:last-child td{border-bottom:0}
td.num{font-variant-numeric:tabular-nums}
.mono,code{font-family:var(--mono);font-size:13px}
code{background:var(--soft);padding:1px 5px;border-radius:4px}
pre{background:var(--soft);padding:12px 14px;border-radius:8px;overflow-x:auto;font:13px/1.5 var(--mono);margin:0}
.badge{display:inline-block;padding:1px 8px;border-radius:999px;font-size:12px;font-weight:600;white-space:nowrap}
.badge.ok,.badge.active{background:var(--ok-bg);color:var(--ok)}
.badge.expired,.badge.not_authorized{background:var(--warn-bg);color:var(--warn)}
.badge.revoked,.badge.invalid,.badge.unknown_project,.badge.bad_request{background:var(--err-bg);color:var(--err)}
.muted{color:var(--mut)}
.empty{padding:28px;text-align:center;color:var(--mut)}
label{display:block;font-weight:600;font-size:14px;margin:0 0 6px}
.hint{font-weight:400;color:var(--mut);font-size:13px}
.field{margin-bottom:16px}
input[type=text],input[type=email],input[type=password],input[type=date],input[type=number],input[type=search],select,textarea{
width:100%;padding:9px 11px;border:1px solid var(--line);border-radius:7px;background:var(--card);color:var(--fg);font:inherit}
textarea{min-height:84px;font-family:var(--mono);font-size:13px;resize:vertical}
input:focus,select:focus,textarea:focus,button:focus-visible{outline:2px solid var(--acc);outline-offset:1px}
.row{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(220px,1fr))}
.btn{display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border-radius:7px;border:1px solid var(--line);background:var(--card);color:var(--fg);font:inherit;font-weight:600;cursor:pointer;text-decoration:none}
.btn:hover{text-decoration:none;background:var(--soft)}
.btn.primary{background:var(--acc);border-color:var(--acc);color:var(--acc-fg)}
.btn.danger{color:var(--err)}
.btn-row{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.btn-row form{margin:0}
button.link{background:none;border:0;color:var(--mut);font:inherit;cursor:pointer;padding:6px 4px}
.flash{padding:10px 14px;border-radius:8px;margin-bottom:20px;background:var(--ok-bg);color:var(--ok)}
.flash.err,.error{background:var(--err-bg);color:var(--err);padding:10px 14px;border-radius:8px;margin-bottom:16px}
.filters{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px}
.filters input[type=search]{flex:1;min-width:200px}.filters select{width:auto}
dl.kv{display:grid;grid-template-columns:max-content 1fr;gap:6px 16px;margin:0;font-size:14px}
dl.kv dt{color:var(--mut)}dl.kv dd{margin:0;word-break:break-word}
.key{font:600 16px/1.4 var(--mono);letter-spacing:.03em;user-select:all;word-break:break-all}
.auth{max-width:400px;margin:10vh auto}
.auth .brand{justify-content:center;margin-bottom:20px;font-size:18px}
details summary{cursor:pointer;color:var(--acc);font-weight:600}
@media (max-width:640px){.me{width:100%;justify-content:flex-end}th,td{padding:8px 10px}}
</style>
