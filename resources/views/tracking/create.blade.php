@extends('layouts.app')

@section('title', 'New shipment')

@section('content')
<h1 class="app-heading">Create shipment</h1>
<p style="color:var(--muted); margin:-8px 0 20px; font-size:13.5px;">Each shipment costs ₦8,000 from your Expresslinecargo wallet.</p>

@if(session('status'))
    <div class="app-flash" style="background:rgba(217,31,44,.1); border-color:var(--accent); color:var(--accent);">{{ session('status') }}</div>
@endif

<form method="POST" action="{{ route('tracking.store') }}" style="display:grid; gap:16px;">
    @csrf

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
        <div>
            <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:6px;">Sender name</label>
            <input name="sender_name" value="{{ old('sender_name') }}" required style="width:100%; height:42px; padding:0 14px; border:1px solid var(--line); border-radius:12px; background:var(--surface); color:var(--ink);">
        </div>
        <div>
            <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:6px;">Sender email</label>
            <input type="email" name="sender_email" value="{{ old('sender_email') }}" required style="width:100%; height:42px; padding:0 14px; border:1px solid var(--line); border-radius:12px; background:var(--surface); color:var(--ink);">
        </div>
    </div>

    <div>
        <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:6px;">Sender address</label>
        <input name="sender_address" value="{{ old('sender_address') }}" required style="width:100%; height:42px; padding:0 14px; border:1px solid var(--line); border-radius:12px; background:var(--surface); color:var(--ink);">
    </div>

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
        <div>
            <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:6px;">Dispatch location</label>
            <input name="dispatch_location" value="{{ old('dispatch_location', 'Lagos, NG') }}" required style="width:100%; height:42px; padding:0 14px; border:1px solid var(--line); border-radius:12px; background:var(--surface); color:var(--ink);">
        </div>
        <div>
            <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:6px;">Sender contact</label>
            <input name="sender_contact" value="{{ old('sender_contact') }}" style="width:100%; height:42px; padding:0 14px; border:1px solid var(--line); border-radius:12px; background:var(--surface); color:var(--ink);">
        </div>
    </div>

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
        <div>
            <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:6px;">Receiver name</label>
            <input name="receiver_name" value="{{ old('receiver_name') }}" required style="width:100%; height:42px; padding:0 14px; border:1px solid var(--line); border-radius:12px; background:var(--surface); color:var(--ink);">
        </div>
        <div>
            <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:6px;">Receiver email</label>
            <input type="email" name="receiver_email" value="{{ old('receiver_email') }}" style="width:100%; height:42px; padding:0 14px; border:1px solid var(--line); border-radius:12px; background:var(--surface); color:var(--ink);">
        </div>
    </div>

    <div>
        <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:6px;">Receiver address</label>
        <input name="receiver_address" value="{{ old('receiver_address') }}" required style="width:100%; height:42px; padding:0 14px; border:1px solid var(--line); border-radius:12px; background:var(--surface); color:var(--ink);">
    </div>

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
        <div>
            <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:6px;">Destination</label>
            <input name="destination" value="{{ old('destination') }}" required style="width:100%; height:42px; padding:0 14px; border:1px solid var(--line); border-radius:12px; background:var(--surface); color:var(--ink);">
        </div>
        <div>
            <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:6px;">Receiver contact</label>
            <input name="receiver_contact" value="{{ old('receiver_contact') }}" style="width:100%; height:42px; padding:0 14px; border:1px solid var(--line); border-radius:12px; background:var(--surface); color:var(--ink);">
        </div>
    </div>

    <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:16px;">
        <div>
            <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:6px;">Carrier</label>
            <select name="carrier_key" required style="width:100%; height:42px; padding:0 14px; border:1px solid var(--line); border-radius:12px; background:var(--surface); color:var(--ink);">
                <option value="">Select carrier</option>
                @foreach($carriers as $c)
                    <option value="{{ $c['key'] }}" @selected(old('carrier_key') == $c['key'])>{{ $c['name'] }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:6px;">Weight (kg)</label>
            <input name="weight" value="{{ old('weight', '1') }}" required style="width:100%; height:42px; padding:0 14px; border:1px solid var(--line); border-radius:12px; background:var(--surface); color:var(--ink);">
        </div>
        <div>
            <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:6px;">Quantity</label>
            <input type="number" name="quantity" value="{{ old('quantity', 1) }}" min="1" required style="width:100%; height:42px; padding:0 14px; border:1px solid var(--line); border-radius:12px; background:var(--surface); color:var(--ink);">
        </div>
    </div>

    <div>
        <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:6px;">Package description</label>
        <textarea name="package_description" required rows="3" style="width:100%; padding:10px 14px; border:1px solid var(--line); border-radius:12px; background:var(--surface); color:var(--ink); resize:vertical;">{{ old('package_description') }}</textarea>
    </div>

    <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:16px;">
        <div>
            <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:6px;">Shipment mode</label>
            <input name="shipment_mode" value="{{ old('shipment_mode', 'Road') }}" required style="width:100%; height:42px; padding:0 14px; border:1px solid var(--line); border-radius:12px; background:var(--surface); color:var(--ink);">
        </div>
        <div>
            <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:6px;">Payment mode</label>
            <input name="payment_mode" value="{{ old('payment_mode', 'Prepaid') }}" required style="width:100%; height:42px; padding:0 14px; border:1px solid var(--line); border-radius:12px; background:var(--surface); color:var(--ink);">
        </div>
        <div>
            <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:6px;">Delivery time</label>
            <input name="delivery_time" value="{{ old('delivery_time', '17:00') }}" required style="width:100%; height:42px; padding:0 14px; border:1px solid var(--line); border-radius:12px; background:var(--surface); color:var(--ink);">
        </div>
    </div>

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
        <div>
            <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:6px;">Dispatch date</label>
            <input type="date" name="dispatch_date" value="{{ old('dispatch_date', now()->toDateString()) }}" required style="width:100%; height:42px; padding:0 14px; border:1px solid var(--line); border-radius:12px; background:var(--surface); color:var(--ink);">
        </div>
        <div>
            <label style="display:block; font-size:12.5px; font-weight:700; margin-bottom:6px;">Estimated delivery</label>
            <input type="date" name="estimated_delivery_date" value="{{ old('estimated_delivery_date', now()->addDays(3)->toDateString()) }}" required style="width:100%; height:42px; padding:0 14px; border:1px solid var(--line); border-radius:12px; background:var(--surface); color:var(--ink);">
        </div>
    </div>

    <div style="display:flex; gap:12px; margin-top:8px;">
        <button type="submit" style="height:46px; padding:0 24px; border:0; border-radius:999px; background:var(--blue); color:#fff; font-weight:700; cursor:pointer;">
            Create shipment
        </button>
        <a href="{{ route('tracking.index') }}" style="height:46px; padding:0 24px; display:inline-flex; align-items:center; border-radius:999px; background:var(--bg); color:var(--ink); text-decoration:none; font-weight:700;">
            Cancel
        </a>
    </div>
</form>
@endsection