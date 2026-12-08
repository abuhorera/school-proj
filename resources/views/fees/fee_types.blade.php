@extends('layouts.app')

@section('title', 'Fee Heads')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200">
        <div class="flex items-center space-x-3">
            <div class="w-10 h-10 rounded-xl bg-blue-700 text-white flex items-center justify-center text-lg shadow-sm shrink-0" style="background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%); color: #ffffff;">
                <i class="fa-solid fa-list-check" style="color: #ffffff;"></i>
            </div>
            <div>
                <div class="text-[11px] font-bold text-blue-700 uppercase tracking-wider">Fee Structure</div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Fee Heads</h1>
                <p class="text-xs text-slate-600 mt-0.5">Reusable fee heads (Tuition, Transport, Exam, …). Fee groups use them, so the same head can be reported across groups and sessions. Prices are set in <a href="{{ route('fees.groups') }}" class="underline font-semibold text-blue-700">Fee Groups</a>.</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        @can('fees.configure')
        <form method="POST" action="{{ route('fees.heads.store') }}" class="bg-white rounded-xl border border-slate-200 shadow-sm p-4 space-y-3 text-xs h-max">
            @csrf
            <h3 class="font-bold text-sm text-slate-800"><i class="fa-solid fa-plus text-blue-600 mr-1"></i> Add fee head</h3>
            <div>
                <label for="head_name" class="block font-bold text-slate-700 mb-1">Name *</label>
                <input id="head_name" name="name" value="{{ old('name') }}" required maxlength="120" placeholder="e.g. Activity Fee" class="w-full border border-slate-300 rounded-lg px-2.5 py-2">
            </div>
            <div>
                <label for="head_code" class="block font-bold text-slate-700 mb-1">Code</label>
                <input id="head_code" name="code" value="{{ old('code') }}" maxlength="30" placeholder="Optional, e.g. ACT" class="w-full border border-slate-300 rounded-lg px-2.5 py-2 font-mono uppercase">
            </div>
            <div>
                <label for="head_desc" class="block font-bold text-slate-700 mb-1">Description</label>
                <textarea id="head_desc" name="description" rows="2" maxlength="500" class="w-full border border-slate-300 rounded-lg px-2.5 py-2">{{ old('description') }}</textarea>
            </div>
            <button class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-4 py-2 rounded-lg w-full">Add fee head</button>
            <p class="text-[11px] text-slate-500">Typing a new head name in a fee group also adds it here.</p>
        </form>
        @endcan

        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden lg:col-span-2">
            <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200">
                <h3 class="font-bold text-sm text-slate-800">Fee heads ({{ $heads->count() }})</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-slate-600 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">Name</th>
                            <th class="py-3 px-4">Code</th>
                            <th class="py-3 px-4">Used in groups</th>
                            <th class="py-3 px-4">Description</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($heads as $h)
                            @php $groupNames = $types->where('fee_head_id', $h->id)->map(fn ($t) => $t->feeGroup?->name)->filter()->unique(); @endphp
                            <tr class="hover:bg-slate-50 align-top">
                                <td class="py-3 px-4 font-bold text-slate-800">{{ $h->name }}</td>
                                <td class="py-3 px-4 font-mono text-blue-700">{{ $h->code ?: '—' }}</td>
                                <td class="py-3 px-4">
                                    @forelse($groupNames as $gn)
                                        <span class="bg-slate-100 text-slate-700 font-semibold px-2 py-0.5 rounded text-[10px] inline-block mb-0.5">{{ $gn }}</span>
                                    @empty
                                        <span class="text-slate-500">Not used yet</span>
                                    @endforelse
                                </td>
                                <td class="py-3 px-4 text-slate-600">{{ $h->description ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center py-8 text-slate-500">No fee heads yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
