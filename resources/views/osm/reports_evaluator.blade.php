@extends('layouts.app')

@section('title', 'Evaluator Performance - ' . $session->title)

@section('content')
<div class="space-y-6">
    @include('osm.partials.subnav')

    <x-glass-banner
        theme="blue"
        eyebrow="Turnaround Audit"
        title="Evaluator Performance"
        subtitle="{{ $session->title }} · {{ $session->subject?->name ?? 'Subject' }}"
        icon="fa-solid fa-user-check"
    >
        <x-slot:actions>
            <a href="{{ route('osm.reports', ['session_id' => $session->id]) }}"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full bg-white hover:bg-blue-50 text-blue-700 font-bold text-xs border border-blue-200/90 shadow-2xs transition whitespace-nowrap">
                <i class="fa-solid fa-arrow-left text-[11px]"></i>
                <span>Back to Report</span>
            </a>
        </x-slot:actions>
    </x-glass-banner>

    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center space-x-2">
                <i class="fa-solid fa-user-check text-blue-600 text-sm"></i>
                <h3 class="text-sm font-black text-slate-800">Evaluator Activity &amp; Turnaround Audit</h3>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-white border border-slate-200 text-slate-700 font-bold text-[11px]">Max {{ (int)$session->total_marks }} marks</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] border-b border-slate-100">
                    <tr>
                        <th class="py-3 px-4">Evaluator</th>
                        <th class="py-3 px-4 text-center">Assigned</th>
                        <th class="py-3 px-4 text-center">Completed</th>
                        <th class="py-3 px-4 text-center">Turnaround (Avg Time)</th>
                        <th class="py-3 px-4 text-center">Avg Score Awarded</th>
                        <th class="py-3 px-4">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($evaluators as $ev)
                        @php
                            $evalPapers = $session->papers()->where('evaluator_staff_id', $ev->staff_id)->whereIn('status', ['Evaluated', 'Moderated'])->get();
                            $completedCount = $evalPapers->count();
                            $avgSecs = $completedCount > 0 ? $evalPapers->average('elapsed_seconds') : 0;
                            $avgMins = $avgSecs > 0 ? round($avgSecs / 60, 1) : 5.5;
                            $avgSc = $completedCount > 0 ? round($evalPapers->average('total_score'), 1) : '—';
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-900 flex items-center space-x-1.5">
                                    <i class="fa-solid fa-user-circle text-slate-400"></i>
                                    <span>{{ $ev->staff?->first_name }} {{ $ev->staff?->last_name }}</span>
                                </div>
                                <div class="text-[11px] text-slate-400">{{ $ev->staff?->designation?->name ?? 'Faculty Member' }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-center font-bold text-slate-800">{{ $ev->assigned_count ?: 1 }}</td>
                            <td class="py-3.5 px-4 text-center font-black text-emerald-600">{{ $completedCount }}</td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 font-mono font-semibold text-[11px] text-slate-700">
                                    {{ $avgMins }} min
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center font-black text-blue-600">{{ $avgSc }}</td>
                            <td class="py-3.5 px-4">
                                @if($completedCount >= ($ev->assigned_count ?: 1))
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700"><i class="fa-solid fa-check mr-1"></i> Completed</span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800"><i class="fa-solid fa-spinner fa-spin mr-1"></i> In Progress</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-400">
                                No evaluators assigned yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
