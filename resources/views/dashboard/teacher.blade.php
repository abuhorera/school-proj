@extends('layouts.app')

@section('title', 'Teacher Workspace - Faculty Portal')

@section('content')
<div class="space-y-6">

    <!-- Faculty Greeting Banner -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 rounded-2xl p-5 text-white shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-indigo-500/20 text-indigo-300 border border-indigo-400/30">
                    Faculty Portal
                </span>
                @if($currentSession)
                    <span class="text-[11px] text-slate-300 font-semibold">Session {{ $currentSession->name }}</span>
                @endif
            </div>
            <h1 class="text-xl md:text-2xl font-black tracking-tight mt-1">
                Welcome, {{ $staffProfile ? $staffProfile->full_name : $user->name }}
            </h1>
            <p class="text-xs text-slate-300 mt-0.5">
                @if($staffProfile)
                    {{ $staffProfile->designation ?? 'Teacher' }} • {{ $staffProfile->department ?? 'Academics' }} • Emp ID: {{ $staffProfile->employee_id }}
                @else
                    {{ $user->email }} • Teacher Account
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @canmodule('exams', 'view')
            <a href="{{ route('exams.marks.entry') }}" class="inline-flex items-center space-x-1.5 bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold px-3.5 py-2 rounded-xl shadow-xs transition">
                <i class="fa-solid fa-pen-to-square"></i>
                <span>Enter Subject Marks</span>
            </a>
            <a href="{{ route('exams.tabulation') }}" class="inline-flex items-center space-x-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold px-3.5 py-2 rounded-xl shadow-xs transition">
                <i class="fa-solid fa-table"></i>
                <span>Tabulation Sheet</span>
            </a>
            @endcanmodule
            @moduleAction('daily_reports', 'view')
            <a href="{{ route('daily-reports.edit') }}" class="inline-flex items-center space-x-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-3.5 py-2 rounded-xl shadow-xs transition">
                <i class="fa-solid fa-book-open"></i>
                <span>Fill Daily Report</span>
            </a>
            @endmoduleAction
            @canmodule('academics', 'view')
            <a href="{{ route('attendance.index') }}" class="inline-flex items-center space-x-1.5 bg-white/10 hover:bg-white/20 text-white text-xs font-semibold px-3.5 py-2 rounded-xl border border-white/15 transition">
                <i class="fa-solid fa-clipboard-check"></i>
                <span>Mark Attendance</span>
            </a>
            @endcanmodule
        </div>
    </div>

    @if(!$staffProfile)
    <div class="p-4 bg-amber-50 border border-amber-200 rounded-2xl flex items-start space-x-3 text-xs text-amber-900">
        <i class="fa-solid fa-triangle-exclamation text-amber-600 text-base mt-0.5"></i>
        <div>
            <div class="font-bold">Staff Faculty Profile Not Linked Yet</div>
            <p class="text-amber-800 mt-0.5">
                Your login (<span class="font-mono">{{ $user->email }}</span>) is not linked to a Staff record yet. Ask your School Admin to create/link your Staff profile with this email and assign your subjects in <strong>Academics → Assign Subject Teacher</strong>.
            </p>
        </div>
    </div>
    @endif

    <!-- Summary KPI Row -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Assigned Subjects</div>
            <div class="text-2xl font-black text-purple-700 mt-1">{{ $assignments->count() }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Class-Section-Subject slots</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Class Teacher Of</div>
            <div class="text-2xl font-black text-emerald-700 mt-1">{{ $inChargeSections->count() }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">{{ $inChargeSections->count() > 0 ? 'In-charge sections' : 'Subject teacher only' }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Active / Recent Exams</div>
            <div class="text-2xl font-black text-indigo-700 mt-1">{{ $activeExams->count() }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Ready for evaluation</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Module Grants</div>
            <div class="text-2xl font-black text-slate-800 mt-1">{{ count($user->visibleModules()) }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Enabled ERP modules</div>
        </div>
    </div>

    <!-- Main Grid: My Assigned Subjects + Class Teacher Duties -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left 2 Cols: My Assigned Subjects for Marks Entry -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between bg-purple-50/40">
                <div>
                    <h2 class="font-bold text-slate-800 text-sm flex items-center space-x-2">
                        <i class="fa-solid fa-book-open-reader text-purple-600"></i>
                        <span>My Assigned Subjects (Marks Entry)</span>
                    </h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">You can enter and update student marks only for the classes, sections, and subjects assigned to you below.</p>
                </div>
            </div>

            @if($assignments->isEmpty())
                <div class="p-10 text-center text-slate-400 text-xs space-y-2">
                    <i class="fa-solid fa-chalkboard text-3xl text-slate-300"></i>
                    <p class="font-semibold text-slate-600">No subjects assigned to your faculty profile yet.</p>
                    <p>Once the School Admin maps your subjects under <strong>Academics → Assign Subject Teacher</strong>, your classes and quick "Enter Marks" links will appear here.</p>
                </div>
            @else
                @php $defaultExam = $activeExams->first(); @endphp
                <div class="divide-y divide-slate-100">
                    @foreach($assignments as $asg)
                    <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/70 transition">
                        <div>
                            <div class="flex items-center space-x-2">
                                <span class="px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 font-bold text-[11px]">
                                    {{ $asg->schoolClass->name ?? 'Class' }}
                                    {{ $asg->section ? ' - Section ' . $asg->section->name : ' (All Sections)' }}
                                </span>
                                <span class="font-bold text-slate-800 text-sm">{{ $asg->subject->name ?? 'Subject' }}</span>
                                @if($asg->subject?->code)
                                    <span class="text-[10px] font-mono text-slate-400">({{ $asg->subject->code }})</span>
                                @endif
                            </div>
                        </div>
                        <div class="flex items-center space-x-2">
                            @canmodule('exams', 'view')
                            <a href="{{ route('exams.marks.entry', array_filter([
                                'exam_id' => $defaultExam?->id,
                                'class_id' => $asg->class_id,
                                'section_id' => $asg->section_id,
                                'subject_id' => $asg->subject_id,
                            ])) }}" class="px-3 py-1.5 bg-purple-600 hover:bg-purple-700 text-white rounded-lg text-xs font-bold transition flex items-center space-x-1.5">
                                <i class="fa-solid fa-pen-nib text-[10px]"></i>
                                <span>Enter Marks</span>
                            </a>
                            <a href="{{ route('exams.tabulation', array_filter([
                                'exam_id' => $defaultExam?->id,
                                'class_id' => $asg->class_id,
                                'section_id' => $asg->section_id,
                            ])) }}" class="px-3 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg text-xs font-bold transition flex items-center space-x-1.5">
                                <i class="fa-solid fa-table text-[10px]"></i>
                                <span>Tabulation</span>
                            </a>
                            @endcanmodule
                        </div>
                    </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Right 1 Col: Today's Daily Report + Class Teacher Duties + Notices -->
        <div class="space-y-6">
            @moduleAction('daily_reports', 'view')
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-4 border-b border-slate-100 bg-indigo-50/40 flex items-center justify-between">
                    <div>
                        <h2 class="font-bold text-slate-800 text-sm flex items-center space-x-2">
                            <i class="fa-solid fa-book-open text-indigo-600"></i>
                            <span>Today's Daily Report</span>
                        </h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">{{ now()->format('l, d M Y') }}</p>
                    </div>
                    @php
                        $drStatus = ($todayDailyReport ?? null)?->status ?? 'not_started';
                        $drBadge = [
                            'draft' => 'bg-amber-100 text-amber-800',
                            'submitted' => 'bg-indigo-100 text-indigo-800',
                            'approved' => 'bg-emerald-100 text-emerald-800',
                            'returned' => 'bg-rose-100 text-rose-800',
                        ][$drStatus] ?? 'bg-slate-100 text-slate-600';
                    @endphp
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $drBadge }}">
                        {{ str_replace('_', ' ', $drStatus) }}
                    </span>
                </div>
                <div class="p-4 space-y-3 text-xs">
                    @if(($returnedDailyReport ?? null))
                        <div class="p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-[11px]">
                            <strong>Returned Report ({{ $returnedDailyReport->report_date?->format('d M') }}):</strong>
                            {{ $returnedDailyReport->reviewer_remarks ?: 'Needs revision.' }}
                            <a href="{{ route('daily-reports.edit', ['date' => $returnedDailyReport->report_date?->toDateString()]) }}" class="underline font-bold ml-1">Fix Now</a>
                        </div>
                    @endif
                    <div class="flex items-center justify-between text-slate-600">
                        <span>Logged Periods Today:</span>
                        <strong>{{ ($todayDailyReport ?? null) ? $todayDailyReport->entries->count() : 0 }}</strong>
                    </div>
                    <div class="flex items-center space-x-2">
                        <a href="{{ route('daily-reports.edit') }}" class="flex-1 text-center py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-lg transition">
                            {{ ($todayDailyReport ?? null) ? 'Open Today\'s Log' : 'Start Daily Report' }}
                        </a>
                        <a href="{{ route('daily-reports.index') }}" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-lg">
                            History
                        </a>
                    </div>
                </div>
            </div>
            @endmoduleAction

            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-4 border-b border-slate-100 bg-emerald-50/40">
                    <h2 class="font-bold text-slate-800 text-sm flex items-center space-x-2">
                        <i class="fa-solid fa-user-check text-emerald-600"></i>
                        <span>Class Teacher Duties</span>
                    </h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">Co-Scholastic, Discipline, Attendance &amp; Remarks</p>
                </div>

                @if($inChargeSections->isEmpty())
                    <div class="p-6 text-center text-slate-400 text-xs">
                        You are not assigned as Section In-Charge (Class Teacher) for any section.
                    </div>
                @else
                    <div class="p-4 space-y-3">
                        @foreach($inChargeSections as $sec)
                        <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/60 space-y-2">
                            <div class="font-bold text-slate-800 text-xs">
                                {{ $sec->schoolClass->name ?? 'Class' }} — Section {{ $sec->name }}
                            </div>
                            @canmodule('exams', 'view')
                            <div class="flex flex-wrap gap-1.5 text-[11px]">
                                <a href="{{ route('exams.cocurricular', ['class_id' => $sec->class_id, 'section_id' => $sec->id]) }}" class="px-2 py-1 bg-white border border-slate-200 hover:border-purple-300 rounded font-semibold text-purple-700">
                                    Co-Scholastic &amp; Discipline
                                </a>
                                <a href="{{ route('exams.marksheet.remarks', ['class_id' => $sec->class_id, 'section_id' => $sec->id]) }}" class="px-2 py-1 bg-white border border-slate-200 hover:border-emerald-300 rounded font-semibold text-emerald-700">
                                    Remarks &amp; Attendance
                                </a>
                                <a href="{{ route('exams.marksheet.index', ['class_id' => $sec->class_id, 'section_id' => $sec->id]) }}" class="px-2 py-1 bg-white border border-slate-200 hover:border-indigo-300 rounded font-semibold text-indigo-700">
                                    Report Cards
                                </a>
                                <a href="{{ route('exams.tabulation', ['class_id' => $sec->class_id, 'section_id' => $sec->id, 'view_mode' => 'register']) }}" class="px-2 py-1 bg-white border border-slate-200 hover:border-slate-400 rounded font-semibold text-slate-700">
                                    Tabulation Register
                                </a>
                            </div>
                            @endcanmodule
                        </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Notice Board -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4">
                <h3 class="font-bold text-slate-800 text-xs uppercase tracking-wider mb-3">School Notices</h3>
                <div class="space-y-2.5 text-xs">
                    @forelse($notices as $n)
                        <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100">
                            <div class="font-bold text-slate-800">{{ $n->title }}</div>
                            <div class="text-[11px] text-slate-500 mt-0.5">{{ \Illuminate\Support\Str::limit($n->content ?? $n->description ?? '', 90) }}</div>
                        </div>
                    @empty
                        <p class="text-slate-400 text-xs">No active notices.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
