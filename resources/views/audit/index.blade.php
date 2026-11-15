@extends('layouts.app')

@section('title', 'Audit Log')

@section('content')
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-slate-800"><i class="fa-solid fa-clipboard-list text-indigo-600 mr-2"></i>Audit Log</h1>
            <p class="text-xs text-slate-500 mt-0.5">Every change to payments, fee items, wallets, bills, refunds, accounts and users — who, when, and what changed.</p>
        </div>
    </div>

    <form method="GET" class="bg-white border border-slate-200 rounded-xl p-3 grid grid-cols-2 md:grid-cols-7 gap-2 text-xs">
        <select name="type" class="border border-slate-300 rounded-lg px-2 py-1.5">
            <option value="">All records</option>
            @foreach($types as $class => $label)
                <option value="{{ $class }}" @selected(request('type') === $class)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="event" class="border border-slate-300 rounded-lg px-2 py-1.5">
            <option value="">All changes</option>
            @foreach(['created' => 'Created', 'updated' => 'Updated', 'deleted' => 'Deleted'] as $v => $l)
                <option value="{{ $v }}" @selected(request('event') === $v)>{{ $l }}</option>
            @endforeach
        </select>
        <input type="number" name="record" value="{{ request('record') }}" placeholder="Record #" class="border border-slate-300 rounded-lg px-2 py-1.5">
        <input type="text" name="user" value="{{ request('user') }}" placeholder="User name" class="border border-slate-300 rounded-lg px-2 py-1.5">
        <div class="flex gap-1 col-span-2">
            <input type="date" name="from" value="{{ request('from') }}" class="border border-slate-300 rounded-lg px-2 py-1.5 w-full" aria-label="From date">
            <input type="date" name="to" value="{{ request('to') }}" class="border border-slate-300 rounded-lg px-2 py-1.5 w-full" aria-label="To date">
        </div>
        <div class="flex gap-1">
            <button class="bg-slate-900 text-white rounded-lg px-3 py-1.5 font-semibold w-full">Filter</button>
            <a href="{{ route('audit.index') }}" class="border border-slate-300 rounded-lg px-3 py-1.5 text-slate-600 text-center">Reset</a>
        </div>
    </form>

    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-bold">
                    <tr>
                        <th class="px-3 py-2.5">When</th>
                        <th class="px-3 py-2.5">Who</th>
                        <th class="px-3 py-2.5">Record</th>
                        <th class="px-3 py-2.5">Change</th>
                        <th class="px-3 py-2.5">Details</th>
                        <th class="px-3 py-2.5">From</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 align-top">
                    @forelse($logs as $log)
                        @php
                            $fields = array_unique(array_merge(array_keys($log->old_values ?? []), array_keys($log->new_values ?? [])));
                            $colour = ['created' => 'bg-emerald-100 text-emerald-800', 'updated' => 'bg-amber-100 text-amber-800', 'deleted' => 'bg-red-100 text-red-800'][$log->event] ?? 'bg-slate-100';
                        @endphp
                        <tr>
                            <td class="px-3 py-2 whitespace-nowrap text-slate-600 font-mono">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                            <td class="px-3 py-2 whitespace-nowrap font-semibold text-slate-800">{{ $log->user_name ?? 'System' }}</td>
                            <td class="px-3 py-2 whitespace-nowrap">{{ $log->record_label }} <span class="text-slate-400 font-mono">#{{ $log->auditable_id }}</span></td>
                            <td class="px-3 py-2"><span class="px-2 py-0.5 rounded-full font-bold text-[10px] {{ $colour }}">{{ ucfirst($log->event) }}</span></td>
                            <td class="px-3 py-2">
                                <div class="space-y-0.5 min-w-[320px] max-w-xl">
                                    @foreach(array_slice($fields, 0, 12) as $f)
                                        <div class="font-mono text-[11px] break-words">
                                            <span class="text-slate-500">{{ $f }}:</span>
                                            @if($log->event !== 'created')
                                                <span class="text-red-700 line-through">{{ is_scalar($log->old_values[$f] ?? null) ? ($log->old_values[$f] ?? '∅') : json_encode($log->old_values[$f] ?? null) }}</span>
                                            @endif
                                            @if($log->event !== 'deleted')
                                                <span class="text-emerald-700">{{ is_scalar($log->new_values[$f] ?? null) ? ($log->new_values[$f] ?? '∅') : json_encode($log->new_values[$f] ?? null) }}</span>
                                            @endif
                                        </div>
                                    @endforeach
                                    @if(count($fields) > 12)<div class="text-slate-400">… {{ count($fields) - 12 }} more</div>@endif
                                </div>
                            </td>
                            <td class="px-3 py-2 text-slate-500 font-mono text-[10px] whitespace-nowrap">{{ $log->url }}<br>{{ $log->ip_address }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-8 text-center text-slate-400">No changes recorded for these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $logs->links() }}</div>
    </div>
</div>
@endsection
