@extends('layouts.admin')

@section('title', __('Categories'))

@php
    $caIcon = fn ($d) => new \Illuminate\Support\HtmlString('<svg class="ca-i" viewBox="0 0 24 24" aria-hidden="true">' . $d . '</svg>');
    $caPlus = '<path d="M12 5v14M5 12h14"/>';
    $caX    = '<path d="m6 6 12 12M18 6 6 18"/>';
    $caAll  = collect($categories);
    $caOn   = $caAll->filter(fn ($c) => $c->is_active);
    $caOff  = $caAll->count() - $caOn->count();
    $caLast = (int) $caAll->max('sort') + 1;                                   // a new category goes last
    $caKeys = $caAll->pluck('icon')->filter()->unique()->values();             // icons already in use, offered as buttons

    // Uses the verb the route was really registered with, so Delete cannot hit a 405.
    $caVerb = collect(Route::getRoutes()->getByName('admin.categories.destroy')?->methods() ?? [])->first(fn ($m) => ! in_array($m, ['GET', 'HEAD'], true)) ?? 'POST';

    $caJs = [
        'errors' => $errors->getBag('default')->toArray(),
        'old'    => $errors->any() ? \Illuminate\Support\Arr::except(session()->getOldInput(), ['_token', '_method', 'sort']) : [],
        'saving' => __('Saving…'),
        'failed' => __('The order was not fully saved. Check your connection and try again.'),
        'moved'  => __('Now number'),
    ];
@endphp

@section('header')
    <div class="ca-h">
        <div>
            <h2>{{ __('Categories') }}</h2>
            <p>{{ __('The groups your products are listed under.') }}</p>
        </div>
        <button type="button" class="ca-go" data-ca-open="ca-new">{{ $caIcon($caPlus) }}{{ __('New category') }}</button>
    </div>
@endsection

