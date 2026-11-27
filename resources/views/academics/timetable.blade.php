@extends('layouts.app')

@section('title', 'Class Timetable Matrix - MultiSchool ERP')

@section('content')
<style>
@media print {
    /* 1. Page Orientation & Margins (Landscape is vital for an 11-column weekly timetable) */
    @page {
        size: landscape;
        margin: 8mm;
    }

    /* 2. Hide all non-timetable ERP UI chrome */
    header,
    aside,
    #main-sidebar,
    #sidebar-backdrop,
    .no-print,
    .no-print *,
    #assignSlotModal,
    .modal,
    footer,
    nav,
    [role="alert"],
    .alert {
        display: none !important;
        visibility: hidden !important;
    }

    /* 3. Reset document canvas to clean white background */
    html, body {
        background: #ffffff !important;
        color: #0f172a !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        min-height: auto !important;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    /* 4. Reset layout wrappers to prevent overflow clipping or scrollbars */
    .flex-1.flex.overflow-hidden,
    main,
    .space-y-6 {
        display: block !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
        overflow: visible !important;
    }

    .space-y-6 > * + * {
        margin-top: 0 !important;
    }

    .overflow-x-auto,
    .overflow-hidden {
        overflow: visible !important;
    }

    /* 5. Printable Timetable Container & Direct Visibility Controls */
    #printableWeeklyTimetable {
        display: block !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    .print-only-header {
        display: block !important;
    }

    .print-only-footer {
        display: block !important;
    }

    .print-only-day {
        display: block !important;
    }

    .screen-only-day {
        display: none !important;
    }

    .print-empty-slot {
        display: flex !important;
    }

    #timetableGridWrapper {
        border: 1.5px solid #0f172a !important;
        border-radius: 4px !important;
        box-shadow: none !important;
        overflow: visible !important;
    }

    /* 6. Sharp, Professional Grid Table Borders */
    #timetableTable {
        width: 100% !important;
        table-layout: auto !important;
        border-collapse: collapse !important;
    }

    #timetableTable th,
    #timetableTable td {
        border: 1px solid #475569 !important;
        padding: 4px 6px !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }

    #timetableTable thead th {
        background-color: #0f172a !important;
        color: #ffffff !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    #timetableTable thead th.break-header {
        background-color: #f1f5f9 !important;
        color: #0f172a !important;
    }

    #timetableTable td.break-cell {
        background-color: #f8fafc !important;
        color: #334155 !important;
    }

    tr {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
}
</style>

