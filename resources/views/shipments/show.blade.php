@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4>Shipment: {{ $shipment['tracking_id'] }}</h4>
        <a href="{{ route('shipments.index') }}" class="btn btn-secondary">Back</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
            @if(session('public_url'))
                <br>
                <a href="{{ session('public_url') }}" target="_blank">Customer Tracking Link</a>
            @endif
        </div>
    @endif

    <div class="card mb-4">
        <div class="card-body">
            <p><strong>Status:</strong> {{ $shipment['status'] }}</p>
            <p><strong>Origin:</strong> {{ $shipment['origin'] }}</p>
            <p><strong>Destination:</strong> {{ $shipment['destination'] }}</p>
            <p><strong>Estimated Delivery:</strong> {{ $shipment['estimated_delivery_date'] ?? '-' }}</p>
            <p><strong>Carrier:</strong> {{ $shipment['carrier']['name'] ?? $shipment['carrier']['key'] ?? '-' }}</p>
            @if(isset($shipment['links']['public']))
                <p><strong>Public Link:</strong> <a href="{{ $shipment['links']['public'] }}" target="_blank">{{ $shipment['links']['public'] }}</a></p>
            @endif
        </div>
    </div>

    <h5>History</h5>
    <ul class="list-group">
        @foreach($shipment['history'] ?? [] as $event)
            <li class="list-group-item">
                <strong>{{ $event['status'] }}</strong> — {{ $event['note'] ?? '' }}
            </li>
        @endforeach
    </ul>
</div>
@endsection