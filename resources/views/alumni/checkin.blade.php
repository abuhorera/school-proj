@extends('layouts.app')

@section('title', 'Event Check-in — Alumni')

@section('content')
<style>
    .dk-row { display: flex; align-items: center; gap: 14px; padding: 14px 16px; border-bottom: 1px solid var(--tpl-divider); flex-wrap: wrap; }
    .dk-row:last-child { border-bottom: 0; }
    .dk-date { width: 54px; text-align: center; border: 1px solid var(--tpl-border); border-radius: 10px; overflow: hidden; flex: none; background: #fff; }
    .dk-date-m { background: var(--tpl-primary); color: #fff; font-size: 11px; font-weight: 700; text-transform: uppercase; padding: 2px 0; }
    .dk-date-d { font-size: 20px; font-weight: 800; line-height: 1.3; font-family: 'Plus Jakarta Sans', sans-serif; color: var(--tpl-text); }
    .dk-body { flex: 1; min-width: 180px; }
    .dk-today { background: #f0fdf4; border-left: 3px solid var(--tpl-green); }
</style>

<div class="content-wrapper">
    @include('alumni._nav')

    <div class="content mt-3">
        <div class="container-fluid">
            <div class="tpl-card">
                <div class="tpl-card-head">
                    <h5 class="tpl-card-title"><i class="fas fa-qrcode mr-1"></i> Event check-in</h5>
                    <span class="text-muted small">Open the desk on a phone at the entrance.</span>
                </div>

                @if($events->isEmpty())
                    <div class="tpl-empty">
                        <div class="tpl-empty-ico"><i class="fas fa-qrcode"></i></div>
                        <div class="tpl-empty-title">No events to check in</div>
                        <div class="tpl-empty-sub">Published alumni events from today onwards appear here.</div>
                        <a class="btn tpl-btn-primary mt-3" href="{{ route('alumni.events.create') }}">
                            <i class="fas fa-plus mr-1"></i> Create an event
                        </a>
                    </div>
                @else
                    <div>
                        @foreach($events as $ev)
                            @php
                                $isToday = $ev->starts_at->isToday();
                            @endphp
                            <div class="dk-row {{ $isToday ? 'dk-today' : '' }}">
                                <div class="dk-date">
                                    <div class="dk-date-m">{{ $ev->starts_at->format('M') }}</div>
                                    <div class="dk-date-d">{{ $ev->starts_at->format('d') }}</div>
                                </div>
                                <div class="dk-body">
                                    <div class="d-flex align-items-center gap-2">
                                        <b style="font-size: 15px; color: var(--al-navy);">{{ $ev->title }}</b>
                                        @if($isToday)
                                            <span class="tpl-chip is-green ml-2">Today</span>
                                        @endif
                                    </div>
                                    <div class="text-muted small mt-1">
                                        <i class="far fa-clock mr-1"></i> {{ $ev->starts_at->format('h:i A') }}
                                        @if($ev->venue) · <i class="fas fa-map-marker-alt mr-1 ml-1"></i> {{ $ev->venue }} @endif
                                        · <i class="fas fa-users mr-1 ml-1"></i> {{ $ev->arrived_count }} arrived / {{ $ev->headcount }} expected
                                    </div>
                                </div>
                                <div>
                                    <a class="btn tpl-btn-primary btn-sm" href="{{ route('alumni.events.desk', $ev->id) }}">
                                        <i class="fas fa-door-open mr-1"></i> Open desk
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

