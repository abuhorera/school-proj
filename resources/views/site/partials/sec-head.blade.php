{{-- @include('site.partials.sec-head', ['h' => $site('pages.home.why'), 'center' => true]) --}}
<div class="sec-head {{ ($center ?? true) ? 'text-center' : '' }}" data-reveal="up">
    @if (!empty($h['eyebrow']))<div class="eyebrow">{{ $h['eyebrow'] }}</div>@endif
    <h2 class="sec-title">{{ $site->title($h['title'] ?? '') }}</h2>
    @if (!empty($h['text']))<p class="lead">{{ $h['text'] }}</p>@endif
</div>
