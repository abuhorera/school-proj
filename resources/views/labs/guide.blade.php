@extends('layouts.app')

@section('title', 'Lab Management Guide')

@section('content')
<div class="px-4 py-3 space-y-6">
    @include('labs._header', [
        'title' => 'Lab Management — Operational Guide',
        'subtitle' => 'Standard operating procedures for lab setup, batch splitting, issue slips, and safety compliance.',
        'hideSetupBtn' => true
    ])

    <!-- Hero Glass Banner -->
    <x-glass-banner
        theme="indigo"
        eyebrow="Campus Laboratories SOP"
        title="Every Lab — Who Runs It, What Is Inside &amp; How It Is Used"
        subtitle="Control desk for science, computing, language, and robotics practicals with traceable return slips and incident audits."
        version="SOP">
        <x-slot:iconSvg>
            <svg class="w-8 h-8 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 0 1-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 0 1 4.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3M14.25 3.104c.251.023.501.05.75.082M19.8 15.3l-1.57.393A9.065 9.065 0 0 1 12 15a9.065 9.065 0 0 0-6.23-.693L5 14.5m14.8.8 1.402 1.402c1.232 1.232.65 3.318-1.067 3.611A48.309 48.309 0 0 1 12 21c-2.773 0-5.491-.235-8.135-.687-1.718-.293-2.3-2.379-1.067-3.61L5 14.5" />
            </svg>
        </x-slot:iconSvg>
        <x-slot:meta>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                <i class="fa-solid fa-flask text-[10px]"></i> {{ $labsCount }} Labs
            </span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                <i class="fa-solid fa-book-open text-[10px]"></i> {{ $practicalsCount }} Practicals
            </span>
            @if($openIncidentsCount > 0)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                    <i class="fa-solid fa-shield-halved text-[10px]"></i> {{ $openIncidentsCount }} Open Incidents
                </span>
            @endif
            @if($itemsOutCount > 0)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                    <i class="fa-solid fa-hand-holding text-[10px]"></i> {{ $itemsOutCount }} Items Out
                </span>
            @endif
        </x-slot:meta>
        <x-slot:actions>
            <a href="{{ route('labs.index') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white hover:bg-indigo-50 text-indigo-700 font-bold text-xs border border-indigo-200/90 shadow-2xs transition whitespace-nowrap">
                <i class="fa-solid fa-table-list text-[11px] text-indigo-600"></i> Lab Directory
            </a>
            <a href="{{ route('labs.sessions.create') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-white text-xs font-bold transition whitespace-nowrap hover:brightness-110"
               style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%); box-shadow: 0 6px 16px -4px rgba(234, 88, 12, 0.4);">
                <i class="fa-solid fa-plus text-[11px]"></i> Log Practical
            </a>
        </x-slot:actions>
    </x-glass-banner>

    <!-- 4-Step Lifecycle Workflow -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach([
            ['num' => '1', 'title' => 'Lab Setup & Profiles', 'desc' => 'Map campus rooms to specialist labs with benches, staff in-charges, and printable safety posters.', 'color' => 'bg-indigo-600'],
            ['num' => '2', 'title' => 'Batch Division', 'desc' => 'Evenly split class sections into practical batches and allocate fixed benches or PCs.', 'color' => 'bg-blue-600'],
            ['num' => '3', 'title' => 'Issue Desk Control', 'desc' => 'Issue microscopes, glassware, and chemical kits on trackable slips with partial/damaged return logging.', 'color' => 'bg-amber-600'],
            ['num' => '4', 'title' => 'Register & Incidents', 'desc' => 'Log verified experiment sessions, headcounts, and close safety hazard dossiers cleanly.', 'color' => 'bg-emerald-600'],
        ] as $st)
            <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs space-y-2.5">
                <span class="w-8 h-8 rounded-xl {{ $st['color'] }} text-white font-black text-xs flex items-center justify-center">{{ $st['num'] }}</span>
                <h2 class="text-sm font-black text-slate-900">{{ $st['title'] }}</h2>
                <p class="text-xs text-slate-500 leading-relaxed">{{ $st['desc'] }}</p>
            </div>
        @endforeach
    </div>

    <!-- 12 Feature Capabilities -->
    <div class="space-y-3">
        <h2 class="text-xs font-black uppercase tracking-wider text-slate-700 flex items-center gap-2">
            <i class="fa-solid fa-table-cells text-indigo-600"></i> Complete Lab Capabilities
        </h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach([
                ['icon' => 'fa-flask', 'title' => 'Specialist Lab Setup', 'desc' => 'Configure Physics, Chemistry, Biology, Computer, ATL, Robotics, and Language labs with floor & station counts.'],
                ['icon' => 'fa-users', 'title' => 'Section Batch Splitting', 'desc' => 'One-click division of large classes into smaller practical batches with numbered benches or PCs.'],
                ['icon' => 'fa-book-open', 'title' => 'Practical Register', 'desc' => 'Log experiment syllabus coverage, dates, slots, teachers, and present headcounts.'],
                ['icon' => 'fa-hand-holding', 'title' => 'Issue Desk & Slips', 'desc' => 'Track apparatus issued to students, staff, classes, or batches with overdue monitoring.'],
                ['icon' => 'fa-shield-halved', 'title' => 'Safety & Incident Audits', 'desc' => 'Record spills, burns, breakage, or near-misses with severity grading and closure notes.'],
                ['icon' => 'fa-print', 'title' => 'Printable Safety Posters', 'desc' => 'Generate A4 safety posters with dynamic school branding and custom lab rules.'],
                ['icon' => 'fa-screwdriver-wrench', 'title' => 'Campus Asset Linking', 'desc' => 'Link tracked school assets directly to lab benches and raise maintenance repair tickets on damage.'],
                ['icon' => 'fa-vials', 'title' => 'Consumables & Store Stock', 'desc' => 'Allocate glassware and reagent kits from school inventory directly into lab stock.'],
                ['icon' => 'fa-chart-pie', 'title' => 'Utilization Analytics', 'desc' => 'Monitor practical hours, class utilization, and timetabled vs logged sessions.'],
                ['icon' => 'fa-user-tie', 'title' => 'Teacher Practical Audit', 'desc' => 'Inspect practicals conducted by each science teacher across the academic session.'],
                ['icon' => 'fa-heart-crack', 'title' => 'Breakage & Loss Register', 'desc' => 'Audit equipment breakage, lost components, and raise instant maintenance tickets.'],
                ['icon' => 'fa-file-csv', 'title' => 'Instant CSV Export', 'desc' => 'Download practical logs and breakage audits for inspections and compliance.'],
            ] as $feat)
                <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs flex items-start gap-3">
                    <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 text-sm">
                        <i class="fa-solid {{ $feat['icon'] }}"></i>
                    </span>
                    <div>
                        <div class="text-xs font-black text-slate-900">{{ $feat['title'] }}</div>
                        <p class="text-[11px] text-slate-500 mt-1 leading-relaxed">{{ $feat['desc'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Operational Responsibilities Matrix -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center gap-2">
            <i class="fa-solid fa-clipboard-list text-indigo-600 text-sm"></i>
            <h2 class="text-sm font-black text-slate-800">Operational Responsibilities Matrix</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3">Task</th>
                        <th class="px-4 py-3">School Admin</th>
                        <th class="px-4 py-3">Lab In-Charge / Assistant</th>
                        <th class="px-5 py-3">Subject Teachers</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                    <tr>
                        <td class="px-5 py-3 font-bold text-slate-900">Set up &amp; deactivate labs</td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold">Primary</span></td>
                        <td class="px-4 py-3 text-slate-400">Advisory</td>
                        <td class="px-5 py-3 text-slate-300">—</td>
                    </tr>
                    <tr>
                        <td class="px-5 py-3 font-bold text-slate-900">Divide class batches</td>
                        <td class="px-4 py-3 text-slate-400">Support</td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold">Primary</span></td>
                        <td class="px-5 py-3"><span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-bold">Shared</span></td>
                    </tr>
                    <tr>
                        <td class="px-5 py-3 font-bold text-slate-900">Issue / receive apparatus</td>
                        <td class="px-4 py-3 text-slate-300">—</td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold">Primary</span></td>
                        <td class="px-5 py-3 text-slate-500">Recipient</td>
                    </tr>
                    <tr>
                        <td class="px-5 py-3 font-bold text-slate-900">Log completed practical</td>
                        <td class="px-4 py-3 text-slate-400">Audit</td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-bold">Assists</span></td>
                        <td class="px-5 py-3"><span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold">Primary</span></td>
                    </tr>
                    <tr>
                        <td class="px-5 py-3 font-bold text-slate-900">Report &amp; close lab incidents</td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold">Approver</span></td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 text-[10px] font-bold">Immediate</span></td>
                        <td class="px-5 py-3"><span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 text-[10px] font-bold">Immediate</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
