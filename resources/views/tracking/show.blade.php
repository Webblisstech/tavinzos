{{-- resources/views/tracking/show.blade.php --}}
@extends('layouts.app')

@section('title', $shipment->tracking_id ?? 'Shipment')

@section('content')
@php
    $api = $shipment->api_response ?? [];
    $status = (string) ($shipment->status ?? 'pending');

    // Picks the status colour from words in the status text.
    $tone = function ($text) {
        $text = strtolower((string) $text);

        foreach ([
            'bad'  => ['undeliver', 'fail', 'cancel', 'exception', 'return', 'lost'],
            'good' => ['delivered', 'complete'],
            'move' => ['transit', 'out for', 'out_for', 'shipped', 'picked', 'dispatch'],
        ] as $name => $words) {
            foreach ($words as $word) {
                if (str_contains($text, $word)) {
                    return $name;
                }
            }
        }

        return 'wait';
    };

    $origin = $api['origin'] ?? $shipment->dispatch_location ?? '—';
    $destination = $api['destination'] ?? $shipment->destination ?? '—';
    $estimated = $api['estimated_delivery_date'] ?? ($shipment->estimated_delivery_date ? $shipment->estimated_delivery_date->format('Y-m-d') : '—');
    $carrierName = $api['carrier']['name'] ?? $shipment->carrier_name ?? $api['carrier']['key'] ?? $shipment->carrier_key ?? '—';
    $publicLink = $api['links']['public'] ?? null;

    $statuses = ['Pending', 'Active', 'In Transit', 'On Hold', 'Awaiting Delivery', 'Delivered'];
@endphp

