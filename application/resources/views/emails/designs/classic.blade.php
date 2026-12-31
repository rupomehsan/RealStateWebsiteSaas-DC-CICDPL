<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light"></head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:'Hind Siliguri','Noto Sans Bengali',Arial,sans-serif">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9"><tr><td align="center" style="padding:28px 12px">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:580px;text-align:left">
<tr><td style="background:{{ $accent }};border-radius:12px 12px 0 0;padding:18px 28px;font-size:20px;font-weight:bold;color:{{ $onAccent }}">{{ $brand }}</td></tr>
<tr><td style="background:#ffffff;border-radius:0 0 12px 12px;padding:28px">
<h1 style="margin:0 0 16px;font-size:23px;line-height:1.4;color:#0f172a">{{ $blocks['heading'] }}</h1>
@include('emails.designs._body', ['s' => ['text' => '#1e293b', 'muted' => '#64748b', 'panel' => '#f8fafc', 'line' => '#e2e8f0', 'link' => $accent, 'radius' => '8px', 'button' => $accent, 'onButton' => $onAccent, 'align' => 'left']])
</td></tr>
<tr><td align="center" style="padding:18px;font-size:13px;color:#64748b">{{ $brand }}</td></tr>
</table>
</td></tr></table>
</body>
</html>
