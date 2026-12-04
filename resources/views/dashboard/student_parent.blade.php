@extends('layouts.app')

@section('title', 'Student & Parent Portal')

@section('content')
<div class="space-y-6">
    <!-- Welcome Banner -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 rounded-2xl p-5 text-white shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-indigo-500/20 text-indigo-300 border border-indigo-400/30">
                {{ $user->isParent() ? 'Parent Portal' : 'Student Portal' }}
            </span>
            <h1 class="text-xl md:text-2xl font-black tracking-tight mt-1">Welcome, {{ $user->name }}</h1>
            <p class="text-xs text-slate-300 mt-0.5">
                {{ $school?->name ?? 'School Portal' }} {{ $currentSession ? '• Session ' . $currentSession->name : '' }}
            </p>
        </div>
        <a href="{{ route('portal.progress-reports.index') }}" class="inline-flex items-center space-x-2 bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold px-4 py-2 rounded-xl shadow-xs transition">
            <i class="fa-solid fa-file-invoice"></i>
            <span>Annual Progress Reports</span>
        </a>
    </div>

    <!-- Linked Students + Quick Results -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="font-bold text-slate-800 text-sm">My Linked Student Profile(s)</h2>
                <span class="text-[11px] text-slate-500">{{ $publishedExams->count() }} Published Exam(s)</span>
            </div>

            @if($students->isEmpty())
                <div class="p-8 text-center text-xs text-slate-500">
                    No student profile linked yet. Contact your school administrator.
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($students as $st)
                        <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <div class="font-bold text-slate-900 text-sm">{{ $st->full_name }}</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    Adm No: <strong class="font-mono">{{ $st->admission_number }}</strong> •
                                    Class: <strong>{{ $st->latestEnrollment?->schoolClass?->name ?? '—' }} {{ $st->latestEnrollment?->section?->name ? '- ' . $st->latestEnrollment->section->name : '' }}</strong>
                                </div>
                            </div>
                            <div class="flex items-center space-x-2">
                                <a href="{{ route('portal.progress-reports.index', ['student_id' => $st->id]) }}" class="px-3 py-1.5 bg-purple-600 hover:bg-purple-700 text-white rounded-lg text-xs font-bold">
                                    View Progress Reports
                                </a>
                                @if($publishedExams->isNotEmpty())
                                    <a href="{{ route('portal.progress-reports.pdf', ['student_id' => $st->id, 'exam_id' => $publishedExams->first()->id, 'single' => 1]) }}" class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-xs font-bold">
                                        Latest PDF
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Notices -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4">
            <h3 class="font-bold text-slate-800 text-xs uppercase tracking-wider mb-3">School Notices</h3>
            <div class="space-y-2.5 text-xs">
                @forelse($notices as $n)
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100">
                        <div class="font-bold text-slate-800">{{ $n->title }}</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">{{ \Illuminate\Support\Str::limit($n->content ?? $n->description ?? '', 90) }}</div>
                    </div>
                @empty
                    <p class="text-slate-400 text-xs">No active notices.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
