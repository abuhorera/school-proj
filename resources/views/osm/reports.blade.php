@extends('layouts.app')

@section('title', 'Evaluation Reports & Marks Ledger - OSM')

@section('content')
<div class="space-y-6">
    @include('osm.partials.subnav')

    <x-glass-banner
        theme="blue"
        eyebrow="Results & Audit Ledger"
        title="Evaluation Reports & Marks Ledger"
        subtitle="Inspect per-session marks registers, view individual annotated scripts, drill into question analytics, and print official summaries."
        icon="fa-solid fa-clipboard-check"
    >
        <x-slot:actions>
            @if($selectedSession)
                <a href="{{ route('osm.reports.analytics', $selectedSession->id) }}"
                   class="inline-flex items-center space-x-1.5 px-3.5 py-2 rounded-full bg-white hover:bg-sky-50 text-sky-700 font-bold text-xs border border-sky-200 shadow-2xs transition whitespace-nowrap">
                    <i class="fa-solid fa-chart-pie text-[11px]"></i>
                    <span>Analytics</span>
                </a>
                <a href="{{ route('osm.reports.evaluator', $selectedSession->id) }}"
                   class="inline-flex items-center space-x-1.5 px-3.5 py-2 rounded-full bg-white hover:bg-blue-50 text-blue-700 font-bold text-xs border border-blue-200 shadow-2xs transition whitespace-nowrap">
                    <i class="fa-solid fa-user-check text-[11px]"></i>
                    <span>Evaluators</span>
                </a>
                <button type="button" onclick="window.print()"
                        class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full font-bold text-xs hover:brightness-110 transition whitespace-nowrap cursor-pointer"
                        style="background: linear-gradient(135deg, #1d4ed8 0%, #3b82f6 100%); color: #ffffff; box-shadow: 0 6px 16px -4px rgba(37, 99, 235, 0.45);">
                    <i class="fa-solid fa-print text-[11px]"></i>
                    <span>Print</span>
                </button>
            @else
                <a href="{{ route('osm.sessions.create') }}"
                   class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full font-bold text-xs hover:brightness-110 transition whitespace-nowrap"
                   style="background: linear-gradient(135deg, #1d4ed8 0%, #3b82f6 100%); color: #ffffff; box-shadow: 0 6px 16px -4px rgba(37, 99, 235, 0.45);">
                    <i class="fa-solid fa-plus text-[11px]"></i>
                    <span>New Session</span>
                </a>
            @endif
        </x-slot:actions>
    </x-glass-banner>

    <!-- Session Selector Card -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5">
        <form method="GET" action="{{ route('osm.reports') }}" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end text-xs">
            <div class="md:col-span-9 space-y-1">
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider">Evaluation Session</label>
                <select name="session_id" onchange="this.form.submit()"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-blue-400 focus:ring-2 focus:ring-blue-500/20 outline-none transition font-medium">
                    <option value="">-- Select a session --</option>
                    @foreach($sessions as $s)
                        <option value="{{ $s->id }}" {{ $selectedSession && $selectedSession->id == $s->id ? 'selected' : '' }}>
                            {{ $s->title }} ({{ $s->subject?->name ?? 'Subject' }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-3">
                <button type="submit"
                        class="w-full py-2.5 px-4 rounded-xl font-bold text-white transition flex items-center justify-center space-x-1.5 hover:brightness-110 cursor-pointer"
                        style="background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%);">
                    <i class="fa-solid fa-folder-open text-[11px]"></i>
                    <span>View Ledger</span>
                </button>
            </div>
        </form>
    </div>

    @if($selectedSession)
        @php
            $evalCount = $papers->whereIn('status', ['Evaluated', 'Moderated'])->count();
            $avgScore = $evalCount > 0 ? round($papers->whereIn('status', ['Evaluated', 'Moderated'])->average('total_score'), 1) : 0;
            $highest = $evalCount > 0 ? $papers->whereIn('status', ['Evaluated', 'Moderated'])->max('total_score') : 0;
        @endphp

        <!-- Executive Summary Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs text-center">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Candidates</div>
                <div class="text-2xl font-black text-slate-800 mt-1">{{ $papers->count() }}</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs text-center">
                <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Evaluated Papers</div>
                <div class="text-2xl font-black text-emerald-600 mt-1">{{ $evalCount }}</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs text-center">
                <div class="text-[11px] font-bold uppercase tracking-wider text-blue-600">Average Mark</div>
                <div class="text-2xl font-black text-blue-600 mt-1">
                    {{ $avgScore }} <span class="text-xs font-bold text-slate-400">/ {{ (int)$selectedSession->total_marks }}</span>
                </div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs text-center">
                <div class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Top Score</div>
                <div class="text-2xl font-black text-amber-600 mt-1">
                    {{ $highest }} <span class="text-xs font-bold text-slate-400">/ {{ (int)$selectedSession->total_marks }}</span>
                </div>
            </div>
        </div>

        <!-- Score Roster Table -->
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center space-x-2">
                    <i class="fa-solid fa-clipboard-check text-blue-600 text-sm"></i>
                    <h3 class="text-sm font-black text-slate-800">Marks Ledger: {{ $selectedSession->title }}</h3>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-white border border-slate-200 text-slate-700 font-bold text-[11px]">Subject: {{ $selectedSession->subject?->name ?? 'Subject' }}</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] border-b border-slate-100">
                        <tr>
                            <th class="py-3 px-4">Student</th>
                            <th class="py-3 px-4">Roll</th>
                            <th class="py-3 px-4">Evaluator</th>
                            <th class="py-3 px-4">Score</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">View</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($papers as $paper)
                            @php
                                $finalScore = $paper->is_moderated ? $paper->moderated_score : $paper->total_score;
                                $pct = $selectedSession->total_marks > 0 ? round(($finalScore / $selectedSession->total_marks) * 100) : 0;
                            @endphp
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-slate-900">{{ $paper->student?->first_name }} {{ $paper->student?->last_name }}</div>
                                    <div class="text-[11px] text-slate-400">Code: {{ $paper->anonymous_code }}</div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono font-semibold text-[11px]">{{ $paper->student?->admission_number ?? '1' }}</span>
                                </td>
                                <td class="py-3.5 px-4 font-semibold text-slate-600">
                                    {{ $paper->evaluator?->first_name ?? 'Faculty' }} {{ $paper->evaluator?->last_name ?? '' }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="font-black {{ $paper->status == 'Evaluated' || $paper->status == 'Moderated' ? 'text-emerald-600' : 'text-slate-400' }}">
                                        {{ $finalScore }} / {{ (int)$selectedSession->total_marks }}
                                    </span>
                                    <span class="block text-[11px] text-slate-400">({{ $pct }}%)</span>
                                </td>
                                <td class="py-3.5 px-4">
                                    @if($paper->status == 'Moderated')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-sky-700"><i class="fa-solid fa-scale-balanced mr-1"></i> Moderated</span>
                                    @elseif($paper->status == 'Evaluated')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700"><i class="fa-solid fa-circle-check mr-1"></i> Evaluated</span>
                                    @elseif($paper->status == 'Rejected')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700">Rejected</span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">Pending</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <a href="{{ route('osm.evaluate.canvas', $paper->id) }}"
                                       class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-[11px] transition inline-flex items-center space-x-1" title="View Marked Script">
                                        <i class="fa-solid fa-file-signature text-[10px]"></i>
                                        <span>View</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 text-center text-slate-400">No papers found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs py-14 text-center text-slate-400">
            <i class="fa-solid fa-chart-column text-4xl mb-3 block text-slate-300"></i>
            <h5 class="text-sm font-bold text-slate-600">Select a session to view its report.</h5>
        </div>
    @endif
</div>
@endsection
