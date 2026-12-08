@extends('layouts.app')

@section('title', 'Record Office Payment - Online Courses & LMS')

@section('content')
<link rel="stylesheet" href="{{ asset('css/courses.css') }}">

<div class="px-4 py-3 space-y-6">
    @include('courses._header', [
        'title' => 'Record Office Course Payment',
        'subtitle' => 'Accept payment at the school cashier desk, apply promo codes, and enrol the learner immediately.',
        'activeTab' => 'orders',
        'actions' => '<a href="' . route('courses.orders') . '" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 transition inline-flex items-center gap-1.5"><i class="fa-solid fa-arrow-left"></i> Back to Orders</a>'
    ])

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left 8 Cols: Cashier Checkout Form -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-sm">
                        <i class="fa-solid fa-cash-register"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-black text-slate-800">Cashier Payment Counter</h2>
                        <p class="text-[11px] text-slate-400">Generates a verified receipt &amp; grants course access instantly</p>
                    </div>
                </div>
            </div>

            <form action="{{ route('courses.orders.store') }}" method="POST" id="coOffice" class="p-6 space-y-5 text-xs">
                @csrf

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Choose Paid Course <span class="text-rose-500">*</span></label>
                    <select name="course_id" id="courseSelect" required onchange="updateCoursePrice(this)"
                            class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none font-semibold">
                        <option value="">-- Select a paid course --</option>
                        @foreach($courses as $c)
                            <option value="{{ $c->id }}" data-price="{{ $c->price }}" data-title="{{ $c->title }}" data-days="{{ $c->access_days ?: 365 }}" {{ old('course_id') == $c->id ? 'selected' : '' }}>
                                {{ $c->title }} — ₹{{ number_format($c->price, 2) }} · {{ $c->access_days ?: 365 }} days access
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Select Student / Learner <span class="text-rose-500">*</span></label>
                    <select name="learner_id" id="learnerSelect" required
                            class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none select2">
                        <option value="">-- Choose student --</option>
                        @foreach($students as $s)
                            <option value="{{ $s->id }}" {{ old('learner_id') == $s->id ? 'selected' : '' }}>
                                {{ $s->full_name }} ({{ $s->admission_no }}) · Class {{ $s->schoolClass->name ?? '—' }} ({{ $s->section->name ?? 'A' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Coupon Code (optional)</label>
                        <input type="text" name="coupon" id="couponCode" value="{{ old('coupon') }}" placeholder="e.g. SAVE20"
                               class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none uppercase font-mono">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Amount to Collect (&#8377;) <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" min="0" name="amount" id="amountInput" value="{{ old('amount') }}" required placeholder="0.00"
                               class="w-full text-base font-black text-emerald-700 py-2 px-3.5 rounded-xl border border-slate-200 bg-emerald-50/40 focus:bg-white focus:border-emerald-500 focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Payment Date <span class="text-rose-500">*</span></label>
                        <input type="date" name="paid_on" value="{{ old('paid_on', date('Y-m-d')) }}" required
                               class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Payment Mode <span class="text-rose-500">*</span></label>
                        <select name="pay_mode" required
                                class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                            <option value="cash" {{ old('pay_mode') == 'cash' ? 'selected' : '' }}>Cash</option>
                            <option value="upi" {{ old('pay_mode') == 'upi' ? 'selected' : '' }}>UPI (to school QR)</option>
                            <option value="cheque" {{ old('pay_mode') == 'cheque' ? 'selected' : '' }}>Cheque / DD</option>
                            <option value="bank_transfer" {{ old('pay_mode') == 'bank_transfer' ? 'selected' : '' }}>Bank Transfer / NEFT</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Transaction / Cheque Reference</label>
                        <input type="text" name="reference" value="{{ old('reference') }}" placeholder="UTR / Cheque no / Ref ID"
                               class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Deposit Account</label>
                        <select name="school_bank_account_id"
                                class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                            <option value="">Cash Drawer (Default)</option>
                            @foreach($bankAccounts as $acc)
                                <option value="{{ $acc->id }}" {{ old('school_bank_account_id') == $acc->id ? 'selected' : '' }}>
                                    {{ $acc->bank_name }} · {{ $acc->account_number }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-between gap-3">
                    <a href="{{ route('courses.orders') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700 transition">Cancel</a>
                    <button type="submit"
                            class="px-5 py-2.5 rounded-xl text-xs font-bold text-white transition cursor-pointer hover:brightness-110 inline-flex items-center gap-2"
                            style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%); box-shadow: 0 4px 12px -2px rgba(79, 70, 229, 0.35);">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Record Payment &amp; Enrol Learner</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Right 4 Cols: Checkout Summary & Active Coupons -->
        <div class="lg:col-span-4 space-y-5">
            <div class="bg-slate-900 text-white rounded-2xl p-5 shadow-md space-y-4">
                <div class="flex items-center gap-2 text-xs font-black uppercase tracking-wider text-amber-300">
                    <i class="fa-solid fa-receipt"></i> Live Order Summary
                </div>
                <div class="space-y-2.5 text-xs">
                    <div class="flex justify-between py-1.5 border-b border-slate-800">
                        <span class="text-slate-400">Selected Course</span>
                        <span class="font-bold text-right truncate max-w-[170px]" id="sumCourse">—</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-slate-800">
                        <span class="text-slate-400">Access Period</span>
                        <span class="font-bold" id="sumDays">—</span>
                    </div>
                    <div class="flex justify-between py-1.5">
                        <span class="text-slate-400">Course Base Price</span>
                        <span class="font-black text-emerald-400" id="sumPrice">&#8377;0.00</span>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 space-y-3">
                <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-ticket text-indigo-500"></i> Active Coupons
                </h3>
                @forelse($coupons as $cp)
                    <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 text-xs">
                        <div>
                            <span class="font-mono font-black text-indigo-700">{{ $cp->code }}</span>
                            <div class="text-[10px] text-slate-500">{{ $cp->discount_label }}</div>
                        </div>
                        <button type="button" onclick="applyCouponHint('{{ $cp->code }}')"
                                class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:border-indigo-300 text-[11px] font-bold text-slate-700 cursor-pointer">
                            Use
                        </button>
                    </div>
                @empty
                    <p class="text-[11px] text-slate-400">No active promo codes configured right now.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

<script>
function updateCoursePrice(sel) {
    var opt = sel.options[sel.selectedIndex];
    var price = opt ? opt.getAttribute('data-price') : null;
    var title = opt ? opt.getAttribute('data-title') : null;
    var days = opt ? opt.getAttribute('data-days') : null;
    if (price !== null && price !== undefined && price !== '') {
        document.getElementById('amountInput').value = parseFloat(price).toFixed(2);
        document.getElementById('sumCourse').innerText = title || 'Course';
        document.getElementById('sumDays').innerText = (days || '365') + ' days';
        document.getElementById('sumPrice').innerText = '₹' + parseFloat(price).toFixed(2);
    }
}
function applyCouponHint(code) {
    document.getElementById('couponCode').value = code;
}
</script>
@endsection
