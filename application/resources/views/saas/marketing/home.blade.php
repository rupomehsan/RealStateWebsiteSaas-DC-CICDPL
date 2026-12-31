@extends('saas.marketing._layout')
@section('title'){{ site_text(':app — রিয়েল এস্টেট কোম্পানির ওয়েবসাইট', ['app' => $appName]) }}@endsection
@section('description'){{ site_text('বাংলাদেশের রিয়েল এস্টেট কোম্পানির জন্য ওয়েবসাইট: প্রপার্টি, প্রজেক্ট, এজেন্ট আর ইনকোয়ারি। :days দিন ফ্রি ট্রায়াল।', ['days' => $trialDays]) }}@endsection
@section('og_title'){{ site_text(':app — রিয়েল এস্টেট কোম্পানির ওয়েবসাইট', ['app' => $appName]) }}@endsection
@section('og_description'){{ site_text('ওয়েবসাইট, প্রপার্টি আর ইনকোয়ারি এক প্ল্যাটফর্মে। কোডিং লাগবে না, :days দিন ফ্রি।', ['days' => $trialDays]) }}@endsection

@section('content')
<!-- ===== Hero ===== -->
<header class="hero">
    <div class="wrap">
        <div>
            <span class="eyebrow">{{ site_text('রিয়েল এস্টেট কোম্পানির নিজের ওয়েবসাইট') }}</span>
            <h1>{{ site_text('আপনার') }} <span>{{ site_text('রিয়েল এস্টেট') }}</span> {{ site_text('ওয়েবসাইট, নিজের হাতে') }}</h1>
            <p class="lead">{{ site_text('ফ্ল্যাট, বাড়ি, জমি আর প্রজেক্ট সুন্দর করে দেখান, আর আগ্রহী ক্লায়েন্টের মেসেজ সরাসরি প্যানেলে পান। কোডিং লাগবে না, ৫ মিনিটে শুরু।') }}</p>
            <div class="hero-cta">
                <a href="{{ $signupUrl }}" class="btn btn-primary">{{ site_text(':days দিন ফ্রি ট্রায়াল শুরু করুন →', ['days' => $num($trialDays)]) }}</a>
                @if($demoUrl)
                    <a href="{{ $demoUrl }}" target="_blank" rel="noopener" class="btn btn-ghost">{{ site_text('ডেমো ওয়েবসাইট দেখুন') }}</a>
                @else
                    <a href="#how" class="btn btn-ghost">{{ site_text('কীভাবে কাজ করে') }}</a>
                @endif
            </div>
            <div class="trust">
                <span>{!! $ic('check', 17) !!} {{ site_text('কোনো কার্ড লাগবে না') }}</span>
                <span>{!! $ic('check', 17) !!} {{ site_text('বাংলা ও English') }}</span>
                <span>{!! $ic('check', 17) !!} {{ site_text('ফ্রি SSL (https)') }}</span>
            </div>
        </div>

        <div class="mock" aria-hidden="true">
            <div class="browser">
                <div class="browser-bar"><span class="dot"></span><span class="dot"></span><span class="dot"></span>
                    <span class="url">{!! $ic('lock', 12) !!} yourname.{{ $baseDomain }}</span></div>
                <div class="shop">
                    <div class="shop-hero">
                        <div><b>{{ site_text('দক্ষিণমুখী ফ্ল্যাট') }}</b><small>{{ site_text('বসুন্ধরা, ঢাকা · ১৬৫০ বর্গফুট') }}</small><br><span class="pill">{{ site_text('৳১.২৫ কোটি') }}</span></div>
                        <div class="img">{!! $ic('building', 40) !!}</div>
                    </div>
                    <div class="shop-row">
                        <div><b>{{ site_text('৩টি') }}</b>{{ site_text('বেডরুম') }}</div>
                        <div><b>{{ site_text('৩টি') }}</b>{{ site_text('বাথরুম') }}</div>
                        <div><b>{{ site_text('১৬৫০') }}</b>{{ site_text('বর্গফুট') }}</div>
                    </div>
                    <div class="shop-form"><i style="width:70%"></i><i></i><i style="width:55%"></i><span class="go">{{ site_text('ভিজিট বুক করুন') }}</span></div>
                </div>
            </div>
            <div class="float f1"><span class="ic">{!! $ic('mail', 18) !!}</span><div><b>{{ site_text('নতুন ইনকোয়ারি!') }}</b><small>{{ site_text('শুক্রবার ভিজিট করতে চান') }}</small></div></div>
            <div class="float f2"><span class="ic">{!! $ic('calendar', 18) !!}</span><div><b>{{ site_text('ভিজিট ঠিক হয়েছে') }}</b><small>{{ site_text('শুক্রবার, বিকাল ৪টা') }}</small></div></div>
        </div>
    </div>
