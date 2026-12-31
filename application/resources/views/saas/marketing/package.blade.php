@extends('saas.marketing._layout')
@section('title'){{ site_text(':plan প্যাকেজ', ['plan' => $plan->name]) }} — {{ $appName }}@endsection
@section('description'){{ $plan->words('tagline') }}. {{ site_text('ফিচার, দাম, চলমান সাইট আর গ্রাহকের মতামত।') }}@endsection
@section('og_title'){{ site_text(':plan প্যাকেজ', ['plan' => $plan->name]) }} — {{ $appName }}@endsection
@section('og_description'){{ $plan->words('tagline') }}@endsection

@section('content')
<!-- ===== Package ===== -->
<header class="hero" style="padding:56px 0 64px">
    <div class="wrap">
        <div class="pk-main">
            <span class="eyebrow">{{ $plan->is_featured ? site_text('সবচেয়ে জনপ্রিয়') : site_text('প্যাকেজ') }}</span>
            <h1>{{ $plan->name }}</h1>
            <p class="lead">{{ $plan->words('tagline') }}</p>
            <div class="price">৳{{ $money($plan->price_monthly) }}<small> {{ site_text('/মাস') }}</small></div>
            <p style="color:var(--muted);margin:6px 0 24px">{{ site_text('বছরে ৳:price', ['price' => $money($plan->price_yearly)]) }}@if($plan->sells('lifetime')) · {{ site_text('আজীবনের জন্য একবারে ৳:price', ['price' => $money($plan->price_lifetime)]) }}@endif @if($plan->trial_days > 0) · {{ site_text(':days দিন ফ্রি ট্রায়াল', ['days' => $num($plan->trial_days)]) }}@endif</p>
            <div class="hero-cta">
                <a href="{{ $signupUrl }}?plan={{ $plan->slug }}" class="btn btn-primary">{{ site_text('এই প্যাকেজে শুরু করুন →') }}</a>
                @if($demos[$plan->package] ?? null)<a href="{{ $demos[$plan->package] }}" target="_blank" rel="noopener" class="btn btn-ghost">{{ site_text('ডেমো ওয়েবসাইট দেখুন') }}</a>@endif
            </div>
        </div>
        <div class="pk-box">
            <img src="/saas/package-{{ $plan->package }}.svg" alt="" width="240" height="150" style="width:100%;height:auto;border-radius:12px;margin-bottom:18px">
            <ul>@include('saas.marketing._limits')</ul>
        </div>
    </div>
</header>

@if($plan->featureGroups())
<section id="all-features">
    <div class="wrap">
        <div class="sec-head">
            <span class="eyebrow">{{ site_text('ফিচার') }}</span>
            <h2>{{ site_text(':plan প্যাকেজে যা যা আছে', ['plan' => $plan->name]) }}</h2>
        </div>
        <div class="grid g3">
            @foreach($plan->featureGroups() as $group)
                <div class="card pk-group">
                    @if($group['title'])<h3>{{ $group['title'] }}</h3>@endif
                    <ul class="pk-list">
                        @foreach($group['items'] as $item)<li>{!! $ic('check', 17) !!}<span>{{ $item }}</span></li>@endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<section id="sites" class="bg-soft">
    <div class="wrap">
        <div class="sec-head">
            <span class="eyebrow">{{ site_text('চলমান সাইট') }}</span>
            <h2>{{ site_text('এই প্যাকেজে চলছে যেসব সাইট') }}</h2>
            @if($shops['count'])
                <span class="count">{{ site_text('এখন চলছে: :countটি সাইট', ['count' => $num($shops['count'])]) }}</span>
            @else
                <p>{{ site_text('এই প্যাকেজের প্রথম সাইটটি হোক আপনার।') }}</p>
            @endif
        </div>
        @if($shops['list']->count() > 9)
            <div class="site-find">
                <input type="search" id="site-q" placeholder="{{ site_text('ওয়েবসাইটের নাম বা ঠিকানা লিখে খুঁজুন') }}" aria-label="{{ site_text('ওয়েবসাইটের নাম বা ঠিকানা লিখে খুঁজুন') }}" autocomplete="off">
            </div>
        @endif
        <div class="grid g3" id="site-list">
            @if($demos[$plan->package] ?? null)
                <a class="site site-demo" href="{{ $demos[$plan->package] }}" target="_blank" rel="noopener">
                    <span class="ava" aria-hidden="true">{!! $ic('star', 20) !!}</span>
                    <span><b>{{ site_text('ডেমো ওয়েবসাইট') }}</b><small>{{ site_text('ঘুরে দেখুন, কিছু নষ্ট হবে না') }}</small></span>
                    <i class="tag">{{ site_text('ডেমো') }}</i>
                </a>
            @endif
            @foreach($shops['list'] as $shop)
                <a class="site" href="{{ $shop['url'] }}" target="_blank" rel="noopener nofollow" data-find="{{ mb_strtolower($shop['name'] . ' ' . $shop['host']) }}">
                    <span class="ava" aria-hidden="true">{{ mb_strtoupper(mb_substr($shop['name'], 0, 1)) }}</span>
                    <span><b>{{ $shop['name'] }}</b><small>{{ $shop['host'] }}</small></span>
                    @if($shop['own'])<i class="tag">{{ site_text('নিজের ডোমেইন') }}</i>@endif
                </a>
            @endforeach
        </div>
        <p class="price-note" id="site-none" hidden>{{ site_text('এই নামে কোনো ওয়েবসাইট পাওয়া যায়নি।') }}</p>
        @if($shops['count'] > $shops['list']->count())
            <p class="price-note">{{ site_text('আরও :countটি সাইট', ['count' => $num($shops['count'] - $shops['list']->count())]) }}</p>
        @endif

        <div class="custom">
            <span class="ava" aria-hidden="true">{!! $ic('layout', 22) !!}</span>
            <div>
                <h3>{{ site_text('নিজের মতো কাস্টম ডিজাইন চান?') }}</h3>
                <p>{{ site_text('তৈরি ডিজাইনের বাইরে আপনার ব্র্যান্ডের জন্য আলাদা ডিজাইন করে নেওয়ার সুবিধা আছে। কেমন চান জানান, আমরা বানিয়ে দেব।') }}</p>
            </div>
            @php($ask = $contact['whatsapp'] ? 'https://wa.me/' . preg_replace(['/\D/', '/^0/'], ['', '880'], $contact['whatsapp']) . '?text=' . rawurlencode(site_text('আমি :plan প্যাকেজে কাস্টম ডিজাইন চাই।', ['plan' => $plan->name])) : ($contact['phone'] ? 'tel:' . preg_replace('/[^+0-9]/', '', $contact['phone']) : ($contact['email'] ? 'mailto:' . $contact['email'] : null)))
            @if($ask)<a class="btn btn-primary" href="{{ $ask }}" @if(str_starts_with($ask, 'https')) target="_blank" rel="noopener" @endif>{{ site_text('কাস্টম ডিজাইনের কথা বলুন') }}</a>@endif
        </div>
    </div>
