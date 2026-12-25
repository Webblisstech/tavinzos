{{-- resources/views/tracking/_styles.blade.php : shared look for the tracking pages --}}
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
    .shp a { text-decoration: none; }

    .app-page > .app-heading { display: none; }

    .shp-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 14px;
    }
    .shp-head h1 {
        margin: 0;
        font-size: 18px;
        line-height: 1.2;
        font-weight: 700;
        letter-spacing: -0.02em;
    }
    .shp-price { flex: none; color: var(--muted); font-size: 13px; }

    .shp-flash {
        margin: 0 0 14px;
        padding: 10px 14px;
        border: 1px solid var(--accent);
        border-radius: var(--shp-r);
        background: var(--surface);
        color: var(--accent);
        font-size: 13px;
        font-weight: 600;
    }

    /* List */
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
        transition: border-color 0.15s, box-shadow 0.15s;
    }
    .shp-item:hover,
    .shp-item:focus-visible {
        border-color: var(--shp-gold);
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
    }
    .shp-item > div:nth-child(2) { flex: 1; min-width: 0; }
    .shp-item strong {
        display: block;
        font-size: 14px;
        font-weight: 700;
        letter-spacing: -0.01em;
        overflow-wrap: anywhere;
    }
    .shp-item small {
        display: block;
        margin-top: 2px;
        color: var(--muted);
        font-size: 12.5px;
        line-height: 1.3;
    }
    .shp-status {
        flex: none;
        max-width: 38%;
        padding: 4px 10px;
        border-radius: 999px;
        background: var(--bg);
        color: var(--ink);
        font-size: 11.5px;
        font-weight: 600;
        text-align: center;
        white-space: nowrap;
    }

    /* Icon */
    .shp-ico {
        display: grid;
        place-items: center;
        flex: none;
        width: 40px;
        height: 40px;
        border-radius: 12px;
        background: var(--bg);
    }
    .shp-ico svg { width: 22px; height: 22px; }

    /* Empty state */
    .shp-empty {
        padding: 28px 16px;
        text-align: center;
        border: 1px solid var(--line);
        border-radius: var(--shp-r);
        background: var(--surface);
    }
    .shp-empty .shp-ico { margin: 0 auto 12px; }
    .shp-empty p {
        margin: 0 0 14px;
        color: var(--muted);
        font-size: 13.5px;
    }

    /* Buttons (kept compact) */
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
        font-weight: 600;
        white-space: nowrap;
        cursor: pointer;
    }
    .shp-btn.is-small {
        min-height: 36px;
        padding: 0 14px;
        border-radius: 12px;
        font-size: 13px;
    }
    .shp-btn:focus-visible,
    .shp-item:focus-visible {
        outline: 2px solid var(--shp-gold);
        outline-offset: 2px;
    }

    /* Computers: the top bar already shows the title */
    @media (min-width: 1024px) {
        .shp-head { justify-content: flex-end; }
        .shp-head h1, .shp-head.is-phone { display: none; }
    }
    @media (prefers-reduced-motion: reduce) {
        .shp * { transition: none !important; }
    }
</style>