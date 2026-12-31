{{-- The platform owner's own version (Admin → Website): trusted HTML, never visitor input --}}
@extends('saas.legal._page')
@section('content')
{!! $html !!}
@endsection
