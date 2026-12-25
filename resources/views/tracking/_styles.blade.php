{{-- resources/views/tracking/_styles.blade.php --}}
<style>
    .shp {
        --shp-gold: #e0912f;
        --shp-r: 16px;
        max-width: 640px;
        margin: 0 auto;
        color: var(--ink);
    }
    .dark .shp { color-scheme: dark; }
    .shp *, .shp *::before, .shp *::after { box-sizing: border-box; }
    .shp a { text-decoration: none; color: inherit; }

    /* Hide layout heading on these pages */
    .app-page > .app-heading { display: none; }

    .shp-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 16px;
    }
    .shp-head h1 {
        margin: 0;
        font-size: 18px;
        font-weight: 700;
        letter-spacing: -0.02em;
    }
    .shp-price { color: var(--muted); font-size: 13px; font-weight: 600; }

    .shp-flash {
        margin: 0 0 16px;
        padding: 12px 14px;
        border: 1px solid var(--accent);
        border-radius: var(--shp-r);
        background: var(--surface);
        color: var(--accent);
        font-size: 13px;
        font-weight: 600;
    }

    .shp-form { display: grid; gap: 22px; }
    .shp-sec { display: grid; gap: 10px; min-width: 0; margin: 0; padding: 0; border: 0; }
    .shp-label {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 12px;
        margin: 0;
        font-size: 14px;
        font-weight: 700;
    }
    .shp-label small { color: var(--muted); font-weight: 500; font-size: 12.5px; }
    legend.shp-label { float: left; }
    legend.shp-label + * { clear: both; }
    .shp-hint { margin: 0; color: var(--muted); font-size: 13px; }
    .shp-err { margin: 4px 0 0; color: var(--accent); font-size: 12.5px; font-weight: 600; }

    /* Fields */
    .shp-field {
        display: flex;
        align-items: center;
        gap: 10px;
        min-height: 50px;
        padding: 0 14px;
        border: 1px solid var(--line);
        border-radius: var(--shp-r);
        background: var(--surface);
        transition: border-color .15s;
    }
    .shp-field:focus-within { border-color: var(--shp-gold); }
    .shp-field.is-bad { border-color: var(--accent); }
    .shp-field > svg { flex: none; width: 18px; height: 18px; color: var(--muted); }
    .shp-field input,
    .shp-field select,
    .shp-field textarea {
        flex: 1;
        width: 100%;
        min-width: 0;
        min-height: 48px;
        margin: 0;
        padding: 0;
        border: 0;
        outline: 0;
        background: transparent;
        color: var(--ink);
        font: inherit;
        font-size: 15px;
        -webkit-appearance: none;
        appearance: none;
    }
    .shp-field textarea { min-height: 80px; padding: 12px 0; line-height: 1.4; resize: vertical; }
    .shp-field ::placeholder { color: var(--muted); opacity: .8; }
    .shp-unit { flex: none; color: var(--muted); font-size: 13.5px; }
    .shp-two { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .shp-sub { display: grid; gap: 6px; min-width: 0; }

    /* Tiles (Ship by, Carrier, Payment, Weight) */
    .shp-tiles {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
    }
    .shp-tiles.is-two { grid-template-columns: 1fr 1fr; }
    .shp-tile { position: relative; display: block; min-width: 0; cursor: pointer; }
    .shp-tile input {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        margin: 0;
        opacity: 0;
        cursor: pointer;
    }
    .shp-tile > span {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 6px;
        min-height: 72px;
        padding: 10px 6px;
        border: 1px solid var(--line);
        border-radius: var(--shp-r);
        background: var(--surface);
        text-align: center;
        font-size: 13.5px;
        font-weight: 600;
        line-height: 1.2;
        transition: border-color .15s, background .15s;
    }
    .shp-tile input:checked + span {
        border-color: var(--shp-gold);
        background: linear-gradient(120deg, rgba(224, 145, 47, .14), rgba(224, 145, 47, .02)), var(--surface);
    }
    .shp-tile input:focus-visible + span { outline: 2px solid var(--shp-gold); outline-offset: 2px; }

    /* Icon inside tiles */
    .shp-ico {
        display: grid;
        place-items: center;
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: var(--bg);
    }
    .shp-ico svg { width: 20px; height: 20px; }
    .shp-tile input:checked + span .shp-ico { background: rgba(224, 145, 47, .18); }

    /* Quantity stepper */
    .shp-step { justify-content: space-between; padding: 0 6px; }
    .shp-step input { text-align: center; font-weight: 700; -moz-appearance: textfield; }
    .shp-step input::-webkit-inner-spin-button { display: none; }
    .shp-step button {
        flex: none;
        width: 36px;
        height: 36px;
        border: 0;
        border-radius: 12px;
        background: var(--bg);
        color: var(--ink);
        font: inherit;
        font-size: 18px;
        font-weight: 700;
        cursor: pointer;
    }

    /* Bottom bar */
    .shp-pay {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 12px 12px 16px;
        border: 1px solid var(--line);
        border-radius: 20px;
        background: var(--surface);
    }
    .shp-pay strong { display: block; font-size: 18px; font-weight: 800; }
    .shp-pay span { color: var(--muted); font-size: 12.5px; }
    .shp-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 44px;
        padding: 0 18px;
        border: 0;
        border-radius: 14px;
        background: var(--blue);
        color: #fff;
        font: inherit;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
    }
    .shp-btn:disabled { opacity: .5; cursor: default; }
    .shp-cancel {
        display: block;
        margin-top: 4px;
        text-align: center;
        color: var(--muted);
        font-size: 13.5px;
        font-weight: 600;
    }

    /* List items (for index) */
    .shp-list { display: grid; gap: 10px; }
    .shp-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 14px;
        border: 1px solid var(--line);
        border-radius: var(--shp-r);
        background: var(--surface);
        color: var(--ink);
    }
    .shp-item strong { display: block; font-size: 14px; font-weight: 700; }
    .shp-item small { display: block; margin-top: 2px; color: var(--muted); font-size: 12.5px; }
    .shp-status {
        flex: none;
        padding: 4px 10px;
        border-radius: 999px;
        background: var(--bg);
        font-size: 11.5px;
        font-weight: 600;
    }
    .shp-empty { padding: 28px 16px; text-align: center; border: 1px solid var(--line); border-radius: var(--shp-r); background: var(--surface); }
    .shp-empty .shp-ico { margin: 0 auto 12px; }
    .shp-empty p { margin: 0 0 14px; color: var(--muted); font-size: 13.5px; }

    @media (min-width: 1024px) {
        .shp-head { justify-content: flex-end; }
        .shp-head h1 { display: none; }
    }
    @media (max-width: 360px) {
        .shp-tiles { grid-template-columns: 1fr 1fr; }
        .shp-two { grid-template-columns: 1fr; }
    }
    @media (prefers-reduced-motion: reduce) { .shp * { transition: none !important; } }
</style>