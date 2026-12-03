@extends('site.layout')
@section('title', $site('pages.student_life.hero.title'))
@php
    $P = $site('pages.student_life');
    $life = $site('student_life');
    // The last entry with slug "achievements" is shown in the achievements band, the rest as full sections.
    $detail = array_values(array_filter($life, fn ($l) => ($l['slug'] ?? '') !== 'achievements'));
    $subnav = collect($life)->mapWithKeys(fn ($l) => [$l['slug'] => $l['title']])->all();
@endphp

@section('content')
@include('site.partials.page-hero', ['page' => 'student_life', 'subnav' => $subnav])

{{-- Overview mosaic --}}
@if ($site->on('student_life.overview'))
<section class="section-sm">
    <div class="container">
        @include('site.partials.sec-head', ['h' => $P['overview']])
        <div class="grid g-3">
            @foreach ($life as $k => $l)
                <a href="#{{ $l['slug'] }}" class="card img-card" data-reveal="up" style="--d: {{ ($k % 3) * 0.1 }}s">
                    <div class="ic-img"><span class="ic-badge"><i class="fa-solid {{ $l['icon'] }}"></i></span><img src="{{ $site->img($l['image']) }}" alt="{{ $l['title'] }}" loading="lazy"></div>
                    <div class="ic-body"><h3>{{ $l['title'] }}</h3><p style="margin:0">{{ $l['text'] }}</p></div>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- Detailed sections --}}
@foreach ($detail as $k => $l)
    <section class="section {{ $k % 2 ? '' : 'bg-soft' }}" id="{{ $l['slug'] }}">
        <div class="container split {{ $k % 2 ? 'rev' : '' }}">
            <div class="about-media" data-reveal="{{ $k % 2 ? 'right' : 'left' }}">
                <span class="dots"></span>
                <div class="main"><img src="{{ str_replace('w=900', 'w=1300', $site->img($l['image'])) }}" alt="{{ $l['title'] }}" loading="lazy"></div>
                @php $second = $l['image2'] ?? ($site('gallery.' . (($k * 2 + 1) % max(1, count($site('gallery')))) . '.image')); @endphp
                @if ($second)<div class="sub"><img src="{{ $site->img($second) }}" alt="" loading="lazy"></div>@endif
            </div>
            <div data-reveal="{{ $k % 2 ? 'left' : 'right' }}">
                <div class="eyebrow">{{ $l['title'] }}</div>
                <h2 class="sec-title">{{ $l['title'] }}</h2>
                <p class="lead">{{ $l['text'] }}</p>
                <div class="chip-row mt-2">
                    @foreach ($l['tags'] ?? [] as $t)<span class="chip"><i class="fa-solid fa-star" style="color:var(--gold)"></i>{{ $t }}</span>@endforeach
                </div>
            </div>
        </div>
    </section>
@endforeach

{{-- Achievements --}}
@if ($site->on('student_life.achievements'))
<section class="section bg-navy" id="achievements" style="overflow:hidden">
    <span class="deco circle" style="right:-80px;top:-80px;opacity:.6"></span>
    <div class="container">
        <div class="sec-head text-center" data-reveal="up">
            <div class="eyebrow">{{ $P['achievements']['eyebrow'] }}</div>
            <h2 class="sec-title">{{ $site->title($P['achievements']['title']) }}</h2>
            <p class="lead">{{ $P['achievements']['text'] }}</p>
        </div>
        @if (count($site('achievements') ?? []))
            <div class="grid g-3">
                @foreach ($site('achievements') as $k => $a)
                    <div class="cta-card text-center" data-reveal="up" style="--d: {{ ($k % 3) * 0.1 }}s">
                        @if (!empty($a['photo']))
                            <img src="{{ $site->img($a['photo']) }}" alt="" style="width:88px;height:88px;border-radius:50%;object-fit:cover;margin:0 auto 18px;border:3px solid var(--gold)">
                        @else
                            <div style="width:72px;height:72px;border-radius:50%;background:var(--gold);color:var(--navy);display:grid;place-items:center;font-size:28px;margin:0 auto 18px"><i class="fa-solid {{ $a['icon'] }}"></i></div>
                        @endif
                        <h3>{{ $a['title'] }}</h3>
                        <p style="margin:0">{{ $a['meta'] }}</p>
                    </div>
                @endforeach
            </div>
        @endif
        @if ($P['achievements']['btn_label'])<div class="text-center mt-6" data-reveal="up"><a href="{{ $site->link($P['achievements']['btn_link']) }}" class="btn">{{ $P['achievements']['btn_label'] }} <i class="fa-solid fa-images"></i></a></div>@endif
    </div>
</section>
@endif

@include('site.partials.contact-cta')
@endsection
