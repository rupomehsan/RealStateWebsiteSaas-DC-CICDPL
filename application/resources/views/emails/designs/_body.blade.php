{{-- The blocks of a mail (App\Support\EmailDesign). $s: text, muted, panel, line, link, radius, button, onButton, align --}}
@foreach($blocks['lines'] as $line)
<p style="margin:0 0 14px;font-size:16px;line-height:1.65;color:{{ $s['text'] }};text-align:{{ $s['align'] }}">{{ $line }}</p>
@endforeach
@if($blocks['code'])
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:22px 0"><tr><td align="center" style="background:{{ $s['panel'] }};border:1px solid {{ $s['line'] }};border-radius:{{ $s['radius'] }};padding:20px 12px;font-family:Consolas,'Courier New',monospace;font-size:34px;font-weight:bold;letter-spacing:8px;color:{{ $s['link'] }}">{{ $blocks['code'] }}</td></tr></table>
@endif
@if($blocks['rows'])
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:20px 0;background:{{ $s['panel'] }};border:1px solid {{ $s['line'] }};border-radius:{{ $s['radius'] }}">
@foreach($blocks['rows'] as [$label, $value])
<tr><td style="padding:12px 18px;{{ $loop->last ? '' : 'border-bottom:1px solid ' . $s['line'] }}">
<div style="font-size:13px;line-height:1.5;color:{{ $s['muted'] }}">{{ $label }}</div>
<div style="font-size:16px;line-height:1.5;font-weight:bold;color:{{ $s['text'] }};word-break:break-word">@if(str_starts_with($value, 'http'))<a href="{{ $value }}" style="color:{{ $s['link'] }};text-decoration:none">{{ $value }}</a>@else{{ $value }}@endif</div>
</td></tr>
@endforeach
</table>
@endif
@foreach($blocks['actions'] as [$text, $url])
<table role="presentation" cellpadding="0" cellspacing="0" style="margin:24px {{ $s['align'] === 'center' ? 'auto' : '0' }}"><tr><td style="background:{{ $s['button'] }};border-radius:{{ $s['radius'] }}"><a href="{{ $url }}" style="display:inline-block;padding:13px 28px;font-size:16px;font-weight:bold;color:{{ $s['onButton'] }};text-decoration:none">{{ $text }}</a></td></tr></table>
@endforeach
@foreach($blocks['after'] as $line)
<p style="margin:0 0 10px;font-size:14px;line-height:1.65;color:{{ $s['muted'] }};text-align:{{ $s['align'] }};word-break:break-word">{{ $line }}</p>
@endforeach
