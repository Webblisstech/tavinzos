@extends('layouts.app')

@section('title', 'Binance')

@section('content')
@php
    $mode = $data['mode'] ?? 'withdrawal';
    $isDeposit = $mode === 'deposit';
    $isBalance = $mode === 'balance';
    $coin = $data['coin'] ?? 'USDT';
    $qty = $data['quantity'] ?? '0';
    $network = $data['network'] ?? 'BSC';
    $to = $data['to'] ?? '—';
    $fee = $data['fee'] ?? '0';
    $balance = $data['balance'] ?? '3001.16';
    $txid = '0x' . bin2hex(random_bytes(16)) . bin2hex(random_bytes(16));
    $date = now()->format('Y-m-d H:i:s');
@endphp

<style>
    .bnr {
        max-width: 420px;
        margin: 0 auto;
        background: #1e2329;
        color: #eaecef;
        min-height: 100vh;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    }
    @media (min-width: 600px) {
        .bnr { margin: 20px auto; border-radius: 12px; overflow: hidden; }
    }
    .bnr-top {
        display: flex; align-items: center; justify-content: space-between;
        padding: 14px 16px; border-bottom: 1px solid #2b3139;
    }
    .bnr-top a { color: #eaecef; text-decoration: none; font-size: 20px; }
    .bnr-top h1 { margin: 0; font-size: 16px; font-weight: 600; }
    .bnr-body { padding: 16px; }
    @media (min-width: 600px) { .bnr-body { padding: 20px; } }

    /* Balance */
    .bn-tabs {
        display: flex; gap: 14px; padding-bottom: 10px;
        font-size: 13px; color: #848e9c; overflow-x: auto; white-space: nowrap;
    }
    .bn-tabs .active { color: #eaecef; font-weight: 600; }
    .bn-total-label { font-size: 13px; color: #848e9c; }
    .bn-total { font-size: 28px; font-weight: 600; margin: 4px 0; }
    @media (min-width: 400px) { .bn-total { font-size: 32px; } }
    .bn-pnl { font-size: 13px; color: #0ecb81; }
    .bn-btns { display: flex; gap: 10px; margin: 14px 0; }
    .bn-btn {
        flex: 1; padding: 12px; border-radius: 8px; text-align: center;
        font-weight: 600; font-size: 14px; border: 0;
    }
    .bn-btn.yellow { background: #f0b90b; color: #1e2329; }
    .bn-btn.dark { background: #2b3139; color: #eaecef; }
    .bn-notice {
        display: flex; align-items: center; gap: 8px;
        padding: 10px 0; font-size: 13px; color: #848e9c;
        border-bottom: 1px solid #2b3139;
    }
    .bn-notice .dot { width: 6px; height: 6px; background: #0ecb81; border-radius: 50%; flex-shrink: 0; }
    .bn-acc-tabs { display: flex; gap: 16px; margin: 14px 0 6px; font-size: 15px; }
    .bn-acc-tabs .active { font-weight: 600; border-bottom: 2px solid #f0b90b; padding-bottom: 4px; }
    .bn-row-bal {
        display: flex; justify-content: space-between; align-items: center;
        padding: 12px 0; border-bottom: 1px solid #2b3139;
    }
    .bn-row-bal .name { font-size: 15px; }
    .bn-row-bal .sub { font-size: 12px; color: #848e9c; margin-top: 2px; }
    .bn-row-bal .amt { font-size: 15px; font-weight: 500; text-align: right; }
    .bn-row-bal .pnl { font-size: 12px; color: #0ecb81; }

    /* Receipt */
    .bnr-label { text-align: center; font-size: 13px; color: #848e9c; margin-bottom: 4px; }
    .bnr-amount { text-align: center; font-size: 30px; font-weight: 600; margin-bottom: 6px; }
    @media (min-width: 400px) { .bnr-amount { font-size: 34px; } }
    .bnr-status {
        text-align: center; font-size: 14px; color: #0ecb81; margin-bottom: 12px;
        display: flex; align-items: center; justify-content: center; gap: 6px;
    }
    .bnr-note { text-align: center; font-size: 13px; color: #848e9c; line-height: 1.4; margin-bottom: 6px; }
    .bnr-link { text-align: center; font-size: 13px; color: #f0b90b; margin-bottom: 20px; }
    .bnr-divider { height: 1px; background: #2b3139; margin: 6px 0 12px; }
    .bnr-row { display: flex; justify-content: space-between; align-items: flex-start; padding: 10px 0; font-size: 14px; }
    .bnr-row .label { color: #848e9c; flex-shrink: 0; }
    .bnr-row .value { text-align: right; max-width: 58%; word-break: break-all; font-weight: 500; }
    .bnr-row .yellow { color: #f0b90b; }
    .bnr-actions { margin-top: 24px; text-align: center; }
    .bnr-actions button {
        padding: 12px 28px; background: #f0b90b; color: #1e2329;
        border: 0; border-radius: 8px; font-weight: 600; font-size: 14px; cursor: pointer;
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
            <div class="bn-tabs">
                <span class="active">Overview</span>
                <span>Spot</span>
                <span>Funding</span>
                <span>Earn</span>
                <span>Futures</span>
            </div>

            <div class="bn-total-label">Total Balance</div>
            <div class="bn-total">${{ number_format((float)$balance, 2) }} <span style="font-size:15px;font-weight:500;">USD</span></div>
            <div class="bn-pnl">Today's PNL +$0.001815(+0.00%)</div>

            <div class="bn-btns">
                <button class="bn-btn yellow">Deposit</button>
                <button class="bn-btn dark">Buy</button>
            </div>

            <div class="bn-notice">
                <span class="dot"></span>
                <span>The deposit of USDT is completed</span>
                <span style="margin-left:auto;">Yesterday</span>
            </div>

            <div class="bn-acc-tabs">
                <span class="active">Account</span>
                <span style="color:#848e9c;">Crypto</span>
            </div>

            <div class="bn-row-bal">
                <div>
                    <div class="name">Spot</div>
                    <div class="sub">Daily PNL%</div>
                </div>
                <div class="amt">
                    ${{ number_format((float)$balance, 2) }}
                    <div class="pnl">+$0.001815(+0.00%)</div>
                </div>
            </div>
            <div class="bn-row-bal"><div class="name">Funding</div><div class="amt">0.00</div></div>
            <div class="bn-row-bal"><div class="name">Earn</div><div class="amt">0.00</div></div>
            <div class="bn-row-bal"><div class="name">Cross Margin</div><div class="amt">0.00</div></div>
            <div class="bn-row-bal"><div class="name">Isolated Margin</div><div class="amt">0.00</div></div>

        @else
            <div class="bnr-label">{{ $isDeposit ? 'Quantity' : 'Amount' }}</div>
            <div class="bnr-amount">{{ $qty }} {{ $coin }}</div>
            <div class="bnr-status">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="#0ecb81"><path d="M9 16.2L4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4L9 16.2z"/></svg>
                {{ $isDeposit ? 'Succeeded' : 'Completed' }}
            </div>

            @if(!$isDeposit)
                <div class="bnr-note">Crypto transferred out of Binance. Please contact the recipient platform for your transaction receipt.</div>
                <div class="bnr-link">Why hasn't my withdrawal arrived?</div>
            @endif

            <div class="bnr-divider"></div>

            @if($isDeposit)
                <div class="bnr-row"><span class="label">Deposit Account</span><span class="value">Funding Account</span></div>
                <div class="bnr-row"><span class="label">Chain Type</span><span class="value">{{ $network }}</span></div>
                <div class="bnr-row"><span class="label">Time</span><span class="value">{{ $date }}</span></div>
                <div class="bnr-row"><span class="label">Deposit Address</span><span class="value">{{ $to }}</span></div>
                <div class="bnr-row"><span class="label">Transaction Hash</span><span class="value">{{ $txid }}</span></div>
            @else
                <div class="bnr-row"><span class="label">Confirmations</span><span class="value">20 / 15</span></div>
                <div class="bnr-row"><span class="label">Network</span><span class="value">{{ $network }}</span></div>
                <div class="bnr-row"><span class="label">Withdrawal Wallet</span><span class="value">Spot Wallet</span></div>
                <div class="bnr-row"><span class="label">Address</span><span class="value">{{ $to }}</span></div>
                <div class="bnr-row"><span class="label"></span><span class="value yellow">Save Address</span></div>
                <div class="bnr-row"><span class="label">Txid</span><span class="value" style="text-decoration:underline;">{{ $txid }}</span></div>
                <div class="bnr-row"><span class="label">Network fee</span><span class="value">{{ $fee }} {{ $coin }}</span></div>
                <div class="bnr-row"><span class="label">Date</span><span class="value">{{ $date }}</span></div>
            @endif
        @endif

        <div class="bnr-actions">
            <button onclick="window.print()">Print / Save</button>
        </div>
    </div>
</div>
@endsection