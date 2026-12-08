@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', 'CBC Reports & Holistic Analytics')

@section('content')
<div class="space-y-6">
    @include('cbc.partials.subnav')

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

    <!-- Header -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <span class="w-8 h-8 rounded-lg bg-teal-50 text-teal-600 flex items-center justify-center font-bold text-sm">
                    <i class="fa-solid fa-chart-pie"></i>
                </span>
                <h1 class="text-lg font-black text-slate-800">CBC Reports & Holistic Analytics</h1>
            </div>
            <p class="text-xs text-slate-400 mt-1">Generate 360-degree holistic competency progress cards and track school-wide rubric achievement</p>
        </div>
        <div class="flex items-center space-x-2">
            <button onclick="window.print()" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 border border-slate-200">
                <i class="fa-solid fa-print text-slate-500"></i>
                <span>Print Overview</span>
            </button>
        </div>
    </div>

    <!-- 4 Analytics Metric Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-slate-500 text-xs font-semibold uppercase tracking-wider">Total Assessments</span>
                    <h3 class="text-2xl font-black text-slate-800 mt-1">{{ $totalAssessments }}</h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-clipboard-check"></i>
                </div>
            </div>
            <p class="text-[11px] text-slate-400 mt-3">Formative & summative tasks</p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-slate-500 text-xs font-semibold uppercase tracking-wider">Evaluations Recorded</span>
                    <h3 class="text-2xl font-black text-indigo-600 mt-1">{{ $totalEvaluations }}</h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-check-double"></i>
                </div>
            </div>
            <p class="text-[11px] text-slate-400 mt-3">Student rubric outcome logs</p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-slate-500 text-xs font-semibold uppercase tracking-wider">Mastery Rate</span>
                    {{-- null when no evaluation has been recorded. The controller used to
                         return 0 here, so an untouched module reported "0%" as though
                         every child had been assessed and none had met expectations. --}}
                    <h3 class="text-2xl font-black {{ $masteryRate === null ? 'text-slate-300' : 'text-emerald-600' }} mt-1">{{ $masteryRate === null ? '—' : $masteryRate . '%' }}</h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-award"></i>
                </div>
            </div>
            <p class="text-[11px] {{ $masteryRate === null ? 'text-slate-400' : 'text-emerald-600' }} font-semibold mt-3">{{ $masteryRate === null ? 'No evaluations recorded yet' : 'EE + ME, across ' . $totalEvaluations . ' evaluation(s)' }}</p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-slate-500 text-xs font-semibold uppercase tracking-wider">Learning Outcomes</span>
                    <h3 class="text-2xl font-black text-teal-600 mt-1">{{ $totalOutcomes }}</h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-bullseye"></i>
                </div>
            </div>
            <p class="text-[11px] text-slate-400 mt-3">Active curriculum benchmarks</p>
        </div>
    </div>

    <!-- Student Quick Report Lookup -->
    <x-glass-banner
        theme="purple"
        eyebrow="NEP 2020 Holistic Progress Card"
        title="Generate Individual Student CBC Competency Profile"
        subtitle="View the official printable 360-degree assessment report complete with learning outcomes, 4-tier rubric badges, and teacher qualitative reflections."
        icon="fa-solid fa-user-graduate"
    >
        <x-slot:actions>
            <div class="w-full sm:w-auto flex flex-wrap sm:flex-nowrap items-center gap-2 bg-white/85 backdrop-blur-md p-1.5 rounded-2xl border border-purple-200/80 shadow-xs">
                <div class="relative w-full sm:w-52 xl:w-60">
                    <i class="fa-solid fa-user-graduate text-[11px] text-purple-500 pointer-events-none absolute left-3 top-1/2 -translate-y-1/2"></i>
                    <select id="quickStudentSelect" aria-label="Choose a Student"
                            class="w-full appearance-none bg-slate-50/90 hover:bg-white focus:bg-white text-slate-700 text-xs font-semibold rounded-xl pl-8 pr-8 py-2 border border-slate-200/90 focus:border-purple-400 focus:ring-2 focus:ring-purple-500/20 outline-none transition cursor-pointer">
                        <option value="" class="bg-white text-slate-500 font-medium">-- Choose a Student --</option>
                        @foreach($students as $st)
                        {{-- `admission_number` is not a column on students; it is `admission_no`,
                             so every option fell through to the invented "ID: {id}". --}}
                        <option value="{{ $st->id }}" class="bg-white text-slate-800 font-medium">{{ $st->first_name }} {{ $st->last_name }}{{ $st->admission_no ? ' (' . $st->admission_no . ')' : '' }}</option>
                        @endforeach
                    </select>
                    <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 pointer-events-none absolute right-3 top-1/2 -translate-y-1/2"></i>
                </div>
                <div class="flex items-center gap-2 shrink-0 w-full sm:w-auto justify-end">
                    <button type="button" onclick="goToStudentProfile()"
                            class="inline-flex items-center space-x-1.5 px-3.5 py-2 rounded-full bg-white hover:bg-purple-50 text-purple-700 font-bold text-xs border border-purple-200/90 shadow-2xs transition whitespace-nowrap cursor-pointer"
                            title="Record core competency observations and the holistic summary">
                        <i class="fa-solid fa-pen-to-square text-[11px] text-purple-600"></i>
                        <span>Record</span>
                    </button>
                    <button type="button" onclick="goToStudentReport()"
                            class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full font-bold text-xs hover:brightness-110 transition whitespace-nowrap cursor-pointer"
                            style="background: linear-gradient(135deg, #7c3aed 0%, #4f46e5 100%); color: #ffffff; box-shadow: 0 6px 16px -4px rgba(124, 58, 237, 0.45);">
                        <span>View Card</span>
                        <i class="fa-solid fa-arrow-right text-[10px] opacity-90"></i>
                    </button>
                </div>
            </div>
        </x-slot:actions>
    </x-glass-banner>

    <!-- Class-wise Report Readiness Table -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="font-bold text-slate-800 text-sm">Class-Wise Report Readiness & Evaluation Coverage</h3>
                <p class="text-[11px] text-slate-400">Status of CBC rubric evaluations and student report preparation across all cohorts</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] border-b border-slate-100">
                    <tr>
                        <th class="py-3 px-4">Class</th>
                        <th class="py-3 px-4">Sections</th>
                        <th class="py-3 px-4">Enrolled</th>
                        <th class="py-3 px-4">Assessments</th>
                        <th class="py-3 px-4">Evaluation Coverage</th>
                        <th class="py-3 px-4">Competency Mastery</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($classes as $c)
                    @php
                        // Measured per class by CbcAcademicsController::classStats().
                        //
                        // This row used to print a green "Ready" badge for every class
                        // whatever had been recorded, and a mastery bar showing the
                        // SCHOOL-WIDE rate — or the literal 85% when there was no data —
                        // labelled as that class's competency mastery.
                        $stats = $classStats[$c->id] ?? ['assessments' => 0, 'students_scored' => 0, 'evaluations' => 0, 'mastery' => null];
                        $enrolled = (int) $c->students_count;
                        $scored = (int) $stats['students_scored'];
                        $coverage = $enrolled > 0 ? (int) round(($scored / $enrolled) * 100) : null;
                    @endphp
                    <tr class="hover:bg-slate-50/60 transition">
                        <td class="py-3 px-4 font-bold text-slate-900">{{ $c->name }}</td>
                        <td class="py-3 px-4">
                            <div class="flex gap-1 flex-wrap">
                                @forelse($c->sections as $sec)
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-semibold text-[10px]">{{ $sec->name }}</span>
                                @empty
                                <span class="text-slate-400 italic text-[10px]">None</span>
                                @endforelse
                            </div>
                        </td>
                        <td class="py-3 px-4"><span class="font-bold">{{ $enrolled }}</span></td>
                        <td class="py-3 px-4">
                            <span class="{{ $stats['assessments'] > 0 ? 'font-bold text-slate-800' : 'text-slate-400' }}">{{ $stats['assessments'] }}</span>
                        </td>
                        <td class="py-3 px-4">
                            @if($enrolled === 0)
                            <span class="text-[10px] text-slate-400 italic">No students enrolled</span>
                            @elseif($scored === 0)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">
                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400 mr-1.5"></span> Not started
                            </span>
                            @elseif($scored < $enrolled)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800" title="{{ $stats['evaluations'] }} evaluation(s) recorded">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 mr-1.5"></span> {{ $scored }} of {{ $enrolled }} ({{ $coverage }}%)
                            </span>
                            @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800" title="{{ $stats['evaluations'] }} evaluation(s) recorded">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span> All {{ $enrolled }} scored
                            </span>
                            @endif
                        </td>
                        <td class="py-3 px-4">
                            @if($stats['mastery'] === null)
                            <span class="text-[10px] text-slate-400 italic">—</span>
                            @else
                            <div class="flex items-center space-x-2">
                                <div class="w-24 bg-slate-100 rounded-full h-2 overflow-hidden">
                                    <div class="bg-emerald-500 h-2 rounded-full" style="width: {{ $stats['mastery'] }}%"></div>
                                </div>
                                <span class="text-[10px] font-bold text-slate-600">{{ $stats['mastery'] }}%</span>
                            </div>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-right">
                            <a href="{{ route('cbc.assessments', ['class_id' => $c->id]) }}" class="px-3 py-1 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold rounded-lg text-[11px] transition inline-flex items-center space-x-1">
                                <i class="fa-solid fa-pen-to-square text-[10px]"></i>
                                <span>Assessments</span>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="p-6 text-center text-slate-400">No classes configured.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
// Built from the named routes with a placeholder id, so the /school prefix is not
// spelled out here a second time.
const studentReportUrl = "{{ route('cbc.reports.student', ['id' => '__ID__']) }}";
const studentProfileUrl = "{{ route('cbc.reports.profile', ['id' => '__ID__']) }}";

function selectedStudentId() {
    const studentId = document.getElementById('quickStudentSelect').value;
    if (!studentId) {
        alert('Please select a student from the dropdown first.');
        return null;
    }
    return studentId;
}

function goToStudentReport() {
    const studentId = selectedStudentId();
    if (studentId) {
        window.location.href = studentReportUrl.replace('__ID__', studentId);
    }
}

function goToStudentProfile() {
    const studentId = selectedStudentId();
    if (studentId) {
        window.location.href = studentProfileUrl.replace('__ID__', studentId);
    }
}
</script>
@endsection

