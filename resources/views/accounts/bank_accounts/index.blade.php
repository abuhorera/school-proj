@extends('layouts.app')

@section('title', 'Institutional Bank Accounts')

@section('content')
@php
    $currentCount = $accounts->where('account_type', 'Current')->count();
    $savingsCount = $accounts->where('account_type', 'Savings')->count();
    $escrowCount  = $accounts->where('account_type', 'Escrow')->count();
    $odCount      = $accounts->where('account_type', 'Cash Credit')->count();
@endphp

<div class="space-y-6">
    <!-- Full-Bleed Accounting Subnav -->
    @include('accounts.partials.subnav')

    <!-- Top Breadcrumb & Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200">
        <div class="space-y-1">
            <div class="flex items-center space-x-2 text-xs font-medium text-slate-500">
                <a href="{{ route('accounts.dashboard') }}" class="hover:text-purple-700 transition"><i class="fa-solid fa-house"></i></a>
                <span>/</span>
                <span class="text-slate-700 font-medium">Accounts</span>
                <span>/</span>
                <span class="text-purple-700 font-semibold">Bank Accounts</span>
            </div>
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-purple-700 text-white flex items-center justify-center text-lg shadow-sm shrink-0" style="background: linear-gradient(135deg, #7c3aed 0%, #4f46e5 100%); color: #ffffff;">
                    <i class="fa-solid fa-building-columns" style="color: #ffffff;"></i>
                </div>
                <div>
                    <h1 class="text-xl font-black text-slate-900 tracking-tight">Institutional Bank Accounts</h1>
                    <p class="text-xs text-slate-600 mt-0.5">Manage operational current accounts, fee escrow accounts, IFSC details, and live ledger balances.</p>
                </div>
            </div>
        </div>
        <div class="flex items-center space-x-2">
            <a href="{{ route('accounts.day-book') }}" class="inline-flex items-center space-x-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 bg-white border border-slate-300 px-3.5 py-2.5 rounded-xl shadow-xs transition">
                <i class="fa-solid fa-book-journal-whills text-indigo-600"></i>
                <span>Day Book</span>
            </a>
            <button
                type="button"
                onclick="openBankModal()"
                class="bg-purple-700 hover:brightness-110 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow-sm transition inline-flex items-center space-x-1.5 cursor-pointer"
                style="background: linear-gradient(135deg, #7c3aed 0%, #4f46e5 100%); color: #ffffff;"
            >
                <i class="fa-solid fa-plus text-xs" style="color: #ffffff;"></i>
                <span>Register Bank Account</span>
            </button>
        </div>
    </div>

    <!-- Live Total Liquid Balance Banner (Explicit Gradient to Prevent v3/v4 White-on-White Collision) -->
    <div
        class="p-6 rounded-2xl shadow-md flex flex-col md:flex-row md:items-center md:justify-between gap-5"
        style="background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 58%, #4c1d95 100%); color: #ffffff;"
    >
        <div class="space-y-1.5">
            <div class="inline-flex items-center space-x-2 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider" style="background: rgba(255, 255, 255, 0.14); color: #e0e7ff; border: 1px solid rgba(255, 255, 255, 0.2);">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                <span>Total Liquid Bank Balance</span>
            </div>
            <div class="text-3xl sm:text-4xl font-black tracking-tight font-mono" style="color: #ffffff;">
                ₹{{ number_format($totalBalance, 2) }}
            </div>
            <p class="text-xs" style="color: #cbd5e1;">
                Consolidated balances across <strong style="color: #ffffff;">{{ $accounts->count() }}</strong> active institutional banking channels
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a
                href="{{ route('accounts.incomes.index') }}"
                class="font-bold text-xs px-3.5 py-2 rounded-xl transition inline-flex items-center space-x-1.5 hover:brightness-110"
                style="background: rgba(255, 255, 255, 0.14); color: #ffffff; border: 1px solid rgba(255, 255, 255, 0.24);"
            >
                <i class="fa-solid fa-circle-arrow-down text-emerald-300"></i>
                <span>Incomes Ledger</span>
            </a>
            <a
                href="{{ route('accounts.expenses.index') }}"
                class="font-bold text-xs px-3.5 py-2 rounded-xl transition inline-flex items-center space-x-1.5 hover:brightness-110"
                style="background: rgba(255, 255, 255, 0.14); color: #ffffff; border: 1px solid rgba(255, 255, 255, 0.24);"
            >
                <i class="fa-solid fa-circle-arrow-up text-rose-300"></i>
                <span>Expenses Ledger</span>
            </a>
            <a
                href="{{ route('accounts.chart-of-accounts') }}"
                class="font-bold text-xs px-3.5 py-2 rounded-xl transition inline-flex items-center space-x-1.5 hover:brightness-110"
                style="background: rgba(255, 255, 255, 0.14); color: #ffffff; border: 1px solid rgba(255, 255, 255, 0.24);"
            >
                <i class="fa-solid fa-sitemap text-indigo-200"></i>
                <span>Chart of Accounts</span>
            </a>
        </div>
    </div>

    <!-- Summary Metrics Row -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs flex items-center justify-between">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Registered Banks</div>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ $accounts->count() }}</div>
                <div class="text-[11px] text-slate-500 mt-0.5">Active ledger channels</div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-700 border border-purple-100 flex items-center justify-center text-base">
                <i class="fa-solid fa-building-columns"></i>
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs flex items-center justify-between">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Current / Savings</div>
                <div class="text-2xl font-black text-blue-700 mt-1">{{ $currentCount + $savingsCount }}</div>
                <div class="text-[11px] text-slate-500 mt-0.5">{{ $currentCount }} Current &bull; {{ $savingsCount }} Savings</div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-700 border border-blue-100 flex items-center justify-center text-base">
                <i class="fa-solid fa-briefcase"></i>
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs flex items-center justify-between">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Escrow &amp; Credit</div>
                <div class="text-2xl font-black text-indigo-700 mt-1">{{ $escrowCount + $odCount }}</div>
                <div class="text-[11px] text-slate-500 mt-0.5">{{ $escrowCount }} Escrow &bull; {{ $odCount }} OD/CC</div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-700 border border-indigo-100 flex items-center justify-center text-base">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-xs flex items-center justify-between">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Reconciliation</div>
                <div class="text-lg font-black text-emerald-700 mt-1">Live Synced</div>
                <div class="text-[11px] text-slate-500 mt-0.5">Auto-updated on vouchers</div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-100 flex items-center justify-center text-base">
                <i class="fa-solid fa-circle-check"></i>
            </div>
        </div>
    </div>

    <!-- Bank Accounts Registry Card -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <!-- Registry Header & Live Search Filter -->
        <div class="p-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-slate-50/60">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Bank Accounts Registry ({{ $accounts->count() }})</h2>
                <p class="text-[11px] text-slate-600">Live balances automatically reflect posted income &amp; expense vouchers.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-[11px]"></i>
                    <input
                        type="text"
                        id="bankSearchInput"
                        oninput="filterBankRows()"
                        placeholder="Search bank, account no, IFSC..."
                        class="pl-8 pr-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg focus:border-purple-600 focus:ring-2 focus:ring-purple-500/20 focus:outline-none w-52 sm:w-60 text-slate-800"
                    >
                </div>
                <select
                    id="bankTypeFilter"
                    onchange="filterBankRows()"
                    class="px-2.5 py-1.5 text-xs bg-white border border-slate-300 rounded-lg focus:border-purple-600 focus:outline-none text-slate-800 font-semibold"
                >
                    <option value="">All Types</option>
                    <option value="current">Current</option>
                    <option value="savings">Savings</option>
                    <option value="escrow">Escrow</option>
                    <option value="cash credit">Cash Credit</option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/90 text-slate-700 font-bold uppercase text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">Account Name</th>
                        <th class="py-3 px-4">Type</th>
                        <th class="py-3 px-4">Bank / Branch &amp; IFSC</th>
                        <th class="py-3 px-4">Account No</th>
                        <th class="py-3 px-4 text-right">Opening Bal</th>
                        <th class="py-3 px-4 text-right">Current Balance</th>
                        <th class="py-3 px-4 text-center">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($accounts as $acc)
                        @php
                            $accType = strtolower($acc->account_type ?? 'current');
                            $typeBadge = match($accType) {
                                'savings' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                'escrow' => 'bg-indigo-50 text-indigo-800 border-indigo-200',
                                'cash credit' => 'bg-amber-50 text-amber-800 border-amber-200',
                                default => 'bg-slate-100 text-slate-800 border-slate-300',
                            };
                        @endphp
                        <tr
                            class="bank-account-row hover:bg-slate-50/80 transition"
                            data-type="{{ $accType }}"
                            data-search="{{ strtolower($acc->account_name . ' ' . $acc->bank_name . ' ' . $acc->account_number . ' ' . ($acc->branch ?? '') . ' ' . ($acc->ifsc_code ?? '')) }}"
                        >
                            <td class="py-3.5 px-4 font-bold text-slate-900">
                                <div class="flex items-center space-x-2.5">
                                    <span class="w-8 h-8 rounded-lg bg-purple-50 text-purple-700 border border-purple-200 flex items-center justify-center text-xs shrink-0">
                                        <i class="fa-solid fa-building-columns"></i>
                                    </span>
                                    <span>{{ $acc->account_name }}</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase border {{ $typeBadge }}">
                                    {{ $acc->account_type ?? 'Current' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-800">{{ $acc->bank_name }}</div>
                                <div class="text-[11px] text-slate-600 mt-0.5">
                                    {{ $acc->branch ?: 'Main Branch' }}
                                    @if($acc->ifsc_code)
                                        &bull; <span class="font-mono font-semibold text-slate-700">{{ $acc->ifsc_code }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3.5 px-4 font-mono font-bold text-slate-800 whitespace-nowrap">
                                {{ $acc->account_number }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono text-slate-600 whitespace-nowrap">
                                ₹{{ number_format($acc->opening_balance ?? 0, 2) }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-extrabold font-mono text-sm whitespace-nowrap {{ (float) $acc->current_balance < 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                                ₹{{ number_format($acc->current_balance, 2) }}
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <form action="{{ route('accounts.bank-accounts.destroy', $acc->id) }}" method="POST" onsubmit="return confirm('Remove this bank account?');" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 text-slate-500 hover:text-rose-700 hover:bg-rose-50 rounded-lg transition cursor-pointer" title="Delete Bank Account">
                                        <i class="fa-solid fa-trash-can text-xs"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-500">
                                <i class="fa-solid fa-building-columns text-3xl text-slate-300 mb-2 block"></i>
                                No bank accounts registered yet. Click <strong>Register Bank Account</strong> to add one.
                            </td>
                        </tr>
                    @endforelse
                    <tr id="bankEmptyFilterRow" class="hidden">
                        <td colspan="7" class="py-8 text-center text-slate-500">
                            No bank accounts match your search or filter.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Add Bank Account -->
<div
    id="modal-add-bank"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4"
    onclick="if(event.target === this) closeBankModal()"
>
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-lg w-full overflow-hidden text-xs">
        <div class="px-5 py-4 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between">
            <div class="flex items-center space-x-2.5">
                <span class="w-8 h-8 rounded-lg bg-purple-50 text-purple-700 border border-purple-200 flex items-center justify-center text-xs">
                    <i class="fa-solid fa-building-columns"></i>
                </span>
                <div>
                    <h3 class="font-bold text-sm text-slate-900">Register Institutional Bank Account</h3>
                    <p class="text-[11px] text-slate-500">Add a bank ledger channel for vouchers and fee deposits.</p>
                </div>
            </div>
            <button type="button" onclick="closeBankModal()" class="w-7 h-7 rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-200 flex items-center justify-center cursor-pointer">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('accounts.bank-accounts.store') }}" class="p-5 space-y-4">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 mb-1">Account Name <span class="text-rose-600">*</span></label>
                <input type="text" name="account_name" value="{{ old('account_name') }}" required placeholder="e.g. Operations Current A/c, Student Escrow" class="w-full bg-slate-50/70 focus:bg-white border border-slate-300 focus:border-purple-600 focus:ring-2 focus:ring-purple-500/20 focus:outline-none rounded-xl px-3 py-2 text-xs text-slate-900">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Account Type <span class="text-rose-600">*</span></label>
                    <select name="account_type" required class="w-full bg-slate-50/70 focus:bg-white border border-slate-300 focus:border-purple-600 focus:ring-2 focus:ring-purple-500/20 focus:outline-none rounded-xl px-3 py-2 text-xs text-slate-900 font-medium">
                        <option value="Current" {{ old('account_type', 'Current') === 'Current' ? 'selected' : '' }}>Current Account</option>
                        <option value="Savings" {{ old('account_type') === 'Savings' ? 'selected' : '' }}>Savings Account</option>
                        <option value="Escrow" {{ old('account_type') === 'Escrow' ? 'selected' : '' }}>Escrow Account</option>
                        <option value="Cash Credit" {{ old('account_type') === 'Cash Credit' ? 'selected' : '' }}>Cash Credit (OD)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Bank Name <span class="text-rose-600">*</span></label>
                    <input type="text" name="bank_name" value="{{ old('bank_name') }}" required placeholder="e.g. HDFC Bank, SBI" class="w-full bg-slate-50/70 focus:bg-white border border-slate-300 focus:border-purple-600 focus:ring-2 focus:ring-purple-500/20 focus:outline-none rounded-xl px-3 py-2 text-xs text-slate-900">
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">Account Number <span class="text-rose-600">*</span></label>
                <input type="text" name="account_number" value="{{ old('account_number') }}" required placeholder="e.g. 50200084930129" class="w-full bg-slate-50/70 focus:bg-white border border-slate-300 focus:border-purple-600 focus:ring-2 focus:ring-purple-500/20 focus:outline-none rounded-xl px-3 py-2 text-xs font-mono text-slate-900">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Branch</label>
                    <input type="text" name="branch" value="{{ old('branch') }}" placeholder="e.g. Civil Lines" class="w-full bg-slate-50/70 focus:bg-white border border-slate-300 focus:border-purple-600 focus:ring-2 focus:ring-purple-500/20 focus:outline-none rounded-xl px-3 py-2 text-xs text-slate-900">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">IFSC Code</label>
                    <input type="text" name="ifsc_code" value="{{ old('ifsc_code') }}" placeholder="e.g. HDFC0000021" class="w-full bg-slate-50/70 focus:bg-white border border-slate-300 focus:border-purple-600 focus:ring-2 focus:ring-purple-500/20 focus:outline-none rounded-xl px-3 py-2 text-xs font-mono uppercase text-slate-900">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Opening Balance (₹)</label>
                    <input type="number" step="0.01" name="opening_balance" value="{{ old('opening_balance') }}" placeholder="0.00" class="w-full bg-slate-50/70 focus:bg-white border border-slate-300 focus:border-purple-600 focus:ring-2 focus:ring-purple-500/20 focus:outline-none rounded-xl px-3 py-2 text-xs font-mono text-slate-900">
                </div>
            </div>

            <div class="pt-3 border-t border-slate-200 flex items-center justify-end space-x-2">
                <button type="button" onclick="closeBankModal()" class="px-4 py-2 rounded-xl bg-white border border-slate-300 text-slate-700 hover:bg-slate-100 font-bold cursor-pointer">Cancel</button>
                <button
                    type="submit"
                    class="bg-purple-700 hover:brightness-110 text-white font-bold px-5 py-2 rounded-xl shadow-xs transition cursor-pointer"
                    style="background: linear-gradient(135deg, #7c3aed 0%, #4f46e5 100%); color: #ffffff;"
                >
                    Save Account
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openBankModal() {
    const m = document.getElementById('modal-add-bank');
    if (!m) return;
    m.classList.remove('hidden');
    m.classList.add('flex');
    document.body.classList.add('overflow-hidden');
}

function closeBankModal() {
    const m = document.getElementById('modal-add-bank');
    if (!m) return;
    m.classList.add('hidden');
    m.classList.remove('flex');
    document.body.classList.remove('overflow-hidden');
}

function filterBankRows() {
    const q = (document.getElementById('bankSearchInput')?.value || '').trim().toLowerCase();
    const t = (document.getElementById('bankTypeFilter')?.value || '').trim().toLowerCase();
    const rows = document.querySelectorAll('.bank-account-row');
    let visible = 0;

    rows.forEach(function (row) {
        const matchQ = !q || (row.getAttribute('data-search') || '').includes(q);
        const matchT = !t || (row.getAttribute('data-type') || '') === t;
        const show = matchQ && matchT;
        row.classList.toggle('hidden', !show);
        if (show) visible++;
    });

    const emptyRow = document.getElementById('bankEmptyFilterRow');
    if (emptyRow) {
        emptyRow.classList.toggle('hidden', !(rows.length > 0 && visible === 0));
    }
}

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeBankModal();
});
</script>
@endsection
