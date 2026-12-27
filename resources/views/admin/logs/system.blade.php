@extends('layouts.admin')

@section('title', __('System logs'))

@php
    use Illuminate\Support\Carbon;

    $slBad  = ['error', 'critical', 'emergency', 'alert'];
    $slName = ['error' => __('Errors'), 'critical' => __('Critical'), 'emergency' => __('Emergency'), 'alert' => __('Alerts'), 'warning' => __('Warnings'), 'notice' => __('Notices'), 'info' => __('Info'), 'debug' => __('Debug')];
    $slOne  = ['error' => __('Error'), 'alert' => __('Alert'), 'warning' => __('Warning'), 'notice' => __('Notice')] + $slName;
    $slTone = fn ($l) => in_array($l, $slBad, true) ? 'bad' : ($l === 'warning' ? 'warn' : 'info');
    $slUrl  = fn (array $c = []) => route('admin.system-logs.index', array_filter(array_merge(['level' => $level === 'all' ? '' : $level, 'q' => (string) $q], $c), fn ($v) => $v !== '' && $v !== null));
    $slIcon = fn ($d) => new \Illuminate\Support\HtmlString('<svg viewBox="0 0 24 24" aria-hidden="true">' . $d . '</svg>');
    $slX    = '<path d="m6 6 12 12M18 6 6 18"/>';

    // Keys, passwords and login details can end up in a log. They are covered here, so a
    // screenshot or a copied error never gives them away.
    $slHide = function ($text) {
        $rules = [
            '/(authorization["\']?\s*[:=>]+\s*["\']?\s*(?:bearer|basic)?\s*)[^\s"\',\]}]+/i' => '$1••••',
            '/\b(bearer\s+)[A-Za-z0-9._~+\/=-]{8,}/i' => '$1••••',
            '/((?:api[_-]?key|apikey|secret|passw(?:or)?d|pwd|token|cookie|credentials?|private[_-]?key|app_key)["\']?\s*(?:=>|[:=])\s*)("(?:[^"\\\\]|\\\\.)*"|\'(?:[^\'\\\\]|\\\\.)*\'|[^\s,&;)\]}"\']+)/i' => '$1••••',
            '/("accounts"\s*:\s*)(\[[^\]]*\]|"(?:[^"\\\\]|\\\\.)*")/i' => '$1••••',
            '~(://[^/\s:@]+:)[^@\s/]+@~' => '$1••••@',
            // An account written as email:password, which a failed stock upload can leave behind
            '/([\w.+-]+@[\w-]+\.[\w.-]+\s?[:|]\s?)[^\s|,;"\')]+/' => '$1••••',
        ];
        return preg_replace(array_keys($rules), array_values($rules), (string) $text) ?? __('This entry could not be shown safely.');
    };

    // The file and line to look at: your own code first, the framework only if there is nothing else.
    $slWhere = function ($text) {
        if (preg_match('~\(View: ([^)]+)\)~', $text, $v)) return ltrim(str_replace(base_path(), '', $v[1]), '/\\');
        preg_match_all('~((?:[A-Za-z]:)?[\\\\/][^\s:()"\']+\.php)(?::|\()(\d+)~', $text, $m, PREG_SET_ORDER);
        $hit = collect($m)->first(fn ($x) => ! preg_match('~[\\\\/](vendor|public|storage)[\\\\/]~', $x[1])) ?? ($m[0] ?? null);
        return $hit ? ltrim(str_replace(base_path(), '', $hit[1]), '/\\') . ', ' . __('line') . ' ' . $hit[2] : '';
    };
    $slAt    = function ($time) { try { return $time ? Carbon::parse($time) : null; } catch (\Throwable) { return null; } };
    $slDay   = fn ($at) => ! $at ? __('No date') : ($at->isToday() ? __('Today') : ($at->isYesterday() ? __('Yesterday') : $at->format($at->isCurrentYear() ? 'l j F' : 'j F Y')));

    // One pass over the entries: the times, and how many fell on each of the last 14 days.
    $slAll  = collect($entries)->map(fn ($e) => ['at' => $slAt($e['time'] ?? null)] + $e);
    $slDays = collect(range(13, 0))->mapWithKeys(fn ($n) => [now()->subDays($n)->toDateString() => ['bad' => 0, 'rest' => 0]])->all();
    foreach ($slAll as $e) {
        $d = $e['at']?->toDateString();
        if (isset($slDays[$d])) $slDays[$d][$slTone($e['level']) === 'bad' ? 'bad' : 'rest']++;
    }
    $slPeak = max(array_map('array_sum', $slDays));

    // The same problem many times is one row with a number.
    $slRows = $slAll->groupBy(fn ($e) => $e['level'] . '|' . preg_replace('/\d+/', '#', mb_substr((string) $e['message'], 0, 300)))
        ->map(function ($g) use ($slHide, $slWhere) {
            $e = $g->first();
            $message = $slHide($e['message']);
            $trace   = $slHide($e['trace'] ?? '');
            $short   = trim(preg_replace('/\s*\{"(?:exception|userId)".*$/s', '', $message) ?? $message);
            return ['n' => $g->count(), 'message' => $message, 'trace' => $trace, 'short' => $short !== '' ? $short : $message,
                'where' => $slWhere($message . "\n" . $trace), 'first' => $g->last()['at'],
                'days' => $g->map(fn ($x) => $x['at']?->toDateString())->filter()->unique()->implode(' ')] + $e;
        })->values();

    $slErrors = array_sum(array_intersect_key(collect($counts)->all(), array_flip($slBad)));
    $slWarn   = (int) ($counts['warning'] ?? 0);
    $slNewest = $slAll->first(fn ($e) => in_array($e['level'], $slBad, true))['at'] ?? null;
    $slSize   = $sizeKb >= 1024 ? round($sizeKb / 1024, 1) . ' MB' : $sizeKb . ' KB';
    $slMood   = $slErrors ? 'bad' : ($slWarn ? 'warn' : 'ok');
