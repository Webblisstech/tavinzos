@extends('layouts.app')

@section('title', __('Transactions'))

@section('content')
@php
    $filters = [
        'all'      => [__('All'),       'var(--blue)'],
        'in'       => [__('Money in'),  'var(--green)'],
        'out'      => [__('Money out'), 'var(--coral)'],
        'topup'    => [__('Top-ups'),   'var(--green)'],
        'purchase' => [__('Purchases'), 'var(--pink)'],
        'refund'   => [__('Refunds'),   'var(--violet)'],
    ];

    $types = [
        'topup'    => [__('Wallet funded'), 'var(--green)',  '<path d="M12 19V5M6 11l6-6 6 6"/>'],
        'purchase' => [__('Purchase'),      'var(--pink)',   '<path d="M6 8h12l-1 12H7L6 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>'],
        'refund'   => [__('Refund'),        'var(--blue)',   '<path d="M3 7v6h6"/><path d="M3 13a9 9 0 1 0 3-7.7L3 8"/>'],
        'reversal' => [__('Reversal'),      'var(--violet)', '<path d="M3 7v6h6"/><path d="M3 13a9 9 0 1 0 3-7.7L3 8"/>'],
        'adjust'   => [__('Adjustment'),    'var(--amber)',  '<path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/>'],
    ];

    // Group rows under Today / Yesterday / date headings.
    $groups = collect($tx)->groupBy(function ($t) {
        $d = \Illuminate\Support\Carbon::parse($t['at']);
        return $d->isToday() ? __('Today') : ($d->isYesterday() ? __('Yesterday') : $d->translatedFormat('l, j M Y'));
    });

    $pages = $paginator->appends(['type' => $filter]);
    $hasTotal = method_exists($paginator, 'lastPage');
@endphp

