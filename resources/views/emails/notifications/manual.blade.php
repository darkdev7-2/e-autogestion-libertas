<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ $subjectLine }}</title>
</head>
<body style="margin:0;padding:24px;background:#f6f7fb;color:#111827;font-family:'Source Sans 3',Arial,sans-serif;">
    <div style="max-width:640px;margin:0 auto;background:#ffffff;border:1px solid #dce4f3;border-radius:16px;overflow:hidden;">
        <div style="padding:20px 24px;border-bottom:1px solid #dce4f3;background:linear-gradient(135deg,#2f55d4 0%,#2446b7 100%);color:#ffffff;">
            <strong style="font-size:20px;letter-spacing:0.02em;">{{ config('app.name', 'Autosûr') }}</strong>
        </div>
        <div style="padding:24px;">
            <h1 style="margin:0 0 16px;font-size:24px;line-height:1.2;color:#111827;">{{ $subjectLine }}</h1>
            <div style="font-size:16px;line-height:1.7;color:#374151;">
                {!! nl2br(e($contentText)) !!}
            </div>
        </div>
    </div>
</body>
</html>
