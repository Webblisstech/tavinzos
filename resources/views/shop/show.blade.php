@extends(auth()->check() ? 'layouts.app' : 'layouts.store')

@section('title', $seller->shop_name)

{{-- What WhatsApp, Facebook and others show when the store link is shared --}}
@section('share_text', $seller->bio ?: __('See what :shop sells, with ratings from real buyers.', ['shop' => $seller->shop_name]))
@if ($info['photo']) @section('share_image', $info['photo']) @endif

@section('content')
@php
    $stIcon = fn (string $d) => new \Illuminate\Support\HtmlString('<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>');
    $inShop = true;
@endphp
@include('shop._look')
<style>
.app-heading{display:none!important}
.st{max-width:1100px;margin:0 auto;color:var(--ink);font-size:12.5px;line-height:1.5}.st,.st *{box-sizing:border-box}.st :is(h2,p,dl,dd,ul){margin:0}.st ul{padding:0;list-style:none}.st [hidden]{display:none!important}.st :is(button,input,textarea){font-family:inherit}
.st :is(a,button,textarea,summary):focus-visible{outline:2px solid var(--accent);outline-offset:2px}
.st-cover{position:relative;isolation:isolate;overflow:hidden;height:104px;border-radius:20px;background:var(--night)}.st-cover .app-bars{right:-6px;bottom:-8px;width:150px!important;height:125px!important;max-width:none!important}
.st-top{display:flex;align-items:flex-end;justify-content:space-between;gap:12px;margin:-40px 0 0;padding:0 4px 0 12px}.st-face{position:relative;display:grid;place-items:center;overflow:hidden;width:82px;height:82px;flex:none;border:4px solid var(--page);border-radius:50%;background:var(--peach);color:var(--brown);font-size:29px;font-weight:800}.st-face img{width:100%;height:100%;object-fit:cover}
.st-do{display:flex;gap:7px}.st-btn{display:inline-flex;align-items:center;gap:7px;height:36px;padding:0 14px;border:1px solid var(--line);border-radius:99px;background:var(--surface);color:var(--ink);font-size:12px;font-weight:700;text-decoration:none;white-space:nowrap;cursor:pointer}.st-btn:hover{border-color:var(--accent);color:var(--accent)}.st-btn svg{width:15px;height:15px}
.st-name{margin-top:11px;padding:0 4px}.st-name h2{display:flex;align-items:center;gap:6px;font-size:20px;font-weight:800;letter-spacing:-.035em;line-height:1.25;overflow-wrap:anywhere}.st-name h2 svg{width:18px;height:18px;flex:none;color:var(--mint)}.st-name p{color:var(--muted)}.st-name .st-bio{margin-top:7px;max-width:62ch;color:var(--ink);overflow-wrap:anywhere;white-space:pre-line}
.st-sum{display:grid;grid-template-columns:1fr 1fr;gap:1px;overflow:hidden;margin-top:16px!important;border:1px solid var(--line);border-radius:18px;background:var(--line)}.st-sum>div{padding:12px 14px;background:var(--surface)}.st-sum dt{color:var(--muted);font-size:11.5px}.st-sum dd b{display:block;font-size:19px;font-weight:800;letter-spacing:-.03em;line-height:1.35;font-variant-numeric:tabular-nums}.st-sum dd small{display:flex;align-items:center;gap:5px;color:var(--muted);font-size:11.5px}
.st-tabs{display:inline-flex;gap:3px;margin:20px 0 12px;padding:4px;border-radius:99px;background:var(--bg)}.st-tabs button{height:32px;padding:0 15px;border:0;border-radius:99px;background:none;color:var(--muted);font-size:12px;font-weight:700;cursor:pointer}.st-tabs button[aria-selected=true]{background:var(--surface);color:var(--ink);box-shadow:0 1px 3px rgba(20,10,5,.14)}.dark .st-tabs button[aria-selected=true]{background:var(--line)}
.st-rev{border:1px solid var(--line);border-radius:16px;background:var(--surface)}.st-rev li{padding:12px 14px}.st-rev li+li{border-top:1px solid var(--line)}.st-rev li>div:first-child{display:flex;align-items:center;gap:8px}.st-rev time{margin-left:auto;color:var(--muted);font-size:11.5px}.st-rev small{color:var(--muted);font-size:11.5px}.st-rev p{margin-top:5px;overflow-wrap:anywhere;white-space:pre-line}
.st-ans{margin-top:8px!important;padding:8px 11px;border-radius:11px;background:var(--bg)}.st-rev details{margin-top:6px}.st-rev summary{color:var(--accent);font-weight:700;cursor:pointer}.st-rev form{display:grid;justify-items:start;gap:8px;margin-top:8px}.st-rev textarea{width:100%;min-height:62px;padding:9px 12px;border:1px solid var(--line);border-radius:12px;background:var(--surface);color:var(--ink);font-size:16px;box-shadow:none}
.st-none{padding:32px 20px;border:1px dashed var(--line);border-radius:16px;color:var(--muted);text-align:center}.st-none b{display:block;color:var(--ink);font-size:13px}.st-bad{margin-bottom:12px!important;padding:11px 14px;border-radius:13px;background:rgba(220,38,38,.1);color:#b91c1c;font-weight:600}.dark .st-bad{color:#fca5a5}
@media(min-width:760px){.st-cover{height:150px}.st-top{padding-left:22px}.st-name{padding:0 22px}.st-sum{grid-template-columns:repeat(4,1fr)}.st-rev textarea{font-size:13px}}
@media(max-width:359px){.st-btn{padding:0 11px}}
</style>

<div class="st">
    @if ($errors->any())<p class="st-bad" role="alert">{{ $errors->first() }}</p>@endif
    <div class="st-cover"><svg class="app-bars" viewBox="0 0 120 100" aria-hidden="true"><rect x="0" y="58" width="24" height="60" rx="12"/><rect x="32" y="36" width="24" height="80" rx="12"/><rect x="64" y="10" width="24" height="110" rx="12"/><circle class="app-bars-dot" cx="108" cy="8" r="17"/></svg></div>
    <div class="st-top">
        <span class="st-face">@if ($info['photo'])<img src="{{ $info['photo'] }}" alt="{{ $seller->shop_name }}">@else{{ $info['letter'] }}@endif</span>
        <div class="st-do">
            @if ($mine)<a href="{{ route('seller.index', ['edit' => 'store']) }}" class="st-btn">{{ __('Edit') }}</a>@endif
            <button type="button" class="st-btn" id="st-share" data-url="{{ $info['url'] }}" data-name="{{ $seller->shop_name }}" data-done="{{ __('Link copied') }}">{{ $stIcon('<path d="M10 14a4 4 0 0 0 5.700 0l3-3A4 4 0 0 0 13 5.300l-1 1M14 10a4 4 0 0 0-5.700 0l-3 3A4 4 0 0 0 11 18.700l1-1"/>') }}<span aria-live="polite">{{ __('Share store') }}</span></button>
        </div>
    </div>
    <div class="st-name">
        <h2>{{ $seller->shop_name }}<span title="{{ __('We checked this seller') }}">{{ $stIcon('<path d="M12 3 5 6v5c0 4.500 3 8 7 10 4-2 7-5.500 7-10V6z"/><path d="m9 12 2.200 2.200L15 10.500"/>') }}</span></h2>
        <p>{{ __('Checked by us. Joined') }} {{ $joined->format('M Y') }}</p>
        @if ($seller->bio)<p class="st-bio">{{ $seller->bio }}</p>@endif
    </div>

    <dl class="st-sum">
        <div><dt>{{ __('Reviews') }}</dt><dd><b>{{ number_format($info['reviews']) }}</b><small>@if ($info['rating'])@include('shop._stars', ['rating' => $info['rating']]) {{ $info['rating'] }}, {{ $good }}% {{ __('happy') }}@else{{ __('None yet') }}@endif</small></dd></div>
        <div><dt>{{ __('Sold') }}</dt><dd><b>{{ number_format($info['sold']) }}</b><small>{{ __('accounts and codes') }}</small></dd></div>
        <div><dt>{{ __('On sale') }}</dt><dd><b>{{ number_format($products->count()) }}</b><small>{{ number_format($products->sum('stock')) }} {{ __('in stock') }}</small></dd></div>
        <div><dt>{{ __('Refunded orders') }}</dt><dd><b>{{ number_format($refunded) }}</b><small>{{ __('Lower is better') }}</small></dd></div>
    </dl>

    <div class="st-tabs" role="tablist">
        <button type="button" role="tab" id="st-t1" aria-controls="st-p1" aria-selected="true">{{ __('Products') }} {{ number_format($products->count()) }}</button>
        <button type="button" role="tab" id="st-t2" aria-controls="st-p2" aria-selected="false" tabindex="-1">{{ __('Reviews') }} {{ number_format($info['reviews']) }}</button>
    </div>

    <section id="st-p1" role="tabpanel" aria-labelledby="st-t1">
        @if ($products->isEmpty())<div class="st-none"><b>{{ __('Nothing on sale right now') }}</b>{{ __('Check back soon.') }}</div>
        @else<div class="pc-list is-grid">@foreach ($products as $p) @include('shop._card', ['hideShop' => true]) @endforeach</div>@endif
    </section>

    <section id="st-p2" role="tabpanel" aria-labelledby="st-t2" hidden>
        @if ($reviews->isEmpty())<div class="st-none"><b>{{ __('No reviews yet') }}</b>{{ __('Only people who bought from this seller can write one.') }}</div>
        @else
            <ul class="st-rev">
                @foreach ($reviews as $v)
                    <li>
                        <div>@include('shop._stars', ['rating' => $v->stars])<b>{{ mb_substr(trim((string) $v->buyer), 0, 1) ?: '•' }}***</b><time>{{ \Illuminate\Support\Carbon::parse($v->created_at)->format('j M Y') }}</time></div>
                        <small>{{ __('Bought') }} {{ $v->product ?? __('a product') }}</small>
                        @if ($v->body)<p>{{ $v->body }}</p>@endif
                        @if ($v->reply)<p class="st-ans"><b>{{ __('Seller') }}:</b> {{ $v->reply }}</p>@endif
                        @if ($mine)<details><summary>{{ $v->reply ? __('Change your reply') : __('Reply') }}</summary><form method="POST" action="{{ route('shop.reply', ['review' => $v->id]) }}">@csrf<textarea name="reply" maxlength="500" aria-label="{{ __('Reply') }}">{{ $v->reply }}</textarea><button type="submit" class="st-btn">{{ __('Save reply') }}</button></form></details>@endif
                    </li>
                @endforeach
            </ul>
            @if ($info['reviews'] > $reviews->count())<p style="margin-top:10px;color:var(--muted);text-align:center">{{ __('Showing the newest :n.', ['n' => $reviews->count()]) }}</p>@endif
        @endif
    </section>
</div>
@auth @include('shop._buy') @endauth
@endsection

@push('scripts')
<script>
(function () {
    var share = document.getElementById('st-share'), word = share.querySelector('span'), tabs = [].slice.call(document.querySelectorAll('.st-tabs button'));
    share.addEventListener('click', async function () {
        if (navigator.share && matchMedia('(hover:none)').matches) { try { await navigator.share({ title: share.dataset.name, url: share.dataset.url }); } catch (e) {} return; }
        try { await navigator.clipboard.writeText(share.dataset.url); var was = word.textContent; word.textContent = share.dataset.done; setTimeout(function () { word.textContent = was; }, 1800); } catch (e) { prompt(share.dataset.name, share.dataset.url); }
    });
    function open(t, focus) { tabs.forEach(function (x) { var on = x === t; x.setAttribute('aria-selected', on); x.tabIndex = on ? 0 : -1; document.getElementById(x.getAttribute('aria-controls')).hidden = !on; }); if (focus) t.focus(); }
    tabs.forEach(function (t, i) { t.addEventListener('click', function () { open(t); }); t.addEventListener('keydown', function (e) { if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') open(tabs[1 - i], true); }); });
    if (location.hash === '#reviews' || {{ $errors->has('reply') ? 'true' : 'false' }}) open(tabs[1]);
})();
</script>
@endpush