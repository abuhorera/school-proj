@extends('layouts.app')

@section('title', 'My Daily Teaching Reports')

@section('content')
<div class="space-y-6">
    <!-- Top Banner -->
    <x-glass-banner
        theme="emerald"
        eyebrow="Faculty Daily Teaching Diary"
        :title="'Daily Reports — ' . ($staff ? $staff->full_name : $user->name)"
        :subtitle="'Record period-by-period topics taught, classwork, homework & attendance snapshot for today (' . \Carbon\Carbon::parse($today)->format('d M Y') . ').'"
        icon="fa-solid fa-book-open"
    >
        @if($staff)
        <x-slot:actions>
            <a href="{{ route('daily-reports.export', ['month' => $month, 'staff_id' => !$isScopedTeacher ? $staff->id : null]) }}"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full bg-white/95 hover:bg-white border border-emerald-200 text-emerald-700 font-bold text-xs shadow-xs transition">
                <i class="fa-solid fa-file-csv"></i>
                <span>Export CSV</span>
            </a>
            @if(!$isScopedTeacher)
                <a href="{{ route('daily-reports.admin') }}" class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full bg-white/95 hover:bg-white border border-indigo-200 text-indigo-700 font-bold text-xs shadow-xs transition">
                    <span>Admin Compliance View</span>
                </a>
            @endif
            <a href="{{ route('daily-reports.edit', ['date' => $today, 'staff_id' => !$isScopedTeacher ? $staff->id : null]) }}"
               class="inline-flex items-center space-x-1.5 px-5 py-2.5 rounded-full font-bold text-xs hover:brightness-110 transition whitespace-nowrap"
               style="background: linear-gradient(135deg, #059669 0%, #0d9488 100%); color: #ffffff; box-shadow: 0 8px 20px -4px rgba(16, 185, 129, 0.45);">
                <i class="fa-solid fa-pen-to-square"></i>
                <span>{{ $todayReport ? "Open Today's Report" : "Fill Today's Report" }}</span>
            </a>
        </x-slot:actions>
        @endif
    </x-glass-banner>

    @if(!$staff)
        <div class="p-6 bg-amber-50 border border-amber-200 rounded-2xl text-xs text-amber-900">
            <strong class="block text-sm">Staff Profile Not Linked</strong>
            Your login (<span class="font-mono">{{ $user->email }}</span>) is not linked to an HR Staff profile yet. Ask your School Admin to link it before filing Daily Reports.
        </div>
    @else
        <!-- Today's Status Card -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center space-x-2">
                    <span class="text-xs font-black uppercase tracking-wider text-slate-500">Today ({{ \Carbon\Carbon::parse($today)->format('l, d M Y') }})</span>
                    @php
                        $statusColors = [
                            'draft' => 'bg-amber-100 text-amber-800',
                            'submitted' => 'bg-indigo-100 text-indigo-800',
                            'approved' => 'bg-emerald-100 text-emerald-800',
                            'returned' => 'bg-rose-100 text-rose-800',
                        ];
                        $st = $todayReport?->status ?? 'not_started';
                    @endphp
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $statusColors[$st] ?? 'bg-slate-100 text-slate-600' }}">
                        {{ str_replace('_', ' ', $st) }}
                    </span>
                </div>
                <p class="text-xs text-slate-600">
                    Scheduled / Assigned Periods Today: <strong>{{ $todaySlots->count() }}</strong>
                    @if($todayReport)
                        • Logged Periods: <strong>{{ $todayReport->entries->count() }}</strong>
                    @endif
                </p>
                @if($todayReport && $todayReport->status === 'returned' && $todayReport->reviewer_remarks)
                    <div class="mt-2 p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-xs text-rose-800">
                        <strong>Reviewer Feedback:</strong> {{ $todayReport->reviewer_remarks }}
                    </div>
                @endif
            </div>

            <div class="flex items-center space-x-2">
                <a href="{{ route('daily-reports.edit', ['date' => $today, 'staff_id' => !$isScopedTeacher ? $staff->id : null]) }}"
                   class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded-xl text-xs transition">
                    {{ $todayReport ? ($todayReport->isEditableByTeacher() ? 'Continue / Edit Today' : 'View Submitted Report') : 'Start Today\'s Daily Log' }}
                </a>
                @if($todayReport)
                    <a href="{{ route('daily-reports.print', $todayReport->id) }}" target="_blank" class="px-3.5 py-2 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded-xl text-xs">
                        <i class="fa-solid fa-print mr-1"></i>Print
                    </a>
                @endif
            </div>
        </div>

        <!-- Monthly History Table -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="font-bold text-slate-800 text-sm">Monthly Daily Report Log</h3>
                    <p class="text-[11px] text-slate-500">Past submissions, admin approval status, and quick print links</p>
                </div>

                <form method="GET" action="{{ route('daily-reports.index') }}" class="flex items-center space-x-2 text-xs">
                    @if(!$isScopedTeacher)
                        <input type="hidden" name="staff_id" value="{{ $staff->id }}">
                    @endif
                    <input type="month" name="month" value="{{ $month }}" class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs">
                    <button type="submit" class="px-3 py-1.5 bg-slate-800 text-white font-bold rounded-lg text-xs cursor-pointer">Filter</button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-100">
                        <tr>
                            <th class="p-3.5">Date</th>
                            <th class="p-3.5 text-center">Periods Taught</th>
                            <th class="p-3.5">Subjects / Topics</th>
                            <th class="p-3.5 text-center">Status</th>
                            <th class="p-3.5">Reviewer Notes</th>
                            <th class="p-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($reports as $rep)
                        <tr class="hover:bg-slate-50">
                            <td class="p-3.5 font-bold text-slate-800 whitespace-nowrap">
                                {{ $rep->report_date?->format('d M Y') }}
                                <span class="block text-[10px] font-normal text-slate-400">{{ $rep->report_date?->format('l') }}</span>
                            </td>
                            <td class="p-3.5 text-center font-bold text-purple-700">{{ $rep->periods_taught }}/{{ $rep->periods_scheduled }}</td>
                            <td class="p-3.5">
                                @foreach($rep->entries->take(3) as $en)
                                    <div class="text-[11px] text-slate-700">
                                        <strong>{{ $en->subject?->name ?? 'Class' }}</strong> ({{ $en->schoolClass?->name }}): {{ \Illuminate\Support\Str::limit($en->topic_taught ?? '—', 45) }}
                                    </div>
                                @endforeach
                                @if($rep->entries->count() > 3)
                                    <span class="text-[10px] text-slate-400">+{{ $rep->entries->count() - 3 }} more</span>
                                @endif
                            </td>
                            <td class="p-3.5 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $statusColors[$rep->status] ?? 'bg-slate-100 text-slate-600' }}">
                                    {{ $rep->status }}
                                </span>
                            </td>
                            <td class="p-3.5 text-[11px] text-slate-500">{{ $rep->reviewer_remarks ?? '—' }}</td>
                            <td class="p-3.5 text-right space-x-1.5 whitespace-nowrap">
                                <a href="{{ route('daily-reports.edit', ['date' => $rep->report_date?->toDateString(), 'staff_id' => !$isScopedTeacher ? $staff->id : null]) }}"
                                   class="px-2.5 py-1 bg-purple-50 hover:bg-purple-100 text-purple-700 font-bold rounded text-[11px]">
                                    {{ $rep->isEditableByTeacher() ? 'Edit' : 'View' }}
                                </a>
                                <a href="{{ route('daily-reports.print', $rep->id) }}" target="_blank"
                                   class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded text-[11px]">
                                    Print
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-slate-400">No Daily Reports found for {{ $month }}.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
