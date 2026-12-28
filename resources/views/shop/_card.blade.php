{{-- One product. Needs $p from App\Support\Shop. $link: the Buy button opens Buy Logs instead of the sheet on this page. --}}
{{-- A visitor gets the link too: it asks them to log in, then opens this product. --}}
@php $pcLink = ($link ?? false) || ! auth()->check(); @endphp
<article class="pc" data-slug="{{ $p['slug'] }}">
    <span class="pc-pic" aria-hidden="true">@if ($p['image'])<img src="{{ $p['image'] }}" alt="" loading="lazy">@else @include('partials.brand-icon', ['icon' => $p['icon'] ?? '', 'class' => 'h-5 w-5']) @endif</span>
    <div class="pc-in">
        <p class="pc-name">{{ $p['name'] }}</p>
        @if ($p['rating'])<p class="pc-row">@include('shop._stars', ['rating' => $p['rating']])<span>{{ $p['reviews'] }}</span></p>@endif
        @unless ($hideShop ?? false)
            <p class="pc-row"><span style="margin-right:-4px">{{ __('By') }}</span>
                @if ($p['shop'])<a href="{{ $p['shop']['url'] }}">{{ $p['shop']['name'] }}</a>@else<b>{{ config('app.name', 'Tavinzos') }}</b>@endif
                @if ($p['flag'])<img src="https://flagcdn.com/w40/{{ $p['flag'] }}.png" alt="{{ $p['country'] }}" loading="lazy">@endif
            </p>
        @endunless
        <p class="pc-row"><span class="pc-on">{{ number_format($p['stock']) }} {{ __('available') }}</span>@if ($p['bulk'])<span class="pc-off">{{ $p['bulk'][0]['min'] }}+ {{ __('at') }} {{ $p['bulk'][0]['price']['formatted'] }}</span>@endif</p>
    </div>
    <div class="pc-side">
        @if (auth()->check() && Route::has('shop.save'))<button type="button" class="pc-heart" data-slug="{{ $p['slug'] }}" data-url="{{ route('shop.save', ['slug' => $p['slug']]) }}" aria-pressed="{{ $p['saved'] ? 'true' : 'false' }}" aria-label="{{ __('Save') }}: {{ $p['name'] }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20S4 15.200 4 9.300A4.300 4.300 0 0 1 12 7a4.300 4.300 0 0 1 8 2.300C20 15.200 12 20 12 20z"/></svg></button>@endif
        <span class="pc-price">{{ $p['price']['formatted'] }}</span>
        <div class="pc-do">
            @if ($pcLink)<a href="{{ route('logs.index', ['buy' => $p['slug']]) }}" class="pc-buy" aria-label="{{ __('Buy now') }}: {{ $p['name'] }}">{{ __('Buy now') }}</a>
            @else
                @if (Route::has('logs.cart'))<button type="button" class="pc-add" data-add="{{ $p['slug'] }}" aria-label="{{ __('Add to cart') }}: {{ $p['name'] }}" title="{{ __('Add to cart') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.500 4.500h2.200L7 16h10l2-8H5.600M8.500 20h.01M15.500 20h.01"/></svg><b class="lg-badge" hidden></b></button>@endif
                <button type="button" class="pc-buy" data-buy="{{ $p['slug'] }}" aria-label="{{ __('Buy now') }}: {{ $p['name'] }}">{{ __('Buy') }}</button>
            @endif
        </div>
    </div>
</article>