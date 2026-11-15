@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', 'Alumni Events')

@section('content')
<style>
    .ae-date { width: 54px; text-align: center; border: 1px solid var(--tpl-border); border-radius: 10px; overflow: hidden; flex: none; background: #fff; }
    .ae-date-m { background: var(--tpl-primary); color: #fff; font-size: 11px; font-weight: 700; text-transform: uppercase; padding: 2px 0; }
    .ae-date-d { font-size: 20px; font-weight: 800; color: var(--tpl-text); line-height: 1.3; font-family: 'Plus Jakarta Sans', sans-serif; }
    .ae-title { display: flex; gap: 12px; align-items: center; text-decoration: none !important; }
    .ae-title b { color: var(--tpl-text); }
    .ae-title:hover b { color: var(--tpl-primary); }
    .ae-sub { font-size: 12px; color: var(--tpl-text-3); }

    .list-shell { background: #fff; border-radius: 12px; border: 1px solid var(--al-border); box-shadow: 0 4px 20px rgba(0, 0, 0, .04); padding: 18px 20px; }
    .ls-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 12px; }
    .ls-title-wrap { display: flex; align-items: baseline; gap: 10px; }
    .ls-title { font-family: 'Plus Jakarta Sans', sans-serif; font-size: 1.3rem; font-weight: 700; color: var(--al-navy); margin: 0; }
    .ls-count { font-size: 13px; color: var(--al-muted); font-weight: 600; }

    .ls-tabs { display: flex; gap: 8px; border-bottom: 1px solid var(--al-border); margin-bottom: 16px; overflow-x: auto; }
    .ls-tab { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-bottom: 2px solid transparent; font-size: 14px; font-weight: 600; color: var(--al-muted) !important; text-decoration: none !important; }
    .ls-tab.on { color: var(--al-navy) !important; border-bottom-color: var(--al-navy); }
    .ls-tab-n { background: #f1f5f9; color: var(--al-muted); border-radius: 999px; padding: 1px 7px; font-size: 11px; }
    .ls-tab.on .ls-tab-n { background: var(--al-navy); color: #fff; }

    .ls-toolbar { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px; align-items: center; }
    .ls-search { position: relative; flex: 1; min-width: 220px; }
    .ls-search i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--al-muted); font-size: 13px; }
    .ls-search input { width: 100%; border: 1px solid var(--al-border); border-radius: 8px; padding: 7px 12px 7px 32px; font-size: 13.5px; }
    .ls-apply { border: 0; border-radius: 8px; background: var(--al-navy); color: #fff; padding: 7px 16px; font-weight: 600; font-size: 13px; }

    .ls-fab {
        position: fixed; bottom: 20px; right: 20px; width: 50px; height: 50px; border-radius: 50%;
        background: var(--al-accent-grad); color: #fff; display: flex; align-items: center; justify-content: center;
        box-shadow: 0 4px 12px rgba(255, 140, 0, .4); z-index: 99; font-size: 20px; text-decoration: none !important;
    }
</style>

<div class="content-wrapper">
    @include('alumni._nav')

    <div class="content mt-3">
        <div class="container-fluid">
            @if(session('success'))
                <div class="al-flash al-flash-success">
                    <i class="fas fa-check-circle"></i> {{ session('success') }}
                </div>
            @endif

            <div class="list-shell">
                <div class="ls-header">
                    <div class="ls-title-wrap">
                        <h1 class="ls-title">Alumni Events</h1>
                        <span class="ls-count">{{ $tab === 'upcoming' ? $upcomingCount : ($tab === 'drafts' ? $draftsCount : ($tab === 'past' ? $pastCount : $cancelledCount)) }} total</span>
                    </div>
                    <div class="ls-header-actions">
                        <a class="btn btn-primary btn-sm shadow-sm ls-add d-none d-md-inline-block" href="{{ route('alumni.events.create') }}">
                            <i class="fas fa-plus-circle mr-1"></i> New event
                        </a>
                    </div>
                </div>

                <div class="ls-tabs">
                    <a class="ls-tab {{ $tab === 'upcoming' ? 'on' : '' }}" href="{{ route('alumni.events', ['tab' => 'upcoming']) }}">
                        Upcoming
                        <span class="ls-tab-n">{{ $upcomingCount }}</span>
                    </a>
                    <a class="ls-tab {{ $tab === 'drafts' ? 'on' : '' }}" href="{{ route('alumni.events', ['tab' => 'drafts']) }}">
                        Drafts
                        <span class="ls-tab-n">{{ $draftsCount }}</span>
                    </a>
                    <a class="ls-tab {{ $tab === 'past' ? 'on' : '' }}" href="{{ route('alumni.events', ['tab' => 'past']) }}">
                        Past
                        <span class="ls-tab-n">{{ $pastCount }}</span>
                    </a>
                    <a class="ls-tab {{ $tab === 'cancelled' ? 'on' : '' }}" href="{{ route('alumni.events', ['tab' => 'cancelled']) }}">
                        Cancelled
                        <span class="ls-tab-n">{{ $cancelledCount }}</span>
                    </a>
                </div>

                <form class="ls-toolbar" method="GET" action="{{ route('alumni.events') }}">
                    <input name="tab" type="hidden" value="{{ $tab }}"/>
                    <label class="ls-search mb-0">
                        <i class="fas fa-search"></i>
                        <input autocomplete="off" name="search" placeholder="Search events…" type="text" value="{{ request('search') }}"/>
                    </label>
                    <button class="ls-apply" type="submit">
                        <i class="fas fa-search d-md-none"></i><span class="d-none d-md-inline">Search</span>
                    </button>
                </form>

                <div class="d-none d-md-block">
                    <div class="table-responsive">
                        <table class="table table-hover tpl-table">
                            <thead>
                                <tr>
                                    <th>Event</th>
                                    <th>For</th>
                                    <th class="text-center">Going</th>
                                    <th class="text-center">Headcount</th>
                                    <th class="text-center">Maybe</th>
                                    <th>Status</th>
                                    <th class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($events as $ev)
                                    <tr>
                                        <td>
                                            <a class="ae-title" href="{{ route('alumni.events.show', $ev->id) }}">
                                                <div class="ae-date">
                                                    <div class="ae-date-m">{{ $ev->starts_at->format('M') }}</div>
                                                    <div class="ae-date-d">{{ $ev->starts_at->format('d') }}</div>
                                                </div>
                                                <div>
                                                    <b>{{ $ev->title }}</b>
                                                    <div class="ae-sub">
                                                        {{ $ev->starts_at->format('h:i A') }}
                                                        @if($ev->venue) · {{ $ev->venue }} @endif
                                                    </div>
                                                </div>
                                            </a>
                                        </td>
                                        <td>
                                            @if($ev->audience_batches)
                                                <span>Batch of {{ $ev->audience_batches }}</span>
                                            @else
                                                <span class="text-muted">All alumni</span>
                                            @endif
                                        </td>
                                        <td class="text-center font-weight-bold text-success">{{ $ev->going_count }}</td>
                                        <td class="text-center font-weight-bold">{{ $ev->headcount }}</td>
                                        <td class="text-center font-weight-bold text-warning">{{ $ev->maybe_count }}</td>
                                        <td>
                                            @if($ev->status === 'published')
                                                <span class="tpl-chip is-green">Published</span>
                                            @elseif($ev->status === 'draft')
                                                <span class="tpl-chip is-muted">Draft</span>
                                            @elseif($ev->status === 'completed')
                                                <span class="tpl-chip is-blue">Completed</span>
                                            @else
                                                <span class="tpl-chip is-red">Cancelled</span>
                                            @endif
                                        </td>
                                        <td class="text-right text-nowrap">
                                            <a class="tpl-icon-btn" href="{{ route('alumni.events.show', $ev->id) }}" title="View"><i class="fas fa-eye"></i></a>
                                            <a class="tpl-icon-btn" href="{{ route('alumni.events.edit', $ev->id) }}" title="Edit"><i class="fas fa-pen"></i></a>
                                            @if($ev->status === 'published')
                                                <a class="tpl-icon-btn text-primary" href="{{ route('alumni.events.desk', $ev->id) }}" title="Check-in Desk"><i class="fas fa-door-open"></i></a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7">
                                            <div class="tpl-empty">
                                                <div class="tpl-empty-ico"><i class="fas fa-glass-cheers"></i></div>
                                                <div class="tpl-empty-title">
                                                    {{ $tab === 'upcoming' ? 'No upcoming events' : ($tab === 'drafts' ? 'No draft events' : ($tab === 'past' ? 'No past events' : 'No cancelled events')) }}
                                                </div>
                                                <div class="tpl-empty-sub">Plan an alumni meet or a batch reunion, then share one link in your alumni WhatsApp groups.</div>
                                                <a class="btn tpl-btn-primary mt-3" href="{{ route('alumni.events.create') }}">
                                                    <i class="fas fa-plus mr-1"></i> New event
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="d-md-none">
                    @forelse($events as $ev)
                        <div class="card mb-2">
                            <div class="card-body py-2 px-3">
                                <a class="ae-title" href="{{ route('alumni.events.show', $ev->id) }}">
                                    <div class="ae-date">
                                        <div class="ae-date-m">{{ $ev->starts_at->format('M') }}</div>
                                        <div class="ae-date-d">{{ $ev->starts_at->format('d') }}</div>
                                    </div>
                                    <div>
                                        <b>{{ $ev->title }}</b>
                                        <div class="ae-sub">{{ $ev->starts_at->format('d M Y · h:i A') }}</div>
                                    </div>
                                </a>
                            </div>
                        </div>
                    @empty
                        <p class="text-center text-muted py-4 mb-0">Nothing here yet.</p>
                    @endforelse
                </div>

                <div class="mt-3">
                    {{ $events->links() }}
                </div>

                <a aria-label="New event" class="ls-fab d-md-none" href="{{ route('alumni.events.create') }}">
                    <i class="fas fa-plus"></i>
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