</header>

<!-- ===== Problem vs solution ===== -->
<section>
    <div class="wrap">
        <div class="sec-head">
            <span class="eyebrow">{{ site_text('কেন দরকার') }}</span>
            <h2>{{ site_text('ইনবক্স আর খাতায় লিড আর কত দিন?') }}</h2>
            <p>{{ site_text('প্রপার্টির ছবি এক জায়গায়, ক্লায়েন্টের নম্বর আরেক জায়গায়। এভাবে ভালো ক্লায়েন্ট হারিয়ে যায়। এখানে ওয়েবসাইট, প্রপার্টি আর ইনকোয়ারি একসাথে থাকে।') }}</p>
        </div>
        <div class="compare">
            <div class="cmp bad">
                <h3>{!! $ic('x', 22) !!} {{ site_text('শুধু ফেসবুক পেজ দিয়ে') }}</h3>
                <ul>
                    <li>{!! $ic('x', 18) !!}<span>{{ site_text('প্রতিটি ক্লায়েন্টকে আলাদা করে দাম, সাইজ আর ঠিকানা বলতে হয়') }}</span></li>
                    <li>{!! $ic('x', 18) !!}<span>{{ site_text('রাতে বা ব্যস্ত সময়ে উত্তর দেরিতে যায়, ক্লায়েন্ট অন্য জায়গায় চলে যান') }}</span></li>
                    <li>{!! $ic('x', 18) !!}<span>{{ site_text('কার সাথে কী কথা হয়েছে, মনে রাখা কঠিন') }}</span></li>
                    <li>{!! $ic('x', 18) !!}<span>{{ site_text('সব প্রপার্টি এলাকা আর দাম ধরে গুছিয়ে দেখানো যায় না') }}</span></li>
                </ul>
            </div>
            <div class="cmp good">
                <h3>{!! $ic('check', 22) !!} {{ site_text(':app দিয়ে', ['app' => $appName]) }}</h3>
                <ul>
                    <li>{!! $ic('check', 18) !!}<span>{{ site_text('ক্লায়েন্ট নিজেই এলাকা, দাম আর বেডরুম দিয়ে প্রপার্টি খুঁজে নেন') }}</span></li>
                    <li>{!! $ic('check', 18) !!}<span>{{ site_text('২৪ ঘণ্টা ইনকোয়ারি আসে, আপনি ঘুমালেও') }}</span></li>
                    <li>{!! $ic('check', 18) !!}<span>{{ site_text('সব ইনকোয়ারি এক প্যানেলে, ধাপ আর নোটসহ') }}</span></li>
                    <li>{!! $ic('check', 18) !!}<span>{{ site_text('ছবি, সুবিধা, ম্যাপ আর ভিডিওসহ প্রতিটি প্রপার্টির নিজের পেজ') }}</span></li>
                </ul>
            </div>
        </div>
    </div>
</section>

