@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/canteen.css') }}">

<div class="content-wrapper p-4">
    <div class="container-fluid">
        @include('canteen._header', ['title' => 'Wallet Top-ups', 'subtitle' => 'Audit history of all credits added to student and staff campus wallets'])

        <!-- Stats Bar -->
        <div class="cr-stats">
            <div class="cr-stat">
                <div class="cr-stat-val">₹{{ number_format($stats['total_today'], 2) }}</div>
                <div class="cr-stat-lbl">topped up today</div>
                <div class="cr-stat-sub">across all payment channels</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val">₹{{ number_format($stats['total_month'], 2) }}</div>
                <div class="cr-stat-lbl">topped up this month</div>
                <div class="cr-stat-sub">calendar month total</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val">{{ $stats['total_count'] }}</div>
                <div class="cr-stat-lbl">total top-up receipts</div>
                <div class="cr-stat-sub">lifetime count</div>
            </div>
        </div>

        <!-- Filter Toolbar -->
        <div class="card shadow-sm border-0 rounded-xl my-4">
            <div class="card-body p-3">
                <form method="GET" action="{{ route('canteen.topups') }}" class="row g-2 align-items-center">
                    <div class="col-md-6">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                            <input type="text" name="q" value="{{ request('q') }}" class="form-control border-start-0" placeholder="Search by top-up receipt number...">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <select name="payment_method" class="form-select">
                            <option value="">All Payment Modes</option>
                            <option value="cash" {{ request('payment_method') == 'cash' ? 'selected' : '' }}>Cash</option>
                            <option value="upi" {{ request('payment_method') == 'upi' ? 'selected' : '' }}>UPI / QR</option>
                            <option value="card" {{ request('payment_method') == 'card' ? 'selected' : '' }}>Card</option>
                            <option value="netbanking" {{ request('payment_method') == 'netbanking' ? 'selected' : '' }}>Net Banking</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary w-100"><i class="fas fa-filter mr-1"></i> Filter Top-ups</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Top-ups Table -->
        <div class="card shadow-sm border-0 rounded-xl">
            <div class="table-responsive">
                <table class="table tpl-table cr-table mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Top-up Number</th>
                            <th>Date & Time</th>
                            <th>Wallet</th>
                            <th>Holder</th>
                            <th>Mode</th>
                            <th>Reference</th>
                            <th class="text-end">Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($topups as $tp)
                            <tr>
                                <td>{{ $tp->id }}</td>
                                <td>
                                    <span class="font-mono font-bold text-indigo-600">{{ $tp->topup_number }}</span>
                                </td>
                                <td class="text-xs text-slate-500 whitespace-nowrap">
                                    {{ $tp->created_at->format('d M Y, h:i A') }}
                                </td>
                                <td>
                                    <a href="{{ route('canteen.wallets.show', $tp->wallet_id) }}" class="font-mono text-xs font-semibold text-slate-700">
                                        {{ $tp->wallet ? $tp->wallet->wallet_number : "W-{$tp->wallet_id}" }}
                                    </a>
                                </td>
                                <td>
                                    <div class="font-bold text-slate-800 text-sm">{{ $tp->wallet ? $tp->wallet->holder_name : 'Member' }}</div>
                                    <div class="text-xs text-slate-400">{{ $tp->wallet ? $tp->wallet->holder_subtitle : '' }}</div>
                                </td>
                                <td>
                                    <span class="badge bg-slate-100 text-slate-800 border uppercase px-2 py-0.5 text-xs font-semibold">
                                        {{ $tp->payment_method }}
                                    </span>
                                </td>
                                <td class="font-mono text-xs text-slate-500">
                                    {{ $tp->reference_number ?? '—' }}
                                </td>
                                <td class="text-end font-extrabold text-emerald-600 ct-money">
                                    ₹{{ number_format($tp->amount, 2) }}
                                </td>
                                <td>
                                    <span class="badge bg-emerald-100 text-emerald-800 rounded-pill px-2.5 py-1 text-xs">
                                        {{ ucfirst($tp->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-4 text-slate-500">
                                    No top-up records found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($topups->hasPages())
                <div class="p-3 border-top">
                    {{ $topups->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

