@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', 'Evaluation Sessions - OSM')

@section('content')
<div class="space-y-6">
    @include('osm.partials.subnav')

    @if(session('success'))
    <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl flex items-center justify-between text-xs">
        <div class="flex items-center space-x-2">
            <i class="fa-solid fa-circle-check text-emerald-500 text-sm"></i>
            <span>{{ session('success') }}</span>
        </div>
        <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700"><i class="fa-solid fa-xmark"></i></button>
    </div>
    @endif

    <x-glass-banner
        theme="blue"
        eyebrow="Evaluation Sessions"
        title="Exam Paper Bundles & Sessions"
        subtitle="Manage subject evaluation sessions, upload scanned answer sheets, assign evaluators, and monitor completion."
        icon="fa-solid fa-layer-group"
    >
        <x-slot:actions>
            <a href="{{ route('osm.guide') }}"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full bg-white hover:bg-blue-50 text-blue-700 font-bold text-xs border border-blue-200/90 shadow-2xs transition whitespace-nowrap">
                <i class="fa-solid fa-circle-question text-[11px] text-blue-600"></i>
                <span>Guide</span>
            </a>
            <a href="{{ route('osm.sessions.create') }}"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full font-bold text-xs hover:brightness-110 transition whitespace-nowrap"
               style="background: linear-gradient(135deg, #1d4ed8 0%, #3b82f6 100%); color: #ffffff; box-shadow: 0 6px 16px -4px rgba(37, 99, 235, 0.45);">
                <i class="fa-solid fa-plus text-[11px]"></i>
                <span>New Session</span>
                <i class="fa-solid fa-chevron-right text-[10px] opacity-90"></i>
            </a>
        </x-slot:actions>
    </x-glass-banner>

    <!-- Filter Card -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5">
        <form method="GET" action="{{ route('osm.sessions') }}" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end text-xs">
            <div class="md:col-span-5 space-y-1">
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider">Status</label>
                <select name="status" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-blue-400 focus:ring-2 focus:ring-blue-500/20 outline-none transition">
                    <option value="All">All statuses</option>
                    <option value="Draft" {{ request('status') == 'Draft' ? 'selected' : '' }}>Draft</option>
                    <option value="Uploading" {{ request('status') == 'Uploading' ? 'selected' : '' }}>Uploading</option>
                    <option value="Ready" {{ request('status') == 'Ready' ? 'selected' : '' }}>Ready</option>
                    <option value="Evaluating" {{ request('status') == 'Evaluating' ? 'selected' : '' }}>Evaluating</option>
                    <option value="Moderation" {{ request('status') == 'Moderation' ? 'selected' : '' }}>Moderation</option>
                    <option value="Completed" {{ request('status') == 'Completed' ? 'selected' : '' }}>Completed</option>
                    <option value="Archived" {{ request('status') == 'Archived' ? 'selected' : '' }}>Archived</option>
                </select>
            </div>

            <div class="md:col-span-5 space-y-1">
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider">Class</label>
                <select name="class_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-blue-400 focus:ring-2 focus:ring-blue-500/20 outline-none transition">
                    <option value="All">All classes</option>
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}" {{ request('class_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <button type="submit"
                        class="w-full py-2 px-4 rounded-xl font-bold text-white transition flex items-center justify-center space-x-1.5 hover:brightness-110 cursor-pointer"
                        style="background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%);">
                    <i class="fa-solid fa-filter text-[11px]"></i>
                    <span>Filter</span>
                </button>
            </div>
        </form>
    </div>

    <!-- All Sessions Table -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center space-x-2">
                <i class="fa-solid fa-layer-group text-blue-600 text-sm"></i>
                <h3 class="text-sm font-black text-slate-800">All Evaluation Sessions</h3>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-white border border-slate-200 text-slate-600 font-bold text-[11px]">{{ $sessions->total() }} sessions</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] border-b border-slate-100">
                    <tr>
                        <th class="py-3 px-4">Session</th>
                        <th class="py-3 px-4">Class / Subject</th>
                        <th class="py-3 px-4 text-center">Sheets</th>
                        <th class="py-3 px-4">Progress</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($sessions as $sess)
                        @php
                            $total = $sess->total_sheets ?: 1;
                            $done = $sess->evaluated_sheets ?: 0;
                            $pct = min(100, round(($done / $total) * 100));
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3.5 px-4">
                                <a href="{{ route('osm.sessions.show', $sess->id) }}" class="font-bold text-slate-900 hover:text-blue-600 transition block">
                                    {{ $sess->title }}
                                </a>
                                <div class="mt-1 flex items-center gap-1.5 text-[11px] text-slate-400">
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-bold text-[10px]">Max {{ (int)$sess->total_marks }}</span>
                                    <span>&middot; Created {{ $sess->created_at->format('M d, Y') }}</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[10px]">
                                    {{ $sess->schoolClass?->name ?? 'Class XI' }} / {{ $sess->section?->name ?? 'A' }}
                                </span>
                                <div class="text-[11px] font-bold text-slate-600 mt-1">{{ $sess->subject?->name ?? 'English Core' }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-center font-bold text-slate-800">
                                {{ $sess->total_sheets }}
                            </td>
                            <td class="py-3.5 px-4 min-w-[140px]">
                                <div class="flex justify-between text-[11px] mb-1">
                                    <span class="text-slate-500">{{ $done }}/{{ $sess->total_sheets }}</span>
                                    <span class="font-bold text-slate-700">{{ $pct }}%</span>
                                </div>
                                <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                    <div class="{{ $pct == 100 ? 'bg-emerald-500' : 'bg-blue-500' }} h-1.5 rounded-full" style="width: {{ $pct }}%;"></div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($sess->status == 'Completed')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">
                                        <i class="fa-solid fa-circle-check mr-1"></i> Completed
                                    </span>
                                @elseif($sess->status == 'Evaluating')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                        <i class="fa-solid fa-spinner fa-spin mr-1"></i> Evaluating
                                    </span>
                                @elseif($sess->status == 'Moderation')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-700">
                                        <i class="fa-solid fa-scale-balanced mr-1"></i> Moderation
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">
                                        {{ $sess->status }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('osm.sessions.show', $sess->id) }}"
                                       class="px-2.5 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-[11px] transition inline-flex items-center space-x-1" title="View Workbench">
                                        <i class="fa-solid fa-eye text-[10px]"></i>
                                        <span>View</span>
                                    </a>
                                    <a href="{{ route('osm.sessions.edit', $sess->id) }}"
                                       class="p-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 transition" title="Edit Session">
                                        <i class="fa-solid fa-pen text-[11px]"></i>
                                    </a>
                                    <form action="{{ route('osm.sessions.destroy', $sess->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete this evaluation session?');">
                                        @csrf
                                        <button type="submit" class="p-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 transition cursor-pointer" title="Delete">
                                            <i class="fa-solid fa-trash-can text-[11px]"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <i class="fa-solid fa-inbox text-3xl mb-2 block text-slate-300"></i>
                                <p class="text-xs font-medium">No evaluation sessions found.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($sessions->hasPages())
            <div class="px-5 py-3 bg-slate-50/50 border-t border-slate-100">
                {{ $sessions->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
