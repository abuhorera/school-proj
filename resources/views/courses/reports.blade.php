@extends('layouts.app')

@section('title', 'Courses 360 & Learner Reports - Online Courses & LMS')

@section('content')
<link rel="stylesheet" href="{{ asset('css/courses.css') }}">

<div class="px-4 py-3 space-y-6">
    @include('courses._header', [
        'title' => 'Courses 360 · Learner Intelligence',
        'subtitle' => 'Filter enrolment pace, lesson completion, watch hours, and identify at-risk learners.',
        'activeTab' => 'reports',
        'actions' => '<a href="' . route('courses.reports.export') . '" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 shadow-xs transition inline-flex items-center gap-1.5"><i class="fa-solid fa-file-csv text-emerald-600"></i><span>Export CSV</span></a>'
    ])

    <!-- Multi-filter Bar -->
    <form action="{{ route('courses.reports') }}" method="GET" id="coFilters"
          class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <div class="lg:col-span-3">
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Course</label>
                <select name="courses[]" onchange="this.form.submit()"
                        class="w-full text-xs py-2 px-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 font-semibold focus:bg-white focus:border-indigo-500 focus:outline-none">
                    <option value="">All courses</option>
                    @foreach($courses as $c)
                        <option value="{{ $c->id }}" {{ in_array($c->id, (array)$courseIds) ? 'selected' : '' }}>{{ $c->title }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Class</label>
                <select name="class_id" onchange="this.form.submit()"
                        class="w-full text-xs py-2 px-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 font-semibold focus:bg-white focus:border-indigo-500 focus:outline-none">
                    <option value="">Any class &amp; staff</option>
                    @foreach($classes as $cl)
                        <option value="{{ $cl->id }}" {{ request('class_id') == $cl->id ? 'selected' : '' }}>{{ $cl->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Status</label>
                <select name="status" onchange="this.form.submit()"
                        class="w-full text-xs py-2 px-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 font-semibold focus:bg-white focus:border-indigo-500 focus:outline-none">
                    <option value="">Any status</option>
                    <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="on_track" {{ request('status') === 'on_track' ? 'selected' : '' }}>On track</option>
                    <option value="behind" {{ request('status') === 'behind' ? 'selected' : '' }}>Behind</option>
                    <option value="at_risk" {{ request('status') === 'at_risk' ? 'selected' : '' }}>At risk</option>
                    <option value="overdue" {{ request('status') === 'overdue' ? 'selected' : '' }}>Overdue</option>
                    <option value="not_started" {{ request('status') === 'not_started' ? 'selected' : '' }}>Not started</option>
                </select>
            </div>

            <div class="lg:col-span-3">
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Search Learner</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Name, admission no..."
                       class="w-full text-xs py-2 px-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 focus:bg-white focus:border-indigo-500 focus:outline-none">
            </div>

            <div class="lg:col-span-2 flex items-center gap-2">
                <button type="submit"
                        class="flex-1 py-2 px-4 rounded-xl text-xs font-bold text-white transition cursor-pointer hover:brightness-110"
                        style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%);">
                    Apply Filter
                </button>
                @if(request()->anyFilled(['courses', 'class_id', 'status', 'search']))
                    <a href="{{ route('courses.reports') }}" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-600">Reset</a>
                @endif
            </div>
        </div>
    </form>

    <!-- KPI Stats -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs flex items-center gap-3">
            <span class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0"><i class="fa-solid fa-user-graduate"></i></span>
            <div>
                <div class="text-xl font-black text-slate-900 leading-none">{{ $totalEnrolments }}</div>
                <div class="text-[11px] font-semibold text-slate-500 mt-1">Total enrolments</div>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs flex items-center gap-3">
            <span class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0"><i class="fa-solid fa-circle-check"></i></span>
            <div>
                <div class="text-xl font-black text-slate-900 leading-none">{{ $totalEnrolments ? round(($completedCount / $totalEnrolments) * 100) : 0 }}%</div>
                <div class="text-[11px] font-semibold text-slate-500 mt-1">{{ $completedCount }}/{{ $totalEnrolments }} completed</div>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs flex items-center gap-3">
            <span class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0"><i class="fa-solid fa-chart-line"></i></span>
            <div>
                <div class="text-xl font-black text-slate-900 leading-none">{{ $avgProgress }}%</div>
                <div class="text-[11px] font-semibold text-slate-500 mt-1">Avg progress</div>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs flex items-center gap-3">
            <span class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0"><i class="fa-solid fa-clock"></i></span>
            <div>
                <div class="text-xl font-black text-slate-900 leading-none">{{ $totalHours }} h</div>
                <div class="text-[11px] font-semibold text-slate-500 mt-1">Learning time</div>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs flex items-center gap-3 col-span-2 sm:col-span-1">
            <span class="w-10 h-10 rounded-xl {{ $needAttention > 0 ? 'bg-rose-50 text-rose-600' : 'bg-slate-100 text-slate-500' }} flex items-center justify-center shrink-0">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </span>
            <div>
                <div class="text-xl font-black {{ $needAttention > 0 ? 'text-rose-600' : 'text-slate-900' }} leading-none">{{ $needAttention }}</div>
                <div class="text-[11px] font-semibold text-slate-500 mt-1">Need attention</div>
            </div>
        </div>
    </div>

    <!-- Learner Register Table -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                    <tr>
                        <th class="px-4 py-3 w-12">#</th>
                        <th class="px-4 py-3">Learner</th>
                        <th class="px-4 py-3">Course</th>
                        <th class="px-4 py-3 w-44">Progress</th>
                        <th class="px-3 py-3 text-center">Lessons</th>
                        <th class="px-3 py-3 text-center">Time</th>
                        <th class="px-3 py-3 text-center">Score</th>
                        <th class="px-3 py-3">Last Active</th>
                        <th class="px-3 py-3">Due</th>
                        <th class="px-3 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Preview</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                    @forelse($enrolments as $index => $e)
                        @php
                            $pct = min(100, max(0, (int) round((float) $e->progress_pct)));
                            $statusCls = match($e->status) {
                                'completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'on_track' => 'bg-blue-50 text-blue-700 border-blue-200',
                                'behind' => 'bg-amber-50 text-amber-800 border-amber-200',
                                'at_risk', 'overdue' => 'bg-rose-50 text-rose-700 border-rose-200',
                                default => 'bg-slate-100 text-slate-600 border-slate-200',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-4 py-3 text-slate-400 font-mono text-[11px]">{{ $enrolments->firstItem() + $index }}</td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900">{{ $e->learner_name }}</div>
                                <div class="text-[11px] text-slate-400">
                                    @if($e->student && $e->student->schoolClass)
                                        Class {{ $e->student->schoolClass->name }} ({{ $e->student->section->name ?? 'A' }}) · {{ $e->student->admission_no }}
                                    @elseif($e->staff)
                                        Staff · {{ $e->staff->designation ?? 'Teacher' }}
                                    @else
                                        Student
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-800">{{ $e->course->title ?? 'Course' }}</div>
                                <div class="text-[11px] text-slate-400">{{ ucfirst($e->enrolled_how) }} · {{ $e->created_at ? $e->created_at->format('d M') : '—' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-between text-[11px] mb-1">
                                    <span class="font-bold text-slate-800">{{ $pct }}%</span>
                                    @if($e->lastLesson)
                                        <span class="truncate text-slate-400 max-w-[100px]">{{ $e->lastLesson->title }}</span>
                                    @endif
                                </div>
                                <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                    <div class="{{ $e->status === 'completed' ? 'bg-emerald-500' : ($e->status === 'overdue' ? 'bg-rose-500' : 'bg-indigo-600') }} h-1.5 rounded-full" style="width: {{ $pct }}%"></div>
                                </div>
                            </td>
                            <td class="px-3 py-3 text-center">
                                <strong class="text-slate-900">{{ $e->completed_lessons_count }}</strong>/{{ $e->total_lessons_count }}
                            </td>
                            <td class="px-3 py-3 text-center text-slate-600">{{ round($e->time_spent_seconds / 60) }}m</td>
                            <td class="px-3 py-3 text-center">
                                @if($e->score)
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-800 font-bold text-[11px]">{{ $e->score }}%</span>
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-[11px] text-slate-500">
                                {{ $e->last_active_at ? $e->last_active_at->diffForHumans() : 'Never' }}
                            </td>
                            <td class="px-3 py-3 text-[11px]">
                                @if($e->due_date)
                                    <span class="{{ $e->due_date->isPast() && $e->status !== 'completed' ? 'text-rose-600 font-bold' : 'text-slate-500' }}">
                                        {{ $e->due_date->format('d M Y') }}
                                    </span>
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase border {{ $statusCls }}">
                                    {{ str_replace('_', ' ', (string) $e->status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('courses.preview', $e->course_id) }}"
                                   class="w-8 h-8 rounded-lg border border-slate-200 text-slate-600 hover:text-indigo-600 hover:border-indigo-200 hover:bg-indigo-50 inline-flex items-center justify-center transition"
                                   title="Preview Course">
                                    <i class="fa-solid fa-play text-xs"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="px-6 py-12 text-center text-slate-400">
                                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2.5 text-lg">
                                    <i class="fa-solid fa-magnifying-glass"></i>
                                </div>
                                <div class="font-bold text-slate-700 text-sm">No learner records matched your filter</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($enrolments->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-500">
                <span>Showing {{ $enrolments->firstItem() }} to {{ $enrolments->lastItem() }} of {{ $enrolments->total() }} learners</span>
                {{ $enrolments->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
