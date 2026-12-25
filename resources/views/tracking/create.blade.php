@extends('layouts.app')

@section('title', 'New shipment')

@section('content')
@include('tracking._styles')
<style>.app-page > .app-flash { display: none; }</style>

@php
    $modes = [
        'Road' => '<path d="M2 6.5A1.5 1.5 0 0 1 3.5 5H14v11H2z" fill="#e0912f"/><path d="M15 8.5h3.6L22 12v4h-7z" fill="#f3b864"/><circle cx="6.5" cy="17" r="2.5" fill="#9a5a14"/><circle cx="17.5" cy="17" r="2.5" fill="#9a5a14"/>',
        'Air'  => '<path d="M21.5 2.5c-1-1-2.8-.8-3.9.3L14 6.4 4.5 4 3 5.5l7.7 4.2-3.6 3.6-2.8-.4L3 14.200l3.700 2.100L8.800 21l1.300-1.300-.4-2.800 3.600-3.600L17.500 21l1.500-1.500L16.600 10l3.600-3.600c1.100-1.100 2.300-2.900 1.300-3.900z" fill="#6d45d9"/>',
        'Sea'  => '<path d="M7 4h4v5H7zM12 6h4v3h-4z" fill="#8fb4f7"/><path d="M2.500 10.500h19L18.500 18h-13z" fill="#3b6fe0"/><path d="M2 20.500c1.700 0 1.700-1 3.300-1s1.700 1 3.400 1 1.600-1 3.300-1 1.700 1 3.300 1 1.700-1 3.400-1 1.600 1 3.300 1" fill="none" stroke="#3b6fe0" stroke-width="1.600" stroke-linecap="round"/>',
    ];

    $payments = ['Prepaid', 'Cash on delivery'];
    $weights  = ['0.5', '1', '2', '5', '10', '20'];

    $icons = [
        'user'  => '<circle cx="12" cy="8" r="4"/><path d="M4.500 20.500a7.500 7.500 0 0 1 15 0"/>',
        'mail'  => '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="m4 7.500 8 5.500 8-5.500"/>',
        'phone' => '<rect x="7" y="2.500" width="10" height="19" rx="2.500"/><path d="M11 18.500h2"/>',
        'home'  => '<path d="m3.500 11 8.500-7 8.500 7M6 9.500V20h12V9.500"/>',
        'pin'   => '<path d="M12 21.500s7-6.300 7-11.500a7 7 0 0 0-14 0c0 5.200 7 11.500 7 11.500z"/><circle cx="12" cy="10" r="2.500"/>',
    ];

    $people = [
        'Sender' => [
            ['sender_name', 'Full name', 'user', 'text', true, '', 'name'],
            ['sender_email', 'Email address', 'mail', 'email', true, '', 'email'],
            ['sender_contact', 'Phone number', 'phone', 'tel', true, '', 'tel'],
            ['sender_address', 'Street address', 'home', 'text', true, '', 'street-address'],
            ['dispatch_location', 'Dispatch city', 'pin', 'text', true, '', 'off'],
        ],
        'Receiver' => [
            ['receiver_name', 'Full name', 'user', 'text', true, '', 'off'],
            ['receiver_email', 'Email address', 'mail', 'email', true, '', 'off'],
            ['receiver_contact', 'Phone number', 'phone', 'tel', true, '', 'off'],
            ['receiver_address', 'Street address', 'home', 'text', true, '', 'off'],
            ['destination', 'Destination city', 'pin', 'text', true, '', 'off'],
        ],
    ];
@endphp

