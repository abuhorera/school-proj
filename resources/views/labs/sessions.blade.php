@extends('layouts.app')

@section('title', 'Practical Register - Labs')

@section('content')
<div class="px-4 py-3 space-y-6">
    @include('labs._header', [
        'title' => 'Practical Register',
        'subtitle' => 'Comprehensive log of every lab session, experiment topic, class attendance, and supervising teacher.',
        'hideSetupBtn' => true
    ])

    <!-- 4 KPI Stat Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs flex items-start justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">This Week</div>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ $practicalsThisWeek }}</div>
                <div class="text-[11px] text-slate-500 mt-1">Practicals logged</div>
            </div>
            <span class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0"><i class="fa-solid fa-calendar-week"></i></span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs flex items-start justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">This Month</div>
                <div class="text-2xl font-black text-emerald-600 mt-1">{{ $practicalsThisMonth }}</div>
                <div class="text-[11px] text-slate-500 mt-1">Total lab sessions</div>
            </div>
            <span class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0"><i class="fa-solid fa-book-open"></i></span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs flex items-start justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Student Visits</div>
                <div class="text-2xl font-black text-blue-600 mt-1">{{ $studentVisitsThisMonth }}</div>
                <div class="text-[11px] text-slate-500 mt-1">Attendance headcounts</div>
            </div>
            <span class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0"><i class="fa-solid fa-user-graduate"></i></span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs flex items-start justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Labs Used</div>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ $labsUsedThisMonth }}</div>
                <div class="text-[11px] text-slate-500 mt-1">Active this month</div>
            </div>
            <span class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0"><i class="fa-solid fa-flask"></i></span>
        </div>
    </div>

    <!-- Practical Register Panel -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-book-open text-indigo-600 text-sm"></i>
                <h2 class="text-sm font-black text-slate-800">Practical Sessions Log</h2>
            </div>
            <a href="{{ route('labs.sessions.create') }}"
               class="px-4 py-2 rounded-xl text-xs font-bold text-white transition inline-flex items-center gap-1.5 hover:brightness-110"
               style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%); box-shadow: 0 4px 12px -2px rgba(234, 88, 12, 0.35);">
                <i class="fa-solid fa-plus"></i> Log a Practical
            </a>
        </div>

        <!-- 6-Field Filter Bar -->
        <form method="GET" action="{{ route('labs.sessions') }}"
              class="p-4 bg-slate-50/40 border-b border-slate-100 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 items-center text-xs">
            <select name="lab" class="lg:col-span-2 py-2 px-3 rounded-xl border border-slate-200 bg-white">
                <option value="">All labs</option>
                @foreach($labs as $l)
                    <option value="{{ $l->id }}" {{ request('lab') == $l->id ? 'selected' : '' }}>{{ $l->name }}</option>
                @endforeach
            </select>

            <select name="section" class="lg:col-span-2 py-2 px-3 rounded-xl border border-slate-200 bg-white">
                <option value="">All classes</option>
                @foreach($sections as $sec)
                    <option value="{{ $sec->id }}" {{ request('section') == $sec->id ? 'selected' : '' }}>
                        {{ $sec->class->name ?? '' }} ({{ $sec->name }})
                    </option>
                @endforeach
            </select>

            <select name="subject" class="lg:col-span-2 py-2 px-3 rounded-xl border border-slate-200 bg-white">
                <option value="">All subjects</option>
                @foreach($subjects as $sub)
                    <option value="{{ $sub->id }}" {{ request('subject') == $sub->id ? 'selected' : '' }}>{{ $sub->name }}</option>
                @endforeach
            </select>

            <select name="teacher" class="lg:col-span-2 py-2 px-3 rounded-xl border border-slate-200 bg-white">
                <option value="">All teachers</option>
                @foreach($teachers as $t)
                    <option value="{{ $t->id }}" {{ request('teacher') == $t->id ? 'selected' : '' }}>{{ $t->first_name }} {{ $t->last_name }}</option>
                @endforeach
            </select>

            <div class="lg:col-span-3 grid grid-cols-2 gap-2">
                <input type="date" name="from" value="{{ request('from') }}" class="py-2 px-2.5 rounded-xl border border-slate-200 bg-white" title="From date">
                <input type="date" name="to" value="{{ request('to') }}" class="py-2 px-2.5 rounded-xl border border-slate-200 bg-white" title="To date">
            </div>

            <button type="submit" class="lg:col-span-1 py-2 px-3 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold cursor-pointer">
                Filter
            </button>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3 w-12">#</th>
                        <th class="px-4 py-3">Date &amp; Slot</th>
                        <th class="px-4 py-3">Lab</th>
                        <th class="px-4 py-3">Class / Batch</th>
                        <th class="px-4 py-3">Experiment / Topic</th>
                        <th class="px-4 py-3">Teacher</th>
                        <th class="px-4 py-3 text-center">Present</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                    @forelse($sessions as $index => $s)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-3.5 text-slate-400 font-mono text-[11px]">{{ $sessions->firstItem() + $index }}</td>
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-slate-900">{{ $s->session_date->format('d M Y') }}</div>
                                <div class="text-[11px] text-slate-400">
                                    {{ $s->session_date->format('l') }}
                                    @if($s->start_time) · {{ $s->start_time }}–{{ $s->end_time }}@endif
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                @if($s->lab)
                                    <a href="{{ route('labs.show', $s->lab->id) }}" class="font-bold text-indigo-700 hover:underline">{{ $s->lab->name }}</a>
                                    <div class="text-[11px] text-slate-400">{{ $s->lab->code }} · {{ $s->lab->floor }}</div>
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-slate-800">{{ $s->section ? $s->section->class->name . ' (' . $s->section->name . ')' : $s->class_name }}</div>
                                @if($s->batch)
                                    <div class="text-[11px] text-slate-400">{{ $s->batch->name }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-slate-900">{{ $s->experiment }}</div>
                                @if($s->notes)
                                    <div class="text-[11px] text-slate-400 mt-0.5">{{ Str::limit($s->notes, 60) }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                @if($s->teacher)
                                    <div class="font-semibold text-slate-800">{{ $s->teacher->first_name }} {{ $s->teacher->last_name }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $s->teacher->designation }}</div>
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-black">{{ $s->present_count }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('labs.sessions.edit', $s->id) }}"
                                       class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-bold transition">
                                        <i class="fa-solid fa-pen-to-square mr-1"></i> Edit
                                    </a>
                                    <form action="{{ route('labs.sessions.destroy', $s->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete this practical log?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 inline-flex items-center justify-center cursor-pointer transition">
                                            <i class="fa-solid fa-trash text-[11px]"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-slate-400">
                                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2.5 text-lg">
                                    <i class="fa-solid fa-book-open"></i>
                                </div>
                                <div class="font-bold text-slate-700 text-sm">No practical sessions logged matching filter</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($sessions->hasPages())
            <div class="px-6 py-3.5 bg-slate-50/70 border-t border-slate-100">
                {{ $sessions->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
