@extends('layouts.app')

@section('title', 'Wallet Top-ups - Canteen')

@section('content')
<link rel="stylesheet" href="{{ asset('css/canteen.css') }}">

<div class="px-4 py-3 space-y-6">
    @include('canteen._header', ['title' => 'Wallet Top-ups', 'subtitle' => 'Audit history of all credits added to student and staff campus wallets'])

    <!-- 4 KPI Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Topped up today</div>
                <div class="text-2xl font-black text-emerald-600 mt-1">&#8377;{{ number_format($stats['total_today'], 2) }}</div>
                <div class="text-[11px] text-slate-500 mt-1.5">Across all payment channels</div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-circle-arrow-up"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Topped up this month</div>
                <div class="text-2xl font-black text-indigo-700 mt-1">&#8377;{{ number_format($stats['total_month'], 2) }}</div>
                <div class="text-[11px] text-slate-500 mt-1.5">Calendar month total</div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-calendar-check"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Confirmed top-ups</div>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ $stats['total_count'] }}</div>
                <div class="text-[11px] text-slate-500 mt-1.5">Settled wallet credits</div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-receipt"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Pending confirmation</div>
                <div class="text-2xl font-black mt-1 {{ ($stats['pending_count'] ?? 0) > 0 ? 'text-amber-600' : 'text-slate-700' }}">{{ $stats['pending_count'] ?? 0 }}</div>
                <div class="text-[11px] {{ ($stats['pending_count'] ?? 0) > 0 ? 'text-amber-700 font-semibold' : 'text-slate-500' }} mt-1.5">
                    {{ ($stats['pending_count'] ?? 0) > 0 ? 'Awaiting approval' : 'All caught up' }}
                </div>
            </div>
            <div class="w-11 h-11 rounded-xl {{ ($stats['pending_count'] ?? 0) > 0 ? 'bg-amber-50 text-amber-600' : 'bg-slate-100 text-slate-500' }} flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-hourglass-half"></i>
            </div>
        </div>
    </div>

    <!-- Filter Toolbar -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5">
        <form method="GET" action="{{ route('canteen.topups') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end text-xs">
            <div class="md:col-span-5 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Receipt Search</label>
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass text-slate-400 text-[11px] pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search by top-up receipt number..."
                           class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition">
                </div>
            </div>

            <div class="md:col-span-3 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Payment Mode</label>
                <select name="payment_method" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 outline-none transition">
                    <option value="">All Payment Modes</option>
                    <option value="cash" {{ request('payment_method') == 'cash' ? 'selected' : '' }}>Cash</option>
                    <option value="upi" {{ request('payment_method') == 'upi' ? 'selected' : '' }}>UPI / QR</option>
                    <option value="card" {{ request('payment_method') == 'card' ? 'selected' : '' }}>Card</option>
                    <option value="netbanking" {{ request('payment_method') == 'netbanking' ? 'selected' : '' }}>Net Banking</option>
                </select>
            </div>

            <div class="md:col-span-2 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Status</label>
                <select name="status" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 outline-none transition">
                    <option value="">All Statuses</option>
                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="success" {{ request('status') == 'success' ? 'selected' : '' }}>Success</option>
                    <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <button type="submit"
                        class="w-full py-2.5 px-4 rounded-xl font-bold text-white transition flex items-center justify-center space-x-1.5 hover:brightness-110 cursor-pointer"
                        style="background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%);">
                    <i class="fa-solid fa-filter text-[11px]"></i>
                    <span>Filter</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Top-ups Table -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center space-x-2">
                <i class="fa-solid fa-list-check text-indigo-600 text-sm"></i>
                <h2 class="text-sm font-black text-slate-800">Top-up Ledger</h2>
            </div>
            <span class="px-2.5 py-0.5 rounded-full bg-white border border-slate-200 text-slate-600 font-bold text-[11px]">{{ $topups->total() }} records</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] border-b border-slate-100">
                    <tr>
                        <th class="py-3 px-4">#</th>
                        <th class="py-3 px-4">Top-up Number</th>
                        <th class="py-3 px-4">Date &amp; Time</th>
                        <th class="py-3 px-4">Wallet</th>
                        <th class="py-3 px-4">Holder</th>
                        <th class="py-3 px-4">Mode</th>
                        <th class="py-3 px-4">Reference</th>
                        <th class="py-3 px-4 text-right">Amount</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($topups as $tp)
                        @php
                            $badgeClass = in_array($tp->status, ['success', 'completed'], true)
                                ? 'bg-emerald-100 text-emerald-800'
                                : ($tp->status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800');
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="py-3.5 px-4 text-slate-400 font-mono">{{ $tp->id }}</td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="font-mono font-bold text-indigo-600">{{ $tp->topup_no }}</span>
                            </td>
                            <td class="py-3.5 px-4 text-[11px] text-slate-500 whitespace-nowrap">
                                {{ $tp->created_at->format('d M Y, h:i A') }}
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <a href="{{ route('canteen.wallets.show', $tp->wallet_id) }}"
                                   class="font-mono text-[11px] font-bold px-2 py-0.5 rounded bg-slate-100 hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 transition">
                                    {{ $tp->wallet ? $tp->wallet->wallet_no : "W-{$tp->wallet_id}" }}
                                </a>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-900">{{ $tp->wallet ? $tp->wallet->holder_name : 'Member' }}</div>
                                <div class="text-[11px] text-slate-400">{{ $tp->wallet ? $tp->wallet->holder_subtitle : '' }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200 uppercase text-[10px] font-bold">
                                    {{ $tp->method }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 font-mono text-[11px] text-slate-500">
                                {{ $tp->gateway_ref ?? '—' }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono font-black text-emerald-600 whitespace-nowrap">
                                +&#8377;{{ number_format($tp->amount, 2) }}
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $badgeClass }}">
                                    {{ ucfirst($tp->status) }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                @if($tp->status === 'pending')
                                    <div class="inline-flex items-center gap-1.5">
                                        <form method="POST" action="{{ route('canteen.topups.confirm', $tp->id) }}" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] transition cursor-pointer">
                                                Confirm &amp; Credit
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('canteen.topups.reject', $tp->id) }}" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 font-bold text-[11px] transition cursor-pointer">
                                                Reject
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-slate-300">&mdash;</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="py-12 text-center text-slate-400">
                                <i class="fa-solid fa-receipt text-3xl mb-2 block text-slate-300"></i>
                                <p class="text-xs font-medium">No top-up records found.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($topups->hasPages())
            <div class="px-5 py-3 bg-slate-50/60 border-t border-slate-100">
                {{ $topups->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
