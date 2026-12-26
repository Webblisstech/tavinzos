@extends('layouts.app')

@section('title', 'Withdrawal Details')

@section('content')
@php
    $coin = $data['coin'] ?? 'USDT';
    $qty = $data['quantity'] ?? '0';
    $network = $data['network'] ?? 'BSC';
    $fee = $data['fee'] ?? '0';
    $to = $data['to'] ?? '—';
    $txid = $data['txid'] ?? ('0x' . bin2hex(random_bytes(20)));
    $date = $data['date'] ?? now()->format('Y-m-d H:i:s');
@endphp

<style>
    .bnr {
        max-width: 420px; margin: 0 auto; background: #1e2329; color: #eaecef;
        min-height: 100vh; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    }
    .bnr-top {
        display: flex; align-items: center; justify-content: space-between;
        padding: 14px 16px; border-bottom: 1px solid #2b3139;
    }
    .bnr-top a { color: #eaecef; text-decoration: none; font-size: 20px; }
    .bnr-top h1 { margin: 0; font-size: 16px; font-weight: 600; }
    .bnr-body { padding: 24px 16px 40px; }
    .bnr-label { text-align: center; font-size: 13px; color: #848e9c; margin-bottom: 4px; }
    .bnr-amount { text-align: center; font-size: 34px; font-weight: 600; margin-bottom: 8px; }
    .bnr-status {
        text-align: center; font-size: 14px; color: #0ecb81; margin-bottom: 12px;
        display: flex; align-items: center; justify-content: center; gap: 6px;
    }
    .bnr-note { text-align: center; font-size: 13px; color: #848e9c; line-height: 1.5; margin-bottom: 6px; }
    .bnr-link { text-align: center; font-size: 13px; color: #f0b90b; margin-bottom: 24px; }
    .bnr-row {
        display: flex; justify-content: space-between; align-items: flex-start;
        padding: 12px 0; font-size: 14px;
    }
    .bnr-row .label { color: #848e9c; flex-shrink: 0; }
    .bnr-row .value { text-align: right; max-width: 58%; word-break: break-all; font-weight: 500; }
    .bnr-row .yellow { color: #f0b90b; }
    .bnr-actions { margin-top: 32px; text-align: center; display: flex; gap: 10px; justify-content: center; }
    .bnr-actions button {
        padding: 12px 24px; background: #f0b90b; color: #1e2329;
        border: 0; border-radius: 8px; font-weight: 600; font-size: 14px; cursor: pointer;
    }
    .bnr-actions button.secondary { background: #2b3139; color: #eaecef; }

    @media print {
        .bnr-top, .bnr-actions { display: none !important; }
        .bnr { min-height: auto; }
    }
</style>

<div class="bnr" id="receipt">
    <div class="bnr-top">
        <a href="{{ route('food.index') }}">←</a>
        <h1>Withdrawal Details</h1>
        <span></span>
    </div>

    <div class="bnr-body">
        <div class="bnr-label">Amount</div>
        <div class="bnr-amount">{{ $qty }} {{ $coin }}</div>
        <div class="bnr-status">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="#0ecb81"><path d="M9 16.2L4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4L9 16.2z"/></svg>
            Completed
        </div>

        <div class="bnr-note">Crypto transferred out of Binance. Please contact the recipient platform for your transaction receipt.</div>
        <div class="bnr-link">Why hasn't my withdrawal arrived?</div>

        <div class="bnr-row"><span class="label">Confirmations</span><span class="value">20 / 15</span></div>
        <div class="bnr-row"><span class="label">Network</span><span class="value">{{ $network }}</span></div>
        <div class="bnr-row"><span class="label">Withdrawal Wallet</span><span class="value">Spot Wallet</span></div>
        <div class="bnr-row"><span class="label">Address</span><span class="value">{{ $to }}</span></div>
        <div class="bnr-row"><span class="label"></span><span class="value yellow">Save Address</span></div>
        <div class="bnr-row"><span class="label">Txid</span><span class="value" style="text-decoration:underline;">{{ $txid }}</span></div>
        <div class="bnr-row"><span class="label">Network fee</span><span class="value">{{ $fee }} {{ $coin }}</span></div>
        <div class="bnr-row"><span class="label">Date</span><span class="value">{{ $date }}</span></div>

        <div class="bnr-actions">
            <button type="button" onclick="downloadPDF()">Download PDF</button>
            <button type="button" class="secondary" onclick="window.print()">Print</button>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script>
function downloadPDF() {
    var element = document.getElementById('receipt');
    var opt = {
        margin: 10,
        filename: 'binance-withdrawal-{{ $txid }}.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2, backgroundColor: '#1e2329' },
        jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
    };
    html2pdf().set(opt).from(element).save();
}
</script>
@endsection