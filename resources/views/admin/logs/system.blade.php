@extends('layouts.admin')

@section('title', __('System logs'))

@section('header')
    <div class="sl-h">
        <h2>{{ __('System logs') }}</h2>
        <p>{{ __('Problems the site wrote down, newest first.') }}</p>
    </div>
@endsection

@php
    $slBad  = ['error', 'critical', 'emergency', 'alert'];
    $slName = ['error' => __('Errors'), 'critical' => __('Critical'), 'emergency' => __('Emergency'), 'alert' => __('Alerts'), 'warning' => __('Warnings'), 'notice' => __('Notices'), 'info' => __('Info'), 'debug' => __('Debug')];
    $slOne  = ['error' => __('Error'), 'alert' => __('Alert'), 'warning' => __('Warning'), 'notice' => __('Notice')] + $slName;
    $slTone = fn ($l) => in_array($l, $slBad, true) ? 'bad' : ($l === 'warning' ? 'warn' : 'info');
    $slUrl  = fn (array $c = []) => route('admin.system-logs.index', array_filter(array_merge(['level' => $level === 'all' ? '' : $level, 'q' => (string) $q], $c), fn ($v) => $v !== '' && $v !== null));

    // Keys, passwords and login details can end up in a log. They are covered here, so a
    // screenshot or a copied error never gives them away.
    $slHide = function ($text) {
        $text = (string) $text;
        $rules = [
            '/(authorization["\']?\s*[:=>]+\s*["\']?\s*(?:bearer|basic)?\s*)[^\s"\',\]}]+/i' => '$1••••',
            '/\b(bearer\s+)[A-Za-z0-9._~+\/=-]{8,}/i' => '$1••••',
            '/((?:api[_-]?key|apikey|secret|passw(?:or)?d|pwd|token|cookie|credentials?|private[_-]?key|app_key)["\']?\s*(?:=>|[:=])\s*)("(?:[^"\\\\]|\\\\.)*"|\'(?:[^\'\\\\]|\\\\.)*\'|[^\s,&;)\]}"\']+)/i' => '$1••••',
            '/("accounts"\s*:\s*)(\[[^\]]*\]|"(?:[^"\\\\]|\\\\.)*")/i' => '$1••••',
            '~(://[^/\s:@]+:)[^@\s/]+@~' => '$1••••@',
        ];
        return preg_replace(array_keys($rules), array_values($rules), $text) ?? __('This entry could not be shown safely.');
    };

    // The same problem many times is one row with a number.
    $slRows = collect($entries)->groupBy(fn ($e) => $e['level'] . '|' . preg_replace('/\d+/', '#', mb_substr((string) $e['message'], 0, 300)))
        ->map(fn ($g) => ['n' => $g->count(), 'message' => $slHide($g->first()['message']), 'trace' => $slHide($g->first()['trace'] ?? '')] + $g->first())->values();
    $slWhen = function ($time) {
        try { $at = \Illuminate\Support\Carbon::parse($time); return [$at->format('j M, H:i'), $at->diffForHumans()]; } catch (\Throwable) { return [(string) $time, '']; }
    };
    $slErrors = array_sum(array_intersect_key(collect($counts)->all(), array_flip($slBad)));
    $slWarn   = (int) ($counts['warning'] ?? 0);
    $slIcon   = fn ($d) => new \Illuminate\Support\HtmlString('<svg viewBox="0 0 24 24" aria-hidden="true">' . $d . '</svg>');
    $slTick   = '<path d="m5 12.500 4.500 4.500L19 7.500"/>';
    $slBang   = '<path d="M12 6v7.500M12 17.500v.1"/>';
@endphp

