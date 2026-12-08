@extends('layouts.app')

@section('title', 'Canteen & Cashless Campus Dashboard')

@section('content')
<link rel="stylesheet" href="{{ asset('css/canteen.css') }}">

<div class="px-4 py-3 space-y-6">
    @include('canteen._header', ['title' => 'Canteen & Cashless Campus', 'subtitle' => 'Today at every counter — ' . date('l, d M Y')])

    <!-- 4 KPI Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Sales today</div>
                <div class="text-2xl font-black text-slate-900 mt-1">&#8377;{{ number_format($salesToday, 2) }}</div>
                <div class="text-[11px] text-slate-500 mt-1.5">{{ $billsTodayCount }} bills &middot; avg &#8377;{{ number_format($avgBill, 2) }}</div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-cash-register"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Held in wallets</div>
                <div class="text-2xl font-black text-indigo-700 mt-1">&#8377;{{ number_format($heldInWallets, 2) }}</div>
                <div class="text-[11px] text-slate-500 mt-1.5">{{ $walletsCount }} wallets &middot; owed back as food, not income</div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-wallet"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Topped up today</div>
                <div class="text-2xl font-black text-emerald-600 mt-1">&#8377;{{ number_format($toppedUpToday, 2) }}</div>
                <div class="text-[11px] text-emerald-700 font-semibold mt-1.5">Wallet recharges today</div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-circle-arrow-up"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Manual lookups today</div>
                <div class="text-2xl font-black text-slate-800 mt-1">{{ $manualLookupsToday }}</div>
                <div class="text-[11px] text-slate-500 mt-1.5">{{ $voidedCount }} voided &middot; {{ $frozenCount }} frozen wallets</div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-magnifying-glass"></i>
            </div>
        </div>
    </div>

    <!-- 2-Column Dashboard Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
        <!-- Left Col -->
        <div class="space-y-6">
            <!-- Needs Attention -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-5 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center space-x-2.5">
                    <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-600 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-bell"></i>
                    </div>
                    <h2 class="text-sm font-black text-slate-800">Needs attention</h2>
                </div>

                <div class="p-5 text-xs">
                    @if($leaversWithMoney > 0 || $lowStockCount > 0)
                        <div class="space-y-2.5">
                            @if($leaversWithMoney > 0)
                                <div class="flex items-center justify-between gap-3 p-3 bg-amber-50/80 border border-amber-200 rounded-xl text-amber-900">
                                    <div class="flex items-center space-x-2">
                                        <i class="fa-solid fa-user-clock text-amber-600"></i>
                                        <span><strong>{{ $leaversWithMoney }}</strong> leaver{{ $leaversWithMoney > 1 ? 's' : '' }} with money in the wallet</span>
                                    </div>
                                    <a href="{{ route('canteen.leavers') }}"
                                       class="px-3 py-1.5 rounded-lg bg-white hover:bg-amber-100 text-amber-800 border border-amber-300 font-bold text-[11px] transition shrink-0">
                                        Review
                                    </a>
                                </div>
                            @endif
                            @if($lowStockCount > 0)
                                <div class="flex items-center justify-between gap-3 p-3 bg-rose-50/80 border border-rose-200 rounded-xl text-rose-900">
                                    <div class="flex items-center space-x-2">
                                        <i class="fa-solid fa-triangle-exclamation text-rose-600"></i>
                                        <span><strong>{{ $lowStockCount }}</strong> item{{ $lowStockCount > 1 ? 's' : '' }} low on stock</span>
                                    </div>
                                    <a href="{{ route('canteen.stock') }}"
                                       class="px-3 py-1.5 rounded-lg bg-white hover:bg-rose-100 text-rose-700 border border-rose-300 font-bold text-[11px] transition shrink-0">
                                        Stock
                                    </a>
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="p-3.5 rounded-xl bg-emerald-50/60 border border-emerald-100 text-emerald-800 flex items-center space-x-2">
                            <i class="fa-solid fa-circle-check text-emerald-500 text-sm"></i>
                            <span>Everything is in order. No pending leavers or critical stock alerts.</span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Counters Open Now -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-5 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between gap-3">
                    <div class="flex items-center space-x-2.5">
                        <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-cash-register"></i>
                        </div>
                        <h2 class="text-sm font-black text-slate-800">Counters open now</h2>
                    </div>
                    <a href="{{ route('canteen.pos') }}" target="_blank"
                       class="px-3.5 py-1.5 rounded-full font-bold text-xs text-white transition inline-flex items-center space-x-1.5 hover:brightness-110"
                       style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%); box-shadow: 0 4px 10px -2px rgba(234, 88, 12, 0.35);">
                        <i class="fa-solid fa-plus text-[10px]"></i>
                        <span>Launch POS</span>
                    </a>
                </div>

                <div class="p-5">
                    @if($openShifts->count() > 0)
                        <div class="divide-y divide-slate-100">
                            @foreach($openShifts as $sh)
                                <div class="py-3 first:pt-0 last:pb-0 flex items-center justify-between gap-3">
                                    <div>
                                        <div class="font-bold text-slate-800 text-xs sm:text-sm">
                                            {{ $sh->counter->outlet->name ?? 'Main Outlet' }} &middot; {{ $sh->counter->name ?? 'Counter 1' }}
                                        </div>
                                        <div class="text-[11px] text-slate-500 mt-0.5">
                                            {{ $sh->staff ? ($sh->staff->first_name . ' ' . $sh->staff->last_name) : 'School Admin' }}
                                            since {{ $sh->opened_at ? \Carbon\Carbon::parse($sh->opened_at)->format('h:i A') : '08:30 AM' }}
                                        </div>
                                    </div>
                                    <a href="{{ route('canteen.shifts.show', $sh->id) }}"
                                       class="px-3 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold text-[11px] border border-indigo-200 transition inline-flex items-center space-x-1 shrink-0">
                                        <i class="fa-solid fa-receipt text-[10px]"></i>
                                        <span>Z report</span>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="py-6 text-center text-xs text-slate-500">
                            No open counters at this moment.
                            <a href="{{ route('canteen.pos') }}" target="_blank" class="text-indigo-600 font-bold hover:underline ml-1">Open a register in POS &rarr;</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Right Col -->
        <div class="space-y-6">
            <!-- Today by Payment -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-5 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center space-x-2.5">
                    <div class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-credit-card"></i>
                    </div>
                    <h2 class="text-sm font-black text-slate-800">Today by payment</h2>
                </div>

                <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="p-3.5 rounded-xl bg-indigo-50/50 border border-indigo-100 flex items-center justify-between">
                        <div>
                            <div class="text-[10px] text-slate-500 uppercase tracking-wider font-bold">Campus wallet</div>
                            <div class="text-lg font-black text-slate-800 mt-0.5">&#8377;{{ number_format($paymentBreakdown['wallet'], 2) }}</div>
                        </div>
                        <i class="fa-solid fa-wallet text-indigo-400 text-base"></i>
                    </div>

                    <div class="p-3.5 rounded-xl bg-emerald-50/50 border border-emerald-100 flex items-center justify-between">
                        <div>
                            <div class="text-[10px] text-slate-500 uppercase tracking-wider font-bold">Cash</div>
                            <div class="text-lg font-black text-slate-800 mt-0.5">&#8377;{{ number_format($paymentBreakdown['cash'], 2) }}</div>
                        </div>
                        <i class="fa-solid fa-money-bill-wave text-emerald-500 text-base"></i>
                    </div>

                    <div class="p-3.5 rounded-xl bg-sky-50/50 border border-sky-100 flex items-center justify-between">
                        <div>
                            <div class="text-[10px] text-slate-500 uppercase tracking-wider font-bold">UPI</div>
                            <div class="text-lg font-black text-slate-800 mt-0.5">&#8377;{{ number_format($paymentBreakdown['upi'], 2) }}</div>
                        </div>
                        <i class="fa-solid fa-qrcode text-sky-500 text-base"></i>
                    </div>

                    <div class="p-3.5 rounded-xl bg-amber-50/50 border border-amber-100 flex items-center justify-between">
                        <div>
                            <div class="text-[10px] text-slate-500 uppercase tracking-wider font-bold">Card</div>
                            <div class="text-lg font-black text-slate-800 mt-0.5">&#8377;{{ number_format($paymentBreakdown['card'], 2) }}</div>
                        </div>
                        <i class="fa-solid fa-credit-card text-amber-500 text-base"></i>
                    </div>
                </div>
            </div>

            <!-- Top Items Today -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-5 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center space-x-2.5">
                    <div class="w-8 h-8 rounded-lg bg-orange-100 text-orange-600 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-fire"></i>
                    </div>
                    <h2 class="text-sm font-black text-slate-800">Top items today</h2>
                </div>

                @if($topItems->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] border-b border-slate-100">
                                <tr>
                                    <th class="py-3 px-4">Item</th>
                                    <th class="py-3 px-4 text-center">Qty</th>
                                    <th class="py-3 px-4 text-right">Revenue</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-slate-700">
                                @foreach($topItems as $item)
                                    <tr class="hover:bg-slate-50/60">
                                        <td class="py-3 px-4 font-bold text-slate-800">{{ $item->item_name }}</td>
                                        <td class="py-3 px-4 text-center font-bold text-slate-600">{{ $item->total_qty }}</td>
                                        <td class="py-3 px-4 text-right font-black text-slate-900">&#8377;{{ number_format($item->total_val, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="py-10 text-center text-xs text-slate-400">
                        <i class="fa-solid fa-utensils text-2xl mb-2 block text-slate-300"></i>
                        <span>Nothing sold yet today.</span>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
