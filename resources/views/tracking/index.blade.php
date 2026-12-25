@extends('layouts.app')

@section('title', 'Tracking')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px;">
    <h1 class="app-heading" style="margin:0;">Shipments</h1>
    <a href="{{ route('tracking.create') }}" class="app-bal" style="background:var(--blue); color:#fff; border-color:var(--blue);">
        New shipment
    </a>
</div>

@if(session('status'))
    <div class="app-flash">{{ session('status') }}</div>
@endif

<div style="overflow-x:auto; border:1px solid var(--line); border-radius:16px; background:var(--surface);">
    <table style="width:100%; border-collapse:collapse; font-size:13.5px;">
        <thead>
            <tr style="background:var(--bg); text-align:left;">
                <th style="padding:12px 16px;">Tracking ID</th>
                <th style="padding:12px 16px;">Status</th>
                <th style="padding:12px 16px;">Destination</th>
                <th style="padding:12px 16px;">Carrier</th>
                <th style="padding:12px 16px;"></th>
            </tr>
        </thead>
        <tbody>
            @forelse($shipments as $s)
                <tr style="border-top:1px solid var(--line);">
                    <td style="padding:12px 16px; font-weight:700;">{{ $s['tracking_id'] }}</td>
                    <td style="padding:12px 16px;">{{ $s['status'] }}</td>
                    <td style="padding:12px 16px;">{{ $s['destination'] }}</td>
                    <td style="padding:12px 16px;">{{ $s['carrier']['name'] ?? $s['carrier']['key'] ?? '—' }}</td>
                    <td style="padding:12px 16px;">
                        <a href="{{ route('tracking.show', $s['tracking_id']) }}" style="color:var(--accent); font-weight:700; text-decoration:none;">View</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="padding:32px; text-align:center; color:var(--muted);">No shipments yet</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection