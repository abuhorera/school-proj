@extends('layouts.app')

@section('title', 'My Learning Portal - Online Courses & LMS')

@section('content')
<link rel="stylesheet" href="{{ asset('css/courses.css') }}">

<div class="px-4 py-3 space-y-6">
    @include('courses._header', [
        'title' => 'My Learning Portal',
        'subtitle' => 'Resume active courses, track lesson progress, and earn official campus certificates.',
        'activeTab' => 'learn'
    ])

    <!-- Student & Staff Learning Hero Banner -->
    <div class="rounded-2xl p-6 sm:p-8 text-white shadow-lg relative overflow-hidden"
         style="background: linear-gradient(135deg, #312e81 0%, #4338ca 45%, #2563eb 100%);">
        <div class="absolute -right-12 -top-12 w-48 h-48 rounded-full bg-white/10 pointer-events-none"></div>
        <div class="relative flex flex-col md:flex-row md:items-center justify-between gap-5">
            <div>
                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/15 border border-white/20 text-[10px] font-bold uppercase tracking-wider text-indigo-100 mb-2">
                    <i class="fa-solid fa-sparkles text-amber-300"></i> Self-Paced Learning Hub
                </div>
                <h2 class="text-xl sm:text-2xl font-black tracking-tight">Welcome back to My Learning</h2>
                <p class="text-xs sm:text-sm text-indigo-100 mt-1 max-w-xl">
                    Pick up right where you left off, complete quizzes &amp; practical hand-ins, and unlock official course certificates.
                </p>
            </div>

            <div class="flex items-center gap-3 shrink-0">
                <div class="px-4 py-3 rounded-2xl bg-white text-slate-900 shadow-sm text-center min-w-[96px]">
                    <div class="text-2xl font-black text-indigo-600 leading-none">{{ $enrolments->count() }}</div>
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mt-1">My Courses</div>
                </div>
                <div class="px-4 py-3 rounded-2xl bg-white text-slate-900 shadow-sm text-center min-w-[96px]">
                    <div class="text-2xl font-black text-emerald-600 leading-none">{{ $enrolments->where('status', 'completed')->count() }}</div>
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mt-1">Completed</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Continue Learning Grid -->
    <section class="space-y-4">
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-sm font-black text-slate-900 flex items-center gap-2">
                <span class="w-7 h-7 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs">
                    <i class="fa-solid fa-play"></i>
                </span>
                <span>Continue Learning</span>
            </h2>
            <span class="text-xs font-semibold text-slate-400">{{ $enrolments->count() }} enrolled {{ Str::plural('course', $enrolments->count()) }}</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse($enrolments as $e)
                @php
                    $pct = min(100, max(0, (int) round((float) $e->progress_pct)));
                    $totalLessons = $e->total_lessons_count ?: ($e->course ? $e->course->lessons->count() : 0);
                    $statusCls = match($e->status) {
                        'completed' => 'bg-emerald-500 text-white',
                        'overdue', 'at_risk' => 'bg-rose-500 text-white',
                        'behind' => 'bg-amber-500 text-white',
                        default => 'bg-indigo-600 text-white',
                    };
                @endphp
                <div class="bg-white rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex flex-col overflow-hidden group">
                    <div class="h-36 relative overflow-hidden flex items-center justify-center"
                         style="background: linear-gradient(135deg, #1e293b 0%, #334155 100%);">
                        @if($e->course && $e->course->cover_image)
                            <img src="{{ asset($e->course->cover_image) }}" alt="{{ $e->course->title }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                        @else
                            <i class="fa-solid fa-graduation-cap text-4xl text-white/30"></i>
                        @endif
                        <span class="absolute top-3 right-3 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider shadow-xs {{ $statusCls }}">
                            {{ str_replace('_', ' ', (string) $e->status) }}
                        </span>
                    </div>

                    <div class="p-5 flex-1 flex flex-col">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-indigo-600 mb-1">
                            {{ $e->course->category_name ?? 'General' }} · {{ ucfirst(str_replace('_', ' ', (string) ($e->course->level ?? 'all levels'))) }}
                        </div>
                        <h3 class="text-sm font-black text-slate-900 leading-snug mb-1.5">
                            <a href="{{ route('courses.preview', $e->course_id) }}" class="hover:text-indigo-600 transition">
                                {{ $e->course->title ?? 'Course' }}
                            </a>
                        </h3>
                        <p class="text-xs text-slate-500 leading-relaxed flex-1 mb-4">
                            {{ Str::limit($e->course->subtitle ?? 'Step-by-step curriculum with interactive quizzes and assignments.', 85) }}
                        </p>

                        <!-- Progress bar -->
                        <div class="mb-4">
                            <div class="flex items-center justify-between text-[11px] mb-1.5">
                                <span class="font-semibold text-slate-500">Progress</span>
                                <span class="font-black text-slate-800">{{ $pct }}%</span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                                <div class="{{ $e->status === 'completed' ? 'bg-emerald-500' : 'bg-indigo-600' }} h-2 rounded-full transition-all" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                            <span class="text-[11px] font-semibold text-slate-500">
                                <i class="fa-solid fa-book-open text-slate-400 mr-1"></i>
                                {{ $e->completed_lessons_count }}/{{ $totalLessons }} lessons
                            </span>
                            <a href="{{ route('courses.preview', $e->course_id) }}"
                               class="px-3.5 py-1.5 rounded-xl text-xs font-bold text-white transition inline-flex items-center gap-1.5 hover:brightness-110"
                               style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%);">
                                <span>Resume</span>
                                <i class="fa-solid fa-chevron-right text-[10px]"></i>
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="md:col-span-2 lg:col-span-3 bg-white rounded-2xl border border-slate-100 shadow-xs p-10 text-center">
                    <div class="w-14 h-14 rounded-2xl bg-indigo-50 text-indigo-500 flex items-center justify-center mx-auto mb-3 text-xl">
                        <i class="fa-solid fa-book-open-reader"></i>
                    </div>
                    <h3 class="text-sm font-black text-slate-800">You haven't enrolled in any courses yet</h3>
                    <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">Browse the school course catalog below to begin learning at your own pace.</p>
                </div>
            @endforelse
        </div>
    </section>

    <!-- Explore Course Catalog -->
    <section class="space-y-4">
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-sm font-black text-slate-900 flex items-center gap-2">
                <span class="w-7 h-7 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center text-xs">
                    <i class="fa-solid fa-compass"></i>
                </span>
                <span>Explore Course Catalog</span>
            </h2>
            <a href="{{ route('courses.index') }}" class="text-xs font-bold text-indigo-600 hover:underline">
                View All Courses &rarr;
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse($catalog as $c)
                <div class="bg-white rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex flex-col overflow-hidden group">
                    <div class="h-36 relative overflow-hidden flex items-center justify-center"
                         style="background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%);">
                        @if($c->cover_image)
                            <img src="{{ asset($c->cover_image) }}" alt="{{ $c->title }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                        @else
                            <i class="fa-solid fa-chalkboard-user text-4xl text-white/30"></i>
                        @endif
                        <span class="absolute bottom-3 right-3 px-2.5 py-0.5 rounded-full text-[11px] font-black shadow-xs {{ $c->pricing_type === 'paid' ? 'bg-emerald-500 text-white' : 'bg-white/90 text-slate-800' }}">
                            {{ $c->pricing_type === 'paid' ? '₹' . number_format($c->price, 2) : 'Free' }}
                        </span>
                    </div>

                    <div class="p-5 flex-1 flex flex-col">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">
                            {{ $c->category_name ?? 'General' }} · {{ ucfirst(str_replace('_', ' ', (string) $c->level)) }}
                        </div>
                        <h3 class="text-sm font-black text-slate-900 leading-snug mb-1.5">{{ $c->title }}</h3>
                        <p class="text-xs text-slate-500 leading-relaxed flex-1 mb-4">
                            {{ Str::limit($c->subtitle ?? strip_tags((string) $c->description), 85) }}
                        </p>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                            <span class="text-[11px] font-semibold text-slate-500 truncate">
                                <i class="fa-solid fa-user-tie text-slate-400 mr-1"></i> {{ $c->lead_instructor_name ?? 'Instructor' }}
                            </span>
                            <a href="{{ route('courses.preview', $c->id) }}"
                               class="px-3.5 py-1.5 rounded-xl border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-xs font-bold text-indigo-700 transition shrink-0">
                                View Course
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="md:col-span-2 lg:col-span-3 bg-white rounded-2xl border border-slate-100 p-8 text-center text-xs text-slate-400">
                    No published courses available in the catalog yet.
                </div>
            @endforelse
        </div>
    </section>
</div>
@endsection
