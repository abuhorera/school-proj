@extends('layouts.app')

@section('title', 'Challan ' . $challan->challan_no)

@section('content')
<style>
    @media print {
        .no-print { display: none !important; }
        .copy { break-inside: avoid; page-break-inside: avoid; }
    }
</style>
<div class="space-y-4 max-w-4xl">
    <div class="no-print flex items-center justify-between">
        <a href="{{ route('fees.challans') }}" class="text-xs text-slate-600 font-semibold underline">Back to challans</a>
        <button type="button" onclick="window.print()" class="bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs px-4 py-2 rounded-lg"><i class="fa-solid fa-print mr-1"></i> Print</button>
    </div>

    @foreach(['Bank Copy', 'School Copy', 'Student Copy'] as $copy)
        <div class="copy bg-white border-2 border-dashed border-slate-400 rounded-lg p-4 text-xs space-y-2">
            <div class="flex items-start justify-between border-b border-slate-300 pb-2">
                <div>
                    <div class="font-black text-sm text-slate-900">{{ $school?->name ?? config('app.name') }}</div>
                    <div class="text-slate-500">Fee deposit challan · pay to <strong>{{ $challan->bank_name }}</strong>, A/C <strong class="font-mono">{{ $challan->account_no }}</strong></div>
                    @if($challan->status !== \App\Models\FeeChallan::GENERATED)
                        <span class="inline-block mt-1 px-2 py-0.5 rounded font-black text-[10px] uppercase {{ $challan->status === \App\Models\FeeChallan::PAID ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">{{ strtoupper($challan->status) }}</span>
                    @endif
                </div>
                <div class="text-right">
                    <div class="font-bold uppercase text-[10px] text-indigo-700">{{ $copy }}</div>
                    <div class="font-mono font-bold">{{ $challan->challan_no }}</div>
                    <div class="text-slate-500">Valid until {{ $challan->due_date->format('d M Y') }}</div>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-1">
                <div>Student: <strong>{{ $challan->student?->first_name }} {{ $challan->student?->last_name }}</strong></div>
                <div>Adm No: <strong class="font-mono">{{ $challan->student?->admission_no }}</strong></div>
                <div>Class: <strong>{{ $challan->student?->latestEnrollment?->schoolClass?->name ?? '—' }}{{ $challan->student?->latestEnrollment?->section ? ' – ' . $challan->student->latestEnrollment->section->name : '' }}</strong></div>
                <div>Parent: <strong>{{ $challan->student?->guardian?->father_name ?? '—' }}</strong></div>
            </div>
            <table class="w-full">
                <tbody>
                    @foreach($lines as $line)
                        <tr class="border-b border-slate-100"><td class="py-0.5">{{ $line['name'] }}</td><td class="py-0.5 text-right font-mono">₹{{ number_format($line['amount'], 2) }}</td></tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="border-t-2 border-slate-800 font-bold"><td class="py-1">Total to deposit</td><td class="py-1 text-right font-mono text-base">₹{{ number_format($challan->amount, 2) }}</td></tr>
                </tfoot>
            </table>
            <div class="flex items-end justify-between pt-2 text-[10px] text-slate-500">
                <span>Late fine, if any, is collected separately at the school office. Not valid after the date above.</span>
                <span class="border-t border-slate-400 px-6 pt-0.5">Bank officer / stamp</span>
            </div>
        </div>
    @endforeach
</div>
@endsection
