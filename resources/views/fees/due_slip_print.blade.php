@extends('layouts.app')

@section('title', 'Print Fee Due Slips')

@section('content')
<style>
    @media print {
        .no-print { display: none !important; }
        .slip { break-inside: avoid; page-break-inside: avoid; }
    }
</style>
<div class="space-y-5">
    <div class="no-print flex items-center justify-between">
        <h1 class="text-xl font-bold text-slate-800">{{ $slips->count() }} due slip(s)</h1>
        <div class="flex items-center space-x-2">
            <a href="{{ route('fees.due-slips-history') }}" class="text-xs text-slate-600 font-semibold underline">History</a>
            <button type="button" onclick="window.print()" class="bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs px-4 py-2 rounded-lg">
                <i class="fa-solid fa-print mr-1"></i> Print
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        @foreach($slips as $slip)
            @php $st = $slip->student; @endphp
            <div class="slip bg-white rounded-xl border-2 border-dashed border-slate-300 p-5 space-y-3">
                <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                    <div>
                        <h4 class="font-bold text-xs uppercase tracking-wider text-slate-800">{{ $school?->name ?? config('app.name') }}</h4>
                        <span class="text-[10px] text-amber-600 font-bold uppercase">Fee Due Slip · {{ $slip->month }}</span>
                    </div>
                    <div class="text-right">
                        <span class="text-[9px] font-mono text-slate-400">Slip Code</span>
                        <div class="font-mono font-bold text-xs text-slate-800">{{ $slip->slip_code }}</div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 text-xs">
                    <div>Student: <strong class="text-slate-800">{{ $st?->first_name }} {{ $st?->last_name }}</strong></div>
                    <div>Adm No: <strong class="font-mono text-slate-800">{{ $st?->admission_no }}</strong></div>
                    <div>Class: <strong class="text-slate-800">{{ $st?->latestEnrollment?->schoolClass?->name ?? '—' }}{{ $st?->latestEnrollment?->section ? ' – ' . $st->latestEnrollment->section->name : '' }}</strong></div>
                    <div>Parent: <strong class="text-slate-800">{{ $st?->guardian?->father_name ?? '—' }}</strong></div>
                </div>

                <table class="w-full text-xs">
                    <thead>
                        <tr class="text-left text-[10px] uppercase text-slate-400 border-b border-slate-200">
                            <th class="py-1">Fee</th><th class="py-1">Due date</th><th class="py-1 text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($slip->lines() as $line)
                            <tr class="border-b border-slate-100">
                                <td class="py-1 text-slate-700">{{ $line['name'] }} @if($line['kind'] === 'arrears')<span class="text-[9px] text-red-600 font-bold uppercase">arrears</span>@endif</td>
                                <td class="py-1 font-mono text-slate-500">{{ $line['due_date'] ? \Carbon\Carbon::parse($line['due_date'])->format('d M Y') : '—' }}</td>
                                <td class="py-1 text-right font-mono">₹{{ number_format($line['amount'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="bg-slate-50 rounded-lg p-2.5 border border-slate-200 text-xs space-y-1">
                    <div class="flex justify-between text-slate-600"><span>Arrears (due before {{ $slip->month }}):</span><span class="font-semibold text-slate-800">₹{{ number_format($slip->previous_due, 2) }}</span></div>
                    <div class="flex justify-between text-slate-600"><span>Due in {{ $slip->month }}:</span><span class="font-semibold text-slate-800">₹{{ number_format($slip->current_due, 2) }}</span></div>
                    <div class="pt-1.5 border-t border-slate-200 flex justify-between font-bold">
                        <span class="text-red-600">Total payable{{ $slip->pay_by ? ' by ' . $slip->pay_by->format('d M Y') : '' }}:</span>
                        <span class="text-red-600 font-extrabold">₹{{ number_format($slip->total_due, 2) }}</span>
                    </div>
                </div>
                <div class="text-[10px] text-slate-400 flex items-center justify-between pt-1">
                    <span>Amount as on {{ $slip->generated_on?->format('d M Y') }}. Late fine, if any, is extra. Please pay at the school office.</span>
                    <span class="font-bold text-slate-700">Principal Signature</span>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
