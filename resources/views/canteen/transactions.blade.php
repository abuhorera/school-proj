@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/canteen.css') }}">

<div class="content-wrapper p-4">
    <div class="container-fluid">
        @include('canteen._header', ['title' => 'Wallet Transactions', 'subtitle' => 'Live ledger of all campus wallet debits and credits'])

        <!-- Filter Toolbar -->
        <div class="card shadow-sm border-0 rounded-xl my-4">
            <div class="card-body p-3">
                <form method="GET" action="{{ route('canteen.transactions') }}" class="row g-2 align-items-center">
                    <div class="col-md-6">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                            <input type="text" name="q" value="{{ request('q') }}" class="form-control border-start-0" placeholder="Search by description, reference, or bill #...">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <select name="type" class="form-select">
                            <option value="">All Types</option>
                            <option value="purchase" {{ request('type') == 'purchase' ? 'selected' : '' }}>Purchases (Debits)</option>
                            <option value="topup" {{ request('type') == 'topup' ? 'selected' : '' }}>Top-ups (Credits)</option>
                            <option value="adjustment" {{ request('type') == 'adjustment' ? 'selected' : '' }}>Adjustments</option>
                            <option value="refund" {{ request('type') == 'refund' ? 'selected' : '' }}>Refunds</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary w-100"><i class="fas fa-filter mr-1"></i> Filter Ledger</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Transactions Table -->
        <div class="card shadow-sm border-0 rounded-xl">
            <div class="table-responsive">
                <table class="table tpl-table cr-table mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>When</th>
                            <th>Wallet</th>
                            <th>Holder</th>
                            <th>Type</th>
                            <th>Description</th>
                            <th>Mode</th>
                            <th class="text-end">Amount</th>
                            <th class="text-end">Balance After</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $t)
                            <tr>
                                <td>{{ $t->id }}</td>
                                <td class="text-xs text-slate-500 whitespace-nowrap">
                                    {{ $t->created_at->format('d M Y, h:i A') }}
                                </td>
                                <td>
                                    <a href="{{ route('canteen.wallets.show', $t->wallet_id) }}" class="font-mono text-xs font-bold text-indigo-600">
                                        {{ $t->wallet ? $t->wallet->wallet_number : "W-{$t->wallet_id}" }}
                                    </a>
                                </td>
                                <td>
                                    <div class="font-bold text-slate-800 text-sm">{{ $t->wallet ? $t->wallet->holder_name : 'Member' }}</div>
                                    <div class="text-xs text-slate-400">{{ $t->wallet ? $t->wallet->holder_subtitle : '' }}</div>
                                </td>
                                <td>
                                    @if($t->type === 'purchase')
                                        <span class="badge bg-rose-100 text-rose-800 rounded-pill px-2.5 py-1 text-xs">Purchase</span>
                                    @elseif($t->type === 'topup')
                                        <span class="badge bg-emerald-100 text-emerald-800 rounded-pill px-2.5 py-1 text-xs">Top-up</span>
                                    @elseif($t->type === 'refund')
                                        <span class="badge bg-blue-100 text-blue-800 rounded-pill px-2.5 py-1 text-xs">Refund</span>
                                    @else
                                        <span class="badge bg-amber-100 text-amber-800 rounded-pill px-2.5 py-1 text-xs">Adjustment</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="text-sm text-slate-800">{{ $t->description }}</div>
                                    @if($t->reference)
                                        <div class="text-xs text-slate-400 font-mono">{{ $t->reference }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="text-xs uppercase font-semibold text-slate-500">{{ $t->payment_mode ?? 'wallet' }}</span>
                                </td>
                                <td class="text-end font-bold ct-money">
                                    @if(in_array($t->type, ['purchase']))
                                        <span class="text-rose-600">-₹{{ number_format(abs($t->amount), 2) }}</span>
                                    @elseif(in_array($t->type, ['topup', 'refund']))
                                        <span class="text-emerald-600">+₹{{ number_format(abs($t->amount), 2) }}</span>
                                    @else
                                        <span class="{{ $t->amount >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                            {{ $t->amount >= 0 ? '+' : '-' }}₹{{ number_format(abs($t->amount), 2) }}
                                        </span>
                                    @endif
                                </td>
                                <td class="text-end font-extrabold text-slate-900">
                                    ₹{{ number_format($t->balance_after, 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-4 text-slate-500">
                                    No transaction records found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($transactions->hasPages())
                <div class="p-3 border-top">
                    {{ $transactions->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

