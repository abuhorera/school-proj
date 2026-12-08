@extends('layouts.app')

@section('title', 'Fee Reports')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-3 pb-4 border-b border-slate-200">
        <div class="flex items-start gap-3.5">
            <div class="w-11 h-11 rounded-2xl flex items-center justify-center text-white shadow-sm shrink-0" style="background: linear-gradient(135deg, #0f766e 0%, #0d9488 100%);">
                <i class="fa-solid fa-chart-column text-lg"></i>
            </div>
            <div>
                <div class="text-xs font-semibold text-teal-700 uppercase tracking-wider mb-1">Reports</div>
                <h1 class="text-2xl font-bold text-slate-800">Fee Reports</h1>
                <p class="text-xs text-slate-500 mt-1">Money received in the chosen period, from receipts that were not reverted. Every collection report adds up to the same total.</p>
            </div>
        </div>
        <a href="{{ route('fees.reports.export', ['key' => $key] + array_filter($query)) }}" class="bg-teal-700 hover:bg-teal-800 text-white font-bold text-xs px-4 py-2 rounded-lg shadow-sm" id="export-csv">
            <i class="fa-solid fa-file-csv mr-1"></i> Download CSV (opens in Excel)
        </a>
    </div>

    @if($errors->any())<div class="rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs px-4 py-2">{{ $errors->first() }}</div>@endif

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('fees.reports') }}" class="grid grid-cols-2 md:grid-cols-6 gap-3 text-xs items-end">
            <div class="col-span-2 md:col-span-2">
                <label class="block font-bold text-slate-700 mb-1">Report</label>
                <select name="report" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50">@foreach($reportNames as $k => $label)<option value="{{ $k }}" {{ $key === $k ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select>
            </div>
            <div><label class="block font-bold text-slate-700 mb-1">From</label><input type="date" name="from" value="{{ $from->toDateString() }}" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50"></div>
            <div><label class="block font-bold text-slate-700 mb-1">To</label><input type="date" name="to" value="{{ $to->toDateString() }}" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50"></div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Class</label>
                <select name="class_id" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50"><option value="">All</option>@foreach($classes as $c)<option value="{{ $c->id }}" {{ request('class_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Cashier</label>
                <select name="cashier_id" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50"><option value="">All</option>@foreach($cashiers as $u)<option value="{{ $u->id }}" {{ request('cashier_id') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>@endforeach</select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Mode</label>
                <select name="mode" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50"><option value="">All</option>@foreach($modes as $m)<option value="{{ $m }}" {{ request('mode') === $m ? 'selected' : '' }}>{{ $m }}</option>@endforeach</select>
            </div>
            <div class="col-span-2 md:col-span-1"><button class="w-full bg-slate-800 hover:bg-slate-900 text-white font-bold py-2 px-4 rounded-lg">Show</button></div>
        </form>
    </div>

    @if(in_array($key, ['heads', 'classes', 'cashiers', 'modes', 'receipts'], true))
    <div class="grid grid-cols-2 gap-3 text-xs">
        <div class="bg-white rounded-xl border border-slate-200 p-3"><span class="text-[10px] uppercase font-bold text-slate-600">Received {{ $from->format('d M') }} – {{ $to->format('d M Y') }}</span><div class="text-xl font-black font-mono" id="report-received">₹{{ number_format($received, 2) }}</div></div>
        <div class="bg-white rounded-xl border border-slate-200 p-3"><span class="text-[10px] uppercase font-bold text-slate-600">Receipts</span><div class="text-xl font-black">{{ $receiptCount }}</div></div>
    </div>
    @endif

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200"><h3 class="font-bold text-sm text-slate-800" id="report-title">{{ $report['title'] }}</h3></div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs" id="report-table">
                <thead class="bg-slate-100 text-slate-600 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200">
                    <tr>@foreach($report['columns'] as $i => $col)<th class="py-2.5 px-4 {{ in_array($i, $report['money']) ? 'text-right' : '' }}">{{ $col }}</th>@endforeach</tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($report['rows'] as $row)
                        <tr>
                            @foreach($row as $i => $cell)
                                <td class="py-2 px-4 {{ in_array($i, $report['money']) ? 'text-right font-mono' : '' }}">
                                    @if(in_array($i, $report['money']) && $cell !== null){{ $cell < 0 ? '−' : '' }}₹{{ number_format(abs($cell), 2) }}@else{{ $cell }}@endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($report['columns']) }}" class="py-8 text-center text-slate-500">Nothing for this period and filters.</td></tr>
                    @endforelse
                </tbody>
                @if($report['totals'])
                    <tfoot class="border-t-2 border-slate-900 font-bold bg-slate-50">
                        <tr>
                            @foreach($report['totals'] as $i => $cell)
                                <td class="py-2.5 px-4 {{ in_array($i, $report['money']) ? 'text-right font-mono' : '' }}">
                                    @if(in_array($i, $report['money']) && $cell !== null){{ $cell < 0 ? '−' : '' }}₹{{ number_format(abs($cell), 2) }}@else{{ $cell }}@endif
                                </td>
                            @endforeach
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
        @if($report['note'])<div class="px-5 py-2 border-t border-slate-100 text-[11px] text-slate-500">{{ $report['note'] }}</div>@endif
    </div>
</div>
@endsection
