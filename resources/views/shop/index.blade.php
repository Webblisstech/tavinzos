@extends(auth()->check() ? 'layouts.app' : 'layouts.store')

@section('title', __('Sellers'))

@section('content')
@if ($sellers->isEmpty())
    @include('seller._style')
    <div class="sv"><div class="sv-empty"><b>{{ __('No sellers yet') }}</b>{{ __('Shops show here once they have something to sell.') }}</div></div>
@else
    @include('shop._sellers', ['class' => 'is-all'])
@endif
@endsection