<!-- ===== Who is it for ===== -->
<section class="bg-soft">
    <div class="wrap">
        <div class="sec-head">
            <span class="eyebrow">{{ site_text('কারা ব্যবহার করবেন') }}</span>
            <h2>{{ site_text('একজন এজেন্ট থেকে বড় ডেভেলপার, সবার জন্য') }}</h2>
            <p>{{ site_text('ছোট করে শুরু করুন, ব্যবসা বাড়লে বড় প্যাকেজে যান। আগের প্রপার্টি আর ইনকোয়ারি থেকে যাবে।') }}</p>
        </div>
        <div class="grid g4">
            <div class="card"><div class="ic">{!! $ic('megaphone') !!}</div><h3>{{ site_text('প্রপার্টি এজেন্ট') }}</h3><p>{{ site_text('বিজ্ঞাপনে প্রপার্টির লিংক দিন। ক্লায়েন্ট সব দেখে সেখান থেকেই লিখবেন।') }}</p></div>
            <div class="card"><div class="ic">{!! $ic('home') !!}</div><h3>{{ site_text('রিয়েল এস্টেট এজেন্সি') }}</h3><p>{{ site_text('বিক্রয় ও ভাড়ার প্রপার্টি, আর এজেন্টদের পরিচিতি এক ওয়েবসাইটে।') }}</p></div>
            <div class="card"><div class="ic">{!! $ic('building') !!}</div><h3>{{ site_text('ডেভেলপার কোম্পানি') }}</h3><p>{{ site_text('চলমান, আসছে আর সম্পন্ন প্রজেক্ট, ব্রোশিউর আর হস্তান্তরের তারিখসহ।') }}</p></div>
            <div class="card"><div class="ic">{!! $ic('pin') !!}</div><h3>{{ site_text('জমি ও প্লট বিক্রেতা') }}</h3><p>{{ site_text('জমির মাপ, এলাকা, দাম আর ম্যাপ পরিষ্কার করে দেখান।') }}</p></div>
        </div>
    </div>
</section>

<!-- ===== Features ===== -->
<section id="features">
    <div class="wrap">
        <div class="sec-head">
            <span class="eyebrow">{{ site_text('ফিচার') }}</span>
            <h2>{{ site_text('রিয়েল এস্টেট ওয়েবসাইটে যা লাগে, সব আছে') }}</h2>
            <p>{{ site_text('বাংলাদেশের প্রপার্টি ব্যবসার কথা ভেবে বানানো। কোন প্যাকেজে কী আছে, তা প্যাকেজের নিজের পেজে দেখুন।') }}</p>
        </div>
        <div class="grid g3">
            <div class="card"><div class="ic">{!! $ic('layout') !!}</div><h3>{{ site_text('নিজের পোর্টফোলিও ওয়েবসাইট') }}</h3><p>{{ site_text('নিজের লোগো, রং, ব্যানার আর লেখা। সব অ্যাডমিন থেকে বদলানো যায়, কোড ছাড়া।') }}</p></div>
            <div class="card"><div class="ic">{!! $ic('building') !!}</div><h3>{{ site_text('প্রপার্টির তালিকা') }}</h3><p>{{ site_text('ছবির গ্যালারি, দাম, সাইজ, বেডরুম, সুবিধা, ভিডিও আর ম্যাপ। বুকড বা বিক্রি হলে সেটাও দেখায়।') }}</p></div>
            <div class="card"><div class="ic">{!! $ic('search') !!}</div><h3>{{ site_text('খোঁজা ও ফিল্টার') }}</h3><p>{{ site_text('বিক্রয় বা ভাড়া, এলাকা, ধরন, বেডরুম আর দাম দিয়ে খোঁজা যায়।') }}</p></div>
            <div class="card"><div class="ic">{!! $ic('calendar') !!}</div><h3>{{ site_text('ভিজিট বুকিং') }}</h3><p>{{ site_text('ক্লায়েন্ট প্রপার্টির পেজ থেকেই ভিজিটের দিন জানিয়ে দেন।') }}</p></div>
            <div class="card"><div class="ic">{!! $ic('chart') !!}</div><h3>{{ site_text('ইনকোয়ারি ও ড্যাশবোর্ড') }}</h3><p>{{ site_text('নতুন থেকে সফল পর্যন্ত প্রতিটি লিডের ধাপ আর নোট রাখুন। সামনের ভিজিট এক নজরে।') }}</p></div>
            <div class="card"><div class="ic">{!! $ic('globe') !!}</div><h3>{{ site_text('নিজের ঠিকানা ও ডোমেইন') }}</h3><p>{{ $domainPlans ? site_text('শুরুতেই yourname.:domain। :plans নিজের ডোমেইন (যেমন yourbrand.com) যুক্ত করা যায়।', ['domain' => $baseDomain, 'plans' => $domainPlans]) : site_text('শুরুতেই yourname.:domain।', ['domain' => $baseDomain]) }}</p></div>
            <div class="card"><div class="ic">{!! $ic('star') !!}</div><h3>{{ site_text('টেস্টিমোনিয়াল ও FAQ') }}</h3><p>{{ site_text('ক্লায়েন্টের মতামত আর প্রশ্নোত্তর দেখিয়ে আস্থা তৈরি করুন।') }}</p></div>
            <div class="card"><div class="ic">{!! $ic('users') !!}</div><h3>{{ site_text('স্টাফ ও রোল-পারমিশন') }}</h3><p>{{ site_text('ম্যানেজার আর স্টাফ যোগ করুন। কে কী দেখতে বা বদলাতে পারবে, তা ঠিক করে দিন।') }}</p></div>
            <div class="card"><div class="ic">{!! $ic('search') !!}</div><h3>{{ site_text('মার্কেটিং ও SEO') }}</h3><p>{{ site_text('Facebook পিক্সেল ও Conversions API, WhatsApp আর Messenger বোতাম, মেটা টাইটেল ও ফেসবুকে শেয়ারের ছবি, সব নিজে বসান।') }}</p></div>
            @if($fullPlans)
                <div class="card"><div class="ic">{!! $ic('layout') !!}</div><h3>{{ site_text('ব্লগ') }}</h3><p>{{ site_text('কেনা, ভাড়া আর কাগজপত্র নিয়ে লিখুন, যাতে গুগল থেকে মানুষ আসে।') }}</p><span class="only">{{ $fullPlans }}</span></div>
                <div class="card"><div class="ic">{!! $ic('megaphone') !!}</div><h3>{{ site_text('ভিডিও গ্যালারি') }}</h3><p>{{ site_text('প্রপার্টি আর প্রজেক্টের ভিডিও এক জায়গায়।') }}</p><span class="only">{{ $fullPlans }}</span></div>
                <div class="card"><div class="ic">{!! $ic('pin') !!}</div><h3>{{ site_text('একাধিক অফিস') }}</h3><p>{{ site_text('প্রতিটি অফিসের ঠিকানা আর ফোন নম্বর দেখান।') }}</p><span class="only">{{ $fullPlans }}</span></div>
            @endif
        </div>
    </div>
