@extends('layouts.app')

@section('title', 'Binance Receipt')

@section('content')
@php
    $coins = [
        'BTC' => 'Bitcoin', 'ETH' => 'Ethereum', 'USDT' => 'Tether', 'BNB' => 'BNB',
        'SOL' => 'Solana', 'XRP' => 'XRP', 'USDC' => 'USD Coin', 'ADA' => 'Cardano',
        'DOGE' => 'Dogecoin', 'TRX' => 'TRON', 'TON' => 'Toncoin', 'DOT' => 'Polkadot',
        'MATIC' => 'Polygon', 'LTC' => 'Litecoin', 'AVAX' => 'Avalanche', 'SHIB' => 'Shiba Inu',
        'LINK' => 'Chainlink', 'BCH' => 'Bitcoin Cash', 'UNI' => 'Uniswap', 'ATOM' => 'Cosmos',
    ];
    $networks = [
        'Bitcoin' => 'Bitcoin', 'ERC20' => 'Ethereum (ERC20)', 'TRC20' => 'TRON (TRC20)',
        'BEP20' => 'BNB Smart Chain (BEP20)', 'BSC' => 'BSC', 'SOL' => 'Solana',
        'POLYGON' => 'Polygon', 'ARBITRUM' => 'Arbitrum One', 'OPTIMISM' => 'Optimism',
        'AVAXC' => 'Avalanche C-Chain', 'BASE' => 'Base', 'TON' => 'TON', 'Lightning' => 'Lightning Network',
    ];
@endphp

