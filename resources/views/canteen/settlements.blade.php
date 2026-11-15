@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/canteen.css') }}">

<div class="content-wrapper p-4">
    <div class="container-fluid">
        @include('canteen._header', [
            'title' => 'Contractor Settlements',
            'subtitle' => 'Outlets run by third-party caterers: net sales collected by school less contractual commission payable to vendor.'
        ])

        <!-- Top Action Bar -->
        <div class="card shadow-sm border-0 rounded-xl my-4">
            <div class="card-body p-3 flex items-center justify-between">
                <div>
                    <h5 class="font-bold text-slate-800 mb-0">Vendor Settlements & Payouts</h5>
                    <p class="text-xs text-slate-500 mb-0">Compute monthly net sales, deduct agreed commission, and record vendor remittance.</p>
                </div>
                <button type="button" class="btn btn-solid btn-sm" data-bs-toggle="modal" data-bs-target="#ctAddSettlement">
                    <i class="fas fa-file-invoice-dollar mr-1"></i> Generate Settlement
                </button>
            </div>
        </div>

        <!-- Settlements Table -->
        <div class="card shadow-sm border-0 rounded-xl">
            <div class="table-responsive">
                <table class="table tpl-table cr-table mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Settlement #</th>
                            <th>Outlet / Contractor</th>
                            <th>Billing Period</th>
                            <th class="text-end">Gross Sales</th>
                            <th class="text-end">Commission</th>
                            <th class="text-end">Net Payable</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($settlements as $st)
                            <tr>
                                <td>{{ $st->id }}</td>
                                <td>
                                    <span class="font-mono font-bold text-indigo-600">{{ $st->settlement_number }}</span>
                                </td>
                                <td>
                                    <div class="font-bold text-slate-800 text-sm">{{ $st->outlet->name ?? 'Outlet' }}</div>
                                    <div class="text-xs text-slate-500">{{ $st->contractor_name }}</div>
                                </td>
                                <td class="text-xs text-slate-600">
                                    {{ \Carbon\Carbon::parse($st->period_from)->format('d M') }} — {{ \Carbon\Carbon::parse($st->period_to)->format('d M Y') }}
                                </td>
                                <td class="text-end font-semibold text-slate-700 ct-money">
                                    ₹{{ number_format($st->gross_sales, 2) }}
                                </td>
                                <td class="text-end text-xs text-amber-700">
                                    -₹{{ number_format($st->commission_amount, 2) }} ({{ $st->commission_rate }}%)
                                </td>
                                <td class="text-end font-extrabold text-slate-900 ct-money">
                                    ₹{{ number_format($st->payable_amount, 2) }}
                                </td>
                                <td>
                                    @if($st->status === 'paid')
                                        <span class="badge bg-emerald-100 text-emerald-800 rounded-pill px-2.5 py-1 text-xs">
                                            PAID ({{ $st->payment_reference }})
                                        </span>
                                    @else
                                        <span class="badge bg-amber-100 text-amber-800 rounded-pill px-2.5 py-1 text-xs">
                                            Draft / Unpaid
                                        </span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if($st->status !== 'paid')
                                        <form method="POST" action="{{ route('canteen.settlements.pay', $st->id) }}" class="d-inline" onsubmit="return confirm('Mark settlement as paid to contractor?');">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-success btn-sm py-1 px-2 text-xs">
                                                <i class="fas fa-check mr-1"></i> Mark Paid
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-400">Settled</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-4 text-slate-500">
                                    No contractor settlements generated yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Generate Settlement -->
<div class="modal fade" id="ctAddSettlement" tabindex="-1" aria-labelledby="ctAddSettlementTitle" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('canteen.settlements.store') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-bold text-slate-800" id="ctAddSettlementTitle">Generate Contractor Settlement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body space-y-3">
                    <div>
                        <label class="form-label font-semibold text-xs text-slate-600 uppercase">Contractor Outlet</label>
                        <select name="outlet_id" required class="form-select">
                            @foreach($contractorOutlets as $co)
                                <option value="{{ $co->id }}">{{ $co->name }} ({{ $co->contractor_name }} · {{ $co->contractor_commission_pct }}%)</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <label class="form-label font-semibold text-xs text-slate-600 uppercase">Date From</label>
                            <input type="date" name="date_from" value="{{ \Carbon\Carbon::today()->startOfMonth()->toDateString() }}" required class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label font-semibold text-xs text-slate-600 uppercase">Date To</label>
                            <input type="date" name="date_to" value="{{ \Carbon\Carbon::today()->toDateString() }}" required class="form-control">
                        </div>
                    </div>
                    <div>
                        <label class="form-label font-semibold text-xs text-slate-600 uppercase">Settlement Notes (optional)</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="e.g. Monthly juice bar settlement for current cycle..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-calculator mr-1"></i> Calculate & Save</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

