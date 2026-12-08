@extends('layouts.app')

@section('title', 'Fee Data Audit & Reconciliation')

@section('content')
@include('fees.partials.planned_notice', ['step' => 'U5', 'works' => 'receipt counts, cash in open drawers, items to review.', 'planned' => 'matching collections against bank deposits.'])
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200">
        <div class="flex items-start gap-3.5">
            <div class="w-11 h-11 rounded-2xl flex items-center justify-center text-white shadow-sm shrink-0" style="background: linear-gradient(135deg, #be123c 0%, #e11d48 100%);">
                <i class="fa-solid fa-shield-halved text-lg"></i>
            </div>
            <div>
                <div class="text-xs font-semibold text-rose-700 uppercase tracking-wider mb-1 flex items-center space-x-1.5">
                    <span>Fee Records Check</span>
                </div>
                <h1 class="text-2xl font-bold text-slate-800">Fee Data Audit Trail</h1>
                <p class="text-xs text-slate-500 mt-1">Audit payment counter collections against bank deposits, detect cash discrepancies, and verify receipt sequence integrity.</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('fees.deposits') }}" class="bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 font-semibold text-xs px-3 py-2 rounded-lg">Bank Deposits</a>
            <a href="{{ route('fees.shifts') }}" class="bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 font-semibold text-xs px-3 py-2 rounded-lg">Shift Register</a>
            <button type="button" disabled aria-disabled="true" data-planned="U5" title="Not available yet: automatic reconciliation against bank deposits. Planned in upgrade step U5 (docs/FEES_UPGRADE_PLAN.md)." class="bg-slate-200 text-slate-500 font-medium text-xs px-3.5 py-2 rounded-lg cursor-not-allowed flex items-center space-x-2"><i class="fa-solid fa-arrows-rotate"></i><span>Run Integrity Audit</span></button>
        </div>
    </div>

    <!-- Audit Status Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 text-xs">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] text-slate-600 font-bold uppercase">Active Receipts</span>
                <h4 class="text-xl font-bold text-slate-800 mt-0.5">{{ $receiptCount }}</h4>
                <span class="text-slate-500 font-semibold text-[10px]">{{ $voidedCount }} reverted (kept on record)</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg">
                <i class="fa-solid fa-check"></i>
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] text-slate-600 font-bold uppercase">Bank Deposit Match</span>
                <h4 class="text-xl font-bold text-slate-600 mt-0.5">Not tracked</h4>
                <span class="text-slate-500 font-semibold text-[10px]">Bank deposits are not recorded yet (U5)</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg">
                <i class="fa-solid fa-building-columns"></i>
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] text-slate-600 font-bold uppercase">Cash in Open Drawers</span>
                <h4 class="text-xl font-bold text-slate-800 mt-0.5">₹{{ number_format($cashInDrawers, 2) }}</h4>
                <span class="text-amber-600 font-semibold text-[10px]">Opening float + cash taken, open shifts</span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg">
                <i class="fa-solid fa-vault"></i>
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-[10px] text-slate-600 font-bold uppercase">Needs Review</span>
                <h4 class="text-xl font-bold {{ ($needsReview + $unlinkedReceipts) ? 'text-amber-600' : 'text-emerald-600' }} mt-0.5">{{ $needsReview + $unlinkedReceipts }}</h4>
                <span class="text-slate-500 font-semibold text-[10px]">{{ $needsReview }} fee items flagged · {{ $unlinkedReceipts }} receipts not linked to a fee · <a href="{{ route('fees.data-review') }}" class="text-indigo-600 underline">Open Data Review</a></span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-lg">
                <i class="fa-solid fa-shield-halved text-emerald-700"></i>
            </div>
        </div>
    </div>

    <!-- Integrity checks: receipts vs fee items vs shifts (read-only) -->
    <div class="bg-white rounded-xl shadow-sm border {{ $checkProblems ? 'border-rose-300' : 'border-slate-200' }} overflow-hidden" id="integrity-checks">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h3 class="font-bold text-sm text-slate-800">Integrity Checks</h3>
            <span class="text-xs font-bold {{ $checkProblems ? 'text-rose-600' : 'text-emerald-600' }}">
                {{ $checkProblems ? $checkProblems . ' problem(s) found' : 'All records agree' }}
            </span>
        </div>
        <ul class="divide-y divide-slate-100 text-xs">
            @foreach(\App\Services\Fees\FeeReconciler::CHECKS as $key => $label)
                @php $found = $checks[$key] ?? []; @endphp
                <li class="px-5 py-2.5">
                    <div class="flex items-center justify-between">
                        <span class="font-semibold text-slate-700">
                            <i class="fa-solid {{ $found ? 'fa-triangle-exclamation text-rose-500' : 'fa-circle-check text-emerald-500' }} mr-1.5"></i>{{ $label }}
                        </span>
                        <span class="font-mono {{ $found ? 'text-rose-700 font-bold' : 'text-slate-500' }}">{{ count($found) }}</span>
                    </div>
                    @foreach(array_slice($found, 0, 5) as $row)
                        <div class="mt-1 ml-5 text-slate-600">
                            @if(!empty($row['url']))<a href="{{ $row['url'] }}" class="text-indigo-600 font-semibold hover:underline">{{ $row['ref'] }}</a>@else<span class="font-semibold">{{ $row['ref'] }}</span>@endif
                            — {{ $row['detail'] }}
                        </div>
                    @endforeach
                    @if(count($found) > 5)<div class="mt-1 ml-5 text-slate-400">…and {{ count($found) - 5 }} more. Run <code>php artisan fees:reconcile --limit=100</code> for the full list.</div>@endif
                </li>
            @endforeach
        </ul>
        <div class="px-5 py-2 bg-slate-50 border-t border-slate-100 text-[11px] text-slate-500">These checks only read the records; nothing is changed or corrected automatically.</div>
    </div>

    <!-- Audit Log Table (Exact match to demo) -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h3 class="font-bold text-sm text-slate-800">Recent Receipts</h3>
            <span class="text-xs text-slate-500">Latest 12 receipts</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-100 text-slate-600 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4">Receipt No</th>
                        <th class="py-3 px-4">Payment Date</th>
                        <th class="py-3 px-4 text-right">Amount</th>
                        <th class="py-3 px-4">Payment Mode</th>
                        <th class="py-3 px-4">Deposited To</th>
                        <th class="py-3 px-4">Collected By</th>
                        <th class="py-3 px-4">Student</th>
                        <th class="py-3 px-4">School Receipt No</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($payments as $p)
                    <tr class="hover:bg-slate-50 transition">
                        <td class="py-3 px-4">
                            @if($p->isVoided())<span class="bg-red-100 text-red-800 font-bold px-2 py-0.5 rounded-full text-[10px]">Reverted</span>@else<span class="bg-slate-100 text-slate-700 font-bold px-2 py-0.5 rounded-full text-[10px]">Active</span>@endif
                        </td>
                        <td class="py-3 px-4 font-mono font-bold text-blue-700"><a href="{{ route('fees.receipt', $p->id) }}" class="hover:underline">{{ $p->invoice_no }}</a></td>
                        <td class="py-3 px-4 font-mono text-slate-600">{{ $p->payment_date }}</td>
                        <td class="py-3 px-4 text-right font-bold text-slate-800">₹{{ number_format($p->amount_paid, 2) }}</td>
                        <td class="py-3 px-4">
                            <span class="bg-slate-100 text-slate-700 px-2 py-0.5 rounded text-[10px] font-semibold">
                                {{ $p->payment_method }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-slate-400" title="Bank posting comes in U5">—</td>
                        <td class="py-3 px-4 text-slate-700 font-medium">{{ $p->receivedBy?->name ?? '—' }}</td>
                        <td class="py-3 px-4 font-bold text-slate-800">{{ $p->student->first_name ?? '—' }} {{ $p->student->last_name ?? '' }}</td>
                        <td class="py-3 px-4 text-slate-500 font-mono text-[11px]">{{ $p->manual_receipt_no ?: '—' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