</section>

<!-- ===== How it works ===== -->
<section id="how" class="bg-soft">
    <div class="wrap">
        <div class="sec-head">
            <span class="eyebrow">{{ site_text('কীভাবে কাজ করে') }}</span>
            <h2>{{ site_text('চার ধাপে ওয়েবসাইট অনলাইনে') }}</h2>
            <p>{{ site_text('সাইনআপ থেকে লাইভ ওয়েবসাইট, নিজেই করতে পারবেন।') }}</p>
        </div>
        <div class="steps">
            <div class="step"><h3>{{ site_text('সাইনআপ করুন') }}</h3><p>{{ site_text('কোম্পানির নাম আর ওয়েবসাইটের ঠিকানা বেছে নিন। ইমেইলে আসা কোড দিয়ে যাচাই করুন।') }}</p><span class="time">{{ site_text('১ মিনিট') }}</span></div>
            <div class="step"><h3>{{ site_text('ওয়েবসাইট তৈরি হয়ে যায়') }}</h3><p>{{ site_text('ডিজাইন করা ওয়েবসাইট আর অ্যাডমিন প্যানেল নিজে থেকে তৈরি হয়।') }}</p><span class="time">{{ site_text('কয়েক সেকেন্ড') }}</span></div>
            <div class="step"><h3>{{ site_text('ওয়েবসাইট সাজান') }}</h3><p>{{ site_text('লোগো, প্রপার্টি, ছবি, দাম আর যোগাযোগের নম্বর দিন।') }}</p><span class="time">{{ site_text('৩ মিনিট') }}</span></div>
            <div class="step"><h3>{{ site_text('লিংক শেয়ার করুন') }}</h3><p>{{ site_text('ওয়েবসাইটের লিংক ফেসবুক পোস্ট বা বিজ্ঞাপনে দিন। ইনকোয়ারি এলে ড্যাশবোর্ডে দেখবেন।') }}</p><span class="time">{{ site_text('প্রথম ইনকোয়ারি!') }}</span></div>
        </div>
    </div>
</section>

