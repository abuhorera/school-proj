@extends('layouts.app')
@section('flash_handled', '1')

@section('title', 'Fees Carry Forward')

@section('content')
<div class="space-y-6">
    <div class="pb-4 border-b border-slate-200 flex items-center space-x-3">
        <div class="w-10 h-10 rounded-xl bg-amber-700 text-white flex items-center justify-center text-lg shadow-sm shrink-0" style="background: linear-gradient(135deg, #b45309 0%, #d97706 100%); color: #ffffff;">
            <i class="fa-solid fa-forward" style="color: #ffffff;"></i>
        </div>
        <div>
            <div class="text-[11px] font-bold text-amber-700 uppercase tracking-wider">Year-end</div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Fees Carry Forward</h1>
            <p class="text-xs text-slate-600 mt-0.5">Moves each student's unpaid fees of the closing session into one "Arrears" fee in the next session. The old fees stop showing as owed, so nothing is counted twice. Late fine already built up stays on the old fees and can still be collected.</p>
        </div>
    </div>

    @if($errors->any())<div class="rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs px-4 py-2">{{ $errors->first() }}</div>@endif
    @if($planError)<div class="rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs px-4 py-2">{{ $planError }}</div>@endif

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('fees.carry-forward') }}" class="grid grid-cols-1 md:grid-cols-5 gap-3 text-xs items-end">
            <div>
                <label class="block font-bold text-slate-700 mb-1">Carry from (closing session)</label>
                <select name="from_session_id" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50">
                    <option value="">Choose…</option>
                    @foreach($sessions as $s)<option value="{{ $s->id }}" {{ $from?->id === $s->id ? 'selected' : '' }}>{{ $s->name }}{{ $s->fees_locked_at ? ' (closed)' : '' }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Carry into (next session)</label>
                <select name="to_session_id" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50">
                    <option value="">Choose…</option>
                    @foreach($sessions as $s)<option value="{{ $s->id }}" {{ $to?->id === $s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach
                </select>
            </div>
            <label class="flex items-center space-x-2 text-slate-600 md:col-span-2"><input type="checkbox" name="include_left" value="1" {{ $includeLeft ? 'checked' : '' }} class="rounded border-slate-300"><span>Also carry students who have left</span></label>
            <div><button type="submit" class="w-full bg-slate-800 hover:bg-slate-900 text-white font-bold py-2 px-4 rounded-lg">Preview</button></div>
        </form>
    </div>

    @if($plan)
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden" id="carry-preview">
            <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <h3 class="font-bold text-sm text-slate-800">{{ $plan['rows']->count() }} student(s) · ₹{{ number_format($plan['total'], 2) }} would move from {{ $from->name }} to {{ $to->name }}</h3>
            </div>
            @if($plan['leavers']->count())
                <div class="px-5 py-2.5 bg-amber-50 border-b border-amber-200 text-xs text-amber-900">
                    {{ $plan['leavers']->count() }} student(s) who left owe ₹{{ number_format($plan['leavers_total'], 2) }} and are <strong>not</strong> included.
                    <a class="underline font-bold" href="{{ route('fees.write-offs') }}">Write them off</a> or tick "Also carry students who have left".
                </div>
            @endif
            <div class="overflow-x-auto max-h-96">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-slate-600 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200">
                        <tr><th class="py-2.5 px-4">Student</th><th class="py-2.5 px-4">Class</th><th class="py-2.5 px-4">Unpaid fees</th><th class="py-2.5 px-4 text-right">Carried</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($plan['rows']->take(200) as $r)
                            <tr>
                                <td class="py-2 px-4 font-bold text-slate-800">{{ $r['student']->first_name }} {{ $r['student']->last_name }} <span class="font-mono font-normal text-slate-500">{{ $r['student']->admission_no }}</span>@if($r['student']->status !== 'active')<span class="ml-1 bg-slate-200 text-slate-700 font-bold px-1.5 py-0.5 rounded text-[9px] uppercase">Left</span>@endif</td>
                                <td class="py-2 px-4 text-slate-600">{{ $r['student']->latestEnrollment?->schoolClass?->name ?? '—' }}</td>
                                <td class="py-2 px-4 text-slate-600">{{ $r['items']->map(fn ($a) => $a->feeMaster?->feeType?->name)->filter()->implode(', ') }}</td>
                                <td class="py-2 px-4 text-right font-mono font-bold">₹{{ number_format($r['amount'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @if($plan['rows']->count() > 200)<div class="px-5 py-2 text-xs text-slate-400">Showing the first 200; all {{ $plan['rows']->count() }} are carried.</div>@endif
            </div>
            @if($plan['rows']->count())
            @can('fees.configure')
            <form method="POST" action="{{ route('fees.carry-forward.run') }}" class="p-4 border-t border-slate-200 grid grid-cols-1 md:grid-cols-4 gap-3 text-xs items-end" onsubmit="return confirm('Carry ₹{{ number_format($plan['total'], 2) }} from {{ $plan['rows']->count() }} student(s) into {{ $to->name }}? This changes their fee records.')">
                @csrf
                <input type="hidden" name="from_session_id" value="{{ $from->id }}">
                <input type="hidden" name="to_session_id" value="{{ $to->id }}">
                @if($includeLeft)<input type="hidden" name="include_left" value="1">@endif
                <div>
                    <label class="block font-bold text-slate-700 mb-1" for="arrDue">Arrears due date</label>
                    <input id="arrDue" type="date" name="due_date" required value="{{ $suggestedDue }}" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50">
                </div>
                <label class="flex items-center space-x-2 text-slate-700 md:col-span-2"><input type="checkbox" name="lock_from" value="1" checked class="rounded border-slate-300"><span>Close {{ $from->name }} for fees afterwards (no more payments, assignments or price changes)</span></label>
                <div><button type="submit" class="w-full bg-amber-700 hover:bg-amber-800 text-white font-bold py-2 px-4 rounded-lg shadow-sm cursor-pointer">Carry forward</button></div>
            </form>
            @endcan
            @endif
        </div>
    @endif

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200"><h3 class="font-bold text-sm text-slate-800">Sessions</h3></div>
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-100 text-slate-600 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200">
                <tr><th class="py-2.5 px-4">Session</th><th class="py-2.5 px-4">Fees</th><th class="py-2.5 px-4 text-right"></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($sessions as $s)
                    <tr>
                        <td class="py-2 px-4 font-semibold text-slate-800">{{ $s->name }} <span class="text-slate-400 font-normal">{{ $s->start_date }} – {{ $s->end_date }}</span></td>
                        <td class="py-2 px-4">
                            @if($s->fees_locked_at)<span class="bg-slate-200 text-slate-700 font-bold px-2 py-0.5 rounded-full text-[10px]">Closed {{ \Carbon\Carbon::parse($s->fees_locked_at)->format('d M Y') }}</span>
                            @else<span class="bg-emerald-100 text-emerald-800 font-bold px-2 py-0.5 rounded-full text-[10px]">Open</span>@endif
                        </td>
                        <td class="py-2 px-4 text-right">
                            @if($s->fees_locked_at)
                                @can('fees.concession.approve')
                                <form method="POST" action="{{ route('fees.sessions.unlock', $s->id) }}" class="inline" onsubmit="return confirm('Open {{ $s->name }} for fees again?')">@csrf<button class="text-slate-600 underline font-semibold">Open again</button></form>
                                @endcan
                            @else
                                @can('fees.configure')
                                <form method="POST" action="{{ route('fees.sessions.lock', $s->id) }}" class="inline" onsubmit="return confirm('Close {{ $s->name }} for fees? No payments, new assignments or price changes will be possible on it.')">@csrf<button class="text-amber-700 underline font-semibold">Close for fees</button></form>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200"><h3 class="font-bold text-sm text-slate-800">Carry-forward runs</h3></div>
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-100 text-slate-600 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200">
                <tr><th class="py-2.5 px-4">From</th><th class="py-2.5 px-4">Into</th><th class="py-2.5 px-4 text-right">Students</th><th class="py-2.5 px-4 text-right">Amount</th><th class="py-2.5 px-4">Last run</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($history as $h)
                    <tr>
                        <td class="py-2 px-4">{{ $sessionNames[$h->from_session_id] ?? '#' . $h->from_session_id }}</td>
                        <td class="py-2 px-4">{{ $sessionNames[$h->to_session_id] ?? '#' . $h->to_session_id }}</td>
                        <td class="py-2 px-4 text-right font-mono">{{ $h->students }}</td>
                        <td class="py-2 px-4 text-right font-mono font-bold">₹{{ number_format($h->amount, 2) }}</td>
                        <td class="py-2 px-4 font-mono text-slate-500">{{ $h->last_run }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-6 text-center text-slate-400">Nothing has been carried forward yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
