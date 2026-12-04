@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', 'Enter Cocurricular Grades')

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
            <p class="mt-0.5 text-amber-800">Co-Scholastic &amp; Discipline grades are managed by the Section In-Charge (Class Teacher). Ask your School Admin to assign you as Section In-Charge under <strong>Academics → Sections</strong>.</p>
        </div>
    </div>
    @endif

    <!-- Criteria Selection Card -->
    <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs">
        <h3 class="font-bold text-slate-800 text-xs uppercase tracking-wider mb-3">Select Class & Section</h3>
        <form method="GET" action="{{ route('exams.cocurricular') }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 text-xs">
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
                    <i class="fa-solid fa-palette text-xs"></i>
                    <span>Fetch Cocurricular Sheet</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Areas the school grades (cocurricular_areas) -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden mt-5">
        <div class="p-4 border-b border-slate-100 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h3 class="font-bold text-slate-800 text-sm">Co-Scholastic Areas &amp; Discipline Elements (3-Point Grading Scale)</h3>
                <p class="text-[11px] text-slate-500">Printed side-by-side on the Progress Report for Term 1 (T1) and Term 2 (T2). Retiring keeps existing grades.</p>
            </div>
            <form action="{{ route('exams.cocurricular.areas.load-cbse') }}" method="POST">
                @csrf
                <button type="submit" class="px-3 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg text-xs font-bold transition">
                    <i class="fa-solid fa-wand-magic-sparkles mr-1"></i>Load CBSE 10+10 Standard Areas
                </button>
            </form>
        </div>
        <div class="p-4 space-y-4">
            @php
                $coAreas = $areaRecords->where('category', '!=', \App\Models\CocurricularArea::CATEGORY_DISCIPLINE);
                $discAreas = $areaRecords->where('category', \App\Models\CocurricularArea::CATEGORY_DISCIPLINE);
            @endphp
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <h4 class="text-[11px] font-bold uppercase tracking-wider text-purple-700 mb-2">Co-Scholastic Area ({{ $coAreas->count() }})</h4>
                    <div class="flex flex-wrap gap-1.5">
                        @forelse($coAreas as $area)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-purple-50 text-purple-800 border border-purple-100 rounded-lg text-xs font-semibold">
                                {{ $area->name }}
                                <form action="{{ route('exams.cocurricular.areas.delete', $area->id) }}" method="POST" onsubmit="return confirm('Stop grading &quot;{{ addslashes($area->name) }}&quot;?');" class="inline">
                                    @csrf
                                    <button type="submit" class="text-purple-400 hover:text-rose-600 transition" title="Stop grading this area">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </form>
                            </span>
                        @empty
                            <p class="text-xs text-slate-400">No Co-Scholastic areas listed.</p>
                        @endforelse
                    </div>
                </div>
                <div>
                    <h4 class="text-[11px] font-bold uppercase tracking-wider text-sky-700 mb-2">Discipline ({{ $discAreas->count() }})</h4>
                    <div class="flex flex-wrap gap-1.5">
                        @forelse($discAreas as $area)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-sky-50 text-sky-800 border border-sky-100 rounded-lg text-xs font-semibold">
                                {{ $area->name }}
                                <form action="{{ route('exams.cocurricular.areas.delete', $area->id) }}" method="POST" onsubmit="return confirm('Stop grading &quot;{{ addslashes($area->name) }}&quot;?');" class="inline">
                                    @csrf
                                    <button type="submit" class="text-sky-400 hover:text-rose-600 transition" title="Stop grading this element">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </form>
                            </span>
                        @empty
                            <p class="text-xs text-slate-400">No Discipline elements listed.</p>
                        @endforelse
                    </div>
                </div>
            </div>
            <form action="{{ route('exams.cocurricular.areas.store') }}" method="POST" class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100">
                @csrf
                <select name="category" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs font-semibold focus:outline-none focus:border-purple-500">
                    @foreach(\App\Models\CocurricularArea::CATEGORIES as $catKey => $catLabel)
                        <option value="{{ $catKey }}">{{ $catLabel }}</option>
                    @endforeach
                </select>
                <input type="text" name="name" required maxlength="191" placeholder="Add an area or discipline element, e.g. MUSIC or REGULARITY" class="flex-1 min-w-[220px] max-w-md px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:outline-none focus:border-purple-500 focus:bg-white transition">
                <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs rounded-lg transition">Add Area</button>
            </form>
        </div>
    </div>

    <!-- Student Cocurricular Matrix -->
    @if($classId && $examId)
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between bg-purple-50/40">
            <div>
                <h3 class="font-bold text-slate-800 text-sm">Co-Scholastic &amp; Discipline Evaluation Matrix</h3>
                <p class="text-[11px] text-slate-500">Graded on a 3-point grading scale (A, B, C) for Term 1 &amp; Term 2 on the Progress Report</p>
            </div>
            <span class="px-2.5 py-1 bg-purple-100 text-purple-800 font-bold rounded-lg text-xs">
                {{ $students->count() }} Students
            </span>
        </div>

        @if($students->count() == 0)
        <div class="p-12 text-center text-slate-400 text-xs">
            <p>No students enrolled in this class criteria.</p>
        </div>
        @else
        <form action="{{ route('exams.cocurricular.save') }}" method="POST">
            @csrf
            <input type="hidden" name="exam_id" value="{{ $examId }}">

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-100">
                        <tr>
                            <th class="p-3.5">Candidate / Student</th>
                            @foreach($areas as $area)
                            <th class="p-3.5">{{ $area }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($students as $st)
                        @php
                            $stGrades = $existingGrades->get($st->id) ? $existingGrades->get($st->id)->keyBy('area_name') : collect();
                        @endphp
                        <tr class="hover:bg-slate-50 transition">
                            <td class="p-3.5">
                                <div class="font-bold text-slate-800 text-sm">{{ $st->full_name }}</div>
                                <div class="text-[10px] text-slate-400">Adm: {{ $st->admission_number }}</div>
                            </td>
                            @foreach($areas as $area)
                            @php
                                $currentGrade = $stGrades->get($area) ? $stGrades->get($area)->grade : 'A';
                            @endphp
                            <td class="p-3.5">
                                <select name="grades[{{ $st->id }}][{{ $area }}]" class="px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg font-bold text-purple-700 text-xs focus:outline-none focus:border-purple-500">
                                    <option value="A" {{ $currentGrade == 'A' ? 'selected' : '' }}>A (Outstanding)</option>
                                    <option value="B" {{ $currentGrade == 'B' ? 'selected' : '' }}>B (Very Good)</option>
                                    <option value="C" {{ $currentGrade == 'C' ? 'selected' : '' }}>C (Fair / Satisfactory)</option>
                                    @if(!in_array($currentGrade, ['A', 'B', 'C']))
                                    <option value="{{ $currentGrade }}" selected>{{ $currentGrade }}</option>
                                    @endif
                                </select>
                            </td>
                            @endforeach
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-slate-100 bg-slate-50 flex items-center justify-end">
                <button type="submit" class="px-5 py-2 bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs rounded-xl shadow-xs transition flex items-center space-x-1.5">
                    <i class="fa-solid fa-floppy-disk text-xs"></i>
                    <span>Save Cocurricular Evaluation</span>
                </button>
            </div>
        </form>
        @endif
    </div>
    @else
    <div class="bg-white p-12 rounded-2xl border border-slate-100 text-center shadow-xs text-slate-400">
        <i class="fa-solid fa-palette text-3xl mb-2 text-purple-300"></i>
        <h4 class="font-bold text-slate-700 text-sm">Select Class and Examination to Evaluate Co-curricular Domains</h4>
    </div>
    @endif
</div>
@endsection

