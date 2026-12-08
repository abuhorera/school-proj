@extends('layouts.app')

@section('title', $course->title . ' - Course Studio')

@section('content')
<link rel="stylesheet" href="{{ asset('css/courses.css') }}">

<div class="px-4 py-3 space-y-5">
    @php
        $pubBtnClass = $course->status === 'published'
            ? 'text-amber-700 bg-amber-50 border border-amber-200 hover:bg-amber-100'
            : 'text-white bg-emerald-600 hover:bg-emerald-700';
        $pubLabel = $course->status === 'published' ? 'Unpublish' : 'Publish Course';
        $studioActions = '
            <a href="' . route('courses.index') . '" class="px-3 py-2 rounded-xl text-xs font-bold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition inline-flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-left"></i> All Courses
            </a>
            <a href="' . route('courses.preview', $course->id) . '" target="_blank" class="px-3 py-2 rounded-xl text-xs font-bold text-indigo-700 bg-indigo-50 border border-indigo-200 hover:bg-indigo-100 transition inline-flex items-center gap-1.5">
                <i class="fa-solid fa-play"></i> Preview
            </a>
            <form action="' . route('courses.publish', $course->id) . '" method="POST" class="inline">
                ' . csrf_field() . '
                <button type="submit" class="px-3.5 py-2 rounded-xl text-xs font-bold ' . $pubBtnClass . ' transition cursor-pointer">
                    ' . $pubLabel . '
                </button>
            </form>
            <form action="' . route('courses.duplicate', $course->id) . '" method="POST" class="inline">
                ' . csrf_field() . '
                <button type="submit" class="px-3 py-2 rounded-xl text-xs font-bold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition cursor-pointer" title="Duplicate course">
                    <i class="fa-solid fa-copy"></i>
                </button>
            </form>
            <form action="' . route('courses.archive', $course->id) . '" method="POST" class="inline">
                ' . csrf_field() . '
                <button type="submit" class="px-3 py-2 rounded-xl text-xs font-bold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition cursor-pointer" title="Archive course">
                    <i class="fa-solid fa-box-archive"></i>
                </button>
            </form>
            <form action="' . route('courses.destroy', $course->id) . '" method="POST" class="inline" onsubmit="return confirm(\'Delete this course permanently?\')">
                ' . csrf_field() . method_field('DELETE') . '
                <button type="submit" class="px-3 py-2 rounded-xl text-xs font-bold text-rose-600 bg-white border border-slate-200 hover:bg-rose-50 transition cursor-pointer" title="Delete course">
                    <i class="fa-solid fa-trash"></i>
                </button>
            </form>';
    @endphp

    @include('courses._header', [
        'title' => $course->title,
        'subtitle' => $course->subtitle ?? 'Course Studio — organize lessons, audience rules, and learners.',
        'actions' => $studioActions
    ])

    <!-- Course Studio Stats Strip -->
    <div class="bg-white px-5 py-3 rounded-2xl border border-slate-100 shadow-xs flex flex-wrap items-center justify-between gap-4 text-xs">
        <div class="flex flex-wrap items-center gap-5 text-slate-600 font-medium">
            <div><strong class="text-slate-900 font-black">{{ $course->sections->count() }}</strong> sections</div>
            <span class="text-slate-300">·</span>
            <div><strong class="text-slate-900 font-black">{{ $course->lessons->count() }}</strong> lessons</div>
            <span class="text-slate-300">·</span>
            <div><strong class="text-slate-900 font-black">{{ $course->enrolments->count() }}</strong> enrolled learners</div>
            <span class="text-slate-300">·</span>
            <div>Price: <strong class="text-emerald-700 font-black">{{ $course->formatted_price }}</strong></div>
        </div>
        <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider border {{ $course->status === 'published' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($course->status === 'archived' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-slate-100 text-slate-700 border-slate-200') }}">
            {{ ucfirst($course->status) }}
        </span>
    </div>

    <!-- 6 Studio Tabs -->
    <div class="flex items-center gap-1 overflow-x-auto border-b border-slate-200 text-xs font-bold text-slate-600">
        <a href="{{ route('courses.edit', ['id' => $course->id, 'tab' => 'details']) }}"
           class="py-2.5 px-4 border-b-2 transition whitespace-nowrap {{ $tab === 'details' ? 'border-indigo-600 text-indigo-700 bg-indigo-50/40 rounded-t-lg' : 'border-transparent hover:text-slate-900' }}">
            <i class="fa-solid fa-pen-nib mr-1.5"></i> Details
        </a>
        <a href="{{ route('courses.edit', ['id' => $course->id, 'tab' => 'curriculum']) }}"
           class="py-2.5 px-4 border-b-2 transition whitespace-nowrap {{ $tab === 'curriculum' ? 'border-indigo-600 text-indigo-700 bg-indigo-50/40 rounded-t-lg' : 'border-transparent hover:text-slate-900' }}">
            <i class="fa-solid fa-list-ol mr-1.5"></i> Curriculum
        </a>
        <a href="{{ route('courses.edit', ['id' => $course->id, 'tab' => 'pricing']) }}"
           class="py-2.5 px-4 border-b-2 transition whitespace-nowrap {{ $tab === 'pricing' ? 'border-indigo-600 text-indigo-700 bg-indigo-50/40 rounded-t-lg' : 'border-transparent hover:text-slate-900' }}">
            <i class="fa-solid fa-indian-rupee-sign mr-1.5"></i> Pricing &amp; Access
        </a>
        <a href="{{ route('courses.edit', ['id' => $course->id, 'tab' => 'learners']) }}"
           class="py-2.5 px-4 border-b-2 transition whitespace-nowrap {{ $tab === 'learners' ? 'border-indigo-600 text-indigo-700 bg-indigo-50/40 rounded-t-lg' : 'border-transparent hover:text-slate-900' }}">
            <i class="fa-solid fa-users mr-1.5"></i> Learners ({{ $course->enrolments->count() }})
        </a>
        <a href="{{ route('courses.edit', ['id' => $course->id, 'tab' => 'engagement']) }}"
           class="py-2.5 px-4 border-b-2 transition whitespace-nowrap {{ $tab === 'engagement' ? 'border-indigo-600 text-indigo-700 bg-indigo-50/40 rounded-t-lg' : 'border-transparent hover:text-slate-900' }}">
            <i class="fa-solid fa-comments mr-1.5"></i> Engagement
        </a>
        <a href="{{ route('courses.edit', ['id' => $course->id, 'tab' => 'settings']) }}"
           class="py-2.5 px-4 border-b-2 transition whitespace-nowrap {{ $tab === 'settings' ? 'border-indigo-600 text-indigo-700 bg-indigo-50/40 rounded-t-lg' : 'border-transparent hover:text-slate-900' }}">
            <i class="fa-solid fa-sliders mr-1.5"></i> Audience &amp; Settings
        </a>
    </div>

    <!-- TAB 1: DETAILS -->
    @if($tab === 'details')
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-6 max-w-4xl">
            <form action="{{ route('courses.update', $course->id) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')
                <input type="hidden" name="_tab" value="details">

                <div class="space-y-4">
                    <h2 class="text-xs font-black text-slate-800 uppercase tracking-wider">About the Course</h2>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Title <span class="text-rose-500">*</span></label>
                        <input type="text" name="title" value="{{ old('title', $course->title) }}" required
                               class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">One-line Summary</label>
                        <input type="text" name="subtitle" value="{{ old('subtitle', $course->subtitle) }}"
                               class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Description (HTML / Rich text)</label>
                        <textarea name="description" rows="4"
                                  class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none font-mono">{{ old('description', $course->description) }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">What you'll learn (one per line)</label>
                            <textarea name="what_you_will_learn" rows="4" placeholder="Store and print values&#10;Repeat work with loops"
                                      class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">{{ old('what_you_will_learn', $course->what_you_will_learn) }}</textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Before you start (one per line)</label>
                            <textarea name="prerequisites" rows="4" placeholder="A phone, tablet or computer&#10;Curiosity"
                                      class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">{{ old('prerequisites', $course->prerequisites) }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="space-y-4 pt-5 border-t border-slate-100">
                    <h2 class="text-xs font-black text-slate-800 uppercase tracking-wider">Cover &amp; Promo</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Cover Image URL</label>
                            <input type="text" name="cover_image" value="{{ old('cover_image', $course->cover_image) }}" placeholder="/images/course-cover.png"
                                   class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Promo Video Link (optional)</label>
                            <input type="text" name="promo_video_url" value="{{ old('promo_video_url', $course->promo_video_url) }}" placeholder="https://youtube.com/watch?v=..."
                                   class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                        </div>
                    </div>
                </div>

                <div class="space-y-4 pt-5 border-t border-slate-100">
                    <h2 class="text-xs font-black text-slate-800 uppercase tracking-wider">Catalogue &amp; Instructors</h2>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Category</label>
                            <select name="category_id" class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                                <option value="">None</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ $course->category_id == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Level</label>
                            <select name="level" class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                                <option value="beginner" {{ $course->level == 'beginner' ? 'selected' : '' }}>Beginner</option>
                                <option value="intermediate" {{ $course->level == 'intermediate' ? 'selected' : '' }}>Intermediate</option>
                                <option value="advanced" {{ $course->level == 'advanced' ? 'selected' : '' }}>Advanced</option>
                                <option value="all_levels" {{ $course->level == 'all_levels' ? 'selected' : '' }}>All levels</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">Language</label>
                            <input type="text" name="language" value="{{ old('language', $course->language ?? 'English') }}"
                                   class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Lead Instructor</label>
                        <select name="lead_instructor_id" class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                            @foreach($allStaff as $st)
                                <option value="{{ $st->id }}" {{ $course->lead_instructor_id == $st->id ? 'selected' : '' }}>
                                    {{ $st->first_name }} {{ $st->last_name }} · {{ $st->designation ?? 'Staff' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-end">
                    <button type="submit"
                            class="px-5 py-2.5 rounded-xl text-xs font-bold text-white transition cursor-pointer hover:brightness-110"
                            style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%); box-shadow: 0 4px 12px -2px rgba(79, 70, 229, 0.35);">
                        <i class="fa-solid fa-check mr-1.5"></i> Save Details
                    </button>
                </div>
            </form>
        </div>

    <!-- TAB 2: CURRICULUM -->
    @elseif($tab === 'curriculum')
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-8 space-y-4">
                @forelse($course->sections as $sec)
                    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden" data-drip>
                        <div class="px-5 py-3.5 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-black text-sm text-slate-800">{{ $sec->title }}</span>
                                <span class="text-[11px] font-semibold text-slate-400">· {{ $sec->lessons->count() }} lessons</span>
                                @if($sec->drip_mode === 'days')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        Opens +{{ $sec->drip_days }}d after enrolment
                                    </span>
                                @elseif($sec->drip_mode === 'date' && $sec->drip_date)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        Opens {{ $sec->drip_date->format('d M Y') }}
                                    </span>
                                @endif
                            </div>
                            <div class="flex items-center gap-1">
                                <button type="button" onclick="document.getElementById('editSec{{ $sec->id }}').classList.toggle('hidden')"
                                        class="w-8 h-8 rounded-lg hover:bg-slate-200/70 text-slate-500 text-xs flex items-center justify-center cursor-pointer" title="Section &amp; Drip Settings">
                                    <i class="fa-solid fa-gear"></i>
                                </button>
                                <form action="{{ route('courses.sections.destroy', $sec->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete this section?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="w-8 h-8 rounded-lg hover:bg-rose-50 text-slate-400 hover:text-rose-600 text-xs flex items-center justify-center cursor-pointer">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>

                        <div id="editSec{{ $sec->id }}" class="hidden p-4 bg-slate-50 border-b border-slate-100 text-xs">
                            <form action="{{ route('courses.sections.update', $sec->id) }}" method="POST" class="space-y-3">
                                @csrf
                                @method('PUT')
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                    <div>
                                        <label class="block font-bold text-slate-700 mb-1">Section Title</label>
                                        <input type="text" name="title" value="{{ $sec->title }}" class="w-full text-xs py-2 px-3 rounded-xl border border-slate-200 bg-white">
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-700 mb-1">Unlock Rule</label>
                                        <select name="drip_mode" data-drip-mode class="w-full text-xs py-2 px-3 rounded-xl border border-slate-200 bg-white">
                                            <option value="immediate" {{ $sec->drip_mode == 'immediate' ? 'selected' : '' }}>Straight away</option>
                                            <option value="days" {{ $sec->drip_mode == 'days' ? 'selected' : '' }}>Days after enrolment</option>
                                            <option value="date" {{ $sec->drip_mode == 'date' ? 'selected' : '' }}>Specific date</option>
                                        </select>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="block font-bold text-slate-700 mb-1">Days</label>
                                            <input type="number" name="drip_days" value="{{ $sec->drip_days }}" placeholder="Days" class="w-full text-xs py-2 px-2.5 rounded-xl border border-slate-200 bg-white">
                                        </div>
                                        <div>
                                            <label class="block font-bold text-slate-700 mb-1">Date</label>
                                            <input type="date" name="drip_date" value="{{ $sec->drip_date ? $sec->drip_date->format('Y-m-d') : '' }}" class="w-full text-xs py-2 px-2 rounded-xl border border-slate-200 bg-white">
                                        </div>
                                    </div>
                                </div>
                                <div class="flex justify-end">
                                    <button type="submit" class="px-4 py-1.5 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 cursor-pointer">Save Section</button>
                                </div>
                            </form>
                        </div>

                        <div class="divide-y divide-slate-100 text-xs">
                            @forelse($sec->lessons as $les)
                                <div class="px-5 py-3.5 flex items-center justify-between hover:bg-slate-50/70 transition">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <span class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                                            <i class="fa-solid {{ $les->type_icon }}"></i>
                                        </span>
                                        <div class="min-w-0">
                                            <a href="{{ route('courses.preview', ['id' => $course->id, 'lessonId' => $les->id]) }}" class="font-bold text-slate-800 hover:text-indigo-600 truncate block">
                                                {{ $les->title }}
                                            </a>
                                            <div class="text-[11px] text-slate-400 mt-0.5 flex flex-wrap items-center gap-2">
                                                <span>{{ $les->type_label }}</span>
                                                <span>·</span>
                                                <span>{{ $les->duration_minutes }} min</span>
                                                @if($les->is_preview)
                                                    <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 font-bold text-[10px]">Free preview</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    <form action="{{ route('courses.lessons.destroy', $les->id) }}" method="POST" onsubmit="return confirm('Delete this lesson?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="w-8 h-8 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center cursor-pointer">
                                            <i class="fa-solid fa-trash text-xs"></i>
                                        </button>
                                    </form>
                                </div>
                            @empty
                                <div class="p-6 text-center text-slate-400 text-xs">No lessons in this section yet.</div>
                            @endforelse
                        </div>

                        <div class="px-5 py-3 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between flex-wrap gap-2 text-xs">
                            <span class="font-bold text-slate-500 text-[11px]">+ Add lesson:</span>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <button type="button" onclick="openAddLessonModal({{ $sec->id }}, 'video')" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:border-indigo-300 hover:text-indigo-700 text-[11px] font-semibold text-slate-700 cursor-pointer transition">Video</button>
                                <button type="button" onclick="openAddLessonModal({{ $sec->id }}, 'article')" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:border-indigo-300 hover:text-indigo-700 text-[11px] font-semibold text-slate-700 cursor-pointer transition">Notes / Article</button>
                                <button type="button" onclick="openAddLessonModal({{ $sec->id }}, 'pdf')" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:border-indigo-300 hover:text-indigo-700 text-[11px] font-semibold text-slate-700 cursor-pointer transition">PDF</button>
                                <button type="button" onclick="openAddLessonModal({{ $sec->id }}, 'audio')" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:border-indigo-300 hover:text-indigo-700 text-[11px] font-semibold text-slate-700 cursor-pointer transition">Audio</button>
                                <button type="button" onclick="openAddLessonModal({{ $sec->id }}, 'quiz')" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:border-indigo-300 hover:text-indigo-700 text-[11px] font-semibold text-slate-700 cursor-pointer transition">Quiz</button>
                                <button type="button" onclick="openAddLessonModal({{ $sec->id }}, 'assignment')" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:border-indigo-300 hover:text-indigo-700 text-[11px] font-semibold text-slate-700 cursor-pointer transition">Assignment</button>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="p-10 bg-white rounded-2xl border border-slate-100 text-center text-slate-400 text-xs">
                        No sections created yet. Add your first section below!
                    </div>
                @endforelse

                <!-- Add a Section Box -->
                <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs">
                    <form action="{{ route('courses.sections.store', $course->id) }}" method="POST" class="flex items-center gap-3">
                        @csrf
                        <input type="text" name="title" required placeholder="Add a new chapter/section (e.g. Module 4: Functions)"
                               class="flex-1 text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                        <button type="submit"
                                class="px-4 py-2.5 rounded-xl text-xs font-bold text-white transition whitespace-nowrap cursor-pointer hover:brightness-110"
                                style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%);">
                            + Add Section
                        </button>
                    </form>
                </div>
            </div>

            <!-- Right 4 Cols: Glance & Tips -->
            <div class="lg:col-span-4 space-y-5">
                <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs">
                    <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider mb-3">Course at a Glance</h3>
                    <div class="space-y-2.5 text-xs">
                        <div class="flex justify-between py-1.5 border-b border-slate-100">
                            <span class="text-slate-500">Sections</span>
                            <span class="font-black text-slate-900">{{ $course->sections->count() }}</span>
                        </div>
                        <div class="flex justify-between py-1.5 border-b border-slate-100">
                            <span class="text-slate-500">Visible Lessons</span>
                            <span class="font-black text-slate-900">{{ $course->lessons->count() }}</span>
                        </div>
                        <div class="flex justify-between py-1.5 border-b border-slate-100">
                            <span class="text-slate-500">Required Lessons</span>
                            <span class="font-black text-slate-900">{{ $course->lessons->where('is_required', 1)->count() }}</span>
                        </div>
                        <div class="flex justify-between py-1.5">
                            <span class="text-slate-500">Estimated Length</span>
                            <span class="font-black text-indigo-700">{{ $course->lessons->sum('duration_minutes') }} min</span>
                        </div>
                    </div>
                </div>

                <div class="bg-indigo-50/70 p-5 rounded-2xl border border-indigo-100 text-xs text-indigo-950 space-y-2.5">
                    <h4 class="font-black text-xs uppercase tracking-wider flex items-center gap-1.5">
                        <i class="fa-solid fa-lightbulb text-amber-500"></i> Authoring Tips
                    </h4>
                    <p class="text-[11px] leading-relaxed text-indigo-900/90"><strong>Required lessons</strong> make up a learner's completion %. Optional items appear as bonus reading.</p>
                    <p class="text-[11px] leading-relaxed text-indigo-900/90"><strong>Videos</strong> complete when learners actually watch 90% — skipping ahead does not trigger completion.</p>
                    <p class="text-[11px] leading-relaxed text-indigo-900/90"><strong>Drip Schedules</strong> can unlock sections N days after enrolment or on a specific calendar date.</p>
                </div>
            </div>
        </div>

        <!-- Modal: Add Lesson -->
        <div id="addLessonModal" onclick="if(event.target===this) closeAddLessonModal()"
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4 hidden">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-lg overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-sm font-black text-slate-800" id="addLessonModalTitle">Add lesson</h3>
                    <button type="button" onclick="closeAddLessonModal()" class="w-8 h-8 rounded-lg hover:bg-slate-200/70 text-slate-500 flex items-center justify-center cursor-pointer">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <form action="{{ route('courses.lessons.store', $course->id) }}" method="POST" class="p-6">
                    @csrf
                    <input type="hidden" name="section_id" id="modalSectionId">
                    <input type="hidden" name="type" id="modalLessonType">

                    <div class="space-y-3.5 text-xs">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Lesson Title <span class="text-rose-500">*</span></label>
                            <input type="text" name="title" required placeholder="e.g. Variables explained"
                                   class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                        </div>

                        <div id="fieldVideo" class="hidden">
                            <label class="block font-bold text-slate-700 mb-1.5">Video URL (YouTube / Vimeo / MP4)</label>
                            <input type="text" name="video_url" placeholder="https://youtube.com/watch?v=..."
                                   class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                        </div>

                        <div id="fieldPdf" class="hidden">
                            <label class="block font-bold text-slate-700 mb-1.5">PDF File URL</label>
                            <input type="text" name="pdf_url" placeholder="/docs/chapter1.pdf"
                                   class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                        </div>

                        <div id="fieldContent">
                            <label class="block font-bold text-slate-700 mb-1.5">Lesson Notes / HTML Content</label>
                            <textarea name="content" rows="4" placeholder="Enter lesson notes..."
                                      class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none font-mono"></textarea>
                        </div>

                        <div id="fieldAssignment" class="hidden">
                            <label class="block font-bold text-slate-700 mb-1.5">Assignment Prompt</label>
                            <textarea name="assignment_prompt" rows="2" placeholder="Describe the task for students..."
                                      class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none"></textarea>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1.5">Duration (min)</label>
                                <input type="number" name="duration_minutes" value="5"
                                       class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                            </div>
                            <div class="pt-6 flex items-center">
                                <label class="inline-flex items-center text-slate-700 font-bold cursor-pointer">
                                    <input type="checkbox" name="is_preview" value="1" class="rounded text-indigo-600 mr-2">
                                    Free preview lesson
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 pt-4 border-t border-slate-100 flex justify-end gap-2">
                        <button type="button" onclick="closeAddLessonModal()" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 cursor-pointer">Cancel</button>
                        <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 cursor-pointer">Save Lesson</button>
                    </div>
                </form>
            </div>
        </div>

        <script>
        function openAddLessonModal(sectionId, type) {
            document.getElementById('modalSectionId').value = sectionId;
            document.getElementById('modalLessonType').value = type;
            document.getElementById('addLessonModalTitle').innerText = 'Add ' + type + ' lesson';
            document.getElementById('fieldVideo').classList.toggle('hidden', type !== 'video');
            document.getElementById('fieldPdf').classList.toggle('hidden', type !== 'pdf');
            document.getElementById('fieldAssignment').classList.toggle('hidden', type !== 'assignment');
            document.getElementById('addLessonModal').classList.remove('hidden');
        }
        function closeAddLessonModal() {
            document.getElementById('addLessonModal').classList.add('hidden');
        }
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeAddLessonModal();
        });
        </script>

    <!-- TAB 3: PRICING & ACCESS -->
    @elseif($tab === 'pricing')
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-6 max-w-2xl space-y-6">
            <form action="{{ route('courses.update', $course->id) }}" method="POST" class="space-y-5">
                @csrf
                @method('PUT')
                <input type="hidden" name="_tab" value="pricing">

                <h2 class="text-xs font-black text-slate-800 uppercase tracking-wider">Pricing &amp; Access Model</h2>
                <div class="space-y-4 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="flex items-start gap-3 p-4 rounded-xl border cursor-pointer transition {{ $course->pricing_type === 'free' ? 'border-indigo-400 bg-indigo-50/40' : 'border-slate-200 hover:bg-slate-50' }}">
                            <input type="radio" name="pricing_type" value="free" {{ $course->pricing_type === 'free' ? 'checked' : '' }} class="mt-0.5 text-indigo-600">
                            <div>
                                <div class="font-bold text-slate-900">Free Access</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">Learners join from My Learning or staff enrol classes directly.</div>
                            </div>
                        </label>
                        <label class="flex items-start gap-3 p-4 rounded-xl border cursor-pointer transition {{ $course->pricing_type === 'paid' ? 'border-emerald-400 bg-emerald-50/40' : 'border-slate-200 hover:bg-slate-50' }}">
                            <input type="radio" name="pricing_type" value="paid" {{ $course->pricing_type === 'paid' ? 'checked' : '' }} class="mt-0.5 text-emerald-600">
                            <div>
                                <div class="font-bold text-slate-900">Paid Course</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">Sold at the school office desk with receipts &amp; coupons.</div>
                            </div>
                        </label>
                    </div>

                    <div class="grid grid-cols-2 gap-4 pt-2">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Course Price (&#8377;)</label>
                            <input type="number" step="0.01" name="price" value="{{ old('price', $course->price) }}"
                                   class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Compare-at Price (&#8377;)</label>
                            <input type="number" step="0.01" name="compare_at_price" value="{{ old('compare_at_price', $course->compare_at_price) }}" placeholder="e.g. 799"
                                   class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Access Duration (days)</label>
                        <input type="number" name="access_days" value="{{ old('access_days', $course->access_days) }}" placeholder="0 = lifetime access"
                               class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                        <span class="text-[11px] text-slate-400 mt-1 block">Leave 0 or blank for unlimited lifetime access.</span>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-end">
                    <button type="submit"
                            class="px-5 py-2.5 rounded-xl text-xs font-bold text-white transition cursor-pointer hover:brightness-110"
                            style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%);">
                        <i class="fa-solid fa-check mr-1.5"></i> Save Pricing
                    </button>
                </div>
            </form>

            <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 flex items-start gap-3">
                <i class="fa-solid fa-cash-register text-amber-600 mt-0.5"></i>
                <div>
                    <div class="font-bold">Accepting Office Counter Payments</div>
                    <p class="text-[11px] mt-0.5 leading-relaxed">
                        Cash, UPI, cheque, and bank payments can be recorded under
                        <a href="{{ route('courses.orders.create') }}" class="font-bold underline">Orders &rarr; Record Office Payment</a>
                        and learners are enrolled instantly.
                    </p>
                </div>
            </div>
        </div>

    <!-- TAB 4: LEARNERS -->
    @elseif($tab === 'learners')
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="px-5 py-4 bg-slate-50/70 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <form action="{{ route('courses.learners.action', $course->id) }}" method="POST" id="learnersActionForm" class="flex items-center gap-2">
                    @csrf
                    <select name="action" class="text-xs py-2 px-3 rounded-xl border border-slate-200 bg-white font-semibold">
                        <option value="">Bulk action for selected…</option>
                        <option value="mark_complete">Mark Complete</option>
                        <option value="pause">Pause Access</option>
                        <option value="resume">Resume Access</option>
                        <option value="unenrol">Unenrol</option>
                    </select>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-700 bg-white border border-slate-200 hover:bg-slate-100 cursor-pointer">Apply</button>
                </form>

                <button type="button" onclick="document.getElementById('enrolModal').classList.remove('hidden')"
                        class="px-4 py-2 rounded-xl text-xs font-bold text-white transition cursor-pointer inline-flex items-center gap-1.5"
                        style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%);">
                    <i class="fa-solid fa-user-plus"></i> Enrol Class
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                        <tr>
                            <th class="px-5 py-3 w-8"><input type="checkbox" id="checkAllLearners"></th>
                            <th class="px-4 py-3">Learner</th>
                            <th class="px-4 py-3">Progress</th>
                            <th class="px-4 py-3 text-center">Lessons</th>
                            <th class="px-4 py-3 text-center">Time</th>
                            <th class="px-4 py-3 text-center">Score</th>
                            <th class="px-4 py-3 text-center">Last Active</th>
                            <th class="px-4 py-3 text-center">Due Date</th>
                            <th class="px-5 py-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                        @forelse($learners as $l)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-5 py-3">
                                    <input type="checkbox" name="enrolment_ids[]" value="{{ $l->id }}" form="learnersActionForm">
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900">{{ $l->learner_name }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $l->learner_subtitle }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <div class="w-20 bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                            <div class="bg-indigo-600 h-1.5 rounded-full" style="width: {{ min(100, (int) $l->progress_pct) }}%"></div>
                                        </div>
                                        <span class="text-[11px] font-bold text-slate-700">{{ $l->progress_pct }}%</span>
                                    </div>
                                    @if($l->lastLesson)
                                        <div class="text-[10px] text-slate-400 mt-0.5 truncate max-w-[160px]">On: {{ $l->lastLesson->title }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center font-bold">{{ $l->completed_lessons_count }}/{{ $l->total_lessons_count }}</td>
                                <td class="px-4 py-3 text-center text-slate-600">{{ round($l->time_spent_seconds / 60) }}m</td>
                                <td class="px-4 py-3 text-center font-bold">{{ $l->score ? $l->score . '%' : '—' }}</td>
                                <td class="px-4 py-3 text-center text-slate-500 text-[11px]">{{ $l->last_active_at ? $l->last_active_at->diffForHumans() : '—' }}</td>
                                <td class="px-4 py-3 text-center text-slate-500 text-[11px]">{{ $l->due_date ? $l->due_date->format('d M Y') : '—' }}</td>
                                <td class="px-5 py-3 text-center">
                                    @php $badge = $l->status_badge; @endphp
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black border {{ $badge['class'] }}">{{ $badge['label'] }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-6 py-10 text-center text-slate-400">
                                    No learners enrolled yet. Click <strong>Enrol Class</strong> to add learners.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($learners->hasPages())
                <div class="px-5 py-3 border-t border-slate-100">
                    {{ $learners->links() }}
                </div>
            @endif
        </div>

        <!-- Modal: Enrol Learners -->
        <div id="enrolModal" onclick="if(event.target===this) this.classList.add('hidden')"
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4 hidden">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-lg overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-sm font-black text-slate-800">Enrol Class into {{ $course->title }}</h3>
                    <button type="button" onclick="document.getElementById('enrolModal').classList.add('hidden')" class="w-8 h-8 rounded-lg hover:bg-slate-200/70 text-slate-500 flex items-center justify-center cursor-pointer">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <form action="{{ route('courses.enrol', $course->id) }}" method="POST" class="p-6">
                    @csrf
                    <div class="space-y-4 text-xs">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Pick a Class</label>
                            <select name="class_id" class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                                <option value="">Select class…</option>
                                @foreach($classes as $c)
                                    <option value="{{ $c->id }}">{{ $c->name }} (whole class)</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Target Due Date (optional)</label>
                            <input type="date" name="due_date" value="{{ date('Y-m-d', strtotime('+30 days')) }}"
                                   class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                        </div>
                    </div>

                    <div class="mt-6 pt-4 border-t border-slate-100 flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('enrolModal').classList.add('hidden')" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 bg-slate-100 cursor-pointer">Cancel</button>
                        <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 cursor-pointer">Enrol Class</button>
                    </div>
                </form>
            </div>
        </div>

        <script>
        document.getElementById('checkAllLearners')?.addEventListener('change', function() {
            var checked = this.checked;
            document.querySelectorAll('input[name="enrolment_ids[]"]').forEach(function(c) { c.checked = checked; });
        });
        </script>

    <!-- TAB 5: ENGAGEMENT -->
    @elseif($tab === 'engagement')
        @php
            $discussions = $course->discussions ?? collect();
            $qaThreads = $discussions->whereNull('parent_id')->where('kind', '!=', 'announcement');
            $announcements = $discussions->where('kind', 'announcement');
        @endphp
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5">
                <h2 class="text-xs font-black text-slate-800 uppercase tracking-wider mb-3.5 flex items-center gap-2">
                    <i class="fa-solid fa-comments text-indigo-500"></i> Questions &amp; Answers ({{ $qaThreads->count() }})
                </h2>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($qaThreads as $q)
                        <div class="py-3">
                            <div class="flex items-center justify-between mb-1">
                                <span class="font-bold text-slate-800">{{ $q->author_name ?? 'Learner' }}</span>
                                <span class="text-[10px] text-slate-400">{{ $q->created_at ? $q->created_at->diffForHumans() : '' }}</span>
                            </div>
                            <p class="text-slate-600 leading-relaxed">{{ $q->body ?? $q->title ?? '' }}</p>
                        </div>
                    @empty
                        <div class="py-8 text-center text-slate-400">
                            <i class="fa-regular fa-comments text-2xl text-slate-300 mb-2 block"></i>
                            No learner Q&amp;A threads posted on this course yet.
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5">
                <h2 class="text-xs font-black text-slate-800 uppercase tracking-wider mb-3.5 flex items-center gap-2">
                    <i class="fa-solid fa-bullhorn text-amber-500"></i> Course Announcements ({{ $announcements->count() }})
                </h2>
                <div class="space-y-3 text-xs">
                    @forelse($announcements as $ann)
                        <div class="p-3.5 bg-amber-50/70 border border-amber-100 rounded-xl">
                            <div class="font-bold text-slate-900">{{ $ann->title ?? 'Announcement' }}</div>
                            <p class="text-slate-600 text-[11px] mt-1">{{ $ann->body ?? '' }}</p>
                            <span class="text-[10px] text-slate-400 mt-1.5 block">{{ $ann->author_name ?? 'Instructor' }} · {{ $ann->created_at ? $ann->created_at->diffForHumans() : '' }}</span>
                        </div>
                    @empty
                        <div class="py-8 text-center text-slate-400">
                            <i class="fa-solid fa-bullhorn text-2xl text-slate-300 mb-2 block"></i>
                            No course announcements published yet.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

    <!-- TAB 6: AUDIENCE & SETTINGS -->
    @elseif($tab === 'settings')
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-6 max-w-3xl">
            <form action="{{ route('courses.update', $course->id) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')
                <input type="hidden" name="_tab" value="settings">

                <div class="space-y-3 text-xs">
                    <h2 class="text-xs font-black text-slate-800 uppercase tracking-wider">Target Audience</h2>
                    <div class="space-y-2">
                        <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer">
                            <input type="radio" name="audience_type" value="all" {{ $course->audience_type === 'all' ? 'checked' : '' }} class="text-indigo-600">
                            <span class="font-bold text-slate-800">Everyone in the school</span>
                        </label>
                        <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer">
                            <input type="radio" name="audience_type" value="staff" {{ $course->audience_type === 'staff' ? 'checked' : '' }} class="text-indigo-600">
                            <span class="font-bold text-slate-800">Staff only (Internal CPD Training)</span>
                        </label>
                        <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer">
                            <input type="radio" name="audience_type" value="classes" {{ $course->audience_type === 'classes' ? 'checked' : '' }} class="text-indigo-600">
                            <span class="font-bold text-slate-800">Selected classes and sections</span>
                        </label>
                    </div>

                    <div class="pl-4 pt-2 grid grid-cols-2 sm:grid-cols-3 gap-2">
                        @foreach($classes as $c)
                            <label class="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-[11px] font-semibold text-slate-700 cursor-pointer">
                                <input type="checkbox" name="classes[]" value="{{ $c->id }}" {{ is_array($course->audience_classes) && in_array($c->id, $course->audience_classes) ? 'checked' : '' }} class="rounded text-indigo-600">
                                <span>{{ $c->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="space-y-4 pt-5 border-t border-slate-100 text-xs">
                    <h2 class="text-xs font-black text-slate-800 uppercase tracking-wider">Completion &amp; Pace</h2>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Video / Audio Completion %</label>
                            <input type="number" name="video_completion_pct" value="{{ $course->video_completion_pct ?? 90 }}"
                                   class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Target Pace (days)</label>
                            <input type="number" name="target_pace_days" value="{{ $course->target_pace_days ?? 30 }}"
                                   class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="flex items-center gap-2.5 cursor-pointer">
                            <input type="checkbox" name="lock_skip" value="1" {{ $course->lock_skip ? 'checked' : '' }} class="rounded text-indigo-600">
                            <span class="font-bold text-slate-800">Prevent learners from fast-forwarding past unwatched video</span>
                        </label>
                        <label class="flex items-center gap-2.5 cursor-pointer">
                            <input type="checkbox" name="linear_progression" value="1" {{ $course->linear_progression ? 'checked' : '' }} class="rounded text-indigo-600">
                            <span class="font-bold text-slate-800">Enforce sequential order — unlock next lesson after required ones finish</span>
                        </label>
                    </div>
                </div>

                <div class="space-y-4 pt-5 border-t border-slate-100 text-xs">
                    <h2 class="text-xs font-black text-slate-800 uppercase tracking-wider">Certificate &amp; CPD Hours</h2>
                    <label class="flex items-center gap-2.5 cursor-pointer">
                        <input type="checkbox" name="give_certificate" value="1" {{ $course->give_certificate ? 'checked' : '' }} class="rounded text-indigo-600">
                        <span class="font-bold text-slate-800">Issue official certificate upon course completion</span>
                    </label>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Certificate Type</label>
                            <select name="certificate_kind" class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50">
                                <option value="completion" {{ $course->certificate_kind == 'completion' ? 'selected' : '' }}>Certificate of Completion</option>
                                <option value="participation" {{ $course->certificate_kind == 'participation' ? 'selected' : '' }}>Certificate of Participation</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Design Theme</label>
                            <select name="certificate_design" class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50">
                                <option value="classic" {{ $course->certificate_design == 'classic' ? 'selected' : '' }}>Classic</option>
                                <option value="modern" {{ $course->certificate_design == 'modern' ? 'selected' : '' }}>Modern</option>
                                <option value="kids" {{ $course->certificate_design == 'kids' ? 'selected' : '' }}>Kids</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Distinction Score (%)</label>
                            <input type="number" step="0.1" name="distinction_score" value="{{ $course->distinction_score ?? 85.0 }}"
                                   class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">CPD Hours (Staff Training)</label>
                            <input type="number" step="0.1" name="cpd_hours" value="{{ $course->cpd_hours ?? 0 }}"
                                   class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50">
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-end">
                    <button type="submit"
                            class="px-5 py-2.5 rounded-xl text-xs font-bold text-white transition cursor-pointer hover:brightness-110"
                            style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%);">
                        <i class="fa-solid fa-check mr-1.5"></i> Save Audience &amp; Settings
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection
