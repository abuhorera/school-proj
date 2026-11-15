@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', $event->title . ' — Alumni Events')

@section('content')
<style>
    .ae-hero { display: flex; gap: 18px; align-items: stretch; flex-wrap: wrap; }
    .ae-hero-cover { width: 220px; min-height: 120px; border-radius: 12px; object-fit: cover; background: var(--tpl-grad); flex: none; display: grid; place-items: center; color: #fff; font-size: 38px; }
    @media (max-width: 575px) { .ae-hero-cover { width: 100%; } }
    .ae-hero-body { flex: 1; min-width: 240px; }
    .ae-hero-title { font-size: 1.45rem; font-weight: 800; color: var(--tpl-text); margin: 4px 0; font-family: 'Plus Jakarta Sans', sans-serif; }
    .ae-meta { color: var(--tpl-text-2); font-size: 14px; line-height: 1.8; }
    .ae-meta i { width: 18px; color: var(--tpl-primary); }
    .ae-actions { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; }
    .ae-actions form { margin: 0; }
    .ae-tabs { display: flex; gap: 4px; border-bottom: 1px solid var(--tpl-border); margin: 4px 0 16px; }
    .ae-tabs a { padding: 9px 14px; font-weight: 600; font-size: 14px; color: var(--tpl-text-3); border-bottom: 2px solid transparent; text-decoration: none !important; }
    .ae-tabs a.on { color: var(--tpl-primary); border-bottom-color: var(--tpl-primary); }
    .ae-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 150px), 1fr)); gap: 12px; margin-bottom: 16px; }
    .ae-stat { background: #fff; border: 1px solid var(--tpl-border); border-radius: var(--tpl-radius); padding: 14px 16px; border-top: 3px solid var(--acc); }
    .ae-stat-n { font-size: 26px; font-weight: 800; color: var(--tpl-text); line-height: 1; font-family: 'Plus Jakarta Sans', sans-serif; }
    .ae-stat-l { font-size: 12px; color: var(--tpl-text-3); margin-top: 6px; }
    .ae-share { display: flex; gap: 8px; flex-wrap: wrap; }
    .ae-share input { flex: 1; min-width: 220px; font-family: monospace; font-size: 13px; }
    .ae-wa { background: #25d366; border-color: #25d366; color: #fff !important; font-weight: 600; border-radius: 8px; }
    .ae-wa:hover { filter: brightness(.95); }
    .ae-pills { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; }
    .ae-pills a { border: 1px solid var(--tpl-border); border-radius: 999px; padding: 4px 12px; font-size: 13px; color: var(--tpl-text-2); background: #fff; text-decoration: none !important; }
    .ae-pills a.on { background: var(--tpl-primary); border-color: var(--tpl-primary); color: #fff; font-weight: 600; }
    .ae-sub { font-size: 12px; color: var(--tpl-text-3); }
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

            {{-- Top Hero Card --}}
            <div class="tpl-card">
                <div class="tpl-card-body">
                    <div class="ae-hero">
                        @if($event->cover_image)
                            <img src="{{ asset('storage/' . $event->cover_image) }}" class="ae-hero-cover" alt="">
                        @else
                            <div class="ae-hero-cover"><i class="fas fa-glass-cheers"></i></div>
                        @endif
                        <div class="ae-hero-body">
                            <div>
                                @if($event->status === 'published')
                                    <span class="tpl-chip is-green">Published</span>
                                @elseif($event->status === 'draft')
                                    <span class="tpl-chip is-muted">Draft</span>
                                @elseif($event->status === 'completed')
                                    <span class="tpl-chip is-blue">Completed</span>
                                @else
                                    <span class="tpl-chip is-red">Cancelled</span>
                                @endif
                                <span class="tpl-chip is-muted">{{ ucfirst(str_replace('_', ' ', $event->type)) }}</span>
                            </div>

                            <h2 class="ae-hero-title">{{ $event->title }}</h2>

                            <div class="ae-meta">
                                <div><i class="far fa-calendar-alt"></i> {{ $event->starts_at->format('l, d M Y · h:i A') }} @if($event->ends_at) – {{ $event->ends_at->format('h:i A') }} @endif</div>
                                @if($event->venue)
                                    <div><i class="fas fa-map-marker-alt"></i> {{ $event->venue }}</div>
                                @endif
                                <div><i class="fas fa-user-graduate"></i> {{ $event->audience_batches ? 'Batch of ' . $event->audience_batches : 'All batches' }} · up to {{ $event->capacity ? $event->capacity . ' people' : 'unlimited' }}</div>
                                @if($event->rsvp_deadline)
                                    <div><i class="fas fa-hourglass-half"></i> Replies close {{ $event->rsvp_deadline->format('d M Y') }}</div>
                                @endif
                            </div>

                            <div class="ae-actions">
                                <a class="btn tpl-btn-ghost btn-sm" href="{{ route('alumni.events.edit', $event->id) }}"><i class="fas fa-pen mr-1"></i> Edit</a>
                                @if($event->status === 'published')
                                    <a class="btn tpl-btn-primary btn-sm" href="{{ route('alumni.events.desk', $event->id) }}"><i class="fas fa-door-open mr-1"></i> Check-in desk</a>
                                    <a class="btn tpl-btn-ghost btn-sm" href="{{ route('alumni.public_event', $event->public_token) }}" target="_blank"><i class="fas fa-external-link-alt mr-1"></i> Public page</a>
                                    <a class="btn tpl-btn-ghost btn-sm" href="{{ route('alumni.events.poster', $event->id) }}" target="_blank"><i class="fas fa-qrcode mr-1"></i> Poster</a>
                                    <a class="btn tpl-btn-ghost btn-sm" href="{{ route('alumni.events.export', $event->id) }}"><i class="fas fa-file-csv mr-1"></i> Export CSV</a>
                                    <form action="{{ route('alumni.events.complete', $event->id) }}" method="POST" onsubmit="return confirm('Mark this event as completed? Replies will close.');">
                                        @csrf
                                        <button class="btn tpl-btn-ghost btn-sm"><i class="fas fa-flag-checkered mr-1"></i> Mark completed</button>
                                    </form>
                                    <form action="{{ route('alumni.events.cancel', $event->id) }}" method="POST" onsubmit="return confirm('Cancel this event?');">
                                        @csrf
                                        <button class="btn tpl-btn-ghost btn-sm text-danger"><i class="fas fa-ban mr-1"></i> Cancel event</button>
                                    </form>
                                @elseif($event->status === 'draft')
                                    <form action="{{ route('alumni.events.publish', $event->id) }}" method="POST">
                                        @csrf
                                        <button class="btn tpl-btn-primary btn-sm"><i class="fas fa-paper-plane mr-1"></i> Publish event</button>
                                    </form>
                                    <form action="{{ route('alumni.events.destroy', $event->id) }}" method="POST" onsubmit="return confirm('Delete this event?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn tpl-btn-ghost btn-sm text-danger"><i class="fas fa-trash mr-1"></i> Delete</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Sub-navigation --}}
            <nav class="ae-tabs">
                <a class="{{ $tab === 'overview' ? 'on' : '' }}" href="{{ route('alumni.events.show', ['id' => $event->id, 'tab' => 'overview']) }}">Overview</a>
                <a class="{{ $tab === 'responses' ? 'on' : '' }}" href="{{ route('alumni.events.show', ['id' => $event->id, 'tab' => 'responses']) }}">Responses ({{ $event->rsvps()->count() }})</a>
            </nav>

            @if($tab === 'overview')
                {{-- Invite Card --}}
                <div class="tpl-card">
                    <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-share-alt mr-1"></i> Invite alumni — free</h5></div>
                    <div class="tpl-card-body">
                        <p class="small text-muted mb-2">Paste this link in your alumni WhatsApp groups, on social media, or print the poster. No login is needed to reply.</p>
                        @php $publicLink = route('alumni.public_event', $event->public_token); @endphp
                        <div class="ae-share">
                            <input class="form-control" id="ae-link" readonly="" type="text" value="{{ $publicLink }}"/>
                            <button class="btn tpl-btn-ghost" id="ae-copy" onclick="copyLink()" type="button"><i class="far fa-copy mr-1"></i> Copy</button>
                            <a class="btn ae-wa" href="https://wa.me/?text={{ urlencode('You\'re invited: ' . $event->title . "\n" . $event->starts_at->format('D, d M Y · h:i A') . "\n" . ($event->venue ?? '') . "\n\nReply here: " . $publicLink) }}" rel="noopener" target="_blank">
                                <i class="fab fa-whatsapp mr-1"></i> WhatsApp
                            </a>
                            <a class="btn tpl-btn-ghost" href="{{ route('alumni.events.poster', $event->id) }}" target="_blank"><i class="fas fa-qrcode mr-1"></i> Poster</a>
                        </div>
                    </div>
                </div>

                {{-- 5 Stat Tiles --}}
                <div class="ae-stats">
                    <div class="ae-stat" style="--acc: var(--tpl-green);"><div class="ae-stat-n">{{ $goingCount }}</div><div class="ae-stat-l">Going</div></div>
                    <div class="ae-stat" style="--acc: var(--tpl-primary);">
                        <div class="ae-stat-n">{{ $headcount }}</div>
                        <div class="ae-stat-l">Headcount · {{ $placesLeft }} places left</div>
                    </div>
                    <div class="ae-stat" style="--acc: var(--tpl-amber);"><div class="ae-stat-n">{{ $maybeCount }}</div><div class="ae-stat-l">Maybe</div></div>
                    <div class="ae-stat" style="--acc: var(--tpl-red);"><div class="ae-stat-n">{{ $declinedCount }}</div><div class="ae-stat-l">Not going</div></div>
                    <div class="ae-stat" style="--acc: var(--tpl-violet);"><div class="ae-stat-n">{{ $waitlistedCount }}</div><div class="ae-stat-l">Waitlisted</div></div>
                </div>

                <div class="row">
                    <div class="col-lg-5">
                        <div class="tpl-card">
                            <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-layer-group mr-1"></i> Going, by batch</h5></div>
                            <div class="table-responsive">
                                <table class="table tpl-table mb-0">
                                    <thead><tr><th>Batch</th><th class="text-right">People</th></tr></thead>
                                    <tbody>
                                        @forelse($batchBreakdown as $bb)
                                            <tr>
                                                <td><b>Batch of {{ $bb->batch_year }}</b></td>
                                                <td class="text-right font-weight-bold">{{ $bb->people }}</td>
                                            </tr>
                                        @empty
                                            <tr><td class="text-center text-muted py-3" colspan="2">No one is going yet.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <div class="tpl-card">
                            <div class="tpl-card-head"><h5 class="tpl-card-title"><i class="fas fa-info-circle mr-1"></i> Details</h5></div>
                            <div class="tpl-card-body">
                                @if($event->description)
                                    <p style="white-space: pre-line">{{ $event->description }}</p>
                                @endif
                                <p class="mb-1"><b>Contribution:</b> {{ $event->contribution_note ?? 'Free' }}</p>
                                <p class="mb-1"><b>Guests:</b> up to {{ $event->max_guests }} per person</p>
                                <p class="mb-0"><b>School website &amp; calendar:</b> {{ $event->show_on_website ? 'shown' : 'hidden' }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                {{-- Responses Tab --}}
                <div class="d-flex flex-wrap align-items-center justify-content-between mb-3" style="gap:10px">
                    <div class="ae-pills mb-0">
                        <a class="{{ !request('response') ? 'on' : '' }}" href="{{ route('alumni.events.show', ['id' => $event->id, 'tab' => 'responses']) }}">All</a>
                        <a class="{{ request('response') == 'going' ? 'on' : '' }}" href="{{ route('alumni.events.show', ['id' => $event->id, 'tab' => 'responses', 'response' => 'going']) }}">Going</a>
                        <a class="{{ request('response') == 'maybe' ? 'on' : '' }}" href="{{ route('alumni.events.show', ['id' => $event->id, 'tab' => 'responses', 'response' => 'maybe']) }}">Maybe</a>
                        <a class="{{ request('response') == 'declined' ? 'on' : '' }}" href="{{ route('alumni.events.show', ['id' => $event->id, 'tab' => 'responses', 'response' => 'declined']) }}">Not going</a>
                        <a class="{{ request('response') == 'waitlisted' ? 'on' : '' }}" href="{{ route('alumni.events.show', ['id' => $event->id, 'tab' => 'responses', 'response' => 'waitlisted']) }}">Waitlisted</a>
                        <a class="{{ request('response') == 'arrived' ? 'on' : '' }}" href="{{ route('alumni.events.show', ['id' => $event->id, 'tab' => 'responses', 'response' => 'arrived']) }}">Arrived</a>
                        <a class="{{ request('response') == 'not_arrived' ? 'on' : '' }}" href="{{ route('alumni.events.show', ['id' => $event->id, 'tab' => 'responses', 'response' => 'not_arrived']) }}">Going, not arrived</a>
                    </div>
                    <form class="d-flex" method="GET" style="gap:6px">
                        <input name="tab" type="hidden" value="responses"/>
                        <input class="form-control form-control-sm" name="search" placeholder="Name, phone or email" type="text" value="{{ request('search') }}"/>
                        <button class="btn tpl-btn-ghost btn-sm">Search</button>
                    </form>
                </div>

                <details class="tpl-card mb-3">
                    <summary class="tpl-card-head" style="cursor:pointer">
                        <h5 class="tpl-card-title d-inline"><i class="fas fa-plus-circle mr-1"></i> Add a response <span class="ae-sub">(someone who replied by phone)</span></h5>
                    </summary>
                    <div class="tpl-card-body">
                        <form action="{{ route('alumni.events.rsvps.store', $event->id) }}" autocomplete="off" method="POST">
                            @csrf
                            <div class="form-row">
                                <div class="form-group col-md-4">
                                    <label>Name <span class="text-danger">*</span></label>
                                    <input class="form-control" maxlength="120" name="name" required="" type="text"/>
                                </div>
                                <div class="form-group col-md-4">
                                    <label>Mobile</label>
                                    <input class="form-control" inputmode="tel" maxlength="20" name="phone" type="text"/>
                                    <small class="text-muted">Used to match the alumni register.</small>
                                </div>
                                <div class="form-group col-md-4">
                                    <label>Email</label>
                                    <input class="form-control" maxlength="255" name="email" type="email"/>
                                </div>
                                <div class="form-group col-md-3">
                                    <label>Batch year</label>
                                    <input class="form-control" max="2035" min="1900" name="batch_year" type="number"/>
                                </div>
                                <div class="form-group col-md-3">
                                    <label>Response <span class="text-danger">*</span></label>
                                    <select class="form-control" name="response">
                                        <option value="going">Going</option>
                                        <option value="maybe">Maybe</option>
                                        <option value="declined">Not going</option>
                                    </select>
                                </div>
                                <div class="form-group col-md-2">
                                    <label>Guests</label>
                                    <input class="form-control" max="{{ $event->max_guests }}" min="0" name="guests" type="number" value="0"/>
                                </div>
                                <div class="form-group col-md-4">
                                    <label>Note</label>
                                    <input class="form-control" maxlength="500" name="note" type="text"/>
                                </div>
                            </div>
                            <button class="btn tpl-btn-primary" type="submit"><i class="fas fa-save mr-1"></i> Add response</button>
                        </form>
                    </div>
                </details>

                <div class="tpl-card">
                    <div class="table-responsive">
                        <table class="table table-hover tpl-table mb-0">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Contact</th>
                                    <th>Batch</th>
                                    <th>Response</th>
                                    <th class="text-center">Guests</th>
                                    <th>From</th>
                                    <th>Pass Code</th>
                                    <th class="text-right">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($rsvps as $r)
                                    <tr>
                                        <td><b>{{ $r->name }}</b></td>
                                        <td>
                                            <div>{{ $r->phone ?? '—' }}</div>
                                            <div class="small text-muted">{{ $r->email }}</div>
                                        </td>
                                        <td>{{ $r->batch_year ?? '—' }}</td>
                                        <td>
                                            @if($r->response === 'going')
                                                <span class="tpl-chip is-green">Going</span>
                                            @elseif($r->response === 'maybe')
                                                <span class="tpl-chip is-amber">Maybe</span>
                                            @elseif($r->response === 'declined')
                                                <span class="tpl-chip is-red">Not going</span>
                                            @elseif($r->response === 'walk_in')
                                                <span class="tpl-chip is-blue">Walk-in</span>
                                            @else
                                                <span class="tpl-chip is-muted">{{ ucfirst($r->response) }}</span>
                                            @endif
                                        </td>
                                        <td class="text-center font-weight-bold">{{ $r->guests }}</td>
                                        <td><span class="small text-muted">{{ ucfirst($r->source) }}</span></td>
                                        <td><code>{{ $r->pass_code }}</code></td>
                                        <td class="text-right">
                                            @if($r->checked_in_at)
                                                <span class="tpl-chip is-green"><i class="fas fa-check mr-1"></i> Arrived {{ $r->checked_in_at->format('h:i A') }}</span>
                                            @else
                                                <span class="text-muted small">Not arrived</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">
                                            No responses recorded yet. Share the link from the Overview tab.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-3">
                    {{ $rsvps->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

<script>
function copyLink() {
    var copyText = document.getElementById("ae-link");
    copyText.select();
    copyText.setSelectionRange(0, 99999);
    navigator.clipboard.writeText(copyText.value);
    var btn = document.getElementById("ae-copy");
    btn.innerHTML = '<i class="fas fa-check mr-1 text-success"></i> Copied!';
    setTimeout(function() {
        btn.innerHTML = '<i class="far fa-copy mr-1"></i> Copy';
    }, 2000);
}
</script>
@endsection

