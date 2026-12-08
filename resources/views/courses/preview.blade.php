@extends('layouts.app')

@section('title', ($currentLesson ? $currentLesson->title . ' · ' : '') . $course->title . ' - Learner Player')

@section('content')
<link rel="stylesheet" href="{{ asset('css/courses.css') }}">

<div class="px-4 py-3 space-y-4">
    <!-- Learner Preview Mode Notice Bar -->
    <div class="rounded-2xl bg-amber-50 border border-amber-200 px-5 py-3 flex flex-wrap items-center justify-between gap-3 text-xs text-amber-900">
        <div class="flex items-center gap-2.5">
            <span class="w-7 h-7 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-eye"></i>
            </span>
            <div>
                <strong class="font-black">Learner Preview Mode.</strong>
                <span class="opacity-85">This is the exact experience learners see. Actions here do not affect live grading.</span>
            </div>
        </div>
        <a href="{{ route('courses.edit', ['id' => $course->id, 'tab' => 'curriculum']) }}"
           class="px-3.5 py-1.5 rounded-xl bg-white border border-amber-300 hover:bg-amber-100/60 font-bold text-amber-900 transition inline-flex items-center gap-1.5">
            <i class="fa-solid fa-arrow-left"></i> Back to Studio
        </a>
    </div>

    <!-- Split Studio Player Shell -->
    <div id="coPlayer" class="grid grid-cols-1 lg:grid-cols-12 rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden min-h-[72vh]">
        <!-- Sidebar Curriculum Outline -->
        <aside class="lg:col-span-4 xl:col-span-3 bg-slate-50 border-b lg:border-b-0 lg:border-r border-slate-200 flex flex-col max-h-[420px] lg:max-h-[82vh]">
            <div class="p-4 bg-white border-b border-slate-200">
                <a href="{{ route('courses.edit', ['id' => $course->id, 'tab' => 'curriculum']) }}"
                   class="text-[11px] font-bold text-slate-400 hover:text-indigo-600 inline-flex items-center gap-1.5 mb-1.5">
                    <i class="fa-solid fa-arrow-left"></i> Course Outline
                </a>
                <h2 class="text-sm font-black text-slate-900 leading-snug">{{ $course->title }}</h2>
                <div class="text-[11px] text-slate-500 mt-1 flex items-center gap-1.5">
                    <i class="fa-solid fa-layer-group text-indigo-500"></i>
                    <span>{{ $course->category_name ?? 'General' }} · {{ ucfirst(str_replace('_', ' ', (string) $course->level)) }}</span>
                </div>
            </div>

            <div class="overflow-y-auto flex-1 py-2">
                @forelse($course->sections as $sec)
                    <div class="px-4 py-2 text-[10px] font-black uppercase tracking-wider text-slate-500 bg-slate-100/80 border-y border-slate-200/70 mt-1 first:mt-0">
                        {{ $sec->title }}
                    </div>
                    <div class="divide-y divide-slate-100">
                        @foreach($sec->lessons as $les)
                            @php $isCurrent = $currentLesson && $currentLesson->id == $les->id; @endphp
                            <a href="{{ route('courses.preview', [$course->id, $les->id]) }}"
                               class="flex items-start gap-3 px-4 py-3 text-xs transition border-l-3 {{ $isCurrent ? 'bg-indigo-50/90 border-indigo-600 text-indigo-950 font-bold' : 'border-transparent text-slate-700 hover:bg-slate-100/80' }}">
                                <span class="w-5 h-5 rounded-full flex items-center justify-center shrink-0 mt-0.5 text-[10px] {{ $les->is_preview ? 'bg-emerald-500 text-white' : 'border-2 border-slate-300 bg-white' }}">
                                    @if($les->is_preview)
                                        <i class="fa-solid fa-check"></i>
                                    @endif
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="truncate">{{ $les->title }}</div>
                                    <div class="text-[10px] text-slate-400 font-medium mt-0.5 flex items-center gap-1.5">
                                        @if($les->type === 'video')
                                            <i class="fa-solid fa-circle-play text-indigo-500"></i> Video · {{ $les->duration_minutes }}m
                                        @elseif($les->type === 'pdf')
                                            <i class="fa-solid fa-file-pdf text-rose-500"></i> PDF Document
                                        @elseif($les->type === 'quiz')
                                            <i class="fa-solid fa-circle-question text-blue-500"></i> Quiz ({{ $les->quizzes->count() }} Qs)
                                        @elseif($les->type === 'assignment')
                                            <i class="fa-solid fa-list-check text-amber-500"></i> Assignment
                                        @elseif($les->type === 'live')
                                            <i class="fa-solid fa-tower-broadcast text-emerald-500"></i> Live Session
                                        @else
                                            <i class="fa-solid fa-file-lines text-slate-400"></i> Notes · {{ $les->duration_minutes }}m
                                        @endif
                                    </div>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @empty
                    <div class="p-5 text-center text-xs text-slate-400">No sections created yet.</div>
                @endforelse
            </div>
        </aside>

        <!-- Main Learning Stage -->
        <section class="lg:col-span-8 xl:col-span-9 flex flex-col bg-white min-w-0">
            @if($currentLesson)
                <!-- Stage Header Bar -->
                <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 class="text-base font-black text-slate-900">{{ $currentLesson->title }}</h1>
                        <div class="text-xs text-slate-500 mt-0.5 flex items-center gap-2">
                            @if($currentLesson->type === 'video')
                                <span><i class="fa-solid fa-video text-indigo-500 mr-1"></i> Video Lesson</span>
                            @elseif($currentLesson->type === 'pdf')
                                <span><i class="fa-solid fa-file-pdf text-rose-500 mr-1"></i> PDF Document</span>
                            @elseif($currentLesson->type === 'quiz')
                                <span><i class="fa-solid fa-circle-question text-blue-500 mr-1"></i> Check-in Quiz</span>
                            @elseif($currentLesson->type === 'assignment')
                                <span><i class="fa-solid fa-list-check text-amber-500 mr-1"></i> Assignment Hand-in</span>
                            @else
                                <span><i class="fa-solid fa-file-lines text-slate-500 mr-1"></i> Notes &amp; Reference</span>
                            @endif
                            <span>·</span>
                            <span>{{ $currentLesson->duration_minutes }} min</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <span id="coLessonPill" class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold inline-flex items-center gap-1.5">
                            <i class="fa-solid fa-circle-check"></i> Ready
                        </span>
                        <button type="button" onclick="toggleFullScreen()" title="Fullscreen"
                                class="w-8 h-8 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 flex items-center justify-center cursor-pointer">
                            <i class="fa-solid fa-expand text-xs"></i>
                        </button>
                    </div>
                </div>

                <!-- Stage Body -->
                <div class="flex-1 p-6 lg:p-8 overflow-y-auto space-y-6">
                    @if($currentLesson->type === 'video')
                        <div class="aspect-video w-full rounded-2xl overflow-hidden bg-slate-950 shadow-lg border border-slate-800">
                            @if($currentLesson->video_url && Str::contains($currentLesson->video_url, ['youtube', 'youtu.be']))
                                @php
                                    $vId = '';
                                    if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $currentLesson->video_url, $m)) {
                                        $vId = $m[1];
                                    }
                                @endphp
                                <iframe class="w-full h-full" src="https://www.youtube.com/embed/{{ $vId }}?rel=0" allowfullscreen></iframe>
                            @else
                                <div class="w-full h-full flex flex-col items-center justify-center text-white p-8 text-center">
                                    <div class="w-16 h-16 rounded-full bg-indigo-600/30 border border-indigo-400/50 flex items-center justify-center mb-3 text-2xl text-indigo-300">
                                        <i class="fa-solid fa-play"></i>
                                    </div>
                                    <h3 class="text-base font-bold">{{ $currentLesson->title }}</h3>
                                    <p class="text-xs text-slate-400 mt-1 max-w-md">
                                        Playback progress is tracked honestly — learners must watch 90% of video duration to unlock completion.
                                    </p>
                                </div>
                            @endif
                        </div>

                        @if($currentLesson->content)
                            <div class="max-w-3xl bg-slate-50 rounded-2xl border border-slate-100 p-5">
                                <div class="text-xs font-black uppercase tracking-wider text-slate-500 mb-2">Lesson Notes</div>
                                <div class="text-sm text-slate-700 leading-relaxed">{!! nl2br(e($currentLesson->content)) !!}</div>
                            </div>
                        @endif
                    @elseif($currentLesson->type === 'pdf')
                        <div class="max-w-2xl mx-auto text-center p-8 bg-slate-50 rounded-2xl border border-slate-200 space-y-3">
                            <div class="w-16 h-16 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center mx-auto text-2xl">
                                <i class="fa-solid fa-file-pdf"></i>
                            </div>
                            <h3 class="text-base font-black text-slate-900">{{ $currentLesson->title }}</h3>
                            <p class="text-xs text-slate-500">Document reader preview mode.</p>
                            @if($currentLesson->pdf_url)
                                <a href="{{ $currentLesson->pdf_url }}" target="_blank"
                                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition">
                                    <i class="fa-solid fa-arrow-up-right-from-square"></i> Open PDF Document
                                </a>
                            @endif
                        </div>
                        @if($currentLesson->content)
                            <div class="max-w-3xl mx-auto text-sm text-slate-700 leading-relaxed">{!! nl2br(e($currentLesson->content)) !!}</div>
                        @endif
                    @elseif($currentLesson->type === 'quiz')
                        <div class="max-w-3xl mx-auto bg-slate-50 rounded-2xl border border-slate-200 p-6 space-y-5">
                            <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-slate-200">
                                <div>
                                    <h2 class="text-base font-black text-slate-900">Check-in Assessment</h2>
                                    <p class="text-xs text-slate-500">Learners must pass this assessment to continue.</p>
                                </div>
                                <span class="px-3 py-1 rounded-full bg-indigo-600 text-white text-xs font-bold">
                                    Pass Score: {{ $currentLesson->pass_score }} / {{ $currentLesson->max_score }}
                                </span>
                            </div>

                            @forelse($currentLesson->quizzes as $qIndex => $quiz)
                                <div class="bg-white rounded-xl border border-slate-200 p-4 space-y-3">
                                    <div class="text-sm font-bold text-slate-900">{{ $qIndex + 1 }}. {{ $quiz->question }}</div>
                                    @if($quiz->options)
                                        <div class="space-y-2">
                                            @foreach($quiz->options as $optKey => $optVal)
                                                <label class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/40 cursor-pointer text-xs font-medium text-slate-700 transition">
                                                    <input type="radio" id="opt_{{ $quiz->id }}_{{ $optKey }}" name="quiz_{{ $quiz->id }}" class="text-indigo-600">
                                                    <span>{{ $optVal }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <div class="text-xs text-slate-400 text-center py-4">No quiz questions configured for this lesson yet.</div>
                            @endforelse
                        </div>
                    @elseif($currentLesson->type === 'assignment')
                        <div class="max-w-3xl mx-auto bg-slate-50 rounded-2xl border border-slate-200 p-6 space-y-4">
                            <div class="flex items-center gap-2 text-sm font-black text-slate-900">
                                <i class="fa-solid fa-list-check text-amber-500"></i>
                                <span>Assignment Prompt</span>
                            </div>
                            <div class="p-4 bg-white rounded-xl border border-slate-200 text-xs text-slate-700 leading-relaxed">
                                {{ $currentLesson->assignment_prompt ?: 'Submit your completed project file or explanation below.' }}
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1.5">Learner Submission Box (Preview)</label>
                                <textarea rows="5" placeholder="Enter your response, code snippet, or explanation here..."
                                          class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-white focus:border-indigo-500 focus:outline-none"></textarea>
                            </div>
                            <button type="button"
                                    class="px-4 py-2 rounded-xl text-xs font-bold text-white inline-flex items-center gap-1.5"
                                    style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%);">
                                <i class="fa-solid fa-paper-plane"></i> Submit for Teacher Marking
                            </button>
                        </div>
                    @else
                        <article class="max-w-3xl mx-auto text-sm text-slate-700 leading-relaxed bg-white">
                            {!! $currentLesson->content ? nl2br(e($currentLesson->content)) : '<p class="text-slate-400">Lesson notes will appear here once written.</p>' !!}
                        </article>
                    @endif
                </div>

                <!-- Sticky Player Navigation Footer -->
                <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-3">
                    <div>
                        @if($prevLesson)
                            <a href="{{ route('courses.preview', [$course->id, $prevLesson->id]) }}"
                               class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-100 text-xs font-bold text-slate-700 transition inline-flex items-center gap-1.5">
                                <i class="fa-solid fa-chevron-left"></i> Previous
                            </a>
                        @endif
                    </div>

                    <div class="hidden sm:flex items-center gap-1.5 text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-1 rounded-full">
                        <i class="fa-solid fa-check"></i> Verified Lesson Content
                    </div>

                    <div>
                        @if($nextLesson)
                            <a href="{{ route('courses.preview', [$course->id, $nextLesson->id]) }}"
                               class="px-4 py-2 rounded-xl text-xs font-bold text-white transition inline-flex items-center gap-1.5"
                               style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%);">
                                Next Lesson <i class="fa-solid fa-chevron-right"></i>
                            </a>
                        @else
                            <a href="{{ route('courses.edit', ['id' => $course->id, 'tab' => 'learners']) }}"
                               class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 transition inline-flex items-center gap-1.5">
                                <i class="fa-solid fa-check-double"></i> Complete Preview
                            </a>
                        @endif
                    </div>
                </div>
            @else
                <div class="flex-1 flex flex-col items-center justify-center p-12 text-center">
                    <div class="w-16 h-16 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mb-3 text-2xl">
                        <i class="fa-solid fa-chalkboard"></i>
                    </div>
                    <h2 class="text-base font-black text-slate-800">No lessons added to this course yet</h2>
                    <p class="text-xs text-slate-500 mt-1 max-w-sm">Head to the Curriculum tab in Course Studio to add videos, notes, PDFs, or quizzes.</p>
                    <a href="{{ route('courses.edit', ['id' => $course->id, 'tab' => 'curriculum']) }}"
                       class="mt-4 px-5 py-2.5 rounded-xl text-xs font-bold text-white transition"
                       style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%);">
                        Add Lessons Now
                    </a>
                </div>
            @endif
        </section>
    </div>
</div>

<script>
function toggleFullScreen() {
    var el = document.getElementById('coPlayer');
    if (!document.fullscreenElement) {
        el.requestFullscreen().catch(function(err) {
            alert('Error attempting to enable full-screen mode: ' + err.message);
        });
    } else {
        document.exitFullscreen();
    }
}
</script>
@endsection
