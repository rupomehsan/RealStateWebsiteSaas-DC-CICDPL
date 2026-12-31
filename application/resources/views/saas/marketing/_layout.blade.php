@php $pageUrl = url($pagePath) . ($isEn ? '' : '?lang=bn'); @endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
    <meta name="description" content="@yield('description')">
    <meta property="og:title" content="@yield('og_title')">
    <meta property="og:description" content="@yield('og_description')">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ $pageUrl }}">
    <meta property="og:locale" content="{{ $isEn ? 'en_US' : 'bn_BD' }}">
    <link rel="canonical" href="{{ $pageUrl }}">
    <link rel="alternate" hreflang="bn" href="{{ url($pagePath) }}?lang=bn">
    <link rel="alternate" hreflang="en" href="{{ url($pagePath) }}">
    <link rel="alternate" hreflang="x-default" href="{{ url($pagePath) }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root{--ink:#0b1220;--muted:#5b6b82;--line:#e5eaf1;--bg:#f7f9fc;--brand:#0f766e;--brand-2:#14b8a6;--brand-d:#0b5a54;--navy:#1e3a8a;--soft:#ecfdf9;--amber:#f59e0b;--radius:16px}
        *{box-sizing:border-box}
        html{scroll-behavior:smooth}
        body{margin:0;font-family:"Hind Siliguri","Noto Sans Bengali","Nirmala UI",system-ui,-apple-system,sans-serif;color:var(--ink);background:#fff;font-size:16.5px;line-height:1.7}
        a{color:inherit;text-decoration:none}
        html,body{overflow-x:hidden}
        .hero .wrap>*,.split>*,.grid>*,.compare>*,.steps>*,.plans>*,.trust-grid>*,.foot>*{min-width:0}
        h1,h2,h3,p{overflow-wrap:anywhere}
        .wrap{max-width:1160px;margin:0 auto;padding:0 22px}
        .btn{display:inline-flex;align-items:center;gap:8px;border-radius:12px;padding:12px 22px;font-weight:600;font-size:16px;transition:transform .15s,box-shadow .15s,background .15s;cursor:pointer;border:0;font-family:inherit}
        .btn:hover{transform:translateY(-1px)}
        .btn-primary{background:var(--brand);color:#fff;box-shadow:0 8px 22px rgba(15,118,110,.28)}
        .btn-primary:hover{background:var(--brand-d)}
        .btn-ghost{background:#fff;color:var(--ink);border:1px solid var(--line)}
        .btn-light{background:#fff;color:var(--brand-d)}
        .eyebrow{display:inline-block;font-size:13.5px;font-weight:600;color:var(--brand);background:var(--soft);border:1px solid #c6f2e8;padding:4px 12px;border-radius:99px;margin-bottom:14px}
        h1,h2,h3{line-height:1.3;margin:0}
        section{padding:84px 0}
        .center{text-align:center}
        .sec-head{max-width:720px;margin:0 auto 46px;text-align:center}
        .sec-head h2{font-size:clamp(26px,3.2vw,36px);margin-bottom:10px}
        .sec-head p{color:var(--muted);margin:0;font-size:17.5px}

        /* Nav */
        .nav{position:sticky;top:0;z-index:50;background:rgba(255,255,255,.88);backdrop-filter:saturate(180%) blur(12px);border-bottom:1px solid var(--line)}
        .nav .wrap{display:flex;align-items:center;gap:26px;height:68px}
        .logo{display:flex;align-items:center;gap:10px;font-weight:700;font-size:19px}
        .logo-mark{width:36px;height:36px;border-radius:10px;background:linear-gradient(135deg,var(--brand),var(--navy));display:grid;place-items:center;color:#fff}
        .nav-links{display:flex;white-space:nowrap;gap:22px;margin-left:auto;color:var(--muted);font-weight:500}
        .nav-links a:hover{color:var(--ink)}
        .nav .btn{white-space:nowrap;padding:9px 18px;font-size:15px}
        .nav .wrap .lang{margin-left:-4px}
        .menu-btn{display:none;background:none;border:0;padding:6px;color:var(--ink)}

        /* Hero */
        .hero{padding:70px 0 80px;background:radial-gradient(1200px 520px at 85% -10%,#d7f7ef 0%,transparent 60%),radial-gradient(900px 500px at -10% 10%,#e3ebff 0%,transparent 55%);overflow:hidden}
        .hero .wrap{display:grid;grid-template-columns:1.05fr .95fr;gap:50px;align-items:center}
        .hero h1{font-size:clamp(32px,4.6vw,52px);letter-spacing:-.5px;margin-bottom:18px}
        .hero h1 span{background:linear-gradient(90deg,var(--brand),var(--navy));-webkit-background-clip:text;background-clip:text;color:transparent}
        .hero p.lead{font-size:19px;color:var(--muted);margin:0 0 28px;max-width:560px}
        .hero-cta{display:flex;gap:12px;flex-wrap:wrap;margin-bottom:22px}
        .trust{display:flex;gap:18px;flex-wrap:wrap;color:var(--muted);font-size:14.5px}
        .trust span{display:inline-flex;align-items:center;gap:6px}
        .trust svg{color:var(--brand)}

        /* Mockup */
        .mock{position:relative}
        .browser{background:#fff;border-radius:18px;border:1px solid var(--line);box-shadow:0 30px 80px rgba(15,23,42,.16);overflow:hidden}
        .browser-bar{display:flex;align-items:center;gap:6px;padding:11px 14px;background:#f3f5f9;border-bottom:1px solid var(--line)}
        .dot{width:10px;height:10px;border-radius:50%;background:#e2e8f0}
        .dot:nth-child(1){background:#fca5a5}.dot:nth-child(2){background:#fcd34d}.dot:nth-child(3){background:#86efac}
        .url{margin-left:10px;flex:1;background:#fff;border:1px solid var(--line);border-radius:8px;padding:4px 10px;font-size:12.5px;color:var(--muted);display:flex;align-items:center;gap:6px}
        .url svg{color:#16a34a}
        .shop{padding:18px}
        .shop-hero{border-radius:12px;background:linear-gradient(135deg,#0f766e,#134e4a);color:#fff;padding:18px;display:grid;grid-template-columns:1fr 92px;gap:12px;align-items:center}
        .shop-hero b{font-size:17px;display:block;line-height:1.35}
        .shop-hero small{opacity:.85;font-size:12.5px}
        .shop-hero .img{height:92px;border-radius:10px;background:linear-gradient(160deg,#fde68a,#f59e0b);display:grid;place-items:center;color:#7c2d12}
        .pill{display:inline-block;margin-top:8px;background:#fff;color:var(--brand-d);font-weight:700;font-size:12.5px;padding:4px 12px;border-radius:99px}
        .shop-row{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:12px}
        .shop-row div{border:1px solid var(--line);border-radius:10px;padding:8px;font-size:11.5px;color:var(--muted);text-align:center}
        .shop-row b{display:block;color:var(--ink);font-size:12.5px}
        .shop-form{margin-top:12px;border:1px dashed #cbd5e1;border-radius:10px;padding:10px;display:grid;gap:6px}
        .shop-form i{display:block;height:8px;border-radius:5px;background:#eef2f7}
        .shop-form .go{height:28px;border-radius:7px;background:var(--brand);color:#fff;font-size:12px;font-weight:700;display:grid;place-items:center}
        .float{position:absolute;background:#fff;border:1px solid var(--line);border-radius:14px;box-shadow:0 16px 40px rgba(15,23,42,.14);padding:12px 14px;font-size:13.5px;display:flex;gap:10px;align-items:center}
        .float .ic{width:34px;height:34px;border-radius:10px;display:grid;place-items:center;color:#fff}
        .float b{display:block;font-size:14.5px}
        .float small{color:var(--muted)}
        .f1{left:-34px;bottom:46px}.f1 .ic{background:#16a34a}
        .f2{right:-20px;top:70px}.f2 .ic{background:var(--navy)}

        /* Problem / solution */
        .compare{display:grid;grid-template-columns:1fr 1fr;gap:20px}
        .cmp{border-radius:var(--radius);padding:28px;border:1px solid var(--line)}
        .cmp h3{font-size:20px;margin-bottom:14px;display:flex;align-items:center;gap:10px}
        .cmp ul{list-style:none;padding:0;margin:0;display:grid;gap:10px}
        .cmp li{display:flex;gap:10px;align-items:flex-start}
        .cmp li svg{flex:none;margin-top:4px}
        .cmp.bad{background:#fff7f7;border-color:#fde0e0}.cmp.bad li svg{color:#dc2626}
        .cmp.good{background:var(--soft);border-color:#bdeee2}.cmp.good li svg{color:var(--brand)}

        /* Cards */
        .grid{display:grid;gap:18px}
        .g4{grid-template-columns:repeat(4,1fr)}.g3{grid-template-columns:repeat(3,1fr)}
        .card{background:#fff;border:1px solid var(--line);border-radius:var(--radius);padding:24px;transition:box-shadow .2s,transform .2s}
        .card:hover{box-shadow:0 18px 40px rgba(15,23,42,.08);transform:translateY(-2px)}
        .card .ic{width:46px;height:46px;border-radius:12px;background:var(--soft);color:var(--brand);display:grid;place-items:center;margin-bottom:14px}
        .card .only{display:inline-block;margin-top:12px;font-size:13.5px;font-weight:600;color:var(--brand-d);background:var(--soft);border-radius:99px;padding:3px 12px}
        .card h3{font-size:18px;margin-bottom:6px}
        .card p{margin:0;color:var(--muted);font-size:15.5px}
        .bg-soft{background:var(--bg)}

        /* Steps */
        .steps{display:grid;grid-template-columns:repeat(4,1fr);gap:18px;counter-reset:s}
        .step{position:relative;padding:26px 22px;border-radius:var(--radius);background:#fff;border:1px solid var(--line)}
        .step::before{counter-increment:s;content:counter(s);position:absolute;top:-16px;left:22px;width:34px;height:34px;border-radius:50%;background:var(--brand);color:#fff;font-weight:700;display:grid;place-items:center;box-shadow:0 6px 16px rgba(15,118,110,.3)}
        .step h3{font-size:17.5px;margin:6px 0}
        .step p{margin:0;color:var(--muted);font-size:15px}
        .step .time{display:inline-block;margin-top:10px;font-size:13px;color:var(--brand);font-weight:600}

        /* Admin split */
        .split{display:grid;grid-template-columns:1fr 1fr;gap:50px;align-items:center}
        .checks{list-style:none;padding:0;margin:22px 0 0;display:grid;gap:12px}
        .checks li{display:flex;gap:12px;align-items:flex-start}
        .checks li .c{flex:none;width:24px;height:24px;border-radius:50%;background:var(--soft);color:var(--brand);display:grid;place-items:center;margin-top:2px}
        .checks b{display:block}
        .checks span{color:var(--muted);font-size:15px}
        .dash{background:#0b1220;border-radius:18px;padding:18px;color:#cbd5e1;box-shadow:0 30px 70px rgba(15,23,42,.25)}
        .dash-k{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:14px}
        .dash-k div{background:#111b2e;border:1px solid #1e2a44;border-radius:12px;padding:12px}
        .dash-k b{display:block;color:#fff;font-size:19px}
        .dash-k small{font-size:12px;color:#94a3b8}
        .bars{display:flex;align-items:flex-end;gap:8px;height:120px;padding:12px;background:#111b2e;border:1px solid #1e2a44;border-radius:12px}
        .bars i{flex:1;border-radius:6px 6px 0 0;background:linear-gradient(180deg,#2dd4bf,#0f766e)}
        .orders{margin-top:12px;background:#111b2e;border:1px solid #1e2a44;border-radius:12px;padding:6px 12px;font-size:13px}
        .orders div{display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid #1e2a44}
        .orders div:last-child{border:0}
        .st{font-size:11.5px;padding:1px 8px;border-radius:99px}
        .st.n{background:#1e3a8a;color:#bfdbfe}.st.d{background:#14532d;color:#bbf7d0}.st.s{background:#78350f;color:#fde68a}

        /* Pricing */
        .toggle{display:inline-flex;background:#eef2f7;border-radius:99px;padding:4px;margin:0 auto 36px}
        .toggle button{border:0;background:none;padding:8px 18px;border-radius:99px;font-family:inherit;font-size:15px;font-weight:600;color:var(--muted);cursor:pointer}
        .toggle button.on{background:#fff;color:var(--ink);box-shadow:0 2px 8px rgba(15,23,42,.08)}
        .toggle .save{color:var(--brand);font-size:12.5px;margin-left:4px}
        .plans{display:grid;grid-template-columns:repeat({{ max(1, min(3, $plans->count())) }},1fr);gap:20px;align-items:stretch}
        .plan{position:relative;border:1px solid var(--line);border-radius:20px;padding:30px;background:#fff;display:flex;flex-direction:column}
        .plan[hidden]{display:none}
        .plan.feat{border:2px solid var(--brand);box-shadow:0 24px 60px rgba(15,118,110,.16)}
        .plan .badge{position:absolute;top:-13px;left:50%;transform:translateX(-50%);background:var(--brand);color:#fff;font-size:13px;font-weight:700;padding:3px 14px;border-radius:99px}
        .plan h3{font-size:21px}
        .plan .for{color:var(--muted);font-size:14.5px;margin:4px 0 16px}
        .price{font-size:40px;font-weight:700;line-height:1.1}
        .price small{font-size:15px;color:var(--muted);font-weight:500}
        .plan .yr{font-size:13.5px;color:var(--brand);min-height:22px;margin-bottom:16px}
        .plan ul{list-style:none;padding:0;margin:0 0 24px;display:grid;gap:9px;flex:1}
        .plan li{display:flex;gap:9px;align-items:flex-start;font-size:15.5px}
        .plan li svg{flex:none;margin-top:4px;color:var(--brand)}
        .plan li.off{color:#94a3b8}.plan li.off svg{color:#cbd5e1}
        .plan .btn{justify-content:center}
        .price-note{text-align:center;color:var(--muted);font-size:14.5px;margin-top:22px}

        /* Trust */
        .trust-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:18px}
        .tcard{display:flex;gap:14px;align-items:flex-start;padding:22px;border-radius:var(--radius);background:#fff;border:1px solid var(--line)}
        .tcard .ic{flex:none;width:42px;height:42px;border-radius:12px;background:#eef2ff;color:var(--navy);display:grid;place-items:center}
        .tcard h3{font-size:16.5px;margin-bottom:4px}
        .tcard p{margin:0;color:var(--muted);font-size:14.5px}

        /* FAQ */
        .faq{max-width:820px;margin:0 auto;display:grid;gap:12px}
        details{border:1px solid var(--line);border-radius:14px;background:#fff;padding:0 20px}
        summary{cursor:pointer;list-style:none;padding:18px 0;font-weight:600;font-size:17px;display:flex;justify-content:space-between;gap:12px}
        summary::-webkit-details-marker{display:none}
        summary::after{content:"+";font-size:22px;color:var(--brand);line-height:1}
        details[open] summary::after{content:"–"}
        details p{margin:0 0 18px;color:var(--muted)}

        /* CTA */
        .cta{background:linear-gradient(135deg,var(--brand),var(--navy));color:#fff;border-radius:26px;padding:56px 40px;text-align:center;position:relative;overflow:hidden}
        .cta h2{font-size:clamp(26px,3.4vw,38px);margin-bottom:10px}
        .cta p{opacity:.92;margin:0 0 26px;font-size:18px}
        .cta .hero-cta{justify-content:center;margin:0}
        .cta .btn-ghost{background:transparent;color:#fff;border-color:rgba(255,255,255,.45)}

        /* Shop login */
        .login-box{display:flex;gap:8px;max-width:520px;margin:18px auto 0;background:#fff;border:1px solid var(--line);border-radius:14px;padding:6px}
        .login-box input{flex:1;border:0;outline:0;font-family:inherit;font-size:16px;padding:8px 10px;min-width:0}
        .login-box span{align-self:center;color:var(--muted);font-size:15px;padding-right:6px;white-space:nowrap}

        /* Footer */
        footer{background:#0b1220;color:#94a3b8;padding:56px 0 28px;font-size:15px}
        .foot{display:grid;grid-template-columns:1.4fr 1fr 1fr 1fr;gap:30px}
        footer h4{color:#fff;margin:0 0 12px;font-size:15.5px}
        footer ul{list-style:none;padding:0;margin:0;display:grid;gap:8px}
        footer a:hover{color:#fff}
        .foot-contact{display:flex;flex-wrap:wrap;gap:8px 24px;margin-top:30px;color:#cbd5e1}
        .foot-bottom{border-top:1px solid #1e293b;margin-top:36px;padding-top:20px;display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;font-size:13.5px}
        .dev{background:#fffbeb;border:1px dashed #f59e0b;border-radius:12px;padding:10px 14px;font-size:14px;margin-top:18px}

        /* Package pages */
        .pk-top{display:grid;grid-template-columns:1.1fr .9fr;gap:44px;align-items:center}
        .pk-top>*{min-width:0}
        .pk-box{background:#fff;border:1px solid var(--line);border-radius:20px;padding:28px;box-shadow:0 24px 60px rgba(15,23,42,.1)}
        .pk-box ul,.pk-list{list-style:none;padding:0;margin:0;display:grid;gap:9px}
        .pk-box li,.pk-list li{display:flex;gap:9px;align-items:flex-start;font-size:15.5px}
        .pk-box li svg,.pk-list li svg{flex:none;margin-top:4px;color:var(--brand)}
        .pk-box li.off{color:#94a3b8}.pk-box li.off svg{color:#cbd5e1}
        .pk-group h3{font-size:18.5px;margin-bottom:14px}
        .site{display:flex;gap:14px;align-items:center;padding:16px 18px;border:1px solid var(--line);border-radius:var(--radius);background:#fff;transition:box-shadow .2s}
        .site:hover{box-shadow:0 14px 34px rgba(15,23,42,.08)}
        .site>span:not(.ava){min-width:0;flex:1}
        .site[hidden]{display:none}
        .site-demo{border-color:var(--brand);background:var(--soft)}
        .tag{flex:none;font-style:normal;font-size:12px;font-weight:600;color:var(--brand-d);background:var(--soft);border:1px solid #c6f2e8;border-radius:99px;padding:3px 10px}
        .site-demo .tag{background:var(--brand);border-color:var(--brand);color:#fff}
        .site-find{max-width:460px;margin:0 auto 24px}.site-find input{width:100%;box-sizing:border-box;padding:13px 18px;border:1px solid var(--line);border-radius:12px;font:inherit;background:#fff}
        .custom{display:flex;gap:18px;align-items:center;margin-top:28px;padding:24px 26px;border:1px dashed var(--brand);border-radius:var(--radius);background:#fff}
        .custom>div{flex:1;min-width:0}.custom h3{font-size:19px;margin:0 0 4px}.custom p{margin:0;color:var(--muted);font-size:15.5px}.custom .btn{flex:none}
        .site b,.site small{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .site small{color:var(--muted)}
        .ava{flex:none;width:44px;height:44px;border-radius:12px;background:linear-gradient(135deg,var(--brand),var(--navy));color:#fff;font-weight:700;font-size:18px;display:grid;place-items:center}
        .count{display:inline-block;background:var(--soft);color:var(--brand-d);border:1px solid #c6f2e8;border-radius:99px;padding:6px 18px;font-weight:600;margin-top:14px}
        .review{display:flex;flex-direction:column;gap:14px}
        .review p{flex:1;color:var(--ink)}
        .stars{color:var(--amber);letter-spacing:2px;font-size:17px}.stars i{color:#dbe2ea;font-style:normal}
        .who{display:flex;gap:12px;align-items:center}.who .ava{border-radius:50%}.who small{color:var(--muted);display:block}
        .more{display:block;text-align:center;margin-top:10px;color:var(--brand);font-weight:600}

        @media (max-width: 1000px){
            .hero .wrap,.split,.pk-top{grid-template-columns:1fr}
            .g4,.trust-grid,.steps{grid-template-columns:repeat(2,1fr)}
            .g3{grid-template-columns:repeat(2,1fr)}
            .plans{grid-template-columns:1fr;max-width:460px;margin:0 auto}
            .foot{grid-template-columns:1fr 1fr}
            .f1{left:0}.f2{right:0}
        }
        @media (max-width: 900px){
            .nav-links,.nav .btn{display:none}
            .nav .wrap .lang{margin-left:auto}
            .nav .wrap{gap:14px}
            .menu-btn{display:block}
            .nav.open .nav-links{display:flex;position:absolute;top:68px;left:0;right:0;flex-direction:column;background:#fff;padding:16px 22px;border-bottom:1px solid var(--line)}
        }
        @media (max-width: 680px){
            section{padding:64px 0}
            .compare,.g4,.g3,.trust-grid,.steps{grid-template-columns:1fr}
            .float{display:none}
            .cta{padding:42px 22px}
            .custom{flex-direction:column;align-items:flex-start}
        }
    </style>
    @stack('head')
</head>
<body>

<!-- ===== Nav ===== -->
<nav class="nav" id="nav">
    <div class="wrap">
        <a href="/" class="logo"><span class="logo-mark">{!! $ic('store', 20) !!}</span>{{ $appName }}</a>
        <div class="nav-links">
            <a href="{{ $home }}#features">{{ site_text('ফিচার') }}</a>
            <a href="{{ $home }}#how">{{ site_text('কীভাবে কাজ করে') }}</a>
            <a href="{{ $home }}#pricing">{{ site_text('প্রাইসিং') }}</a>
            <a href="{{ $home }}#faq">{{ site_text('প্রশ্নোত্তর') }}</a>
            <a href="{{ $home }}#login">{{ site_text('ওয়েবসাইটে লগইন') }}</a>
        </div>
        @include('saas._lang')
        <a href="{{ $signupUrl }}" class="btn btn-primary">{{ site_text('ফ্রি শুরু করুন') }}</a>
        <button class="menu-btn" type="button" aria-label="{{ site_text('মেনু') }}" onclick="document.getElementById('nav').classList.toggle('open')">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
        </button>
    </div>
</nav>

@yield('content')

<!-- ===== Footer ===== -->
<footer>
    <div class="wrap">
        <div class="foot">
            <div>
                <a href="/" class="logo" style="color:#fff"><span class="logo-mark">{!! $ic('store', 20) !!}</span>{{ $appName }}</a>
                @if($fullName)<b style="display:block;margin-top:10px;color:#e2e8f0">{{ $fullName }}</b>@endif
                <p style="margin:14px 0 0;max-width:320px">{{ site_text('রিয়েল এস্টেট কোম্পানির জন্য ওয়েবসাইট, প্রপার্টি আর ইনকোয়ারি এক জায়গায়।') }}</p>
            </div>
            <div><h4>{{ site_text('সার্ভিস') }}</h4><ul><li><a href="{{ $home }}#features">{{ site_text('ফিচার') }}</a></li><li><a href="{{ $home }}#pricing">{{ site_text('প্রাইসিং') }}</a></li>@foreach($plans as $plan)<li><a href="/packages/{{ $plan->slug }}">{{ site_text(':plan প্যাকেজ', ['plan' => $plan->name]) }}</a></li>@endforeach @if($demoUrl)<li><a href="{{ $demoUrl }}" target="_blank" rel="noopener">{{ site_text('ডেমো ওয়েবসাইট') }}</a></li>@endif<li><a href="{{ $signupUrl }}">{{ site_text('ওয়েবসাইট খুলুন') }}</a></li></ul></div>
            <div><h4>{{ site_text('সাহায্য') }}</h4><ul><li><a href="/help">{{ site_text('সাহায্য কেন্দ্র') }}</a></li><li><a href="{{ $home }}#faq">{{ site_text('প্রশ্নোত্তর') }}</a></li><li><a href="{{ $home }}#login">{{ site_text('ওয়েবসাইটে লগইন') }}</a></li></ul></div>
            <div><h4>{{ site_text('নীতিমালা') }}</h4><ul><li><a href="/terms">{{ site_text('ব্যবহারের শর্তাবলি') }}</a></li><li><a href="/privacy">{{ site_text('গোপনীয়তা নীতি') }}</a></li><li><a href="/refund">{{ site_text('রিফান্ড নীতি') }}</a></li></ul></div>
        </div>
        @if(array_filter($contact))
            <div class="foot-contact">
                @if($contact['phone'])<a href="tel:{{ preg_replace('/[^+0-9]/', '', $contact['phone']) }}">{{ site_text('ফোন') }}: {{ $contact['phone'] }}</a>@endif
                @if($contact['whatsapp'])<a href="https://wa.me/{{ preg_replace('/\D/', '', $contact['whatsapp']) }}" target="_blank" rel="noopener">WhatsApp: {{ $contact['whatsapp'] }}</a>@endif
                @if($contact['email'])<a href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a>@endif
                @if($contact['facebook'])<a href="{{ $contact['facebook'] }}" target="_blank" rel="noopener">Facebook</a>@endif
                @if($contact['address'])<span>{{ $contact['address'] }}</span>@endif
                @if($contact['hours'])<span>{{ $contact['hours'] }}</span>@endif
            </div>
        @endif
        <div class="foot-bottom">
            <span>{{ site_text('© :year :app। সর্বস্বত্ব সংরক্ষিত।', ['year' => $num(now()->year), 'app' => $appName]) }}</span>
            <span>{{ site_text('নিরাপদ সংযোগ (SSL) · বাংলাদেশে তৈরি') }}</span>
        </div>
    </div>
</footer>

<script>
    // Close the mobile menu after choosing a section
    document.querySelectorAll('.nav-links a').forEach(function (a) {
        a.addEventListener('click', function () { document.getElementById('nav').classList.remove('open'); });
    });
</script>
@stack('scripts')
</body>
</html>
