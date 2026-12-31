<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light"></head>
<body style="margin:0;padding:0;background:#f6efe6;font-family:'Hind Siliguri','Noto Sans Bengali',Arial,sans-serif">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f6efe6"><tr><td align="center" style="padding:28px 12px">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:580px;text-align:left">
<tr><td style="background:#fffdf9;border:4px double {{ $accent }};padding:36px 28px">
<div style="text-align:center;font-family:Georgia,'Noto Serif Bengali',serif;font-size:24px;color:{{ $accent }}">{{ $brand }}</div>
<div style="width:60px;border-top:1px solid {{ $accent }};margin:16px auto 22px;font-size:0;line-height:0">&nbsp;</div>
<h1 style="margin:0 0 18px;font-family:Georgia,'Noto Serif Bengali',serif;font-weight:normal;font-size:25px;line-height:1.45;color:#3b2a20;text-align:center">{{ $blocks['heading'] }}</h1>
@include('emails.designs._body', ['s' => ['text' => '#3b2a20', 'muted' => '#7a6656', 'panel' => '#fbf5ec', 'line' => '#e8dac7', 'link' => $accent, 'radius' => '2px', 'button' => $accent, 'onButton' => $onAccent, 'align' => 'center']])
</td></tr>
<tr><td align="center" style="padding:18px;font-size:13px;color:#7a6656">{{ $brand }}</td></tr>
</table>
</td></tr></table>
</body>
</html>
