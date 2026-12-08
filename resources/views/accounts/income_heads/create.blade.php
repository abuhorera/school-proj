@extends('layouts.app')

@section('title', 'Add Income Head')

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
                <a href="{{ route('accounts.income-heads.index') }}" class="text-slate-700 hover:text-emerald-700 font-medium">Income Heads</a>
                <span>/</span>
                <span class="text-emerald-700 font-semibold">Add Head</span>
            </div>
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-700 text-white flex items-center justify-center text-lg shadow-sm shrink-0" style="background: linear-gradient(135deg, #047857 0%, #059669 100%); color: #ffffff;">
                    <i class="fa-solid fa-tags" style="color: #ffffff;"></i>
                </div>
                <div>
                    <h1 class="text-xl font-black text-slate-900 tracking-tight">Add Income Head</h1>
                    <p class="text-xs text-slate-600 mt-0.5">Define a revenue categorization head for audit classification and ledger reporting.</p>
                </div>
            </div>
        </div>
        <div class="flex items-center space-x-2">
            <a href="{{ route('accounts.income-heads.index') }}" class="inline-flex items-center space-x-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 bg-white border border-slate-300 px-3.5 py-2.5 rounded-xl shadow-xs transition">
                <i class="fa-solid fa-arrow-left text-slate-500"></i>
                <span>Back to Heads</span>
            </a>
        </div>
    </div>

    <!-- Main 12-Column Responsive Workspace -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- Left Column: Income Head Form -->
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between gap-3">
                <div class="flex items-center space-x-2.5">
                    <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-tag"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Head Configuration</h2>
                        <p class="text-[11px] text-slate-500">Create a clear classification category for non-tuition income.</p>
                    </div>
                </div>
                <span class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200">Revenue Head</span>
            </div>

            <form method="POST" action="{{ route('accounts.income-heads.store') }}" class="text-xs">
                @csrf

                <div class="p-6 space-y-5">
                    <!-- Quick Suggested Presets -->
                    <div class="space-y-1.5">
                        <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-500">Quick Suggestions</span>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach(['Canteen Monthly Rent', 'Auditorium / Hall Rental', 'Science Fair & Event Stalls', 'Bookstore & Uniform Royalty', 'Donations & Grants', 'Scrap & Old Asset Sale'] as $preset)
                                <button
                                    type="button"
                                    onclick="applyHeadPreset('{{ $preset }}')"
                                    class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-emerald-50 text-slate-700 hover:text-emerald-800 border border-slate-200 hover:border-emerald-300 font-semibold text-[11px] transition cursor-pointer"
                                >
                                    + {{ $preset }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <!-- Name -->
                    <div class="space-y-1.5">
                        <label for="incomeHeadNameInput" class="block font-bold text-slate-700">
                            Head Name <span class="text-rose-600">*</span>
                        </label>
                        <input
                            type="text"
                            id="incomeHeadNameInput"
                            name="name"
                            required
                            value="{{ old('name') }}"
                            oninput="updateHeadPreview()"
                            placeholder="e.g. Science Exhibition Stall Fees, Uniform Counter Royalty"
                            class="w-full bg-slate-50/70 focus:bg-white border border-slate-300 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none rounded-xl px-3.5 py-2.5 text-xs text-slate-900 transition"
                        >
                        @error('name') <p class="text-rose-600 text-[11px] font-medium">{{ $message }}</p> @enderror
                    </div>

                    <!-- Description -->
                    <div class="space-y-1.5">
                        <label for="incomeHeadDescInput" class="block font-bold text-slate-700">Description &amp; Audit Scope</label>
                        <textarea
                            id="incomeHeadDescInput"
                            name="description"
                            rows="4"
                            oninput="updateHeadPreview()"
                            placeholder="Provide audit details on what types of payments qualify under this head..."
                            class="w-full bg-slate-50/70 focus:bg-white border border-slate-300 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none rounded-xl px-3.5 py-2.5 text-xs text-slate-900 leading-relaxed transition"
                        >{{ old('description') }}</textarea>
                        @error('description') <p class="text-rose-600 text-[11px] font-medium">{{ $message }}</p> @enderror
                    </div>
                </div>

                <!-- Submit Footer -->
                <div class="px-6 py-4 bg-slate-50/80 border-t border-slate-200 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3">
                    <span class="text-[11px] text-slate-600 flex items-center space-x-1.5">
                        <i class="fa-solid fa-circle-info text-emerald-700"></i>
                        <span>Available immediately in Income Voucher dropdowns.</span>
                    </span>
                    <div class="flex items-center justify-end space-x-2">
                        <a href="{{ route('accounts.income-heads.index') }}" class="px-4 py-2.5 rounded-xl bg-white border border-slate-300 text-slate-700 hover:bg-slate-100 font-bold transition">Cancel</a>
                        <button
                            type="submit"
                            class="bg-emerald-700 hover:brightness-110 text-white font-bold px-6 py-2.5 rounded-xl shadow-sm transition inline-flex items-center space-x-1.5 cursor-pointer"
                            style="background: linear-gradient(135deg, #047857 0%, #059669 100%); color: #ffffff;"
                        >
                            <i class="fa-solid fa-check text-xs" style="color: #ffffff;"></i>
                            <span>Save Income Head</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Right Column: Live Head Preview & Guidelines -->
        <div class="lg:col-span-5 space-y-5 lg:sticky lg:top-20">
            <!-- Live Ledger Row Preview -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-800 uppercase tracking-wider flex items-center space-x-2">
                        <i class="fa-solid fa-eye text-emerald-700"></i>
                        <span>Category Preview</span>
                    </span>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">Active Head</span>
                </div>
                <div class="p-5 space-y-3 text-xs">
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span id="previewHeadName" class="text-sm font-black text-slate-900">{{ old('name') ?: 'New Income Head' }}</span>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 text-[10px] font-bold shrink-0">0 Records</span>
                        </div>
                        <p id="previewHeadDesc" class="text-xs text-slate-600 leading-relaxed">
                            {{ old('description') ?: 'Standard institutional income category for non-tuition receipt tracking.' }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Categorization Guide Card -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
                <div class="text-xs font-bold text-slate-800 uppercase tracking-wider flex items-center space-x-2">
                    <i class="fa-solid fa-sitemap text-emerald-700"></i>
                    <span>Audit &amp; Reporting Usage</span>
                </div>
                <ul class="space-y-2 text-[11px] text-slate-600 leading-relaxed">
                    <li class="flex items-start space-x-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 mt-1.5 shrink-0"></span>
                        <span><strong>Chart of Accounts:</strong> Each Income Head acts as a revenue sub-ledger bucket in financial reports.</span>
                    </li>
                    <li class="flex items-start space-x-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-600 mt-1.5 shrink-0"></span>
                        <span><strong>Deletion Safeguard:</strong> Heads linked to posted income vouchers are protected from accidental deletion.</span>
                    </li>
                    <li class="flex items-start space-x-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-purple-600 mt-1.5 shrink-0"></span>
                        <span><strong>Clear Naming:</strong> Avoid mixing tuition/transport fees here — those post automatically from the Fees module.</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
function applyHeadPreset(name) {
    const inp = document.getElementById('incomeHeadNameInput');
    if (inp) {
        inp.value = name;
        inp.focus();
        updateHeadPreview();
    }
}

function updateHeadPreview() {
    const nameEl = document.getElementById('incomeHeadNameInput');
    const descEl = document.getElementById('incomeHeadDescInput');
    const nameOut = document.getElementById('previewHeadName');
    const descOut = document.getElementById('previewHeadDesc');

    if (nameOut && nameEl) {
        nameOut.textContent = nameEl.value.trim() || 'New Income Head';
    }
    if (descOut && descEl) {
        descOut.textContent = descEl.value.trim() || 'Standard institutional income category for non-tuition receipt tracking.';
    }
}

document.addEventListener('DOMContentLoaded', updateHeadPreview);
</script>
@endsection
