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
    $fee = $data['fee'] ?? '0';
    $to = $data['to'] ?? '—';
    $from = $data['from'] ?? null;
    $balance = $data['balance'] ?? '3001.16';
    $txid = $data['txid'] ?? ('0x' . bin2hex(random_bytes(20)));
    $date = $data['date'] ?? now()->format('Y-m-d H:i:s');

    $bg = $isLight ? '#ffffff' : '#1e2329';
    $fg = $isLight ? '#1e2329' : '#eaecef';
    $muted = $isLight ? '#707a8a' : '#848e9c';
    $line = $isLight ? '#eaecef' : '#2b3139';
    $card = $isLight ? '#f5f5f5' : '#2b3139';
@endphp

<style>
    .bnr {
        max-width: 420px; margin: 0 auto; background: {{ $bg }}; color: {{ $fg }};
        min-height: 100vh; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    }
    .bnr-top {
        display: flex; align-items: center; justify-content: space-between;
        padding: 14px 16px; border-bottom: 1px solid {{ $line }};
    }
    .bnr-top a { color: {{ $fg }}; text-decoration: none; font-size: 20px; }
    .bnr-top h1 { margin: 0; font-size: 16px; font-weight: 600; }
    .bnr-body { padding: 16px; }

    .bal-total-label { font-size: 13px; color: {{ $muted }}; }
    .bal-total { font-size: 32px; font-weight: 700; margin: 4px 0; display: flex; align-items: center; justify-content: space-between; }
    .bal-add { background: #f0b90b; color: #1e2329; border: 0; border-radius: 8px; padding: 10px 16px; font-weight: 600; font-size: 13px; }
    .bal-pnl { font-size: 13px; color: #0ecb81; margin-bottom: 16px; }
    .bal-card { background: {{ $card }}; border-radius: 12px; padding: 14px; margin-bottom: 10px; }
    .bal-row { display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid {{ $line }}; }
    .bal-row:last-child { border-bottom: 0; }

    .rcpt-amt { text-align: center; font-size: 32px; font-weight: 700; margin: 8px 0; }
    .rcpt-status { text-align: center; color: #0ecb81; font-size: 14px; margin-bottom: 8px; display: flex; align-items: center; justify-content: center; gap: 6px; }
    .rcpt-note { text-align: center; font-size: 13px; color: {{ $muted }}; margin-bottom: 8px; line-height: 1.4; }
    .rcpt-link { text-align: center; font-size: 13px; color: #f0b90b; margin-bottom: 16px; }
    .rcpt-row { display: flex; justify-content: space-between; align-items: flex-start; padding: 10px 0; font-size: 14px; }
    .rcpt-row .l { color: {{ $muted }}; flex-shrink: 0; }
    .rcpt-row .v { text-align: right; max-width: 58%; word-break: break-all; font-weight: 500; }
    .rcpt-row .yellow { color: #f0b90b; }
    .rcpt-actions { margin-top: 24px; text-align: center; }
    .rcpt-actions button { padding: 12px 28px; background: #f0b90b; color: #1e2329; border: 0; border-radius: 8px; font-weight: 600; cursor: pointer; }
</style>

<div class="bnr">
    <div class="bnr-top">
        <a href="{{ route('food.index') }}">←</a>
        <h1>{{ $isBalance ? 'Wallet' : ($isDeposit ? 'Deposit Details' : 'Withdrawal Details') }}</h1>
        <span></span>
    </div>

    <div class="bnr-body">
        @if($isBalance)
            <div class="bal-total-label">Est. Total Value (USD)</div>
            <div class="bal-total">
                <span>${{ number_format((float)$balance, 2) }}</span>
                <button class="bal-add">Add Funds</button>
            </div>
            <div class="bal-pnl">Today's PNL +$0.001815(+0.00%)</div>

            <div class="bal-card">
                <div style="font-weight:600;margin-bottom:8px;">Account</div>
                <div class="bal-row"><span>Spot</span><span>${{ number_format((float)$balance, 2) }}</span></div>
                <div class="bal-row"><span>Funding</span><span>0.00</span></div>
                <div class="bal-row"><span>Earn</span><span>0.00</span></div>
                <div class="bal-row"><span>Cross Margin</span><span>0.00</span></div>
                <div class="bal-row"><span>Isolated Margin</span><span>0.00</span></div>
            </div>

        @else
            <div style="text-align:center;font-size:13px;color:{{ $muted }};">{{ $isDeposit ? 'Quantity' : 'Amount' }}</div>
            <div class="rcpt-amt">{{ $qty }} {{ $coin }}</div>
            <div class="rcpt-status">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="#0ecb81"><path d="M9 16.2L4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4L9 16.2z"/></svg>
                {{ $isDeposit ? 'Succeeded' : 'Completed' }}
            </div>

            @if(!$isDeposit)
                <div class="rcpt-note">Crypto transferred out of Binance. Please contact the recipient platform for your transaction receipt.</div>
                <div class="rcpt-link">Why hasn't my withdrawal arrived?</div>
            @endif

            @if($isDeposit)
                <div class="rcpt-row"><span class="l">Deposit Account</span><span class="v">Funding Account</span></div>
                <div class="rcpt-row"><span class="l">Chain Type</span><span class="v">{{ $network }}</span></div>
                <div class="rcpt-row"><span class="l">Time</span><span class="v">{{ $date }}</span></div>
                <div class="rcpt-row"><span class="l">Deposit Address</span><span class="v">{{ $to }}</span></div>
                <div class="rcpt-row"><span class="l">Transaction Hash</span><span class="v">{{ $txid }}</span></div>
            @else
                <div class="rcpt-row"><span class="l">Confirmations</span><span class="v">20 / 15</span></div>
                <div class="rcpt-row"><span class="l">Network</span><span class="v">{{ $network }}</span></div>
                <div class="rcpt-row"><span class="l">Withdrawal Wallet</span><span class="v">Spot Wallet</span></div>
                <div class="rcpt-row"><span class="l">Address</span><span class="v">{{ $to }}</span></div>
                <div class="rcpt-row"><span class="l"></span><span class="v yellow">Save Address</span></div>
                <div class="rcpt-row"><span class="l">Txid</span><span class="v" style="text-decoration:underline;">{{ $txid }}</span></div>
                <div class="rcpt-row"><span class="l">Network fee</span><span class="v">{{ $fee }} {{ $coin }}</span></div>
                <div class="rcpt-row"><span class="l">Date</span><span class="v">{{ $date }}</span></div>
            @endif
        @endif

        <div class="rcpt-actions">
            <button onclick="window.print()">Print / Save</button>
        </div>
    </div>
</div>
@endsection