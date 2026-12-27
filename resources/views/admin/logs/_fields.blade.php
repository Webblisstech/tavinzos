{{--
    The product form, used for a new product and for editing one.
    Its styling lives in admin/logs/index.blade.php. After a failed save, the index page
    puts back what was typed and shows each message under its own field.
--}}
@php
    $p    = $p ?? null;
    $cats = $cats ?? \Illuminate\Support\Facades\DB::table('log_categories')->where('is_active', true)->orderBy('sort')->orderBy('name')->get();
    $acCat = $p->log_category_id ?? '';
    $acSym = config('services.numbers.currency.symbol', '₦');
@endphp

<div class="ac-form">
    <label class="ac-photo">
        <span class="ac-photo-now" data-ac-shot>
            @if ($p->image ?? null)
                <img src="{{ route('media.show', $p->image) }}" alt="">
            @else
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.500" y="4" width="17" height="16" rx="3"/><circle cx="9" cy="9.500" r="1.500"/><path d="m20.500 15-4.500-4.500L6 20"/></svg>
            @endif
        </span>
        <span>
            <b>{{ ($p->image ?? null) ? __('Change picture') : __('Add a picture') }}</b>
            <small>{{ __('PNG, JPG or WebP. Without one, the category logo is used.') }}</small>
        </span>
        <input type="file" name="image" accept="image/png,image/jpeg,image/webp" data-ac-image>
    </label>

    <label class="ac-f is-wide">
        <span>{{ __('Name') }}</span>
        <input name="name" type="text" value="{{ $p->name ?? '' }}" required autocomplete="off">
    </label>

    <div class="ac-f">
        <label>
            <span>{{ __('Category') }}</span>
            <select name="log_category_id" required>
                <option value="">{{ __('Choose one') }}</option>
                @foreach ($cats as $cat)
                    <option value="{{ $cat->id }}" @selected((string) $acCat === (string) $cat->id)>{{ $cat->name }}</option>
                @endforeach
                {{-- A category that was switched off still shows here, so saving does not lose it --}}
                @if ($acCat && ! $cats->contains('id', $acCat))
                    <option value="{{ $acCat }}" selected>{{ $p->category_name ?? $p->category ?? __('Current category') }} ({{ __('off') }})</option>
                @endif
            </select>
        </label>
        @if ($cats->isEmpty())
            <small>{{ __('There are no categories yet.') }} <a href="{{ route('admin.categories.index') }}">{{ __('Create one first') }}</a></small>
        @endif
    </div>

    <label class="ac-f">
        <span>{{ __('Country') }} <i>{{ __('optional') }}</i></span>
        <input name="country" type="text" value="{{ $p->country ?? '' }}" list="country-list" placeholder="{{ __('Start typing') }}" autocomplete="off">
        <small>{{ __('Sets the flag for you.') }}</small>
    </label>

    <label class="ac-f">
        <span>{{ __('Price') }}</span>
        <span class="ac-money"><i>{{ $acSym }}</i><input name="price" type="number" inputmode="decimal" step="0.01" min="0" value="{{ $p->price ?? '' }}" required></span>
    </label>

    <label class="ac-f">
        <span>{{ __('Most in one order') }}</span>
        <input name="max_per_order" type="number" inputmode="numeric" min="1" value="{{ $p->max_per_order ?? 50 }}" required>
    </label>

    {{-- Cheaper prices for bigger orders. The empty "bulk" clears them when every row is removed. --}}
    @php $acBulk = json_decode($p->bulk_prices ?? '[]', true) ?: []; @endphp
    <fieldset class="ac-bulk is-wide" data-ac-err="bulk">
        <legend>{{ __('Bulk price') }} <i>{{ __('optional') }}</i></legend>
        <input type="hidden" name="bulk" value="">
        <div data-bulk-rows>
            @foreach ($acBulk as $acN => $acB)
                <div class="ac-level">
                    <input name="bulk[{{ $acN }}][min]" type="number" inputmode="numeric" min="2" value="{{ $acB['min'] }}" aria-label="{{ __('Quantity') }}">
                    <span>{{ __('or more') }}</span>
                    <span class="ac-money"><i>{{ $acSym }}</i><input name="bulk[{{ $acN }}][price]" type="number" inputmode="decimal" step="0.01" min="0" value="{{ $acB['price'] }}" aria-label="{{ __('Price for each account') }}"></span>
                    <span>{{ __('each') }} <b data-bulk-off></b></span>
                    <button type="button" data-bulk-del aria-label="{{ __('Remove') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
                </div>
            @endforeach
        </div>
        <button type="button" class="ac-alt" data-bulk-add><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>{{ __('Add a bulk price') }}</button>
        <small>{{ __('When a buyer takes that many, every account in the order gets the lower price.') }}</small>
    </fieldset>

    <label class="ac-f is-wide">
        <span>{{ __('Instructions') }} <i>{{ __('optional') }}</i></span>
        <textarea name="instructions" rows="4">{{ $p->instructions ?? '' }}</textarea>
        <small>{{ __('Buyers read this before they pay.') }}</small>
    </label>

    <div class="ac-opts is-wide">
        @foreach ([
            ['is_active', __('Visible in store'), __('Buyers can see this product.'), $p->is_active ?? true],
            ['pre_order', __('Allow pre-order'), __('Buyers can order when stock is empty.'), $p->pre_order ?? false],
            ['previewable', __('Show preview links'), __('Buyers can look through accounts and pick one.'), $p->previewable ?? false],
        ] as [$acKey, $acLabel, $acHelp, $acOn])
            <label>
                <span><b>{{ $acLabel }}</b><small>{{ $acHelp }}</small></span>
                <input type="hidden" name="{{ $acKey }}" value="0">
                <input type="checkbox" name="{{ $acKey }}" value="1" class="ac-switch" @checked($acOn)>
            </label>
        @endforeach
    </div>
</div>

@once
    <datalist id="country-list">
        @foreach (['USA','United Kingdom','Canada','Spain','Germany','France','Italy','Netherlands','Poland','Portugal','Indonesia','India','Philippines','Vietnam','Thailand','Malaysia','Nigeria','Ghana','Kenya','South Africa','Egypt','Morocco','Brazil','Mexico','Argentina','Colombia','Turkey','Russia','Ukraine','Australia','Japan','Korea','China','Pakistan','Bangladesh','Saudi Arabia','UAE'] as $acCountry)
            <option value="{{ $acCountry }}"></option>
        @endforeach
    </datalist>
@endonce