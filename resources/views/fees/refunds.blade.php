@extends('layouts.app')

@section('title', 'Fee Refunds')

@section('content')
<div class="space-y-6">
    <div class="pb-4 border-b border-slate-200 flex items-start gap-3.5">
        <div class="w-11 h-11 rounded-2xl flex items-center justify-center text-white shadow-sm shrink-0" style="background: linear-gradient(135deg, #0369a1 0%, #0284c7 100%);">
            <i class="fa-solid fa-rotate-left text-lg"></i>
        </div>
        <div>
            <div class="text-xs font-semibold text-sky-700 uppercase tracking-wider mb-1">Fee credit</div>
            <h1 class="text-2xl font-bold text-slate-800">Fee Refunds</h1>
            <p class="text-xs text-slate-500 mt-1">Pays back a student's fee credit (an advance, or money paid beyond the fees). Unless you are an approver, a second person has to approve it before anything is paid out. A cash refund comes out of the approver's open shift.</p>
        </div>
    </div>

    @if($errors->any())<div class="rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs px-4 py-2">{{ $errors->first() }}</div>@endif

    @can('fees.concession.approve')
        @if($pending->count())
            <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-xs space-y-2" id="pending-refunds">
                <div class="font-bold text-amber-900">{{ $pending->count() }} refund request(s) waiting for your decision</div>
                @foreach($pending as $r)
                    <div class="bg-white rounded-lg border border-amber-200 p-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-bold">{{ $r->student?->first_name }} {{ $r->student?->last_name }}</span> <span class="font-mono text-slate-500">{{ $r->student?->admission_no }}</span>
                            — ₹{{ number_format($r->amount, 2) }} by {{ $r->mode }}
                            <div class="text-slate-500">{{ $r->reason }} · asked by {{ $r->requester?->name ?? '?' }}</div>
                        </div>
                        <div class="flex items-center gap-2">
                            <form method="POST" action="{{ route('fees.refunds.approve', $r->id) }}" class="flex gap-1">@csrf
                                <input name="decision_note" placeholder="Note (optional)" class="border border-slate-300 rounded px-2 py-1 w-32">
                                <button class="bg-emerald-700 hover:bg-emerald-800 text-white font-bold px-2.5 py-1 rounded">Approve &amp; pay</button>
                            </form>
                            <form method="POST" action="{{ route('fees.refunds.reject', $r->id) }}" class="flex gap-1">@csrf
                                <input name="decision_note" required minlength="3" placeholder="Why rejected?" class="border border-slate-300 rounded px-2 py-1 w-32">
                                <button class="bg-red-600 hover:bg-red-700 text-white font-bold px-2.5 py-1 rounded">Reject</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @endcan

    @if($holders->count())
        <div class="rounded-xl border border-slate-200 bg-white p-4 text-xs" id="credit-holders">
            <div class="font-bold text-slate-800 mb-2">Students holding fee credit</div>
            <div class="flex flex-wrap gap-2">
                @foreach($holders as $h)
                    <a href="{{ route('fees.refunds', ['admission_no' => $h->student->admission_no]) }}" class="border border-slate-300 rounded-lg px-2.5 py-1 hover:bg-slate-50">
                        {{ $h->student->first_name }} {{ $h->student->last_name }} <span class="font-mono text-slate-500">{{ $h->student->admission_no }}</span> · <strong class="text-sky-700">₹{{ number_format($h->balance, 2) }}</strong>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('fees.refunds') }}" class="flex items-end gap-3 text-xs">
            <div>
                <label class="block font-bold text-slate-700 mb-1" for="rfAdm">Student admission no</label>
                <input id="rfAdm" name="admission_no" value="{{ request('admission_no') }}" class="border border-slate-300 rounded-lg p-2 bg-slate-50 font-mono w-56">
            </div>
            <button class="bg-slate-800 hover:bg-slate-900 text-white font-bold py-2 px-4 rounded-lg">Find</button>
        </form>

        @if($searched && !$student)
            <div class="mt-3 text-xs text-red-600">No student with that admission number.</div>
        @elseif($student)
            <div class="mt-4 text-xs">
                <div class="font-bold text-slate-800">{{ $student->first_name }} {{ $student->last_name }} <span class="font-mono text-slate-500">{{ $student->admission_no }}</span>
                    — credit held: <span class="text-sky-700" id="refund-balance">₹{{ number_format($balance, 2) }}</span></div>
                @if($balance <= 0)
                    <div class="mt-2 text-slate-500">This student has no fee credit to refund.</div>
                @else
                    @can('fees.configure')
                    <form method="POST" action="{{ route('fees.refunds.store') }}" class="mt-3 grid grid-cols-1 md:grid-cols-5 gap-3 items-end" onsubmit="return confirm('Refund this amount of fee credit?')">
                        @csrf
                        <input type="hidden" name="student_id" value="{{ $student->id }}">
                        <div><label class="block font-bold text-slate-700 mb-1">Amount (₹)</label><input type="number" step="0.01" min="0.01" max="{{ $balance }}" name="amount" required value="{{ old('amount', $balance) }}" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50 font-mono"></div>
                        <div><label class="block font-bold text-slate-700 mb-1">Paid back by</label>
                            <select name="mode" required class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50">@foreach(\App\Models\FeeRefund::MODES as $m)<option value="{{ $m }}" {{ old('mode') === $m ? 'selected' : '' }}>{{ $m }}</option>@endforeach</select></div>
                        <div><label class="block font-bold text-slate-700 mb-1">Reference</label><input name="reference" maxlength="100" value="{{ old('reference') }}" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50" placeholder="Cheque no / UTR"></div>
                        <div class="md:col-span-2"><label class="block font-bold text-slate-700 mb-1">Why</label><input name="reason" required maxlength="1000" value="{{ old('reason') }}" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50" placeholder="e.g. Student left, advance returned"></div>
                        <div class="md:col-span-5"><button type="submit" class="bg-sky-700 hover:bg-sky-800 text-white font-bold py-2 px-4 rounded-lg shadow-sm">@can('fees.concession.approve') Refund @else Send for approval @endcan</button></div>
                    </form>
                    @endcan
                @endif
            </div>
        @endif
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200"><h3 class="font-bold text-sm text-slate-800">Refund register</h3></div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs" id="refund-register">
                <thead class="bg-slate-100 text-slate-600 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200">
                    <tr><th class="py-2.5 px-4">Date</th><th class="py-2.5 px-4">Student</th><th class="py-2.5 px-4">Reason</th><th class="py-2.5 px-4">Mode</th><th class="py-2.5 px-4 text-right">Amount</th><th class="py-2.5 px-4">Status</th><th class="py-2.5 px-4">By</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($refunds as $r)
                        <tr class="align-top">
                            <td class="py-2 px-4 font-mono text-slate-500">{{ $r->created_at->format('d M Y') }}</td>
                            <td class="py-2 px-4 font-bold text-slate-800">{{ $r->student?->first_name }} {{ $r->student?->last_name }} <span class="font-mono font-normal text-slate-400">{{ $r->student?->admission_no }}</span></td>
                            <td class="py-2 px-4">{{ $r->reason }}</td>
                            <td class="py-2 px-4">{{ $r->mode }}<div class="font-mono text-slate-400">{{ $r->reference }}</div></td>
                            <td class="py-2 px-4 text-right font-mono font-bold">₹{{ number_format($r->amount, 2) }}</td>
                            <td class="py-2 px-4">
                                @php $cls = ['approved' => 'bg-emerald-100 text-emerald-800', 'pending' => 'bg-amber-100 text-amber-800', 'rejected' => 'bg-red-100 text-red-800', 'cancelled' => 'bg-slate-200 text-slate-700'][$r->status] ?? 'bg-slate-100'; @endphp
                                <span class="{{ $cls }} font-bold px-2 py-0.5 rounded-full text-[10px] capitalize">{{ $r->status === 'approved' ? 'paid out' : $r->status }}</span>
                                @if($r->decision_note)<div class="text-slate-500">{{ $r->decision_note }}</div>@endif
                                @if($r->status === 'pending' && (auth()->id() === $r->requested_by || \Illuminate\Support\Facades\Gate::allows('fees.concession.approve')))
                                    <form method="POST" action="{{ route('fees.refunds.cancel', $r->id) }}" class="mt-1">@csrf<button class="underline text-slate-600">Withdraw</button></form>
                                @endif
                            </td>
                            <td class="py-2 px-4 text-slate-600">asked: {{ $r->requester?->name ?? '—' }}@if($r->decider)<br>decided: {{ $r->decider->name }}@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-6 text-center text-slate-400">No refunds yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
