@extends('layouts.app')

@section('title', 'Online Exams — Student Portal')

@section('content')
<div class="space-y-6">
    @include('portal._header', [
        'title' => 'Online Exams & Tests',
        'subtitle' => 'Attempt assigned computer-based tests and review your results.',
        'routeName' => 'portal.online-exams',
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
                <h2 class="font-bold text-slate-800 text-sm">Assigned Examinations</h2>
            </div>
            <div class="divide-y divide-slate-100 text-xs">
                @forelse($exams as $ex)
                    @php $attempt = $attempts[$ex->id] ?? null; @endphp
                    <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="font-black text-slate-900 text-sm">{{ $ex->title }}</span>
                                <span class="px-2 py-0.5 rounded bg-purple-50 text-purple-700 font-bold text-[10px]">{{ $ex->subject?->name ?? 'General' }}</span>
                                @if($attempt)
                                    <span class="px-2 py-0.5 rounded {{ $attempt->status === 'Passed' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }} font-bold text-[10px]">
                                        {{ $attempt->status }} ({{ $attempt->percentage }}%)
                                    </span>
                                @endif
                            </div>
                            <div class="text-[11px] text-slate-500">
                                Duration: <strong>{{ $ex->duration }} min</strong> •
                                Questions: <strong>{{ $ex->questions_count }}</strong> •
                                Total Marks: <strong>{{ $ex->total_marks }}</strong>
                                @if($ex->negative_marking) • Negative Marking: -{{ $ex->negative_mark_rate }} @endif
                            </div>
                        </div>

                        <div>
                            @if($attempt)
                                <a href="{{ route('portal.online-exams.result', $attempt->id) }}" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded-xl text-xs transition inline-flex items-center space-x-1.5">
                                    <i class="fa-solid fa-chart-simple"></i>
                                    <span>View Result</span>
                                </a>
                            @elseif($user->isParent())
                                <span class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-600 font-bold text-[11px] inline-block">
                                    <i class="fa-solid fa-lock mr-1"></i>Student Attempts Only
                                </span>
                            @else
                                <a href="{{ route('portal.online-exams.take', ['id' => $ex->id, 'student_id' => $selectedStudent->id]) }}" class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded-xl text-xs transition inline-flex items-center space-x-1.5">
                                    <i class="fa-solid fa-play"></i>
                                    <span>Start Exam</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="p-10 text-center text-slate-400">No online exams are available for your class right now.</div>
                @endforelse
            </div>
        </div>
    @endif
</div>
@endsection
