@extends('layouts.app')

@section('title', 'Generate Fee Due Slips')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200">
        <div class="flex items-start gap-3.5">
            <div class="w-11 h-11 rounded-2xl flex items-center justify-center text-white shadow-sm shrink-0" style="background: linear-gradient(135deg, #b45309 0%, #d97706 100%);">
                <i class="fa-solid fa-file-invoice text-lg"></i>
            </div>
            <div>
                <div class="text-xs font-semibold text-amber-700 uppercase tracking-wider mb-1 flex items-center space-x-1.5">
                    <span>Monthly Billing</span>
                </div>
                <h1 class="text-2xl font-bold text-slate-800">Generate Fee Due Slips</h1>
                <p class="text-xs text-slate-500 mt-1">One slip per student with what is unpaid: arrears (due before the month) and fees due in the month. Slips are saved and can be reprinted.</p>
            </div>
        </div>
        <a href="{{ route('fees.due-slips-history') }}" class="bg-slate-800 hover:bg-slate-700 text-white font-medium text-xs px-3.5 py-2 rounded-lg shadow-sm transition flex items-center space-x-1.5">
            <i class="fa-solid fa-clock-rotate-left"></i>
            <span>Due Slip History</span>
        </a>
    </div>

    @if($errors->any())
        <div class="rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs px-4 py-2">{{ $errors->first() }}</div>
    @endif

    <!-- Filter Parameters (changing them reloads the preview below) -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <form action="{{ route('fees.due-slips') }}" method="GET" id="slipFilter" class="grid grid-cols-1 md:grid-cols-6 gap-4 text-xs">
            <div>
                <label class="block font-bold text-slate-700 mb-1" for="slipMonth">Billing Month</label>
                <input type="month" id="slipMonth" name="month" value="{{ $month->format('Y-m') }}" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Class</label>
                <select name="class_id" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50">
                    <option value="">All Classes</option>
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}" {{ request('class_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Section</label>
                <select name="section_id" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50">
                    <option value="">All Sections</option>
                    @foreach($classes as $c)
                        @foreach($c->sections as $sec)
                            <option value="{{ $sec->id }}" {{ request('section_id') == $sec->id ? 'selected' : '' }}>{{ $c->name }} – {{ $sec->name }}</option>
                        @endforeach
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Slip Basis</label>
                <select name="basis" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50">
                    <option value="both" {{ $basis === 'both' ? 'selected' : '' }}>Fees due this month + arrears</option>
                    <option value="arrears" {{ $basis === 'arrears' ? 'selected' : '' }}>Arrears only</option>
                    <option value="current" {{ $basis === 'current' ? 'selected' : '' }}>This month only</option>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1" for="slipPayBy">Pay By</label>
                <input type="date" id="slipPayBy" name="pay_by" value="{{ $payBy->toDateString() }}" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold py-2 px-4 rounded-lg border border-slate-300 transition">Preview</button>
            </div>
        </form>
    </div>

    <!-- Preview + generate -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <h3 class="font-bold text-sm text-slate-800">
                {{ $preview->count() }} student(s) to bill for {{ $month->format('F Y') }}
                <span class="text-slate-600 font-normal">· total ₹{{ number_format($preview->sum(fn ($r) => $r['slip']['total']), 2) }}</span>
            </h3>
            @if($preview->count())
                @can('fees.configure')
                <form action="{{ route('fees.due-slips.generate') }}" method="POST">
                    @csrf
                    <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
                    <input type="hidden" name="class_id" value="{{ request('class_id') }}">
                    <input type="hidden" name="section_id" value="{{ request('section_id') }}">
                    <input type="hidden" name="basis" value="{{ $basis }}">
                    <input type="hidden" name="pay_by" value="{{ $payBy->toDateString() }}">
                    <button type="submit" class="bg-amber-700 hover:bg-amber-800 text-white font-bold text-xs px-4 py-2 rounded-lg shadow-sm">
                        Generate &amp; Print {{ $preview->count() }} Slip(s)
                    </button>
                </form>
                @endcan
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-100 text-slate-600 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">Student</th>
                        <th class="py-3 px-4">Class</th>
                        <th class="py-3 px-4 text-right">Arrears</th>
                        <th class="py-3 px-4 text-right">This Month</th>
                        <th class="py-3 px-4 text-right">Total</th>
                        <th class="py-3 px-4">Slip</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($preview->take(100) as $row)
                        @php $st = $row['student']; @endphp
                        <tr>
                            <td class="py-2.5 px-4 font-bold text-slate-800">{{ $st->first_name }} {{ $st->last_name }} <span class="font-mono font-normal text-slate-400">{{ $st->admission_no }}</span></td>
                            <td class="py-2.5 px-4 text-slate-600">{{ $st->latestEnrollment?->schoolClass?->name ?? '—' }} {{ $st->latestEnrollment?->section?->name }}</td>
                            <td class="py-2.5 px-4 text-right font-mono">₹{{ number_format($row['slip']['previous'], 2) }}</td>
                            <td class="py-2.5 px-4 text-right font-mono">₹{{ number_format($row['slip']['current'], 2) }}</td>
                            <td class="py-2.5 px-4 text-right font-mono font-bold text-red-600">₹{{ number_format($row['slip']['total'], 2) }}</td>
                            <td class="py-2.5 px-4 text-slate-500 font-mono">{{ $existing[$st->id] ?? 'new' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-8 text-slate-400">Nobody has anything due for {{ $month->format('F Y') }} with these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @if($preview->count() > 100)<div class="px-5 py-2 text-xs text-slate-400">Showing the first 100; all {{ $preview->count() }} are generated.</div>@endif
        </div>
    </div>
</div>
@endsection
