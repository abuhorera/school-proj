@extends('layouts.app')
@section('flash_handled', '1')

@section('title', 'Record Office Payment · Online Courses & LMS')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/courses.css') }}">
@endpush

@section('content')
<div class="content-wrapper">
    <div class="content">
        <div class="container-fluid pt-3">
            @include('courses._header', ['activeTab' => 'orders'])

            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="card shadow-sm border-0" style="border-radius: 10px;">
                        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="font-weight-bold mb-0 text-dark">
                                    <i class="fas fa-cash-register text-primary mr-2"></i> Record Office Payment
                                </h5>
                                <small class="text-muted">Accept payment at the cashier counter and grant course access instantly.</small>
                            </div>
                            <a href="{{ route('courses.orders') }}" class="btn btn-sm btn-outline-secondary">
                                <i class="fas fa-arrow-left mr-1"></i> Back to Orders
                            </a>
                        </div>
                        <div class="card-body p-4">
                            @if($errors->any())
                                <div class="alert alert-danger">
                                    <ul class="mb-0">
                                        @foreach($errors->all() as $err)
                                            <li>{{ $err }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <form action="{{ route('courses.orders.store') }}" method="POST" id="coOffice">
                                @csrf

                                <!-- 1. Course Selection -->
                                <div class="form-group mb-4">
                                    <label class="font-weight-bold text-dark">Choose Paid Course <span class="text-danger">*</span></label>
                                    <select name="course_id" id="courseSelect" class="form-control" required onchange="updateCoursePrice(this)">
                                        <option value="">-- Select a course --</option>
                                        @foreach($courses as $c)
                                            <option value="{{ $c->id }}" data-price="{{ $c->price }}" {{ old('course_id') == $c->id ? 'selected' : '' }}>
                                                {{ $c->title }} — ₹{{ number_format($c->price, 2) }} · {{ $c->access_days ?: 365 }} days access
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- 2. Learner Selection -->
                                <div class="form-group mb-4">
                                    <label class="font-weight-bold text-dark">Select Student / Learner <span class="text-danger">*</span></label>
                                    <select name="learner_id" id="learnerSelect" class="form-control select2" required>
                                        <option value="">-- Choose student --</option>
                                        @foreach($students as $s)
                                            <option value="{{ $s->id }}" {{ old('learner_id') == $s->id ? 'selected' : '' }}>
                                                {{ $s->full_name }} ({{ $s->admission_no }}) · Class {{ $s->schoolClass->name ?? '—' }} ({{ $s->section->name ?? 'A' }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="row">
                                    <!-- 3. Coupon Code -->
                                    <div class="col-md-6 form-group mb-4">
                                        <label class="font-weight-bold text-dark">Coupon Code (optional)</label>
                                        <input type="text" name="coupon" id="couponCode" class="form-control text-uppercase" placeholder="e.g. DEMO20" value="{{ old('coupon') }}">
                                        <small class="text-muted">Available coupons: DEMO20 (20% off)</small>
                                    </div>

                                    <!-- 4. Amount to Collect -->
                                    <div class="col-md-6 form-group mb-4">
                                        <label class="font-weight-bold text-dark">Amount to Collect (₹) <span class="text-danger">*</span></label>
                                        <input type="number" step="0.01" min="0" name="amount" id="amountInput" class="form-control font-weight-bold" style="font-size: 18px; color: #047857;" placeholder="0.00" value="{{ old('amount') }}" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <!-- 5. Payment Date -->
                                    <div class="col-md-6 form-group mb-4">
                                        <label class="font-weight-bold text-dark">Payment Date <span class="text-danger">*</span></label>
                                        <input type="date" name="paid_on" class="form-control" value="{{ old('paid_on', date('Y-m-d')) }}" required>
                                    </div>

                                    <!-- 6. Payment Mode -->
                                    <div class="col-md-6 form-group mb-4">
                                        <label class="font-weight-bold text-dark">Payment Mode <span class="text-danger">*</span></label>
                                        <select name="pay_mode" class="form-control" required>
                                            <option value="cash" {{ old('pay_mode') == 'cash' ? 'selected' : '' }}>Cash</option>
                                            <option value="upi" {{ old('pay_mode') == 'upi' ? 'selected' : '' }}>UPI (to school QR)</option>
                                            <option value="cheque" {{ old('pay_mode') == 'cheque' ? 'selected' : '' }}>Cheque / DD</option>
                                            <option value="bank_transfer" {{ old('pay_mode') == 'bank_transfer' ? 'selected' : '' }}>Bank transfer / NEFT</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="row">
                                    <!-- 7. Reference Number -->
                                    <div class="col-md-6 form-group mb-4">
                                        <label class="font-weight-bold text-dark">Transaction / Cheque Reference</label>
                                        <input type="text" name="reference" class="form-control" placeholder="UTR / Cheque no / Transaction ID" value="{{ old('reference') }}">
                                    </div>

                                    <!-- 8. School Bank Account -->
                                    <div class="col-md-6 form-group mb-4">
                                        <label class="font-weight-bold text-dark">Deposit Account</label>
                                        <select name="school_bank_account_id" class="form-control">
                                            <option value="">Cash Drawer (Default)</option>
                                            @foreach($bankAccounts as $acc)
                                                <option value="{{ $acc->id }}" {{ old('school_bank_account_id') == $acc->id ? 'selected' : '' }}>
                                                    {{ $acc->bank_name }} · {{ $acc->account_number }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="pt-3 border-top d-flex justify-content-between align-items-center">
                                    <a href="{{ route('courses.orders') }}" class="btn btn-light">Cancel</a>
                                    <button type="submit" class="btn tpl-btn-primary px-4 font-weight-bold">
                                        <i class="fas fa-check-circle mr-1"></i> Record Payment and Enrol Learner
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function updateCoursePrice(sel) {
    var opt = sel.options[sel.selectedIndex];
    var price = opt.getAttribute('data-price');
    if (price !== null && price !== undefined) {
        document.getElementById('amountInput').value = parseFloat(price).toFixed(2);
    }
}
</script>
@endsection

