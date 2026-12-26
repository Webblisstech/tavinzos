{{-- resources/views/food/show-binance.blade.php --}}
@extends('layouts.app')

@section('title', 'Binance Receipt')

@section('content')
<style>
    .bnr-wrap {
        max-width: 480px;
        margin: 40px auto;
        background: #0b0e11;
        color: #eaecef;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 10px 40px rgba(0,0,0,.3);
    }
    .bnr-head {
        background: #1e2329;
        padding: 16px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 12px;
        color: #848e9c;
    }
    .bnr-body { padding: 28px 24px 32px; }
    .bnr-title {
        text-align: center;
        font-size: 16px;
        font-weight: 600;
        margin-bottom: 24px;
    }
    .bnr-amount {
        text-align: center;
        font-size: 36px;
        font-weight: 600;
        margin-bottom: 8px;
    }
    .bnr-status {
        text-align: center;
        font-size: 14px;
        color: #0ecb81;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }
    .bnr-status::before {
        content: "";
        width: 8px;
        height: 8px;
        background: #0ecb81;
        border-radius: 50%;
    }
    .bnr-note {
        text-align: center;
        font-size: 13px;
        color: #848e9c;
        margin-bottom: 28px;
        line-height: 1.5;
    }
    .bnr-row {
        display: flex;
        justify-content: space-between;
        padding: 12px 0;
        border-bottom: 1px solid #2b3139;
        font-size: 14px;
    }
    .bnr-row:last-child { border-bottom: 0; }
    .bnr-row span:first-child { color: #848e9c; }
    .bnr-row span:last-child {
        font-weight: 500;
        text-align: right;
        max-width: 55%;
        word-break: break-all;
    }
    .bnr-actions {
        margin-top: 24px;
        text-align: center;
    }
    .bnr-actions button,
    .bnr-actions a {
        display: inline-block;
        padding: 10px 20px;
        background: #f0b90b;
        color: #1e2329;
        border: 0;
        border-radius: 8px;
        font-weight: 600;
        text-decoration: none;
        font-size: 14px;
        cursor: pointer;
    }
</style>

<div class="bnr-wrap">
    <div class="bnr-head">
        <span>BINANCE RECEIPT</span>
        <span>{{ now()->format('Y-m-d H:i') }}</span>
    </div>

    <div class="bnr-body">
        <div class="bnr-title">Withdrawal Details</div>

        <div class="bnr-amount">-{{ $data['quantity'] ?? '0' }} {{ $data['coin'] ?? 'BTC' }}</div>
        <div class="bnr-status">Completed</div>

        <div class="bnr-note">
            Crypto transferred out of Binance. Please contact the recipient platform for your transaction receipt.
        </div>

        <div class="bnr-row">
            <span>Coin</span>
            <span>{{ $data['coin'] ?? 'BTC' }}</span>
        </div>
        <div class="bnr-row">
            <span>Network</span>
            <span>{{ $data['network'] ?? '—' }}</span>
        </div>
        <div class="bnr-row">
            <span>Address</span>
            <span>{{ $data['to'] ?? '—' }}</span>
        </div>
        @if(!empty($data['from']))
            <div class="bnr-row">
                <span>From</span>
                <span>{{ $data['from'] }}</span>
            </div>
        @endif
        <div class="bnr-row">
            <span>Amount</span>
            <span>{{ $data['quantity'] ?? '0' }} {{ $data['coin'] ?? 'BTC' }}</span>
        </div>
        <div class="bnr-row">
            <span>Network fee</span>
            <span>{{ $data['fee'] ?? '0' }} {{ $data['coin'] ?? 'BTC' }}</span>
        </div>
        <div class="bnr-row">
            <span>Wallet</span>
            <span>Spot Wallet</span>
        </div>
        <div class="bnr-row">
            <span>Date</span>
            <span>{{ now()->format('Y-m-d H:i:s') }}</span>
        </div>

        <div class="bnr-actions">
            <button onclick="window.print()">Print / Save as PDF</button>
            <a href="{{ route('food.index') }}" style="margin-left:10px;background:#2b3139;color:#eaecef;">Back</a>
        </div>
    </div>
</div>
@endsection