{{-- Also the first page of the site: visitors get it in layouts/store, members in layouts/app. --}}
@extends(auth()->check() ? 'layouts.app' : 'layouts.store')

@section('title', auth()->check() ? __('Buy Logs') : __('Accounts, numbers and more'))

@section('content')
@php
    $products = collect($groups)->flatMap(fn ($g) => $g['products'])->values();
    $sellers  = $sellers ?? collect();
    $mkIcon   = fn (string $d) => new \Illuminate\Support\HtmlString('<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>');
@endphp
@include('shop._look')
<style>
.mk{display:grid;grid-template-columns:minmax(0,1fr);gap:14px;min-width:0;color:var(--ink)}.mk,.mk *{box-sizing:border-box}.mk [hidden]{display:none!important}.mk button{font-family:inherit;cursor:pointer}
.mk :is(button,input,select):focus-visible{outline:2px solid var(--accent);outline-offset:2px}
.mk-find{display:flex;gap:9px}.mk-q{display:flex;align-items:center;gap:9px;flex:1;min-width:0;height:42px;padding:0 15px;border:1px solid var(--line);border-radius:99px;background:var(--surface)}.mk-q:focus-within{border-color:var(--accent)}.mk-q svg{width:17px;height:17px;flex:none;color:var(--muted)}.mk .mk-q input{flex:1;min-width:0;height:100%;padding:0;border:0;outline:0;background:none;color:var(--ink);font-size:16px;box-shadow:none}.mk-q input::placeholder{color:var(--muted);font-size:13px}
.mk-f{position:relative;display:grid;place-items:center;width:42px;height:42px;flex:none;padding:0;border:0;border-radius:50%;background:var(--ink);color:var(--page)}.mk-f svg{width:18px;height:18px}.mk-f b{position:absolute;top:-4px;right:-4px;min-width:18px;height:18px;padding:0 4px;border-radius:9px;background:var(--blue);color:#fff;font-size:11px;line-height:18px}
.mk-cats{position:sticky;top:var(--mk-top,0px);z-index:5;display:flex;gap:7px;margin:-4px -14px;padding:7px 14px;overflow-x:auto;background:var(--page);scrollbar-width:none}.mk-cats::-webkit-scrollbar{display:none}
.mk-cats button{display:inline-flex;align-items:center;gap:6px;flex:none;height:34px;padding:0 13px;border:1px solid var(--line);border-radius:11px;background:var(--surface);color:var(--ink);font-size:12px;font-weight:600;white-space:nowrap}.mk-cats button span{display:grid;color:var(--accent)}.mk-cats svg,.mk-cats img{width:15px;height:15px}.mk-cats small{color:var(--muted);font-size:11px}.mk-cats button[aria-pressed=true]{border-color:var(--blue);background:var(--blue);color:#fff}.mk-cats button[aria-pressed=true] :is(span,small){color:#fff}
.mk-slide{grid-column:1/-1;min-width:0;margin:3px 0}#product-list{grid-auto-flow:dense}
.mk-none{padding:34px 20px;border:1px dashed var(--line);border-radius:16px;color:var(--muted);font-size:12px;text-align:center}.mk-none b{display:block;color:var(--ink);font-size:13px}.mk-none button{margin-top:12px;padding:8px 15px;border:1px solid var(--line);border-radius:99px;background:var(--surface);color:var(--ink);font-size:12px;font-weight:700}
.mk-set{display:grid;gap:16px;padding:0 0 4px}.mk-set fieldset{min-width:0;margin:0;padding:0;border:0}.mk-set legend{margin-bottom:8px;padding:0;font-size:12px;font-weight:700}.mk-opt{display:flex;flex-wrap:wrap;gap:7px}.mk-opt label{position:relative}.mk-opt input[type=radio],.mk-opt input[type=checkbox]{position:absolute;opacity:0}.mk-opt label span{display:block;padding:8px 13px;border:1px solid var(--line);border-radius:11px;font-size:12px;font-weight:600;cursor:pointer}.mk-opt input:checked+span{border-color:var(--accent);background:var(--blue-t);color:var(--accent)}.mk-opt input:focus-visible+span{outline:2px solid var(--accent);outline-offset:2px}
.mk-two{display:grid;grid-template-columns:1fr 1fr;gap:9px}.mk-two input{width:100%;height:42px;padding:0 13px;border:1px solid var(--line);border-radius:11px;background:var(--surface);color:var(--ink);font-size:16px;box-shadow:none}
.mk-box .lg-close svg{width:15px;height:15px}
@media(max-width:374px){.mk-cats{margin:-4px -10px;padding:7px 10px}}
@media(min-width:640px){.mk-cats{margin:-4px 0;padding:7px 0}.mk-find{max-width:520px}.mk .mk-q input,.mk-two input{font-size:13px}}
</style>

<div class="mk">
    @if ($sellers->isNotEmpty())
        <section>
            <div class="pc-h"><h3>{{ $mkIcon('<path d="M12 4c.900 5 3 7.100 8 8-5 .900-7.100 3-8 8-.900-5-3-7.100-8-8 5-.900 7.100-3 8-8z" fill="currentColor"/>') }}{{ __('Top sellers') }}</h3><a href="{{ route('shop.index') }}">{{ __('View all') }}{{ $mkIcon('<path d="m9 5 7 7-7 7"/>') }}</a></div>
            @include('shop._sellers')
        </section>
    @endif

    @auth @include('partials.banners', ['class' => '']) @endauth

    <div class="mk-find">
        <label class="mk-q">{{ $mkIcon('<circle cx="11" cy="11" r="6.500"/><path d="m16 16 4.500 4.500"/>') }}<input id="product-search" type="search" autocomplete="off" value="{{ (string) request('q') }}" aria-label="{{ __('Search products') }}" placeholder="{{ __('Search :n products', ['n' => number_format($products->count())]) }}"></label>
        <button type="button" class="mk-f" id="mk-open" aria-label="{{ __('Sort and filter') }}">{{ $mkIcon('<path d="M4 7h16M7 12h10M10 17h4"/>') }}<b id="mk-count" hidden></b></button>
    </div>

    @if (count($groups) > 1)
        <div class="mk-cats" role="group" aria-label="{{ __('Categories') }}">
            <button type="button" data-cat="" aria-pressed="true">{{ __('All') }}</button>
            @foreach ($groups as $id => $g)
                <button type="button" data-cat="{{ $id }}" id="cat-{{ Str::slug($g['name']) }}" aria-pressed="false"><span>@include('partials.brand-icon', ['icon' => $g['icon'] ?? '', 'class' => 'h-4 w-4'])</span>{{ $g['name'] }}<small>{{ count($g['products']) }}</small></button>
            @endforeach
        </div>
    @endif

    <div class="pc-list" id="product-list">
        @php $mkShown = 0; $mkAfter = min(3, $products->count()); @endphp
        @foreach ($groups as $id => $g) @foreach ($g['products'] as $p)
            <div data-cat="{{ $id }}" data-name="{{ Str::lower($p['name'] . ' ' . ($p['seller'] ?? '') . ' ' . $g['name'] . ' ' . $p['country']) }}" style="display:grid;min-width:0">@include('shop._card')</div>
            {{-- The sliding cards come after the first 3 products --}}
            @if (++$mkShown === $mkAfter)<div class="mk-slide" id="mk-slide">@include('shop._hello')</div>@endif
        @endforeach @endforeach
    </div>
    @if ($products->isEmpty())@include('shop._hello')<div class="mk-none"><b>{{ __('Nothing on sale right now') }}</b>{{ __('Check back soon. Stock is added often.') }}</div>@endif
    <div id="no-match" class="mk-none" hidden><b>{{ __('No products match') }}</b>{{ __('Try a shorter word or clear the filters.') }}<br><button type="button" id="mk-clear">{{ __('Clear all') }}</button></div>
</div>

@auth @include('shop._buy') @else @include('shop._sheet') @endauth

{{-- Sort and filter --}}
<div id="mk-box" class="lg lg-modal mk-box" hidden>
    <div class="lg-scrim" data-mk-shut></div>
    <form class="lg-sheet mk" role="dialog" aria-modal="true" aria-labelledby="mk-h" style="display:flex;gap:0" autocomplete="off">
        <div class="lg-sheet-head" style="align-items:center"><h3 id="mk-h" style="flex:1">{{ __('Sort and filter') }}</h3><button type="button" class="lg-close" data-mk-shut aria-label="{{ __('Close') }}">{{ $mkIcon('<path d="m6 6 12 12M18 6 6 18"/>') }}</button></div>
        <div class="lg-sheet-body"><div class="mk-set">
            <fieldset><legend>{{ __('Show first') }}</legend><div class="mk-opt">
                @foreach (['' => __('Normal order'), 'sold' => __('Most sold'), 'rating' => __('Best rated'), 'low' => __('Lowest price'), 'high' => __('Highest price'), 'new' => __('Newest')] as $k => $t)<label><input type="radio" name="sort" value="{{ $k }}" @checked($k === '')><span>{{ $t }}</span></label>@endforeach
            </div></fieldset>
            <fieldset><legend>{{ __('Price for one') }}</legend><div class="mk-two"><input name="min" type="number" inputmode="decimal" min="0" placeholder="{{ __('From') }}" aria-label="{{ __('Lowest price') }}"><input name="max" type="number" inputmode="decimal" min="0" placeholder="{{ __('To') }}" aria-label="{{ __('Highest price') }}"></div></fieldset>
            <fieldset><legend>{{ __('Only show') }}</legend><div class="mk-opt">
                @auth<label><input type="checkbox" name="saved" value="1"><span>{{ __('Saved by me') }}</span></label>@endauth
                <label><input type="checkbox" name="good" value="1"><span>{{ __('4 stars and up') }}</span></label>
                <label><input type="checkbox" name="bulk" value="1"><span>{{ __('Bulk prices') }}</span></label>
                <label><input type="checkbox" name="ours" value="1"><span>{{ __('Sold by') }} {{ config('app.name', 'Tavinzos') }}</span></label>
            </div></fieldset>
        </div></div>
        <div class="lg-sheet-foot"><div class="lg-buttons"><button type="reset" class="lg-soft">{{ __('Clear') }}</button><button type="submit" class="lg-cta" id="mk-show"></button></div></div>
    </form>
</div>
@endsection

@push('scripts')
@guest
{{-- Visitors get only what sorting and filtering need --}}
@php $mkOpen = $products->map(fn ($p) => ['shop' => (bool) $p['shop']] + \Illuminate\Support\Arr::only($p, ['id', 'slug', 'price', 'bulk', 'rating', 'reviews', 'sold', 'saved']))->values(); @endphp
<script>window.LOGS = { products: {{ \Illuminate\Support\Js::from($mkOpen) }} };</script>
@endguest
@verbatim
<script>
(function () {
    const $ = (id) => document.getElementById(id), list = $('product-list'), search = $('product-search'), box = $('mk-box'), form = box.querySelector('form'), cats = document.querySelectorAll('.mk-cats button');
    const by = new Map(window.LOGS.products.map((p) => [p.slug, p])), slide = $('mk-slide'), cards = [...list.children].filter((n) => n !== slide).map((n, i) => ({ n, i, p: by.get(n.firstElementChild.dataset.slug) }));
    let cat = '';
    document.body.appendChild(box);
    const sorts = { sold: (a, b) => b.p.sold - a.p.sold, rating: (a, b) => (b.p.rating || 0) - (a.p.rating || 0) || b.p.reviews - a.p.reviews, low: (a, b) => a.p.price.amount - b.p.price.amount, high: (a, b) => b.p.price.amount - a.p.price.amount, new: (a, b) => b.p.id - a.p.id };
    function run() {
        const q = search.value.trim().toLowerCase().split(/\s+/), f = form.elements, min = parseFloat(f.min.value), max = parseFloat(f.max.value), sort = form.querySelector('[name=sort]:checked').value; let n = 0;
        cards.forEach(({ n: node, p }) => {
            const on = (!cat || node.dataset.cat === cat) && q.every((w) => node.dataset.name.includes(w)) && !(p.price.amount < min) && !(p.price.amount > max) && (!(f.saved && f.saved.checked) || p.saved) && (!f.good.checked || p.rating >= 4) && (!f.bulk.checked || p.bulk.length) && (!f.ours.checked || !p.shop);
            node.style.display = on ? 'grid' : 'none'; if (on) n++;
        });
        list.append(...cards.slice().sort((a, b) => (sorts[sort] ? sorts[sort](a, b) : 0) || a.i - b.i).map((c) => c.n));
        if (slide) {                                             // keep the sliding cards after the first 3 that show
            const run = $('hi-run'), at = run.scrollLeft, on = [...list.children].filter((c) => c !== slide && c.style.display !== 'none');
            slide.hidden = !!search.value.trim() || !on.length;
            if (on.length) on[Math.min(3, on.length) - 1].after(slide);
            run.scrollTo({ left: at, behavior: 'instant' });
        }
        const used = (sort ? 1 : 0) + (isNaN(min) && isNaN(max) ? 0 : 1) + ['saved', 'good', 'bulk', 'ours'].filter((k) => f[k] && f[k].checked).length;
        $('mk-count').hidden = !used; $('mk-count').textContent = used; $('no-match').hidden = n > 0 || !cards.length;
        $('mk-show').textContent = n ? 'Show ' + n + (n === 1 ? ' product' : ' products') : 'Nothing matches';
    }
    const pick = (v) => { cat = v; cats.forEach((c) => c.setAttribute('aria-pressed', c.dataset.cat === v ? 'true' : 'false')); };
    search.addEventListener('input', () => { pick(''); run(); });          // a search always looks through everything
    cats.forEach((c) => c.addEventListener('click', () => { search.value = ''; pick(c.dataset.cat); run(); c.scrollIntoView({ block: 'nearest', inline: 'center' }); if (list.getBoundingClientRect().top < 104) { const s = $('app-scroll'); (s || window).scrollBy(0, list.getBoundingClientRect().top - 118); } }));
    const shut = () => { if (box.hidden) return; box.hidden = true; document.body.style.overflow = ''; $('mk-open').focus(); };
    $('mk-open').addEventListener('click', () => { run(); box.hidden = false; document.body.style.overflow = 'hidden'; box.querySelector('.lg-close').focus({ preventScroll: true }); });
    box.querySelectorAll('[data-mk-shut]').forEach((b) => b.addEventListener('click', shut)); document.addEventListener('keydown', (e) => { if (e.key === 'Escape') shut(); });
    form.addEventListener('input', run); form.addEventListener('reset', () => setTimeout(run)); form.addEventListener('submit', (e) => { e.preventDefault(); shut(); });
    $('mk-clear').addEventListener('click', () => { search.value = ''; pick(''); form.reset(); });
    document.addEventListener('product-saved', (e) => { const p = by.get(e.detail.slug); if (p) { p.saved = e.detail.on; if (form.elements.saved && form.elements.saved.checked) run(); } });
    const want = location.hash.startsWith('#cat-') && document.getElementById(location.hash.slice(1)); if (want && want.dataset.cat) pick(want.dataset.cat);
    run();
})();
</script>
@endverbatim
@endpush