@extends('saas._layout')
@section('title', __('ওয়েবসাইট পাওয়া যায়নি'))
@section('content')
    <div class="icon">🔍</div>
    <h1>{{ __('এই ঠিকানায় কোনো ওয়েবসাইট নেই') }}</h1>
    <p><code>{{ $host }}</code> {{ __('ঠিকানাটি কোনো ওয়েবসাইটের সাথে যুক্ত নয়।') }}</p>
@endsection
