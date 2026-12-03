@extends('site.layout')
@section('title', $site('nav.home'))
@php
    use Illuminate\Support\Carbon;
    $s = $site('school');
    $img = $site('images');
    $about = $site('about');
    $P = $site('pages.home');
@endphp

@section('content')

{{-- 1. HERO SLIDER --}}
@if ($site->on('home.hero') && count($site('hero') ?? []))
<section class="hero" aria-label="Highlights">
    @foreach ($site('hero') as $k => $h)
        <div class="slide {{ $k === 0 ? 'active' : '' }}">
            <div class="slide-bg" style="background-image:url('{{ $site->img($h['image']) }}')"></div>
            <div class="container slide-content">
                @if (!empty($h['eyebrow']))<div class="hero-eyebrow"><span class="dot"></span>{{ $h['eyebrow'] }}</div>@endif
                <h1>{{ $site->title($h['title']) }}</h1>
                @if (!empty($h['text']))<p>{{ $h['text'] }}</p>@endif
                <div class="btn-group">
                    @if (!empty($h['btn1_label']))<a href="{{ $site->link($h['btn1_link'] ?? '') }}" class="btn">{{ $h['btn1_label'] }} <i class="fa-solid fa-arrow-right"></i></a>@endif
                    @if (!empty($h['btn2_label']))<a href="{{ $site->link($h['btn2_link'] ?? '') }}" class="btn btn-ghost">{{ $h['btn2_label'] }}</a>@endif
                </div>
            </div>
        </div>
    @endforeach
    <svg class="hero-shape s1" viewBox="0 0 100 100"><path d="M50 5 61 38h35L68 59l11 34-29-21-29 21 11-34L4 38h35Z" fill="none" stroke="#f7a928" stroke-width="4" stroke-linejoin="round"/></svg>
    <svg class="hero-shape s2" viewBox="0 0 100 100"><circle cx="50" cy="50" r="40" fill="#ef5b4c" opacity=".7"/></svg>
    <div class="hero-dots"></div>
    <div class="hero-nav">
        <button data-hero-prev aria-label="Previous slide"><i class="fa-solid fa-arrow-left"></i></button>
        <button data-hero-next aria-label="Next slide"><i class="fa-solid fa-arrow-right"></i></button>
    </div>
    <div class="hero-progress"></div>
</section>
@endif

