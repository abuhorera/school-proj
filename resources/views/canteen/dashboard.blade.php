@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/canteen.css') }}">

<div class="content-wrapper p-4">
    <div class="container-fluid">
        @include('canteen._header', ['title' => 'Canteen & Cashless Campus', 'subtitle' => 'Today at every counter — ' . date('l, d M Y')])

        <!-- Stats Bar -->
        <div class="cr-stats">
            <div class="cr-stat">
                <div class="cr-stat-val">₹{{ number_format($salesToday, 2) }}</div>
                <div class="cr-stat-lbl">sales today</div>
                <div class="cr-stat-sub">{{ $billsTodayCount }} bills · avg ₹{{ number_format($avgBill, 2) }}</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val">₹{{ number_format($heldInWallets, 2) }}</div>
                <div class="cr-stat-lbl">held in wallets</div>
                <div class="cr-stat-sub">{{ $walletsCount }} wallets · owed back as food, not income</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val">₹{{ number_format($toppedUpToday, 2) }}</div>
                <div class="cr-stat-lbl">topped up today</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val">{{ $manualLookupsToday }}</div>
                <div class="cr-stat-lbl">manual lookups today</div>
                <div class="cr-stat-sub">{{ $voidedCount }} voided · {{ $frozenCount }} frozen wallets</div>
            </div>
        </div>

        <!-- 2x2 Grid of Dashboard Blocks -->
        <div class="row mt-4">
            <!-- Left Col -->
            <div class="col-lg-6 mb-4">
                <!-- Needs Attention -->
                <div class="ct-box mb-4">
                    <h5 class="font-bold text-slate-800 mb-3 flex items-center">
                        <i class="fas fa-bell text-amber-500 mr-2"></i> Needs attention
                    </h5>
                    @if($leaversWithMoney > 0 || $lowStockCount > 0)
                        <div class="space-y-2">
                            @if($leaversWithMoney > 0)
                                <div class="flex items-center justify-between p-2.5 bg-amber-50 border border-amber-200 rounded-lg text-sm text-amber-900">
                                    <div class="flex items-center">
                                        <i class="fas fa-user-clock text-amber-600 mr-2"></i>
                                        <span><b>{{ $leaversWithMoney }}</b> leaver{{ $leaversWithMoney > 1 ? 's' : '' }} with money in the wallet</span>
                                    </div>
                                    <a href="{{ route('canteen.leavers') }}" class="btn btn-sm btn-outline-warning">Review</a>
                                </div>
                            @endif
                            @if($lowStockCount > 0)
                                <div class="flex items-center justify-between p-2.5 bg-rose-50 border border-rose-200 rounded-lg text-sm text-rose-900">
                                    <div class="flex items-center">
                                        <i class="fas fa-exclamation-triangle text-rose-600 mr-2"></i>
                                        <span><b>{{ $lowStockCount }}</b> item{{ $lowStockCount > 1 ? 's' : '' }} low on stock</span>
                                    </div>
                                    <a href="{{ route('canteen.stock') }}" class="btn btn-sm btn-outline-danger">Stock</a>
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="text-sm text-slate-500 py-2">
                            <i class="fas fa-check-circle text-green-500 mr-1"></i> Everything is in order. No pending leavers or critical stock alerts.
                        </div>
                    @endif
                </div>

                <!-- Counters Open Now -->
                <div class="ct-box">
                    <div class="flex items-center justify-between mb-3">
                        <h5 class="font-bold text-slate-800 mb-0 flex items-center">
                            <i class="fas fa-cash-register text-emerald-600 mr-2"></i> Counters open now
                        </h5>
                        <a href="{{ route('canteen.pos') }}" target="_blank" class="btn btn-sm btn-solid">
                            <i class="fas fa-plus mr-1"></i> Launch POS
                        </a>
                    </div>
                    @if($openShifts->count() > 0)
                        <div class="divide-y divide-slate-100">
                            @foreach($openShifts as $sh)
                                <div class="py-2.5 flex items-center justify-between">
                                    <div>
                                        <div class="font-semibold text-slate-800 text-sm">
                                            {{ $sh->counter->outlet->name ?? 'Main Outlet' }} · {{ $sh->counter->name ?? 'Counter 1' }}
                                        </div>
                                        <div class="text-xs text-slate-500">
                                            {{ $sh->staff ? ($sh->staff->first_name . ' ' . $sh->staff->last_name) : 'School Admin' }}
                                            since {{ $sh->opened_at ? \Carbon\Carbon::parse($sh->opened_at)->format('h:i A') : '08:30 AM' }}
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('canteen.shifts.show', $sh->id) }}" class="btn btn-sm" style="background:#e0e7ff; color:#3730a3; font-weight:600; border:0;">
                                            <i class="fas fa-receipt mr-1"></i> Z report
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-sm text-slate-500 py-3 text-center">
                            No open counters at this moment. <a href="{{ route('canteen.pos') }}" target="_blank" class="text-indigo-600 font-medium">Open a register in POS</a>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Right Col -->
            <div class="col-lg-6 mb-4">
                <!-- Today by Payment -->
                <div class="ct-box mb-4">
                    <h5 class="font-bold text-slate-800 mb-3 flex items-center">
                        <i class="fas fa-credit-card text-indigo-600 mr-2"></i> Today by payment
                    </h5>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="p-3 bg-slate-50 rounded-lg border border-slate-200">
                            <div class="text-xs text-slate-500 uppercase tracking-wider font-semibold">Campus wallet</div>
                            <div class="text-lg font-bold text-slate-800 mt-1">₹{{ number_format($paymentBreakdown['wallet'], 2) }}</div>
                        </div>
                        <div class="p-3 bg-slate-50 rounded-lg border border-slate-200">
                            <div class="text-xs text-slate-500 uppercase tracking-wider font-semibold">Cash</div>
                            <div class="text-lg font-bold text-slate-800 mt-1">₹{{ number_format($paymentBreakdown['cash'], 2) }}</div>
                        </div>
                        <div class="p-3 bg-slate-50 rounded-lg border border-slate-200">
                            <div class="text-xs text-slate-500 uppercase tracking-wider font-semibold">UPI</div>
                            <div class="text-lg font-bold text-slate-800 mt-1">₹{{ number_format($paymentBreakdown['upi'], 2) }}</div>
                        </div>
                        <div class="p-3 bg-slate-50 rounded-lg border border-slate-200">
                            <div class="text-xs text-slate-500 uppercase tracking-wider font-semibold">Card</div>
                            <div class="text-lg font-bold text-slate-800 mt-1">₹{{ number_format($paymentBreakdown['card'], 2) }}</div>
                        </div>
                    </div>
                </div>

                <!-- Top Items Today -->
                <div class="ct-box">
                    <h5 class="font-bold text-slate-800 mb-3 flex items-center">
                        <i class="fas fa-fire text-orange-500 mr-2"></i> Top items today
                    </h5>
                    @if($topItems->count() > 0)
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-xs text-slate-500 border-b border-slate-200 text-left">
                                    <th class="pb-2">Item</th>
                                    <th class="pb-2 text-center">Qty</th>
                                    <th class="pb-2 text-right">Revenue</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($topItems as $item)
                                    <tr>
                                        <td class="py-2 font-medium text-slate-800">{{ $item->item_name }}</td>
                                        <td class="py-2 text-center text-slate-600 font-bold">{{ $item->total_qty }}</td>
                                        <td class="py-2 text-right font-bold text-slate-900">₹{{ number_format($item->total_val, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <div class="text-sm text-slate-500 py-4 text-center">
                            <i class="fas fa-utensils text-slate-300 text-2xl mb-2 block"></i>
                            Nothing sold yet today.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