</section>
@if($shops['list']->count() > 9)
<script>
document.getElementById('site-q').addEventListener('input', function () {
    var q = this.value.trim().toLowerCase(), found = 0;
    document.querySelectorAll('#site-list .site').forEach(function (a) {
        var show = !q || (a.dataset.find || '').indexOf(q) > -1;
        a.hidden = !show; if (show) found++;
    });
    document.getElementById('site-none').hidden = found > 0;
});
</script>
@endif

@if($reviews->isNotEmpty())
<section id="reviews">
    <div class="wrap">
        <div class="sec-head">
            <span class="eyebrow">{{ site_text('রিভিউ') }}</span>
            <h2>{{ site_text('গ্রাহকরা যা বলছেন') }}</h2>
        </div>
        <div class="grid g3">
            @foreach($reviews as $review)
                <div class="card review">
                    <div class="stars" role="img" aria-label="{{ site_text('৫-এর মধ্যে :rating', ['rating' => $num($review->rating)]) }}">{{ str_repeat('★', $review->rating) }}<i>{{ str_repeat('★', 5 - $review->rating) }}</i></div>
                    <p>{!! nl2br(e(\App\Support\SiteContent::inLang($review->text))) !!}</p>
                    <div class="who">
                        <span class="ava" aria-hidden="true">{{ mb_strtoupper(mb_substr($review->name, 0, 1)) }}</span>
                        <div><b>{{ $review->name }}</b>
                            @if($review->business)<small>@if($review->website)<a href="{{ $review->website }}" target="_blank" rel="noopener nofollow">{{ $review->business }}</a>@else{{ $review->business }}@endif</small>@endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="{{ $reviews->isNotEmpty() ? 'bg-soft' : '' }}">
    <div class="wrap">
        <div class="cta">
            <h2>{{ site_text('আজই আপনার রিয়েল এস্টেট ওয়েবসাইট চালু করুন') }}</h2>
            <p>{{ $plan->name }} · ৳{{ $money($plan->price_monthly) }} {{ site_text('/মাস') }}</p>
            <div class="hero-cta"><a href="{{ $signupUrl }}?plan={{ $plan->slug }}" class="btn btn-light">{{ site_text('এই প্যাকেজে শুরু করুন →') }}</a></div>
        </div>
        @if($plans->count() > 1)
            <div class="center" style="margin-top:44px">
                <h3 style="font-size:20px;margin-bottom:16px">{{ site_text('অন্য প্যাকেজ') }}</h3>
                <div class="hero-cta" style="justify-content:center;margin:0">
                    @foreach($plans->where('id', '!=', $plan->id) as $other)
                        <a class="btn btn-ghost" href="/packages/{{ $other->slug }}">{{ $other->name }} · ৳{{ $money($other->price_monthly) }}{{ site_text('/মাস') }}</a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
