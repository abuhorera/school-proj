@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/courses.css') }}">

<div class="content-wrapper p-4">
    <div class="container-fluid">
        @include('courses._header', [
            'title' => 'Online Courses',
            'subtitle' => 'Self-paced courses for your students and staff — video, notes and PDFs, with honest progress tracking.',
            'actions' => '<button type="button" onclick="openNewCourseModal()" class="px-3.5 py-1.5 rounded-lg text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition"><i class="fa-solid fa-plus mr-1"></i> New course</button>'
        ])

        <!-- Stats Bar -->
        <div class="flex items-center space-x-6 py-2 px-4 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium text-slate-600 mb-4 overflow-x-auto">
            <div><b class="text-slate-800 text-sm font-black">{{ $publishedCount }}</b> published courses</div>
            <div class="text-slate-300">·</div>
            <div><b class="text-slate-800 text-sm font-black">{{ $totalLearners }}</b> learners enrolled</div>
            <div class="text-slate-300">·</div>
            <div><b class="text-slate-800 text-sm font-black">{{ $activeWeek }}</b> studied in the last 7 days</div>
            <div class="text-slate-300">·</div>
            <div><b class="text-slate-800 text-sm font-black">0</b> completed this month</div>
            <div class="text-slate-300">·</div>
            <div><b class="text-rose-600 text-sm font-black">{{ $overdueCount }}</b> overdue required courses</div>
        </div>

        <!-- Filter Pills & Search Bar -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-4">
            <div class="flex items-center space-x-1">
                <a href="{{ route('courses.index', ['status' => 'all', 'category_id' => $categoryId]) }}" class="px-3 py-1 rounded-lg text-xs font-bold transition {{ $status === 'all' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    All {{ $allCount }}
                </a>
                <a href="{{ route('courses.index', ['status' => 'draft', 'category_id' => $categoryId]) }}" class="px-3 py-1 rounded-lg text-xs font-bold transition {{ $status === 'draft' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    Draft {{ $draftCount }}
                </a>
                <a href="{{ route('courses.index', ['status' => 'published', 'category_id' => $categoryId]) }}" class="px-3 py-1 rounded-lg text-xs font-bold transition {{ $status === 'published' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    Published {{ $publishedCount }}
                </a>
            </div>

            <form action="{{ route('courses.index') }}" method="GET" class="flex items-center space-x-2">
                <input type="hidden" name="status" value="{{ $status }}">
                <select name="category_id" onchange="this.form.submit()" class="text-xs py-1.5 px-3 rounded-lg border border-slate-300 bg-white text-slate-700 font-medium focus:ring-2 focus:ring-indigo-500">
                    <option value="">All categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ $categoryId == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>

                <div class="relative">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Search courses…" class="text-xs py-1.5 pl-8 pr-3 rounded-lg border border-slate-300 bg-white text-slate-700 focus:ring-2 focus:ring-indigo-500 w-48 md:w-56">
                    <i class="fa-solid fa-search absolute left-2.5 top-2.5 text-slate-400 text-xs"></i>
                </div>
            </form>
        </div>

        <!-- Courses Catalog Table -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-bold uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="p-3 w-10">#</th>
                            <th class="p-3">Course</th>
                            <th class="p-3">Instructors</th>
                            <th class="p-3">For</th>
                            <th class="p-3 text-center">Lessons</th>
                            <th class="p-3 text-center">Learners</th>
                            <th class="p-3 text-center">Completed</th>
                            <th class="p-3 text-center">Status</th>
                            <th class="p-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                        @forelse($courses as $idx => $c)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="p-3 text-slate-400 font-mono text-[11px]">{{ $idx + 1 }}</td>
                                <td class="p-3">
                                    <a href="{{ route('courses.edit', $c->id) }}" class="font-bold text-slate-900 hover:text-indigo-600 text-sm">
                                        {{ $c->title }}
                                    </a>
                                    <div class="text-[11px] text-slate-400 mt-0.5">
                                        {{ $c->category_name ?? 'No category' }} · {{ ucfirst(str_replace('_', ' ', $c->level)) }}
                                    </div>
                                </td>
                                <td class="p-3 text-slate-700">
                                    {{ $c->lead_instructor_name ?? '—' }}
                                </td>
                                <td class="p-3">
                                    <div class="font-bold text-slate-800">{{ $c->audience_label }}</div>
                                    @if($c->pricing_type === 'paid')
                                        <div class="text-[10px] font-black text-emerald-600">₹{{ number_format($c->price, 2) }}</div>
                                    @endif
                                </td>
                                <td class="p-3 text-center font-bold text-slate-800">
                                    {{ $c->lessons_count }}
                                </td>
                                <td class="p-3 text-center font-bold text-slate-800">
                                    <a href="{{ route('courses.edit', ['id' => $c->id, 'tab' => 'learners']) }}" class="hover:underline">
                                        {{ $c->learners_count }}
                                    </a>
                                </td>
                                <td class="p-3 text-center font-bold text-slate-600">
                                    {{ $c->completed_pct }}%
                                </td>
                                <td class="p-3 text-center">
                                    @if($c->status === 'published')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800">
                                            Published
                                        </span>
                                    @elseif($c->status === 'draft')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-slate-100 text-slate-700">
                                            Draft
                                        </span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-800">
                                            Archived
                                        </span>
                                    @endif
                                </td>
                                <td class="p-3 text-right">
                                    <div class="inline-flex items-center space-x-1.5">
                                        <a href="{{ route('courses.preview', $c->id) }}" title="Preview as learner" class="p-1.5 rounded-lg text-slate-500 hover:text-indigo-600 hover:bg-slate-100">
                                            <i class="fa-solid fa-play"></i>
                                        </a>
                                        <a href="{{ route('courses.edit', $c->id) }}" title="Edit course" class="p-1.5 rounded-lg text-slate-500 hover:text-indigo-600 hover:bg-slate-100">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                        <form action="{{ route('courses.duplicate', $c->id) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" title="Duplicate" class="p-1.5 rounded-lg text-slate-500 hover:text-indigo-600 hover:bg-slate-100">
                                                <i class="fa-solid fa-copy"></i>
                                            </button>
                                        </form>
                                        <form action="{{ route('courses.destroy', $c->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete this course?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Delete" class="p-1.5 rounded-lg text-slate-500 hover:text-rose-600 hover:bg-slate-100">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="p-8 text-center text-slate-400">
                                    <i class="fa-solid fa-graduation-cap text-3xl mb-2 text-slate-300"></i>
                                    <div>No courses match your filter.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal: New Course (coNew) -->
<div id="coNew" class="modal fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs hidden">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg p-6 overflow-hidden">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
            <h3 class="text-base font-bold text-slate-800">New course</h3>
            <button type="button" onclick="closeNewCourseModal()" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
        </div>

        <form action="{{ route('courses.store') }}" method="POST">
            @csrf
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Title *</label>
                    <input type="text" name="title" required placeholder="e.g. Python for Beginners" class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-indigo-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">One-line summary</label>
                    <input type="text" name="subtitle" placeholder="e.g. Write your first programs at your own pace" class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-indigo-500">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Level</label>
                        <select name="level" class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-indigo-500 bg-white">
                            <option value="beginner">Beginner</option>
                            <option value="intermediate">Intermediate</option>
                            <option value="advanced">Advanced</option>
                            <option value="all_levels">All levels</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Category</label>
                        <select name="category_id" class="w-full text-xs py-2 px-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-indigo-500 bg-white">
                            <option value="">None</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="mt-6 flex items-center justify-end space-x-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeNewCourseModal()" class="px-4 py-2 rounded-lg text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-lg text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm">Create course &rarr;</button>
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
</script>
@endsection

