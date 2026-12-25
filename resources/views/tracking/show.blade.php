@extends('layouts.app')

@section('title', $shipment['tracking_id'] ?? 'Shipment')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px;">
    <h1 class="app-heading" style="margin:0;">{{ $shipment['tracking_id'] }}</h1>
    <a href="{{ route('tracking.index') }}" class="app-round" aria-label="Back">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m15 18-6-6 6-6"/></svg>
    </a>
</div>

@if(session('status'))
    <div class="app-flash">{{ session('status') }}</div>
@endif

<div style="background:var(--surface); border:1px solid var(--line); border-radius:18px; padding:18px; margin-bottom:20px;">
    <p style="margin:0 0 8px;"><strong>Status:</strong> {{ $shipment['status'] }}</p>
    <p style="margin:0 0 8px;"><strong>Origin:</strong> {{ $shipment['origin'] ?? '—' }}</p>
    <p style="margin:0 0 8px;"><strong>Destination:</strong> {{ $shipment['destination'] ?? '—' }}</p>
    <p style="margin:0 0 8px;"><strong>Estimated delivery:</strong> {{ $shipment['estimated_delivery_date'] ?? '—' }}</p>
    <p style="margin:0 0 8px;"><strong>Carrier:</strong> {{ $shipment['carrier']['name'] ?? $shipment['carrier']['key'] ?? '—' }}</p>
    @if(!empty($shipment['links']['public']))
        <p style="margin:12px 0 0;">
            <a href="{{ $shipment['links']['public'] }}" target="_blank" style="color:var(--accent); font-weight:700;">Open public tracking page →</a>
        </p>
    @endif
</div>

<h2 style="font-size:15px; font-weight:800; margin:0 0 12px;">History</h2>
<div style="display:grid; gap:8px;">
    @foreach($shipment['history'] ?? [] as $event)
        <div style="padding:12px 16px; background:var(--surface); border:1px solid var(--line); border-radius:14px;">
            <strong>{{ $event['status'] }}</strong>
            @if(!empty($event['note']))
                <span style="color:var(--muted);"> — {{ $event['note'] }}</span>
            @endif
        </div>
    @endforeach
</div>
@endsection