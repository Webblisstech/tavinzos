<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><meta name="referrer" content="no-referrer">
    <title>{{ __('Emails') }} | {{ $app }}</title>
    <style>
        body { display:grid; place-items:center; min-height:100vh; min-height:100dvh; margin:0; padding:16px; box-sizing:border-box; background:#fff; color:#18181b; font-family:'Plus Jakarta Sans',system-ui,-apple-system,'Segoe UI',Roboto,sans-serif; }
        main { width:100%; max-width:380px; text-align:center; }
        b { display:block; padding:16px; border-radius:20px 20px 0 0; background:#2a1710; color:#fff; font-size:18px; letter-spacing:-.03em; }
        div { padding:26px 22px; border:1px solid #eaeaed; border-top:0; border-radius:0 0 20px 20px; }
        h1 { margin:0; font-size:19px; letter-spacing:-.03em; line-height:1.35; } p { margin:8px 0 20px; color:#63636c; font-size:13.5px; line-height:1.6; }
        button { width:100%; height:48px; border:0; border-radius:24px; background:#d24417; color:#fff; font:700 14px inherit; font-family:inherit; cursor:pointer; } button.is-soft { background:#fae8e0; color:#5b1e0b; }
        @media (prefers-color-scheme:dark) { body { background:#0f0f11; color:#f4f4f5; } b { background:#19191c; } div { border-color:#2b2b30; } p { color:#a3a3ad; } button.is-soft { background:#26262a; color:#f4f4f5; } }
    </style>
</head>
<body><main><b>{{ $app }}</b><div>
    @if ($off)
        <h1>{{ __('Emails are off') }}</h1><p>{{ __('You will not get news from us again. Emails about your own payments still come.') }}</p>
        <form method="POST"><input type="hidden" name="again" value="1"><button class="is-soft">{{ __('Turn them on again') }}</button></form>
    @else
        <h1>{{ __('Stop news emails?') }}</h1><p>{{ __('Emails about your own payments still come.') }}</p>
        <form method="POST"><button>{{ __('Stop emails') }}</button></form>
    @endif
</div></main></body>
</html>