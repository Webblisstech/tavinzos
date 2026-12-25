@extends('layouts.app')

@section('title', 'Food Order')

@section('content')
<div class="max-w-md mx-auto px-4 py-8">
    <div class="bg-white border rounded-2xl p-6 shadow-sm">
        <div class="text-center mb-6">
            <div class="text-xs text-gray-400 uppercase tracking-wider">{{ $brand->name }}</div>
            <div class="text-3xl font-bold mt-1">{{ $data['currency'] }} {{ number_format($data['amount'], 2) }}</div>
            <div class="text-sm text-green-600 mt-1">Completed</div>
        </div>

        <dl class="space-y-3 text-sm">
            <div class="flex justify-between">
                <dt class="text-gray-500">Transaction ID</dt>
                <dd class="font-medium">{{ $data['transaction_id'] }}</dd>
            </div>
            <div class="flex justify-between">
                <dt class="text-gray-500">Date</dt>
                <dd class="font-medium">{{ \Carbon\Carbon::parse($data['date'])->format('M j, Y') }}</dd>
            </div>
            @if($data['from'])
                <div class="flex justify-between">
                    <dt class="text-gray-500">From</dt>
                    <dd class="font-medium">{{ $data['from'] }}</dd>
                </div>
            @endif
            @if($data['to'])
                <div class="flex justify-between">
                    <dt class="text-gray-500">To</dt>
                    <dd class="font-medium">{{ $data['to'] }}</dd>
                </div>
            @endif
            @if($data['note'])
                <div class="flex justify-between">
                    <dt class="text-gray-500">Note</dt>
                    <dd class="font-medium">{{ $data['note'] }}</dd>
                </div>
            @endif
        </dl>

        <div class="mt-6 text-center text-xs text-gray-400">
            {{ $brand->name }} · Generated
        </div>
    </div>

    <div class="mt-4 text-center">
        <button onclick="window.print()" class="text-sm text-blue-600">Print / Save as PDF</button>
    </div>
</div>
@endsection