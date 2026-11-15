@extends('layouts.app')

@section('title', 'Courses 360 & Learner Reports · Online Courses & LMS')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/courses.css') }}">
@endpush

@section('content')
<div class="content-wrapper">
    <div class="content">
        <div class="container-fluid pt-3">
            @include('courses._header', ['activeTab' => 'reports'])

            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
                <div class="small text-muted font-weight-bold text-uppercase">
                    <i class="fas fa-chart-pie mr-1"></i> Multi-filter Learner Intelligence
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('courses.reports.export') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-file-csv mr-1"></i> Export CSV
                    </a>
                </div>
            </div>

            <!-- Multi-filter bar -->
            <form action="{{ route('courses.reports') }}" method="GET" class="co-box py-3 mb-4" id="coFilters">
                <div class="form-row">
                    <div class="col-md-3 col-sm-6 mb-2">
                        <label class="small text-muted font-weight-bold mb-1">Course</label>
                        <select name="courses[]" class="form-control form-control-sm" onchange="this.form.submit()">
                            <option value="">All courses</option>
                            @foreach($courses as $c)
                                <option value="{{ $c->id }}" {{ in_array($c->id, (array)$courseIds) ? 'selected' : '' }}>{{ $c->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6 mb-2">
                        <label class="small text-muted font-weight-bold mb-1">Class</label>
                        <select name="class_id" class="form-control form-control-sm" onchange="this.form.submit()">
                            <option value="">Any class (and staff)</option>
                            @foreach($classes as $cl)
                                <option value="{{ $cl->id }}" {{ request('class_id') == $cl->id ? 'selected' : '' }}>{{ $cl->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6 mb-2">
                        <label class="small text-muted font-weight-bold mb-1">Status</label>
                        <select name="status" class="form-control form-control-sm" onchange="this.form.submit()">
                            <option value="">Any status</option>
                            <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                            <option value="on_track" {{ request('status') === 'on_track' ? 'selected' : '' }}>On track</option>
                            <option value="behind" {{ request('status') === 'behind' ? 'selected' : '' }}>Behind</option>
                            <option value="at_risk" {{ request('status') === 'at_risk' ? 'selected' : '' }}>At risk</option>
                            <option value="overdue" {{ request('status') === 'overdue' ? 'selected' : '' }}>Overdue</option>
                            <option value="not_started" {{ request('status') === 'not_started' ? 'selected' : '' }}>Not started</option>
                        </select>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-2">
                        <label class="small text-muted font-weight-bold mb-1">Search Learner</label>
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="Name, admission no..." value="{{ request('search') }}">
                    </div>
                    <div class="col-md-2 col-sm-6 mb-2 d-flex align-items-end">
                        <button type="submit" class="btn tpl-btn-primary btn-sm btn-block">Filter</button>
                    </div>
                </div>
            </form>

            <!-- KPI Stats -->
            <div class="cr-stats">
                <div class="cr-stat">
                    <span class="tpl-ico is-blue"><i class="fas fa-user-graduate"></i></span>
                    <div>
                        <div class="cr-stat-val">{{ $totalEnrolments }}</div>
                        <div class="cr-stat-lbl">total enrolments</div>
                    </div>
                </div>
                <div class="cr-stat">
                    <span class="tpl-ico is-green"><i class="fas fa-check-circle"></i></span>
                    <div>
                        <div class="cr-stat-val">{{ $totalEnrolments ? round(($completedCount / $totalEnrolments) * 100) : 0 }}%</div>
                        <div class="cr-stat-lbl">{{ $completedCount }} of {{ $totalEnrolments }} completed</div>
                    </div>
                </div>
                <div class="cr-stat">
                    <span class="tpl-ico is-indigo"><i class="fas fa-chart-line"></i></span>
                    <div>
                        <div class="cr-stat-val">{{ $avgProgress }}%</div>
                        <div class="cr-stat-lbl">average progress</div>
                    </div>
                </div>
                <div class="cr-stat">
                    <span class="tpl-ico is-amber"><i class="fas fa-clock"></i></span>
                    <div>
                        <div class="cr-stat-val">{{ $totalHours }} h</div>
                        <div class="cr-stat-lbl">learning time</div>
                    </div>
                </div>
                @if($needAttention > 0)
                    <div class="cr-stat">
                        <span class="tpl-ico is-red"><i class="fas fa-exclamation-triangle"></i></span>
                        <div>
                            <div class="cr-stat-val text-danger">{{ $needAttention }}</div>
                            <div class="cr-stat-lbl">learners need attention</div>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Table of Enrolments -->
            <div class="cr-panel">
                <div class="table-responsive">
                    <table class="table tpl-table cr-table">
                        <thead>
                            <tr>
                                <th class="tpl-td-num">#</th>
                                <th>Learner</th>
                                <th>Course</th>
                                <th style="width: 180px;">Progress</th>
                                <th>Lessons</th>
                                <th>Time</th>
                                <th>Score</th>
                                <th>Last Active</th>
                                <th>Due</th>
                                <th>Status</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($enrolments as $index => $e)
                                <tr>
                                    <td class="tpl-td-num">{{ $enrolments->firstItem() + $index }}</td>
                                    <td>
                                        <div class="font-weight-bold text-dark">{{ $e->learner_name }}</div>
                                        <small class="text-muted">
                                            @if($e->student && $e->student->schoolClass)
                                                Class {{ $e->student->schoolClass->name }} ({{ $e->student->section->name ?? 'A' }}) · {{ $e->student->admission_no }}
                                            @elseif($e->staff)
                                                Staff · {{ $e->staff->designation ?? 'Teacher' }}
                                            @else
                                                Student
                                            @endif
                                        </small>
                                    </td>
                                    <td>
                                        <div class="font-weight-bold">{{ $e->course->title ?? 'Course' }}</div>
                                        <small class="text-muted">{{ ucfirst($e->enrolled_how) }} · {{ $e->created_at ? $e->created_at->format('d M') : '—' }}</small>
                                    </td>
                                    <td>
                                        <div class="d-flex justify-content-between small mb-1">
                                            <span class="font-weight-bold">{{ round($e->progress_pct) }}%</span>
                                            @if($e->lastLesson)
                                                <span class="text-truncate text-muted" style="max-width: 100px;">{{ $e->lastLesson->title }}</span>
                                            @endif
                                        </div>
                                        <div class="progress" style="height: 6px;">
                                            <div class="progress-bar {{ $e->status === 'completed' ? 'bg-success' : ($e->status === 'overdue' ? 'bg-danger' : 'bg-primary') }}" style="width: {{ $e->progress_pct }}%"></div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="font-weight-bold">{{ $e->completed_lessons_count }}</span>/{{ $e->total_lessons_count }}
                                    </td>
                                    <td>
                                        <small>{{ round($e->time_spent_seconds / 60) }} m</small>
                                    </td>
                                    <td>
                                        @if($e->score)
                                            <span class="badge badge-light border font-weight-bold">{{ $e->score }}%</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        <small class="text-muted">{{ $e->last_active_at ? $e->last_active_at->diffForHumans() : 'Never' }}</small>
                                    </td>
                                    <td>
                                        @if($e->due_date)
                                            <small class="{{ $e->due_date->isPast() && $e->status !== 'completed' ? 'text-danger font-weight-bold' : 'text-muted' }}">
                                                {{ $e->due_date->format('d M Y') }}
                                            </small>
                                        @else
                                            <small class="text-muted">—</small>
                                        @endif
                                    </td>
                                    <td>
                                        @php
                                            $badgeClass = match($e->status) {
                                                'completed' => 'badge-success',
                                                'on_track' => 'badge-info',
                                                'behind' => 'badge-warning',
                                                'at_risk' => 'badge-danger',
                                                'overdue' => 'badge-danger',
                                                default => 'badge-secondary'
                                            };
                                        @endphp
                                        <span class="badge {{ $badgeClass }} text-uppercase" style="font-size: 10px;">
                                            {{ str_replace('_', ' ', $e->status) }}
                                        </span>
                                    </td>
                                    <td class="text-right">
                                        <a href="{{ route('courses.preview', $e->course_id) }}" class="btn btn-xs btn-outline-primary" title="Preview Learner View">
                                            <i class="fas fa-play"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" class="text-center py-4 text-muted">
                                        <i class="fas fa-search fa-2x mb-2 text-muted"></i>
                                        <p class="mb-0">No learner records matched your filter criteria.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($enrolments->hasPages())
                    <div class="p-3 border-top d-flex justify-content-between align-items-center">
                        <small class="text-muted">Showing {{ $enrolments->firstItem() }} to {{ $enrolments->lastItem() }} of {{ $enrolments->total() }} learners</small>
                        {{ $enrolments->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

