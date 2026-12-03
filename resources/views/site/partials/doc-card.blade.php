@php $has = !empty($doc['file']); @endphp
@if ($has)
    <a href="{{ $site->img($doc['file']) }}" target="_blank" rel="noopener" class="card doc-card">
@else
    <div class="card doc-card pending">
@endif
    <div class="d-icon"><i class="fa-solid fa-file-pdf"></i></div>
    <div>
        <h4>{{ $doc['title'] }}</h4>
        @if ($has)
            <span class="badge badge-ok">View PDF</span>
        @else
            <span class="badge badge-wait">Will be uploaded</span>
        @endif
    </div>
    <span class="d-act"><i class="fa-solid {{ $has ? 'fa-arrow-up-right-from-square' : 'fa-hourglass-half' }}"></i></span>
@if ($has)
    </a>
@else
    </div>
@endif
