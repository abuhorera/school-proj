@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', 'Competency-Based Curriculum Dashboard')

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

    <!-- Top KPI Cards Row -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- 1. Core Competencies -->
        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-slate-500 text-xs font-semibold uppercase tracking-wider">Core Competencies</span>
                    <h3 class="text-2xl font-black text-slate-800 mt-1">{{ $totalCompetencies }}</h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-violet-50 text-violet-600 flex items-center justify-center text-xl shadow-xs">
                    <i class="fa-solid fa-lightbulb"></i>
                </div>
            </div>
            <div class="mt-3 flex items-center justify-between text-xs">
                <span class="text-slate-500">21st-Century Framework</span>
                <span class="text-violet-700 font-bold bg-violet-50 px-2 py-0.5 rounded-full text-[10px]">NEP 2020</span>
            </div>
        </div>

        <!-- 2. Active Strands -->
        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-slate-500 text-xs font-semibold uppercase tracking-wider">Curriculum Strands</span>
                    <h3 class="text-2xl font-black text-indigo-600 mt-1">{{ $totalStrands }}</h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl shadow-xs">
                    <i class="fa-solid fa-layer-group"></i>
                </div>
            </div>
            <div class="mt-3 flex items-center justify-between text-xs">
                <span class="text-slate-500">Subject Domain Areas</span>
                <span class="text-indigo-700 font-bold bg-indigo-50 px-2 py-0.5 rounded-full text-[10px]">ACTIVE</span>
            </div>
        </div>

        <!-- 3. Learning Outcomes -->
        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-slate-500 text-xs font-semibold uppercase tracking-wider">Learning Outcomes</span>
                    <h3 class="text-2xl font-black text-emerald-600 mt-1">{{ $totalOutcomes }}</h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl shadow-xs">
                    <i class="fa-solid fa-bullseye"></i>
                </div>
            </div>
            <div class="mt-3 flex items-center justify-between text-xs">
                <span class="text-slate-500">Observable Benchmarks</span>
                <span class="text-emerald-700 font-bold bg-emerald-50 px-2 py-0.5 rounded-full text-[10px]">CRITERIA</span>
            </div>
        </div>

        <!-- 4. CBC Assessments -->
        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-slate-500 text-xs font-semibold uppercase tracking-wider">CBC Assessments</span>
                    <h3 class="text-2xl font-black text-purple-600 mt-1">{{ $totalAssessments }}</h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-xl shadow-xs">
                    <i class="fa-solid fa-check-double"></i>
                </div>
            </div>
            <div class="mt-3 flex items-center justify-between text-xs">
                <span class="text-slate-500">Formative & Summative</span>
                <span class="text-purple-700 font-bold bg-purple-50 px-2 py-0.5 rounded-full text-[10px]">RUBRIC</span>
            </div>
        </div>
    </div>

    <!-- 5-Step Setup Workflow (Exact match to Live Demo) -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-6">
        <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
            <div>
                <h3 class="font-bold text-slate-800 text-sm">Setup Workflow • Follow These Steps</h3>
                <p class="text-[11px] text-slate-400">Implement competency-based curriculum in a logical, guided sequence</p>
            </div>
            {{--
              A "Seed Default Frameworks" button stood here. It posted to
              cbc.competencies.seed, which ran CbcAcademicsSeeder: seven competencies
              with invented definitions, three strands, five outcomes, two dated
              assessments, three pathways with four tracks — and a rubric level picked
              at random, with one fixed sentence of teacher feedback, for the first ten
              real students in the school against every outcome in the database.

              The seeder, the route and this button are gone. A school defines its own
              framework through the five steps below. Do not re-add it.
            --}}
        </div>

        @php
            // Whether each step has actually been completed, from the counts the
            // controller measured. The five cards used to look identical whatever the
            // school had set up, so nothing on this screen said where to start.
            $steps = [
                [
                    'route' => route('cbc.strands'),
                    'title' => 'Strands & Outcomes',
                    'blurb' => 'Organize subject curricula into thematic strands and demonstrable learning outcomes.',
                    'done' => $totalStrands > 0 && $totalOutcomes > 0,
                    'count' => $totalStrands . ' strand(s), ' . $totalOutcomes . ' outcome(s)',
                ],
                [
                    'route' => route('cbc.competencies'),
                    'title' => 'Core Competencies',
                    'blurb' => 'Define the 21st-century foundational, ethical and digital competencies you will observe.',
                    'done' => $totalCompetencies > 0,
                    'count' => $totalCompetencies . ' defined',
                ],
                [
                    'route' => route('cbc.assessments'),
                    'title' => 'CBC Assessments',
                    'blurb' => 'Create formative tasks and score learners on the four-level rubric (EE, ME, AE, BE).',
                    'done' => $totalAssessments > 0,
                    'count' => $totalAssessments . ' created',
                ],
                [
                    'route' => route('cbc.reports'),
                    'title' => 'CBC Reports',
                    'blurb' => 'Print competency profiles once rubric evaluations have been recorded.',
                    'done' => $evaluationCount > 0,
                    'count' => $evaluationCount . ' evaluation(s) recorded',
                ],
                [
                    'route' => route('cbc.pathways'),
                    'title' => 'Pathways & Tracks',
                    'blurb' => 'Configure senior secondary pathways and their specialized subject tracks.',
                    'done' => $totalPathways > 0,
                    'count' => $totalPathways . ' pathway(s), ' . $totalTracks . ' track(s)',
                ],
            ];
        @endphp

        <div class="grid grid-cols-1 md:grid-cols-5 gap-3 text-xs">
            @foreach($steps as $i => $step)
            <a href="{{ $step['route'] }}" class="p-4 {{ $step['done'] ? 'bg-emerald-50/50 border-emerald-200/80' : 'bg-slate-50 border-slate-200/80' }} hover:bg-violet-50/50 rounded-xl border transition group block">
                <div class="flex items-center justify-between mb-2">
                    @if($step['done'])
                    <span class="w-6 h-6 rounded-full bg-emerald-600 text-white font-bold flex items-center justify-center text-[11px]" title="Step complete">
                        <i class="fa-solid fa-check text-[10px]"></i>
                    </span>
                    @else
                    <span class="w-6 h-6 rounded-full bg-violet-600 text-white font-bold flex items-center justify-center text-[11px]">{{ $i + 1 }}</span>
                    @endif
                    <i class="fa-solid fa-arrow-right text-slate-300 group-hover:text-violet-600 transition"></i>
                </div>
                <h4 class="font-bold text-slate-800 group-hover:text-violet-700 transition">{{ $step['title'] }}</h4>
                <p class="text-[11px] text-slate-500 mt-1">{{ $step['blurb'] }}</p>
                <p class="text-[10px] font-semibold {{ $step['done'] ? 'text-emerald-700' : 'text-slate-400' }} mt-2">{{ $step['count'] }}</p>
            </a>
            @endforeach
        </div>
    </div>

    <!-- Comparative Table: Traditional Marks vs Competency-Based CBC (Exact match to Live Demo) -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between bg-slate-50">
            <div>
                <h4 class="font-bold text-slate-800 text-xs uppercase tracking-wider">Comparative Framework: Traditional Marks vs Competency-Based CBC</h4>
                <p class="text-[11px] text-slate-400">Key differences in pedagogy, assessment methodology, and learner progression</p>
            </div>
            <span class="text-[10px] font-bold text-violet-700 bg-violet-100 px-2 py-0.5 rounded-full">NEP 2020 PARADIGM</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-white text-slate-500 font-semibold border-b border-slate-100">
                    <tr>
                        <th class="p-3.5 w-1/4">Evaluation Aspect</th>
                        <th class="p-3.5 w-3/8 text-slate-600">Traditional Evaluation System</th>
                        <th class="p-3.5 w-3/8 text-violet-700 font-bold">Competency-Based Curriculum (CBC)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr class="hover:bg-slate-50">
                        <td class="p-3.5 font-bold text-slate-800">Assessment Focus</td>
                        <td class="p-3.5 text-slate-600">How many total marks scored out of 100 on written memory recall tests.</td>
                        <td class="p-3.5 font-medium text-violet-900 bg-violet-50/30">What authentic skills, problem-solving abilities, and demonstrable competencies the learner shows.</td>
                    </tr>
                    <tr class="hover:bg-slate-50">
                        <td class="p-3.5 font-bold text-slate-800">Performance Grading</td>
                        <td class="p-3.5 text-slate-600">Ranked against classmates (percentiles, bell curves, class rank 1, 2, 3).</td>
                        <td class="p-3.5 font-medium text-violet-900 bg-violet-50/30">Evaluated against criterion rubrics: EE (Exceeding), ME (Meeting), AE (Approaching), BE (Below).</td>
                    </tr>
                    <tr class="hover:bg-slate-50">
                        <td class="p-3.5 font-bold text-slate-800">Instructional Approach</td>
                        <td class="p-3.5 text-slate-600">Teacher-centric rote memorization and finishing textbook chapters.</td>
                        <td class="p-3.5 font-medium text-violet-900 bg-violet-50/30">Learner-centric experiential learning, inquiry-based investigations, and authentic peer collaboration.</td>
                    </tr>
                    <tr class="hover:bg-slate-50">
                        <td class="p-3.5 font-bold text-slate-800">Feedback Nature</td>
                        <td class="p-3.5 text-slate-600">Purely summative numerical scores at term-end with minimal diagnostic commentary.</td>
                        <td class="p-3.5 font-medium text-violet-900 bg-violet-50/30">Continuous formative feedback detailing specific demonstrable outcomes achieved and next growth targets.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

