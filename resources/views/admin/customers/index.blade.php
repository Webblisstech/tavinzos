@extends('layouts.admin')

@section('title', __('Customers'))

@section('header')
    <div class="cu-h">
        <h2>{{ __('Customers') }}</h2>
        <p>{{ __('Find anyone, see their money and manage their account.') }}</p>
    </div>
@endsection

@php
    $cuUrl = fn (array $change = []) => route('admin.customers.index', array_filter(array_merge(['q' => $filters['q'], 'status' => $filters['status'], 'sort' => $filters['sort'] === 'balance' ? '' : $filters['sort']], $change), fn ($v) => $v !== '' && $v !== null));
    $cuFace = fn ($name) => mb_strtoupper(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY), 0, 2)))) ?: '?';
    $cuGood = $stats['total'] ? ($stats['total'] - $stats['suspended']) / $stats['total'] * 100 : 100;
@endphp

@section('content')
<style>
.cu-h h2{margin:0;font-size:24px;font-weight:800;letter-spacing:-.04em;line-height:1.2;color:var(--ad-i)}
.cu-h p{margin:3px 0 0;font-size:13px;color:var(--ad-m)}
.cu{color:var(--ad-i);font-size:13px;line-height:1.45}
.cu *{box-sizing:border-box}
.cu a{color:inherit;text-decoration:none}
.cu svg{width:18px!important;height:18px!important;min-width:18px;flex:none;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
.cu :is(a,button):focus-visible{outline:2px solid var(--ad-o);outline-offset:2px}
@keyframes cu-in{from{opacity:0;translate:0 12px}}
@keyframes cu-ring{from{stroke-dashoffset:100}}
/* top card */
.cu-top{position:relative;isolation:isolate;overflow:hidden;display:flex;align-items:center;justify-content:space-between;gap:24px;padding:26px 30px;border-radius:26px;background:var(--ad-night);color:#fff;animation:cu-in .45s var(--ad-ease) both}
.cu-top::before,.cu-top::after{content:"";position:absolute;z-index:-1;border-radius:50%}
.cu-top::before{width:330px;height:330px;right:-90px;top:-120px;background:#d24417}
.cu-top::after{width:150px;height:150px;right:190px;bottom:-96px;background:#d24417;opacity:.28}
.cu-top small{font-size:12.5px;font-weight:600;opacity:.82}
.cu-top b.cu-big{display:block;margin:4px 0 18px;font-size:clamp(30px,4vw,44px);font-weight:800;letter-spacing:-.05em;line-height:1.05;overflow-wrap:anywhere}
.cu-facts{display:flex;flex-wrap:wrap;gap:8px}
.cu-facts span{display:flex;align-items:baseline;gap:6px;padding:8px 14px;border-radius:99px;background:rgba(255,255,255,.12);font-size:12.5px}
.cu-facts b{font-size:14px;font-weight:800}
.cu-ring{position:relative;display:grid;place-items:center;width:124px;height:124px;flex:none;text-align:center}
.cu-ring svg{position:absolute;inset:0;width:124px!important;height:124px!important;rotate:-90deg;stroke-width:3.200}
.cu-ring svg circle+circle{animation:cu-ring 1s .2s var(--ad-ease) both}
.cu-ring b{display:block;font-size:25px;font-weight:800;letter-spacing:-.05em;line-height:1.1}
.cu-ring small{opacity:1;font-size:11.5px}
/* find */
.cu-find{display:flex;align-items:center;gap:10px;margin:18px 0 12px}
.cu-q{position:relative;flex:1;min-width:0;max-width:460px}
.cu-q>svg{position:absolute;left:16px;top:14px;color:var(--ad-m);pointer-events:none}
.cu-q input{display:block;width:100%;height:46px;padding:0 46px 0 44px;border:1px solid transparent!important;border-radius:99px;background:var(--ad-f)!important;color:var(--ad-i);font-size:16px;box-shadow:none!important;outline:0!important;transition:border-color .2s,background .2s}
.cu-q input::-webkit-search-cancel-button{display:none}
.cu-q input:focus{border-color:var(--ad-o)!important;background:var(--ad-s)!important}
.cu-q input::placeholder{color:var(--ad-m);opacity:1;font-size:14px}
.cu-q a{position:absolute;right:4px;top:4px;display:grid;place-items:center;width:38px;height:38px;border-radius:99px;color:var(--ad-m)}
.cu-seg{display:flex;gap:2px;padding:3px;border-radius:99px;background:var(--ad-f);flex:none}
.cu-seg a{display:flex;align-items:center;justify-content:center;min-height:40px;padding:0 16px;border-radius:99px;font-size:12.5px;font-weight:650;color:var(--ad-m);white-space:nowrap;transition:background .2s,color .2s}
.cu-seg a[aria-current]{background:var(--ad-s);color:var(--ad-od);box-shadow:0 1px 4px rgba(20,10,5,.12)}
.dark .cu-seg a[aria-current]{background:var(--ad-ot)}
.cu-line{display:flex;align-items:center;justify-content:space-between;gap:10px;margin:0 4px 10px;color:var(--ad-m);font-size:12.5px}
.cu-sort{display:flex;gap:4px}
.cu-sort a{display:flex;align-items:center;min-height:36px;padding:0 11px;border-radius:99px;font-weight:600}
.cu-sort a[aria-current]{background:var(--ad-ot);color:var(--ad-od)}
/* list */
#cu-results{transition:opacity .15s}
#cu-results.is-busy{opacity:.45}
.cu-list{border:1px solid var(--ad-l);border-radius:24px;background:var(--ad-s);overflow:hidden}
.cu-row{display:grid;grid-template-columns:minmax(0,2.4fr) minmax(0,1.1fr) minmax(0,1.1fr) minmax(0,.9fr) 24px;align-items:center;gap:16px;min-height:72px;padding:11px 20px;border-top:1px solid var(--ad-l);transition:background .18s;animation:cu-in .4s var(--ad-ease) both;animation-delay:calc(var(--n)*22ms);outline-offset:-3px!important}
.cu-row:first-child,.cu-cols+.cu-row{border-top:0}
.cu-row:hover{background:var(--ad-f)}
.cu-row:hover .cu-go{translate:4px 0;color:var(--ad-od)}
.cu-cols{display:grid;grid-template-columns:minmax(0,2.4fr) minmax(0,1.1fr) minmax(0,1.1fr) minmax(0,.9fr) 24px;gap:16px;padding:12px 20px;background:var(--ad-f);color:var(--ad-m);font-size:12px;font-weight:600}
.cu-who{display:flex;align-items:center;gap:13px;min-width:0}
.cu-who>span:last-child{min-width:0}
.cu-face{position:relative;display:grid;place-items:center;width:46px;height:46px;flex:none;border-radius:16px;font-size:14.5px;font-weight:800;letter-spacing:-.02em;background:var(--fb);color:var(--fc)}
.cu-f0{--fb:#fbe3d9;--fc:#a83410}.cu-f1{--fb:#dcf1e5;--fc:#17683f}.cu-f2{--fb:#dfebf9;--fc:#28599b}.cu-f3{--fb:#fbeec4;--fc:#7a5600}.cu-f4{--fb:#f3e2da;--fc:#6f3620}
.dark .cu-f0{--fb:#45281d;--fc:#ff9d74}.dark .cu-f1{--fb:#1d3a2c;--fc:#79d6a9}.dark .cu-f2{--fb:#203350;--fc:#93bdf5}.dark .cu-f3{--fb:#3d3317;--fc:#efc65f}.dark .cu-f4{--fb:#3a2c26;--fc:#e0b6a3}
.cu-face.is-off{filter:grayscale(1);opacity:.75}
.cu-who b,.cu-who small{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.cu-who b{font-size:14px;font-weight:700;letter-spacing:-.01em}
.cu-who small{color:var(--ad-m);font-size:12px}
.cu-num{font-size:14px;font-weight:700;overflow:hidden;text-overflow:ellipsis}
.cu-num.is-0{color:var(--ad-m);font-weight:500}
.cu-day{color:var(--ad-m);font-size:12.5px}
.cu-tag{display:inline-block;padding:3px 9px;border-radius:99px;background:var(--ad-warnt);color:var(--ad-warn);font-size:11px;font-weight:700}
.cu-go{color:var(--ad-m);display:flex;transition:translate .2s var(--ad-ease),color .2s}
.cu-none{display:grid;justify-items:center;gap:5px;padding:64px 20px;text-align:center;color:var(--ad-m);border:1px solid var(--ad-l);border-radius:24px}
.cu-none i{display:grid;place-items:center;width:62px;height:62px;margin-bottom:8px;border-radius:22px;background:var(--ad-ot);color:var(--ad-od);rotate:-6deg}
.cu-none i svg{width:28px!important;height:28px!important}
.cu-none b{color:var(--ad-i);font-size:16px}
.cu-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:42px;padding:0 18px;border:1px solid var(--ad-l);border-radius:99px;background:var(--ad-s);font-weight:700;transition:background .2s}
.cu-btn:hover{background:var(--ad-f)}
.cu-btn.is-off{opacity:.4;pointer-events:none}
.cu-pages{display:flex;align-items:center;justify-content:center;gap:12px;margin-top:18px;color:var(--ad-m);font-weight:600}
.cu-err{margin-bottom:14px;padding:13px 16px;border-radius:16px;background:var(--ad-ot);color:var(--ad-od);font-weight:600}
@media(max-width:899px){
.cu-find{flex-wrap:wrap}.cu-q{flex:1 1 100%;max-width:none}.cu-seg{flex:1}.cu-seg a{flex:1;padding:0 8px}
.cu-cols{display:none}.cu-row{grid-template-columns:minmax(0,1fr) auto;gap:2px 12px;padding:12px 16px}
.cu-who{grid-row:1/3}.cu-num{text-align:right;align-self:end}.cu-num.is-spent,.cu-go{display:none}.cu-day{text-align:right;align-self:start;font-size:11.5px}}
@media(max-width:599px){
.cu-h h2{font-size:22px}.cu-top{display:block;padding:22px 20px 20px;border-radius:24px}.cu-ring{position:absolute!important;right:16px;top:16px}.cu-top::before{width:230px;height:230px;right:-84px;top:-84px}.cu-top::after{right:70px;width:110px;height:110px;bottom:-76px}
.cu-ring{width:78px;height:78px}.cu-ring svg{width:78px!important;height:78px!important}.cu-ring b{font-size:17px}.cu-ring small{font-size:10.5px}
.cu-facts span{padding:6px 11px;font-size:12px}.cu-facts b{font-size:13px}.cu-top b.cu-big{margin:6px 0 24px;padding-right:80px;font-size:clamp(23px,8vw,34px)}.cu-facts{gap:6px}
.cu-line{flex-direction:column;align-items:stretch;gap:6px}.cu-sort a{flex:1;justify-content:center;padding:0 4px;background:var(--ad-f)}.cu-sort a[aria-current]{background:var(--ad-ot)}
.cu-list{border-radius:20px}.cu-face{width:42px;height:42px;border-radius:14px}.cu-who{gap:11px}.cu-who b{font-size:13.5px}.cu-num{font-size:13.5px}}
@media(max-width:359px){.cu-ring{display:none}.cu-top b.cu-big{padding:0;font-size:32px}}
@media(prefers-reduced-motion:reduce){.cu *,.cu-top{animation:none!important;transition:none!important}}
</style>

<div class="cu">
    @if (session('error'))<div class="cu-err" role="alert">{{ session('error') }}</div>@endif

    <section class="cu-top">
        <div style="min-width:0">
            <small>{{ __('Held in customer wallets') }}</small>
            <b class="cu-big">{{ $stats['held']['formatted'] }}</b>
            <div class="cu-facts">
                <span><b>{{ number_format($stats['total']) }}</b> {{ __('customers') }}</span>
                <span><b>{{ number_format($stats['new']) }}</b> {{ __('new this week') }}</span>
                @if ($stats['suspended'])<span><b>{{ number_format($stats['suspended']) }}</b> {{ __('suspended') }}</span>@endif
            </div>
        </div>
        <div class="cu-ring">
            <svg viewBox="0 0 36 36" aria-hidden="true"><circle cx="18" cy="18" r="15.915" opacity=".25"/><circle cx="18" cy="18" r="15.915" pathLength="100" stroke-dasharray="{{ round($cuGood, 1) }} 100"/></svg>
            <span><b>{{ $cuGood > 99 && $cuGood < 100 ? 99 : round($cuGood) }}%</b><small>{{ __('active') }}</small></span>
        </div>
    </section>

    <form method="GET" action="{{ route('admin.customers.index') }}" class="cu-find" id="cu-form" role="search">
        @if ($filters['status'])<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
        @if ($filters['sort'] !== 'balance')<input type="hidden" name="sort" value="{{ $filters['sort'] }}">@endif
        <label class="cu-q">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.500"/><path d="m20 20-4.200-4.200"/></svg>
            <input id="cu-q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="{{ __('Name, email, phone or code') }}" aria-label="{{ __('Search customers') }}" autocomplete="off" autocapitalize="off" spellcheck="false">
            <a href="{{ $cuUrl(['q' => '']) }}" id="cu-clear" aria-label="{{ __('Clear search') }}" @if ($filters['q'] === '') hidden style="display:none" @endif><svg viewBox="0 0 24 24"><path d="m7 7 10 10M17 7 7 17"/></svg></a>
        </label>
        <div class="cu-seg" id="cu-seg">
            @foreach (['' => __('All'), 'active' => __('Active'), 'suspended' => __('Suspended')] as $val => $label)
                <a href="{{ $cuUrl(['status' => $val]) }}" @if ($filters['status'] === (string) $val) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </div>
    </form>

    <div id="cu-results" aria-live="polite">
        <div class="cu-line">
            <span>{{ number_format($found) }} {{ $found === 1 ? __('customer') : __('customers') }}{{ $filters['q'] !== '' ? ' ' . __('found') : '' }}</span>
            <div class="cu-sort">
                @foreach (['balance' => __('Highest balance'), 'spent' => __('Top spender'), 'new' => __('Newest')] as $val => $label)
                    <a href="{{ $cuUrl(['sort' => $val === 'balance' ? '' : $val]) }}" @if ($filters['sort'] === $val) aria-current="true" @endif>{{ $label }}</a>
                @endforeach
            </div>
        </div>

        @if ($rows->isEmpty())
            <div class="cu-none">
                <i><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.500"/><path d="m20 20-4.200-4.200"/></svg></i>
                <b>{{ __('No customer here') }}</b>
                <span>{{ $filters['q'] !== '' ? __('Check the spelling, or search with their email.') : __('Nobody is in this list right now.') }}</span>
                @if ($filters['q'] !== '' || $filters['status'] !== '')<a class="cu-btn" style="margin-top:12px" href="{{ route('admin.customers.index') }}">{{ __('Show everyone') }}</a>@endif
            </div>
        @else
            <div class="cu-list">
                <div class="cu-cols" aria-hidden="true"><span>{{ __('Customer') }}</span><span>{{ __('Balance') }}</span><span>{{ __('Spent') }}</span><span>{{ __('Joined') }}</span><span></span></div>
                @foreach ($rows as $c)
                    <a class="cu-row" style="--n:{{ min($loop->index, 14) }}" href="{{ route('admin.customers.show', $c['id']) }}">
                        <span class="cu-who">
                            <span class="cu-face cu-f{{ $c['id'] % 5 }} {{ $c['suspended'] ? 'is-off' : '' }}" aria-hidden="true">{{ $cuFace($c['name']) }}</span>
                            <span><b>{{ $c['name'] ?: __('No name') }}</b><small>{{ $c['email'] }}</small></span>
                        </span>
                        <span class="cu-num {{ $c['balance']['amount'] > 0 ? '' : 'is-0' }}">{{ $c['balance']['formatted'] }}</span>
                        <span class="cu-num is-spent {{ $c['spent']['amount'] > 0 ? '' : 'is-0' }}">{{ $c['spent']['formatted'] }}</span>
                        <span class="cu-day">@if ($c['suspended'])<span class="cu-tag">{{ __('Suspended') }}</span>@else{{ $c['joined'] ? \Illuminate\Support\Carbon::parse($c['joined'])->format('j M Y') : '—' }}@endif</span>
                        <span class="cu-go"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg></span>
                    </a>
                @endforeach
            </div>

            @if ($pages > 1)
                <nav class="cu-pages" aria-label="{{ __('Pages') }}">
                    <a class="cu-btn {{ $page <= 1 ? 'is-off' : '' }}" data-top @if ($page > 1) href="{{ $cuUrl(['page' => $page - 1]) }}" @endif>{{ __('Back') }}</a>
                    <span>{{ $from }}–{{ $from + $rows->count() - 1 }} {{ __('of') }} {{ number_format($found) }}</span>
                    <a class="cu-btn {{ $page >= $pages ? 'is-off' : '' }}" data-top @if ($page < $pages) href="{{ $cuUrl(['page' => $page + 1]) }}" @endif>{{ __('Next') }}</a>
                </nav>
            @endif
        @endif
    </div>
</div>

@push('scripts')
@verbatim
<script>
// Search, tabs, sorting and pages change the list without reloading. If anything fails, the normal page opens.
(function () {
    const $ = id => document.getElementById(id), form = $('cu-form'), q = $('cu-q');
    let run = 0, timer = 0, stop = null;
    async function go(url, how, top) {
        const me = ++run; if (stop) stop.abort(); stop = new AbortController(); $('cu-results').classList.add('is-busy');
        try {
            const res = await fetch(url, { signal: stop.signal, credentials: 'same-origin', headers: { Accept: 'text/html' } }), doc = new DOMParser().parseFromString(await res.text(), 'text/html');
            if (me !== run) return; if (!res.ok || !doc.getElementById('cu-results')) throw 0;
            ['cu-results', 'cu-seg', 'cu-clear'].forEach(id => $(id).replaceWith(document.adoptNode(doc.getElementById(id))));
            form.querySelectorAll('input[type=hidden]').forEach(i => i.remove()); doc.querySelectorAll('#cu-form input[type=hidden]').forEach(i => form.prepend(document.adoptNode(i)));
            if (document.activeElement !== q) q.value = doc.getElementById('cu-q').value;
            if (how) history[how](null, '', url); if (top) form.scrollIntoView({ block: 'center', behavior: 'smooth' });
        } catch (e) { if (me === run && !(e && e.name === 'AbortError')) location.href = url; }
    }
    const typed = () => { const p = new URLSearchParams(); new FormData(form).forEach((v, k) => { if (String(v).trim()) p.set(k, String(v).trim()); }); return form.action + (String(p) ? '?' + p : ''); };
    q.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => go(typed(), 'replaceState'), 350); });
    form.addEventListener('submit', e => { e.preventDefault(); clearTimeout(timer); go(typed(), 'replaceState'); q.blur(); });
    document.querySelector('.cu').addEventListener('click', e => {
        const a = e.target.closest('#cu-seg a, .cu-sort a, .cu-pages a, #cu-clear, .cu-none a'); if (!a || !a.href || e.metaKey || e.ctrlKey || e.shiftKey) return;
        e.preventDefault(); clearTimeout(timer); if (a.id === 'cu-clear' || a.closest('.cu-none')) { q.value = ''; q.blur(); } go(a.href, 'pushState', a.hasAttribute('data-top'));
    });
    addEventListener('popstate', () => { q.blur(); go(location.href); });
})();
</script>
@endverbatim
@endpush
@endsection