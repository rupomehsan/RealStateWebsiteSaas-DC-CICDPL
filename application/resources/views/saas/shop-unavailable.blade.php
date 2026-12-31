@extends('saas._layout')
@section('title', __('ওয়েবসাইটটি সাময়িকভাবে বন্ধ'))
@section('content')
    <div class="icon">🛠️</div>
    <h1>{{ __(':shop সাময়িকভাবে বন্ধ আছে', ['shop' => $tenant->name]) }}</h1>
    <p>{{ __('ওয়েবসাইটটি এখন বন্ধ আছে। কিছুক্ষণ পরে আবার চেষ্টা করুন।') }}</p>
@endsection
