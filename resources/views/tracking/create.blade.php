{{-- resources/views/tracking/create.blade.php --}}
@extends('layouts.app')

@section('title', 'New shipment')

@section('content')
@php
    $modes = [
        'Road' => '<path d="M2 6.5A1.5 1.5 0 0 1 3.5 5H14v11H2z" fill="#e0912f"/><path d="M15 8.5h3.6L22 12v4h-7z" fill="#f3b864"/><circle cx="6.5" cy="17" r="2.5" fill="#9a5a14"/><circle cx="17.5" cy="17" r="2.5" fill="#9a5a14"/>',
        'Air'  => '<path d="M21.5 2.5c-1-1-2.8-.8-3.9.3L14 6.4 4.5 4 3 5.5l7.7 4.2-3.6 3.6-2.8-.4L3 14.2l3.7 2.1L8.8 21l1.3-1.3-.4-2.8 3.6-3.6L17.5 21l1.5-1.5L16.6 10l3.6-3.6c1.1-1.1 2.3-2.9 1.3-3.9z" fill="#6d45d9"/>',
        'Sea'  => '<path d="M7 4h4v5H7zM12 6h4v3h-4z" fill="#8fb4f7"/><path d="M2.5 10.5h19L18.5 18h-13z" fill="#3b6fe0"/><path d="M2 20.5c1.7 0 1.7-1 3.3-1s1.7 1 3.4 1 1.6-1 3.3-1 1.7 1 3.3 1 1.7-1 3.4-1 1.6 1 3.3 1" fill="none" stroke="#3b6fe0" stroke-width="1.6" stroke-linecap="round"/>',
    ];

    $payments = ['Prepaid', 'Cash on delivery'];
    $weights  = ['0.5', '1', '2', '5', '10', '20'];
    $carrierCount = count($carriers ?? []);

    $icons = [
        'user'  => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20.5a7.5 7.5 0 0 1 15 0"/>',
        'mail'  => '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="m4 7.5 8 5.5 8-5.5"/>',
        'phone' => '<rect x="7" y="2.5" width="10" height="19" rx="2.5"/><path d="M11 18.5h2"/>',
        'home'  => '<path d="m3.5 11 8.5-7 8.5 7M6 9.5V20h12V9.5"/>',
        'pin'   => '<path d="M12 21.5s7-6.3 7-11.5a7 7 0 0 0-14 0c0 5.2 7 11.5 7 11.5z"/><circle cx="12" cy="10" r="2.5"/>',
    ];

    // name, label, icon, type, autocomplete
    $people = [
        'Sender' => [
            ['sender_name', 'Full name', 'user', 'text', 'name'],
            ['sender_email', 'Email address', 'mail', 'email', 'email'],
            ['sender_contact', 'Phone number', 'phone', 'tel', 'tel'],
            ['sender_address', 'Street address', 'home', 'text', 'street-address'],
            ['dispatch_location', 'Dispatch city', 'pin', 'text', 'off'],
        ],
        'Receiver' => [
            ['receiver_name', 'Full name', 'user', 'text', 'off'],
            ['receiver_email', 'Email address', 'mail', 'email', 'off'],
            ['receiver_contact', 'Phone number', 'phone', 'tel', 'off'],
            ['receiver_address', 'Street address', 'home', 'text', 'off'],
            ['destination', 'Destination city', 'pin', 'text', 'off'],
        ],
    ];
@endphp

