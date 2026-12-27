@extends('layouts.admin')

@section('title', __('Account stock'))

@php
    $acSym   = config('services.numbers.currency.symbol', '₦');
    $acMoney = fn ($v) => $acSym . number_format((float) $v, fmod((float) $v, 1) ? 2 : 0);
    $acIcon  = fn ($d) => new \Illuminate\Support\HtmlString('<svg viewBox="0 0 24 24" aria-hidden="true">' . $d . '</svg>');
    $acPlus  = '<path d="M12 5v14M5 12h14"/>';
    $acX     = '<path d="m6 6 12 12M18 6 6 18"/>';
    $acFind  = '<circle cx="11" cy="11" r="6.500"/><path d="m20 20-4.200-4.200"/>';

    // One query for the category list, shared by every form on the page.
    $acCats = \Illuminate\Support\Facades\DB::table('log_categories')->where('is_active', true)->orderBy('sort')->orderBy('name')->get();

    // Uses the verb the route was really registered with, so the button cannot hit a 405.
    $acVerb = collect(Route::getRoutes()->getByName('admin.logs.destroy')?->methods() ?? [])->first(fn ($m) => ! in_array($m, ['GET', 'HEAD'], true)) ?? 'POST';

    $acUrl = fn (array $c) => route('admin.logs.index', array_filter(array_merge($filters, $c), fn ($v) => $v !== '' && $v !== null));
    $acFiltered = $filters['q'] || $filters['category'] || $filters['status'];

    $acLow   = (int) $stats['low'];
    $acEmpty = (int) $stats['empty'];
    $acFine  = max(0, (int) $stats['products'] - $acLow - $acEmpty);
    $acMost  = max(1, (int) collect($products instanceof \Illuminate\Contracts\Pagination\Paginator ? $products->items() : $products)->max('stock'));

    $acJs = [
        'items'  => url('/admin/accounts'),        // + /{id}/items
        'item'   => url('/admin/accounts/item'),   // + /{id} and /{id}/destroy
        'levels' => \App\Support\BulkPrice::MAX_LEVELS,
        'errors' => $errors->getBag('default')->toArray(),
        'old'    => $errors->any() ? \Illuminate\Support\Arr::except(session()->getOldInput(), ['_token', '_method']) : [],
        't'      => [
            'loading' => __('Loading accounts'), 'failed' => __('The accounts did not load.'), 'retry' => __('Try again'),
            'none' => __('No accounts here yet.'), 'add' => __('Add stock'), 'nomatch' => __('Nothing matches.'),
            'account' => __('Account'), 'sale' => __('For sale'), 'sold' => __('Sold'), 'all' => __('All'),
            'edit' => __('Edit'), 'close' => __('Close'), 'save' => __('Save account'), 'saving' => __('Working…'), 'remove' => __('Delete'),
            'label' => __('Label or username'), 'link' => __('Preview link'), 'content' => __('Full account'),
            'replace' => __('Paste the full account. Saving replaces what is stored now.'), 'now' => __('Stored now:'),
            'askItem' => __('Delete this account?'), 'askItemText' => __('It leaves your stock and cannot be brought back.'),
            'saved' => __('Saved'), 'big' => __('That file is too big for the server.'), 'expired' => __('You were signed out or the page got too old. Copy what you typed, then refresh.'),
            'broke' => __('We could not confirm that it saved. What you typed is still here. Check the accounts list before you try again.'),
            'gone' => __('Remove'), 'qty' => __('Quantity'), 'each1' => __('Price for each account'), 'ormore' => __('or more'), 'each' => __('each'), 'save1' => __('saves'),
            'one' => __('account ready to add'), 'many' => __('accounts ready to add'),
        ],
    ];
@endphp

@section('header')
    <div class="ac-h">
        <div>
            <h2>{{ __('Account stock') }}</h2>
            <p>{{ __('What you sell, and how much of it is left.') }}</p>
        </div>
        <button type="button" class="ac-go" data-ac-open="ac-new">{{ $acIcon($acPlus) }}{{ __('New product') }}</button>
    </div>
@endsection

