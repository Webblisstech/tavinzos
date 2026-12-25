@extends('layouts.app')

@section('content')
<div class="container py-4">
    <h4 class="mb-4">Create Shipment</h4>

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <form method="POST" action="{{ route('shipments.store') }}">
        @csrf

        <div class="row">
            <div class="col-md-6">
                <h6>Sender</h6>
                <div class="mb-3">
                    <label>Name</label>
                    <input type="text" name="sender_name" class="form-control" value="{{ old('sender_name') }}" required>
                </div>
                <div class="mb-3">
                    <label>Email</label>
                    <input type="email" name="sender_email" class="form-control" value="{{ old('sender_email') }}" required>
                </div>
                <div class="mb-3">
                    <label>Address</label>
                    <input type="text" name="sender_address" class="form-control" value="{{ old('sender_address') }}" required>
                </div>
                <div class="mb-3">
                    <label>Contact</label>
                    <input type="text" name="sender_contact" class="form-control" value="{{ old('sender_contact') }}">
                </div>
                <div class="mb-3">
                    <label>Dispatch Location</label>
                    <input type="text" name="dispatch_location" class="form-control" value="{{ old('dispatch_location', 'Lagos, NG') }}" required>
                </div>
            </div>

            <div class="col-md-6">
                <h6>Receiver</h6>
                <div class="mb-3">
                    <label>Name</label>
                    <input type="text" name="receiver_name" class="form-control" value="{{ old('receiver_name') }}" required>
                </div>
                <div class="mb-3">
                    <label>Email</label>
                    <input type="email" name="receiver_email" class="form-control" value="{{ old('receiver_email') }}">
                </div>
                <div class="mb-3">
                    <label>Address</label>
                    <input type="text" name="receiver_address" class="form-control" value="{{ old('receiver_address') }}" required>
                </div>
                <div class="mb-3">
                    <label>Contact</label>
                    <input type="text" name="receiver_contact" class="form-control" value="{{ old('receiver_contact') }}">
                </div>
                <div class="mb-3">
                    <label>Destination</label>
                    <input type="text" name="destination" class="form-control" value="{{ old('destination') }}" required>
                </div>
            </div>
        </div>

        <hr>

        <div class="row">
            <div class="col-md-4 mb-3">
                <label>Carrier</label>
                <select name="carrier_key" class="form-control" required>
                    <option value="">Select carrier</option>
                    @foreach($carriers as $carrier)
                        <option value="{{ $carrier['key'] }}" @selected(old('carrier_key') == $carrier['key'])>
                            {{ $carrier['name'] }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 mb-3">
                <label>Weight (kg)</label>
                <input type="text" name="weight" class="form-control" value="{{ old('weight', '1') }}" required>
            </div>
            <div class="col-md-4 mb-3">
                <label>Quantity</label>
                <input type="number" name="quantity" class="form-control" value="{{ old('quantity', 1) }}" min="1" required>
            </div>
        </div>

        <div class="mb-3">
            <label>Package Description</label>
            <textarea name="package_description" class="form-control" rows="3" required>{{ old('package_description') }}</textarea>
        </div>

        <div class="row">
            <div class="col-md-4 mb-3">
                <label>Shipment Mode</label>
                <input type="text" name="shipment_mode" class="form-control" value="{{ old('shipment_mode', 'Road') }}" required>
            </div>
            <div class="col-md-4 mb-3">
                <label>Payment Mode</label>
                <input type="text" name="payment_mode" class="form-control" value="{{ old('payment_mode', 'Prepaid') }}" required>
            </div>
            <div class="col-md-4 mb-3">
                <label>Delivery Time</label>
                <input type="text" name="delivery_time" class="form-control" value="{{ old('delivery_time', '17:00') }}" required>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label>Dispatch Date</label>
                <input type="date" name="dispatch_date" class="form-control" value="{{ old('dispatch_date', now()->toDateString()) }}" required>
            </div>
            <div class="col-md-6 mb-3">
                <label>Estimated Delivery Date</label>
                <input type="date" name="estimated_delivery_date" class="form-control" value="{{ old('estimated_delivery_date', now()->addDays(3)->toDateString()) }}" required>
            </div>
        </div>

        <button type="submit" class="btn btn-primary">Create Shipment (₦8,000)</button>
        <a href="{{ route('shipments.index') }}" class="btn btn-secondary">Cancel</a>
    </form>
</div>
@endsection