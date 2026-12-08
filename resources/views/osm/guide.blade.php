@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', 'Digital Evaluation (OSM) Operational Guide')

@section('content')
<div class="space-y-6">
    @include('osm.partials.subnav')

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
        theme="blue"
        eyebrow="Operational Guide & Digital Marking"
        title="Digital Evaluation (OSM) Workflow & Guide"
        subtitle="On-screen marking of scanned answer sheets — upload booklets, annotate on interactive canvas, evaluate question-by-question, moderate scores, and publish reports."
    >
        <x-slot:iconSvg>
            <svg class="w-8 h-8" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <defs>
                    <linearGradient id="osmGuideGrad" x1="6" y1="4" x2="30" y2="32" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#1d4ed8"/>
                        <stop offset="100%" stop-color="#0284c7"/>
                    </linearGradient>
                </defs>
                <rect x="7" y="5" width="18" height="25" rx="3" fill="url(#osmGuideGrad)" fill-opacity="0.14" stroke="url(#osmGuideGrad)" stroke-width="2"/>
                <path d="M11 11H20M11 15.5H17M11 20H15" stroke="#1d4ed8" stroke-width="2" stroke-linecap="round"/>
                <path d="M23.5 17.5L28.5 12.5C29.3284 11.6716 30.6716 11.6716 31.5 12.5C32.3284 13.3284 32.3284 14.6716 31.5 15.5L24.5 22.5L20.5 23.5L21.5 19.5L23.5 17.5Z" fill="#0284c7" fill-opacity="0.2" stroke="#0284c7" stroke-width="1.8" stroke-linejoin="round"/>
                <path d="M12 24.5L14 26.5L18 22.5" stroke="#059669" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </x-slot:iconSvg>

        <x-slot:meta>
            <span class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-white/85 text-blue-700 border border-blue-200/80">
                <i class="fa-solid fa-pen-nib text-[10px] text-blue-600"></i>
                <span>HTML5 Canvas Marking</span>
            </span>
        </x-slot:meta>

        <x-slot:actions>
            <a href="{{ route('osm.evaluate') }}"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full bg-white hover:bg-blue-50 text-blue-700 font-bold text-xs border border-blue-200/90 shadow-2xs transition whitespace-nowrap">
                <i class="fa-solid fa-pen-nib text-[11px] text-blue-600"></i>
                <span>Evaluate</span>
            </a>
            <a href="{{ route('osm.sessions.create') }}"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full font-bold text-xs hover:brightness-110 transition whitespace-nowrap"
               style="background: linear-gradient(135deg, #1d4ed8 0%, #3b82f6 100%); color: #ffffff; box-shadow: 0 6px 16px -4px rgba(37, 99, 235, 0.45);">
                <i class="fa-solid fa-plus text-[11px]"></i>
                <span>New Session</span>
                <i class="fa-solid fa-chevron-right text-[10px] opacity-90"></i>
            </a>
        </x-slot:actions>
    </x-glass-banner>

    <!-- Main 12-Column Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left 8 Columns: Concept & 7 Step Lifecycle -->
        <div class="lg:col-span-8 space-y-6">
            <!-- Concept Overview Card -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center space-x-2.5">
                        <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-laptop-file"></i>
                        </div>
                        <div>
                            <h2 class="text-sm font-black text-slate-800">How On-Screen Marking (OSM) works</h2>
                            <p class="text-[11px] text-slate-500">Digitize paper evaluation — no red pen required</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 text-[10px] font-bold border border-blue-100">7-Step Workflow</span>
                </div>

                <div class="p-6 space-y-5">
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Digitize paper evaluation: scan answer sheets, mark them on-screen question-by-question, and get instant score reports &mdash; no red pen required.
                    </p>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-blue-50/60 border border-blue-100">
                            <div class="flex items-center space-x-1.5 font-bold text-blue-800 mb-1">
                                <i class="fa-solid fa-file-arrow-up text-[11px]"></i>
                                <span>1. Scan &amp; Match</span>
                            </div>
                            <p class="text-[11px] text-slate-600">Bulk upload PDFs/images; auto-maps booklets to roll numbers &amp; admission IDs.</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-sky-50/60 border border-sky-100">
                            <div class="flex items-center space-x-1.5 font-bold text-sky-800 mb-1">
                                <i class="fa-solid fa-highlighter text-[11px]"></i>
                                <span>2. Canvas Marking</span>
                            </div>
                            <p class="text-[11px] text-slate-600">Annotate with ticks, crosses, pen &amp; highlights while marks auto-tally live.</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-indigo-50/60 border border-indigo-100">
                            <div class="flex items-center space-x-1.5 font-bold text-indigo-800 mb-1">
                                <i class="fa-solid fa-scale-balanced text-[11px]"></i>
                                <span>3. Moderate &amp; Sync</span>
                            </div>
                            <p class="text-[11px] text-slate-600">Optional Head Examiner moderation &amp; direct sync to report cards.</p>
                        </div>
                    </div>

                    @php
                        $osmSteps = [
                            ['num' => 1, 'title' => 'Create a session', 'role' => 'Admin', 'roleCls' => 'bg-indigo-50 text-indigo-700', 'desc' => 'Go to <strong>Sessions &rarr; New Session</strong>. Choose the class/section, subject, and (optionally) link an exam &amp; exam type. Turn on <strong>Anonymous evaluation</strong> if you want evaluators to mark coded papers without seeing student names.'],
                            ['num' => 2, 'title' => 'Configure the question paper', 'role' => 'Blueprint', 'roleCls' => 'bg-slate-100 text-slate-600', 'desc' => 'On the session page, open the <strong>Question Paper</strong> configuration card and add each question with its maximum marks. Compulsory questions must be marked before a paper can be finished. The total is calculated automatically.'],
                            ['num' => 3, 'title' => 'Upload answer sheets (PDF / image)', 'role' => 'PDF &le; 20 MB', 'roleCls' => 'bg-sky-50 text-sky-700', 'desc' => 'Open the session workbench and use the <strong>Bulk Upload Answer Sheets</strong> area. Select files (PDF or images, &le; 20 MB each). The system auto-matches sheets to students using roll numbers or admission IDs in the filenames. Multi-page PDFs render each page as an on-screen canvas during evaluation.'],
                            ['num' => 4, 'title' => 'Assign evaluators', 'role' => 'Round-Robin', 'roleCls' => 'bg-blue-50 text-blue-700', 'desc' => 'In the <strong>Assign Evaluators</strong> section, pick one or more teachers. Unassigned papers are shared round-robin. In anonymous mode, teachers only ever see coded papers assigned to them.'],
                            ['num' => 5, 'title' => 'Evaluate on canvas', 'role' => 'Evaluator', 'roleCls' => 'bg-emerald-50 text-emerald-700', 'desc' => 'Open <strong>Evaluate</strong>, pick a paper bundle, and mark each question on the interactive canvas. Annotate with green ticks, red crosses, freehand pen, and highlighters. Enter marks per question, auto-tally live, and click <strong>Finish Paper</strong> when done, or <strong>Reject / UFM</strong> to escalate a defective booklet.'],
                            ['num' => 6, 'title' => 'Moderation review', 'role' => 'Optional', 'roleCls' => 'bg-amber-50 text-amber-700', 'desc' => 'If <strong>Moderation</strong> is enabled on the session, evaluated papers route to the <strong>Moderation</strong> console for a second-level review by Head Examiners. The moderator can adjust scores, add rationale, or approve marks directly.'],
                            ['num' => 7, 'title' => 'Reports & Analytics', 'role' => 'Insights', 'roleCls' => 'bg-purple-50 text-purple-700', 'desc' => 'The <strong>Reports</strong> tab displays per-session scorecards, rank lists, and per-student answer breakdowns. The <strong>Analytics</strong> page provides deeper insights: score distribution histograms, question-wise difficulty index, and turnaround speed audit per evaluator.'],
                        ];
                    @endphp

                    <!-- Connected 7-Step Vertical Timeline -->
                    <div class="relative pt-2 space-y-4 before:content-[''] before:absolute before:left-[15px] before:top-4 before:bottom-4 before:w-0.5 before:bg-blue-100">
                        @foreach($osmSteps as $step)
                        <div class="relative flex items-start gap-4">
                            <div class="relative z-10 w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-black shrink-0 shadow-xs ring-4 ring-white"
                                 style="background: linear-gradient(135deg, #1d4ed8 0%, #0284c7 100%);">
                                {{ $step['num'] }}
                            </div>
                            <div class="flex-1 bg-slate-50/75 hover:bg-blue-50/35 border border-slate-100 rounded-xl p-3.5 transition">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                                    <h3 class="text-xs font-extrabold text-slate-800">{{ $step['title'] }}</h3>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $step['roleCls'] }}">{!! $step['role'] !!}</span>
                                </div>
                                <p class="text-xs text-slate-600 leading-relaxed">{!! $step['desc'] !!}</p>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- Right 4 Columns: Good to know & Quick Navigation -->
        <div class="lg:col-span-4 space-y-6">
            <!-- Good to Know Card -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5">
                <div class="flex items-center space-x-2 mb-3.5">
                    <span class="w-7 h-7 rounded-lg bg-amber-50 text-amber-500 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-lightbulb"></i>
                    </span>
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block leading-none">Platform Capabilities</span>
                        <h3 class="text-sm font-black text-slate-800 mt-0.5">Good to Know</h3>
                    </div>
                </div>

                <ul class="space-y-2.5 text-xs text-slate-600">
                    <li class="p-2.5 rounded-xl bg-slate-50/80 border border-slate-100 flex items-start gap-2.5">
                        <i class="fa-solid fa-palette text-blue-500 mt-0.5 shrink-0"></i>
                        <span><strong class="text-slate-800">Canvas Markup:</strong> Pages render on HTML5 canvas so you can annotate them &mdash; tick, cross, underline, circle, highlight, and stamps.</span>
                    </li>
                    <li class="p-2.5 rounded-xl bg-slate-50/80 border border-slate-100 flex items-start gap-2.5">
                        <i class="fa-solid fa-shield-halved text-emerald-600 mt-0.5 shrink-0"></i>
                        <span><strong class="text-slate-800">Tenant Security:</strong> Answer-sheet files are authenticated and tenant-scoped.</span>
                    </li>
                    <li class="p-2.5 rounded-xl bg-slate-50/80 border border-slate-100 flex items-start gap-2.5">
                        <i class="fa-solid fa-user-secret text-indigo-500 mt-0.5 shrink-0"></i>
                        <span><strong class="text-slate-800">Anonymous Mode:</strong> Masks candidate names &amp; roll numbers from evaluators to eliminate subconscious bias.</span>
                    </li>
                    <li class="p-2.5 rounded-xl bg-slate-50/80 border border-slate-100 flex items-start gap-2.5">
                        <i class="fa-solid fa-clock-rotate-left text-sky-600 mt-0.5 shrink-0"></i>
                        <span><strong class="text-slate-800">Audit Trail:</strong> Every score entry, override, and comment is timestamped and tracked.</span>
                    </li>
                    <li class="p-2.5 rounded-xl bg-slate-50/80 border border-slate-100 flex items-start gap-2.5">
                        <i class="fa-solid fa-arrows-turn-to-dots text-purple-600 mt-0.5 shrink-0"></i>
                        <span><strong class="text-slate-800">Report Card Pipeline:</strong> Sync finalized OSM marks directly into examination marks registers.</span>
                    </li>
                </ul>
            </div>

            <!-- Quick Navigation Card -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-5 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center space-x-2">
                    <span class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-compass"></i>
                    </span>
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block leading-none">Jump To</span>
                        <h3 class="text-sm font-black text-slate-800 mt-0.5">Quick Navigation</h3>
                    </div>
                </div>
                @php
                    $navLinks = [
                        ['route' => 'osm.dashboard', 'icon' => 'fa-solid fa-gauge-high', 'label' => 'OSM Dashboard', 'hint' => 'Live overview & stats'],
                        ['route' => 'osm.sessions', 'icon' => 'fa-solid fa-layer-group', 'label' => 'Evaluation Sessions', 'hint' => 'Papers, uploads & evaluators'],
                        ['route' => 'osm.evaluate', 'icon' => 'fa-solid fa-pen-nib', 'label' => 'Evaluator Workbench', 'hint' => 'Canvas marking queue'],
                        ['route' => 'osm.moderation', 'icon' => 'fa-solid fa-scale-balanced', 'label' => 'Head Examiner Moderation', 'hint' => 'Second-level score review'],
                        ['route' => 'osm.reports', 'icon' => 'fa-solid fa-chart-column', 'label' => 'Reports & Analytics', 'hint' => 'Scorecards & histograms'],
                    ];
                @endphp
                <div class="divide-y divide-slate-100">
                    @foreach($navLinks as $link)
                    <a href="{{ route($link['route']) }}" class="px-5 py-3 flex items-center justify-between gap-3 hover:bg-blue-50/40 transition group">
                        <div class="flex items-center space-x-3 min-w-0">
                            <span class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 group-hover:bg-blue-600 group-hover:text-white flex items-center justify-center text-xs shrink-0 transition">
                                <i class="{{ $link['icon'] }}"></i>
                            </span>
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-800 group-hover:text-blue-700 truncate">{{ $link['label'] }}</div>
                                <div class="text-[11px] text-slate-400 truncate">{{ $link['hint'] }}</div>
                            </div>
                        </div>
                        <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 group-hover:text-blue-500 transition shrink-0"></i>
                    </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
