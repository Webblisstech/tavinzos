@extends('layouts.app')

@section('title', 'Tech in Yoruba — Wallet Simulation')

@section('content')
@php
    $mode = $data['mode'] ?? 'withdrawal';
    $mode = in_array($mode, ['withdrawal', 'deposit', 'balance'], true) ? $mode : 'withdrawal';
    $isDeposit = $mode === 'deposit';
    $isBalance = $mode === 'balance';
    $coin = $data['coin'] ?? 'USDT';
    $qty = $data['quantity'] ?? '0';
    $network = $data['network'] ?? 'BSC';
    $to = $data['to'] ?? 'Not supplied';
    $from = $data['from'] ?? 'Not supplied';
    $fee = $data['fee'] ?? '0';
    $balance = is_numeric($data['balance'] ?? null) ? (float) $data['balance'] : 0;
    $date = now()->format('d M Y, H:i:s');
    $title = $isBalance ? 'Wallet overview' : ($isDeposit ? 'Deposit simulation' : 'Withdrawal simulation');
    // Classroom simulation: never create a real-looking transaction hash or claim settlement.
@endphp

<style>
    .tw, .tw * { box-sizing: border-box; }
    .tw {
        --ink: #112b32; --muted: #657b81; --line: #e0e9e7;
        --paper: #fff; --bg: #f1f6f5; --accent: #00796b;
        font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        color: var(--ink); background: var(--bg); border-radius: 26px;
        width: min(100%, 1120px); margin: 24px auto; padding: 30px;
        font-size: 14px; line-height: 1.55;
    }
    .tw h1,.tw h2,.tw h3,.tw p { margin: 0; }
    .tw-header { display: flex; align-items: center; justify-content: space-between; gap: 14px; margin-bottom: 28px; }
    .tw-brand { display:flex; align-items:center; gap:11px; }
    .tw-logo { display:grid; place-items:center; width:43px; height:43px; background:#123d42; color:#fff; border-radius:14px; font-size:20px; font-weight:900; }
    .tw-brand-name { font-weight:800; font-size:17px; letter-spacing:-.5px; }
    .tw-brand-sub { font-size:11px; color:var(--muted); }
    .tw-tag { display:inline-flex; align-items:center; gap:7px; background:#fff3d7; color:#75470c; border:1px solid #f0d8a1; padding:6px 11px; border-radius:8px; font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.04em; text-align:center; }
    .tw-tag::before { content:''; width:7px; height:7px; border-radius:100%; background:#aa6d12; flex:none; }
    .tw-grid { display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1fr); gap:24px; align-items:start; }
    .tw-panel { padding:26px; background:#fff; border:1px solid var(--line); border-radius:20px; box-shadow:0 3px 18px rgba(17,43,50,.035); min-width:0; }
    .tw-title { font-size:27px; letter-spacing:-1px; line-height:1.2; font-weight:800; }
    .tw-sub { font-size:13px; color:var(--muted); margin-top:7px !important; }
    .tw-dark { background:#102f34; border-radius:19px; color:#fff; padding:26px; min-width:0; }
    .tw-dark .tw-sub { color:#bdcecc; }
    .tw-eyebrow { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.1em; color:#8ed7c5; }
    .tw-hero-title { font-weight:700; font-size:17px; margin:14px 0 8px !important; }
    .tw-money { font-size:clamp(32px,4.5vw,49px); font-weight:800; letter-spacing:-1.7px; line-height:1.15; overflow-wrap:anywhere; font-variant-numeric:tabular-nums; }
    .tw-money small { font-size:.39em; letter-spacing:0; font-weight:600; color:#b6d3ce; }
    .tw-status { display:inline-flex; align-items:center; gap:7px; background:#23494c; border:1px solid #416666; color:#deefec; font-size:12px; font-weight:700; padding:6px 10px; border-radius:8px; margin-top:17px; }
    .tw-status::before { content:''; width:7px; height:7px; background:#e8bb6e; border-radius:50%; flex:none; }
    .tw-rows { margin-top:18px; }
    .tw-row { display:flex; justify-content:space-between; align-items:flex-start; gap:18px; padding:14px 0; border-bottom:1px solid var(--line); }
    .tw-row:last-child { border-bottom:0; }
    .tw-row dt, .tw-row .tw-key { color:var(--muted); font-size:13px; flex:0 0 38%; }
    .tw-row dd, .tw-row .tw-val { text-align:right; margin:0; font-weight:650; max-width:62%; overflow-wrap:anywhere; font-variant-numeric:tabular-nums; }
    .tw-notice { margin-top:20px; padding:13px 15px; background:#fff7e6; color:#75470c; border-left:3px solid #bd8626; border-radius:8px; font-size:12px; }
    .tw-button { border:0; cursor:pointer; display:inline-flex; align-items:center; justify-content:center; gap:8px; min-height:45px; padding:11px 18px; font:inherit; font-weight:750; border-radius:11px; text-decoration:none; background:var(--accent); color:#fff; transition:background .15s; }
    .tw-button:hover { background:#006358; }
    .tw-button-secondary { background:#e8efed; color:var(--ink); }
    .tw-button-secondary:hover { background:#dce9e6; }
    .tw-button:focus-visible,.tw input:focus-visible,.tw select:focus-visible,.tw a:focus-visible { outline:3px solid #4db6ac; outline-offset:3px; }
    .tw-footer { text-align:center; color:var(--muted); font-size:12px; margin:22px 0 2px; }
    .tw-actions { display:flex; gap:10px; flex-wrap:wrap; margin-top:20px; }
    .tw-section-label { font-size:16px; font-weight:800; margin-top:22px !important; }
    .tw[hidden],.tw [hidden] { display:none !important; }
    @media(max-width:800px) { .tw { margin:8px auto; padding:17px; border-radius:15px; } .tw-grid{grid-template-columns:1fr;gap:16px} .tw-header{margin-bottom:20px} }
    @media(max-width:440px) { .tw{padding:12px} .tw-panel,.tw-dark{padding:18px} .tw-title{font-size:24px} .tw-header{gap:8px} .tw-brand-name{font-size:15px} .tw-tag{font-size:9px;padding:5px 7px} .tw-logo{width:36px;height:36px} .tw-row{gap:12px} }
    @media print {
        body { background:white !important; }
        .tw { margin:0 auto; padding:10px; background:white!important; border-radius:0; width:100%; color:#111; }
        .tw-panel { box-shadow:none; border-color:#aaa; }
        .tw-header,.tw-row,.tw-dark,.tw-notice { break-inside:avoid; }
        .tw-dark { color:#111!important; background:#fff!important; border:1px solid #888; }
        .tw-dark *, .tw-money small { color:#111!important; }
        .tw-tag,.tw-notice { color:#111!important; background:white!important; border:2px solid #333!important; }
        .tw-actions,.tw-no-print { display:none!important; }
        .tw-grid { grid-template-columns:1fr; }
    }
</style>
<style>
    .tw-result { max-width:660px; }
    .tw-result .tw-panel { padding:24px; }
    .tw-back { color:var(--muted); text-decoration:none; font-weight:650; display:inline-block; margin:0 0 16px; }
    .tw-result .tw-dark { margin-top:20px; }
    .tw-account { display:flex; align-items:center; gap:12px; padding:14px 0; border-bottom:1px solid var(--line); }
    .tw-account:last-child { border-bottom:0; }
    .tw-account-icon { width:40px;height:40px;background:#e8f4f0;border-radius:12px;display:grid;place-items:center;color:#006b5c;font-size:16px;font-weight:800; flex:none; }
    .tw-account-name { font-weight:750; }
    .tw-account-detail { color:var(--muted);font-size:12px; }
    .tw-account-value { margin-left:auto; text-align:right;font-weight:750;overflow-wrap:anywhere; }
    .tw-copy { margin-top:5px; display:inline-block; font:inherit;font-size:12px; font-weight:700; color:#006b5c;background:transparent;border:0;padding:3px;cursor:pointer; }
</style>

<main class="tw tw-result">
    <header class="tw-header">
        <div class="tw-brand">
            <div class="tw-logo" aria-hidden="true">T</div>
            <div>
                <div class="tw-brand-name">Tech in Yoruba</div>
                <div class="tw-brand-sub">Crypto learning lab</div>
            </div>
        </div>
        <span class="tw-tag">Demo only</span>
    </header>

    <section class="tw-panel" aria-labelledby="wallet-title">
        <a class="tw-back tw-no-print" href="{{ route('food.index') }}">← Back to practical</a>
        <h1 class="tw-title" id="wallet-title">{{ $title }}</h1>
        <p class="tw-sub">Àdánwò — classroom exercise, not a real wallet or payment.</p>

        <section class="tw-dark">
            <div class="tw-eyebrow">{{ $isBalance ? 'Example portfolio' : 'Example transaction' }}</div>
            <h2 class="tw-hero-title">{{ $isBalance ? 'Illustrative balance' : ($isDeposit ? 'Deposit amount' : 'Withdrawal amount') }}</h2>
            <div class="tw-money">
                @if($isBalance)
                    ${{ number_format($balance, 2) }} <small>USD</small>
                @else
                    {{ $isDeposit ? '+' : '−' }}{{ $qty }} <small>{{ $coin }}</small>
                @endif
            </div>
            <span class="tw-status">{{ $isBalance ? 'Sample funds only' : 'Simulated · Not broadcast' }}</span>
        </section>

        @if($isBalance)
            <h2 class="tw-section-label">Illustrative account breakdown</h2>
            @foreach([
                ['Spot', 'Trading account', $balance],
                ['Funding', 'Payment account', 0],
                ['Earn', 'Savings account', 0],
                ['Cross Margin', 'Borrowing account', 0],
                ['Isolated Margin', 'Separated position account', 0]
            ] as $account)
                <div class="tw-account">
                    <div class="tw-account-icon" aria-hidden="true">{{ substr($account[0], 0, 1) }}</div>
                    <div><div class="tw-account-name">{{ $account[0] }}</div><div class="tw-account-detail">{{ $account[1] }}</div></div>
                    <div class="tw-account-value">${{ number_format($account[2], 2) }}</div>
                </div>
            @endforeach
        @else
            <h2 class="tw-section-label">Example transaction details</h2>
            <dl class="tw-rows">
                <div class="tw-row"><dt>Asset</dt><dd>{{ $coin }}</dd></div>
                <div class="tw-row"><dt>Network</dt><dd>{{ $network }}</dd></div>
                <div class="tw-row"><dt>Account type</dt><dd>{{ $isDeposit ? 'Funding' : 'Spot' }}</dd></div>
                <div class="tw-row"><dt>Sender address</dt><dd><span>{{ $from }}</span></dd></div>
                <div class="tw-row"><dt>Receiver address</dt><dd><span id="tw-address">{{ $to }}</span><br><button type="button" class="tw-copy tw-no-print" data-tw-copy="tw-address">Copy example address</button></dd></div>
                <div class="tw-row"><dt>Network fee (example)</dt><dd>{{ $fee }} {{ $coin }}</dd></div>
                <div class="tw-row"><dt>Transaction hash</dt><dd>None — not on-chain</dd></div>
                <div class="tw-row"><dt>Confirmations</dt><dd>Not applicable</dd></div>
                <div class="tw-row"><dt>Simulation created</dt><dd>{{ $date }}</dd></div>
            </dl>
        @endif

        <div class="tw-notice"><strong>Educational simulation only.</strong> The values were entered for a classroom exercise. No real funds, blockchain confirmations or proof of payment are represented.</div>
        <div class="tw-actions">
            <button type="button" class="tw-button" onclick="window.print()">Print classroom example</button>
            <a class="tw-button tw-button-secondary" href="{{ route('food.index') }}">Start again</a>
        </div>
    </section>
    <footer class="tw-footer">Tech in Yoruba · Educational use only</footer>
</main>
<script>
(function () {
    document.querySelectorAll('[data-tw-copy]').forEach(function (button) {
        button.addEventListener('click', async function () {
            var target = document.getElementById(button.dataset.twCopy);
            try {
                await navigator.clipboard.writeText(target.textContent.trim());
                button.textContent = 'Copied';
                setTimeout(function () { button.textContent = 'Copy example address'; }, 1600);
            } catch (error) {
                button.textContent = 'Select address to copy';
            }
        });
    });
})();
</script>
@endsection
