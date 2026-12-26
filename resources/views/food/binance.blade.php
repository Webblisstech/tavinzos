@extends('layouts.app')

@section('title', 'Binance')

@section('content')
@php
    $coins = [
        'BTC' => 'Bitcoin', 'ETH' => 'Ethereum', 'USDT' => 'Tether', 'BNB' => 'BNB',
        'SOL' => 'Solana', 'XRP' => 'XRP', 'USDC' => 'USD Coin', 'ADA' => 'Cardano',
        'DOGE' => 'Dogecoin', 'TRX' => 'TRON', 'TON' => 'Toncoin', 'DOT' => 'Polkadot',
        'MATIC' => 'Polygon', 'LTC' => 'Litecoin', 'AVAX' => 'Avalanche', 'SHIB' => 'Shiba Inu',
    ];
    $networks = [
        'Bitcoin' => 'Bitcoin', 'ERC20' => 'ERC20', 'TRC20' => 'TRC20',
        'BEP20' => 'BEP20', 'BSC' => 'BSC', 'SOL' => 'Solana', 'POLYGON' => 'Polygon',
    ];
@endphp

<style>
    .bn-page { max-width: 480px; margin: 0 auto; padding: 0 0 40px; }
    .bn-header {
        background: #f0b90b;
        padding: 24px 16px 20px;
        text-align: center;
        color: #1e2329;
        border-radius: 0 0 16px 16px;
    }
    .bn-logo {
        width: 48px; height: 48px; margin: 0 auto 8px;
        background: #1e2329; border-radius: 12px;
        display: grid; place-items: center;
    }
    .bn-logo svg { width: 26px; height: 26px; }
    .bn-header h1 { margin: 0; font-size: 18px; font-weight: 700; }
    .bn-header p { margin: 4px 0 0; font-size: 12px; opacity: .8; }
    .bn-body { padding: 16px; }
    .bn-label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 8px; color: #1e2329; }
    .bn-modes { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-bottom: 16px; }
    .bn-modes label {
        display: flex; align-items: center; justify-content: center;
        padding: 12px 4px; border: 1.5px solid #eaecef; border-radius: 10px;
        font-size: 13px; font-weight: 600; cursor: pointer; background: #fff;
        text-align: center;
    }
    .bn-modes input { display: none; }
    .bn-modes input:checked + span,
    .bn-modes label:has(input:checked) {
        background: #f0b90b; border-color: #f0b90b; color: #1e2329;
    }
    .bn-field { margin-bottom: 14px; }
    .bn-field input, .bn-field select {
        width: 100%; padding: 12px 14px;
        border: 1.5px solid #eaecef; border-radius: 10px;
        font-size: 15px; background: #fff;
    }
    .bn-field input:focus, .bn-field select:focus { outline: none; border-color: #f0b90b; }
    .bn-theme { display: flex; gap: 8px; margin-bottom: 16px; }
    .bn-theme label {
        flex: 1; display: flex; align-items: center; justify-content: center;
        padding: 10px; border: 1.5px solid #eaecef; border-radius: 10px;
        font-size: 13px; font-weight: 600; cursor: pointer; background: #fff;
    }
    .bn-theme input { display: none; }
    .bn-theme input:checked + span,
    .bn-theme label:has(input:checked) { background: #1e2329; color: #fff; border-color: #1e2329; }
    .bn-submit {
        width: 100%; padding: 14px; background: #f0b90b; border: 0;
        border-radius: 10px; font-size: 15px; font-weight: 700; color: #1e2329; cursor: pointer;
    }
    .bn-preview {
        margin-top: 16px; border-radius: 12px; overflow: hidden;
        background: #1e2329; color: #eaecef; padding: 16px;
    }
    .bn-preview.light { background: #fff; color: #1e2329; border: 1px solid #eaecef; }
    .bn-prev-amt { font-size: 28px; font-weight: 700; margin: 8px 0; }
</style>

<div class="bn-page">
    <div class="bn-header">
        <div class="bn-logo">
            <svg viewBox="0 0 32 32" fill="#f0b90b"><path d="M16 4l3.2 3.2-6.4 6.4-3.2-3.2L16 4zm6.4 6.4L16 16.8l-3.2-3.2 6.4-6.4 3.2 3.2zM9.6 16l3.2 3.2L6.4 25.6 3.2 22.4 9.6 16zm12.8 0l6.4 6.4-3.2 3.2-6.4-6.4 3.2-3.2zM16 19.2l3.2 3.2L16 25.6l-3.2-3.2L16 19.2z"/></svg>
        </div>
        <h1>Binance</h1>
        <p>Generate withdrawal, deposit or balance</p>
    </div>

    <form method="POST" action="{{ route('food.generate', $brand) }}" class="bn-body">
        @csrf

        <div class="bn-label">Type</div>
        <div class="bn-modes">
            <label><input type="radio" name="mode" value="withdrawal" checked><span>Withdrawal</span></label>
            <label><input type="radio" name="mode" value="deposit"><span>Deposit</span></label>
            <label><input type="radio" name="mode" value="balance"><span>Balance</span></label>
        </div>

        <div class="bn-label">Theme</div>
        <div class="bn-theme">
            <label><input type="radio" name="theme" value="dark" checked><span>Dark</span></label>
            <label><input type="radio" name="theme" value="light"><span>Light</span></label>
        </div>

        <div id="balanceFields" style="display:none;">
            <div class="bn-field">
                <label class="bn-label">Total Balance (USD)</label>
                <input type="text" name="balance" id="bnBalance" value="{{ old('balance', '0.12212324') }}">
            </div>
        </div>

        <div id="txFields">
            <div class="bn-field">
                <label class="bn-label">Coin</label>
                <select name="coin" id="bnCoin">
                    @foreach($coins as $s => $n)
                        <option value="{{ $s }}">{{ $s }} — {{ $n }}</option>
                    @endforeach
                </select>
            </div>
            <div class="bn-field">
                <label class="bn-label">Quantity</label>
                <input type="text" name="quantity" id="bnQty" value="{{ old('quantity', '100') }}">
            </div>
            <div class="bn-field">
                <label class="bn-label">Network</label>
                <select name="network" id="bnNetwork">
                    @foreach($networks as $k => $l)
                        <option value="{{ $k }}">{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="bn-field">
                <label class="bn-label">Address</label>
                <input type="text" name="to" id="bnTo" placeholder="0x... or bc1...">
            </div>
        </div>

        <button type="submit" class="bn-submit">Generate</button>
    </form>

    <div class="bn-preview" id="preview">
        <div style="font-size:12px;opacity:.6;margin-bottom:4px;" id="prevMode">Withdrawal</div>
        <div class="bn-prev-amt" id="prevAmt">-100 USDT</div>
        <div style="font-size:13px;color:#0ecb81;">Completed</div>
    </div>
</div>

<script>
(function() {
    var modes = document.querySelectorAll('input[name="mode"]');
    var themes = document.querySelectorAll('input[name="theme"]');
    var balFields = document.getElementById('balanceFields');
    var txFields = document.getElementById('txFields');
    var preview = document.getElementById('preview');

    function update() {
        var mode = document.querySelector('input[name="mode"]:checked').value;
        var theme = document.querySelector('input[name="theme"]:checked').value;
        var isBal = mode === 'balance';

        balFields.style.display = isBal ? 'block' : 'none';
        txFields.style.display = isBal ? 'none' : 'block';

        preview.classList.toggle('light', theme === 'light');
        document.getElementById('prevMode').textContent = mode.charAt(0).toUpperCase() + mode.slice(1);

        if (isBal) {
            var b = document.getElementById('bnBalance').value || '0';
            document.getElementById('prevAmt').textContent = '$' + b;
        } else {
            var c = document.getElementById('bnCoin').value;
            var q = document.getElementById('bnQty').value || '0';
            document.getElementById('prevAmt').textContent = (mode === 'deposit' ? '' : '-') + q + ' ' + c;
        }
    }

    modes.forEach(function(m) { m.addEventListener('change', update); });
    themes.forEach(function(t) { t.addEventListener('change', update); });
    document.getElementById('bnBalance').addEventListener('input', update);
    document.getElementById('bnCoin').addEventListener('change', update);
    document.getElementById('bnQty').addEventListener('input', update);
    update();
})();
</script>
@endsection