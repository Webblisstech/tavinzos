{{-- resources/views/tracking/show.blade.php --}}
@extends('layouts.app')

@section('title', $shipment['tracking_id'] ?? 'Shipment')

@section('content')
@php
    $status = (string) ($shipment['status'] ?? 'pending');
    $statusText = strtolower($status);
    $tone = 'wait';

    // Picks the status dot colour from words in the status text.
    foreach ([
        'bad'  => ['undeliver', 'fail', 'cancel', 'exception', 'return', 'lost'],
        'good' => ['delivered', 'complete'],
        'move' => ['transit', 'out for', 'out_for', 'shipped', 'picked', 'dispatch'],
    ] as $name => $words) {
        foreach ($words as $word) {
            if (str_contains($statusText, $word)) {
                $tone = $name;
                break 2;
            }
        }
    }
@endphp

<style>
    /* Hide layout heading on this page */
    .app-page > .app-heading { display: none; }

    .shv {
        --shv-gold: #e0912f;
        container: shv / inline-size;
        width: 100%;
        max-width: 920px;
        margin: 0 auto;
        color: var(--ink);
        font-size: 12.5px;
        line-height: 1.4;
    }
    .dark .shv { color-scheme: dark; }
    .shv *, .shv *::before, .shv *::after { box-sizing: border-box; }
    .shv a { color: inherit; text-decoration: none; }
    .shv a:focus-visible { outline: 2px solid var(--shv-gold); outline-offset: 2px; }

    /* Back link */
    .shv .shv-back {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        min-height: 40px;
        margin-bottom: 6px;
        padding-right: 10px;
        border-radius: 10px;
        color: var(--muted);
        font-size: 12.5px;
        font-weight: 600;
        transition: color .15s;
    }
    .shv .shv-back:hover { color: var(--ink); }
    .shv-back svg { width: 16px; height: 16px; }

    /* Cards */
    .shv-grid { display: grid; gap: 12px; }
    .shv-card {
        min-width: 0;
        overflow: hidden;
        border: 1px solid var(--line);
        border-radius: 16px;
        background: var(--surface);
    }
    .shv small, .shv dt { display: block; color: var(--muted); font-size: 11.5px; font-weight: 500; }

    /* Tracking ID and status */
    .shv-top {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 12px;
        padding: 16px;
        border-bottom: 1px solid var(--line);
        background: linear-gradient(120deg, rgba(224, 145, 47, .13), rgba(224, 145, 47, .02));
    }
    .shv-icon {
        display: grid;
        flex: none;
        place-items: center;
        width: 42px;
        height: 42px;
        border-radius: 13px;
        background: rgba(224, 145, 47, .17);
    }
    .shv-icon svg { width: 23px; height: 23px; }
    .shv-name { flex: 1 1 130px; min-width: 0; }
    .shv-name h1 {
        margin: 1px 0 0;
        font-size: 15px;
        font-weight: 700;
        line-height: 1.3;
        letter-spacing: -0.01em;
        overflow-wrap: anywhere;
    }
    .shv-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border: 1px solid var(--line);
        border-radius: 999px;
        background: var(--surface);
        font-size: 11px;
        font-weight: 600;
    }
    .shv-status::before {
        content: "";
        flex: none;
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: var(--shv-gold);
    }
    .shv-status.is-good::before { background: #22a06b; }
    .shv-status.is-move::before { background: #3b82f6; }
    .shv-status.is-bad::before  { background: #dc4c3e; }

    /* Route: runs down the card on phones */
    .shv-route { margin: 0; padding: 18px 16px; list-style: none; }
    .shv-route li { position: relative; min-width: 0; padding-left: 26px; }
    .shv-route li:first-child { padding-bottom: 22px; }
    .shv-route li::before {
        content: "";
        position: absolute;
        z-index: 1;
        top: 3px;
        left: 0;
        width: 12px;
        height: 12px;
        border: 3px solid var(--shv-gold);
        border-radius: 50%;
        background: var(--surface);
    }
    .shv-route li:last-child::before { background: var(--shv-gold); }
    .shv-route li:first-child::after {
        content: "";
        position: absolute;
        top: 19px;
        bottom: 1px;
        left: 5px;
        border-left: 2px dashed var(--shv-gold);
        opacity: .5;
    }
    .shv-route strong {
        display: block;
        margin-top: 2px;
        font-size: 13px;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    /* Delivery details */
    .shv-side { display: grid; align-content: start; gap: 12px; min-width: 0; }
    .shv-facts { display: grid; grid-template-columns: 1fr 1fr; margin: 0; }
    .shv-facts > div { min-width: 0; padding: 14px 16px; }
    .shv-facts > div + div { border-left: 1px solid var(--line); }
    .shv-facts dd { margin: 2px 0 0; font-size: 13px; font-weight: 600; overflow-wrap: anywhere; }

    .shv .shv-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-height: 44px;
        padding: 0 16px;
        border-radius: 13px;
        background: var(--blue);
        color: #fff;
        font-size: 12.5px;
        font-weight: 600;
        transition: filter .15s;
    }
    .shv-btn:hover { filter: brightness(1.08); }
    .shv-btn svg { width: 14px; height: 14px; }

    /* Very narrow phones: stack the details */
    @container shv (max-width: 300px) {
        .shv-facts { grid-template-columns: 1fr; }
        .shv-facts > div + div { border-top: 1px solid var(--line); border-left: 0; }
    }

    /* Tablet: route runs across the card */
    @container shv (min-width: 520px) {
        .shv-top { padding: 18px 20px; }
        .shv-route { display: grid; grid-template-columns: 1fr 1fr; padding: 24px 20px; }
        .shv-route li, .shv-route li:first-child { padding: 24px 16px 0 0; }
        .shv-route li::before { top: 0; }
        .shv-route li:first-child::after {
            top: 5px;
            right: 6px;
            bottom: auto;
            left: 18px;
            border-top: 2px dashed var(--shv-gold);
            border-left: 0;
        }
        .shv-facts > div { padding: 16px 20px; }
    }

    /* Desktop: details sit beside the route */
    @container shv (min-width: 760px) {
        .shv-grid { grid-template-columns: minmax(0, 1fr) 270px; align-items: start; gap: 16px; }
        .shv-facts { grid-template-columns: 1fr; }
        .shv-facts > div + div { border-top: 1px solid var(--line); border-left: 0; }
    }
    @media (prefers-reduced-motion: reduce) {
        .shv * { transition: none !important; }
    }
</style>

<div class="shv">
    <a href="{{ route('tracking.index') }}" class="shv-back">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
        Shipments
    </a>

    <div class="shv-grid">
        <section class="shv-card">
            <div class="shv-top">
                <span class="shv-icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7.5 12 3l9 4.5-9 4.5z" fill="#f3b864"/><path d="M3 7.5 12 12v9.5L3 17z" fill="#e0912f"/><path d="M21 7.5 12 12v9.5l9-4.5z" fill="#b86f1c"/></svg>
                </span>
                <div class="shv-name">
                    <small>Tracking ID</small>
                    <h1>{{ $shipment['tracking_id'] ?? '—' }}</h1>
                </div>
                <span class="shv-status is-{{ $tone }}">{{ ucfirst(str_replace('_', ' ', $status)) }}</span>
            </div>

            <ul class="shv-route">
                <li><small>From</small><strong>{{ $shipment['origin'] ?? '—' }}</strong></li>
                <li><small>To</small><strong>{{ $shipment['destination'] ?? '—' }}</strong></li>
            </ul>
        </section>

        <div class="shv-side">
            <dl class="shv-card shv-facts">
                <div><dt>Estimated delivery</dt><dd>{{ $shipment['estimated_delivery_date'] ?? '—' }}</dd></div>
                <div><dt>Carrier</dt><dd>{{ $shipment['carrier']['name'] ?? $shipment['carrier']['key'] ?? '—' }}</dd></div>
            </dl>

            @if(!empty($shipment['links']['public']))
                <a href="{{ $shipment['links']['public'] }}" target="_blank" rel="noopener" class="shv-btn">
                    Open tracking page
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg>
                </a>
            @endif
        </div>
    </div>
</div>
@endsection