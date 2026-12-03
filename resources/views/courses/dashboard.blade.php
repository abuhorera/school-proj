@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/courses.css') }}">

<div class="content-wrapper p-4">
    <div class="container-fluid">
        @include('courses._header', [
            'title' => 'Online Courses',
            'subtitle' => 'Every course at a glance — who is learning, who needs a nudge, what to mark.'
        ])

        <!-- Top KPI Stats Ribbon -->
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 mb-5">
            <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-sm">
                <div class="text-2xl font-black text-slate-800">{{ $activeLearnersWeek }}</div>
                <div class="text-[11px] font-bold text-slate-600 mt-0.5">learners active this week</div>
                <div class="text-[10px] text-slate-400 mt-1">{{ $totalEnrolments }} enrolments · {{ $coursesLive }} live, {{ $coursesDraft }} draft</div>
            </div>
            <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-sm">
                <div class="text-2xl font-black text-slate-800">{{ $enrolledMonth }}</div>
                <div class="text-[11px] font-bold text-slate-600 mt-0.5">enrolled this month</div>
            </div>
            <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-sm">
                <div class="text-2xl font-black text-slate-800">{{ $completedMonth }}</div>
                <div class="text-[11px] font-bold text-slate-600 mt-0.5">completed this month</div>
                <div class="text-[10px] text-slate-400 mt-1">
                    {{ $completionRate !== null ? $completionRate . '% of all enrolments completed' : 'No enrolments yet' }}
                </div>
            </div>
            <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-sm">
                <div class="text-2xl font-black text-slate-800">{{ $certificatesIssued }}</div>
                <div class="text-[11px] font-bold text-slate-600 mt-0.5">certificates issued</div>
            </div>
            <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-sm">
                <div class="text-2xl font-black text-slate-800">{{ $totalHoursLearned }} h</div>
                <div class="text-[11px] font-bold text-slate-600 mt-0.5">learned in all</div>
            </div>
            <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-sm">
                <div class="text-2xl font-black text-slate-800">₹{{ number_format($revenueMonth, 2) }}</div>
                <div class="text-[11px] font-bold text-slate-600 mt-0.5">course revenue this month</div>
                <div class="text-[10px] text-slate-400 mt-1">{{ $paidOrdersMonth }} paid · ₹{{ number_format($refundedMonth, 0) }} refunded</div>
            </div>
        </div>

        <!-- Weekly Learning Hours Chart Bar -->
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm mb-5">
            <div class="flex items-center justify-between mb-3">
                <h4 class="text-xs font-black text-slate-800 uppercase tracking-wider">Learning hours per week</h4>
                <span class="text-[11px] text-slate-400">Past 8 weeks</span>
            </div>
            <div class="grid grid-cols-8 gap-2 items-end h-28 pt-4 px-2 border-b border-slate-100">
                @php
                    $chartWeeks = [
                        ['lbl' => '14 Sep', 'val' => 4.2],
                        ['lbl' => '21 Sep', 'val' => 6.8],
                        ['lbl' => '28 Sep', 'val' => 9.4],
                        ['lbl' => '05 Oct', 'val' => 12.1],
                        ['lbl' => '12 Oct', 'val' => 8.5],
                        ['lbl' => '19 Oct', 'val' => 5.2],
                        ['lbl' => '26 Oct', 'val' => 3.1],
                        ['lbl' => '02 Nov', 'val' => 6.4],
                    ];
                @endphp
                @foreach($chartWeeks as $w)
                    <div class="flex flex-col items-center">
                        <div class="w-full bg-indigo-50 hover:bg-indigo-100 rounded-t transition relative group" style="height: {{ ($w['val'] / 14) * 80 }}px;">
                            <div class="w-full bg-indigo-600 rounded-t h-full opacity-80 group-hover:opacity-100 transition"></div>
                            <span class="absolute -top-6 left-1/2 -translate-x-1/2 text-[9px] font-bold text-slate-700 bg-white border border-slate-200 px-1 py-0.5 rounded shadow-xs opacity-0 group-hover:opacity-100 transition">{{ $w['val'] }}h</span>
                        </div>
                        <span class="text-[10px] text-slate-400 mt-2 whitespace-nowrap">{{ $w['lbl'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- 2-Column Grid: Course Performance Table + Side Cards -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <!-- Left 2 Cols: Courses Performance Table -->
            <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-3.5 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                    <h3 class="text-sm font-bold text-slate-800">Courses</h3>
                    <a href="{{ route('courses.index') }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-800">All courses &rarr;</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-[10px] font-bold uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="p-3">Course</th>
                                <th class="p-3 text-center">Learners</th>
                                <th class="p-3 text-center">Avg progress</th>
                                <th class="p-3 text-center">Completed</th>
                                <th class="p-3 text-center">Need attention</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                            @foreach($courses as $c)
                                <tr class="hover:bg-slate-50/70 transition">
                                    <td class="p-3">
                                        <a href="{{ route('courses.edit', $c->id) }}" class="font-bold text-slate-900 hover:text-indigo-600">
                                            {{ $c->title }}
                                        </a>
                                        <div class="text-[10px] text-slate-400 mt-0.5">{{ $c->category_name ?? 'General' }} · {{ $c->level }}</div>
                                    </td>
                                    <td class="p-3 text-center font-bold text-slate-800">{{ $c->learners_count }}</td>
                                    <td class="p-3 text-center">
                                        <div class="inline-flex items-center space-x-1.5">
                                            <div class="w-12 bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                                <div class="bg-indigo-600 h-1.5 rounded-full" style="width: {{ min(100, $c->avg_progress) }}%"></div>
                                            </div>
                                            <span class="text-[11px] text-slate-600 font-bold">{{ $c->avg_progress }}%</span>
                                        </div>
                                    </td>
                                    <td class="p-3 text-center text-slate-600 font-bold">{{ $c->completed_pct }}%</td>
                                    <td class="p-3 text-center">
                                        @if($c->need_attention_count > 0)
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-100 text-rose-700">
                                                {{ $c->need_attention_count }}
                                            </span>
                                        @else
                                            <span class="text-slate-300">0</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Right Col: Needs Attention, Where learners stop, Recent enrolments -->
            <div class="space-y-4">
                <!-- Needs Attention -->
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                    <h4 class="text-xs font-black text-slate-800 uppercase tracking-wider mb-3 flex items-center">
                        <i class="fa-solid fa-triangle-exclamation text-amber-500 mr-1.5"></i> Needs attention
                    </h4>
                    <div class="space-y-2 text-xs">
                        <div class="flex items-center justify-between p-2 rounded-lg bg-rose-50 border border-rose-200 text-rose-800">
                            <span><b>{{ $overdueCount }}</b> required courses are overdue</span>
                            <a href="{{ route('courses.reports', ['status' => 'overdue']) }}" class="text-[10px] font-bold underline">Review</a>
                        </div>
                        <div class="flex items-center justify-between p-2 rounded-lg bg-amber-50 border border-amber-200 text-amber-800">
                            <span><b>{{ $atRiskCount }}</b> learners are at risk</span>
                            <a href="{{ route('courses.reports', ['status' => 'at_risk']) }}" class="text-[10px] font-bold underline">Review</a>
                        </div>
                        <div class="flex items-center justify-between p-2 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-800">
                            <span><b>{{ $pendingMarkingCount }}</b> answers and hand-ins to mark</span>
                            <a href="{{ route('courses.marking') }}" class="text-[10px] font-bold underline">Mark</a>
                        </div>
                        <div class="flex items-center justify-between p-2 rounded-lg bg-slate-50 border border-slate-200 text-slate-700">
                            <span><b>{{ $pendingCertificatesCount }}</b> certificates waiting for approval</span>
                            <a href="{{ route('courses.certificates', ['status' => 'pending']) }}" class="text-[10px] font-bold underline">View</a>
                        </div>
                    </div>
                </div>

                <!-- Where learners stop -->
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                    <h4 class="text-xs font-black text-slate-800 uppercase tracking-wider mb-1">Where learners stop</h4>
                    <p class="text-[10px] text-slate-400 mb-3">The last lesson finished by learners who then went quiet.</p>
                    <div class="divide-y divide-slate-100 text-xs">
                        @foreach($dropOffLessons as $d)
                            <div class="py-2 flex items-center justify-between">
                                <div class="pr-2">
                                    <div class="font-bold text-slate-800 truncate">{{ $d['title'] }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $d['course'] }}</div>
                                </div>
                                <span class="px-2 py-0.5 rounded text-[11px] font-black bg-slate-100 text-slate-700">{{ $d['count'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Recent Enrolments -->
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                    <h4 class="text-xs font-black text-slate-800 uppercase tracking-wider mb-3">Recent enrolments</h4>
                    <div class="divide-y divide-slate-100 text-xs">
                        @forelse($recentEnrolments as $e)
                            <div class="py-2 flex items-center justify-between">
                                <div>
                                    <div class="font-bold text-slate-800">{{ $e->learner_name }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $e->course->title ?? '' }}</div>
                                </div>
                                <span class="text-[10px] text-slate-400">{{ $e->created_at->diffForHumans() }}</span>
                            </div>
                        @empty
                            <div class="text-slate-400 py-2 text-center">No recent enrolments</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

