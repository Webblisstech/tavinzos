{{-- resources/views/tracking/_styles.blade.php : shared look for the tracking pages --}}
<style>
    .shp { --shp-gold: #e0912f; --shp-r: 18px; max-width: 640px; margin: 0 auto; color: var(--ink); }
    .dark .shp { color-scheme: dark; }
    .shp *, .shp *::before, .shp *::after { box-sizing: border-box; }
    .shp a { text-decoration: none; }

    /* These pages draw their own heading row, so the layout's phone heading is hidden here */
    .app-page > .app-heading { display: none; }

    .shp-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 18px; }
    .shp-head h1 { margin: 0; font-size: 22px; line-height: 1.2; font-weight: 800; letter-spacing: -.02em; overflow-wrap: anywhere; }
    .shp-price { flex: none; color: var(--muted); font-size: 14px; }

    .shp-flash { margin: 0 0 18px; padding: 13px 16px; border: 1.5px solid var(--accent); border-radius: var(--shp-r); background: var(--surface); color: var(--accent); font-size: 14px; font-weight: 600; }

    /* Sections and labels */
    .shp-form { display: grid; grid-template-columns: minmax(0, 1fr); gap: 28px; }
    .shp-sec { display: grid; grid-template-columns: minmax(0, 1fr); gap: 12px; min-width: 0; margin: 0; padding: 0; border: 0; }
    .shp-label { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; width: 100%; margin: 0; padding: 0; font-size: 15px; font-weight: 700; }
    .shp-label small { color: var(--muted); font-size: 13.5px; font-weight: 400; }
    legend.shp-label { float: left; }
    legend.shp-label + * { clear: both; }
    .shp-hint { margin: 0; color: var(--muted); font-size: 13.5px; }
    .shp-err { margin: 6px 0 0; color: var(--accent); font-size: 13px; font-weight: 600; }

    /* Fields */
    .shp-field { display: flex; align-items: center; gap: 10px; min-height: 54px; padding: 0 16px; border: 1.5px solid var(--line); border-radius: var(--shp-r); background: var(--surface); cursor: text; transition: border-color .15s; }
    .shp-field:focus-within { border-color: var(--shp-gold); }
    .shp-field.is-bad { border-color: var(--accent); }
    .shp-field > svg { flex: none; width: 19px; height: 19px; color: var(--muted); }
    .shp-field input, .shp-field select, .shp-field textarea { flex: 1; width: 100%; min-width: 0; min-height: 50px; margin: 0; padding: 0; border: 0; outline: 0; box-shadow: none; background: transparent; color: var(--ink); font: inherit; font-size: 16px; -webkit-appearance: none; appearance: none; }
    .shp-field textarea { min-height: 88px; padding: 14px 0; line-height: 1.45; resize: vertical; }
    .shp-field ::placeholder { color: var(--muted); opacity: .85; }
    .shp-field input::-webkit-date-and-time-value { text-align: left; }
    .shp-field option { background: var(--surface); color: var(--ink); }
    .shp-unit { flex: none; color: var(--muted); font-size: 14px; }
    .shp-two { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    .shp-sub { display: grid; grid-template-columns: minmax(0, 1fr); gap: 8px; align-content: start; min-width: 0; }

    /* Selectable tiles */
    .shp-tiles { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
    .shp-tiles.is-two { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .shp-tile { position: relative; display: block; min-width: 0; cursor: pointer; }
    .shp-tile input { position: absolute; inset: 0; width: 100%; height: 100%; margin: 0; opacity: 0; cursor: pointer; }
    .shp-tile > span { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; height: 100%; min-height: 58px; padding: 12px 8px; border: 1.5px solid var(--line); border-radius: var(--shp-r); background: var(--surface); text-align: center; font-size: 15px; font-weight: 700; line-height: 1.25; overflow-wrap: anywhere; transition: border-color .15s; }
    .shp-tile input:checked + span { border-color: var(--shp-gold); background: linear-gradient(120deg, rgba(224, 145, 47, .16), rgba(224, 145, 47, .02)), var(--surface); }
    .shp-tile input:focus-visible + span { outline: 2px solid var(--shp-gold); outline-offset: 2px; }
    .shp-ico { display: grid; place-items: center; flex: none; width: 46px; height: 46px; border-radius: 15px; background: var(--bg); transition: transform .2s; }
    .shp-ico svg { width: 26px; height: 26px; }
    .shp-tile input:checked + span .shp-ico { background: rgba(224, 145, 47, .16); transform: rotate(-6deg); }

    /* Quantity */
    .shp-step { justify-content: space-between; padding: 0 7px; }
    .shp-step input { text-align: center; font-weight: 700; -moz-appearance: textfield; }
    .shp-step input::-webkit-inner-spin-button { display: none; }
    .shp-step button { flex: none; width: 40px; height: 40px; border: 0; border-radius: 13px; background: var(--bg); color: var(--ink); font: inherit; font-size: 20px; font-weight: 700; line-height: 1; cursor: pointer; }

    /* Buttons and total */
    .shp-btn { display: inline-flex; align-items: center; justify-content: center; min-height: 50px; padding: 0 22px; border: 0; border-radius: 16px; background: var(--blue); color: #fff; font: inherit; font-size: 15px; font-weight: 700; white-space: nowrap; cursor: pointer; }
    .shp-btn.is-small { min-height: 42px; padding: 0 16px; border-radius: 14px; font-size: 14px; }
    .shp-btn.is-wide { width: 100%; }
    .shp-btn:disabled { opacity: .45; cursor: default; }
    .shp-btn:focus-visible, .shp-step button:focus-visible, .shp-item:focus-visible, .shp-back:focus-visible { outline: 2px solid var(--shp-gold); outline-offset: 2px; }
    .shp-pay { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 12px 12px 20px; border: 1.5px solid var(--line); border-radius: 22px; background: var(--surface); box-shadow: 0 10px 30px rgba(20, 24, 50, .07); }
    .shp-pay > div { min-width: 0; }
    .shp-pay strong { display: block; font-size: 21px; font-weight: 800; letter-spacing: -.02em; }
    .shp-pay span { color: var(--muted); font-size: 13px; }
    .shp-cancel { justify-self: center; margin-top: -12px; padding: 8px 16px; color: var(--muted); font-size: 14px; font-weight: 700; }
    .shp-back { display: grid; place-items: center; flex: none; width: 42px; height: 42px; border: 1.5px solid var(--line); border-radius: 50%; background: var(--surface); color: var(--ink); }

    /* List and details */
    .shp-list { display: grid; gap: 12px; }
    .shp-card { padding: 18px; border: 1.5px solid var(--line); border-radius: 22px; background: var(--surface); }
    .shp-item { display: flex; align-items: center; gap: 14px; padding: 14px 16px; border: 1.5px solid var(--line); border-radius: var(--shp-r); background: var(--surface); color: var(--ink); }
    .shp-item > div:nth-child(2) { flex: 1; min-width: 0; }
    .shp-item strong { display: block; font-size: 15px; overflow-wrap: anywhere; }
    .shp-item small { display: block; margin-top: 3px; color: var(--muted); font-size: 13.5px; }
    .shp-status { flex: none; max-width: 40%; padding: 6px 12px; border-radius: 12px; background: var(--bg); color: var(--ink); font-size: 12.5px; font-weight: 700; text-align: center; }
    .shp-empty { padding: 36px 20px; text-align: center; }
    .shp-empty .shp-ico { margin: 0 auto 14px; }
    .shp-empty p { margin: 0 0 18px; color: var(--muted); font-size: 14.5px; }
    .shp-route { display: grid; grid-template-columns: 20px minmax(0, 1fr); gap: 0 14px; margin-top: 18px; }
    .shp-route i { position: relative; width: 14px; height: 14px; margin: 3px; border: 3.5px solid var(--shp-gold); border-radius: 50%; }
    .shp-route i.is-end { border-color: var(--accent); }
    .shp-route i:not(.is-end)::after { content: ""; position: absolute; top: 15px; left: 2.5px; height: 34px; border-left: 2px dashed var(--line); }
    .shp-route div { min-height: 58px; }
    .shp-route div:last-child { min-height: 0; }
    .shp-route small, .shp-facts dt { display: block; color: var(--muted); font-size: 13.5px; }
    .shp-route strong { font-size: 16px; }
    .shp-facts { margin: 0; }
    .shp-facts > div { display: flex; justify-content: space-between; gap: 16px; padding: 13px 0; border-top: 1px solid var(--line); }
    .shp-facts > div:first-child { padding-top: 0; border-top: 0; }
    .shp-facts > div:last-child { padding-bottom: 0; }
    .shp-facts dd { margin: 0; font-size: 14.5px; font-weight: 700; text-align: right; }

    /* Computers: the top bar already shows the title */
    @media (min-width: 1024px) {
        .shp-head { justify-content: flex-end; }
        .shp-head h1, .shp-head.is-phone { display: none; }
    }
    @media (max-width: 340px) { .shp-pay { flex-direction: column; align-items: stretch; padding: 16px; } .shp-two { grid-template-columns: minmax(0, 1fr); } }
    @media (prefers-reduced-motion: reduce) { .shp * { transition: none !important; } }
</style>
