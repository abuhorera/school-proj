@extends('layouts.app')

@section('title', 'Dashboard - Online Courses & LMS')

@section('content')
<link rel="stylesheet" href="{{ asset('css/courses.css') }}">

<div class="px-4 py-3 space-y-6">
    @include('courses._header', [
        'title' => 'Online Courses · Executive Overview',
        'subtitle' => 'Every course at a glance — active learners, completion pace, marking backlog, and revenue.'
    ])

    <!-- Executive Glass Banner -->
    <x-glass-banner
        theme="indigo"
        eyebrow="School LMS &amp; Training Pulse"
        title="{{ $coursesLive }} Live {{ Str::plural('Course', $coursesLive) }} · {{ $totalEnrolments }} Active {{ Str::plural('Enrolment', $totalEnrolments) }}"
        subtitle="Track student &amp; staff video progress, pending assignment evaluations, and course certificates in real time.">
        <x-slot:iconSvg>
            <svg class="w-8 h-8 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342" />
            </svg>
        </x-slot:iconSvg>
        <x-slot:meta>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                <i class="fa-solid fa-stopwatch text-[10px] text-amber-600"></i> Honest Time Tracking
            </span>
        </x-slot:meta>
        <x-slot:actions>
            <a href="{{ route('courses.index') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white hover:bg-indigo-50 text-indigo-700 font-bold text-xs border border-indigo-200/90 shadow-2xs transition whitespace-nowrap">
                <i class="fa-solid fa-layer-group text-[11px] text-indigo-600"></i> Course Catalog
            </a>
            <a href="{{ route('courses.learn') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-white text-xs font-bold transition whitespace-nowrap hover:brightness-110"
               style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%); box-shadow: 0 6px 16px -4px rgba(234, 88, 12, 0.4);">
                <i class="fa-solid fa-play text-[11px]"></i> Open My Learning
            </a>
        </x-slot:actions>
    </x-glass-banner>

    <!-- 6-Card KPI Stats Ribbon -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Active (7d)</span>
                <span class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs"><i class="fa-solid fa-users"></i></span>
            </div>
            <div class="mt-2">
                <div class="text-2xl font-black text-slate-900">{{ $activeLearnersWeek }}</div>
                <div class="text-[11px] font-semibold text-slate-600">learners active</div>
                <div class="text-[10px] text-slate-400 mt-1">{{ $coursesLive }} live · {{ $coursesDraft }} draft</div>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Enrolled</span>
                <span class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xs"><i class="fa-solid fa-user-plus"></i></span>
            </div>
            <div class="mt-2">
                <div class="text-2xl font-black text-slate-900">{{ $enrolledMonth }}</div>
                <div class="text-[11px] font-semibold text-slate-600">this month</div>
                <div class="text-[10px] text-slate-400 mt-1">{{ $totalEnrolments }} total enrolments</div>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Completed</span>
                <span class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs"><i class="fa-solid fa-circle-check"></i></span>
            </div>
            <div class="mt-2">
                <div class="text-2xl font-black text-slate-900">{{ $completedMonth }}</div>
                <div class="text-[11px] font-semibold text-slate-600">this month</div>
                <div class="text-[10px] text-slate-400 mt-1">
                    {{ $completionRate !== null ? $completionRate . '% overall completion' : 'No enrolments yet' }}
                </div>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Certificates</span>
                <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xs"><i class="fa-solid fa-award"></i></span>
            </div>
            <div class="mt-2">
                <div class="text-2xl font-black text-slate-900">{{ $certificatesIssued }}</div>
                <div class="text-[11px] font-semibold text-slate-600">issued officially</div>
                <div class="text-[10px] text-slate-400 mt-1">{{ $pendingCertificatesCount }} pending approval</div>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Study Time</span>
                <span class="w-8 h-8 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-xs"><i class="fa-solid fa-clock"></i></span>
            </div>
            <div class="mt-2">
                <div class="text-2xl font-black text-slate-900">{{ $totalHoursLearned }} h</div>
                <div class="text-[11px] font-semibold text-slate-600">learned in all</div>
                <div class="text-[10px] text-slate-400 mt-1">Verified watch time</div>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Revenue</span>
                <span class="w-8 h-8 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center text-xs"><i class="fa-solid fa-indian-rupee-sign"></i></span>
            </div>
            <div class="mt-2">
                <div class="text-2xl font-black text-slate-900">&#8377;{{ number_format($revenueMonth, 2) }}</div>
                <div class="text-[11px] font-semibold text-slate-600">sales this month</div>
                <div class="text-[10px] text-slate-400 mt-1">{{ $paidOrdersMonth }} paid · &#8377;{{ number_format($refundedMonth, 0) }} refunded</div>
            </div>
        </div>
    </div>

    <!-- Weekly Learning Activity Chart -->
    @php
        $maxWeekVal = max(1, (float) collect($chartWeeks ?? [])->max('val'));
        $hasWeekActivity = collect($chartWeeks ?? [])->sum('val') > 0;
    @endphp
    <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs">
        <div class="flex items-center justify-between gap-2 mb-4">
            <div class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs">
                    <i class="fa-solid fa-chart-column"></i>
                </span>
                <div>
                    <h2 class="text-sm font-black text-slate-800">Weekly Learning Activity</h2>
                    <p class="text-[11px] text-slate-400">Verified study hours across the past 8 weeks</p>
                </div>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 text-[11px] font-bold">
                {{ $hasWeekActivity ? 'Live Telemetry' : 'No logged hours in past 8 weeks' }}
            </span>
        </div>

        <div class="grid grid-cols-8 gap-3 items-end h-32 pt-5 px-3 border-b border-slate-100">
            @foreach(($chartWeeks ?? []) as $w)
                @php
                    $barPx = $w['val'] > 0 ? max(8, (int) round(($w['val'] / $maxWeekVal) * 86)) : 4;
                @endphp
                <div class="flex flex-col items-center">
                    <div class="w-full max-w-[44px] rounded-t-lg transition relative group {{ $w['val'] > 0 ? 'bg-indigo-600/85 hover:bg-indigo-600' : 'bg-slate-200' }}"
                         style="height: {{ $barPx }}px;">
                        <span class="absolute -top-7 left-1/2 -translate-x-1/2 text-[10px] font-bold text-slate-700 bg-white border border-slate-200 px-1.5 py-0.5 rounded-md shadow-xs opacity-0 group-hover:opacity-100 transition whitespace-nowrap pointer-events-none">
                            {{ $w['val'] }}h · {{ $w['active'] }} active
                        </span>
                    </div>
                    <span class="text-[10px] font-semibold text-slate-400 mt-2 whitespace-nowrap">{{ $w['lbl'] }}</span>
                </div>
            @endforeach
        </div>
    </div>

    <!-- 2-Column Grid: Course Performance Table + Side Intelligence Panels -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left 8 Columns: Courses Performance Table -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-book-open text-indigo-600 text-sm"></i>
                    <h2 class="text-sm font-black text-slate-800">Courses Performance</h2>
                </div>
                <a href="{{ route('courses.index') }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-800">
                    All courses &rarr;
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                        <tr>
                            <th class="px-5 py-3">Course</th>
                            <th class="px-4 py-3 text-center">Learners</th>
                            <th class="px-4 py-3 text-center">Avg Progress</th>
                            <th class="px-4 py-3 text-center">Completed</th>
                            <th class="px-5 py-3 text-center">Need Attention</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                        @forelse($courses as $c)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-5 py-3.5">
                                    <a href="{{ route('courses.edit', $c->id) }}" class="font-bold text-slate-900 hover:text-indigo-600 text-sm">
                                        {{ $c->title }}
                                    </a>
                                    <div class="text-[11px] text-slate-400 mt-0.5">
                                        {{ $c->category_name ?? 'General' }} · {{ ucfirst(str_replace('_', ' ', (string) $c->level)) }}
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-center font-black text-slate-800">{{ $c->learners_count }}</td>
                                <td class="px-4 py-3.5 text-center">
                                    <div class="inline-flex items-center gap-2">
                                        <div class="w-16 bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                            <div class="bg-indigo-600 h-1.5 rounded-full" style="width: {{ min(100, (int) $c->avg_progress) }}%"></div>
                                        </div>
                                        <span class="text-[11px] text-slate-700 font-bold">{{ $c->avg_progress }}%</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-center text-slate-700 font-bold">{{ $c->completed_pct }}%</td>
                                <td class="px-5 py-3.5 text-center">
                                    @if($c->need_attention_count > 0)
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-rose-100 text-rose-700">
                                            {{ $c->need_attention_count }}
                                        </span>
                                    @else
                                        <span class="text-slate-300 font-bold">0</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-slate-400">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2.5 text-lg">
                                        <i class="fa-solid fa-graduation-cap"></i>
                                    </div>
                                    <div class="font-bold text-slate-700 text-sm">No courses created yet</div>
                                    <a href="{{ route('courses.index') }}" class="inline-block mt-2 text-xs font-bold text-indigo-600 hover:underline">
                                        Create your first course &rarr;
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right 4 Columns: Needs Attention, Drop-Offs & Recent Enrolments -->
        <div class="lg:col-span-4 space-y-5">
            <!-- Needs Attention -->
            <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs">
                <h2 class="text-xs font-black text-slate-800 uppercase tracking-wider mb-3.5 flex items-center gap-2">
                    <i class="fa-solid fa-triangle-exclamation text-amber-500"></i> Needs Attention
                </h2>
                <div class="space-y-2.5 text-xs">
                    <a href="{{ route('courses.reports', ['status' => 'overdue']) }}"
                       class="flex items-center justify-between p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 hover:bg-rose-100/70 transition">
                        <span><strong>{{ $overdueCount }}</strong> overdue required {{ Str::plural('course', $overdueCount) }}</span>
                        <span class="text-[11px] font-bold underline">Review</span>
                    </a>
                    <a href="{{ route('courses.reports', ['status' => 'at_risk']) }}"
                       class="flex items-center justify-between p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 hover:bg-amber-100/70 transition">
                        <span><strong>{{ $atRiskCount }}</strong> {{ Str::plural('learner', $atRiskCount) }} at risk</span>
                        <span class="text-[11px] font-bold underline">Review</span>
                    </a>
                    <a href="{{ route('courses.marking') }}"
                       class="flex items-center justify-between p-3 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-900 hover:bg-indigo-100/70 transition">
                        <span><strong>{{ $pendingMarkingCount }}</strong> hand-ins waiting to mark</span>
                        <span class="text-[11px] font-bold underline">Mark</span>
                    </a>
                    <a href="{{ route('courses.certificates', ['status' => 'pending']) }}"
                       class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 hover:bg-slate-100 transition">
                        <span><strong>{{ $pendingCertificatesCount }}</strong> certificates awaiting approval</span>
                        <span class="text-[11px] font-bold underline">View</span>
                    </a>
                </div>
            </div>

            <!-- Where Learners Stop -->
            <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs">
                <h2 class="text-xs font-black text-slate-800 uppercase tracking-wider mb-1">Where Learners Stop</h2>
                <p class="text-[11px] text-slate-400 mb-3">Last completed lesson before learners went inactive or fell behind.</p>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($dropOffLessons as $d)
                        <div class="py-2.5 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-bold text-slate-800 truncate">{{ $d['title'] }}</div>
                                <div class="text-[10px] text-slate-400 truncate">{{ $d['course'] }}</div>
                            </div>
                            <span class="px-2 py-0.5 rounded-lg text-[11px] font-black bg-slate-100 text-slate-700 shrink-0">{{ $d['count'] }}</span>
                        </div>
                    @empty
                        <div class="py-4 text-center text-[11px] text-slate-400">No learner drop-offs recorded.</div>
                    @endforelse
                </div>
            </div>

            <!-- Recent Enrolments -->
            <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs">
                <h2 class="text-xs font-black text-slate-800 uppercase tracking-wider mb-3">Recent Enrolments</h2>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($recentEnrolments as $e)
                        <div class="py-2.5 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-bold text-slate-800 truncate">{{ $e->learner_name }}</div>
                                <div class="text-[10px] text-slate-400 truncate">{{ $e->course->title ?? '' }}</div>
                            </div>
                            <span class="text-[10px] text-slate-400 shrink-0">{{ $e->created_at ? $e->created_at->diffForHumans() : '' }}</span>
                        </div>
                    @empty
                        <div class="py-4 text-center text-[11px] text-slate-400">No recent enrolments yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
