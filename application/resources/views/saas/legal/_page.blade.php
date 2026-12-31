<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ site_text(config('site_content.pages.' . $page)) }} — {{ \App\Support\SiteContent::name() }}</title>
    <style>
        body{margin:0;background:#f6f7fb;color:#0f172a;font-family:"Hind Siliguri","Noto Sans Bengali","Nirmala UI",system-ui,sans-serif;line-height:1.8}
        header{background:#0f766e;color:#fff;padding:14px 24px;display:flex;align-items:center;flex-wrap:wrap;gap:6px 0}header .lang{margin-left:auto}header .lang a{color:#5b6b82;margin:0}
        header a{color:#fff;text-decoration:none;margin-right:16px}
        main{max-width:820px;margin:24px auto;background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:28px 32px}
        h1{margin-top:0}h2{font-size:19px;margin-top:26px}
        .updated{color:#64748b;font-size:14px}
        .draft{background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:10px 14px;font-size:14px}
        footer{text-align:center;color:#64748b;font-size:13px;margin:20px}
        footer a{color:#64748b;margin:0 8px}
    </style>
</head>
<body>
<header><a href="/"><b>{{ \App\Support\SiteContent::name() }}</b></a><a href="/signup">{{ site_text('ওয়েবসাইট খুলুন') }}</a><a href="/help">{{ site_text('সাহায্য') }}</a>@include('saas._lang')</header>
<main>
    <h1>{{ site_text(config('site_content.pages.' . $page)) }}</h1>
    @if($changedAt ?? null)
        <p class="updated">{{ site_text('শেষ হালনাগাদ: :date', ['date' => \Illuminate\Support\Carbon::parse($changedAt)->format('d M Y')]) }}</p>
    @else
        <p class="draft">⚠️ {{ site_text('এটি একটি খসড়া টেমপ্লেট। প্রকাশের আগে আপনার ব্যবসার তথ্য বসিয়ে একজন আইনজীবীকে দিয়ে চূড়ান্ত করুন।') }}</p>
    @endif
    @yield('content')
</main>
<footer><a href="/terms">{{ site_text('শর্তাবলি') }}</a><a href="/privacy">{{ site_text('গোপনীয়তা নীতি') }}</a><a href="/refund">{{ site_text('রিফান্ড নীতি') }}</a><a href="/help">{{ site_text('সাহায্য') }}</a></footer>
</body>
</html>
