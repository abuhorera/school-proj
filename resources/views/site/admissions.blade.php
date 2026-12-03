@extends('site.layout')
@section('title', $site('pages.admissions.hero.title'))
@php
    $s = $site('school');
    $ad = $site('admission');
    $P = $site('pages.admissions');
    $map = ['open' => 'open', 'procedure' => 'procedure', 'eligibility' => 'eligibility', 'documents' => 'documents', 'fees' => 'fees', 'apply' => 'apply', 'faq' => 'faq'];
    $labels = ['open' => 'Admission Open', 'procedure' => 'Procedure', 'eligibility' => 'Eligibility & Age', 'documents' => 'Documents', 'fees' => 'Fee Structure', 'apply' => 'Apply Now', 'faq' => 'FAQs'];
    $subnav = collect($labels)->filter(fn ($l, $id) => $site->on('admissions.' . $id))->all();
@endphp

@section('content')
@include('site.partials.page-hero', ['page' => 'admissions', 'subnav' => $subnav])

{{-- Admission Open --}}
@if ($site->on('admissions.open'))
<section class="section" id="open">
    <div class="container adm-open">
        <div data-reveal="left">
            @if ($P['open']['badge'])<div class="badge-open"><i class="fa-solid fa-bullhorn"></i> {{ $P['open']['badge'] }}</div>@endif
            <h2 class="sec-title">{{ $site->title($P['open']['title']) }}</h2>
            <p class="lead">{{ $P['open']['text'] }}</p>
            <div class="feature-mini">
                <div><i class="fa-solid fa-calendar-check"></i><strong>Session {{ $s['session'] }}</strong></div>
                <div><i class="fa-solid fa-children"></i><strong>{{ $s['classes'] }}</strong></div>
                <div><i class="fa-solid fa-clock"></i><strong>{{ $s['office_hours'] }}</strong></div>
                <div><i class="fa-solid fa-phone"></i><strong>{{ $s['phone'] }}</strong></div>
            </div>
            <div class="btn-group">
                @if ($P['open']['btn1_label'])<a href="#apply" class="btn btn-navy">{{ $P['open']['btn1_label'] }} <i class="fa-solid fa-arrow-right"></i></a>@endif
                @if ($P['open']['btn2_label'])<a href="tel:{{ $site->tel($s['phone']) }}" class="btn btn-outline"><i class="fa-solid fa-phone"></i> {{ $P['open']['btn2_label'] }}</a>@endif
            </div>
        </div>
        <div class="adm-img" data-reveal="right">
            <img src="{{ $site->img($P['open']['image']) }}" alt="Happy students" loading="lazy">
            @if ($P['open']['stamp'])<div class="stamp"><span>{!! nl2br(e(wordwrap($P['open']['stamp'], 12, "\n", true))) !!}</span></div>@endif
        </div>
    </div>
</section>
@endif

