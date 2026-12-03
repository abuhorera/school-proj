{{-- @include('site.partials.page-hero', ['page' => 'about', 'subnav' => [...]]) — content from pages.<page>.hero --}}
@php $hero = $site('pages.' . $page . '.hero') ?? []; @endphp
<section class="page-hero" style="background-image:url('{{ $site->img($hero['image'] ?? $site('images.page_hero')) }}')">
    <span class="bubble b1"></span><span class="bubble b2"></span>
    <div class="container">
        <div class="crumbs"><a href="{{ route('site.home') }}"><i class="fa-solid fa-house" style="font-size:12px;opacity:1"></i> {{ $site('nav.home') }}</a><i class="fa-solid fa-chevron-right"></i><span>{{ $hero['title'] ?? '' }}</span></div>
        <h1>{{ $hero['title'] ?? '' }}</h1>
        @if (!empty($hero['text']))<p>{{ $hero['text'] }}</p>@endif
    </div>
</section>
@isset($subnav)
<nav class="subnav" aria-label="On this page">
    <div class="container">
        @foreach ($subnav as $id => $label)<a href="#{{ $id }}">{{ $label }}</a>@endforeach
    </div>
</nav>
@endisset
