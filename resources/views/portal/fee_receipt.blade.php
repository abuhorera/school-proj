@extends('layouts.app')

@section('title', 'Fee Receipt ' . $payment->invoice_no)

@section('content')
<div class="max-w-3xl mx-auto space-y-4">
    <div class="no-print flex items-center justify-between">
        <a href="{{ route('portal.fees', ['student_id' => $student->id]) }}" class="px-3.5 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-bold">
            <i class="fa-solid fa-arrow-left mr-1"></i>Back to Fees
        </a>
        <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold">
            <i class="fa-solid fa-print mr-1"></i>Print Receipt
        </button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-5 text-xs">
        <div class="flex items-start justify-between border-b border-slate-200 pb-4">
            <div>
                <h1 class="text-lg font-black text-slate-900">{{ $school?->name ?? 'School Fee Receipt' }}</h1>
                <p class="text-slate-500">{{ $school?->address ?? '' }}</p>
            </div>
            <div class="text-right">
                <div class="text-[11px] font-bold uppercase text-slate-500">Official Receipt</div>
                <div class="font-mono font-black text-base text-slate-900">{{ $payment->invoice_no }}</div>
                @if($payment->isVoided())
                    <span class="inline-block mt-1 px-2 py-0.5 rounded bg-rose-100 text-rose-700 font-bold text-[10px]">VOIDED</span>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 bg-slate-50 p-4 rounded-xl">
            <div>
                <div class="text-slate-500">Student Name</div>
                <div class="font-bold text-slate-900">{{ $student->full_name }}</div>
                <div class="text-slate-500 mt-1">Admission No: <span class="font-mono text-slate-800">{{ $student->admission_number }}</span></div>
            </div>
            <div class="text-right">
                <div class="text-slate-500">Payment Date</div>
                <div class="font-bold text-slate-900">{{ \Carbon\Carbon::parse($payment->payment_date)->format('d M Y') }}</div>
                <div class="text-slate-500 mt-1">Mode: <strong class="text-slate-800">{{ $payment->payment_method }}</strong></div>
            </div>
        </div>

        <table class="min-w-full divide-y divide-slate-200">
            <thead>
                <tr class="text-left text-slate-500">
                    <th class="py-2 font-bold">Fee Head</th>
                    <th class="py-2 font-bold">Group</th>
                    <th class="py-2 text-right font-bold">Amount</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($lines as $line)
                    <tr>
                        <td class="py-2.5 font-semibold text-slate-800">{{ $line['name'] }}</td>
                        <td class="py-2.5 text-slate-500">{{ $line['group'] }}</td>
                        <td class="py-2.5 text-right font-bold text-slate-900">₹{{ number_format((float) $line['amount'], 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="border-t-2 border-slate-300">
                    <td colspan="2" class="py-3 font-black text-slate-900 text-sm">Total Paid</td>
                    <td class="py-3 text-right font-black text-emerald-700 text-sm">₹{{ number_format((float) $payment->amount_paid, 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endsection