{{-- Procedure --}}
@if ($site->on('admissions.procedure'))
<section class="section bg-soft" id="procedure">
    <div class="container">
        @include('site.partials.sec-head', ['h' => $P['procedure']])
        <div class="process" style="grid-template-columns: repeat({{ max(1, min(5, count($ad['steps']))) }}, 1fr)">
            @foreach ($ad['steps'] as $k => $st)
                <div class="proc-step" data-reveal="up" style="--d: {{ $k * 0.12 }}s">
                    <div class="p-icon"><i class="fa-solid {{ $st['icon'] }}"></i><b>{{ $k + 1 }}</b></div>
                    <h3>{{ $st['title'] }}</h3>
                    <p>{{ $st['text'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- Eligibility + Documents --}}
@if ($site->on('admissions.eligibility') || $site->on('admissions.documents'))
<section class="section">
    <div class="container grid g-2" style="gap:56px;align-items:start">
        @if ($site->on('admissions.eligibility'))
        <div id="eligibility" data-reveal="left">
            <div class="eyebrow">{{ $P['eligibility']['eyebrow'] }}</div>
            <h2 class="sec-title" style="font-size:32px">{{ $site->title($P['eligibility']['title']) }}</h2>
            <div class="table-wrap mt-2">
                <table class="data-table">
                    <thead><tr><th>Class</th><th>Minimum Age</th></tr></thead>
                    <tbody>
                        @foreach ($ad['eligibility'] as $e)<tr><td>{{ $e['class'] }}</td><td>{{ $e['age'] }}</td></tr>@endforeach
                    </tbody>
                </table>
            </div>
            @if ($P['eligibility']['note'])<div class="note"><i class="fa-solid fa-circle-info"></i><div>{{ $P['eligibility']['note'] }}</div></div>@endif
        </div>
        @endif
        @if ($site->on('admissions.documents'))
        <div id="documents" data-reveal="right">
            <div class="eyebrow">{{ $P['documents']['eyebrow'] }}</div>
            <h2 class="sec-title" style="font-size:32px">{{ $site->title($P['documents']['title']) }}</h2>
            <ul class="doc-list mt-2">
                @foreach ($ad['documents'] as $d)<li><i class="fa-solid fa-file-lines"></i>{{ $d }}</li>@endforeach
            </ul>
        </div>
        @endif
    </div>
</section>
@endif

{{-- Fees --}}
@if ($site->on('admissions.fees'))
<section class="section bg-cream" id="fees">
    <div class="container" style="max-width:960px">
        @include('site.partials.sec-head', ['h' => $P['fees']])
        <div class="table-wrap" data-reveal="up">
            <table class="curr-table">
                <thead><tr><th>{{ $P['fees']['col_class'] }}</th><th>{{ $P['fees']['col_admission'] }}</th><th>{{ $P['fees']['col_monthly'] }}</th><th>{{ $P['fees']['col_annual'] }}</th></tr></thead>
                <tbody>
                    @foreach ($ad['fees'] as $f)
                        <tr><td><strong style="color:var(--navy)">{{ $f['class'] }}</strong></td><td>{{ $f['admission'] }}</td><td>{{ $f['monthly'] }}</td><td>{{ $f['annual'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($ad['fee_note'])<div class="note" data-reveal="up"><i class="fa-solid fa-circle-info"></i><div>{{ $ad['fee_note'] }}</div></div>@endif
    </div>
</section>
@endif

{{-- Apply --}}
@if ($site->on('admissions.apply'))
<section class="section" id="apply">
    <div class="container split" style="align-items:start">
        <div data-reveal="left">
            <div class="eyebrow">{{ $P['apply']['eyebrow'] }}</div>
            <h2 class="sec-title">{{ $site->title($P['apply']['title']) }}</h2>
            <p class="lead">{{ $P['apply']['text'] }}</p>
            <ul class="check-list mt-2">
                @foreach ($P['apply']['points'] as $pt)<li><i class="fa-solid fa-check"></i>{{ $pt }}</li>@endforeach
            </ul>
            <div class="card info-card mt-4">
                <div class="i-icon"><i class="fa-solid fa-headset"></i></div>
                <div><h3>{{ $P['apply']['helpdesk_title'] }}</h3><a href="tel:{{ $site->tel($s['phone']) }}">{{ $s['phone'] }}</a><a href="mailto:{{ $s['admission_email'] }}">{{ $s['admission_email'] }}</a></div>
            </div>
        </div>
        <div class="form-card" data-reveal="right">
            <h3>{{ $P['apply']['form_title'] }}</h3>
            <p>Fields marked <span style="color:var(--coral)">*</span> are required.</p>
            @include('site.partials.enquiry-form', ['form' => 'admission', 'anchor' => 'apply'])
        </div>
    </div>
</section>
@endif

{{-- FAQ --}}
@if ($site->on('admissions.faq') && count($site('faqs') ?? []))
<section class="section bg-soft" id="faq">
    <div class="container" style="max-width:860px">
        @include('site.partials.sec-head', ['h' => $P['faq']])
        <div class="accordion" data-reveal="up">
            @foreach ($site('faqs') as $k => $f)
                <div class="acc-item {{ $k === 0 ? 'open' : '' }}">
                    <button class="acc-btn" aria-expanded="{{ $k === 0 ? 'true' : 'false' }}">{{ $f['q'] }} <i class="fa-solid fa-plus"></i></button>
                    <div class="acc-body"><div>{{ $f['a'] }}</div></div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif
@endsection
@section('footer_class', 'after-soft')
