@extends('layouts.app')

@section('title', 'Binance')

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
    .bn-page { max-width: 480px; margin: 0 auto; padding-bottom: 40px; }
    .bn-header {
        background: #f0b90b; padding: 24px 16px 20px; text-align: center; color: #1e2329;
    }
    .bn-logo {
        width: 48px; height: 48px; margin: 0 auto 8px;
        background: #1e2329; border-radius: 12px; display: grid; place-items: center;
    }
    .bn-logo svg { width: 26px; height: 26px; }
    .bn-header h1 { margin: 0; font-size: 18px; font-weight: 700; }
    .bn-header p { margin: 4px 0 0; font-size: 12px; opacity: .8; }
    .bn-body { padding: 16px; }
    .bn-label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 8px; color: #1e2329; }
    .bn-modes, .bn-theme { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-bottom: 16px; }
    .bn-theme { grid-template-columns: 1fr 1fr; }
    .bn-modes label, .bn-theme label {
        display: flex; align-items: center; justify-content: center;
        padding: 12px 4px; border: 1.5px solid #eaecef; border-radius: 10px;
        font-size: 13px; font-weight: 600; cursor: pointer; background: #fff; text-align: center;
    }
    .bn-modes input, .bn-theme input { display: none; }
    .bn-modes label:has(input:checked) { background: #f0b90b; border-color: #f0b90b; }
    .bn-theme label:has(input:checked) { background: #1e2329; color: #fff; border-color: #1e2329; }
    .bn-field { margin-bottom: 14px; }
    .bn-field input, .bn-field select {
        width: 100%; padding: 12px 14px; border: 1.5px solid #eaecef; border-radius: 10px;
        font-size: 15px; background: #fff; color: #1e2329;
    }
    .bn-field input:focus, .bn-field select:focus { outline: none; border-color: #f0b90b; }
    .bn-field select {
        appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23666' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
        background-repeat: no-repeat; background-position: right 14px center; padding-right: 36px;
    }
    .bn-submit {
        width: 100%; padding: 14px; background: #f0b90b; border: 0; border-radius: 10px;
        font-size: 15px; font-weight: 700; color: #1e2329; cursor: pointer; margin-top: 8px;
    }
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
            <label><input type="radio" name="mode" value="withdrawal" checked> Withdrawal</label>
            <label><input type="radio" name="mode" value="deposit"> Deposit</label>
            <label><input type="radio" name="mode" value="balance"> Balance</label>
        </div>

        <div class="bn-label">Theme</div>
        <div class="bn-theme">
            <label><input type="radio" name="theme" value="dark" checked> Dark</label>
            <label><input type="radio" name="theme" value="light"> Light</label>
        </div>

        <div id="balanceFields" style="display:none;">
            <div class="bn-field">
                <label class="bn-label">Total Balance (USD)</label>
                <input type="text" name="balance" value="{{ old('balance', '3001.16') }}">
            </div>
        </div>

        <div id="txFields">
            <div class="bn-field">
                <label class="bn-label">Coin</label>
                <select name="coin">
                    @foreach($coins as $symbol => $name)
                        <option value="{{ $symbol }}" @selected(old('coin', 'USDT') === $symbol)>{{ $symbol }} — {{ $name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="bn-field">
                <label class="bn-label">Quantity</label>
                <input type="text" name="quantity" value="{{ old('quantity', '100') }}">
            </div>

            <div class="bn-field">
                <label class="bn-label">Network</label>
                <select name="network">
                    @foreach($networks as $key => $label)
                        <option value="{{ $key }}" @selected(old('network', 'BSC') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="bn-field">
                <label class="bn-label">Network Fee</label>
                <input type="text" name="fee" value="{{ old('fee', '0.33') }}">
            </div>

            <div class="bn-field">
                <label class="bn-label">Receiver Address</label>
                <input type="text" name="to" placeholder="0x... or bc1..." value="{{ old('to') }}">
            </div>

            <div class="bn-field">
                <label class="bn-label">Sender Address (optional)</label>
                <input type="text" name="from" placeholder="0x... or bc1..." value="{{ old('from') }}">
            </div>

            <div class="bn-field">
                <label class="bn-label">TxID (optional — leave blank to auto-generate)</label>
                <input type="text" name="txid" placeholder="0x..." value="{{ old('txid') }}">
            </div>

            <div class="bn-field">
                <label class="bn-label">Date (optional)</label>
                <input type="text" name="date" placeholder="{{ now()->format('Y-m-d H:i:s') }}" value="{{ old('date') }}">
            </div>
        </div>

        <button type="submit" class="bn-submit">Generate</button>
    </form>
</div>

<script>
(function () {
    var modes = document.querySelectorAll('input[name="mode"]');
    var bal = document.getElementById('balanceFields');
    var tx = document.getElementById('txFields');

    function toggle() {
        var mode = document.querySelector('input[name="mode"]:checked').value;
        bal.style.display = mode === 'balance' ? 'block' : 'none';
        tx.style.display = mode === 'balance' ? 'none' : 'block';
    }

    modes.forEach(function (m) { m.addEventListener('change', toggle); });
    toggle();
})();
</script>
@endsection