@extends('layouts.app')

@section('title', 'My Annual Progress Reports')

@section('content')
<div class="space-y-6">
    <!-- Header Banner -->
    <x-glass-banner
        theme="purple"
        :eyebrow="$user->isParent() ? 'Parent / Guardian Portal' : 'Student Portal'"
        title="Published Progress Reports & Marksheets"
        subtitle="View, print, or download official PDF report cards for published examinations."
        icon="fa-solid fa-file-invoice"
    >
        <x-slot:actions>
            @if($students->count() > 1)
            <form method="GET" action="{{ route('portal.progress-reports.index') }}" class="flex items-center space-x-2 text-xs">
                <label class="font-semibold text-purple-700">Select Child:</label>
                <select name="student_id" onchange="this.form.submit()" class="px-3 py-1.5 bg-white border border-purple-200 text-slate-800 rounded-full font-semibold text-xs">
                    @foreach($students as $st)
                        <option value="{{ $st->id }}" {{ $selectedStudent && $selectedStudent->id === $st->id ? 'selected' : '' }}>
                            {{ $st->full_name }} ({{ $st->admission_number }})
                        </option>
                    @endforeach
                </select>
            </form>
            @endif
        </x-slot:actions>
    </x-glass-banner>

    @if(!$selectedStudent)
        <div class="bg-white p-10 rounded-2xl border border-amber-200 bg-amber-50/40 text-center space-y-2 text-xs">
            <i class="fa-solid fa-user-clock text-3xl text-amber-500"></i>
            <h3 class="font-bold text-slate-800 text-sm">No Student Profile Linked Yet</h3>
            <p class="text-slate-600 max-w-md mx-auto">
                Your portal account (<span class="font-mono">{{ $user->email }}</span>) is not linked to a student record yet. Please ask the School Admin to link your Student ID or Parent Account email.
            </p>
        </div>
    @else
        <!-- Student Snapshot Card -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex flex-wrap items-center justify-between gap-4 text-xs">
            <div class="flex items-center space-x-3">
                <div class="w-11 h-11 rounded-xl bg-purple-100 text-purple-700 flex items-center justify-center font-black text-base">
                    {{ strtoupper(substr($selectedStudent->first_name ?? 'S', 0, 1)) }}
                </div>
                <div>
                    <div class="font-black text-slate-900 text-sm">{{ $selectedStudent->full_name }}</div>
                    <div class="text-[11px] text-slate-500">
                        Adm No: <strong class="font-mono text-slate-700">{{ $selectedStudent->admission_number }}</strong> •
                        Class: <strong class="text-slate-700">{{ $selectedStudent->latestEnrollment?->schoolClass?->name ?? '—' }} {{ $selectedStudent->latestEnrollment?->section?->name ? '- ' . $selectedStudent->latestEnrollment->section->name : '' }}</strong> •
                        Roll No: <strong class="text-slate-700">{{ $selectedStudent->roll_number ?? '—' }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Annual Combined Progress Reports (Term 1 + Term 2 Published) -->
        @if($annualPairs->isNotEmpty())
        <div class="bg-white rounded-2xl border border-indigo-200/80 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-indigo-100 bg-indigo-50/50 flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-indigo-950 text-sm">Annual Combined Progress Reports (Term 1 + Term 2)</h3>
                    <p class="text-[11px] text-indigo-700">Consolidated full-year CBSE progress cards with Term 1 &amp; Term 2 weightages.</p>
                </div>
            </div>
            <div class="divide-y divide-slate-100">
                @foreach($annualPairs as $pair)
                    @php
                        $pairQuery = ['term1_exam_id' => $pair['term1']->id, 'term2_exam_id' => $pair['term2']->id];
                    @endphp
                    <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/70">
                        <div class="text-xs">
                            <div class="font-black text-slate-800 text-sm">
                                Annual Progress Report {{ $pair['session']?->name ? '(' . $pair['session']->name . ')' : '' }}
                            </div>
                            <div class="text-[11px] text-slate-500 mt-0.5">
                                Term 1: <strong>{{ $pair['term1']->name }}</strong> + Term 2: <strong>{{ $pair['term2']->name }}</strong>
                            </div>
                        </div>
                        <div class="flex items-center space-x-2">
                            <a href="{{ route('portal.progress-reports.show', array_merge(['student_id' => $selectedStudent->id, 'exam_id' => $pair['term2']->id], $pairQuery)) }}"
                               class="px-3.5 py-1.5 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded-lg text-xs transition flex items-center space-x-1.5">
                                <i class="fa-solid fa-eye text-[10px]"></i>
                                <span>View / Print</span>
                            </a>
                            <a href="{{ route('portal.progress-reports.pdf', array_merge(['student_id' => $selectedStudent->id, 'exam_id' => $pair['term2']->id], $pairQuery)) }}"
                               class="px-3.5 py-1.5 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-lg text-xs transition flex items-center space-x-1.5">
                                <i class="fa-solid fa-file-pdf text-[10px]"></i>
                                <span>Download PDF</span>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        @endif

        <!-- Individual Published Examinations -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-100">
                <h3 class="font-bold text-slate-800 text-sm">Published Examination Reports</h3>
                <p class="text-[11px] text-slate-500">Only examinations published by your school appear below.</p>
            </div>

            @if($publishedExams->isEmpty())
                <div class="p-10 text-center text-slate-400 text-xs">
                    <i class="fa-regular fa-folder-open text-2xl mb-2 text-slate-300"></i>
                    <p>No published examination results are available yet.</p>
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($publishedExams as $ex)
                        <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/70 text-xs">
                            <div>
                                <div class="flex items-center space-x-2">
                                    <span class="font-bold text-slate-800 text-sm">{{ $ex->name }}</span>
                                    @if($ex->term)
                                        <span class="px-2 py-0.5 rounded bg-purple-50 text-purple-700 font-bold text-[10px]">{{ $ex->term }}</span>
                                    @endif
                                    <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-bold text-[10px]">Published</span>
                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    {{ $ex->academicSession?->name ?? '' }} {{ $ex->type ? '• ' . $ex->type : '' }}
                                </div>
                            </div>
                            <div class="flex items-center space-x-2">
                                <a href="{{ route('portal.progress-reports.show', ['student_id' => $selectedStudent->id, 'exam_id' => $ex->id, 'single' => 1]) }}"
                                   class="px-3.5 py-1.5 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded-lg text-xs transition flex items-center space-x-1.5">
                                    <i class="fa-solid fa-eye text-[10px]"></i>
                                    <span>View / Print</span>
                                </a>
                                <a href="{{ route('portal.progress-reports.pdf', ['student_id' => $selectedStudent->id, 'exam_id' => $ex->id, 'single' => 1]) }}"
                                   class="px-3.5 py-1.5 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-lg text-xs transition flex items-center space-x-1.5">
                                    <i class="fa-solid fa-file-pdf text-[10px]"></i>
                                    <span>Download PDF</span>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Published Uploaded External Marksheets -->
        @if($uploadedMarksheets->isNotEmpty())
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-100">
                <h3 class="font-bold text-slate-800 text-sm">Uploaded Official Marksheets</h3>
            </div>
            <div class="divide-y divide-slate-100 text-xs">
                @foreach($uploadedMarksheets as $up)
                    <div class="p-4 flex items-center justify-between">
                        <div>
                            <div class="font-bold text-slate-800">{{ $up->title }}</div>
                            <div class="text-[11px] text-slate-500">{{ $up->exam?->name ?? 'General Document' }}</div>
                        </div>
                        <a href="{{ route('portal.progress-reports.upload-download', $up->id) }}" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-lg text-xs">
                            <i class="fa-solid fa-download mr-1"></i>Download File
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
        @endif
    @endif
</div>

@if($selectedStudent)
<div class="max-w-5xl mx-auto mt-6">
    <div class="bg-white rounded-2xl border border-indigo-200/80 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-indigo-100 bg-gradient-to-r from-indigo-50/70 to-blue-50/50 flex items-center justify-between">
            <div class="flex items-center space-x-2">
                <span class="w-7 h-7 rounded-lg bg-indigo-600 text-white flex items-center justify-center text-xs">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                </span>
                <div>
                    <h3 class="font-bold text-slate-800 text-sm">Portal AI Study &amp; Progress Helper</h3>
                    <p class="text-[11px] text-slate-500">Read-only assistant scoped to {{ $selectedStudent->first_name }}'s published results, attendance &amp; notices</p>
                </div>
            </div>
            <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">Privacy Scoped</span>
        </div>
        <div class="p-4 space-y-3">
            <div class="flex flex-wrap gap-2">
                <button type="button" onclick="askPortalAi('Summarize my published exam performance and suggest subjects to focus on.')" class="text-[11px] px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 font-semibold transition">
                    Exam Summary &amp; Study Tips
                </button>
                <button type="button" onclick="askPortalAi('What is my attendance record so far?')" class="text-[11px] px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 font-semibold transition">
                    My Attendance Record
                </button>
                <button type="button" onclick="askPortalAi('Are there any important school notices for students or parents?')" class="text-[11px] px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 font-semibold transition">
                    Recent Notices
                </button>
            </div>
            <form id="portalAiForm" class="flex items-center gap-2">
                <input type="text" id="portalAiInput" placeholder="Ask about published marks, attendance, or study tips..." maxlength="1000"
                       class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <button type="submit" id="portalAiSendBtn" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl text-xs transition">
                    Ask AI
                </button>
            </form>
            <div id="portalAiOutput" class="hidden p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-800 whitespace-pre-line leading-relaxed"></div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('portalAiForm');
    const input = document.getElementById('portalAiInput');
    const btn = document.getElementById('portalAiSendBtn');
    const out = document.getElementById('portalAiOutput');
    if (!form || !input || !btn || !out) return;

    window.askPortalAi = async function (preset) {
        input.value = preset;
        form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
    };

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        const message = (input.value || '').trim();
        if (!message) return;

        btn.disabled = true;
        out.classList.remove('hidden');
        out.textContent = 'Checking your published records...';

        try {
            const resp = await fetch('{{ route("portal.ai-helper") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    message: message,
                    student_id: {{ (int) $selectedStudent->id }}
                })
            });
            const data = await resp.json();
            if (!resp.ok || !data.ok) {
                out.textContent = data.message || 'Unable to answer right now.';
                return;
            }
            out.textContent = data.reply || '';
        } catch (err) {
            out.textContent = 'Network error while contacting AI Helper.';
        } finally {
            btn.disabled = false;
        }
    });
});
</script>
@endif
@endsection
