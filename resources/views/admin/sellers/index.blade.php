@extends('layouts.admin')

@section('title', __('Sellers'))

@php
    use App\Support\SellerMoney as Money;

    $seWhen = fn ($t) => \Illuminate\Support\Carbon::parse($t)->diffForHumans();
    $seTabs = ['check' => __('To check'), 'chats' => __('Chats'), 'reports' => __('Reports'), 'payouts' => __('Payouts'), 'sellers' => __('All sellers'), 'reviews' => __('Reviews'), 'rules' => __('Rules')];
@endphp

@section('header')
    <div class="se-h"><h2>{{ __('Sellers') }}</h2><p>{{ __('Nothing a user sends goes on sale until you approve it here.') }}</p></div>
@endsection

@push('head')
<style>
.se-h h2{margin:0;font-size:26px;font-weight:800;letter-spacing:-.04em;line-height:1.2}.se-h p{margin:3px 0 0;font-size:13.5px;color:var(--ad-m)}
.se{color:var(--ad-i);font-size:13.5px;line-height:1.5}.se *{box-sizing:border-box}.se :is(p,h3,ul,dl,dd){margin:0}.se ul{padding:0;list-style:none}.se a{color:inherit}
.se :is(a,button,input,textarea,summary):focus-visible{outline:2px solid var(--ad-o);outline-offset:2px}
.se-tabs{display:flex;width:fit-content;max-width:100%;padding:4px;border-radius:99px;background:var(--ad-f);overflow-x:auto;scrollbar-width:none}
.se-tabs a{display:flex;align-items:center;gap:7px;flex:none;min-height:38px;padding:0 16px;border-radius:99px;color:var(--ad-m);font-weight:600;text-decoration:none;outline-offset:-2px!important}.se-tabs a[aria-current]{background:var(--ad-s);color:var(--ad-i);font-weight:700;box-shadow:0 1px 3px rgba(20,10,5,.14)}
.se-tabs b{min-width:22px;padding:1px 7px;border-radius:99px;background:#d24417;color:#fff;font-size:12px;text-align:center}
.se h3{margin:26px 0 10px;font-size:16px;font-weight:800;letter-spacing:-.025em}
.se-list{border:1px solid var(--ad-l);border-radius:22px;background:var(--ad-s);overflow:hidden}.se-list>li{padding:18px 20px}.se-list>li+li{border-top:1px solid var(--ad-l)}
.se-top{display:flex;flex-wrap:wrap;align-items:flex-start;justify-content:space-between;gap:6px 16px}.se-top>div{flex:1 1 240px;min-width:0}.se-top b{font-size:14.5px;font-weight:700;overflow-wrap:anywhere}.se-top small,.se-dim{display:block;color:var(--ad-m);font-size:13px;overflow-wrap:anywhere}
.se-say{margin-top:10px!important;padding:12px 15px;border-radius:14px;background:var(--ad-f);white-space:pre-line;overflow-wrap:anywhere;max-height:220px;overflow-y:auto}
.se-act{display:flex;flex-wrap:wrap;gap:8px;margin:14px 0 0}
.se input:not([type=hidden]){height:44px;min-width:0;margin:0;padding:0 15px;border:1px solid transparent;border-radius:99px;background:var(--ad-f);color:var(--ad-i);font-size:14px;box-shadow:none}.se-act input:not([type=hidden]){flex:1 1 220px}.se input:focus{border-color:var(--ad-o)!important;background:var(--ad-s)}
.se button{min-height:44px;padding:0 18px;border:1px solid var(--ad-l);border-radius:99px;background:var(--ad-s);color:var(--ad-i);font-size:13.5px;font-weight:700;cursor:pointer}.se button:hover{background:var(--ad-f)}
.se button.is-go{border-color:transparent;background:#d24417;color:#fff}.se button.is-go:hover{background:#b5390f}.se button.is-no{color:var(--ad-od)}.se button[disabled]{opacity:.55}
.se-tag{flex:none;padding:4px 11px;border-radius:99px;background:var(--ad-f);color:var(--ad-m);font-size:12.5px;font-weight:700}.se-tag.is-ok{background:var(--ad-okt);color:var(--ad-ok)}.se-tag.is-wait{background:var(--ad-warnt);color:var(--ad-warn)}.se-tag.is-bad{background:var(--ad-ot);color:var(--ad-od)}
.se-facts{display:flex;flex-wrap:wrap;gap:8px 28px;margin-top:12px!important}.se-facts dt{color:var(--ad-m);font-size:12.5px}.se-facts dd{font-weight:700;font-variant-numeric:tabular-nums;overflow-wrap:anywhere}
.se-peek{margin-top:10px}.se-peek pre{max-height:260px;margin:8px 0 0;padding:14px 16px;border-radius:14px;background:var(--ad-night2);color:#f3e8e2;font:12.5px/1.7 ui-monospace,Menlo,Consolas,monospace;white-space:pre-wrap;overflow-wrap:anywhere;overflow-y:auto}.se-peek p{margin-top:8px;font-weight:700}
.se-none{margin-top:22px;padding:56px 24px;border:1px dashed var(--ad-l);border-radius:22px;text-align:center;color:var(--ad-m)}.se-none b{display:block;color:var(--ad-i);font-size:17px;font-weight:800;letter-spacing:-.03em}
.se-bad{margin:0 0 16px!important;padding:13px 16px;border-radius:16px;background:var(--ad-ot);color:var(--ad-od);font-weight:600}
.se-rules{display:grid;gap:18px;max-width:460px;margin-top:22px;padding:22px;border:1px solid var(--ad-l);border-radius:22px;background:var(--ad-s)}.se-rules label span{display:block;margin-bottom:6px;font-weight:700}.se-rules input:not([type=hidden]){width:100%;border-radius:14px}
@media(max-width:767px){.se input:not([type=hidden]){font-size:16px}.se-list>li{padding:16px}.se-act button{flex:1;white-space:nowrap}.se-act input:not([type=hidden]){flex-basis:100%}}
</style>
@endpush

@section('content')
<div class="se">
    @if ($errors->any())<div class="se-bad" role="alert">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

    <nav class="se-tabs" aria-label="{{ __('Sellers') }}">
        @foreach ($seTabs as $k => $label)
            <a href="{{ route('admin.sellers.index', ['tab' => $k]) }}" @if ($tab === $k) aria-current="page" @endif>{{ $label }}@if ($counts[$k] ?? 0) <b>{{ $counts[$k] }}</b>@endif</a>
        @endforeach
    </nav>

    {{-- ═════════ To check ═════════ --}}
    @if ($tab === 'check')
        @php $seMore = $uploads->where('review_status', 'approved'); @endphp
        @if ($applications->isEmpty() && $products->isEmpty() && $seMore->isEmpty())
            <div class="se-none"><b>{{ __('Nothing to check') }}</b>{{ __('New sellers, products and stock show here.') }}</div>
        @endif

        @if ($applications->isNotEmpty())
            <h3>{{ __('People who want to sell') }}</h3>
            <ul class="se-list">
                @foreach ($applications as $a)
                    <li>
                        <div class="se-top"><div><b>{{ $a->shop_name }}</b><small>{{ $a->full_name }}, {{ $a->phone }}</small></div><small class="se-dim">{{ $seWhen($a->updated_at) }}</small></div>
                        <p class="se-say">{{ $a->about }}</p>
                        <form method="POST" action="{{ route('admin.sellers.seller', $a->id) }}" class="se-act">@csrf
                            <input name="note" maxlength="500" placeholder="{{ __('Reason, if you refuse') }}" aria-label="{{ __('Reason') }}">
                            <button name="do" value="refuse" class="is-no">{{ __('Refuse') }}</button><button name="do" value="approve" class="is-go">{{ __('Approve') }}</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($products->isNotEmpty())
            <h3>{{ __('Products') }}</h3>
            <ul class="se-list">
                @foreach ($products as $p)
                    <li>
                        <div class="se-top"><div><b>{{ $p->name }}</b><small>{{ $p->shop_name }}, {{ $p->category }}, {{ $p->kind === 'code' ? __('codes or licences') : __('accounts they created') }}{{ $p->country ? ', ' . $p->country : '' }}</small></div><b>{{ Money::format((float) $p->price) }}</b></div>
                        @if ($p->image)<img src="{{ route('media.show', $p->image) }}" alt="" style="width:88px;height:88px;margin-top:10px;border-radius:14px;object-fit:cover">@endif
                        <p class="se-say">{{ $p->instructions }}</p>
                        @foreach ($uploads->where('log_product_id', $p->id) as $u)
                            <div class="se-peek"><button type="button" data-peek="{{ route('admin.sellers.stock.view', $u->id) }}">{{ __('Look at') }} {{ number_format($u->quantity) }} {{ __('in stock') }}</button></div>
                        @endforeach
                        <form method="POST" action="{{ route('admin.sellers.product', $p->id) }}" class="se-act">@csrf
                            <input name="note" maxlength="500" placeholder="{{ __('Reason, if you refuse') }}" aria-label="{{ __('Reason') }}">
                            <button name="do" value="refuse" class="is-no">{{ __('Refuse') }}</button><button name="do" value="approve" class="is-go">{{ __('Approve with its stock') }}</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($seMore->isNotEmpty())
            <h3>{{ __('More stock for products on sale') }}</h3>
            <ul class="se-list">
                @foreach ($seMore as $u)
                    <li>
                        <div class="se-top"><div><b>{{ $u->name }}</b><small>{{ number_format($u->quantity) }} {{ __('from') }} {{ $u->shop_name }}</small></div><small class="se-dim">{{ $seWhen($u->created_at) }}</small></div>
                        <div class="se-peek"><button type="button" data-peek="{{ route('admin.sellers.stock.view', $u->id) }}">{{ __('Look at them') }}</button></div>
                        <form method="POST" action="{{ route('admin.sellers.stock', $u->id) }}" class="se-act">@csrf
                            <input name="note" maxlength="500" placeholder="{{ __('Reason, if you refuse') }}" aria-label="{{ __('Reason') }}">
                            <button name="do" value="refuse" class="is-no">{{ __('Refuse') }}</button><button name="do" value="approve" class="is-go">{{ __('Put on sale') }}</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif

    {{-- ═════════ Chats ═════════ --}}
    @elseif ($tab === 'chats')
        @if ($chats->isEmpty())<div class="se-none"><b>{{ __('No chats yet') }}</b>{{ __('Chats between buyers and sellers show here.') }}</div>
        @else
            <ul class="se-list" style="margin-top:22px">
                @foreach ($chats as $c)
                    <li>
                        <div class="se-top"><div><b>{{ $c->shop_name }} {{ __('and') }} {{ $c->email }}</b><small>{{ $c->last_text ?? __('No message was sent') }}</small>
                            @if ($c->reported_at)<small style="color:var(--ad-od);font-weight:600">{{ $c->reported_by === 'seller' ? __('Reported by the seller:') : __('Reported by the buyer:') }} {{ __($why[$c->report_reason] ?? '') }}{{ $c->report_note ? '. ' . $c->report_note : '' }}</small>@endif</div>
                            @if ($c->reported_at)<span class="se-tag is-bad">{{ __('Reported') }}</span>@endif
                            @if ($c->tries)<span class="se-tag is-wait">{{ $c->tries }} {{ __('stopped') }}</span>@endif
                            @if ($c->status !== 'open')<span class="se-tag">{{ __('Closed') }}</span>@endif</div>
                        <p style="margin-top:12px"><a href="{{ route('admin.sellers.chat', $c->id) }}" style="font-weight:700;color:var(--ad-od)">{{ __('Read the chat') }}</a></p>
                    </li>
                @endforeach
            </ul>
        @endif

    {{-- ═════════ Reports ═════════ --}}
    @elseif ($tab === 'reports')
        @if ($reports->isEmpty())<div class="se-none"><b>{{ __('No reports') }}</b>{{ __('When a buyer has a problem with a seller, it shows here.') }}</div>
        @else
            <ul class="se-list" style="margin-top:22px">
                @foreach ($reports as $r)
                    <li>
                        <div class="se-top"><div><b>{{ __($reasons[$r->reason] ?? $r->reason) }}</b><small>{{ $r->product_name }}, {{ $r->quantity }} {{ __('from') }} {{ $r->shop_name }}, {{ __('order') }} {{ $r->reference }}</small><small>{{ $r->email }}, {{ $seWhen($r->created_at) }}</small></div>
                            <span class="se-tag {{ ['open' => 'is-wait', 'refunded' => 'is-bad'][$r->status] ?? 'is-ok' }}">{{ ['open' => __('Waiting'), 'refunded' => __('Refunded'), 'closed' => __('Seller paid')][$r->status] }}</span></div>
                        <p class="se-say">{{ $r->details }}</p>
                        @if ($r->status === 'open')
                            <form method="POST" action="{{ route('admin.sellers.report', $r->id) }}" class="se-act">@csrf
                                <input name="note" maxlength="500" placeholder="{{ __('Answer for the buyer, optional') }}" aria-label="{{ __('Answer') }}">
                                <button name="do" value="pay">{{ __('Seller is right') }}</button><button name="do" value="refund" class="is-go" data-sure="{{ __('Return') }} {{ Money::format((float) $r->total) }} {{ __('to the buyer?') }}">{{ __('Refund') }} {{ Money::format((float) $r->total) }}</button>
                            </form>
                        @elseif ($r->note)<p class="se-dim" style="margin-top:8px">{{ $r->note }}</p>@endif
                    </li>
                @endforeach
            </ul>
        @endif

    {{-- ═════════ Payouts ═════════ --}}
    @elseif ($tab === 'payouts')
        @if ($payouts->isEmpty())<div class="se-none"><b>{{ __('No withdrawals') }}</b>{{ __('Sellers\' requests to be paid show here.') }}</div>
        @else
            <ul class="se-list" style="margin-top:22px">
                @foreach ($payouts as $w)
                    <li>
                        <div class="se-top"><div><b style="font-size:19px;letter-spacing:-.03em">{{ Money::format((float) $w->amount) }}</b><small>{{ $w->shop_name }}, {{ $seWhen($w->created_at) }}</small></div><span class="se-tag {{ ['paid' => 'is-ok', 'refused' => 'is-bad'][$w->status] ?? 'is-wait' }}">{{ ['paid' => __('Paid'), 'refused' => __('Refused')][$w->status] ?? __('Waiting') }}</span></div>
                        <dl class="se-facts"><div><dt>{{ __('Bank') }}</dt><dd>{{ $w->bank_name }}</dd></div><div><dt>{{ __('Account number') }}</dt><dd>{{ $w->account_number }}</dd></div><div><dt>{{ __('Account name') }}</dt><dd>{{ $w->account_name }}</dd></div><div><dt>{{ __('Seller\'s own name') }}</dt><dd>{{ $w->full_name }}</dd></div></dl>
                        @if ($w->status === 'pending')
                            <form method="POST" action="{{ route('admin.sellers.payout', $w->id) }}" class="se-act">@csrf
                                <input name="note" maxlength="500" placeholder="{{ __('Transfer reference, or reason to refuse') }}" aria-label="{{ __('Note') }}">
                                <button name="do" value="refuse" class="is-no">{{ __('Refuse') }}</button><button name="do" value="paid" class="is-go" data-sure="{{ __('Did you already send the bank transfer?') }}">{{ __('I have paid it') }}</button>
                            </form>
                        @elseif ($w->note)<p class="se-dim" style="margin-top:8px">{{ $w->note }}</p>@endif
                    </li>
                @endforeach
            </ul>
        @endif

    {{-- ═════════ All sellers ═════════ --}}
    @elseif ($tab === 'sellers')
        @if ($sellers->isEmpty())<div class="se-none"><b>{{ __('No sellers yet') }}</b>{{ __('People you approve show here.') }}</div>
        @else
            <ul class="se-list" style="margin-top:22px">
                @foreach ($sellers as $s)
                    <li>
                        <div class="se-top">@if ($s->photo)<img src="{{ \App\Support\Shop::photo($s) }}" alt="{{ __('Store picture') }}" width="56" height="56" style="width:56px;height:56px;flex:none;border-radius:50%;object-fit:cover">@endif<div style="flex:1;min-width:0"><b>{{ $s->shop_name }}</b><small>{{ $s->full_name }}, {{ $s->phone }}, {{ $s->email }}</small></div><span class="se-tag {{ $s->status === 'approved' ? 'is-ok' : 'is-bad' }}">{{ ['approved' => __('Selling'), 'stopped' => __('Stopped'), 'refused' => __('Refused')][$s->status] }}</span></div>
                        <dl class="se-facts"><div><dt>{{ __('Sales') }}</dt><dd>{{ number_format($s->sales) }}</dd></div><div><dt>{{ __('Reports') }}</dt><dd>{{ number_format($s->reports) }}</dd></div><div><dt>{{ __('Tried to move chats') }}</dt><dd>{{ number_format($s->tries) }}</dd></div><div><dt>{{ __('Being held') }}</dt><dd>{{ Money::format($s->money['waiting'] + $s->money['disputed']) }}</dd></div><div><dt>{{ __('Can withdraw') }}</dt><dd>{{ Money::format($s->money['ready']) }}</dd></div><div><dt>{{ __('Paid out') }}</dt><dd>{{ Money::format($s->money['paid']) }}</dd></div></dl>
                        @if ($s->note)<p class="se-dim" style="margin-top:8px">{{ $s->note }}</p>@endif
                        @if ($s->bio)<p style="margin-top:8px">{{ $s->bio }}</p>@endif
                        @if ($s->photo || $s->bio)<form method="POST" action="{{ route('admin.sellers.store', $s->id) }}" class="se-act">@csrf<button class="is-no">{{ __('Remove store picture and text') }}</button></form>@endif
                        @if ($s->status !== 'refused')
                            <form method="POST" action="{{ route('admin.sellers.seller', $s->id) }}" class="se-act">@csrf
                                @if ($s->status === 'approved')<input name="note" maxlength="500" placeholder="{{ __('Reason to stop them') }}" aria-label="{{ __('Reason') }}"><button name="do" value="stop" class="is-no">{{ __('Stop selling') }}</button>
                                @else<button name="do" value="restore">{{ __('Let them sell again') }}</button>@endif
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

    {{-- ═════════ Reviews ═════════ --}}
    @elseif ($tab === 'reviews')
        @if ($reviews->isEmpty())<div class="se-none"><b>{{ __('No reviews yet') }}</b>{{ __('Buyers can rate each order from the order page.') }}</div>
        @else
            <ul class="se-list" style="margin-top:22px">
                @foreach ($reviews as $v)
                    <li>
                        <div class="se-top"><div><b>{{ $v->stars }}/5, {{ $v->product ?? __('Deleted product') }}</b><small>{{ $v->shop_name ?? __('Your own product') }}, {{ __('by') }} {{ $v->email }}, {{ __('order') }} {{ $v->reference }}, {{ $seWhen($v->created_at) }}</small></div><span class="se-tag {{ $v->hidden ? 'is-bad' : 'is-ok' }}">{{ $v->hidden ? __('Hidden') : __('Showing') }}</span></div>
                        @if ($v->body)<p style="margin-top:8px;white-space:pre-line;overflow-wrap:anywhere">{{ $v->body }}</p>@endif
                        @if ($v->reply)<p class="se-dim" style="margin-top:6px;overflow-wrap:anywhere">{{ __('Seller') }}: {{ $v->reply }}</p>@endif
                        <form method="POST" action="{{ route('admin.sellers.review', $v->id) }}" class="se-act">@csrf<button name="hidden" value="{{ $v->hidden ? 0 : 1 }}" class="{{ $v->hidden ? '' : 'is-no' }}">{{ $v->hidden ? __('Show again') : __('Hide') }}</button></form>
                    </li>
                @endforeach
            </ul>
        @endif

    {{-- ═════════ Rules ═════════ --}}
    @else
        <form method="POST" action="{{ route('admin.sellers.rules') }}" class="se-rules">@csrf
            <label><span>{{ __('You keep from each sale (%)') }}</span><input name="fee_percent" type="number" step="0.01" min="0" max="90" value="{{ old('fee_percent', (float) $rules->fee_percent) }}" required></label>
            <label><span>{{ __('Days to hold the seller\'s money') }}</span><input name="hold_days" type="number" min="1" max="60" value="{{ old('hold_days', $rules->hold_days) }}" required></label>
            <label><span>{{ __('Smallest withdrawal') }}</span><input name="min_withdrawal" type="number" step="0.01" min="1" value="{{ old('min_withdrawal', (float) $rules->min_withdrawal) }}" required></label>
            <button class="is-go">{{ __('Save rules') }}</button>
            <p class="se-dim">{{ __('New sales use the new percentage and days. Past sales keep the ones they had.') }}</p>
        </form>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    var T = {{ \Illuminate\Support\Js::from(['wait' => __('Loading'), 'bad' => __('It did not load. Try again.'), 'first' => __('Showing the first 200.'), 'known' => __('already on the site. They will be left out.')]) }};
    document.querySelectorAll('.se form').forEach(function (f) {
        f.addEventListener('submit', function (e) {
            var b = e.submitter, n = f.querySelector('[name=note]');
            if (b && (b.value === 'refuse' || b.value === 'stop') && n && !n.value.trim()) { e.preventDefault(); n.focus(); n.setAttribute('aria-invalid', 'true'); return; }
            if (f.dataset.sent || (b && b.dataset.sure && !confirm(b.dataset.sure))) return e.preventDefault();
            f.dataset.sent = 1;
        });
    });
    window.addEventListener('pageshow', function () { document.querySelectorAll('.se form').forEach(function (f) { delete f.dataset.sent; }); });
    document.querySelectorAll('[data-peek]').forEach(function (b) {
        b.addEventListener('click', async function () {
            var box = b.parentNode, old = box.querySelector('pre'), was = b.textContent;
            if (old) { box.querySelectorAll('pre,p').forEach(function (x) { x.remove(); }); return; }
            b.disabled = true; b.textContent = T.wait;
            try {
                var r = await fetch(b.dataset.peek, { headers: { Accept: 'application/json' } }); if (!r.ok) throw 0; var d = await r.json();
                var pre = document.createElement('pre'); pre.tabIndex = 0; pre.textContent = d.items.map(function (i) { return i.content + (i.preview ? '\n' + i.preview : ''); }).join('\n\n');
                var say = (d.known ? d.known + ' ' + T.known + ' ' : '') + (d.total > d.items.length ? T.first : ''); if (say) { var p = document.createElement('p'); p.textContent = say; box.append(p); }
                box.append(pre); b.textContent = was;
            } catch (x) { b.textContent = T.bad; setTimeout(function () { b.textContent = was; }, 2500); }
            b.disabled = false;
        });
    });
})();
</script>
@endpush