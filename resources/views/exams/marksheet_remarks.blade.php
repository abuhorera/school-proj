@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', 'Teacher Report Card Remarks')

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

    @if(!empty($isScopedTeacher) && $classes->isEmpty())
    <div class="p-4 bg-amber-50 border border-amber-200 text-amber-900 rounded-xl text-xs flex items-start space-x-2.5">
        <i class="fa-solid fa-triangle-exclamation text-amber-600 mt-0.5"></i>
        <div>
            <div class="font-bold">Class Teacher Assignment Required</div>
            <p class="mt-0.5 text-amber-800">Report card remarks, attendance, and promotion status are entered by the Section In-Charge (Class Teacher). Ask your School Admin to assign you as Section In-Charge under <strong>Academics → Sections</strong>.</p>
        </div>
    </div>
    @endif

    <!-- Criteria Selection Card -->
    <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs">
        <h3 class="font-bold text-slate-800 text-xs uppercase tracking-wider mb-3">Select Class & Examination for Observations</h3>
        <form method="GET" action="{{ route('exams.marksheet.remarks') }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 text-xs">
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

            <!-- Search Button -->
            <div class="flex items-end">
                <button type="submit" class="w-full py-2 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded-lg transition shadow-xs flex items-center justify-center space-x-1.5">
                    <i class="fa-solid fa-comment-dots text-xs"></i>
                    <span>Fetch Students</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Student Remarks Matrix -->
    @if($classId && $examId)
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between bg-purple-50/40">
            <div>
                <h3 class="font-bold text-slate-800 text-sm">Class Teacher's Observations & Holistic Comments</h3>
                <p class="text-[11px] text-slate-500">Remarks will be printed directly in Part 3 of the CBSE official report card</p>
            </div>
            <span class="px-2.5 py-1 bg-purple-100 text-purple-800 font-bold rounded-lg text-xs">
                {{ $students->count() }} Students
            </span>
        </div>

        @if($students->count() == 0)
        <div class="p-12 text-center text-slate-400 text-xs">
            <p>No students found for selected criteria.</p>
        </div>
        @else
        <form action="{{ route('exams.marksheet.remarks.save') }}" method="POST">
            @csrf
            <input type="hidden" name="exam_id" value="{{ $examId }}">

            <div class="px-4 py-3 bg-slate-50/70 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="flex items-center space-x-2">
                    <label class="font-semibold text-slate-700">Report Card Issue Date:</label>
                    <input type="date" name="result_date" value="{{ optional($existingRemarks->first()?->result_date)->format('Y-m-d') ?? '' }}" class="px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-xs">
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <select id="aiRemarkTone" class="px-2.5 py-1.5 bg-white border border-indigo-200 rounded-lg text-xs font-semibold text-slate-700">
                        <option value="constructive">Constructive Tone</option>
                        <option value="encouraging">Encouraging Tone</option>
                        <option value="concise">Concise Tone</option>
                    </select>
                    <button type="button" id="btnAiDraftAllRemarks" onclick="draftAllBlankRemarks()" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-lg text-xs shadow-xs transition cursor-pointer">
                        <i class="fa-solid fa-wand-magic-sparkles mr-1"></i> AI Draft Blank Remarks
                    </button>
                    <span id="aiRemarkStatus" class="text-[11px] font-semibold text-indigo-700"></span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-100">
                        <tr>
                            <th class="p-3">Candidate / Student</th>
                            <th class="p-3 w-40">Attendance (Days / Total)</th>
                            <th class="p-3 w-20">Rank</th>
                            <th class="p-3 w-36">Promotion / Status</th>
                            <th class="p-3 w-32">Conduct</th>
                            <th class="p-3">Teacher Remarks</th>
                            <th class="p-3 w-44">Principal's Remark</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($students as $st)
                        @php
                            // Blank, not pre-filled with plausible values: a teacher who saves
                            // the form without touching a row should not thereby record 94%
                            // attendance and an "Exemplary" rating they never gave.
                            $rem = $existingRemarks->get($st->id);
                            $note = $rem ? $rem->class_teacher_remarks : '';
                            $cond = $rem ? $rem->conduct : '';
                            $att = $rem ? $rem->attendance_percentage : null;
                            $daysPresent = $rem ? $rem->days_present : null;
                            $totalDays = $rem ? $rem->total_working_days : null;
                            $rankVal = $rem ? $rem->rank : null;
                            $resStatus = $rem ? $rem->result_status : '';
                        @endphp
                        <tr class="hover:bg-slate-50 transition">
                            <td class="p-3">
                                <div class="font-bold text-slate-800 text-sm">{{ $st->full_name }}</div>
                                <div class="text-[10px] text-slate-400">Roll No: {{ $st->roll_number ?? '—' }} • Adm: {{ $st->admission_number }}</div>
                            </td>
                            <td class="p-3">
                                <div class="flex items-center space-x-1">
                                    <input type="number" min="0" name="days_present[{{ $st->id }}]" value="{{ $daysPresent }}" placeholder="Present" class="w-16 px-2 py-1 bg-slate-50 border border-slate-200 rounded text-xs font-bold text-emerald-700">
                                    <span class="text-slate-400">/</span>
                                    <input type="number" min="1" name="total_working_days[{{ $st->id }}]" value="{{ $totalDays }}" placeholder="Total" class="w-16 px-2 py-1 bg-slate-50 border border-slate-200 rounded text-xs font-bold text-slate-700">
                                </div>
                                <input type="number" step="0.5" min="0" max="100" name="attendance[{{ $st->id }}]" value="{{ $att }}" placeholder="or % (auto)" class="mt-1 w-full px-2 py-1 bg-slate-50 border border-slate-200 rounded text-[11px] text-slate-600">
                            </td>
                            <td class="p-3">
                                <input type="number" min="1" name="rank[{{ $st->id }}]" value="{{ $rankVal }}" placeholder="Auto" class="w-full px-2 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-bold text-slate-700">
                            </td>
                            <td class="p-3">
                                <input type="text" name="result_status[{{ $st->id }}]" value="{{ $resStatus }}" placeholder="e.g. Promoted" class="w-full px-2 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-semibold text-emerald-700">
                            </td>
                            <td class="p-3">
                                <select name="conduct[{{ $st->id }}]" class="w-full px-2 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-semibold text-purple-700">
                                    <option value="" {{ $cond ? '' : 'selected' }}>Not recorded</option>
                                    <option value="Exemplary" {{ $cond == 'Exemplary' ? 'selected' : '' }}>Exemplary</option>
                                    <option value="Very Good" {{ $cond == 'Very Good' ? 'selected' : '' }}>Very Good</option>
                                    <option value="Good" {{ $cond == 'Good' ? 'selected' : '' }}>Good</option>
                                    <option value="Satisfactory" {{ $cond == 'Satisfactory' ? 'selected' : '' }}>Satisfactory</option>
                                    <option value="Needs Focus" {{ $cond == 'Needs Focus' ? 'selected' : '' }}>Needs Focus</option>
                                </select>
                            </td>
                            <td class="p-3">
                                <input type="text" id="rem_input_{{ $st->id }}" name="remarks[{{ $st->id }}]" value="{{ $note }}" placeholder="Enter observation / Promoted..." class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:outline-none focus:border-purple-500 focus:bg-white transition">
                                <div class="mt-1 flex flex-wrap gap-1">
                                    <button type="button" onclick="draftRemarksForStudents([{{ $st->id }}])" class="px-1.5 py-0.2 bg-indigo-50 hover:bg-indigo-100 text-[9px] text-indigo-700 font-bold rounded cursor-pointer"><i class="fa-solid fa-sparkles mr-0.5"></i>AI Draft</button>
                                    <button type="button" onclick="setRemark({{ $st->id }}, 'Promoted')" class="px-1.5 py-0.2 bg-emerald-50 hover:bg-emerald-100 text-[9px] text-emerald-700 font-semibold rounded">Promoted</button>
                                    <button type="button" onclick="setRemark({{ $st->id }}, 'Hardworking, inquisitive and highly disciplined.')" class="px-1.5 py-0.2 bg-slate-100 hover:bg-purple-100 text-[9px] text-slate-600 rounded">Hardworking</button>
                                    <button type="button" onclick="setRemark({{ $st->id }}, 'Shows strong analytical aptitude in science & mathematics.')" class="px-1.5 py-0.2 bg-slate-100 hover:bg-purple-100 text-[9px] text-slate-600 rounded">Analytical</button>
                                    <button type="button" onclick="setRemark({{ $st->id }}, 'Needs more consistent practice in written languages.')" class="px-1.5 py-0.2 bg-slate-100 hover:bg-purple-100 text-[9px] text-slate-600 rounded">Needs Practice</button>
                                </div>
                            </td>
                            <td class="p-3">
                                {{-- student_exam_remarks.principal_remarks existed and was printed by
                                     nothing and written by nothing; the report card now shows it when
                                     it is filled in here. --}}
                                <input type="text" name="principal_remarks[{{ $st->id }}]" value="{{ $rem ? $rem->principal_remarks : '' }}" placeholder="Optional" class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:outline-none focus:border-purple-500 focus:bg-white transition">
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-slate-100 bg-slate-50 flex items-center justify-end">
                <button type="submit" class="px-5 py-2 bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs rounded-xl shadow-xs transition flex items-center space-x-1.5">
                    <i class="fa-solid fa-floppy-disk text-xs"></i>
                    <span>Save All Remarks</span>
                </button>
            </div>
        </form>
        @endif
    </div>
    @else
    <div class="bg-white p-12 rounded-2xl border border-slate-100 text-center shadow-xs text-slate-400">
        <i class="fa-solid fa-comment-dots text-3xl mb-2 text-purple-300"></i>
        <h4 class="font-bold text-slate-700 text-sm">Select Class & Examination Above to Record Remarks</h4>
    </div>
    @endif
