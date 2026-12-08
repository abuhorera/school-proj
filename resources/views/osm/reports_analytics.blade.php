@extends('layouts.app')

@section('title', 'Analytics - ' . $session->title)

@section('content')
<div class="space-y-6">
    @include('osm.partials.subnav')

    <x-glass-banner
        theme="indigo"
        eyebrow="Pedagogical Insights"
        :title="'Analytics — ' . $session->title"
        subtitle="{{ $session->subject?->name ?? 'Subject' }} · {{ $session->schoolClass?->name ?? 'Class' }} / {{ $session->section?->name ?? 'A' }}"
        icon="fa-solid fa-chart-pie"
    >
        <x-slot:actions>
            <a href="{{ route('osm.reports', ['session_id' => $session->id]) }}"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 shadow-2xs transition whitespace-nowrap">
                <i class="fa-solid fa-arrow-left text-[11px]"></i>
                <span>Back to Report</span>
            </a>
            <a href="{{ route('osm.reports.evaluator', $session->id) }}"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full font-bold text-xs hover:brightness-110 transition whitespace-nowrap"
               style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%); color: #ffffff; box-shadow: 0 6px 16px -4px rgba(79, 70, 229, 0.45);">
                <i class="fa-solid fa-user-check text-[11px]"></i>
                <span>Evaluator Performance</span>
            </a>
        </x-slot:actions>
    </x-glass-banner>

    <!-- Metric Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs text-center">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Evaluated Papers</div>
            <div class="text-2xl font-black text-slate-800 mt-1">{{ $stats['evaluated'] }} / {{ $stats['total_papers'] }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs text-center">
            <div class="text-[11px] font-bold uppercase tracking-wider text-blue-600">Average Score</div>
            <div class="text-2xl font-black text-blue-600 mt-1">
                {{ $stats['avg_score'] }} <span class="text-xs font-bold text-slate-400">({{ $session->total_marks > 0 ? round(($stats['avg_score'] / $session->total_marks) * 100) : 0 }}%)</span>
            </div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs text-center">
            <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Highest Mark</div>
            <div class="text-2xl font-black text-emerald-600 mt-1">{{ $stats['highest_score'] }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs text-center">
            <div class="text-[11px] font-bold uppercase tracking-wider text-rose-600">Lowest Mark</div>
            <div class="text-2xl font-black text-rose-600 mt-1">{{ $stats['lowest_score'] }}</div>
        </div>
    </div>

    <!-- Performance Bands & Score Distribution -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center space-x-2">
            <i class="fa-solid fa-chart-bar text-indigo-600 text-sm"></i>
            <h3 class="text-sm font-black text-slate-800">Performance Bands &amp; Score Distribution</h3>
        </div>
        <div class="p-5 grid grid-cols-2 lg:grid-cols-4 gap-4 text-center">
            <div class="p-4 rounded-2xl bg-emerald-50/70 border border-emerald-100">
                <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold text-[10px] uppercase inline-block mb-1.5">Distinction (&ge;75%)</span>
                <div class="text-2xl font-black text-emerald-700">{{ $stats['distinction_count'] }}</div>
            </div>
            <div class="p-4 rounded-2xl bg-blue-50/70 border border-blue-100">
                <span class="px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-700 font-bold text-[10px] uppercase inline-block mb-1.5">First Division (60-74%)</span>
                <div class="text-2xl font-black text-blue-700">{{ $stats['first_div_count'] }}</div>
            </div>
            <div class="p-4 rounded-2xl bg-amber-50/70 border border-amber-100">
                <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold text-[10px] uppercase inline-block mb-1.5">Second Division (40-59%)</span>
                <div class="text-2xl font-black text-amber-700">{{ $stats['pass_count'] }}</div>
            </div>
            <div class="p-4 rounded-2xl bg-rose-50/70 border border-rose-100">
                <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 font-bold text-[10px] uppercase inline-block mb-1.5">Remedial (&lt;40%)</span>
                <div class="text-2xl font-black text-rose-700">{{ $stats['remedial_count'] }}</div>
            </div>
        </div>
    </div>

    <!-- Question Performance Breakdown Table -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center space-x-2">
            <i class="fa-solid fa-list-ol text-sky-600 text-sm"></i>
            <h3 class="text-sm font-black text-slate-800">Question-by-Question Difficulty &amp; Average Marks</h3>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] border-b border-slate-100">
                    <tr>
                        <th class="py-3 px-4">Q. No.</th>
                        <th class="py-3 px-4">Question Label &amp; Description</th>
                        <th class="py-3 px-4 text-center">Max Marks</th>
                        <th class="py-3 px-4 text-center">Average Marks</th>
                        <th class="py-3 px-4 text-center">Scoring %</th>
                        <th class="py-3 px-4">Pedagogical Difficulty</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($session->questions as $q)
                        @php
                            $avg = $q->scores()->where('is_checked', true)->average('marks_awarded') ?? 0;
                            $pct = $q->max_marks > 0 ? round(($avg / $q->max_marks) * 100) : 0;
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="py-3.5 px-4 font-black text-slate-800">{{ $q->question_number }}</td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-900">{{ $q->question_label }}</div>
                                <div class="text-[11px] text-slate-500">{{ $q->question_text }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-center font-bold text-slate-700">{{ (int)$q->max_marks }}</td>
                            <td class="py-3.5 px-4 text-center font-black text-blue-600">{{ round($avg, 1) }}</td>
                            <td class="py-3.5 px-4 text-center">
                                <div class="font-bold text-slate-700 mb-1">{{ $pct }}%</div>
                                <div class="w-16 mx-auto bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                    <div class="h-1.5 rounded-full {{ $pct >= 70 ? 'bg-emerald-500' : ($pct >= 40 ? 'bg-amber-500' : 'bg-rose-500') }}" style="width: {{ $pct }}%;"></div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($pct >= 75)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">High Mastery (Easy)</span>
                                @elseif($pct >= 50)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-sky-700">Standard (Moderate)</span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700">Needs Remedial (Hard)</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-400">No questions configured for this session.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
