@extends('layouts.app')

@section('title', 'Marking Queue - Online Courses & LMS')

@section('content')
<link rel="stylesheet" href="{{ asset('css/courses.css') }}">

<div class="px-4 py-3 space-y-6">
    @include('courses._header', [
        'title' => 'Instructor Marking Queue',
        'subtitle' => 'Review student assignment hand-ins, award scores, and send constructive feedback.',
        'activeTab' => 'marking'
    ])

    <!-- Course Filter & KPI Summary -->
    <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-center">
        <form method="GET" action="{{ route('courses.marking') }}" class="md:col-span-5 flex items-center gap-2">
            <select aria-label="Course" name="course" onchange="this.form.submit()"
                    class="flex-1 text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-white font-semibold text-slate-700 focus:border-indigo-500 focus:outline-none">
                <option value="">All courses</option>
                @foreach(\App\Models\Course::orderBy('title')->get() as $c)
                    <option value="{{ $c->id }}" {{ request('course') == $c->id ? 'selected' : '' }}>{{ $c->title }}</option>
                @endforeach
            </select>
            @if(request()->filled('course'))
                <a href="{{ route('courses.marking') }}" class="px-3 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-600">Reset</a>
            @endif
        </form>

        <div class="md:col-span-7 grid grid-cols-2 sm:grid-cols-3 gap-3">
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-list-check"></i>
                </span>
                <div>
                    <div class="text-xl font-black text-slate-900 leading-none">{{ $submissions->count() }}</div>
                    <div class="text-[11px] font-semibold text-slate-500 mt-1">Hand-ins waiting</div>
                </div>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-check-double"></i>
                </span>
                <div>
                    <div class="text-xl font-black text-slate-900 leading-none">{{ $markedCount }}</div>
                    <div class="text-[11px] font-semibold text-slate-500 mt-1">Already evaluated</div>
                </div>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs flex items-center gap-3 col-span-2 sm:col-span-1">
                <span class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-bolt"></i>
                </span>
                <div>
                    <div class="text-xl font-black text-slate-900 leading-none">Auto</div>
                    <div class="text-[11px] font-semibold text-slate-500 mt-1">Quizzes self-grade</div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2-Column Evaluation Workbench -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left 4 Columns: Auto Quiz Status -->
        <div class="lg:col-span-4 space-y-4">
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 space-y-3">
                <h2 class="text-xs font-black uppercase tracking-wider text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-circle-question text-indigo-500"></i> Quiz Evaluation Status
                </h2>
                <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/70 p-6 text-center">
                    <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto mb-2.5 text-lg">
                        <i class="fa-solid fa-check-double"></i>
                    </div>
                    <div class="text-xs font-bold text-slate-800">All quizzes auto-graded</div>
                    <p class="text-[11px] text-slate-500 mt-1 leading-relaxed">
                        Multiple-choice and objective check-in assessments are scored automatically as soon as learners submit.
                    </p>
                </div>
            </div>
        </div>

        <!-- Right 8 Columns: Assignment Hand-ins -->
        <div class="lg:col-span-8 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-xs font-black uppercase tracking-wider text-slate-800">
                    Assignment Hand-ins Queue ({{ $submissions->count() }})
                </h2>
            </div>

            @forelse($submissions as $sub)
                <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                        <div>
                            <div class="text-sm font-black text-slate-900">
                                {{ $sub->learner_name }}
                                @if($sub->enrolment && $sub->enrolment->student && $sub->enrolment->student->schoolClass)
                                    <span class="text-xs font-semibold text-indigo-600 ml-1">
                                        · Class {{ $sub->enrolment->student->schoolClass->name }} ({{ $sub->enrolment->student->section->name ?? 'A' }})
                                    </span>
                                @endif
                            </div>
                            <div class="text-xs text-slate-500 mt-0.5">
                                <strong>{{ $sub->course->title ?? 'Course' }}</strong> · {{ $sub->lesson->title ?? 'Assignment Hand-in' }}
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold">
                            Submitted {{ $sub->submitted_at ? $sub->submitted_at->diffForHumans() : 'recently' }}
                        </span>
                    </div>

                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 font-mono text-xs text-slate-700 whitespace-pre-wrap leading-relaxed">{{ $sub->assignment_answer ?: 'No text submitted.' }}</div>

                    <form action="{{ route('courses.marking.grade', $sub->id) }}" method="POST"
                          class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end pt-1">
                        @csrf
                        <div class="sm:col-span-3">
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">
                                Score (of {{ $sub->lesson->max_score ?? 10 }}{{ $sub->lesson->pass_score ? ', pass ' . $sub->lesson->pass_score : '' }})
                            </label>
                            <input type="number" name="score" required step="0.25" min="0" max="{{ $sub->lesson->max_score ?? 10 }}"
                                   placeholder="0.00" value="{{ old('score') }}"
                                   class="w-full text-xs py-2 px-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none font-bold">
                        </div>
                        <div class="sm:col-span-7">
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Instructor Feedback</label>
                            <input type="text" name="feedback" maxlength="4000" placeholder="Add helpful remarks for the learner..."
                                   class="w-full text-xs py-2 px-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit"
                                    class="w-full py-2 px-4 rounded-xl text-xs font-bold text-white transition cursor-pointer hover:brightness-110"
                                    style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%);">
                                Save Grade
                            </button>
                        </div>
                    </form>
                </div>
            @empty
                <div class="bg-white rounded-2xl border border-dashed border-slate-200 p-10 text-center">
                    <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3 text-xl">
                        <i class="fa-solid fa-inbox"></i>
                    </div>
                    <div class="text-sm font-black text-slate-800">All caught up!</div>
                    <p class="text-xs text-slate-500 mt-1">No student assignment hand-ins are waiting for evaluation.</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
