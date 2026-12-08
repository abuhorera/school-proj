@extends('layouts.app')

@section('title', 'Course Categories - Online Courses & LMS')

@section('content')
<link rel="stylesheet" href="{{ asset('css/courses.css') }}">

<div class="px-4 py-3 space-y-6">
    @include('courses._header', [
        'title' => 'Course Category Taxonomy',
        'subtitle' => 'Organize courses by subject track, rename categories inline, control visibility, and sort order.',
        'activeTab' => 'categories'
    ])

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left 8 Cols: Categories Management Table -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-tags text-indigo-600 text-sm"></i>
                    <h2 class="text-sm font-black text-slate-800">All Categories</h2>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[11px] font-bold">
                    {{ $categories->count() }} categories
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                        <tr>
                            <th class="px-5 py-3 w-12">#</th>
                            <th class="px-4 py-3">Category Name, Order &amp; Visibility</th>
                            <th class="px-4 py-3 text-center">Courses</th>
                            <th class="px-5 py-3 text-right">Delete</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                        @forelse($categories as $index => $cat)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-5 py-3.5 text-slate-400 font-mono text-[11px]">{{ $index + 1 }}</td>
                                <td class="px-4 py-3">
                                    <form action="{{ route('courses.categories.update', $cat->id) }}" method="POST" class="flex flex-wrap items-center gap-2.5">
                                        @csrf
                                        @method('PUT')
                                        <input type="text" name="name" value="{{ $cat->name }}" required
                                               class="flex-1 min-w-[180px] max-w-xs text-xs py-1.5 px-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none font-bold text-slate-800">
                                        <input type="number" name="sort" value="{{ $cat->sort }}" title="Sort Order"
                                               class="w-16 text-xs py-1.5 px-2 rounded-xl border border-slate-200 bg-slate-50 text-center font-bold">
                                        <label class="inline-flex items-center cursor-pointer gap-1.5" title="Show in catalog filters">
                                            <input type="checkbox" name="is_active" value="1" {{ $cat->is_active ? 'checked' : '' }} onchange="this.form.submit()" class="sr-only peer">
                                            <div class="w-9 h-5 bg-slate-200 peer-checked:bg-emerald-500 rounded-full relative transition after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:after:translate-x-4"></div>
                                            <span class="text-[11px] font-semibold text-slate-500">{{ $cat->is_active ? 'Visible' : 'Hidden' }}</span>
                                        </label>
                                        <button type="submit" title="Save Changes"
                                                class="px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-[11px] font-bold transition cursor-pointer">
                                            <i class="fa-solid fa-floppy-disk mr-1"></i> Save
                                        </button>
                                    </form>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-800 font-bold text-[11px]">{{ $cat->courses_count }}</span>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    @if($cat->courses_count == 0)
                                        <form action="{{ route('courses.categories.destroy', $cat->id) }}" method="POST" onsubmit="return confirm('Delete category?');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Delete"
                                                    class="w-8 h-8 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 inline-flex items-center justify-center cursor-pointer transition">
                                                <i class="fa-solid fa-trash text-xs"></i>
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-[11px] font-semibold text-slate-400" title="Cannot delete category with active courses">In use</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-12 text-center text-slate-400">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2.5 text-lg">
                                        <i class="fa-solid fa-folder-open"></i>
                                    </div>
                                    <div class="font-bold text-slate-700 text-sm">No course categories found</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right 4 Cols: Add Category Card -->
        <div class="lg:col-span-4">
            <form action="{{ route('courses.categories.store') }}" method="POST"
                  class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                @csrf
                <div class="px-5 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-plus"></i>
                    </span>
                    <h2 class="text-sm font-black text-slate-800">Add Category</h2>
                </div>

                <div class="p-5 space-y-4 text-xs">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Category Name <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" required placeholder="e.g. Artificial Intelligence &amp; Robotics"
                               class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Display Sort Order</label>
                        <input type="number" name="sort" value="{{ $categories->count() + 1 }}"
                               class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                    </div>

                    <button type="submit"
                            class="w-full py-2.5 px-4 rounded-xl text-xs font-bold text-white transition cursor-pointer hover:brightness-110"
                            style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%); box-shadow: 0 4px 12px -2px rgba(79, 70, 229, 0.35);">
                        <i class="fa-solid fa-plus mr-1.5"></i> Add Category
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
