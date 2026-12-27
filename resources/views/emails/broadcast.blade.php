<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="color-scheme" content="light"><title>{{ $subject }}</title></head>
<body style="margin:0;padding:0;background:#f6f6f7;-webkit-text-size-adjust:100%">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f6f6f7"><tr><td align="center" style="padding:24px 12px">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;font-family:'Plus Jakarta Sans','Segoe UI',Roboto,Helvetica,Arial,sans-serif">
        <tr><td style="padding:20px 26px;background:#2a1710;border-radius:20px 20px 0 0"><a href="{{ $home }}" style="color:#ffffff;font-size:20px;font-weight:800;letter-spacing:-.5px;text-decoration:none">{{ $app }}</a></td></tr>
        <tr><td style="padding:28px 26px 14px;background:#ffffff;color:#18181b;font-size:15px;line-height:1.65">
            <h1 style="margin:0 0 18px;color:#18181b;font-size:21px;font-weight:800;line-height:1.35;letter-spacing:-.4px">{{ $subject }}</h1>
            {!! $html !!}
            @if ($button)
                <table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 18px"><tr><td bgcolor="#d24417" style="border-radius:24px"><a href="{{ $button['url'] }}" style="display:inline-block;padding:13px 26px;color:#ffffff;font-size:15px;font-weight:700;text-decoration:none">{{ $button['text'] }}</a></td></tr></table>
            @endif
        </td></tr>
        <tr><td style="padding:18px 26px 22px;background:#ffffff;border-top:1px solid #eaeaed;border-radius:0 0 20px 20px;color:#63636c;font-size:12.5px;line-height:1.6">
            {{ __('You get this because you have an account with :app.', ['app' => $app]) }}<br>
            <a href="{{ $off }}" style="color:#63636c;text-decoration:underline">{{ __('Stop these emails') }}</a>
        </td></tr>
    </table>
</td></tr></table>
</body>
</html>