@extends('layouts.app')

@section('title', 'Fee Statement — ' . $student->first_name . ' ' . $student->last_name)

@section('content')
<style>
    @media print { .no-print { display: none !important; } }
</style>
<div class="space-y-5 max-w-5xl">
    <div class="no-print flex items-center justify-between">
        <a href="{{ route('fees.collect', ['student_id' => $student->id]) }}" class="text-xs text-slate-600 font-semibold underline">Back to Collect Fees</a>
        <button type="button" onclick="window.print()" class="bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs px-4 py-2 rounded-lg">
            <i class="fa-solid fa-print mr-1"></i> Print / Save as PDF
        </button>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-5">
        <div class="flex items-start justify-between border-b-2 border-slate-900 pb-4">
            <div>
                <h1 class="font-black text-lg text-slate-900">{{ $school->name }}</h1>
                <p class="text-xs text-slate-500">Statement of fee account · as on {{ now()->format('d M Y') }}</p>
            </div>
            <div class="text-right text-xs">
                <div class="font-bold text-slate-800">{{ $student->first_name }} {{ $student->last_name }}</div>
                <div class="font-mono text-slate-500">{{ $student->admission_no }}</div>
                <div class="text-slate-500">{{ $student->latestEnrollment?->schoolClass?->name ?? '—' }}{{ $student->latestEnrollment?->section ? ' – ' . $student->latestEnrollment->section->name : '' }}</div>
                @if($student->status !== 'active')<div class="inline-block mt-1 bg-slate-200 text-slate-700 font-bold px-2 py-0.5 rounded text-[10px] uppercase">Left · {{ $student->status }}</div>@endif
            </div>
        </div>

        <div>
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Fees charged</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left" id="statement-items">
                    <thead class="bg-slate-100 text-slate-600 uppercase font-bold text-[10px] tracking-wider">
                        <tr>
                            <th class="py-2 px-2">Fee</th><th class="py-2 px-2">Group</th><th class="py-2 px-2">Due date</th>
                            <th class="py-2 px-2 text-right">Fee</th><th class="py-2 px-2 text-right">Concession</th><th class="py-2 px-2 text-right">Carried / written off</th><th class="py-2 px-2 text-right">Late fine</th>
                            <th class="py-2 px-2 text-right">Fine waived</th><th class="py-2 px-2 text-right">Paid</th><th class="py-2 px-2 text-right">Balance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($rows as $r)
                            @php $a = $r['allocation']; @endphp
                            <tr>
                                <td class="py-2 px-2 font-semibold text-slate-800">{{ $a->feeMaster?->feeType?->name ?? 'Fee' }}</td>
                                <td class="py-2 px-2 text-slate-500">{{ $a->feeMaster?->feeType?->feeGroup?->name ?? '—' }}</td>
                                <td class="py-2 px-2 font-mono text-slate-500">{{ $a->feeMaster?->due_date ? \Carbon\Carbon::parse($a->feeMaster->due_date)->format('d M Y') : '—' }}</td>
                                <td class="py-2 px-2 text-right font-mono">₹{{ number_format($r['gross'], 2) }}</td>
                                <td class="py-2 px-2 text-right font-mono">{{ $r['concession'] > 0 ? '−₹' . number_format($r['concession'], 2) : '—' }}</td>
                                <td class="py-2 px-2 text-right font-mono">{{ $r['cleared'] > 0 ? '−₹' . number_format($r['cleared'], 2) : '—' }}</td>
                                <td class="py-2 px-2 text-right font-mono">{{ $r['fine'] > 0 ? '₹' . number_format($r['fine'], 2) : '—' }}</td>
                                <td class="py-2 px-2 text-right font-mono">{{ $r['fine_waived'] > 0 ? '−₹' . number_format($r['fine_waived'], 2) : '—' }}</td>
                                <td class="py-2 px-2 text-right font-mono text-emerald-700">₹{{ number_format($r['paid'], 2) }}</td>
                                <td class="py-2 px-2 text-right font-mono font-bold {{ $r['balance'] > 0 ? 'text-red-600' : 'text-slate-500' }}">₹{{ number_format($r['balance'], 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="py-6 text-center text-slate-400">No fees have been assigned to this student.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot class="border-t-2 border-slate-900 font-bold">
                        <tr>
                            <td colspan="3" class="py-2 px-2">Total</td>
                            <td class="py-2 px-2 text-right font-mono">₹{{ number_format($totals['gross'], 2) }}</td>
                            <td class="py-2 px-2 text-right font-mono">−₹{{ number_format($totals['concession'], 2) }}</td>
                            <td class="py-2 px-2 text-right font-mono">−₹{{ number_format($totals['cleared'], 2) }}</td>
                            <td class="py-2 px-2 text-right font-mono">₹{{ number_format($totals['fine'], 2) }}</td>
                            <td class="py-2 px-2 text-right font-mono">−₹{{ number_format($totals['fine_waived'], 2) }}</td>
                            <td class="py-2 px-2 text-right font-mono">₹{{ number_format($totals['paid'], 2) }}</td>
                            <td class="py-2 px-2 text-right font-mono text-red-600" id="statement-balance">₹{{ number_format($totals['balance'], 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <p class="text-[10px] text-slate-400 mt-1">Balance = fee + late fine − concession − carried / written off − fine waived − paid. Late fine is as on today.</p>
        </div>

        <div>
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Receipts</h2>
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-100 text-slate-600 uppercase font-bold text-[10px] tracking-wider">
                    <tr><th class="py-2 px-2">Date</th><th class="py-2 px-2">Receipt</th><th class="py-2 px-2">Mode</th><th class="py-2 px-2">Status</th><th class="py-2 px-2 text-right">Amount</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($receipts as $p)
                        <tr class="{{ $p->isVoided() ? 'text-slate-400 line-through' : '' }}">
                            <td class="py-2 px-2 font-mono">{{ \Carbon\Carbon::parse($p->payment_date)->format('d M Y') }}</td>
                            <td class="py-2 px-2 font-mono"><a href="{{ route('fees.receipt', $p->id) }}" class="no-underline text-indigo-600">{{ $p->invoice_no }}</a></td>
                            <td class="py-2 px-2">{{ $p->payment_method }}</td>
                            <td class="py-2 px-2 no-underline">{{ $p->isVoided() ? 'Reverted' : 'Paid' }}</td>
                            <td class="py-2 px-2 text-right font-mono">₹{{ number_format($p->amount_paid, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-slate-400">No payments yet.</td></tr>
                    @endforelse
                </tbody>
                <tfoot class="border-t-2 border-slate-900 font-bold">
                    <tr><td colspan="4" class="py-2 px-2">Total received (reverted receipts not counted)</td><td class="py-2 px-2 text-right font-mono">₹{{ number_format($receipts->where('status', '!=', 'voided')->sum('amount_paid'), 2) }}</td></tr>
                </tfoot>
            </table>
        </div>

        @if($activity->isNotEmpty())
        <div>
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Account activity (from the fee ledger)</h2>
            <table class="w-full text-xs text-left" id="statement-activity">
                <thead class="bg-slate-100 text-slate-600 uppercase font-bold text-[10px] tracking-wider">
                    <tr><th class="py-2 px-2">Date</th><th class="py-2 px-2">Fee</th><th class="py-2 px-2">What happened</th><th class="py-2 px-2 text-right">Owed +/−</th><th class="py-2 px-2 text-right">Owed after</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($activity as $row)
                        @php $e = $row['entry']; $chg = $e->owedChange(); @endphp
                        <tr>
                            <td class="py-1.5 px-2 font-mono text-slate-500">{{ $e->created_at->format('d M Y') }}</td>
                            <td class="py-1.5 px-2 text-slate-700">{{ $row['fee'] }}</td>
                            <td class="py-1.5 px-2">{{ $e->label() }}@if($e->reference) <span class="font-mono text-slate-400">{{ $e->reference }}</span>@endif</td>
                            <td class="py-1.5 px-2 text-right font-mono {{ $chg > 0 ? 'text-red-600' : 'text-emerald-700' }}">{{ $chg > 0 ? '+' : '' }}₹{{ number_format($chg, 2) }}</td>
                            <td class="py-1.5 px-2 text-right font-mono">₹{{ number_format($row['running'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="text-[10px] text-slate-400 mt-1">Every change to a fee is recorded and cannot be edited. History before the ledger started shows as one "balance" line per fee. Late fine that has built up but not yet been charged or paid is not in this list.</p>
        </div>
        @endif

        @if($creditBalance > 0)
        <div class="flex justify-between items-center rounded-lg border border-sky-200 bg-sky-50 text-sky-900 px-4 py-2 text-xs font-bold" id="statement-credit">
            <span>Fee credit held for this student (not counted above)</span><span class="font-mono">₹{{ number_format($creditBalance, 2) }}</span>
        </div>
        @endif

        <div class="flex justify-between items-center rounded-lg border {{ $totals['balance'] > 0 ? 'border-red-200 bg-red-50 text-red-800' : 'border-emerald-200 bg-emerald-50 text-emerald-800' }} px-4 py-3 text-sm font-bold">
            <span>{{ $totals['balance'] > 0 ? 'Amount outstanding' : 'Nothing outstanding' }}</span>
            <span class="font-mono">₹{{ number_format($totals['balance'], 2) }}</span>
        </div>
    </div>
</div>
@endsection
