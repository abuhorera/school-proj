@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/canteen.css') }}">

<div class="content-wrapper p-4">
    <div class="container-fluid">
        @include('canteen._header', [
            'title' => 'Wallet · ' . $wallet->holder_name,
            'subtitle' => $wallet->wallet_number . ' · ' . $wallet->holder_subtitle
        ])

        <!-- Top summary header -->
        <div class="card shadow-sm border-0 rounded-xl mb-4 p-4 bg-white">
            <div class="row align-items-center">
                <div class="col-md-7 flex items-center gap-4">
                    <img src="{{ $wallet->holder_photo ?? 'https://ui-avatars.com/api/?name=' . urlencode($wallet->holder_name) }}" class="w-16 h-16 rounded-full border-2 border-slate-200">
                    <div>
                        <div class="flex items-center gap-2">
                            <h4 class="font-bold text-slate-900 mb-0">{{ $wallet->holder_name }}</h4>
                            @if($wallet->status === 'active')
                                <span class="badge bg-emerald-100 text-emerald-800 rounded-pill px-2.5 py-0.5 text-xs font-semibold">Active</span>
                            @elseif($wallet->status === 'frozen')
                                <span class="badge bg-rose-100 text-rose-800 rounded-pill px-2.5 py-0.5 text-xs font-semibold">Frozen</span>
                            @else
                                <span class="badge bg-slate-100 text-slate-800 rounded-pill px-2.5 py-0.5 text-xs font-semibold">{{ ucfirst($wallet->status) }}</span>
                            @endif
                        </div>
                        <div class="text-xs text-slate-500 mt-1">
                            {{ $wallet->wallet_number }} · {{ $wallet->holder_subtitle }} · RFID: <span class="font-mono font-semibold text-slate-700">{{ $wallet->card_uid ?? 'Unassigned' }}</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-5 text-end flex justify-end items-center gap-3">
                    <div class="text-right">
                        <div class="text-xs text-slate-500 font-semibold uppercase">Current Balance</div>
                        <div class="text-3xl font-extrabold text-slate-900">₹{{ number_format($wallet->balance, 2) }}</div>
                    </div>
                    <button type="button" class="btn btn-solid btn-lg" data-bs-toggle="modal" data-bs-target="#ctTopup">
                        <i class="fas fa-plus mr-1"></i> Top-up
                    </button>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Left Column: Transactions Statement -->
            <div class="col-lg-7 mb-4">
                <div class="card shadow-sm border-0 rounded-xl overflow-hidden">
                    <div class="card-header bg-white py-3 border-b flex items-center justify-between">
                        <h5 class="font-bold text-slate-800 mb-0">Statement / Ledger</h5>
                        <span class="text-xs text-slate-500">{{ $wallet->transactions->count() }} transactions recorded</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table tpl-table cr-table mb-0">
                            <thead>
                                <tr>
                                    <th>When</th>
                                    <th>What</th>
                                    <th class="text-end">In (₹)</th>
                                    <th class="text-end">Out (₹)</th>
                                    <th class="text-end">Balance</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($wallet->transactions as $t)
                                    <tr>
                                        <td class="text-xs text-slate-500">
                                            {{ $t->created_at->format('d M, h:i A') }}
                                        </td>
                                        <td>
                                            <div class="font-semibold text-slate-800 text-sm">{{ $t->description }}</div>
                                            @if($t->reference)
                                                <div class="text-xs text-slate-400 font-mono">{{ $t->reference }}</div>
                                            @endif
                                        </td>
                                        <td class="text-end font-semibold text-emerald-600">
                                            @if($t->amount > 0 && in_array($t->type, ['topup', 'refund']))
                                                +₹{{ number_format($t->amount, 2) }}
                                            @elseif($t->type === 'adjustment' && $t->amount > 0)
                                                +₹{{ number_format($t->amount, 2) }}
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="text-end font-semibold text-rose-600">
                                            @if($t->type === 'purchase')
                                                -₹{{ number_format($t->amount, 2) }}
                                            @elseif($t->type === 'adjustment' && $t->amount < 0)
                                                -₹{{ number_format(abs($t->amount), 2) }}
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="text-end font-bold text-slate-900">
                                            ₹{{ number_format($t->balance_after, 2) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-slate-500">
                                            No transactions yet for this wallet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Right Column: Settings & Controls -->
            <div class="col-lg-5 mb-4 space-y-4">
                <!-- Freeze Control -->
                <div class="ct-box">
                    <h6 class="font-bold text-slate-800 mb-2 flex items-center justify-between">
                        <span><i class="fas fa-lock text-slate-600 mr-2"></i> Freeze Status</span>
                        @if($wallet->status === 'frozen')
                            <span class="text-xs text-rose-600 font-bold">FROZEN</span>
                        @else
                            <span class="text-xs text-emerald-600 font-bold">UNLOCKED</span>
                        @endif
                    </h6>
                    <p class="text-xs text-slate-500 mb-3">
                        When frozen, no purchases can be made at any counter. Money can still be topped up.
                    </p>
                    <form method="POST" action="{{ route('canteen.wallets.freeze', $wallet->id) }}">
                        @csrf
                        @if($wallet->status === 'frozen')
                            <div class="alert alert-warning p-2 text-xs mb-2">
                                <b>Reason:</b> {{ $wallet->frozen_reason ?? 'Parent or Admin request' }}
                            </div>
                            <button type="submit" class="btn btn-outline-success btn-sm w-100 font-bold">
                                <i class="fas fa-unlock mr-1"></i> Unfreeze Wallet
                            </button>
                        @else
                            <div class="input-group mb-2">
                                <input type="text" name="reason" class="form-control form-control-sm" placeholder="Reason for freeze (optional)...">
                                <button type="submit" class="btn btn-outline-danger btn-sm font-bold">
                                    <i class="fas fa-lock mr-1"></i> Freeze Wallet
                                </button>
                            </div>
                        @endif
                    </form>
                </div>

                <!-- Limits -->
                <div class="ct-box">
                    <h6 class="font-bold text-slate-800 mb-2">
                        <i class="fas fa-sliders-h text-slate-600 mr-2"></i> Spend Limits
                    </h6>
                    <form method="POST" action="{{ route('canteen.wallets.limits', $wallet->id) }}">
                        @csrf
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="text-xs text-slate-600 font-semibold uppercase">Daily Limit (₹)</label>
                                <input type="number" step="0.01" name="daily_limit" value="{{ $wallet->daily_limit }}" class="form-control form-control-sm">
                            </div>
                            <div class="col-6">
                                <label class="text-xs text-slate-600 font-semibold uppercase">Parent Max/Bill (₹)</label>
                                <input type="number" step="0.01" name="parent_txn_limit" value="{{ $wallet->parent_txn_limit }}" class="form-control form-control-sm">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Save Limits</button>
                    </form>
                </div>

                <!-- RFID Card Pairing -->
                <div class="ct-box">
                    <h6 class="font-bold text-slate-800 mb-2">
                        <i class="fas fa-id-card text-slate-600 mr-2"></i> Chip Card (RFID / NFC)
                    </h6>
                    <form method="POST" action="{{ route('canteen.wallets.cards', $wallet->id) }}">
                        @csrf
                        <div class="input-group mb-2">
                            <input type="text" name="card_uid" value="{{ $wallet->card_uid }}" class="form-control form-control-sm font-mono" placeholder="Scan or enter card UID...">
                            <button type="submit" class="btn btn-outline-primary btn-sm">Save Card</button>
                        </div>
                    </form>
                </div>

                <!-- Balance Correction / Manual Adjustment -->
                <div class="ct-box">
                    <h6 class="font-bold text-slate-800 mb-2">
                        <i class="fas fa-balance-scale text-slate-600 mr-2"></i> Balance Adjustment / Correction
                    </h6>
                    <form method="POST" action="{{ route('canteen.wallets.adjust', $wallet->id) }}">
                        @csrf
                        <div class="row g-2 mb-2">
                            <div class="col-5">
                                <select name="direction" class="form-select form-select-sm font-bold">
                                    <option value="credit">Add (+ Credit)</option>
                                    <option value="debit">Take (- Debit)</option>
                                </select>
                            </div>
                            <div class="col-7">
                                <input type="number" step="0.01" name="amount" placeholder="Amount (₹)" required class="form-control form-control-sm">
                            </div>
                        </div>
                        <input type="text" name="reason" placeholder="Mandatory reason for audit..." required class="form-control form-control-sm mb-2">
                        <button type="submit" class="btn btn-outline-dark btn-sm w-100">Post Correction</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Topup -->
<div class="modal fade" id="ctTopup" tabindex="-1" aria-labelledby="ctTopupTitle" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('canteen.wallets.topup', $wallet->id) }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-bold text-slate-800" id="ctTopupTitle">Top up {{ $wallet->holder_name }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body space-y-3">
                    <div>
                        <label class="form-label font-semibold text-xs text-slate-600 uppercase">Amount to Add (₹)</label>
                        <input type="number" step="1" name="amount" value="500" required class="form-control form-control-lg font-bold text-slate-900">
                    </div>
                    <div>
                        <label class="form-label font-semibold text-xs text-slate-600 uppercase">Payment Mode</label>
                        <select name="payment_method" class="form-select">
                            <option value="cash">Cash (received at office/counter)</option>
                            <option value="upi">UPI / QR Code</option>
                            <option value="card">Debit / Credit Card</option>
                            <option value="netbanking">Net Banking</option>
                            <option value="cheque">Cheque</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label font-semibold text-xs text-slate-600 uppercase">Reference / Receipt # (optional)</label>
                        <input type="text" name="reference_number" class="form-control" placeholder="Bank ref, UTR, or receipt...">
                    </div>
                    <div>
                        <label class="form-label font-semibold text-xs text-slate-600 uppercase">Notes (optional)</label>
                        <input type="text" name="notes" class="form-control" placeholder="Notes for family...">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-check mr-1"></i> Add Money Now</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