<style>
    /* Hide layout heading on this page */
    .app-page > .app-heading { display: none; }

    .shv {
        --shv-gold: #e0912f;
        container: shv / inline-size;
        width: 100%;
        max-width: 960px;
        margin: 0 auto;
        color: var(--ink);
        font-size: 12.5px;
        line-height: 1.4;
    }
    .dark .shv { color-scheme: dark; }
    .shv *, .shv *::before, .shv *::after { box-sizing: border-box; }
    .shv a { color: inherit; text-decoration: none; }
    .shv a:focus-visible, .shv-btn:focus-visible { outline: 2px solid var(--shv-gold); outline-offset: 2px; }

    /* Top links */
    .shv-bar { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 8px; }
    .shv-bar a {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        min-height: 40px;
        border-radius: 8px;
        font-size: 12.5px;
        font-weight: 600;
    }
    .shv .shv-back { color: var(--muted); }
    .shv .shv-back:hover { color: var(--ink); }
    .shv .shv-link { color: var(--blue); }
    .shv .shv-link:hover { text-decoration: underline; text-underline-offset: 3px; }
    .shv-bar svg { width: 15px; height: 15px; }

    .shv-flash {
        margin-bottom: 12px;
        padding: 11px 14px;
        border: 1px solid var(--accent);
        border-radius: 13px;
        background: var(--surface);
        color: var(--accent);
        font-size: 12px;
        font-weight: 600;
    }

    /* Cards */
    .shv-grid { display: grid; grid-template-columns: minmax(0, 1fr); gap: 12px; }
    .shv-card {
        min-width: 0;
        margin: 0;
        padding: 18px 16px;
        border: 1px solid var(--line);
        border-radius: 18px;
        background: var(--surface);
    }
    .shv-card small, .shv-card dt { display: block; color: var(--muted); font-size: 11.5px; font-weight: 500; }

    /* Tracking ID and status */
    .shv-top { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 8px 12px; }
    .shv-top > div { min-width: 0; }
    .shv-top h1 {
        margin: 2px 0 0;
        color: var(--ink);
        font-size: 16px;
        font-weight: 700;
        line-height: 1.3;
        letter-spacing: -0.01em;
        overflow-wrap: anywhere;
    }
    .shv-status, .shv-pick { --tone: 224, 145, 47; }
    .shv-status.is-good, .shv-pick.is-good { --tone: 34, 160, 107; }
    .shv-status.is-move, .shv-pick.is-move { --tone: 59, 130, 246; }
    .shv-status.is-bad,  .shv-pick.is-bad  { --tone: 220, 76, 62; }
    .shv-status {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        background: rgba(var(--tone), .14);
        font-size: 11px;
        font-weight: 600;
    }
    .shv-status::before { content: ""; flex: none; width: 6px; height: 6px; border-radius: 50%; background: rgb(var(--tone)); }

    /* Route */
    .shv-route { margin: 20px 0; padding: 0; list-style: none; }
    .shv-route li { position: relative; min-width: 0; padding-left: 24px; }
    .shv-route li:first-child { padding-bottom: 18px; }
    .shv-route li::before {
        content: "";
        position: absolute;
        top: 3px;
        left: 0;
        width: 11px;
        height: 11px;
        border: 2px solid var(--shv-gold);
        border-radius: 50%;
    }
    .shv-route li:last-child::before { background: var(--shv-gold); }
    .shv-route li:first-child::after {
        content: "";
        position: absolute;
        top: 18px;
        bottom: 1px;
        left: 5px;
        width: 1px;
        background: var(--line);
    }
    .shv-route strong, .shv-facts dd { display: block; margin: 1px 0 0; font-size: 13px; font-weight: 600; overflow-wrap: anywhere; }

    /* Delivery and carrier */
    .shv-facts { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin: 0; padding-top: 16px; border-top: 1px solid var(--line); }

    /* Update form */
    .shv-form { display: grid; grid-template-columns: minmax(0, 1fr); align-content: start; gap: 10px; }
    .shv-form h2 { margin: 0 0 2px; color: var(--ink); font-size: 13.5px; font-weight: 700; line-height: 1.3; }
    .shv-picks { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
    .shv-pick { position: relative; display: block; min-width: 0; cursor: pointer; }
    .shv-pick input { position: absolute; inset: 0; width: 100%; height: 100%; margin: 0; opacity: 0; cursor: pointer; }
    .shv-pick span {
        display: flex;
        align-items: center;
        gap: 8px;
        height: 100%;
        min-height: 42px;
        padding: 6px 11px;
        border: 1px solid var(--line);
        border-radius: 12px;
        font-size: 12px;
        font-weight: 600;
        line-height: 1.25;
        transition: border-color .15s, background .15s;
    }
    .shv-pick span::before { content: ""; flex: none; width: 7px; height: 7px; border-radius: 50%; background: rgb(var(--tone)); }
    .shv-pick:hover span { border-color: rgba(var(--tone), .6); }
    .shv-pick input:checked + span { border-color: rgb(var(--tone)); background: rgba(var(--tone), .12); box-shadow: inset 0 0 0 1px rgb(var(--tone)); }
    .shv-pick input:focus-visible + span { outline: 2px solid var(--shv-gold); outline-offset: 2px; }

    /* Fields: the label sits in the middle, then moves up when you type */
    .shv-field {
        display: block;
        min-width: 0;
        min-height: 52px;
        padding: 7px 12px;
        border: 1px solid var(--line);
        border-radius: 13px;
        background: var(--bg);
        cursor: text;
        transition: border-color .15s, background .15s;
    }
    .shv-field:focus-within { border-color: var(--shv-gold); background: var(--surface); }
    .shv-field.is-bad { border-color: var(--accent); }
    .shv-field > span {
        display: block;
        width: fit-content;
        color: var(--muted);
        font-size: 11px;
        font-weight: 500;
        line-height: 1.3;
        transform-origin: left center;
        transition: transform .15s;
    }
    .shv-field:has(input:placeholder-shown:not(:focus)) > span { transform: translateY(10.5px) scale(1.18); }
    .shv .shv-field input, .shv .shv-field textarea {
        display: block;
        width: 100%;
        min-width: 0;
        min-height: 20px;
        margin: 1px 0 0;
        padding: 0;
        border: 0 !important;
        border-radius: 0;
        outline: 0 !important;
        box-shadow: none !important;
        background: transparent;
        color: var(--ink);
        font: inherit;
        font-size: 13px;
        font-weight: 500;
        line-height: 1.5;
        -webkit-appearance: none;
        appearance: none;
    }
    .shv .shv-field textarea { min-height: 42px; resize: vertical; }
    .shv-field ::placeholder { color: var(--muted); opacity: .75; }
    .shv-field input:placeholder-shown:not(:focus)::placeholder { opacity: 0; }
    .shv-field input::-webkit-date-and-time-value { text-align: left; }
    .shv-err { margin: 5px 0 0; color: var(--accent); font-size: 11.5px; font-weight: 600; }

    .shv-btn {
        width: 100%;
        min-height: 44px;
        margin-top: 2px;
        padding: 0 16px;
        border: 0;
        border-radius: 13px;
        background: var(--blue);
        color: #fff;
        font: inherit;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        transition: filter .15s;
    }
    .shv-btn:hover { filter: brightness(1.08); }
    .shv-btn:disabled { opacity: .55; filter: none; cursor: default; }

    /* Tablet */
    @container shv (min-width: 520px) {
        .shv-card { padding: 20px; }
        .shv-picks { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    /* Desktop: details and form side by side */
    @container shv (min-width: 760px) {
        .shv-grid { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); align-items: start; gap: 16px; }
        .shv-picks { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (prefers-reduced-motion: reduce) { .shv * { transition: none !important; } }
</style>

<div class="shv">
    <nav class="shv-bar">
        <a href="{{ route('tracking.index') }}" class="shv-back">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Shipments
        </a>
        @if($publicLink)
            <a href="{{ $publicLink }}" target="_blank" rel="noopener" class="shv-link">
                Open tracking page
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg>
            </a>
        @endif
    </nav>

    @if(session('status'))
        <div class="shv-flash" role="status">{{ session('status') }}</div>
    @endif

    <div class="shv-grid">
        {{-- Details --}}
        <section class="shv-card">
            <div class="shv-top">
                <div>
                    <small>Tracking ID</small>
                    <h1>{{ $shipment->tracking_id ?? '—' }}</h1>
                </div>
                <span class="shv-status is-{{ $tone($status) }}">{{ ucfirst(str_replace('_', ' ', $status)) }}</span>
            </div>

            <ul class="shv-route">
                <li><small>From</small><strong>{{ $origin }}</strong></li>
                <li><small>To</small><strong>{{ $destination }}</strong></li>
            </ul>

            <dl class="shv-facts">
                <div><dt>Estimated delivery</dt><dd>{{ $estimated }}</dd></div>
                <div><dt>Carrier</dt><dd>{{ $carrierName }}</dd></div>
            </dl>
        </section>

        {{-- Status update form --}}
        <form method="POST" action="{{ route('tracking.update', $shipment->tracking_id) }}" class="shv-card shv-form" id="shvForm">
            @csrf
            <h2>Update status</h2>

            <div>
                <div class="shv-picks" role="radiogroup" aria-label="Status">
                    @foreach($statuses as $option)
                        <label class="shv-pick is-{{ $tone($option) }}">
                            <input type="radio" name="status" value="{{ $option }}" required @checked(old('status') === $option)>
                            <span>{{ $option }}</span>
                        </label>
                    @endforeach
                </div>
                @error('status')<p class="shv-err">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="shv-field @error('location') is-bad @enderror">
                    <span>Location (optional)</span>
                    <input type="text" name="location" value="{{ old('location') }}" placeholder="e.g. Lagos sorting hub">
                </label>
                @error('location')<p class="shv-err">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="shv-field @error('note') is-bad @enderror">
                    <span>Note (optional)</span>
                    <textarea name="note" rows="2" placeholder="Shown to the customer">{{ old('note') }}</textarea>
                </label>
                @error('note')<p class="shv-err">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="shv-field @error('occurred_at') is-bad @enderror">
                    <span>When it happened (optional)</span>
                    <input type="datetime-local" name="occurred_at" value="{{ old('occurred_at') }}">
                </label>
                @error('occurred_at')<p class="shv-err">{{ $message }}</p>@enderror
            </div>

            <button type="submit" class="shv-btn" id="shvSubmit">Update status</button>
        </form>
    </div>
</div>

<script>
(function () {
    var form = document.getElementById('shvForm');
    var submit = document.getElementById('shvSubmit');
    var label = submit.textContent;

    // Stops a double tap from sending the update twice
    form.addEventListener('submit', function (e) {
        if (submit.disabled) { e.preventDefault(); return; }
        submit.disabled = true;
        submit.textContent = 'Updating…';
    });
    window.addEventListener('pageshow', function () {
        submit.disabled = false;
        submit.textContent = label;
    });
})();
</script>
@endsection