@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/canteen.css') }}">

<div class="content-wrapper p-4">
    <div class="container-fluid">
        @include('canteen._header', ['title' => 'Canteen Refunds', 'subtitle' => 'Returned orders, cancelled counter bills and wallet refund records'])

        <!-- Refunds Table -->
        <div class="card shadow-sm border-0 rounded-xl my-4">
            <div class="card-header bg-white py-3 border-b flex items-center justify-between">
                <h5 class="font-bold text-slate-800 mb-0">Refunds Audit Log</h5>
                <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#ctRefund">
                    <i class="fas fa-undo mr-1"></i> Issue Order Refund
                </button>
            </div>
            <div class="table-responsive">
                <table class="table tpl-table cr-table mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Refund #</th>
                            <th>Original Bill</th>
                            <th>Returned To</th>
                            <th>Reason</th>
                            <th>Recorded By</th>
                            <th>Status</th>
                            <th class="text-end">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($refunds as $rf)
                            <tr>
                                <td>{{ $rf->id }}</td>
                                <td>
                                    <div class="font-bold text-slate-900">{{ $rf->refund_number }}</div>
                                    <div class="text-xs text-slate-500">{{ $rf->created_at->format('d M, h:i A') }}</div>
                                </td>
                                <td>
                                    @if($rf->order)
                                        <a href="{{ route('canteen.pos.receipt', $rf->order_id) }}" target="_blank" class="font-mono text-xs font-bold text-indigo-600">
                                            {{ $rf->order->bill_no }}
                                        </a>
                                    @else
                                        <span class="text-slate-400 font-mono text-xs">BILL-{{ $rf->order_id }}</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $rf->refund_method === 'wallet' ? 'bg-purple-100 text-purple-800' : 'bg-slate-100 text-slate-800' }} rounded-pill px-2.5 py-1 text-xs">
                                        {{ $rf->refund_method === 'wallet' ? 'Campus Wallet' : 'Cash Tender' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="text-xs text-slate-700 italic">“{{ $rf->reason ?? 'Order cancelled' }}”</div>
                                </td>
                                <td class="text-xs text-slate-600">
                                    {{ $rf->staff ? ($rf->staff->first_name . ' ' . $rf->staff->last_name) : 'School Admin' }}
                                </td>
                                <td>
                                    <span class="badge bg-emerald-100 text-emerald-800 rounded-pill px-2.5 py-1 text-xs">
                                        {{ ucfirst($rf->status) }}
                                    </span>
                                </td>
                                <td class="text-end font-extrabold text-slate-900 ct-money">
                                    ₹{{ number_format($rf->amount, 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-4 text-slate-500">
                                    No refunds recorded yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($refunds->hasPages())
                <div class="p-3 border-top">
                    {{ $refunds->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Modal: Record Refund -->
<div class="modal fade" id="ctRefund" tabindex="-1" aria-labelledby="ctRefundTitle" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('canteen.refunds.store') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-bold text-slate-800" id="ctRefundTitle">Record Order Refund</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body space-y-3">
                    <div>
                        <label class="form-label font-semibold text-xs text-slate-600 uppercase">Order / Bill ID</label>
                        <input type="number" name="order_id" required class="form-control" placeholder="Enter Order ID...">
                    </div>
                    <div>
                        <label class="form-label font-semibold text-xs text-slate-600 uppercase">Refund Amount (₹)</label>
                        <input type="number" step="0.01" name="amount" required class="form-control font-bold" placeholder="Leave empty for full refund">
                    </div>
                    <div>
                        <label class="form-label font-semibold text-xs text-slate-600 uppercase">Reason for Refund</label>
                        <textarea name="reason" required class="form-control" rows="2" placeholder="e.g. Food was cold, customer changed mind, item unavailable..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger"><i class="fas fa-undo mr-1"></i> Process Refund</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

