@extends('layouts.app')

@section('title', 'Homework & Study Material — Student Portal')

@section('content')
<div class="space-y-6">
    @include('portal._header', [
        'title' => 'Homework, Classwork & Study Material',
        'subtitle' => ($academic['class_name'] ?? 'Class') . (!empty($academic['section_name']) ? ' - ' . $academic['section_name'] : ''),
        'routeName' => 'portal.academics',
        'user' => $user,
        'students' => $students,
        'selectedStudent' => $selectedStudent,
    ])

    @if(!$selectedStudent)
        <div class="bg-white p-8 rounded-2xl border border-slate-200 text-center text-xs text-slate-500">
            No linked student profile found.
        </div>
    @else
        <!-- Homework Assignments -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-100">
                <h2 class="font-bold text-slate-800 text-sm">Homework Assignments</h2>
                <p class="text-[11px] text-slate-500">View assignments and upload your work before the due date.</p>
            </div>
            <div class="divide-y divide-slate-100 text-xs">
                @forelse($homeworks as $hw)
                    @php $sub = $submissions[$hw->id] ?? null; @endphp
                    <div class="p-4 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-black text-slate-900 text-sm">{{ $hw->title }}</span>
                                    <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 font-bold text-[10px]">{{ $hw->subject?->name ?? 'Subject' }}</span>
                                    @if($sub)
                                        <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 font-bold text-[10px] uppercase">{{ $sub->status }}</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-700 font-bold text-[10px] uppercase">Pending</span>
                                    @endif
                                </div>
                                @if($hw->description)
                                    <p class="text-slate-600">{{ $hw->description }}</p>
                                @endif
                                <div class="text-[11px] text-slate-500">
                                    Due Date: <strong>{{ $hw->due_date ? \Carbon\Carbon::parse($hw->due_date)->format('d M Y') : '—' }}</strong>
                                    @if($hw->staff) • Assigned by {{ $hw->staff->first_name }} {{ $hw->staff->last_name }} @endif
                                </div>
                                @if($hw->file_path || $hw->study_material_id)
                                    <div class="pt-1">
                                        <a href="{{ route('portal.homework.download', ['id' => $hw->id, 'student_id' => $selectedStudent->id]) }}"
                                           class="inline-flex items-center space-x-1.5 px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] transition">
                                            <i class="fa-solid fa-paperclip"></i>
                                            <span>Download Teacher Worksheet</span>
                                        </a>
                                    </div>
                                @endif
                                @if($sub)
                                    <div class="text-[11px] text-emerald-700 bg-emerald-50 px-2.5 py-1.5 rounded-lg inline-block mt-1">
                                        Submitted: <strong>{{ $sub->file_name }}</strong>
                                        @if($sub->marks !== null) • Marks: <strong>{{ $sub->marks }}</strong> @endif
                                        @if($sub->remarks) • Note: {{ $sub->remarks }} @endif
                                    </div>
                                @endif
                            </div>

                            @if($user->isParent())
                                <div class="shrink-0">
                                    <span class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-600 font-bold text-[11px] inline-block">
                                        <i class="fa-solid fa-eye mr-1"></i>Parent View (Student Submits)
                                    </span>
                                </div>
                            @else
                                <form method="POST" action="{{ route('portal.homework.submit', $hw->id) }}" enctype="multipart/form-data" class="flex flex-col sm:items-end gap-2 shrink-0">
                                    @csrf
                                    <input type="hidden" name="student_id" value="{{ $selectedStudent->id }}">
                                    <input type="file" name="file" required accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.zip" class="text-[11px] text-slate-600 max-w-xs">
                                    <button type="submit" class="px-3.5 py-1.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-lg text-xs transition">
                                        <i class="fa-solid fa-upload mr-1"></i>{{ $sub ? 'Re-submit Work' : 'Submit Homework' }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-slate-400">No homework assignments found for your class.</div>
                @endforelse
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Classwork Log -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-4 border-b border-slate-100">
                    <h2 class="font-bold text-slate-800 text-sm">Recent Classwork</h2>
                </div>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($classworks as $cw)
                        <div class="p-4 space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-800">{{ $cw->topic }}</span>
                                <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-bold text-[10px]">{{ $cw->subject?->name ?? 'Subject' }}</span>
                            </div>
                            <p class="text-[11px] text-slate-600">{{ $cw->content }}</p>
                            <div class="text-[10px] text-slate-400">{{ $cw->date ? \Carbon\Carbon::parse($cw->date)->format('d M Y') : '' }}</div>
                        </div>
                    @empty
                        <div class="p-8 text-center text-slate-400">No classwork entries recorded yet.</div>
                    @endforelse
                </div>
            </div>

            <!-- Syllabus & Study Materials -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-4 border-b border-slate-100">
                    <h2 class="font-bold text-slate-800 text-sm">Study Materials &amp; Syllabus</h2>
                </div>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($materials as $mat)
                        <div class="p-4 flex items-center justify-between gap-3">
                            <div>
                                <div class="font-bold text-slate-800">{{ $mat->title }}</div>
                                <div class="text-[11px] text-slate-500">{{ $mat->subject?->name ?? 'General' }} • {{ strtoupper($mat->type ?? 'FILE') }}</div>
                            </div>
                            <a href="{{ route('portal.material.download', ['id' => $mat->id, 'student_id' => $selectedStudent->id]) }}" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-lg text-xs shrink-0">
                                <i class="fa-solid fa-download mr-1"></i>Open
                            </a>
                        </div>
                    @empty
                        <div class="p-8 text-center text-slate-400">No study materials uploaded for your class yet.</div>
                    @endforelse

                    @if($syllabi->isNotEmpty())
                        <div class="p-4 bg-slate-50/70 space-y-2">
                            <div class="font-bold text-slate-700 text-[11px] uppercase">Syllabus Units</div>
                            @foreach($syllabi as $unit)
                                <div class="p-2.5 bg-white rounded-lg border border-slate-200/70">
                                    <div class="font-bold text-slate-800">{{ $unit->title }} <span class="text-slate-400 font-normal">({{ $unit->subject?->name ?? '' }})</span></div>
                                    @if($unit->description)
                                        <div class="text-[11px] text-slate-500 mt-0.5">{{ $unit->description }}</div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
