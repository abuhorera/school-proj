@extends('layouts.app')

@section('title', 'Accounts Reconciliation - Canteen')

@section('content')
<link rel="stylesheet" href="{{ asset('css/canteen.css') }}">

@php
    $diffVal = isset($difference) ? (float) $difference : round((float) $ledgerBalance - ((float) $walletBalance - (float) $unpostedAmount), 2);
    $isMatched = abs($diffVal) < 0.01;
@endphp

<div class="px-4 py-3 space-y-6">
    @include('canteen._header', [
        'title' => 'Canteen in the Books · Accounts Reconciliation',
        'subtitle' => 'Wallet money is owed to families until food is sold. This page checks that campus wallets and the General Ledger agree.'
    ])

    <!-- 4 Reconciliation KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">In all campus wallets</div>
                <div class="text-2xl font-black text-slate-900 mt-1">&#8377;{{ number_format($walletBalance, 2) }}</div>
                <div class="text-[11px] text-slate-500 mt-1.5">Student &amp; staff liabilities</div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-wallet"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Campus Wallet Balances GL</div>
                <div class="text-2xl font-black text-blue-700 mt-1">&#8377;{{ number_format($ledgerBalance, 2) }}</div>
                <div class="text-[11px] text-slate-500 mt-1.5">Balance in Accounts GL</div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-book"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Waiting to be posted</div>
                <div class="text-2xl font-black {{ $unpostedAmount > 0 ? 'text-amber-600' : 'text-slate-600' }} mt-1">&#8377;{{ number_format($unpostedAmount, 2) }}</div>
                <div class="text-[11px] text-slate-500 mt-1.5">Open shifts or pending batches</div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-clock"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Difference</div>
                <div class="text-2xl font-black mt-1 {{ $isMatched ? 'text-emerald-600' : 'text-rose-600' }}">
                    {{ $isMatched ? 'Matched' : '₹' . number_format($diffVal, 2) }}
                </div>
                <div class="text-[11px] text-slate-500 mt-1.5 font-mono">ledger &minus; (wallets &minus; waiting) = &#8377;{{ number_format($diffVal, 2) }}</div>
            </div>
            <div class="w-11 h-11 rounded-xl {{ $isMatched ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600' }} flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-{{ $isMatched ? 'scale-balanced' : 'triangle-exclamation' }}"></i>
            </div>
        </div>
    </div>

    <!-- 2-Column Reconciliation & Ledger Mapping -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-stretch">
        <!-- Left: GL Posting Status -->
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden flex flex-col">
            <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between gap-3">
                <div class="flex items-center space-x-2">
                    <i class="fa-solid fa-file-invoice-dollar text-blue-600 text-sm"></i>
                    <h2 class="text-sm font-black text-slate-800">GL Posting Queue</h2>
                </div>
                <form method="POST" action="{{ route('canteen.accounts.post') }}">
                    @csrf
                    <button type="submit"
                            class="px-4 py-2 rounded-xl font-bold text-xs text-white transition inline-flex items-center space-x-1.5 hover:brightness-110 cursor-pointer"
                            style="background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%); box-shadow: 0 4px 12px -2px rgba(37, 99, 235, 0.35);">
                        <i class="fa-solid fa-check-double text-[11px]"></i>
                        <span>Post Pending to GL</span>
                    </button>
                </form>
            </div>

            <div class="p-8 flex-1 flex flex-col items-center justify-center text-center">
                @if($unpostedAmount <= 0)
                    <div class="w-16 h-16 bg-emerald-100 text-emerald-600 rounded-2xl flex items-center justify-center mb-4 text-2xl shadow-xs">
                        <i class="fa-solid fa-check"></i>
                    </div>
                    <h3 class="text-base font-black text-slate-800">Everything is posted</h3>
                    <p class="text-xs text-slate-500 max-w-md mt-1.5 leading-relaxed">
                        Top-ups post when they are paid, a shift's sales when it is closed, refunds when approved, and adjustments immediately. All vouchers are up to date in General Ledger.
                    </p>
                @else
                    <div class="w-16 h-16 bg-amber-100 text-amber-600 rounded-2xl flex items-center justify-center mb-4 text-2xl shadow-xs">
                        <i class="fa-solid fa-hourglass-half"></i>
                    </div>
                    <h3 class="text-base font-black text-slate-800">&#8377;{{ number_format($unpostedAmount, 2) }} waiting to post</h3>
                    <p class="text-xs text-slate-500 max-w-md mt-1.5 leading-relaxed">
                        Click <strong>Post Pending to GL</strong> above to sync pending shift summaries and batch transactions to the General Ledger.
                    </p>
                @endif
            </div>
        </div>

        <!-- Right: Where the money goes (Chart of Accounts Mapping) -->
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden flex flex-col">
            <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center space-x-2">
                <i class="fa-solid fa-sitemap text-indigo-600 text-sm"></i>
                <h2 class="text-sm font-black text-slate-800">Where the Money Goes (Accounting Ledgers)</h2>
            </div>

            @php
                $ledgers = [
                    ['name' => 'Campus Wallet Balances', 'group' => 'Current Liabilities', 'cls' => 'bg-indigo-50 text-indigo-700 border-indigo-200'],
                    ['name' => 'Canteen Sales Revenue', 'group' => 'Other Income', 'cls' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                    ['name' => 'Canteen Output GST', 'group' => 'Duties & Taxes', 'cls' => 'bg-amber-50 text-amber-800 border-amber-200'],
                    ['name' => 'Canteen Cash Over/Short', 'group' => 'Administrative Expenses', 'cls' => 'bg-rose-50 text-rose-700 border-rose-200'],
                    ['name' => 'Campus Wallet Adjustments', 'group' => 'Administrative Expenses', 'cls' => 'bg-rose-50 text-rose-700 border-rose-200'],
                    ['name' => 'Unclaimed Wallet Balances', 'group' => 'Other Income (Forfeited)', 'cls' => 'bg-sky-50 text-sky-700 border-sky-200'],
                ];
            @endphp

            <div class="divide-y divide-slate-100 p-2 text-xs flex-1">
                @foreach($ledgers as $lg)
                    <div class="px-4 py-3 flex items-center justify-between gap-3 hover:bg-slate-50/60 rounded-xl transition">
                        <span class="font-bold text-slate-800">{{ $lg['name'] }}</span>
                        <span class="px-2.5 py-0.5 rounded-full border font-bold text-[10px] shrink-0 {{ $lg['cls'] }}">{{ $lg['group'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
