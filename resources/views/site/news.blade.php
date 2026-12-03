@extends('site.layout')
@section('title', $site('pages.news.hero.title'))
@php
    use Illuminate\Support\Carbon;
    $P = $site('pages.news');
    $subnav = collect(['news', 'events', 'announcements', 'holidays', 'exams'])
        ->filter(fn ($k) => $site->on('news.' . $k))->mapWithKeys(fn ($k) => [$k => $P[$k]['eyebrow']])->all();
@endphp

@section('content')
@include('site.partials.page-hero', ['page' => 'news', 'subnav' => $subnav])

{{-- School News --}}
@if ($site->on('news.news'))
<section class="section" id="news">
    <div class="container">
        @include('site.partials.sec-head', ['h' => $P['news']])
        <div class="grid g-3">
            @foreach ($news as $k => $n)
                @php $d = Carbon::parse($n['date']); @endphp
                <article class="card img-card news-card" data-reveal="up" style="--d: {{ ($k % 3) * 0.1 }}s">
                    <div class="ic-img">
                        <div class="clip"><img src="{{ $site->img($n['image'] ?? '') }}" alt="{{ $n['title'] }}" loading="lazy"></div>
                        <div class="news-date"><strong>{{ $d->format('d') }}</strong><span>{{ $d->format('M') }}</span></div>
                    </div>
                    <div class="ic-body">
                        <div class="tag"><i class="fa-regular fa-calendar"></i> {{ $d->format('d M Y') }}</div>
                        <h3>{{ $n['title'] }}</h3>
                        <p style="margin:0">{{ $n['text'] }}</p>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- Events + Announcements --}}
@if ($site->on('news.events') || $site->on('news.announcements'))
<section class="section bg-soft">
    <div class="container split" style="align-items:start;gap:40px">
        @if ($site->on('news.events'))
        <div id="events" data-reveal="left">
            <div class="eyebrow">{{ $P['events']['eyebrow'] }}</div>
            <h2 class="sec-title" style="font-size:32px">{{ $site->title($P['events']['title']) }}</h2>
            <div class="event-list mt-2">
                @forelse ($events as $e)
                    @php $d = Carbon::parse($e['date']); @endphp
                    <div class="event-item">
                        <div class="ev-date"><strong>{{ $d->format('d') }}</strong><span>{{ $d->format('M') }}</span></div>
                        <div>
                            <h4>{{ $e['title'] }}</h4>
                            <small><span><i class="fa-regular fa-calendar"></i>{{ $d->format('l, d M Y') }}</span>@if (!empty($e['time']))<span><i class="fa-regular fa-clock"></i>{{ $e['time'] }}</span>@endif<span><i class="fa-solid fa-location-dot"></i>{{ $e['location'] }}</span></small>
                        </div>
                    </div>
                @empty
                    <p>{{ $P['events']['empty'] }}</p>
                @endforelse
            </div>
        </div>
        @endif
        @if ($site->on('news.announcements'))
        <div id="announcements" data-reveal="right">
            <div class="eyebrow">{{ $P['announcements']['eyebrow'] }}</div>
            <h2 class="sec-title" style="font-size:32px">{{ $site->title($P['announcements']['title']) }}</h2>
            <div class="notice-board mt-2">
                <div class="nb-head"><h3><i class="fa-solid fa-bullhorn"></i> {{ $P['announcements']['board_title'] }}</h3><span class="live">LIVE</span></div>
                <div class="nb-body">
                    <div class="nb-scroll">
                        @foreach (array_merge($announcements, $announcements) as $a)
                            @php $d = Carbon::parse($a['date']); @endphp
                            <div class="nb-item"><div class="nb-d"><strong>{{ $d->format('d') }}</strong><span>{{ $d->format('M') }}</span></div><p>{{ $a['title'] }}</p></div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>
</section>
@endif

{{-- Holidays + Exams --}}
@if ($site->on('news.holidays') || $site->on('news.exams'))
<section class="section">
    <div class="container grid g-2" style="gap:40px;align-items:start">
        @if ($site->on('news.holidays'))
        <div id="holidays" data-reveal="left">
            <div class="eyebrow">{{ $P['holidays']['eyebrow'] }}</div>
            <h2 class="sec-title" style="font-size:32px">{{ $site->title($P['holidays']['title']) }}</h2>
            <div class="notice-board mt-2">
                <div class="nb-head"><h3><i class="fa-solid fa-umbrella-beach"></i> {{ $P['holidays']['board_title'] }}</h3></div>
                <ul class="list-plain">
                    @foreach ($holidays as $h)
                        <li><span>{{ $h['title'] }}</span><span>{{ Carbon::parse($h['date'])->format('d M Y, D') }}</span></li>
                    @endforeach
                </ul>
            </div>
            @if ($P['holidays']['note'])<div class="note"><i class="fa-solid fa-circle-info"></i><div>{{ $P['holidays']['note'] }}</div></div>@endif
        </div>
        @endif
        @if ($site->on('news.exams'))
        <div id="exams" data-reveal="right">
            <div class="eyebrow">{{ $P['exams']['eyebrow'] }}</div>
            <h2 class="sec-title" style="font-size:32px">{{ $site->title($P['exams']['title']) }}</h2>
            <div class="notice-board mt-2">
                <div class="nb-head"><h3><i class="fa-solid fa-file-pen"></i> {{ $P['exams']['board_title'] }}</h3></div>
                <ul class="list-plain">
                    @foreach ($examNotices as $x)
                        <li><span>{{ $x['title'] }}</span><span>{{ Carbon::parse($x['date'])->format('d M') }}</span></li>
                    @endforeach
                </ul>
            </div>
        </div>
        @endif
    </div>
</section>
@endif

@include('site.partials.contact-cta')
@endsection
