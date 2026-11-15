@extends('layouts.app')

@section('content')
<div class="content-wrapper">
    <div class="content p-4">
        @include('labs._header', [
            'title' => 'Practical Register',
            'subtitle' => 'Comprehensive log of every lab session, experiment topic, class attendance and supervising teacher.',
            'hideSetupBtn' => true
        ])

        <!-- 4 KPI Stat Cards -->
        <div class="cr-stats">
            <div class="cr-stat">
                <div class="cr-stat-val">{{ $practicalsThisWeek }}</div>
                <div class="cr-stat-lbl">practicals this week</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val">{{ $practicalsThisMonth }}</div>
                <div class="cr-stat-lbl">practicals this month</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val">{{ $studentVisitsThisMonth }}</div>
                <div class="cr-stat-lbl">student visits this month</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val">{{ $labsUsedThisMonth }}</div>
                <div class="cr-stat-lbl">labs used this month</div>
            </div>
        </div>

        <div class="cr-panel">
            <div class="cr-panel-head">
                <h6 class="cr-panel-title">
                    <i class="fas fa-book-open text-primary mr-1"></i> Practical Sessions Log
                </h6>
                <div class="lb-head-actions">
                    <a href="{{ route('labs.sessions.create') }}" class="btn btn-solid">
                        <i class="fas fa-plus mr-1"></i> Log a practical
                    </a>
                </div>
            </div>

            <!-- Filter Toolbar -->
            <div class="p-3 border-bottom bg-light">
                <form method="GET" action="{{ route('labs.sessions') }}" class="form-row align-items-center">
                    <div class="col-md-2 mb-2 mb-md-0">
                        <select name="lab" class="form-control form-control-sm">
                            <option value="">All labs</option>
                            @foreach($labs as $l)
                                <option value="{{ $l->id }}" {{ request('lab') == $l->id ? 'selected' : '' }}>{{ $l->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mb-2 mb-md-0">
                        <select name="section" class="form-control form-control-sm">
                            <option value="">All classes</option>
                            @foreach($sections as $sec)
                                <option value="{{ $sec->id }}" {{ request('section') == $sec->id ? 'selected' : '' }}>
                                    {{ $sec->class->name ?? '' }} ({{ $sec->name }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mb-2 mb-md-0">
                        <select name="subject" class="form-control form-control-sm">
                            <option value="">All subjects</option>
                            @foreach($subjects as $sub)
                                <option value="{{ $sub->id }}" {{ request('subject') == $sub->id ? 'selected' : '' }}>{{ $sub->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mb-2 mb-md-0">
                        <select name="teacher" class="form-control form-control-sm">
                            <option value="">All teachers</option>
                            @foreach($teachers as $t)
                                <option value="{{ $t->id }}" {{ request('teacher') == $t->id ? 'selected' : '' }}>{{ $t->first_name }} {{ $t->last_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-2 mb-md-0 d-flex gap-1">
                        <input type="date" name="from" class="form-control form-control-sm mr-1" value="{{ request('from') }}" placeholder="From">
                        <input type="date" name="to" class="form-control form-control-sm" value="{{ request('to') }}" placeholder="To">
                    </div>
                    <div class="col-md-1">
                        <button type="submit" class="btn btn-sm btn-solid w-100">Filter</button>
                    </div>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table cr-table mb-0">
                    <thead>
                        <tr>
                            <th style="width: 40px;">#</th>
                            <th>Date</th>
                            <th>Lab</th>
                            <th>Class / Batch</th>
                            <th>Experiment / topic</th>
                            <th>Teacher</th>
                            <th>Present</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($sessions as $index => $s)
                            <tr>
                                <td class="cr-num text-muted">{{ $sessions->firstItem() + $index }}</td>
                                <td>
                                    <b class="text-dark">{{ $s->session_date->format('d M Y') }}</b>
                                    <small class="text-muted d-block">
                                        {{ $s->session_date->format('l') }}
                                        @if($s->start_time)
                                            &middot; {{ $s->start_time }}–{{ $s->end_time }}
                                        @endif
                                    </small>
                                </td>
                                <td>
                                    @if($s->lab)
                                        <a href="{{ route('labs.show', $s->lab->id) }}" class="font-weight-bold text-dark">
                                            {{ $s->lab->name }}
                                        </a>
                                        <small class="text-muted d-block">{{ $s->lab->code }} &middot; {{ $s->lab->floor }}</small>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    <b>{{ $s->section ? $s->section->class->name . ' (' . $s->section->name . ')' : $s->class_name }}</b>
                                    @if($s->batch)
                                        <small class="text-muted d-block">{{ $s->batch->name }}</small>
                                    @endif
                                </td>
                                <td>
                                    <span class="cr-strong">{{ $s->experiment }}</span>
                                    @if($s->notes)
                                        <small class="text-muted d-block">{{ Str::limit($s->notes, 60) }}</small>
                                    @endif
                                </td>
                                <td>
                                    @if($s->teacher)
                                        <span>{{ $s->teacher->first_name }} {{ $s->teacher->last_name }}</span>
                                        <small class="text-muted d-block">{{ $s->teacher->designation }}</small>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge badge-light border font-weight-bold" style="font-size: 13px;">
                                        {{ $s->present_count }}
                                    </span>
                                </td>
                                <td class="cr-acts">
                                    <a href="{{ route('labs.sessions.edit', $s->id) }}" class="cr-btn py-1 px-2" style="font-size: 11px;">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <form action="{{ route('labs.sessions.destroy', $s->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this practical log?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="cr-btn is-danger py-1 px-2" style="font-size: 11px;">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="cr-empty">
                                    <i class="fas fa-book-open fa-2x mb-2 text-muted d-block"></i>
                                    No practical sessions found matching filter criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($sessions->hasPages())
                <div class="cr-panel-foot">
                    {{ $sessions->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

