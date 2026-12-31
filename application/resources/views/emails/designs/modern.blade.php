<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light"></head>
<body style="margin:0;padding:0;background:#eef0f8;font-family:'Hind Siliguri','Noto Sans Bengali',Arial,sans-serif">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef0f8"><tr><td align="center" style="padding:28px 12px">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:580px;text-align:left">
<tr><td align="center" style="background:{{ $accent }};border-radius:22px 22px 0 0;padding:40px 28px 36px;color:{{ $onAccent }}">
<div style="font-size:15px;font-weight:bold;letter-spacing:1px;margin-bottom:16px">{{ $brand }}</div>
<h1 style="margin:0;font-size:28px;line-height:1.35;color:{{ $onAccent }}">{{ $blocks['heading'] }}</h1></td></tr>
<tr><td style="background:#ffffff;border-radius:0 0 22px 22px;padding:32px 28px">
@include('emails.designs._body', ['s' => ['text' => '#1f2440', 'muted' => '#6b7190', 'panel' => '#f6f7fd', 'line' => '#e3e6f5', 'link' => $accent, 'radius' => '14px', 'button' => $accent, 'onButton' => $onAccent, 'align' => 'center']])
</td></tr>
<tr><td align="center" style="padding:18px;font-size:13px;color:#6b7190">{{ $brand }}</td></tr>
</table>
</td></tr></table>
</body>
</html>
