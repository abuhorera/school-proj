@extends('layouts.app')

@section('content')
<div class="content-wrapper">
    <div class="content p-4">
        @include('labs._header', [
            'title' => 'Lab Incidents',
            'subtitle' => 'Log chemical spills, equipment breakage, electrical hazards, injuries and near misses.',
            'hideSetupBtn' => true
        ])

        <!-- 4 KPI Stat Cards -->
        <div class="cr-stats">
            <div class="cr-stat">
                <div class="cr-stat-val" style="color: {{ $openCount > 0 ? '#ef4444' : 'inherit' }};">{{ $openCount }}</div>
                <div class="cr-stat-lbl">open incidents</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val" style="color: {{ $seriousAndOpenCount > 0 ? '#b91c1c' : 'inherit' }};">{{ $seriousAndOpenCount }}</div>
                <div class="cr-stat-lbl">serious and still open</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val">{{ $injuries90Days }}</div>
                <div class="cr-stat-lbl">injuries in 90 days</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val">{{ $incidents90Days }}</div>
                <div class="cr-stat-lbl">incidents in 90 days</div>
            </div>
        </div>

        <div class="cr-panel">
            <div class="cr-panel-head">
                <div class="lb-pills">
                    <a href="{{ route('labs.incidents', ['tab' => 'open']) }}" class="{{ $tab === 'open' ? 'on' : '' }}">
                        <i class="fas fa-exclamation-circle mr-1"></i> Open <span class="n">{{ $openCount }}</span>
                    </a>
                    <a href="{{ route('labs.incidents', ['tab' => 'closed']) }}" class="{{ $tab === 'closed' ? 'on' : '' }}">
                        <i class="fas fa-check-circle mr-1"></i> Closed <span class="n">{{ $closedCount }}</span>
                    </a>
                </div>
                <div class="lb-head-actions">
                    <a href="{{ route('labs.incidents.report') }}" class="btn btn-solid">
                        <i class="fas fa-flag mr-1"></i> Report an incident
                    </a>
                </div>
            </div>

            <!-- Filter Toolbar -->
            <div class="p-3 border-bottom bg-light">
                <form method="GET" action="{{ route('labs.incidents') }}" class="form-row align-items-center">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <div class="col-md-4 mb-2 mb-md-0">
                        <select name="lab" class="form-control form-control-sm" onchange="this.form.submit()">
                            <option value="">All labs</option>
                            @foreach($labs as $l)
                                <option value="{{ $l->id }}" {{ $labFilter == $l->id ? 'selected' : '' }}>{{ $l->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 mb-2 mb-md-0">
                        <select name="severity" class="form-control form-control-sm" onchange="this.form.submit()">
                            <option value="">All severities</option>
                            <option value="minor" {{ $severityFilter === 'minor' ? 'selected' : '' }}>Minor</option>
                            <option value="moderate" {{ $severityFilter === 'moderate' ? 'selected' : '' }}>Moderate</option>
                            <option value="serious" {{ $severityFilter === 'serious' ? 'selected' : '' }}>Serious</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-2 mb-md-0">
                        <select name="type" class="form-control form-control-sm" onchange="this.form.submit()">
                            <option value="">All incident kinds</option>
                            <option value="injury" {{ $typeFilter === 'injury' ? 'selected' : '' }}>Injury / cut / burn</option>
                            <option value="spill" {{ $typeFilter === 'spill' ? 'selected' : '' }}>Chemical spill</option>
                            <option value="fire" {{ $typeFilter === 'fire' ? 'selected' : '' }}>Fire / smoke</option>
                            <option value="gas" {{ $typeFilter === 'gas' ? 'selected' : '' }}>Gas leak / fumes</option>
                            <option value="electrical" {{ $typeFilter === 'electrical' ? 'selected' : '' }}>Electrical shock / short</option>
                            <option value="breakage" {{ $typeFilter === 'breakage' ? 'selected' : '' }}>Breakage</option>
                            <option value="near_miss" {{ $typeFilter === 'near_miss' ? 'selected' : '' }}>Near miss</option>
                            <option value="other" {{ $typeFilter === 'other' ? 'selected' : '' }}>Other</option>
                        </select>
                    </div>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table cr-table mb-0">
                    <thead>
                        <tr>
                            <th style="width: 40px;">#</th>
                            <th>What happened</th>
                            <th>Lab</th>
                            <th>Severity</th>
                            <th>When</th>
                            <th>Status</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($incidents as $index => $inc)
                            <tr>
                                <td class="cr-num text-muted">{{ $incidents->firstItem() + $index }}</td>
                                <td>
                                    <a href="{{ route('labs.incidents.show', $inc->id) }}" class="font-weight-bold text-dark text-decoration-none">
                                        {{ $inc->title }}
                                    </a>
                                    <small class="text-muted d-block">
                                        {{ $inc->incident_no }} &middot; {{ $inc->type_label }}
                                    </small>
                                </td>
                                <td>
                                    @if($inc->lab)
                                        <b>{{ $inc->lab->name }}</b>
                                        <small class="text-muted d-block">{{ $inc->lab->code }} &middot; {{ $inc->lab->floor }}</small>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $inc->severity_badge_class }}">{{ ucfirst($inc->severity) }}</span>
                                </td>
                                <td>
                                    <b>{{ $inc->occurred_at->format('d M Y') }}</b>
                                    <small class="text-muted d-block">{{ $inc->occurred_at->format('H:i') }}</small>
                                </td>
                                <td>
                                    @if($inc->status === 'open')
                                        <span class="badge badge-open">Open</span>
                                    @else
                                        <span class="badge badge-closed">Closed</span>
                                    @endif
                                </td>
                                <td class="cr-acts">
                                    <a href="{{ route('labs.incidents.show', $inc->id) }}" class="cr-btn py-1 px-2" style="font-size: 11px;">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="cr-empty">
                                    <i class="fas fa-shield-alt fa-2x mb-2 text-muted d-block"></i>
                                    No incidents reported under this tab.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($incidents->hasPages())
                <div class="cr-panel-foot">
                    {{ $incidents->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

