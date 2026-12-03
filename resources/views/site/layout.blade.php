@php
    $s = $site('school');
    $g = $site('site');
    $L = $site('nav');
    $nav = [
        ['home', 'site.home', [['Welcome', 'welcome'], ['About School', 'about'], ['Why Choose Us', 'why'], ['Academics', 'academics'], ['Facilities', 'facilities'], ['Latest News', 'news'], ['Testimonials', 'testimonials'], ['Gallery', 'gallery']]],
        ['about', 'site.about', [['School Introduction', 'introduction'], ['Our History', 'history'], ['Vision & Mission', 'vision'], ['Core Values', 'values'], ["Principal's Message", 'principal'], ["Chairman's Message", 'chairman'], ['Our Faculty', 'faculty']]],
        ['academics', 'site.academics', [['Pre-Primary Education', 'pre-primary'], ['Primary Education', 'primary'], ['Upper Primary Education', 'upper-primary'], ['Teaching Methodology', 'methodology'], ['Curriculum', 'curriculum'], ['Assessment & Examination', 'assessment']]],
        ['admissions', 'site.admissions', [['Admission Open', 'open'], ['Admission Procedure', 'procedure'], ['Eligibility & Age Criteria', 'eligibility'], ['Required Documents', 'documents'], ['Fee Structure', 'fees'], ['Online Enquiry / Apply', 'apply']]],
        ['facilities', 'site.facilities', collect($site('facilities'))->map(fn ($f) => [$f['title'], $f['slug']])->all()],
        ['student-life', 'site.student-life', collect($site('student_life'))->map(fn ($l) => [$l['title'], $l['slug']])->all()],
        ['gallery', 'site.gallery', [['Campus Gallery', 'photos'], ['Classroom Gallery', 'photos'], ['Events Gallery', 'photos'], ['Sports Gallery', 'photos'], ['Video Gallery', 'videos']]],
        ['news', 'site.news', [['School News', 'news'], ['Upcoming Events', 'events'], ['Announcements', 'announcements'], ['Holidays', 'holidays'], ['Examination Notices', 'exams']]],
        ['disclosure', 'site.disclosure', [['Recognition Details', 'recognition'], ['School Certificates', 'certificates'], ['UDISE+ Details', 'udise'], ['Infrastructure Details', 'infrastructure'], ['Teacher Details', 'teachers'], ['Other Documents', 'other']]],
        ['contact', 'site.contact', [['Address', 'info'], ['Phone & Email', 'info'], ['Google Map', 'map'], ['Contact Form', 'contact-form'], ['Admission Enquiry', 'enquiry']]],
    ];
    // Hidden menu items stay reachable by URL but leave the menus.
    $nav = array_values(array_filter($nav, fn ($n) => $n[0] === 'home' || $site->on('nav.' . $n[0])));
    $tel = $site->tel($s['phone']);
    $wa  = $s['social']['whatsapp'] ?? '#';
    $label = fn ($key) => $L[$key] ?? ucfirst($key);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Home') | {{ $s['short_name'] }}</title>
    <meta name="description" content="@yield('description', $g['meta_description'])">
    <meta name="theme-color" content="#0b2559">
    <meta property="og:title" content="@yield('title', 'Home') | {{ $s['short_name'] }}">
    <meta property="og:description" content="{{ $s['tagline'] }}">
    @if (!empty($s['favicon']))
        <link rel="icon" href="{{ $site->img($s['favicon']) }}">
    @else
        <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Cpath d='M32 3 58 12v18c0 16-11 26-26 31C17 56 6 46 6 30V12Z' fill='%230b2559'/%3E%3Cpath d='M18 26c6-3 10-3 14 0 4-3 8-3 14 0v16c-6-3-10-3-14 0-4-3-8-3-14 0Z' fill='%23f7a928'/%3E%3C/svg%3E">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('site/css/site.css') }}?v={{ @filemtime(public_path('site/css/site.css')) }}">
    @stack('head')
