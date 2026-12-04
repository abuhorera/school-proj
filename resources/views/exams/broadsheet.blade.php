@extends('layouts.app')

@section('title', 'Tabulation Sheet & Broadsheet')
@section('flash_success_handled', '1')

@section('content')
<style>
    @media print {
        @page { size: A4 landscape; margin: 8mm; }
        .no-print { display: none !important; }
        .print-only-block { display: block !important; }
        .print-only-inline { display: inline !important; }
        body { background: #fff !important; }
        .tab-card { border: none !important; box-shadow: none !important; }
        .overflow-x-auto { overflow: visible !important; }
        .tab-table th, .tab-table td { border: 1px solid #94a3b8 !important; padding: 4px 6px !important; font-size: 10px !important; }
        .sticky { position: static !important; }
    }
    .print-only-block { display: none; }
    .print-only-inline { display: none; }
</style>

<div class="space-y-5">
    <div class="no-print">
        @include('exams.partials.subnav')
    </div>

    <!-- Flash & Validation Alerts -->
    @if(session('success'))
        <div class="no-print p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-semibold flex items-center space-x-2">
            <i class="fa-solid fa-circle-check text-emerald-600"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="no-print p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs font-semibold flex items-center space-x-2">
            <i class="fa-solid fa-triangle-exclamation text-rose-600"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif
    @if($errors->any())
        <div class="no-print p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs space-y-1">
            <div class="font-bold">Please fix the following tabulation marks errors:</div>
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Filter & Mode Switcher -->
    <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs no-print">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 mb-3">
            <div>
                <h3 class="font-bold text-slate-800 text-xs uppercase tracking-wider">Class Tabulation Sheet (Fill Marks + Official Broadsheet Register)</h3>
                <p class="text-[11px] text-slate-500 mt-0.5">Teachers enter marks for assigned subjects with live auto-totals, grade, rank &amp; result, and print or export the consolidated register.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <!-- Exam Scope Toggle -->
                <div class="inline-flex rounded-lg bg-slate-100 p-0.5 text-[11px] font-bold">
                    <a href="{{ route('exams.tabulation', array_merge(request()->except(['mode', 'term1_exam_id', 'term2_exam_id']), ['mode' => 'single'])) }}"
                       class="js-dirty-guard px-3 py-1 rounded-md {{ $mode !== 'combined' ? 'bg-white text-purple-700 shadow-xs' : 'text-slate-500' }}">Single Exam</a>
                    <a href="{{ route('exams.tabulation', array_merge(request()->except(['mode', 'exam_id', 'view_mode']), ['mode' => 'combined'])) }}"
                       class="js-dirty-guard px-3 py-1 rounded-md {{ $mode === 'combined' ? 'bg-white text-purple-700 shadow-xs' : 'text-slate-500' }}">Annual Combined (T1 + T2)</a>
                </div>

                @if($mode !== 'combined')
                <!-- Fill vs Print Register Mode Toggle -->
                <div class="inline-flex rounded-lg bg-purple-50 border border-purple-200 p-0.5 text-[11px] font-bold">
                    <a href="{{ route('exams.tabulation', array_merge(request()->query(), ['mode' => 'single', 'view_mode' => 'fill'])) }}"
                       class="js-dirty-guard px-3 py-1 rounded-md flex items-center space-x-1 {{ $viewMode === 'fill' ? 'bg-purple-600 text-white shadow-xs' : 'text-purple-700' }}">
                        <i class="fa-solid fa-pen-to-square text-[10px]"></i>
                        <span>Fill Marks</span>
                    </a>
                    <a href="{{ route('exams.tabulation', array_merge(request()->query(), ['mode' => 'single', 'view_mode' => 'register'])) }}"
                       class="js-dirty-guard px-3 py-1 rounded-md flex items-center space-x-1 {{ $viewMode === 'register' ? 'bg-purple-600 text-white shadow-xs' : 'text-purple-700' }}">
                        <i class="fa-solid fa-print text-[10px]"></i>
                        <span>Print Register View</span>
                    </a>
                </div>
                @endif
            </div>
        </div>

        <form method="GET" action="{{ route('exams.tabulation') }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3 text-xs">
            <input type="hidden" name="mode" value="{{ $mode }}">
            <input type="hidden" name="view_mode" value="{{ $viewMode }}">
            @if($mode === 'combined')
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Term 1</label>
                    <select name="term1_exam_id" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs">
                        @foreach($exams as $ex)
                            <option value="{{ $ex->id }}" {{ $term1ExamId == $ex->id ? 'selected' : '' }}>{{ $ex->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Term 2</label>
                    <select name="term2_exam_id" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs">
                        @foreach($exams as $ex)
                            <option value="{{ $ex->id }}" {{ $term2ExamId == $ex->id ? 'selected' : '' }}>{{ $ex->name }}</option>
                        @endforeach
                    </select>
                </div>
            @else
                <div class="md:col-span-2">
                    <label class="block font-semibold text-slate-700 mb-1">Examination</label>
                    <select name="exam_id" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs">
                        @foreach($exams as $ex)
                            <option value="{{ $ex->id }}" {{ $examId == $ex->id ? 'selected' : '' }}>{{ $ex->name }} {{ $ex->is_locked ? '(Locked)' : '' }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Class <span class="text-rose-500">*</span></label>
                <select name="class_id" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs">
                    <option value="">-- Select Class --</option>
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}" {{ $classId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Section</label>
                <select name="section_id" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs">
                    <option value="">All Sections</option>
                    @foreach($sections as $sec)
                        <option value="{{ $sec->id }}" {{ $sectionId == $sec->id ? 'selected' : '' }}>{{ $classId ? $sec->name : trim(($sec->schoolClass->name ?? '') . ' - ' . $sec->name, ' -') }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full py-2 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded-lg transition cursor-pointer">Load Tabulation</button>
            </div>
        </form>
    </div>

    @if($classId)
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden tab-card">

        <!-- Printable Official Register Header (shown in Print Register View and always when printing) -->
        <div class="{{ $viewMode === 'register' || $mode === 'combined' ? 'block' : 'print-only-block' }} p-4 border-b border-slate-200 text-center bg-slate-50/60">
            <h2 class="text-base font-black text-slate-900 uppercase tracking-wide">{{ $school?->name ?? 'School Name' }}</h2>
            @if($compliance?->board || $compliance?->affiliation_no)
                <p class="text-[10px] font-bold text-slate-600 uppercase">
                    {{ collect([$compliance?->board, $compliance?->affiliation_no ? 'Affiliation No: ' . $compliance->affiliation_no : null])->filter()->implode(' • ') }}
                </p>
            @endif
            @if($school?->address)
                <p class="text-[10px] text-slate-500">{{ $school->address }}</p>
            @endif
            <div class="mt-2 inline-block px-3 py-0.5 bg-slate-900 text-white text-[10px] font-black uppercase tracking-widest rounded">
                Official Examination Tabulation Register
            </div>
            <div class="mt-2 flex flex-wrap justify-center gap-4 text-[11px] font-semibold text-slate-700">
                <span><strong>Exam:</strong> {{ $mode === 'combined' ? 'Annual Combined (Term 1 + Term 2)' : ($primaryExam?->name ?? '—') }}</span>
                <span><strong>Class:</strong> {{ $selectedClassObj?->name ?? '—' }}{{ $selectedSectionObj ? ' - Section ' . $selectedSectionObj->name : ' (All Sections)' }}</span>
                <span><strong>Students:</strong> {{ $statsSummary['students'] }}</span>
                <span><strong>Passed:</strong> {{ $statsSummary['passed'] }}/{{ $statsSummary['appeared'] }}{{ $statsSummary['pass_rate'] !== null ? ' (' . $statsSummary['pass_rate'] . '%)' : '' }}</span>
            </div>
        </div>

        <!-- Toolbar -->
        <div class="p-4 border-b border-slate-100 space-y-3 no-print">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <h4 class="font-bold text-slate-800 text-sm">Tabulation Sheet ({{ $rows->count() }} Students)</h4>

                    @if($isLocked)
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">
                            <i class="fa-solid fa-lock mr-1"></i>Exam Locked (Read-Only)
                        </span>
                    @elseif($mode === 'single' && $isScopedTeacher)
                        <span class="px-2.5 py-0.5 rounded-full {{ $editableColumnCount > 0 ? 'bg-purple-100 text-purple-800' : 'bg-slate-100 text-slate-600' }} text-[10px] font-bold">
                            <i class="fa-solid fa-user-shield mr-1"></i>
                            {{ $editableColumnCount > 0 ? "Assigned Subject Edit Mode ({$editableColumnCount}/{$scheduleColumns->count()} editable)" : 'View-Only (No Assigned Subjects)' }}
                        </span>
                    @elseif($mode === 'single')
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">Full Edit Access</span>
                    @endif

                    <span id="unsavedBadge" class="hidden px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-bold">
                        Unsaved Changes
                    </span>

                    <div class="hidden sm:flex items-center space-x-2 text-[11px] text-slate-500 ml-2">
                        <span>Appeared: <strong class="text-slate-800">{{ $statsSummary['appeared'] }}</strong></span>
                        <span>•</span>
                        <span>Passed: <strong class="text-emerald-700">{{ $statsSummary['passed'] }}</strong>{{ $statsSummary['pass_rate'] !== null ? ' (' . $statsSummary['pass_rate'] . '%)' : '' }}</span>
                        @if($statsSummary['highest_pct'] !== null)
                            <span>•</span>
                            <span>Highest: <strong class="text-purple-700">{{ $statsSummary['highest_pct'] }}%</strong></span>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if($mode === 'single' && $viewMode === 'fill' && !$isLocked && $editableColumnCount > 0 && $rows->isNotEmpty())
                        <button type="submit" form="tabulationForm" class="px-4 py-1.5 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded-lg text-xs shadow-xs transition flex items-center space-x-1.5 cursor-pointer">
                            <i class="fa-solid fa-floppy-disk"></i>
                            <span>Save Tabulation</span>
                        </button>
                    @endif
                    <a href="{{ route('exams.broadsheet.export', request()->query()) }}" class="js-dirty-guard px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-lg text-xs transition flex items-center space-x-1">
                        <i class="fa-solid fa-file-csv"></i>
                        <span>Export CSV</span>
                    </a>
                    <button type="button" onclick="window.print()" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded-lg text-xs transition flex items-center space-x-1 cursor-pointer">
                        <i class="fa-solid fa-print"></i>
                        <span>Print Register</span>
                    </button>
                </div>
            </div>

            <!-- Subject Entry Progress Chips -->
            @if($mode === 'single' && $subjectStats->isNotEmpty() && $rows->isNotEmpty())
            <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-slate-100 text-[10px]">
                <span class="font-bold text-slate-500 uppercase tracking-wider mr-1">Subject Entry Status:</span>
                @foreach($subjectStats as $stStat)
                    @php
                        $done = $stStat['eligible'] > 0 && $stStat['pending'] === 0;
                        $partial = $stStat['entered'] > 0 && $stStat['pending'] > 0;
                    @endphp
                    <span class="px-2 py-0.5 rounded-full font-semibold border {{ $done ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : ($partial ? 'bg-amber-50 border-amber-200 text-amber-800' : 'bg-slate-50 border-slate-200 text-slate-600') }}">
                        {{ $stStat['subject'] }}: {{ $stStat['entered'] }}/{{ $stStat['eligible'] }}
                        @if($done)
                            Done
                        @elseif($stStat['pending'] > 0)
                            ({{ $stStat['pending'] }} Pending)
                        @endif
                    </span>
                @endforeach
            </div>
            @endif
        </div>

        @if($mode === 'single' && $viewMode === 'fill')
            @if($scheduleColumns->isEmpty())
                <div class="p-10 text-center text-slate-400 text-xs space-y-2">
                    <i class="fa-regular fa-calendar-xmark text-3xl text-slate-300"></i>
                    <p class="font-semibold text-slate-600">No exam papers are scheduled for this class in {{ $primaryExam?->name ?? 'this exam' }}.</p>
                    @if(!$isScopedTeacher)
                        <a href="{{ route('exams.schedule', ['exam_id' => $primaryExam?->id, 'class_id' => $classId]) }}" class="inline-block px-3 py-1.5 bg-purple-600 text-white font-bold rounded-lg">Configure Exam Schedule</a>
                    @endif
                </div>
            @else
                <form id="tabulationForm" method="POST" action="{{ route('exams.tabulation.save') }}">
                    @csrf
                    <input type="hidden" name="exam_id" value="{{ $primaryExam?->id }}">
                    <input type="hidden" name="class_id" value="{{ $classId }}">
                    <input type="hidden" name="section_id" value="{{ $sectionId }}">

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse tab-table">
                            <thead class="bg-slate-50 text-slate-700 font-bold border-b border-slate-200">
                                <tr>
                                    <th class="p-2.5 border-r border-slate-200 sticky left-0 bg-slate-50 z-10 w-12">Roll</th>
                                    <th class="p-2.5 border-r border-slate-200 bg-slate-50 whitespace-nowrap">Adm No</th>
                                    <th class="p-2.5 border-r border-slate-200 sticky left-12 bg-slate-50 z-10 min-w-[150px]">Student Name</th>

                                    @foreach($scheduleColumns as $col)
                                        <th class="p-2 border-r border-slate-200 text-center align-top {{ $col['can_edit_any'] ? 'bg-purple-50/70' : 'bg-slate-50' }} {{ $col['has_components'] && $col['can_edit_any'] ? 'min-w-[215px]' : 'min-w-[120px]' }}">
                                            <div class="font-black text-slate-800">{{ $col['subject_name'] }}</div>
                                            <div class="text-[10px] font-semibold text-slate-500">
                                                Max {{ (float) $col['max_marks'] }} • Pass {{ (float) $col['pass_marks'] }}
                                            </div>
                                            @if($col['can_edit_any'])
                                                <span class="no-print inline-block mt-0.5 px-1.5 py-0.2 rounded bg-purple-600 text-white text-[9px] font-bold uppercase">Editable</span>
                                            @else
                                                <span class="no-print inline-block mt-0.5 px-1.5 py-0.2 rounded bg-slate-200 text-slate-600 text-[9px] font-bold uppercase">Read Only</span>
                                            @endif
                                        </th>
                                    @endforeach

                                    <th class="p-2.5 border-r border-slate-200 text-center bg-slate-100 whitespace-nowrap">Grand Total</th>
                                    <th class="p-2.5 border-r border-slate-200 text-center bg-slate-100">%</th>
                                    <th class="p-2.5 border-r border-slate-200 text-center bg-slate-100">Grade</th>
                                    <th class="p-2.5 border-r border-slate-200 text-center bg-slate-100 whitespace-nowrap" title="{{ $rankScopeLabel }}">
                                        Rank <span class="block text-[9px] font-normal text-slate-500">{{ $rankScopeLabel }}</span>
                                    </th>
                                    <th class="p-2.5 text-center bg-slate-100">Result</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($rows as $r)
                                    @php $st = $r['student']; @endphp
                                    <tr class="hover:bg-slate-50/70 tab-row" data-student-id="{{ $st->id }}" data-live-total="{{ $r['total_max'] > 0 ? $r['total_scored'] : '' }}">
                                        <td class="p-2 border-r border-slate-100 font-bold text-slate-500 sticky left-0 bg-white">{{ $st->roll_number ?? '—' }}</td>
                                        <td class="p-2 border-r border-slate-100 font-mono text-[11px] whitespace-nowrap">{{ $st->admission_number }}</td>
                                        <td class="p-2 border-r border-slate-100 font-bold text-slate-800 sticky left-12 bg-white whitespace-nowrap">
                                            {{ $st->full_name }}
                                            @if($st->latestEnrollment?->section)
                                                <span class="text-[10px] font-normal text-slate-400">({{ $st->latestEnrollment->section->name }})</span>
                                            @endif
                                        </td>

                                        @foreach($scheduleColumns as $col)
                                            @php
                                                $schedId = $col['schedule_id'];
                                                $cell = $r['cells'][$schedId] ?? ['eligible' => false, 'editable' => false, 'mark' => null];
                                                $m = $cell['mark'];
                                                $sr = $r['by_subject']->get($col['subject_name']);
                                                $isAb = (bool) ($m?->is_absent ?? false);
                                                $storedTotal = $m ? (float) $m->marks_obtained : ($sr ? (float) $sr['grand_total'] : null);
                                                $storedGrade = $m?->grade ?? ($sr['grade'] ?? null);
                                            @endphp
                                            <td class="p-1.5 border-r border-slate-100 text-center align-middle {{ $cell['editable'] ? 'bg-purple-50/20' : '' }}">
                                                @if(!$cell['eligible'])
                                                    <div class="tab-cell text-[10px] text-slate-300 italic" data-eligible="0">N/A</div>
                                                @elseif($cell['editable'])
                                                    <div class="tab-cell space-y-1"
                                                         data-eligible="1"
                                                         data-editable="1"
                                                         data-schedule-id="{{ $schedId }}"
                                                         data-has-components="{{ $col['has_components'] ? '1' : '0' }}"
                                                         data-max="{{ $col['max_marks'] }}"
                                                         data-pass="{{ $col['pass_marks'] }}">

                                                        <input type="hidden" name="entries[{{ $st->id }}][{{ $schedId }}][clear]" value="{{ old("entries.{$st->id}.{$schedId}.clear", '0') }}" class="js-clear-flag">

                                                        <div class="no-print space-y-1">
                                                            @if($col['has_components'])
                                                                <div class="grid grid-cols-4 gap-1 text-[10px]">
                                                                    @foreach([
                                                                        ['key' => 'periodic', 'label' => 'PT', 'max' => $col['comp_max']['periodic'], 'val' => $m?->periodic_marks],
                                                                        ['key' => 'notebook', 'label' => 'NB', 'max' => $col['comp_max']['notebook'], 'val' => $m?->notebook_marks],
                                                                        ['key' => 'sea', 'label' => 'SEA', 'max' => $col['comp_max']['sea'], 'val' => $m?->sea_marks],
                                                                        ['key' => 'written', 'label' => 'Ex', 'max' => $col['comp_max']['written'], 'val' => $m?->written_marks],
                                                                    ] as $cf)
                                                                        <div>
                                                                            <div class="text-[9px] text-slate-400 font-semibold leading-none mb-0.5">{{ $cf['label'] }}/{{ $cf['max'] }}</div>
                                                                            <input type="number"
                                                                                   step="0.01"
                                                                                   min="0"
                                                                                   max="{{ $cf['max'] }}"
                                                                                   name="entries[{{ $st->id }}][{{ $schedId }}][{{ $cf['key'] }}]"
                                                                                   value="{{ old("entries.{$st->id}.{$schedId}.{$cf['key']}", $isAb ? '' : ($cf['val'] !== null ? (float) $cf['val'] : '')) }}"
                                                                                   {{ $isAb ? 'disabled' : '' }}
                                                                                   data-nav-col="{{ $schedId }}_{{ $cf['key'] }}"
                                                                                   class="js-comp-input js-grid-nav w-full px-1 py-1 text-center text-[11px] font-bold bg-white border border-slate-200 rounded focus:border-purple-500 focus:outline-none {{ $isAb ? 'opacity-40 bg-slate-100' : '' }}"
                                                                                   data-comp-max="{{ $cf['max'] }}">
                                                                        </div>
                                                                    @endforeach
                                                                </div>
                                                            @else
                                                                <input type="number"
                                                                       step="0.01"
                                                                       min="0"
                                                                       max="{{ $col['max_marks'] }}"
                                                                       name="entries[{{ $st->id }}][{{ $schedId }}][marks]"
                                                                       value="{{ old("entries.{$st->id}.{$schedId}.marks", $isAb ? '' : ($m ? (float) $m->marks_obtained : '')) }}"
                                                                       {{ $isAb ? 'disabled' : '' }}
                                                                       placeholder="0-{{ $col['max_marks'] }}"
                                                                       data-nav-col="{{ $schedId }}_marks"
                                                                       class="js-direct-input js-grid-nav w-20 px-1.5 py-1 text-center text-xs font-bold bg-white border border-slate-200 rounded focus:border-purple-500 focus:outline-none {{ $isAb ? 'opacity-40 bg-slate-100' : '' }}"
                                                                       data-direct-max="{{ $col['max_marks'] }}">
                                                            @endif

                                                            <div class="flex items-center justify-between gap-1 text-[10px] px-0.5">
                                                                <div class="inline-flex items-center space-x-1.5">
                                                                    <label class="inline-flex items-center space-x-1 cursor-pointer select-none text-slate-500 font-bold">
                                                                        <input type="checkbox"
                                                                               name="entries[{{ $st->id }}][{{ $schedId }}][absent]"
                                                                               value="1"
                                                                               {{ old("entries.{$st->id}.{$schedId}.absent", $isAb) ? 'checked' : '' }}
                                                                               class="js-absent-toggle rounded text-rose-600 focus:ring-0">
                                                                        <span class="{{ $isAb ? 'text-rose-600' : '' }}">AB</span>
                                                                    </label>
                                                                    @if($m)
                                                                        <button type="button" title="Clear saved mark" class="js-clear-btn text-slate-300 hover:text-rose-600 font-bold leading-none px-1 cursor-pointer">×</button>
                                                                    @endif
                                                                </div>
                                                                <div>
                                                                    <span class="js-sub-total font-black text-slate-800">{{ $m ? ($isAb ? 'AB' : (float) $m->marks_obtained) : '—' }}</span>
                                                                    <span class="js-sub-grade text-purple-700 font-bold">{{ $storedGrade && !$isAb ? '(' . $storedGrade . ')' : '' }}</span>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <span class="print-only-inline font-bold">
                                                            @if($m)
                                                                {{ $isAb ? 'AB' : (float) $m->marks_obtained }}
                                                                @if($storedGrade && !$isAb)
                                                                    <span class="text-[9px]">({{ $storedGrade }})</span>
                                                                @endif
                                                            @else
                                                                —
                                                            @endif
                                                        </span>
                                                    </div>
                                                @else
                                                    <div class="tab-cell"
                                                         data-eligible="1"
                                                         data-editable="0"
                                                         data-has-entered="{{ $m ? '1' : '0' }}"
                                                         data-absent="{{ $isAb ? '1' : '0' }}"
                                                         data-total="{{ $storedTotal ?? 0 }}"
                                                         data-max="{{ $col['max_marks'] }}"
                                                         data-pass="{{ $col['pass_marks'] }}">
                                                        @if($m)
                                                            <span class="font-bold {{ $isAb ? 'text-rose-600' : 'text-slate-800' }}">{{ $isAb ? 'AB' : (float) $m->marks_obtained }}</span>
                                                            @if($storedGrade && !$isAb)
                                                                <span class="text-[10px] text-purple-700 ml-0.5">({{ $storedGrade }})</span>
                                                            @endif
                                                        @else
                                                            <span class="text-slate-300">—</span>
                                                        @endif
                                                    </div>
                                                @endif
                                            </td>
                                        @endforeach

                                        <td class="p-2 border-r border-slate-100 text-center font-black text-purple-800 bg-slate-50/40 js-grand-total whitespace-nowrap">
                                            {{ $r['total_max'] > 0 ? $r['total_scored'] . '/' . $r['total_max'] : '—' }}
                                        </td>
                                        <td class="p-2 border-r border-slate-100 text-center font-bold bg-slate-50/40 js-percentage">
                                            {{ $r['percentage'] !== null ? $r['percentage'] . '%' : '—' }}
                                        </td>
                                        <td class="p-2 border-r border-slate-100 text-center font-black bg-slate-50/40 js-overall-grade">
                                            {{ $r['grade'] ?? '—' }}
                                        </td>
                                        <td class="p-2 border-r border-slate-100 text-center font-bold bg-slate-50/40 js-rank">
                                            {{ $r['rank'] ?? '—' }}
                                        </td>
                                        <td class="p-2 text-center bg-slate-50/40 js-result">
                                            @if($r['result'] === 'PASSED')
                                                <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold">PASSED</span>
                                            @elseif($r['result'])
                                                <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 text-[10px] font-bold">{{ $r['result'] }}</span>
                                            @else
                                                —
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ 8 + $scheduleColumns->count() }}" class="p-8 text-center text-slate-400">No students found in this class/section.</td>
                                    </tr>
                                @endforelse
                            </tbody>

                            @if($rows->isNotEmpty() && $subjectStats->isNotEmpty())
                            <tfoot class="bg-slate-50 border-t-2 border-slate-200 text-[10px] font-semibold text-slate-600">
                                <tr>
                                    <td colspan="3" class="p-2 border-r border-slate-200 font-bold text-slate-700 sticky left-0 bg-slate-50">Subject Summary (Appeared / Passed / Highest / Avg)</td>
                                    @foreach($scheduleColumns as $col)
                                        @php $stStat = $subjectStats->get($col['subject_name']); @endphp
                                        <td class="p-1.5 border-r border-slate-200 text-center leading-tight">
                                            @if($stStat && $stStat['entered'] > 0)
                                                <div>App: <strong>{{ $stStat['appeared'] }}</strong> • Pass: <strong class="text-emerald-700">{{ $stStat['passed'] }}</strong></div>
                                                <div class="text-slate-500">High: <strong>{{ $stStat['highest'] ?? '—' }}</strong> • Avg: <strong>{{ $stStat['average'] ?? '—' }}</strong></div>
                                            @else
                                                <span class="text-slate-400">No marks</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td colspan="5" class="p-2 text-center font-bold text-slate-700">
                                        Class Pass Rate: {{ $statsSummary['pass_rate'] !== null ? $statsSummary['pass_rate'] . '%' : '—' }}
                                    </td>
                                </tr>
                            </tfoot>
                            @endif
                        </table>
                    </div>

                    @if(!$isLocked && $editableColumnCount > 0 && $rows->isNotEmpty())
                        <div class="p-4 border-t border-slate-100 bg-slate-50/70 flex flex-wrap items-center justify-between gap-2 no-print">
                            <p class="text-[11px] text-slate-500">
                                <i class="fa-solid fa-circle-info text-purple-600 mr-1"></i>
                                Use <strong>Enter / ↓ / ↑</strong> to move between rows. Blank boxes stay unentered (use <strong>×</strong> to clear an existing mark). Totals, grade, rank &amp; result update live.
                            </p>
                            <button type="submit" class="px-5 py-2 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded-xl text-xs shadow-xs transition cursor-pointer flex items-center space-x-1.5">
                                <i class="fa-solid fa-floppy-disk"></i>
                                <span>Save Tabulation Marks</span>
                            </button>
                        </div>
                    @endif
                </form>
            @endif
        @else
            <!-- Official Print Register View & Annual Combined Broadsheet -->
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse tab-table">
                    <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                        <tr>
                            <th class="p-2.5 border-r border-slate-200">Roll</th>
                            <th class="p-2.5 border-r border-slate-200">Adm No</th>
                            <th class="p-2.5 border-r border-slate-200">Student Name</th>
                            @foreach($subjects as $subName)
                                <th class="p-2.5 border-r border-slate-200 text-center">{{ $subName }}</th>
                            @endforeach
                            <th class="p-2.5 border-r border-slate-200 text-center">Grand Total</th>
                            <th class="p-2.5 border-r border-slate-200 text-center">%</th>
                            <th class="p-2.5 border-r border-slate-200 text-center">Grade</th>
                            <th class="p-2.5 border-r border-slate-200 text-center">{{ $rankScopeLabel }}</th>
                            <th class="p-2.5 text-center">Result</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($rows as $r)
                        <tr class="hover:bg-slate-50">
                            <td class="p-2.5 border-r border-slate-100 font-bold text-slate-500">{{ $r['student']->roll_number ?? '—' }}</td>
                            <td class="p-2.5 border-r border-slate-100 font-mono text-[11px]">{{ $r['student']->admission_number }}</td>
                            <td class="p-2.5 border-r border-slate-100 font-bold text-slate-800">{{ $r['student']->full_name }}</td>
                            @foreach($subjects as $subName)
                                @php $sr = $r['by_subject']->get($subName); @endphp
                                <td class="p-2.5 border-r border-slate-100 text-center">
                                    @if($sr)
                                        @if($sr['grade'] === 'AB')
                                            <span class="font-bold text-rose-600">AB</span>
                                        @else
                                            <span class="font-bold">{{ (float) $sr['grand_total'] }}</span>
                                            @if($sr['grade'])
                                                <span class="text-[10px] text-purple-700 ml-0.5">({{ $sr['grade'] }})</span>
                                            @endif
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                            @endforeach
                            <td class="p-2.5 border-r border-slate-100 text-center font-black text-purple-800">{{ $r['total_max'] > 0 ? $r['total_scored'] . '/' . $r['total_max'] : '—' }}</td>
                            <td class="p-2.5 border-r border-slate-100 text-center font-bold">{{ $r['percentage'] !== null ? $r['percentage'] . '%' : '—' }}</td>
                            <td class="p-2.5 border-r border-slate-100 text-center font-black">{{ $r['grade'] ?? '—' }}</td>
                            <td class="p-2.5 border-r border-slate-100 text-center font-bold">{{ $r['rank'] ?? '—' }}</td>
                            <td class="p-2.5 text-center">
                                @if($r['result'] === 'PASSED')
                                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold">PASSED</span>
                                @elseif($r['result'])
                                    <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 text-[10px] font-bold">{{ $r['result'] }}</span>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ 8 + $subjects->count() }}" class="p-8 text-center text-slate-400">No students found in this class.</td>
                        </tr>
                        @endforelse
                    </tbody>
                    @if($rows->isNotEmpty() && $subjectStats->isNotEmpty())
                    <tfoot class="bg-slate-50 border-t-2 border-slate-200 text-[10px] font-semibold text-slate-600">
                        <tr>
                            <td colspan="3" class="p-2 border-r border-slate-200 font-bold text-slate-700">Subject Summary (Appeared / Passed / Highest / Avg)</td>
                            @foreach($subjects as $subName)
                                @php $stStat = $subjectStats->get($subName); @endphp
                                <td class="p-1.5 border-r border-slate-200 text-center leading-tight">
                                    @if($stStat && $stStat['entered'] > 0)
                                        <div>App: <strong>{{ $stStat['appeared'] }}</strong> • Pass: <strong class="text-emerald-700">{{ $stStat['passed'] }}</strong></div>
                                        <div class="text-slate-500">High: <strong>{{ $stStat['highest'] ?? '—' }}</strong> • Avg: <strong>{{ $stStat['average'] ?? '—' }}</strong></div>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                            @endforeach
                            <td colspan="5" class="p-2 text-center font-bold text-slate-700">
                                Overall Pass: {{ $statsSummary['pass_rate'] !== null ? $statsSummary['pass_rate'] . '%' : '—' }}
                            </td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        @endif

        <!-- Official Register Signature Block (Register View + Always on Print) -->
        @if($rows->isNotEmpty())
        <div class="{{ $viewMode === 'register' || $mode === 'combined' ? 'grid' : 'hidden print:grid' }} grid-cols-3 gap-8 px-8 pt-10 pb-5 border-t border-slate-200 text-center text-xs">
            <div>
                <div class="h-8"></div>
                <div class="border-t border-slate-400 pt-1 font-bold text-slate-700 uppercase text-[10px]">Class Teacher</div>
            </div>
            <div>
                <div class="h-8"></div>
                <div class="border-t border-slate-400 pt-1 font-bold text-slate-700 uppercase text-[10px]">Examination Coordinator</div>
            </div>
            <div>
                <div class="h-8"></div>
                <div class="border-t border-slate-400 pt-1 font-bold text-slate-700 uppercase text-[10px]">Principal / Head of School</div>
            </div>
        </div>
        @endif
    </div>
    @endif
</div>

@if($classId && $mode === 'single' && $viewMode === 'fill' && $rows->isNotEmpty())
<script>
document.addEventListener('DOMContentLoaded', function () {
    const grades = @json($gradesPayload);
    const unsavedBadge = document.getElementById('unsavedBadge');
    const form = document.getElementById('tabulationForm');
    let isDirty = false;
    let isSubmitting = false;

    function markDirty() {
        isDirty = true;
        if (unsavedBadge) unsavedBadge.classList.remove('hidden');
    }

    function matchGrade(pct) {
        if (pct === null || isNaN(pct)) return null;
        for (const g of grades) {
            if (pct >= g.min && pct <= g.max) return g.name;
        }
        return null;
    }

    function fmt(num) {
        return Number.isInteger(num) ? String(num) : String(Math.round(num * 100) / 100);
    }

    function recalculateRow(row) {
        const cells = row.querySelectorAll('.tab-cell');
        let totalScored = 0;
        let totalMax = 0;
        let enteredCount = 0;
        let allCleared = true;

        cells.forEach((cell) => {
            if (cell.dataset.eligible !== '1') return;

            const maxMarks = parseFloat(cell.dataset.max || '100');
            const passMarks = parseFloat(cell.dataset.pass || '0');

            if (cell.dataset.editable === '1') {
                const abBox = cell.querySelector('.js-absent-toggle');
                const isAbsent = !!(abBox && abBox.checked);
                const clearFlag = cell.querySelector('.js-clear-flag');
                const subTotalEl = cell.querySelector('.js-sub-total');
                const subGradeEl = cell.querySelector('.js-sub-grade');
                const printEl = cell.querySelector('.print-only-inline');
                const hasComp = cell.dataset.hasComponents === '1';

                let hasEntered = isAbsent;
                let subTotal = 0;

                if (!isAbsent) {
                    if (hasComp) {
                        const compInputs = cell.querySelectorAll('.js-comp-input');
                        compInputs.forEach((inp) => {
                            const raw = inp.value.trim();
                            const cmax = parseFloat(inp.dataset.compMax || '100');
                            if (raw !== '') {
                                hasEntered = true;
                                const v = parseFloat(raw);
                                if (!isNaN(v)) {
                                    subTotal += v;
                                    inp.classList.toggle('border-rose-500', v < 0 || v > cmax);
                                }
                            } else {
                                inp.classList.remove('border-rose-500');
                            }
                        });
                    } else {
                        const dirInp = cell.querySelector('.js-direct-input');
                        if (dirInp) {
                            const raw = dirInp.value.trim();
                            const dmax = parseFloat(dirInp.dataset.directMax || '100');
                            if (raw !== '') {
                                hasEntered = true;
                                const v = parseFloat(raw);
                                if (!isNaN(v)) {
                                    subTotal = v;
                                    dirInp.classList.toggle('border-rose-500', v < 0 || v > dmax);
                                }
                            } else {
                                dirInp.classList.remove('border-rose-500');
                            }
                        }
                    }
                }

                if (hasEntered && clearFlag) {
                    clearFlag.value = '0';
                }

                subTotal = Math.round(subTotal * 100) / 100;
                const pct = maxMarks > 0 ? (subTotal / maxMarks) * 100 : 0;
                const grade = isAbsent ? 'AB' : (hasEntered ? matchGrade(pct) : null);

                if (subTotalEl) subTotalEl.textContent = hasEntered ? (isAbsent ? 'AB' : fmt(subTotal)) : '—';
                if (subGradeEl) subGradeEl.textContent = (!isAbsent && grade) ? `(${grade})` : '';
                if (printEl) printEl.textContent = hasEntered ? (isAbsent ? 'AB' : `${fmt(subTotal)}${grade ? ' (' + grade + ')' : ''}`) : '—';

                if (hasEntered) {
                    enteredCount++;
                    totalScored += isAbsent ? 0 : subTotal;
                    totalMax += maxMarks;
                    if (isAbsent || subTotal < passMarks) allCleared = false;
                }
            } else {
                const hasEntered = cell.dataset.hasEntered === '1';
                const isAbsent = cell.dataset.absent === '1';
                const subTotal = parseFloat(cell.dataset.total || '0');
                if (hasEntered) {
                    enteredCount++;
                    totalScored += isAbsent ? 0 : subTotal;
                    totalMax += maxMarks;
                    if (isAbsent || subTotal < passMarks) allCleared = false;
                }
            }
        });

        totalScored = Math.round(totalScored * 100) / 100;
        totalMax = Math.round(totalMax * 100) / 100;
        const pct = totalMax > 0 ? Math.round((totalScored / totalMax) * 10000) / 100 : null;
        const overallGrade = enteredCount > 0 ? matchGrade(pct) : null;
        const resultText = enteredCount > 0 ? (allCleared ? 'PASSED' : 'NOT PASSED') : null;

        row.dataset.liveTotal = enteredCount > 0 ? String(totalScored) : '';
        row.querySelector('.js-grand-total').textContent = totalMax > 0 ? `${fmt(totalScored)}/${fmt(totalMax)}` : '—';
        row.querySelector('.js-percentage').textContent = pct !== null ? `${fmt(pct)}%` : '—';
        row.querySelector('.js-overall-grade').textContent = overallGrade ?? '—';

        const resEl = row.querySelector('.js-result');
        if (resultText === 'PASSED') {
            resEl.innerHTML = '<span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold">PASSED</span>';
        } else if (resultText === 'NOT PASSED') {
            resEl.innerHTML = '<span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 text-[10px] font-bold">NOT PASSED</span>';
        } else {
            resEl.textContent = '—';
        }
    }

    function recalculateRanks() {
        const rows = Array.from(document.querySelectorAll('.tab-row'));
        const scored = rows
            .filter(r => r.dataset.liveTotal !== '')
            .map(r => ({ row: r, score: parseFloat(r.dataset.liveTotal) }))
            .sort((a, b) => b.score - a.score);

        let pos = 0;
        let lastScore = null;
        let currentRank = 0;
        scored.forEach(item => {
            pos++;
            if (lastScore === null || Math.abs(item.score - lastScore) > 0.0001) {
                currentRank = pos;
                lastScore = item.score;
            }
            item.row.querySelector('.js-rank').textContent = String(currentRank);
        });

        rows.filter(r => r.dataset.liveTotal === '').forEach(r => {
            r.querySelector('.js-rank').textContent = '—';
        });
    }

    // Recompute live totals if old() values or cleared marks were restored after validation error
    if (document.querySelector('.js-comp-input, .js-direct-input')) {
        document.querySelectorAll('.tab-row').forEach(r => recalculateRow(r));
        recalculateRanks();
    }

    if (form) {
        form.addEventListener('input', function (e) {
            const row = e.target.closest('.tab-row');
            if (row) {
                recalculateRow(row);
                recalculateRanks();
                markDirty();
            }
        });

        form.addEventListener('change', function (e) {
            if (e.target.classList.contains('js-absent-toggle')) {
                const cell = e.target.closest('.tab-cell');
                const checked = e.target.checked;
                const clearFlag = cell.querySelector('.js-clear-flag');
                if (checked && clearFlag) clearFlag.value = '0';
                cell.querySelectorAll('input[type="number"]').forEach(inp => {
                    inp.disabled = checked;
                    inp.classList.toggle('opacity-40', checked);
                    inp.classList.toggle('bg-slate-100', checked);
                });
                const row = e.target.closest('.tab-row');
                if (row) {
                    recalculateRow(row);
                    recalculateRanks();
                    markDirty();
                }
            }
        });

        form.addEventListener('click', function (e) {
            const clearBtn = e.target.closest('.js-clear-btn');
            if (!clearBtn) return;
            const cell = clearBtn.closest('.tab-cell');
            const clearFlag = cell.querySelector('.js-clear-flag');
            const abBox = cell.querySelector('.js-absent-toggle');
            if (clearFlag) clearFlag.value = '1';
            if (abBox) abBox.checked = false;
            cell.querySelectorAll('input[type="number"]').forEach(inp => {
                inp.disabled = false;
                inp.value = '';
                inp.classList.remove('opacity-40', 'bg-slate-100', 'border-rose-500');
            });
            const row = clearBtn.closest('.tab-row');
            if (row) {
                recalculateRow(row);
                recalculateRanks();
                markDirty();
            }
        });

        // Excel-style vertical keyboard navigation (Enter / ArrowDown / ArrowUp)
        form.addEventListener('keydown', function (e) {
            if (!e.target.classList.contains('js-grid-nav')) return;
            if (e.key !== 'Enter' && e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;

            e.preventDefault();
            const colKey = e.target.dataset.navCol;
            if (!colKey) return;
            const colInputs = Array.from(form.querySelectorAll(`.js-grid-nav[data-nav-col="${colKey}"]:not(:disabled)`));
            const idx = colInputs.indexOf(e.target);
            if (idx === -1) return;

            const delta = e.key === 'ArrowUp' ? -1 : 1;
            const next = colInputs[idx + delta];
            if (next) {
                next.focus();
                next.select();
            }
        });

        // Guard submit against out-of-range marks
        form.addEventListener('submit', function (e) {
            const invalid = form.querySelector('input.border-rose-500:not(:disabled)');
            if (invalid) {
                e.preventDefault();
                invalid.focus();
                alert('One or more marks exceed the allowed maximum or are negative. Please fix the highlighted fields.');
                return;
            }
            isSubmitting = true;
            isDirty = false;
        });
    }

    document.querySelectorAll('a.js-dirty-guard').forEach(link => {
        link.addEventListener('click', function (e) {
            if (isDirty && !confirm('You have unsaved marks on the Tabulation Sheet. Leave without saving?')) {
                e.preventDefault();
            } else {
                isDirty = false;
            }
        });
    });

    window.addEventListener('beforeunload', function (e) {
        if (isDirty && !isSubmitting) {
            e.preventDefault();
            e.returnValue = '';
        }
    });
});
</script>
@endif
@endsection
