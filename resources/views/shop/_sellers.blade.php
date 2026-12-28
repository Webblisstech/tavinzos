{{-- Sellers in circles. Needs $sellers. --}}
@include('shop._look')
<ul class="ts {{ $class ?? '' }}">
    @foreach ($sellers as $s)
        <li><a href="{{ $s['url'] }}">
            <span class="ts-pic" aria-hidden="true">@if ($s['photo'])<img src="{{ $s['photo'] }}" alt="" loading="lazy">@else{{ $s['letter'] }}@endif</span>
            <b>{{ $s['name'] }}</b>
            <small>@if ($s['rating']){{ $s['rating'] }} <span class="pc-st is-one" style="--full:100%" role="img" aria-label="{{ __('stars') }}"></span>@endif{{ $s['sold'] ? \App\Support\Shop::short($s['sold']) . ' ' . __('sold') : ($s['rating'] ? '' : __('New')) }}</small>
        </a></li>
    @endforeach
</ul>