@push('head')
<style>
.ac-h{display:flex;align-items:flex-end;justify-content:space-between;gap:16px}
.ac-h h2{margin:0;font-size:26px;font-weight:800;letter-spacing:-.04em;line-height:1.2;color:var(--ad-i)}
.ac-h p{margin:3px 0 0;font-size:13.5px;color:var(--ad-m)}
.ac,.ac-sheet,.ac-ask{color:var(--ad-i);font-size:13.5px;line-height:1.5}
:is(.ac,.ac-h,.ac-sheet,.ac-ask) *{box-sizing:border-box}
:is(.ac,.ac-sheet,.ac-ask) :is(p,h3,dl,dd){margin:0}
.ac a{color:inherit;text-decoration:none}
:is(.ac,.ac-h,.ac-sheet) svg{display:block;width:18px;height:18px;flex:none;max-width:none;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
:is(.ac,.ac-h,.ac-sheet,.ac-ask) button{font-family:inherit;cursor:pointer;-webkit-tap-highlight-color:transparent}
:is(.ac,.ac-h,.ac-sheet,.ac-ask) :is(a,button,input,select,textarea,.ac-scroll):focus-visible{outline:2px solid var(--ad-o);outline-offset:2px}

/* buttons */
.ac-go,.ac-alt{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:44px;padding:0 20px;flex:none;border:1px solid transparent;border-radius:99px;font-size:13.5px;font-weight:700;transition:background .2s,transform .2s var(--ad-ease)}
.ac-go{background:#d24417;color:#fff}.ac-go:hover{background:#b5390f}
.ac-alt{border-color:var(--ad-l);background:var(--ad-s);color:var(--ad-i)}.ac-alt:hover{background:var(--ad-f)}
:is(.ac-go,.ac-alt):active{transform:scale(.97)}:is(.ac-go,.ac-alt)[disabled]{opacity:.6;cursor:default}
.ac-warn{color:var(--ad-od)}
.ac-round{display:grid;place-items:center;width:44px;height:44px;flex:none;padding:0;border:0;border-radius:50%;background:var(--ad-f);color:var(--ad-i)}
.ac-round:hover{background:var(--ad-ot);color:var(--ad-od)}

/* summary */
.ac-sum{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:20px 48px;padding:26px 30px 24px;border-radius:26px;background:var(--ad-peach);color:var(--ad-brown)}
.ac-sum>p{font-size:15px;font-weight:600}
.ac-sum>p b{display:block;font-size:clamp(38px,5vw,54px);font-weight:800;letter-spacing:-.055em;line-height:1}
.ac-sum dl{display:flex;gap:40px;align-items:flex-end}
.ac-sum dt{font-weight:600}.ac-sum dd{font-size:22px;font-weight:800;letter-spacing:-.035em;line-height:1.25}
.ac-health{grid-column:1/-1}
.ac-bar{display:flex;gap:3px;height:12px}
.ac-bar i{min-width:8px;border-radius:4px;flex:var(--v) 1 0}
.ac-key{display:flex;flex-wrap:wrap;gap:4px 24px;margin-top:10px;font-weight:600}
.ac-key>*{display:flex;align-items:center;gap:8px;min-height:28px}.ac-key a:hover{text-decoration:underline}
.ac-key i{width:10px;height:10px;border-radius:3px}
.is-fine{--c:#1d8a55}.is-low{--c:#d99a00}.is-none{--c:#d24417}
:is(.ac-bar,.ac-key) :is(.is-fine,.is-low,.is-none){background:var(--c)}

/* filters */
.ac-tools{display:flex;gap:10px;margin:20px 0 14px}
.ac-search{position:relative;flex:1;min-width:0}
.ac-search svg{position:absolute;left:16px;top:13px;color:var(--ad-m);pointer-events:none}
.ac :is(.ac-search input,.ac-pick){height:44px;border:1px solid transparent;border-radius:99px;background-color:var(--ad-f);color:var(--ad-i);font-size:14px;font-weight:500;box-shadow:none}
.ac .ac-search input{width:100%;padding:0 16px 0 44px}
.ac-search input::placeholder{color:var(--ad-m);opacity:1}
.ac-pick,.ac-f select{appearance:none;-webkit-appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23888891' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E")!important;background-repeat:no-repeat!important;background-size:16px!important;background-position:right 14px center!important}
.ac .ac-pick{max-width:190px;padding:0 38px 0 17px;font-weight:600;cursor:pointer;text-overflow:ellipsis}
.ac-seg{display:flex;flex:none;padding:4px;border-radius:99px;background:var(--ad-f)}
.ac-seg>*{display:flex;align-items:center;min-height:36px;padding:0 15px;border:0;border-radius:99px;background:none;color:var(--ad-m);font-size:13.5px;font-weight:600}
.ac-seg>*:hover{color:var(--ad-i)}
.ac-seg>:is([aria-current],[aria-pressed=true]){background:var(--ad-s);color:var(--ad-i);font-weight:700;box-shadow:0 1px 3px rgba(20,10,5,.14)}

/* products */
.ac-list{border:1px solid var(--ad-l);border-radius:22px;background:var(--ad-s);overflow:hidden}
.ac-row{--cols:minmax(0,1fr) 104px 74px 190px 58px 122px;position:relative;display:grid;grid-template-columns:var(--cols);align-items:center;gap:18px;min-height:74px;padding:10px 16px 10px 18px;border-top:1px solid var(--ad-l);transition:background .15s}
.ac-row:hover{background:var(--ad-f)}
.ac-cols{min-height:42px;padding-block:0;border:0;color:var(--ad-m);font-size:12.5px;font-weight:600}.ac-cols:hover{background:none}
.ac-num{text-align:right;font-variant-numeric:tabular-nums}
.ac-who{display:flex;align-items:center;gap:14px;min-width:0}
.ac-pic{display:grid;place-items:center;width:46px;height:46px;flex:none;overflow:hidden;border-radius:14px;background:var(--ad-peach);color:var(--ad-brown);font-size:14px;font-weight:800}
.ac-pic img,.ac-photo-now img{display:block;width:100%;height:100%;max-width:none;object-fit:cover}
.ac-who>div{min-width:0}
.ac-name{display:block;max-width:100%;padding:0;border:0;background:none;color:inherit;font-size:14.5px;font-weight:700;letter-spacing:-.015em;line-height:1.35;text-align:left;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ac-name::after{content:"";position:absolute;inset:0}
.ac-name:focus-visible{outline:0!important}.ac-row:has(.ac-name:focus-visible){outline:2px solid var(--ad-o);outline-offset:-3px;border-radius:14px}
.ac-who small{display:block;margin-top:1px;color:var(--ad-m);font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ac-who small b{color:var(--ad-od);font-weight:700}
.ac-row.is-off :is(.ac-pic,.ac-name){opacity:.55}
.ac-stock{display:grid;gap:6px;font-weight:700;font-variant-numeric:tabular-nums}
.ac-stock i{display:block;height:6px;border-radius:99px;background:var(--ad-l);overflow:hidden}
.ac-stock i::before{content:"";display:block;width:var(--w);height:100%;border-radius:99px;background:var(--c)}
.ac-stock.is-low{color:var(--ad-warn)}.ac-stock.is-none{color:var(--ad-od)}
.ac-row :is(form,.ac-alt){position:relative;z-index:1}.ac-row form{margin:0;display:grid;place-items:center}
.ac-row .ac-alt{min-height:40px;padding:0 14px 0 11px;gap:6px;font-size:13px}
.ac-price{font-weight:700}.ac-sold{color:var(--ad-m);font-weight:600}
.ac-phone{display:none}

/* on/off switch: works on a button and on a tick box */
.ac-switch{appearance:none;-webkit-appearance:none;position:relative;display:block;width:46px!important;height:28px!important;flex:none;margin:0;padding:0;border:0!important;border-radius:99px!important;background:color-mix(in srgb,var(--ad-m) 55%,var(--ad-s))!important;box-shadow:none!important;cursor:pointer;transition:background .2s}
.ac-switch::before{content:""!important;position:absolute;left:3px;top:3px;width:22px;height:22px;border-radius:50%;background:#fff;transform:none;clip-path:none;opacity:1;transition:translate .22s var(--ad-ease)}
.ac-switch:is([aria-checked=true],:checked){background:#1d8a55!important}.ac-switch:is([aria-checked=true],:checked)::before{translate:18px 0}
.ac-row .ac-switch::after{content:"";position:absolute;inset:-9px -7px}

.ac-none{display:grid;justify-items:center;gap:6px;padding:64px 24px;border:1px dashed var(--ad-l);border-radius:22px;text-align:center;color:var(--ad-m)}
.ac-none b{color:var(--ad-i);font-size:17px;font-weight:800;letter-spacing:-.03em}.ac-none :is(button,a){margin-top:12px}
.ac-pages{display:flex;justify-content:center;gap:10px;margin-top:18px}
.ac-bad{margin:0 0 16px!important;padding:13px 16px;border-radius:16px;background:var(--ad-ot);color:var(--ad-od);font-weight:600}.ac-bad p+p{margin-top:4px}

/* side sheet */
.ac-sheet{position:fixed;inset:0 0 0 auto;width:min(600px,100vw);max-width:none;height:100vh;height:100dvh;max-height:none;margin:0;padding:0;border:0;border-radius:28px 0 0 28px;background:var(--ad-s);overflow:hidden}
.ac-sheet[open]{display:flex;flex-direction:column;animation:ac-side .3s var(--ad-ease)}
:is(.ac-sheet,.ac-ask)::backdrop{background:rgba(20,10,6,.5)}
@keyframes ac-side{from{transform:translateX(60px);opacity:0}}
@keyframes ac-up{from{transform:translateY(60px);opacity:0}}
.ac-sheet>header{display:flex;align-items:center;gap:14px;flex:none;padding:20px 20px 16px 26px}
.ac-sheet>header>div{flex:1;min-width:0}
.ac-sheet h3{font-size:19px;font-weight:800;letter-spacing:-.035em;line-height:1.25;overflow-wrap:anywhere}
.ac-sheet header p{color:var(--ad-m)}
.ac-tabs{display:flex;gap:24px;flex:none;padding:0 26px;border-bottom:1px solid var(--ad-l)}
.ac-tabs button{min-height:46px;margin-bottom:-1px;padding:0;border:0;border-bottom:3px solid transparent;background:none;color:var(--ad-m);font-size:14px;font-weight:600}
.ac-tabs button[aria-selected=true]{border-color:var(--ad-o);color:var(--ad-i);font-weight:700}
.ac-scroll{flex:1;min-height:0;overflow-y:auto;overscroll-behavior:contain;padding:22px 26px 0}
.ac-scroll[hidden]{display:none}.ac-scroll>form{display:flex;flex-direction:column;min-height:100%;margin:0}
.ac-foot{position:sticky;bottom:0;z-index:2;display:flex;gap:10px;margin:auto -26px 0;padding:14px 26px calc(16px + env(safe-area-inset-bottom));border-top:1px solid var(--ad-l);background:var(--ad-s)}
.ac-foot .ac-go{flex:1;min-height:48px}
.ac-scroll>form>:nth-last-child(2){margin-bottom:26px}

/* form fields */
.ac-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:20px 16px}
.is-wide,.ac-photo{grid-column:1/-1}
.ac-f{display:block;min-width:0}.ac-f label{display:block}
.ac-f>span:first-child,.ac-f>label>span:first-child{display:block;margin-bottom:7px;font-weight:700}
.ac-f>span>i{margin-left:4px;color:var(--ad-m);font-style:normal;font-weight:500}
.ac-f :is(input,select,textarea){display:block;width:100%;height:48px;margin:0;padding:0 15px;border:1px solid transparent;border-radius:14px;background-color:var(--ad-f);color:var(--ad-i);font-size:14.5px;font-weight:500;box-shadow:none;transition:border-color .15s,background-color .15s}
.ac-f textarea{height:auto;min-height:104px;padding:13px 15px;line-height:1.55;resize:vertical}
.ac-f select{padding-right:40px;text-overflow:ellipsis}
.ac-f :is(input,select,textarea):focus{border-color:var(--ad-o);background-color:var(--ad-s);outline:0!important;box-shadow:none}
.ac-f :is(input,textarea)::placeholder{color:var(--ad-m);opacity:1;font-weight:400}
.ac-f small,.ac-photo small,.ac-opts small{display:block;margin-top:6px;color:var(--ad-m);font-size:12.5px;line-height:1.45}
.ac-f small a{color:var(--ad-od);font-weight:700;text-decoration:underline}
.ac-f [aria-invalid]{border-color:var(--ad-o)!important}
.ac-err{display:block;margin-top:6px;color:var(--ad-od);font-size:13px;font-weight:600}
.ac-form>.ac-err{grid-column:1/-1;margin-top:-12px}.ac-opts .ac-err{padding:0 0 10px;margin-top:0}
.ac-money{position:relative;display:block}.ac-money i{position:absolute;left:16px;top:13px;color:var(--ad-m);font-size:14.5px;font-style:normal;font-weight:600}.ac-f .ac-money input{padding-left:36px;font-weight:700}
.ac-photo{position:relative;display:flex;align-items:center;gap:16px;padding:12px;border:1px dashed color-mix(in srgb,var(--ad-m) 55%,transparent);border-radius:20px;cursor:pointer}
.ac-photo:hover{background:var(--ad-f)}.ac-photo:focus-within,.ac-photo.is-over{outline:2px solid var(--ad-o);outline-offset:2px}
.ac-photo-now{display:grid;place-items:center;width:68px;height:68px;flex:none;overflow:hidden;border-radius:14px;background:var(--ad-peach);color:var(--ad-brown)}
.ac-photo small{margin-top:1px}.ac-photo b{font-weight:700;overflow-wrap:anywhere}
.ac-photo input{position:absolute;inset:0;width:100%;height:100%;opacity:0;cursor:pointer;font-size:0}
.ac-opts{border-top:1px solid var(--ad-l)}
.ac-opts label{display:flex;align-items:center;justify-content:space-between;gap:16px;min-height:68px;padding:10px 0;border-bottom:1px solid var(--ad-l);cursor:pointer}
.ac-opts label:last-child{border-bottom:0}.ac-opts b{font-weight:700}.ac-opts small{margin-top:0}

.ac-bulk{min-width:0;margin:0;padding:0;border:0}.ac-bulk legend{margin-bottom:7px;padding:0;font-weight:700}.ac-bulk legend i{margin-left:4px;color:var(--ad-m);font-style:normal;font-weight:500}
.ac-level{display:grid;grid-template-columns:84px auto minmax(96px,1fr) auto 44px;align-items:center;gap:10px;margin-bottom:8px}
.ac-level>span{color:var(--ad-m)}.ac-level b{color:var(--ad-ok);font-weight:700}
.ac-level input{display:block;width:100%;height:48px;margin:0;padding:0 14px;border:1px solid transparent;border-radius:14px;background:var(--ad-f);color:var(--ad-i);font-size:14.5px;font-weight:700;box-shadow:none}
.ac-level .ac-money input{padding-left:36px}.ac-level input:focus{border-color:var(--ad-o);background:var(--ad-s);outline:0!important;box-shadow:none}
.ac-level button{display:grid;place-items:center;width:44px;height:44px;padding:0;border:0;border-radius:50%;background:none;color:var(--ad-m)}.ac-level button:hover{background:var(--ad-ot);color:var(--ad-od)}
.ac-bulk>small{display:block;margin-top:9px;color:var(--ad-m);font-size:12.5px;line-height:1.45}

/* add stock */
.ac-stack{display:grid;gap:22px}
.ac-stack textarea{min-height:230px;font:500 13px/1.7 ui-monospace,Menlo,Consolas,monospace!important;white-space:pre;overflow-x:auto}
.ac-ways{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin:0;padding:0;border:0}
.ac-ways legend{margin-bottom:7px;padding:0;font-weight:700}
.ac-ways label{position:relative;display:block;padding:12px 14px;border:1px solid var(--ad-l);border-radius:14px;cursor:pointer}
.ac-ways b{display:block;font-weight:700}.ac-ways small{display:block;color:var(--ad-m);font-size:12.5px;line-height:1.4}
.ac-ways input{position:absolute;inset:0;width:100%;height:100%;margin:0;opacity:0;cursor:pointer}
.ac-ways label:has(:checked){border-color:var(--ad-o);background:var(--ad-ot)}.ac-ways label:has(:checked) small{color:inherit}.ac-ways label:has(:focus-visible){outline:2px solid var(--ad-o);outline-offset:2px}
.ac-count{min-height:20px;margin-top:8px!important;color:var(--ad-ok);font-weight:700}

/* accounts in a product */
.ac-inbar{position:sticky;top:-22px;z-index:2;display:flex;gap:10px;margin:-22px -26px 0;padding:18px 26px 12px;background:var(--ad-s)}
.ac-inbar .ac-search input{height:44px;border:1px solid transparent;border-radius:99px;background:var(--ad-f);color:var(--ad-i);font-size:14px;box-shadow:none}
.ac-inbar .ac-search input{width:100%;padding:0 16px 0 44px}
.ac-seg small{margin-left:6px;font-weight:600;font-size:12.5px;color:var(--ad-m)}
.ac-items{padding-bottom:26px}
.ac-it{border-bottom:1px solid var(--ad-l)}.ac-it[hidden]{display:none}
.ac-it>div{display:flex;align-items:center;gap:12px;min-height:62px;padding:8px 0}
.ac-it>div>span{flex:1;min-width:0}.ac-it b{display:block;font-weight:700;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ac-it a,.ac-it span small{display:block;color:var(--ad-m);font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;text-decoration:none}.ac-it a:hover{color:var(--ad-od);text-decoration:underline}
.ac-tag{flex:none;padding:4px 11px;border-radius:99px;background:var(--ad-okt);color:var(--ad-ok);font-size:12.5px;font-style:normal;font-weight:700}.ac-tag.is-sold{background:var(--ad-f);color:var(--ad-m)}
.ac-it .ac-alt{min-height:40px;padding:0 15px;font-size:13px}
.ac-it form{display:grid;gap:16px;margin:0;padding:6px 0 20px}.ac-it form textarea{font:500 13px/1.6 ui-monospace,Menlo,Consolas,monospace!important}
.ac-btns{display:flex;gap:10px}.ac-it .ac-btns>*{min-height:44px}.ac-btns .ac-go{flex:1}
.ac-wait{padding:52px 0;text-align:center;color:var(--ad-m);font-weight:500}.ac-wait button{margin-top:14px}

/* short message after a save */
.ac-said{position:absolute;left:50%;bottom:98px;z-index:9;translate:-50% 0;width:max-content;max-width:calc(100% - 36px);padding:12px 20px;border-radius:22px;background:#241712;color:#fff;font-weight:600;text-align:center;box-shadow:0 14px 34px -14px rgba(20,10,5,.6);animation:ac-said .25s var(--ad-ease)}
.dark .ac-said{background:#3a3a41}.ac>.ac-said{position:fixed;bottom:calc(26px + var(--ad-bar,0px) + env(safe-area-inset-bottom));z-index:50}
@keyframes ac-said{from{opacity:0;transform:translateY(10px)}}

/* are you sure */
.ac-ask{width:min(390px,calc(100vw - 32px));margin:auto;padding:26px 24px 20px;border:0;border-radius:26px;background:var(--ad-s);text-align:center}
.ac-ask h3{font-size:19px;font-weight:800;letter-spacing:-.03em}.ac-ask p{margin:6px 0 20px;color:var(--ad-m)}
.ac-ask>div{display:grid;gap:8px}.ac-ask button{min-height:48px}

@media(max-width:1239px){.ac-row{--cols:minmax(0,1fr) 92px 150px 50px 122px;gap:14px}.ac-sold{display:none}.ac-name{white-space:normal;display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:2}}
@media(max-width:1099px){.ac-tools{flex-wrap:wrap}.ac-search{flex:1 0 100%}.ac-inbar .ac-search{flex:1}.ac-pick{flex:1;min-width:0}.ac .ac-pick{max-width:none}}
@media(max-width:767px){
.ac-h h2{font-size:23px}.ac-h .ac-go{padding:0 17px 0 13px}
.ac-sum{grid-template-columns:1fr;padding:22px 20px 18px;border-radius:24px}.ac-sum dl{gap:32px}.ac-sum dd{font-size:19px}
.ac-seg{flex:1 0 100%}.ac-seg>*{flex:1;justify-content:center;padding:0 8px;min-height:38px}
.ac-search input,.ac-inbar .ac-search input,.ac-f :is(input,select,textarea){font-size:16px!important}
.ac-cols,.ac-price,.ac-vis{display:none!important}.ac-phone{display:inline}
.ac-row{grid-template-columns:minmax(0,1fr) 44px;gap:10px 12px;padding:14px}
.ac-list>.ac-cols+.ac-row{border-top:0}
.ac-stock{grid-column:1/-1;grid-row:2;grid-template-columns:auto 1fr;align-items:center;gap:12px;font-size:13px}
.ac-row .ac-alt{width:44px;min-height:44px;padding:0}.ac-row .ac-alt span{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}
.ac-sheet{inset:auto 0 0;width:100%;height:93vh;height:93dvh;border-radius:26px 26px 0 0}.ac-sheet[open]{animation-name:ac-up}
.ac-sheet>header{padding:16px 14px 12px 18px}.ac-tabs{padding:0 18px}.ac-scroll{padding:20px 18px 0}.ac-foot{margin-inline:-18px;padding-inline:18px}
.ac-inbar{flex-direction:column;top:-20px;margin:-20px -18px 0;padding:16px 18px 10px}.ac-inbar .ac-search,.ac-inbar .ac-seg{flex:none;width:100%}
.ac-level{grid-template-columns:62px auto minmax(0,1fr) 40px;gap:8px}.ac-level>span:nth-of-type(3){grid-column:3;grid-row:2;margin-top:-4px}.ac-level>span:nth-of-type(3):not(:has(b:not(:empty))){display:none}.ac-level button{grid-column:4;grid-row:1;width:40px}.ac-level input{font-size:16px;padding:0 10px}
.ac-ways{grid-template-columns:1fr}.ac-stack textarea{min-height:170px}
}
@media(prefers-reduced-motion:reduce){:is(.ac,.ac-sheet) *,.ac-sheet[open]{animation:none!important;transition:none!important}}
</style>
@endpush

@section('content')
<div class="ac">
    {{-- Read by the script after a save in the background --}}
    <div id="ac-state" hidden data-errors="{{ json_encode($acJs['errors']) }}"></div>

    @if ($errors->any())
        <div class="ac-bad" role="alert">@foreach ($errors->all() as $acE)<p>{{ $acE }}</p>@endforeach</div>
    @endif

    {{-- ───────── How the stock is doing ───────── --}}
    <section class="ac-sum" aria-label="{{ __('Stock summary') }}">
        <p><b>{{ number_format($stats['in_stock']) }}</b>{{ __('accounts ready to sell') }}</p>
        <dl>
            <div><dt>{{ __('Sold') }}</dt><dd>{{ number_format($stats['sold']) }}</dd></div>
            <div><dt>{{ __('Revenue') }}</dt><dd>{{ $acMoney($stats['revenue']) }}</dd></div>
        </dl>
        @if ($stats['products'] > 0)
            <div class="ac-health">
                <div class="ac-bar" aria-hidden="true">
                    @if ($acFine)<i class="is-fine" style="--v:{{ $acFine }}"></i>@endif
                    @if ($acLow)<i class="is-low" style="--v:{{ $acLow }}"></i>@endif
                    @if ($acEmpty)<i class="is-none" style="--v:{{ $acEmpty }}"></i>@endif
                </div>
                <div class="ac-key">
                    <span><i class="is-fine"></i>{{ number_format($acFine) }} {{ $acFine === 1 ? __('product with enough') : __('products with enough') }}</span>
                    <span><i class="is-low"></i>{{ number_format($acLow) }} {{ __('running low') }}</span>
                    <span><i class="is-none"></i>{{ number_format($acEmpty) }} {{ __('empty') }}</span>
                </div>
            </div>
        @endif
    </section>

    {{-- ───────── Find a product ───────── --}}
    <form method="GET" action="{{ route('admin.logs.index') }}" class="ac-tools" role="search" id="ac-tools">
        <div class="ac-search">
            {{ $acIcon($acFind) }}
            <input name="q" type="search" value="{{ $filters['q'] }}" placeholder="{{ __('Search products') }}" aria-label="{{ __('Search products') }}" autocapitalize="off" enterkeyhint="search">
        </div>
        <nav class="ac-seg" aria-label="{{ __('In store or hidden') }}">
            @foreach (['' => __('All'), 'active' => __('Visible'), 'hidden' => __('Hidden')] as $acK => $acV)
                <a href="{{ $acUrl(['status' => $acK]) }}" @if ((string) $filters['status'] === (string) $acK) aria-current="true" @endif>{{ $acV }}</a>
            @endforeach
        </nav>
        @if ($filters['status'])<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
        <select name="category" class="ac-pick" aria-label="{{ __('Category') }}">
            <option value="">{{ __('All categories') }}</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat->id }}" @selected($filters['category'] == $cat->id)>{{ $cat->name }}</option>
            @endforeach
        </select>
        <select name="sort" class="ac-pick" aria-label="{{ __('Sort by') }}">
            @foreach (['stock_asc' => __('Lowest stock'), 'stock_desc' => __('Highest stock'), 'sold_desc' => __('Best selling'), 'price_desc' => __('Highest price'), 'price_asc' => __('Lowest price'), 'newest' => __('Newest'), 'name' => __('Name, A to Z')] as $acK => $acV)
                <option value="{{ $acK }}" @selected($filters['sort'] === $acK)>{{ $acV }}</option>
            @endforeach
        </select>
        <noscript><button class="ac-alt">{{ __('Apply') }}</button></noscript>
    </form>

    {{-- ───────── Products ───────── --}}
    @if (count($products))
        <div class="ac-list">
            <div class="ac-row ac-cols" aria-hidden="true">
                <span>{{ __('Product') }}</span><span class="ac-num ac-price">{{ __('Price') }}</span><span class="ac-num ac-sold">{{ __('Sold') }}</span><span>{{ __('Stock') }}</span><span>{{ __('In store') }}</span><span></span>
            </div>
            @foreach ($products as $p)
                @php
                    $acS = (int) $p->stock;
                    [$acState, $acText] = $acS <= 0
                        ? ($p->pre_order ? ['is-low', __('Pre-order only')] : ['is-none', __('Empty')])
                        : ($acS <= $lowStock ? ['is-low', number_format($acS) . ' ' . __('left')] : ['is-fine', number_format($acS)]);
                @endphp
                <div class="ac-row {{ $p->is_active ? '' : 'is-off' }}">
                    <div class="ac-who">
                        <span class="ac-pic">
                            @if ($p->image)<img src="{{ route('media.show', $p->image) }}" alt="" loading="lazy">
                            @elseif ($p->flag)<img src="https://flagcdn.com/w80/{{ $p->flag }}.png" alt="" loading="lazy">
                            @else{{ mb_strtoupper(mb_substr($p->name, 0, 2)) }}@endif
                        </span>
                        <div>
                            <button type="button" class="ac-name" data-ac-open="ac-p{{ $p->id }}" data-ac-tab="edit" title="{{ $p->name }}">{{ $p->name }}</button>
                            <small><span class="ac-phone"><b>{{ $acMoney($p->price) }}</b>, {{ $p->is_active ? number_format($p->sold_count) . ' ' . __('sold') : __('hidden') }}</span><span class="ac-vis">{{ $p->category_name ?? $p->category }}@if ($p->seller_name ?? null), {{ __('sold by') }} {{ $p->seller_name }}@endif @if ($acB = \App\Support\BulkPrice::levels($p->bulk_prices ?? null)), {{ __('bulk price from') }} {{ $acB[0]['min'] }}@endif</span></small>
                        </div>
                    </div>
                    <span class="ac-num ac-price">{{ $acMoney($p->price) }}</span>
                    <span class="ac-num ac-sold">{{ number_format($p->sold_count) }}</span>
                    <span class="ac-stock {{ $acState }}">{{ $acText }}<i style="--w:{{ $acS > 0 ? max(4, round($acS / $acMost * 100)) : 0 }}%"></i></span>
                    <form method="POST" action="{{ route('admin.logs.toggle', $p->id) }}" class="ac-vis">
                        @csrf
                        <button type="submit" class="ac-switch" role="switch" aria-checked="{{ $p->is_active ? 'true' : 'false' }}" aria-label="{{ __('Show in store') }}: {{ $p->name }}" title="{{ $p->is_active ? __('Hide from store') : __('Show in store') }}"></button>
                    </form>
                    <button type="button" class="ac-alt" data-ac-open="ac-p{{ $p->id }}" data-ac-tab="stock">{{ $acIcon($acPlus) }}<span>{{ __('Add stock') }}</span></button>
                </div>
            @endforeach
        </div>
        @if ($products instanceof \Illuminate\Contracts\Pagination\Paginator && $products->hasPages())
            @php $products->appends($filters); @endphp
            <nav class="ac-pages" aria-label="{{ __('Pages') }}">
                @if ($products->previousPageUrl())<a class="ac-alt" href="{{ $products->previousPageUrl() }}">{{ __('Back') }}</a>@endif
                @if ($products->nextPageUrl())<a class="ac-alt" href="{{ $products->nextPageUrl() }}">{{ __('Next') }}</a>@endif
            </nav>
        @endif
    @elseif ($acFiltered)
        <div class="ac-none"><b>{{ __('No product matches') }}</b><span>{{ __('Try another word, or look in every category.') }}</span><a class="ac-alt" href="{{ route('admin.logs.index') }}">{{ __('Show all products') }}</a></div>
    @else
        <div class="ac-none"><b>{{ __('Nothing on the shelf yet') }}</b><span>{{ __('Create a product, then fill it with accounts.') }}</span><button type="button" class="ac-go" data-ac-open="ac-new">{{ $acIcon($acPlus) }}{{ __('New product') }}</button></div>
    @endif
</div>

{{-- ───────── New product ───────── --}}
<dialog class="ac-sheet" id="ac-new" aria-labelledby="ac-new-h">
    <header>
        <div><h3 id="ac-new-h">{{ __('New product') }}</h3><p>{{ __('You add its accounts after this.') }}</p></div>
        <button type="button" class="ac-round" data-ac-close aria-label="{{ __('Close') }}">{{ $acIcon($acX) }}</button>
    </header>
    <div class="ac-scroll">
        <form method="POST" action="{{ route('admin.logs.store') }}" enctype="multipart/form-data" data-ac-form="ac-new">
            @csrf
            @include('admin.logs._fields', ['p' => null, 'cats' => $acCats])
            <div class="ac-foot"><button type="submit" class="ac-go">{{ __('Create product') }}</button></div>
        </form>
    </div>
</dialog>

{{-- ───────── One sheet for each product ───────── --}}
@foreach ($products as $p)
<dialog class="ac-sheet" id="ac-p{{ $p->id }}" data-id="{{ $p->id }}" aria-labelledby="ac-p{{ $p->id }}-h">
    <header>
        <div>
            <h3 id="ac-p{{ $p->id }}-h">{{ $p->name }}</h3>
            <p>{{ $acMoney($p->price) }}, {{ number_format($p->stock) }} {{ __('in stock') }}, {{ number_format($p->sold_count) }} {{ __('sold') }}</p>
        </div>
        <button type="button" class="ac-round" data-ac-close aria-label="{{ __('Close') }}">{{ $acIcon($acX) }}</button>
    </header>
    <div class="ac-tabs" role="tablist">
        @foreach (['edit' => __('Details'), 'stock' => __('Add stock'), 'items' => __('Accounts')] as $acK => $acV)
            <button type="button" role="tab" id="ac-t-{{ $acK }}-{{ $p->id }}" data-tab="{{ $acK }}" aria-controls="ac-{{ $acK }}-{{ $p->id }}" aria-selected="{{ $acK === 'edit' ? 'true' : 'false' }}" @if ($acK !== 'edit') tabindex="-1" @endif>{{ $acV }}</button>
        @endforeach
    </div>

    <div class="ac-scroll" role="tabpanel" id="ac-edit-{{ $p->id }}" data-panel="edit" aria-labelledby="ac-t-edit-{{ $p->id }}">
        <form method="POST" action="{{ route('admin.logs.update', $p->id) }}" enctype="multipart/form-data" data-ac-form="ac-p{{ $p->id }}:edit" id="ac-f{{ $p->id }}">
            @csrf
            @method('PUT')
            @include('admin.logs._fields', ['p' => $p, 'cats' => $acCats])
            <div class="ac-foot">
                <button type="submit" class="ac-alt ac-warn" form="ac-d{{ $p->id }}">{{ __('Clear and hide') }}</button>
                <button type="submit" class="ac-go">{{ __('Save changes') }}</button>
            </div>
        </form>
    </div>

    <div class="ac-scroll" role="tabpanel" id="ac-stock-{{ $p->id }}" data-panel="stock" aria-labelledby="ac-t-stock-{{ $p->id }}" hidden>
        <form method="POST" action="{{ route('admin.logs.stock', $p->id) }}" enctype="multipart/form-data" data-ac-form="ac-p{{ $p->id }}:stock">
            @csrf
            <div class="ac-stack">
                <fieldset class="ac-ways">
                    <legend>{{ __('How are the accounts laid out?') }}</legend>
                    <label><input type="radio" name="delimiter" value="line" checked data-hint="user:pass | https://facebook.com/username"><b>{{ __('One per line') }}</b><small>{{ __('Put the preview link after a |') }}</small></label>
                    <label><input type="radio" name="delimiter" value="blank" data-hint="user: name&#10;pass: secret&#10;https://facebook.com/username&#10;&#10;user: next one"><b>{{ __('In blocks') }}</b><small>{{ __('Empty line between accounts, link on its own line') }}</small></label>
                    <label><input type="radio" name="delimiter" value="comma" data-hint="user:pass,https://facebook.com/username"><b>{{ __('CSV rows') }}</b><small>{{ __('Second column is the link') }}</small></label>
                </fieldset>
                <div class="ac-f">
                    <label><span>{{ __('Paste accounts') }}</span>
                        <textarea name="paste" rows="8" placeholder="user:pass | https://facebook.com/username" spellcheck="false" autocapitalize="off" autocomplete="off"></textarea></label>
                    <p class="ac-count" role="status"></p>
                </div>
                <label class="ac-photo">
                    <span class="ac-photo-now">{{ $acIcon('<path d="M12 15V4M8 8l4-4 4 4M5 14v5h14v-5"/>') }}</span>
                    <span><b data-ac-filename>{{ __('Or choose a file') }}</b><small>{{ __('A .txt or .csv file, laid out the same way.') }}</small></span>
                    <input type="file" name="file" accept=".txt,.csv" data-ac-file>
                </label>
            </div>
            <div class="ac-foot"><button type="submit" class="ac-go">{{ __('Add to stock') }}</button></div>
        </form>
    </div>

    <div class="ac-scroll" role="tabpanel" id="ac-items-{{ $p->id }}" data-panel="items" aria-labelledby="ac-t-items-{{ $p->id }}" hidden>
        <div class="ac-inbar" hidden>
            <div class="ac-search">{{ $acIcon($acFind) }}<input type="search" placeholder="{{ __('Search accounts') }}" aria-label="{{ __('Search accounts') }}" autocapitalize="off"></div>
            <div class="ac-seg" role="group" aria-label="{{ __('Which accounts') }}"></div>
        </div>
        <div class="ac-items" aria-live="polite"></div>
    </div>

    <form method="POST" action="{{ route('admin.logs.destroy', $p->id) }}" id="ac-d{{ $p->id }}" hidden
          data-ask="{{ __('Clear stock and hide this product?') }}" data-ask-text="{{ __('Unsold accounts are deleted and buyers stop seeing the product.') }}" data-ask-yes="{{ __('Yes, clear and hide') }}">
        @csrf
        @if ($acVerb !== 'POST') @method($acVerb) @endif
    </form>
</dialog>
@endforeach

{{-- ───────── Are you sure ───────── --}}
<dialog class="ac-ask" id="ac-ask" aria-labelledby="ac-ask-h">
    <h3 id="ac-ask-h"></h3><p></p>
    <div><button type="button" class="ac-go" data-yes></button><button type="button" class="ac-alt" data-no>{{ __('Go back') }}</button></div>
</dialog>
@endsection

@push('scripts')
<script>window.acPage = {{ \Illuminate\Support\Js::from($acJs) }};</script>
@verbatim
<script>
(function () {
    const P = window.acPage, T = P.t, csrf = document.querySelector('meta[name="csrf-token"]').content;
    const $ = (id) => document.getElementById(id);
    const make = (tag, props, ...kids) => { const n = Object.assign(document.createElement(tag), props || {}); n.append(...kids); return n; };

    // ── Filters: a new choice applies straight away
    $('ac-tools').querySelectorAll('select').forEach((s) => s.addEventListener('change', () => $('ac-tools').requestSubmit()));

    // ── Sheets and their tabs
    function tab(sheet, name, focus) {
        sheet.querySelectorAll('[role=tab]').forEach((t) => {
            const on = t.dataset.tab === name;
            t.setAttribute('aria-selected', on); t.tabIndex = on ? 0 : -1; if (on && focus) t.focus();
        });
        sheet.querySelectorAll('[data-panel]').forEach((p) => { p.hidden = p.dataset.panel !== name; });
        if (name === 'items') loadItems(sheet);
    }
    function open(id, name) {
        const sheet = $(id); if (!sheet) return null;
        if (name) tab(sheet, name);
        if (!sheet.open) sheet.showModal();
        return sheet;
    }
    document.addEventListener('click', (e) => { const b = e.target.closest('[data-ac-open]'); if (b) open(b.dataset.acOpen, b.dataset.acTab); });
    document.querySelectorAll('.ac-sheet').forEach((sheet) => {
        // Only a press that starts on the dark area closes it, so selecting text never does.
        let down = false;
        sheet.addEventListener('pointerdown', (e) => { down = e.target === sheet; });
        sheet.addEventListener('click', (e) => { if ((e.target === sheet && down) || e.target.closest('[data-ac-close]')) sheet.close(); });
        const tabs = [...sheet.querySelectorAll('[role=tab]')];
        tabs.forEach((t, i) => {
            t.addEventListener('click', () => tab(sheet, t.dataset.tab));
            t.addEventListener('keydown', (e) => {
                const step = { ArrowRight: 1, ArrowLeft: -1 }[e.key];
                if (step) { e.preventDefault(); tab(sheet, tabs[(i + step + tabs.length) % tabs.length].dataset.tab, true); }
            });
        });
    });

    // ── Are you sure
    const askBox = $('ac-ask'); let onYes = null;
    function ask(title, text, yes, then) {
        askBox.querySelector('h3').textContent = title; askBox.querySelector('p').textContent = text;
        askBox.querySelector('[data-yes]').textContent = yes; onYes = then;
        askBox.showModal(); askBox.querySelector('[data-no]').focus({ preventScroll: true });
    }
    askBox.addEventListener('click', (e) => {
        if (e.target === askBox || e.target.closest('[data-no]')) askBox.close();
        else if (e.target.closest('[data-yes]')) { askBox.close(); onYes(); }
    });

    // ── Every form: ask first if it deletes, send once, remember which one it was
    document.addEventListener('submit', (e) => {
        const f = e.target; if (f.method !== 'post' || !f.closest('.ac, .ac-sheet')) return;
        if (f.dataset.sent) return e.preventDefault();
        if (f.dataset.ask && !f.dataset.sure) {
            e.preventDefault();
            return ask(f.dataset.ask, f.dataset.askText, f.dataset.askYes, () => { f.dataset.sure = 1; f.requestSubmit(); });
        }
        f.dataset.sent = 1;
        const b = f.querySelector('.ac-go'); if (b) { b.dataset.was = b.textContent; b.textContent = T.saving; b.disabled = true; }
        // A new product loads the page again, because it needs a row and a panel of its own.
        if (f.dataset.acForm === 'ac-new') { try { sessionStorage.setItem('ac-form', 'ac-new'); } catch (x) {} return; }
        e.preventDefault(); save(f);
    });

    // ── Save without leaving: send the form, then read the fresh page that comes back
    // and update only what changed. The controllers stay as they are.
    async function save(f) {
        const sheet = f.closest('.ac-sheet'), kind = (f.dataset.acForm || '').split(':')[1] || (sheet ? 'clear' : 'switch');
        try {
            let res; try { res = await fetch(f.getAttribute('action'), { method: 'POST', body: new FormData(f), headers: { 'Accept': 'text/html' } }); } catch (x) { throw T.broke; }
            if (!res.ok) throw { 413: T.big, 419: T.expired, 401: T.expired }[res.status] || T.broke + ' (' + res.status + ')';
            const page = new DOMParser().parseFromString(await res.text(), 'text/html'), state = page.getElementById('ac-state');
            if (!state) throw T.expired;
            const wrong = Object.entries(JSON.parse(state.dataset.errors || '{}'));
            if (wrong.length) return sheet ? showErrors(sheet, f, wrong) : say(null, wrong[0][1].join(' '));
            clearErrors(sheet);
            refresh(page, sheet, kind);
            if (kind === 'stock') { f.reset(); f.querySelectorAll('[data-was]').forEach((n) => { if (n.matches('b')) n.textContent = n.dataset.was; }); count(f); }
            if (kind === 'stock' || kind === 'clear') { delete sheet.dataset.loaded; }
            if (kind === 'items') await sheet.acList.update(f);
            const said = page.querySelector('.ad-ok span'); say(sheet, said ? said.textContent.trim() : T.saved);
        } catch (x) {
            const text = typeof x === 'string' ? x : T.broke;
            sheet ? showErrors(sheet, f, [['', [text]]]) : say(null, text);
        } finally { free(f); }
    }
    function free(f) { delete f.dataset.sent; delete f.dataset.sure; const b = f.querySelector('.ac-go[data-was]'); if (b) { b.textContent = b.dataset.was; b.disabled = false; } }
    function refresh(page, sheet, kind) {
        ['.ac-sum', '.ac-list'].forEach((q) => { const now = document.querySelector(q), next = page.querySelector(q); if (now && next) now.replaceWith(document.importNode(next, true)); });
        const next = sheet && page.getElementById(sheet.id); if (!next) return;
        sheet.querySelector('header > div').replaceWith(document.importNode(next.querySelector('header > div'), true));
        // The details are only redrawn after they were saved, so half-typed changes survive adding stock.
        if (kind === 'edit' || kind === 'clear') sheet.querySelector('[data-panel=edit] .ac-form').replaceWith(document.importNode(next.querySelector('[data-panel=edit] .ac-form'), true)), levels(sheet.querySelector('[data-panel=edit] form'));
    }
    let hush = 0;
    function say(sheet, text) {
        document.querySelectorAll('.ac-said').forEach((n) => n.remove()); clearTimeout(hush);
        const n = make('div', { className: 'ac-said', textContent: text }); n.setAttribute('role', 'status');
        (sheet && sheet.open ? sheet : document.querySelector('.ac')).append(n); hush = setTimeout(() => n.remove(), 4000);
    }
    window.addEventListener('pageshow', (e) => {
        if (!e.persisted) return;
        document.querySelectorAll('form[data-sent]').forEach(free);
    });

    // ── Pictures and files
    document.addEventListener('change', (e) => {
        const i = e.target, file = i.files && i.files[0];
        if (i.matches('[data-ac-image]') && file) {
            const box = i.closest('label'), url = URL.createObjectURL(file);
            box.querySelector('[data-ac-shot]').replaceChildren(make('img', { src: url, alt: '', onload: () => URL.revokeObjectURL(url) }));
            box.querySelector('b').textContent = file.name;
        }
        if (i.matches('[data-ac-file]')) { const b = i.closest('label').querySelector('b'); b.dataset.was = b.dataset.was || b.textContent; b.textContent = file ? file.name : b.dataset.was; }
    });
    ['dragover', 'dragleave', 'drop'].forEach((n) => document.addEventListener(n, (e) => { const l = e.target.closest && e.target.closest('.ac-photo'); if (l) l.classList.toggle('is-over', n === 'dragover'); }));

    // ── Bulk prices: rows to add and remove, with the saving worked out as you type
    const levelRow = (n, min, price, sym) => {
        const gone = make('button', { type: 'button', innerHTML: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>' }); gone.dataset.bulkDel = ''; gone.setAttribute('aria-label', T.gone);
        const a = make('input', { name: 'bulk[' + n + '][min]', type: 'number', min: 2, inputMode: 'numeric', value: min, ariaLabel: T.qty });
        const b = make('input', { name: 'bulk[' + n + '][price]', type: 'number', min: 0, step: '0.01', inputMode: 'decimal', value: price, ariaLabel: T.each1 });
        const off = make('b'); off.dataset.bulkOff = '';
        return make('div', { className: 'ac-level' }, a, make('span', { textContent: T.ormore }), make('span', { className: 'ac-money' }, make('i', { textContent: sym }), b), make('span', {}, T.each + ' ', off), gone);
    };
    let levelNo = 100;
    function addLevel(form, min, price) { const r = levelRow(levelNo++, min ?? '', price ?? '', form.querySelector('.ac-f .ac-money i').textContent); form.querySelector('[data-bulk-rows]').append(r); return r; }
    function levels(form) {
        const box = form.querySelector('[data-bulk-rows]'); if (!box) return;
        const normal = Number(form.querySelector('[name=price]').value);
        box.querySelectorAll('.ac-level').forEach((r) => { const v = Number(r.querySelector('[name$="[price]"]').value); r.querySelector('[data-bulk-off]').textContent = v > 0 && normal > v ? T.save1 + ' ' + (Math.round((1 - v / normal) * 100) || '<1') + '%' : ''; });
        form.querySelector('[data-bulk-add]').hidden = box.children.length >= P.levels;
    }
    document.addEventListener('click', (e) => {
        const add = e.target.closest('[data-bulk-add]'), del = e.target.closest('[data-bulk-del]'), form = (add || del) && (add || del).closest('form'); if (!form) return;
        if (add) addLevel(form).querySelector('input').focus(); else { del.closest('.ac-level').remove(); form.querySelector('[data-bulk-add]').focus(); }
        levels(form); if (del) form.querySelector('[data-bulk-add]').focus();
    });
    document.addEventListener('input', (e) => { if (e.target.name === 'price' || /^bulk\[/.test(e.target.name)) levels(e.target.form); });
    document.querySelectorAll('[data-bulk-rows]').forEach((n) => levels(n.closest('form')));

    // ── Add stock: count what was pasted
    function count(form) {
        const way = form.querySelector('[name=delimiter]:checked'), box = form.querySelector('[name=paste]'), text = box.value.trim();
        box.placeholder = way.dataset.hint;
        const n = text ? text.split(way.value === 'blank' ? /\n[^\S\n]*\n\s*/ : /\n/).filter((x) => x.trim()).length : 0;
        form.querySelector('.ac-count').textContent = n ? n.toLocaleString() + ' ' + (n === 1 ? T.one : T.many) : '';
    }
    document.querySelectorAll('[data-ac-form$=":stock"]').forEach((f) => f.addEventListener('input', () => count(f)));

    // ── Accounts inside a product: loaded the first time the tab opens
    async function getItems(sheet) {
        const res = await fetch(P.items + '/' + sheet.dataset.id + '/items', { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
        if (!res.ok) throw new Error(res.status);
        return (await res.json()).items || [];
    }
    async function loadItems(sheet, again) {
        if (sheet.dataset.loaded && !again) return; sheet.dataset.loaded = 1;
        const list = sheet.querySelector('.ac-items');
        list.replaceChildren(make('p', { className: 'ac-wait', textContent: T.loading }));
        try {
            showItems(sheet, await getItems(sheet));
        } catch (e) {
            const b = make('button', { type: 'button', className: 'ac-alt', textContent: T.retry }); b.onclick = () => loadItems(sheet, true);
            list.replaceChildren(make('div', { className: 'ac-wait' }, make('p', { textContent: T.failed }), b));
        }
    }
    function showItems(sheet, items) {
        const list = sheet.querySelector('.ac-items'), bar = sheet.querySelector('.ac-inbar'), seg = bar.querySelector('.ac-seg'), q = bar.querySelector('input');
        if (!items.length) {
            bar.hidden = true;
            const b = make('button', { type: 'button', className: 'ac-go', textContent: T.add }); b.onclick = () => tab(sheet, 'stock');
            return list.replaceChildren(make('div', { className: 'ac-wait' }, make('p', { textContent: T.none }), b));
        }
        const none = make('p', { className: 'ac-wait', textContent: T.nomatch, hidden: true }); let kind = 'all';
        let rows = items.map((it) => row(it, sheet));
        function sift() {
            const w = q.value.trim().toLowerCase(); let seen = 0;
            rows.forEach((r) => { r.hidden = !((kind === 'all' || r.dataset.kind === kind) && r.dataset.find.includes(w)); if (!r.hidden) seen++; });
            none.hidden = seen > 0;
        }
        function chips() {
            const n = (k) => rows.filter((r) => k === 'all' || r.dataset.kind === k).length;
            seg.replaceChildren(...[['all', T.all], ['sale', T.sale], ['sold', T.sold]].map(([k, label]) => {
                const b = make('button', { type: 'button' }, label, make('small', { textContent: n(k).toLocaleString() }));
                b.setAttribute('aria-pressed', k === kind);
                b.onclick = () => { kind = k; [...seg.children].forEach((x) => x.setAttribute('aria-pressed', x === b)); sift(); };
                return b;
            }));
        }
        // After an account is saved or deleted only its own row changes, so your search, your place
        // in the list and any other open form stay as they were.
        sheet.acList = { async update(f) {
            const old = rows.find((r) => r.dataset.id === f.dataset.item); let fresh = null;
            if (!f.dataset.gone) { try { fresh = (await getItems(sheet)).find((i) => String(i.id) === f.dataset.item); } catch (x) { return loadItems(sheet, true); } }
            const next = fresh && row(fresh, sheet);
            next ? old.replaceWith(next) : old.remove();
            rows = rows.flatMap((r) => r === old ? (next ? [next] : []) : [r]);
            if (f.dataset.gone) f.remove();
            if (!rows.length) return showItems(sheet, []);
            chips(); sift();
        } };
        chips(); q.value = '';
        q.oninput = sift; bar.hidden = false; list.replaceChildren(...rows, none);
    }
    // Everything is set as text, never as HTML, so an account with quotes or < in it is safe.
    function row(it, sheet) {
        const name = make('span', {}, make('b', { textContent: it.label || T.account }));
        if (it.preview) name.append(/^https?:\/\//i.test(it.preview)
            ? make('a', { href: it.preview, target: '_blank', rel: 'noopener noreferrer', textContent: it.preview.replace(/^https?:\/\/(www\.)?/i, '') })
            : make('small', { textContent: it.preview }));
        const line = make('div', {}, name, make('em', { className: 'ac-tag' + (it.sold ? ' is-sold' : ''), textContent: it.sold ? T.sold : T.sale })), r = make('div', { className: 'ac-it' }, line);
        r.dataset.id = it.id; r.dataset.kind = it.sold ? 'sold' : 'sale';
        r.dataset.find = [it.label, it.preview, it.excerpt].join(' ').toLowerCase();
        if (!it.sold) {
            let form = null; const b = make('button', { type: 'button', className: 'ac-alt', textContent: T.edit });
            b.setAttribute('aria-expanded', 'false');
            b.onclick = () => {
                if (form) { form.remove(); form = null; } else { form = editForm(it, sheet); r.append(form); form.querySelector('.ac-f input').focus(); }
                b.textContent = form ? T.close : T.edit; b.setAttribute('aria-expanded', !!form);
            };
            line.append(b);
        }
        return r;
    }
    const field = (label, input, ...more) => make('label', { className: 'ac-f' }, make('span', { textContent: label }), input, ...more);
    const hidden = (name, value) => make('input', { type: 'hidden', name, value });
    function editForm(it, sheet) {
        const f = make('form', { method: 'post', action: P.item + '/' + it.id }, hidden('_token', csrf), hidden('_method', 'PUT'));
        f.dataset.acForm = sheet.id + ':items'; f.dataset.item = it.id;
        const del = make('button', { type: 'button', className: 'ac-alt ac-warn', textContent: T.remove });
        del.onclick = () => ask(T.askItem, T.askItemText, T.remove, () => {
            const d = make('form', { method: 'post', action: P.item + '/' + it.id + '/destroy' }, hidden('_token', csrf)); d.dataset.acForm = sheet.id + ':items'; d.dataset.item = it.id; d.dataset.gone = 1; d.hidden = true; sheet.append(d); d.requestSubmit();
        });
        f.append(
            field(T.label, make('input', { name: 'label', type: 'text', value: it.label || '' })),
            field(T.link, make('input', { name: 'preview_url', type: 'url', value: it.preview || '', placeholder: 'https://facebook.com/username' })),
            field(T.content, make('textarea', { name: 'content', rows: 4, required: true, spellcheck: false, value: it.content || '' }),
                ...(it.content ? [] : [make('small', { textContent: T.replace + (it.excerpt ? ' ' + T.now + ' ' + it.excerpt : '') })])),
            make('div', { className: 'ac-btns' }, del, make('button', { type: 'submit', className: 'ac-go', textContent: T.save })));
        return f;
    }

    // ── Show what to fix, each message under its own field
    function clearErrors(sheet) {
        if (!sheet) return;
        sheet.querySelectorAll('.ac-err, .ac-bad').forEach((n) => n.remove());
        sheet.querySelectorAll('[aria-invalid]').forEach((n) => { n.removeAttribute('aria-invalid'); n.removeAttribute('aria-describedby'); });
    }
    function showErrors(sheet, form, wrong) {
        clearErrors(sheet); const rest = [];
        wrong.forEach(([k, msgs]) => {
            const i = form && k && [...form.elements].find((x) => x.name === k && x.type !== 'hidden'), box = i ? i.closest('.ac-f, .ac-photo, .ac-opts label, .ac-ways') : form && k && form.querySelector('[data-ac-err="' + CSS.escape(k) + '"]');
            if (!box) return rest.push(...msgs);
            const mark = i || box.querySelector('.ac-level input'); if (mark) { mark.setAttribute('aria-invalid', 'true'); mark.setAttribute('aria-describedby', 'ac-e-' + k); }
            const m = make('span', { className: 'ac-err', id: 'ac-e-' + k, textContent: msgs.join(' ') });
            box.matches('.ac-f, .ac-bulk') ? box.append(m) : box.after(m);
        });
        if (rest.length) {
            const n = make('div', { className: 'ac-bad' }, ...rest.map((x) => make('p', { textContent: x }))); n.setAttribute('role', 'alert');
            (form && !form.hidden ? form : sheet.querySelector('.ac-scroll:not([hidden])')).prepend(n); n.scrollIntoView({ block: 'center' });
        }
        const first = form && form.querySelector('[aria-invalid]'); if (first) { first.focus({ preventScroll: true }); form.querySelector('.ac-err').scrollIntoView({ block: 'center' }); }
    }

    // ── After a failed new product: reopen that form, put back what was typed, show what to fix
    let last = null; try { last = sessionStorage.getItem('ac-form'); sessionStorage.removeItem('ac-form'); } catch (x) {}
    const wrong = Object.entries(P.errors || {});
    if (last && wrong.length) {
        const [id, name] = last.split(':'), sheet = open(id, name), form = sheet && sheet.querySelector('[data-ac-form="' + last + '"]');
        if (form && P.old && P.old.bulk) { Object.values(P.old.bulk).forEach((x) => addLevel(form, x.min, x.price)); }
        if (form) Object.entries(P.old || {}).forEach(([k, v]) => {
            if (v !== null && typeof v === 'object') return;
            form.querySelectorAll('[name="' + CSS.escape(k) + '"]').forEach((i) => {
                if (i.type === 'checkbox' || i.type === 'radio') i.checked = i.value === String(v);
                else if (i.type !== 'file' && i.type !== 'hidden') i.value = v === null ? '' : v;
            });
        });
        if (form) levels(form);
        if (sheet) showErrors(sheet, form, wrong);
    }
})();
</script>
@endverbatim
@endpush