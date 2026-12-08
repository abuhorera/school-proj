@extends('layouts.app')

@section('title', 'Lab Issue Desk - Apparatus & Glassware')

@section('content')
<div class="px-4 py-3 space-y-6">
    @include('labs._header', [
        'title' => 'Lab Issue Desk',
        'subtitle' => 'Issue apparatus, microscopes, glassware, and reagent kits on trackable return slips.',
        'hideSetupBtn' => true
    ])

    <!-- 4 KPI Stat Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs flex items-start justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Items Out Now</div>
                <div class="text-2xl font-black text-amber-600 mt-1">{{ $itemsOutNow }}</div>
                <div class="text-[11px] text-slate-500 mt-1">Across {{ $outSlipsCount }} active slips</div>
            </div>
            <span class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0"><i class="fa-solid fa-hand-holding"></i></span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs flex items-start justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Overdue Returns</div>
                <div class="text-2xl font-black mt-1 {{ $overdueCount > 0 ? 'text-rose-600' : 'text-slate-900' }}">{{ $overdueCount }}</div>
                <div class="text-[11px] text-slate-500 mt-1">Past due-back date</div>
            </div>
            <span class="w-10 h-10 rounded-xl {{ $overdueCount > 0 ? 'bg-rose-50 text-rose-600' : 'bg-slate-100 text-slate-500' }} flex items-center justify-center shrink-0"><i class="fa-solid fa-clock-rotate-left"></i></span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs flex items-start justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Damaged (30d)</div>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ $damaged30Days }}</div>
                <div class="text-[11px] text-slate-500 mt-1">Recorded on return</div>
            </div>
            <span class="w-10 h-10 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center shrink-0"><i class="fa-solid fa-heart-crack"></i></span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs flex items-start justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Lost (30d)</div>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ $lost30Days }}</div>
                <div class="text-[11px] text-slate-500 mt-1">Missing apparatus</div>
            </div>
            <span class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center shrink-0"><i class="fa-solid fa-circle-question"></i></span>
        </div>
    </div>

    <!-- Issues Panel -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="px-5 py-4 bg-slate-50/70 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5">
                <a href="{{ route('labs.issues', ['tab' => 'out']) }}"
                   class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition inline-flex items-center gap-1.5 {{ $tab === 'out' ? 'bg-amber-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    <i class="fa-solid fa-circle-arrow-right"></i> Out Now
                </a>
                <a href="{{ route('labs.issues', ['tab' => 'overdue']) }}"
                   class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition inline-flex items-center gap-1.5 {{ $tab === 'overdue' ? 'bg-rose-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    <i class="fa-solid fa-triangle-exclamation"></i> Overdue
                </a>
                <a href="{{ route('labs.issues', ['tab' => 'settled']) }}"
                   class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition inline-flex items-center gap-1.5 {{ $tab === 'settled' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    <i class="fa-solid fa-circle-check"></i> Settled
                </a>
            </div>

            <a href="{{ route('labs.issues.create') }}"
               class="px-4 py-2 rounded-xl text-xs font-bold text-white transition inline-flex items-center gap-1.5 hover:brightness-110"
               style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%); box-shadow: 0 4px 12px -2px rgba(234, 88, 12, 0.35);">
                <i class="fa-solid fa-hand-holding"></i> Issue Items
            </a>
        </div>

        <!-- Search & Lab Filter -->
        <form method="GET" action="{{ route('labs.issues') }}"
              class="p-4 bg-slate-50/40 border-b border-slate-100 grid grid-cols-1 md:grid-cols-12 gap-3 items-center text-xs">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="md:col-span-5 relative">
                <input type="text" name="q" value="{{ $q }}" placeholder="Search slip # or apparatus name..."
                       class="w-full py-2 pl-8 pr-3 rounded-xl border border-slate-200 bg-white focus:border-indigo-500 focus:outline-none">
                <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-2.5 text-slate-400"></i>
            </div>
            <div class="md:col-span-5">
                <select name="lab" onchange="this.form.submit()"
                        class="w-full py-2 px-3 rounded-xl border border-slate-200 bg-white">
                    <option value="">All laboratories</option>
                    @foreach($labs as $l)
                        <option value="{{ $l->id }}" {{ $labFilter == $l->id ? 'selected' : '' }}>{{ $l->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2 flex gap-2">
                <button type="submit" class="flex-1 py-2 px-3 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold cursor-pointer">Search</button>
                @if($q || $labFilter)
                    <a href="{{ route('labs.issues', ['tab' => $tab]) }}" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold">Reset</a>
                @endif
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3 w-12">#</th>
                        <th class="px-4 py-3">Slip &amp; Item</th>
                        <th class="px-4 py-3">Issued To</th>
                        <th class="px-4 py-3 text-center">Qty</th>
                        <th class="px-4 py-3">Issued On</th>
                        <th class="px-4 py-3">Due Back</th>
                        <th class="px-4 py-3">Status / Outcome</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                    @forelse($issues as $index => $issue)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-3.5 text-slate-400 font-mono text-[11px]">{{ $issues->firstItem() + $index }}</td>
                            <td class="px-4 py-3.5">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono font-bold text-[11px]">{{ $issue->slip_no }}</span>
                                <div class="font-bold text-slate-900 mt-1">{{ $issue->labItem->name ?? 'Apparatus' }}</div>
                                <div class="text-[11px] text-slate-400">{{ $issue->lab->name ?? '' }}</div>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-1.5">
                                    <strong class="text-slate-900">{{ $issue->recipient_name }}</strong>
                                    <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[10px] font-bold uppercase">{{ $issue->to_type }}</span>
                                </div>
                                @if($issue->notes)
                                    <div class="text-[11px] text-slate-400 mt-0.5">{{ $issue->notes }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <strong class="text-sm font-black text-slate-900">{{ $issue->qty_issued }}</strong>
                                <span class="text-[11px] text-slate-400">{{ $issue->labItem->unit ?? 'pcs' }}</span>
                            </td>
                            <td class="px-4 py-3.5 text-[11px] text-slate-600">{{ $issue->issued_at->format('d M Y') }}</td>
                            <td class="px-4 py-3.5 text-[11px]">
                                <span class="{{ $issue->due_back_on->isPast() && $issue->status === 'out' ? 'text-rose-600 font-black' : 'text-slate-600' }}">
                                    {{ $issue->due_back_on->format('d M Y') }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                @if($issue->status === 'settled')
                                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-black uppercase">Settled</span>
                                    <div class="text-[11px] text-slate-400 mt-1">
                                        Ret: {{ $issue->qty_returned }}
                                        @if($issue->qty_damaged > 0) · <strong class="text-rose-600">Dam: {{ $issue->qty_damaged }}</strong>@endif
                                        @if($issue->qty_lost > 0) · <strong class="text-rose-600">Lost: {{ $issue->qty_lost }}</strong>@endif
                                    </div>
                                @elseif($issue->due_back_on->isPast())
                                    <span class="px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-black uppercase">Overdue</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-black uppercase">Out Now</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                @if($issue->status !== 'settled')
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" onclick="openRcvModal({{ $issue->id }})"
                                                class="px-3 py-1.5 rounded-lg text-[11px] font-bold text-white cursor-pointer transition"
                                                style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%);">
                                            <i class="fa-solid fa-check mr-1"></i> Receive
                                        </button>
                                        <form action="{{ route('labs.issues.receive_all', $issue->slip_no) }}" method="POST"
                                              onsubmit="return confirm('Mark all items on slip {{ $issue->slip_no }} as returned good?');" class="inline">
                                            @csrf
                                            <button type="submit" title="Mark whole slip returned"
                                                    class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-bold cursor-pointer">
                                                All
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-emerald-600 font-bold text-[11px]"><i class="fa-solid fa-check mr-1"></i> Settled</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-slate-400">
                                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2.5 text-lg">
                                    <i class="fa-solid fa-clipboard-check"></i>
                                </div>
                                <div class="font-bold text-slate-700 text-sm">No issue slips found under this tab</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($issues->hasPages())
            <div class="px-6 py-3.5 bg-slate-50/70 border-t border-slate-100">
                {{ $issues->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Receive Item Modals (outside table markup) -->
@foreach($issues as $issue)
    @if($issue->status !== 'settled')
        <div id="rcvModal{{ $issue->id }}" onclick="if(event.target===this) closeRcvModal({{ $issue->id }})"
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4 hidden">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <h3 class="text-sm font-black text-slate-800 truncate">Receive: {{ $issue->labItem->name ?? 'Apparatus' }}</h3>
                        <p class="text-[11px] text-slate-400 font-mono">Slip {{ $issue->slip_no }} · Issued {{ $issue->qty_issued }} {{ $issue->labItem->unit ?? 'pcs' }}</p>
                    </div>
                    <button type="button" onclick="closeRcvModal({{ $issue->id }})" class="w-8 h-8 rounded-lg hover:bg-slate-200/70 text-slate-500 flex items-center justify-center cursor-pointer">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <form action="{{ route('labs.issues.receive', $issue->id) }}" method="POST" class="p-6 space-y-4 text-xs">
                    @csrf
                    <p class="text-slate-500">Issued to <strong>{{ $issue->recipient_name }}</strong>. Record return condition:</p>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Returned (Good)</label>
                            <input type="number" name="returned" value="{{ $issue->qty_issued }}" min="0" max="{{ $issue->qty_issued }}"
                                   class="w-full py-2 px-3 rounded-xl border border-slate-200 bg-slate-50 font-bold">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Consumed / Used</label>
                            <input type="number" name="consumed" value="0" min="0" max="{{ $issue->qty_issued }}"
                                   class="w-full py-2 px-3 rounded-xl border border-slate-200 bg-slate-50">
                        </div>
                        <div>
                            <label class="block font-bold text-rose-600 mb-1">Damaged / Broken</label>
                            <input type="number" name="damaged" value="0" min="0" max="{{ $issue->qty_issued }}"
                                   class="w-full py-2 px-3 rounded-xl border border-rose-200 bg-rose-50/40 text-rose-700 font-bold">
                        </div>
                        <div>
                            <label class="block font-bold text-rose-600 mb-1">Lost / Missing</label>
                            <input type="number" name="lost" value="0" min="0" max="{{ $issue->qty_issued }}"
                                   class="w-full py-2 px-3 rounded-xl border border-rose-200 bg-rose-50/40 text-rose-700 font-bold">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Condition Notes</label>
                        <input type="text" name="note" placeholder="e.g. Clean, lens scratched, or bulb blown"
                               class="w-full py-2 px-3 rounded-xl border border-slate-200 bg-slate-50">
                    </div>

                    <label class="flex items-center gap-2 text-rose-700 font-semibold cursor-pointer">
                        <input type="checkbox" name="raise_repair" value="1" class="rounded text-rose-600">
                        <span>Raise asset maintenance repair ticket if damaged</span>
                    </label>

                    <div class="pt-4 border-t border-slate-100 flex justify-end gap-2">
                        <button type="button" onclick="closeRcvModal({{ $issue->id }})" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Cancel</button>
                        <button type="submit" class="px-5 py-2 rounded-xl text-white font-bold cursor-pointer"
                                style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%);">Save Return</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endforeach

<script>
function openRcvModal(id) {
    document.getElementById('rcvModal' + id)?.classList.remove('hidden');
}
function closeRcvModal(id) {
    document.getElementById('rcvModal' + id)?.classList.add('hidden');
}
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('[id^="rcvModal"]').forEach(function(m) { m.classList.add('hidden'); });
    }
});
</script>
@endsection
