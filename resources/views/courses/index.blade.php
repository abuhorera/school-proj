@extends('layouts.app')

@section('title', 'Courses Catalog - Online Courses & LMS')

@section('content')
<link rel="stylesheet" href="{{ asset('css/courses.css') }}">

<div class="px-4 py-3 space-y-5">
    @include('courses._header', [
        'title' => 'Courses Directory',
        'subtitle' => 'Self-paced courses for students and staff — build curriculum, set pricing, and monitor progress.',
        'actions' => '<button type="button" onclick="openNewCourseModal()" class="px-4 py-2 rounded-xl text-xs font-bold text-white transition inline-flex items-center gap-1.5 hover:brightness-110 cursor-pointer" style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%); box-shadow: 0 4px 12px -2px rgba(79, 70, 229, 0.35);"><i class="fa-solid fa-plus"></i><span>New Course</span></button>'
    ])

    <!-- Real Metrics Strip -->
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
        <div class="bg-white px-4 py-3 rounded-2xl border border-slate-100 shadow-xs">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Published</div>
            <div class="text-xl font-black text-emerald-600 mt-0.5">{{ $publishedCount }}</div>
        </div>
        <div class="bg-white px-4 py-3 rounded-2xl border border-slate-100 shadow-xs">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Enrolled Learners</div>
            <div class="text-xl font-black text-slate-900 mt-0.5">{{ $totalLearners }}</div>
        </div>
        <div class="bg-white px-4 py-3 rounded-2xl border border-slate-100 shadow-xs">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Active (7 Days)</div>
            <div class="text-xl font-black text-indigo-600 mt-0.5">{{ $activeWeek }}</div>
        </div>
        <div class="bg-white px-4 py-3 rounded-2xl border border-slate-100 shadow-xs">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Completed Month</div>
            <div class="text-xl font-black text-blue-600 mt-0.5">{{ $completedMonth ?? 0 }}</div>
        </div>
        <div class="bg-white px-4 py-3 rounded-2xl border border-slate-100 shadow-xs">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Overdue</div>
            <div class="text-xl font-black {{ $overdueCount > 0 ? 'text-rose-600' : 'text-slate-600' }} mt-0.5">{{ $overdueCount }}</div>
        </div>
    </div>

    <!-- Filter Pills & Search Toolbar -->
    <div class="bg-white p-3.5 rounded-2xl border border-slate-100 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5">
            <a href="{{ route('courses.index', ['status' => 'all', 'category_id' => $categoryId, 'search' => $search]) }}"
               class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $status === 'all' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-slate-50 border border-slate-200 text-slate-600 hover:bg-slate-100' }}">
                All <span class="opacity-75 ml-1">{{ $allCount }}</span>
            </a>
            <a href="{{ route('courses.index', ['status' => 'published', 'category_id' => $categoryId, 'search' => $search]) }}"
               class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $status === 'published' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-50 border border-slate-200 text-slate-600 hover:bg-slate-100' }}">
                Published <span class="opacity-75 ml-1">{{ $publishedCount }}</span>
            </a>
            <a href="{{ route('courses.index', ['status' => 'draft', 'category_id' => $categoryId, 'search' => $search]) }}"
               class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $status === 'draft' ? 'bg-slate-800 text-white shadow-xs' : 'bg-slate-50 border border-slate-200 text-slate-600 hover:bg-slate-100' }}">
                Draft <span class="opacity-75 ml-1">{{ $draftCount }}</span>
            </a>
            <a href="{{ route('courses.index', ['status' => 'archived', 'category_id' => $categoryId, 'search' => $search]) }}"
               class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $status === 'archived' ? 'bg-amber-600 text-white shadow-xs' : 'bg-slate-50 border border-slate-200 text-slate-600 hover:bg-slate-100' }}">
                Archived <span class="opacity-75 ml-1">{{ $archivedCount ?? 0 }}</span>
            </a>
        </div>

        <form action="{{ route('courses.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="status" value="{{ $status }}">
            <select name="category_id" onchange="this.form.submit()"
                    class="text-xs py-2 px-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 font-semibold focus:border-indigo-500 focus:bg-white focus:outline-none">
                <option value="">All categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ $categoryId == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select>

            <div class="relative">
                <input type="text" name="search" value="{{ $search }}" placeholder="Search courses or instructor..."
                       class="text-xs py-2 pl-8 pr-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 focus:border-indigo-500 focus:bg-white focus:outline-none w-52 md:w-64">
                <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-2.5 text-slate-400 text-xs"></i>
            </div>

            <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition cursor-pointer">
                Filter
            </button>
            @if($categoryId || $search || $status !== 'all')
                <a href="{{ route('courses.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold transition">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <!-- Courses Catalog Table -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3 w-12">#</th>
                        <th class="px-4 py-3">Course</th>
                        <th class="px-4 py-3">Lead Instructor</th>
                        <th class="px-4 py-3">Audience &amp; Price</th>
                        <th class="px-4 py-3 text-center">Lessons</th>
                        <th class="px-4 py-3 text-center">Learners</th>
                        <th class="px-4 py-3 text-center">Completion</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                    @forelse($courses as $idx => $c)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-5 py-3.5 text-slate-400 font-mono text-[11px]">{{ $idx + 1 }}</td>
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-3">
                                    @if($c->cover_image)
                                        <img src="{{ asset($c->cover_image) }}" alt="{{ $c->title }}" class="w-12 h-9 rounded-lg object-cover border border-slate-200 shrink-0">
                                    @else
                                        <div class="w-12 h-9 rounded-lg bg-gradient-to-br from-indigo-500 to-blue-600 text-white flex items-center justify-center shrink-0 text-sm shadow-2xs">
                                            <i class="fa-solid fa-book-open"></i>
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <a href="{{ route('courses.edit', $c->id) }}" class="font-bold text-slate-900 hover:text-indigo-600 text-sm block truncate">
                                            {{ $c->title }}
                                        </a>
                                        <div class="text-[11px] text-slate-400 mt-0.5">
                                            {{ $c->category_name ?? 'Uncategorized' }} · {{ ucfirst(str_replace('_', ' ', (string) $c->level)) }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-slate-700">
                                {{ $c->lead_instructor_name ?? '—' }}
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-slate-800">{{ $c->audience_label }}</div>
                                @if($c->pricing_type === 'paid')
                                    <span class="inline-block mt-0.5 px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-black">
                                        &#8377;{{ number_format($c->price, 2) }}
                                    </span>
                                @else
                                    <span class="text-[10px] font-bold text-slate-400 uppercase">Free</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-center font-black text-slate-800">
                                {{ $c->lessons_count }}
                            </td>
                            <td class="px-4 py-3.5 text-center font-black text-slate-800">
                                <a href="{{ route('courses.edit', ['id' => $c->id, 'tab' => 'learners']) }}" class="text-indigo-600 hover:underline">
                                    {{ $c->learners_count }}
                                </a>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <div class="w-12 bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                        <div class="bg-emerald-500 h-1.5 rounded-full" style="width: {{ min(100, (int) $c->completed_pct) }}%"></div>
                                    </div>
                                    <span class="text-[11px] font-bold text-slate-600">{{ $c->completed_pct }}%</span>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                @if($c->status === 'published')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Published
                                    </span>
                                @elseif($c->status === 'draft')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black bg-slate-100 text-slate-700 border border-slate-200">
                                        Draft
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black bg-amber-50 text-amber-800 border border-amber-200">
                                        Archived
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('courses.preview', $c->id) }}" title="Preview as learner"
                                       class="w-8 h-8 rounded-lg text-slate-500 hover:text-indigo-600 hover:bg-indigo-50 inline-flex items-center justify-center transition">
                                        <i class="fa-solid fa-play text-xs"></i>
                                    </a>
                                    <a href="{{ route('courses.edit', $c->id) }}" title="Edit course in Studio"
                                       class="w-8 h-8 rounded-lg text-slate-500 hover:text-indigo-600 hover:bg-indigo-50 inline-flex items-center justify-center transition">
                                        <i class="fa-solid fa-pen-to-square text-xs"></i>
                                    </a>
                                    <form action="{{ route('courses.duplicate', $c->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" title="Duplicate course"
                                                class="w-8 h-8 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50 inline-flex items-center justify-center transition cursor-pointer">
                                            <i class="fa-solid fa-copy text-xs"></i>
                                        </button>
                                    </form>
                                    <form action="{{ route('courses.destroy', $c->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete this course permanently?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Delete course"
                                                class="w-8 h-8 rounded-lg text-slate-500 hover:text-rose-600 hover:bg-rose-50 inline-flex items-center justify-center transition cursor-pointer">
                                            <i class="fa-solid fa-trash text-xs"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center">
                                <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3 text-xl">
                                    <i class="fa-solid fa-graduation-cap"></i>
                                </div>
                                <div class="text-sm font-black text-slate-700">No courses match your filter</div>
                                <p class="text-xs text-slate-400 mt-1">Create a new draft course or clear your search criteria.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: New Course -->
