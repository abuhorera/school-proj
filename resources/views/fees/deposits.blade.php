@extends('layouts.app')

@section('title', 'Bank Deposits')

@section('content')
<div class="space-y-6">
    <div class="pb-4 border-b border-slate-200 flex items-start gap-3.5">
        <div class="w-11 h-11 rounded-2xl flex items-center justify-center text-white shadow-sm shrink-0" style="background: linear-gradient(135deg, #0369a1 0%, #0284c7 100%);">
            <i class="fa-solid fa-building-columns text-lg"></i>
        </div>
        <div>
            <div class="text-xs font-semibold text-sky-700 uppercase tracking-wider mb-1">Fees &amp; Banking</div>
            <h1 class="text-2xl font-bold text-slate-800">Bank Deposits</h1>
            <p class="text-xs text-slate-500 mt-1">Cash taken at the counter stays "cash to bank" until you record the deposit. Card, UPI, cheque and bank-transfer money goes straight to the fee bank account in Accounts.</p>
        </div>
    </div>

    @if($errors->any())<div class="rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs px-4 py-2">{{ $errors->first() }}</div>@endif
    @if(!$feeBankId)
        <div class="rounded-xl border border-amber-200 bg-amber-50 text-amber-900 text-xs px-4 py-3" id="bank-not-set">
            <i class="fa-solid fa-triangle-exclamation mr-1"></i> No fee bank account is chosen. Card, UPI and bank-transfer receipts are recorded in Accounts but not added to any bank balance. Set <code>FEE_BANK_ACCOUNT_ID</code> in <code>.env</code> to the id of the account they should go to.
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
        <div class="bg-white p-4 rounded-xl border {{ $cashToBank > 0 ? 'border-amber-300' : 'border-slate-200' }} shadow-sm" id="cash-to-bank">
            <p class="text-slate-600 font-semibold uppercase">Fee cash waiting to be banked</p>
            <h3 class="text-2xl font-bold {{ $cashToBank > 0 ? 'text-amber-700' : 'text-emerald-700' }} mt-0.5">₹{{ number_format($cashToBank, 2) }}</h3>
            <span class="text-[10px] text-slate-500">cash receipts minus deposits</span>
        </div>
    </div>

    @can('fees.configure')
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="font-bold text-sm text-slate-800 mb-3">Record a deposit</h3>
        <form action="{{ route('fees.deposits.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-6 gap-3 text-xs items-end">
            @csrf
            <div class="md:col-span-2">
                <label class="block font-bold text-slate-700 mb-1">Bank account</label>
                <select name="bank_account_id" required class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50">
                    <option value="">Choose…</option>
                    @foreach($banks as $b)<option value="{{ $b->id }}" {{ old('bank_account_id', $feeBankId) == $b->id ? 'selected' : '' }}>{{ $b->bank_name }} — {{ $b->account_name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Amount (₹)</label>
                <input type="number" step="0.01" min="0.01" name="amount" id="depositAmount" required value="{{ old('amount') }}" oninput="if(this.dataset.fromShift!=='1'){ document.getElementById('depositShift').value=''; } this.dataset.fromShift='';" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50 font-mono">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Date</label>
                <input type="date" name="deposit_date" required max="{{ now()->toDateString() }}" value="{{ old('deposit_date', now()->toDateString()) }}" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Slip / reference</label>
                <input type="text" name="reference" maxlength="100" value="{{ old('reference') }}" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50">
            </div>
            <div><button type="submit" class="w-full bg-sky-700 hover:bg-sky-800 text-white font-bold py-2 px-4 rounded-lg shadow-sm">Record deposit</button></div>
            <div class="md:col-span-6">
                <label class="block font-bold text-slate-700 mb-1">Note (optional)</label>
                <input type="text" name="note" maxlength="500" value="{{ old('note') }}" placeholder="e.g. Cash sealed and deposited at HDFC branch" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50">
            </div>
            <input type="hidden" name="cashier_shift_id" value="{{ old('cashier_shift_id') }}" id="depositShift">
        </form>
        @if($shifts->count())
            <div class="mt-3 text-xs text-slate-600">
                Closed shifts not yet banked:
                @foreach($shifts as $r)
                    <button type="button" class="ml-1 underline text-sky-700 font-semibold" onclick="var amt=document.getElementById('depositAmount'); amt.dataset.fromShift='1'; amt.value='{{ number_format($r->suggested, 2, '.', '') }}'; document.getElementById('depositShift').value='{{ $r->shift->id }}';">
                        #{{ $r->shift->id }} {{ $r->shift->cashier_name }} · ₹{{ number_format($r->suggested, 2) }}
                    </button>
                @endforeach
                <span class="text-slate-500">(counted cash less the opening float)</span>
            </div>
        @endif
    </div>
    @endcan

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200"><h3 class="font-bold text-sm text-slate-800">Collected vs banked, last 30 days</h3></div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs" id="daily-table">
                <thead class="bg-slate-100 text-slate-600 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200">
                    <tr><th class="py-2.5 px-4">Date</th><th class="py-2.5 px-4 text-right">Cash received</th><th class="py-2.5 px-4 text-right">Bank money received</th><th class="py-2.5 px-4 text-right">Cash banked</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($daily->filter(fn ($d) => $d['cash'] || $d['bank'] || $d['banked']) as $d)
                        <tr>
                            <td class="py-2 px-4 font-mono">{{ \Carbon\Carbon::parse($d['date'])->format('d M Y') }}</td>
                            <td class="py-2 px-4 text-right font-mono">₹{{ number_format($d['cash'], 2) }}</td>
                            <td class="py-2 px-4 text-right font-mono">₹{{ number_format($d['bank'], 2) }}</td>
                            <td class="py-2 px-4 text-right font-mono">₹{{ number_format($d['banked'], 2) }}</td>
                        </tr>
                    @endforeach
                    @if(!$daily->contains(fn ($d) => $d['cash'] || $d['bank'] || $d['banked']))
                        <tr><td colspan="4" class="py-6 text-center text-slate-500">Nothing collected or banked in the last 30 days.</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200"><h3 class="font-bold text-sm text-slate-800">Deposits recorded</h3></div>
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-100 text-slate-600 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200">
                <tr><th class="py-2.5 px-4">Date</th><th class="py-2.5 px-4">Bank</th><th class="py-2.5 px-4">Shift</th><th class="py-2.5 px-4">Reference</th><th class="py-2.5 px-4 text-right">Amount</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($history as $h)
                    <tr>
                        <td class="py-2 px-4 font-mono">{{ \Carbon\Carbon::parse($h->deposit_date)->format('d M Y') }}</td>
                        <td class="py-2 px-4">{{ $h->bank_name }} <span class="text-slate-400">{{ $h->account_name }}</span></td>
                        <td class="py-2 px-4">{{ $h->cashier_shift_id ? '#' . $h->cashier_shift_id : '—' }}</td>
                        <td class="py-2 px-4 font-mono">{{ $h->reference ?: '—' }}@if(!empty($h->note))<div class="text-[10px] text-slate-500 font-sans">{{ $h->note }}</div>@endif</td>
                        <td class="py-2 px-4 text-right font-mono font-bold">₹{{ number_format($h->amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-6 text-center text-slate-400">No deposits recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
