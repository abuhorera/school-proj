@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', 'Lesson Planner Operational Guide')

@section('content')
<div class="space-y-6">
    @include('lesson_plans.partials.subnav')

    <!-- Flash message alerts -->
    @if(session('success'))
    <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl flex items-center justify-between text-xs">
        <div class="flex items-center space-x-2">
            <i class="fa-solid fa-circle-check text-emerald-500 text-sm"></i>
            <span>{{ session('success') }}</span>
        </div>
        <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700"><i class="fa-solid fa-xmark"></i></button>
    </div>
    @endif

    <!-- Hero Operational Guide Banner -->
    <x-glass-banner
        theme="emerald"
        eyebrow="Operational Guide & Best Practices"
        title="Lesson Planner Workflow & Guide"
        subtitle="End-to-end guide for weekly planning, HOD & Principal approval routing, automatic Classwork Logbook sync, and CBSE inspection syllabus-completion reports."
    >
        <x-slot:iconSvg>
            <svg class="w-8 h-8" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <defs>
                    <linearGradient id="lpGuideGrad" x1="4" y1="6" x2="32" y2="30" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#059669"/>
                        <stop offset="100%" stop-color="#0d9488"/>
                    </linearGradient>
                </defs>
                <path d="M6 8.5C6 7.11929 7.11929 6 8.5 6H15.5C16.8807 6 18 7.11929 18 8.5V29C18 27.8954 17.1046 27 16 27H8.5C7.11929 27 6 25.8807 6 24.5V8.5Z" fill="url(#lpGuideGrad)" fill-opacity="0.14" stroke="url(#lpGuideGrad)" stroke-width="2" stroke-linejoin="round"/>
                <path d="M30 8.5C30 7.11929 28.8807 6 27.5 6H20.5C19.1193 6 18 7.11929 18 8.5V29C18 27.8954 18.8954 27 20 27H27.5C28.8807 27 30 25.8807 30 24.5V8.5Z" fill="url(#lpGuideGrad)" fill-opacity="0.08" stroke="url(#lpGuideGrad)" stroke-width="2" stroke-linejoin="round"/>
                <path d="M10 12H14M10 16H14M22 12H26" stroke="#059669" stroke-width="2" stroke-linecap="round"/>
                <path d="M21.5 18.5L23.2 20.2L26.5 16.5" stroke="#0d9488" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </x-slot:iconSvg>

        <x-slot:meta>
            <span class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-white/85 text-emerald-700 border border-emerald-200/80">
                <i class="fa-solid fa-shield-check text-[10px] text-emerald-600"></i>
                <span>CBSE Inspection Ready</span>
            </span>
        </x-slot:meta>

        <x-slot:actions>
            <a href="{{ route('lesson-plans.plans') }}"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full bg-white hover:bg-emerald-50 text-emerald-700 font-bold text-xs border border-emerald-200/90 shadow-2xs transition whitespace-nowrap">
                <i class="fa-solid fa-book-bookmark text-[11px] text-emerald-600"></i>
                <span>All Plans</span>
            </a>
            <a href="{{ route('lesson-plans.plans.create') }}"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full font-bold text-xs hover:brightness-110 transition whitespace-nowrap"
               style="background: linear-gradient(135deg, #059669 0%, #0d9488 100%); color: #ffffff; box-shadow: 0 6px 16px -4px rgba(5, 150, 105, 0.45);">
                <i class="fa-solid fa-plus text-[11px]"></i>
                <span>New Plan</span>
                <i class="fa-solid fa-chevron-right text-[10px] opacity-90"></i>
            </a>
        </x-slot:actions>
    </x-glass-banner>

    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left 8 Columns -->
        <div class="lg:col-span-8 space-y-6">
            <!-- Concept Explainer: Lesson Plan vs Classwork -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center space-x-2.5">
                        <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-arrows-spin"></i>
                        </div>
                        <div>
                            <h2 class="text-sm font-black text-slate-800">What is a lesson plan — and how is it different from Classwork?</h2>
                            <p class="text-[11px] text-slate-500">Understanding the closed-loop link between planning, teaching &amp; inspection reports</p>
                        </div>
                    </div>
                </div>
                <div class="p-6 space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        <div class="p-4 rounded-xl bg-emerald-50/60 border border-emerald-100">
                            <div class="flex items-center space-x-2 mb-1.5">
                                <span class="px-2 py-0.5 rounded-full bg-emerald-600 text-white text-[10px] font-bold uppercase tracking-wider">Before Week</span>
                                <span class="font-bold text-slate-800">Lesson Plan (Intent)</span>
                            </div>
                            <p class="text-slate-600 leading-relaxed">
                                Submitted <em>before</em> a teaching week — defines learning objectives, teaching methods, aids, homework, and syllabus topics you intend to cover.
                            </p>
                        </div>
                        <div class="p-4 rounded-xl bg-teal-50/60 border border-teal-100">
                            <div class="flex items-center space-x-2 mb-1.5">
                                <span class="px-2 py-0.5 rounded-full bg-teal-600 text-white text-[10px] font-bold uppercase tracking-wider">After Week</span>
                                <span class="font-bold text-slate-800">Classwork &amp; Logbook (Actual)</span>
                            </div>
                            <p class="text-slate-600 leading-relaxed">
                                Records what was <em>actually</em> taught. Marking planned topics covered after the week auto-feeds your logbook and the principal's <strong>syllabus-completion report</strong> (checked in CBSE inspections).
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- The Weekly 6-Step Flow -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-6">
                <div class="flex items-center justify-between mb-5">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-600">Step-by-Step Lifecycle</span>
                        <h3 class="text-sm font-black text-slate-800 mt-0.5">The Weekly Flow</h3>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold">6 Stages</span>
                </div>

                @php
                    $flowSteps = [
                        ['num' => 1, 'title' => 'Plan (teacher)', 'badge' => 'Draft', 'badgeCls' => 'bg-slate-100 text-slate-600', 'desc' => 'Create a plan per subject/section/week. Pick chapters & topics from the syllabus, set learning objectives, choose teaching methods and aids, and add homework. Planned periods auto-suggest from your timetable — save as a draft and edit anytime.'],
                        ['num' => 2, 'title' => 'Submit', 'badge' => 'Routing', 'badgeCls' => 'bg-sky-50 text-sky-700', 'desc' => 'One click sends it for review. If your school uses HODs, it goes to your department head first, then the principal; otherwise straight to the principal. Once submitted, editing locks unless returned.'],
                        ['num' => 3, 'title' => 'Review (HOD, optional)', 'badge' => 'Optional', 'badgeCls' => 'bg-cyan-50 text-cyan-700', 'desc' => 'The department head approves (forwarding to the principal) or returns the plan with comments on specific sections.'],
                        ['num' => 4, 'title' => 'Approve (principal)', 'badge' => 'Sign-off', 'badgeCls' => 'bg-indigo-50 text-indigo-700', 'desc' => 'The principal approves — individually with inline comments, or in bulk — or returns it for revision.'],
                        ['num' => 5, 'title' => 'Revise & resubmit', 'badge' => 'Audit Trail', 'badgeCls' => 'bg-rose-50 text-rose-700', 'desc' => 'If returned, reviewer comments appear highlighted on the plan. Fix the flagged sections and resubmit — every revision is recorded in the audit trail.'],
                        ['num' => 6, 'title' => 'Cover & reconcile', 'badge' => 'Auto-Sync', 'badgeCls' => 'bg-emerald-50 text-emerald-700', 'desc' => 'After the week ends, open Coverage and mark each topic Covered / Partial / Not covered (with a reason). This updates your Classwork Logbook and syllabus-completion report automatically.'],
                    ];
                @endphp

                <div class="relative space-y-4 before:content-[''] before:absolute before:left-[15px] before:top-2 before:bottom-4 before:w-0.5 before:bg-emerald-100">
                    @foreach($flowSteps as $step)
                    <div class="relative flex items-start gap-4">
                        <div class="relative z-10 w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-black shrink-0 shadow-xs ring-4 ring-white"
                             style="background: linear-gradient(135deg, #059669 0%, #0d9488 100%);">
                            {{ $step['num'] }}
                        </div>
                        <div class="flex-1 bg-slate-50/70 hover:bg-emerald-50/30 border border-slate-100 rounded-xl p-3.5 transition">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                                <h4 class="text-xs font-extrabold text-slate-800">{{ $step['title'] }}</h4>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $step['badgeCls'] }}">{{ $step['badge'] }}</span>
                            </div>
                            <p class="text-xs text-slate-600 leading-relaxed">{{ $step['desc'] }}</p>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            <!-- Tabs at a Glance -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-600">Module Navigation</span>
                        <h3 class="text-sm font-black text-slate-800">The Tabs at a Glance</h3>
                    </div>
                </div>
                @php
                    $tabItems = [
                        ['route' => 'lesson-plans.dashboard', 'icon' => 'fa-solid fa-chart-pie', 'name' => 'Dashboard', 'desc' => "At-a-glance counts: drafts, pending review, approved, items needing revision, this week's plans, and overall syllabus coverage."],
                        ['route' => 'lesson-plans.plans', 'icon' => 'fa-solid fa-book-bookmark', 'name' => 'Lesson Plans', 'desc' => "Create, edit, submit and clone your weekly plans. (Admins see every teacher's plans here.)"],
                        ['route' => 'lesson-plans.review', 'icon' => 'fa-solid fa-user-check', 'name' => 'Review (HOD)', 'desc' => 'Department heads review routed plans waiting here — approve to forward to the principal, or return with comments.'],
                        ['route' => 'lesson-plans.approvals', 'icon' => 'fa-solid fa-stamp', 'name' => 'Approvals', 'desc' => 'Principal/admin queue of plans awaiting final approval. Approve one at a time or tick several and Approve selected in bulk.'],
                        ['route' => 'lesson-plans.coverage', 'icon' => 'fa-solid fa-bars-progress', 'name' => 'Coverage', 'desc' => 'After a week ends, mark each planned topic Covered / Partial / Not covered. Covered & partial topics auto-log to Classwork & Logbook.'],
                        ['route' => 'lesson-plans.reports', 'icon' => 'fa-solid fa-chart-column', 'name' => 'Reports', 'desc' => 'Syllabus-completion % by class, subject and teacher, per-plan detail, chronic non-coverage flags, and a one-click PDF for inspections.'],
                        ['route' => 'lesson-plans.settings', 'icon' => 'fa-solid fa-gear', 'name' => 'Settings (Admin)', 'desc' => 'Turn the HOD step on/off, map departments to their heads, and set the weekly-reminder day/time and submission deadline.'],
                    ];
                @endphp
                <div class="divide-y divide-slate-100">
                    @foreach($tabItems as $item)
                    <a href="{{ route($item['route']) }}" class="px-6 py-3.5 flex items-start gap-3.5 hover:bg-emerald-50/40 transition group">
                        <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 group-hover:bg-emerald-600 group-hover:text-white flex items-center justify-center text-xs shrink-0 transition">
                            <i class="{{ $item['icon'] }}"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-slate-800 group-hover:text-emerald-700">{{ $item['name'] }}</span>
                                <i class="fa-solid fa-arrow-right text-[10px] text-slate-300 group-hover:text-emerald-500 transition"></i>
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">{{ $item['desc'] }}</p>
                        </div>
                    </a>
                    @endforeach
                </div>
            </div>

            <!-- Who Does What -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-6">
                <div class="mb-4">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-600">Role Responsibilities</span>
                    <h3 class="text-sm font-black text-slate-800 mt-0.5">Who Does What</h3>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-100 border-t-4 border-t-emerald-500">
                        <div class="flex items-center space-x-2 mb-2">
                            <i class="fa-solid fa-chalkboard-user text-emerald-600 text-sm"></i>
                            <h4 class="text-xs font-bold text-slate-800">Teachers</h4>
                        </div>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Create &amp; submit plans for their own allotted classes, revise returned plans, and mark coverage after the week. View their own plans and reports.
                        </p>
                    </div>
                    <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-100 border-t-4 border-t-sky-500">
                        <div class="flex items-center space-x-2 mb-2">
                            <i class="fa-solid fa-user-check text-sky-600 text-sm"></i>
                            <h4 class="text-xs font-bold text-slate-800">Heads of Dept (HOD)</h4>
                        </div>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Teachers mapped as department heads in Settings. Review plans from their department in the <em>Review</em> tab — approve to forward, or return with comments.
                        </p>
                    </div>
                    <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-100 border-t-4 border-t-indigo-500">
                        <div class="flex items-center space-x-2 mb-2">
                            <i class="fa-solid fa-user-tie text-indigo-600 text-sm"></i>
                            <h4 class="text-xs font-bold text-slate-800">Principal / Admin</h4>
                        </div>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Final approval (single or bulk), full visibility across every plan and school-wide analytics reports, and workflow configuration in Settings.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Coverage & Weekly Reminders (2 Cols) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 space-y-2.5">
                    <div class="flex items-center space-x-2">
                        <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-rotate"></i>
                        </span>
                        <h3 class="text-xs font-black text-slate-800">Coverage &amp; Completion Report</h3>
                    </div>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Marking a topic <strong>Covered</strong> or <strong>Partial</strong> automatically logs a matching entry in <strong>Classwork &amp; Logbook</strong> — zero duplicate entry. Reverting to <em>Not covered</em> removes that logbook entry.
                    </p>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        The <strong>Reports</strong> tab rolls this into completion % (Covered = full, Partial = half) by class, subject and teacher, flags <strong>chronic non-coverage</strong>, and exports to <strong>PDF</strong> for CBSE inspection.
                    </p>
                </div>

                <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 space-y-2.5">
                    <div class="flex items-center space-x-2">
                        <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-bell"></i>
                        </span>
                        <h3 class="text-xs font-black text-slate-800">Weekly Reminders</h3>
                    </div>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Teachers who haven't submitted for the coming week receive an automatic reminder on the day and time configured in <strong>Settings</strong> (default Friday 3 PM).
                    </p>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Reminders show pending plan count and submission deadline across school-selected channels (in-app, email, SMS, WhatsApp) in <em>Settings &rarr; Notifications</em>.
                    </p>
                </div>
            </div>

            <!-- Pro Tip Callout -->
            <div class="rounded-2xl border border-emerald-200/80 p-4 flex items-start space-x-3 text-xs text-emerald-900"
                 style="background: linear-gradient(135deg, #ecfdf5 0%, #f0fdfa 100%);">
                <div class="w-8 h-8 rounded-xl bg-white text-amber-500 border border-emerald-100 flex items-center justify-center shrink-0 shadow-2xs">
                    <i class="fa-solid fa-lightbulb"></i>
                </div>
                <div class="leading-relaxed">
                    <strong class="font-extrabold">Pro Tip:</strong> Use <strong>Clone to next week</strong> on any existing plan to carry its timetable structure, teaching methods, and aids forward — then simply swap the syllabus topics. Ideal for recurring weekly subjects.
                </div>
            </div>
        </div>

        <!-- Right 4 Columns (Reference Cards) -->
        <div class="lg:col-span-4 space-y-6">
            <!-- Status Meanings -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Plan Workflow</span>
                <h3 class="text-sm font-black text-slate-800 mt-0.5 mb-4">Status Meanings</h3>
                <div class="space-y-2.5 text-xs">
                    <div class="flex items-start justify-between gap-3 p-2.5 rounded-xl bg-slate-50/80 border border-slate-100">
                        <span class="px-2.5 py-0.5 rounded-full bg-slate-200 text-slate-700 font-bold text-[10px] shrink-0">Draft</span>
                        <span class="text-slate-600 text-right">Yours to edit, not yet submitted.</span>
                    </div>
                    <div class="flex items-start justify-between gap-3 p-2.5 rounded-xl bg-sky-50/50 border border-sky-100">
                        <span class="px-2.5 py-0.5 rounded-full bg-sky-100 text-sky-700 font-bold text-[10px] shrink-0">Pending HOD</span>
                        <span class="text-slate-600 text-right">Waiting on the department head.</span>
                    </div>
                    <div class="flex items-start justify-between gap-3 p-2.5 rounded-xl bg-indigo-50/50 border border-indigo-100">
                        <span class="px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-700 font-bold text-[10px] shrink-0">Pending Principal</span>
                        <span class="text-slate-600 text-right">Waiting on the principal.</span>
                    </div>
                    <div class="flex items-start justify-between gap-3 p-2.5 rounded-xl bg-emerald-50/60 border border-emerald-100">
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold text-[10px] shrink-0">Approved</span>
                        <span class="text-slate-600 text-right">Locked and approved.</span>
                    </div>
                    <div class="flex items-start justify-between gap-3 p-2.5 rounded-xl bg-rose-50/60 border border-rose-100">
                        <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 font-bold text-[10px] shrink-0">Needs Revision</span>
                        <span class="text-slate-600 text-right">Returned to you with comments.</span>
                    </div>
                </div>
            </div>

            <!-- Coverage Labels -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Post-Week Reconciliation</span>
                <h3 class="text-sm font-black text-slate-800 mt-0.5 mb-4">Coverage Labels</h3>
                <div class="space-y-2.5 text-xs">
                    <div class="flex items-start justify-between gap-3 p-2.5 rounded-xl bg-emerald-50/60 border border-emerald-100">
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold text-[10px] shrink-0">Covered</span>
                        <span class="text-slate-600 text-right">Taught as planned (logged to Classwork).</span>
                    </div>
                    <div class="flex items-start justify-between gap-3 p-2.5 rounded-xl bg-amber-50/60 border border-amber-100">
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold text-[10px] shrink-0">Partial</span>
                        <span class="text-slate-600 text-right">Partly taught; add a reason (50% credit).</span>
                    </div>
                    <div class="flex items-start justify-between gap-3 p-2.5 rounded-xl bg-rose-50/60 border border-rose-100">
                        <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 font-bold text-[10px] shrink-0">Not Covered</span>
                        <span class="text-slate-600 text-right">Missed; add a reason. Counts against %.</span>
                    </div>
                    <div class="flex items-start justify-between gap-3 p-2.5 rounded-xl bg-slate-50/80 border border-slate-100">
                        <span class="px-2.5 py-0.5 rounded-full bg-slate-200 text-slate-700 font-bold text-[10px] shrink-0">Pending</span>
                        <span class="text-slate-600 text-right">Not yet reconciled after the week.</span>
                    </div>
                </div>
            </div>

            <!-- Good to Know -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5">
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-600">Key Rules</span>
                <h3 class="text-sm font-black text-slate-800 mt-0.5 mb-3">Good to Know</h3>
                <ul class="space-y-2.5 text-xs text-slate-600">
                    <li class="flex items-start gap-2.5">
                        <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5 shrink-0"></i>
                        <span>Teachers only ever see and plan for <strong>their own allotted classes</strong>.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5 shrink-0"></i>
                        <span>The <strong>HOD step is optional</strong> — schools without HODs route teacher &rarr; principal directly.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5 shrink-0"></i>
                        <span>Topics pulled from the <strong>syllabus</strong> drive the completion %; ad-hoc topics can still be added.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5 shrink-0"></i>
                        <span>Every submit, approval and return is preserved in the plan's <strong>audit history</strong>.</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