@endphp

@section('header')
    <div class="sl-h">
        <div>
            <h2>{{ __('System logs') }}</h2>
            <p>{{ __('Problems the site wrote down, newest first.') }}</p>
        </div>
        @if ($exists)<button type="button" class="sl-alt" id="sl-clear">{{ __('Clear log') }} <small>{{ $slSize }}</small></button>@endif
    </div>
@endsection

@push('head')
<style>
.sl-h{display:flex;align-items:flex-end;justify-content:space-between;gap:16px}
.sl-h h2{margin:0;font-size:26px;font-weight:800;letter-spacing:-.04em;line-height:1.2;color:var(--ad-i)}
.sl-h p{margin:3px 0 0;font-size:13.5px;color:var(--ad-m)}
.sl,.sl-ask,.sl-sheet{color:var(--ad-i);font-size:13.5px;line-height:1.5}
:is(.sl,.sl-h,.sl-sheet,.sl-ask) *{box-sizing:border-box}
:is(.sl,.sl-sheet,.sl-ask) :is(p,h3,h4,dl,dd,pre){margin:0}.sl a{color:inherit;text-decoration:none}
:is(.sl,.sl-sheet) svg{display:block;width:18px;height:18px;flex:none;max-width:none;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
:is(.sl,.sl-h,.sl-sheet,.sl-ask) button{font-family:inherit;cursor:pointer;-webkit-tap-highlight-color:transparent}
:is(.sl,.sl-h,.sl-sheet,.sl-ask) :is(a,button,input,pre):focus-visible{outline:2px solid var(--ad-o);outline-offset:2px}
.sl-alt,.sl-go{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:44px;padding:0 19px;flex:none;border:1px solid var(--ad-l);border-radius:99px;background:var(--ad-s);color:var(--ad-i);font-size:13.5px;font-weight:700;transition:background .2s,transform .2s var(--ad-ease)}
.sl-alt:hover{background:var(--ad-f)}.sl-alt small{color:var(--ad-m);font-size:12.5px;font-weight:600}:is(.sl-alt,.sl-go):active{transform:scale(.97)}
.sl-go{border-color:transparent;background:#d24417;color:#fff}.sl-go:hover{background:#b5390f}

/* summary and the last 14 days */
.sl-sum{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.15fr);align-items:end;gap:24px 48px;padding:26px 30px 20px;border-radius:26px;background:var(--ad-peach);color:var(--ad-brown)}
.sl-sum.is-ok{background:var(--ad-okt);color:var(--ad-ok)}.sl-sum.is-warn{background:var(--ad-warnt);color:var(--ad-warn)}
.sl-say{align-self:center}.sl-say h3{font-size:clamp(24px,3vw,34px);font-weight:800;letter-spacing:-.045em;line-height:1.12;text-wrap:balance}
.sl-say p{margin-top:8px;font-size:14px;font-weight:500;max-width:44ch}
.sl-days{display:grid;grid-template-columns:repeat(14,minmax(0,1fr));height:88px}
.sl-days button{position:relative;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;gap:2px;height:100%;padding:0 0 3px;border:0;border-radius:8px;background:none;color:inherit}
.sl-days i{display:block;width:min(20px,68%);border-radius:4px 4px 0 0;background:color-mix(in srgb,currentColor 34%,transparent)}
.sl-days i.is-bad{background:#d24417}.dark .sl-days i.is-bad{background:var(--ad-o)}.sl-days i+i{border-radius:0}
.sl-days button::before{content:"";position:absolute;left:3px;right:3px;bottom:0;height:2px;border-radius:2px;background:currentColor;opacity:.22}
.sl-days button:not([disabled]):hover,.sl-days button[aria-pressed=true]{background:color-mix(in srgb,currentColor 11%,transparent)}
.sl-days button[aria-pressed=true]::before{opacity:1}.sl-days button[disabled]{cursor:default}
.sl-days span{position:absolute;bottom:calc(100% + 6px);left:50%;translate:-50% 0;z-index:3;padding:7px 11px;border-radius:10px;background:#241712;color:#fff;font-size:12.5px;font-weight:600;white-space:nowrap;pointer-events:none;opacity:0;visibility:hidden}
.sl-days button:nth-child(-n+3) span{left:0;translate:0}.sl-days button:nth-child(n+12) span{left:auto;right:0;translate:0}
.sl-days button:is(:hover,:focus-visible) span{opacity:1;visibility:visible}
.sl-axis{display:flex;justify-content:space-between;gap:12px;margin-top:7px;font-size:12.5px;font-weight:600}
.sl-axis b{display:inline-flex;align-items:center;gap:6px;font-weight:600}.sl-axis b+b{margin-left:14px}
.sl-axis b::before{content:"";width:9px;height:9px;border-radius:3px;background:color-mix(in srgb,currentColor 34%,transparent)}.sl-axis b.is-bad::before{background:#d24417}

/* filters */
.sl-find{display:flex;align-items:center;justify-content:space-between;gap:14px;margin:20px 0 14px}
.sl-tabs{display:flex;min-width:0;padding:4px;border-radius:99px;background:var(--ad-f);overflow-x:auto;scrollbar-width:none}.sl-tabs::-webkit-scrollbar{display:none}
.sl-tabs a{display:flex;align-items:center;gap:7px;flex:none;min-height:36px;padding:0 16px;border-radius:99px;color:var(--ad-m);font-weight:600;outline-offset:-2px!important}
.sl-tabs a:hover{color:var(--ad-i)}.sl-tabs small{font-size:12.5px;font-weight:600}
.sl-tabs a[aria-current]{background:var(--ad-s);color:var(--ad-i);font-weight:700;box-shadow:0 1px 3px rgba(20,10,5,.14)}
.sl-q{position:relative;width:300px;flex:none;margin:0}.sl-q svg{position:absolute;left:16px;top:13px;color:var(--ad-m);pointer-events:none}
.sl .sl-q input{width:100%;height:44px;padding:0 16px 0 44px;border:1px solid transparent;border-radius:99px;background:var(--ad-f);color:var(--ad-i);font-size:14px;font-weight:500;box-shadow:none}
.sl-q input::placeholder{color:var(--ad-m);opacity:1}

/* list on the left, the open entry on the right */
.sl-two{display:grid;grid-template-columns:minmax(0,1fr);gap:24px;align-items:start}
.sl-day[hidden],.sl-row[hidden],.sl-only:not([hidden])~.sl-day h4{display:none}
.sl-day h4{padding:14px 14px 6px;color:var(--ad-m);font-size:13px;font-weight:700}.sl-day:first-of-type h4{padding-top:4px}
.sl-row{display:grid;grid-template-columns:4px minmax(0,1fr) auto;gap:3px 14px;width:100%;padding:13px 14px 13px 10px;border:0;border-radius:16px;background:none;color:inherit;font-size:13.5px;text-align:left;outline-offset:-2px!important;transition:background .15s}
.sl-row:hover{background:var(--ad-f)}
.sl-row>i{grid-row:1/3;align-self:stretch;border-radius:4px;background:var(--c)}
.is-bad{--c:#d24417}.is-warn{--c:#d99a00}.is-info{--c:var(--ad-l)}
.sl-row b{display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:2;overflow:hidden;font-weight:650;line-height:1.45;overflow-wrap:anywhere}
.sl-row time{justify-self:end;color:var(--ad-m);font-size:13px;font-variant-numeric:tabular-nums}
.sl-row small{grid-column:2;color:var(--ad-m);font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.sl-row em{grid-column:3;justify-self:end;color:var(--ad-od);font-size:13px;font-style:normal;font-weight:700}
.sl-pane{display:none}
.sl-one{display:flex;flex-direction:column;min-height:0}
.sl-tag{display:inline-block;padding:4px 12px;border-radius:99px;font-size:12.5px;font-weight:700;background:var(--ad-f);color:var(--ad-m)}
.sl-tag.is-bad{background:var(--ad-ot);color:var(--ad-od)}.sl-tag.is-warn{background:var(--ad-warnt);color:var(--ad-warn)}
.sl-one h3{margin-top:12px;font-size:17px;font-weight:750;letter-spacing:-.02em;line-height:1.42;overflow-wrap:anywhere;display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:6;overflow:hidden}
.sl-one dl{display:grid;gap:9px;margin:18px 0}
.sl-one dl>div{display:grid;grid-template-columns:92px minmax(0,1fr);gap:12px}.sl-one dt{color:var(--ad-m)}.sl-one dd{font-weight:600;overflow-wrap:anywhere}
.sl-acts{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:10px}
.sl-acts b{font-weight:700}.sl-acts div{display:flex;gap:8px}.sl-acts .sl-alt{min-height:40px;padding:0 15px;font-size:13px}.sl-acts [aria-pressed=true]{background:var(--ad-ot);color:var(--ad-od);border-color:transparent}
.sl-one pre{flex:1 1 auto;min-height:120px;padding:16px 18px;border-radius:16px;background:var(--ad-night2);color:#f3e8e2;font:12.5px/1.7 ui-monospace,Menlo,Consolas,monospace;white-space:pre-wrap;overflow-wrap:anywhere;overflow-y:auto}
.dark .sl-one pre{background:#0c0c0e;color:#dcdce2}
.sl-one pre span{display:block}.sl-one pre .is-lib{opacity:.6}.sl-one pre .is-mine{color:#ffab8a}.sl-one pre.is-short .is-lib{display:none}
.sl-none{display:grid;justify-items:center;gap:6px;padding:64px 24px;border:1px dashed var(--ad-l);border-radius:22px;text-align:center;color:var(--ad-m)}
.sl-none b{color:var(--ad-i);font-size:17px;font-weight:800;letter-spacing:-.03em}.sl-none a{margin-top:12px}
.sl-end{padding:18px 14px 0;color:var(--ad-m);font-size:13px}
.sl-only{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:8px;padding:6px 6px 6px 16px;border-radius:99px;background:var(--ad-ot);color:var(--ad-od);font-weight:700}.sl-only[hidden]{display:none}.sl-only .sl-alt{min-height:36px}

/* small screens open the entry in a sheet */
.sl-sheet{position:fixed;inset:0 0 0 auto;width:min(600px,100vw);max-width:none;height:100vh;height:100dvh;max-height:none;margin:0;padding:20px 24px calc(20px + env(safe-area-inset-bottom));border:0;border-radius:28px 0 0 28px;background:var(--ad-s);overflow-y:auto}
.sl-sheet[open]{display:flex;flex-direction:column;animation:sl-side .3s var(--ad-ease)}
:is(.sl-sheet,.sl-ask)::backdrop{background:rgba(20,10,6,.5)}
.sl-sheet .sl-one{flex:1 0 auto}.sl-sheet .sl-one pre{overflow:visible}
.sl-x{position:absolute;right:16px;top:14px;display:grid;place-items:center;width:44px;height:44px;padding:0;border:0;border-radius:50%;background:var(--ad-f);color:var(--ad-i)}
.sl-sheet .sl-one>div:first-child{min-height:32px;display:flex;align-items:center}
@keyframes sl-side{from{transform:translateX(60px);opacity:0}}
@keyframes sl-up{from{transform:translateY(60px);opacity:0}}
.sl-ask{width:min(390px,calc(100vw - 32px));margin:auto;padding:26px 24px 20px;border:0;border-radius:26px;background:var(--ad-s);text-align:center}
.sl-ask h3{font-size:19px;font-weight:800;letter-spacing:-.03em}.sl-ask p{margin:6px 0 20px;color:var(--ad-m)}.sl-ask form{display:grid;gap:8px;margin:0}.sl-ask p{margin-bottom:12px}.sl-ask button{min-height:48px}

@media(min-width:1180px){
.sl-two{grid-template-columns:minmax(0,5fr) minmax(0,6fr)}
.sl-pane{display:flex;position:sticky;top:84px;max-height:calc(100vh - 102px);padding:24px;border:1px solid var(--ad-l);border-radius:24px;background:var(--ad-s)}.sl-pane .sl-one{flex:1;min-width:0}
.sl-row[aria-current]{background:var(--ad-ot)}
}
@media(max-width:899px){.sl-sum{grid-template-columns:minmax(0,1fr)}.sl-find{flex-direction:column-reverse;align-items:stretch}.sl-q{width:100%}}
@media(max-width:767px){
.sl-h h2{font-size:23px}.sl-sum{padding:22px 20px 16px;border-radius:24px}.sl .sl-q input{font-size:16px}
.sl-row{padding-inline:6px 8px}.sl-day h4,.sl-end{padding-inline:6px}
.sl-sheet{inset:auto 0 0;width:100%;height:93vh;height:93dvh;padding-inline:18px;border-radius:26px 26px 0 0}.sl-sheet[open]{animation-name:sl-up}
}
@media(prefers-reduced-motion:reduce){.sl *,.sl-sheet[open]{animation:none!important;transition:none!important}}
</style>
@endpush

@section('content')
<div class="sl">
    <section class="sl-sum is-{{ $slMood }}">
        <div class="sl-say">
            <h3>{{ $slErrors ? number_format($slErrors) . ' ' . ($slErrors === 1 ? __('error in the log') : __('errors in the log')) : ($slWarn ? number_format($slWarn) . ' ' . ($slWarn === 1 ? __('warning, no errors') : __('warnings, no errors')) : __('No errors')) }}</h3>
            <p>
                @if ($slErrors && $slNewest){{ __('The newest one was') }} {{ $slNewest->diffForHumans() }}. {{ __('Start there.') }}
                @elseif ($slErrors){{ __('Open the newest one first.') }}
                @else{{ __('Nothing needs you right now.') }}@endif
            </p>
        </div>
        @if ($slPeak > 0)
            <div>
                <div class="sl-days" role="group" aria-label="{{ __('Entries on each of the last 14 days') }}">
                    @foreach ($slDays as $slDate => $slN)
                        @php
                            $slTotal = array_sum($slN);
                            $slLabel = Carbon::parse($slDate)->format('j M') . ': ' . ($slTotal ? implode(', ', array_filter([$slN['bad'] ? $slN['bad'] . ' ' . ($slN['bad'] === 1 ? __('error') : __('errors')) : '', $slN['rest'] ? $slN['rest'] . ' ' . __('other') : ''])) : __('nothing'));
                        @endphp
                        <button type="button" data-day="{{ $slDate }}" data-label="{{ $slDay(Carbon::parse($slDate)) }}" aria-pressed="false" aria-label="{{ $slLabel }}" @disabled(! $slTotal)>
                            @if ($slN['rest'])<i style="height:{{ max(3, round($slN['rest'] / $slPeak * 78)) }}px"></i>@endif
                            @if ($slN['bad'])<i class="is-bad" style="height:{{ max(3, round($slN['bad'] / $slPeak * 78)) }}px"></i>@endif
                            <span>{{ $slLabel }}</span>
                        </button>
                    @endforeach
                </div>
                <div class="sl-axis"><span>{{ Carbon::parse(array_key_first($slDays))->format('j M') }}</span><span><b class="is-bad">{{ __('Errors') }}</b><b>{{ __('Other') }}</b></span><span>{{ __('Today') }}</span></div>
            </div>
        @endif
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
        <div class="sl-none">
            @if ((string) $q !== '' || $level !== 'all')
                <b>{{ __('Nothing found') }}</b><span>{{ __('Try another word, or look at every kind.') }}</span><a class="sl-alt" href="{{ route('admin.system-logs.index') }}">{{ __('Show everything') }}</a>
            @else
                <b>{{ __('The log is empty') }}</b><span>{{ __('Problems will show here if any happen.') }}</span>
            @endif
        </div>
    @else
        <div class="sl-two">
            <div id="sl-list">
                <div class="sl-only" id="sl-only" hidden><span></span><button type="button" class="sl-alt">{{ __('Show all days') }}</button></div>
                @foreach ($slRows->groupBy(fn ($e) => $slDay($e['at'])) as $slHead => $slGroup)
                    <section class="sl-day">
                        <h4>{{ $slHead }}</h4>
                        @foreach ($slGroup as $e)
                            <button type="button" class="sl-row is-{{ $slTone($e['level']) }}" data-days="{{ $e['days'] }}">
                                <i></i>
                                <b>{{ \Illuminate\Support\Str::limit($e['short'], 300) }}</b>
                                <time>{{ $e['at']?->format('H:i') }}</time>
                                <small>{{ $slOne[$e['level']] ?? ucfirst($e['level']) }}{{ $e['where'] ? ' ' . __('in') . ' ' . \Illuminate\Support\Str::afterLast(str_replace('\\', '/', $e['where']), '/') : '' }}</small>
                                @if ($e['n'] > 1)<em>{{ number_format($e['n']) }} {{ __('times') }}</em>@endif
                            </button>
                            <template>
                                <article class="sl-one">
                                    <div><span class="sl-tag is-{{ $slTone($e['level']) }}">{{ $slOne[$e['level']] ?? ucfirst($e['level']) }}</span></div>
                                    <h3>{{ \Illuminate\Support\Str::limit($e['short'], 600) }}</h3>
                                    <dl>
                                        @if ($e['where'])<div><dt>{{ __('Look in') }}</dt><dd>{{ $e['where'] }}</dd></div>@endif
                                        <div><dt>{{ $e['n'] > 1 ? __('Last time') : __('When') }}</dt><dd>{{ $e['at'] ? $e['at']->format('j M Y, H:i') . ' (' . $e['at']->diffForHumans() . ')' : (string) $e['time'] }}</dd></div>
                                        @if ($e['n'] > 1)
                                            @if ($e['first'])<div><dt>{{ __('First time') }}</dt><dd>{{ $e['first']->format('j M Y, H:i') }}</dd></div>@endif
                                            <div><dt>{{ __('Happened') }}</dt><dd>{{ number_format($e['n']) }} {{ __('times') }}</dd></div>
                                        @endif
                                    </dl>
                                    <div class="sl-acts"><b>{{ __('Full entry') }}</b><div><button type="button" class="sl-alt" data-short aria-pressed="false" hidden>{{ __('Only my code') }}</button><button type="button" class="sl-alt" data-copy>{{ __('Copy') }}</button></div></div>
                                    <pre tabindex="0">{{ $e['message'] }}{{ $e['trace'] ? "\n\n" . $e['trace'] : '' }}</pre>
                                </article>
                            </template>
                        @endforeach
                    </section>
                @endforeach
                <p class="sl-end">{{ count($entries) >= 300 ? __('These are the newest 300. Older ones are in the log file.') : '' }} {{ __('Keys and passwords are covered with dots.') }}</p>
            </div>
            <aside class="sl-pane" id="sl-pane" aria-label="{{ __('Open entry') }}" aria-live="polite"></aside>
        </div>
    @endif
</div>

<dialog class="sl-sheet" id="sl-sheet" aria-label="{{ __('Open entry') }}"></dialog>
<template id="sl-x"><button type="button" class="sl-x" aria-label="{{ __('Close') }}">{{ $slIcon($slX) }}</button></template>

@if ($exists)
<dialog class="sl-ask" id="sl-ask" aria-labelledby="sl-ask-h">
    <form method="POST" action="{{ route('admin.system-logs.clear') }}">
        @csrf
        <h3 id="sl-ask-h">{{ __('Clear the whole log?') }}</h3>
        <p>{{ __('Every entry is deleted and cannot be brought back. Fix or copy what you need first.') }}</p>
        <button type="submit" class="sl-go">{{ __('Yes, clear it') }}</button>
        <button type="button" class="sl-alt" id="sl-no">{{ __('Go back') }}</button>
    </form>
</dialog>
@endif
@endsection

@push('scripts')
<script>window.slText = {{ \Illuminate\Support\Js::from(['copied' => __('Copied'), 'hold' => __('Select the text to copy it')]) }};</script>
@verbatim
<script>
(function () {
    const $ = (id) => document.getElementById(id), wide = matchMedia('(min-width:1180px)');
    const pane = $('sl-pane'), sheet = $('sl-sheet'), rows = [...document.querySelectorAll('.sl-row')];

    // Clear the log
    const ask = $('sl-ask');
    if (ask) {
        $('sl-clear').onclick = () => { ask.showModal(); $('sl-no').focus({ preventScroll: true }); };
        $('sl-no').onclick = () => ask.close(); ask.addEventListener('click', (e) => { if (e.target === ask) ask.close(); });
        let sent = false; ask.querySelector('form').addEventListener('submit', (e) => { if (sent) return e.preventDefault(); sent = true; });
        window.addEventListener('pageshow', () => { sent = false; });
    }

    // Open an entry: beside the list on a computer, in a sheet on anything smaller
    function show(row, tapped) {
        rows.forEach((r) => r.removeAttribute('aria-current')); row.setAttribute('aria-current', 'true');
        const one = row.nextElementSibling.content.cloneNode(true), pre = one.querySelector('pre'), text = pre.textContent;
        let mine = 0, lib = 0;
        pre.replaceChildren(...text.split('\n').map((line) => {
            const s = document.createElement('span'); s.textContent = line || ' ';
            if (/^\s*#\d+ /.test(line)) {
                if (/[\\/]vendor[\\/]|\[internal function\]|\{main\}|[\\/]public[\\/]index\.php|[\\/]artisan/.test(line)) { s.className = 'is-lib'; lib++; } else { s.className = 'is-mine'; mine++; }
            }
            return s;
        }));
        const short = one.querySelector('[data-short]'), copy = one.querySelector('[data-copy]'), was = copy.textContent;
        short.hidden = !(mine && lib);
        short.onclick = () => short.setAttribute('aria-pressed', pre.classList.toggle('is-short'));
        copy.onclick = async () => {
            let ok = true; try { await navigator.clipboard.writeText(text); } catch (e) { ok = false; getSelection().selectAllChildren(pre); }
            copy.textContent = ok ? window.slText.copied : window.slText.hold; setTimeout(() => { copy.textContent = was; }, 2000);
        };
        if (wide.matches) return pane.replaceChildren(one);
        if (!tapped) return;
        const x = $('sl-x').content.cloneNode(true); x.firstElementChild.onclick = () => sheet.close();
        sheet.replaceChildren(one, x); sheet.showModal(); sheet.scrollTop = 0;
    }
    sheet.addEventListener('click', (e) => { if (e.target === sheet && e.clientY && (e.clientX < sheet.getBoundingClientRect().left || e.clientY < sheet.getBoundingClientRect().top)) sheet.close(); });
    rows.forEach((r) => {
        r.addEventListener('click', () => show(r, true));
        r.addEventListener('keydown', (e) => {
            const step = { ArrowDown: 1, ArrowUp: -1 }[e.key]; if (!step) return;
            const seen = rows.filter((x) => !x.hidden), to = seen[seen.indexOf(r) + step];
            e.preventDefault(); if (to) { to.focus(); if (wide.matches) show(to); }
        });
    });
    const start = () => { const now = rows.find((r) => r.getAttribute('aria-current') && !r.hidden) || rows.find((r) => !r.hidden); if (wide.matches && now) { if (sheet.open) sheet.close(); show(now); } };
    start(); wide.addEventListener('change', start);

    // Press a day to see only that day; press it again for all of them
    const days = [...document.querySelectorAll('.sl-days button')], only = $('sl-only');
    function pick(day, label) {
        days.forEach((d) => d.setAttribute('aria-pressed', d.dataset.day === day));
        rows.forEach((r) => { r.hidden = !!day && !r.dataset.days.split(' ').includes(day); });
        document.querySelectorAll('.sl-day').forEach((s) => { s.hidden = !s.querySelector('.sl-row:not([hidden])'); });
        only.hidden = !day; only.querySelector('span').textContent = label || ''; start();
    }
    days.forEach((d) => { d.onclick = () => d.getAttribute('aria-pressed') === 'true' ? pick() : pick(d.dataset.day, d.dataset.label); });
    if (only) only.querySelector('button').onclick = () => pick();

    const strip = document.querySelector('.sl-tabs'), now = strip.querySelector('[aria-current]'); if (now) strip.scrollLeft = now.offsetLeft - (strip.clientWidth - now.offsetWidth) / 2;
})();
</script>
@endverbatim
@endpush