<style>
    .bn-wrap {
        display: grid;
        grid-template-columns: 1fr;
        max-width: 1100px;
        margin: 0 auto;
        background: #fff;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 4px 24px rgba(0,0,0,.08);
    }
    @media (min-width: 900px) {
        .bn-wrap { grid-template-columns: 1fr 1fr; }
    }
    .bn-form { background: #fff; padding-bottom: 24px; }
    .bn-header {
        background: #f0b90b;
        padding: 28px 20px 24px;
        text-align: center;
        color: #1e2329;
    }
    .bn-logo {
        width: 52px; height: 52px; margin: 0 auto 10px;
        background: #1e2329; border-radius: 12px;
        display: grid; place-items: center;
    }
    .bn-logo svg { width: 28px; height: 28px; }
    .bn-header h1 { margin: 0; font-size: 20px; font-weight: 600; }
    .bn-header p { margin: 4px 0 0; font-size: 13px; opacity: .75; }
    .bn-fields { padding: 20px 16px 0; }
    @media (min-width: 600px) { .bn-fields { padding: 24px 28px 0; } }
    .bn-field { margin-bottom: 16px; }
    .bn-field label {
        display: block; font-size: 13px; font-weight: 600;
        color: #1e2329; margin-bottom: 6px;
    }
    .bn-field label span { color: #f6465d; }
    .bn-field input, .bn-field select {
        width: 100%; padding: 12px 14px;
        border: 1px solid #eaecef; border-radius: 8px;
        font-size: 15px; background: #fff; color: #1e2329;
        -webkit-appearance: none; appearance: none;
    }
    .bn-field select {
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23666' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 14px center;
        padding-right: 36px;
    }
    .bn-field input:focus, .bn-field select:focus { outline: none; border-color: #f0b90b; }
    .bn-modes { display: flex; flex-wrap: wrap; gap: 8px; }
    .bn-modes label {
        flex: 1 1 calc(33% - 8px); min-width: 90px;
        display: flex; align-items: center; justify-content: center;
        padding: 12px 8px; border: 1px solid #eaecef; border-radius: 8px;
        cursor: pointer; font-weight: 600; font-size: 13px; margin: 0;
    }
    .bn-modes input { margin-right: 4px; }
    .bn-submit {
        width: 100%; margin-top: 8px; padding: 14px;
        background: #f0b90b; border: 0; border-radius: 8px;
        font-size: 15px; font-weight: 600; color: #1e2329; cursor: pointer;
    }
    .bn-submit:hover { background: #d9a60a; }
    .bn-preview {
        background: #0b0e11; color: #eaecef;
        padding: 20px 16px; min-height: 400px;
    }
    @media (min-width: 900px) { .bn-preview { padding: 28px 24px; } }
    .bn-preview-head {
        display: flex; justify-content: space-between; align-items: center;
        font-size: 12px; color: #848e9c; margin-bottom: 16px;
    }
    .bn-preview-card { background: #1e2329; border-radius: 12px; padding: 20px 16px; }
    .bn-preview-title { text-align: center; font-size: 15px; font-weight: 600; margin-bottom: 16px; }
    .bn-amount { text-align: center; font-size: 28px; font-weight: 600; margin-bottom: 6px; }
    .bn-status {
        text-align: center; font-size: 13px; color: #0ecb81; margin-bottom: 12px;
        display: flex; align-items: center; justify-content: center; gap: 6px;
    }
    .bn-status::before { content: ""; width: 8px; height: 8px; background: #0ecb81; border-radius: 50%; }
    .bn-note { text-align: center; font-size: 12px; color: #848e9c; margin-bottom: 16px; line-height: 1.4; }
    .bn-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #2b3139; font-size: 13px; }
    .bn-row:last-child { border-bottom: 0; }
    .bn-row span:first-child { color: #848e9c; }
    .bn-row span:last-child { font-weight: 500; text-align: right; max-width: 55%; word-break: break-all; }
</style>

<div class="bn-wrap">
    <div class="bn-form">
        <div class="bn-header">
            <div class="bn-logo">
                <svg viewBox="0 0 32 32" fill="#f0b90b"><path d="M16 4l3.2 3.2-6.4 6.4-3.2-3.2L16 4zm6.4 6.4L16 16.8l-3.2-3.2 6.4-6.4 3.2 3.2zM9.6 16l3.2 3.2L6.4 25.6 3.2 22.4 9.6 16zm12.8 0l6.4 6.4-3.2 3.2-6.4-6.4 3.2-3.2zM16 19.2l3.2 3.2L16 25.6l-3.2-3.2L16 19.2z"/></svg>
            </div>
            <h1>Binance</h1>
            <p>Generate withdrawal, deposit or balance</p>
        </div>

        <form method="POST" action="{{ route('food.generate', $brand) }}" class="bn-fields" id="bnForm">
            @csrf

            <div class="bn-field">
                <label>Type</label>
                <div class="bn-modes">
                    <label><input type="radio" name="mode" value="withdrawal" checked> Withdrawal</label>
                    <label><input type="radio" name="mode" value="deposit"> Deposit</label>
                    <label><input type="radio" name="mode" value="balance"> Balance</label>
                </div>
            </div>

            <div class="bn-field" id="balanceField" style="display:none;">
                <label>Total Balance (USD)</label>
                <input type="text" name="balance" id="bnBalance" value="{{ old('balance', '3001.16') }}">
            </div>

            <div id="txFields">
                <div class="bn-field">
                    <label>Coin <span>*</span></label>
                    <select name="coin" id="bnCoin">
                        @foreach($coins as $symbol => $name)
                            <option value="{{ $symbol }}" @selected(old('coin', 'BTC') === $symbol)>{{ $symbol }} — {{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="bn-field">
                    <label>Quantity</label>
                    <input type="text" name="quantity" id="bnQty" value="{{ old('quantity', '0.00') }}">
                </div>
                <div class="bn-field">
                    <label>Network</label>
                    <select name="network" id="bnNetwork">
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
                    <label>Receiver's wallet address</label>
                    <input type="text" name="to" id="bnTo" placeholder="0x... or bc1..." value="{{ old('to') }}">
                </div>
                <div class="bn-field">
                    <label>Sender's wallet address</label>
                    <input type="text" name="from" id="bnFrom" placeholder="0x... or bc1..." value="{{ old('from') }}">
                </div>
            </div>

            <button type="submit" class="bn-submit">Generate</button>
        </form>
    </div>

    <div class="bn-preview">
        <div class="bn-preview-head">
            <span>BINANCE</span>
            <span id="prevModeLabel">Withdrawal</span>
        </div>
        <div class="bn-preview-card">
            <div class="bn-preview-title" id="prevTitle">Withdrawal Details</div>
            <div class="bn-amount" id="prevAmount">-0.00 BTC</div>
            <div class="bn-status">Completed</div>
            <div class="bn-note" id="prevNote">Crypto transferred out of Binance.</div>
            <div class="bn-row"><span>Coin</span><span id="prevCoin">BTC</span></div>
            <div class="bn-row"><span>Network</span><span id="prevNetwork">Bitcoin</span></div>
            <div class="bn-row"><span>Address</span><span id="prevTo">—</span></div>
            <div class="bn-row"><span>Amount</span><span id="prevQty">0.00 BTC</span></div>
            <div class="bn-row"><span>Fee</span><span id="prevFee">0.0001 BTC</span></div>
        </div>
    </div>
</div>

<script>
(function () {
    var modes = document.querySelectorAll('input[name="mode"]');
    var balanceField = document.getElementById('balanceField');
    var txFields = document.getElementById('txFields');
    var coin = document.getElementById('bnCoin');
    var qty = document.getElementById('bnQty');
    var network = document.getElementById('bnNetwork');
    var fee = document.getElementById('bnFee');
    var to = document.getElementById('bnTo');
    var balance = document.getElementById('bnBalance');

    function update() {
        var mode = document.querySelector('input[name="mode"]:checked').value;
        var isBalance = mode === 'balance';
        var isDeposit = mode === 'deposit';

        balanceField.style.display = isBalance ? 'block' : 'none';
        txFields.style.display = isBalance ? 'none' : 'block';

        document.getElementById('prevModeLabel').textContent = isBalance ? 'Balance' : (isDeposit ? 'Deposit' : 'Withdrawal');
        document.getElementById('prevTitle').textContent = isBalance ? 'Wallet Overview' : (isDeposit ? 'Deposit Details' : 'Withdrawal Details');

        if (isBalance) {
            document.getElementById('prevAmount').textContent = '$' + (balance.value || '0.00');
            document.getElementById('prevNote').textContent = "Today's PNL +$0.00(+0.00%)";
            document.getElementById('prevCoin').textContent = '—';
            document.getElementById('prevNetwork').textContent = '—';
            document.getElementById('prevTo').textContent = '—';
            document.getElementById('prevQty').textContent = '—';
            document.getElementById('prevFee').textContent = '—';
        } else {
            var c = coin.value;
            var q = qty.value || '0';
            var n = network.options[network.selectedIndex].text;
            var f = fee.value || '0';
            var addr = to.value || '—';
            document.getElementById('prevAmount').textContent = (isDeposit ? '' : '-') + q + ' ' + c;
            document.getElementById('prevNote').textContent = isDeposit ? 'Deposit succeeded.' : 'Crypto transferred out of Binance.';
            document.getElementById('prevCoin').textContent = c;
            document.getElementById('prevNetwork').textContent = n;
            document.getElementById('prevTo').textContent = addr;
            document.getElementById('prevQty').textContent = q + ' ' + c;
            document.getElementById('prevFee').textContent = f + ' ' + c;
        }
    }

    modes.forEach(function (m) { m.addEventListener('change', update); });
    [coin, qty, network, fee, to, balance].forEach(function (el) {
        if (el) {
            el.addEventListener('input', update);
            el.addEventListener('change', update);
        }
    });
    update();
})();
</script>
@endsection