</head>
<body>
@if ($g['show_preloader'])
    <div class="preloader"><div class="ring"></div><span>{{ \Illuminate\Support\Str::limit(strtok($s['short_name'], ' '), 6, '') }}</span></div>
@endif

{{-- Top bar --}}
<div class="topbar">
    <div class="container">
        <div class="topbar-info">
            <a href="tel:{{ $tel }}"><i class="fa-solid fa-phone"></i> {{ $s['phone'] }}</a>
            <a class="email" href="mailto:{{ $s['email'] }}"><i class="fa-solid fa-envelope"></i> {{ $s['email'] }}</a>
            <span class="hours"><i class="fa-regular fa-clock"></i> {{ $s['hours'] }}</span>
        </div>
        <div class="topbar-right">
            @include('site.partials.social')
            @if ($g['show_erp_login'] && Route::has('login'))
                <a class="erp-link" href="{{ route('login') }}"><i class="fa-solid fa-right-to-bracket"></i> {{ $g['erp_login_label'] }}</a>
            @endif
        </div>
    </div>
</div>

{{-- Header --}}
<header class="header">
    <div class="container">
        <a href="{{ route('site.home') }}" class="brand" aria-label="{{ $s['short_name'] }} home">
            @include('site.partials.logo')
            <div class="brand-text"><strong>{{ $s['short_name'] }}</strong><small>{{ $s['classes'] }}</small></div>
        </a>
        <nav aria-label="Main">
            <ul class="nav">
                @foreach ($nav as [$key, $route, $subs])
                    <li>
                        <a href="{{ route($route) }}" class="{{ request()->routeIs($route) ? 'active' : '' }}">{{ $label($key) }} <i class="fa-solid fa-chevron-down"></i></a>
                        <div class="dropdown">
                            @foreach ($subs as [$subLabel, $anchor])
                                <a href="{{ route($route) }}#{{ $anchor }}"><i class="fa-solid fa-circle"></i>{{ $subLabel }}</a>
                            @endforeach
                        </div>
                    </li>
                @endforeach
            </ul>
        </nav>
        @if ($g['header_cta_label'])
            <a href="{{ $site->link($g['header_cta_link']) }}" class="btn btn-sm nav-cta">{{ $g['header_cta_label'] }} <i class="fa-solid fa-arrow-right"></i></a>
        @endif
        <button class="burger" data-drawer-open aria-label="Open menu"><span></span></button>
    </div>
</header>

{{-- Mobile drawer --}}
<div class="drawer-backdrop" data-drawer-close></div>
<aside class="drawer" aria-label="Mobile menu">
    <div class="drawer-head">
        <a href="{{ route('site.home') }}" class="brand">@include('site.partials.logo')<div class="brand-text"><strong>{{ $s['short_name'] }}</strong></div></a>
        <button class="drawer-close" data-drawer-close aria-label="Close menu"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <ul class="m-nav">
        @foreach ($nav as [$key, $route, $subs])
            <li>
                <button class="m-link {{ request()->routeIs($route) ? 'active' : '' }}">{{ $label($key) }} <i class="fa-solid fa-chevron-down"></i></button>
                <div class="m-sub">
                    <a href="{{ route($route) }}"><strong>Go to {{ $label($key) }}</strong></a>
                    @foreach ($subs as [$subLabel, $anchor])
                        <a href="{{ route($route) }}#{{ $anchor }}">{{ $subLabel }}</a>
                    @endforeach
                </div>
            </li>
        @endforeach
    </ul>
    @if ($g['header_cta_label'])
        <div style="padding: 10px 20px 20px"><a href="{{ $site->link($g['header_cta_link']) }}" class="btn" style="width:100%;justify-content:center">{{ $g['header_cta_label'] }} <i class="fa-solid fa-arrow-right"></i></a></div>
    @endif
    <div class="drawer-foot">
        <p><i class="fa-solid fa-phone"></i> {{ $s['phone'] }}</p>
        <p><i class="fa-solid fa-envelope"></i> {{ $s['email'] }}</p>
        <p><i class="fa-solid fa-location-dot"></i> {{ $s['address'] }}</p>
    </div>
