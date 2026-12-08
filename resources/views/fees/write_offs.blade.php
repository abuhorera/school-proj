@extends('layouts.app')

@section('title', 'Fee Write-offs')

@section('content')
<div class="space-y-6">
    <div class="pb-4 border-b border-slate-200 flex items-start gap-3.5">
        <div class="w-11 h-11 rounded-2xl flex items-center justify-center text-white shadow-sm shrink-0" style="background: linear-gradient(135deg, #be123c 0%, #e11d48 100%);">
            <i class="fa-solid fa-eraser text-lg"></i>
        </div>
        <div>
            <div class="text-xs font-semibold text-rose-700 uppercase tracking-wider mb-1">Dues not collected</div>
            <h1 class="text-2xl font-bold text-slate-800">Fee Write-offs</h1>
            <p class="text-xs text-slate-500 mt-1">Clears unpaid fees (and the late fine on them) that the school will not collect. It needs a reason and, unless you are an approver, a second person's approval. Every write-off stays on record; it cannot be undone from here.</p>
        </div>
    </div>

    @if($errors->any())<div class="rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs px-4 py-2">{{ $errors->first() }}</div>@endif

    @can('fees.concession.approve')
        @if($pending->count())
            <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-xs space-y-2" id="pending-writeoffs">
                <div class="font-bold text-amber-900">{{ $pending->count() }} write-off request(s) waiting for your decision</div>
                @foreach($pending as $w)
                    <div class="bg-white rounded-lg border border-amber-200 p-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-bold">{{ $w->student?->first_name }} {{ $w->student?->last_name }}</span> <span class="font-mono text-slate-500">{{ $w->student?->admission_no }}</span>
                            — ₹{{ number_format($w->amount, 2) }} fee + ₹{{ number_format($w->fine_amount, 2) }} fine
                            <div class="text-slate-500">{{ \App\Models\FeeWriteOff::REASONS[$w->reason_code] ?? $w->reason_code }}{{ $w->note ? ' — ' . $w->note : '' }} · asked by {{ $w->requester?->name ?? '?' }}</div>
                        </div>
                        <div class="flex items-center gap-2">
                            <form method="POST" action="{{ route('fees.write-offs.approve', $w->id) }}" class="flex gap-1">@csrf
                                <input name="decision_note" placeholder="Note (optional)" class="border border-slate-300 rounded px-2 py-1 w-36">
                                <button class="bg-emerald-700 hover:bg-emerald-800 text-white font-bold px-2.5 py-1 rounded">Approve</button>
                            </form>
                            <form method="POST" action="{{ route('fees.write-offs.reject', $w->id) }}" class="flex gap-1">@csrf
                                <input name="decision_note" required minlength="3" placeholder="Why rejected?" class="border border-slate-300 rounded px-2 py-1 w-36">
                                <button class="bg-red-600 hover:bg-red-700 text-white font-bold px-2.5 py-1 rounded">Reject</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @endcan

    @if($leavers->count())
        <div class="rounded-xl border border-slate-200 bg-white p-4 text-xs" id="leavers-owing">
            <div class="font-bold text-slate-800 mb-2">Students who left and still owe</div>
            <div class="flex flex-wrap gap-2">
                @foreach($leavers as $l)
                    <a href="{{ route('fees.write-offs', ['admission_no' => $l->student->admission_no]) }}" class="border border-slate-300 rounded-lg px-2.5 py-1 hover:bg-slate-50">
                        {{ $l->student->first_name }} {{ $l->student->last_name }} <span class="font-mono text-slate-500">{{ $l->student->admission_no }}</span> · <strong class="text-red-700">₹{{ number_format($l->due, 2) }}</strong>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('fees.write-offs') }}" class="flex items-end gap-3 text-xs">
            <div>
                <label class="block font-bold text-slate-700 mb-1" for="woAdm">Student admission no</label>
                <input id="woAdm" name="admission_no" value="{{ request('admission_no') }}" class="border border-slate-300 rounded-lg p-2 bg-slate-50 font-mono w-56" placeholder="e.g. YISADM-005">
            </div>
            <button class="bg-slate-800 hover:bg-slate-900 text-white font-bold py-2 px-4 rounded-lg">Find</button>
        </form>

        @if($searched && !$student)
            <div class="mt-3 text-xs text-red-600">No student with that admission number.</div>
        @elseif($student)
            <div class="mt-4 text-xs">
                <div class="font-bold text-slate-800">{{ $student->first_name }} {{ $student->last_name }} <span class="font-mono text-slate-500">{{ $student->admission_no }}</span>
                    @if($student->status !== 'active')<span class="ml-1 bg-slate-200 text-slate-700 font-bold px-1.5 py-0.5 rounded text-[9px] uppercase">Left · {{ $student->status }}</span>@endif
                </div>
                @if($items->isEmpty())
                    <div class="mt-2 text-slate-500">Nothing is unpaid for this student.</div>
                @else
                    @can('fees.configure')
                    <form method="POST" action="{{ route('fees.write-offs.store') }}" class="mt-3 space-y-3" onsubmit="return confirm('Write off the ticked fees? This clears what the student owes on them.')">
                        @csrf
                        <input type="hidden" name="student_id" value="{{ $student->id }}">
                        <input type="hidden" name="has_allocation_selection" value="1">
                        <table class="w-full text-left">
                            <thead class="text-[10px] uppercase text-slate-500"><tr><th class="py-1 w-8"></th><th class="py-1">Fee</th><th class="py-1 text-right">Unpaid</th><th class="py-1 text-right">Late fine due</th></tr></thead>
                            <tbody>
                                @foreach($items as $a)
                                    <tr class="border-t border-slate-100">
                                        <td class="py-1.5"><input type="checkbox" name="allocation_ids[]" value="{{ $a->id }}" checked class="rounded border-slate-300"></td>
                                        <td class="py-1.5">{{ $a->feeMaster?->feeType?->name ?? 'Fee' }}</td>
                                        <td class="py-1.5 text-right font-mono">₹{{ number_format($a->balance, 2) }}</td>
                                        <td class="py-1.5 text-right font-mono">₹{{ number_format($fines->due($a), 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Reason</label>
                                <select name="reason_code" required class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50">
                                    <option value="">Choose…</option>
                                    @foreach(\App\Models\FeeWriteOff::REASONS as $code => $label)<option value="{{ $code }}" {{ old('reason_code', $student->status !== 'active' ? 'leaver' : '') === $code ? 'selected' : '' }}>{{ $label }}</option>@endforeach
                                </select>
                            </div>
                            <div class="md:col-span-2">
                                <label class="block font-bold text-slate-700 mb-1">Note @cannot('fees.concession.approve')<span class="text-rose-600">* (required for approval)</span>@endcannot</label>
                                <input name="note" maxlength="1000" @cannot('fees.concession.approve') required minlength="3" @endcannot value="{{ old('note') }}" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50" placeholder="What was tried, who agreed…">
                            </div>
                        </div>
                        <button type="submit" class="bg-rose-600 hover:bg-rose-700 text-white font-bold py-2 px-4 rounded-lg shadow-sm">
                            @can('fees.concession.approve') Write off @else Send for approval @endcan
                        </button>
                    </form>
                    @endcan
                @endif
            </div>
        @endif
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200"><h3 class="font-bold text-sm text-slate-800">Write-off register</h3></div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs" id="writeoff-register">
                <thead class="bg-slate-100 text-slate-600 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200">
                    <tr><th class="py-2.5 px-4">Date</th><th class="py-2.5 px-4">Student</th><th class="py-2.5 px-4">Reason</th><th class="py-2.5 px-4 text-right">Fee</th><th class="py-2.5 px-4 text-right">Fine</th><th class="py-2.5 px-4">Status</th><th class="py-2.5 px-4">By</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($writeoffs as $w)
                        <tr class="align-top">
                            <td class="py-2 px-4 font-mono text-slate-500">{{ $w->created_at->format('d M Y') }}</td>
                            <td class="py-2 px-4 font-bold text-slate-800">{{ $w->student?->first_name }} {{ $w->student?->last_name }} <span class="font-mono font-normal text-slate-400">{{ $w->student?->admission_no }}</span></td>
                            <td class="py-2 px-4">{{ \App\Models\FeeWriteOff::REASONS[$w->reason_code] ?? $w->reason_code }}<div class="text-slate-500">{{ $w->note }}</div></td>
                            <td class="py-2 px-4 text-right font-mono">₹{{ number_format($w->amount, 2) }}</td>
                            <td class="py-2 px-4 text-right font-mono">₹{{ number_format($w->fine_amount, 2) }}</td>
                            <td class="py-2 px-4">
                                @php $cls = ['approved' => 'bg-emerald-100 text-emerald-800', 'pending' => 'bg-amber-100 text-amber-800', 'rejected' => 'bg-red-100 text-red-800', 'cancelled' => 'bg-slate-200 text-slate-700'][$w->status] ?? 'bg-slate-100'; @endphp
                                <span class="{{ $cls }} font-bold px-2 py-0.5 rounded-full text-[10px] capitalize">{{ $w->status }}</span>
                                @if($w->decision_note)<div class="text-slate-500">{{ $w->decision_note }}</div>@endif
                                @if($w->status === 'pending' && (auth()->id() === $w->requested_by || \Illuminate\Support\Facades\Gate::allows('fees.concession.approve')))
                                    <form method="POST" action="{{ route('fees.write-offs.cancel', $w->id) }}" class="mt-1">@csrf<button class="underline text-slate-600">Withdraw</button></form>
                                @endif
                            </td>
                            <td class="py-2 px-4 text-slate-600">asked: {{ $w->requester?->name ?? '—' }}@if($w->decider)<br>decided: {{ $w->decider->name }}@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-6 text-center text-slate-400">No write-offs yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
