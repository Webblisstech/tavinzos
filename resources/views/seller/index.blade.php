@extends('layouts.app')

@section('title', __('My shop'))

@section('content')
@include('seller._style')
@php
    use App\Support\SellerMoney as Money;

    $svOpen  = old('_open');                       // the box that had a mistake in it
    $svKeep  = 100 - (float) $rules->fee_percent;
    $svDate  = fn ($t) => \Illuminate\Support\Carbon::parse($t)->format('j M, H:i');
    $svClose = new \Illuminate\Support\HtmlString('<button type="button" class="sv-x" data-close aria-label="' . e(__('Close')) . '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>');
@endphp

<div class="sv">
    @php $svFace = \App\Support\Shop::photo($seller); @endphp
    <div class="sv-h" style="display:flex;align-items:center;gap:13px">
        <span style="display:grid;place-items:center;overflow:hidden;width:52px;height:52px;flex:none;border-radius:50%;background:var(--peach);color:var(--brown);font-size:19px;font-weight:800">@if ($svFace)<img src="{{ $svFace }}" alt="" style="width:100%;height:100%;object-fit:cover">@else{{ mb_strtoupper(mb_substr($seller->shop_name, 0, 1)) }}@endif</span>
        <div style="flex:1;min-width:0"><h2 style="font-size:19px">{{ $seller->shop_name }}</h2><p style="margin-top:2px"><a href="{{ \App\Support\Shop::url($seller) }}" style="color:var(--accent);font-weight:700">{{ __('See your store page') }}</a></p></div>
        <button type="button" class="sv-alt" data-open="sv-store">{{ $svFace ? __('Edit store') : __('Add a picture') }}</button>
    </div>

    @if ($errors->any() && ! $svOpen)<div class="sv-no" role="alert">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

    @php $svNew = \App\Http\Controllers\SellerChatController::unreadFor($seller->user_id); @endphp
    <a href="{{ route('chats.index') }}" class="sv-tip" style="display:flex;align-items:center;justify-content:space-between;gap:14px;color:var(--brown);text-decoration:none">
        <span><b>{{ $svNew ? $svNew . ' ' . ($svNew === 1 ? __('chat has a new message') : __('chats have new messages')) : __('Messages from buyers') }}</b><br>{{ __('Keep every chat and payment here. Asking a buyer to use WhatsApp or any other app can close your shop.') }}</span>
        <span class="sv-go">{{ __('Open') }}</span>
    </a>

    {{-- ───────── Money ───────── --}}
    <section class="sv-money">
        <div>
            <p><b>{{ Money::format(max(0, $balance['ready'])) }}</b>{{ __('ready to withdraw') }}</p>
            <div class="sv-btns">
                <button type="button" class="sv-alt" data-open="sv-bank">{{ $seller->account_number ? __('Bank details') : __('Add bank details') }}</button>
                <button type="button" class="sv-go" data-open="sv-withdraw" @disabled($balance['ready'] < $rules->min_withdrawal || $balance['pending'] > 0 || ! $seller->account_number || $bankWait)>{{ __('Withdraw') }}</button>
            </div>
        </div>
        <dl>
            <div><dt>{{ __('Being held') }}</dt><dd>{{ Money::format($balance['waiting']) }}</dd></div>
            @if ($balance['disputed'] > 0)<div><dt>{{ __('Buyer reported a problem') }}</dt><dd>{{ Money::format($balance['disputed']) }}</dd></div>@endif
            @if ($balance['pending'] > 0)<div><dt>{{ __('On its way to your bank') }}</dt><dd>{{ Money::format($balance['pending']) }}</dd></div>@endif
            <div><dt>{{ __('Paid to you') }}</dt><dd>{{ Money::format($balance['paid']) }}</dd></div>
        </dl>
    </section>
    <p style="margin-top:9px;color:var(--muted)">
        @if ($bankWait){{ __('Your bank details changed, so withdrawals open again after') }} {{ $bankWait->format('j M, H:i') }}.
        @else{{ __('You keep') }} {{ rtrim(rtrim(number_format($svKeep, 2), '0'), '.') }}% {{ __('of each sale. Money is held for') }} {{ $rules->hold_days }} {{ $rules->hold_days == 1 ? __('day') : __('days') }}. {{ __('The smallest withdrawal is') }} {{ Money::format((float) $rules->min_withdrawal) }}.@endif
    </p>

    {{-- ───────── Products ───────── --}}
    <section class="sv-sec">
        <div class="sv-bar"><h3>{{ __('Products') }}</h3><button type="button" class="sv-go" data-open="sv-new">{{ __('Add a product') }}</button></div>
        @if ($products->isEmpty())
            <div class="sv-empty"><b>{{ __('No products yet') }}</b>{{ __('Add your first one. We check it, then buyers can see it.') }}</div>
        @else
            <ul class="sv-list">
                @foreach ($products as $p)
                    @php
                        $svUp   = $uploads[$p->id] ?? collect();
                        $svWait = $svUp->where('status', 'pending')->sum('quantity');
                        $svBad  = $svUp->where('status', 'refused')->first();
                        [$svTone, $svTag] = match (true) {
                            $p->review_status === 'pending' => ['is-wait', __('Being checked')],
                            $p->review_status === 'refused' => ['is-bad', __('Refused')],
                            ! $p->is_active                 => ['is-bad', __('Hidden by us')],
                            (bool) $p->seller_paused        => ['', __('Paused')],
                            $p->stock == 0                  => ['is-bad', __('Out of stock')],
                            default                         => ['is-ok', __('On sale')],
                        };
                    @endphp
                    <li>
                        <div class="sv-who">
                            <b>{{ $p->name }}</b>
                            <small>{{ Money::format((float) $p->price) }}, {{ number_format($p->stock) }} {{ __('in stock') }}, {{ number_format($p->sold) }} {{ __('sold') }}@if ($svWait), {{ number_format($svWait) }} {{ __('being checked') }}@endif</small>
                            @if ($p->review_status === 'refused')<small style="color:var(--bad)">{{ $p->review_note }} {{ __('Edit it to send it again.') }}</small>@endif
                            @if ($svBad && $p->review_status === 'approved')<small style="color:var(--bad)">{{ number_format($svBad->quantity) }} {{ __('refused on') }} {{ $svDate($svBad->created_at) }}: {{ $svBad->note }}</small>@endif
                        </div>
                        <span class="sv-tag {{ $svTone }}">{{ $svTag }}</span>
                        <div class="sv-btns">
                            <button type="button" class="sv-alt" data-open="sv-stock-{{ $p->id }}">{{ __('Add stock') }}</button>
                            <button type="button" class="sv-alt" data-open="sv-edit-{{ $p->id }}">{{ __('Edit') }}</button>
                            @if ($p->review_status === 'approved')
                                <form method="POST" action="{{ route('seller.products.pause', $p->id) }}">@csrf<button type="submit" class="sv-alt">{{ $p->seller_paused ? __('Sell again') : __('Pause') }}</button></form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- ───────── Sales ───────── --}}
    <section class="sv-sec">
        <div class="sv-bar"><h3>{{ __('Latest sales') }}</h3></div>
        @if ($sales->isEmpty())
            <div class="sv-empty"><b>{{ __('No sales yet') }}</b>{{ __('Each sale shows here with what you earned.') }}</div>
        @else
            <ul class="sv-list">
                @foreach ($sales as $s)
                    @php
                        $svFree = \Illuminate\Support\Carbon::parse($s->release_at)->isPast();
                        [$svTone, $svTag] = match (true) {
                            $s->status === 'refunded' => ['is-bad', __('Refunded')],
                            $s->status === 'disputed' => ['is-bad', __('Problem reported')],
                            $svFree                   => ['is-ok', __('Yours')],
                            default                   => ['is-wait', __('Held until') . ' ' . $svDate($s->release_at)],
                        };
                    @endphp
                    <li><div class="sv-who"><b>{{ $s->product_name }}</b><small>{{ $s->quantity }} {{ __('sold on') }} {{ $svDate($s->created_at) }}, <a href="{{ route('chats.order', $s->log_order_id) }}" style="color:var(--accent);font-weight:700">{{ __('message the buyer') }}</a></small></div>
                        <span class="sv-tag {{ $svTone }}">{{ $svTag }}</span>
                        <div class="sv-sum">{{ Money::format((float) $s->net) }}<small>{{ __('of') }} {{ Money::format((float) $s->gross) }}</small></div></li>
                @endforeach
            </ul>
        @endif
    </section>

    @if ($payouts->isNotEmpty())
        <section class="sv-sec">
            <div class="sv-bar"><h3>{{ __('Withdrawals') }}</h3></div>
            <ul class="sv-list">
                @foreach ($payouts as $w)
                    <li><div class="sv-who"><b>{{ Money::format((float) $w->amount) }}</b><small>{{ $w->bank_name }}, {{ __('ending') }} {{ substr($w->account_number, -4) }}, {{ $svDate($w->created_at) }}</small>@if ($w->note)<small>{{ $w->note }}</small>@endif</div>
                        <span class="sv-tag {{ ['paid' => 'is-ok', 'refused' => 'is-bad'][$w->status] ?? 'is-wait' }}">{{ ['paid' => __('Paid'), 'refused' => __('Refused')][$w->status] ?? __('Waiting') }}</span></li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- ───────── New product, and one edit box for each product ───────── --}}
    @foreach (collect([null])->concat($products) as $p)
        @php
            $svId = $p ? 'sv-edit-' . $p->id : 'sv-new';
            $v = fn ($key, $now) => $svOpen === $svId ? old($key, $now) : $now;
            $svBulk = $v('bulk', json_decode($p->bulk_prices ?? '[]', true)) ?: [];
        @endphp
        <dialog class="sv-dlg" id="{{ $svId }}" aria-labelledby="{{ $svId }}-h">
            <header><h3 id="{{ $svId }}-h">{{ $p ? __('Edit product') : __('Add a product') }}</h3>{{ $svClose }}</header>
            <form method="POST" action="{{ $p ? route('seller.products.update', $p->id) : route('seller.products.store') }}" enctype="multipart/form-data" data-once>
                @csrf<input type="hidden" name="_open" value="{{ $svId }}">
                <div class="sv-body">
                    @if ($svOpen === $svId && $errors->any())<div class="sv-no" role="alert">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
                    <div class="sv-form">
                        <label class="sv-f"><span>{{ __('What is it?') }}</span><select name="kind"><option value="account" @selected($v('kind', $p->kind ?? 'account') === 'account')>{{ __('Accounts I created') }}</option><option value="code" @selected($v('kind', $p->kind ?? 'account') === 'code')>{{ __('Codes or licences') }}</option></select></label>
                        <label class="sv-f"><span>{{ __('Category') }}</span><select name="log_category_id" required><option value="">{{ __('Choose one') }}</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected($v('log_category_id', $p->log_category_id ?? '') == $c->id)>{{ $c->name }}</option>@endforeach</select></label>
                        <label class="sv-f w"><span>{{ __('Name') }}</span><input name="name" value="{{ $v('name', $p->name ?? '') }}" maxlength="191" required></label>
                        <label class="sv-f"><span>{{ __('Price for one') }}</span><input name="price" type="number" inputmode="decimal" step="0.01" min="1" value="{{ $v('price', $p->price ?? '') }}" data-price data-keep="{{ $svKeep }}" required><small data-earn>&nbsp;</small></label>
                        <label class="sv-f"><span>{{ __('Most in one order') }}</span><input name="max_per_order" type="number" inputmode="numeric" min="1" max="500" value="{{ $v('max_per_order', $p->max_per_order ?? 50) }}" required></label>
                        <details class="w" @if ($svBulk) open @endif><summary>{{ __('Cheaper price for bigger orders') }}</summary>
                            @foreach (range(0, 2) as $n)
                                <div class="sv-lv"><input name="bulk[{{ $n }}][min]" type="number" inputmode="numeric" min="2" value="{{ $svBulk[$n]['min'] ?? '' }}" aria-label="{{ __('Quantity') }}">{{ __('or more, at') }}<input name="bulk[{{ $n }}][price]" type="number" inputmode="decimal" step="0.01" min="0" value="{{ $svBulk[$n]['price'] ?? '' }}" aria-label="{{ __('Price for each') }}">{{ __('each') }}</div>
                            @endforeach
                        </details>
                        <label class="sv-f w"><span>{{ __('Describe it and how to use it') }}</span><textarea name="instructions" rows="4" minlength="10" maxlength="4000" required>{{ $v('instructions', $p->instructions ?? '') }}</textarea><small>{{ __('Buyers read this before they pay. Say exactly what they get.') }}</small></label>
                        <label class="sv-f"><span>{{ __('Country') }} <i>{{ __('optional') }}</i></span><input name="country" value="{{ $v('country', $p->country ?? '') }}" maxlength="60"></label>
                        <label class="sv-f"><span>{{ $p && $p->image ? __('Change picture') : __('Picture') }} <i>{{ __('optional') }}</i></span><input type="file" name="image" accept="image/png,image/jpeg,image/webp"></label>
                        @unless ($p) @include('seller._stock') @endunless
                        @if ($p && $p->review_status === 'approved')<p class="w" style="color:var(--muted)">{{ __('You can change prices any time. Changing anything else takes the product off sale until we check it again.') }}</p>@endif
                    </div>
                </div>
                <footer><button type="submit" class="sv-go">{{ $p ? __('Save changes') : __('Send for checking') }}</button></footer>
            </form>
        </dialog>
    @endforeach

    @foreach ($products as $p)
        @php $svId = 'sv-stock-' . $p->id; $v = fn ($key, $now) => $svOpen === $svId ? old($key, $now) : $now; @endphp
        <dialog class="sv-dlg" id="{{ $svId }}" aria-labelledby="{{ $svId }}-h">
            <header><h3 id="{{ $svId }}-h">{{ __('Add stock to') }} {{ $p->name }}</h3>{{ $svClose }}</header>
            <form method="POST" action="{{ route('seller.products.stock', $p->id) }}" enctype="multipart/form-data" data-once>
                @csrf<input type="hidden" name="_open" value="{{ $svId }}">
                <div class="sv-body">
                    @if ($svOpen === $svId && $errors->any())<div class="sv-no" role="alert">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
                    <div class="sv-form">@include('seller._stock')</div>
                </div>
                <footer><button type="submit" class="sv-go">{{ __('Send for checking') }}</button></footer>
            </form>
        </dialog>
    @endforeach

    {{-- ───────── Store page: picture and short text ───────── --}}
    <dialog class="sv-dlg" id="sv-store" aria-labelledby="sv-store-h" style="max-width:440px">
        <header><h3 id="sv-store-h">{{ __('Your store page') }}</h3>{{ $svClose }}</header>
        <form method="POST" action="{{ route('shop.profile') }}" enctype="multipart/form-data" data-once>
            @csrf<input type="hidden" name="_open" value="sv-store">
            <div class="sv-body">
                @if ($svOpen === 'sv-store' && $errors->any())<div class="sv-no" role="alert">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
                <div class="sv-form">
                    <label class="sv-f w"><span>{{ __('Picture or logo') }} <i>{{ __('optional') }}</i></span><input type="file" name="photo" accept="image/png,image/jpeg,image/webp"><small>{{ __('A square picture looks best. No phone numbers or other apps in it.') }}</small></label>
                    @if ($svFace)<label class="sv-tick w"><input type="checkbox" name="remove" value="1"><span>{{ __('Remove the picture I have now') }}</span></label>@endif
                    <label class="sv-f w"><span>{{ __('About your store') }} <i>{{ __('optional') }}</i></span><textarea name="bio" rows="3" maxlength="300">{{ $svOpen === 'sv-store' ? old('bio') : $seller->bio }}</textarea><small>{{ __('Buyers see this. Say what you sell and how fast you reply.') }}</small></label>
                </div>
            </div>
            <footer><button type="submit" class="sv-go">{{ __('Save') }}</button></footer>
        </form>
    </dialog>

    @foreach (['sv-bank', 'sv-withdraw'] as $svId)
        @php $v = fn ($key, $now) => $svOpen === $svId ? old($key, $now) : $now; @endphp
        <dialog class="sv-dlg" id="{{ $svId }}" aria-labelledby="{{ $svId }}-h">
            <header><h3 id="{{ $svId }}-h">{{ $svId === 'sv-bank' ? __('Bank details') : __('Withdraw to your bank') }}</h3>{{ $svClose }}</header>
            <form method="POST" action="{{ $svId === 'sv-bank' ? route('seller.bank') : route('seller.withdraw') }}" data-once>
                @csrf<input type="hidden" name="_open" value="{{ $svId }}">
                <div class="sv-body">
                    @if ($svOpen === $svId && $errors->any())<div class="sv-no" role="alert">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
                    <div class="sv-form">
                        @if ($svId === 'sv-bank')
                            <label class="sv-f w"><span>{{ __('Bank') }}</span><input name="bank_name" value="{{ $v('bank_name', $seller->bank_name) }}" required></label>
                            <label class="sv-f"><span>{{ __('Account number') }}</span><input name="account_number" inputmode="numeric" pattern="[0-9]{6,20}" value="{{ $v('account_number', $seller->account_number) }}" required></label>
                            <label class="sv-f"><span>{{ __('Account name') }}</span><input name="account_name" value="{{ $v('account_name', $seller->account_name ?? $seller->full_name) }}" required></label>
                            @if ($seller->account_number)<p class="w" style="color:var(--muted)">{{ __('If you change these, withdrawals pause for 24 hours. This protects you if someone gets into your account.') }}</p>@endif
                        @else
                            <label class="sv-f w"><span>{{ __('Amount') }}</span><input name="amount" type="number" inputmode="decimal" step="0.01" min="{{ $rules->min_withdrawal }}" max="{{ max(0, $balance['ready']) }}" value="{{ $v('amount', max(0, $balance['ready'])) }}" required></label>
                            <p class="w" style="color:var(--muted)">{{ __('It goes to') }} {{ $seller->bank_name }}, {{ $seller->account_number }}, {{ $seller->account_name }}.</p>
                        @endif
                    </div>
                </div>
                <footer><button type="submit" class="sv-go">{{ $svId === 'sv-bank' ? __('Save bank details') : __('Request withdrawal') }}</button></footer>
            </form>
        </dialog>
    @endforeach
