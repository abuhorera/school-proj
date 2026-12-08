@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', 'Digital Evaluation (OSM) Dashboard')

@section('content')
<div class="space-y-6">
    @include('osm.partials.subnav')

    @if(session('success'))
    <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl flex items-center justify-between text-xs">
        <div class="flex items-center space-x-2">
            <i class="fa-solid fa-circle-check text-emerald-500 text-sm"></i>
            <span>{{ session('success') }}</span>
        </div>
        <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700"><i class="fa-solid fa-xmark"></i></button>
    </div>
    @endif

    <!-- Hero Banner -->
    <x-glass-banner
        theme="blue"
        eyebrow="On-Screen Marking System"
        title="Digital Evaluation Dashboard"
        subtitle="On-screen marking of scanned answer sheets — upload booklets, evaluate question-by-question on canvas, moderate scores, and publish reports."
        :badge="($stats['pending_papers'] ?? 0) > 0 ? $stats['pending_papers'] : null"
    >
        <x-slot:iconSvg>
            <svg class="w-8 h-8" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <defs>
                    <linearGradient id="osmDashGrad" x1="5" y1="5" x2="31" y2="31" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#1d4ed8"/>
                        <stop offset="100%" stop-color="#0284c7"/>
                    </linearGradient>
                </defs>
                <rect x="6" y="5" width="19" height="25" rx="3" fill="url(#osmDashGrad)" fill-opacity="0.14" stroke="url(#osmDashGrad)" stroke-width="2"/>
                <path d="M10.5 11H19.5M10.5 15.5H17M10.5 20H14.5" stroke="#1d4ed8" stroke-width="2" stroke-linecap="round"/>
                <circle cx="25.5" cy="24.5" r="6" fill="#ffffff" stroke="#0284c7" stroke-width="2"/>
                <path d="M23 24.5L24.8 26.3L28.2 22.8" stroke="#059669" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </x-slot:iconSvg>

        <x-slot:actions>
            <a href="{{ route('osm.evaluate') }}"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full bg-white hover:bg-blue-50 text-blue-700 font-bold text-xs border border-blue-200/90 shadow-2xs transition whitespace-nowrap">
                <i class="fa-solid fa-pen-nib text-[11px] text-blue-600"></i>
                <span>Evaluate Queue</span>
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

    <!-- 4 KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-slate-500 text-xs font-semibold uppercase tracking-wider">Sessions This Year</span>
                    <h3 class="text-2xl font-black text-slate-800 mt-1">{{ $stats['total_sessions'] ?? 0 }}</h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-violet-50 text-violet-600 flex items-center justify-center text-xl shadow-xs">
                    <i class="fa-solid fa-layer-group"></i>
                </div>
            </div>
            <div class="mt-3 flex items-center justify-between text-xs">
                <span class="text-slate-500">{{ $stats['total_sessions'] }} total</span>
                <span class="text-violet-700 font-bold bg-violet-50 px-2 py-0.5 rounded-full text-[10px]">{{ $stats['active_evaluating'] }} ACTIVE</span>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-slate-500 text-xs font-semibold uppercase tracking-wider">Papers Pending</span>
                    <h3 class="text-2xl font-black text-amber-600 mt-1">{{ $stats['pending_papers'] ?? 0 }}</h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl shadow-xs">
                    <i class="fa-solid fa-hourglass-half"></i>
                </div>
            </div>
            <div class="mt-3 flex items-center justify-between text-xs">
                <span class="text-slate-500">Awaiting evaluation</span>
                <span class="text-amber-700 font-bold bg-amber-50 px-2 py-0.5 rounded-full text-[10px]">QUEUE</span>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-slate-500 text-xs font-semibold uppercase tracking-wider">Completed Sessions</span>
                    <h3 class="text-2xl font-black text-emerald-600 mt-1">{{ $stats['completed_sessions'] ?? 0 }}</h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl shadow-xs">
                    <i class="fa-solid fa-check-double"></i>
                </div>
            </div>
            <div class="mt-3 flex items-center justify-between text-xs">
                <span class="text-slate-500">Evaluation finished</span>
                <span class="text-emerald-700 font-bold bg-emerald-50 px-2 py-0.5 rounded-full text-[10px]">{{ $stats['completed_sessions'] }} FINALIZED</span>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-slate-500 text-xs font-semibold uppercase tracking-wider">Avg Evaluation Time</span>
                    @if($stats['avg_minutes'] !== null)
                        <h3 class="text-2xl font-black text-blue-600 mt-1">{{ $stats['avg_minutes'] }} <span class="text-xs font-bold text-slate-500">min</span></h3>
                    @else
                        <h3 class="text-sm font-bold text-slate-400 mt-2">No papers evaluated</h3>
                    @endif
                </div>
                <div class="w-12 h-12 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center text-xl shadow-xs">
                    <i class="fa-solid fa-stopwatch"></i>
                </div>
            </div>
            <div class="mt-3 flex items-center justify-between text-xs">
                @if($stats['avg_minutes'] !== null)
                    <span class="text-slate-500">Per paper</span>
                    @if($stats['avg_score'] !== null)
                        <span class="text-sky-700 font-bold bg-sky-50 px-2 py-0.5 rounded-full text-[10px]">AVG {{ $stats['avg_score'] }}</span>
                    @endif
                @else
                    <span class="text-slate-400">Timings appear once evaluation starts</span>
                @endif
            </div>
        </div>
    </div>

    <!-- Overall Evaluation Progress -->
    @php
        $totalPapers = \App\Models\OsmPaper::count();
        $evalPapers = \App\Models\OsmPaper::whereIn('status', ['Evaluated', 'Moderated'])->count();
        $progressPct = $totalPapers > 0 ? round(($evalPapers / $totalPapers) * 100) : 0;
    @endphp
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5">
        <div class="flex flex-wrap items-center justify-between gap-2 text-xs mb-2">
            <span class="font-bold text-slate-700 flex items-center space-x-1.5">
                <i class="fa-solid fa-bars-progress text-violet-600"></i>
                <span>Overall Evaluation Progress</span>
            </span>
            <span class="font-mono font-bold text-violet-700">{{ $progressPct }}% ({{ $evalPapers }} / {{ $totalPapers }} papers evaluated)</span>
        </div>
        <div class="w-full bg-slate-100 rounded-full h-2.5 overflow-hidden">
            <div class="h-2.5 rounded-full transition-all duration-500"
                 style="width: {{ $progressPct }}%; background: linear-gradient(90deg, #7c3aed 0%, #2563eb 100%);"></div>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5">
        <form method="GET" action="{{ route('osm.dashboard') }}" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end text-xs">
            <div class="md:col-span-4 space-y-1">
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider">Search Title</label>
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 text-[11px]"></i>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search evaluation title..."
                           class="w-full pl-8 pr-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-blue-400 focus:ring-2 focus:ring-blue-500/20 outline-none transition">
                </div>
            </div>

            <div class="md:col-span-3 space-y-1">
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider">Status</label>
                <select name="status" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-blue-400 focus:ring-2 focus:ring-blue-500/20 outline-none transition">
                    <option value="All">All statuses</option>
                    <option value="Evaluating" {{ request('status') == 'Evaluating' ? 'selected' : '' }}>Evaluating</option>
                    <option value="Completed" {{ request('status') == 'Completed' ? 'selected' : '' }}>Completed</option>
                    <option value="Draft" {{ request('status') == 'Draft' ? 'selected' : '' }}>Draft</option>
                    <option value="Moderation" {{ request('status') == 'Moderation' ? 'selected' : '' }}>Moderation</option>
                </select>
            </div>

            <div class="md:col-span-3 space-y-1">
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider">Class</label>
                <select name="class_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-blue-400 focus:ring-2 focus:ring-blue-500/20 outline-none transition">
                    <option value="All">All classes</option>
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}" {{ request('class_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit"
                        class="w-full py-2 px-4 rounded-xl font-bold text-white transition flex items-center justify-center space-x-1.5 hover:brightness-110 cursor-pointer"
                        style="background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%);">
                    <i class="fa-solid fa-filter text-[11px]"></i>
                    <span>Filter</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Active Evaluation Sessions Table -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center space-x-2">
                <i class="fa-solid fa-layer-group text-blue-600 text-sm"></i>
                <h3 class="text-sm font-black text-slate-800">Active Evaluation Sessions</h3>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-white border border-slate-200 text-slate-600 font-bold text-[11px]">{{ $sessions->total() }} records</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] border-b border-slate-100">
                    <tr>
                        <th class="py-3 px-4">Session</th>
                        <th class="py-3 px-4">Class &middot; Subject</th>
                        <th class="py-3 px-4 text-center">Sheets</th>
                        <th class="py-3 px-4">Progress</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($sessions as $sess)
                        @php
                            $total = $sess->total_sheets ?: 1;
                            $done = $sess->evaluated_sheets ?: 0;
                            $pct = min(100, round(($done / $total) * 100));
                            $firstPendingPaper = $sess->papers()->where('status', 'Pending')->first();
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3.5 px-4">
                                <a href="{{ route('osm.sessions.show', $sess->id) }}" class="font-bold text-slate-900 hover:text-blue-600 transition block">
                                    {{ $sess->title }}
                                </a>
                                <span class="text-[11px] text-slate-400">{{ $sess->created_at->format('M d, Y') }} &middot; Max {{ (int)$sess->total_marks }} marks</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[10px]">
                                    {{ $sess->schoolClass?->name ?? 'Class XI' }} / {{ $sess->section?->name ?? 'A' }}
                                </span>
                                <div class="text-[11px] font-bold text-slate-600 mt-1">{{ $sess->subject?->name ?? 'English Core' }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-center font-bold text-slate-800">
                                {{ $sess->total_sheets }}
                            </td>
                            <td class="py-3.5 px-4 min-w-[150px]">
                                <div class="flex justify-between text-[11px] mb-1">
                                    <span class="text-slate-500">{{ $done }}/{{ $sess->total_sheets }}</span>
                                    <span class="font-bold text-slate-700">{{ $pct }}%</span>
                                </div>
                                <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                    <div class="bg-blue-500 h-1.5 rounded-full" style="width: {{ $pct }}%;"></div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($sess->status == 'Completed')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">
                                        <i class="fa-solid fa-circle-check mr-1"></i> Completed
                                    </span>
                                @elseif($sess->status == 'Evaluating')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                        <i class="fa-solid fa-spinner fa-spin mr-1"></i> Evaluating
                                    </span>
                                @elseif($sess->status == 'Moderation')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-700">
                                        <i class="fa-solid fa-scale-balanced mr-1"></i> Moderation
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">
                                        {{ $sess->status }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('osm.sessions.show', $sess->id) }}"
                                       class="px-2.5 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-[11px] transition inline-flex items-center space-x-1" title="Open Session Workbench">
                                        <i class="fa-solid fa-folder-open text-[10px]"></i>
                                        <span>Open</span>
                                    </a>
                                    @if($firstPendingPaper)
                                        <a href="{{ route('osm.evaluate.canvas', $firstPendingPaper->id) }}"
                                           class="px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold text-[11px] transition inline-flex items-center space-x-1" title="Evaluate Papers">
                                            <i class="fa-solid fa-pen-nib text-[10px]"></i>
                                            <span>Evaluate</span>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <i class="fa-solid fa-inbox text-3xl mb-2 block text-slate-300"></i>
                                <p class="text-xs font-medium">No evaluation sessions found matching your criteria.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($sessions->hasPages())
            <div class="px-5 py-3 bg-slate-50/50 border-t border-slate-100">
                {{ $sessions->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