@section('content')
<style>
.sl-h h2{margin:0;font-size:24px;font-weight:800;letter-spacing:-.04em;line-height:1.2;color:var(--ad-i)}
.sl-h p{margin:3px 0 0;font-size:13px;color:var(--ad-m)}
.sl{color:var(--ad-i);font-size:13px;line-height:1.5}
.sl *{box-sizing:border-box}.sl a{color:inherit;text-decoration:none}.sl :is(p,h3){margin:0}
.sl svg,.sl-ask svg{width:18px!important;height:18px!important;min-width:18px;max-width:none!important;flex:none;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
.sl button,.sl-ask button{font:inherit;color:inherit;cursor:pointer;-webkit-tap-highlight-color:transparent}
.sl :is(a,button,summary):focus-visible,.sl-ask button:focus-visible{outline:2px solid var(--ad-o);outline-offset:2px}
@keyframes sl-in{from{opacity:0;translate:0 13px}}
@keyframes sl-pop{0%{scale:.3;opacity:0}70%{scale:1.120}}
@keyframes sl-ring{to{scale:1.550;opacity:0}}
@keyframes sl-rise{from{translate:0 100%}}
.sl-top{position:relative;isolation:isolate;overflow:hidden;display:flex;align-items:center;gap:22px;padding:26px 30px;border-radius:26px;background:var(--ad-night);color:#fff;animation:sl-in .45s var(--ad-ease) both}
.sl-top>i{position:relative;display:grid;place-items:center;width:72px;height:72px;flex:none;border-radius:50%;background:#1d8a55;animation:sl-pop .55s .1s var(--ad-ease) both}
.sl-top>i::after{content:"";position:absolute;inset:0;z-index:-1;border-radius:50%;background:inherit;opacity:.5;animation:sl-ring 1.900s .6s ease-out infinite}
.sl-top.is-bad>i{background:#d24417}.sl-top.is-warn>i{background:#b87800}
.sl-top>i svg{width:34px!important;height:34px!important;stroke-width:2.400}
.sl-top h3{font-size:clamp(20px,2.600vw,28px);font-weight:800;letter-spacing:-.04em;line-height:1.2}
.sl-top p{margin-top:4px;color:rgba(255,255,255,.82)}
.sl-top>div{min-width:0;flex:1}
.sl-clear{min-height:44px;padding:0 18px;flex:none;border:0;border-radius:99px;background:rgba(255,255,255,.14);font-weight:700!important;transition:background .2s}
.sl-clear:hover{background:rgba(255,255,255,.24)}
.sl-find{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:18px 0 14px}
.sl-tabs{display:flex;gap:8px;min-width:0;padding:2px;overflow-x:auto;scrollbar-width:none}.sl-tabs::-webkit-scrollbar{display:none}
.sl-tabs a{display:flex;align-items:center;gap:8px;flex:none;min-height:44px;padding:0 16px;border:1px solid var(--ad-l);border-radius:99px;background:var(--ad-s);font-weight:650;transition:background .2s,color .2s}
.sl-tabs a:hover{background:var(--ad-f)}.sl-tabs small{color:var(--ad-m);font-size:12px;font-weight:600}
.sl-tabs a[aria-current]{border-color:#d24417;background:#d24417;color:#fff}.sl-tabs a[aria-current] small{color:#fff}
.sl-q{position:relative;width:300px;flex:none}
.sl-q>svg{position:absolute;left:16px;top:14px;color:var(--ad-m);pointer-events:none}
.sl-q input{width:100%;height:46px;padding:0 16px 0 44px;border:1px solid transparent!important;border-radius:99px;background:var(--ad-f)!important;color:var(--ad-i);font-size:16px;box-shadow:none!important;outline:0!important;transition:border-color .2s,background .2s}
.sl-q input:focus{border-color:var(--ad-o)!important;background:var(--ad-s)!important}.sl-q input::placeholder{color:var(--ad-m);opacity:1;font-size:14px}
.sl-list{border:1px solid var(--ad-l);border-radius:24px;background:var(--ad-s);overflow:hidden}
.sl-row{border-top:1px solid var(--ad-l);animation:sl-in .4s calc(var(--n)*24ms) var(--ad-ease) both}.sl-row:first-child{border-top:0}
.sl-row summary{display:flex;align-items:center;gap:14px;min-height:72px;padding:12px 18px 12px 15px;list-style:none;cursor:pointer;transition:background .18s;outline-offset:-3px!important}
.sl-row summary::-webkit-details-marker{display:none}.sl-row summary:hover,.sl-row[open] summary{background:var(--ad-f)}
.sl-row summary>i{display:grid;place-items:center;width:42px;height:42px;flex:none;border-radius:15px;background:var(--ad-f);color:var(--ad-m);transition:rotate .25s var(--ad-ease)}
.sl-row summary:hover>i{rotate:-6deg}.is-bad>summary>i{background:var(--ad-ot);color:var(--ad-od)}.is-warn>summary>i{background:var(--ad-warnt);color:var(--ad-warn)}.is-info>summary>i{background:var(--ad-l)}
.sl-row summary>span{min-width:0;flex:1}
.sl-row b{display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:2;overflow:hidden;font-size:13.5px;font-weight:650;line-height:1.45;overflow-wrap:anywhere}
.sl-row[open] b{-webkit-line-clamp:8}
.sl-row small{display:block;margin-top:2px;color:var(--ad-m);font-size:12px}
.sl-row em{flex:none;padding:3px 10px;border-radius:99px;background:var(--ad-ot);color:var(--ad-od);font-size:12px;font-style:normal;font-weight:750}
.sl-row summary>svg{color:var(--ad-m);transition:rotate .28s var(--ad-ease)}.sl-row[open] summary>svg{rotate:180deg}
.sl-more{padding:4px 15px 16px;background:var(--ad-f);animation:sl-in .3s var(--ad-ease) both}
.sl-more pre{max-height:340px;margin:0;padding:15px 16px;border-radius:16px;background:var(--ad-night2);color:#f0e4de;font:12px/1.65 ui-monospace,Menlo,Consolas,monospace;white-space:pre-wrap;overflow-wrap:anywhere;overflow-y:auto;overscroll-behavior:contain}
.dark .sl-more pre{background:#0c0c0e;color:#dcdce2}
.sl-more button{display:inline-flex;align-items:center;gap:8px;min-height:42px;margin-top:10px;padding:0 17px;border:1px solid var(--ad-l);border-radius:99px;background:var(--ad-s);font-weight:700!important;transition:scale .15s}
.sl-more button:active{scale:.96}
.sl-none{display:grid;justify-items:center;gap:5px;padding:64px 20px;border:1px solid var(--ad-l);border-radius:24px;text-align:center;color:var(--ad-m);animation:sl-in .4s var(--ad-ease) both}
.sl-none i{display:grid;place-items:center;width:62px;height:62px;margin-bottom:8px;border-radius:50%;background:var(--ad-okt);color:var(--ad-ok);animation:sl-pop .5s .1s var(--ad-ease) both}.sl-none i svg{width:28px!important;height:28px!important}
.sl-none b{color:var(--ad-i);font-size:16px}
.sl-end{margin-top:14px!important;text-align:center;color:var(--ad-m);font-size:12.5px}
.sl-ask{width:min(390px,calc(100vw - 32px));margin:auto;padding:26px 24px 18px;border:0;border-radius:28px;background:var(--ad-s);color:var(--ad-i);font-size:13px;line-height:1.5;text-align:center}
.sl-ask[open]{animation:sl-in .3s var(--ad-ease) both}.sl-ask::backdrop{background:rgba(12,8,6,.55)}
.sl-ask h3{margin:0;font-size:19px;font-weight:800;letter-spacing:-.03em}.sl-ask p{margin:6px 0 18px;color:var(--ad-m)}
.sl-ask button{width:100%;min-height:50px;border:0;border-radius:99px;background:none;font-weight:700}.sl-ask [type=submit]{background:#d24417;color:#fff}.sl-ask [type=button]{min-height:46px;margin-top:4px;color:var(--ad-m)}
.sl-toast{position:fixed;left:50%;bottom:calc(26px + var(--ad-bar,0px) + env(safe-area-inset-bottom));translate:-50% 0;z-index:90;padding:12px 20px;border-radius:99px;background:#241712;color:#fff;font-weight:600;animation:sl-in .2s both}
@media(max-width:899px){.sl{--gut:24px}.sl-find{flex-direction:column-reverse;align-items:stretch}.sl-q{width:100%}.sl-tabs{margin:0 calc(var(--gut)*-1);padding-inline:var(--gut)}}
@media(max-width:639px){.sl{--gut:16px}.sl-h h2{font-size:22px}.sl-top{flex-wrap:wrap;gap:15px;padding:22px 20px;border-radius:24px}.sl-top>i{width:54px;height:54px}.sl-top>i svg{width:26px!important;height:26px!important}.sl-top>div{flex:1 1 60%}.sl-top form,.sl-clear{width:100%}.sl-list{border-radius:20px}.sl-row summary{gap:11px;padding:12px 13px}.sl-row summary>i{width:38px;height:38px;border-radius:13px;align-self:flex-start}.sl-row b{font-size:13px}
.sl-ask{width:100%;max-width:none;margin:auto 0 0;padding-bottom:calc(14px + env(safe-area-inset-bottom));border-radius:28px 28px 0 0}.sl-ask[open]{animation-name:sl-rise}}
@media(prefers-reduced-motion:reduce){.sl *,.sl *::after,.sl-ask{animation:none!important;transition:none!important}}
</style>

<div class="sl">
    <section class="sl-top {{ $slErrors ? 'is-bad' : ($slWarn ? 'is-warn' : '') }}">
        <i>{{ $slIcon($slErrors || $slWarn ? $slBang : $slTick) }}</i>
        <div>
            <h3>{{ $slErrors ? number_format($slErrors) . ' ' . ($slErrors === 1 ? __('error in the log') : __('errors in the log')) : ($slWarn ? number_format($slWarn) . ' ' . ($slWarn === 1 ? __('warning, no errors') : __('warnings, no errors')) : __('No errors')) }}</h3>
            <p>{{ $slErrors ? __('Open the newest one first. It may be old, so check the time.') : __('Nothing needs you right now.') }}</p>
        </div>
        @if ($exists)<button type="button" class="sl-clear" id="sl-clear">{{ __('Clear log') }} ({{ $sizeKb >= 1024 ? round($sizeKb / 1024, 1) . ' MB' : $sizeKb . ' KB' }})</button>@endif
    </section>

    <div class="sl-find">
        <nav class="sl-tabs" aria-label="{{ __('Kinds') }}">
            <a href="{{ $slUrl(['level' => '']) }}" @if ($level === 'all') aria-current="true" @endif>{{ __('All') }}</a>
            @foreach ($levels as $lv)
                @if (($counts[$lv] ?? 0) > 0)<a href="{{ $slUrl(['level' => $lv]) }}" @if ($level === $lv) aria-current="true" @endif>{{ $slName[$lv] ?? ucfirst($lv) }} <small>{{ number_format($counts[$lv]) }}</small></a>@endif
            @endforeach
        </nav>
        <form method="GET" action="{{ route('admin.system-logs.index') }}" class="sl-q" role="search">
            @if ($level !== 'all')<input type="hidden" name="level" value="{{ $level }}">@endif
            {{ $slIcon('<circle cx="11" cy="11" r="6.500"/><path d="m20 20-4.200-4.200"/>') }}
            <input name="q" type="search" value="{{ $q }}" placeholder="{{ __('Search messages') }}" aria-label="{{ __('Search messages') }}" autocapitalize="off" spellcheck="false" enterkeyhint="search">
        </form>
    </div>

    @if ($slRows->isEmpty())
        <div class="sl-none"><i>{{ $slIcon($slTick) }}</i><b>{{ (string) $q !== '' ? __('Nothing found') : __('All clear') }}</b><span>{{ (string) $q !== '' ? __('Try another word.') : __('Problems will show here if any happen.') }}</span></div>
    @else
        <div class="sl-list">
            @foreach ($slRows as $e)
                @php [$slAt, $slAgo] = $slWhen($e['time']); @endphp
                <details class="sl-row is-{{ $slTone($e['level']) }}" style="--n:{{ min($loop->index, 14) }}">
                    <summary>
                        <i>{{ $slIcon($slTone($e['level']) === 'info' ? '<path d="M12 11v6M12 7v.1"/>' : $slBang) }}</i>
                        <span><b>{{ \Illuminate\Support\Str::limit($e['message'], 400) }}</b><small>{{ $slOne[$e['level']] ?? ucfirst($e['level']) }}, {{ $slAt }}{{ $slAgo ? ' (' . $slAgo . ')' : '' }}</small></span>
                        @if ($e['n'] > 1)<em title="{{ __('Happened this many times') }}">{{ $e['n'] }}×</em>@endif
                        {{ $slIcon('<path d="m6 9 6 6 6-6"/>') }}
                    </summary>
                    <div class="sl-more"><pre>{{ $e['message'] }}{{ $e['trace'] ? "\n\n" . $e['trace'] : '' }}</pre><button type="button" data-copy>{{ $slIcon('<rect x="9" y="9" width="11" height="11" rx="2.500"/><path d="M5 15H4.500A1.500 1.500 0 0 1 3 13.500v-9A1.500 1.500 0 0 1 4.500 3h9A1.500 1.500 0 0 1 15 4.500V5"/>') }}{{ __('Copy') }}</button></div>
                </details>
            @endforeach
        </div>
        <p class="sl-end">{{ count($entries) >= 300 ? __('These are the newest 300. Older ones are in the log file.') : '' }} {{ __('Keys and passwords are covered with dots.') }}</p>
    @endif
</div>

@if ($exists)
<dialog class="sl-ask" id="sl-ask" aria-labelledby="sl-ask-h">
    <form method="POST" action="{{ route('admin.system-logs.clear') }}">
        @csrf
        <h3 id="sl-ask-h">{{ __('Clear the whole log?') }}</h3>
        <p>{{ __('Every entry is deleted and cannot be brought back. Fix or copy what you need first.') }}</p>
        <button type="submit">{{ __('Yes, clear it') }}</button>
        <button type="button" id="sl-no">{{ __('Go back') }}</button>
    </form>
</dialog>
@endif

@push('scripts')
@verbatim
<script>
(function () {
    const ask = document.getElementById('sl-ask');
    if (ask) {
        document.getElementById('sl-clear').onclick = () => { ask.showModal(); document.getElementById('sl-no').focus({ preventScroll: true }); };
        document.getElementById('sl-no').onclick = () => ask.close(); ask.addEventListener('click', e => { if (e.target === ask) ask.close(); });
        let sent = false; ask.querySelector('form').addEventListener('submit', e => { if (sent) return e.preventDefault(); sent = true; });
    }
    document.querySelectorAll('.sl [data-copy]').forEach(b => b.onclick = async () => {
        let ok = true; try { await navigator.clipboard.writeText(b.previousElementSibling.textContent); } catch (e) { ok = false; }
        document.querySelectorAll('.sl-toast').forEach(x => x.remove()); const t = document.createElement('div'); t.className = 'sl-toast'; t.setAttribute('role', 'status'); t.textContent = ok ? 'Copied' : 'Press and hold to copy';
        document.querySelector('.sl').append(t); setTimeout(() => t.remove(), 1800);
    });
    const now = document.querySelector('.sl-tabs [aria-current]'), strip = document.querySelector('.sl-tabs'); if (now) strip.scrollLeft = now.offsetLeft - (strip.clientWidth - now.offsetWidth) / 2;
})();
</script>
@endverbatim
@endpush
@endsection