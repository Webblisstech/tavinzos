@extends('layouts.app')

@section('title', 'Binance Receipt')

@section('content')
@php
    $mode = $data['mode'] ?? 'withdrawal';
    $isDeposit = $mode === 'deposit';
    $coin = $data['coin'] ?? 'USDT';
    $qty = $data['quantity'] ?? '0';
    $network = $data['network'] ?? 'BSC';
    $to = $data['to'] ?? '—';
    $from = $data['from'] ?? null;
    $fee = $data['fee'] ?? '0';
    $txid = '0x' . bin2hex(random_bytes(16)) . bin2hex(random_bytes(16));
    $date = now()->format('Y-m-d H:i:s');
    $title = $isDeposit ? 'Deposit Details' : 'Withdrawal Details';
    $statusText = $isDeposit ? 'Succeeded' : 'Completed';
@endphp

<style>
    .bnr {
        max-width: 420px;
        margin: 20px auto;
        background: #1e2329;
        color: #eaecef;
        min-height: 100vh;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    }
    .bnr-top {
        display: flex; align-items: center; justify-content: space-between;
        padding: 16px 16px 12px; border-bottom: 1px solid #2b3139;
    }
    .bnr-top a { color: #eaecef; text-decoration: none; font-size: 20px; }
    .bnr-top h1 { margin: 0; font-size: 17px; font-weight: 600; }
    .bnr-body { padding: 24px 20px 40px; }
    .bnr-label { text-align: center; font-size: 13px; color: #848e9c; margin-bottom: 6px; }
    .bnr-amount { text-align: center; font-size: 34px; font-weight: 600; margin-bottom: 8px; }
    .bnr-status {
        text-align: center; font-size: 14px; color: #0ecb81; margin-bottom: 16px;
        display: flex; align-items: center; justify-content: center; gap: 6px;
    }
    .bnr-note { text-align: center; font-size: 13px; color: #848e9c; line-height: 1.5; margin-bottom: 8px; }
    .bnr-link { text-align: center; font-size: 13px; color: #f0b90b; margin-bottom: 28px; }
    .bnr-divider { height: 1px; background: #2b3139; margin: 8px 0 16px; }
    .bnr-row {
        display: flex; justify-content: space-between; align-items: flex-start;
        padding: 12px 0; font-size: 14px;
    }
    .bnr-row .label { color: #848e9c; flex-shrink: 0; }
    .bnr-row .value { text-align: right; max-width: 62%; word-break: break-all; font-weight: 500; }
    .bnr-row .value.yellow { color: #f0b90b; }
    .bnr-actions { margin-top: 32px; text-align: center; }
    .bnr-actions button {
        padding: 12px 28px; background: #f0b90b; color: #1e2329;
        border: 0; border-radius: 8px; font-weight: 600; font-size: 14px; cursor: pointer;
    }
</style>

<div class="bnr">
    <div class="bnr-top">
        <a href="{{ route('food.index') }}">←</a>
        <h1>{{ $title }}</h1>
        <span></span>
    </div>

    <div class="bnr-body">
        <div class="bnr-label">{{ $isDeposit ? 'Quantity' : 'Amount' }}</div>
        <div class="bnr-amount">{{ $qty }} {{ $coin }}</div>
        <div class="bnr-status">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="#0ecb81"><path d="M9 16.2L4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4L9 16.2z"/></svg>
            {{ $statusText }}
        </div>

        @if(!$isDeposit)
            <div class="bnr-note">
                Crypto transferred out of Binance. Please contact the recipient platform for your transaction receipt.
            </div>
            <div class="bnr-link">Why hasn't my withdrawal arrived?</div>
        @endif

        <div class="bnr-divider"></div>

        @if($isDeposit)
            <div class="bnr-row">
                <span class="label">Deposit Account</span>
                <span class="value">Funding Account</span>
            </div>
            <div class="bnr-row">
                <span class="label">Chain Type</span>
                <span class="value">{{ $network }}</span>
            </div>
            <div class="bnr-row">
                <span class="label">Time</span>
                <span class="value">{{ $date }}</span>
            </div>
            <div class="bnr-row">
                <span class="label">Deposit Address</span>
                <span class="value">{{ $to }}</span>
            </div>
            <div class="bnr-row">
                <span class="label">Transaction Hash</span>
                <span class="value">{{ $txid }}</span>
            </div>
        @else
            <div class="bnr-row">
                <span class="label">Confirmations</span>
                <span class="value">20 / 15</span>
            </div>
            <div class="bnr-row">
                <span class="label">Network</span>
                <span class="value">{{ $network }}</span>
            </div>
            <div class="bnr-row">
                <span class="label">Withdrawal Wallet</span>
                <span class="value">Spot Wallet</span>
            </div>
            <div class="bnr-row">
                <span class="label">Address</span>
                <span class="value">{{ $to }}</span>
            </div>
            <div class="bnr-row">
                <span class="label"></span>
                <span class="value yellow">Save Address</span>
            </div>
            <div class="bnr-row">
                <span class="label">Txid</span>
                <span class="value" style="text-decoration:underline;">{{ $txid }}</span>
            </div>
            <div class="bnr-row">
                <span class="label">Network fee</span>
                <span class="value">{{ $fee }} {{ $coin }}</span>
            </div>
            <div class="bnr-row">
                <span class="label">Date</span>
                <span class="value">{{ $date }}</span>
            </div>
        @endif

        <div class="bnr-actions">
            <button onclick="window.print()">Print / Save</button>
        </div>
    </div>
</div>
@endsection