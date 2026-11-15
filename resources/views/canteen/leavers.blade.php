@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/canteen.css') }}">

<div class="content-wrapper p-4">
    <div class="container-fluid">
        @include('canteen._header', ['title' => 'Wallet Leavers', 'subtitle' => 'Students or staff who left school but still have positive balances in their campus wallet'])

        <!-- Stats Bar -->
        <div class="cr-stats">
            <div class="cr-stat">
                <div class="cr-stat-val" style="color: {{ $stats['leavers_count'] > 0 ? '#ef4444' : '#10b981' }};">
                    {{ $stats['leavers_count'] }}
                </div>
                <div class="cr-stat-lbl">leavers with wallet money</div>
                <div class="cr-stat-sub">unsettled balances</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val">₹{{ number_format($stats['total_unclaimed'], 2) }}</div>
                <div class="cr-stat-lbl">total unclaimed balance</div>
                <div class="cr-stat-sub">owed to departed families</div>
            </div>
        </div>

        <div class="card shadow-sm border-0 rounded-xl my-4">
            <div class="card-header bg-white py-3 border-b flex items-center justify-between">
                <div>
                    <h5 class="font-bold text-slate-800 mb-0">Unclaimed Wallets</h5>
                    <p class="text-xs text-slate-500 mb-0">School leavers must be paid back in cash, transferred to an enrolled sibling, or forfeited.</p>
                </div>
                <form method="POST" action="{{ route('canteen.leavers.check') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-sync-alt mr-1"></i> Scan for Leavers
                    </button>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table tpl-table cr-table mb-0">
                    <thead>
                        <tr>
                            <th>Wallet</th>
                            <th>Student / Member</th>
                            <th>Status</th>
                            <th class="text-end">Balance</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($leavers as $lv)
                            <tr>
                                <td>
                                    <a href="{{ route('canteen.wallets.show', $lv->id) }}" class="font-mono font-bold text-indigo-600">
                                        {{ $lv->wallet_number }}
                                    </a>
                                </td>
                                <td>
                                    <div class="font-bold text-slate-800 text-sm">{{ $lv->holder_name }}</div>
                                    <div class="text-xs text-slate-500">{{ $lv->holder_subtitle }}</div>
                                </td>
                                <td>
                                    <span class="badge bg-amber-100 text-amber-800 rounded-pill px-2.5 py-1 text-xs">
                                        Holder Left School
                                    </span>
                                </td>
                                <td class="text-end font-extrabold text-rose-600 ct-money">
                                    ₹{{ number_format($lv->balance, 2) }}
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <!-- Pay Back Cash -->
                                        <form method="POST" action="{{ route('canteen.leavers.payBack', $lv->id) }}" class="d-inline" onsubmit="return confirm('Pay back ₹{{ number_format($lv->balance, 2) }} in cash to {{ $lv->holder_name }}?');">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-success btn-sm" title="Pay back cash">
                                                <i class="fas fa-money-bill-wave mr-1"></i> Pay Back
                                            </button>
                                        </form>

                                        <!-- Forfeit to school fund -->
                                        <form method="POST" action="{{ route('canteen.leavers.forfeit', $lv->id) }}" class="d-inline" onsubmit="return confirm('Forfeit remaining ₹{{ number_format($lv->balance, 2) }} to School Fund?');">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Forfeit to School Fund">
                                                <i class="fas fa-archive mr-1"></i> Forfeit
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-slate-500">
                                    <i class="fas fa-check-circle text-emerald-500 mr-1"></i> No departed students have pending wallet balances. All clear!
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

