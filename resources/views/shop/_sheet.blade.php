{{-- Look of the sheets that slide up: buy, cart, receipt, sort and filter. --}}
<style>
    /* ═════ Logs store ═════
       Buy sheet, cart and receipt, for Buy Logs and store pages.
       Every colour comes from layouts/app.blade.php (--blue, --accent, --peach, --mint …),
       so changing the brand colour there changes this page too, in light and dark. */
    .lg { min-width:0; color:var(--ink); --bad:#b91c1c; --bad-t:rgba(220,38,38,.09); }
    .dark .lg { --bad:#fca5a5; --bad-t:rgba(248,113,113,.14); }
    .lg, .lg * { box-sizing:border-box; }
    .lg[hidden], .lg [hidden] { display:none !important; }
    .lg-num { font-variant-numeric:tabular-nums; letter-spacing:-.02em; }
    .lg button:focus-visible, .lg a:focus-visible, .lg input:focus-visible + span, .lg-row:has(input:focus-visible), .lg-fab:focus-visible { outline:2px solid var(--accent); outline-offset:2px; }

    .lg-by { color:var(--muted); font-size:11px; font-weight:500; }
    .lg-ask { display:inline-block; margin-top:5px; color:var(--accent); font-size:12px; font-weight:700; text-underline-offset:3px; }
    .lg-care { margin:12px 0 0; padding:12px 14px; border-radius:14px; background:var(--peach); color:var(--brown); font-size:11.5px; line-height:1.55; }
    .lg-care a { color:inherit; font-weight:700; }
    .lg-badge { display:grid; place-items:center; min-width:16px; height:16px; padding:0 4px; border-radius:8px; background:var(--blue); color:#fff; font-size:10px; font-weight:800; line-height:1; font-variant-numeric:tabular-nums; }
    /* ── Cart. Its button takes the place of the WhatsApp button on this page. ── */
    .app-wa { display:none !important; }
    .lg-fab { position:fixed; right:14px; bottom:calc(var(--tabbar) + 14px + env(safe-area-inset-bottom, 0px)); z-index:46; display:grid; place-items:center; width:48px; height:48px; padding:0; border:0; border-radius:50%; background:linear-gradient(140deg, #ee7444, #b5390f); color:#fff; cursor:pointer; box-shadow:0 14px 28px -10px rgba(181,57,15,.8); transition:transform .2s; } .lg-fab:hover { transform:translateY(-2px); } .lg-fab svg { width:21px; height:21px; } .lg-fab .lg-badge { min-width:19px; height:19px; font-size:11px; position:absolute; top:-3px; right:-3px; background:#fff; color:#b5390f; box-shadow:0 2px 6px rgba(0,0,0,.25); }
    .lg-fab[hidden] { display:none; }
    .has-chat .lg-fab { bottom:calc(var(--tabbar) + 82px + env(safe-area-inset-bottom, 0px)); }
    @media (min-width:1024px) { .lg-fab { right:26px; bottom:26px; } .has-chat .lg-fab { bottom:94px; } }
    #cart .lg-close svg { width:15px; height:15px; }
    .lg-line { display:grid; grid-template-columns:minmax(0,1fr) auto; gap:4px 12px; padding:14px 0; } .lg-line + .lg-line { border-top:1px solid var(--line); } .lg-line > b { font-size:12.5px; font-weight:700; line-height:1.4; overflow-wrap:anywhere; } .lg-line > b + b { text-align:right; white-space:nowrap; } .lg-line small { align-self:center; color:var(--muted); font-size:11.5px; }
    .lg-line-do { display:flex; align-items:center; justify-content:flex-end; gap:4px; } .lg-line-do button { display:grid; place-items:center; width:34px; height:34px; padding:0; border:1px solid var(--line); border-radius:50%; background:var(--surface); color:var(--ink); font-size:16px; font-weight:700; line-height:1; cursor:pointer; } .lg-line-do button:hover:not(:disabled) { border-color:var(--accent); color:var(--accent); } .lg-line-do button:disabled { opacity:.4; cursor:default; } .lg-line-do button.is-drop { border-color:transparent; color:var(--muted); } .lg-line-do span { min-width:30px; text-align:center; font-weight:800; font-variant-numeric:tabular-nums; } .lg-line-do svg { width:18px; height:18px; }
    .lg-buttons { display:flex; gap:8px; } .lg-buttons .lg-cta { flex:1; } .lg-soft { flex:0 0 auto; min-height:42px; padding:0 16px; border:1px solid var(--line); border-radius:999px; background:var(--surface); color:var(--ink); font-size:12px; font-weight:700; cursor:pointer; } .lg-soft:hover:not(:disabled) { border-color:var(--accent); color:var(--accent); } .lg-soft:disabled { opacity:.5; cursor:default; } .lg-buttons .lg-cta { height:42px; }
    .lg-got { margin:14px 0 7px; font-size:12.5px; font-weight:800; overflow-wrap:anywhere; } .lg-got:first-child { margin-top:0; } .lg-got small { display:block; color:var(--muted); font-size:11.5px; font-weight:500; }

    .lg-empty { padding:34px 20px; border:1px dashed var(--line); border-radius:16px; text-align:center; }
    .lg-empty b { display:block; font-size:12.5px; font-weight:700; }
    .lg-empty p { margin:3px 0 0; color:var(--muted); font-size:11.5px; }

    /* ── Pop-ups (moved into <body> by the script): sheet on phones, centred box above ── */
    .lg-modal { position:fixed; inset:0; z-index:200; display:flex; align-items:flex-end; justify-content:center; }
    .lg-scrim { position:absolute; inset:0; background:rgba(8,8,12,.55); animation:lg-fade .25s ease-out; }
    .lg-sheet { position:relative; display:flex; flex-direction:column; width:100%; max-height:92vh; max-height:92dvh; overflow:hidden; border-radius:20px 20px 0 0; background:var(--surface); animation:lg-up .38s var(--ease); }
    .lg-sheet-head { display:flex; align-items:flex-start; gap:12px; flex-shrink:0; padding:18px 16px 14px; }
    .lg-sheet-ico { display:grid; place-items:center; width:38px; height:38px; flex-shrink:0; overflow:hidden; border-radius:14px; background:var(--peach); color:var(--accent); font-size:12px; font-weight:800; }
    .lg-sheet-ico img { width:100%; height:100%; object-fit:cover; }
    .lg-sheet-head h3 { margin:0; color:var(--ink); font-size:13.5px; font-weight:800; line-height:1.3; letter-spacing:-.025em; word-break:break-word; }
    .lg-sheet-head p { display:flex; flex-wrap:wrap; align-items:center; gap:4px 10px; margin:4px 0 0; }
    .lg-sheet-sub { color:var(--muted); font-size:11.5px; line-height:1.45; }
    .lg-chip-price { font-size:11.5px; font-weight:700; }
    .lg-close { display:grid; place-items:center; width:34px; height:34px; flex-shrink:0; padding:0; border:1px solid var(--line); border-radius:50%; background:var(--bg); color:var(--ink); cursor:pointer; transition:background .2s; }
    .lg-close:hover { background:var(--blue-t); color:var(--accent); }
    .lg-sheet-body { flex:1; min-height:0; overflow-y:auto; overscroll-behavior:contain; padding:4px 16px 18px; }
    .lg-sheet-foot { flex-shrink:0; padding:14px 16px calc(16px + env(safe-area-inset-bottom, 0px)); border-top:1px solid var(--line); }
    @media (min-width:640px) {
        .lg-modal { align-items:center; padding:16px; }
        .lg-sheet { max-width:400px; max-height:calc(100dvh - 32px); border-radius:20px; animation-name:lg-pop; animation-duration:.25s; }
        .lg-sheet.is-wide { max-width:460px; }
        .lg-sheet-head { padding:20px 20px 14px; } .lg-sheet-body { padding:4px 20px 20px; } .lg-sheet-foot { padding:16px 20px 20px; }
    }

    .lg-note { margin:0 0 16px; padding:12px 14px; border-radius:16px; background:var(--peach); color:var(--brown); font-size:11.5px; line-height:1.55; white-space:pre-line; word-break:break-word; }
    .lg-label { display:flex; align-items:baseline; justify-content:space-between; gap:10px; margin:0 0 8px; color:var(--ink); font-size:12px; font-weight:700; }
    .lg-label span { color:var(--muted); font-size:11px; font-weight:500; }

    .lg-seg { display:grid; grid-template-columns:1fr 1fr; gap:4px; margin-bottom:16px; padding:4px; border-radius:999px; background:var(--bg); }
    .lg-seg button { height:32px; border:0; border-radius:999px; background:transparent; color:var(--muted); font-size:11.5px; font-weight:600; cursor:pointer; transition:background .2s, color .2s; }
    .lg-seg button.is-on { background:var(--surface); color:var(--accent); font-weight:700; box-shadow:0 0 0 1px var(--line); }

    .lg-stepper { display:flex; align-items:center; gap:8px; padding:5px; border:1px solid var(--line); border-radius:999px; }
    .lg-stepper:focus-within { border-color:var(--accent); }
    .lg-stepper button { display:grid; place-items:center; width:36px; height:36px; flex-shrink:0; padding:0; border:0; border-radius:50%; background:var(--peach); color:var(--accent); font-size:17px; font-weight:700; line-height:1; cursor:pointer; transition:background .2s, transform .15s; }
    .lg-stepper button:hover { background:var(--peach-2); }
    .lg-stepper button:active { transform:scale(.92); }
    .lg-stepper input { flex:1; min-width:0; height:36px; padding:0; border:0; outline:0; background:transparent; color:var(--ink); font-size:15px; font-weight:800; font-variant-numeric:tabular-nums; text-align:center; box-shadow:none !important; appearance:textfield; -moz-appearance:textfield; }
    .lg-stepper input::-webkit-inner-spin-button, .lg-stepper input::-webkit-outer-spin-button { margin:0; -webkit-appearance:none; }

    .lg-deliv { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-top:16px; }
    .lg-deliv.is-foot { margin:0 0 12px; }
    .lg-deliv label { position:relative; cursor:pointer; }
    .lg-deliv input { position:absolute; opacity:0; pointer-events:none; }
    .lg-deliv span { display:flex; align-items:center; justify-content:center; gap:7px; height:40px; border:1px solid var(--line); border-radius:12px; color:var(--ink); font-size:11.5px; font-weight:600; transition:border-color .2s, background .2s, color .2s; }
    .lg-deliv svg { width:16px; height:16px; flex-shrink:0; }
    .lg-deliv input:checked + span { border-color:var(--accent); background:var(--blue-t); color:var(--accent); font-weight:700; }

    /* Bulk prices: built by the script */
    .lg-levels { display:flex; gap:7px; margin:0 0 16px; padding:2px; overflow-x:auto; scrollbar-width:none; }
    .lg-levels::-webkit-scrollbar { display:none; }
    .lg-levels.is-foot { margin-bottom:10px; }
    .lg-level { flex:1 0 auto; min-width:84px; min-height:52px; padding:8px 12px; border:1px solid var(--line); border-radius:12px; background:var(--surface); color:var(--ink); text-align:left; cursor:pointer; transition:border-color .2s, background .2s; }
    .lg-level:disabled { cursor:default; }
    .lg-level small { display:block; color:var(--muted); font-size:11px; font-weight:500; white-space:nowrap; }
    .lg-level b { display:block; font-size:12.5px; font-weight:800; white-space:nowrap; }
    .lg-level.is-on { border-color:var(--accent); background:var(--blue-t); }
    .lg-level.is-on b { color:var(--accent); }
    .lg-hint { margin:0 0 10px; color:var(--mint); font-size:11.5px; font-weight:600; line-height:1.45; }

    /* Account rows (built by the script) */
    .lg-rows { display:grid; grid-template-columns:minmax(0,1fr); gap:7px; }
    #m-preview-list { max-height:280px; overflow-y:auto; }
    .lg-row { position:relative; display:flex; align-items:center; gap:10px; min-width:0; padding:10px 10px 10px 12px; border:1px solid var(--line); border-radius:15px; cursor:pointer; transition:border-color .2s, background .2s, opacity .2s; }
    #m-preview-list .lg-row { outline-offset:-3px; }
    .lg-row.is-on { border-color:var(--accent); background:var(--blue-t); }
    .lg-row.is-off { opacity:.45; }
    .lg-row input { position:absolute; opacity:0; pointer-events:none; }
    .lg-check { display:grid; place-items:center; width:22px; height:22px; flex-shrink:0; border:2px solid color-mix(in srgb, var(--muted) 55%, transparent); border-radius:50%; transition:background .2s, border-color .2s; }
    .lg-check svg { width:12px; height:12px; color:#fff; opacity:0; transition:opacity .2s; }
    .lg-row.is-on .lg-check { border-color:var(--blue); background:var(--blue); }
    .lg-row.is-on .lg-check svg { opacity:1; }
    .lg-row-text { flex:1; min-width:0; }
    .lg-row-text b, .lg-row-text small { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .lg-row-text b { font-size:12px; font-weight:700; }
    .lg-row-text small { color:var(--muted); font-size:11px; }
    .lg-peek { flex-shrink:0; padding:8px 12px; border-radius:999px; background:var(--peach); color:var(--brown); font-size:11px; font-weight:700; text-decoration:none; }
    .lg-peek:hover { background:var(--peach-2); }
    .lg-info-msg { margin:0; padding:26px 10px; color:var(--muted); font-size:11.5px; text-align:center; }
    .lg-info-msg.bad { color:var(--bad); }

    .lg-error { margin:14px 0 0; padding:11px 14px; border-radius:15px; background:var(--bad-t); color:var(--bad); font-size:11.5px; font-weight:600; line-height:1.45; }
    .lg-error.is-foot { margin:0 0 12px; }
    .lg-total { display:flex; align-items:baseline; justify-content:space-between; gap:12px; margin-bottom:12px; }
    .lg-total > span { color:var(--muted); font-size:12px; font-weight:600; }
    .lg-total > span b { color:var(--ink); font-weight:700; }
    .lg-total > b { font-size:17px; font-weight:800; }

    /* Buttons */
    .lg-cta, .lg-ghost, .lg-primary, .lg-group { display:flex; align-items:center; justify-content:center; gap:8px; border-radius:999px; font-weight:700; text-decoration:none; cursor:pointer; transition:background .2s, transform .15s; }
    .lg-cta { width:100%; height:42px; border:0; background:var(--blue); color:#fff; font-size:12.5px; }
    .lg-cta:hover:not(:disabled), .lg-primary:hover { background:var(--blue-2); }
    .lg-cta:active:not(:disabled), .lg-ghost:active, .lg-primary:active { transform:scale(.98); }
    .lg-cta:disabled { background:var(--bg); color:var(--muted); cursor:not-allowed; }
    .lg-cta.is-busy:disabled { background:var(--blue); color:#fff; }
    .lg-cta.is-busy::before { content:""; width:17px; height:17px; border:2.5px solid rgba(255,255,255,.4); border-top-color:#fff; border-radius:50%; animation:lg-spin .7s linear infinite; }
    .lg-ghost, .lg-primary { flex:1; height:40px; font-size:12px; }
    .lg-ghost { border:1px solid var(--line); background:var(--surface); color:var(--ink); }
    .lg-ghost:hover { border-color:var(--accent); color:var(--accent); }
    .lg-primary { background:var(--blue); color:#fff; }
    .lg-group { height:40px; margin-top:8px; background:var(--peach); color:var(--brown); font-size:12px; }
    .lg-group:hover { background:var(--peach-2); }
    .lg-pair { display:flex; gap:8px; }

    /* Receipt */
    .lg-success { display:grid; place-items:center; width:38px; height:38px; flex-shrink:0; border-radius:50%; background:var(--mint-t); color:var(--mint); }
    .lg-acc { overflow:hidden; border:1px solid var(--line); border-radius:16px; }
    .lg-acc + .lg-acc { margin-top:8px; }
    .lg-acc-head { display:flex; align-items:center; justify-content:space-between; padding:7px 7px 7px 14px; background:var(--bg); }
    .lg-acc-head span { color:var(--muted); font-size:11px; font-weight:700; }
    .lg-acc-head button { height:32px; padding:0 13px; border:0; border-radius:999px; background:var(--blue-t); color:var(--accent); font-size:11px; font-weight:700; cursor:pointer; }
    .lg-acc pre { max-height:160px; margin:0; padding:11px 14px; overflow:auto; color:var(--ink); font-family:ui-monospace,SFMono-Regular,Menlo,monospace; font-size:11.5px; line-height:1.55; white-space:pre-wrap; word-break:break-all; }
    .lg-file { padding:22px 16px 16px; border-radius:18px; background:var(--bg); text-align:center; }
    .lg-file b { display:block; font-size:12.5px; font-weight:700; }
    .lg-file p { margin:4px 0 16px; color:var(--muted); font-size:11.5px; }

    .lg.lg-toast { position:fixed; left:50%; bottom:calc(var(--tabbar) + 24px + env(safe-area-inset-bottom, 0px)); z-index:210; width:max-content; max-width:calc(100% - 32px); padding:12px 18px; border-radius:999px; background:var(--night-2); color:#fff; font-size:12px; font-weight:600; transform:translateX(-50%); animation:lg-fade .2s ease-out; }
    .lg.lg-toast.is-error { background:#b91c1c; }

    @keyframes lg-fade { from { opacity:0; } }
    @keyframes lg-up   { from { transform:translateY(100%); } }
    @keyframes lg-pop  { from { opacity:0; transform:translateY(12px) scale(.97); } }
    @keyframes lg-spin { to { transform:rotate(360deg); } }

    @media (max-width:374px) { .lg-deliv span { gap:5px; font-size:11px; } }

    /* Buy sheet */
    .lg-grab { position:absolute; top:7px; left:50%; width:36px; height:4px; margin-left:-18px; border-radius:4px; background:var(--line); } @media (min-width:640px) { .lg-grab { display:none; } }
    #modal .lg-close { position:absolute; top:14px; right:14px; z-index:2; }
    .lg-hi { display:grid; justify-items:center; gap:3px; padding:22px 40px 16px; text-align:center; } .lg-hi .lg-sheet-ico { width:52px; height:52px; margin-bottom:7px; border-radius:50%; font-size:15px; } .lg-hi .lg-sheet-ico svg { width:24px; height:24px; }
    .lg-hi h3 { margin:0; color:var(--muted); font-size:13px; font-weight:600; line-height:1.4; overflow-wrap:anywhere; } .lg-hi > b { font-size:25px; font-weight:800; letter-spacing:-.04em; line-height:1.2; }
    .lg-tags { display:flex; flex-wrap:wrap; justify-content:center; gap:6px; margin:7px -30px 0; } .lg-tags span { display:inline-flex; align-items:center; gap:5px; height:25px; padding:0 10px; border-radius:99px; background:var(--mint-t); color:var(--mint); font-size:11px; font-weight:700; white-space:nowrap; } .lg-tags span.is-soft { background:var(--bg); color:var(--ink); }
    .lg-who { display:flex; align-items:center; gap:10px; margin-bottom:16px; padding:10px 12px; border-radius:14px; background:var(--bg); } .lg-who > div { flex:1; min-width:0; } .lg-who b, .lg-who small { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; } .lg-who b { font-size:12.5px; } .lg-who small { color:var(--muted); font-size:11px; }
    .lg-who > span { display:grid; place-items:center; overflow:hidden; width:36px; height:36px; flex:none; border-radius:50%; background:var(--peach); color:var(--brown); font-size:13px; font-weight:800; } .lg-who img { width:100%; height:100%; object-fit:cover; }
    .lg-who a { flex:none; padding:7px 11px; border-radius:10px; background:var(--surface); color:var(--ink); font-size:11.5px; font-weight:700; text-decoration:none; } .lg-who a:hover { color:var(--accent); } @media (max-width:359px) { .lg-who a { padding:7px 8px; } }
    .lg-desc { margin:0 0 16px; font-size:12px; line-height:1.6; white-space:pre-line; overflow-wrap:anywhere; }
    .lg-purse { display:flex; align-items:center; justify-content:space-between; gap:10px; margin:-3px 0 11px; padding:9px 12px; border-radius:12px; background:var(--bg); font-size:12px; } .lg-purse b { font-variant-numeric:tabular-nums; } .lg-purse a { color:var(--accent); font-weight:700; } .lg-purse.is-short { background:var(--bad-t); color:var(--bad); } .lg-purse.is-short a { color:inherit; }
    .lg-safe { display:flex; align-items:center; justify-content:center; gap:6px; margin:10px 0 0; color:var(--muted); font-size:11px; line-height:1.4; text-align:center; } .lg-safe svg { width:15px; height:15px; flex:none; color:var(--mint); }
</style>