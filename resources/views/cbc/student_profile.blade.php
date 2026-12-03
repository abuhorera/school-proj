@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', 'CBC Profile - ' . $student->first_name . ' ' . $student->last_name)

{{--
  The screen behind the printable progress card.

  Part II of the card ("21st-Century Core Competency Observational Profile") printed
  the badge "Proficient" against every competency for every student, and the holistic
  summary box held one fixed paragraph with the child's first name interpolated into
  it. Both were literals in student_report.blade.php, because nothing in the schema
  recorded either one. This is where a teacher enters them:

    - the four-level rubric and a remark per competency  -> cbc_competency_observations
    - the holistic summary and recommendations           -> cbc_report_summaries

  Nothing here pre-selects a level. A competency left on the dash records no
  observation at all, and the card says "Not yet observed".
--}}

@section('content')
<div class="space-y-6">
    @include('cbc.partials.subnav')

    @if(session('success'))
    <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl flex items-center justify-between text-xs">
        <div class="flex items-center space-x-2">
            <i class="fa-solid fa-circle-check text-emerald-500 text-sm"></i>
            <span>{{ session('success') }}</span>
        </div>
        <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700"><i class="fa-solid fa-xmark"></i></button>
    </div>
    @endif

    @if($errors->any())
    <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs">
        <div class="font-bold mb-1">That could not be saved:</div>
        <ul class="list-disc list-inside space-y-0.5">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- Student header -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center space-x-3">
            <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-700 font-black text-base flex items-center justify-center">
                {{ strtoupper(substr($student->first_name, 0, 1)) }}{{ strtoupper(substr($student->last_name ?? '', 0, 1)) }}
            </div>
            <div>
                <h1 class="text-lg font-black text-slate-800">{{ $student->first_name }} {{ $student->last_name }}</h1>
                <p class="text-xs text-slate-500">
                    @if($student->latestEnrollment?->schoolClass)
                        {{ $student->latestEnrollment->schoolClass->name }}@if($student->latestEnrollment->section) &bull; {{ $student->latestEnrollment->section->name }}@endif
                    @else
                        Not enrolled
                    @endif
                    @if($student->admission_no)
                        &bull; <span class="font-mono">{{ $student->admission_no }}</span>
                    @endif
                    &bull; {{ $academicYear }}
                </p>
            </div>
        </div>
        <div class="flex items-center space-x-2">
            <span class="text-[11px] text-slate-500 bg-slate-50 border border-slate-200 px-2.5 py-1.5 rounded-lg">
                {{ $evaluationCount }} outcome evaluation(s) recorded
            </span>
            <a href="{{ route('cbc.reports.student', $student->id) }}" target="_blank" class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition flex items-center space-x-1.5 shadow-xs">
                <i class="fa-solid fa-print"></i>
                <span>Open Progress Card</span>
            </a>
            <a href="{{ route('cbc.reports') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition">
                <i class="fa-solid fa-arrow-left text-[10px] mr-1"></i> Reports
            </a>
        </div>
    </div>

    <!-- Core competency observations -->
    <form action="{{ route('cbc.reports.observations', $student->id) }}" method="POST">
        @csrf
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="font-bold text-slate-800 text-sm flex items-center space-x-2">
                        <i class="fa-solid fa-lightbulb text-violet-600"></i>
                        <span>Core Competency Observations</span>
                    </h2>
                    <p class="text-[11px] text-slate-400 mt-0.5">
                        Observed across the year, not scored on one task. Part II of the progress card prints these.
                    </p>
                </div>
                <div class="flex items-center gap-2 text-[11px] text-slate-500">
                    @foreach(\App\Support\CbcRubric::LEVELS as $code => $meta)
                    <span class="flex items-center space-x-1">
                        <span class="w-2.5 h-2.5 rounded-full bg-{{ $meta[2] }}-500"></span>
                        <span>{{ $code }}</span>
                    </span>
                    @endforeach
                </div>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($competencies as $comp)
                @php
                    $observation = $observations->get($comp->id);
                    $currentLevel = $observation?->rubric_level;
                @endphp
                <div class="p-4 space-y-3">
                    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-3">
                        <div class="lg:max-w-xl">
                            <h3 class="font-bold text-xs text-slate-800">{{ $comp->name }}</h3>
                            @if($comp->category)
                            <span class="text-[10px] font-bold uppercase tracking-wider text-violet-700 bg-violet-50 px-2 py-0.5 rounded-full border border-violet-100 inline-block mt-1">{{ $comp->category }}</span>
                            @endif
                            @if(is_array($comp->indicators) && count($comp->indicators) > 0)
                            <ul class="mt-2 space-y-1">
                                @foreach($comp->indicators as $indicator)
                                <li class="flex items-start space-x-1.5 text-[11px] text-slate-500">
                                    <i class="fa-solid fa-check text-emerald-500 text-[9px] mt-1 shrink-0"></i>
                                    <span>{{ $indicator }}</span>
                                </li>
                                @endforeach
                            </ul>
                            @elseif($comp->description)
                            <p class="text-[11px] text-slate-500 mt-1">{{ $comp->description }}</p>
                            @endif
                        </div>

                        <div class="flex items-center space-x-2 shrink-0">
                            <label class="cursor-pointer" title="Not observed">
                                <input type="radio" name="levels[{{ $comp->id }}]" value=""
                                       {{ $currentLevel === null ? 'checked' : '' }} class="peer sr-only">
                                <span class="px-2.5 py-1 text-[10px] font-black rounded-lg border border-dashed transition peer-checked:bg-slate-500 peer-checked:text-white peer-checked:border-slate-500 bg-white text-slate-400 border-slate-200 hover:bg-slate-100">
                                    &mdash;
                                </span>
                            </label>
                            @foreach(\App\Support\CbcRubric::LEVELS as $code => $meta)
                            <label class="cursor-pointer" title="{{ $meta[1] }}">
                                <input type="radio" name="levels[{{ $comp->id }}]" value="{{ $code }}"
                                       {{ $currentLevel === $code ? 'checked' : '' }} class="peer sr-only">
                                <span class="px-2.5 py-1 text-[10px] font-black rounded-lg border transition peer-checked:bg-{{ $meta[2] }}-600 peer-checked:text-white peer-checked:border-{{ $meta[2] }}-600 bg-white text-slate-600 border-slate-200 hover:bg-slate-100">
                                    {{ $code }}
                                </span>
                            </label>
                            @endforeach
                        </div>
                    </div>

                    <input type="text" name="remarks[{{ $comp->id }}]" maxlength="2000"
                           value="{{ $observation?->remark }}"
                           placeholder="What you observed, in your own words — printed on the progress card"
                           class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 focus:ring-2 focus:ring-violet-500">

                    @if($observation?->observed_on)
                    <p class="text-[10px] text-slate-400">
                        Last recorded {{ $observation->observed_on->format('d M Y') }}@if($observation->observer) by {{ $observation->observer->name }}@endif
                    </p>
                    @endif
                </div>
                @empty
                <div class="p-10 text-center">
                    <div class="w-14 h-14 rounded-2xl bg-violet-50 text-violet-500 flex items-center justify-center text-xl mx-auto mb-3">
                        <i class="fa-solid fa-lightbulb"></i>
                    </div>
                    <h3 class="font-bold text-slate-800 text-sm">No active core competencies</h3>
                    <p class="text-xs text-slate-400 max-w-md mx-auto mt-1 mb-4">
                        Define the competencies your school observes before recording them against a student.
                    </p>
                    <a href="{{ route('cbc.competencies') }}" class="px-4 py-2 bg-violet-600 hover:bg-violet-700 text-white rounded-xl text-xs font-bold shadow-xs inline-block">
                        Core Competencies
                    </a>
                </div>
                @endforelse
            </div>

            @if($competencies->isNotEmpty())
            <div class="p-4 bg-slate-50 border-t border-slate-100 flex items-center justify-between">
                <span class="text-[11px] text-slate-500">A competency left on &mdash; records no observation, and clears any previously recorded one.</span>
                <button type="submit" class="px-5 py-2.5 bg-violet-600 hover:bg-violet-700 text-white rounded-xl text-xs font-bold transition flex items-center space-x-2 shadow-xs">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Save Observations</span>
                </button>
            </div>
            @endif
        </div>
    </form>

    <!-- Holistic summary -->
    <form action="{{ route('cbc.reports.summary', $student->id) }}" method="POST">
        @csrf
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-100">
                <h2 class="font-bold text-slate-800 text-sm flex items-center space-x-2">
                    <i class="fa-solid fa-pen-nib text-indigo-600"></i>
                    <span>Class Teacher's Holistic Summary</span>
                </h2>
                <p class="text-[11px] text-slate-400 mt-0.5">
                    For {{ $academicYear }}. Printed at the foot of the progress card above the signatures; left blank there if you write nothing.
                </p>
            </div>

            <div class="p-5 space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Summary</label>
                    <textarea name="summary" rows="4" maxlength="5000"
                              placeholder="How this student has progressed over the year, in your own words."
                              class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 focus:ring-2 focus:ring-indigo-500">{{ $reportSummary?->summary }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Recommendations</label>
                    <textarea name="recommendations" rows="3" maxlength="5000"
                              placeholder="What you recommend next: areas to work on, opportunities to pursue."
                              class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 focus:ring-2 focus:ring-indigo-500">{{ $reportSummary?->recommendations }}</textarea>
                </div>
            </div>

            <div class="p-4 bg-slate-50 border-t border-slate-100 flex items-center justify-between">
                <span class="text-[11px] text-slate-500">
                    @if($reportSummary?->author)
                        Last written by {{ $reportSummary->author->name }}{{ $reportSummary->updated_at ? ' on ' . $reportSummary->updated_at->format('d M Y') : '' }}.
                    @else
                        Not written yet.
                    @endif
                </span>
                <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition flex items-center space-x-2 shadow-xs">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Save Summary</span>
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
