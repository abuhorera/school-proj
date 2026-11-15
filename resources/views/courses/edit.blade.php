@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/courses.css') }}">

<div class="content-wrapper p-4">
    <div class="container-fluid">
        <!-- Breadcrumb & Top Bar -->
        <div class="flex flex-col md:flex-row md:items-center justify-between pb-3 border-b border-slate-200 gap-3 mb-3">
            <div>
                <div class="text-[11px] font-bold text-slate-500 mb-0.5">
                    <a href="{{ route('courses.index') }}" class="text-indigo-600 hover:underline">All courses</a>
                    <span class="mx-1.5">·</span>
                    <span class="px-2 py-0.2 rounded text-[10px] font-black {{ $course->status === 'published' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' }}">
                        {{ ucfirst($course->status) }}
                    </span>
                </div>
                <h1 class="text-2xl font-black text-slate-800 tracking-tight">{{ $course->title }}</h1>
                <p class="text-xs text-slate-500 mt-0.5">{{ $course->subtitle ?? 'No summary set' }}</p>
            </div>

            <!-- Top Actions -->
            <div class="flex items-center space-x-2">
                <a href="{{ route('courses.preview', $course->id) }}" target="_blank" class="px-3 py-1.5 rounded-lg text-xs font-bold text-indigo-700 bg-indigo-50 border border-indigo-200 hover:bg-indigo-100 shadow-xs transition">
                    <i class="fa-solid fa-play mr-1"></i> Preview as learner
                </a>
                <form action="{{ route('courses.publish', $course->id) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-bold {{ $course->status === 'published' ? 'text-amber-700 bg-amber-50 border border-amber-200 hover:bg-amber-100' : 'text-white bg-emerald-600 hover:bg-emerald-700' }} shadow-xs transition">
                        {{ $course->status === 'published' ? 'Unpublish' : 'Publish' }}
                    </button>
                </form>
                <form action="{{ route('courses.duplicate', $course->id) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs font-bold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50" title="Duplicate (new batch / year)">
                        <i class="fa-solid fa-copy"></i> Duplicate
                    </button>
                </form>
                <form action="{{ route('courses.archive', $course->id) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs font-bold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50" title="Archive">
                        <i class="fa-solid fa-box-archive"></i> Archive
                    </button>
                </form>
                <form action="{{ route('courses.destroy', $course->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete this course?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs font-bold text-rose-600 bg-white border border-slate-200 hover:bg-rose-50" title="Delete">
                        <i class="fa-solid fa-trash"></i> Delete
                    </button>
                </form>
            </div>
        </div>

        @include('courses._header')

        <!-- Course Header Stats Ribbon -->
        <div class="flex items-center space-x-6 py-2 px-4 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium text-slate-600 mb-4">
            <div><b class="text-slate-800 text-sm font-black">{{ $course->sections->count() }}</b> sections</div>
            <div class="text-slate-300">·</div>
            <div><b class="text-slate-800 text-sm font-black">{{ $course->lessons->count() }}</b> lessons</div>
            <div class="text-slate-300">·</div>
            <div><b class="text-slate-800 text-sm font-black">{{ $course->enrolments->count() }}</b> learners</div>
            <div class="text-slate-300">·</div>
            <div>Price: <b class="text-emerald-700 font-black">{{ $course->formatted_price }}</b></div>
        </div>

        <!-- 6 Tabs Navigation -->
        <div class="flex items-center space-x-2 border-b border-slate-200 mb-5 text-xs font-bold text-slate-600">
            <a href="{{ route('courses.edit', ['id' => $course->id, 'tab' => 'details']) }}" class="py-2.5 px-4 border-b-2 transition {{ $tab === 'details' ? 'border-indigo-600 text-indigo-600' : 'border-transparent hover:text-slate-900' }}">
                Details
            </a>
            <a href="{{ route('courses.edit', ['id' => $course->id, 'tab' => 'curriculum']) }}" class="py-2.5 px-4 border-b-2 transition {{ $tab === 'curriculum' ? 'border-indigo-600 text-indigo-600' : 'border-transparent hover:text-slate-900' }}">
                Curriculum
            </a>
            <a href="{{ route('courses.edit', ['id' => $course->id, 'tab' => 'pricing']) }}" class="py-2.5 px-4 border-b-2 transition {{ $tab === 'pricing' ? 'border-indigo-600 text-indigo-600' : 'border-transparent hover:text-slate-900' }}">
                Pricing &amp; access
            </a>
            <a href="{{ route('courses.edit', ['id' => $course->id, 'tab' => 'learners']) }}" class="py-2.5 px-4 border-b-2 transition {{ $tab === 'learners' ? 'border-indigo-600 text-indigo-600' : 'border-transparent hover:text-slate-900' }}">
                Learners ({{ $course->enrolments->count() }})
            </a>
            <a href="{{ route('courses.edit', ['id' => $course->id, 'tab' => 'engagement']) }}" class="py-2.5 px-4 border-b-2 transition {{ $tab === 'engagement' ? 'border-indigo-600 text-indigo-600' : 'border-transparent hover:text-slate-900' }}">
                Engagement
            </a>
            <a href="{{ route('courses.edit', ['id' => $course->id, 'tab' => 'settings']) }}" class="py-2.5 px-4 border-b-2 transition {{ $tab === 'settings' ? 'border-indigo-600 text-indigo-600' : 'border-transparent hover:text-slate-900' }}">
                Audience &amp; settings
            </a>
        </div>

        <!-- TAB 1: DETAILS -->
        @if($tab === 'details')
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 max-w-4xl">
                <form action="{{ route('courses.update', $course->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_tab" value="details">

                    <h3 class="text-sm font-black text-slate-800 uppercase tracking-wider mb-4">About the course</h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Title *</label>
                            <input type="text" name="title" value="{{ old('title', $course->title) }}" required class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">One-line summary</label>
                            <input type="text" name="subtitle" value="{{ old('subtitle', $course->subtitle) }}" class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Description (HTML / Rich text)</label>
                            <textarea name="description" rows="4" class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-indigo-500 font-mono">{{ old('description', $course->description) }}</textarea>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">What you'll learn (one per line)</label>
                                <textarea name="what_you_will_learn" rows="4" placeholder="Store and print values&#10;Repeat work with loops" class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-indigo-500">{{ old('what_you_will_learn', $course->what_you_will_learn) }}</textarea>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Before you start (one per line)</label>
                                <textarea name="prerequisites" rows="4" placeholder="A phone, tablet or computer&#10;Curiosity" class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-indigo-500">{{ old('prerequisites', $course->prerequisites) }}</textarea>
                            </div>
                        </div>

                        <h3 class="text-sm font-black text-slate-800 uppercase tracking-wider pt-4 border-t border-slate-100">Cover &amp; Promo</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Cover image URL</label>
                                <input type="text" name="cover_image" value="{{ old('cover_image', $course->cover_image) }}" placeholder="/images/course-cover.png" class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-indigo-500">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Promo video link (optional)</label>
                                <input type="text" name="promo_video_url" value="{{ old('promo_video_url', $course->promo_video_url) }}" placeholder="https://youtube.com/watch?v=..." class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-indigo-500">
                            </div>
                        </div>

                        <h3 class="text-sm font-black text-slate-800 uppercase tracking-wider pt-4 border-t border-slate-100">Catalogue &amp; Instructors</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Category</label>
                                <select name="category_id" class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-indigo-500 bg-white">
                                    <option value="">None</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}" {{ $course->category_id == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Level</label>
                                <select name="level" class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-indigo-500 bg-white">
                                    <option value="beginner" {{ $course->level == 'beginner' ? 'selected' : '' }}>Beginner</option>
                                    <option value="intermediate" {{ $course->level == 'intermediate' ? 'selected' : '' }}>Intermediate</option>
                                    <option value="advanced" {{ $course->level == 'advanced' ? 'selected' : '' }}>Advanced</option>
                                    <option value="all_levels" {{ $course->level == 'all_levels' ? 'selected' : '' }}>All levels</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Language</label>
                                <input type="text" name="language" value="{{ old('language', $course->language ?? 'English') }}" class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-indigo-500">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Lead instructor</label>
                            <select name="lead_instructor_id" class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-indigo-500 bg-white">
                                @foreach($allStaff as $st)
                                    <option value="{{ $st->id }}" {{ $course->lead_instructor_id == $st->id ? 'selected' : '' }}>
                                        {{ $st->first_name }} {{ $st->last_name }} · {{ $st->designation ?? 'Staff' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mt-6 pt-4 border-t border-slate-100 flex justify-end">
                        <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition">
                            Save details
                        </button>
                    </div>
                </form>
            </div>

        <!-- TAB 2: CURRICULUM -->
        @elseif($tab === 'curriculum')
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Left 2 Cols: Sections & Lessons Builder -->
                <div class="lg:col-span-2 space-y-4">
                    @forelse($course->sections as $sec)
                        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden" data-drip>
                            <!-- Section Header -->
                            <div class="p-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                                <div class="flex items-center space-x-2">
                                    <span class="font-black text-sm text-slate-800">{{ $sec->title }}</span>
                                    <span class="text-[11px] text-slate-400">· {{ $sec->lessons->count() }} lessons</span>
                                    @if($sec->drip_mode === 'days')
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                            Opens {{ $sec->drip_days }} days after enrolling
                                        </span>
                                    @elseif($sec->drip_mode === 'date' && $sec->drip_date)
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                            Opens on {{ $sec->drip_date->format('d M Y') }}
                                        </span>
                                    @endif
                                </div>
                                <div class="flex items-center space-x-1">
                                    <button type="button" onclick="document.getElementById('editSec{{ $sec->id }}').classList.toggle('hidden')" class="p-1.5 rounded hover:bg-slate-200 text-slate-500 text-xs">
                                        <i class="fa-solid fa-gear"></i>
                                    </button>
                                    <form action="{{ route('courses.sections.destroy', $sec->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete this section?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 rounded hover:bg-rose-100 text-slate-400 hover:text-rose-600 text-xs">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <!-- Section Settings Drawer -->
                            <div id="editSec{{ $sec->id }}" class="hidden p-4 bg-slate-100/70 border-b border-slate-200 text-xs">
                                <form action="{{ route('courses.sections.update', $sec->id) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-3">
                                        <div>
                                            <label class="block font-bold text-slate-700 mb-1">Section Title</label>
                                            <input type="text" name="title" value="{{ $sec->title }}" class="w-full text-xs py-1.5 px-2.5 rounded border border-slate-300 bg-white">
                                        </div>
                                        <div>
                                            <label class="block font-bold text-slate-700 mb-1">When does this open?</label>
                                            <select name="drip_mode" data-drip-mode class="w-full text-xs py-1.5 px-2.5 rounded border border-slate-300 bg-white">
                                                <option value="immediate" {{ $sec->drip_mode == 'immediate' ? 'selected' : '' }}>Straight away</option>
                                                <option value="days" {{ $sec->drip_mode == 'days' ? 'selected' : '' }}>Some days after learner enrols</option>
                                                <option value="date" {{ $sec->drip_mode == 'date' ? 'selected' : '' }}>On a date</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block font-bold text-slate-700 mb-1">Days after / Date</label>
                                            <input type="number" name="drip_days" value="{{ $sec->drip_days }}" placeholder="Days" class="w-full text-xs py-1.5 px-2.5 rounded border border-slate-300 bg-white mb-1">
                                            <input type="date" name="drip_date" value="{{ $sec->drip_date ? $sec->drip_date->format('Y-m-d') : '' }}" class="w-full text-xs py-1.5 px-2.5 rounded border border-slate-300 bg-white">
                                        </div>
                                    </div>
                                    <div class="flex justify-end">
                                        <button type="submit" class="px-3 py-1 rounded text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700">Save section</button>
                                    </div>
                                </form>
                            </div>

                            <!-- Lessons List -->
                            <div class="divide-y divide-slate-100 text-xs">
                                @forelse($sec->lessons as $les)
                                    <div class="p-3.5 flex items-center justify-between hover:bg-slate-50 transition">
                                        <div class="flex items-center space-x-3">
                                            <i class="fa-solid {{ $les->type_icon }} text-indigo-500 w-4 text-center"></i>
                                            <div>
                                                <a href="{{ route('courses.preview', ['id' => $course->id, 'lessonId' => $les->id]) }}" class="font-bold text-slate-800 hover:text-indigo-600">
                                                    {{ $les->title }}
                                                </a>
                                                <div class="text-[10px] text-slate-400 mt-0.5 flex items-center space-x-2">
                                                    <span>{{ $les->type_label }}</span>
                                                    <span>·</span>
                                                    <span>{{ $les->duration_minutes }} min</span>
                                                    @if($les->is_preview)
                                                        <span>·</span>
                                                        <span class="text-emerald-600 font-bold">Free preview</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                        <div class="flex items-center space-x-2">
                                            <form action="{{ route('courses.lessons.destroy', $les->id) }}" method="POST" onsubmit="return confirm('Delete this lesson?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-slate-400 hover:text-rose-600 text-xs p-1">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                @empty
                                    <div class="p-4 text-center text-slate-400 text-xs">No lessons in this section yet.</div>
                                @endforelse
                            </div>

                            <!-- Add Lesson Row -->
                            <div class="p-3 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between flex-wrap gap-2 text-xs">
                                <span class="font-bold text-slate-500 text-[11px]">+ Add lesson:</span>
                                <div class="flex items-center space-x-1">
                                    <button type="button" onclick="openAddLessonModal({{ $sec->id }}, 'video')" class="px-2 py-1 rounded bg-white border border-slate-200 hover:bg-slate-100 text-[11px] font-medium text-slate-700">Video</button>
                                    <button type="button" onclick="openAddLessonModal({{ $sec->id }}, 'article')" class="px-2 py-1 rounded bg-white border border-slate-200 hover:bg-slate-100 text-[11px] font-medium text-slate-700">Notes / article</button>
                                    <button type="button" onclick="openAddLessonModal({{ $sec->id }}, 'pdf')" class="px-2 py-1 rounded bg-white border border-slate-200 hover:bg-slate-100 text-[11px] font-medium text-slate-700">PDF document</button>
                                    <button type="button" onclick="openAddLessonModal({{ $sec->id }}, 'audio')" class="px-2 py-1 rounded bg-white border border-slate-200 hover:bg-slate-100 text-[11px] font-medium text-slate-700">Audio</button>
                                    <button type="button" onclick="openAddLessonModal({{ $sec->id }}, 'quiz')" class="px-2 py-1 rounded bg-white border border-slate-200 hover:bg-slate-100 text-[11px] font-medium text-slate-700">Quiz / test</button>
                                    <button type="button" onclick="openAddLessonModal({{ $sec->id }}, 'assignment')" class="px-2 py-1 rounded bg-white border border-slate-200 hover:bg-slate-100 text-[11px] font-medium text-slate-700">Assignment</button>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="p-8 bg-white rounded-xl border border-slate-200 text-center text-slate-400 text-xs">
                            No sections created yet. Add your first section below!
                        </div>
                    @endforelse

                    <!-- Add a Section Box -->
                    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between gap-3">
                        <form action="{{ route('courses.sections.store', $course->id) }}" method="POST" class="flex items-center space-x-3 w-full">
                            @csrf
                            <input type="text" name="title" required placeholder="Add a section (e.g. 4. Advanced Topics)" class="flex-1 text-xs py-2 px-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-indigo-500">
                            <button type="submit" class="px-4 py-2 rounded-lg text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm whitespace-nowrap">
                                + Add section
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Right Col: Course at a glance & Good to know -->
                <div class="space-y-4">
                    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
                        <h4 class="text-xs font-black text-slate-800 uppercase tracking-wider mb-3">Course at a glance</h4>
                        <div class="space-y-2 text-xs">
                            <div class="flex justify-between py-1 border-b border-slate-100">
                                <span class="text-slate-500">Sections</span>
                                <span class="font-bold text-slate-800">{{ $course->sections->count() }}</span>
                            </div>
                            <div class="flex justify-between py-1 border-b border-slate-100">
                                <span class="text-slate-500">Visible lessons</span>
                                <span class="font-bold text-slate-800">{{ $course->lessons->count() }}</span>
                            </div>
                            <div class="flex justify-between py-1 border-b border-slate-100">
                                <span class="text-slate-500">Required lessons</span>
                                <span class="font-bold text-slate-800">{{ $course->lessons->where('is_required', 1)->count() }}</span>
                            </div>
                            <div class="flex justify-between py-1">
                                <span class="text-slate-500">Estimated length</span>
                                <span class="font-bold text-slate-800">{{ $course->lessons->sum('duration_minutes') }} min</span>
                            </div>
                        </div>
                    </div>

                    <div class="bg-indigo-50/70 p-4 rounded-xl border border-indigo-100 text-xs text-indigo-900 space-y-2.5">
                        <h4 class="font-black text-xs uppercase tracking-wider text-indigo-950 flex items-center">
                            <i class="fa-solid fa-lightbulb text-amber-500 mr-1.5"></i> Good to know
                        </h4>
                        <p class="text-[11px] leading-relaxed">
                            <b>Required lessons</b> make up a learner's %. Optional ones are extra reading.
                        </p>
                        <p class="text-[11px] leading-relaxed">
                            <b>Videos</b> complete when the learner has really played 90% of them. Skipping ahead does not count.
                        </p>
                        <p class="text-[11px] leading-relaxed">
                            <b>Drip</b>: a section can open some days after each learner enrols, or on a date. Until then its lessons show a lock with the opening day.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Modal: Add Lesson -->
            <div id="addLessonModal" class="modal fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs hidden">
                <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg p-6">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                        <h3 class="text-sm font-bold text-slate-800" id="addLessonModalTitle">Add lesson</h3>
                        <button type="button" onclick="closeAddLessonModal()" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
                    </div>

                    <form action="{{ route('courses.lessons.store', $course->id) }}" method="POST">
                        @csrf
                        <input type="hidden" name="section_id" id="modalSectionId">
                        <input type="hidden" name="type" id="modalLessonType">

                        <div class="space-y-3 text-xs">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Lesson title *</label>
                                <input type="text" name="title" required placeholder="e.g. Variables explained" class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-indigo-500">
                            </div>

                            <div id="fieldVideo" class="hidden">
                                <label class="block font-bold text-slate-700 mb-1">Video URL (YouTube / Vimeo / MP4)</label>
                                <input type="text" name="video_url" placeholder="https://youtube.com/watch?v=..." class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300">
                            </div>

                            <div id="fieldPdf" class="hidden">
                                <label class="block font-bold text-slate-700 mb-1">PDF File URL</label>
                                <input type="text" name="pdf_url" placeholder="/docs/chapter1.pdf" class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300">
                            </div>

                            <div id="fieldContent">
                                <label class="block font-bold text-slate-700 mb-1">Lesson Notes / HTML Content</label>
                                <textarea name="content" rows="4" placeholder="Enter lesson notes..." class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300 font-mono"></textarea>
                            </div>

                            <div id="fieldAssignment" class="hidden">
                                <label class="block font-bold text-slate-700 mb-1">Assignment Prompt</label>
                                <textarea name="assignment_prompt" rows="2" placeholder="Describe the task for students..." class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300"></textarea>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1">Duration (min)</label>
                                    <input type="number" name="duration_minutes" value="5" class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300">
                                </div>
                                <div class="pt-6 flex items-center space-x-2">
                                    <label class="inline-flex items-center text-slate-700 font-bold">
                                        <input type="checkbox" name="is_preview" value="1" class="rounded text-indigo-600 mr-2">
                                        Free preview
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="mt-6 pt-3 border-t border-slate-100 flex justify-end space-x-2">
                            <button type="button" onclick="closeAddLessonModal()" class="px-3 py-1.5 rounded-lg text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200">Cancel</button>
                            <button type="submit" class="px-4 py-1.5 rounded-lg text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700">Save lesson</button>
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
            </script>

        <!-- TAB 3: PRICING & ACCESS -->
        @elseif($tab === 'pricing')
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 max-w-2xl">
                <form action="{{ route('courses.update', $course->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_tab" value="pricing">

                    <h3 class="text-sm font-black text-slate-800 uppercase tracking-wider mb-4">Pricing</h3>
                    <div class="space-y-4 text-xs">
                        <div class="space-y-2">
                            <label class="flex items-center space-x-2.5 p-3 rounded-lg border border-slate-200 hover:bg-slate-50 cursor-pointer">
                                <input type="radio" name="pricing_type" value="free" {{ $course->pricing_type === 'free' ? 'checked' : '' }} class="text-indigo-600">
                                <div>
                                    <div class="font-bold text-slate-800">Free</div>
                                    <div class="text-[11px] text-slate-400">Learners join it themselves or the school enrols them.</div>
                                </div>
                            </label>
                            <label class="flex items-center space-x-2.5 p-3 rounded-lg border border-slate-200 hover:bg-slate-50 cursor-pointer">
                                <input type="radio" name="pricing_type" value="paid" {{ $course->pricing_type === 'paid' ? 'checked' : '' }} class="text-indigo-600">
                                <div>
                                    <div class="font-bold text-slate-800">Paid</div>
                                    <div class="text-[11px] text-slate-400">Sold at the school office or via online payment.</div>
                                </div>
                            </label>
                        </div>

                        <div class="grid grid-cols-2 gap-4 pt-2">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Price (tax inclusive) ₹</label>
                                <input type="number" step="0.01" name="price" value="{{ old('price', $course->price) }}" class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Original price (struck through) ₹</label>
                                <input type="number" step="0.01" name="compare_at_price" value="{{ old('compare_at_price', $course->compare_at_price) }}" placeholder="e.g. 799" class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300">
                            </div>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Access lasts (days)</label>
                            <input type="number" name="access_days" value="{{ old('access_days', $course->access_days) }}" placeholder="0 = lifetime access" class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300">
                            <span class="text-[10px] text-slate-400 mt-1 block">Leave 0 or blank for lifetime access.</span>
                        </div>
                    </div>

                    <div class="mt-6 pt-4 border-t border-slate-100 flex justify-end">
                        <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm">
                            Save pricing
                        </button>
                    </div>
                </form>

                <div class="mt-6 p-4 rounded-xl bg-amber-50/70 border border-amber-200 text-xs text-amber-900">
                    <h5 class="font-bold mb-1 flex items-center">
                        <i class="fa-solid fa-cash-register mr-1.5 text-amber-600"></i> Taking payment at the office
                    </h5>
                    <p class="text-[11px] leading-relaxed">
                        Families can pay at the school office using cash, UPI, or card. Record payments under <a href="{{ route('courses.orders') }}" class="font-bold underline">Course Orders &rarr; Record office payment</a> and the learner is enrolled automatically.
                    </p>
                </div>
            </div>

        <!-- TAB 4: LEARNERS -->
        @elseif($tab === 'learners')
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4">
                <!-- Action Bar -->
                <div class="flex flex-col md:flex-row md:items-center justify-between pb-3 border-b border-slate-100 gap-3 mb-3">
                    <form action="{{ route('courses.learners.action', $course->id) }}" method="POST" id="learnersActionForm" class="flex items-center space-x-2">
                        @csrf
                        <select name="action" class="text-xs py-1.5 px-3 rounded-lg border border-slate-300 bg-white">
                            <option value="">Actions for ticked learners…</option>
                            <option value="mark_complete">Mark complete…</option>
                            <option value="pause">Pause</option>
                            <option value="resume">Resume</option>
                            <option value="unenrol">Unenrol</option>
                        </select>
                        <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200">Apply</button>
                    </form>

                    <button type="button" onclick="document.getElementById('enrolModal').classList.remove('hidden')" class="px-3.5 py-1.5 rounded-lg text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm">
                        <i class="fa-solid fa-user-plus mr-1"></i> Enrol learners
                    </button>
                </div>

                <!-- Learners Table -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-[10px] font-bold uppercase text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="p-3 w-8"><input type="checkbox" id="checkAllLearners"></th>
                                <th class="p-3">Learner</th>
                                <th class="p-3">Progress</th>
                                <th class="p-3 text-center">Lessons</th>
                                <th class="p-3 text-center">Time</th>
                                <th class="p-3 text-center">Score</th>
                                <th class="p-3 text-center">Last active</th>
                                <th class="p-3 text-center">Due</th>
                                <th class="p-3 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                            @forelse($learners as $l)
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="p-3">
                                        <input type="checkbox" name="enrolment_ids[]" value="{{ $l->id }}" form="learnersActionForm">
                                    </td>
                                    <td class="p-3">
                                        <div class="font-bold text-slate-800">{{ $l->learner_name }}</div>
                                        <div class="text-[10px] text-slate-400">{{ $l->learner_subtitle }}</div>
                                    </td>
                                    <td class="p-3">
                                        <div class="flex items-center space-x-2">
                                            <div class="w-20 bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                                <div class="bg-indigo-600 h-1.5 rounded-full" style="width: {{ $l->progress_pct }}%"></div>
                                            </div>
                                            <span class="text-[11px] font-bold text-slate-700">{{ $l->progress_pct }}%</span>
                                        </div>
                                        @if($l->lastLesson)
                                            <div class="text-[9px] text-slate-400 mt-0.5 truncate max-w-xs">On: {{ $l->lastLesson->title }}</div>
                                        @endif
                                    </td>
                                    <td class="p-3 text-center font-bold text-slate-800">
                                        {{ $l->completed_lessons_count }}/{{ $l->total_lessons_count }}
                                    </td>
                                    <td class="p-3 text-center text-slate-600">
                                        {{ round($l->time_spent_seconds / 60) }} m
                                    </td>
                                    <td class="p-3 text-center font-bold text-slate-800">
                                        {{ $l->score ? $l->score . '%' : '—' }}
                                    </td>
                                    <td class="p-3 text-center text-slate-500 text-[11px]">
                                        {{ $l->last_active_at ? $l->last_active_at->diffForHumans() : '—' }}
                                    </td>
                                    <td class="p-3 text-center text-slate-500 text-[11px]">
                                        {{ $l->due_date ? $l->due_date->format('d M Y') : '—' }}
                                    </td>
                                    <td class="p-3 text-center">
                                        @php $badge = $l->status_badge; @endphp
                                        <span class="px-2 py-0.5 rounded text-[10px] font-black border {{ $badge['class'] }}">
                                            {{ $badge['label'] }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="p-8 text-center text-slate-400">
                                        No learners enrolled yet. Click "Enrol learners" to add students.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="p-3 border-t border-slate-100">
                    {{ $learners->links() }}
                </div>
            </div>

            <!-- Modal: Enrol Learners -->
            <div id="enrolModal" class="modal fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs hidden">
                <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg p-6">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                        <h3 class="text-sm font-bold text-slate-800">Enrol learners into {{ $course->title }}</h3>
                        <button type="button" onclick="document.getElementById('enrolModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
                    </div>

                    <form action="{{ route('courses.enrol', $course->id) }}" method="POST">
                        @csrf
                        <div class="space-y-4 text-xs">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Pick a Class</label>
                                <select name="class_id" class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300 bg-white">
                                    <option value="">Select class…</option>
                                    @foreach($classes as $c)
                                        <option value="{{ $c->id }}">{{ $c->name }} (whole class)</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Due date (optional)</label>
                                <input type="date" name="due_date" value="{{ date('Y-m-d', strtotime('+30 days')) }}" class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300">
                            </div>
                        </div>

                        <div class="mt-6 pt-3 border-t border-slate-100 flex justify-end space-x-2">
                            <button type="button" onclick="document.getElementById('enrolModal').classList.add('hidden')" class="px-3 py-1.5 rounded-lg text-xs font-bold text-slate-600 bg-slate-100">Cancel</button>
                            <button type="submit" class="px-4 py-1.5 rounded-lg text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700">Enrol class</button>
                        </div>
                    </form>
                </div>
            </div>

            <script>
            document.getElementById('checkAllLearners')?.addEventListener('change', function() {
                var checked = this.checked;
                document.querySelectorAll('input[name="enrolment_ids[]"]').forEach(function(c) {
                    c.checked = checked;
                });
            });
            </script>

        <!-- TAB 5: ENGAGEMENT -->
        @elseif($tab === 'engagement')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Q&A Discussions -->
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4">
                    <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider mb-3 flex items-center">
                        <i class="fa-solid fa-comments text-indigo-500 mr-1.5"></i> Questions &amp; Answers
                    </h3>
                    <div class="divide-y divide-slate-100 text-xs">
                        <div class="py-3">
                            <div class="flex items-center justify-between mb-1">
                                <span class="font-bold text-slate-800">Darsh Jain (Class VIII)</span>
                                <span class="text-[10px] text-slate-400">2 days ago</span>
                            </div>
                            <p class="text-slate-600 leading-relaxed mb-2">
                                In lesson 4, does <code>int()</code> work if the user types a decimal like 3.14?
                            </p>
                            <div class="pl-3 border-l-2 border-indigo-200 text-[11px] text-indigo-900 bg-indigo-50/50 p-2 rounded-r">
                                <b>Amit Sharma (Teacher):</b> No, <code>int("3.14")</code> gives a ValueError. Use <code>float("3.14")</code> first!
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Course Announcements -->
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4">
                    <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider mb-3 flex items-center">
                        <i class="fa-solid fa-bullhorn text-amber-500 mr-1.5"></i> Course Announcements
                    </h3>
                    <div class="p-3 bg-slate-50 rounded-lg text-xs mb-3">
                        <div class="font-bold text-slate-800">Final project deadline reminder</div>
                        <p class="text-slate-500 text-[11px] mt-1">Please submit your Times-Table project by Friday to qualify for the Certificate of Distinction.</p>
                        <span class="text-[9px] text-slate-400 mt-2 block">Posted by Amit Sharma</span>
                    </div>
                </div>
            </div>

        <!-- TAB 6: AUDIENCE & SETTINGS -->
        @elseif($tab === 'settings')
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 max-w-3xl">
                <form action="{{ route('courses.update', $course->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_tab" value="settings">

                    <h3 class="text-sm font-black text-slate-800 uppercase tracking-wider mb-3">Audience</h3>
                    <div class="space-y-3 text-xs mb-6">
                        <label class="flex items-center space-x-2">
                            <input type="radio" name="audience_type" value="all" {{ $course->audience_type === 'all' ? 'checked' : '' }} class="text-indigo-600">
                            <span class="font-bold text-slate-800">Everyone in the school</span>
                        </label>
                        <label class="flex items-center space-x-2">
                            <input type="radio" name="audience_type" value="staff" {{ $course->audience_type === 'staff' ? 'checked' : '' }} class="text-indigo-600">
                            <span class="font-bold text-slate-800">Staff only (Internal Training)</span>
                        </label>
                        <label class="flex items-center space-x-2">
                            <input type="radio" name="audience_type" value="classes" {{ $course->audience_type === 'classes' ? 'checked' : '' }} class="text-indigo-600">
                            <span class="font-bold text-slate-800">Selected classes and sections</span>
                        </label>

                        <div class="pl-6 pt-2 grid grid-cols-2 sm:grid-cols-3 gap-2">
                            @foreach($classes as $c)
                                <label class="inline-flex items-center space-x-1.5 text-[11px] text-slate-700">
                                    <input type="checkbox" name="classes[]" value="{{ $c->id }}" {{ is_array($course->audience_classes) && in_array($c->id, $course->audience_classes) ? 'checked' : '' }} class="rounded text-indigo-600">
                                    <span>{{ $c->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <h3 class="text-sm font-black text-slate-800 uppercase tracking-wider pt-4 border-t border-slate-100 mb-3">Completion &amp; Pace</h3>
                    <div class="space-y-4 text-xs mb-6">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Video / audio completion threshold %</label>
                                <input type="number" name="video_completion_pct" value="{{ $course->video_completion_pct ?? 90 }}" class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Target pace (days)</label>
                                <input type="number" name="target_pace_days" value="{{ $course->target_pace_days ?? 30 }}" class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300">
                            </div>
                        </div>

                        <div class="space-y-2">
                            <label class="flex items-center space-x-2">
                                <input type="checkbox" name="lock_skip" value="1" {{ $course->lock_skip ? 'checked' : '' }} class="rounded text-indigo-600">
                                <span class="font-bold text-slate-800">Don't let learners skip ahead in uploaded videos</span>
                            </label>
                            <label class="flex items-center space-x-2">
                                <input type="checkbox" name="linear_progression" value="1" {{ $course->linear_progression ? 'checked' : '' }} class="rounded text-indigo-600">
                                <span class="font-bold text-slate-800">In order — each lesson opens once the required ones before it are done</span>
                            </label>
                        </div>
                    </div>

                    <h3 class="text-sm font-black text-slate-800 uppercase tracking-wider pt-4 border-t border-slate-100 mb-3">Certificate &amp; CPD</h3>
                    <div class="space-y-4 text-xs">
                        <label class="flex items-center space-x-2">
                            <input type="checkbox" name="give_certificate" value="1" {{ $course->give_certificate ? 'checked' : '' }} class="rounded text-indigo-600">
                            <span class="font-bold text-slate-800">Give a certificate when a learner completes the course</span>
                        </label>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Kind</label>
                                <select name="certificate_kind" class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300 bg-white">
                                    <option value="completion" {{ $course->certificate_kind == 'completion' ? 'selected' : '' }}>Certificate of Completion</option>
                                    <option value="participation" {{ $course->certificate_kind == 'participation' ? 'selected' : '' }}>Certificate of Participation</option>
                                </select>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Design</label>
                                <select name="certificate_design" class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300 bg-white">
                                    <option value="classic" {{ $course->certificate_design == 'classic' ? 'selected' : '' }}>Classic</option>
                                    <option value="modern" {{ $course->certificate_design == 'modern' ? 'selected' : '' }}>Modern</option>
                                    <option value="kids" {{ $course->certificate_design == 'kids' ? 'selected' : '' }}>Kids</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Distinction at score %</label>
                                <input type="number" step="0.1" name="distinction_score" value="{{ $course->distinction_score ?? 85.0 }}" class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">CPD hours (for staff training)</label>
                                <input type="number" step="0.1" name="cpd_hours" value="{{ $course->cpd_hours ?? 0 }}" class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300">
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 pt-4 border-t border-slate-100 flex justify-end">
                        <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm">
                            Save settings
                        </button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</div>
@endsection