{{-- Stats --}}
@if ($site->on('home.stats') && count($site('stats') ?? []))
<div class="stats-wrap" @unless ($site->on('home.hero')) style="margin-top:40px" @endunless>
    <div class="container">
        <div class="stats" data-reveal="up" style="grid-template-columns: repeat({{ min(4, count($site('stats'))) }}, 1fr)">
            @foreach ($site('stats') as $st)
                <div class="stat">
                    <div class="stat-icon"><i class="fa-solid {{ $st['icon'] }}"></i></div>
                    <div>
                        @if (is_numeric($st['value']))
                            <strong><span data-count="{{ $st['value'] }}">0</span>{{ $st['suffix'] ?? '' }}</strong>
                        @else
                            <strong>{{ $st['value'] }}</strong>
                        @endif
                        <span>{{ $st['label'] }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endif

{{-- 2. WELCOME --}}
@if ($site->on('home.welcome'))
<section class="section" id="welcome">
    <div class="container">
        <div class="welcome" data-reveal="up">
            <div class="eyebrow">{{ $P['welcome']['eyebrow'] }}</div>
            <div class="quote-mark"><i class="fa-solid fa-quote-left"></i></div>
            <blockquote>{{ $P['welcome']['quote'] }}</blockquote>
            @if ($P['welcome']['show_signature'])
            <div class="sig">
                <img src="{{ $site->img($img['principal']) }}" alt="Principal">
                <div><strong>{{ $about['principal']['name'] }}</strong><span>{{ $about['principal']['title'] }}, {{ $s['short_name'] }}</span></div>
            </div>
            @endif
        </div>
    </div>
</section>
@endif

{{-- 3. ABOUT --}}
@if ($site->on('home.about'))
<section class="section bg-soft" id="about" style="overflow:hidden">
    <span class="deco circle" style="right:-100px;top:-60px"></span>
    <div class="container split">
        <div class="about-media" data-reveal="left">
            <span class="dots"></span>
            <div class="main"><img src="{{ $site->img($img['about']) }}" alt="{{ $s['short_name'] }} campus" loading="lazy"></div>
            <div class="sub"><img src="{{ $site->img($img['about2']) }}" alt="Students in class" loading="lazy"></div>
            <div class="exp"><strong>{{ $P['about']['badge_title'] }}</strong><span>{{ $P['about']['badge_text'] }}</span></div>
        </div>
        <div data-reveal="right">
            <div class="eyebrow">{{ $P['about']['eyebrow'] }}</div>
            <h2 class="sec-title">{{ $site->title($P['about']['title']) }}</h2>
            <p class="lead">{{ $about['intro'] }}</p>
            <div class="feature-mini">
                @foreach ($P['about']['features'] as $f)
                    <div><i class="fa-solid {{ $f['icon'] }}"></i><strong>{{ $f['label'] }}</strong></div>
                @endforeach
            </div>
            <div class="btn-group">
                @if ($P['about']['btn_label'])<a href="{{ $site->link($P['about']['btn_link']) }}" class="btn btn-navy">{{ $P['about']['btn_label'] }} <i class="fa-solid fa-arrow-right"></i></a>@endif
                @if ($P['about']['link_label'])<a href="{{ $site->link($P['about']['link_url']) }}" class="link-arrow" style="align-self:center">{{ $P['about']['link_label'] }} <i class="fa-solid fa-arrow-right"></i></a>@endif
            </div>
        </div>
    </div>
</section>
@endif

{{-- 4. WHY CHOOSE US --}}
@if ($site->on('home.why'))
<section class="section" id="why">
    <div class="container">
        @include('site.partials.sec-head', ['h' => $P['why']])
        <div class="grid g-3">
            @foreach ($site('why_choose') as $k => $w)
                <div class="card icon-box" data-reveal="up" style="--d: {{ ($k % 3) * 0.1 }}s">
                    <span class="num">{{ str_pad($k + 1, 2, '0', STR_PAD_LEFT) }}</span>
                    <div class="ib-icon"><i class="fa-solid {{ $w['icon'] }}"></i></div>
                    <h3>{{ $w['title'] }}</h3>
                    <p>{{ $w['text'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- 5. ACADEMICS OVERVIEW --}}
@if ($site->on('home.academics'))
<section class="section bg-cream" id="academics">
    <div class="container">
        @include('site.partials.sec-head', ['h' => $P['academics']])
        <div class="grid g-3">
            @foreach ($site('academics') as $slug => $a)
                <div class="acad-card c-{{ $a['color'] }}" data-reveal="up" style="--d: {{ $loop->index * 0.12 }}s">
                    <div class="ac-icon"><i class="fa-solid {{ $a['icon'] }}"></i></div>
                    <div class="ac-meta"><span>{{ $a['classes'] }}</span><span>{{ $a['age'] }}</span></div>
                    <h3>{{ $a['title'] }}</h3>
                    <p>{{ \Illuminate\Support\Str::limit($a['text'], 120) }}</p>
                    <a href="{{ route('site.academics') }}#{{ $slug }}" class="link-arrow">{{ $P['academics']['link_label'] }} <i class="fa-solid fa-arrow-right"></i></a>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- 6. FACILITIES PREVIEW --}}
@if ($site->on('home.facilities'))
<section class="section" id="facilities">
    <div class="container" data-hscroll>
        <div class="head-row">
            @include('site.partials.sec-head', ['h' => $P['facilities'], 'center' => false])
            <div class="slider-ctrl" data-reveal="up">
                <button data-prev aria-label="Previous"><i class="fa-solid fa-arrow-left"></i></button>
                <button data-next aria-label="Next"><i class="fa-solid fa-arrow-right"></i></button>
            </div>
        </div>
        <div class="hscroll">
            @foreach ($site('facilities') as $k => $f)
                <a href="{{ route('site.facilities') }}#{{ $f['slug'] }}" class="fac-tile" data-reveal="up" style="--d: {{ min($k, 3) * 0.1 }}s">
                    <img src="{{ $site->img($f['image']) }}" alt="{{ $f['title'] }}" loading="lazy">
                    <div class="ft-body">
                        <i class="fa-solid {{ $f['icon'] }} ico"></i>
                        <h3>{{ $f['title'] }}</h3>
                        <p>{{ $f['text'] }}</p>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- 7. ADMISSION CTA --}}
