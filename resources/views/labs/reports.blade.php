@extends('layouts.app')

@section('content')
<div class="content-wrapper">
    <div class="content p-4">
        @include('labs._header', [
            'title' => 'Lab Reports',
            'subtitle' => 'Utilization metrics, class coverage, teacher engagement and breakage audit.',
            'hideSetupBtn' => true
        ])

        <!-- 4 KPI Stat Cards -->
        <div class="cr-stats">
            <div class="cr-stat">
                <div class="cr-stat-val">{{ $totalPracticals }}</div>
                <div class="cr-stat-lbl">practicals logged</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val">{{ $totalStudentVisits }}</div>
                <div class="cr-stat-lbl">student visits</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val">{{ round($totalPracticals * 0.75, 1) }}h</div>
                <div class="cr-stat-lbl">practical lab hours</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val" style="color: {{ $totalBreakageLost > 0 ? '#ef4444' : 'inherit' }};">{{ $totalBreakageLost }}</div>
                <div class="cr-stat-lbl">items damaged or lost</div>
            </div>
        </div>

        <div class="cr-panel">
            <div class="cr-panel-head">
                <div class="lb-pills">
                    <a href="{{ route('labs.reports', ['tab' => $tab, 'range' => 'month', 'lab' => $labFilter]) }}" class="{{ $range === 'month' ? 'on' : '' }}">
                        This month
                    </a>
                    <a href="{{ route('labs.reports', ['tab' => $tab, 'range' => 'last_month', 'lab' => $labFilter]) }}" class="{{ $range === 'last_month' ? 'on' : '' }}">
                        Last month
                    </a>
                    <a href="{{ route('labs.reports', ['tab' => $tab, 'range' => 'session', 'lab' => $labFilter]) }}" class="{{ $range === 'session' ? 'on' : '' }}">
                        This session
                    </a>
                </div>
                <div class="lb-head-actions">
                    <form method="GET" action="{{ route('labs.reports') }}" class="form-inline">
                        <input type="hidden" name="tab" value="{{ $tab }}">
                        <input type="hidden" name="range" value="{{ $range }}">
                        <select name="lab" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                            <option value="">All labs in use</option>
                            @foreach($allLabs as $l)
                                <option value="{{ $l->id }}" {{ $labFilter == $l->id ? 'selected' : '' }}>{{ $l->name }}</option>
                            @endforeach
                        </select>
                        <a href="{{ route('labs.reports', ['tab' => $tab, 'range' => $range, 'lab' => $labFilter, 'export' => $tab === 'breakage' ? 'breakage' : 'sessions']) }}" class="btn btn-sm btn-light border">
                            <i class="fas fa-file-csv mr-1"></i> Export CSV
                        </a>
                    </form>
                </div>
            </div>

            <!-- Report Sub-Tabs -->
            <div class="px-3 pt-3 border-bottom bg-light">
                <ul class="nav nav-pills" style="gap: 8px;">
                    <li class="nav-item">
                        <a class="nav-link {{ $tab === 'labs' ? 'active' : '' }}" href="{{ route('labs.reports', ['tab' => 'labs', 'range' => $range, 'lab' => $labFilter]) }}">
                            Use by lab
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ $tab === 'classes' ? 'active' : '' }}" href="{{ route('labs.reports', ['tab' => 'classes', 'range' => $range, 'lab' => $labFilter]) }}">
                            Classes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ $tab === 'teachers' ? 'active' : '' }}" href="{{ route('labs.reports', ['tab' => 'teachers', 'range' => $range, 'lab' => $labFilter]) }}">
                            Teachers
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ $tab === 'breakage' ? 'active' : '' }}" href="{{ route('labs.reports', ['tab' => 'breakage', 'range' => $range, 'lab' => $labFilter]) }}">
                            Breakage & loss
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ $tab === 'incidents' ? 'active' : '' }}" href="{{ route('labs.reports', ['tab' => 'incidents', 'range' => $range, 'lab' => $labFilter]) }}">
                            Incidents
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Report Sub-Tab Content -->
            <div class="table-responsive">
                @if($tab === 'labs')
                    <table class="table cr-table mb-0">
                        <thead>
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>Lab</th>
                                <th>Practicals</th>
                                <th>Timetabled Periods</th>
                                <th>Logged vs Timetable</th>
                                <th>Hours</th>
                                <th>Student visits</th>
                                <th>Last practical</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($labsData as $idx => $r)
                                <tr>
                                    <td class="cr-num text-muted">{{ $idx + 1 }}</td>
                                    <td>
                                        <b class="text-dark">{{ $r['lab']->name }}</b>
                                        <small class="text-muted d-block">{{ $r['lab']->code }} &middot; {{ $r['lab']->floor }}</small>
                                    </td>
                                    <td><span class="cr-strong">{{ $r['practicals'] }}</span></td>
                                    <td><span class="text-muted">—</span></td>
                                    <td><span class="badge badge-light border">Active</span></td>
                                    <td><span class="cr-strong">{{ $r['hours'] }}h</span></td>
                                    <td><span class="cr-strong">{{ $r['visits'] }}</span></td>
                                    <td><span class="text-muted">{{ $r['last_practical'] }}</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="cr-empty">No lab utilization data in this period.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                @elseif($tab === 'classes')
                    <table class="table cr-table mb-0">
                        <thead>
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>Class</th>
                                <th>Practicals</th>
                                <th>Student visits</th>
                                <th>Last practical</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($classesData as $idx => $r)
                                <tr>
                                    <td class="cr-num text-muted">{{ $idx + 1 }}</td>
                                    <td><b>{{ $r['section']->class->name ?? '' }} ({{ $r['section']->name }})</b></td>
                                    <td><span class="cr-strong">{{ $r['practicals'] }}</span></td>
                                    <td><span class="cr-strong">{{ $r['visits'] }}</span></td>
                                    <td><span class="text-muted">{{ $r['last_practical'] }}</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="cr-empty">No class practicals recorded in this period.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                @elseif($tab === 'teachers')
                    <table class="table cr-table mb-0">
                        <thead>
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>Teacher</th>
                                <th>Practicals</th>
                                <th>Labs used</th>
                                <th>Student visits</th>
                                <th>Last practical</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($teachersData as $idx => $r)
                                <tr>
                                    <td class="cr-num text-muted">{{ $idx + 1 }}</td>
                                    <td>
                                        <b>{{ $r['teacher']->first_name }} {{ $r['teacher']->last_name }}</b>
                                        <small class="text-muted d-block">{{ $r['teacher']->designation }}</small>
                                    </td>
                                    <td><span class="cr-strong">{{ $r['practicals'] }}</span></td>
                                    <td><span class="badge badge-light border">{{ $r['labs_used'] }} labs</span></td>
                                    <td><span class="cr-strong">{{ $r['visits'] }}</span></td>
                                    <td><span class="text-muted">{{ $r['last_practical'] }}</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="cr-empty">No teacher practicals logged in this period.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                @elseif($tab === 'breakage')
                    <table class="table cr-table mb-0">
                        <thead>
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>Item</th>
                                <th>Lab</th>
                                <th>Issued</th>
                                <th>Returned</th>
                                <th>Used up</th>
                                <th>Damaged</th>
                                <th>Lost</th>
                                <th>Still out</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($breakageData as $idx => $r)
                                <tr>
                                    <td class="cr-num text-muted">{{ $idx + 1 }}</td>
                                    <td><b>{{ $r['item']->name }}</b></td>
                                    <td>{{ $r['lab']->name ?? '—' }}</td>
                                    <td><span class="cr-strong">{{ $r['issued'] }}</span></td>
                                    <td><span class="text-success">{{ $r['returned'] }}</span></td>
                                    <td><span class="text-muted">{{ $r['consumed'] }}</span></td>
                                    <td><b class="text-danger">{{ $r['damaged'] }}</b></td>
                                    <td><b class="text-danger">{{ $r['lost'] }}</b></td>
                                    <td><span class="badge badge-warning">{{ $r['still_out'] }}</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="cr-empty">Nothing issued, damaged or lost in this period.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                @elseif($tab === 'incidents')
                    <table class="table cr-table mb-0">
                        <thead>
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>Lab</th>
                                <th>Minor</th>
                                <th>Moderate</th>
                                <th>Serious</th>
                                <th>Still open</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($incidentsData as $idx => $r)
                                <tr>
                                    <td class="cr-num text-muted">{{ $idx + 1 }}</td>
                                    <td><b>{{ $r['lab']->name }}</b></td>
                                    <td><span class="badge badge-info">{{ $r['minor'] }}</span></td>
                                    <td><span class="badge badge-warning">{{ $r['moderate'] }}</span></td>
                                    <td><span class="badge badge-danger">{{ $r['serious'] }}</span></td>
                                    <td><b class="text-danger">{{ $r['open'] }}</b></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="cr-empty">No incidents reported in this period.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

