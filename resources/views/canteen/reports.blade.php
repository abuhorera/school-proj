@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/canteen.css') }}">

<div class="content-wrapper p-4">
    <div class="container-fluid">
        @include('canteen._header', ['title' => 'Canteen 360 · Reports & Analytics', 'subtitle' => 'Comprehensive financial, menu item, and sales distribution analysis'])

        <!-- Filter & Export Toolbar -->
        <div class="card shadow-sm border-0 rounded-xl my-4">
            <div class="card-body p-3">
                <form method="GET" action="{{ route('canteen.reports') }}" class="row g-2 align-items-center">
                    <div class="col-md-3">
                        <label class="text-xs text-slate-500 font-semibold uppercase">Date From</label>
                        <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3">
                        <label class="text-xs text-slate-500 font-semibold uppercase">Date To</label>
                        <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary btn-sm w-100">
                            <i class="fas fa-filter mr-1"></i> Apply Filter
                        </button>
                    </div>
                    <div class="col-md-4 text-end d-flex align-items-end justify-content-end gap-2">
                        <a href="{{ route('canteen.reports.exportExcel') }}" class="btn btn-outline-success btn-sm">
                            <i class="fas fa-file-excel mr-1"></i> Export Excel
                        </a>
                        <a href="{{ route('canteen.reports.exportPdf') }}" class="btn btn-outline-danger btn-sm">
                            <i class="fas fa-file-pdf mr-1"></i> Export PDF
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- 360 Stats Bar -->
        <div class="cr-stats">
            <div class="cr-stat">
                <div class="cr-stat-val">₹{{ number_format($metrics['gross_sales'], 2) }}</div>
                <div class="cr-stat-lbl">gross sales</div>
                <div class="cr-stat-sub">period total</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val">{{ $metrics['orders_count'] }}</div>
                <div class="cr-stat-lbl">completed orders</div>
                <div class="cr-stat-sub">customer bills</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val">₹{{ number_format($metrics['tax_collected'], 2) }}</div>
                <div class="cr-stat-lbl">tax collected</div>
                <div class="cr-stat-sub">GST / output tax</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val text-amber-600">₹{{ number_format($metrics['discounts_given'], 2) }}</div>
                <div class="cr-stat-lbl">discounts given</div>
                <div class="cr-stat-sub">subsidies & concessions</div>
            </div>
        </div>

        <!-- Charts / Distribution Grid -->
        <div class="row mt-4">
            <!-- Outlet Breakdown -->
            <div class="col-lg-6 mb-4">
                <div class="card shadow-sm border-0 rounded-xl overflow-hidden h-100">
                    <div class="card-header bg-white py-3 border-b">
                        <h6 class="font-bold text-slate-800 mb-0">Sales by Dining Outlet</h6>
                    </div>
                    <div class="table-responsive">
                        <table class="table tpl-table cr-table mb-0">
                            <thead>
                                <tr>
                                    <th>Outlet</th>
                                    <th class="text-center">Bills</th>
                                    <th class="text-end">Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($byOutlet as $ot)
                                    <tr>
                                        <td class="font-semibold text-slate-800">{{ $ot->name }}</td>
                                        <td class="text-center text-slate-600 font-bold">{{ $ot->count }}</td>
                                        <td class="text-end font-extrabold text-slate-900 ct-money">₹{{ number_format($ot->total, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center py-4 text-slate-500">No sales recorded for this date range.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Payment Breakdown -->
            <div class="col-lg-6 mb-4">
                <div class="card shadow-sm border-0 rounded-xl overflow-hidden h-100">
                    <div class="card-header bg-white py-3 border-b">
                        <h6 class="font-bold text-slate-800 mb-0">Sales by Payment Tender</h6>
                    </div>
                    <div class="p-4 space-y-3">
                        @php
                            $total = max(1, $metrics['gross_sales']);
                        @endphp
                        @foreach(['wallet' => 'Campus Wallet', 'cash' => 'Cash', 'upi' => 'UPI / QR', 'card' => 'Debit/Credit Card'] as $key => $lbl)
                            @php
                                $val = $byPayment[$key] ?? 0;
                                $pct = round(($val / $total) * 100, 1);
                            @endphp
                            <div>
                                <div class="flex justify-between text-sm mb-1">
                                    <span class="font-medium text-slate-700">{{ $lbl }}</span>
                                    <span class="font-bold text-slate-900">₹{{ number_format($val, 2) }} ({{ $pct }}%)</span>
                                </div>
                                <div class="w-full bg-slate-100 rounded-full h-2.5">
                                    <div class="bg-indigo-600 h-2.5 rounded-full" style="width: {{ $pct }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

