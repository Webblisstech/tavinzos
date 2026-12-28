{{-- Sliding cards at the top of Buy Logs, for visitors and members. To change a card, edit its words here. --}}
@php
    $hiIn   = auth()->check();
    $hiJoin = Route::has('register') ? route('register', request()->only(['ref', 'r', 'referral'])) : null;
    $hiCards = [
        ['bars', 'logs.index', __('Accounts, VPN and codes, delivered at once'), $hiIn ? __('Choose a product and pay from your wallet.') : __('Look around freely. Create an account when you want to buy, and pay from your wallet.'), null],
        ['phone', 'numbers.index', __('Virtual numbers for your codes'), __('Pick a country and an app, get a number, and read the code right here.'), __('Get a number')],
        ['net', 'proxies.index', __('Proxies, ready to use'), __('Choose the one you need and pay from your wallet.'), __('See proxies')],
        ['plane', 'telegram.index', __('Telegram Stars and Premium'), __('Buy them for a Telegram account and pay from your wallet.'), __('Buy for Telegram')],
        ['grow', 'followers.index', __('Grow your followers'), __('Choose your social page and how many you want.'), __('Grow followers')],
    ];
    // Only services that are on your site show.
    $hiCards = array_values(array_filter($hiCards, fn ($c) => Route::has($c[1])));
    $hiArt = [
        'bars'  => '<g class="a"><rect x="0" y="58" width="24" height="60" rx="12"/><rect x="32" y="36" width="24" height="80" rx="12"/><rect x="64" y="10" width="24" height="110" rx="12"/></g><circle class="b" cx="108" cy="8" r="17"/>',
        'phone' => '<rect class="a" x="26" y="8" width="58" height="112" rx="14"/><rect class="c" x="33" y="18" width="44" height="92" rx="8"/><path class="b" d="M58 28h48a10 10 0 0 1 10 10v18a10 10 0 0 1-10 10H78L64 76V66h-6a10 10 0 0 1-10-10V38a10 10 0 0 1 10-10z"/><g class="c"><circle cx="68" cy="47" r="4"/><circle cx="82" cy="47" r="4"/><circle cx="96" cy="47" r="4"/></g>',
        'net'   => '<g class="a"><rect x="8" y="12" width="100" height="30" rx="11"/><rect x="8" y="50" width="100" height="30" rx="11"/><rect x="8" y="88" width="100" height="30" rx="11"/></g><g class="b"><circle cx="26" cy="27" r="6"/><circle cx="26" cy="65" r="6"/><circle cx="26" cy="103" r="6"/></g><g class="c"><rect x="62" y="24" width="32" height="6" rx="3"/><rect x="62" y="62" width="32" height="6" rx="3"/><rect x="62" y="100" width="32" height="6" rx="3"/></g>',
        'plane' => '<path class="a" d="M6 56 112 14 94 104 58 82 40 100 38 72z"/><path class="c" d="M38 72 94 30 58 82 40 100z"/><path class="b" d="m98 0 5 11 12 1.500-9 8 2.500 12L98 26.500 87.500 32.500l2.500-12-9-8L93 11z"/>',
        'grow'  => '<g class="a"><circle cx="34" cy="50" r="16"/><path d="M4 116a30 30 0 0 1 60 0z"/></g><g class="c"><circle cx="78" cy="58" r="13"/><path d="M52 116a26 26 0 0 1 52 0z"/></g><path class="b" d="M96 44S76 32 76 17A10 10 0 0 1 96 12a10 10 0 0 1 20 5c0 15-20 27-20 27z"/>',
    ];
    $hiIco = fn (string $d) => new \Illuminate\Support\HtmlString('<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.200" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>');
