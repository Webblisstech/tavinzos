@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4>Shipments</h4>
        <a href="{{ route('shipments.create') }}" class="btn btn-primary">New Shipment</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="table-responsive">
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Tracking ID</th>
                    <th>Status</th>
                    <th>Destination</th>
                    <th>Carrier</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($shipments as $shipment)
                    <tr>
                        <td>{{ $shipment['tracking_id'] }}</td>
                        <td>{{ $shipment['status'] }}</td>
                        <td>{{ $shipment['destination'] }}</td>
                        <td>{{ $shipment['carrier']['name'] ?? $shipment['carrier']['key'] ?? '-' }}</td>
                        <td>
                            <a href="{{ route('shipments.show', $shipment['tracking_id']) }}" class="btn btn-sm btn-outline-primary">View</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center">No shipments yet</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection