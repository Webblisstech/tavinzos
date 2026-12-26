@extends('layouts.app')

@section('title', 'Binance Receipt')

@section('content')
@php
    $coins = [
        'BTC' => 'Bitcoin',
        'ETH' => 'Ethereum',
        'USDT' => 'Tether',
        'BNB' => 'BNB',
        'SOL' => 'Solana',
        'XRP' => 'XRP',
        'USDC' => 'USD Coin',
        'ADA' => 'Cardano',
        'DOGE' => 'Dogecoin',
        'TRX' => 'TRON',
        'TON' => 'Toncoin',
        'DOT' => 'Polkadot',
        'MATIC' => 'Polygon',
        'LTC' => 'Litecoin',
        'AVAX' => 'Avalanche',
        'SHIB' => 'Shiba Inu',
        'LINK' => 'Chainlink',
        'BCH' => 'Bitcoin Cash',
        'UNI' => 'Uniswap',
        'ATOM' => 'Cosmos',
    ];

    $networks = [
        'Bitcoin' => 'Bitcoin',
        'ERC20' => 'Ethereum (ERC20)',
        'TRC20' => 'TRON (TRC20)',
        'BEP20' => 'BNB Smart Chain (BEP20)',
        'BSC' => 'BSC',
        'SOL' => 'Solana',
        'POLYGON' => 'Polygon',
        'ARBITRUM' => 'Arbitrum One',
        'OPTIMISM' => 'Optimism',
        'AVAXC' => 'Avalanche C-Chain',
        'BASE' => 'Base',
        'TON' => 'TON',
        'Lightning' => 'Lightning Network',
    ];
@endphp

<style>
    .bn-wrap {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0;
        max-width: 1100px;
        margin: 0 auto;
        min-height: 80vh;
        background: #fff;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 4px 24px rgba(0,0,0,.08);
    }
    @media (max-width: 900px) {
        .bn-wrap { grid-template-columns: 1fr; }
    }
    .bn-form { background: #fff; padding: 0 0 32px; }
    .bn-header {
        background: #f0b90b;
        padding: 32px 28px 28px;
        text-align: center;
        color: #1e2329;
    }
    .bn-logo {
        width: 56px; height: 56px; margin: 0 auto 12px;
        background: #1e2329; border-radius: 14px;
        display: grid; place-items: center;
    }
    .bn-logo svg { width: 32px; height: 32px; }
    .bn-header h1 { margin: 0; font-size: 22px; font-weight: 600; }
    .bn-header p { margin: 6px 0 0; font-size: 13px; opacity: .7; }
    .bn-fields { padding: 24px 28px 0; }
    .bn-field { margin-bottom: 18px; }
    .bn-field label {
        display: block; font-size: 13px; font-weight: 600;
        color: #1e2329; margin-bottom: 6px;
    }
    .bn-field label span { color: #f6465d; }
    .bn-field input, .bn-field select {
        width: 100%; padding: 12px 14px;
        border: 1px solid #eaecef; border-radius: 8px;
        font-size: 14px; background: #fff; color: #1e2329;
    }
    .bn-field select {
        appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23666' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 14px center;
        padding-right: 36px;
    }
    .bn-field input:focus, .bn-field select:focus { outline: none; border-color: #f0b90b; }
    .bn-modes { display: flex; gap: 8px; }
    .bn-modes label {
        flex: 1; display: flex; align-items: center; justify-content: center;
        padding: 12px; border: 1px solid #eaecef; border-radius: 8px;
        cursor: pointer; font-weight: 600; margin: 0;
    }
    .bn-modes input { margin-right: 6px; }
    .bn-submit {
        width: 100%; margin-top: 8px; padding: 14px;
        background: #f0b90b; border: 0; border-radius: 8px;
        font-size: 15px; font-weight: 600; color: #1e2329; cursor: pointer;
    }
    .bn-submit:hover { background: #d9a60a; }
    .bn-preview { background: #0b0e11; color: #eaecef; padding: 28px 24px; min-height: 500px; }
    .bn-preview-head {
        display: flex; justify-content: space-between; align-items: center;
        font-size: 12px; color: #848e9c; margin-bottom: 20px;
    }
    .bn-preview-card { background: #1e2329; border-radius: 12px; padding: 24px 20px; }
    .bn-preview-title { text-align: center; font-size: 16px; font-weight: 600; margin-bottom: 20px; }
    .bn-amount { text-align: center; font-size: 32px; font-weight: 600; margin-bottom: 6px; }
    .bn-status {
        text-align: center; font-size: 13px; color: #0ecb81; margin-bottom: 16px;
        display: flex; align-items: center; justify-content: center; gap: 6px;
    }
    .bn-status::before { content: ""; width: 8px; height: 8px; background: #0ecb81; border-radius: 50%; }
    .bn-note { text-align: center; font-size: 12px; color: #848e9c; margin-bottom: 24px; line-height: 1.5; }
    .bn-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #2b3139; font-size: 13px; }
    .bn-row:last-child { border-bottom: 0; }
    .bn-row span:first-child { color: #848e9c; }
    .bn-row span:last-child { font-weight: 500; text-align: right; max-width: 60%; word-break: break-all; }
</style>

<div class="bn-wrap">
    <div class="bn-form">
        <div class="bn-header">
            <div class="bn-logo">
                <svg viewBox="0 0 32 32" fill="#f0b90b"><path d="M16 4l3.2 3.2-6.4 6.4-3.2-3.2L16 4zm6.4 6.4L16 16.8l-3.2-3.2 6.4-6.4 3.2 3.2zM9.6 16l3.2 3.2L6.4 25.6 3.2 22.4 9.6 16zm12.8 0l6.4 6.4-3.2 3.2-6.4-6.4 3.2-3.2zM16 19.2l3.2 3.2L16 25.6l-3.2-3.2L16 19.2z"/></svg>
            </div>
            <h1>Binance receipt</h1>
            <p>Fill a Binance-styled transaction receipt</p>
        </div>

        <form method="POST" action="{{ route('food.generate', $brand) }}" class="bn-fields" id="bnForm">
            @csrf

            <div class="bn-field">
                <label>Type</label>
                <div class="bn-modes">
                    <label>
                        <input type="radio" name="mode" value="withdrawal" checked>
                        Withdrawal
                    </label>
                    <label>
                        <input type="radio" name="mode" value="deposit">
                        Deposit
                    </label>
                </div>
            </div>

            <div class="bn-field">
                <label>Coin <span>*</span></label>
                <select name="coin" id="bnCoin" required>
                    @foreach($coins as $symbol => $name)
                        <option value="{{ $symbol }}" @selected(old('coin', 'BTC') === $symbol)>{{ $symbol }} — {{ $name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="bn-field">
                <label>Quantity <span>*</span></label>
                <input type="text" name="quantity" id="bnQty" value="{{ old('quantity', '0.00') }}" required>
            </div>

            <div class="bn-field">
                <label>Network <span>*</span></label>
                <select name="network" id="bnNetwork" required>
                    @foreach($networks as $key => $label)
                        <option value="{{ $key }}" @selected(old('network', 'Bitcoin') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="bn-field">
                <label>Network fee</label>
                <input type="text" name="fee" id="bnFee" value="{{ old('fee', '0.0001') }}">
            </div>

            <div class="bn-field">
                <label>Receiver's wallet address <span>*</span></label>
                <input type="text" name="to" id="bnTo" placeholder="0x... or bc1..." value="{{ old('to') }}" required>
            </div>

            <div class="bn-field">
                <label>Sender's wallet address</label>
                <input type="text" name="from" id="bnFrom" placeholder="0x... or bc1..." value="{{ old('from') }}">
            </div>

            <button type="submit" class="bn-submit">Generate Binance receipt</button>
        </form>
    </div>

    <div class="bn-preview">
        <div class="bn-preview-head">
            <span>BINANCE RECEIPT</span>
            <span id="prevModeLabel">Withdrawal</span>
        </div>
        <div class="bn-preview-card">
            <div class="bn-preview-title" id="prevTitle">Withdrawal Details</div>
            <div class="bn-amount" id="prevAmount">-0.00 BTC</div>
            <div class="bn-status">Completed</div>
            <div class="bn-note">Crypto transferred out of Binance.</div>
            <div class="bn-row"><span>Coin</span><span id="prevCoin">BTC</span></div>
            <div class="bn-row"><span>Network</span><span id="prevNetwork">Bitcoin</span></div>
            <div class="bn-row"><span>Address</span><span id="prevTo">—</span></div>
            <div class="bn-row"><span>Amount</span><span id="prevQty">0.00 BTC</span></div>
            <div class="bn-row"><span>Network fee</span><span id="prevFee">0.0001 BTC</span></div>
            <div class="bn-row"><span>Wallet</span><span>Spot Wallet</span></div>
            <div class="bn-row"><span>Date</span><span>{{ now()->format('Y-m-d H:i:s') }}</span></div>
        </div>
    </div>
</div>

<script>
(function () {
    var modes = document.querySelectorAll('input[name="mode"]');
    var coin = document.getElementById('bnCoin');
    var qty = document.getElementById('bnQty');
    var network = document.getElementById('bnNetwork');
    var fee = document.getElementById('bnFee');
    var to = document.getElementById('bnTo');

    function update() {
        var mode = document.querySelector('input[name="mode"]:checked').value;
        var c = coin.value;
        var q = qty.value || '0';
        var n = network.options[network.selectedIndex].text;
        var f = fee.value || '0';
        var addr = to.value || '—';
        var isDeposit = mode === 'deposit';

        document.getElementById('prevModeLabel').textContent = isDeposit ? 'Deposit' : 'Withdrawal';
        document.getElementById('prevTitle').textContent = isDeposit ? 'Deposit Details' : 'Withdrawal Details';
        document.getElementById('prevAmount').textContent = (isDeposit ? '' : '-') + q + ' ' + c;
        document.getElementById('prevCoin').textContent = c;
        document.getElementById('prevNetwork').textContent = n;
        document.getElementById('prevTo').textContent = addr;
        document.getElementById('prevQty').textContent = q + ' ' + c;
        document.getElementById('prevFee').textContent = f + ' ' + c;
    }

    modes.forEach(function (m) { m.addEventListener('change', update); });
    [coin, qty, network, fee, to].forEach(function (el) {
        el.addEventListener('input', update);
        el.addEventListener('change', update);
    });
    update();
})();
</script>
@endsection