<style>
    /* Hide layout heading and flash on this page */
    .app-page > .app-heading, .app-page > .app-flash { display: none; }

    .shn {
        --shn-gold: #e0912f;
        container: shn / inline-size;
        width: 100%;
        max-width: 1040px;
        margin: 0 auto;
        color: var(--ink);
        font-size: 12.5px;
        line-height: 1.4;
    }
    .dark .shn { color-scheme: dark; }
    .shn *, .shn *::before, .shn *::after { box-sizing: border-box; }
    .shn a { color: inherit; text-decoration: none; }

    /* Header and messages */
    .shn-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 14px;
    }
    .shn-head h1 { margin: 0; font-size: 16px; font-weight: 700; line-height: 1.25; letter-spacing: -0.015em; }
    .shn-head span {
        flex: none;
        padding: 4px 10px;
        border-radius: 999px;
        background: rgba(224, 145, 47, .14);
        font-size: 11px;
        font-weight: 600;
    }
    .shn-flash {
        margin-bottom: 12px;
        padding: 11px 14px;
        border: 1px solid var(--accent);
        border-radius: 14px;
        background: var(--surface);
        color: var(--accent);
        font-size: 12px;
        font-weight: 600;
    }
    .shn-err { margin: 5px 0 0; color: var(--accent); font-size: 11.5px; font-weight: 600; }
    .shn-hint { margin: 0; color: var(--muted); font-size: 11.5px; }

    /* Layout */
    .shn-form, .shn-main { display: grid; gap: 12px; min-width: 0; margin: 0; }
    .shn-main { grid-template-columns: minmax(0, 1fr); }
    .shn-card {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        align-content: start;
        gap: 10px;
        min-width: 0;
        margin: 0;
        padding: 16px;
        border: 1px solid var(--line);
        border-radius: 16px;
        background: var(--surface);
    }
    .shn-group {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 8px;
        min-width: 0;
        margin: 0;
        padding: 0;
        border: 0;
    }
    .shn-title { margin: 0 0 2px; color: var(--ink); font-size: 13.5px; font-weight: 700; line-height: 1.3; letter-spacing: -0.01em; }
    .shn-sub { color: var(--muted); font-size: 11.5px; font-weight: 500; }

    /* Fields: the label sits in the middle, then moves up when you type */
    .shn-field {
        display: flex;
        align-items: center;
        gap: 11px;
        min-width: 0;
        min-height: 52px;
        padding: 7px 12px;
        border: 1px solid var(--line);
        border-radius: 13px;
        background: var(--bg);
        cursor: text;
        transition: border-color .15s, background .15s;
    }
    .shn-field:focus-within { border-color: var(--shn-gold); background: var(--surface); }
    .shn-field:focus-within > svg { color: var(--shn-gold); }
    .shn-field.is-bad { border-color: var(--accent); }
    .shn-field > svg { flex: none; width: 17px; height: 17px; color: var(--muted); }
    .shn-in { flex: 1; min-width: 0; }
    .shn-in label, .shn-in small { display: block; color: var(--muted); font-size: 11px; font-weight: 500; line-height: 1.3; }
    .shn-in input, .shn-in select, .shn-in textarea {
        display: block;
        width: 100%;
        min-width: 0;
        min-height: 20px;
        margin: 1px 0 0;
        padding: 0;
        border: 0;
        border-radius: 0;
        outline: 0;
        box-shadow: none;
        background: transparent;
        color: var(--ink);
        font: inherit;
        font-size: 13px;
        font-weight: 500;
        line-height: 1.5;
        -webkit-appearance: none;
        appearance: none;
    }
    /* The box itself shows focus, so switch off the site's outline on the input */
    .shn .shn-in input:focus, .shn .shn-in select:focus, .shn .shn-in textarea:focus {
        border: 0 !important;
        outline: 0 !important;
        box-shadow: none !important;
    }
    .shn-in input:-webkit-autofill { -webkit-text-fill-color: var(--ink); transition: background-color 99999s; }
    .shn-in label { width: fit-content; transform-origin: left center; transition: transform .15s; }
    .shn-in:has(input:placeholder-shown:not(:focus)) label { transform: translateY(10.5px) scale(1.18); }
    .shn-in select option { background: var(--surface); color: var(--ink); }
    .shn-in textarea { min-height: 62px; resize: vertical; }
    .shn-in ::placeholder { color: var(--muted); opacity: .75; }
    .shn-in input::-webkit-date-and-time-value { text-align: left; }
    .shn-in input[type="number"] { -moz-appearance: textfield; appearance: textfield; }
    .shn-in input::-webkit-inner-spin-button, .shn-in input::-webkit-outer-spin-button { margin: 0; -webkit-appearance: none; }
    .shn-unit { flex: none; color: var(--muted); font-size: 12px; }

    /* Rows of fields */
    .shn-two { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .shn-two > .is-full { grid-column: 1 / -1; }

    /* Quantity buttons */
    .shn-step { padding-right: 8px; }
    .shn-step button {
        flex: none;
        width: 34px;
        height: 34px;
        padding: 0;
        border: 1px solid var(--line);
        border-radius: 10px;
        background: var(--surface);
        color: var(--ink);
        font: inherit;
        font-size: 15px;
        font-weight: 600;
        cursor: pointer;
    }
    .shn-step button + button { margin-left: -5px; }
    .shn-step button:focus-visible { outline: 2px solid var(--shn-gold); outline-offset: 1px; }

    /* Choices */
    .shn-tiles { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; }
    .shn-tiles.is-two { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .shn-tile { position: relative; display: block; min-width: 0; cursor: pointer; }
    .shn-tile input, .shn-photo input {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        margin: 0;
        opacity: 0;
        cursor: pointer;
    }
    .shn-tile > span {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        height: 100%;
        min-height: 42px;
        padding: 8px 6px;
        border: 1px solid var(--line);
        border-radius: 12px;
        background: var(--bg);
        font-size: 12px;
        font-weight: 600;
        line-height: 1.25;
        text-align: center;
        overflow-wrap: anywhere;
        transition: border-color .15s, background .15s;
    }
    .shn-tile svg { flex: none; width: 24px; height: 24px; }
    .shn-tile.is-mode > span { flex-direction: column; gap: 5px; min-height: 70px; }
    .shn-tile:hover > span { border-color: rgba(224, 145, 47, .55); }
    .shn-tile input:checked + span {
        border-color: var(--shn-gold);
        background: rgba(224, 145, 47, .13);
        box-shadow: inset 0 0 0 1px var(--shn-gold);
    }
    .shn-tile input:focus-visible + span { outline: 2px solid var(--shn-gold); outline-offset: 2px; }

    /* Photo */
    .shn-photo {
        position: relative;
        display: flex;
        align-items: center;
        gap: 12px;
        min-height: 60px;
        padding: 10px 12px;
        border: 1.5px dashed var(--line);
        border-radius: 13px;
        background: var(--bg);
        transition: border-color .15s;
    }
    .shn-photo:hover, .shn-photo:focus-within { border-color: var(--shn-gold); }
    .shn-photo.is-bad { border-color: var(--accent); }
    .shn-photo > span { display: grid; flex: none; place-items: center; width: 36px; height: 36px; border-radius: 11px; background: rgba(224, 145, 47, .14); color: var(--shn-gold); }
    .shn-photo svg { width: 18px; height: 18px; }
    .shn-photo div { min-width: 0; }
    .shn-photo strong { display: block; font-size: 12.5px; font-weight: 600; overflow-wrap: anywhere; }
    .shn-photo small { color: var(--muted); font-size: 11.5px; }

    /* Price and submit */
    .shn-pay { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
    .shn-pay strong { display: block; font-size: 17px; font-weight: 700; line-height: 1.25; letter-spacing: -0.015em; }
    .shn-pay span { color: var(--muted); font-size: 11.5px; }
    .shn-btn {
        flex: none;
        min-height: 44px;
        padding: 0 18px;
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
    .shn-btn:hover { filter: brightness(1.08); }
    .shn-btn:focus-visible, .shn .shn-cancel:focus-visible { outline: 2px solid var(--shn-gold); outline-offset: 2px; }
    .shn-btn:disabled { opacity: .5; filter: none; cursor: default; }
    .shn .shn-cancel { display: block; padding: 12px; border-radius: 12px; color: var(--muted); font-size: 12px; font-weight: 600; text-align: center; }
    .shn .shn-cancel:hover { color: var(--ink); }

    /* Very narrow phones */
    @container shn (max-width: 310px) {
        .shn-two { grid-template-columns: minmax(0, 1fr); }
        .shn-pay { flex-direction: column; align-items: stretch; }
    }

    /* Tablet: sender and receiver side by side */
    @container shn (min-width: 600px) {
        .shn-people { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .shn-card { padding: 18px; }
        .shn-weights { grid-template-columns: repeat(6, minmax(0, 1fr)); }
        .shn-tile.is-mode > span { flex-direction: row; gap: 10px; min-height: 54px; }
        .shn-two.is-dates { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .shn-two.is-dates > .is-full { grid-column: auto; }
    }

    /* Desktop: price and button stay in view beside the form */
    @container shn (min-width: 820px) {
        .shn-form { grid-template-columns: minmax(0, 1fr) 240px; align-items: start; gap: 16px; }
        .shn-side { position: sticky; top: 16px; }
        .shn-pay { flex-direction: column; align-items: stretch; gap: 14px; }
        .shn-pay strong { font-size: 20px; }
    }

    /* The desktop layout already shows the page title */
    @media (min-width: 1024px) { .shn-head { display: none; } }
    @media (prefers-reduced-motion: reduce) { .shn * { transition: none !important; } }
</style>

<div class="shn">
    <header class="shn-head">
        <h1>New shipment</h1>
        <span>₦8,000 each</span>
    </header>

    @if(session('status'))
        <div class="shn-flash" role="alert">{{ session('status') }}</div>
    @elseif($errors->any())
        <div class="shn-flash" role="alert">Some details need fixing. Check the fields marked in red.</div>
    @endif

    <form method="POST" action="{{ route('tracking.store') }}" class="shn-form" id="shpForm" enctype="multipart/form-data">
        @csrf

        <div class="shn-main">
            {{-- Ship by --}}
            <div class="shn-card" role="group" aria-label="Ship by">
                <h2 class="shn-title">Ship by</h2>
                <div class="shn-tiles">
                    @foreach($modes as $mode => $art)
                        <label class="shn-tile is-mode">
                            <input type="radio" name="shipment_mode" value="{{ $mode }}" required @checked(old('shipment_mode', 'Road') === $mode)>
                            <span><svg viewBox="0 0 24 24" aria-hidden="true">{!! $art !!}</svg>{{ $mode }}</span>
                        </label>
                    @endforeach
                </div>
                @error('shipment_mode')<p class="shn-err">{{ $message }}</p>@enderror
            </div>

            {{-- Sender and receiver --}}
            <div class="shn-main shn-people">
                @foreach($people as $who => $fields)
                    <div class="shn-card" role="group" aria-label="{{ $who }}">
                        <h2 class="shn-title">{{ $who }}</h2>
                        @foreach($fields as [$name, $label, $icon, $type, $auto])
                            <div>
                                <div class="shn-field @error($name) is-bad @enderror">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons[$icon] !!}</svg>
                                    <div class="shn-in">
                                        <label for="shp_{{ $name }}">{{ $label }}</label>
                                        <input type="{{ $type }}" name="{{ $name }}" id="shp_{{ $name }}" value="{{ old($name) }}" autocomplete="{{ $auto }}" placeholder=" " required>
                                    </div>
                                </div>
                                @error($name)<p class="shn-err">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>

            {{-- Carrier --}}
            <div class="shn-card" role="group" aria-label="Carrier">
                <h2 class="shn-title">Carrier</h2>
                @if($carrierCount === 0)
                    <p class="shn-hint">Carriers could not be loaded. Refresh the page to try again.</p>
                @elseif($carrierCount <= 9)
                    <div class="shn-tiles">
                        @foreach($carriers as $c)
                            <label class="shn-tile">
                                <input type="radio" name="carrier_key" value="{{ $c['key'] }}" required @checked(old('carrier_key') == $c['key'])>
                                <span>{{ $c['name'] }}</span>
                            </label>
                        @endforeach
                    </div>
                @else
                    <div class="shn-field @error('carrier_key') is-bad @enderror">
                        <div class="shn-in">
                            <select name="carrier_key" required aria-label="Carrier">
                                <option value="">Select carrier</option>
                                @foreach($carriers as $c)
                                    <option value="{{ $c['key'] }}" @selected(old('carrier_key') == $c['key'])>{{ $c['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </div>
                @endif
                @error('carrier_key')<p class="shn-err">{{ $message }}</p>@enderror
            </div>

            {{-- Package --}}
            <section class="shn-card">
                <h2 class="shn-title">Package</h2>

                <div class="shn-group" role="group" aria-label="How heavy is it?">
                    <span class="shn-sub">How heavy is it?</span>
                    <div class="shn-tiles shn-weights" id="shpWeights">
                        @foreach($weights as $w)
                            <label class="shn-tile">
                                {{-- Points at a form that doesn't exist, so only the typed weight is submitted --}}
                                <input type="radio" form="shpNone" name="weight_pick" value="{{ $w }}" @checked((string) old('weight', '1') === $w)>
                                <span>{{ $w }} kg</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="shn-two">
                    <div>
                        <div class="shn-field @error('weight') is-bad @enderror">
                            <div class="shn-in">
                                <label for="shpWeight">Weight</label>
                                <input name="weight" id="shpWeight" value="{{ old('weight', '1') }}" inputmode="decimal" autocomplete="off" placeholder=" " required>
                            </div>
                            <span class="shn-unit">kg</span>
                        </div>
                        @error('weight')<p class="shn-err">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <div class="shn-field shn-step @error('quantity') is-bad @enderror">
                            <div class="shn-in">
                                <label for="shpQty">Quantity</label>
                                <input type="number" name="quantity" id="shpQty" value="{{ old('quantity', 1) }}" min="1" step="1" inputmode="numeric" required>
                            </div>
                            <button type="button" data-step="-1" aria-label="Remove one">&minus;</button>
                            <button type="button" data-step="1" aria-label="Add one">+</button>
                        </div>
                        @error('quantity')<p class="shn-err">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <div class="shn-field @error('package_description') is-bad @enderror">
                        <div class="shn-in">
                            <label for="shpDesc">What's inside?</label>
                            <textarea name="package_description" id="shpDesc" rows="3" maxlength="500" placeholder="Describe the package" required>{{ old('package_description') }}</textarea>
                        </div>
                    </div>
                    @error('package_description')<p class="shn-err">{{ $message }}</p>@enderror
                </div>

                <div>
                    <div class="shn-photo @error('image') is-bad @enderror">
                        <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="4"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg></span>
                        <div>
                            <strong id="shpImageName" aria-live="polite">Add a package photo</strong>
                            <small>Optional. JPG or PNG, max 7 MB</small>
                        </div>
                        <input type="file" name="image" id="shpImage" accept="image/jpeg,image/png" aria-label="Package photo, optional">
                    </div>
                    @error('image')<p class="shn-err">{{ $message }}</p>@enderror
                </div>
            </section>

            {{-- Schedule --}}
            <section class="shn-card">
                <h2 class="shn-title">Schedule</h2>
                <div class="shn-two is-dates">
                    <div>
                        <div class="shn-field @error('dispatch_date') is-bad @enderror">
                            <div class="shn-in">
                                <label for="shpFrom">Dispatch date</label>
                                <input type="date" name="dispatch_date" id="shpFrom" value="{{ old('dispatch_date', now()->toDateString()) }}" required>
                            </div>
                        </div>
                        @error('dispatch_date')<p class="shn-err">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <div class="shn-field @error('estimated_delivery_date') is-bad @enderror">
                            <div class="shn-in">
                                <label for="shpTo">Delivery date</label>
                                <input type="date" name="estimated_delivery_date" id="shpTo" value="{{ old('estimated_delivery_date', now()->addDays(3)->toDateString()) }}" required>
                            </div>
                        </div>
                        @error('estimated_delivery_date')<p class="shn-err">{{ $message }}</p>@enderror
                    </div>
                    <div class="is-full">
                        <div class="shn-field @error('delivery_time') is-bad @enderror">
                            <div class="shn-in">
                                <label for="shpTime">Delivery time</label>
                                <input type="time" name="delivery_time" id="shpTime" value="{{ old('delivery_time', '17:00') }}" required>
                            </div>
                        </div>
                        @error('delivery_time')<p class="shn-err">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>

            {{-- Payment --}}
            <div class="shn-card" role="group" aria-label="Payment mode">
                <h2 class="shn-title">Payment mode</h2>
                <div class="shn-tiles is-two">
                    @foreach($payments as $p)
                        <label class="shn-tile">
                            <input type="radio" name="payment_mode" value="{{ $p }}" required @checked(old('payment_mode', 'Prepaid') === $p)>
                            <span>{{ $p }}</span>
                        </label>
                    @endforeach
                </div>
                @error('payment_mode')<p class="shn-err">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="shn-side">
            <div class="shn-card">
                <div class="shn-pay">
                    <div>
                        <strong>₦8,000</strong>
                        <span>Expresslinecargo wallet</span>
                    </div>
                    <button type="submit" class="shn-btn" id="shpSubmit" @disabled($carrierCount === 0)>Create shipment</button>
                </div>
            </div>
            <a href="{{ route('tracking.index') }}" class="shn-cancel">Cancel</a>
        </div>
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
    var image = document.getElementById('shpImage');
    var imageName = document.getElementById('shpImageName');
    var submit = document.getElementById('shpSubmit');
    var label = submit.textContent;
    var imageLabel = imageName.textContent;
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

    // Tapping anywhere in a field focuses it
    form.querySelectorAll('.shn-field').forEach(function (f) {
        f.addEventListener('click', function (e) {
            if (e.target.closest('input, select, textarea, button, label')) return;
            f.querySelector('input, select, textarea').focus();
        });
    });

    // Show the chosen photo's name
    function syncImage() {
        imageName.textContent = image.files.length ? image.files[0].name : imageLabel;
    }
    image.addEventListener('change', syncImage);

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
        syncImage();
    });
})();
</script>
@endsection