@extends('site.layout')
@section('title', $site('pages.gallery.hero.title'))
@php
    $P = $site('pages.gallery');
    $items = $site('gallery') ?? [];
    $cats = ['all' => $P['photos']['all_label']] + collect($items)->pluck('cat')->filter()->unique()->mapWithKeys(fn ($c) => [$c => ucfirst($c)])->all();
@endphp

@section('content')
@include('site.partials.page-hero', ['page' => 'gallery', 'subnav' => array_filter(['photos' => $site->on('gallery.photos') ? $P['photos']['eyebrow'] : null, 'videos' => $site->on('gallery.videos') ? $P['videos']['eyebrow'] : null])])

@if ($site->on('gallery.photos'))
<section class="section" id="photos">
    <div class="container">
        @include('site.partials.sec-head', ['h' => $P['photos']])
        <div class="filters" data-filter-group="#full-gallery" data-reveal="up">
            @foreach ($cats as $key => $label)
                <button data-filter="{{ $key }}" class="{{ $key === 'all' ? 'active' : '' }}">{{ $label }}</button>
            @endforeach
        </div>
        @include('site.partials.gallery-grid', ['items' => $items, 'id' => 'full-gallery'])
    </div>
</section>
@endif

@if ($site->on('gallery.videos') && count($site('videos') ?? []))
<section class="section bg-soft" id="videos">
    <div class="container">
        @include('site.partials.sec-head', ['h' => $P['videos']])
        <div class="grid g-3">
            @foreach ($site('videos') as $k => $v)
                @php
                    // Accept a bare ID or any YouTube URL.
                    $yt = trim((string) ($v['youtube'] ?? ''));
                    if (preg_match('~(?:youtu\.be/|v=|embed/|shorts/)([\w-]{11})~', $yt, $m)) { $yt = $m[1]; }
                    $thumb = !empty($v['thumb']) ? $site->img($v['thumb']) : ($yt ? "https://img.youtube.com/vi/{$yt}/hqdefault.jpg" : '');
                @endphp
                <a href="#videos" class="video-card" data-lightbox="videos" data-youtube="{{ $yt }}" data-title="{{ $v['title'] }}" data-reveal="up" style="--d: {{ ($k % 3) * 0.1 }}s">
                    <img src="{{ $thumb }}" alt="{{ $v['title'] }}" loading="lazy">
                    <span class="play"><i class="fa-solid fa-play"></i></span>
                    <span class="v-title">{{ $v['title'] }}@if (!$yt)<br><small style="font-weight:400;opacity:.8">{{ $P['videos']['soon_label'] }}</small>@endif</span>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif
@endsection
@section('footer_class', 'after-soft')
