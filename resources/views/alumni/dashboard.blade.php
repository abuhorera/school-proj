@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', 'Alumni Dashboard')

@section('content')
<style>
    /* ── Stat tiles (Hostel KPI card: small uppercase label above a big navy number) ── */
    .al-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 200px), 1fr)); gap: 20px; margin-bottom: 24px !important; }
    .al-stat {
        position: relative; display: flex; align-items: center; gap: 16px; background: #fff;
        border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; overflow: hidden;
        box-shadow: 0 4px 20px rgba(0, 0, 0, .04);
    }
    .al-stat-ico {
        width: 48px; height: 48px; border-radius: 10px; flex: none; display: grid; place-items: center;
        font-size: 20px; background: var(--acc-soft); color: var(--acc);
    }
    .al-stat-body { flex: 1; min-width: 0; }
    .al-stat-lbl { font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: var(--al-muted); margin-bottom: 4px; }
    .al-stat-num { font-size: 26px; font-weight: 800; color: var(--al-navy); line-height: 1; font-family: 'Plus Jakarta Sans', sans-serif; }
    .al-stat-bar { height: 4px; background: #f1f5f9; border-radius: 999px; overflow: hidden; margin-top: 8px; }
    .al-stat-bar span { display: block; height: 100%; background: var(--acc); border-radius: 999px; }

    /* ── Batch bar chart ── */
    .al-bars { display: flex; align-items: flex-end; gap: 12px; height: 160px; padding-top: 20px; }
    .al-bar { flex: 1; display: flex; flex-direction: column; align-items: center; text-decoration: none !important; height: 100%; justify-content: flex-end; }
    .al-bar-n { font-size: 12px; font-weight: 700; color: var(--al-navy); margin-bottom: 4px; }
    .al-bar-fill { width: 100%; max-width: 44px; background: var(--al-accent-grad); border-radius: 6px 6px 0 0; min-height: 8px; transition: opacity .2s; }
    .al-bar:hover .al-bar-fill { opacity: .85; }
    .al-bar-y { font-size: 11px; font-weight: 600; color: var(--al-muted); margin-top: 6px; }

    /* ── Person row ── */
    .al-person { display: flex; align-items: center; gap: 10px; text-decoration: none !important; }
    .al-avatar { width: 34px; height: 34px; border-radius: 50%; object-fit: cover; flex: none; }
    .al-avatar-txt { display: grid; place-items: center; background: var(--tpl-primary-soft); color: var(--tpl-primary); font-size: 12px; font-weight: 700; }
    .al-person-name { font-weight: 600; color: var(--tpl-text); }
    .al-person:hover .al-person-name { color: var(--tpl-primary); }

    /* ── Data health ── */
    .al-health { display: flex; flex-direction: column; gap: 10px; }
    .al-health-row { display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid var(--tpl-divider); font-size: 13.5px; color: var(--tpl-text-2); }
    .al-health-row:last-child { border-bottom: 0; }
    .al-health-row b { font-weight: 700; font-size: 15px; }
    .al-health-note { font-size: 12px; color: var(--tpl-text-3); margin-top: 10px; line-height: 1.5; }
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

            {{-- 5 KPI Stat Tiles --}}
            <div class="al-stats mb-3">
                <div class="al-stat" style="--acc: var(--tpl-primary); --acc-soft: var(--tpl-primary-soft);">
                    <div class="al-stat-ico"><i class="fas fa-users"></i></div>
                    <div class="al-stat-body">
                        <div class="al-stat-lbl">Alumni on the register</div>
                        <div class="al-stat-num">{{ $totalAlumni }}</div>
                    </div>
                </div>
                <div class="al-stat" style="--acc: var(--tpl-blue); --acc-soft: var(--tpl-blue-soft);">
                    <div class="al-stat-ico"><i class="fas fa-layer-group"></i></div>
                    <div class="al-stat-body">
                        <div class="al-stat-lbl">Batches</div>
                        <div class="al-stat-num">{{ $totalBatches }}</div>
                    </div>
                </div>
                <div class="al-stat" style="--acc: var(--tpl-violet); --acc-soft: var(--tpl-violet-soft);">
                    <div class="al-stat-ico"><i class="fas fa-graduation-cap"></i></div>
                    <div class="al-stat-body">
                        <div class="al-stat-lbl">{{ $currentBatchYear ? 'Batch of ' . $currentBatchYear : 'Latest batch' }}</div>
                        <div class="al-stat-num">{{ $currentBatchCount }}</div>
                    </div>
                </div>
                <div class="al-stat" style="--acc: var(--tpl-green); --acc-soft: var(--tpl-green-soft);">
                    <div class="al-stat-ico"><i class="fas fa-check-circle"></i></div>
                    <div class="al-stat-body">
                        <div class="al-stat-lbl">Verified ({{ $verifiedCount }})</div>
                        <div class="al-stat-num">{{ $verifiedPct }}%</div>
                        <div class="al-stat-bar"><span style="width: {{ $verifiedPct }}%;"></span></div>
                    </div>
                </div>
                <div class="al-stat" style="--acc: var(--tpl-amber); --acc-soft: var(--tpl-amber-soft);">
                    <div class="al-stat-ico"><i class="fas fa-address-card"></i></div>
                    <div class="al-stat-body">
                        <div class="al-stat-lbl">Have their own contact</div>
                        <div class="al-stat-num">{{ $ownContactPct }}%</div>
                        <div class="al-stat-bar"><span style="width: {{ $ownContactPct }}%;"></span></div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-8">
                    {{-- Alumni by batch --}}
                    <div class="tpl-card">
                        <div class="tpl-card-head">
                            <h5 class="tpl-card-title"><i class="fas fa-chart-bar mr-1"></i> Alumni by batch</h5>
                            <span class="text-muted small">latest {{ count($batchCounts) }} batch{{ count($batchCounts) == 1 ? '' : 'es' }}</span>
                        </div>
                        <div class="tpl-card-body">
                            @if($batchCounts->isEmpty())
                                <div class="tpl-empty py-4">
                                    <div class="tpl-empty-title">No batches recorded yet</div>
                                    <div class="tpl-empty-sub">Once alumni are added with their graduating batch year, the distribution appears here.</div>
                                </div>
                            @else
                                <div class="al-bars">
                                    @foreach($batchCounts as $b)
                                        @php
                                            $hPct = $maxBatchCount > 0 ? max(12, round(($b->count / $maxBatchCount) * 100)) : 10;
                                        @endphp
                                        <a class="al-bar" href="{{ route('alumni.index', ['batch' => $b->batch_year]) }}" title="Batch of {{ $b->batch_year }}: {{ $b->count }}">
                                            <span class="al-bar-n">{{ $b->count }}</span>
                                            <span class="al-bar-fill" style="height: {{ $hPct }}%;"></span>
                                            <span class="al-bar-y">{{ $b->batch_year }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Recently added --}}
                    <div class="tpl-card">
                        <div class="tpl-card-head">
                            <h5 class="tpl-card-title"><i class="fas fa-history mr-1"></i> Recently added</h5>
                            <a class="btn tpl-btn-ghost btn-sm" href="{{ route('alumni.index') }}">View all</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table tpl-table mb-0">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Batch</th>
                                        <th>Last Class</th>
                                        <th>Source</th>
                                        <th class="text-right"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recentlyAdded as $al)
                                        <tr>
                                            <td>
                                                <a class="al-person" href="{{ route('alumni.show', $al->id) }}">
                                                    @if($al->photo)
                                                        <img src="{{ asset('storage/' . $al->photo) }}" class="al-avatar" alt="">
                                                    @else
                                                        <span class="al-avatar al-avatar-txt">{{ $al->initials }}</span>
                                                    @endif
                                                    <span class="al-person-name">{{ $al->full_name }}</span>
                                                </a>
                                            </td>
                                            <td>{{ $al->batch_year ?? '—' }}</td>
                                            <td>{{ $al->last_class_name ? $al->last_class_name . ($al->last_section_name ? ' · ' . $al->last_section_name : '') : '—' }}</td>
                                            <td><span class="tpl-chip is-muted">{{ ucfirst($al->source) }}</span></td>
                                            <td class="text-right">
                                                <a class="tpl-icon-btn" href="{{ route('alumni.show', $al->id) }}" title="View"><i class="fas fa-eye"></i></a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-3">No alumni on the register yet.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    {{-- Data health --}}
                    <div class="tpl-card">
                        <div class="tpl-card-head">
                            <h5 class="tpl-card-title"><i class="fas fa-heartbeat mr-1"></i> Data health</h5>
                        </div>
                        <div class="tpl-card-body">
                            <div class="al-health">
                                <div class="al-health-row">
                                    <span>No phone or email at all</span>
                                    <b class="{{ $noContactCount == 0 ? 'text-success' : 'text-danger' }}">{{ $noContactCount }}</b>
                                </div>
                                <div class="al-health-row">
                                    <span>Contact is a parent's, not their own</span>
                                    <b>{{ $parentContactCount }}</b>
                                </div>
                                <div class="al-health-row">
                                    <span>Not yet verified</span>
                                    <b>{{ $unverifiedCount }}</b>
                                </div>
                            </div>
                            <p class="al-health-note">
                                Contact details are copied from the student record, which usually holds a parent's number.
                                Edit a profile when an alumnus shares their own.
                            </p>
                        </div>
                    </div>

                    {{-- Who joins the register --}}
                    <div class="tpl-card">
                        <div class="tpl-card-head">
                            <h5 class="tpl-card-title"><i class="fas fa-sliders-h mr-1"></i> Who joins the register</h5>
                        </div>
                        <div class="tpl-card-body">
                            <p class="small text-muted mb-2">
                                Passed-out students are always added. Students who left early (TC / withdrawn) can be added
                                one by one from the <a href="{{ route('alumni.index', ['tab' => 'leavers']) }}">Leavers</a> tab, or automatically:
                            </p>
                            <form action="{{ route('alumni.settings') }}" class="m-0" method="POST">
                                @csrf
                                @method('PUT')
                                <div class="custom-control custom-switch mb-2">
                                    <input class="custom-control-input" id="include_leavers" name="include_leavers" onchange="this.form.submit()" type="checkbox" value="1" {{ optional($settings)->include_leavers ? 'checked' : '' }}>
                                    <label class="custom-control-label font-weight-bold" for="include_leavers">Add leavers automatically</label>
                                </div>
                            </form>
                            <div class="small text-muted mt-3 d-flex justify-content-between align-items-center">
                                <span>Last synced: {{ optional($settings)->last_synced_at ? $settings->last_synced_at->diffForHumans() : 'Never' }}</span>
                                <form action="{{ route('alumni.sync') }}" method="POST" class="m-0">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-primary" type="submit"><i class="fas fa-sync-alt mr-1"></i> Sync now</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

