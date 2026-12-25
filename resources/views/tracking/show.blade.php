@extends('layouts.app')

@section('title', $shipment['tracking_id'] ?? 'Shipment')

@section('content')
@include('tracking._styles')

<div class="shp">
    <div class="shp-head">
        <h1>{{ $shipment['tracking_id'] }}</h1>
        <a href="{{ route('tracking.index') }}" class="shp-back" aria-label="Back to shipments">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
        </a>
    </div>

    <div class="shp-list">
        <div class="shp-card">
            <span class="shp-status">{{ $shipment['status'] }}</span>
            <div class="shp-route">
                <i></i>
                <div><small>From</small><strong>{{ $shipment['origin'] ?? '—' }}</strong></div>
                <i class="is-end"></i>
                <div><small>To</small><strong>{{ $shipment['destination'] ?? '—' }}</strong></div>
            </div>
        </div>

        <div class="shp-card">
            <dl class="shp-facts">
                <div><dt>Estimated delivery</dt><dd>{{ $shipment['estimated_delivery_date'] ?? '—' }}</dd></div>
                <div><dt>Carrier</dt><dd>{{ $shipment['carrier']['name'] ?? $shipment['carrier']['key'] ?? '—' }}</dd></div>
            </dl>
        </div>

        @if(!empty($shipment['links']['public']))
            <a href="{{ $shipment['links']['public'] }}" target="_blank" rel="noopener" class="shp-btn is-wide">Open tracking page</a>
        @endif
    </div>
</div>
@endsection
