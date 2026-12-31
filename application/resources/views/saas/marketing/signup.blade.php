@extends('saas.marketing._layout')
@section('title'){{ site_text('ওয়েবসাইট খুলুন') }} — {{ $appName }}@endsection
@section('description'){{ site_text('ফ্রি ট্রায়াল দিয়ে শুরু করুন। শুরুতে কোনো পেমেন্ট লাগবে না।') }}@endsection
@section('og_title'){{ site_text('ওয়েবসাইট খুলুন') }} — {{ $appName }}@endsection
@section('og_description'){{ site_text('ফ্রি ট্রায়াল দিয়ে শুরু করুন। শুরুতে কোনো পেমেন্ট লাগবে না।') }}@endsection

@push('head')
    @vite(['resources/js/frontend/signup.js'])
@endpush

@section('content')
<main id="signup" style="min-height:80vh"></main>
<script type="application/json" id="signup-props">@json($signup)</script>
@endsection
