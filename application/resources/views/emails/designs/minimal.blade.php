<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light"></head>
<body style="margin:0;padding:0;background:#ffffff;font-family:'Hind Siliguri','Noto Sans Bengali',Arial,sans-serif">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#ffffff"><tr><td align="center" style="padding:28px 12px">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:580px;text-align:left">
<tr><td style="padding:8px 4px 20px;border-bottom:2px solid {{ $accent }};font-size:17px;font-weight:bold;color:{{ $accent }}">{{ $brand }}</td></tr>
<tr><td style="padding:30px 4px">
<h1 style="margin:0 0 18px;font-size:25px;line-height:1.35;color:#111827">{{ $blocks['heading'] }}</h1>
@include('emails.designs._body', ['s' => ['text' => '#1f2937', 'muted' => '#6b7280', 'panel' => '#ffffff', 'line' => '#d1d5db', 'link' => $accent, 'radius' => '0', 'button' => $accent, 'onButton' => $onAccent, 'align' => 'left']])
</td></tr>
<tr><td style="padding:16px 4px;border-top:1px solid #e5e7eb;font-size:13px;color:#6b7280">{{ $brand }}</td></tr>
</table>
</td></tr></table>
</body>
</html>
