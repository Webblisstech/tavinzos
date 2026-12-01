@extends('layouts.app')

@section('title', __('Order :ref', ['ref' => $order->reference]))

@section('content')
@php
    // External-catalog orders keep their accounts in the order's meta instead
    // of log_items — show those too, so the page is never empty.
    $rows = collect($items ?? []);
    if ($rows->isEmpty() && ! empty($order->meta)) {
        $meta = json_decode($order->meta, true) ?: [];
        $rows = collect($meta['accounts'] ?? [])->map(fn ($a) => (object) ['content' => (string) $a, 'label' => null, 'preview_url' => null]);
    }
    $dl = route('logs.download', $order->reference);
@endphp

<style>
    /* ── Order detail: self-contained, no Tailwind rebuild needed ───── */
    .ov { --blue:#3b78f0; --blue-2:#2f62d8; --green:#57c25c; --pink:#ea6fb4; --ink:#0f172a; --muted:#64748b; --line:#e6e8ef; --card:#fff; --soft:#f4f6fb;
          --ease:cubic-bezier(.2,.7,.2,1); display:grid; gap:12px; grid-template-columns:minmax(0,1fr); min-width:0; color:var(--ink); }
    .dark .ov { --ink:#e8eaf2; --muted:#9aa3b8; --line:#262c40; --card:#11182b; --soft:#161e33; }
    .ov * { box-sizing:border-box; }
    .ov > * { min-width:0; max-width:100%; }
    .ov-num { font-variant-numeric:tabular-nums; letter-spacing:-.02em; }

    .ov-back { display:inline-flex; align-items:center; gap:6px; justify-self:start; height:32px; padding:0 12px 0 8px; border:1px solid var(--line); border-radius:999px;
               background:var(--card); color:var(--ink); font-size:11px; font-weight:700; text-decoration:none; }
    .ov-back:hover { border-color:var(--blue); color:var(--blue); }

    .ov-hero { position:relative; overflow:hidden; padding:16px; border-radius:22px; color:#fff; background:linear-gradient(120deg, var(--pink), #c94f97);
               box-shadow:0 18px 32px -18px rgba(234,111,180,.85); }
    .ov-hero::before { content:""; position:absolute; width:160px; height:160px; right:-50px; top:-80px; border-radius:999px; background:rgba(255,255,255,.14); }
    .ov-hero > * { position:relative; }
    .ov-hero small { display:inline-flex; align-items:center; gap:6px; padding:3px 9px; border-radius:999px; background:rgba(255,255,255,.2); font-size:9.5px; font-weight:800; letter-spacing:.06em; text-transform:uppercase; }
    .ov-hero h1 { margin:10px 0 0; font-size:clamp(15px, 4.6vw, 19px); font-weight:800; line-height:1.3; color:#fff; word-break:break-word; }
    .ov-stats { display:grid; grid-template-columns:repeat(3, minmax(0,1fr)); gap:8px; margin-top:14px; }
    .ov-stats div { min-width:0; padding:8px 10px; border-radius:14px; background:rgba(255,255,255,.16); }
    .ov-stats span { display:block; font-size:9.5px; opacity:.85; }
    .ov-stats b { display:block; margin-top:2px; font-size:12px; font-weight:800; color:#fff; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }

    .ov-actions { display:grid; grid-template-columns:repeat(3, minmax(0,1fr)); gap:8px; }
    @media (min-width:640px) { .ov-actions { display:flex; } .ov-actions > * { flex:0 0 auto; padding:0 18px; } }
    .ov-btn { display:inline-flex; align-items:center; justify-content:center; gap:6px; height:40px; border:1px solid var(--line); border-radius:999px;
              background:var(--card); color:var(--ink); font-size:11.5px; font-weight:800; text-decoration:none; cursor:pointer; white-space:nowrap; transition:border-color .2s, color .2s, transform .15s; }
    .ov-btn svg { width:14px; height:14px; flex-shrink:0; }
    .ov-btn:hover { border-color:var(--blue); color:var(--blue); }
    .ov-btn:active { transform:scale(.96); }
    .ov-btn.is-main { border-color:var(--blue); background:var(--blue); color:#fff; box-shadow:0 10px 20px -12px rgba(59,120,240,.9); }
    .ov-btn.is-main:hover { background:var(--blue-2); color:#fff; }
    .ov-btn.is-done { border-color:var(--green); background:var(--green); color:#fff; }

    .ov-list { display:grid; gap:8px; grid-template-columns:minmax(0,1fr); }
    @media (min-width:1024px) { .ov-list { grid-template-columns:repeat(2, minmax(0,1fr)); } }
    .ov-acc { min-width:0; border:1px solid var(--line); border-radius:18px; background:var(--card); overflow:hidden; animation:ov-rise .4s var(--ease) backwards; }
    .ov-acc-head { display:flex; align-items:center; justify-content:space-between; gap:8px; padding:9px 12px; background:var(--soft); }
    .ov-acc-title { display:flex; align-items:center; gap:8px; min-width:0; }
    .ov-acc-title i { display:grid; place-items:center; width:22px; height:22px; flex-shrink:0; border-radius:7px; background:var(--pink); color:#fff; font-size:10px; font-weight:800; font-style:normal; }
    .ov-acc-title span { font-size:11.5px; font-weight:700; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .ov-acc-tools { display:flex; align-items:center; gap:4px; flex-shrink:0; }
    .ov-mini { display:inline-flex; align-items:center; height:26px; padding:0 10px; border:0; border-radius:999px; font-size:10.5px; font-weight:800; text-decoration:none; cursor:pointer; }
    .ov-mini.peek { background:var(--card); color:var(--ink); border:1px solid var(--line); }
    .ov-mini.copy { background:rgba(59,120,240,.12); color:var(--blue); }
    .ov-mini.copy.is-done { background:var(--green); color:#fff; }
    .ov-acc pre { margin:0; max-height:200px; overflow:auto; padding:11px 12px; font-family:ui-monospace,SFMono-Regular,Menlo,monospace; font-size:11.5px; line-height:1.6;
                  white-space:pre-wrap; word-break:break-all; color:var(--ink); }

    .ov-empty { padding:40px 16px; text-align:center; border-radius:20px; background:var(--card); border:1px dashed var(--line); }
    .ov-empty b { display:block; font-size:12.5px; }
    .ov-empty p { margin:4px 0 0; font-size:11px; color:var(--muted); }

    .ov-toast { position:fixed; left:50%; bottom:110px; z-index:210; transform:translateX(-50%); padding:10px 16px; border-radius:14px; background:#0f172a; color:#fff;
                font-size:12px; font-weight:700; box-shadow:0 18px 40px -12px rgba(0,0,0,.4); animation:ov-rise .25s ease-out; }
    .ov-toast[hidden] { display:none; }

    @keyframes ov-rise { from { opacity:0; transform:translateY(8px); } to { opacity:1; transform:none; } }
    @media (prefers-reduced-motion: reduce) { .ov * { animation:none !important; } }
</style>

<div class="ov">
    <a href="{{ route('orders.index', ['tab' => 'accounts']) }}" class="ov-back" data-nav>
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 18l-6-6 6-6"/></svg>
        {{ __('All orders') }}
    </a>

    <section class="ov-hero">
        <small>
            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
            {{ __('Delivered') }}
        </small>
        <h1>{{ $order->product_name }}</h1>
        <div class="ov-stats">
            <div><span>{{ __('Accounts') }}</span><b class="ov-num">{{ $order->quantity }}</b></div>
            <div><span>{{ __('Paid') }}</span><b class="ov-num">{{ $total['formatted'] }}</b></div>
            <div><span>{{ __('Date') }}</span><b>{{ \Illuminate\Support\Carbon::parse($order->created_at)->format('j M Y') }}</b></div>
        </div>
    </section>

    <div class="ov-actions">
        <button type="button" id="copy-all" class="ov-btn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2.5"/><path d="M5 15H4.5A1.5 1.5 0 0 1 3 13.5v-9A1.5 1.5 0 0 1 4.5 3h9A1.5 1.5 0 0 1 15 4.5V5"/></svg>
            {{ __('Copy all') }}
        </button>
        <a href="{{ $dl }}" class="ov-btn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4M5 21h14"/></svg>
            .txt
        </a>
        <a href="{{ $dl }}?format=pdf" class="ov-btn is-main">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4M5 21h14"/></svg>
            PDF
        </a>
    </div>

    @if ($rows->isNotEmpty())
        <div class="ov-list">
            @foreach ($rows as $i => $item)
                <div class="ov-acc" style="animation-delay: {{ min($i * 40, 400) }}ms">
                    <div class="ov-acc-head">
                        <div class="ov-acc-title">
                            <i>{{ $i + 1 }}</i>
                            <span>{{ $item->label ?: __('Account :n', ['n' => $i + 1]) }}</span>
                        </div>
                        <div class="ov-acc-tools">
                            @if ($item->preview_url)
                                <a href="{{ $item->preview_url }}" target="_blank" rel="noopener noreferrer" class="ov-mini peek">{{ __('Preview ↗') }}</a>
                            @endif
                            <button type="button" class="ov-mini copy" data-copy="{{ $i }}">{{ __('Copy') }}</button>
                        </div>
                    </div>
                    <pre data-content="{{ $i }}">{{ $item->content }}</pre>
                </div>
            @endforeach
        </div>
    @else
        <div class="ov-empty">
            <b>{{ __('No accounts to show') }}</b>
            <p>{{ __('Try the .txt or PDF download, or contact support with reference :ref.', ['ref' => $order->reference]) }}</p>
        </div>
    @endif

    <p class="ov-num" style="margin:0;text-align:center;font-size:10.5px;color:var(--muted)">{{ __('Reference') }} {{ $order->reference }}</p>
</div>

<div id="toast" class="ov-toast" role="status" aria-live="polite" hidden></div>
@endsection

@push('scripts')
<script>
(function () {
    const $ = (id) => document.getElementById(id);
    let toastTimer;
    function toast(msg) {
        const t = $('toast');
        t.textContent = msg; t.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => { t.hidden = true; }, 2200);
    }
    async function copy(text, btn, done) {
        try {
            await navigator.clipboard.writeText(text);
            toast(@json(__('Copied')));
            if (btn) { const o = btn.innerHTML; btn.classList.add('is-done'); btn.textContent = done; setTimeout(() => { btn.classList.remove('is-done'); btn.innerHTML = o; }, 1500); }
        } catch (e) { toast(@json(__('Could not copy'))); }
    }
    document.querySelectorAll('[data-copy]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const pre = document.querySelector('[data-content="' + btn.dataset.copy + '"]');
            if (pre) copy(pre.textContent, btn, @json(__('Copied ✓')));
        });
    });
    const all = $('copy-all');
    if (all) all.addEventListener('click', () => {
        const text = [...document.querySelectorAll('[data-content]')].map((p) => p.textContent).join('\n\n' + '─'.repeat(40) + '\n\n');
        if (text) copy(text, all, @json(__('All copied ✓')));
    });
})();
</script>
@endpush