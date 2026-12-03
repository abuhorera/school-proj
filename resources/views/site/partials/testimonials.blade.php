@if ($site->on('home.testimonials') && count($site('testimonials') ?? []))
<section class="section bg-sky" id="testimonials">
    <span class="deco circle" style="left:-120px;top:40px"></span>
    <div class="container">
        @include('site.partials.sec-head', ['h' => $site('pages.home.testimonials')])
        <div class="testi" data-reveal="up">
            <div class="testi-track">
                @foreach ($site('testimonials') as $t)
                    <div class="testi-slide">
                        <div class="testi-card">
                            <div class="q"><i class="fa-solid fa-quote-left"></i></div>
                            <div class="stars">@for ($k = 0; $k < max(1, min(5, (int) ($t['rating'] ?? 5))); $k++)<i class="fa-solid fa-star"></i>@endfor</div>
                            <p>“{{ $t['text'] }}”</p>
                            <div class="who">
                                @if (!empty($t['photo']))
                                    <img class="avatar" src="{{ $site->img($t['photo']) }}" alt="" style="object-fit:cover">
                                @else
                                    <div class="avatar">{{ strtoupper(mb_substr(trim($t['name'], '[] '), 0, 1)) ?: 'P' }}</div>
                                @endif
                                <div><strong>{{ $t['name'] }}</strong><span>{{ $t['role'] }}</span></div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="testi-dots"></div>
        </div>
    </div>
</section>
@endif
