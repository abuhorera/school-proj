@extends('layouts.app')

@section('title', 'Exam Result — Student Portal')

@section('content')
<div class="space-y-6">
    @include('portal._header', [
        'title' => $attempt->exam?->title ?? 'Exam Result',
        'subtitle' => ($attempt->exam?->subject?->name ?? 'Subject') . ' • Submitted ' . ($attempt->submitted_at?->format('d M Y, H:i') ?? ''),
        'routeName' => 'portal.online-exams',
        'user' => $user,
        'students' => $students,
        'selectedStudent' => $student,
    ])

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="text-[11px] font-bold uppercase text-slate-500">Score</div>
            <div class="text-2xl font-black text-slate-900 mt-1">{{ $attempt->score_obtained }} / {{ $attempt->exam?->total_marks ?? $attempt->total_questions }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="text-[11px] font-bold uppercase text-slate-500">Percentage</div>
            <div class="text-2xl font-black text-purple-700 mt-1">{{ $attempt->percentage }}%</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="text-[11px] font-bold uppercase text-slate-500">Correct / Wrong</div>
            <div class="text-2xl font-black text-slate-900 mt-1">
                <span class="text-emerald-600">{{ $attempt->correct_answers_count }}</span> / <span class="text-rose-600">{{ $attempt->incorrect_answers_count }}</span>
            </div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="text-[11px] font-bold uppercase text-slate-500">Result Status</div>
            <div class="text-2xl font-black {{ $attempt->status === 'Passed' ? 'text-emerald-600' : 'text-rose-600' }} mt-1">{{ $attempt->status }}</div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="font-bold text-slate-800 text-sm">Question-by-Question Review</h2>
            <a href="{{ route('portal.online-exams', ['student_id' => $student->id]) }}" class="text-xs font-bold text-purple-600 hover:underline">Back to Online Exams</a>
        </div>
        <div class="divide-y divide-slate-100 text-xs">
            @foreach($attempt->exam?->questions ?? [] as $i => $q)
                @php $ans = $attempt->student_answers[$q->id] ?? null; @endphp
                <div class="p-4 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-slate-900">Q{{ $i + 1 }}. {{ $q->question }}</span>
                        @if($ans && !empty($ans['is_correct']))
                            <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 font-bold text-[10px]">Correct (+{{ $ans['marks_awarded'] }})</span>
                        @elseif($ans && $ans['selected'] !== null)
                            <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-700 font-bold text-[10px]">Incorrect ({{ $ans['marks_awarded'] }})</span>
                        @else
                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-bold text-[10px]">Skipped</span>
                        @endif
                    </div>
                    <div class="text-[11px] text-slate-500">
                        Your Answer: <strong>{{ $ans['selected'] ?? '—' }}</strong> •
                        Correct Answer: <strong class="text-emerald-700">{{ $q->correct_answers[0] ?? '—' }}</strong>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
