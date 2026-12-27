{{-- Look of the seller pages. Colours come from layouts/app.blade.php, like the Buy Logs page. --}}
<style>
.sv{min-width:0;max-width:980px;margin:0 auto;color:var(--ink);font-size:13.5px;line-height:1.5;--bad:#b91c1c;--bad-t:rgba(220,38,38,.09)}
.dark .sv{--bad:#fca5a5;--bad-t:rgba(248,113,113,.14)}
.sv *{box-sizing:border-box}.sv :is(h2,h3,p,dl,dd,ul){margin:0}.sv ul{padding:0;list-style:none}
.sv :is(button,input,select,textarea){font-family:inherit}.sv button{cursor:pointer}
.sv :is(a,button,input,select,textarea,summary):focus-visible{outline:2px solid var(--accent);outline-offset:2px}
.sv-h h2{font-size:22px;font-weight:800;letter-spacing:-.035em;line-height:1.2}.sv-h p{margin-top:4px;color:var(--muted);max-width:60ch}
.sv-sec{margin-top:28px}.sv-bar{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:10px}.sv-bar h3,.sv-dlg h3{font-size:16px;font-weight:800;letter-spacing:-.025em}
.sv-go,.sv-alt{display:inline-flex;align-items:center;justify-content:center;min-height:42px;padding:0 18px;border:1px solid transparent;border-radius:999px;font-size:13px;font-weight:700;text-decoration:none;white-space:nowrap}
.sv-go{background:var(--blue);color:#fff}.sv-go:hover{background:var(--blue-2)}.sv-go[disabled]{opacity:.55;cursor:default}
.sv-alt{border-color:var(--line);background:var(--surface);color:var(--ink)}.sv-alt:hover{border-color:var(--accent);color:var(--accent)}
.sv-ok,.sv-no,.sv-tip{margin:14px 0 0!important;padding:12px 15px;border-radius:14px;font-weight:600}
.sv-ok{background:var(--mint-t);color:var(--mint)}.sv-no{background:var(--bad-t);color:var(--bad)}.sv-tip{background:var(--peach);color:var(--brown);font-weight:500}
.sv-money{margin-top:16px;padding:22px 22px 20px;border-radius:20px;background:var(--night);color:#fff}
.sv-money>div{display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:16px}
.sv-money p b{display:block;font-size:clamp(28px,7vw,38px);font-weight:800;letter-spacing:-.045em;line-height:1.1}
.sv-money dl{display:flex;flex-wrap:wrap;gap:10px 30px;margin-top:18px;padding-top:15px;border-top:1px solid rgba(255,255,255,.16)}
.sv-money dt{color:rgba(255,255,255,.78);font-size:12.5px}.sv-money dd{font-weight:700}
.sv-money .sv-alt{border-color:rgba(255,255,255,.3);background:none;color:#fff}.sv-btns{display:flex;flex-wrap:wrap;gap:8px}
.sv-list{border:1px solid var(--line);border-radius:16px;background:var(--surface);overflow:hidden}
.sv-list>li{display:flex;flex-wrap:wrap;align-items:center;gap:8px 14px;padding:13px 15px}.sv-list>li+li{border-top:1px solid var(--line)}
.sv-who{flex:1 1 200px;min-width:0}.sv-who b{display:block;font-weight:700;overflow-wrap:anywhere}.sv-who small{display:block;color:var(--muted);font-size:12.5px}
.sv-tag{display:inline-block;padding:3px 10px;border-radius:99px;background:var(--bg);color:var(--muted);font-size:12px;font-weight:700;white-space:nowrap}
.sv-tag.is-ok{background:var(--mint-t);color:var(--mint)}.sv-tag.is-wait{background:var(--peach);color:var(--brown)}.sv-tag.is-bad{background:var(--bad-t);color:var(--bad)}
.sv-sum{margin-left:auto;text-align:right;font-weight:700;font-variant-numeric:tabular-nums}.sv-sum small{display:block;color:var(--muted);font-size:12.5px;font-weight:500}
.sv-list form{margin:0}.sv-list .sv-alt{min-height:38px;padding:0 14px;font-size:12.5px}
.sv-empty{padding:34px 20px;border:1px dashed var(--line);border-radius:16px;text-align:center;color:var(--muted)}.sv-empty b{display:block;color:var(--ink);font-size:14.5px}
.sv-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px 12px}.sv-form>.w{grid-column:1/-1}
.sv-f{display:block;min-width:0}.sv-f>span{display:block;margin-bottom:6px;font-weight:700}.sv-f i{color:var(--muted);font-style:normal;font-weight:500}
.sv :is(.sv-f,.sv-lv) :is(input,select,textarea){display:block;width:100%;height:46px;margin:0;padding:0 14px;border:1px solid var(--line);border-radius:12px;background-color:var(--surface);color:var(--ink);font-size:16px;box-shadow:none}
.sv .sv-f textarea{height:auto;min-height:96px;padding:11px 14px;line-height:1.5;resize:vertical}.sv .sv-f textarea.is-code{min-height:150px;font:13.5px/1.6 ui-monospace,Menlo,Consolas,monospace}
.sv .sv-f input[type=file]{height:auto;padding:10px 12px;font-size:13px}.sv :is(input,select,textarea):focus{border-color:var(--accent)!important}
.sv-f small{display:block;margin-top:5px;color:var(--muted);font-size:12.5px;line-height:1.45}
.sv-tick{display:flex;gap:11px;align-items:flex-start;padding:13px 14px;border-radius:14px;background:var(--bg);cursor:pointer}.sv .sv-tick input{width:20px;height:20px;margin:1px 0 0;flex:none;accent-color:var(--blue)}
.sv-lv{display:grid;grid-template-columns:1fr auto 1.4fr auto;align-items:center;gap:9px;margin-top:8px;color:var(--muted)}
.sv details>summary{min-height:32px;font-weight:700;cursor:pointer}
.sv-dlg{width:min(560px,100vw);max-width:none;max-height:92vh;max-height:92dvh;margin:auto;padding:0;border:0;border-radius:22px;background:var(--surface);color:var(--ink);overflow:hidden}
.sv-dlg[open]{display:flex;flex-direction:column}.sv-dlg::backdrop{background:rgba(8,8,12,.55)}
.sv-dlg header{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 14px 14px 20px;border-bottom:1px solid var(--line)}
.sv-x{display:grid;place-items:center;width:42px;height:42px;flex:none;padding:0;border:0;border-radius:50%;background:var(--bg);color:var(--ink)}.sv-x svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2.2;stroke-linecap:round}
.sv-dlg>form,.sv-in{display:flex;flex-direction:column;min-height:0;margin:0}.sv-dlg .sv-body{padding:18px 20px;overflow-y:auto;overscroll-behavior:contain}
.sv-dlg footer{padding:13px 20px calc(15px + env(safe-area-inset-bottom,0px));border-top:1px solid var(--line)}.sv-dlg footer .sv-go{width:100%;min-height:46px}.sv-dlg .sv-no{margin:0 0 16px!important}
.sv-page{margin-top:18px;padding:20px;border:1px solid var(--line);border-radius:20px;background:var(--surface)}
@media(max-width:639px){.sv-dlg{width:100%;margin:auto 0 0;border-radius:22px 22px 0 0}.sv-form{grid-template-columns:minmax(0,1fr)}.sv-form.is-two{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>