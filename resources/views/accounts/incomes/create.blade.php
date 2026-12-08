@extends('layouts.app')

@section('title', 'Add New Income Record')

@section('content')
<div class="space-y-6">
    <!-- Full-Bleed Accounting Subnav -->
    @include('accounts.partials.subnav')

    <!-- Top Breadcrumb & Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200">
        <div class="space-y-1">
            <div class="flex items-center space-x-2 text-xs font-medium text-slate-500">
                <a href="{{ route('accounts.dashboard') }}" class="hover:text-emerald-700 transition"><i class="fa-solid fa-house"></i></a>
                <span>/</span>
                <a href="{{ route('accounts.incomes.index') }}" class="text-slate-700 hover:text-emerald-700 font-medium">Income Records</a>
                <span>/</span>
                <span class="text-emerald-700 font-semibold">New Voucher</span>
            </div>
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-700 text-white flex items-center justify-center text-lg shadow-sm shrink-0" style="background: linear-gradient(135deg, #047857 0%, #059669 100%); color: #ffffff;">
                    <i class="fa-solid fa-circle-plus" style="color: #ffffff;"></i>
                </div>
                <div>
                    <h1 class="text-xl font-black text-slate-900 tracking-tight">Add New Income Record</h1>
                    <p class="text-xs text-slate-600 mt-0.5">Post an auxiliary receipt or non-fee revenue voucher into institutional accounts.</p>
                </div>
            </div>
        </div>
        <div class="flex items-center space-x-2">
            <a href="{{ route('accounts.income-heads.index') }}" class="inline-flex items-center space-x-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 bg-white border border-slate-300 px-3.5 py-2.5 rounded-xl shadow-xs transition">
                <i class="fa-solid fa-tags text-emerald-700"></i>
                <span>Income Heads</span>
            </a>
            <a href="{{ route('accounts.incomes.index') }}" class="inline-flex items-center space-x-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 bg-white border border-slate-300 px-3.5 py-2.5 rounded-xl shadow-xs transition">
                <i class="fa-solid fa-arrow-left text-slate-500"></i>
                <span>Back to Incomes</span>
            </a>
        </div>
    </div>

    <!-- Main 12-Column Responsive Workspace -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- Left Column: Income Voucher Form -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between gap-3">
                <div class="flex items-center space-x-2.5">
                    <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-receipt"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Voucher Details &amp; Account Posting</h2>
                        <p class="text-[11px] text-slate-500">Fields marked with <span class="text-rose-600 font-bold">*</span> are mandatory.</p>
                    </div>
                </div>
                <span class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200">Credit Entry</span>
            </div>

            <form method="POST" action="{{ route('accounts.incomes.store') }}" enctype="multipart/form-data" class="text-xs">
                @csrf

                <div class="p-6 space-y-5">
                    <!-- Title & Income Head -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label for="incomeNameInput" class="block font-bold text-slate-700">
                                Income Title / Particulars <span class="text-rose-600">*</span>
                            </label>
                            <input
                                type="text"
                                id="incomeNameInput"
                                name="name"
                                required
                                value="{{ old('name') }}"
                                oninput="updateIncomePreview()"
                                placeholder="e.g. Canteen Monthly Rent - Oct 2026"
                                class="w-full bg-slate-50/70 focus:bg-white border border-slate-300 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none rounded-xl px-3.5 py-2.5 text-xs text-slate-900 transition"
                            >
                            @error('name') <p class="text-rose-600 text-[11px] font-medium">{{ $message }}</p> @enderror
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between">
                                <label for="incomeHeadSelect" class="block font-bold text-slate-700">
                                    Income Head <span class="text-rose-600">*</span>
                                </label>
                                @if($heads->isEmpty())
                                    <a href="{{ route('accounts.income-heads.create') }}" class="text-[11px] font-semibold text-emerald-700 hover:underline">+ Add Head</a>
                                @endif
                            </div>
                            <select
                                id="incomeHeadSelect"
                                name="income_head_id"
                                required
                                onchange="updateIncomePreview()"
                                class="w-full bg-slate-50/70 focus:bg-white border border-slate-300 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none rounded-xl px-3.5 py-2.5 text-xs text-slate-900 transition"
                            >
                                <option value="">Select Income Head</option>
                                @foreach($heads as $h)
                                    <option value="{{ $h->id }}" {{ (string) old('income_head_id') === (string) $h->id ? 'selected' : '' }}>{{ $h->name }}</option>
                                @endforeach
                            </select>
                            @error('income_head_id') <p class="text-rose-600 text-[11px] font-medium">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <!-- Date, Amount & Invoice No -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="space-y-1.5">
                            <label for="incomeDateInput" class="block font-bold text-slate-700">
                                Receipt Date <span class="text-rose-600">*</span>
                            </label>
                            <input
                                type="date"
                                id="incomeDateInput"
                                name="date"
                                required
                                value="{{ old('date', date('Y-m-d')) }}"
                                onchange="updateIncomePreview()"
                                class="w-full bg-slate-50/70 focus:bg-white border border-slate-300 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none rounded-xl px-3.5 py-2.5 text-xs text-slate-900 transition"
                            >
                            @error('date') <p class="text-rose-600 text-[11px] font-medium">{{ $message }}</p> @enderror
                        </div>

                        <div class="space-y-1.5">
                            <label for="incomeAmountInput" class="block font-bold text-slate-700">
                                Amount (₹) <span class="text-rose-600">*</span>
                            </label>
                            <div class="relative">
                                <span class="absolute left-3.5 top-2.5 font-bold text-slate-500">₹</span>
                                <input
                                    type="number"
                                    id="incomeAmountInput"
                                    step="0.01"
                                    min="0.01"
                                    name="amount"
                                    required
                                    value="{{ old('amount') }}"
                                    oninput="updateIncomePreview()"
                                    placeholder="5000.00"
                                    class="w-full bg-slate-50/70 focus:bg-white border border-slate-300 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none rounded-xl pl-8 pr-3.5 py-2.5 text-xs font-mono font-bold text-emerald-700 transition"
                                >
                            </div>
                            @error('amount') <p class="text-rose-600 text-[11px] font-medium">{{ $message }}</p> @enderror
                        </div>

                        <div class="space-y-1.5">
                            <label for="incomeInvoiceInput" class="block font-bold text-slate-700">Invoice / Voucher No</label>
                            <input
                                type="text"
                                id="incomeInvoiceInput"
                                name="invoice_number"
                                value="{{ old('invoice_number') }}"
                                oninput="updateIncomePreview()"
                                placeholder="Auto-generated if empty"
                                class="w-full bg-slate-50/70 focus:bg-white border border-slate-300 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none rounded-xl px-3.5 py-2.5 text-xs font-mono text-slate-900 transition"
                            >
                            @error('invoice_number') <p class="text-rose-600 text-[11px] font-medium">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <!-- Bank Account & Attachment -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label for="incomeBankSelect" class="block font-bold text-slate-700">
                                Deposit Account <span class="text-slate-500 font-normal">(Defaults to Cash in Hand)</span>
                            </label>
                            <select
                                id="incomeBankSelect"
                                name="school_bank_account_id"
                                onchange="updateIncomePreview()"
                                class="w-full bg-slate-50/70 focus:bg-white border border-slate-300 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none rounded-xl px-3.5 py-2.5 text-xs text-slate-900 transition"
                            >
                                <option value="">Cash in Hand (Safe Vault)</option>
                                @foreach($bankAccounts as $acc)
                                    <option value="{{ $acc->id }}" {{ (string) old('school_bank_account_id') === (string) $acc->id ? 'selected' : '' }}>
                                        {{ $acc->bank_name }} - {{ $acc->account_name }} (•••• {{ substr($acc->account_number, -4) }})
                                    </option>
                                @endforeach
                            </select>
                            @error('school_bank_account_id') <p class="text-rose-600 text-[11px] font-medium">{{ $message }}</p> @enderror
                        </div>

                        <div class="space-y-1.5">
                            <label for="incomeAttachmentInput" class="block font-bold text-slate-700">
                                Supporting Attachment <span class="text-slate-500 font-normal">(Voucher / Cheque / PDF)</span>
                            </label>
                            <input
                                type="file"
                                id="incomeAttachmentInput"
                                name="attachment"
                                class="w-full bg-slate-50/70 border border-slate-300 rounded-xl px-3 py-1.5 text-xs text-slate-700 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-[11px] file:font-semibold file:bg-emerald-50 file:text-emerald-800 hover:file:bg-emerald-100 cursor-pointer"
                            >
                            @error('attachment') <p class="text-rose-600 text-[11px] font-medium">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="space-y-1.5">
                        <label for="incomeDescriptionInput" class="block font-bold text-slate-700">Description / Memo</label>
                        <textarea
                            id="incomeDescriptionInput"
                            name="description"
                            rows="3"
                            placeholder="Enter transaction remarks, payer contact, or cheque clearing notes..."
                            class="w-full bg-slate-50/70 focus:bg-white border border-slate-300 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none rounded-xl px-3.5 py-2.5 text-xs text-slate-900 leading-relaxed transition"
                        >{{ old('description') }}</textarea>
                        @error('description') <p class="text-rose-600 text-[11px] font-medium">{{ $message }}</p> @enderror
                    </div>
                </div>

                <!-- Submit Footer Bar -->
                <div class="px-6 py-4 bg-slate-50/80 border-t border-slate-200 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3">
                    <span class="text-[11px] text-slate-600 flex items-center space-x-1.5">
                        <i class="fa-solid fa-circle-info text-emerald-700"></i>
                        <span>Updates Day Book and selected Cash/Bank balance automatically.</span>
                    </span>
                    <div class="flex items-center justify-end space-x-2">
                        <a href="{{ route('accounts.incomes.index') }}" class="px-4 py-2.5 rounded-xl bg-white border border-slate-300 text-slate-700 hover:bg-slate-100 font-bold transition">Cancel</a>
                        <button
                            type="submit"
                            class="bg-emerald-700 hover:brightness-110 text-white font-bold px-6 py-2.5 rounded-xl shadow-sm transition inline-flex items-center space-x-1.5 cursor-pointer"
                            style="background: linear-gradient(135deg, #047857 0%, #059669 100%); color: #ffffff;"
                        >
                            <i class="fa-solid fa-check text-xs" style="color: #ffffff;"></i>
                            <span>Record Income Voucher</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Right Column: Live Voucher Summary & Accounting Notes -->
        <div class="lg:col-span-4 space-y-5 lg:sticky lg:top-20">
            <!-- Live Receipt Summary Card -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-800 uppercase tracking-wider flex items-center space-x-2">
                        <i class="fa-solid fa-eye text-emerald-700"></i>
                        <span>Voucher Summary</span>
                    </span>
                    <span id="previewIncomeHeadBadge" class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">Income Head</span>
                </div>
                <div class="p-5 space-y-4 text-xs">
                    <div class="p-4 rounded-xl bg-emerald-50/70 border border-emerald-200 text-center space-y-1">
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-emerald-800">Receipt Amount</div>
                        <div id="previewAmountText" class="text-2xl font-black font-mono text-emerald-800">₹0.00</div>
                    </div>

                    <div class="space-y-2.5 text-xs">
                        <div class="flex items-start justify-between gap-2 pb-2 border-b border-slate-100">
                            <span class="text-slate-500 font-semibold">Particulars:</span>
                            <span id="previewNameText" class="font-bold text-slate-900 text-right">Untitled Income Voucher</span>
                        </div>
                        <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100">
                            <span class="text-slate-500 font-semibold">Voucher No:</span>
                            <span id="previewInvoiceText" class="font-mono font-bold text-slate-700">Auto (INC-{{ date('Y') }}-...)</span>
                        </div>
                        <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100">
                            <span class="text-slate-500 font-semibold">Receipt Date:</span>
                            <span id="previewDateText" class="font-semibold text-slate-800">{{ old('date', date('Y-m-d')) }}</span>
                        </div>
                        <div class="flex items-start justify-between gap-2">
                            <span class="text-slate-500 font-semibold">Credited To:</span>
                            <span id="previewBankText" class="font-bold text-slate-800 text-right">Cash in Hand (Safe Vault)</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Accounting Guidelines Card -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
                <div class="text-xs font-bold text-slate-800 uppercase tracking-wider flex items-center space-x-2">
                    <i class="fa-solid fa-building-columns text-emerald-700"></i>
                    <span>Posting Guidelines</span>
                </div>
                <ul class="space-y-2 text-[11px] text-slate-600 leading-relaxed">
                    <li class="flex items-start space-x-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 mt-1.5 shrink-0"></span>
                        <span><strong>Non-Fee Revenue:</strong> Use this screen for canteen rent, scrap sales, hall bookings, donations, or miscellaneous receipts.</span>
                    </li>
                    <li class="flex items-start space-x-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-600 mt-1.5 shrink-0"></span>
                        <span><strong>Auto Voucher ID:</strong> Leave Invoice / Voucher No empty to auto-generate a unique <code class="font-mono text-slate-800">INC-{{ date('Y') }}-XXXXX</code> serial.</span>
                    </li>
                    <li class="flex items-start space-x-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-purple-600 mt-1.5 shrink-0"></span>
                        <span><strong>Bank Balance:</strong> Selecting a Bank Account credits that ledger balance immediately upon save.</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
function updateIncomePreview() {
    const nameEl = document.getElementById('incomeNameInput');
    const headEl = document.getElementById('incomeHeadSelect');
    const dateEl = document.getElementById('incomeDateInput');
    const amtEl = document.getElementById('incomeAmountInput');
    const invEl = document.getElementById('incomeInvoiceInput');
    const bankEl = document.getElementById('incomeBankSelect');

    const nameOut = document.getElementById('previewNameText');
    const headOut = document.getElementById('previewIncomeHeadBadge');
    const dateOut = document.getElementById('previewDateText');
    const amtOut = document.getElementById('previewAmountText');
    const invOut = document.getElementById('previewInvoiceText');
    const bankOut = document.getElementById('previewBankText');

    if (nameOut && nameEl) {
        nameOut.textContent = nameEl.value.trim() || 'Untitled Income Voucher';
    }
    if (headOut && headEl) {
        const opt = headEl.options[headEl.selectedIndex];
        headOut.textContent = (headEl.value && opt) ? opt.text : 'Income Head';
    }
    if (dateOut && dateEl) {
        dateOut.textContent = dateEl.value || '{{ date('Y-m-d') }}';
    }
    if (amtOut && amtEl) {
        const num = parseFloat(amtEl.value);
        amtOut.textContent = '₹' + (isNaN(num) ? '0.00' : num.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    }
    if (invOut && invEl) {
        invOut.textContent = invEl.value.trim() || 'Auto (INC-{{ date('Y') }}-...)';
    }
    if (bankOut && bankEl) {
        const opt = bankEl.options[bankEl.selectedIndex];
        bankOut.textContent = opt ? opt.text.trim() : 'Cash in Hand (Safe Vault)';
    }
}

document.addEventListener('DOMContentLoaded', updateIncomePreview);
</script>
@endsection
