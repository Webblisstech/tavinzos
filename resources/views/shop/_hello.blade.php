{{-- Welcome for people who are not logged in. --}}
@php
    // Only services that are on your site show here.
    $hiMore = array_filter([
        'numbers.index'   => __('Virtual numbers'),
        'proxies.index'   => __('Proxies'),
        'telegram.index'  => __('Telegram Stars and Premium'),
        'followers.index' => __('Grow followers'),
    ], fn ($t, $r) => Route::has($r), ARRAY_FILTER_USE_BOTH);
@endphp
<style>
.hi{position:relative;isolation:isolate;overflow:hidden;padding:20px 18px 18px;border-radius:22px;background:var(--night);color:#fff}.hi h1{max-width:15ch;margin:0;color:#fff!important;font-size:23px;font-weight:800;letter-spacing:-.04em;line-height:1.18;text-wrap:balance}.hi p{max-width:40ch;margin:8px 0 0;color:#ecdcd4;font-size:12.5px;line-height:1.55}
.hi-do{display:flex;flex-wrap:wrap;gap:8px;margin-top:15px}.hi-do a{display:inline-flex;align-items:center;height:39px;padding:0 17px;border:1px solid rgba(255,255,255,.35);border-radius:99px;color:#fff;font-size:12.5px;font-weight:700;text-decoration:none}.hi-do a:first-child{border-color:var(--blue);background:var(--blue)}.hi-do a:hover{border-color:#fff}
.hi a:focus-visible{outline:2px solid #fff;outline-offset:2px}
.hi-more{display:flex;gap:7px;margin:0 -14px;padding:0 14px;overflow-x:auto;scrollbar-width:none}.hi-more::-webkit-scrollbar{display:none}.hi-more a{flex:none;padding:8px 13px;border-radius:99px;background:var(--peach);color:var(--brown);font-size:12px;font-weight:700;text-decoration:none;white-space:nowrap}.hi-more a:hover{background:var(--peach-2)}.hi-more a:focus-visible{outline:2px solid var(--accent);outline-offset:-2px}
@media(min-width:760px){.hi{padding:32px 34px 30px}.hi h1{max-width:20ch;font-size:32px}.hi p{font-size:14px}.hi-more{margin:0;padding:0}.hi .app-bars{right:26px!important;width:200px!important;height:166px!important}}
@media(max-width:374px){.hi-more{margin:0 -10px;padding:0 10px}}
</style>
<section class="hi">
    <svg class="app-bars" viewBox="0 0 120 100" style="width:128px;height:107px" aria-hidden="true"><rect x="0" y="58" width="24" height="60" rx="12"/><rect x="32" y="36" width="24" height="80" rx="12"/><rect x="64" y="10" width="24" height="110" rx="12"/><circle class="app-bars-dot" cx="108" cy="8" r="17"/></svg>
    <h1>{{ __('Accounts, VPN and codes, delivered at once') }}</h1>
    <p>{{ __('Look around freely. Create an account when you want to buy, and pay from your wallet.') }}</p>
    <div class="hi-do">
        @if (Route::has('register'))<a href="{{ route('register', request()->only(['ref', 'r', 'referral'])) }}">{{ __('Create account') }}</a>@endif
        <a href="{{ route('login') }}">{{ __('Log in') }}</a>
    </div>
</section>
@if ($hiMore)<nav class="hi-more" aria-label="{{ __('More services') }}">@foreach ($hiMore as $r => $t)<a href="{{ route($r) }}">{{ $t }}</a>@endforeach</nav>@endif