<div class="space-y-6">
    <!-- Subnav (Hidden on Print) -->
    <div class="no-print">
        @include('academics.partials.subnav')
    </div>

    <!-- Top Selection Filter & Print Bar (Hidden on Print) -->
    <div class="no-print bg-white p-4 rounded-xl border border-slate-200 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-3">
        <form method="GET" action="{{ route('academics.timetable') }}" class="flex flex-wrap items-center gap-3">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Timetable For:</span>
            
            <div class="flex items-center space-x-1.5">
                <label class="text-xs text-slate-600 font-medium">Class:</label>
                <select name="class_id" onchange="this.form.submit()" class="text-xs rounded-lg border border-slate-300 py-1.5 px-3 font-semibold text-slate-800 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}" {{ $selectedClassId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center space-x-1.5">
                <label class="text-xs text-slate-600 font-medium">Section:</label>
                <select name="section_id" onchange="this.form.submit()" class="text-xs rounded-lg border border-slate-300 py-1.5 px-3 font-semibold text-slate-800 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                    @foreach($sections as $s)
                        <option value="{{ $s->id }}" {{ $selectedSectionId == $s->id ? 'selected' : '' }}>Section {{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
        </form>

        <div class="flex items-center space-x-2">
            <button type="button" onclick="printSchedule()" class="px-3.5 py-2 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg transition flex items-center space-x-1.5 shadow-xs cursor-pointer">
                <i class="fa-solid fa-print text-indigo-600"></i>
                <span>Print Schedule</span>
            </button>
            <button type="button" onclick="document.getElementById('assignSlotModal').classList.remove('hidden')" class="px-3.5 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-xs transition flex items-center space-x-1.5 cursor-pointer">
                <i class="fa-solid fa-plus text-[10px]"></i>
                <span>Schedule Slot</span>
            </button>
        </div>
    </div>

    <!-- Active Class & Section Header Banner (Hidden on Print) -->
    <div class="no-print bg-indigo-50 border border-indigo-200 rounded-xl p-4 flex items-center justify-between">
        <div class="flex items-center space-x-3">
            <span class="w-10 h-10 rounded-lg bg-indigo-600 text-white flex items-center justify-center font-bold text-sm">
                <i class="fa-solid fa-calendar-week"></i>
            </span>
            <div>
                <h3 class="text-sm font-bold text-indigo-950">
                    Weekly Timetable Grid: {{ $selectedClass ? $selectedClass->name : 'Class' }} - Section {{ $selectedSection ? $selectedSection->name : 'A' }}
                </h3>
                <p class="text-xs text-indigo-700">6 Days Teaching Matrix • Click any cell to schedule or reassign period</p>
            </div>
        </div>
        <div class="text-xs text-indigo-800 font-semibold bg-indigo-100 px-3 py-1 rounded-full">
            Standard 45-Min Bell Schedule
        </div>
    </div>

    <!-- Weekly Timetable Printable Block (Prints exclusively when clicking 'Print Schedule') -->
    <div id="printableWeeklyTimetable">
        <!-- Print-Only Official Document Header -->
        <div class="print-only-header hidden mb-4 pb-2 border-b-2 border-slate-900">
            <div class="flex items-center justify-between">
                <!-- School Info & Logo -->
                <div class="flex items-center space-x-3">
                    <div class="w-12 h-12 rounded-lg bg-indigo-950 text-white flex items-center justify-center font-bold text-2xl border border-slate-900">
                        <i class="fa-solid fa-graduation-cap"></i>
                    </div>
                    <div>
                        <h1 class="text-xl font-black text-slate-950 uppercase tracking-tight leading-none mb-1">
                            {{ $school->name ?? 'YUG INTERNATIONAL SCHOOL' }}
                        </h1>
                        <p class="text-[11px] text-slate-600 font-medium leading-tight">
                            {{ $school->address ?? 'Institutional Area, Knowledge Park' }}
                            @if(!empty($school->phone)) &bull; Tel: {{ $school->phone }} @endif
                            @if(!empty($school->email)) &bull; Email: {{ $school->email }} @endif
                        </p>
                        @if(!empty($school->code))
                            <p class="text-[10px] text-slate-500 font-bold uppercase tracking-wider mt-0.5">
                                School Code / Affiliation: {{ $school->code }}
                            </p>
                        @endif
                    </div>
                </div>

                <!-- Document Badge -->
                <div class="text-right">
                    <div class="inline-block bg-slate-900 text-white text-xs font-black uppercase px-3 py-1.5 rounded tracking-widest">
                        WEEKLY CLASS TIMETABLE
                    </div>
                    <div class="text-[11px] text-slate-700 font-bold mt-1">
                        Academic Session: <span class="text-indigo-950 font-black">{{ $currentSession->name ?? '2026-2027' }}</span>
                    </div>
                </div>
            </div>

            <!-- Meta Details Strip -->
            <div class="mt-3 pt-2 border-t border-slate-300 grid grid-cols-4 gap-2 text-xs">
                <div class="bg-slate-50 border border-slate-300 rounded p-1.5 px-2">
                    <span class="text-[9px] uppercase tracking-wider text-slate-500 font-bold block">Class & Section</span>
                    <span class="text-slate-900 font-black text-xs">
                        {{ $selectedClass ? $selectedClass->name : 'N/A' }} &mdash; Section {{ $selectedSection ? $selectedSection->name : 'A' }}
                    </span>
                </div>
                <div class="bg-slate-50 border border-slate-300 rounded p-1.5 px-2">
                    <span class="text-[9px] uppercase tracking-wider text-slate-500 font-bold block">Class Teacher</span>
                    <span class="text-slate-900 font-bold text-xs">
                        {{ $selectedSection && $selectedSection->inChargeTeacher ? ($selectedSection->inChargeTeacher->first_name . ' ' . $selectedSection->inChargeTeacher->last_name) : 'Not Assigned' }}
                    </span>
                </div>
                <div class="bg-slate-50 border border-slate-300 rounded p-1.5 px-2">
                    <span class="text-[9px] uppercase tracking-wider text-slate-500 font-bold block">Schedule Matrix</span>
                    <span class="text-slate-900 font-bold text-xs">
                        6 Working Days &bull; {{ $timeSlots->where('is_break', 0)->count() }} Teaching Periods
                    </span>
                </div>
                <div class="bg-slate-50 border border-slate-300 rounded p-1.5 px-2 text-right">
                    <span class="text-[9px] uppercase tracking-wider text-slate-500 font-bold block">Print Date & Time</span>
                    <span class="text-slate-900 font-bold text-xs">
                        {{ now()->format('d M Y, h:i A') }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Timetable Matrix Grid -->
        <div id="timetableGridWrapper" class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden print:border-none print:shadow-none print:rounded-none">
            <div class="overflow-x-auto print:overflow-visible">
                <table id="timetableTable" class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-900 text-white">
                            <th class="p-3 w-28 font-bold border border-slate-800 uppercase tracking-wider text-[11px] text-center print:bg-slate-900 print:text-white print:border-slate-800">
                                Day / Period
                            </th>
                            @foreach($timeSlots as $slot)
                                <th class="p-2.5 text-center border border-slate-800 min-w-32 {{ $slot->is_break ? 'bg-amber-950/60 text-amber-200 break-header print:bg-slate-100 print:text-slate-900 print:border-slate-800' : 'print:bg-slate-900 print:text-white print:border-slate-800' }}">
                                    <div class="font-bold text-xs">{{ $slot->name }}</div>
                                    <div class="text-[10px] text-slate-300 print:text-slate-200 font-normal mt-0.5 {{ $slot->is_break ? 'print:text-slate-600' : '' }}">
                                        {{ date('h:i A', strtotime($slot->start_time)) }} - {{ date('h:i A', strtotime($slot->end_time)) }}
                                    </div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach($days as $day)
                            <tr class="hover:bg-slate-50/50 transition">
                                <!-- Day Name Column -->
                                <td class="day-cell p-3 font-bold text-slate-800 bg-slate-50 border border-slate-200 print:border-slate-800 text-center uppercase tracking-wide text-xs">
                                    <div class="print-only-day hidden font-black text-slate-900 text-xs uppercase">{{ $day }}</div>
                                    <div class="screen-only-day">
                                        {{ substr($day, 0, 3) }}
                                        <div class="text-[10px] text-slate-400 font-normal">{{ $day }}</div>
                                    </div>
                                </td>

                                <!-- Time Slots Cells -->
                                @foreach($timeSlots as $slot)
                                    <td class="p-2 border border-slate-200 print:border-slate-700 align-top {{ $slot->is_break ? 'bg-amber-50/40 break-cell print:bg-slate-50' : '' }}">
                                        @if($slot->is_break)
                                            <div class="h-full min-h-[52px] flex flex-col items-center justify-center py-2 text-center text-amber-700 print:text-slate-700">
                                                <i class="fa-solid fa-mug-hot text-xs mb-1 no-print"></i>
                                                <span class="text-[10px] font-bold uppercase tracking-wider">{{ $slot->name }}</span>
                                                <span class="hidden print:block text-[8px] text-slate-500 font-medium">Break Interval</span>
                                            </div>
                                        @else
                                            @php
                                                $entry = $matrix[$day][$slot->id] ?? null;
                                            @endphp

                                            @if($entry)
                                                <div class="p-2.5 rounded-lg bg-indigo-50/70 border border-indigo-200 hover:border-indigo-400 hover:shadow-xs transition group relative cursor-pointer print:bg-transparent print:border-none print:p-0 print:shadow-none" onclick="openSlotModal('{{ $day }}', '{{ $slot->id }}', '{{ $entry->subject_id }}', '{{ $entry->teacher_id }}', '{{ $entry->room_number }}')">
                                                    <div class="font-bold text-slate-900 text-xs leading-tight truncate">
                                                        {{ $entry->subject->name ?? 'Subject' }}
                                                    </div>
                                                    <div class="text-[11px] print:text-[10px] text-indigo-700 print:text-slate-700 font-medium flex items-center space-x-1 mt-1 leading-tight truncate">
                                                        <i class="fa-solid fa-chalkboard-user text-[9px] no-print"></i>
                                                        <span>{{ $entry->teacher ? $entry->teacher->first_name . ' ' . $entry->teacher->last_name : 'No Teacher' }}</span>
                                                    </div>
                                                    <div class="text-[10px] print:text-[9px] text-slate-500 print:text-slate-600 mt-1 flex items-center justify-between leading-tight">
                                                        <span class="font-semibold">Room {{ $entry->room_number ?? '101' }}</span>
                                                        <span class="no-print opacity-0 group-hover:opacity-100 text-indigo-600 font-bold transition">
                                                            <i class="fa-solid fa-pen-to-square text-[9px]"></i>
                                                        </span>
                                                    </div>
                                                </div>
                                            @else
                                                <!-- On screen: Assign button -->
                                                <button type="button" onclick="openSlotModal('{{ $day }}', '{{ $slot->id }}')" class="no-print w-full h-full min-h-16 rounded-lg border border-dashed border-slate-200 hover:border-indigo-400 hover:bg-indigo-50/30 text-slate-300 hover:text-indigo-600 flex flex-col items-center justify-center p-2 transition">
                                                    <i class="fa-solid fa-plus text-[10px] mb-0.5"></i>
                                                    <span class="text-[10px] font-medium">Assign</span>
                                                </button>
                                                <!-- In print: Clean empty slot indicator -->
                                                <div class="print-empty-slot hidden items-center justify-center min-h-[48px] text-slate-400 text-xs">
                                                    <span>&mdash;</span>
                                                </div>
                                            @endif
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Print-Only Official Signatures & Footer -->
        <div class="print-only-footer hidden mt-8 pt-4">
            <div class="grid grid-cols-4 gap-6 text-center">
                <div>
                    <div class="border-b border-slate-800 pb-1 mb-1.5 h-10 flex items-end justify-center">
                        <span class="text-[10px] text-slate-600 italic">Signature</span>
                    </div>
                    <strong class="text-xs text-slate-900 block font-bold">Class Teacher</strong>
                    <span class="text-[10px] text-slate-500">
                        {{ $selectedSection && $selectedSection->inChargeTeacher ? ($selectedSection->inChargeTeacher->first_name . ' ' . $selectedSection->inChargeTeacher->last_name) : 'Class In-Charge' }}
                    </span>
                </div>
                <div>
                    <div class="border-b border-slate-800 pb-1 mb-1.5 h-10 flex items-end justify-center">
                        <span class="text-[10px] text-slate-600 italic">Signature</span>
                    </div>
                    <strong class="text-xs text-slate-900 block font-bold">Timetable In-Charge</strong>
                    <span class="text-[10px] text-slate-500">Academic Committee</span>
                </div>
                <div>
                    <div class="border-b border-slate-800 pb-1 mb-1.5 h-10 flex items-end justify-center">
                        <span class="text-[10px] text-slate-600 italic">Signature</span>
                    </div>
                    <strong class="text-xs text-slate-900 block font-bold">Principal / Dean</strong>
                    <span class="text-[10px] text-slate-500">{{ $school->name ?? 'Institutional Head' }}</span>
                </div>
                <div>
                    <div class="border-b border-slate-800 pb-1 mb-1.5 h-10 flex items-end justify-center">
                        <span class="text-[10px] text-slate-400 uppercase tracking-widest text-[9px]">[ Institutional Seal ]</span>
                    </div>
                    <strong class="text-xs text-slate-900 block font-bold">Official Seal</strong>
                    <span class="text-[10px] text-slate-500">Verified & Approved</span>
                </div>
            </div>

            <div class="mt-6 pt-2 border-t border-slate-300 flex items-center justify-between text-[9px] text-slate-500">
                <div>
                    <strong>{{ $school->name ?? 'MultiSchool ERP' }}</strong> &bull; Official Timetable Record &bull; NEP-2020 Aligned Matrix
                </div>
                <div>
                    Generated on: {{ now()->format('d/m/Y h:i A') }} &bull; Class: {{ $selectedClass ? $selectedClass->name : '' }} (Section {{ $selectedSection ? $selectedSection->name : '' }})
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Assign / Edit Timetable Slot (Hidden on Print) -->
<div id="assignSlotModal" class="no-print fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-md w-full overflow-hidden animate-in fade-in zoom-in-95 duration-150">
        <div class="p-4 bg-slate-900 text-white flex items-center justify-between">
            <h4 class="text-sm font-bold flex items-center space-x-2">
                <i class="fa-solid fa-calendar-plus text-indigo-400"></i>
                <span>Schedule Timetable Slot</span>
            </h4>
            <button onclick="document.getElementById('assignSlotModal').classList.add('hidden')" class="text-slate-400 hover:text-white">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="POST" action="{{ route('academics.timetable.save-slot') }}" class="p-5 space-y-4">
            @csrf
            <input type="hidden" name="class_id" value="{{ $selectedClassId }}">
            <input type="hidden" name="section_id" value="{{ $selectedSectionId }}">

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Day of Week <span class="text-rose-500">*</span></label>
                    <select id="modal_day_of_week" name="day_of_week" required class="w-full text-xs rounded-lg border border-slate-300 p-2.5 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                        @foreach($days as $d)
                            <option value="{{ $d }}">{{ $d }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Period Slot <span class="text-rose-500">*</span></label>
                    <select id="modal_time_slot_id" name="time_slot_id" required class="w-full text-xs rounded-lg border border-slate-300 p-2.5 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                        @foreach($timeSlots->where('is_break', 0) as $ts)
                            <option value="{{ $ts->id }}">{{ $ts->name }} ({{ date('h:i A', strtotime($ts->start_time)) }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Teaching Subject <span class="text-rose-500">*</span></label>
                <select id="modal_subject_id" name="subject_id" required class="w-full text-xs rounded-lg border border-slate-300 p-2.5 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                    <option value="">-- Choose Subject --</option>
                    @foreach($subjects as $sub)
                        <option value="{{ $sub->id }}">{{ $sub->name }} ({{ $sub->code }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Faculty / Teacher</label>
                <select id="modal_teacher_id" name="teacher_id" class="w-full text-xs rounded-lg border border-slate-300 p-2.5 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                    <option value="">-- Select Teacher --</option>
                    @foreach($staff as $st)
                        <option value="{{ $st->id }}">{{ $st->first_name }} {{ $st->last_name }} ({{ $st->designation ?? 'Faculty' }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Classroom / Room Number</label>
                <input type="text" id="modal_room_number" name="room_number" value="101" class="w-full text-xs rounded-lg border border-slate-300 p-2.5 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
            </div>

            <div class="flex items-center justify-end space-x-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('assignSlotModal').classList.add('hidden')" class="px-4 py-2 text-xs font-medium text-slate-600 hover:bg-slate-100 rounded-lg transition">
                    Cancel
                </button>
                <button type="submit" class="px-4 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-xs transition">
                    Save Slot
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openSlotModal(day, slotId, subjectId = '', teacherId = '', roomNo = '101') {
    document.getElementById('modal_day_of_week').value = day;
    document.getElementById('modal_time_slot_id').value = slotId;
    if (subjectId) document.getElementById('modal_subject_id').value = subjectId;
    if (teacherId) document.getElementById('modal_teacher_id').value = teacherId;
    if (roomNo) document.getElementById('modal_room_number').value = roomNo;
    document.getElementById('assignSlotModal').classList.remove('hidden');
}

function printSchedule() {
    // 1. Ensure any open modal is hidden before print
    const modal = document.getElementById('assignSlotModal');
    if (modal) modal.classList.add('hidden');

    // 2. Temporarily set document.title so browser's "Save as PDF" suggests a clean file name
    const origTitle = document.title;
    const cleanClassName = "{{ $selectedClass ? preg_replace('/[^A-Za-z0-9_\-]/', '_', $selectedClass->name) : 'Class' }}";
    const cleanSectionName = "{{ $selectedSection ? preg_replace('/[^A-Za-z0-9_\-]/', '_', $selectedSection->name) : 'A' }}";
    document.title = "Weekly_Timetable_" + cleanClassName + "_Section_" + cleanSectionName;

    // 3. Trigger native print dialog
    window.print();

    // 4. Restore original document title
    setTimeout(() => {
        document.title = origTitle;
    }, 1000);
}

// Ensure open modal is closed if user presses Ctrl+P directly
window.addEventListener('beforeprint', function() {
    const modal = document.getElementById('assignSlotModal');
    if (modal) modal.classList.add('hidden');
});
</script>
@endsection
