{{-- resources/views/tracking/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Shipments')

@section('content')
@php
    $total = count($shipments ?? []);

    // Picks the status dot colour from words in the status text.
    $tone = function ($status) {
        $status = strtolower((string) $status);

        foreach ([
            'bad'  => ['undeliver', 'fail', 'cancel', 'exception', 'return', 'lost'],
            'good' => ['delivered', 'complete'],
            'move' => ['transit', 'out for', 'out_for', 'shipped', 'picked', 'dispatch'],
        ] as $name => $words) {
            foreach ($words as $word) {
                if (str_contains($status, $word)) {
                    return $name;
                }
            }
        }

        return 'wait';
    };
@endphp

<style>
    /* Hide layout heading on this page */
    .app-page > .app-heading { display: none; }

    .shx {
        --shx-gold: #e0912f;
        container: shx / inline-size;
        width: 100%;
        max-width: 1040px;
        margin: 0 auto;
        color: var(--ink);
        font-size: 12.5px;
        line-height: 1.4;
    }
    .dark .shx { color-scheme: dark; }
    .shx *, .shx *::before, .shx *::after { box-sizing: border-box; }
    .shx a { color: inherit; text-decoration: none; }
    .shx a:focus-visible { outline: 2px solid var(--shx-gold); outline-offset: 2px; }

    /* Header */
    .shx-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 14px;
    }
    .shx-head h1 {
        margin: 0;
        font-size: 16px;
        font-weight: 700;
        line-height: 1.25;
        letter-spacing: -0.015em;
    }
    .shx-head p { margin: 2px 0 0; color: var(--muted); font-size: 12px; }

    .shx .shx-btn {
        display: inline-flex;
        flex: none;
        align-items: center;
        justify-content: center;
        gap: 6px;
        min-height: 40px;
        padding: 0 14px;
        border-radius: 12px;
        background: var(--blue);
        color: #fff;
        font-size: 12.5px;
        font-weight: 600;
        white-space: nowrap;
        transition: filter .15s;
    }
    .shx-btn:hover { filter: brightness(1.08); }
    .shx-btn svg { width: 14px; height: 14px; }

    /* Track link */
    .shx .shx-track {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 16px;
        padding: 11px 14px;
        border: 1px solid rgba(224, 145, 47, .45);
        border-radius: 16px;
        background: linear-gradient(120deg, rgba(224, 145, 47, .16), rgba(224, 145, 47, .04)), var(--surface);
        transition: border-color .15s;
    }
    .shx .shx-track:hover { border-color: var(--shx-gold); }
    .shx-track svg { flex: none; width: 18px; height: 18px; color: var(--shx-gold); }
    .shx-track > span { flex: 1; min-width: 0; }
    .shx-track strong { display: block; font-size: 13px; font-weight: 700; }
    .shx-track small { display: block; color: var(--muted); font-size: 11.5px; overflow-wrap: anywhere; }

    /* Panel */
    .shx-panel {
        overflow: hidden;
        border: 1px solid var(--line);
        border-radius: 16px;
        background: var(--surface);
    }
    .shx-list { margin: 0; padding: 0; list-style: none; }
    .shx-list li + li { border-top: 1px solid var(--line); }
    .shx-cols { display: none; }

    /* Row: phone layout */
    .shx-row {
        display: grid;
        grid-template-columns: 36px minmax(0, 1fr) auto;
        grid-template-areas:
            "icon id   status"
            "icon meta meta";
        align-items: center;
        column-gap: 12px;
        row-gap: 3px;
        padding: 13px 14px;
        transition: background .15s;
    }
    .shx-row:hover { background: rgba(224, 145, 47, .07); }
    .shx .shx-row:focus-visible { outline-offset: -2px; border-radius: 16px; }

    .shx-icon {
        grid-area: icon;
        display: grid;
        place-items: center;
        width: 36px;
        height: 36px;
        border-radius: 11px;
        background: rgba(224, 145, 47, .13);
    }
    .shx-icon svg { width: 19px; height: 19px; }

    .shx-id {
        grid-area: id;
        min-width: 0;
        font-size: 12.5px;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
        overflow-wrap: anywhere;
    }
    .shx-meta {
        grid-area: meta;
        display: flex;
        min-width: 0;
        color: var(--muted);
        font-size: 11.5px;
    }
    .shx-dest, .shx-carrier {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .shx-carrier { flex: none; max-width: 45%; }
    .shx-carrier::before { content: "·"; margin: 0 6px; }

    .shx-status {
        grid-area: status;
        justify-self: end;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        max-width: 140px;
        padding: 3px 9px;
        border-radius: 999px;
        background: var(--bg);
        font-size: 11px;
        font-weight: 600;
    }
    .shx-status::before {
        content: "";
        flex: none;
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: var(--shx-gold);
    }
    .shx-status.is-good::before { background: #22a06b; }
    .shx-status.is-move::before { background: #3b82f6; }
    .shx-status.is-bad::before  { background: #dc4c3e; }
    .shx-go { display: none; }

    /* Empty state */
    .shx-empty { padding: 44px 20px; text-align: center; }
    .shx-empty .shx-icon { width: 52px; height: 52px; margin: 0 auto 14px; border-radius: 16px; }
    .shx-empty .shx-icon svg { width: 27px; height: 27px; }
    .shx-empty h2 { margin: 0; font-size: 14px; font-weight: 700; }
    .shx-empty p { max-width: 280px; margin: 4px auto 16px; color: var(--muted); font-size: 12px; }

    /* Very small phones: status gets its own line so the ID has room */
    @container shx (max-width: 335px) {
        .shx-row {
            grid-template-columns: 36px minmax(0, 1fr);
            grid-template-areas: "icon id" "icon meta" "icon status";
        }
        .shx-status { justify-self: start; margin-top: 3px; }
    }

    /* Tablet and desktop: rows line up in columns.
       Based on the space the page has, so a sidebar won't break it. */
    @container shx (min-width: 640px) {
        .shx-cols, .shx-row {
            display: grid;
            grid-template-columns: 36px minmax(0, 1.2fr) minmax(0, 1.4fr) minmax(0, 1fr) 140px 16px;
            grid-template-areas: none;
            align-items: center;
            column-gap: 14px;
            padding: 12px 18px;
        }
        .shx-cols {
            padding-block: 9px;
            border-bottom: 1px solid var(--line);
            background: var(--bg);
            color: var(--muted);
            font-size: 11px;
            font-weight: 600;
        }
        .shx-cols span:first-child { grid-column: 1 / 3; }

        .shx-icon, .shx-id, .shx-status { grid-area: auto; }
        .shx-meta { display: contents; }
        .shx-dest { font-size: 12.5px; color: var(--ink); }
        .shx-to { display: none; }
        .shx-carrier { max-width: none; color: var(--muted); font-size: 12.5px; }
        .shx-carrier::before { content: none; }
        .shx-status { justify-self: start; }
        .shx-go {
            display: block;
            width: 16px;
            height: 16px;
            color: var(--muted);
            transition: transform .15s;
        }
        .shx-row:hover .shx-go { transform: translateX(2px); }
    }

    /* The desktop layout already shows the page title */
    @media (min-width: 1024px) {
        .shx-head h1 { display: none; }
        .shx-head p { margin: 0; }
    }
    @media (prefers-reduced-motion: reduce) {
        .shx * { transition: none !important; }
    }
</style>

<div class="shx">
    <a href="https://expresslinecargo.com/track" target="_blank" rel="noopener" class="shx-track">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
        <span>
            <strong>Track a shipment</strong>
            <small>expresslinecargo.com/track</small>
        </span>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg>
    </a>

    @if($total)
        <header class="shx-head">
            <div>
                <h1>Shipments</h1>
                <p>{{ $total }} {{ $total === 1 ? 'shipment' : 'shipments' }}</p>
            </div>
            <a href="{{ route('tracking.create') }}" class="shx-btn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                New shipment
            </a>
        </header>

        <div class="shx-panel">
            <div class="shx-cols" aria-hidden="true">
                <span>Tracking ID</span>
                <span>Destination</span>
                <span>Carrier</span>
                <span>Status</span>
            </div>

            <ul class="shx-list">
                @foreach($shipments as $s)
                    <li>
                        <a href="{{ route('tracking.show', $s['tracking_id']) }}" class="shx-row">
                            <span class="shx-icon">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7.5 12 3l9 4.5-9 4.5z" fill="#f3b864"/><path d="M3 7.5 12 12v9.5L3 17z" fill="#e0912f"/><path d="M21 7.5 12 12v9.5l9-4.5z" fill="#b86f1c"/></svg>
                            </span>
                            <span class="shx-id">{{ $s['tracking_id'] }}</span>
                            <span class="shx-meta">
                                <span class="shx-dest"><span class="shx-to">To </span>{{ $s['destination'] ?? '—' }}</span>
                                <span class="shx-carrier">{{ $s['carrier']['name'] ?? $s['carrier']['key'] ?? '—' }}</span>
                            </span>
                            <span class="shx-status is-{{ $tone($s['status']) }}">{{ ucfirst(str_replace('_', ' ', $s['status'])) }}</span>
                            <svg class="shx-go" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @else
        <div class="shx-panel shx-empty">
            <div class="shx-icon">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7.5 12 3l9 4.5-9 4.5z" fill="#f3b864"/><path d="M3 7.5 12 12v9.5L3 17z" fill="#e0912f"/><path d="M21 7.5 12 12v9.5l9-4.5z" fill="#b86f1c"/></svg>
            </div>
            <h2>No shipments yet</h2>
            <p>Your first one will show up here.</p>
            <a href="{{ route('tracking.create') }}" class="shx-btn">New shipment</a>
        </div>
    @endif
</div>
@endsection