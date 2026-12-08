@extends('layouts.app')

@section('title', 'Online Courses & LMS Guide')

@section('content')
<link rel="stylesheet" href="{{ asset('css/courses.css') }}">

<div class="px-4 py-3 space-y-6">
    @include('courses._header', [
        'title' => 'Online Courses & LMS Guide',
        'subtitle' => 'Step-by-step operational manual for authoring courses, honest progress tracking, quizzes, and certificates.',
        'activeTab' => 'guide'
    ])

    <!-- Hero Glass Banner -->
    <x-glass-banner
        theme="indigo"
        eyebrow="Campus LMS &amp; Authoring Manual"
        title="Build Courses, Track Real Engagement &amp; Award Verified Certificates"
        subtitle="Complete operational SOP for school admins, instructors, office cashiers, and learners."
        version="SOP">
        <x-slot:iconSvg>
            <svg class="w-8 h-8 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
            </svg>
        </x-slot:iconSvg>
        <x-slot:meta>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                <i class="fa-solid fa-graduation-cap text-[10px] text-amber-600"></i> Self-Paced + Honest Tracking
            </span>
        </x-slot:meta>
        <x-slot:actions>
            <a href="{{ route('courses.index') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white hover:bg-indigo-50 text-indigo-700 font-bold text-xs border border-indigo-200/90 shadow-2xs transition whitespace-nowrap">
                <i class="fa-solid fa-graduation-cap text-[11px] text-indigo-600"></i> Courses Directory
            </a>
            <a href="{{ route('courses.learn') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-white text-xs font-bold transition whitespace-nowrap hover:brightness-110"
               style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%); box-shadow: 0 6px 16px -4px rgba(234, 88, 12, 0.4);">
                <i class="fa-solid fa-play text-[11px]"></i> Open My Learning
            </a>
        </x-slot:actions>
    </x-glass-banner>

    <!-- 12-Col Guide Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left 8 Cols: Detailed SOP Cards -->
        <div class="lg:col-span-8 space-y-5">
            <!-- 1. Build a Course -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-6 space-y-4">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <h2 class="text-sm font-black text-slate-900 flex items-center gap-2">
                        <span class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs"><i class="fa-solid fa-hammer"></i></span>
                        <span>1. Build &amp; Publish a Course</span>
                    </h2>
                    <a href="{{ route('courses.index') }}" class="text-xs font-bold text-indigo-600 hover:underline">Courses Studio &rarr;</a>
                </div>
                <div class="space-y-3 text-xs text-slate-600">
                    <div class="flex items-start gap-3">
                        <span class="w-6 h-6 rounded-full bg-indigo-600 text-white font-black text-[11px] flex items-center justify-center shrink-0">1</span>
                        <div><strong class="text-slate-800">Create a Draft:</strong> Go to <em>Courses &rarr; New Course</em>. Courses begin as private drafts until you publish.</div>
                    </div>
                    <div class="flex items-start gap-3">
                        <span class="w-6 h-6 rounded-full bg-indigo-600 text-white font-black text-[11px] flex items-center justify-center shrink-0">2</span>
                        <div><strong class="text-slate-800">Add Sections &amp; Lessons:</strong> Add YouTube/Vimeo/MP4 videos, rich-text notes, PDFs, audio, interactive quizzes, or assignments.</div>
                    </div>
                    <div class="flex items-start gap-3">
                        <span class="w-6 h-6 rounded-full bg-indigo-600 text-white font-black text-[11px] flex items-center justify-center shrink-0">3</span>
                        <div><strong class="text-slate-800">Configure Drip &amp; Audience:</strong> Open chapters immediately, N days after enrolment, or on a calendar date; scope visibility to specific classes, staff, or whole school.</div>
                    </div>
                    <div class="flex items-start gap-3">
                        <span class="w-6 h-6 rounded-full bg-indigo-600 text-white font-black text-[11px] flex items-center justify-center shrink-0">4</span>
                        <div><strong class="text-slate-800">Preview &amp; Publish:</strong> Use <em>Preview</em> to verify learner playback before publishing live.</div>
                    </div>
                </div>
            </div>

            <!-- 2. Tests & Assignments -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-6 space-y-3">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <h2 class="text-sm font-black text-slate-900 flex items-center gap-2">
                        <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xs"><i class="fa-solid fa-list-check"></i></span>
                        <span>2. Quizzes, Assignments &amp; Marking Queue</span>
                    </h2>
                    <a href="{{ route('courses.marking') }}" class="text-xs font-bold text-indigo-600 hover:underline">Marking Queue &rarr;</a>
                </div>
                <ul class="space-y-2 text-xs text-slate-600 list-disc pl-5 leading-relaxed">
                    <li><strong class="text-slate-800">Objective Quizzes:</strong> Graded automatically on submission with configurable pass thresholds.</li>
                    <li><strong class="text-slate-800">Assignments &amp; Projects:</strong> Typed submissions arrive directly in the <strong>Marking Queue</strong> where instructors award marks and written feedback.</li>
                    <li><strong class="text-slate-800">Linear Progression:</strong> Optionally enforce sequential unlocks so learners finish prerequisite lessons and pass gate quizzes first.</li>
                </ul>
            </div>

            <!-- 3. Enrolments & Honest Progress -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-6 space-y-3">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <h2 class="text-sm font-black text-slate-900 flex items-center gap-2">
                        <span class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs"><i class="fa-solid fa-stopwatch"></i></span>
                        <span>3. Enrolments &amp; Honest Progress Tracking</span>
                    </h2>
                    <a href="{{ route('courses.reports') }}" class="text-xs font-bold text-indigo-600 hover:underline">Learner Reports &rarr;</a>
                </div>
                <ul class="space-y-2 text-xs text-slate-600 list-disc pl-5 leading-relaxed">
                    <li><strong class="text-slate-800">Verified Watch Time:</strong> Videos count completion once learners actually watch the configured % (90% by default) — fast-forwarding is ignored.</li>
                    <li><strong class="text-slate-800">Whole-Class Enrolment:</strong> Assign required courses with target due dates directly from the <em>Learners</em> tab, or sell paid courses at the office desk.</li>
                    <li><strong class="text-slate-800">Real-Time Analytics:</strong> Track overdue, at-risk, and behind learners in <em>Learner Reports</em> with one-click CSV export.</li>
                </ul>
            </div>

            <!-- 4. Certificates & Office Orders -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-6 space-y-3">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <h2 class="text-sm font-black text-slate-900 flex items-center gap-2">
                        <span class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-xs"><i class="fa-solid fa-award"></i></span>
                        <span>4. Certificates &amp; Cashier Accounting</span>
                    </h2>
                    <a href="{{ route('courses.certificates') }}" class="text-xs font-bold text-indigo-600 hover:underline">Certificates &rarr;</a>
                </div>
                <ul class="space-y-2 text-xs text-slate-600 list-disc pl-5 leading-relaxed">
                    <li><strong class="text-slate-800">Official Certificates:</strong> Approve, re-issue, revoke, or print A4 landscape certificates for completed learners.</li>
                    <li><strong class="text-slate-800">Paid Course Cashier:</strong> Accept Cash, UPI, Cheque, or NEFT under <em>Orders</em>, apply promo coupons, issue refunds (auto-revoking access), and post receipts to School Accounts GL.</li>
                </ul>
            </div>
        </div>

        <!-- Right 4 Cols: Learner Statuses, Roles & Quick Links -->
        <div class="lg:col-span-4 space-y-5">
            <!-- Status Legend -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 space-y-3">
                <h2 class="text-xs font-black uppercase tracking-wider text-slate-800">Learner Status Legend</h2>
                <div class="flex flex-wrap gap-2 text-[11px] font-bold">
                    <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200"><i class="fa-solid fa-circle-check mr-1"></i> Completed</span>
                    <span class="px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-200"><i class="fa-solid fa-thumbs-up mr-1"></i> On Track</span>
                    <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200"><i class="fa-solid fa-person-running mr-1"></i> Behind</span>
                    <span class="px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 border border-rose-200"><i class="fa-solid fa-triangle-exclamation mr-1"></i> At Risk</span>
                    <span class="px-2.5 py-1 rounded-full bg-rose-100 text-rose-800 border border-rose-300"><i class="fa-solid fa-circle-exclamation mr-1"></i> Overdue</span>
                    <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 border border-slate-200"><i class="fa-solid fa-circle mr-1"></i> Not Started</span>
                </div>
            </div>

            <!-- Role Matrix -->
            <div class="bg-slate-900 text-white rounded-2xl p-5 shadow-md space-y-3">
                <div class="text-xs font-black uppercase tracking-wider text-amber-300 flex items-center gap-2">
                    <i class="fa-solid fa-shield-halved"></i> Roles &amp; Permissions
                </div>
                <div class="space-y-2.5 text-xs">
                    <div class="pb-2 border-b border-slate-800 flex justify-between gap-2">
                        <span class="text-slate-400">School Admin</span>
                        <span class="font-bold text-right">Full Studio &amp; Accounts</span>
                    </div>
                    <div class="pb-2 border-b border-slate-800 flex justify-between gap-2">
                        <span class="text-slate-400">Instructor</span>
                        <span class="font-bold text-right">Build &amp; Mark Hand-ins</span>
                    </div>
                    <div class="pb-2 border-b border-slate-800 flex justify-between gap-2">
                        <span class="text-slate-400">Cashier / Office</span>
                        <span class="font-bold text-right">Orders &amp; Refunds</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-400">Student / Staff</span>
                        <span class="font-bold text-right">My Learning Portal</span>
                    </div>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 space-y-2">
                <h2 class="text-xs font-black uppercase tracking-wider text-slate-800 mb-2">Quick Module Links</h2>
                <a href="{{ route('courses.dashboard') }}" class="flex items-center justify-between px-3 py-2 rounded-xl hover:bg-slate-50 text-xs font-bold text-slate-700 transition">
                    <span><i class="fa-solid fa-gauge-high text-indigo-500 mr-2"></i> Executive Dashboard</span>
                    <i class="fa-solid fa-chevron-right text-[10px] text-slate-400"></i>
                </a>
                <a href="{{ route('courses.orders') }}" class="flex items-center justify-between px-3 py-2 rounded-xl hover:bg-slate-50 text-xs font-bold text-slate-700 transition">
                    <span><i class="fa-solid fa-receipt text-emerald-500 mr-2"></i> Orders &amp; Cashier</span>
                    <i class="fa-solid fa-chevron-right text-[10px] text-slate-400"></i>
                </a>
                <a href="{{ route('courses.coupons') }}" class="flex items-center justify-between px-3 py-2 rounded-xl hover:bg-slate-50 text-xs font-bold text-slate-700 transition">
                    <span><i class="fa-solid fa-ticket text-amber-500 mr-2"></i> Promo Coupons</span>
                    <i class="fa-solid fa-chevron-right text-[10px] text-slate-400"></i>
                </a>
                <a href="{{ route('courses.settings') }}" class="flex items-center justify-between px-3 py-2 rounded-xl hover:bg-slate-50 text-xs font-bold text-slate-700 transition">
                    <span><i class="fa-solid fa-sliders text-slate-500 mr-2"></i> LMS Settings</span>
                    <i class="fa-solid fa-chevron-right text-[10px] text-slate-400"></i>
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
