@extends('layouts.app')

@section('title', 'Import #' . $import->id)

@section('content')
<div class="space-y-6">
    <div class="pb-4 border-b border-slate-200">
        <a href="{{ route('fees.imports') }}" class="text-xs text-slate-500 underline">← Import Center</a>
        <h1 class="text-2xl font-bold text-slate-800 mt-1">Import #{{ $import->id }} — {{ $import->filename }}</h1>
        <p class="text-xs text-slate-500">{{ $import->typeLabel() }}@if($session) · session {{ $session->name }}@endif @if($import->due_date) · payable by {{ $import->due_date->format('d M Y') }}@endif</p>
    </div>

    @if($errors->any())
        <div class="rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs px-4 py-2">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs">
        <div class="bg-white rounded-xl border border-slate-200 p-3"><span class="text-[10px] uppercase font-bold text-slate-600">Rows</span><div class="text-xl font-black">{{ $import->row_count }}</div></div>
        <div class="bg-white rounded-xl border border-slate-200 p-3"><span class="text-[10px] uppercase font-bold text-slate-600">Fine</span><div class="text-xl font-black text-emerald-700">{{ $okCount }}</div></div>
        <div class="bg-white rounded-xl border {{ $import->error_count ? 'border-red-300' : 'border-slate-200' }} p-3" id="import-problems"><span class="text-[10px] uppercase font-bold text-slate-600">Problems</span><div class="text-xl font-black {{ $import->error_count ? 'text-red-700' : '' }}">{{ $import->error_count }}</div></div>
        <div class="bg-white rounded-xl border border-slate-200 p-3"><span class="text-[10px] uppercase font-bold text-slate-600">Amount</span><div class="text-xl font-black font-mono">₹{{ number_format($import->total_amount, 2) }}</div></div>
    </div>

    @if($import->status === 'checked')
        <div class="rounded-xl border {{ $import->error_count ? 'border-red-200 bg-red-50 text-red-800' : 'border-amber-200 bg-amber-50 text-amber-900' }} p-4 text-xs flex flex-wrap items-center justify-between gap-3" id="import-actions">
            <div>
                @if($import->error_count)
                    <strong>This file cannot be imported yet.</strong> Fix the {{ $import->error_count }} row(s) marked below in your spreadsheet and check the file again. Nothing has been changed.
                @else
                    <strong>The file is ready.</strong> Nothing has been changed yet. Importing is all-or-nothing and is recorded in the audit log.
                @endif
            </div>
            <div class="flex items-center gap-2">
                @if(!$import->error_count)
                    @can('fees.concession.approve')
                        <form action="{{ route('fees.imports.import', $import->id) }}" method="POST" onsubmit="return confirm('Import {{ $import->row_count }} row(s), ₹{{ number_format($import->total_amount, 2) }}? This changes fee records.')">@csrf
                            <button class="bg-emerald-700 hover:bg-emerald-800 text-white font-bold px-4 py-2 rounded-lg">Import now</button>
                        </form>
                    @else
                        <span class="text-slate-600">An admin has to confirm the import.</span>
                    @endcan
                @endif
                @can('fees.configure')
                <form action="{{ route('fees.imports.discard', $import->id) }}" method="POST">@csrf<button class="bg-white border border-slate-300 text-slate-700 font-bold px-4 py-2 rounded-lg">Discard</button></form>
                @endcan
            </div>
        </div>
    @elseif($import->status === 'imported')
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-900 p-4 text-xs" id="import-done">
            Imported {{ $import->imported_at?->format('d M Y H:i') }}.
            @can('fees.concession.approve')
                <form action="{{ route('fees.imports.rollback', $import->id) }}" method="POST" class="mt-2 flex gap-2" onsubmit="return confirm('Undo this whole import?')">@csrf
                    <input name="note" required minlength="3" maxlength="500" placeholder="Why is it being undone?" class="border border-slate-300 rounded px-2 py-1.5 w-72 bg-white">
                    <button class="bg-rose-600 hover:bg-rose-700 text-white font-bold px-3 py-1.5 rounded-lg">Undo import</button>
                </form>
                <div class="mt-1 text-slate-600">Undo works only while nothing has been paid on, changed or used from what was imported.</div>
            @endcan
        </div>
    @else
        <div class="rounded-xl border border-slate-200 bg-slate-50 text-slate-700 p-4 text-xs" id="import-undone">Undone {{ $import->rolled_back_at?->format('d M Y H:i') }}: {{ $import->rollback_note }}</div>
    @endif

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200"><h3 class="font-bold text-sm text-slate-800">Row by row</h3></div>
        <div class="overflow-x-auto max-h-[32rem]">
            <table class="w-full text-left text-xs" id="import-rows">
                <thead class="bg-slate-100 text-slate-600 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200 sticky top-0">
                    <tr><th class="py-2.5 px-4">Row</th><th class="py-2.5 px-4">Admission no</th><th class="py-2.5 px-4">Student</th><th class="py-2.5 px-4 text-right">Amount</th><th class="py-2.5 px-4">Result</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($rows as $r)
                        <tr class="{{ $r['status'] === 'error' ? 'bg-red-50' : '' }}">
                            <td class="py-1.5 px-4 font-mono text-slate-500">{{ $r['row'] }}</td>
                            <td class="py-1.5 px-4 font-mono">{{ $r['admission_no'] }}</td>
                            <td class="py-1.5 px-4">{{ $r['student'] ?? '—' }}</td>
                            <td class="py-1.5 px-4 text-right font-mono">{{ $r['status'] === 'ok' ? '₹' . number_format($r['amount'], 2) : '—' }}</td>
                            <td class="py-1.5 px-4 {{ $r['status'] === 'error' ? 'text-red-700 font-semibold' : 'text-slate-600' }}">{{ $r['status'] === 'error' ? '✗ ' : '✓ ' }}{{ $r['detail'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if($hiddenRows)<div class="px-5 py-2 text-xs text-slate-400">{{ $hiddenRows }} more row(s) not shown.</div>@endif
        </div>
    </div>
</div>
@endsection
