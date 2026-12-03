@extends('site.layout')
@section('title', $site('pages.academics.hero.title'))
@php
    $acad = $site('academics');
    $P = $site('pages.academics');
    $subnav = array_filter([
        'levels' => $site->on('academics.levels') ? $P['levels']['eyebrow'] : null,
        'methodology' => $site->on('academics.methodology') ? $P['methodology']['eyebrow'] : null,
        'curriculum' => $site->on('academics.curriculum') ? $P['curriculum']['eyebrow'] : null,
        'assessment' => $site->on('academics.assessment') ? $P['assessment']['eyebrow'] : null,
    ]);
@endphp

@section('content')
@include('site.partials.page-hero', ['page' => 'academics', 'subnav' => $subnav])

{{-- Levels as tabs --}}
@if ($site->on('academics.levels'))
<section class="section" id="levels">
    <div class="container" data-tabs>
        @include('site.partials.sec-head', ['h' => $P['levels']])
        <div class="tabs-nav" data-reveal="up" role="tablist">
            @foreach ($acad as $slug => $a)
                <button data-tab="{{ $slug }}" class="{{ $loop->first ? 'active' : '' }}" role="tab"><i class="fa-solid {{ $a['icon'] }}"></i> {{ $a['title'] }} Education</button>
            @endforeach
        </div>
        @foreach ($acad as $slug => $a)
            <div class="tab-pane {{ $loop->first ? 'active' : '' }}" id="{{ $slug }}" role="tabpanel">
                <div class="level-panel">
                    <div class="lp-img"><img src="{{ $site->img($P['levels']['image_' . $slug] ?? '') }}" alt="{{ $a['title'] }}" loading="lazy"></div>
                    <div>
                        <div class="chip-row">
                            <span class="chip"><i class="fa-solid fa-users"></i>{{ $a['classes'] }}</span>
                            <span class="chip"><i class="fa-solid fa-cake-candles"></i>Age {{ $a['age'] }}</span>
                        </div>
                        <h2 class="sec-title">{{ $a['title'] }} <span>Education</span></h2>
                        <p class="lead">{{ $a['text'] }}</p>
                        <ul class="check-list">
                            @foreach ($a['points'] as $p)<li><i class="fa-solid fa-check"></i>{{ $p }}</li>@endforeach
                        </ul>
                        @if ($P['levels']['btn_prefix'])<a href="{{ route('site.admissions') }}#apply" class="btn mt-2">{{ $P['levels']['btn_prefix'] }} {{ $a['title'] }} <i class="fa-solid fa-arrow-right"></i></a>@endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</section>

<section class="section-sm bg-cream">
    <div class="container grid g-3">
        @foreach ($acad as $slug => $a)
            <a href="#{{ $slug }}" class="acad-card c-{{ $a['color'] }}" data-reveal="up" style="--d: {{ $loop->index * 0.1 }}s" onclick="document.querySelector('[data-tab={{ $slug }}]').click()">
                <div class="ac-icon"><i class="fa-solid {{ $a['icon'] }}"></i></div>
                <div class="ac-meta"><span>{{ $a['classes'] }}</span></div>
                <h3>{{ $a['title'] }}</h3>
                <p style="margin:0">{{ $a['age'] }}</p>
            </a>
        @endforeach
    </div>
</section>
@endif

{{-- Methodology --}}
@if ($site->on('academics.methodology'))
<section class="section" id="methodology">
    <div class="container">
        @include('site.partials.sec-head', ['h' => $P['methodology']])
        <div class="grid g-3">
            @foreach ($site('methodology') as $k => $m)
                <div class="card icon-box" data-reveal="up" style="--d: {{ ($k % 3) * 0.1 }}s">
                    <span class="num">{{ str_pad($k + 1, 2, '0', STR_PAD_LEFT) }}</span>
                    <div class="ib-icon"><i class="fa-solid {{ $m['icon'] }}"></i></div>
                    <h3>{{ $m['title'] }}</h3>
                    <p>{{ $m['text'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- Curriculum --}}
@if ($site->on('academics.curriculum'))
<section class="section bg-soft" id="curriculum">
    <div class="container">
        @include('site.partials.sec-head', ['h' => $P['curriculum']])
        <div class="table-wrap" data-reveal="up">
            <table class="curr-table">
                <thead><tr><th>Learning Area</th><th>Pre-Primary</th><th>Primary (I – V)</th><th>Upper Primary (VI – VIII)</th></tr></thead>
                <tbody>
                    @foreach ($site('curriculum') as $c)
                        <tr><td><strong style="color:var(--navy)">{{ $c['area'] }}</strong></td><td>{{ $c['pre'] }}</td><td>{{ $c['pri'] }}</td><td>{{ $c['up'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>
@endif

{{-- Assessment --}}
@if ($site->on('academics.assessment'))
<section class="section" id="assessment">
    <div class="container">
        @include('site.partials.sec-head', ['h' => $P['assessment']])
        <div class="steps-h">
            @foreach ($site('assessment') as $k => $as)
                <div class="card step-h" data-reveal="up" style="--d: {{ $k * 0.1 }}s">
                    <h3>{{ $as['title'] }}</h3>
                    <p>{{ $as['text'] }}</p>
                </div>
            @endforeach
        </div>
        @if ($P['assessment']['note'])<div class="note" data-reveal="up"><i class="fa-solid fa-circle-info"></i><div>{{ $P['assessment']['note'] }}</div></div>@endif
    </div>
</section>
@endif

@include('site.partials.contact-cta')
@endsection
