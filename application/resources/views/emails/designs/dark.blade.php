<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="dark"></head>
<body style="margin:0;padding:0;background:#0b0d12;font-family:'Hind Siliguri','Noto Sans Bengali',Arial,sans-serif">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#0b0d12"><tr><td align="center" style="padding:28px 12px">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:580px;text-align:left">
<tr><td style="background:#161a22;border:1px solid #2a303c;border-radius:16px;padding:32px 28px">
<div style="font-size:15px;font-weight:bold;letter-spacing:1px;color:{{ $accent }};margin-bottom:20px">{{ $brand }}</div>
<h1 style="margin:0 0 18px;font-size:25px;line-height:1.4;color:#ffffff">{{ $blocks['heading'] }}</h1>
@include('emails.designs._body', ['s' => ['text' => '#e5e7eb', 'muted' => '#9aa3b2', 'panel' => '#0f1218', 'line' => '#2a303c', 'link' => '#ffffff', 'radius' => '10px', 'button' => $accent, 'onButton' => $onAccent, 'align' => 'left']])
</td></tr>
<tr><td align="center" style="padding:18px;font-size:13px;color:#9aa3b2">{{ $brand }}</td></tr>
</table>
</td></tr></table>
</body>
</html>
