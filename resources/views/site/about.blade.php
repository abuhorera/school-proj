@extends('site.layout')
@section('title', $site('pages.about.hero.title'))
@php
    $s = $site('school');
    $a = $site('about');
    $img = $site('images');
    $P = $site('pages.about');
    $sections = ['introduction' => 'intro', 'history' => 'history', 'vision' => 'vision', 'values' => 'values', 'principal' => 'principal', 'chairman' => 'chairman', 'faculty' => 'faculty'];
    $labels = ['introduction' => 'Introduction', 'history' => 'Our History', 'vision' => 'Vision & Mission', 'values' => 'Core Values', 'principal' => "Principal's Message", 'chairman' => "Chairman's Message", 'faculty' => 'Our Faculty'];
    $subnav = collect($labels)->filter(fn ($l, $id) => $site->on('about.' . $sections[$id]))->all();
@endphp

@section('content')
@include('site.partials.page-hero', ['page' => 'about', 'subnav' => $subnav])

{{-- School Introduction --}}
@if ($site->on('about.intro'))
<section class="section" id="introduction">
    <div class="container split">
        <div class="about-media" data-reveal="left">
            <span class="dots"></span>
            <div class="main"><img src="{{ $site->img($P['intro']['image']) }}" alt="Students learning" loading="lazy"></div>
            <div class="sub"><img src="{{ $site->img($P['intro']['image2']) }}" alt="" loading="lazy"></div>
            <div class="exp"><strong>{{ $P['intro']['badge_title'] }}</strong><span>{{ $P['intro']['badge_text'] }}</span></div>
        </div>
        <div data-reveal="right">
            <div class="eyebrow">{{ $P['intro']['eyebrow'] }}</div>
            <h2 class="sec-title">{{ $site->title($P['intro']['title']) }}</h2>
            <p class="lead">{{ $a['intro'] }}</p>
            <ul class="check-list two mt-2">
                @foreach ($P['intro']['points'] as $pt)<li><i class="fa-solid fa-check"></i>{{ $pt }}</li>@endforeach
            </ul>
            @if ($P['intro']['btn_label'])<a href="{{ $site->link($P['intro']['btn_link']) }}" class="btn btn-navy mt-2">{{ $P['intro']['btn_label'] }} <i class="fa-solid fa-arrow-right"></i></a>@endif
        </div>
    </div>
</section>
@endif

{{-- History --}}
@if ($site->on('about.history'))
<section class="section bg-soft" id="history">
    <div class="container">
        @include('site.partials.sec-head', ['h' => $P['history']])
        <div class="timeline">
            @foreach ($a['history'] as $k => $h)
                <div class="tl-item">
                    <div class="card tl-card" data-reveal="{{ $k % 2 ? 'right' : 'left' }}">
                        <span class="tl-year">{{ $h['year'] }}</span>
                        <h3>{{ $h['title'] }}</h3>
                        <p>{{ $h['text'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- Vision & Mission --}}
@if ($site->on('about.vision'))
<section class="section" id="vision">
    <div class="container">
        @include('site.partials.sec-head', ['h' => $P['vision']])
        <div class="grid g-2">
            <div class="vm-card vision" data-reveal="left">
                <i class="fa-solid fa-eye big-icon"></i>
                <div class="vm-icon"><i class="fa-solid fa-eye"></i></div>
                <h3>{{ $P['vision']['vision_title'] }}</h3>
                <p>{{ $a['vision'] }}</p>
            </div>
            <div class="vm-card mission" data-reveal="right">
                <i class="fa-solid fa-bullseye big-icon"></i>
                <div class="vm-icon"><i class="fa-solid fa-bullseye"></i></div>
                <h3>{{ $P['vision']['mission_title'] }}</h3>
                <ul class="check-list">
                    @foreach ($a['mission'] as $m)<li><i class="fa-solid fa-check"></i>{{ $m }}</li>@endforeach
                </ul>
            </div>
        </div>
    </div>
</section>
@endif

{{-- Core Values --}}
@if ($site->on('about.values'))
<section class="section bg-cream" id="values">
    <div class="container">
        @include('site.partials.sec-head', ['h' => $P['values']])
        <div class="grid g-3">
            @foreach ($a['values'] as $k => $v)
                <div class="card value-card" data-reveal="zoom" style="--d: {{ ($k % 3) * 0.1 }}s">
                    <div class="v-icon"><i class="fa-solid {{ $v['icon'] }}"></i></div>
                    <h3>{{ $v['title'] }}</h3>
                    <p>{{ $v['text'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- Principal & Chairman --}}
@foreach (['principal' => ['bg' => '', 'rev' => false], 'chairman' => ['bg' => 'bg-soft', 'rev' => true]] as $who => $opt)
    @if ($site->on('about.' . $who))
    <section class="section {{ $opt['bg'] }}" id="{{ $who }}">
        <div class="container message {{ $opt['rev'] ? 'rev' : '' }}">
            <div class="msg-photo" data-reveal="{{ $opt['rev'] ? 'right' : 'left' }}">
                <img src="{{ $site->img($img[$who]) }}" alt="{{ $a[$who]['title'] }}" loading="lazy">
                <div class="msg-name"><strong>{{ $a[$who]['name'] }}</strong><span>{{ $a[$who]['title'] }}</span></div>
            </div>
            <div class="msg-body" data-reveal="{{ $opt['rev'] ? 'left' : 'right' }}">
                <div class="eyebrow">{{ $P[$who]['eyebrow'] }}</div>
                <h2 class="sec-title">{{ $site->title($P[$who]['heading']) }}</h2>
                <i class="fa-solid fa-quote-left"></i>
                @foreach (preg_split("/\n\s*\n/", trim($a[$who]['message'])) as $para)
                    <p class="big">{{ $para }}</p>
                @endforeach
                <p><strong style="color:var(--navy);font-family:var(--head)">{{ $a[$who]['name'] }}</strong><br>{{ $a[$who]['title'] }}, {{ $s['short_name'] }}</p>
            </div>
        </div>
    </section>
    @endif
@endforeach

{{-- Faculty --}}
@if ($site->on('about.faculty'))
<section class="section" id="faculty">
    <div class="container">
        @include('site.partials.sec-head', ['h' => $P['faculty']])
        <div class="grid g-4">
            @foreach ($a['faculty'] as $k => $f)
                @php $init = collect(explode(' ', trim($f['name'], '[] ')))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode(''); @endphp
                <div class="card faculty-card" data-reveal="up" style="--d: {{ ($k % 4) * 0.08 }}s">
                    @if (!empty($f['photo']))
                        <img class="avatar" src="{{ $site->img($f['photo']) }}" alt="{{ $f['name'] }}" style="object-fit:cover">
                    @else
                        <div class="avatar">{{ strtoupper($init) }}</div>
                    @endif
                    <h3>{{ $f['name'] }}</h3>
                    <div class="role">{{ $f['role'] }}</div>
                    <small>{{ $f['qual'] }}</small>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

@include('site.partials.contact-cta')
@endsection
