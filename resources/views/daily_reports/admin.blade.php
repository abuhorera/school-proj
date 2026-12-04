@extends('layouts.app')

@section('title', 'Daily Teacher Reports — Admin Oversight')
@section('flash_success_handled', '1')

@section('content')
<div class="space-y-6">
    @if(session('success'))
        <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-semibold flex items-center space-x-2">
            <i class="fa-solid fa-circle-check text-emerald-600"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- Header & Filters -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-black text-slate-900">Daily Teacher Reports — Compliance &amp; Review</h2>
            <p class="text-xs text-slate-500">Track period-by-period faculty submissions, identify pending teachers, and approve or return daily teaching logs ({{ \Carbon\Carbon::parse($date)->format('l, d M Y') }}).</p>
        </div>

        <form method="GET" action="{{ route('daily-reports.admin') }}" class="flex flex-wrap items-center gap-2 text-xs">
            <input type="date" name="date" value="{{ $date }}" class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg font-semibold">
            <button type="submit" class="px-4 py-1.5 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded-lg cursor-pointer">Load Date</button>
            <a href="{{ route('daily-reports.export', ['date' => $date]) }}" class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-lg">
                <i class="fa-solid fa-file-csv mr-1"></i>Export CSV
            </a>
        </form>
    </div>

    <!-- Summary KPI Strip -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="text-[10px] font-bold uppercase text-slate-400">Teaching Faculty</div>
            <div class="text-2xl font-black text-slate-800 mt-1">{{ $stats['teachers'] }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-indigo-200/80 shadow-xs">
            <div class="text-[10px] font-bold uppercase text-indigo-500">Submitted / Approved</div>
            <div class="text-2xl font-black text-indigo-700 mt-1">{{ $stats['submitted'] }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-emerald-200/80 shadow-xs">
            <div class="text-[10px] font-bold uppercase text-emerald-600">Approved</div>
            <div class="text-2xl font-black text-emerald-700 mt-1">{{ $stats['approved'] }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-amber-200/80 shadow-xs">
            <div class="text-[10px] font-bold uppercase text-amber-600">Saved Draft</div>
            <div class="text-2xl font-black text-amber-700 mt-1">{{ $stats['draft'] }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-rose-200/80 shadow-xs">
            <div class="text-[10px] font-bold uppercase text-rose-600">Not Submitted</div>
            <div class="text-2xl font-black text-rose-700 mt-1">{{ $stats['missing'] }}</div>
        </div>
    </div>

    <!-- Faculty Compliance Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                    <tr>
                        <th class="p-3.5">Teacher</th>
                        <th class="p-3.5 text-center">Periods</th>
                        <th class="p-3.5 text-center">Status</th>
                        <th class="p-3.5">Topics &amp; Homework Summary</th>
                        <th class="p-3.5">Admin Review Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($teacherRows as $tr)
                        @php
                            $st = $tr['staff'];
                            $rep = $tr['report'];
                            $badge = [
                                'approved' => 'bg-emerald-100 text-emerald-800',
                                'submitted' => 'bg-indigo-100 text-indigo-800',
                                'draft' => 'bg-amber-100 text-amber-800',
                                'returned' => 'bg-rose-100 text-rose-800',
                                'missing' => 'bg-slate-100 text-slate-500',
                            ][$tr['status']] ?? 'bg-slate-100 text-slate-600';
                        @endphp
                        <tr class="hover:bg-slate-50/60 align-top">
                            <td class="p-3.5 whitespace-nowrap">
                                <div class="font-bold text-slate-900">{{ $st->full_name }}</div>
                                <div class="text-[10px] text-slate-400">
                                    {{ $st->employee_id }} • {{ $st->designation ?? 'Teacher' }}
                                    @if($tr['is_present'])
                                        <span class="ml-1 text-emerald-600 font-bold">• Present</span>
                                    @endif
                                </div>
                            </td>
                            <td class="p-3.5 text-center font-bold text-slate-700">
                                {{ $tr['taught_periods'] }} / {{ $tr['scheduled_periods'] }}
                            </td>
                            <td class="p-3.5 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $badge }}">{{ $tr['status'] }}</span>
                            </td>
                            <td class="p-3.5 max-w-md">
                                @if($rep && $rep->entries->isNotEmpty())
                                    <div class="space-y-1">
                                        @foreach($rep->entries as $en)
                                            <div class="text-[11px] bg-slate-50 px-2 py-1 rounded border border-slate-100">
                                                <strong>{{ $en->period_label }}</strong> • {{ $en->schoolClass?->name }}{{ $en->section ? '-' . $en->section->name : '' }} ({{ $en->subject?->name ?? 'General' }}):
                                                <span class="text-slate-700">{{ $en->topic_taught ?: 'No topic text' }}</span>
                                                @if($en->homework_assigned)
                                                    <span class="block text-[10px] text-indigo-700">HW: {{ \Illuminate\Support\Str::limit($en->homework_assigned, 60) }}</span>
                                                @endif
                                            </div>
                                        @endforeach
                                        @if($rep->day_summary)
                                            <div class="text-[10px] text-slate-500 italic">Note: {{ $rep->day_summary }}</div>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-slate-400 italic">No entries logged for this date.</span>
                                @endif
                            </td>
                            <td class="p-3.5 space-y-2">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <a href="{{ route('daily-reports.edit', ['date' => $date, 'staff_id' => $st->id]) }}" class="px-2.5 py-1 bg-purple-50 hover:bg-purple-100 text-purple-700 font-bold rounded text-[11px]">
                                        Open / Edit
                                    </a>
                                    @if($rep)
                                        <a href="{{ route('daily-reports.print', $rep->id) }}" target="_blank" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded text-[11px]">
                                            Print
                                        </a>
                                    @endif
                                </div>

                                @if($rep)
                                    <form method="POST" action="{{ route('daily-reports.review', $rep->id) }}" class="space-y-1.5 pt-1 border-t border-slate-100">
                                        @csrf
                                        <input type="text" name="reviewer_remarks" value="{{ $rep->reviewer_remarks }}" placeholder="Reviewer note (optional)..." class="w-full px-2 py-1 text-[11px] bg-white border border-slate-200 rounded">
                                        <div class="flex items-center space-x-1.5">
                                            <button type="submit" name="decision" value="approve" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded text-[10px] cursor-pointer">
                                                Approve
                                            </button>
                                            <button type="submit" name="decision" value="return" class="px-2.5 py-1 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded text-[10px] cursor-pointer">
                                                Return
                                            </button>
                                        </div>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-8 text-center text-slate-400">No active teaching faculty found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
