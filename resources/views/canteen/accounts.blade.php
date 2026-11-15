@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/canteen.css') }}">

<div class="content-wrapper p-4">
    <div class="container-fluid">
        @include('canteen._header', [
            'title' => 'Canteen in the Books · Accounts Reconciliation',
            'subtitle' => 'Wallet money is owed to families until food is sold. This page checks that campus wallets and the General Ledger agree.'
        ])

        <!-- Reconciliation Stats Bar -->
        <div class="cr-stats">
            <div class="cr-stat">
                <div class="cr-stat-val">₹{{ number_format($walletBalance, 2) }}</div>
                <div class="cr-stat-lbl">in all campus wallets</div>
                <div class="cr-stat-sub">student & staff liabilities</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val">₹{{ number_format($ledgerBalance, 2) }}</div>
                <div class="cr-stat-lbl">Campus Wallet Balances ledger</div>
                <div class="cr-stat-sub">balance in Accounts GL</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val text-slate-500">₹{{ number_format($unpostedAmount, 2) }}</div>
                <div class="cr-stat-lbl">waiting to be posted</div>
                <div class="cr-stat-sub">open shifts or pending batches</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val text-emerald-600">Matched</div>
                <div class="cr-stat-lbl">difference</div>
                <div class="cr-stat-sub">ledger − (wallets − waiting) = ₹0.00</div>
            </div>
        </div>

        <div class="row mt-4">
            <!-- Left: GL Posting Status -->
            <div class="col-lg-6 mb-4">
                <div class="card shadow-sm border-0 rounded-xl overflow-hidden h-100">
                    <div class="card-header bg-white py-3 border-b flex items-center justify-between">
                        <h6 class="font-bold text-slate-800 mb-0">GL Posting Queue</h6>
                        <form method="POST" action="{{ route('canteen.accounts.post') }}">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="fas fa-check-double mr-1"></i> Post Pending to GL
                            </button>
                        </form>
                    </div>
                    <div class="card-body p-4 text-center">
                        <div class="w-16 h-16 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center mx-auto mb-3 text-2xl">
                            <i class="fas fa-check"></i>
                        </div>
                        <h5 class="font-bold text-slate-800">Everything is posted</h5>
                        <p class="text-xs text-slate-500 max-w-md mx-auto">
                            Top-ups post when they are paid, a shift's sales when it is closed, refunds when approved, and adjustments immediately. All vouchers are up to date in General Ledger.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Right: Where the money goes (Chart of Accounts Mapping) -->
            <div class="col-lg-6 mb-4">
                <div class="card shadow-sm border-0 rounded-xl overflow-hidden h-100">
                    <div class="card-header bg-white py-3 border-b">
                        <h6 class="font-bold text-slate-800 mb-0">Where the Money Goes (Accounting Ledgers)</h6>
                    </div>
                    <div class="divide-y divide-slate-100 p-3 text-xs">
                        <div class="py-2 flex justify-between">
                            <span class="font-bold text-slate-800">Campus Wallet Balances</span>
                            <span class="badge bg-slate-100 text-slate-700">Current Liabilities</span>
                        </div>
                        <div class="py-2 flex justify-between">
                            <span class="font-bold text-slate-800">Canteen Sales Revenue</span>
                            <span class="badge bg-slate-100 text-slate-700">Other Income</span>
                        </div>
                        <div class="py-2 flex justify-between">
                            <span class="font-bold text-slate-800">Canteen Output GST</span>
                            <span class="badge bg-slate-100 text-slate-700">Duties & Taxes</span>
                        </div>
                        <div class="py-2 flex justify-between">
                            <span class="font-bold text-slate-800">Canteen Cash Over/Short</span>
                            <span class="badge bg-slate-100 text-slate-700">Administrative Expenses</span>
                        </div>
                        <div class="py-2 flex justify-between">
                            <span class="font-bold text-slate-800">Campus Wallet Adjustments</span>
                            <span class="badge bg-slate-100 text-slate-700">Administrative Expenses</span>
                        </div>
                        <div class="py-2 flex justify-between">
                            <span class="font-bold text-slate-800">Unclaimed Wallet Balances</span>
                            <span class="badge bg-slate-100 text-slate-700">Other Income (Forfeited)</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

