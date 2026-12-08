@extends('layouts.app')

@section('title', 'Course Orders & Cashier Desk - Online Courses & LMS')

@section('content')
<link rel="stylesheet" href="{{ asset('css/courses.css') }}">

<div class="px-4 py-3 space-y-6">
    @include('courses._header', [
        'title' => 'Course Orders & Cashier Desk',
        'subtitle' => 'Track paid course receipts, coupon redemptions, refunds, and General Ledger postings.',
        'activeTab' => 'orders',
        'actions' => '<a href="' . route('courses.orders.create') . '" class="px-4 py-2 rounded-xl text-xs font-bold text-white transition inline-flex items-center gap-1.5 hover:brightness-110" style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%); box-shadow: 0 4px 12px -2px rgba(79, 70, 229, 0.35);"><i class="fa-solid fa-cash-register"></i><span>Record Office Payment</span></a>'
    ])

    <!-- KPI Revenue Cards + GL Sync Banner -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
        <div class="lg:col-span-6 grid grid-cols-2 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs flex items-center justify-between gap-3">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Net Received</div>
                    <div class="text-2xl font-black text-emerald-600 mt-1">&#8377;{{ number_format($totalRevenue, 2) }}</div>
                    <div class="text-[11px] text-slate-500 mt-1">{{ $orders->where('status', 'paid')->count() }} paid {{ Str::plural('order', $orders->where('status', 'paid')->count()) }}</div>
                </div>
                <span class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-indian-rupee-sign"></i>
                </span>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs flex items-center justify-between gap-3">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Refunded Total</div>
                    <div class="text-2xl font-black text-rose-600 mt-1">&#8377;{{ number_format($refundedRevenue, 2) }}</div>
                    <div class="text-[11px] text-slate-500 mt-1">{{ $orders->where('status', 'refunded')->count() }} refunded</div>
                </div>
                <span class="w-11 h-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-rotate-left"></i>
                </span>
            </div>
        </div>

        <div class="lg:col-span-6 rounded-2xl bg-amber-50 border border-amber-200 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-start gap-3">
                <span class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-scale-balanced"></i>
                </span>
                <div class="text-xs text-amber-950">
                    <div class="font-black">General Ledger Sync</div>
                    <p class="text-[11px] text-amber-800/90 mt-0.5 leading-relaxed">
                        Post all unposted paid course receipts directly into School Financial Accounts (Incomes).
                    </p>
                </div>
            </div>
            <form action="{{ route('courses.settings.postAccounts') }}" method="POST" class="shrink-0">
                @csrf
                <button type="submit"
                        class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition inline-flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-book"></i>
                    <span>Post to Accounts Ledger</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Orders Table -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3 w-12">#</th>
                        <th class="px-4 py-3">Receipt / Order</th>
                        <th class="px-4 py-3">Learner</th>
                        <th class="px-4 py-3">Course &amp; Coupon</th>
                        <th class="px-4 py-3">Payment Mode</th>
                        <th class="px-4 py-3 text-right">Amount</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                    @forelse($orders as $index => $ord)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-3.5 text-slate-400 font-mono text-[11px]">{{ $index + 1 }}</td>
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-slate-900">{{ $ord->receipt_no }}</div>
                                <div class="text-[11px] font-mono text-slate-400">{{ $ord->order_no }}</div>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-slate-900">{{ $ord->buyer_name }}</div>
                                <div class="text-[11px] text-slate-400">{{ ucfirst($ord->user_type) }}</div>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-indigo-700">{{ $ord->course->title ?? 'Course' }}</div>
                                @if($ord->coupon_code)
                                    <span class="inline-flex items-center gap-1 mt-0.5 px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">
                                        <i class="fa-solid fa-tag"></i> {{ $ord->coupon_code }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[11px] font-bold uppercase">
                                    {{ $ord->pay_mode }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-right font-black text-slate-900">
                                &#8377;{{ number_format($ord->amount, 2) }}
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                @if($ord->status === 'paid')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-50 text-emerald-700 border border-emerald-200">Paid</span>
                                @elseif($ord->status === 'refunded')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-rose-50 text-rose-700 border border-rose-200">Refunded</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-slate-100 text-slate-700">{{ ucfirst($ord->status) }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-[11px] text-slate-500">
                                {{ $ord->paid_on ? \Carbon\Carbon::parse($ord->paid_on)->format('d M Y') : '—' }}
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('courses.orders.receipt', $ord->id) }}" target="_blank"
                                       class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-bold transition inline-flex items-center gap-1">
                                        <i class="fa-solid fa-receipt text-slate-500"></i> Receipt
                                    </a>
                                    @if($ord->status === 'paid')
                                        <form action="{{ route('courses.orders.refund', $ord->id) }}" method="POST"
                                              onsubmit="return confirm('Refund this order and revoke course access?');" class="inline">
                                            @csrf
                                            <button type="submit" title="Issue Refund"
                                                    class="w-7 h-7 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-600 inline-flex items-center justify-center cursor-pointer transition">
                                                <i class="fa-solid fa-rotate-left text-[11px]"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center text-slate-400">
                                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2.5 text-lg">
                                    <i class="fa-solid fa-bag-shopping"></i>
                                </div>
                                <div class="font-bold text-slate-700 text-sm">No course orders recorded yet</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
