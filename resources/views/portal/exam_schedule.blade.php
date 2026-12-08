@extends('layouts.app')

@section('title', 'Exam Date Sheet & Admit Card — Student Portal')

@section('content')
<div class="space-y-6">
    @include('portal._header', [
        'title' => 'Exam Date Sheet & Admit Card',
        'subtitle' => ($academic['class_name'] ?? 'Class') . (!empty($academic['section_name']) ? ' - ' . $academic['section_name'] : ''),
        'routeName' => 'portal.exam-schedule',
        'user' => $user,
        'students' => $students,
        'selectedStudent' => $selectedStudent,
    ])

    @if(!$selectedStudent)
        <div class="bg-white p-8 rounded-2xl border border-slate-200 text-center text-xs text-slate-500">
            No linked student profile found.
        </div>
    @elseif($exams->isEmpty())
        <div class="bg-white p-10 rounded-2xl border border-slate-200 text-center text-xs text-slate-400">
            No examinations scheduled yet.
        </div>
    @else
        @foreach($exams as $ex)
            @php $rows = $schedulesByExam[$ex->id] ?? collect(); @endphp
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="font-black text-slate-900 text-sm">{{ $ex->name }}</h2>
                            @if($ex->term)
                                <span class="px-2 py-0.5 rounded bg-purple-50 text-purple-700 font-bold text-[10px]">{{ $ex->term }}</span>
                            @endif
                        </div>
                        <p class="text-[11px] text-slate-500">
                            {{ $ex->academicSession?->name ?? '' }}
                            @if($ex->start_date) • Starts {{ \Carbon\Carbon::parse($ex->start_date)->format('d M Y') }} @endif
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('portal.admit-card', ['student_id' => $selectedStudent->id, 'exam_id' => $ex->id, 'format' => 'detailed']) }}"
                           class="px-3.5 py-1.5 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded-lg text-xs inline-flex items-center space-x-1.5">
                            <i class="fa-solid fa-id-card"></i>
                            <span>Download / Print Admit Card</span>
                        </a>
                    </div>
                </div>

                @if($rows->isEmpty())
                    <div class="p-6 text-center text-xs text-slate-400">Subject date sheet not published for your class yet.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-600">Date</th>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-600">Subject</th>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-600">Timing</th>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-600">Room</th>
                                    <th class="px-4 py-2.5 text-right font-bold text-slate-600">Max Marks</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($rows as $s)
                                    <tr>
                                        <td class="px-4 py-2.5 font-semibold text-slate-800">
                                            {{ $s->exam_date ? \Carbon\Carbon::parse($s->exam_date)->format('D, d M Y') : '—' }}
                                        </td>
                                        <td class="px-4 py-2.5 font-bold text-slate-900">{{ $s->subject?->name ?? 'Subject' }}</td>
                                        <td class="px-4 py-2.5 font-mono text-slate-600">
                                            {{ $s->start_time ?? '—' }}{{ $s->end_time ? ' – ' . $s->end_time : '' }}
                                        </td>
                                        <td class="px-4 py-2.5 text-slate-600">{{ $s->room_no ?? '—' }}</td>
                                        <td class="px-4 py-2.5 text-right font-semibold">{{ $s->max_marks ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endforeach
    @endif
</div>
@endsection
