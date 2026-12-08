@extends('layouts.app')
@section('flash_handled', '1')

@section('title', 'Fee Data Review')

@section('content')
<div class="space-y-6">
    <div class="pb-4 border-b border-slate-200 flex items-start gap-3.5">
        <div class="w-11 h-11 rounded-2xl flex items-center justify-center text-white shadow-sm shrink-0" style="background: linear-gradient(135deg, #6d28d9 0%, #9333ea 100%);">
            <i class="fa-solid fa-magnifying-glass-chart text-lg"></i>
        </div>
        <div>
            <div class="text-xs font-semibold text-purple-700 uppercase tracking-wider mb-1">Clean-up</div>
            <h1 class="text-2xl font-bold text-slate-800">Fee Data Review</h1>
            <p class="text-xs text-slate-500 mt-1">Records the system cannot judge by itself, mostly from before the checks existed. Nothing here is changed automatically. For each one you either put it right, apply a stray receipt to a fee, or write down why it is fine as it is (the note and your name are kept).</p>
            <p class="text-xs mt-2 {{ $openCount ? 'text-amber-700' : 'text-emerald-700' }} font-bold" id="review-open-count">{{ $openCount ? $openCount . ' record(s) still to review' : 'Nothing left to review.' }}</p>
        </div>
    </div>

    @if($errors->any())<div class="rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs px-4 py-2">{{ $errors->first() }}</div>@endif

    {{-- 1. Flagged fee items --}}
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden" id="review-items">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200"><h3 class="font-bold text-sm text-slate-800">Fee items flagged for review ({{ $itemRows->count() }})</h3></div>
        @if($itemRows->isEmpty())
            <div class="p-5 text-xs text-slate-500">None.</div>
        @else
            <form method="POST" action="{{ route('fees.data-review.mark') }}">
                @csrf
                <input type="hidden" name="kind" value="item">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-slate-600 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200">
                        <tr><th class="py-2.5 px-4 w-8"><input type="checkbox" onclick="document.querySelectorAll('.js-review-item').forEach(function (c) { c.checked = this.checked; }, this)" title="Tick all"></th><th class="py-2.5 px-4">Student</th><th class="py-2.5 px-4">Fee</th><th class="py-2.5 px-4 text-right">Payable</th><th class="py-2.5 px-4 text-right">Paid</th><th class="py-2.5 px-4 text-right">Receipts say</th><th class="py-2.5 px-4">What to look at</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($itemRows as $r)
                            @php $a = $r->item; $gap = round((float) $a->paid_amount - $r->receipts, 2); @endphp
                            <tr>
                                <td class="py-2 px-4"><input type="checkbox" name="ids[]" value="{{ $a->id }}" class="js-review-item"></td>
                                <td class="py-2 px-4 font-bold text-slate-800">{{ $a->student?->first_name }} {{ $a->student?->last_name }} <span class="font-mono font-normal text-slate-500">{{ $a->student?->admission_no }}</span></td>
                                <td class="py-2 px-4">{{ $a->feeMaster?->feeType?->name ?? 'Fee' }}</td>
                                <td class="py-2 px-4 text-right font-mono">₹{{ number_format($a->final_amount, 2) }}</td>
                                <td class="py-2 px-4 text-right font-mono">₹{{ number_format($a->paid_amount, 2) }}</td>
                                <td class="py-2 px-4 text-right font-mono">₹{{ number_format($r->receipts, 2) }}</td>
                                <td class="py-2 px-4 text-slate-600">
                                    @if(abs($gap) > 0.009)<span class="text-red-600 font-semibold">Paid and receipts differ by ₹{{ number_format(abs($gap), 2) }}.</span>
                                    @elseif($a->paid_amount > 0)Paid, and the receipts agree.
                                    @else Nothing paid.@endif
                                    <a href="{{ route('fees.statement', $a->student_id) }}" class="underline text-indigo-600 ml-1">Statement</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @can('fees.configure')
                <div class="p-4 border-t border-slate-200 flex flex-wrap items-center gap-2 text-xs">
                    <input name="note" required minlength="3" maxlength="500" placeholder="Why these are fine as they are" class="border border-slate-300 rounded px-2 py-1.5 w-80">
                    <button class="bg-slate-800 hover:bg-slate-900 text-white font-bold px-3 py-1.5 rounded-lg">Mark ticked as reviewed</button>
                </div>
                @endcan
            </form>
        @endif
    </div>

    {{-- 2. Stray receipts --}}
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden" id="review-receipts">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200"><h3 class="font-bold text-sm text-slate-800">Receipts not applied to any fee ({{ $strays->count() }}, ₹{{ number_format($strays->sum('amount_paid'), 2) }})</h3></div>
        @if($strays->isEmpty())
            <div class="p-5 text-xs text-slate-500">None.</div>
        @else
            <div class="divide-y divide-slate-100 text-xs">
                @foreach($strays as $p)
                    @php $options = ($candidates[$p->student_id] ?? collect())->filter(fn ($a) => $a->balance + 0.009 >= (float) $p->amount_paid); @endphp
                    <div class="p-4 flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="font-bold text-slate-800">{{ $p->invoice_no }} · ₹{{ number_format($p->amount_paid, 2) }} · {{ $p->payment_method }}</div>
                            <div class="text-slate-500">{{ $p->student?->first_name }} {{ $p->student?->last_name }} <span class="font-mono">{{ $p->student?->admission_no }}</span> · {{ \Carbon\Carbon::parse($p->payment_date)->format('d M Y') }} · “{{ $p->remarks }}”</div>
                        </div>
                        <div class="flex flex-wrap items-start gap-3">
                            @can('fees.void')
                            <form method="POST" action="{{ route('fees.data-review.apply', $p->id) }}" class="flex gap-1">
                                @csrf
                                <select name="allocation_id" required class="border border-slate-300 rounded px-1.5 py-1 max-w-[220px]" {{ $options->isEmpty() ? 'disabled' : '' }}>
                                    <option value="">{{ $options->isEmpty() ? 'No fee owes this much' : 'Apply to fee…' }}</option>
                                    @foreach($options as $a)<option value="{{ $a->id }}">{{ $a->feeMaster?->feeType?->name ?? 'Fee' }} — owes ₹{{ number_format($a->balance, 2) }}</option>@endforeach
                                </select>
                                <button class="bg-emerald-700 hover:bg-emerald-800 text-white font-bold px-2 py-1 rounded" {{ $options->isEmpty() ? 'disabled' : '' }}>Apply</button>
                            </form>
                            <form method="POST" action="{{ route('fees.revert-payment', $p->id) }}" class="flex gap-1" onsubmit="return confirm('Revert this receipt? It stays on record marked VOID.')">
                                @csrf
                                <select name="revert_reason" class="border border-slate-300 rounded px-1.5 py-1">@foreach($voidReasons as $k => $label)<option value="{{ $k }}" {{ $k === 'other' ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select>
                                <input name="revert_note" placeholder="Note" class="border border-slate-300 rounded px-1.5 py-1 w-28">
                                <button class="bg-red-600 hover:bg-red-700 text-white font-bold px-2 py-1 rounded">Revert</button>
                            </form>
                            @endcan
                            @can('fees.configure')
                            <form method="POST" action="{{ route('fees.data-review.mark') }}" class="flex gap-1">
                                @csrf
                                <input type="hidden" name="kind" value="receipt"><input type="hidden" name="ids[]" value="{{ $p->id }}">
                                <input name="note" required minlength="3" placeholder="Fine as is: why?" class="border border-slate-300 rounded px-1.5 py-1 w-36">
                                <button class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold px-2 py-1 rounded">Keep</button>
                            </form>
                            @endcan
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- 3. Students with no fees --}}
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden" id="review-students">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h3 class="font-bold text-sm text-slate-800">Active students with no fees ({{ $noFees->count() }})</h3>
            @if($noFees->isNotEmpty())
                <label class="text-xs text-slate-600 flex items-center gap-1.5 cursor-pointer"><input type="checkbox" onclick="document.querySelectorAll('.js-review-student').forEach(function (c) { c.checked = this.checked; }, this)"> Tick all</label>
            @endif
        </div>
        @if($noFees->isEmpty())
            <div class="p-5 text-xs text-slate-500">None.</div>
        @else
            <form method="POST" action="{{ route('fees.data-review.mark') }}" class="text-xs">
                @csrf
                <input type="hidden" name="kind" value="student">
                <div class="p-4 flex flex-wrap gap-3">
                    @foreach($noFees as $s)
                        <label class="border border-slate-200 rounded-lg px-2.5 py-1.5 flex items-center gap-2"><input type="checkbox" name="ids[]" value="{{ $s->id }}" class="js-review-student"> {{ $s->first_name }} {{ $s->last_name }} <span class="font-mono text-slate-400">{{ $s->admission_no }}</span></label>
                    @endforeach
                </div>
                @can('fees.configure')
                <div class="p-4 border-t border-slate-200 flex flex-wrap items-center gap-2">
                    <a href="{{ route('fees.assign') }}" class="underline text-indigo-600 font-semibold">Assign fees</a>
                    <input name="note" required minlength="3" maxlength="500" placeholder="Fine as is (e.g. scholarship student)" class="border border-slate-300 rounded px-2 py-1.5 w-72">
                    <button class="bg-slate-800 hover:bg-slate-900 text-white font-bold px-3 py-1.5 rounded-lg">Mark ticked as fine</button>
                </div>
                @endcan
            </form>
        @endif
    </div>

    {{-- 4. Concessions without a type --}}
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden" id="review-concessions">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200"><h3 class="font-bold text-sm text-slate-800">Concessions with no discount type ({{ $untyped->count() }}, ₹{{ number_format($untyped->sum('discount_amount'), 2) }})</h3></div>
        @if($untyped->isEmpty())
            <div class="p-5 text-xs text-slate-500">None.</div>
        @else
            <form method="POST" action="{{ route('fees.data-review.mark') }}" class="text-xs">
                @csrf
                <input type="hidden" name="kind" value="concession">
                <table class="w-full text-left">
                    <thead class="bg-slate-100 text-slate-600 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200"><tr><th class="py-2.5 px-4 w-8"><input type="checkbox" onclick="document.querySelectorAll('.js-review-concession').forEach(function (c) { c.checked = this.checked; }, this)" title="Tick all"></th><th class="py-2.5 px-4">Student</th><th class="py-2.5 px-4">Fee</th><th class="py-2.5 px-4 text-right">Concession</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($untyped as $a)
                            <tr><td class="py-2 px-4"><input type="checkbox" name="ids[]" value="{{ $a->id }}" class="js-review-concession"></td><td class="py-2 px-4">{{ $a->student?->first_name }} {{ $a->student?->last_name }} <span class="font-mono text-slate-400">{{ $a->student?->admission_no }}</span></td><td class="py-2 px-4">{{ $a->feeMaster?->feeType?->name }}</td><td class="py-2 px-4 text-right font-mono">₹{{ number_format($a->discount_amount, 2) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
                @can('fees.configure')
                <div class="p-4 border-t border-slate-200 flex flex-wrap items-center gap-2">
                    <input name="note" required minlength="3" maxlength="500" placeholder="Who approved these, and why" class="border border-slate-300 rounded px-2 py-1.5 w-80">
                    <button class="bg-slate-800 hover:bg-slate-900 text-white font-bold px-3 py-1.5 rounded-lg">Mark ticked as reviewed</button>
                </div>
                @endcan
            </form>
        @endif
    </div>

    @if($recent->count())
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 text-xs" id="review-history">
            <div class="font-bold text-slate-800 mb-2">Recently reviewed</div>
            @foreach($recent as $m)
                <div class="text-slate-600">{{ \Carbon\Carbon::parse($m->created_at)->format('d M Y') }} · {{ $m->kind }} #{{ $m->subject_id }} — {{ $m->note }} @if(!empty($m->reviewer_name))<span class="text-slate-500">({{ $m->reviewer_name }})</span>@endif</div>
            @endforeach
        </div>
    @endif
</div>
@endsection
