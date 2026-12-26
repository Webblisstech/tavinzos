@extends('layouts.app')

@section('title', 'Binance Withdrawal')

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
    .bn-page { max-width: 420px; margin: 0 auto; padding-bottom: 40px; }
    .bn-header {
        background: #f0b90b; padding: 28px 16px 24px; text-align: center; color: #1e2329;
    }
    .bn-logo {
        width: 52px; height: 52px; margin: 0 auto 10px;
        background: #1e2329; border-radius: 14px; display: grid; place-items: center;
    }
    .bn-logo svg { width: 28px; height: 28px; }
    .bn-header h1 { margin: 0; font-size: 20px; font-weight: 700; }
    .bn-header p { margin: 4px 0 0; font-size: 13px; opacity: .8; }
    .bn-body { padding: 20px 16px; }
    .bn-field { margin-bottom: 16px; }
    .bn-field label {
        display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: #1e2329;
    }
    .bn-field input, .bn-field select {
        width: 100%; padding: 13px 14px; border: 1.5px solid #eaecef; border-radius: 10px;
        font-size: 15px; background: #fff; color: #1e2329;
    }
    .bn-field input:focus, .bn-field select:focus { outline: none; border-color: #f0b90b; }
    .bn-field select {
        appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23666' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
        background-repeat: no-repeat; background-position: right 14px center; padding-right: 36px;
    }
    .bn-submit {
        width: 100%; padding: 15px; background: #f0b90b; border: 0; border-radius: 10px;
        font-size: 15px; font-weight: 700; color: #1e2329; cursor: pointer; margin-top: 8px;
    }
    .bn-submit:hover { background: #d9a60a; }
</style>

<div class="bn-page">
    <div class="bn-header">
        <div class="bn-logo">
            <svg viewBox="0 0 32 32" fill="#f0b90b"><path d="M16 4l3.2 3.2-6.4 6.4-3.2-3.2L16 4zm6.4 6.4L16 16.8l-3.2-3.2 6.4-6.4 3.2 3.2zM9.6 16l3.2 3.2L6.4 25.6 3.2 22.4 9.6 16zm12.8 0l6.4 6.4-3.2 3.2-6.4-6.4 3.2-3.2zM16 19.2l3.2 3.2L16 25.6l-3.2-3.2L16 19.2z"/></svg>
        </div>
        <h1>Binance Withdrawal</h1>
        <p>Generate a withdrawal receipt</p>
    </div>

    <form method="POST" action="{{ route('food.generate', $brand) }}" class="bn-body">
        @csrf

        <div class="bn-field">
            <label>Coin</label>
            <select name="coin" required>
                @foreach($coins as $symbol => $name)
                    <option value="{{ $symbol }}" @selected(old('coin', 'USDT') === $symbol)>{{ $symbol }} — {{ $name }}</option>
                @endforeach
            </select>
        </div>

        <div class="bn-field">
            <label>Quantity</label>
            <input type="text" name="quantity" value="{{ old('quantity', '100') }}" required>
        </div>

        <div class="bn-field">
            <label>Network</label>
            <select name="network" required>
                @foreach($networks as $key => $label)
                    <option value="{{ $key }}" @selected(old('network', 'BSC') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="bn-field">
            <label>Network Fee</label>
            <input type="text" name="fee" value="{{ old('fee', '0.33') }}">
        </div>

        <div class="bn-field">
            <label>Receiver Address</label>
            <input type="text" name="to" placeholder="0x... or bc1..." value="{{ old('to') }}" required>
        </div>

        <div class="bn-field">
            <label>TxID (optional — auto-generated if blank)</label>
            <input type="text" name="txid" placeholder="0x..." value="{{ old('txid') }}">
        </div>

        <div class="bn-field">
            <label>Date (optional)</label>
            <input type="text" name="date" placeholder="{{ now()->format('Y-m-d H:i:s') }}" value="{{ old('date') }}">
        </div>

        <button type="submit" class="bn-submit">Generate Withdrawal Receipt</button>
    </form>
</div>
@endsection