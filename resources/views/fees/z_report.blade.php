@extends('layouts.app')

@section('title', 'Cashier Day-End Z-Report')

@section('content')
<div class="max-w-3xl mx-auto space-y-5">
    <!-- Top Action Bar (Hidden in Print) -->
    <div class="flex items-center justify-between no-print">
        <a href="{{ route('fees.collect') }}" class="inline-flex items-center space-x-1.5 text-xs text-slate-600 hover:text-slate-900 bg-white px-3.5 py-2 rounded-xl border border-slate-200 shadow-sm font-semibold transition">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Back to POS Counter</span>
        </a>
        <div class="flex items-center space-x-2">
            <a href="{{ route('fees.shifts') }}" class="inline-flex items-center space-x-1.5 text-xs text-slate-700 bg-white hover:bg-slate-50 px-3.5 py-2 rounded-xl border border-slate-200 shadow-sm font-bold transition">
                <i class="fa-solid fa-list-check"></i>
                <span>Shift Register</span>
            </a>
            <button onclick="window.print()" class="inline-flex items-center space-x-1.5 text-xs text-white bg-slate-900 hover:bg-slate-800 px-4 py-2 rounded-xl shadow-md font-bold transition">
                <i class="fa-solid fa-print"></i>
                <span>Print Z-Report</span>
            </button>
        </div>
    </div>

    <!-- Official Printable Z-Report Voucher -->
    <div class="bg-white p-8 rounded-2xl border border-slate-200 shadow-md space-y-6">
        <!-- Header -->
        <div class="text-center border-b-2 border-slate-900 pb-5">
            <h1 class="text-xl font-black uppercase tracking-tight text-slate-900">{{ $school?->name ?? config('app.name') }}</h1>
            <p class="text-xs text-slate-500">{{ $school?->address }} @if($school?->phone)• Phone: {{ $school->phone }}@endif</p>
            <div class="mt-3 inline-block bg-slate-900 text-white text-xs font-black uppercase px-4 py-1.5 rounded-full tracking-wider">
                DAILY POS CASHIER Z-REPORT #Z-{{ str_pad($shift->id, 4, '0', STR_PAD_LEFT) }}
            </div>
            @if(!empty($shift->force_closed))
                <div class="mt-1.5"><span class="inline-block bg-amber-100 text-amber-900 text-[10px] font-black uppercase px-2.5 py-0.5 rounded">Force Closed by Supervisor</span></div>
            @endif
            <p class="text-[11px] text-slate-500 mt-1">Generated: {{ date('d M Y, h:i A') }}</p>
        </div>

        <!-- Meta Summary Grid -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs bg-slate-50 p-4 rounded-xl border border-slate-100">
            <div>
                <span class="text-slate-600 block text-[10px] uppercase font-bold">Shift Session</span>
                <span class="font-bold text-slate-900 font-mono">SHIFT-{{ $shift->id }}</span>
            </div>
            <div>
                <span class="text-slate-600 block text-[10px] uppercase font-bold">Cashier Terminal</span>
                <span class="font-bold text-slate-900">{{ $shift->cashier_name ?? 'Main Counter' }}</span>
            </div>
            <div>
                <span class="text-slate-600 block text-[10px] uppercase font-bold">Shift Opened</span>
                <span class="text-slate-700 font-mono">{{ date('d M, h:i A', strtotime($shift->opened_at)) }}</span>
            </div>
            <div>
                <span class="text-slate-600 block text-[10px] uppercase font-bold">Shift Closed</span>
                <span class="text-slate-700 font-mono">{{ $shift->closed_at ? date('d M, h:i A', strtotime($shift->closed_at)) : 'Currently Active' }}</span>
            </div>
        </div>

        <!-- Mode-wise Revenue Breakdown Table -->
        <div class="space-y-2">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Tender Collections Breakdown</h3>
            <table class="w-full text-xs text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px] bg-slate-50">
                        <th class="py-2.5 px-3">Payment Tender</th>
                        <th class="py-2.5 px-3 text-center">Mode</th>
                        <th class="py-2.5 px-3 text-right">Collected Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr>
                        <td class="py-3 px-3 font-semibold text-slate-800">
                            <i class="fa-solid fa-money-bill-wave text-emerald-600 mr-1.5"></i> Physical Cash Received
                        </td>
                        <td class="py-3 px-3 text-center text-slate-500 font-mono">CASH</td>
                        <td class="py-3 px-3 text-right font-bold text-slate-900 font-mono">₹{{ number_format($shift->expected_cash, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="py-3 px-3 font-semibold text-slate-800">
                            <i class="fa-solid fa-qrcode text-indigo-600 mr-1.5"></i> UPI / QR Instant Receipts
                        </td>
                        <td class="py-3 px-3 text-center text-slate-500 font-mono">UPI</td>
                        <td class="py-3 px-3 text-right font-bold text-slate-900 font-mono">₹{{ number_format($shift->expected_upi, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="py-3 px-3 font-semibold text-slate-800">
                            <i class="fa-solid fa-credit-card text-blue-600 mr-1.5"></i> Card / POS Machine Swipes
                        </td>
                        <td class="py-3 px-3 text-center text-slate-500 font-mono">CARD</td>
                        <td class="py-3 px-3 text-right font-bold text-slate-900 font-mono">₹{{ number_format($shift->expected_card, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="py-3 px-3 font-semibold text-slate-800">
                            <i class="fa-solid fa-building-columns text-sky-600 mr-1.5"></i> Bank Transfers
                        </td>
                        <td class="py-3 px-3 text-center text-slate-500 font-mono">BANK</td>
                        <td class="py-3 px-3 text-right font-bold text-slate-900 font-mono">₹{{ number_format($shift->expected_bank ?? 0, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="py-3 px-3 font-semibold text-slate-800">
                            <i class="fa-solid fa-money-check text-amber-600 mr-1.5"></i> Cheques Received
                        </td>
                        <td class="py-3 px-3 text-center text-slate-500 font-mono">CHEQUE</td>
                        <td class="py-3 px-3 text-right font-bold text-slate-900 font-mono">₹{{ number_format($shift->expected_cheque ?? 0, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="py-3 px-3 font-semibold text-slate-800">
                            <i class="fa-solid fa-ellipsis text-slate-500 mr-1.5"></i> Other Modes
                        </td>
                        <td class="py-3 px-3 text-center text-slate-500 font-mono">OTHER</td>
                        <td class="py-3 px-3 text-right font-bold text-slate-900 font-mono">₹{{ number_format($shift->expected_other ?? 0, 2) }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="border-t-2 border-slate-900 font-bold bg-slate-50">
                        <td colspan="2" class="py-3 px-3 text-slate-800">Total Collections for Shift</td>
                        <td class="py-3 px-3 text-right font-black text-emerald-700 text-sm font-mono">
                            ₹{{ number_format($shift->expected_cash + $shift->expected_upi + $shift->expected_card + ($shift->expected_bank ?? 0) + ($shift->expected_cheque ?? 0) + ($shift->expected_other ?? 0), 2) }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Cash Drawer Balancing & Reconciliation -->
        <div class="bg-slate-50 p-5 rounded-xl border border-slate-200 space-y-3">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Cash Drawer Balancing Audit</h3>
            <div class="grid grid-cols-3 gap-4 text-xs">
                <div class="p-3 bg-white rounded-lg border border-slate-200">
                    <span class="text-slate-400 block text-[10px] uppercase font-bold">Opening Float</span>
                    <span class="text-base font-black text-slate-800 font-mono">₹{{ number_format($shift->opening_float, 2) }}</span>
                </div>
                <div class="p-3 bg-white rounded-lg border border-slate-200">
                    <span class="text-slate-400 block text-[10px] uppercase font-bold">Expected Drawer Cash</span>
                    <span class="text-base font-black text-blue-700 font-mono">₹{{ number_format($shift->opening_float + $shift->expected_cash, 2) }}</span>
                </div>
                <div class="p-3 bg-white rounded-lg border border-slate-200">
                    <span class="text-slate-500 block text-[10px] uppercase font-bold">Actual Counted Cash</span>
                    <span class="text-base font-black text-slate-900 font-mono">
                        @if($shift->status === 'open')
                            Pending Close
                        @else
                            ₹{{ number_format((float) $shift->actual_cash, 2) }}
                        @endif
                    </span>
                </div>
            </div>

            <!-- Variance Badge -->
            @if($shift->status === 'open')
            <div class="p-3 rounded-lg border bg-amber-50 border-amber-200 text-amber-900 flex items-center justify-between text-xs font-bold">
                <div class="flex items-center space-x-2">
                    <i class="fa-solid fa-clock text-amber-700"></i>
                    <span>Drawer Balancing Status: SHIFT STILL OPEN (Cash not counted yet)</span>
                </div>
            </div>
            @else
            <div class="p-3 rounded-lg border {{ ($shift->variance ?? 0) == 0 ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' }} flex items-center justify-between text-xs font-bold">
                <div class="flex items-center space-x-2">
                    <i class="fa-solid {{ ($shift->variance ?? 0) == 0 ? 'fa-check-circle text-emerald-600' : 'fa-triangle-exclamation text-rose-600' }}"></i>
                    <span>Drawer Balancing Status: {{ ($shift->variance ?? 0) == 0 ? 'PERFECT MATCH (Zero Variance)' : 'DISCREPANCY DETECTED' }}</span>
                </div>
                <span class="font-mono text-sm">Variance: {{ ($shift->variance ?? 0) < 0 ? '−' : '' }}₹{{ number_format(abs($shift->variance ?? 0), 2) }}</span>
            </div>
            @endif
        </div>

        @if(!empty($refunds) && $refunds->count())
            <div class="text-xs bg-sky-50 p-3 rounded-lg border border-sky-200">
                <div class="font-bold text-sky-900 mb-1">Cash Refunds Paid Out From Drawer ({{ $refunds->count() }})</div>
                @foreach($refunds as $rf)
                    <div class="flex justify-between text-sky-900">
                        <span>REF-{{ $rf->id }} — {{ $rf->first_name }} {{ $rf->last_name }} ({{ $rf->admission_no }})</span>
                        <span class="font-mono font-bold">−₹{{ number_format($rf->amount, 2) }}</span>
                    </div>
                @endforeach
            </div>
        @endif

        <!-- Cashier Notes -->
        @if($shift->notes)
            <div class="text-xs text-slate-600 bg-amber-50/50 p-3 rounded-lg border border-amber-200">
                <span class="font-bold text-slate-700">Cashier Notes:</span> {{ $shift->notes }}
            </div>
        @endif

        @if(!empty($adjustments) && $adjustments->count())
            <div class="text-xs bg-rose-50 p-3 rounded-lg border border-rose-200">
                <div class="font-bold text-rose-800 mb-1">Corrections for reverted receipts</div>
                @foreach($adjustments as $adj)
                    <div class="flex justify-between text-rose-900">
                        <span>
                            {{ $adj->invoice_no }} —
                            @if((int) $adj->original_shift_id === (int) $shift->id)
                                taken on this shift, reverted after it closed{{ $adj->applied_shift_id ? " (taken off shift #{$adj->applied_shift_id})" : ' (no open shift to take it off)' }}
                            @else
                                taken on shift #{{ $adj->original_shift_id }}, refunded from this drawer
                            @endif
                        </span>
                        @php $adjNet = (float) ($adj->expected_cash + $adj->expected_upi + $adj->expected_card + $adj->expected_bank + $adj->expected_cheque + $adj->expected_other); @endphp
                        <span class="font-mono font-bold">{{ $adjNet < 0 ? '−' : '' }}₹{{ number_format(abs($adjNet), 2) }}</span>
                    </div>
                @endforeach
            </div>
        @endif

        @if(!empty($backdated) && $backdated->count())
            <div class="text-xs bg-amber-50 p-3 rounded-lg border border-amber-200">
                <div class="font-bold text-amber-800 mb-1">Back-dated receipts entered on this shift</div>
                @foreach($backdated as $bd)
                    <div class="flex justify-between text-amber-900">
                        <span>{{ $bd->invoice_no }} — dated {{ \Carbon\Carbon::parse($bd->payment_date)->format('d M Y') }}</span>
                        <span class="font-mono font-bold">₹{{ number_format($bd->amount_paid, 2) }}</span>
                    </div>
                @endforeach
            </div>
        @endif

        <!-- Signatures -->
        <div class="pt-8 flex items-end justify-between text-xs text-slate-500">
            <div>
                <div class="w-36 border-b border-slate-400 mb-1"></div>
                <div class="text-[10px] uppercase font-semibold text-slate-500">Cashier Signature</div>
            </div>
            <div class="text-center">
                <div class="w-16 h-16 rounded-full border border-dashed border-slate-400 flex items-center justify-center text-[10px] text-slate-500 mx-auto mb-1">
                    SEAL
                </div>
                <div class="text-[9px] uppercase font-semibold text-slate-600">School Stamp</div>
            </div>
            <div class="text-right">
                <div class="w-36 border-b border-slate-400 mb-1 ml-auto"></div>
                <div class="text-[10px] uppercase font-semibold text-slate-500">Principal / Finance Officer</div>
            </div>
        </div>
    </div>
</div>
@endsection

