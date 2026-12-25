{{-- resources/views/tracking/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Shipments')

@section('content')
@php
    $total = $shipments->count();

    // Picks the status colour from words in the status text.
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
        max-width: 1080px;
        margin: 0 auto;
        color: var(--ink);
        font-size: 12.5px;
        line-height: 1.4;
    }
    .dark .shx { color-scheme: dark; }
    .shx *, .shx *::before, .shx *::after { box-sizing: border-box; }
    .shx a { color: inherit; text-decoration: none; }
    .shx a:focus-visible { outline: 2px solid var(--shx-gold); outline-offset: 2px; }

    /* Header: title, then two equal buttons on phones */
    .shx-head { display: grid; gap: 12px; margin-bottom: 16px; }
    .shx-title { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; }
    .shx-title h1 { margin: 0; font-size: 16px; font-weight: 700; line-height: 1.25; letter-spacing: -0.015em; }
    .shx-title p { margin: 0; color: var(--muted); font-size: 12px; }
    .shx-actions { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .shx .shx-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-width: 0;
        min-height: 44px;
        padding: 0 12px;
        border: 1px solid var(--line);
        border-radius: 13px;
        background: var(--surface);
        font-size: 12.5px;
        font-weight: 600;
        white-space: nowrap;
        transition: border-color .15s, filter .15s;
    }
    .shx .shx-btn:hover { border-color: var(--shx-gold); }
    .shx-btn svg { flex: none; width: 15px; height: 15px; color: var(--shx-gold); }
    .shx .shx-btn.is-main { border-color: transparent; background: var(--blue); color: #fff; }
    .shx .shx-btn.is-main:hover { filter: brightness(1.08); }
    .shx-btn.is-main svg { color: inherit; }

    /* Shipment cards */
    .shx-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 12px;
        margin: 0;
        padding: 0;
        list-style: none;
    }
    .shx-grid li { min-width: 0; }
    .shx .shx-card {
        display: flex;
        flex-direction: column;
        height: 100%;
        border: 1px solid var(--line);
        border-radius: 18px;
        background: var(--surface);
        transition: border-color .15s, transform .15s;
    }
    .shx .shx-card:hover { border-color: var(--shx-gold); transform: translateY(-2px); }

    .shx-top { display: flex; align-items: center; gap: 11px; flex: 1; padding: 14px; }
    .shx-icon {
        display: grid;
        flex: none;
        place-items: center;
        width: 40px;
        height: 40px;
        border-radius: 12px;
        background: rgba(224, 145, 47, .14);
    }
    .shx-icon svg { width: 21px; height: 21px; }
    .shx-name { flex: 1; min-width: 0; }
    .shx-name strong {
        display: block;
        font-size: 13px;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        overflow-wrap: anywhere;
    }
    .shx-name small { display: block; margin-top: 1px; color: var(--muted); font-size: 11.5px; overflow-wrap: anywhere; }

    /* Bottom half, cut like a parcel ticket */
    .shx-foot {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin: 0 14px;
        padding: 12px 0 14px;
        border-top: 1.5px dashed var(--line);
    }
    .shx-foot::before, .shx-foot::after {
        content: "";
        position: absolute;
        top: -8px;
        width: 8px;
        height: 14px;
        border: 1px solid var(--line);
        background: var(--bg);
    }
    .shx-foot::before { left: -15px; border-left: 0; border-radius: 0 8px 8px 0; }
    .shx-foot::after { right: -15px; border-right: 0; border-radius: 8px 0 0 8px; }
    .shx-to { min-width: 0; }
    .shx-to small { display: block; color: var(--muted); font-size: 11px; }
    .shx-to strong { display: block; font-size: 12.5px; font-weight: 600; overflow-wrap: anywhere; }

    .shx-status {
        --tone: 224, 145, 47;
        display: inline-flex;
        flex: none;
        align-items: center;
        gap: 6px;
        max-width: 60%;
        padding: 4px 10px;
        border-radius: 999px;
        background: rgba(var(--tone), .14);
        font-size: 11px;
        font-weight: 600;
    }
    .shx-status::before { content: ""; flex: none; width: 6px; height: 6px; border-radius: 50%; background: rgb(var(--tone)); }
    .shx-status.is-good { --tone: 34, 160, 107; }
    .shx-status.is-move { --tone: 59, 130, 246; }
    .shx-status.is-bad  { --tone: 220, 76, 62; }
    .shx-go { flex: none; width: 16px; height: 16px; color: var(--muted); }

    /* Empty state */
    .shx-empty { padding: 48px 20px; border: 1.5px dashed var(--line); border-radius: 18px; background: var(--surface); text-align: center; }
    .shx-empty .shx-icon { width: 54px; height: 54px; margin: 0 auto 14px; border-radius: 17px; }
    .shx-empty .shx-icon svg { width: 28px; height: 28px; }
    .shx-empty h2 { margin: 0; font-size: 14px; font-weight: 700; }
    .shx-empty p { margin: 4px 0 0; color: var(--muted); font-size: 12px; }

    /* Tablet: two cards across, buttons beside the title */
    @container shx (min-width: 600px) {
        .shx-head { grid-template-columns: minmax(0, 1fr) auto; align-items: center; }
        .shx-title { display: block; }
        .shx-title p { margin-top: 2px; }
        .shx-actions { display: flex; }
        .shx .shx-btn { min-height: 40px; padding: 0 15px; }
        .shx-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
    }
    /* Desktop: three across */
    @container shx (min-width: 900px) {
        .shx-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    /* The desktop layout already shows the page title */
    @media (min-width: 1024px) { .shx-title h1 { display: none; } }
    @media (prefers-reduced-motion: reduce) {
        .shx * { transition: none !important; }
        .shx .shx-card:hover { transform: none; }
    }
</style>

<div class="shx">
    <header class="shx-head">
        <div class="shx-title">
            <h1>Shipments</h1>
            @if($total)
                <p>{{ $total }} {{ $total === 1 ? 'shipment' : 'shipments' }}</p>
            @endif
        </div>
        <div class="shx-actions">
            <a href="https://expresslinecargo.com/track" target="_blank" rel="noopener" class="shx-btn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                Track shipment
            </a>
            <a href="{{ route('tracking.create') }}" class="shx-btn is-main">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                New shipment
            </a>
        </div>
    </header>

    @if($total)
        <ul class="shx-grid">
            @foreach($shipments as $s)
                <li>
                    <a href="{{ route('tracking.show', $s->tracking_id) }}" class="shx-card">
                        <div class="shx-top">
                            <span class="shx-icon">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7.5 12 3l9 4.5-9 4.5z" fill="#f3b864"/><path d="M3 7.5 12 12v9.5L3 17z" fill="#e0912f"/><path d="M21 7.5 12 12v9.5l9-4.5z" fill="#b86f1c"/></svg>
                            </span>
                            <span class="shx-name">
                                <strong>{{ $s->tracking_id }}</strong>
                                <small>{{ $s->carrier_name ?? $s->carrier_key ?? '—' }}</small>
                            </span>
                            <svg class="shx-go" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                        </div>
                        <div class="shx-foot">
                            <span class="shx-to">
                                <small>Going to</small>
                                <strong>{{ $s->destination ?? '—' }}</strong>
                            </span>
                            <span class="shx-status is-{{ $tone($s->status) }}">{{ ucfirst(str_replace('_', ' ', (string) $s->status)) }}</span>
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>
    @else
        <div class="shx-empty">
            <div class="shx-icon">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7.5 12 3l9 4.5-9 4.5z" fill="#f3b864"/><path d="M3 7.5 12 12v9.5L3 17z" fill="#e0912f"/><path d="M21 7.5 12 12v9.5l9-4.5z" fill="#b86f1c"/></svg>
            </div>
            <h2>No shipments yet</h2>
            <p>Your first one will show up here.</p>
        </div>
    @endif
</div>
@endsection