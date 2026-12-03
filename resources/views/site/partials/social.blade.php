@php
    $links = $site('school.social') ?? [];
    $icons = ['facebook' => 'fa-facebook-f', 'instagram' => 'fa-instagram', 'youtube' => 'fa-youtube', 'twitter' => 'fa-x-twitter', 'linkedin' => 'fa-linkedin-in', 'whatsapp' => 'fa-whatsapp'];
@endphp
<div class="social" @isset($style) style="{{ $style }}" @endisset>
    @foreach ($icons as $key => $icon)
        @if (!empty($links[$key]) && ($key !== 'whatsapp' || !empty($withWhatsapp)))
            <a href="{{ $site->link($links[$key]) }}" aria-label="{{ ucfirst($key) }}" target="_blank" rel="noopener"><i class="fa-brands {{ $icon }}"></i></a>
        @endif
    @endforeach
</div>