<!-- ===== Admin ===== -->
<section>
    <div class="wrap split">
        <div>
            <span class="eyebrow">{{ site_text('অ্যাডমিন প্যানেল') }}</span>
            <h2 style="font-size:clamp(26px,3.2vw,36px)">{{ site_text('পুরো ব্যবসা এক জায়গা থেকে চালান') }}</h2>
            <p style="color:var(--muted);font-size:17.5px;margin:12px 0 0">{{ site_text('মোবাইল বা কম্পিউটার, যেখান থেকে খুশি লগইন করুন।') }}</p>
            <ul class="checks">
                <li><span class="c">{!! $ic('check', 15) !!}</span><div><b>{{ site_text('ইনকোয়ারি ও লিড') }}</b><span>{{ site_text('ধাপ বদলান, নোট রাখুন, ফোন করুন') }}</span></div></li>
                <li><span class="c">{!! $ic('check', 15) !!}</span><div><b>{{ site_text('কনটেন্ট ম্যানেজমেন্ট') }}</b><span>{{ site_text('ব্যানার, টেস্টিমোনিয়াল, FAQ আর আমাদের সম্পর্কে, সব নিজে ঠিক করুন') }}</span></div></li>
                <li><span class="c">{!! $ic('check', 15) !!}</span><div><b>{{ site_text('প্রপার্টি, প্রজেক্ট ও এজেন্ট') }}</b><span>{{ site_text('ছবির গ্যালারি, দাম আর অবস্থাসহ') }}</span></div></li>
                <li><span class="c">{!! $ic('check', 15) !!}</span><div><b>{{ site_text('বিলিং ও প্ল্যান') }}</b><span>{{ site_text('ব্যবহারের হিসাব, ইনভয়েস, bKash/Nagad বা অনলাইনে পেমেন্ট') }}</span></div></li>
                <li><span class="c">{!! $ic('check', 15) !!}</span><div><b>{{ site_text('সব ডাটা ডাউনলোড') }}</b><span>{{ site_text('যেকোনো সময় নিজের ওয়েবসাইটের সব তথ্য এক্সপোর্ট করুন') }}</span></div></li>
            </ul>
        </div>
        <div class="dash" aria-hidden="true">
            <div class="dash-k">
                <div><small>{{ site_text('নতুন ইনকোয়ারি') }}</small><b>{{ site_text('২৪') }}</b></div>
                <div><small>{{ site_text('ওয়েবসাইটে প্রপার্টি') }}</small><b>{{ site_text('৩৮') }}</b></div>
                <div><small>{{ site_text('সামনের ভিজিট') }}</small><b>{{ site_text('৭') }}</b></div>
            </div>
            <div class="bars"><i style="height:35%"></i><i style="height:52%"></i><i style="height:44%"></i><i style="height:68%"></i><i style="height:60%"></i><i style="height:82%"></i><i style="height:74%"></i><i style="height:95%"></i></div>
            <div class="orders">
                <div><span>{{ site_text('৩ বেডের ফ্ল্যাট · বসুন্ধরা') }}</span><span class="st n">{{ site_text('নতুন') }}</span></div>
                <div><span>{{ site_text('৫ কাঠা প্লট · পূর্বাচল') }}</span><span class="st s">{{ site_text('কথা হয়েছে') }}</span></div>
                <div><span>{{ site_text('অফিস ফ্লোর · গুলশান') }}</span><span class="st d">{{ site_text('সফল') }}</span></div>
            </div>
        </div>
    </div>
</section>

