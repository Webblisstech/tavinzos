@extends('layouts.app')

@section('title', 'Binance')

@section('content')
@php
    $mode = $data['mode'] ?? 'withdrawal';
    $theme = $data['theme'] ?? 'dark';
    $isLight = $theme === 'light';
    $isDeposit = $mode === 'deposit';
    $isBalance = $mode === 'balance';
    $coin = $data['coin'] ?? 'USDT';
    $qty = $data['quantity'] ?? '0';
    $network = $data['network'] ?? 'BSC';
    $to = $data['to'] ?? '—';
    $balance = $data['balance'] ?? '0.12212324';
    $txid = '0x' . bin2hex(random_bytes(20));
    $date = now()->format('Y-m-d H:i:s');
    $bg = $isLight ? '#fff' : '#1e2329';
    $fg = $isLight ? '#1e2329' : '#eaecef';
    $muted = $isLight ? '#707a8a' : '#848e9c';
    $line = $isLight ? '#eaecef' : '#2b3139';
    $card = $isLight ? '#f5f5f5' : '#2b3139';
@endphp

<style>
    .bnr {
        max-width: 420px;
        margin: 0 auto;
        background: {{ $bg }};
        color: {{ $fg }};
        min-height: 100vh;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    }
    .bnr-top {
        display: flex; align-items: center; justify-content: space-between;
        padding: 14px 16px; border-bottom: 1px solid {{ $line }};
    }
    .bnr-top a { color: {{ $fg }}; text-decoration: none; font-size: 20px; }
    .bnr-top h1 { margin: 0; font-size: 16px; font-weight: 600; }
    .bnr-body { padding: 16px; }

    /* Balance light style */
    .bal-search {
        background: {{ $card }}; border-radius: 20px; padding: 10px 14px;
        font-size: 13px; color: {{ $muted }}; margin-bottom: 16px;
        display: flex; align-items: center; gap: 8px;
    }
    .bal-total-label { font-size: 13px; color: {{ $muted }}; }
    .bal-total {
        font-size: 32px; font-weight: 700; margin: 4px 0;
        display: flex; align-items: center; justify-content: space-between;
    }
    .bal-add {
        background: #f0b90b; color: #1e2329; border: 0; border-radius: 8px;
        padding: 10px 16px; font-weight: 600; font-size: 13px;
    }
    .bal-pnl { font-size: 13px; color: #0ecb81; margin-bottom: 16px; }
    .bal-reward {
        background: {{ $card }}; border-radius: 12px; padding: 14px;
        display: flex; align-items: center; gap: 12px; margin-bottom: 12px;
    }
    .bal-reward-icon {
        width: 36px; height: 36px; border-radius: 50%;
        background: #0ecb81; display: grid; place-items: center; color: #fff; font-weight: 700;
    }
    .bal-cards { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px; }
    .bal-card {
        background: {{ $card }}; border-radius: 12px; padding: 14px;
    }
    .bal-card h3 { margin: 0 0 8px; font-size: 14px; font-weight: 600; }
    .bal-card p { margin: 0; font-size: 12px; color: {{ $muted }}; }
    .bal-earn { background: {{ $card }}; border-radius: 12px; padding: 14px; }
    .bal-earn-row {
        display: flex; align-items: center; justify-content: space-between;
        padding: 10px 0; border-bottom: 1px solid {{ $line }};
    }
    .bal-earn-row:last-child { border-bottom: 0; }
    .bal-sub {
        background: {{ $isLight ? '#eaecef' : '#3a4149' }}; border-radius: 6px;
        padding: 6px 12px; font-size: 12px; font-weight: 600;
    }

    /* Receipt */
    .rcpt-amt { text-align: center; font-size: 32px; font-weight: 700; margin: 8px 0; }
    .rcpt-status { text-align: center; color: #0ecb81; font-size: 14px; margin-bottom: 12px; }
    .rcpt-note { text-align: center; font-size: 13px; color: {{ $muted }}; margin-bottom: 16px; }
    .rcpt-row {
        display: flex; justify-content: space-between; padding: 10px 0;
        border-bottom: 1px solid {{ $line }}; font-size: 14px;
    }
    .rcpt-row .l { color: {{ $muted }}; }
    .rcpt-row .v { text-align: right; max-width: 55%; word-break: break-all; }
    .rcpt-actions { margin-top: 20px; text-align: center; }
    .rcpt-actions button {
        padding: 12px 24px; background: #f0b90b; color: #1e2329;
        border: 0; border-radius: 8px; font-weight: 600; cursor: pointer;
    }
</style>

<div class="bnr">
    <div class="bnr-top">
        <a href="{{ route('food.index') }}">←</a>
        <h1>{{ $isBalance ? 'Wallet' : ($isDeposit ? 'Deposit Details' : 'Withdrawal Details') }}</h1>
        <span></span>
    </div>

    <div class="bnr-body">
        @if($isBalance)
            <div class="bal-search">🔍 AT is a top gainer</div>

            <div class="bal-total-label">Est. Total Value (USD)</div>
            <div class="bal-total">
                <span>${{ $balance }}</span>
                <button class="bal-add">Add Funds</button>
            </div>
            <div class="bal-pnl">Today's PNL +$0.00031486(+0.26%)</div>

            <div class="bal-reward">
                <div class="bal-reward-icon">T</div>
                <div style="flex:1;font-size:13px;">Claim 0.1 USDC Token Voucher — start Spot trading</div>
                <span style="background:{{ $card }};padding:6px 12px;border-radius:6px;font-size:12px;">Go</span>
            </div>

            <div class="bal-cards">
                <div class="bal-card">
                    <h3>Receive</h3>
                    <p>Receive Funds from Binance User</p>
                </div>
                <div class="bal-card">
                    <h3>Convert</h3>
                    <p>1 BTC ≈ 49,841 USDT</p>
                </div>
            </div>

            <div class="bal-earn">
                <div style="font-weight:600;margin-bottom:8px;">Earn</div>
                <div class="bal-earn-row">
                    <span>USDC</span>
                    <span style="color:#0ecb81;">4.89% APR</span>
                    <span class="bal-sub">Subscribe</span>
                </div>
                <div class="bal-earn-row">
                    <span>USDT</span>
                    <span style="color:#0ecb81;">4.57% APR</span>
                    <span class="bal-sub">Subscribe</span>
                </div>
                <div class="bal-earn-row">
                    <span>SOL</span>
                    <span style="color:#0ecb81;">3.9% APR</span>
                    <span class="bal-sub">Subscribe</span>
                </div>
            </div>

        @else
            <div style="text-align:center;font-size:13px;color:{{ $muted }};">{{ $isDeposit ? 'Quantity' : 'Amount' }}</div>
            <div class="rcpt-amt">{{ $qty }} {{ $coin }}</div>
            <div class="rcpt-status">✓ {{ $isDeposit ? 'Succeeded' : 'Completed' }}</div>
            @if(!$isDeposit)
                <div class="rcpt-note">Crypto transferred out of Binance.</div>
            @endif

            @if($isDeposit)
                <div class="rcpt-row"><span class="l">Chain Type</span><span class="v">{{ $network }}</span></div>
                <div class="rcpt-row"><span class="l">Time</span><span class="v">{{ $date }}</span></div>
                <div class="rcpt-row"><span class="l">Deposit Address</span><span class="v">{{ $to }}</span></div>
                <div class="rcpt-row"><span class="l">Tx Hash</span><span class="v">{{ $txid }}</span></div>
            @else
                <div class="rcpt-row"><span class="l">Network</span><span class="v">{{ $network }}</span></div>
                <div class="rcpt-row"><span class="l">Address</span><span class="v">{{ $to }}</span></div>
                <div class="rcpt-row"><span class="l">Txid</span><span class="v">{{ $txid }}</span></div>
                <div class="rcpt-row"><span class="l">Date</span><span class="v">{{ $date }}</span></div>
            @endif
        @endif

        <div class="rcpt-actions">
            <button onclick="window.print()">Print / Save</button>
        </div>
    </div>
</div>
@endsection