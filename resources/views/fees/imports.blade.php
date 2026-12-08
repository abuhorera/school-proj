@extends('layouts.app')

@section('title', 'Fee Import Center')

@section('content')
<div class="space-y-6">
    <div class="pb-4 border-b border-slate-200 flex items-start gap-3.5">
        <div class="w-11 h-11 rounded-2xl flex items-center justify-center text-white shadow-sm shrink-0" style="background: linear-gradient(135deg, #4338ca 0%, #6366f1 100%);">
            <i class="fa-solid fa-file-import text-lg"></i>
        </div>
        <div>
            <div class="text-xs font-semibold text-indigo-700 uppercase tracking-wider mb-1">Data migration</div>
            <h1 class="text-2xl font-bold text-slate-800">Fee Import Center</h1>
            <p class="text-xs text-slate-500 mt-1">Bring in money that already exists outside this system: old dues, advance credit and receipts taken before. Every file is checked first and nothing changes until you confirm; an import can be undone while nothing has been built on it.</p>
        </div>
    </div>

    @if($errors->any())<div class="rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs px-4 py-2">{{ $errors->first() }}</div>@endif

    @can('fees.configure')
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <h3 class="font-bold text-sm text-slate-800 mb-3">Check a file</h3>
        <form action="{{ route('fees.imports.check') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-4 gap-4 text-xs items-end">
            @csrf
            <div class="md:col-span-2">
                <label class="block font-bold text-slate-700 mb-1" for="impType">What is in the file</label>
                <select id="impType" name="type" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50" onchange="document.getElementById('openingOptions').style.display = this.value === 'opening_balances' ? '' : 'none'">
                    @foreach($types as $key => $label)<option value="{{ $key }}" {{ old('type', 'opening_balances') === $key ? 'selected' : '' }}>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="block font-bold text-slate-700 mb-1" for="impFile">CSV file (up to 5,000 rows, 2 MB)</label>
                <input id="impFile" type="file" name="file" accept=".csv,text/csv,text/plain" required class="w-full text-xs file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700">
            </div>
            <div id="openingOptions" class="md:col-span-4 grid grid-cols-1 md:grid-cols-4 gap-4" style="{{ old('type', 'opening_balances') === 'opening_balances' ? '' : 'display: none;' }}">
                <div>
                    <label class="block font-bold text-slate-700 mb-1" for="impSession">Old dues belong to session</label>
                    <select id="impSession" name="session_id" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50">
                        @foreach($sessions as $s)<option value="{{ $s->id }}" {{ old('session_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}{{ $s->fees_locked_at ? ' (closed)' : '' }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1" for="impDue">Old dues payable by</label>
                    <input id="impDue" type="date" name="due_date" value="{{ old('due_date', now()->addDays(30)->toDateString()) }}" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50">
                </div>
            </div>
            <div class="md:col-span-4">
                <button type="submit" class="bg-slate-800 hover:bg-slate-900 text-white font-bold py-2 px-5 rounded-lg shadow-sm">Check file (changes nothing)</button>
            </div>
        </form>
    </div>
    @endcan

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach($types as $key => $label)
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="px-5 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                    <h3 class="font-bold text-sm text-slate-800">{{ $label }}</h3>
                    <a href="{{ route('fees.imports.template', $key) }}" class="text-xs text-indigo-700 font-bold underline">Download template</a>
                </div>
                <div class="p-4 text-xs space-y-2">
                    <div class="font-mono text-slate-700">{{ implode(', ', $columns[$key]['all']) }}</div>
                    <div class="text-slate-500">Required: <span class="font-mono">{{ implode(', ', $columns[$key]['required']) }}</span>. The first line must name the columns.</div>
                    @if($key === 'opening_balances')
                        <div class="text-slate-500">One row per student. <strong>arrears_amount</strong> becomes an unpaid fee in the session you choose; <strong>advance_amount</strong> becomes fee credit.</div>
                    @else
                        <div class="text-slate-500">Each row is recorded as a receipt against the student's oldest dues. These receipts are <strong>not</strong> added to Accounts, shifts or bank balances (they are already in your old books). Import the old dues first so there is something to pay.</div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200"><h3 class="font-bold text-sm text-slate-800">Recent files</h3></div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs" id="import-history">
                <thead class="bg-slate-100 text-slate-600 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200">
                    <tr><th class="py-2.5 px-4">#</th><th class="py-2.5 px-4">File</th><th class="py-2.5 px-4">Kind</th><th class="py-2.5 px-4 text-right">Rows</th><th class="py-2.5 px-4 text-right">Problems</th><th class="py-2.5 px-4 text-right">Amount</th><th class="py-2.5 px-4">Status</th><th class="py-2.5 px-4"></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($imports as $i)
                        <tr>
                            <td class="py-2 px-4 font-mono">{{ $i->id }}</td>
                            <td class="py-2 px-4">{{ $i->filename }}<div class="text-slate-500 font-mono">{{ $i->created_at->format('d M Y H:i') }}</div></td>
                            <td class="py-2 px-4">{{ \App\Models\FeeImport::TYPES[$i->type] ?? $i->type }}</td>
                            <td class="py-2 px-4 text-right font-mono">{{ $i->row_count }}</td>
                            <td class="py-2 px-4 text-right font-mono {{ $i->error_count ? 'text-red-600 font-bold' : '' }}">{{ $i->error_count }}</td>
                            <td class="py-2 px-4 text-right font-mono">₹{{ number_format($i->total_amount, 2) }}</td>
                            <td class="py-2 px-4">
                                @php $cls = ['checked' => 'bg-amber-100 text-amber-800', 'imported' => 'bg-emerald-100 text-emerald-800', 'rolled_back' => 'bg-slate-200 text-slate-700'][$i->status] ?? 'bg-slate-100'; @endphp
                                <span class="{{ $cls }} font-bold px-2 py-0.5 rounded-full text-[10px]">{{ ['checked' => 'checked, not imported', 'imported' => 'imported', 'rolled_back' => 'undone'][$i->status] ?? $i->status }}</span>
                            </td>
                            <td class="py-2 px-4 text-right"><a href="{{ route('fees.imports.show', $i->id) }}" class="text-indigo-700 font-bold underline">Open</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-6 text-center text-slate-500">No files checked yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
