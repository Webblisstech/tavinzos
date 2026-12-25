@extends('layouts.app')

@section('title', 'Food')

@section('content')
<style>
    .food-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
        gap: 16px;
    }
    .food-card {
        background: #fff;
        border: 1px solid #e6e9f1;
        border-radius: 20px;
        padding: 20px 16px 16px;
        text-align: center;
        text-decoration: none;
        color: inherit;
        transition: box-shadow .2s, transform .2s;
        display: flex;
        flex-direction: column;
        min-height: 240px;
    }
    .food-card:hover {
        box-shadow: 0 8px 24px rgba(0,0,0,.08);
        transform: translateY(-2px);
    }
    .food-tag {
        display: inline-block;
        font-size: 11px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 999px;
        margin-bottom: 12px;
        background: #f3f4f6;
        color: #374151;
    }
    .food-logo {
        width: 72px;
        height: 72px;
        margin: 0 auto 12px;
        border-radius: 16px;
        background: #f6f7fa;
        overflow: hidden;
        display: grid;
        place-items: center;
    }
    .food-logo img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .food-logo-fallback {
        font-weight: 800;
        font-size: 20px;
        color: #6b7280;
    }
    .food-name { font-size: 16px; font-weight: 700; margin-bottom: 4px; }
    .food-desc { font-size: 13px; color: #6b7280; margin-bottom: auto; }
    .food-foot {
        margin-top: 16px;
        font-size: 12.5px;
        color: #9ca3af;
        padding-top: 12px;
        border-top: 1px solid #f3f4f6;
    }
    .food-price {
        font-size: 13px;
        font-weight: 700;
        color: #059669;
        margin-top: 4px;
    }
</style>

<div class="max-w-6xl mx-auto px-4 py-6">
    <div class="mb-6">
        <h1 class="text-2xl font-bold">Food</h1>
        <p class="text-gray-500 text-sm mt-1">Pick a brand and generate your order.</p>
    </div>

    <div class="food-grid">
        @forelse($brands as $brand)
            <a href="{{ route('food.create', $brand) }}" class="food-card">
                <span class="food-tag">{{ strtoupper(substr($brand->name, 0, 6)) }}</span>

                <div class="food-logo">
                    @if($brand->image)
                        <img src="{{ asset('storage/' . $brand->image) }}" alt="{{ $brand->name }}">
                    @else
                        <span class="food-logo-fallback">{{ strtoupper(substr($brand->name, 0, 2)) }}</span>
                    @endif
                </div>

                <div class="food-name">{{ $brand->name }}</div>
                <div class="food-desc">Generate branded order</div>

                <div class="food-foot">
                    Click Anywhere
                    <div class="food-price">₦{{ number_format($brand->price, 0) }}</div>
                </div>
            </a>
        @empty
            <p class="col-span-full text-gray-500">No brands available yet.</p>
        @endforelse
    </div>
</div>
@endsection