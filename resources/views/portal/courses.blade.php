@extends('layouts.app')

@section('title', 'Online Courses (LMS) — Student Portal')

@section('content')
<div class="space-y-6">
    @include('portal._header', [
        'title' => 'Online Courses & Certificates',
        'subtitle' => 'Track enrolled courses, lesson progress, and earned certificates.',
        'routeName' => 'portal.courses',
        'user' => $user,
        'students' => $students,
        'selectedStudent' => $selectedStudent,
    ])

    @if(!$selectedStudent)
        <div class="bg-white p-8 rounded-2xl border border-slate-200 text-center text-xs text-slate-500">
            No linked student profile found.
        </div>
    @else
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-100">
                <h2 class="font-bold text-slate-800 text-sm">My Enrolled Courses</h2>
            </div>
            <div class="divide-y divide-slate-100 text-xs">
                @forelse($enrolments as $enr)
                    <div class="p-4 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <div class="font-black text-slate-900 text-sm">{{ $enr->course?->title ?? 'Course' }}</div>
                                <div class="text-[11px] text-slate-500">
                                    {{ $enr->course?->category?->name ?? 'General' }} •
                                    {{ $enr->completed_lessons_count ?? 0 }} / {{ $enr->total_lessons_count ?? 0 }} lessons completed
                                </div>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $enr->status === 'completed' ? 'bg-emerald-100 text-emerald-700' : 'bg-indigo-100 text-indigo-700' }}">
                                {{ str_replace('_', ' ', $enr->status ?? 'enrolled') }} ({{ number_format((float) ($enr->progress_pct ?? 0), 0) }}%)
                            </span>
                        </div>
                        <div class="w-full bg-slate-100 h-2 rounded-full overflow-hidden">
                            <div class="bg-indigo-600 h-full" style="width: {{ min(100, max(0, (float) ($enr->progress_pct ?? 0))) }}%"></div>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-slate-400">No online courses enrolled yet.</div>
                @endforelse
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-100">
                <h2 class="font-bold text-slate-800 text-sm">Course Certificates</h2>
            </div>
            <div class="divide-y divide-slate-100 text-xs">
                @forelse($certificates as $cert)
                    <div class="p-4 flex items-center justify-between">
                        <div>
                            <div class="font-bold text-slate-900">{{ $cert->course?->title ?? 'Course Certificate' }}</div>
                            <div class="text-[11px] text-slate-500">
                                Certificate No: <span class="font-mono">{{ $cert->certificate_no ?? '—' }}</span> •
                                Issued: {{ $cert->issued_at?->format('d M Y') ?? '—' }}
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-700 font-bold text-[10px]">Verified</span>
                    </div>
                @empty
                    <div class="p-8 text-center text-slate-400">No course certificates earned yet.</div>
                @endforelse
            </div>
        </div>
    @endif
</div>
@endsection
