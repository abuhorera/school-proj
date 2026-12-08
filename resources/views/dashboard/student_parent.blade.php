@extends('layouts.app')

@section('title', 'Student & Parent Portal')

@section('content')
<div class="space-y-6">
    <!-- Welcome Banner -->
    <x-glass-banner
        theme="purple"
        :eyebrow="$user->isParent() ? 'Parent / Guardian Portal' : 'Student Portal'"
        :title="'Welcome, ' . $user->name"
        :subtitle="($school?->name ?? 'School Portal') . ($currentSession ? ' • Session ' . $currentSession->name : '')"
        icon="fa-solid fa-user-graduate"
    >
        <x-slot:actions>
            @if($students->count() > 1)
                <form method="GET" action="{{ route('dashboard') }}" class="flex items-center space-x-2 text-xs">
                    <label for="dashboard-student-select" class="font-semibold text-purple-700">Child:</label>
                    <select id="dashboard-student-select" name="student_id" onchange="this.form.submit()" class="px-3 py-1.5 bg-white border border-purple-200 text-slate-800 rounded-full font-semibold text-xs">
                        @foreach($students as $st)
                            <option value="{{ $st->id }}" {{ $selectedStudent && $selectedStudent->id === $st->id ? 'selected' : '' }}>
                                {{ $st->full_name }} ({{ $st->admission_number }})
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif
            @if($selectedStudent)
                <a href="{{ route('portal.campus', ['student_id' => $selectedStudent->id]) }}" class="inline-flex items-center space-x-1.5 bg-white/95 hover:bg-white border border-purple-200 text-purple-700 text-xs font-bold px-3.5 py-2 rounded-full shadow-xs transition">
                    <i class="fa-solid fa-id-card"></i>
                    <span>ID Card</span>
                </a>
                <a href="{{ route('portal.progress-reports.index', ['student_id' => $selectedStudent->id]) }}" class="inline-flex items-center space-x-2 text-xs font-bold px-4 py-2 rounded-full hover:brightness-110 transition whitespace-nowrap" style="background: linear-gradient(135deg, #7c3aed 0%, #4f46e5 100%); color: #ffffff; box-shadow: 0 8px 20px -4px rgba(124, 58, 237, 0.45);">
                    <i class="fa-solid fa-file-invoice"></i>
                    <span>Annual Progress Reports</span>
                </a>
            @endif
        </x-slot:actions>
    </x-glass-banner>

    @if(!$selectedStudent)
        <div class="bg-white p-10 rounded-2xl border border-amber-200 bg-amber-50/40 text-center space-y-2 text-xs">
            <i class="fa-solid fa-user-clock text-3xl text-amber-500"></i>
            <h3 class="font-bold text-slate-800 text-sm">No Student Profile Linked Yet</h3>
            <p class="text-slate-600 max-w-md mx-auto">
                Your portal account (<span class="font-mono">{{ $user->email }}</span>) is not linked to a student profile yet. Please ask the School Admin to link your Admission Number or email.
            </p>
        </div>
    @else
        @php
            $academic = $portalData['academic'] ?? [];
            $attendance = $portalData['attendance'] ?? [];
            $fees = $portalData['fees'] ?? [];
            $todayTimetable = $portalData['todayTimetable'] ?? collect();
            $homeworks = $portalData['homeworks'] ?? collect();
            $pendingHomeworkCount = $portalData['pendingHomeworkCount'] ?? 0;
            $availableOnlineExams = $portalData['availableOnlineExams'] ?? 0;
            $pendingLeaves = $portalData['pendingLeaves'] ?? 0;
            $qParam = ['student_id' => $selectedStudent->id];
        @endphp

        <!-- Student Identity Strip -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex flex-wrap items-center justify-between gap-4 text-xs">
            <div class="flex items-center space-x-3.5">
                @if($selectedStudent->photo)
                    <img src="{{ asset('storage/' . $selectedStudent->photo) }}" alt="{{ $selectedStudent->full_name }}" class="w-12 h-12 rounded-xl object-cover border border-slate-200">
                @else
                    <div class="w-12 h-12 rounded-xl bg-purple-100 text-purple-700 flex items-center justify-center font-black text-base">
                        {{ strtoupper(substr($selectedStudent->first_name ?? 'S', 0, 1)) }}
                    </div>
                @endif
                <div>
                    <div class="font-black text-slate-900 text-sm">{{ $selectedStudent->full_name }}</div>
                    <div class="text-[11px] text-slate-500 mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5">
                        <span>Adm No: <strong class="font-mono text-slate-800">{{ $selectedStudent->admission_number }}</strong></span>
                        <span>•</span>
                        <span>Class: <strong class="text-slate-800">{{ $academic['class_name'] ?? '—' }} {{ !empty($academic['section_name']) ? '- ' . $academic['section_name'] : '' }}</strong></span>
                        <span>•</span>
                        <span>Roll No: <strong class="text-slate-800">{{ $selectedStudent->roll_number ?? '—' }}</strong></span>
                        @if($selectedStudent->house)
                            <span>•</span>
                            <span>House: <strong class="text-slate-800">{{ $selectedStudent->house->name }}</strong></span>
                        @endif
                    </div>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('portal.profile', $qParam) }}" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold transition">
                    <i class="fa-solid fa-user mr-1"></i>Profile
                </a>
                <a href="{{ route('portal.password.edit') }}" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold transition">
                    <i class="fa-solid fa-key mr-1"></i>Password
                </a>
            </div>
        </div>

        <!-- 4 Live KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <a href="{{ route('portal.attendance', $qParam) }}" class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs hover:border-emerald-300 transition block">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Attendance</span>
                    <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm"><i class="fa-solid fa-calendar-check"></i></span>
                </div>
                <div class="text-2xl font-black text-slate-900 mt-2">
                    {{ $attendance['percentage'] !== null ? $attendance['percentage'] . '%' : '—' }}
                </div>
                <div class="text-[11px] text-slate-500 mt-1">
                    {{ $attendance['present_days'] ?? 0 }} / {{ $attendance['total_days'] ?? 0 }} days present
                    @if($pendingLeaves > 0)
                        • <span class="text-amber-600 font-semibold">{{ $pendingLeaves }} pending leave</span>
                    @endif
                </div>
            </a>

            <a href="{{ route('portal.academics', $qParam) }}" class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs hover:border-blue-300 transition block">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Homework</span>
                    <span class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-sm"><i class="fa-solid fa-book-open-reader"></i></span>
                </div>
                <div class="text-2xl font-black text-slate-900 mt-2">{{ $pendingHomeworkCount }}</div>
                <div class="text-[11px] text-slate-500 mt-1">Pending assignment(s) to submit</div>
            </a>

            <a href="{{ route('portal.fees', $qParam) }}" class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs hover:border-rose-300 transition block">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Fee Balance Due</span>
                    <span class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center text-sm"><i class="fa-solid fa-wallet"></i></span>
                </div>
                <div class="text-2xl font-black {{ ($fees['total_balance'] ?? 0) > 0 ? 'text-rose-600' : 'text-emerald-600' }} mt-2">
                    ₹{{ number_format((float) ($fees['total_balance'] ?? 0), 2) }}
                </div>
                <div class="text-[11px] text-slate-500 mt-1">
                    Paid: ₹{{ number_format((float) ($fees['total_paid'] ?? 0), 2) }} • {{ $fees['receipt_count'] ?? 0 }} receipt(s)
                </div>
            </a>

            <a href="{{ route('portal.online-exams', $qParam) }}" class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs hover:border-purple-300 transition block">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Exams &amp; Tests</span>
                    <span class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center text-sm"><i class="fa-solid fa-laptop-code"></i></span>
                </div>
                <div class="text-2xl font-black text-slate-900 mt-2">{{ $availableOnlineExams }}</div>
                <div class="text-[11px] text-slate-500 mt-1">
                    Active CBT test(s) • {{ $publishedExams->count() }} published report(s)
                </div>
            </a>
        </div>

        <!-- Quick Portal Shortcuts -->
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3 text-xs">
            <a href="{{ route('portal.timetable', $qParam) }}" class="bg-white p-3 rounded-xl border border-slate-200/80 hover:border-indigo-400 text-center space-y-1.5 transition">
                <i class="fa-solid fa-calendar-week text-indigo-600 text-base"></i>
                <div class="font-bold text-slate-800 text-[11px]">Timetable</div>
            </a>
            <a href="{{ route('portal.attendance', $qParam) }}" class="bg-white p-3 rounded-xl border border-slate-200/80 hover:border-emerald-400 text-center space-y-1.5 transition">
                <i class="fa-solid fa-calendar-check text-emerald-600 text-base"></i>
                <div class="font-bold text-slate-800 text-[11px]">Attendance</div>
            </a>
            <a href="{{ route('portal.academics', $qParam) }}" class="bg-white p-3 rounded-xl border border-slate-200/80 hover:border-blue-400 text-center space-y-1.5 transition">
                <i class="fa-solid fa-book text-blue-600 text-base"></i>
                <div class="font-bold text-slate-800 text-[11px]">Homework</div>
            </a>
            <a href="{{ route('portal.exam-schedule', $qParam) }}" class="bg-white p-3 rounded-xl border border-slate-200/80 hover:border-purple-400 text-center space-y-1.5 transition">
                <i class="fa-solid fa-id-badge text-purple-600 text-base"></i>
                <div class="font-bold text-slate-800 text-[11px]">Date Sheet &amp; Admit Card</div>
            </a>
            <a href="{{ route('portal.progress-reports.index', $qParam) }}" class="bg-white p-3 rounded-xl border border-slate-200/80 hover:border-purple-400 text-center space-y-1.5 transition">
                <i class="fa-solid fa-file-invoice text-purple-600 text-base"></i>
                <div class="font-bold text-slate-800 text-[11px]">Report Cards</div>
            </a>
            <a href="{{ route('portal.online-exams', $qParam) }}" class="bg-white p-3 rounded-xl border border-slate-200/80 hover:border-cyan-400 text-center space-y-1.5 transition">
                <i class="fa-solid fa-laptop-code text-cyan-600 text-base"></i>
                <div class="font-bold text-slate-800 text-[11px]">Online Exams</div>
            </a>
            <a href="{{ route('portal.courses', $qParam) }}" class="bg-white p-3 rounded-xl border border-slate-200/80 hover:border-indigo-400 text-center space-y-1.5 transition">
                <i class="fa-solid fa-graduation-cap text-indigo-600 text-base"></i>
                <div class="font-bold text-slate-800 text-[11px]">Courses (LMS)</div>
            </a>
            <a href="{{ route('portal.fees', $qParam) }}" class="bg-white p-3 rounded-xl border border-slate-200/80 hover:border-rose-400 text-center space-y-1.5 transition">
                <i class="fa-solid fa-receipt text-rose-600 text-base"></i>
                <div class="font-bold text-slate-800 text-[11px]">Fee Receipts</div>
            </a>
            <a href="{{ route('portal.engagement', $qParam) }}" class="bg-white p-3 rounded-xl border border-slate-200/80 hover:border-amber-400 text-center space-y-1.5 transition">
                <i class="fa-solid fa-comments text-amber-600 text-base"></i>
                <div class="font-bold text-slate-800 text-[11px]">PTM &amp; Helpdesk</div>
            </a>
            <a href="{{ route('portal.campus', $qParam) }}" class="bg-white p-3 rounded-xl border border-slate-200/80 hover:border-slate-400 text-center space-y-1.5 transition">
                <i class="fa-solid fa-id-card text-slate-700 text-base"></i>
                <div class="font-bold text-slate-800 text-[11px]">Campus &amp; ID</div>
            </a>
            @if($user->isParent())
            <a href="{{ route('portal.parent.transport', $qParam) }}" class="bg-white p-3 rounded-xl border border-amber-200/80 hover:border-amber-400 text-center space-y-1.5 transition">
                <i class="fa-solid fa-bus text-amber-600 text-base"></i>
                <div class="font-bold text-slate-800 text-[11px]">Bus &amp; Boarding</div>
            </a>
            <a href="{{ route('portal.parent.gate-passes', $qParam) }}" class="bg-white p-3 rounded-xl border border-amber-200/80 hover:border-amber-400 text-center space-y-1.5 transition">
                <i class="fa-solid fa-door-open text-amber-600 text-base"></i>
                <div class="font-bold text-slate-800 text-[11px]">Early Pickup Pass</div>
            </a>
            <a href="{{ route('portal.parent.daily-reports', $qParam) }}" class="bg-white p-3 rounded-xl border border-amber-200/80 hover:border-amber-400 text-center space-y-1.5 transition">
                <i class="fa-solid fa-clipboard-list text-amber-600 text-base"></i>
                <div class="font-bold text-slate-800 text-[11px]">Daily Reports</div>
            </a>
            <a href="{{ route('portal.parent.consents', $qParam) }}" class="bg-white p-3 rounded-xl border border-amber-200/80 hover:border-amber-400 text-center space-y-1.5 transition">
                <i class="fa-solid fa-shield-halved text-amber-600 text-base"></i>
                <div class="font-bold text-slate-800 text-[11px]">Consents</div>
            </a>
            @endif
        </div>

        @if($user->isParent())
            @php
                $todayBoarding = $portalData['todayBoarding'] ?? null;
                $transportAssignment = $portalData['transportAssignment'] ?? null;
                $canteenWallet = $portalData['canteenWallet'] ?? null;
                $upcomingPtm = $portalData['upcomingPtm'] ?? null;
                $pendingGatePasses = $portalData['pendingGatePasses'] ?? 0;
                $pendingConcessions = $portalData['pendingConcessions'] ?? 0;
            @endphp
            <!-- Parent Safety, Transport & Engagement Strip -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                <a href="{{ route('portal.parent.transport', $qParam) }}" class="bg-white p-4 rounded-2xl border border-amber-200/70 shadow-xs hover:border-amber-400 transition block">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Transport Today</span>
                        <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center"><i class="fa-solid fa-bus"></i></span>
                    </div>
                    <div class="font-black text-slate-900 text-sm mt-2">
                        @if($todayBoarding)
                            {{ $todayBoarding->trip_type }}: {{ $todayBoarding->status }}
                        @elseif($transportAssignment)
                            {{ $transportAssignment->route?->display_name ?? 'Assigned Route' }}
                        @else
                            Not Enrolled
                        @endif
                    </div>
                    <div class="text-[11px] text-slate-500 mt-1">
                        @if($todayBoarding)
                            Recorded {{ $todayBoarding->time ?? 'today' }}
                        @elseif($transportAssignment)
                            Stop: {{ $transportAssignment->stop?->name ?? $transportAssignment->stop?->stop_name ?? 'Assigned' }}
                        @else
                            Day commuter / self drop
                        @endif
                    </div>
                </a>

                <a href="{{ route('portal.campus', $qParam) }}" class="bg-white p-4 rounded-2xl border border-emerald-200/70 shadow-xs hover:border-emerald-400 transition block">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Canteen Wallet</span>
                        <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center"><i class="fa-solid fa-utensils"></i></span>
                    </div>
                    <div class="font-black text-slate-900 text-lg mt-1.5">
                        {{ $canteenWallet ? '₹' . number_format((float) $canteenWallet->balance, 2) : '—' }}
                    </div>
                    <div class="text-[11px] text-slate-500 mt-1">
                        {{ $canteenWallet ? 'Daily limit: ₹' . number_format((float) ($canteenWallet->parent_daily_limit ?? $canteenWallet->daily_limit), 2) : 'No canteen wallet linked' }}
                    </div>
                </a>

                <a href="{{ route('portal.parent.gate-passes', $qParam) }}" class="bg-white p-4 rounded-2xl border border-cyan-200/70 shadow-xs hover:border-cyan-400 transition block">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Pickup &amp; Gate Pass</span>
                        <span class="w-8 h-8 rounded-lg bg-cyan-50 text-cyan-600 flex items-center justify-center"><i class="fa-solid fa-door-open"></i></span>
                    </div>
                    <div class="font-black text-slate-900 text-lg mt-1.5">{{ $pendingGatePasses }} Pending</div>
                    <div class="text-[11px] text-slate-500 mt-1">Request early pickup or authorized escort</div>
                </a>

                <a href="{{ route('portal.engagement', $qParam) }}" class="bg-white p-4 rounded-2xl border border-indigo-200/70 shadow-xs hover:border-indigo-400 transition block">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Upcoming PTM</span>
                        <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center"><i class="fa-solid fa-handshake"></i></span>
                    </div>
                    <div class="font-black text-slate-900 text-sm mt-2 truncate">
                        {{ $upcomingPtm ? $upcomingPtm->title : 'No PTM Scheduled' }}
                    </div>
                    <div class="text-[11px] text-slate-500 mt-1">
                        {{ $upcomingPtm?->meeting_date ? \Carbon\Carbon::parse($upcomingPtm->meeting_date)->format('d M Y') . ' • Confirm RSVP' : ($pendingConcessions > 0 ? $pendingConcessions . ' fee concession pending' : 'View PTM & Helpdesk') }}
                    </div>
                </a>
            </div>
        @endif

        <!-- Today's Timetable + Recent Homework + Notices -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Today's Timetable -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="font-bold text-slate-800 text-sm">Today's Classes ({{ $portalData['todayName'] ?? now()->format('l') }})</h2>
                        <p class="text-[11px] text-slate-500">{{ $academic['class_name'] ?? 'Class' }} {{ !empty($academic['section_name']) ? '- ' . $academic['section_name'] : '' }}</p>
                    </div>
                    <a href="{{ route('portal.timetable', $qParam) }}" class="text-xs font-bold text-indigo-600 hover:underline">Full Week</a>
                </div>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($todayTimetable as $slot)
                        <div class="p-3.5 flex items-center justify-between gap-3">
                            <div>
                                <div class="font-bold text-slate-800">
                                    {{ $slot->timeSlot?->is_break ? ($slot->timeSlot?->name ?? 'Break') : ($slot->subject?->name ?? 'Free Period') }}
                                </div>
                                <div class="text-[11px] text-slate-500">
                                    {{ $slot->timeSlot?->name ?? 'Period' }}
                                    @if($slot->teacher) • {{ $slot->teacher->first_name }} {{ $slot->teacher->last_name }} @endif
                                    @if($slot->room_number) • Room {{ $slot->room_number }} @endif
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 font-mono text-[10px] shrink-0">
                                {{ $slot->timeSlot?->start_time ? \Carbon\Carbon::parse($slot->timeSlot->start_time)->format('H:i') : '' }}
                            </span>
                        </div>
                    @empty
                        <div class="p-8 text-center text-slate-400 text-xs">
                            No periods scheduled for today.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Recent Homework -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="font-bold text-slate-800 text-sm">Recent Homework</h2>
                        <p class="text-[11px] text-slate-500">Latest class assignments</p>
                    </div>
                    <a href="{{ route('portal.academics', $qParam) }}" class="text-xs font-bold text-blue-600 hover:underline">View All</a>
                </div>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($homeworks as $hw)
                        <div class="p-3.5 space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-slate-800">{{ $hw->title }}</span>
                                <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 font-semibold text-[10px]">{{ $hw->subject?->name ?? 'Subject' }}</span>
                            </div>
                            <div class="text-[11px] text-slate-500">
                                Due: <strong>{{ $hw->due_date ? \Carbon\Carbon::parse($hw->due_date)->format('d M Y') : '—' }}</strong>
                            </div>
                        </div>
                    @empty
                        <div class="p-8 text-center text-slate-400 text-xs">
                            No homework assigned yet.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Notices -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="font-bold text-slate-800 text-sm">School Notices</h2>
                        <p class="text-[11px] text-slate-500">Announcements for students &amp; parents</p>
                    </div>
                    <a href="{{ route('portal.notices', $qParam) }}" class="text-xs font-bold text-amber-600 hover:underline">All Notices</a>
                </div>
                <div class="p-4 space-y-2.5 text-xs">
                    @forelse($notices as $n)
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                            <div class="font-bold text-slate-800">{{ $n->title }}</div>
                            <div class="text-[11px] text-slate-500 mt-0.5">{{ \Illuminate\Support\Str::limit($n->content ?? $n->description ?? '', 95) }}</div>
                        </div>
                    @empty
                        <p class="text-slate-400 text-xs text-center py-6">No active notices.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Quick Portal AI Study Assistant -->
        <div class="bg-white rounded-2xl border border-indigo-200/80 shadow-xs p-4 space-y-3 text-xs">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-2">
                    <span class="w-7 h-7 rounded-lg bg-indigo-600 text-white flex items-center justify-center"><i class="fa-solid fa-wand-magic-sparkles"></i></span>
                    <div>
                        <h3 class="font-bold text-slate-800 text-sm">AI Study &amp; Progress Assistant</h3>
                        <p class="text-[11px] text-slate-500">Ask about published marks, attendance, or study tips for {{ $selectedStudent->first_name }}</p>
                    </div>
                </div>
                <a href="{{ route('portal.progress-reports.index', $qParam) }}" class="text-[11px] font-bold text-indigo-600 hover:underline">Full Report &amp; AI</a>
            </div>
            <form id="dashboardPortalAiForm" class="flex items-center gap-2">
                <input type="text" id="dashboardPortalAiInput" placeholder="e.g. How can I improve my weakest subject?" maxlength="1000"
                       class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl transition">Ask AI</button>
            </form>
            <div id="dashboardPortalAiReply" class="hidden p-3 rounded-xl bg-indigo-50/70 border border-indigo-100 text-slate-800 whitespace-pre-line"></div>
        </div>
        @push('scripts')
        <script>
        (function () {
            var form = document.getElementById('dashboardPortalAiForm');
            var input = document.getElementById('dashboardPortalAiInput');
            var box = document.getElementById('dashboardPortalAiReply');
            if (!form || !input || !box) return;
            form.addEventListener('submit', async function (e) {
                e.preventDefault();
                var msg = input.value.trim();
                if (!msg) return;
                box.classList.remove('hidden');
                box.textContent = 'Thinking...';
                try {
                    var res = await fetch("{{ route('portal.ai-helper') }}", {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                        body: JSON.stringify({ message: msg, student_id: {{ $selectedStudent->id }} })
                    });
                    var data = await res.json();
                    box.textContent = data.ok ? data.reply : (data.message || 'AI Helper is unavailable.');
                } catch (err) {
                    box.textContent = 'Could not reach AI Helper.';
                }
            });
        })();
        </script>
        @endpush
    @endif
</div>
@endsection
