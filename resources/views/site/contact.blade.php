@extends('site.layout')
@section('title', $site('pages.contact.hero.title'))
@php
    $s = $site('school');
    $P = $site('pages.contact');
    $subnav = array_filter([
        'info' => $site->on('contact.info') ? 'Address & Phone' : null,
        'contact-form' => $site->on('contact.form') ? $P['form']['eyebrow'] : null,
        'map' => $site->on('contact.map') ? $P['map']['eyebrow'] : null,
        'enquiry' => $site->on('contact.enquiry') ? $P['enquiry']['eyebrow'] : null,
    ]);
@endphp

@section('content')
@include('site.partials.page-hero', ['page' => 'contact', 'subnav' => $subnav])

{{-- Info cards --}}
@if ($site->on('contact.info'))
<section class="section-sm" id="info">
    <div class="container grid g-4">
        <div class="card info-card" data-reveal="up">
            <div class="i-icon"><i class="fa-solid fa-location-dot"></i></div>
            <div><h3>{{ $P['info']['address_title'] }}</h3><p>{{ $s['address'] }}</p></div>
        </div>
        <div class="card info-card" data-reveal="up" style="--d:.08s">
            <div class="i-icon"><i class="fa-solid fa-phone"></i></div>
            <div><h3>{{ $P['info']['phone_title'] }}</h3><a href="tel:{{ $site->tel($s['phone']) }}">{{ $s['phone'] }}</a>@if ($s['phone_alt'])<a href="tel:{{ $site->tel($s['phone_alt']) }}">{{ $s['phone_alt'] }}</a>@endif</div>
        </div>
        <div class="card info-card" data-reveal="up" style="--d:.16s">
            <div class="i-icon"><i class="fa-solid fa-envelope"></i></div>
            <div><h3>{{ $P['info']['email_title'] }}</h3><a href="mailto:{{ $s['email'] }}">{{ $s['email'] }}</a>@if ($s['admission_email'])<a href="mailto:{{ $s['admission_email'] }}">{{ $s['admission_email'] }}</a>@endif</div>
        </div>
        <div class="card info-card" data-reveal="up" style="--d:.24s">
            <div class="i-icon"><i class="fa-regular fa-clock"></i></div>
            <div><h3>{{ $P['info']['hours_title'] }}</h3><p>{{ $s['office_hours'] }}</p>@if ($P['info']['closed_note'])<p>{{ $P['info']['closed_note'] }}</p>@endif</div>
        </div>
    </div>
</section>
@endif

{{-- Contact form --}}
@if ($site->on('contact.form'))
<section class="section bg-soft" id="contact-form">
    <div class="container split" style="align-items:start">
        <div data-reveal="left">
            <div class="eyebrow">{{ $P['form']['eyebrow'] }}</div>
            <h2 class="sec-title">{{ $site->title($P['form']['title']) }}</h2>
            <p class="lead">{{ $P['form']['text'] }}</p>
            @if ($P['form']['image'])
            <div class="about-media mt-4" style="padding:0">
                <div class="main" style="aspect-ratio:16/10"><img src="{{ $site->img($P['form']['image']) }}" alt="{{ $s['short_name'] }} campus" loading="lazy"></div>
            </div>
            @endif
            @include('site.partials.social', ['withWhatsapp' => true, 'style' => 'margin-top:32px;gap:12px'])
        </div>
        <div class="form-card" data-reveal="right">
            <h3>{{ $P['form']['form_title'] }}</h3>
            <p>Fields marked <span style="color:var(--coral)">*</span> are required.</p>
            @include('site.partials.enquiry-form', ['form' => 'contact', 'anchor' => 'contact-form'])
        </div>
    </div>
</section>
@endif

{{-- Map --}}
@if ($site->on('contact.map') && $s['map_embed'])
<section class="section" id="map">
    <div class="container">
        @include('site.partials.sec-head', ['h' => $P['map']])
        <div class="map-wrap" data-reveal="zoom">
            <iframe src="{{ $s['map_embed'] }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Map to {{ $s['short_name'] }}" allowfullscreen></iframe>
        </div>
    </div>
</section>
@endif

{{-- Admission enquiry --}}
@if ($site->on('contact.enquiry'))
<section class="section bg-cream" id="enquiry">
    <div class="container split" style="align-items:start">
        <div data-reveal="left">
            <div class="eyebrow">{{ $P['enquiry']['eyebrow'] }}</div>
            <h2 class="sec-title">{{ $site->title($P['enquiry']['title']) }}</h2>
            <p class="lead">{{ $P['enquiry']['text'] }}</p>
            <ul class="check-list mt-2">
                @foreach ($P['enquiry']['points'] as $pt)<li><i class="fa-solid fa-check"></i>{{ $pt }}</li>@endforeach
            </ul>
            @if ($P['enquiry']['btn_label'])<a href="{{ $site->link($P['enquiry']['btn_link']) }}" class="btn btn-navy mt-2">{{ $P['enquiry']['btn_label'] }} <i class="fa-solid fa-arrow-right"></i></a>@endif
        </div>
        <div class="form-card" data-reveal="right">
            <h3>{{ $P['enquiry']['form_title'] }}</h3>
            @include('site.partials.enquiry-form', ['form' => 'admission', 'anchor' => 'enquiry'])
        </div>
    </div>
</section>
@endif
@endsection