</div>

<script>
function setRemark(studentId, text) {
    document.getElementById('rem_input_' + studentId).value = text;
}

function draftAllBlankRemarks() {
    const ids = [];
    document.querySelectorAll('input[id^="rem_input_"]').forEach(el => {
        if (el.value.trim() === '') {
            ids.push(Number(el.id.replace('rem_input_', '')));
        }
    });
    if (!ids.length) {
        const st = document.getElementById('aiRemarkStatus');
        if (st) st.textContent = 'All remark fields already have text.';
        return;
    }
    draftRemarksForStudents(ids.slice(0, 50));
}

async function draftRemarksForStudents(studentIds) {
    const btn = document.getElementById('btnAiDraftAllRemarks');
    const statusEl = document.getElementById('aiRemarkStatus');
    const toneEl = document.getElementById('aiRemarkTone');
    if (btn) btn.disabled = true;
    if (statusEl) {
        statusEl.textContent = `Drafting ${studentIds.length} anonymized remark(s)...`;
        statusEl.className = 'text-[11px] font-semibold text-indigo-700';
    }

    try {
        const res = await fetch("{{ route('exams.marksheet.remarks.ai-draft') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                exam_id: Number("{{ $examId }}"),
                class_id: Number("{{ $classId }}"),
                section_id: "{{ $sectionId }}" ? Number("{{ $sectionId }}") : null,
                student_ids: studentIds,
                tone: toneEl ? toneEl.value : 'constructive'
            })
        });
        const data = await res.json();
        if (res.ok && data.success && data.drafts) {
            let filled = 0;
            Object.entries(data.drafts).forEach(([sid, text]) => {
                const input = document.getElementById('rem_input_' + sid);
                if (input && text) {
                    input.value = text;
                    filled++;
                }
            });
            if (statusEl) {
                statusEl.textContent = `Drafted ${filled} remark(s) via ${data.model || 'gemini-3.5-flash-lite'} — review & save!`;
                statusEl.className = 'text-[11px] font-semibold text-emerald-700';
            }
        } else if (statusEl) {
            statusEl.textContent = data.message || 'Unable to draft remarks.';
            statusEl.className = 'text-[11px] font-semibold text-rose-600';
        }
    } catch (e) {
        if (statusEl) {
            statusEl.textContent = 'Network error while drafting remarks.';
            statusEl.className = 'text-[11px] font-semibold text-rose-600';
        }
    } finally {
        if (btn) btn.disabled = false;
    }
}
</script>
@endsection