<div id="coNew" onclick="if(event.target===this) closeNewCourseModal()"
     class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4 hidden">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-lg overflow-hidden">
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-graduation-cap"></i>
                </span>
                <div>
                    <h3 class="text-sm font-black text-slate-800">Create New Course</h3>
                    <p class="text-[11px] text-slate-400">Starts as a private draft until you publish</p>
                </div>
            </div>
            <button type="button" onclick="closeNewCourseModal()" class="w-8 h-8 rounded-lg hover:bg-slate-200/70 text-slate-500 flex items-center justify-center cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="{{ route('courses.store') }}" method="POST" class="p-6">
            @csrf
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Course Title <span class="text-rose-500">*</span></label>
                    <input type="text" name="title" required placeholder="e.g. Python for Beginners"
                           class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">One-line Summary</label>
                    <input type="text" name="subtitle" placeholder="e.g. Write your first programs at your own pace"
                           class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Difficulty Level</label>
                        <select name="level" class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                            <option value="beginner">Beginner</option>
                            <option value="intermediate">Intermediate</option>
                            <option value="advanced">Advanced</option>
                            <option value="all_levels">All levels</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Category</label>
                        <select name="category_id" class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                            <option value="">Uncategorized</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="mt-6 flex items-center justify-end gap-2 pt-4 border-t border-slate-100">
                <button type="button" onclick="closeNewCourseModal()"
                        class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 transition cursor-pointer">
                    Cancel
                </button>
                <button type="submit"
                        class="px-5 py-2 rounded-xl text-xs font-bold text-white transition cursor-pointer hover:brightness-110"
                        style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%);">
                    Create Course &rarr;
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openNewCourseModal() {
    document.getElementById('coNew').classList.remove('hidden');
}
function closeNewCourseModal() {
    document.getElementById('coNew').classList.add('hidden');
}
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeNewCourseModal();
});
</script>
@endsection
