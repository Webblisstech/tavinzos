@extends('layouts.app')

@section('title', 'Tech in Yoruba — Crypto Learning Lab')

@section('content')
@php
    $coins = [
        'BTC'=>'Bitcoin','ETH'=>'Ethereum','USDT'=>'Tether','BNB'=>'BNB',
        'SOL'=>'Solana','XRP'=>'XRP','USDC'=>'USD Coin','ADA'=>'Cardano',
        'DOGE'=>'Dogecoin','TRX'=>'TRON','TON'=>'Toncoin','DOT'=>'Polkadot',
        'MATIC'=>'Polygon','LTC'=>'Litecoin','AVAX'=>'Avalanche','SHIB'=>'Shiba Inu',
        'LINK'=>'Chainlink','BCH'=>'Bitcoin Cash','UNI'=>'Uniswap','ATOM'=>'Cosmos',
    ];
    $networks = [
        'Bitcoin'=>'Bitcoin','ERC20'=>'Ethereum (ERC20)','TRC20'=>'TRON (TRC20)',
        'BEP20'=>'BNB Smart Chain (BEP20)','BSC'=>'BNB Smart Chain',
        'SOL'=>'Solana','POLYGON'=>'Polygon','ARBITRUM'=>'Arbitrum One',
        'OPTIMISM'=>'Optimism','AVAXC'=>'Avalanche C-Chain','BASE'=>'Base',
        'TON'=>'TON','Lightning'=>'Lightning Network',
    ];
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
    .tw-form { margin-top:23px; }
    .tw-field { display:block;margin-bottom:17px; }
    .tw-field label, .tw-field > span { display:block;font-weight:700;font-size:13px;margin-bottom:7px; }
    .tw-field input:not([type=radio]),.tw-field select { width:100%; min-width:0; border:1px solid #cbdad6; border-radius:10px; padding:12px 13px; min-height:47px; background:#fff; color:var(--ink); font:inherit; }
    .tw-field input::placeholder { color:#81918f; }
    .tw-modes { display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;background:#eaf0ee;padding:5px;border-radius:12px; margin-bottom:22px; }
    .tw-modes label { position:relative; cursor:pointer; min-width:0; }
    .tw-modes input { position:absolute; opacity:0; width:1px;height:1px; }
    .tw-modes span { display:block;text-align:center;border-radius:8px;padding:10px 4px;font-weight:650;font-size:12px;color:#526a69; }
    .tw-modes input:checked + span { color:#006c5f;background:#fff;box-shadow:0 2px 6px #143c3312; }
    .tw-modes input:focus-visible + span { outline:3px solid #4db6ac; }
    .tw-two { display:grid;grid-template-columns:1fr 1fr;gap:12px; }
    .tw-form .tw-button { width:100%; }
    .tw-preview-header { display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:17px; }
    .tw-preview-title { font-size:16px;font-weight:800; }
    .tw-live { color:#00796b;font-size:12px;font-weight:700;display:inline-flex;align-items:center;gap:6px; }
    .tw-live::before { content:'';width:7px;height:7px;flex:none;background:#00796b;border-radius:50%; }
    .tw-preview .tw-dark { padding:24px; }
    .tw-error { color:#9d2f22;font-size:12px;margin:5px 0 0 !important; }
    .tw-help { color:var(--muted);font-size:12px;margin-top:6px!important; }
    .tw-form-note { margin:14px 0 0!important; text-align:center; color:var(--muted);font-size:12px; }
    @media(min-width:801px) { .tw-preview { position:sticky;top:20px; } }
    @media(max-width:440px) { .tw-two { grid-template-columns:1fr;gap:0; } }
</style>

<main class="tw">
    <header class="tw-header">
        <div class="tw-brand">
            <div class="tw-logo" aria-hidden="true">T</div>
            <div><div class="tw-brand-name">Tech in Yoruba</div><div class="tw-brand-sub">Crypto learning lab</div></div>
        </div>
        <span class="tw-tag">Demo only</span>
    </header>

    <div class="tw-grid">
        <section class="tw-panel" aria-labelledby="tw-form-title">
            <h1 class="tw-title" id="tw-form-title">Explore crypto wallets</h1>
            <p class="tw-sub">Learn how deposits, withdrawals and wallet balances are displayed.</p>

            <form method="POST" action="{{ route('food.generate', $brand) }}" class="tw-form" id="tw-form">
                @csrf
                <div class="tw-modes" role="radiogroup" aria-label="Choose exercise type">
                    @foreach(['withdrawal'=>'Withdrawal','deposit'=>'Deposit','balance'=>'Balance'] as $key=>$label)
                        <label><input type="radio" name="mode" value="{{ $key }}" @checked(old('mode', 'withdrawal') === $key)><span>{{ $label }}</span></label>
                    @endforeach
                </div>

                <div class="tw-field" id="tw-balance-field" hidden>
                    <label for="tw-balance">Example total balance (USD)</label>
                    <input type="number" name="balance" id="tw-balance" min="0" step="0.01" value="{{ old('balance', '3001.16') }}">
                    @error('balance')<p class="tw-error">{{ $message }}</p>@enderror
                </div>

                <div id="tw-tx-fields">
                    <div class="tw-field">
                        <label for="tw-coin">Crypto asset</label>
                        <select name="coin" id="tw-coin">
                            @foreach($coins as $symbol=>$name)
                                <option value="{{ $symbol }}" @selected(old('coin', 'BTC') === $symbol)>{{ $symbol }} — {{ $name }}</option>
                            @endforeach
                        </select>
                        @error('coin')<p class="tw-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="tw-two">
                        <div class="tw-field">
                            <label for="tw-qty">Example quantity</label>
                            <input type="number" name="quantity" id="tw-qty" min="0" step="any" value="{{ old('quantity', '0.00') }}">
                            @error('quantity')<p class="tw-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="tw-field">
                            <label for="tw-fee">Example network fee</label>
                            <input type="number" name="fee" id="tw-fee" min="0" step="any" value="{{ old('fee', '0.0001') }}">
                            @error('fee')<p class="tw-error">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="tw-field">
                        <label for="tw-network">Blockchain network</label>
                        <select name="network" id="tw-network">
                            @foreach($networks as $key=>$label)
                                <option value="{{ $key }}" @selected(old('network', 'Bitcoin') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('network')<p class="tw-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="tw-field">
                        <label for="tw-from">Example sender address</label>
                        <input type="text" name="from" id="tw-from" maxlength="200" value="{{ old('from') }}" placeholder="EXAMPLE-SENDER" autocomplete="off">
                        @error('from')<p class="tw-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="tw-field">
                        <label for="tw-to">Example receiver address</label>
                        <input type="text" name="to" id="tw-to" maxlength="200" value="{{ old('to') }}" placeholder="EXAMPLE-RECEIVER" autocomplete="off">
                        @error('to')<p class="tw-error">{{ $message }}</p>@enderror
                        <p class="tw-help">Use classroom examples, never private keys or seed phrases.</p>
                    </div>
                </div>

                <button type="submit" class="tw-button">View classroom simulation →</button>
                <p class="tw-form-note">No transaction will be broadcast by this example interface.</p>
            </form>
        </section>

        <section class="tw-panel tw-preview" aria-label="Live simulation preview">
            <div class="tw-preview-header">
                <h2 class="tw-preview-title">Live preview</h2>
                <span class="tw-live">Updates as you type</span>
            </div>
            <div class="tw-dark">
                <div class="tw-eyebrow">Educational simulation</div>
                <h3 id="tw-prev-title" class="tw-hero-title">Withdrawal amount</h3>
                <div class="tw-money"><span id="tw-prev-amount">−0.00</span> <small id="tw-prev-unit">BTC</small></div>
                <span class="tw-status" id="tw-prev-status">Simulated · Not broadcast</span>
            </div>

            <div id="tw-prev-tx">
                <dl class="tw-rows">
                    <div class="tw-row"><dt>Crypto asset</dt><dd id="tw-prev-coin">BTC</dd></div>
                    <div class="tw-row"><dt>Network</dt><dd id="tw-prev-network">Bitcoin</dd></div>
                    <div class="tw-row"><dt>Sender</dt><dd id="tw-prev-from">Not supplied</dd></div>
                    <div class="tw-row"><dt>Receiver</dt><dd id="tw-prev-to">Not supplied</dd></div>
                    <div class="tw-row"><dt>Network fee</dt><dd id="tw-prev-fee">0.0001 BTC</dd></div>
                    <div class="tw-row"><dt>Transaction hash</dt><dd>None — not on-chain</dd></div>
                </dl>
            </div>
            <div id="tw-prev-balance" hidden>
                <dl class="tw-rows">
                    <div class="tw-row"><dt>Spot account</dt><dd id="tw-prev-spot">$0.00</dd></div>
                    <div class="tw-row"><dt>Funding account</dt><dd>$0.00</dd></div>
                    <div class="tw-row"><dt>Earn account</dt><dd>$0.00</dd></div>
                </dl>
            </div>
            <div class="tw-notice"><strong>Demo only — not proof of payment.</strong> These are illustrative values, not a live blockchain transaction or actual funds.</div>
        </section>
    </div>
    <footer class="tw-footer">Tech in Yoruba · Educational use only</footer>
</main>

<script>
(function () {
    const form = document.getElementById('tw-form');
    if (!form) return;
    const get = id => document.getElementById(id);
    const set = (id, value) => { get(id).textContent = value; };
    const value = id => get(id).value.trim();
    const usd = new Intl.NumberFormat('en-US', {style:'currency', currency:'USD'});

    function update() {
        const mode = form.querySelector('input[name="mode"]:checked')?.value || 'withdrawal';
        const isBalance = mode === 'balance';
        const isDeposit = mode === 'deposit';
        const coin = value('tw-coin');
        const network = get('tw-network');
        const balance = Number(value('tw-balance'));
        const money = usd.format(Number.isFinite(balance) && balance >= 0 ? balance : 0);

        get('tw-balance-field').hidden = !isBalance;
        get('tw-tx-fields').hidden = isBalance;
        get('tw-prev-tx').hidden = isBalance;
        get('tw-prev-balance').hidden = !isBalance;

        set('tw-prev-title', isBalance ? 'Illustrative balance' : (isDeposit ? 'Deposit amount' : 'Withdrawal amount'));
        set('tw-prev-status', isBalance ? 'Sample funds only' : 'Simulated · Not broadcast');
        set('tw-prev-amount', isBalance ? money : (isDeposit ? '+' : '−') + (value('tw-qty') || '0'));
        set('tw-prev-unit', isBalance ? 'USD' : coin);
        set('tw-prev-spot', money);
        set('tw-prev-coin', coin);
        set('tw-prev-network', network.options[network.selectedIndex]?.text || '—');
        set('tw-prev-from', value('tw-from') || 'Not supplied');
        set('tw-prev-to', value('tw-to') || 'Not supplied');
        set('tw-prev-fee', (value('tw-fee') || '0') + ' ' + coin);
    }

    form.addEventListener('input', update);
    form.addEventListener('change', update);
    update();
})();
</script>
@endsection
