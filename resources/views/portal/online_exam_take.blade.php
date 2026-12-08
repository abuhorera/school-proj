@extends('layouts.app')

@section('title', $exam->title . ' — Online Exam')

@section('content')
<div class="space-y-6">
    <div class="bg-slate-900 text-white rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-purple-300">Computer-Based Exam</span>
            <h1 class="text-lg font-black mt-0.5">{{ $exam->title }}</h1>
            <p class="text-xs text-slate-300">
                {{ $selectedStudent->full_name }} • {{ $exam->subject?->name ?? 'Subject' }} • {{ $questions->count() }} Questions ({{ $exam->total_marks }} Marks)
            </p>
        </div>
        <div class="bg-slate-800 border border-slate-700 px-4 py-2 rounded-xl text-center">
            <div class="text-[10px] uppercase text-slate-400">Time Remaining</div>
            <div id="portalExamTimer" class="font-mono font-black text-base text-emerald-400">{{ str_pad((string) $exam->duration, 2, '0', STR_PAD_LEFT) }}:00</div>
        </div>
    </div>

    <form id="portalExamForm" method="POST" action="{{ route('portal.online-exams.submit', $exam->id) }}" class="space-y-4">
        @csrf
        <input type="hidden" name="student_id" value="{{ $selectedStudent->id }}">

        @foreach($questions as $index => $q)
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-3">
                <div class="flex items-center justify-between border-b border-slate-100 pb-2 text-xs">
                    <span class="font-black text-purple-700">Question {{ $index + 1 }} of {{ $questions->count() }}</span>
                    <span class="font-bold text-emerald-600">+{{ $q->pivot->marks ?? $q->marks }} Marks</span>
                </div>
                <p class="text-sm font-bold text-slate-900">{{ $q->question }}</p>

                @if(is_array($q->options))
                    @php $isMulti = ($q->question_type === 'multiple_choice'); @endphp
                    <div class="space-y-2 text-xs">
                        @if($isMulti)
                            <div class="text-[11px] font-semibold text-indigo-600">Select all correct options:</div>
                        @endif
                        @foreach($q->options as $opt)
                            <label class="flex items-center space-x-3 p-3 rounded-xl border border-slate-200 hover:border-purple-400 cursor-pointer">
                                <input type="{{ $isMulti ? 'checkbox' : 'radio' }}"
                                       name="answers[{{ $q->id }}]{{ $isMulti ? '[]' : '' }}"
                                       value="{{ $opt['key'] ?? '' }}"
                                       class="text-purple-600 focus:ring-purple-500">
                                <span class="w-6 h-6 rounded-lg bg-slate-100 font-black text-slate-700 flex items-center justify-center">{{ $opt['key'] ?? '' }}</span>
                                <span class="font-medium text-slate-800">{{ $opt['text'] ?? '' }}</span>
                            </label>
                        @endforeach
                    </div>
                @endif
            </div>
        @endforeach

        <div class="flex items-center justify-between pt-2">
            <a href="{{ route('portal.online-exams', ['student_id' => $selectedStudent->id]) }}" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-700">
                Cancel
            </a>
            <button type="submit" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs shadow-sm transition">
                <i class="fa-solid fa-check-double mr-1"></i>Submit Exam
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
(function () {
    var totalSeconds = {{ max(1, (int) $exam->duration) }} * 60;
    var display = document.getElementById('portalExamTimer');
    var form = document.getElementById('portalExamForm');
    if (!display || !form) return;

    var timer = setInterval(function () {
        totalSeconds--;
        if (totalSeconds <= 0) {
            clearInterval(timer);
            form.submit();
            return;
        }
        var mins = Math.floor(totalSeconds / 60);
        var secs = totalSeconds % 60;
        display.textContent = String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
        if (totalSeconds <= 60) {
            display.className = 'font-mono font-black text-base text-rose-400';
        }
    }, 1000);
})();
</script>
@endpush
@endsection