<!-- ===== Pricing ===== -->
<section id="pricing" class="bg-soft">
    <div class="wrap">
        <div class="sec-head">
            <span class="eyebrow">{{ site_text('প্রাইসিং') }}</span>
            <h2>{{ site_text('সহজ, স্বচ্ছ দাম') }}</h2>
            @if($sameTrial)
                <p>{{ site_text('সব প্ল্যানে :days দিনের ফ্রি ট্রায়াল। কোনো লুকানো চার্জ নেই, যেকোনো সময় প্ল্যান বদলানো বা বাতিল করা যায়।', ['days' => $num($trialDays)]) }}</p>
            @else
                <p>{{ site_text('কোনো লুকানো চার্জ নেই, যেকোনো সময় প্ল্যান বদলানো বা বাতিল করা যায়।') }}</p>
            @endif
        </div>
        @if($plans->isNotEmpty())
            <div class="center"><div class="toggle" role="tablist">
                <button type="button" class="on" data-cycle="monthly">{{ site_text('মাসিক') }}</button>
                <button type="button" data-cycle="yearly">{{ site_text('বাৎসরিক') }} @if($freeMonths)<span class="save">{{ site_text(':months মাস ফ্রি', ['months' => $num($freeMonths)]) }}</span>@endif</button>
                @if($plans->contains(fn ($plan) => $plan->sells('lifetime')))<button type="button" data-cycle="lifetime">{{ site_text('আজীবন') }}</button>@endif
            </div></div>
            <div class="plans">
                @foreach($plans as $plan)
                    <div class="plan {{ $plan->is_featured ? 'feat' : '' }}" @if(!$plan->sells('lifetime')) data-no-lifetime @endif>
                        @if($plan->is_featured)<span class="badge">{{ site_text('সবচেয়ে জনপ্রিয়') }}</span>@endif
                        <img src="/saas/package-{{ $plan->package }}.svg" alt="" width="240" height="150" style="width:100%;height:auto;border-radius:10px;margin-bottom:12px">
                        <h3>{{ $plan->name }}</h3>
                        <div class="for">
                            {{ $plan->words('tagline') }}
                        </div>
                        <div class="price">
                            <span class="p-month">৳{{ $money($plan->price_monthly) }}<small> {{ site_text('/মাস') }}</small></span>
                            <span class="p-year" hidden>৳{{ $money($plan->price_yearly) }}<small> {{ site_text('/বছর') }}</small></span>
                            @if($plan->sells('lifetime'))<span class="p-life" hidden>৳{{ $money($plan->price_lifetime) }}<small> {{ site_text('একবারই') }}</small></span>@endif
                        </div>
                        <div class="yr"><span class="p-year" hidden>{{ site_text('মাসে প্রায় ৳:price', ['price' => $money(round($plan->price_yearly / 12))]) }}</span></div>
                        <ul>
                            @include('saas.marketing._limits')
                        </ul>
                        <a href="{{ $signupUrl }}?plan={{ $plan->slug }}" class="btn {{ $plan->is_featured ? 'btn-primary' : 'btn-ghost' }}">{{ site_text('ফ্রি ট্রায়াল শুরু করুন') }}</a>
                        <a href="/packages/{{ $plan->slug }}" class="more">{{ site_text('ফিচার, চলমান সাইট ও রিভিউ দেখুন') }} →</a>
                        @if($demos[$plan->package] ?? null)<a href="{{ $demos[$plan->package] }}" target="_blank" rel="noopener" style="display:block;text-align:center;margin-top:10px">{{ site_text('এই প্যাকেজের ডেমো দেখুন') }}</a>@endif
                    </div>
                @endforeach
            </div>
            <p class="price-note">{{ site_text('পেমেন্ট: bKash, Nagad, Rocket বা অনলাইনে কার্ডে। ট্রায়ালের সময় কোনো পেমেন্ট লাগে না।') }}</p>
        @endif
    </div>
</section>

<!-- ===== Trust ===== -->
<section>
    <div class="wrap">
        <div class="sec-head">
            <span class="eyebrow">{{ site_text('নিরাপত্তা ও আস্থা') }}</span>
            <h2>{{ site_text('আপনার ব্যবসার তথ্য নিরাপদ') }}</h2>
        </div>
        <div class="trust-grid">
            <div class="tcard"><span class="ic">{!! $ic('shield') !!}</span><div><h3>{{ site_text('প্রতিটি ওয়েবসাইট আলাদা') }}</h3><p>{{ site_text('এক কোম্পানির প্রপার্টি বা ক্লায়েন্টের তথ্য অন্য কেউ দেখতে পারে না') }}</p></div></div>
            <div class="tcard"><span class="ic">{!! $ic('lock') !!}</span><div><h3>{{ site_text('ফ্রি SSL (https)') }}</h3><p>{{ site_text('প্রতিটি ওয়েবসাইট নিরাপদ সংযোগে চলে, ব্রাউজারে তালার চিহ্নসহ') }}</p></div></div>
            <div class="tcard"><span class="ic">{!! $ic('shield') !!}</span><div><h3>{{ site_text('স্প্যাম ঠেকানো') }}</h3><p>{{ site_text('ইনকোয়ারি ফর্মে রোবট আর বারবার পাঠানো আটকানো হয়') }}</p></div></div>
            <div class="tcard"><span class="ic">{!! $ic('download') !!}</span><div><h3>{{ site_text('ডাটা আপনার') }}</h3><p>{{ site_text('যেকোনো সময় সব তথ্য ডাউনলোড করুন, বাতিলের পরেও কিছুদিন') }}</p></div></div>
        </div>
    </div>