<style>
    /* ── Transactions: self-contained, no Tailwind rebuild needed ───── */
    .tx { --blue:#3b78f0; --green:#57c25c; --coral:#ec5c3d; --pink:#ea6fb4; --violet:#8b5cf6; --amber:#f5a524; --night:#121a2e;
          --ink:#0f172a; --muted:#64748b; --line:#e6e8ef; --card:#fff; --soft:#f4f6fb; --ease:cubic-bezier(.2,.7,.2,1);
          display:grid; gap:12px; grid-template-columns:minmax(0,1fr); min-width:0; color:var(--ink); }
    .dark .tx { --ink:#e8eaf2; --muted:#9aa3b8; --line:#262c40; --card:#11182b; --soft:#161e33; }
    .tx *, .tx *::before { box-sizing:border-box; }
    .tx > * { min-width:0; max-width:100%; }
    .tx-num { font-variant-numeric:tabular-nums; letter-spacing:-.02em; }

    /* Summary tiles */
    .tx-tiles { display:grid; gap:8px; grid-template-columns:repeat(2, minmax(0,1fr)); }
    @media (min-width:640px) { .tx-tiles { grid-template-columns:repeat(3, minmax(0,1fr)); gap:10px; } }
    .tx-tile {
        position:relative; overflow:hidden; min-width:0; padding:12px 13px; border-radius:18px; background:var(--c); color:#fff;
        box-shadow:0 12px 24px -16px var(--c); animation:tx-rise .45s var(--ease) backwards; animation-delay:calc(var(--i) * 60ms);
    }
    .tx-tile::after { content:""; position:absolute; width:90px; height:90px; right:-30px; bottom:-45px; border-radius:999px; background:rgba(255,255,255,.12); }
    .tx-tile.is-wide { grid-column:1 / -1; }
    @media (min-width:640px) { .tx-tile.is-wide { grid-column:auto; } }
    .tx-tile-top { display:flex; align-items:center; justify-content:space-between; gap:6px; }
    .tx-tile-top span { font-size:10.5px; font-weight:700; opacity:.9; }
    .tx-tile-top i { display:grid; place-items:center; width:24px; height:24px; border-radius:999px; background:rgba(255,255,255,.2); }
    .tx-tile-top svg { width:12px; height:12px; }
    .tx-tile b { display:block; margin-top:8px; font-size:clamp(15px, 4.6vw, 20px); font-weight:800; color:#fff; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }

    /* Filter chips */
    .tx-filters { display:flex; gap:6px; overflow-x:auto; margin:0 -12px; padding:2px 12px 4px; scrollbar-width:none; scroll-snap-type:x proximity; }
    .tx-filters::-webkit-scrollbar { display:none; }
    @media (min-width:640px) { .tx-filters { flex-wrap:wrap; overflow:visible; margin:0; padding:0; } }
    .tx-chip { display:inline-flex; align-items:center; gap:6px; flex-shrink:0; height:32px; padding:0 12px; scroll-snap-align:start;
               border:1px solid var(--line); border-radius:999px; background:var(--card); color:var(--muted);
               font-size:11px; font-weight:700; text-decoration:none; transition:border-color .2s, color .2s, transform .15s; }
    .tx-chip i { width:7px; height:7px; border-radius:999px; background:var(--c); }
    .tx-chip:hover { color:var(--ink); border-color:var(--c); }
    .tx-chip:active { transform:scale(.95); }
    .tx-chip.is-on { background:var(--c); border-color:var(--c); color:#fff; box-shadow:0 8px 16px -10px var(--c); }
    .tx-chip.is-on i { background:#fff; }

    /* List */
    .tx-card { min-width:0; padding:6px 14px 10px; border-radius:20px; background:var(--card); border:1px solid var(--line); }
    @media (min-width:640px) { .tx-card { padding:8px 18px 12px; } }
    .tx-day { position:sticky; top:0; z-index:1; margin:0 -14px; padding:10px 14px 6px; background:var(--card);
              font-size:9.5px; font-weight:800; letter-spacing:.12em; text-transform:uppercase; color:var(--muted); }
    @media (min-width:640px) { .tx-day { margin:0 -18px; padding:12px 18px 6px; } }

    .tx-row { border-radius:14px; animation:tx-rise .4s var(--ease) backwards; }
    .tx-row summary { display:flex; align-items:center; gap:10px; min-width:0; padding:9px 4px; list-style:none; cursor:pointer; border-radius:14px; transition:background .2s; }
    .tx-row summary::-webkit-details-marker { display:none; }
    .tx-row summary:hover { background:var(--soft); }
    .tx-row[open] summary { background:var(--soft); border-radius:14px 14px 0 0; }
    .tx-ico { display:grid; place-items:center; width:34px; height:34px; flex-shrink:0; border-radius:11px; color:#fff; background:var(--c); }
    .tx-ico svg { width:15px; height:15px; }
    .tx-main { flex:1; min-width:0; }
    .tx-main b { display:flex; align-items:center; gap:6px; font-size:12px; font-weight:700; color:var(--ink); }
    .tx-main small { display:block; margin-top:1px; font-size:10.5px; color:var(--muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .tx-badge { padding:1px 7px; border-radius:999px; background:rgba(245,165,36,.16); color:#b45309; font-size:9.5px; font-weight:800; }
    .dark .tx-badge { color:#fbbf24; }
    .tx-amt { flex-shrink:0; text-align:right; }
    .tx-amt b { display:block; font-size:12.5px; font-weight:800; color:var(--ink); }
    .tx-amt b.in { color:#16a34a; }
    .dark .tx-amt b.in { color:#4ade80; }
    .tx-amt small { display:block; margin-top:1px; font-size:9.5px; color:var(--muted); }
    .tx-chev { width:14px; height:14px; flex-shrink:0; color:var(--muted); transition:transform .25s var(--ease); }
    .tx-row[open] .tx-chev { transform:rotate(180deg); }
    @media (max-width:374px) { .tx-chev, .tx-amt small { display:none; } .tx-ico { width:30px; height:30px; } }

    .tx-detail { display:grid; gap:6px; padding:8px 12px 12px 48px; background:var(--soft); border-radius:0 0 14px 14px; animation:tx-open .25s var(--ease); }
    @media (max-width:374px) { .tx-detail { padding-left:12px; } }
    .tx-detail div { display:flex; justify-content:space-between; gap:12px; min-width:0; font-size:11px; }
    .tx-detail span { color:var(--muted); flex-shrink:0; }
    .tx-detail em { font-style:normal; font-weight:700; color:var(--ink); text-align:right; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .tx-copy { padding:0; border:0; background:none; color:var(--blue); font-size:11px; font-weight:800; cursor:pointer; }

    .tx-empty { padding:44px 12px; text-align:center; }
    .tx-empty span { display:grid; place-items:center; width:48px; height:48px; margin:0 auto 12px; border-radius:16px; background:var(--soft); color:var(--muted); }
    .tx-empty b { display:block; font-size:12.5px; color:var(--ink); }
    .tx-empty p { margin:4px 0 0; font-size:11px; color:var(--muted); }

    /* Pager */
    .tx-pager { display:flex; align-items:center; justify-content:space-between; gap:10px; }
    .tx-pager a, .tx-pager span.off { display:inline-flex; align-items:center; gap:6px; height:38px; padding:0 14px; border-radius:999px;
                                      font-size:11.5px; font-weight:700; text-decoration:none; }
    .tx-pager a { border:1px solid var(--line); background:var(--card); color:var(--ink); transition:border-color .2s, color .2s; }
    .tx-pager a:hover { border-color:var(--blue); color:var(--blue); }
    .tx-pager span.off { border:1px solid var(--line); color:var(--muted); opacity:.5; }
    .tx-pager small { font-size:11px; font-weight:700; color:var(--muted); }

    @keyframes tx-rise { from { opacity:0; transform:translateY(8px); } to { opacity:1; transform:none; } }
    @keyframes tx-open { from { opacity:0; transform:translateY(-4px); } to { opacity:1; transform:none; } }
    @media (prefers-reduced-motion: reduce) { .tx * { animation:none !important; } }
</style>

<div class="tx">

    {{-- ═══════════ Summary ═══════════ --}}
    <div class="tx-tiles">
        <div class="tx-tile is-wide" style="--c: var(--blue); --i: 0">
            <div class="tx-tile-top"><span>{{ __('Balance') }}</span><i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><rect x="3" y="6" width="18" height="13" rx="3"/><path d="M3 10h18"/></svg></i></div>
            <b class="tx-num" data-wallet-balance>{{ $balance['formatted'] }}</b>
        </div>
        <div class="tx-tile" style="--c: var(--green); --i: 1">
            <div class="tx-tile-top"><span>{{ __('Total in') }}</span><i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5M6 11l6-6 6 6"/></svg></i></div>
            <b class="tx-num">{{ $in['formatted'] }}</b>
        </div>
        <div class="tx-tile" style="--c: var(--coral); --i: 2">
            <div class="tx-tile-top"><span>{{ __('Total out') }}</span><i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M6 13l6 6 6-6"/></svg></i></div>
            <b class="tx-num">{{ $out['formatted'] }}</b>
        </div>
    </div>

    {{-- ═══════════ Filters ═══════════ --}}
    <nav class="tx-filters" aria-label="{{ __('Filter transactions') }}">
        @foreach ($filters as $key => [$label, $c])
            <a href="{{ route('transactions.index', ['type' => $key]) }}" data-nav
               class="tx-chip {{ $filter === $key ? 'is-on' : '' }}" style="--c: {{ $c }}"
               @if ($filter === $key) aria-current="page" @endif>
                <i></i>{{ $label }}
            </a>
        @endforeach
    </nav>

    {{-- ═══════════ List ═══════════ --}}
    <section class="tx-card">
        @forelse ($groups as $day => $rows)
            <div class="tx-day">{{ $day }}</div>
            @foreach ($rows as $t)
                @php
                    $credit = $t['amount'] >= 0;
                    [$label, $c, $icon] = $types[$t['type']] ?? $types['adjust'];
                    $at = \Illuminate\Support\Carbon::parse($t['at']);
                    $settled = ($t['status'] ?? 'settled') === 'settled';
                @endphp
                <details class="tx-row" style="animation-delay: {{ min($loop->index * 30, 300) }}ms">
                    <summary>
                        <span class="tx-ico" style="--c: {{ $c }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon !!}</svg></span>
                        <div class="tx-main">
                            <b>{{ $label }} @unless ($settled)<span class="tx-badge">{{ ucfirst($t['status']) }}</span>@endunless</b>
                            <small>{{ $t['note'] ?: $t['reference'] }} · {{ $at->format('H:i') }}</small>
                        </div>
                        <div class="tx-amt">
                            <b class="tx-num {{ $credit ? 'in' : '' }}">{{ $t['formatted'] }}</b>
                            <small class="tx-num">{{ __('bal') }} {{ $t['balance_after'] }}</small>
                        </div>
                        <svg class="tx-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="tx-detail">
                        <div><span>{{ __('Reference') }}</span><em class="tx-num">{{ $t['reference'] }}</em></div>
                        <div><span>{{ __('Date') }}</span><em>{{ $at->format('j M Y, H:i') }}</em></div>
                        @if ($t['note'])
                            <div><span>{{ __('Details') }}</span><em title="{{ $t['note'] }}">{{ $t['note'] }}</em></div>
                        @endif
                        <div><span>{{ __('Balance after') }}</span><em class="tx-num">{{ $t['balance_after'] }}</em></div>
                        <div><span>{{ __('Status') }}</span><em>{{ ucfirst($t['status'] ?? 'settled') }}</em></div>
                        <div><span></span><button type="button" class="tx-copy" data-copy="{{ $t['reference'] }}">{{ __('Copy reference') }}</button></div>
                    </div>
                </details>
            @endforeach
        @empty
            <div class="tx-empty">
                <span><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 4 3 8l4 4"/><path d="M3 8h13"/><path d="m17 20 4-4-4-4"/><path d="M21 16H8"/></svg></span>
                <b>{{ $filter === 'all' ? __('No transactions yet') : __('Nothing in this filter') }}</b>
                <p>{{ $filter === 'all' ? __('Your wallet activity will show here.') : __('Try another filter above.') }}</p>
            </div>
        @endforelse
    </section>

    {{-- ═══════════ Pager ═══════════ --}}
    @if ($paginator->hasPages())
        <nav class="tx-pager" aria-label="{{ __('Pages') }}">
            @if ($paginator->onFirstPage())
                <span class="off">← {{ __('Newer') }}</span>
            @else
                <a href="{{ $pages->previousPageUrl() }}">← {{ __('Newer') }}</a>
            @endif

            <small>{{ $hasTotal ? __('Page :a of :b', ['a' => $paginator->currentPage(), 'b' => $paginator->lastPage()]) : __('Page :a', ['a' => $paginator->currentPage()]) }}</small>

            @if ($paginator->hasMorePages())
                <a href="{{ $pages->nextPageUrl() }}">{{ __('Older') }} →</a>
            @else
                <span class="off">{{ __('Older') }} →</span>
            @endif
        </nav>
    @endif
</div>

@push('scripts')
<script>
(function () {
    document.querySelectorAll('[data-copy]').forEach(function (b) {
        var orig = b.textContent;
        b.addEventListener('click', function (e) {
            e.preventDefault();
            try { navigator.clipboard.writeText(b.dataset.copy); } catch (err) {}
            b.textContent = @json(__('Copied ✓'));
            setTimeout(function () { b.textContent = orig; }, 1500);
        });
    });
})();
</script>
@endpush
@endsection