@endphp
<style>
.hi{position:relative;min-width:0}
.hi-run{display:flex;overflow-x:auto;overscroll-behavior-x:contain;scroll-behavior:auto;scroll-snap-type:x mandatory;scrollbar-width:none;border-radius:22px}.hi-run::-webkit-scrollbar{display:none}
.hi-card{--c1:var(--night);--a:#8c3b20;--b:#f08a63;--c:#4a2418;position:relative;isolation:isolate;display:flex;flex-direction:column;align-items:flex-start;flex:0 0 100%;box-sizing:border-box;min-width:0;min-height:216px;overflow:hidden;padding:20px 18px 42px;background:var(--c1);color:#fff;scroll-snap-align:start;scroll-snap-stop:always}
.hi-card :is(h1,h2){max-width:15ch;margin:0;color:#fff!important;font-size:23px;font-weight:800;letter-spacing:-.04em;line-height:1.18;text-wrap:balance}.hi-card p{max-width:34ch;margin:8px 0 15px;color:#ecdcd4;font-size:12.5px;line-height:1.55}
.hi-do{display:flex;flex-wrap:wrap;gap:8px;margin-top:auto}.hi-do a{display:inline-flex;align-items:center;gap:7px;height:39px;padding:0 17px;border:1px solid rgba(255,255,255,.4);border-radius:99px;color:#fff;font-size:12.5px;font-weight:700;text-decoration:none}.hi-do a:hover{border-color:#fff}.hi-do a.is-main{border-color:var(--blue);background:var(--blue)}.hi-do a.is-main:hover{border-color:var(--blue-2);background:var(--blue-2)}.hi-do svg{width:14px;height:14px}
.hi-art{position:absolute;z-index:-1;right:-8px;bottom:-12px;width:122px;height:122px;overflow:visible}.hi-art .a{fill:var(--a)}.hi-art .b{fill:var(--b)}.hi-art .c{fill:var(--c)}
.hi-nav{position:absolute;left:12px;bottom:9px;display:flex;align-items:center}.hi-nav button{display:grid;place-items:center;height:26px;padding:0 4px;border:0;background:none;color:#fff;cursor:pointer}.hi-nav i{display:block;width:7px;height:7px;border-radius:7px;background:rgba(255,255,255,.45);transition:width .25s,background .25s}.hi-nav [aria-current=true] i{width:20px;background:#fff}.hi-nav .hi-stop{width:26px;margin-left:3px}.hi-nav svg{width:13px;height:13px}
.hi-side{display:none}
.hi :is(a,button):focus-visible{outline:2px solid #fff;outline-offset:1px}
@media(min-width:760px){.hi-card{min-height:268px;padding:32px 34px 52px}.hi-card :is(h1,h2){max-width:20ch;font-size:32px}.hi-card p{max-width:46ch;margin-bottom:20px;font-size:14px}.hi-art{right:84px;bottom:-14px;width:200px;height:200px}.hi-nav{left:28px;bottom:14px}
.hi-side{position:absolute;right:20px;bottom:18px;display:flex;gap:7px}.hi-side button{display:grid;place-items:center;width:36px;height:36px;padding:0;border:1px solid rgba(255,255,255,.45);border-radius:50%;background:rgba(0,0,0,.28);color:#fff;cursor:pointer}.hi-side button:hover{background:rgba(0,0,0,.5)}.hi-side svg{width:16px;height:16px}}
</style>
<section class="hi" id="hi" aria-roledescription="{{ __('carousel') }}" aria-label="{{ __('What you can buy') }}">
    <div class="hi-run" id="hi-run">
        @foreach ($hiCards as [$art, $to, $head, $text, $button])
            <article class="hi-card" role="group" aria-label="{{ $loop->iteration }} / {{ $loop->count }}">
                <svg class="hi-art" viewBox="0 0 120 120" aria-hidden="true">{!! $hiArt[$art] !!}</svg>
                <h2>{{ $head }}</h2>
                <p>{{ $text }}</p>
                <div class="hi-do">
                    @if ($button)<a href="{{ route($to) }}" class="is-main">{{ $button }}{{ $hiIco('<path d="m9 5 7 7-7 7"/>') }}</a>
                    @elseif ($hiIn)<a href="{{ route('wallet.index') }}" class="is-main">{{ __('Add funds') }}{{ $hiIco('<path d="m9 5 7 7-7 7"/>') }}</a>
                    @else
                        @if ($hiJoin)<a href="{{ $hiJoin }}" class="is-main">{{ __('Create account') }}</a>@endif
                        <a href="{{ route('login') }}">{{ __('Log in') }}</a>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
    @if (count($hiCards) > 1)
        <div class="hi-nav">
            @foreach ($hiCards as $c)<button type="button" data-go="{{ $loop->index }}" aria-current="{{ $loop->first ? 'true' : 'false' }}" aria-label="{{ $c[2] }}"><i></i></button>@endforeach
            <button type="button" class="hi-stop" id="hi-stop" aria-label="{{ __('Stop sliding') }}">{{ $hiIco('<path d="M8.500 5v14M15.500 5v14"/>') }}</button>
        </div>
        <div class="hi-side"><button type="button" data-step="-1" aria-label="{{ __('Back') }}">{{ $hiIco('<path d="m15 5-7 7 7 7"/>') }}</button><button type="button" data-step="1" aria-label="{{ __('Next') }}">{{ $hiIco('<path d="m9 5 7 7-7 7"/>') }}</button></div>
        <script>
        (function () {
            var box = document.getElementById('hi'), run = document.getElementById('hi-run'), dots = box.querySelectorAll('[data-go]'), stop = document.getElementById('hi-stop'), n = dots.length, timer = 0;
            var calm = matchMedia('(prefers-reduced-motion:reduce)').matches;
            function at() { return Math.round(run.scrollLeft / run.clientWidth); }
            function go(i) { run.scrollTo({ left: (i + n) % n * run.clientWidth, behavior: calm ? 'auto' : 'smooth' }); }
            function end() { clearInterval(timer); timer = 0; stop.hidden = true; stop.style.display = 'none'; }        // once touched, the visitor is in control
            run.addEventListener('scroll', function () { var i = at(); dots.forEach(function (d, k) { d.setAttribute('aria-current', k === i ? 'true' : 'false'); }); }, { passive: true });
            dots.forEach(function (d) { d.addEventListener('click', function () { end(); go(+d.dataset.go); }); });
            box.querySelectorAll('[data-step]').forEach(function (b) { b.addEventListener('click', function () { end(); go(at() + +b.dataset.step); }); });
            stop.addEventListener('click', end);
            ['touchstart', 'wheel', 'focusin'].forEach(function (e) { run.addEventListener(e, function (x) { if (e !== 'wheel' || Math.abs(x.deltaX) > Math.abs(x.deltaY)) end(); }, { passive: true }); });
            addEventListener('resize', function () { var i = [].findIndex.call(dots, function (d) { return d.getAttribute('aria-current') === 'true'; }); run.scrollTo({ left: Math.max(0, i) * run.clientWidth }); });
            if (calm) end(); else timer = setInterval(function () { if (!document.hidden && !box.matches(':hover')) go(at() + 1); }, 5500);
        })();
        </script>
    @endif
</section>