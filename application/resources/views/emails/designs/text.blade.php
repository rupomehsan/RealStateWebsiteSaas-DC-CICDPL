{!! $blocks['heading'] !!}

@foreach($blocks['lines'] as $line)
{!! $line !!}
@endforeach
@if($blocks['code'])

{!! $blocks['code'] !!}
@endif

@foreach($blocks['rows'] as [$label, $value])
{!! $label !!}: {!! $value !!}
@endforeach

@foreach($blocks['actions'] as [$text, $url])
{!! $text !!}: {!! $url !!}
@endforeach

@foreach($blocks['after'] as $line)
{!! $line !!}
@endforeach

{!! $brand !!}
