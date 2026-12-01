@extends('layouts.app')

@section('title', __('Orders'))

@section('content')
<style>
    /* ── Orders: self-contained, no Tailwind rebuild needed ─────────── */
    .od { --blue:#3b78f0; --green:#57c25c; --coral:#ec5c3d; --pink:#ea6fb4; --violet:#8b5cf6; --amber:#f5a524;
          --ink:#0f172a; --muted:#64748b; --line:#e6e8ef; --card:#fff; --soft:#f4f6fb; --ease:cubic-bezier(.2,.7,.2,1);
          display:grid; gap:10px; grid-template-columns:minmax(0,1fr); min-width:0; color:var(--ink); }
    .dark .od { --ink:#e8eaf2; --muted:#9aa3b8; --line:#262c40; --card:#11182b; --soft:#161e33; }
    .od * { box-sizing:border-box; }
    .od > * { min-width:0; max-width:100%; }
    .od[hidden], .od [hidden] { display:none !important; }
    .od-num { font-variant-numeric:tabular-nums; letter-spacing:-.02em; }

    /* Tabs */
    .od-tabs { display:grid; grid-template-columns:repeat(3, minmax(0,1fr)); gap:4px; padding:4px; border-radius:16px; background:var(--card); border:1px solid var(--line); }
    @media (min-width:640px) { .od-tabs { display:inline-grid; width:auto; justify-self:start; grid-template-columns:repeat(3, auto); } }
    .od-tab { display:flex; align-items:center; justify-content:center; gap:6px; height:36px; padding:0 14px; border:0; border-radius:12px;
              background:transparent; color:var(--muted); font-size:11.5px; font-weight:800; cursor:pointer; transition:background .2s, color .2s, box-shadow .2s; }
    .od-tab span { padding:1px 7px; border-radius:999px; background:var(--soft); font-size:9.5px; font-weight:800; font-variant-numeric:tabular-nums; }
    .od-tab.is-on { background:var(--c); color:#fff; box-shadow:0 8px 16px -10px var(--c); }
    .od-tab.is-on span { background:rgba(255,255,255,.25); color:#fff; }

    /* Search + filters */
    .od-search { display:flex; align-items:center; gap:10px; height:46px; padding:0 14px; border:1px solid var(--line); border-radius:16px; background:var(--card); transition:border-color .2s, box-shadow .2s; }
    .od-search:focus-within { border-color:var(--blue); box-shadow:0 0 0 4px rgba(59,120,240,.1); }
    .od-search svg { flex-shrink:0; color:var(--muted); }
    .od-search input { flex:1; min-width:0; height:100%; border:0; outline:0; background:transparent; padding:0; color:var(--ink); font-size:16px; font-weight:500; box-shadow:none !important; }
    .od-search input::placeholder { color:#a0a7b8; font-weight:400; font-size:13px; }

    .od-chips { display:flex; gap:6px; overflow-x:auto; margin:0 -12px; padding:2px 12px 4px; scrollbar-width:none; }
    .od-chips::-webkit-scrollbar { display:none; }
    @media (min-width:640px) { .od-chips { flex-wrap:wrap; overflow:visible; margin:0; padding:0; } }
    .od-chip { display:inline-flex; align-items:center; gap:6px; flex-shrink:0; height:32px; padding:0 12px; border:1px solid var(--line); border-radius:999px;
               background:var(--card); color:var(--muted); font-size:11px; font-weight:700; cursor:pointer; transition:border-color .2s, color .2s, background .2s, transform .15s; }
    .od-chip i { width:7px; height:7px; border-radius:999px; background:var(--c); }
    .od-chip:hover { color:var(--ink); border-color:var(--c); }
    .od-chip:active { transform:scale(.95); }
    .od-chip.is-on { background:var(--c); border-color:var(--c); color:#fff; box-shadow:0 8px 16px -10px var(--c); }
    .od-chip.is-on i { background:#fff; }
    .od-sep { width:1px; height:20px; flex-shrink:0; align-self:center; background:var(--line); }

    .od-dates { display:flex; align-items:center; gap:6px; flex-shrink:0; }
    .od-dates input { height:32px; padding:0 8px; border:1px solid var(--line); border-radius:999px; background:var(--card); color:var(--ink);
                      font-size:11px; font-weight:600; box-shadow:none !important; outline:0; }
    .od-dates input:focus { border-color:var(--blue); }
    .od-dates em { font-style:normal; font-size:11px; color:var(--muted); }
    .od-clear { height:32px; padding:0 10px; border:0; border-radius:999px; background:rgba(236,92,61,.1); color:var(--coral); font-size:11px; font-weight:800; cursor:pointer; }

    /* Rows */
    .od-list { display:grid; gap:8px; grid-template-columns:minmax(0,1fr); }
    @media (min-width:1280px) { .od-list { grid-template-columns:repeat(2, minmax(0,1fr)); } }
    .od-row { display:flex; align-items:center; gap:11px; min-width:0; padding:11px 12px; border-radius:18px; background:var(--card); border:1px solid var(--line);
              transition:transform .2s var(--ease), box-shadow .2s; animation:od-rise .4s var(--ease) backwards; }
    .od-row:hover { transform:translateY(-1px); box-shadow:0 12px 24px -16px rgba(15,23,42,.3); }
    .od-thumb { position:relative; width:40px; height:40px; flex-shrink:0; }
    .od-thumb > img:first-child, .od-thumb > .od-ico { width:100%; height:100%; border-radius:13px; object-fit:cover; }
    .od-ico { display:grid; place-items:center; color:#fff; background:var(--c); }
    .od-ico svg, .od-ico img { width:18px; height:18px; }
    .od-flag { position:absolute; right:-4px; bottom:-4px; width:18px; height:13px; border-radius:3px; object-fit:cover; box-shadow:0 0 0 2px var(--card); }
    .od-main { flex:1; min-width:0; }
    .od-main b { display:block; font-size:12px; font-weight:700; color:var(--ink); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .od-main small { display:flex; align-items:center; gap:5px; margin-top:2px; font-size:10.5px; color:var(--muted); min-width:0; }
    .od-main small > span:first-child { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .od-code { flex-shrink:0; padding:1px 7px; border-radius:6px; background:rgba(59,120,240,.12); color:var(--blue); font-weight:800; letter-spacing:.08em; font-variant-numeric:tabular-nums; }
    .od-pill { display:inline-flex; align-items:center; gap:4px; flex-shrink:0; padding:2px 8px; border-radius:999px; font-size:9.5px; font-weight:800; }
    .od-pill.done   { background:rgba(87,194,92,.14); color:#15803d; }
    .od-pill.active { background:rgba(245,165,36,.16); color:#b45309; }
    .od-pill.closed { background:var(--soft); color:var(--muted); }
    .dark .od-pill.done { color:#4ade80; } .dark .od-pill.active { color:#fbbf24; }
    .od-pill.active::before { content:""; width:5px; height:5px; border-radius:999px; background:currentColor; animation:od-pulse 1.4s infinite; }
    .od-end { display:flex; flex-direction:column; align-items:flex-end; gap:5px; flex-shrink:0; }
    .od-amt { font-size:12.5px; font-weight:800; }
    .od-when { font-size:9.5px; color:var(--muted); }
    .od-meta { display:flex; align-items:center; gap:6px; }
    .od-btn { display:inline-flex; align-items:center; justify-content:center; height:28px; padding:0 12px; border:1px solid var(--line); border-radius:999px;
              background:var(--card); color:var(--ink); font-size:10.5px; font-weight:800; text-decoration:none; cursor:pointer; white-space:nowrap;
              transition:border-color .2s, color .2s, background .2s, transform .15s; }
    .od-btn:hover:not(:disabled) { border-color:var(--blue); color:var(--blue); }
    .od-btn:active:not(:disabled) { transform:scale(.94); }
    .od-btn.is-view { background:var(--blue); border-color:var(--blue); color:#fff; }
    .od-btn.is-view:hover { color:#fff; filter:brightness(1.06); }
    .od-btn:disabled { opacity:.5; cursor:not-allowed; }
    .od-btn.is-done { border-color:transparent; background:var(--soft); color:var(--muted); }
    .od-ref { font-size:9.5px; color:var(--muted); font-variant-numeric:tabular-nums; }

    /* Below 420px the pill drops under the title to save width */
    .od-pill.side { display:none; }
    @media (min-width:420px) { .od-pill.side { display:inline-flex; } .od-pill.inline { display:none; } }
    @media (max-width:374px) { .od-row { padding:10px; gap:9px; } .od-thumb { width:36px; height:36px; } .od-when { display:none; } }

    .od-empty { padding:40px 16px; text-align:center; border-radius:20px; background:var(--card); border:1px dashed var(--line); }
    .od-empty b { display:block; font-size:12.5px; color:var(--ink); }
    .od-empty p { margin:4px 0 14px; font-size:11px; color:var(--muted); }
    .od-empty div { display:flex; justify-content:center; gap:8px; flex-wrap:wrap; }
    .od-empty a { display:inline-flex; align-items:center; height:36px; padding:0 16px; border-radius:999px; font-size:11.5px; font-weight:800; text-decoration:none; }
    .od-empty a.ghost { border:1px solid var(--line); color:var(--ink); }
    .od-empty a.main { background:var(--blue); color:#fff; }

    @keyframes od-rise  { from { opacity:0; transform:translateY(8px); } to { opacity:1; transform:none; } }
    @keyframes od-pulse { 0%,100% { opacity:1; } 50% { opacity:.3; } }
    @media (prefers-reduced-motion: reduce) { .od * { animation:none !important; } }
</style>

<div class="od">
    {{-- Tabs --}}
    <div class="od-tabs" role="tablist">
        @foreach (['all' => [__('All'), 'var(--blue)'], 'numbers' => [__('Numbers'), 'var(--green)'], 'accounts' => [__('Accounts'), 'var(--pink)']] as $key => [$label, $c])
            <button type="button" role="tab" class="od-tab" data-tab="{{ $key }}" style="--c: {{ $c }}">
                {{ $label }} <span>{{ $counts[$key] }}</span>
            </button>
        @endforeach
    </div>

    {{-- Search --}}
    <label for="order-search" class="sr-only">{{ __('Search orders') }}</label>
    <div class="od-search">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/></svg>
        <input id="order-search" type="search" autocomplete="off" placeholder="{{ __('Search by name, code or reference…') }}">
    </div>

    {{-- Status --}}
    <div class="od-chips" aria-label="{{ __('Status') }}">
        @foreach (['all' => [__('Any status'), 'var(--blue)'], 'active' => [__('Waiting'), 'var(--amber)'], 'done' => [__('Completed'), 'var(--green)'], 'closed' => [__('Cancelled'), 'var(--muted)']] as $key => [$label, $c])
            <button type="button" class="od-chip status-btn" data-status="{{ $key }}" style="--c: {{ $c }}"><i></i>{{ $label }}</button>
        @endforeach
    </div>

    {{-- Date range --}}
    <div class="od-chips" aria-label="{{ __('Date') }}">
        @foreach (['all' => __('Any time'), 'today' => __('Today'), '7d' => __('7 days'), '30d' => __('30 days')] as $key => $label)
            <button type="button" class="od-chip range-btn" data-range="{{ $key }}" style="--c: var(--violet)">{{ $label }}</button>
        @endforeach
        <span class="od-sep"></span>
        <div class="od-dates">
            <input type="date" id="date-from" aria-label="{{ __('From date') }}">
            <em>–</em>
            <input type="date" id="date-to" aria-label="{{ __('To date') }}">
            <button type="button" id="date-clear" class="od-clear" hidden>{{ __('Clear') }}</button>
        </div>
    </div>

    <div id="orders-empty-filter" class="od-empty" hidden>
        <b>{{ __('No orders match your filters') }}</b>
        <p style="margin-bottom:0">{{ __('Try another status, date or search.') }}</p>
    </div>

    {{-- One list per tab; the script shows the active one --}}
    @foreach (['all' => $all, 'numbers' => $numbers, 'accounts' => $accounts] as $key => $rows)
        <div data-panel="{{ $key }}" @if ($key !== $tab) hidden @endif>
            @if (count($rows))
                <div class="od-list">
                    @foreach ($rows as $row)
                        @php
                            $isAccount = $row['kind'] === 'account';
                            $bucket = match ($row['status']) {
                                'Completed', 'Delivered' => 'done',
                                'Waiting', 'Pending'     => 'active',
                                default                  => 'closed',
                            };
                            $haystack = \Illuminate\Support\Str::lower(($row['title'] ?? '') . ' ' . ($row['sub'] ?? '') . ' ' . ($row['ref'] ?? '') . ' ' . ($row['code'] ?? ''));
                            $c = $isAccount ? 'var(--pink)' : 'var(--green)';
                            $at = \Illuminate\Support\Carbon::parse($row['at']);
                        @endphp
                        <div class="od-row order-row" data-status="{{ $bucket }}" data-search="{{ $haystack }}" data-date="{{ $at->format('Y-m-d') }}"
                             style="animation-delay: {{ min($loop->index * 35, 350) }}ms">
                            <span class="od-thumb">
                                @if (($row['image'] ?? '') !== '')
                                    <img src="{{ $row['image'] }}" alt="" loading="lazy">
                                @elseif (($row['icon'] ?? '') !== '')
                                    <span class="od-ico" style="--c: {{ $c }}">@include('partials.brand-icon', ['icon' => $row['icon'], 'class' => 'h-[18px] w-[18px]'])</span>
                                @else
                                    <span class="od-ico" style="--c: {{ $c }}">
                                        @if ($isAccount)
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6.5 8h11l1.2 10.4A2.3 2.3 0 0 1 16.4 21H7.6a2.3 2.3 0 0 1-2.3-2.6z"/><path d="M9.5 11a2.5 2.5 0 0 0 5 0"/></svg>
                                        @else
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 9h16M4 15h16M10 3 8 21M16 3l-2 18"/></svg>
                                        @endif
                                    </span>
                                @endif
                                @if (($row['flag'] ?? '') !== '')
                                    <img class="od-flag" src="https://flagcdn.com/w40/{{ $row['flag'] }}.png" alt="" loading="lazy">
                                @endif
                            </span>

                            <div class="od-main">
                                <b>{{ $row['title'] }}</b>
                                <small>
                                    <span>{{ $row['sub'] }}</span>
                                    @if (($row['code'] ?? '') !== '')<span class="od-code">{{ $row['code'] }}</span>@endif
                                    <span class="od-pill inline {{ $bucket }}" data-status-pill-inline>{{ $row['status'] }}</span>
                                </small>
                            </div>

                            <span class="od-pill side {{ $bucket }}" data-status-pill>{{ $row['status'] }}</span>

                            <div class="od-end">
                                <span class="od-amt od-num">{{ $row['amount']['formatted'] }}</span>
                                <div class="od-meta">
                                    <span class="od-when">{{ $at->format('j M, H:i') }}</span>
                                    @if ($isAccount)
                                        <a href="{{ route('orders.show', $row['ref']) }}" class="od-btn is-view" data-nav>{{ __('View') }}</a>
                                    @elseif ($row['cancellable'] ?? false)
                                        <button type="button" class="od-btn cancel-btn"
                                                data-ref="{{ $row['ref'] }}" data-bought="{{ $row['bought_at'] }}" data-lock="{{ $row['lock'] }}">{{ __('Cancel') }}</button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="od-empty">
                    <b>{{ __('Nothing here yet') }}</b>
                    <p>
                        @if ($key === 'numbers') {{ __('Buy a virtual number and it will show up here.') }}
                        @elseif ($key === 'accounts') {{ __('Accounts you buy appear here — download them anytime.') }}
                        @else {{ __('Your purchases will appear here.') }}
                        @endif
                    </p>
                    <div>
                        <a href="{{ route('numbers.index') }}" class="ghost">{{ __('Buy a number') }}</a>
                        <a href="{{ route('logs.index') }}" class="main">{{ __('Browse accounts') }}</a>
                    </div>
                </div>
            @endif
        </div>
    @endforeach
</div>
@endsection

@push('scripts')
<script>
(function () {
    const params = new URLSearchParams(location.search);
    const has = (v) => ['all', 'numbers', 'accounts'].includes(v);

    let tab    = has(params.get('tab')) ? params.get('tab') : @json($tab);
    let status = 'all', query = '', range = 'all', from = null, to = null;

    const fromInput = document.getElementById('date-from');
    const toInput   = document.getElementById('date-to');
    const clearBtn  = document.getElementById('date-clear');
    const search    = document.getElementById('order-search');
    const emptyNote = document.getElementById('orders-empty-filter');

    const ymd = (d) => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    function resolveRange() {
        if (from || to) return { lo: from, hi: to };
        const today = new Date();
        if (range === 'today') return { lo: ymd(today), hi: ymd(today) };
        if (range === '7d')  { const d = new Date(); d.setDate(d.getDate() - 6);  return { lo: ymd(d), hi: ymd(today) }; }
        if (range === '30d') { const d = new Date(); d.setDate(d.getDate() - 29); return { lo: ymd(d), hi: ymd(today) }; }
        return { lo: null, hi: null };
    }

    function paint() {
        document.querySelectorAll('.od-tab').forEach((b) => { const on = b.dataset.tab === tab; b.classList.toggle('is-on', on); b.setAttribute('aria-selected', on); });
        document.querySelectorAll('.status-btn').forEach((b) => b.classList.toggle('is-on', b.dataset.status === status));
        document.querySelectorAll('.range-btn').forEach((b) => b.classList.toggle('is-on', !from && !to && b.dataset.range === range));
        if (clearBtn) clearBtn.hidden = !(from || to);
    }

    function apply(animate) {
        document.querySelectorAll('[data-panel]').forEach((p) => { p.hidden = p.dataset.panel !== tab; });
        const panel = document.querySelector('[data-panel="' + tab + '"]');
        if (!panel) return;
        const { lo, hi } = resolveRange();
        let shown = 0;
        const rows = panel.querySelectorAll('.order-row');
        rows.forEach((row) => {
            const d = row.dataset.date || '';
            const on = (status === 'all' || row.dataset.status === status)
                    && (!query || (row.dataset.search || '').includes(query))
                    && (!lo || d >= lo) && (!hi || d <= hi);
            row.style.display = on ? '' : 'none';
            if (on) {
                if (animate) { row.style.animation = 'none'; void row.offsetWidth; row.style.animation = ''; row.style.animationDelay = Math.min(shown * 35, 350) + 'ms'; }
                shown++;
            }
        });
        if (emptyNote) emptyNote.hidden = !(rows.length > 0 && shown === 0);
    }

    function setTab(name) { tab = name; paint(); apply(true); const u = new URL(location); u.searchParams.set('tab', name); history.replaceState({}, '', u); }
    function setRange(v)  { range = v; from = to = null; if (fromInput) fromInput.value = ''; if (toInput) toInput.value = ''; paint(); apply(true); }
    function setCustom()  { from = fromInput.value || null; to = toInput.value || null; paint(); apply(true); }

    document.querySelectorAll('.od-tab').forEach((b) => b.addEventListener('click', () => setTab(b.dataset.tab)));
    document.querySelectorAll('.status-btn').forEach((b) => b.addEventListener('click', () => { status = b.dataset.status; paint(); apply(true); }));
    document.querySelectorAll('.range-btn').forEach((b) => b.addEventListener('click', () => setRange(b.dataset.range)));
    if (fromInput) fromInput.addEventListener('change', setCustom);
    if (toInput)   toInput.addEventListener('change', setCustom);
    if (clearBtn)  clearBtn.addEventListener('click', () => setRange('all'));
    if (search)    search.addEventListener('input', () => { query = search.value.trim().toLowerCase(); apply(false); });

    /* ── Cancel a waiting number — one request per button, ever ───── */
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const cancelBase = @json(url('/numbers/order'));

    function tickCancels() {
        const now = Math.floor(Date.now() / 1000);
        document.querySelectorAll('.cancel-btn').forEach((btn) => {
            if (btn.dataset.busy || btn.dataset.done) return;
            const left = (parseInt(btn.dataset.bought, 10) + parseInt(btn.dataset.lock, 10)) - now;
            btn.disabled = left > 0;
            btn.textContent = left > 0 ? 'Cancel in ' + left + 's' : 'Cancel';
        });
    }
    setInterval(tickCancels, 1000);
    tickCancels();

    function setPills(row, bucket, text) {
        row.dataset.status = bucket;
        row.querySelectorAll('[data-status-pill], [data-status-pill-inline]').forEach((p) => {
            p.textContent = text;
            p.classList.remove('done', 'active', 'closed');
            p.classList.add(bucket);
        });
    }

    document.querySelectorAll('.cancel-btn').forEach((btn) => {
        btn.addEventListener('click', async () => {
            if (btn.disabled || btn.dataset.busy || btn.dataset.done) return;
            btn.dataset.busy = '1';
            btn.disabled = true;
            btn.textContent = 'Cancelling…';

            let ok = false, body = {};
            try {
                const res = await fetch(cancelBase + '/' + encodeURIComponent(btn.dataset.ref) + '/cancel', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                });
                body = await res.json().catch(() => ({}));
                ok = res.ok && body.success !== false;
            } catch (e) {
                delete btn.dataset.busy; btn.disabled = false; btn.textContent = 'Try again';
                return;
            }

            const d = body.data || {};
            const row = btn.closest('.order-row');

            if (ok && d.outcome === 'code_received') {
                btn.dataset.done = '1'; btn.classList.add('is-done'); btn.textContent = 'Code received';
                if (row) setPills(row, 'done', 'Completed');
                return;
            }
            if (!ok) { delete btn.dataset.busy; btn.disabled = false; btn.textContent = 'Try again'; return; }

            btn.dataset.done = '1'; btn.classList.add('is-done'); btn.textContent = 'Refunded';
            if (row) setPills(row, 'closed', 'Cancelled');
            if (d.balance) document.querySelectorAll('#wallet-balance, [data-wallet-balance]').forEach((n) => { n.textContent = d.balance.formatted; });
        });
    });

    paint(); apply(false);
})();
</script>
@endpush