</section>

<!-- ===== FAQ ===== -->
<section id="faq" class="bg-soft">
    <div class="wrap">
        <div class="sec-head">
            <span class="eyebrow">{{ site_text('প্রশ্নোত্তর') }}</span>
            <h2>{{ site_text('সাধারণ জিজ্ঞাসা') }}</h2>
        </div>
        <div class="faq">
            @foreach($faq as $item)
                <details @if($loop->first) open @endif><summary>{{ $item['q'] }}</summary><p>{!! nl2br(e($item['a'])) !!}</p></details>
            @endforeach
        </div>
    </div>
</section>

<!-- ===== CTA + shop login ===== -->
<section id="login">
    <div class="wrap">
        <div class="cta">
            <h2>{{ site_text('আজই আপনার রিয়েল এস্টেট ওয়েবসাইট চালু করুন') }}</h2>
            <p>{{ site_text(':days দিন ফ্রি। কার্ড লাগবে না। ৫ মিনিটে লাইভ।', ['days' => $num($trialDays)]) }}</p>
            <div class="hero-cta">
                <a href="{{ $signupUrl }}" class="btn btn-light">{{ site_text('ফ্রি ওয়েবসাইট খুলুন →') }}</a>
                @if($demoUrl)<a href="{{ $demoUrl }}" target="_blank" rel="noopener" class="btn btn-ghost">{{ site_text('ডেমো দেখুন') }}</a>@endif
            </div>
        </div>

        <div class="center" style="margin-top:42px">
            <h3 style="font-size:20px">{{ site_text('আগে থেকেই ওয়েবসাইট আছে?') }}</h3>
            <p style="color:var(--muted);margin:4px 0 0">{{ site_text('আপনার ওয়েবসাইটের নাম লিখে অ্যাডমিন প্যানেলে যান') }}</p>
            <form class="login-box" id="shopLogin">
                <input id="shopSlug" placeholder="yourname" autocomplete="off" aria-label="{{ site_text('ওয়েবসাইটের নাম') }}" pattern="[a-zA-Z0-9-]{3,40}" required>
                <span>.{{ $baseDomain }}</span>
                <button class="btn btn-primary" type="submit">{{ site_text('লগইন') }}</button>
            </form>
        </div>

        @if($devShops->isNotEmpty())
            <div class="dev">{{ site_text('লোকাল ডেভেলপমেন্ট, ডেমো ওয়েবসাইট:') }}
                @foreach($devShops as $shop)
                    <a style="color:var(--brand)" href="{{ request()->getScheme() }}://{{ $shop->slug }}.{{ $baseDomain }}{{ in_array(request()->getPort(), [80, 443]) ? '' : ':' . request()->getPort() }}">{{ $shop->name }}</a>@if(!$loop->last), @endif
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection

@push('scripts')
<script>
    // Monthly / yearly price toggle
    document.querySelectorAll('.toggle button').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var cycle = btn.dataset.cycle;
            document.querySelectorAll('.toggle button').forEach(function (b) { b.classList.toggle('on', b === btn); });
            [['.p-month', 'monthly'], ['.p-year', 'yearly'], ['.p-life', 'lifetime']].forEach(function (pair) {
                document.querySelectorAll(pair[0]).forEach(function (el) { el.hidden = cycle !== pair[1]; });
            });
            document.querySelectorAll('[data-no-lifetime]').forEach(function (el) { el.hidden = cycle === 'lifetime'; });
        });
    });

    // "Already have a shop?" → https://{slug}.{base}/login
    document.getElementById('shopLogin').addEventListener('submit', function (e) {
        e.preventDefault();
        var slug = document.getElementById('shopSlug').value.trim().toLowerCase().replace(/[^a-z0-9-]/g, '');
        if (!slug) return;
        var port = location.port ? ':' + location.port : '';
        location.href = location.protocol + '//' + slug + '.{{ $baseDomain }}' + port + '/login';
    });
</script>
@endpush
