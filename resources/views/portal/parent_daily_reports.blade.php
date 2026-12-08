@extends('layouts.app')

@section('title', 'Teacher Daily Reports & Behavior — Parent Panel')

@section('content')
<div class="space-y-6">
    @include('portal._header', [
        'title' => 'Teacher Daily Reports & Behavior Remarks',
        'subtitle' => 'Approved classroom teaching summaries and student behavior notes.',
        'routeName' => 'portal.parent.daily-reports',
        'user' => $user,
        'students' => $students,
        'selectedStudent' => $selectedStudent,
    ])

    @if(!$selectedStudent)
        <div class="bg-white p-8 rounded-2xl border border-slate-200 text-center text-xs text-slate-500">
            No linked student profile found.
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 text-xs">
            <!-- Classroom Daily Reports -->
            <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-4 border-b border-slate-100">
                    <h2 class="font-bold text-slate-900 text-sm">Approved Classroom Daily Reports</h2>
                    <p class="text-[11px] text-slate-500">
                        {{ $academic['class_name'] ?? 'Class' }} {{ !empty($academic['section_name']) ? '- ' . $academic['section_name'] : '' }}
                    </p>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($reports as $rep)
                        <div class="p-4 space-y-2">
                            <div class="flex items-center justify-between">
                                <div class="font-bold text-slate-900">
                                    {{ $rep->report_date ? $rep->report_date->format('d M Y') : 'Report' }}
                                    @if($rep->staff) • {{ $rep->staff->first_name }} {{ $rep->staff->last_name }} @endif
                                </div>
                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold text-[10px] uppercase">Approved</span>
                            </div>
                            @if($rep->day_summary)
                                <p class="text-slate-600">{{ $rep->day_summary }}</p>
                            @endif
                            @foreach($rep->entries as $entry)
                                @if(empty($academic['class_id']) || (int) $entry->class_id === (int) $academic['class_id'])
                                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                                        <div class="font-bold text-slate-800">
                                            {{ $entry->subject?->name ?? 'Lesson' }}
                                            @if($entry->topic_taught) — {{ $entry->topic_taught }} @endif
                                        </div>
                                        @if($entry->homework_assigned)
                                            <div class="text-[11px] text-blue-700 mt-0.5">Homework: {{ $entry->homework_assigned }}</div>
                                        @endif
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @empty
                        <div class="p-8 text-center text-slate-400">No approved daily reports published for this class yet.</div>
                    @endforelse
                </div>
            </div>

            <!-- Behavior Remarks -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-4 border-b border-slate-100">
                    <h2 class="font-bold text-slate-900 text-sm">Behavior &amp; Conduct Notes</h2>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($behaviors as $beh)
                        <div class="p-4 space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-800">{{ $beh->title ?? $beh->category ?? 'Observation' }}</span>
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px]">{{ $beh->type ?? $beh->points ?? 'Note' }}</span>
                            </div>
                            @if($beh->description || $beh->remarks)
                                <p class="text-[11px] text-slate-600">{{ $beh->description ?? $beh->remarks }}</p>
                            @endif
                            <div class="text-[10px] text-slate-400">{{ $beh->incident_date ?? $beh->created_at?->format('d M Y') }}</div>
                        </div>
                    @empty
                        <div class="p-8 text-center text-slate-400">No behavior remarks recorded.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