@if ($site->on('home.admission_cta'))
@php $c = $P['admission_cta']; @endphp
<section class="cta-band" style="background-image:url('{{ $site->img($img['admission']) }}')">
    <div class="container">
        <div data-reveal="left">
            @if ($c['badge'])<div class="badge-open"><i class="fa-solid fa-bullhorn"></i> {{ $c['badge'] }}</div>@endif
            <h2>{{ $site->title($c['title']) }}</h2>
            <p>{{ $c['text'] }}</p>
            <div class="btn-group mt-4">
                @if ($c['btn1_label'])<a href="{{ $site->link($c['btn1_link']) }}" class="btn">{{ $c['btn1_label'] }} <i class="fa-solid fa-arrow-right"></i></a>@endif
                @if ($c['btn2_label'])<a href="{{ $site->link($c['btn2_link']) }}" class="btn btn-ghost">{{ $c['btn2_label'] }}</a>@endif
            </div>
        </div>
        @if (count($c['points']))
        <div class="cta-card" data-reveal="right">
            <h3>{{ $c['card_title'] }}</h3>
            <ul>
                @foreach ($c['points'] as $pt)<li><i class="fa-solid fa-circle-check"></i> {{ $pt }}</li>@endforeach
            </ul>
        </div>
        @endif
    </div>
</section>
@endif

{{-- 8. NEWS & EVENTS --}}
@if ($site->on('home.news'))
<section class="section" id="news">
    <div class="container">
        <div class="head-row">
            @include('site.partials.sec-head', ['h' => $P['news'], 'center' => false])
            <a href="{{ route('site.news') }}" class="btn btn-outline" data-reveal="up">{{ $P['news']['btn_label'] }} <i class="fa-solid fa-arrow-right"></i></a>
        </div>
        <div class="split" style="grid-template-columns: 1.6fr 1fr; gap: 40px; align-items: start">
            <div class="grid g-2">
                @foreach (array_slice($news, 0, max(1, (int) $P['news']['count'])) as $k => $n)
                    @php $d = Carbon::parse($n['date']); @endphp
                    <article class="card img-card news-card" data-reveal="up" style="--d: {{ ($k % 2) * 0.12 }}s">
                        <div class="ic-img">
                            <div class="clip"><img src="{{ $site->img($n['image'] ?? '') }}" alt="{{ $n['title'] }}" loading="lazy"></div>
                            <div class="news-date"><strong>{{ $d->format('d') }}</strong><span>{{ $d->format('M') }}</span></div>
                        </div>
                        <div class="ic-body">
                            <div class="tag"><i class="fa-solid fa-newspaper"></i> {{ $site('pages.news.news.eyebrow') }}</div>
                            <h3>{{ $n['title'] }}</h3>
                            <p>{{ $n['text'] }}</p>
                            <a href="{{ route('site.news') }}#news" class="link-arrow">Read more <i class="fa-solid fa-arrow-right"></i></a>
                        </div>
                    </article>
                @endforeach
            </div>
            <div data-reveal="right">
                <h3 style="font-size:20px;display:flex;gap:10px;align-items:center"><i class="fa-regular fa-calendar" style="color:var(--coral)"></i> {{ $P['news']['events_title'] }}</h3>
                <div class="event-list">
                    @foreach ($events as $e)
                        @php $d = Carbon::parse($e['date']); @endphp
                        <div class="event-item">
                            <div class="ev-date"><strong>{{ $d->format('d') }}</strong><span>{{ $d->format('M') }}</span></div>
                            <div>
                                <h4>{{ $e['title'] }}</h4>
                                <small>@if (!empty($e['time']))<span><i class="fa-regular fa-clock"></i>{{ $e['time'] }}</span>@endif<span><i class="fa-solid fa-location-dot"></i>{{ $e['location'] }}</span></small>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>
@endif

{{-- 9. TESTIMONIALS --}}
@include('site.partials.testimonials')

{{-- 10. PHOTO GALLERY --}}
@if ($site->on('home.gallery'))
<section class="section" id="gallery">
    <div class="container">
        @include('site.partials.sec-head', ['h' => $P['gallery']])
        @include('site.partials.gallery-grid', ['items' => array_slice($site('gallery'), 0, max(1, (int) $P['gallery']['count'])), 'id' => 'home-gallery', 'class' => 'g-home'])
        <div class="text-center mt-4" data-reveal="up"><a href="{{ route('site.gallery') }}" class="btn btn-navy">{{ $P['gallery']['btn_label'] }} <i class="fa-solid fa-images"></i></a></div>
    </div>
</section>
@endif

{{-- 11. CONTACT CTA --}}
@include('site.partials.contact-cta')
@endsection