<div class="shp">
    <div class="shp-head is-phone">
        <h1>New shipment</h1>
        <span class="shp-price">₦8,000 each</span>
    </div>

    @if(session('status'))
        <div class="shp-flash" role="alert">{{ session('status') }}</div>
    @elseif($errors->any())
        <div class="shp-flash" role="alert">Some details need fixing. Check the fields marked in red.</div>
    @endif

    <form method="POST" action="{{ route('tracking.store') }}" class="shp-form" id="shpForm" enctype="multipart/form-data">
        @csrf

        <fieldset class="shp-sec">
            <legend class="shp-label">Ship by</legend>
            <div class="shp-tiles">
                @foreach($modes as $mode => $art)
                    <label class="shp-tile">
                        <input type="radio" name="shipment_mode" value="{{ $mode }}" required @checked(old('shipment_mode', 'Road') === $mode)>
                        <span>
                            <span class="shp-ico"><svg viewBox="0 0 24 24" aria-hidden="true">{!! $art !!}</svg></span>
                            {{ $mode }}
                        </span>
                    </label>
                @endforeach
            </div>
            @error('shipment_mode')<p class="shp-err">{{ $message }}</p>@enderror
        </fieldset>

        @foreach($people as $who => $fields)
            <fieldset class="shp-sec">
                <legend class="shp-label">{{ $who }}</legend>
                @foreach($fields as [$name, $label, $icon, $type, $required, $default, $auto])
                    <div>
                        <label class="shp-field @error($name) is-bad @enderror">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons[$icon] !!}</svg>
                            <input type="{{ $type }}" name="{{ $name }}" value="{{ old($name, $default) }}" placeholder="{{ $label }}" aria-label="{{ $who }}: {{ $label }}" autocomplete="{{ $auto }}" @required($required)>
                        </label>
                        @error($name)<p class="shp-err">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </fieldset>
        @endforeach

        <fieldset class="shp-sec">
            <legend class="shp-label">Carrier</legend>
            @if(empty($carriers))
                <p class="shp-hint">Carriers could not be loaded. Refresh the page to try again.</p>
            @elseif(count($carriers) <= 9)
                <div class="shp-tiles">
                    @foreach($carriers as $c)
                        <label class="shp-tile">
                            <input type="radio" name="carrier_key" value="{{ $c['key'] }}" required @checked(old('carrier_key') == $c['key'])>
                            <span>{{ $c['name'] }}</span>
                        </label>
                    @endforeach
                </div>
            @else
                <label class="shp-field @error('carrier_key') is-bad @enderror">
                    <select name="carrier_key" required aria-label="Carrier">
                        <option value="">Select carrier</option>
                        @foreach($carriers as $c)
                            <option value="{{ $c['key'] }}" @selected(old('carrier_key') == $c['key'])>{{ $c['name'] }}</option>
                        @endforeach
                    </select>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </label>
            @endif
            @error('carrier_key')<p class="shp-err">{{ $message }}</p>@enderror
        </fieldset>

        <fieldset class="shp-sec">
            <legend class="shp-label">How heavy is it?</legend>
            <div class="shp-tiles" id="shpWeights">
                @foreach($weights as $w)
                    <label class="shp-tile">
                        <input type="radio" form="shpNone" name="weight_pick" value="{{ $w }}" @checked((string) old('weight', '1') === $w)>
                        <span>{{ $w }} kg</span>
                    </label>
                @endforeach
            </div>
            <div>
                <label class="shp-field @error('weight') is-bad @enderror">
                    <input name="weight" id="shpWeight" value="{{ old('weight', '1') }}" inputmode="decimal" placeholder="Or type a weight" aria-label="Weight in kilograms" autocomplete="off" required>
                    <span class="shp-unit">kg</span>
                </label>
                @error('weight')<p class="shp-err">{{ $message }}</p>@enderror
            </div>
        </fieldset>

        <div class="shp-sec">
            <label class="shp-label" for="shpQty">Quantity</label>
            <div class="shp-field shp-step @error('quantity') is-bad @enderror">
                <button type="button" data-step="-1" aria-label="Remove one">&minus;</button>
                <input type="number" name="quantity" id="shpQty" value="{{ old('quantity', 1) }}" min="1" step="1" inputmode="numeric" required>
                <button type="button" data-step="1" aria-label="Add one">+</button>
            </div>
            @error('quantity')<p class="shp-err">{{ $message }}</p>@enderror
        </div>

        <div class="shp-sec">
            <label class="shp-label" for="shpDesc">What's inside?</label>
            <div class="shp-field @error('package_description') is-bad @enderror">
                <textarea name="package_description" id="shpDesc" rows="3" maxlength="500" placeholder="Describe the package" required>{{ old('package_description') }}</textarea>
            </div>
            @error('package_description')<p class="shp-err">{{ $message }}</p>@enderror
        </div>

        <div class="shp-sec">
            <label class="shp-label" for="shpImage">Package photo (optional)</label>
            <label class="shp-field @error('image') is-bad @enderror">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
                <input type="file" name="image" id="shpImage" accept="image/jpeg,image/png" aria-label="Package photo">
            </label>
            @error('image')<p class="shp-err">{{ $message }}</p>@enderror
            <p class="shp-hint">JPG or PNG, max 7 MB</p>
        </div>

        <div class="shp-sec">
            <div class="shp-two">
                <div class="shp-sub">
                    <label class="shp-label" for="shpFrom">Dispatch date</label>
                    <div class="shp-field @error('dispatch_date') is-bad @enderror">
                        <input type="date" name="dispatch_date" id="shpFrom" value="{{ old('dispatch_date', now()->toDateString()) }}" required>
                    </div>
                    @error('dispatch_date')<p class="shp-err">{{ $message }}</p>@enderror
                </div>
                <div class="shp-sub">
                    <label class="shp-label" for="shpTo">Delivery date</label>
                    <div class="shp-field @error('estimated_delivery_date') is-bad @enderror">
                        <input type="date" name="estimated_delivery_date" id="shpTo" value="{{ old('estimated_delivery_date', now()->addDays(3)->toDateString()) }}" required>
                    </div>
                    @error('estimated_delivery_date')<p class="shp-err">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="shp-sub">
                <label class="shp-label" for="shpTime">Delivery time</label>
                <div class="shp-field @error('delivery_time') is-bad @enderror">
                    <input type="time" name="delivery_time" id="shpTime" value="{{ old('delivery_time', '17:00') }}" required>
                </div>
                @error('delivery_time')<p class="shp-err">{{ $message }}</p>@enderror
            </div>
        </div>

        <fieldset class="shp-sec">
            <legend class="shp-label">Payment mode</legend>
            <div class="shp-tiles is-two">
                @foreach($payments as $p)
                    <label class="shp-tile">
                        <input type="radio" name="payment_mode" value="{{ $p }}" required @checked(old('payment_mode', 'Prepaid') === $p)>
                        <span>{{ $p }}</span>
                    </label>
                @endforeach
            </div>
            @error('payment_mode')<p class="shp-err">{{ $message }}</p>@enderror
        </fieldset>

        <div class="shp-pay">
            <div>
                <strong>₦8,000</strong>
                <span>Expresslinecargo wallet</span>
            </div>
            <button type="submit" class="shp-btn" id="shpSubmit" @disabled(empty($carriers))>Create shipment</button>
        </div>
        <a href="{{ route('tracking.index') }}" class="shp-cancel">Cancel</a>
    </form>
