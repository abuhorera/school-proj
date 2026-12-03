@extends('site.layout')
@section('title', $site('pages.facilities.hero.title'))
@php
    $fac = $site('facilities');
    $P = $site('pages.facilities');
@endphp

@section('content')
@include('site.partials.page-hero', ['page' => 'facilities', 'subnav' => collect($fac)->mapWithKeys(fn ($f) => [$f['slug'] => $f['title']])->all()])

{{-- Overview icon grid --}}
@if ($site->on('facilities.overview'))
<section class="section-sm">
    <div class="container">
        @include('site.partials.sec-head', ['h' => $P['overview']])
        <div class="grid g-4">
            @foreach ($fac as $k => $f)
                <a href="#{{ $f['slug'] }}" class="card icon-box text-center" data-reveal="zoom" style="--d: {{ ($k % 4) * 0.08 }}s; padding:30px 20px">
                    <div class="ib-icon" style="margin:0 auto 16px"><i class="fa-solid {{ $f['icon'] }}"></i></div>
                    <h3 style="font-size:16.5px;margin:0">{{ $f['title'] }}</h3>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- Each facility --}}
@foreach ($fac as $k => $f)
    <section class="section {{ $k % 2 ? '' : 'bg-soft' }}" id="{{ $f['slug'] }}">
        <div class="container split {{ $k % 2 ? 'rev' : '' }}">
            <div class="about-media" data-reveal="{{ $k % 2 ? 'right' : 'left' }}" style="padding:0">
                <div class="main" style="aspect-ratio: 16/11"><img src="{{ str_replace('w=900', 'w=1300', $site->img($f['image'])) }}" alt="{{ $f['title'] }}" loading="lazy"></div>
                <div class="exp" style="left:auto;right:-14px;bottom:-20px;padding:16px 20px"><i class="fa-solid {{ $f['icon'] }}" style="font-size:30px"></i></div>
            </div>
            <div data-reveal="{{ $k % 2 ? 'left' : 'right' }}">
                <div class="eyebrow">{{ $P['overview']['item_label'] }} {{ str_pad($k + 1, 2, '0', STR_PAD_LEFT) }}</div>
                <h2 class="sec-title">{{ $f['title'] }}</h2>
                <p class="lead">{{ $f['text'] }}</p>
                @if (!empty($f['points']))
                <ul class="check-list two mt-2">
                    @foreach ($f['points'] as $x)<li><i class="fa-solid fa-check"></i>{{ $x }}</li>@endforeach
                </ul>
                @endif
            </div>
        </div>
    </section>
@endforeach

@include('site.partials.contact-cta')
@endsection
