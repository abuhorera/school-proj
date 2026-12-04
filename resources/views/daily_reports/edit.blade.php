@extends('layouts.app')

@section('title', 'Daily Teaching Report — ' . \Carbon\Carbon::parse($reportDate)->format('d M Y'))
@section('flash_success_handled', '1')

@section('content')
<div class="space-y-5">
    @if(session('success'))
        <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-semibold flex items-center space-x-2">
            <i class="fa-solid fa-circle-check text-emerald-600"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs font-semibold flex items-center space-x-2">
            <i class="fa-solid fa-triangle-exclamation text-rose-600"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- Header & Date Selector -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <a href="{{ route('daily-reports.index', ['staff_id' => !$isScopedTeacher ? $staff->id : null]) }}" class="text-xs font-bold text-purple-600 hover:underline">
                    <i class="fa-solid fa-arrow-left mr-1"></i>All Daily Reports
                </a>
                <span class="text-slate-300">|</span>
                @php
                    $st = $report?->status ?? 'draft';
                    $badge = [
                        'draft' => 'bg-amber-100 text-amber-800',
                        'submitted' => 'bg-indigo-100 text-indigo-800',
                        'approved' => 'bg-emerald-100 text-emerald-800',
                        'returned' => 'bg-rose-100 text-rose-800',
                    ][$st] ?? 'bg-slate-100 text-slate-700';
                @endphp
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $badge }}">{{ $st }}</span>
            </div>
            <h2 class="text-lg font-black text-slate-900 mt-1">
                Daily Teaching Log — {{ $staff->full_name }} ({{ \Carbon\Carbon::parse($reportDate)->format('l, d M Y') }})
            </h2>
            @if($report && $report->status === 'returned' && $report->reviewer_remarks)
                <p class="mt-1 text-xs text-rose-700 font-semibold">
                    <i class="fa-solid fa-comment-dots mr-1"></i>Returned with Note: {{ $report->reviewer_remarks }}
                </p>
            @endif
        </div>

        <form method="GET" action="{{ route('daily-reports.edit') }}" class="flex items-center space-x-2 text-xs">
            @if(!$isScopedTeacher)
                <input type="hidden" name="staff_id" value="{{ $staff->id }}">
            @endif
            <input type="date" name="date" value="{{ $reportDate }}" class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg font-semibold">
            <button type="submit" class="px-3 py-1.5 bg-slate-800 text-white font-bold rounded-lg cursor-pointer">Load Date</button>
            @if($report)
                <a href="{{ route('daily-reports.print', $report->id) }}" target="_blank" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold rounded-lg">
                    <i class="fa-solid fa-print mr-1"></i>Print
                </a>
            @endif
        </form>
    </div>

    <!-- Period-Wise Teaching Log Form -->
    <form method="POST" action="{{ route('daily-reports.save') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="staff_id" value="{{ $staff->id }}">
        <input type="hidden" name="report_date" value="{{ $reportDate }}">

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70">
                <div>
                    <h3 class="font-bold text-slate-800 text-sm">Period-by-Period Teaching Entries</h3>
                    <p class="text-[11px] text-slate-500">Auto-populated from your Timetable &amp; Subject assignments for {{ \Carbon\Carbon::parse($reportDate)->format('l') }}. Student attendance counts pull automatically when marked.</p>
                </div>
                @if($canEdit)
                <button type="button" id="addPeriodBtn" class="px-3 py-1.5 bg-purple-50 hover:bg-purple-100 text-purple-700 border border-purple-200 font-bold rounded-lg text-xs cursor-pointer">
                    <i class="fa-solid fa-plus mr-1"></i>Add Substitution / Extra Period
                </button>
                @endif
            </div>

            <div id="entriesContainer" class="divide-y divide-slate-100">
                @forelse($prefillRows as $idx => $row)
                    @php
                        $topicKey = ($row['class_id'] ?? 0) . '_' . ($row['subject_id'] ?? 0);
                        $availableTopics = $lessonTopics->get($topicKey, collect());
                    @endphp
                    <div class="p-4 space-y-3 entry-row">
                        <input type="hidden" name="entries[{{ $idx }}][timetable_id]" value="{{ $row['timetable_id'] ?? '' }}">
                        <input type="hidden" name="entries[{{ $idx }}][time_slot_id]" value="{{ $row['time_slot_id'] ?? '' }}">

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 text-xs">
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Period / Slot</label>
                                <input type="text" name="entries[{{ $idx }}][period_label]" value="{{ old("entries.{$idx}.period_label", $row['period_label']) }}" {{ $canEdit ? 'required' : 'readonly' }} class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg font-semibold">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Class</label>
                                <select name="entries[{{ $idx }}][class_id]" {{ $canEdit ? 'required' : 'disabled' }} class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg">
                                    @foreach($classes as $c)
                                        <option value="{{ $c->id }}" {{ ($row['class_id'] ?? null) == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Section</label>
                                <select name="entries[{{ $idx }}][section_id]" {{ $canEdit ? '' : 'disabled' }} class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg">
                                    <option value="">All / None</option>
                                    @foreach($sections as $sec)
                                        <option value="{{ $sec->id }}" {{ ($row['section_id'] ?? null) == $sec->id ? 'selected' : '' }}>{{ $sec->schoolClass->name ?? '' }} - {{ $sec->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Subject</label>
                                <select name="entries[{{ $idx }}][subject_id]" {{ $canEdit ? '' : 'disabled' }} class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg">
                                    <option value="">-- Subject --</option>
                                    @foreach($subjects as $sub)
                                        <option value="{{ $sub->id }}" {{ ($row['subject_id'] ?? null) == $sub->id ? 'selected' : '' }}>{{ $sub->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Period Status</label>
                                <select name="entries[{{ $idx }}][period_status]" {{ $canEdit ? '' : 'disabled' }} class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg font-semibold">
                                    @foreach(\App\Models\TeacherDailyReportEntry::STATUSES as $k => $lbl)
                                        <option value="{{ $k }}" {{ ($row['period_status'] ?? 'taught') === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Attendance (P / Total)</label>
                                <div class="flex items-center space-x-1">
                                    <input type="number" min="0" name="entries[{{ $idx }}][students_present]" value="{{ $row['students_present'] ?? '' }}" placeholder="P" {{ $canEdit ? '' : 'readonly' }} class="w-1/2 px-2 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-center">
                                    <span class="text-slate-400">/</span>
                                    <input type="number" min="0" name="entries[{{ $idx }}][students_total]" value="{{ $row['students_total'] ?? '' }}" placeholder="Tot" {{ $canEdit ? '' : 'readonly' }} class="w-1/2 px-2 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-center">
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Topic Taught</label>
                                <input type="text" name="entries[{{ $idx }}][topic_taught]" value="{{ old("entries.{$idx}.topic_taught", $row['topic_taught'] ?? '') }}" placeholder="Chapter / Topic covered today" {{ $canEdit ? '' : 'readonly' }} class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Teaching Method</label>
                                <select name="entries[{{ $idx }}][teaching_method]" {{ $canEdit ? '' : 'disabled' }} class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg">
                                    @foreach(\App\Models\TeacherDailyReportEntry::METHODS as $m)
                                        <option value="{{ $m }}" {{ ($row['teaching_method'] ?? 'Lecture') === $m ? 'selected' : '' }}>{{ $m }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Lesson Plan Topic (Optional)</label>
                                <select name="entries[{{ $idx }}][lesson_plan_topic_id]" {{ $canEdit ? '' : 'disabled' }} class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg">
                                    <option value="">-- Link Lesson Plan Topic --</option>
                                    @foreach($availableTopics as $tp)
                                        <option value="{{ $tp->id }}" {{ ($row['lesson_plan_topic_id'] ?? null) == $tp->id ? 'selected' : '' }}>
                                            {{ $tp->topic_name }} ({{ $tp->coverage_status }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Classwork Summary</label>
                                <textarea name="entries[{{ $idx }}][classwork_summary]" rows="2" placeholder="What students practiced in class..." {{ $canEdit ? '' : 'readonly' }} class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg">{{ old("entries.{$idx}.classwork_summary", $row['classwork_summary'] ?? '') }}</textarea>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-600 mb-1">Homework Assigned</label>
                                <textarea name="entries[{{ $idx }}][homework_assigned]" rows="2" placeholder="Exercise / Reading homework..." {{ $canEdit ? '' : 'readonly' }} class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg">{{ old("entries.{$idx}.homework_assigned", $row['homework_assigned'] ?? '') }}</textarea>
                            </div>
                            <div class="flex flex-col justify-between">
                                <div>
                                    <label class="block font-bold text-slate-600 mb-1">Period Remarks</label>
                                    <input type="text" name="entries[{{ $idx }}][remarks]" value="{{ old("entries.{$idx}.remarks", $row['remarks'] ?? '') }}" placeholder="Special observation..." {{ $canEdit ? '' : 'readonly' }} class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg">
                                </div>
                                @if($canEdit)
                                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 text-[11px]">
                                    <label class="inline-flex items-center space-x-1 text-emerald-700 font-semibold cursor-pointer">
                                        <input type="checkbox" name="entries[{{ $idx }}][mark_topic_covered]" value="1" class="rounded text-emerald-600">
                                        <span>Mark Topic Covered</span>
                                    </label>
                                    <label class="inline-flex items-center space-x-1 text-indigo-700 font-semibold cursor-pointer">
                                        <input type="checkbox" name="entries[{{ $idx }}][sync_study_center]" value="1" class="rounded text-indigo-600">
                                        <span>Sync to Study Center</span>
                                    </label>
                                    <button type="button" class="js-remove-entry text-rose-500 hover:text-rose-700 font-bold cursor-pointer">Remove</button>
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div id="emptyNotice" class="p-8 text-center text-slate-400 text-xs">
                        No scheduled Timetable or Subject assignments found for this day. Click <strong>"Add Substitution / Extra Period"</strong> above to add a class entry.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- End-of-Day Summary Box -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
            <div>
                <label class="block font-bold text-slate-700 mb-1">End-of-Day Teaching Summary</label>
                <textarea name="day_summary" rows="3" {{ $canEdit ? '' : 'readonly' }} placeholder="Overall syllabus pace, student response, remedial notes..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">{{ old('day_summary', $report?->day_summary ?? '') }}</textarea>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Discipline / Classroom / Facility Notes</label>
                <textarea name="discipline_or_issue_notes" rows="3" {{ $canEdit ? '' : 'readonly' }} placeholder="Any student discipline alert, projector/lab issue, or admin request..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">{{ old('discipline_or_issue_notes', $report?->discipline_or_issue_notes ?? '') }}</textarea>
            </div>
        </div>

        @if($canEdit)
        <div class="flex flex-wrap items-center justify-end gap-3">
            <button type="submit" name="action" value="draft" class="px-5 py-2.5 bg-white hover:bg-slate-100 border border-slate-300 text-slate-800 font-bold rounded-xl text-xs transition cursor-pointer">
                <i class="fa-solid fa-floppy-disk mr-1"></i>Save Draft
            </button>
            <button type="submit" name="action" value="submit" class="px-6 py-2.5 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded-xl text-xs shadow-sm transition cursor-pointer">
                <i class="fa-solid fa-paper-plane mr-1"></i>Submit Final Daily Report
            </button>
        </div>
        @endif
    </form>
</div>

@if($canEdit)
<script>
document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('entriesContainer');
    const addBtn = document.getElementById('addPeriodBtn');
    let nextIdx = {{ $prefillRows->count() }};

    const classOptions = `@foreach($classes as $c)<option value="{{ $c->id }}">{{ addslashes($c->name) }}</option>@endforeach`;
    const sectionOptions = `<option value="">All / None</option>@foreach($sections as $sec)<option value="{{ $sec->id }}">{{ addslashes(($sec->schoolClass->name ?? '') . ' - ' . $sec->name) }}</option>@endforeach`;
    const subjectOptions = `<option value="">-- Subject --</option>@foreach($subjects as $sub)<option value="{{ $sub->id }}">{{ addslashes($sub->name) }}</option>@endforeach`;
    const statusOptions = `@foreach(\App\Models\TeacherDailyReportEntry::STATUSES as $k => $lbl)<option value="{{ $k }}" {{ $k === 'substitution' ? 'selected' : '' }}>{{ addslashes($lbl) }}</option>@endforeach`;
    const methodOptions = `@foreach(\App\Models\TeacherDailyReportEntry::METHODS as $m)<option value="{{ $m }}">{{ addslashes($m) }}</option>@endforeach`;

    if (addBtn) {
        addBtn.addEventListener('click', function () {
            document.getElementById('emptyNotice')?.remove();
            const i = nextIdx++;
            const html = `
            <div class="p-4 space-y-3 entry-row bg-purple-50/20">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 text-xs">
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Period / Slot</label>
                        <input type="text" name="entries[${i}][period_label]" value="Substitution Period" required class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg font-semibold">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Class</label>
                        <select name="entries[${i}][class_id]" required class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg">${classOptions}</select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Section</label>
                        <select name="entries[${i}][section_id]" class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg">${sectionOptions}</select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Subject</label>
                        <select name="entries[${i}][subject_id]" class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg">${subjectOptions}</select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Period Status</label>
                        <select name="entries[${i}][period_status]" class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg font-semibold">${statusOptions}</select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Attendance (P / Total)</label>
                        <div class="flex items-center space-x-1">
                            <input type="number" min="0" name="entries[${i}][students_present]" placeholder="P" class="w-1/2 px-2 py-1.5 bg-white border border-slate-200 rounded-lg text-center">
                            <span class="text-slate-400">/</span>
                            <input type="number" min="0" name="entries[${i}][students_total]" placeholder="Tot" class="w-1/2 px-2 py-1.5 bg-white border border-slate-200 rounded-lg text-center">
                        </div>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Topic Taught</label>
                        <input type="text" name="entries[${i}][topic_taught]" placeholder="Chapter / Topic covered" class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Teaching Method</label>
                        <select name="entries[${i}][teaching_method]" class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg">${methodOptions}</select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Period Remarks</label>
                        <input type="text" name="entries[${i}][remarks]" placeholder="Substitution / remark..." class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg">
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Classwork Summary</label>
                        <textarea name="entries[${i}][classwork_summary]" rows="2" class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg"></textarea>
                    </div>
                    <div class="flex flex-col justify-between">
                        <div>
                            <label class="block font-bold text-slate-600 mb-1">Homework Assigned</label>
                            <textarea name="entries[${i}][homework_assigned]" rows="2" class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg"></textarea>
                        </div>
                        <div class="flex items-center justify-between pt-2 text-[11px]">
                            <label class="inline-flex items-center space-x-1 text-indigo-700 font-semibold cursor-pointer">
                                <input type="checkbox" name="entries[${i}][sync_study_center]" value="1" class="rounded text-indigo-600">
                                <span>Sync to Study Center</span>
                            </label>
                            <button type="button" class="js-remove-entry text-rose-500 hover:text-rose-700 font-bold cursor-pointer">Remove</button>
                        </div>
                    </div>
                </div>
            </div>`;
            container.insertAdjacentHTML('beforeend', html);
        });
    }

    container.addEventListener('click', function (e) {
        if (e.target.classList.contains('js-remove-entry')) {
            e.target.closest('.entry-row')?.remove();
        }
    });
});
</script>
@endif
@endsection
