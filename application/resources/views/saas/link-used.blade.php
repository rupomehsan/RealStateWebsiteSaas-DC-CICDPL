@extends('saas._layout')
@section('title', __('লিংকটি আর কাজ করবে না'))
@section('content')
    <div class="icon">⏳</div>
    <h1>{{ __('লিংকটি আগেই ব্যবহার হয়েছে') }}</h1>
    <p>{{ __('নিরাপত্তার জন্য এই লিংক একবারই কাজ করে।') }} <a href="/login">{{ __('লগইন করুন') }}</a></p>
@endsection
