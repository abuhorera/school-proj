@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', 'Enter Examination Marks')

@section('content')
<div class="space-y-6">
    @include('exams.partials.subnav')

    <!-- Flash message alerts -->
    @if(session('success'))
    <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl flex items-center justify-between text-xs">
        <div class="flex items-center space-x-2">
            <i class="fa-solid fa-circle-check text-emerald-500 text-sm"></i>
            <span>{{ session('success') }}</span>
        </div>
        <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700"><i class="fa-solid fa-xmark"></i></button>
    </div>
    @endif
    @if(session('error'))
    <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl flex items-center justify-between text-xs">
        <div class="flex items-center space-x-2">
            <i class="fa-solid fa-circle-exclamation text-rose-500 text-sm"></i>
            <span>{{ session('error') }}</span>
        </div>
        <button onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700"><i class="fa-solid fa-xmark"></i></button>
    </div>
    @endif
    @if($errors->any())
    <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs space-y-1">
        @foreach($errors->all() as $err)
        <div><i class="fa-solid fa-circle-exclamation mr-1"></i>{{ $err }}</div>
        @endforeach
    </div>
    @endif

    @if(!empty($isScopedTeacher))
        @if($teacherAssignments->isEmpty())
        <div class="p-4 bg-amber-50 border border-amber-200 text-amber-900 rounded-xl text-xs flex items-start space-x-2.5">
            <i class="fa-solid fa-triangle-exclamation text-amber-600 mt-0.5"></i>
            <div>
                <div class="font-bold">No Subjects Assigned to Your Faculty Profile</div>
                <p class="mt-0.5 text-amber-800">You can enter marks only for classes and subjects assigned to you. Please ask your School Admin to assign your subjects in <strong>Academics → Assign Subject Teacher</strong> and ensure your Staff profile is linked to your login email.</p>
            </div>
        </div>
        @else
        <div class="p-3 bg-indigo-50 border border-indigo-200 text-indigo-900 rounded-xl text-xs flex items-center justify-between">
            <div>
                <i class="fa-solid fa-shield-halved text-indigo-600 mr-1.5"></i>
                <strong>Subject-Scoped Marks Entry:</strong> Showing only the classes, sections, and subjects assigned to you ({{ $teacherAssignments->count() }} assignment{{ $teacherAssignments->count() === 1 ? '' : 's' }}).
            </div>
        </div>
        @endif
    @endif

    <!-- Criteria Selection Card (Exact match to live demo) -->
    <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs">
        <h3 class="font-bold text-slate-800 text-xs uppercase tracking-wider mb-3">Select Evaluation Criteria</h3>
        <form method="GET" action="{{ route('exams.marks.entry') }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3 text-xs">
            <!-- Exam -->
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Examination <span class="text-rose-500">*</span></label>
                <select name="exam_id" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-purple-500 focus:bg-white transition text-xs">
                    <option value="">-- Select Exam --</option>
                    @foreach($exams as $ex)
                    <option value="{{ $ex->id }}" {{ $examId == $ex->id ? 'selected' : '' }}>{{ $ex->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Class -->
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Class / Standard <span class="text-rose-500">*</span></label>
                <select name="class_id" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-purple-500 focus:bg-white transition text-xs">
                    <option value="">-- Select Class --</option>
                    @foreach($classes as $c)
                    <option value="{{ $c->id }}" {{ $classId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Section -->
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Section</label>
                <select name="section_id" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-purple-500 focus:bg-white transition text-xs">
                    <option value="">All Sections</option>
                    @foreach($sections as $sec)
                    <option value="{{ $sec->id }}" {{ $sectionId == $sec->id ? 'selected' : '' }}>{{ $classId ? $sec->name : trim(($sec->schoolClass->name ?? '') . ' - ' . $sec->name, ' -') }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Subject -->
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Subject <span class="text-rose-500">*</span></label>
                <select name="subject_id" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-purple-500 focus:bg-white transition text-xs">
                    <option value="">-- Select Subject --</option>
                    @foreach($subjects as $sub)
                    <option value="{{ $sub->id }}" {{ $subjectId == $sub->id ? 'selected' : '' }}>{{ $sub->name }} ({{ $sub->code ?? 'SUB' }})</option>
                    @endforeach
                </select>
            </div>

            <!-- Search Button -->
            <div class="flex items-end">
                <button type="submit" class="w-full py-2 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded-lg transition shadow-xs flex items-center justify-center space-x-1.5">
                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    <span>Fetch Students</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Student Marks Matrix -->
    @if($examId && $classId && $subjectId)
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-3 bg-purple-50/40">
            <div>
                <div class="flex items-center space-x-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-purple-600"></span>
                    <h3 class="font-bold text-slate-800 text-sm">
                        Enter Student Scores
                    </h3>
                </div>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    Class: <span class="font-semibold text-slate-700">{{ $classes->find($classId)->name ?? 'Class' }}</span> • 
                    Subject: <span class="font-semibold text-purple-700">{{ $subjects->find($subjectId)->name ?? 'Subject' }}</span>
                </p>
            </div>

            <div class="flex items-center space-x-3 text-xs">
                @if($schedule)
                <span class="px-2.5 py-1 bg-white border border-slate-200 text-slate-700 font-bold rounded-lg">
                    Max Marks: <span class="text-purple-600">{{ $schedule->max_marks }}</span>
                </span>
                <span class="px-2.5 py-1 bg-white border border-slate-200 text-slate-700 font-bold rounded-lg">
                    Pass Marks: <span class="text-emerald-600">{{ $schedule->pass_marks }}</span>
                </span>
                @else
                <span class="px-2.5 py-1 bg-amber-50 border border-amber-200 text-amber-800 font-bold rounded-lg">
                    Default Max Marks: 100
                </span>
                @endif
                <span class="px-2.5 py-1 bg-purple-100 text-purple-800 font-bold rounded-lg">
                    {{ $students->count() }} Candidates
                </span>
            </div>
        </div>

        @if($students->count() == 0)
        <div class="p-12 text-center text-slate-400 text-xs">
            <i class="fa-solid fa-user-slash text-3xl mb-2 text-slate-300"></i>
            <p>No active enrolled students found for the selected Class and Section criteria.</p>
        </div>
        @elseif(!$schedule)
        <div class="p-10 text-center text-amber-700 bg-amber-50/50 text-xs space-y-2">
            <i class="fa-solid fa-calendar-xmark text-2xl text-amber-500"></i>
            <p class="font-bold">This subject has not been scheduled under the selected examination yet.</p>
            <a href="{{ route('exams.schedule', ['exam_id' => $examId]) }}" class="inline-block px-3.5 py-1.5 bg-purple-600 text-white rounded-lg font-bold">Configure Schedule Slot First</a>
        </div>
        @else
        @php
            $useComponents = $schedule->hasComponentScheme();
            $compMax = $schedule->componentMaxes();
            $selectedExamObj = $exams->find($examId);
            $isLocked = (bool) ($selectedExamObj?->is_locked);
            $writtenTitle = ($selectedExamObj && $selectedExamObj->term === 'Term 2') ? 'Annual' : 'Half Yearly';
        @endphp

        @if($isLocked)
        <div class="p-3.5 bg-rose-50 border-b border-rose-200 text-rose-800 text-xs font-bold flex items-center space-x-2">
            <i class="fa-solid fa-lock"></i>
            <span>This examination is LOCKED. Marks cannot be modified until a School Admin unlocks it.</span>
        </div>
        @else
        <!-- PA Scaling & CSV Bulk Import / Template Toolbar -->
        <div class="p-3.5 border-b border-slate-100 bg-slate-50/70 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('exams.marks.template', ['exam_schedule_id' => $schedule->id]) }}" class="px-3 py-1.5 bg-white border border-slate-200 hover:border-purple-300 text-slate-700 font-bold rounded-lg transition">
                    <i class="fa-solid fa-download mr-1 text-purple-600"></i>Download CSV Template
                </a>
                <form action="{{ route('exams.marks.import') }}" method="POST" enctype="multipart/form-data" class="inline-flex items-center gap-1.5">
                    @csrf
                    <input type="hidden" name="exam_schedule_id" value="{{ $schedule->id }}">
                    <input type="file" name="csv_file" accept=".csv,.txt" required class="text-[11px] bg-white border border-slate-200 rounded-lg px-2 py-1 max-w-[190px]">
                    <button type="submit" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-lg transition">
                        <i class="fa-solid fa-upload mr-1"></i>Import CSV
                    </button>
                </form>
            </div>

            @if($useComponents && ($compMax['periodic'] ?? 0) > 0 && isset($periodicExams) && $periodicExams->isNotEmpty())
            <form action="{{ route('exams.marks.pull-periodic') }}" method="POST" class="flex flex-wrap items-center gap-2">
                @csrf
                <input type="hidden" name="exam_schedule_id" value="{{ $schedule->id }}">
                <span class="font-bold text-slate-600">Auto-Scale Periodic ({{ $compMax['periodic'] }}) from:</span>
                @foreach($periodicExams as $pe)
                <label class="inline-flex items-center space-x-1 px-2 py-1 bg-white border border-slate-200 rounded-md cursor-pointer">
                    <input type="checkbox" name="source_exam_ids[]" value="{{ $pe->id }}" class="rounded text-purple-600">
                    <span class="text-[11px] font-semibold">{{ $pe->name }}</span>
                </label>
                @endforeach
                <button type="submit" class="px-3 py-1.5 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded-lg transition">
                    Pull &amp; Scale
                </button>
            </form>
            @endif
        </div>
        @endif

        <form action="{{ route('exams.marks.save') }}" method="POST">
            @csrf
            <input type="hidden" name="exam_schedule_id" value="{{ $schedule->id }}">

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-100">
                        <tr>
                            <th class="p-3">Roll</th>
                            <th class="p-3">Adm No</th>
                            <th class="p-3">Candidate / Student</th>
                            @if($useComponents)
                                <th class="p-3 w-24 text-center">Periodic <span class="text-purple-600">({{ $compMax['periodic'] }})</span></th>
                                <th class="p-3 w-24 text-center">Note Book <span class="text-purple-600">({{ $compMax['notebook'] }})</span></th>
                                <th class="p-3 w-24 text-center">SEA <span class="text-purple-600">({{ $compMax['sea'] }})</span></th>
                                <th class="p-3 w-28 text-center">{{ $writtenTitle }} <span class="text-purple-600">({{ $compMax['written'] }})</span></th>
                                <th class="p-3 w-24 text-center">Total <span class="text-slate-400">({{ $schedule->max_marks }})</span></th>
                            @else
                                <th class="p-3">Max</th>
                                <th class="p-3 w-32">Marks Obtained <span class="text-rose-500">*</span></th>
                            @endif
                            <th class="p-3 text-center">Absent?</th>
                            <th class="p-3">Grade</th>
                            <th class="p-3">Evaluation Remarks</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($students as $idx => $st)
                        @php
                            $m = $existingMarks->get($st->id);
                            $score = $m ? (float) $m->marks_obtained : '';
                            $isAb = $m ? (bool) $m->is_absent : false;
                            $grd = $m ? $m->grade : '—';
                            $rem = $m ? $m->remarks : '';
                            $pVal = $m && $m->periodic_marks !== null ? (float) $m->periodic_marks : '';
                            $nbVal = $m && $m->notebook_marks !== null ? (float) $m->notebook_marks : '';
                            $seaVal = $m && $m->sea_marks !== null ? (float) $m->sea_marks : '';
                            $wVal = $m && $m->written_marks !== null ? (float) $m->written_marks : ($m && !$useComponents ? $score : '');
                        @endphp
                        <tr class="hover:bg-slate-50 transition {{ $isAb ? 'bg-rose-50/30' : '' }}" data-student-row="{{ $st->id }}">
                            <td class="p-3 font-bold text-slate-500">{{ $st->roll_number ?? '—' }}</td>
                            <td class="p-3 font-mono text-[11px] text-slate-600">{{ $st->admission_number }}</td>
                            <td class="p-3">
                                <div class="font-bold text-slate-800 text-sm">{{ $st->full_name }}</div>
                                <div class="text-[10px] text-slate-400">{{ $st->latestEnrollment->schoolClass->name ?? 'Standard' }} ({{ $st->latestEnrollment->section->name ?? 'A' }})</div>
                            </td>
                            @if($useComponents)
                                <td class="p-2.5">
                                    <input type="number" step="0.01" min="0" max="{{ $compMax['periodic'] }}" name="periodic[{{ $st->id }}]" value="{{ $pVal }}" oninput="recalcStudentRow({{ $st->id }})" placeholder="0" class="w-full px-2 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-center text-xs font-bold text-slate-800 comp-input-{{ $st->id }}" {{ $isAb ? 'disabled' : '' }}>
                                </td>
                                <td class="p-2.5">
                                    <input type="number" step="0.01" min="0" max="{{ $compMax['notebook'] }}" name="notebook[{{ $st->id }}]" value="{{ $nbVal }}" oninput="recalcStudentRow({{ $st->id }})" placeholder="0" class="w-full px-2 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-center text-xs font-bold text-slate-800 comp-input-{{ $st->id }}" {{ $isAb ? 'disabled' : '' }}>
                                </td>
                                <td class="p-2.5">
                                    <input type="number" step="0.01" min="0" max="{{ $compMax['sea'] }}" name="sea[{{ $st->id }}]" value="{{ $seaVal }}" oninput="recalcStudentRow({{ $st->id }})" placeholder="0" class="w-full px-2 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-center text-xs font-bold text-slate-800 comp-input-{{ $st->id }}" {{ $isAb ? 'disabled' : '' }}>
                                </td>
                                <td class="p-2.5">
                                    <input type="number" step="0.01" min="0" max="{{ $compMax['written'] }}" name="written[{{ $st->id }}]" value="{{ $wVal }}" oninput="recalcStudentRow({{ $st->id }})" placeholder="0" class="w-full px-2 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-center text-xs font-bold text-slate-800 comp-input-{{ $st->id }}" {{ $isAb ? 'disabled' : '' }}>
                                </td>
                                <td class="p-3 text-center">
                                    <span id="row_total_{{ $st->id }}" class="font-black text-purple-800 text-sm">{{ $score !== '' ? $score : '—' }}</span>
                                </td>
                            @else
                                <td class="p-3 font-bold text-slate-600">{{ $schedule->max_marks }}</td>
                                <td class="p-3">
                                    <input type="number" step="0.01" min="0" max="{{ $schedule->max_marks }}" name="marks[{{ $st->id }}]" value="{{ $score }}" placeholder="Score" class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-purple-500 focus:bg-white transition text-xs font-bold text-slate-800 marks-input" {{ $isAb ? 'disabled' : '' }}>
                                </td>
                            @endif
                            <td class="p-3 text-center">
                                <label class="inline-flex items-center space-x-1 cursor-pointer">
                                    <input type="checkbox" name="absent[{{ $st->id }}]" value="1" {{ $isAb ? 'checked' : '' }} onchange="toggleAbsent(this, {{ $st->id }})" class="rounded text-rose-600 focus:ring-rose-500">
                                    <span class="text-[10px] font-bold text-slate-500">AB</span>
                                </label>
                            </td>
                            <td class="p-3">
                                <span id="row_grade_{{ $st->id }}" class="px-2 py-0.5 rounded text-[10px] font-bold {{ $grd == 'AB' ? 'bg-rose-100 text-rose-800' : (in_array($grd, ['A1', 'A2', 'A+']) ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700') }}">
                                    {{ $grd }}
                                </span>
                            </td>
                            <td class="p-3">
                                <input type="text" name="remarks[{{ $st->id }}]" value="{{ $rem }}" placeholder="e.g. Good grasp of concepts" class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-purple-500 focus:bg-white transition text-xs">
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-slate-100 bg-slate-50 flex items-center justify-between">
                <span class="text-xs text-slate-500">Decimals (up to 2 places, e.g. 9.6, 79.5) are supported. Verify scores before saving.</span>
                <button type="submit" {{ $isLocked ? 'disabled' : '' }} class="px-5 py-2 {{ $isLocked ? 'bg-slate-400 cursor-not-allowed' : 'bg-emerald-600 hover:bg-emerald-700' }} text-white font-bold text-xs rounded-xl shadow-xs transition flex items-center space-x-1.5">
                    <i class="fa-solid fa-floppy-disk text-xs"></i>
                    <span>{{ $isLocked ? 'Exam Locked' : 'Save All Marks' }}</span>
                </button>
            </div>
        </form>
        @endif
    </div>
    @else
    <div class="bg-white p-12 rounded-2xl border border-slate-100 text-center shadow-xs text-slate-400">
        <i class="fa-solid fa-arrow-up-from-bracket text-3xl mb-2 text-purple-300"></i>
        <h4 class="font-bold text-slate-700 text-sm">Please Select Examination, Class, and Subject Above</h4>
        <p class="text-xs mt-1 text-slate-400">The student evaluation sheet will automatically populate with active candidates.</p>
    </div>
    @endif
</div>

<script>
const gradeTiers = @json($grades->map(fn($g) => ['name' => $g->name, 'min' => (float)$g->min_percentage, 'max' => (float)$g->max_percentage])->values());
const scheduleMaxMarks = {{ $schedule ? (float) $schedule->max_marks : 100 }};

function recalcStudentRow(studentId) {
    const inputs = document.querySelectorAll(`.comp-input-${studentId}`);
    let sum = 0;
    let hasAny = false;
    inputs.forEach(inp => {
        if (inp.value !== '') {
            hasAny = true;
            sum += parseFloat(inp.value) || 0;
        }
    });
    const totalEl = document.getElementById(`row_total_${studentId}`);
    const gradeEl = document.getElementById(`row_grade_${studentId}`);
    if (totalEl) {
        totalEl.textContent = hasAny ? +(sum.toFixed(2)) : '—';
    }
    if (gradeEl) {
        if (!hasAny || scheduleMaxMarks <= 0) {
            gradeEl.textContent = '—';
            return;
        }
        const pct = (sum / scheduleMaxMarks) * 100;
        const match = gradeTiers.find(g => pct >= g.min && pct <= g.max);
        gradeEl.textContent = match ? match.name : '—';
    }
}

function toggleAbsent(checkbox, studentId) {
    const directInput = document.querySelector(`input[name="marks[${studentId}]"]`);
    const compInputs = document.querySelectorAll(`.comp-input-${studentId}`);
    if (directInput) {
        directInput.disabled = checkbox.checked;
        if (checkbox.checked) directInput.value = "0";
    }
    compInputs.forEach(inp => {
        inp.disabled = checkbox.checked;
        if (checkbox.checked) inp.value = "";
    });
    const gradeEl = document.getElementById(`row_grade_${studentId}`);
    const totalEl = document.getElementById(`row_total_${studentId}`);
    if (checkbox.checked) {
        if (totalEl) totalEl.textContent = 'AB';
        if (gradeEl) gradeEl.textContent = 'AB';
    } else if (compInputs.length) {
        recalcStudentRow(studentId);
    }
}
</script>
@endsection