</aside>

{{-- Ticker --}}
@if ($site->on('global.ticker') && count($site('ticker') ?? []))
<div class="ticker">
    <div class="container">
        <div class="ticker-label"><i class="fa-solid fa-bell"></i> {{ $g['ticker_label'] }}</div>
        <div class="ticker-track"><div class="ticker-move">
            @foreach ($site('ticker') as $t)<span>{{ $t }}</span>@endforeach
        </div></div>
    </div>
</div>
@endif

<main>
    @yield('content')
</main>

{{-- Footer --}}
<footer class="footer @yield('footer_class')">
    <div class="container">
        <div class="footer-grid">
            <div>
                <a href="{{ route('site.home') }}" class="brand" style="margin-bottom:20px">@include('site.partials.logo')<div class="brand-text"><strong>{{ $s['short_name'] }}</strong><small>{{ $s['classes'] }}</small></div></a>
                <p>{{ $s['tagline'] }}. {{ $g['footer_about'] }}</p>
                @include('site.partials.social', ['withWhatsapp' => true, 'style' => 'margin-top:22px'])
            </div>
            <div>
                <h4>{{ $g['footer_links_title'] }}</h4>
                <ul class="f-links">
                    @foreach (array_slice($nav, 1, 5) as [$key, $route])
                        <li><a href="{{ route($route) }}"><i class="fa-solid fa-chevron-right"></i>{{ $label($key) }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <h4>{{ $g['footer_info_title'] }}</h4>
                <ul class="f-links">
                    @foreach (array_slice($nav, 6) as [$key, $route])
                        <li><a href="{{ route($route) }}"><i class="fa-solid fa-chevron-right"></i>{{ $label($key) }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <h4>{{ $g['footer_contact_title'] }}</h4>
                <ul class="f-contact">
                    <li><i class="fa-solid fa-location-dot"></i><span>{{ $s['address'] }}</span></li>
                    <li><i class="fa-solid fa-phone"></i><a href="tel:{{ $tel }}">{{ $s['phone'] }}</a></li>
                    <li><i class="fa-solid fa-envelope"></i><a href="mailto:{{ $s['email'] }}">{{ $s['email'] }}</a></li>
                    <li><i class="fa-regular fa-clock"></i><span>{{ $s['office_hours'] }}</span></li>
                </ul>
            </div>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container">
            <span>&copy; <span data-year>{{ date('Y') }}</span> {{ $s['short_name'] }}. {{ $g['copyright'] }}</span>
            <span><a href="{{ route('site.disclosure') }}">{{ $site('pages.disclosure.hero.title') }}</a> &nbsp;·&nbsp; <a href="{{ route('site.contact') }}">{{ $label('contact') }}</a></span>
        </div>
    </div>
</footer>

@if ($g['show_whatsapp'] || $g['show_call'])
<div class="float-actions">
    @if ($g['show_whatsapp'])<a href="{{ $site->link($wa) }}" class="fa-wa" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp"></i><span>{{ $g['whatsapp_label'] }}</span></a>@endif
    @if ($g['show_call'])<a href="tel:{{ $tel }}" class="fa-call" aria-label="Call school"><i class="fa-solid fa-phone"></i><span>{{ $g['call_label'] }}</span></a>@endif
</div>
@endif
<button class="to-top" aria-label="Back to top"><svg viewBox="0 0 54 54"><circle cx="27" cy="27" r="24"/></svg><i class="fa-solid fa-arrow-up"></i></button>

<div class="lightbox" role="dialog" aria-modal="true" aria-label="Media viewer">
    <button class="lb-btn lb-close" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
    <button class="lb-btn lb-prev" aria-label="Previous"><i class="fa-solid fa-chevron-left"></i></button>
    <button class="lb-btn lb-next" aria-label="Next"><i class="fa-solid fa-chevron-right"></i></button>
    <figure></figure>
</div>

<script src="{{ asset('site/js/site.js') }}?v={{ @filemtime(public_path('site/js/site.js')) }}" defer></script>
@stack('scripts')
</body>
</html>
