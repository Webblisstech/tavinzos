@extends('layouts.app')

@section('title', __('Your accounts'))

@section('content')
@php
    // Orders from the old outside supplier keep their accounts in the order's meta.
    $rows = collect($items ?? []);
    if ($rows->isEmpty() && ! empty($order->meta)) {
        $meta = json_decode($order->meta, true) ?: [];
        $rows = collect($meta['accounts'] ?? [])->map(fn ($a) => (object) ['content' => (string) $a, 'label' => null, 'preview_url' => null]);
    }
    $rows = $rows->values();
    $dl   = route('logs.download', $order->reference);

    // Set only when the order came from another seller.
    $sold = \Illuminate\Support\Facades\Route::has('chats.order')
        ? rescue(fn () => \App\Support\SellerMoney::forBuyer((int) auth()->id(), $order->reference)[$order->reference] ?? null, null, false) : null;
    $back = $sold && $sold['state'] === 'refunded';
    $ico  = fn (string $d, int $n = 17) => new \Illuminate\Support\HtmlString('<svg viewBox="0 0 24 24" width="' . $n . '" height="' . $n . '" style="display:block;flex-shrink:0;width:' . $n . 'px !important;height:' . $n . 'px !important" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>');
@endphp

<style>
    /* ── One order of accounts. Colours come from layouts/app.blade.php. ── */
    .ov, .ov * { box-sizing:border-box; }
    .ov { display:grid; grid-template-columns:minmax(0,1fr); gap:16px; color:var(--ink); font-size:13.5px; line-height:1.5; }
    .ov > * { min-width:0; } .ov :is(p,h2,h3,ol,dl,dd,pre) { margin:0; } .ov ol { padding:0; list-style:none; } .ov a { color:inherit; text-decoration:none; } .ov button { font-family:inherit; cursor:pointer; }
    .ov :is(a,button,input):focus-visible { outline:2px solid var(--accent); outline-offset:2px; } .ov-num { font-variant-numeric:tabular-nums; letter-spacing:-.02em; }
    .ov-back { display:inline-flex; align-items:center; gap:6px; justify-self:start; min-height:36px; color:var(--accent) !important; font-weight:700; }
    .ov-side { display:grid; gap:12px; align-content:start; }
    .ov-card { padding:20px; border-radius:22px; background:var(--night); color:#fff; } .ov-card h2 { font-size:20px; font-weight:800; letter-spacing:-.035em; line-height:1.25; overflow-wrap:anywhere; } .ov-card > p { margin-top:5px; color:rgba(255,255,255,.8); }
    .ov-card dl { display:flex; flex-wrap:wrap; gap:10px 28px; margin-top:16px; padding-top:14px; border-top:1px solid rgba(255,255,255,.16); } .ov-card dt { color:rgba(255,255,255,.76); font-size:12.5px; } .ov-card dd { font-weight:700; }
    .ov-seller { padding:17px 18px; border:1px solid var(--line); border-radius:20px; background:var(--surface); } .ov-seller small { color:var(--muted); font-size:12.5px; } .ov-seller b { display:block; font-size:16px; font-weight:800; letter-spacing:-.025em; overflow-wrap:anywhere; } .ov-seller p { margin-top:4px; }
    .ov-seller.is-refunded { border-color:transparent; background:var(--mint-t); } .ov-seller.is-checking { border-color:transparent; background:rgba(245,165,36,.14); }
    .ov-pair { display:flex; flex-wrap:wrap; gap:8px; margin-top:13px; }
    .ov-btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; flex:1 1 auto; min-height:44px; padding:0 16px; border:1px solid var(--line); border-radius:22px; background:var(--surface); color:var(--ink); font-size:13.5px; font-weight:700; white-space:nowrap; transition:border-color .2s, background .2s; } .ov-btn:hover { border-color:var(--accent); }
    .ov-btn.is-main { border-color:transparent; background:var(--blue); color:#fff !important; } .ov-btn.is-main:hover { background:var(--blue-2); }
    .ov-bar { display:flex; flex-wrap:wrap; align-items:center; gap:8px; margin-bottom:12px; } .ov-bar h3 { flex:1 1 100%; font-size:16px; font-weight:800; letter-spacing:-.025em; } .ov-bar .ov-btn { flex:0 0 auto; } .ov-bar .is-main { flex:1 1 auto; }
    .ov .ov-q { width:100%; height:46px; margin:0 0 12px; padding:0 17px; border:1px solid var(--line); border-radius:23px; background:var(--surface); color:var(--ink); font-size:16px; box-shadow:none; } .ov .ov-q:focus { border-color:var(--accent); outline:0; } .ov-q::placeholder { color:var(--muted); font-size:14px; }
    .ov-list { border:1px solid var(--line); border-radius:20px; background:var(--surface); overflow:hidden; } .ov-list > li { padding:14px 14px 15px 17px; } .ov-list > li + li { border-top:1px solid var(--line); } .ov-list > li[hidden] { display:none; }
    .ov-top { display:flex; align-items:center; gap:8px; min-height:40px; } .ov-top > span { flex:1; min-width:0; overflow:hidden; font-weight:700; text-overflow:ellipsis; white-space:nowrap; }
    .ov-mini { display:inline-flex; align-items:center; min-height:40px; padding:0 15px; border:0; border-radius:20px; background:var(--peach); color:var(--brown) !important; font-size:13px; font-weight:700; } a.ov-mini { background:none; color:var(--accent) !important; padding:0 8px; } .ov-mini.is-done { background:var(--mint-t); color:var(--mint) !important; }
    .ov-list pre { margin-top:5px; max-height:220px; overflow:auto; color:var(--ink); font:500 13.5px/1.65 ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; white-space:pre-wrap; overflow-wrap:anywhere; user-select:all; -webkit-user-select:all; }
    .ov-none { padding:44px 20px; border:1px dashed var(--line); border-radius:20px; text-align:center; color:var(--muted); } .ov-none b { display:block; color:var(--ink); font-size:15.5px; font-weight:800; }
    .ov-toast { position:fixed; left:50%; bottom:calc(var(--tabbar) + env(safe-area-inset-bottom, 0px) + 14px); z-index:210; padding:12px 18px; border-radius:22px; background:#241712; color:#fff; font-size:13px; font-weight:600; transform:translateX(-50%); } .ov-toast[hidden] { display:none; }
    @media (min-width:1024px) { .ov { grid-template-columns:minmax(0,1fr) 340px; gap:12px 24px; align-items:start; } .ov-back { grid-column:1 / -1; } .ov-side { grid-column:2; grid-row:2; position:sticky; top:0; } .ov-main { grid-column:1; grid-row:2; } .ov-bar h3 { flex:1; } .ov-bar .is-main { flex:0 0 auto; } .ov .ov-q { font-size:14px; } }
.ov-rate{margin-top:14px;padding:15px 16px;border:1px solid var(--line);border-radius:18px;background:var(--surface);color:var(--ink)}.ov-rate>b{font-size:13.5px}.ov-rate form{display:grid;justify-items:start;gap:10px;margin:4px 0 0}.ov-rate fieldset{display:inline-flex;flex-direction:row-reverse;margin:0 0 0 -5px;padding:0;border:0}.ov-rate legend{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}.ov-rate input{position:absolute;width:1px;height:1px;opacity:0}
.ov-rate label{display:grid;place-items:center;width:38px;height:38px;border-radius:10px;color:var(--line);cursor:pointer}.dark .ov-rate label{color:#44444c}.ov-rate label span{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}.ov-rate label svg{width:27px;height:27px;fill:currentColor}.ov-rate input:checked~label{color:#e8a31c}@media(hover:hover){.ov-rate fieldset:hover label{color:var(--line)}.ov-rate fieldset label:hover,.ov-rate fieldset label:hover~label{color:#e8a31c}}.ov-rate input:focus-visible+label{outline:2px solid var(--accent)}
.ov-rate textarea{width:100%;box-sizing:border-box;padding:10px 13px;border:1px solid var(--line);border-radius:13px;background:var(--surface);color:var(--ink);font-family:inherit;font-size:16px;resize:vertical;box-shadow:none}@media(min-width:1024px){.ov-rate textarea{font-size:13px}}.ov-rate-no{margin:6px 0 0;color:#b91c1c;font-size:12.5px;font-weight:600}.dark .ov-rate-no{color:#fca5a5}
</style>

<div class="ov">
    <a href="{{ route('orders.index', ['tab' => 'accounts']) }}" class="ov-back" data-nav>{{ $ico('<path d="m15 5-7 7 7 7"/>', 16) }}{{ __('All orders') }}</a>

    <div class="ov-side">
        <section class="ov-card">
            <h2>{{ $order->product_name }}</h2>
            <p>{{ $back ? __('Refunded') : __('Delivered') }}, {{ \Illuminate\Support\Carbon::parse($order->created_at)->format('j M Y, H:i') }}</p>
            <dl>
                <div><dt>{{ __('Accounts') }}</dt><dd class="ov-num">{{ number_format($order->quantity) }}</dd></div>
                <div><dt>{{ __('Paid') }}</dt><dd class="ov-num">{{ $total['formatted'] }}</dd></div>
                <div><dt>{{ __('Reference') }}</dt><dd class="ov-num">{{ $order->reference }}</dd></div>
            </dl>
        </section>

        @if ($sold)
            <section class="ov-seller is-{{ $sold['state'] }}">
                <small>{{ __('Sold by') }}</small><b>{{ $sold['shop'] }}</b>
                <p>
                    @if ($back){{ $sold['amount'] }} {{ __('is back in your wallet.') }}
                    @elseif ($sold['state'] === 'checking'){{ __('You reported this order. We will decide soon, and the seller is not paid until then.') }}
                    @elseif ($sold['state'] === 'closed'){{ $sold['answer'] ?: __('We checked your report. There was no refund.') }}
                    @elseif ($sold['until']){{ __('Check every account now. You can report a problem and ask for your money back until') }} {{ $sold['until'] }}.
                    @else{{ __('The time to report a problem has passed. You can still message the seller.') }}@endif
                </p>
                <div class="ov-pair">
                    <a href="{{ $sold['chat'] }}" class="ov-btn">{{ __('Message seller') }}</a>
                    @if ($sold['report'])<a href="{{ $sold['report'] }}" class="ov-btn">{{ __('Report a problem') }}</a>@endif
                </div>
            </section>
        @endif

        {{-- Rate it: only the buyer sees this, and it can be changed later --}}
        @if (Route::has('shop.review') && $order->status === 'delivered')
            @php $ovRate = rescue(fn () => \Illuminate\Support\Facades\DB::table('product_reviews')->where('log_order_id', $order->id)->first(), null, false); $ovNow = (int) old('stars', $ovRate->stars ?? 0); @endphp
            <section class="ov-rate" id="rate">
                <b>{{ $ovRate ? __('Your rating') : __('How was it?') }}</b>
                @if ($errors->has('body') || $errors->has('stars'))<p class="ov-rate-no" role="alert">{{ $errors->first('stars') ?: $errors->first('body') }}</p>@endif
                <form method="POST" action="{{ route('shop.review', ['order' => $order->id]) }}">
                    @csrf
                    <fieldset><legend>{{ __('Stars') }}</legend>
                        @foreach ([5, 4, 3, 2, 1] as $n)<input type="radio" name="stars" id="ov-s{{ $n }}" value="{{ $n }}" required @checked($ovNow === $n)><label for="ov-s{{ $n }}" title="{{ [1 => __('Bad'), 2 => __('Poor'), 3 => __('Okay'), 4 => __('Good'), 5 => __('Very good')][$n] }}"><span>{{ $n }} {{ $n === 1 ? __('star') : __('stars') }}</span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 2.800 5.800 6.200.900-4.500 4.400 1.100 6.300L12 17.400l-5.600 3 1.100-6.300L3 9.700l6.200-.900z"/></svg></label>@endforeach
                    </fieldset>
                    <textarea name="body" maxlength="500" rows="2" placeholder="{{ __('Write a few words (optional)') }}" aria-label="{{ __('Write a few words (optional)') }}">{{ old('body', $ovRate->body ?? '') }}</textarea>
                    <button type="submit" class="ov-btn is-main">{{ $ovRate ? __('Change rating') : __('Send rating') }}</button>
                </form>
            </section>
        @endif
    </div>

    <section class="ov-main">
        @if ($rows->isNotEmpty())
            <div class="ov-bar">
                <h3>{{ $rows->count() === 1 ? __('Your account') : __('Your accounts') }}</h3>
                <button type="button" id="copy-all" class="ov-btn is-main">{{ $ico('<rect x="9" y="9" width="11" height="11" rx="2.500"/><path d="M5 15h-.500A1.500 1.500 0 0 1 3 13.500v-9A1.500 1.500 0 0 1 4.500 3h9A1.500 1.500 0 0 1 15 4.500V5"/>') }}<span>{{ __('Copy all') }}</span></button>
                <a href="{{ $dl }}" class="ov-btn">{{ $ico('<path d="M12 3v12m0 0 4-4m-4 4-4-4M5 21h14"/>') }}{{ __('Text') }}</a>
                <a href="{{ $dl }}?format=pdf" class="ov-btn">{{ $ico('<path d="M12 3v12m0 0 4-4m-4 4-4-4M5 21h14"/>') }}PDF</a>
            </div>
            @if ($rows->count() > 6)<input type="search" class="ov-q" id="ov-q" placeholder="{{ __('Find one of these accounts') }}" aria-label="{{ __('Find one of these accounts') }}" autocomplete="off" autocapitalize="none" spellcheck="false">@endif
            <ol class="ov-list" id="ov-list">
                @foreach ($rows as $i => $item)
                    <li>
                        <div class="ov-top">
                            <span>{{ $i + 1 }}. {{ $item->label ?: __('Account') }}</span>
                            @if ($item->preview_url && preg_match('~^https?://~i', $item->preview_url))<a href="{{ $item->preview_url }}" target="_blank" rel="noopener noreferrer" class="ov-mini">{{ __('Open profile') }}</a>@endif
                            <button type="button" class="ov-mini" data-copy aria-label="{{ __('Copy account') }} {{ $i + 1 }}">{{ __('Copy') }}</button>
                        </div>
                        <pre>{{ $item->content }}</pre>
                    </li>
                @endforeach
            </ol>
            <div class="ov-none" id="ov-none" hidden style="margin-top:12px"><b>{{ __('No account matches') }}</b>{{ __('Try another word.') }}</div>
        @else
            <div class="ov-none"><b>{{ __('No accounts to show') }}</b>{{ __('Try the download below, or contact support with reference') }} {{ $order->reference }}.<div class="ov-pair" style="justify-content:center"><a href="{{ $dl }}" class="ov-btn" style="flex:0 0 auto">{{ __('Text') }}</a><a href="{{ $dl }}?format=pdf" class="ov-btn" style="flex:0 0 auto">PDF</a></div></div>
        @endif
    </section>
</div>
<div id="ov-toast" class="ov-toast" role="status" aria-live="polite" hidden></div>
@endsection

@push('scripts')
<script>
(function () {
    const T = {{ \Illuminate\Support\Js::from(['copied' => __('Copied'), 'failed' => __('Could not copy. Press and hold the text instead.')]) }}, toast = document.getElementById('ov-toast'), list = document.getElementById('ov-list');
    if (!list) return;
    document.body.append(toast);
    let timer = 0;
    async function copy(text, spot, button) {
        let ok = true; try { await navigator.clipboard.writeText(text); } catch (e) { ok = false; }
        toast.textContent = ok ? T.copied : T.failed; toast.hidden = false; clearTimeout(timer); timer = setTimeout(() => { toast.hidden = true; }, 2200);
        if (!ok || button.dataset.busy) return;
        const was = spot.textContent; button.dataset.busy = 1; spot.textContent = T.copied; button.classList.add('is-done');
        setTimeout(() => { spot.textContent = was; button.classList.remove('is-done'); delete button.dataset.busy; }, 1500);
    }
    const rows = [...list.children], text = (r) => r.querySelector('pre').textContent;
    list.addEventListener('click', (e) => { const b = e.target.closest('[data-copy]'); if (b) copy(text(b.closest('li')), b, b); });
    // Always every account in the order, even while the list is being searched.
    const all = document.getElementById('copy-all'); all.addEventListener('click', () => copy(rows.map(text).join('\n\n' + '─'.repeat(40) + '\n\n'), all.querySelector('span'), all));
    const q = document.getElementById('ov-q');
    if (q) q.addEventListener('input', () => { const w = q.value.trim().toLowerCase(); let n = 0; rows.forEach((r) => { r.hidden = !r.textContent.toLowerCase().includes(w); if (!r.hidden) n++; }); document.getElementById('ov-none').hidden = n > 0; list.hidden = !n; });
})();
</script>
@endpush