</div>

<script>
(function () {
    var form = document.getElementById('shpForm');
    var weight = document.getElementById('shpWeight');
    var picks = document.querySelectorAll('#shpWeights input');
    var qty = document.getElementById('shpQty');
    var from = document.getElementById('shpFrom');
    var to = document.getElementById('shpTo');
    var submit = document.getElementById('shpSubmit');
    var label = submit.textContent;
    var locked = submit.disabled;

    picks.forEach(function (p) {
        p.addEventListener('change', function () { weight.value = p.value; });
    });
    weight.addEventListener('input', function () {
        picks.forEach(function (p) { p.checked = p.value === weight.value.trim(); });
    });

    form.querySelectorAll('[data-step]').forEach(function (b) {
        b.addEventListener('click', function () {
            qty.value = Math.max(1, (parseInt(qty.value, 10) || 1) + Number(b.dataset.step));
        });
    });

    function syncDates() {
        to.min = from.value;
        if (from.value && to.value && to.value < from.value) to.value = from.value;
    }
    from.addEventListener('change', syncDates);
    syncDates();

    form.addEventListener('submit', function (e) {
        if (submit.disabled) { e.preventDefault(); return; }
        submit.disabled = true;
        submit.textContent = 'Creating…';
    });
    window.addEventListener('pageshow', function () {
        submit.disabled = locked;
        submit.textContent = label;
    });
})();
</script>
@endsection