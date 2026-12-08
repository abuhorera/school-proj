@extends('layouts.app')

@section('title', 'Due Slip Generation History')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200">
        <div class="flex items-start gap-3.5">
            <div class="w-11 h-11 rounded-2xl flex items-center justify-center text-white shadow-sm shrink-0" style="background: linear-gradient(135deg, #b45309 0%, #d97706 100%);">
                <i class="fa-solid fa-clock-rotate-left text-lg"></i>
            </div>
            <div>
                <div class="text-xs font-semibold text-amber-700 uppercase tracking-wider mb-1 flex items-center space-x-1.5">
                    <span>Historical Due Records</span>
                </div>
                <h1 class="text-2xl font-bold text-slate-800">Due Slip History &amp; Archive</h1>
                <p class="text-xs text-slate-500 mt-1">Every generated due slip. Reprint shows the amounts as they were when the slip was made.</p>
            </div>
        </div>
        <a href="{{ route('fees.due-slips') }}" class="bg-amber-700 hover:bg-amber-800 text-white font-medium text-xs px-3.5 py-2 rounded-lg shadow-sm transition flex items-center space-x-1.5">
            <i class="fa-solid fa-plus"></i>
            <span>Generate New Slips</span>
        </a>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <h3 class="font-bold text-sm text-slate-800">Archived Due Slips (Total: {{ $history->total() }})</h3>
            <form method="GET" action="{{ route('fees.due-slips-history') }}" class="flex items-center space-x-2 text-xs">
                <select name="month" class="border border-slate-300 rounded-lg p-1.5 bg-white" onchange="this.form.submit()">
                    <option value="">All months</option>
                    @foreach($months as $m)<option value="{{ $m }}" {{ request('month') === $m ? 'selected' : '' }}>{{ $m }}</option>@endforeach
                </select>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-100 text-slate-600 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">Slip Code</th>
                        <th class="py-3 px-4">Student</th>
                        <th class="py-3 px-4">Class &amp; Section</th>
                        <th class="py-3 px-4">Month</th>
                        <th class="py-3 px-4">Basis</th>
                        <th class="py-3 px-4 text-right">Arrears</th>
                        <th class="py-3 px-4 text-right">This Month</th>
                        <th class="py-3 px-4 text-right">Total Due</th>
                        <th class="py-3 px-4">Generated On</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($history as $h)
                    <tr class="hover:bg-slate-50 transition">
                        <td class="py-3 px-4 font-mono font-bold text-amber-700">{{ $h->slip_code }}</td>
                        <td class="py-3 px-4 font-bold text-slate-800">{{ $h->student?->first_name }} {{ $h->student?->last_name }} <span class="font-mono font-normal text-slate-500">{{ $h->student?->admission_no }}</span></td>
                        <td class="py-3 px-4 text-slate-700">{{ $h->student?->latestEnrollment?->schoolClass?->name ?? '—' }} {{ $h->student?->latestEnrollment?->section?->name }}</td>
                        <td class="py-3 px-4"><span class="bg-slate-100 text-slate-700 px-2 py-0.5 rounded text-[10px] font-semibold">{{ $h->month }}</span></td>
                        <td class="py-3 px-4 text-slate-600">{{ $h->basis }}</td>
                        <td class="py-3 px-4 text-right text-slate-600 font-medium">₹{{ number_format($h->previous_due, 2) }}</td>
                        <td class="py-3 px-4 text-right text-slate-600 font-medium">₹{{ number_format($h->current_due, 2) }}</td>
                        <td class="py-3 px-4 text-right font-bold text-red-600">₹{{ number_format($h->total_due, 2) }}</td>
                        <td class="py-3 px-4 text-slate-500 font-mono">{{ $h->generated_on?->format('Y-m-d') }}</td>
                        <td class="py-3 px-4 text-right whitespace-nowrap">
                            <a href="{{ route('fees.due-slips.print', ['ids' => $h->id]) }}" class="text-blue-600 hover:text-blue-800 font-semibold mr-2">Reprint</a>
                            @can('fees.configure')
                            <form action="{{ route('fees.reminders') }}" method="POST" class="inline">
                                @csrf
                                <input type="hidden" name="student_ids[]" value="{{ $h->student_id }}">
                                <button type="submit" class="text-emerald-700 hover:text-emerald-800 font-semibold" title="Queues a reminder; sent once a WhatsApp provider is connected">Remind</button>
                            </form>
                            @endcan
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="text-center py-6 text-slate-500">No due slips have been generated yet.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($history->hasPages())<div class="px-5 py-3 border-t border-slate-100 text-xs">{{ $history->links() }}</div>@endif
    </div>
</div>
@endsection
