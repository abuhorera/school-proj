{{-- Params: items (array), id (string), class (optional) --}}
<div class="gallery {{ $class ?? '' }}" id="{{ $id }}">
    @foreach ($items as $k => $g)
        @php $src = $site->img($g['image']); @endphp
        <a href="{{ str_replace('w=900', 'w=1600', $src) }}" class="g-item" data-cat="{{ $g['cat'] }}" data-lightbox="{{ $id }}" data-title="{{ $g['title'] }}" data-reveal="zoom" style="--d: {{ ($k % 4) * 0.08 }}s">
            <img src="{{ $src }}" alt="{{ $g['title'] }}" loading="lazy">
            <div class="g-cap"><div><small>{{ ucfirst($g['cat']) }}</small><strong>{{ $g['title'] }}</strong></div><i class="fa-solid fa-expand"></i></div>
        </a>
    @endforeach
</div>
