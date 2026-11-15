@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', 'Course Orders & Office Payments · Online Courses & LMS')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/courses.css') }}">
@endpush

@section('content')
<div class="content-wrapper">
    <div class="content">
        <div class="container-fluid pt-3">
            @include('courses._header', ['activeTab' => 'orders'])

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                </div>
            @endif

            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="cr-stats mb-0">
                    <div class="cr-stat">
                        <span class="tpl-ico is-green"><i class="fas fa-rupee-sign"></i></span>
                        <div>
                            <div class="cr-stat-val">₹{{ number_format($totalRevenue, 2) }}</div>
                            <div class="cr-stat-lbl">received · {{ $orders->where('status', 'paid')->count() }} paid orders</div>
                        </div>
                    </div>
                    <div class="cr-stat">
                        <span class="tpl-ico is-red"><i class="fas fa-undo"></i></span>
                        <div>
                            <div class="cr-stat-val">₹{{ number_format($refundedRevenue, 2) }}</div>
                            <div class="cr-stat-lbl">refunded total</div>
                        </div>
                    </div>
                </div>

                <div>
                    <a href="{{ route('courses.orders.create') }}" class="btn tpl-btn-primary">
                        <i class="fas fa-cash-register mr-1"></i> Record Office Payment
                    </a>
                </div>
            </div>

            <!-- GL Accounts Integration Alert -->
            <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap mb-3" style="border-radius: 8px;">
                <div>
                    <i class="fas fa-balance-scale mr-2 text-warning"></i>
                    <b>General Ledger Sync:</b> Keep school accounts up to date. You can post all paid course receipts to Financial Accounts (Incomes).
                </div>
                <form action="{{ route('courses.settings.postAccounts') }}" method="POST" class="mt-2 mt-md-0">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-dark font-weight-bold">
                        <i class="fas fa-book mr-1"></i> Post to Accounts Ledger
                    </button>
                </form>
            </div>

            <div class="cr-panel">
                <div class="table-responsive">
                    <table class="table tpl-table cr-table">
                        <thead>
                            <tr>
                                <th class="tpl-td-num">#</th>
                                <th>Receipt / Order</th>
                                <th>Learner</th>
                                <th>Course</th>
                                <th>How / Mode</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($orders as $index => $ord)
                                <tr>
                                    <td class="tpl-td-num">{{ $index + 1 }}</td>
                                    <td>
                                        <div class="font-weight-bold text-dark">{{ $ord->receipt_no }}</div>
                                        <small class="text-muted font-monospace">{{ $ord->order_no }}</small>
                                    </td>
                                    <td>
                                        <div class="font-weight-bold">{{ $ord->buyer_name }}</div>
                                        <small class="text-muted">{{ ucfirst($ord->user_type) }}</small>
                                    </td>
                                    <td>
                                        <span class="font-weight-bold text-primary">{{ $ord->course->title ?? 'Course' }}</span>
                                        @if($ord->coupon_code)
                                            <span class="badge badge-light border ml-1"><i class="fas fa-tag mr-1 text-success"></i>{{ $ord->coupon_code }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <small class="text-muted">Office · {{ strtoupper($ord->pay_mode) }}</small>
                                    </td>
                                    <td>
                                        <span class="font-weight-bold text-dark">₹{{ number_format($ord->amount, 2) }}</span>
                                    </td>
                                    <td>
                                        @if($ord->status === 'paid')
                                            <span class="badge badge-success">Paid</span>
                                        @elseif($ord->status === 'refunded')
                                            <span class="badge badge-danger">Refunded</span>
                                        @else
                                            <span class="badge badge-secondary">{{ ucfirst($ord->status) }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <small class="text-muted">{{ $ord->paid_on ? \Carbon\Carbon::parse($ord->paid_on)->format('d M Y') : '—' }}</small>
                                    </td>
                                    <td class="text-right">
                                        <div class="d-inline-flex gap-1">
                                            <a href="{{ route('courses.orders.receipt', $ord->id) }}" target="_blank" class="btn btn-xs btn-outline-secondary" title="View / Print Receipt">
                                                <i class="fas fa-receipt mr-1"></i> Receipt
                                            </a>
                                            @if($ord->status === 'paid')
                                                <form action="{{ route('courses.orders.refund', $ord->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to refund this order? This will also revoke any certificates.');" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-xs btn-outline-danger" title="Issue Refund">
                                                        <i class="fas fa-undo"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">
                                        <i class="fas fa-shopping-bag fa-2x mb-2 text-muted"></i>
                                        <p class="mb-0">No course orders recorded yet.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