</div>
@include('chats._rule')
@endsection

@push('scripts')
<script>
(function () {
    var again = {{ \Illuminate\Support\Js::from($errors->any() ? old('_open') : (request('edit') === 'store' ? 'sv-store' : null)) }}, earn = {{ \Illuminate\Support\Js::from(__('You earn')) }};
    document.addEventListener('click', function (e) {
        var o = e.target.closest('[data-open]'), d = e.target.closest('.sv-dlg');
        if (o) document.getElementById(o.dataset.open).showModal();
        else if (d && e.target.closest('[data-close]')) d.close();
    });
    document.querySelectorAll('form[data-once]').forEach(function (f) { f.addEventListener('submit', function () { f.querySelector('footer [type=submit]').disabled = true; }); });
    window.addEventListener('pageshow', function (e) { if (e.persisted) location.reload(); });
    document.querySelectorAll('[data-price]').forEach(function (i) {
        function show() { var n = parseFloat(i.value); i.parentNode.querySelector('[data-earn]').textContent = n > 0 ? earn + ' ' + (n * i.dataset.keep / 100).toLocaleString('en-US', { maximumFractionDigits: 2 }) : '\u00a0'; }
        i.addEventListener('input', show); show();
    });
    var box = again && document.getElementById(again); if (box) box.showModal();
})();
</script>
@endpush