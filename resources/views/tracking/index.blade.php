@extends('layouts.app')

@section('title', 'Shipments')

@section('content')
@include('tracking._styles')

<div class="shp">
    <div class="shp-head">
        <h1>Shipments</h1>
        @if(!empty($shipments))
            <a href="{{ route('tracking.create') }}" class="shp-btn is-small">New shipment</a>
        @endif
    </div>

    <div class="shp-list">
        @forelse($shipments as $s)
            <a href="{{ route('tracking.show', $s['tracking_id']) }}" class="shp-item">
                <div class="shp-ico">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7.500 12 3l9 4.500-9 4.500z" fill="#f3b864"/><path d="M3 7.500 12 12v9.500L3 17z" fill="#e0912f"/><path d="M21 7.500 12 12v9.500l9-4.500z" fill="#b86f1c"/></svg>
                </div>
                <div>
                    <strong>{{ $s['tracking_id'] }}</strong>
                    <small>To {{ $s['destination'] ?? '—' }} · {{ $s['carrier']['name'] ?? $s['carrier']['key'] ?? '—' }}</small>
                </div>
                <span class="shp-status">{{ $s['status'] }}</span>
            </a>
        @empty
            <div class="shp-card shp-empty">
                <div class="shp-ico">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7.500 12 3l9 4.500-9 4.500z" fill="#f3b864"/><path d="M3 7.500 12 12v9.500L3 17z" fill="#e0912f"/><path d="M21 7.500 12 12v9.500l9-4.500z" fill="#b86f1c"/></svg>
                </div>
                <p>No shipments yet. Your first one will show up here.</p>
                <a href="{{ route('tracking.create') }}" class="shp-btn">New shipment</a>
            </div>
        @endforelse
    </div>
</div>
@endsection