@push('head')
<style>
.ca-h{display:flex;align-items:flex-end;justify-content:space-between;gap:16px}
.ca-h h2{margin:0;font-size:26px;font-weight:800;letter-spacing:-.04em;line-height:1.2;color:var(--ad-i)}
.ca-h p{margin:3px 0 0;font-size:13.5px;color:var(--ad-m)}
/* keeps the hidden screen-reader text inside the scrolling area, so the whole page never scrolls */
.ca{position:relative}
.ca,.ca-sheet,.ca-ask,.ca-save{color:var(--ad-i);font-size:13.5px;line-height:1.5}
:is(.ca,.ca-h,.ca-sheet,.ca-ask) *{box-sizing:border-box}
:is(.ca,.ca-sheet,.ca-ask) :is(p,h3,ol,form){margin:0}.ca ol{padding:0;list-style:none}
.ca a{color:inherit;text-decoration:none}
.ca-i{display:block;width:18px;height:18px;flex:none;max-width:none;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
:is(.ca,.ca-h,.ca-sheet,.ca-ask) button{font-family:inherit;cursor:pointer;-webkit-tap-highlight-color:transparent}
:is(.ca,.ca-h,.ca-sheet,.ca-ask) :is(a,button,input):focus-visible{outline:2px solid var(--ad-o);outline-offset:2px}
.ca-go,.ca-alt{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:44px;padding:0 20px;flex:none;border:1px solid transparent;border-radius:99px;font-size:13.5px;font-weight:700;transition:background .2s,transform .2s var(--ad-ease)}
.ca-go{background:#d24417;color:#fff}.ca-go:hover{background:#b5390f}
.ca-alt{border-color:var(--ad-l);background:var(--ad-s);color:var(--ad-i)}.ca-alt:hover{background:var(--ad-f)}
:is(.ca-go,.ca-alt):active{transform:scale(.97)}:is(.ca-go,.ca-alt)[disabled]{opacity:.6;cursor:default}
.ca-warn{color:var(--ad-od)}

/* the order buyers get */
.ca-shelf{padding:24px 30px 26px;border-radius:26px;background:var(--ad-peach);color:var(--ad-brown)}
.ca-shelf h3{font-size:clamp(20px,2.4vw,26px);font-weight:800;letter-spacing:-.04em;line-height:1.2}
.ca-shelf p{margin-top:4px;font-weight:500}
.ca-shelf ol{display:flex;flex-wrap:wrap;gap:8px;margin-top:18px}
.ca-shelf li{display:flex;align-items:center;gap:9px;max-width:100%;min-height:42px;padding:0 17px 0 13px;border-radius:99px;background:var(--ad-s);color:var(--ad-i);font-weight:700}
.ca-shelf li span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ca-shelf li.is-held{background:#d24417;color:#fff}
.ca-art{display:grid;place-items:center;flex:none}.ca-art>*{display:block;width:var(--z,20px)!important;height:var(--z,20px)!important;max-width:none;object-fit:contain}

/* list */
.ca-tip{margin:22px 2px 12px!important;color:var(--ad-m)}
.ca-list{border:1px solid var(--ad-l);border-radius:22px;background:var(--ad-s)}
.ca-row{position:relative;display:grid;grid-template-columns:44px 46px minmax(0,1fr) 120px 46px auto;align-items:center;gap:14px;min-height:74px;padding:10px 16px 10px 8px;border-top:1px solid var(--ad-l);background:var(--ad-s);transition:background .15s}
.ca-row:first-child{border-top:0;border-radius:21px 21px 0 0}.ca-row:last-child{border-radius:0 0 21px 21px}.ca-row:only-child{border-radius:21px}
.ca-row:hover{background:var(--ad-f)}
.ca-row.is-held{z-index:3;background:var(--ad-ot);border-color:transparent;border-radius:18px;box-shadow:0 14px 34px -14px rgba(20,10,5,.4)}
.ca-grip{position:relative;z-index:1;display:grid;place-items:center;width:44px;height:48px;padding:0;border:0;border-radius:14px;background:none;color:var(--ad-m);font-size:14px;font-weight:700;font-variant-numeric:tabular-nums;cursor:grab!important;touch-action:none;user-select:none;-webkit-user-select:none}
.ca-grip .ca-i{display:none;stroke-width:2.6}.ca-row:hover .ca-grip .ca-i,.ca-grip:focus-visible .ca-i,.is-held .ca-i{display:block}
.ca-row:hover .ca-grip b,.ca-grip:focus-visible b,.is-held .ca-grip b{display:none}.ca-grip:hover{color:var(--ad-od)}.is-held .ca-grip{cursor:grabbing!important;color:var(--ad-od)}
.ca-pic{--z:24px;width:46px;height:46px;border-radius:14px;background:var(--ad-peach);color:var(--ad-brown);font-weight:800}
.ca-who{min-width:0}
.ca-name{display:block;max-width:100%;padding:0;border:0;background:none;color:inherit;font-size:14.5px;font-weight:700;letter-spacing:-.015em;line-height:1.35;text-align:left;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ca-name::after{content:"";position:absolute;inset:0}
.ca-name:focus-visible{outline:0!important}.ca-row:has(.ca-name:focus-visible){outline:2px solid var(--ad-o);outline-offset:-3px}
.ca-who small{color:var(--ad-m);font-size:13px}
.ca-row.is-off :is(.ca-pic,.ca-name){opacity:.55}
.ca-count{position:relative;z-index:1;justify-self:end;display:flex;align-items:center;min-height:44px;font-weight:600;font-variant-numeric:tabular-nums}
a.ca-count:hover{color:var(--ad-od);text-decoration:underline}span.ca-count{color:var(--ad-m)}
.ca-row :is(form,.ca-alt){position:relative;z-index:1}.ca-row .ca-alt{min-height:40px;padding:0 17px;font-size:13px}
.ca-switch{appearance:none;-webkit-appearance:none;position:relative;display:block;width:46px!important;height:28px!important;flex:none;margin:0;padding:0;border:0!important;border-radius:99px!important;background:color-mix(in srgb,var(--ad-m) 55%,var(--ad-s))!important;box-shadow:none!important;cursor:pointer;transition:background .2s}
.ca-switch::before{content:""!important;position:absolute;left:3px;top:3px;width:22px;height:22px;border-radius:50%;background:#fff;transition:translate .22s var(--ad-ease)}
.ca-switch:is([aria-checked=true],:checked){background:#1d8a55!important}.ca-switch:is([aria-checked=true],:checked)::before{translate:18px 0}
.ca-row .ca-switch::after{content:"";position:absolute;inset:-9px -7px}

/* appears once the order has changed */
.ca-save{position:sticky;bottom:20px;z-index:20;display:flex;align-items:center;gap:8px;width:fit-content;max-width:100%;margin:18px auto 0;padding:8px 8px 8px 22px;border-radius:99px;background:#241712;color:#fff;font-weight:600;box-shadow:0 18px 40px -16px rgba(20,10,5,.6);animation:ca-up .25s var(--ad-ease)}
.dark .ca-save{background:#35353b}.ca-save[hidden]{display:none}.ca-save span{margin-right:10px}
.ca-save .ca-alt{border-color:transparent;background:rgba(255,255,255,.14);color:#fff}.ca-save .ca-alt:hover{background:rgba(255,255,255,.24)}

.ca-none{display:grid;justify-items:center;gap:6px;padding:64px 24px;border:1px dashed var(--ad-l);border-radius:22px;text-align:center;color:var(--ad-m)}
.ca-none b{color:var(--ad-i);font-size:17px;font-weight:800;letter-spacing:-.03em}.ca-none button{margin-top:12px}
.ca-bad{margin:0 0 16px!important;padding:13px 16px;border-radius:16px;background:var(--ad-ot);color:var(--ad-od);font-weight:600}

/* side sheet and form */
.ca-sheet{position:fixed;inset:0 0 0 auto;width:min(500px,100vw);max-width:none;height:100vh;height:100dvh;max-height:none;margin:0;padding:0;border:0;border-radius:28px 0 0 28px;background:var(--ad-s);overflow:hidden}
.ca-sheet[open]{display:flex;flex-direction:column;animation:ca-side .3s var(--ad-ease)}
:is(.ca-sheet,.ca-ask)::backdrop{background:rgba(20,10,6,.5)}
@keyframes ca-side{from{transform:translateX(60px);opacity:0}}
@keyframes ca-up{from{transform:translateY(40px);opacity:0}}
.ca-sheet>header{display:flex;align-items:center;gap:14px;flex:none;padding:20px 20px 16px 26px;border-bottom:1px solid var(--ad-l)}
.ca-sheet>header>div{flex:1;min-width:0}.ca-sheet header p{color:var(--ad-m)}
.ca-sheet h3{font-size:19px;font-weight:800;letter-spacing:-.035em;line-height:1.25;overflow-wrap:anywhere}
.ca-x{display:grid;place-items:center;width:44px;height:44px;flex:none;padding:0;border:0;border-radius:50%;background:var(--ad-f);color:var(--ad-i)}.ca-x:hover{background:var(--ad-ot);color:var(--ad-od)}
.ca-sheet>form:not([hidden]){display:flex;flex-direction:column;flex:1;min-height:0}
.ca-fields{display:grid;align-content:start;gap:22px;flex:1;min-height:0;padding:24px 26px;overflow-y:auto;overscroll-behavior:contain}
.ca-foot{display:flex;gap:10px;flex:none;padding:14px 26px calc(16px + env(safe-area-inset-bottom));border-top:1px solid var(--ad-l)}
.ca-foot>*{min-height:48px}.ca-foot .ca-go{flex:1}
.ca-f{min-width:0}.ca-f label{display:block;margin-bottom:7px;font-weight:700}.ca-f label i{margin-left:4px;color:var(--ad-m);font-style:normal;font-weight:500}
.ca-f input{display:block;width:100%;height:48px;margin:0;padding:0 15px;border:1px solid transparent;border-radius:14px;background:var(--ad-f);color:var(--ad-i);font-size:14.5px;font-weight:500;box-shadow:none;transition:border-color .15s,background-color .15s}
.ca-f input:focus{border-color:var(--ad-o);background:var(--ad-s);outline:0!important;box-shadow:none}.ca-f input::placeholder{color:var(--ad-m);opacity:1;font-weight:400}
.ca-f [aria-invalid]{border-color:var(--ad-o)!important}.ca-err{display:block;margin-top:6px;color:var(--ad-od);font-size:13px;font-weight:600}
.ca-f small,.ca-vis small{display:block;color:var(--ad-m);font-size:12.5px;line-height:1.45}.ca-f small{margin-top:7px}
.ca-keys{display:grid;grid-template-columns:repeat(auto-fill,minmax(52px,1fr));gap:8px;margin-top:10px}
.ca-keys button{--z:24px;height:52px;padding:0;border:1px solid var(--ad-l);border-radius:14px;background:var(--ad-s);color:var(--ad-i)}
.ca-keys button:hover{background:var(--ad-f)}.ca-keys button[aria-pressed=true]{border-color:var(--ad-o);background:var(--ad-ot);color:var(--ad-od)}
.ca-vis{display:flex;align-items:center;justify-content:space-between;gap:16px;min-height:72px;padding:12px 0;border-block:1px solid var(--ad-l);cursor:pointer}.ca-vis b{font-weight:700}
.ca-ask{width:min(390px,calc(100vw - 32px));margin:auto;padding:26px 24px 20px;border:0;border-radius:26px;background:var(--ad-s);text-align:center}
.ca-ask h3{font-size:19px;font-weight:800;letter-spacing:-.03em}.ca-ask p{margin:6px 0 20px;color:var(--ad-m)}.ca-ask>div{display:grid;gap:8px}.ca-ask button{min-height:48px}
.ca-live{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}

@media(hover:none){.ca-grip .ca-i{display:block}.ca-grip b{display:none}}
@media(max-width:767px){
.ca-h h2{font-size:23px}.ca-h .ca-go{padding:0 17px 0 13px}.ca-shelf{padding:21px 20px 22px;border-radius:24px}.ca-shelf li{min-height:38px}
.ca-row{grid-template-columns:40px 44px minmax(0,1fr) 46px;gap:10px;padding:10px 14px 10px 4px}.ca-row .ca-alt,.ca-row .ca-count{display:none}.ca-grip{width:40px}.ca-pic{width:44px;height:44px}
.ca-name{white-space:normal;display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:2}
.ca-f input{font-size:16px}
.ca-sheet{inset:auto 0 0;width:100%;height:auto;max-height:93vh;max-height:93dvh;border-radius:26px 26px 0 0}.ca-sheet[open]{animation-name:ca-up}
.ca-sheet>header{padding:16px 14px 14px 18px}.ca-fields{padding:20px 18px}.ca-foot{padding-inline:18px}
.ca-save{padding-left:18px}.ca-save :is(.ca-alt,.ca-go){padding:0 16px}
}
@media(min-width:768px){.ca-small{display:none!important}}
@media(prefers-reduced-motion:reduce){.ca *,.ca-sheet[open]{animation:none!important;transition:none!important}}
</style>
@endpush

@section('content')
<div class="ca">
    @if ($errors->any())
        <div class="ca-bad" role="alert">@foreach ($errors->all() as $caE)<p>{{ $caE }}</p>@endforeach</div>
    @endif
    <div class="ca-bad" id="ca-failed" role="alert" hidden></div>

    @if ($caAll->isEmpty())
        <div class="ca-none"><b>{{ __('No categories yet') }}</b><span>{{ __('You need at least one before you can add products.') }}</span><button type="button" class="ca-go" data-ca-open="ca-new">{{ $caIcon($caPlus) }}{{ __('New category') }}</button></div>
    @else
        {{-- ───────── The order buyers get: follows along while you drag ───────── --}}
        <section class="ca-shelf">
            <h3>{{ __('The order buyers see') }}</h3>
            <p>{{ $caOn->count() }} {{ __('in the store') }}{{ $caOff ? ', ' . $caOff . ' ' . __('hidden') : '' }}</p>
            @if ($caOn->isNotEmpty())
                <ol id="ca-shelf">
                    @foreach ($caOn as $c)
                        <li data-id="{{ $c->id }}">@if ($c->icon)<span class="ca-art" aria-hidden="true">@include('partials.brand-icon', ['icon' => $c->icon, 'class' => 'h-5 w-5'])</span>@endif<span>{{ $c->name }}</span></li>
                    @endforeach
                </ol>
            @endif
        </section>

        @if ($caAll->count() > 1)<p class="ca-tip" id="ca-tip">{{ __('Drag a row by its left edge to move it. On a keyboard, use the up and down arrows there.') }}</p>@else<p class="ca-tip"></p>@endif

        {{-- ───────── Categories ───────── --}}
        <ol class="ca-list" id="ca-list">
            @foreach ($caAll as $c)
                <li class="ca-row {{ $c->is_active ? '' : 'is-off' }}" data-id="{{ $c->id }}" data-url="{{ route('admin.categories.update', $c->id) }}" data-name="{{ $c->name }}" data-icon="{{ $c->icon }}" data-on="{{ $c->is_active ? 1 : 0 }}" data-sort="{{ $c->sort }}">
                    <button type="button" class="ca-grip" aria-label="{{ __('Move') }} {{ $c->name }}" aria-describedby="ca-tip" @disabled($caAll->count() < 2)><b>{{ $loop->iteration }}</b>{{ $caIcon('<path d="M9 6v.01M9 12v.01M9 18v.01M15 6v.01M15 12v.01M15 18v.01"/>') }}</button>
                    <span class="ca-pic ca-art" aria-hidden="true">@if ($c->icon)@include('partials.brand-icon', ['icon' => $c->icon, 'class' => 'h-5 w-5'])@else<b style="width:auto!important;height:auto!important">{{ mb_strtoupper(mb_substr($c->name, 0, 2)) }}</b>@endif</span>
                    <div class="ca-who">
                        <button type="button" class="ca-name" data-ca-open="ca-c{{ $c->id }}">{{ $c->name }}</button>
                        <small class="{{ $c->is_active ? 'ca-small' : '' }}">{{ $c->is_active ? '' : __('Hidden') }}<span class="ca-small">{{ $c->is_active ? '' : ', ' }}{{ number_format($c->products) }} {{ (int) $c->products === 1 ? __('product') : __('products') }}</span></small>
                    </div>
                    @if ($c->products > 0)
                        <a class="ca-count" href="{{ route('admin.logs.index', ['category' => $c->id]) }}" title="{{ __('See these products') }}">{{ number_format($c->products) }} {{ (int) $c->products === 1 ? __('product') : __('products') }}</a>
                    @else
                        <span class="ca-count">{{ __('No products') }}</span>
                    @endif
                    <form method="POST" action="{{ route('admin.categories.update', $c->id) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="name" value="{{ $c->name }}"><input type="hidden" name="icon" value="{{ $c->icon }}"><input type="hidden" name="sort" value="{{ $c->sort }}"><input type="hidden" name="is_active" value="{{ $c->is_active ? 0 : 1 }}">
                        <button type="submit" class="ca-switch" role="switch" aria-checked="{{ $c->is_active ? 'true' : 'false' }}" aria-label="{{ __('Show in store') }}: {{ $c->name }}" title="{{ $c->is_active ? __('Hide from store') : __('Show in store') }}"></button>
                    </form>
                    <button type="button" class="ca-alt" data-ca-open="ca-c{{ $c->id }}" aria-label="{{ __('Edit') }} {{ $c->name }}">{{ __('Edit') }}</button>
                </li>
            @endforeach
        </ol>
        <div class="ca-save" id="ca-save" hidden><span>{{ __('Order changed') }}</span><button type="button" class="ca-alt" data-undo>{{ __('Undo') }}</button><button type="button" class="ca-go" data-save>{{ __('Save order') }}</button></div>
        <p class="ca-live" id="ca-live" role="status"></p>
    @endif
</div>

{{-- ───────── The form: once for a new category, once for each one you have ───────── --}}
@foreach (collect([null])->concat($caAll) as $c)
@php $caId = $c ? 'ca-c' . $c->id : 'ca-new'; @endphp
<dialog class="ca-sheet" id="{{ $caId }}" aria-labelledby="{{ $caId }}-h">
    <header>
        <div>
            <h3 id="{{ $caId }}-h">{{ $c->name ?? __('New category') }}</h3>
            <p>{{ $c ? number_format($c->products) . ' ' . ((int) $c->products === 1 ? __('product') : __('products')) : __('It goes last. Drag it into place after.') }}</p>
        </div>
        <button type="button" class="ca-x" data-ca-close aria-label="{{ __('Close') }}">{{ $caIcon($caX) }}</button>
    </header>
    <form method="POST" action="{{ $c ? route('admin.categories.update', $c->id) : route('admin.categories.store') }}" data-ca-form="{{ $caId }}">
        @csrf
        @if ($c) @method('PUT') @endif
        <input type="hidden" name="sort" value="{{ $c ? $c->sort : $caLast }}">
        <div class="ca-fields">
            <div class="ca-f">
                <label for="{{ $caId }}-n">{{ __('Name') }}</label>
                <input id="{{ $caId }}-n" name="name" type="text" value="{{ $c->name ?? '' }}" placeholder="Facebook" required autocomplete="off">
            </div>
            <div class="ca-f">
                <label for="{{ $caId }}-i">{{ __('Icon name') }} <i>{{ __('optional') }}</i></label>
                <input id="{{ $caId }}-i" name="icon" type="text" value="{{ $c->icon ?? '' }}" placeholder="facebook" autocomplete="off" autocapitalize="off" spellcheck="false">
                @if ($caKeys->isNotEmpty())
                    <div class="ca-keys" role="group" aria-label="{{ __('Icons you already use') }}">
                        @foreach ($caKeys as $caKey)
                            <button type="button" class="ca-art" data-key="{{ $caKey }}" title="{{ $caKey }}" aria-label="{{ $caKey }}" aria-pressed="false">@include('partials.brand-icon', ['icon' => $caKey, 'class' => 'h-5 w-5'])</button>
                        @endforeach
                    </div>
                    <small>{{ __('Pick one you already use, or type another name.') }}</small>
                @endif
            </div>
            <label class="ca-vis">
                <span><b>{{ __('Visible in store') }}</b><small>{{ __('Buyers can see this category.') }}</small></span>
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" class="ca-switch" @checked($c->is_active ?? true)>
            </label>
        </div>
        <div class="ca-foot">
            @if ($c)<button type="submit" class="ca-alt ca-warn" form="ca-d{{ $c->id }}">{{ __('Delete') }}</button>@endif
            <button type="submit" class="ca-go">{{ $c ? __('Save changes') : __('Add category') }}</button>
        </div>
    </form>
    @if ($c)
        <form method="POST" action="{{ route('admin.categories.destroy', $c->id) }}" id="ca-d{{ $c->id }}" hidden
              data-ask="{{ $c->products > 0 ? __('This category is in use') : __('Delete this category?') }}"
              data-ask-text="{{ $c->products > 0 ? __('Products still use it, so it will be hidden from the store instead of deleted.') : __('No products use it. It cannot be brought back.') }}"
              data-ask-yes="{{ $c->products > 0 ? __('Hide it') : __('Yes, delete it') }}">
            @csrf
            @if ($caVerb !== 'POST') @method($caVerb) @endif
        </form>
    @endif
</dialog>
@endforeach

<dialog class="ca-ask" id="ca-ask" aria-labelledby="ca-ask-h">
    <h3 id="ca-ask-h"></h3><p></p>
    <div><button type="button" class="ca-go" data-yes></button><button type="button" class="ca-alt" data-no>{{ __('Go back') }}</button></div>
</dialog>
@endsection

@push('scripts')
<script>window.caPage = {{ \Illuminate\Support\Js::from($caJs) }};</script>
@verbatim
<script>
(function () {
    const P = window.caPage, $ = (id) => document.getElementById(id), csrf = document.querySelector('meta[name="csrf-token"]').content;

    // ── Sheets
    const open = (id) => { const s = $(id); if (s && !s.open) { s.showModal(); keys(s); } return s; };
    document.querySelectorAll('[data-ca-open]').forEach((b) => b.addEventListener('click', () => open(b.dataset.caOpen)));
    document.querySelectorAll('.ca-sheet').forEach((s) => {
        let down = false;
        s.addEventListener('pointerdown', (e) => { down = e.target === s; });
        s.addEventListener('click', (e) => {
            if ((e.target === s && down) || e.target.closest('[data-ca-close]')) return s.close();
            const k = e.target.closest('[data-key]'); if (!k) return;
            const i = s.querySelector('[name=icon]'); i.value = i.value === k.dataset.key ? '' : k.dataset.key; keys(s);
        });
        s.querySelector('[name=icon]').addEventListener('input', () => keys(s));
    });
    function keys(s) { const v = s.querySelector('[name=icon]').value.trim(); s.querySelectorAll('[data-key]').forEach((k) => k.setAttribute('aria-pressed', k.dataset.key === v)); }

    // ── Are you sure
    const ask = $('ca-ask'); let yes = null;
    ask.addEventListener('click', (e) => { if (e.target === ask || e.target.closest('[data-no]')) ask.close(); else if (e.target.closest('[data-yes]')) { ask.close(); yes(); } });

    // ── Every form: ask before deleting, send once, remember which one it was
    document.addEventListener('submit', (e) => {
        const f = e.target; if (!f.closest('.ca, .ca-sheet')) return;
        if (f.dataset.sent) return e.preventDefault();
        if (f.dataset.ask && !f.dataset.sure) {
            e.preventDefault();
            ask.querySelector('h3').textContent = f.dataset.ask; ask.querySelector('p').textContent = f.dataset.askText; ask.querySelector('[data-yes]').textContent = f.dataset.askYes;
            yes = () => { f.dataset.sure = 1; f.requestSubmit(); }; ask.showModal(); ask.querySelector('[data-no]').focus({ preventScroll: true }); return;
        }
        f.dataset.sent = 1;
        try { f.dataset.caForm ? sessionStorage.setItem('ca-form', f.dataset.caForm) : sessionStorage.removeItem('ca-form'); } catch (x) {}
    });
    // If the browser keeps the page open (Back, or "stay on this page"), the forms work again.
    const again = () => document.querySelectorAll('form[data-sent]').forEach((f) => { delete f.dataset.sent; delete f.dataset.sure; });
    window.addEventListener('pageshow', again);

    // ── After a failed save: reopen that form with what was typed
    let last = null; try { last = sessionStorage.getItem('ca-form'); sessionStorage.removeItem('ca-form'); } catch (x) {}
    const wrong = Object.entries(P.errors || {});
    if (last && wrong.length && $(last)) {
        const s = $(last), f = s.querySelector('[data-ca-form]'), old = P.old || {};
        ['name', 'icon'].forEach((k) => { if (k in old) f.querySelector('[name=' + k + ']').value = old[k] ?? ''; });
        if ('is_active' in old) f.querySelector('[type=checkbox]').checked = String(old.is_active) === '1';
        open(last);
        wrong.forEach(([k, msgs]) => {
            const i = ['name', 'icon'].includes(k) ? f.querySelector('[name=' + k + ']') : null, m = document.createElement('span');
            m.className = 'ca-err'; m.id = 'ca-e-' + k; m.textContent = msgs.join(' ');
            if (i) { i.setAttribute('aria-invalid', 'true'); i.setAttribute('aria-describedby', m.id); i.after(m); } else f.querySelector('.ca-fields').prepend(m);
        });
        (f.querySelector('[aria-invalid]') || f.querySelector('[name=name]')).focus();
    }

    // ── Order: drag by the left edge, or use the arrow keys on it
    const list = $('ca-list'); if (!list) return;
    const shelf = $('ca-shelf'), bar = $('ca-save'), scroll = $('admin-scroll'), rows = () => [...list.children], first = rows(); let busy = false;
    const dirty = () => rows().some((r, i) => r !== first[i]);
    function draw() {
        rows().forEach((r, i) => { r.querySelector('.ca-grip b').textContent = i + 1; const s = shelf && shelf.querySelector('[data-id="' + r.dataset.id + '"]'); if (s) shelf.append(s); });
        bar.hidden = !dirty();
    }
    function hold(row, on) { row.classList.toggle('is-held', on); const s = shelf && shelf.querySelector('[data-id="' + row.dataset.id + '"]'); if (s) s.classList.toggle('is-held', on); }

    list.addEventListener('pointerdown', (e) => {
        const grip = e.target.closest('.ca-grip'); if (!grip || grip.disabled || e.button || busy) return;
        e.preventDefault(); grip.focus({ preventScroll: true });
        const row = grip.closest('.ca-row'), id = e.pointerId; let y = e.clientY, off = y - row.getBoundingClientRect().top, frame = 0;
        hold(row, true);
        // The neighbours are moved around the held row, never the row itself, so a finger keeps its grip.
        function place() {
            row.style.transform = ''; const top = y - off, h = row.offsetHeight; let n, went = false;
            while ((n = row.nextElementSibling) && top + h > n.getBoundingClientRect().top + n.offsetHeight / 2) { row.before(n); went = true; }
            while ((n = row.previousElementSibling) && top < n.getBoundingClientRect().top + n.offsetHeight / 2) { row.after(n); went = true; }
            if (went) draw();
            const box = list.getBoundingClientRect(), at = row.getBoundingClientRect().top;
            row.style.transform = 'translateY(' + (Math.min(Math.max(top, box.top - 8), box.bottom - h + 8) - at) + 'px)';
        }
        function tick() {
            const b = scroll.getBoundingClientRect(), up = b.top + 130 - y, dn = y - (b.bottom - 70);
            if (up > 0) scroll.scrollTop -= Math.min(14, up / 5); else if (dn > 0) scroll.scrollTop += Math.min(14, dn / 5);
            if (up > 0 || dn > 0) place();
            frame = requestAnimationFrame(tick);
        }
        const move = (ev) => { if (ev.pointerId === id) { y = ev.clientY; place(); } };
        const end = (ev) => {
            if (ev.pointerId !== id) return; cancelAnimationFrame(frame);
            document.removeEventListener('pointermove', move); ['pointerup', 'pointercancel'].forEach((n) => document.removeEventListener(n, end));
            row.style.transform = ''; hold(row, false); draw();
        };
        document.addEventListener('pointermove', move); ['pointerup', 'pointercancel'].forEach((n) => document.addEventListener(n, end));
        frame = requestAnimationFrame(tick);
    });
    list.addEventListener('keydown', (e) => {
        const grip = e.target.closest('.ca-grip'), up = e.key === 'ArrowUp'; if (!grip || busy || !(up || e.key === 'ArrowDown')) return;
        e.preventDefault(); const row = grip.closest('.ca-row'), n = up ? row.previousElementSibling : row.nextElementSibling; if (!n) return;
        up ? row.after(n) : row.before(n); draw(); row.scrollIntoView({ block: 'nearest' });
        $('ca-live').textContent = row.dataset.name + ': ' + P.moved + ' ' + (rows().indexOf(row) + 1);
    });
    bar.querySelector('[data-undo]').onclick = () => { list.append(...first); draw(); };

    // Each category that changed place is saved through your normal update route, one after another.
    bar.querySelector('[data-save]').onclick = async (e) => {
        const b = e.currentTarget, was = b.textContent; busy = true; bar.querySelectorAll('button').forEach((x) => { x.disabled = true; }); b.textContent = P.saving; $('ca-failed').hidden = true;
        try {
            for (const [i, r] of rows().entries()) {
                if (Number(r.dataset.sort) === i + 1) continue;
                const res = await fetch(r.dataset.url, {
                    method: 'POST', redirect: 'manual', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: new URLSearchParams({ _token: csrf, _method: 'PUT', name: r.dataset.name, icon: r.dataset.icon, sort: i + 1, is_active: r.dataset.on }),
                });
                if (!res.ok && res.type !== 'opaqueredirect') throw new Error(res.status);
                r.dataset.sort = i + 1;
            }
            window.removeEventListener('beforeunload', leave); location.reload();
        } catch (x) {
            busy = false; bar.querySelectorAll('button').forEach((n) => { n.disabled = false; }); b.textContent = was;
            const m = $('ca-failed'); m.textContent = P.failed; m.hidden = false; m.scrollIntoView({ block: 'center' });
        }
    };
    function leave(e) { if (dirty()) { e.preventDefault(); setTimeout(again, 300); } }
    window.addEventListener('beforeunload', leave);
})();
</script>
@endverbatim
@endpush