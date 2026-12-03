@php $s = $site('school'); $c = $site('contact_cta'); @endphp
@if ($site->on('global.contact_cta'))
<section class="section-sm" id="contact-cta">
    <div class="container">
        <div class="contact-cta" data-reveal="zoom">
            <div>
                <div class="eyebrow" style="color:var(--navy)">{{ $c['eyebrow'] }}</div>
                <h2>{{ $site->title($c['title']) }}</h2>
                <p>{{ $c['text'] }}</p>
                <div class="btn-group mt-2">
                    @if ($c['btn1_label'])<a href="{{ $site->link($c['btn1_link']) }}" class="btn btn-navy">{{ $c['btn1_label'] }} <i class="fa-solid fa-arrow-right"></i></a>@endif
                    @if ($c['btn2_label'])<a href="{{ $site->link($c['btn2_link']) }}" class="btn btn-outline">{{ $c['btn2_label'] }}</a>@endif
                </div>
            </div>
            <div class="cc-list">
                <a href="tel:{{ $site->tel($s['phone']) }}"><i class="fa-solid fa-phone"></i><div><small>Call us</small>{{ $s['phone'] }}</div></a>
                <a href="mailto:{{ $s['email'] }}"><i class="fa-solid fa-envelope"></i><div><small>Email us</small>{{ $s['email'] }}</div></a>
                <a href="{{ route('site.contact') }}#map"><i class="fa-solid fa-location-dot"></i><div><small>Visit us</small>{{ $c['visit_label'] }} · {{ $s['hours'] }}</div></a>
            </div>
        </div>
    </div>
</section>
<div style="height:40px"></div>
@endif
