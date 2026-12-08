@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', 'Add Stock / Inward Inventory')

@section('content')
<div class="px-4 py-3 space-y-6">
    @include('inventory.nav')

    <!-- Flash Messages -->
    @if(session('success'))
    <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs rounded-xl flex items-center justify-between">
        <div class="flex items-center space-x-2">
            <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
            <span>{{ session('success') }}</span>
        </div>
        <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700"><i class="fa-solid fa-xmark"></i></button>
    </div>
    @endif

    @if($errors->any())
    <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-800 text-xs rounded-xl">
        <div class="font-bold flex items-center space-x-1.5 mb-1">
            <i class="fa-solid fa-circle-exclamation text-rose-600"></i>
            <span>Please fix the following errors:</span>
        </div>
        <ul class="list-disc pl-5 space-y-0.5">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- Hero Glass Banner -->
    <x-glass-banner
        theme="emerald"
        eyebrow="Stock Replenishment & Inward"
        title="Add Stock / Inward Inventory"
        subtitle="Record direct purchases, replenish inventory quantities, recalculate item unit cost, and log supplier inward challans."
    >
        <x-slot:iconSvg>
            <svg class="w-8 h-8" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <defs>
                    <linearGradient id="invStockGrad" x1="5" y1="5" x2="31" y2="31" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#059669"/>
                        <stop offset="100%" stop-color="#0d9488"/>
                    </linearGradient>
                </defs>
                <path d="M18 5L30 11.5V24.5L18 31L6 24.5V11.5L18 5Z" fill="url(#invStockGrad)" fill-opacity="0.14" stroke="url(#invStockGrad)" stroke-width="2" stroke-linejoin="round"/>
                <path d="M6 11.5L18 18L30 11.5M18 18V31" stroke="#059669" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                <circle cx="27" cy="26" r="6" fill="#ffffff" stroke="#0d9488" stroke-width="2"/>
                <path d="M27 23.2V28.8M24.2 26H29.8" stroke="#059669" stroke-width="2" stroke-linecap="round"/>
            </svg>
        </x-slot:iconSvg>

        <x-slot:actions>
            <a href="{{ route('school.inventory.items') }}"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full bg-white hover:bg-emerald-50 text-emerald-700 font-bold text-xs border border-emerald-200/90 shadow-2xs transition whitespace-nowrap">
                <i class="fa-solid fa-arrow-left text-[11px] text-emerald-600"></i>
                <span>Back to Item List</span>
            </a>
            <a href="{{ route('school.inventory.grns') }}"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full font-bold text-xs hover:brightness-110 transition whitespace-nowrap"
               style="background: linear-gradient(135deg, #059669 0%, #0d9488 100%); color: #ffffff; box-shadow: 0 6px 16px -4px rgba(5, 150, 105, 0.45);">
                <i class="fa-solid fa-dolly text-[11px]"></i>
                <span>Goods Receipts</span>
            </a>
        </x-slot:actions>
    </x-glass-banner>

    <!-- Main 12-Col Form + Live Summary -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left 8 Cols: Stock Inward Form -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center space-x-2.5">
                    <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-square-plus"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-black text-slate-800">Stock Entry Details</h2>
                        <p class="text-[11px] text-slate-500">Select inventory item, vendor source, quantity, and purchase cost</p>
                    </div>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/70 font-bold text-[10px] uppercase tracking-wider">Direct Inward</span>
            </div>

            <form action="{{ route('school.inventory.add-stock.store') }}" method="POST" class="p-6 space-y-5 text-xs">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Select Item <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <i class="fa-solid fa-box text-emerald-600 text-[11px] pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                            <select name="inventory_item_id" id="stockItemSelect" required onchange="refreshStockPreview()"
                                    class="w-full appearance-none pl-9 pr-8 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-white focus:bg-white focus:border-emerald-400 focus:ring-2 focus:ring-emerald-500/20 outline-none transition font-semibold text-slate-800 cursor-pointer">
                                <option value="">-- Select Item --</option>
                                @foreach($items as $it)
                                <option value="{{ $it->id }}"
                                        data-name="{{ $it->name }}"
                                        data-stock="{{ (float) $it->stock_quantity }}"
                                        data-unit="{{ $it->unit }}"
                                        data-category="{{ $it->category->name ?? 'General' }}"
                                        data-price="{{ (float) $it->unit_price }}"
                                        {{ (old('inventory_item_id', request('item_id')) == $it->id) ? 'selected' : '' }}>
                                    {{ $it->name }} (Available: {{ $it->stock_quantity }} {{ $it->unit }}) - [{{ $it->category->name ?? 'General' }}]
                                </option>
                                @endforeach
                            </select>
                            <i class="fa-solid fa-chevron-down text-slate-400 text-[10px] pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2"></i>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Supplier / Vendor <span class="text-slate-400 font-normal normal-case">(Optional)</span></label>
                        <div class="relative">
                            <i class="fa-solid fa-truck text-slate-400 text-[11px] pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                            <select name="inventory_supplier_id"
                                    class="w-full appearance-none pl-9 pr-8 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-white focus:bg-white focus:border-emerald-400 focus:ring-2 focus:ring-emerald-500/20 outline-none transition text-slate-700 cursor-pointer">
                                <option value="">-- Direct Purchase / Local Vendor / No PO --</option>
                                @foreach($suppliers as $sup)
                                <option value="{{ $sup->id }}" {{ old('inventory_supplier_id') == $sup->id ? 'selected' : '' }}>
                                    {{ $sup->name }} ({{ $sup->supplier_type }})
                                </option>
                                @endforeach
                            </select>
                            <i class="fa-solid fa-chevron-down text-slate-400 text-[10px] pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2"></i>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="space-y-1.5">
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Quantity to Inward <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <input type="number" step="0.01" min="0.01" name="quantity" id="stockQtyInput" value="{{ old('quantity') }}" required placeholder="e.g. 50" oninput="refreshStockPreview()"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-emerald-400 focus:ring-2 focus:ring-emerald-500/20 outline-none transition font-bold text-slate-900">
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Date Inwarded <span class="text-rose-500">*</span></label>
                        <input type="date" name="date" value="{{ old('date', date('Y-m-d')) }}" required
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-emerald-400 focus:ring-2 focus:ring-emerald-500/20 outline-none transition text-slate-800 font-medium">
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Total Cost (&#8377;)</label>
                        <input type="number" step="0.01" min="0" name="cost" id="stockCostInput" value="{{ old('cost') }}" placeholder="e.g. 2500.00" oninput="refreshStockPreview()"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-emerald-400 focus:ring-2 focus:ring-emerald-500/20 outline-none transition font-bold text-emerald-700">
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Description / Bill / Delivery Challan Ref</label>
                    <textarea name="description" rows="3" placeholder="e.g. Inward against Invoice #INV-8890 from city depot..."
                              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-emerald-400 focus:ring-2 focus:ring-emerald-500/20 outline-none transition text-slate-700">{{ old('description') }}</textarea>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end space-x-3">
                    <a href="{{ route('school.inventory.items') }}"
                       class="px-5 py-2.5 rounded-xl text-xs font-bold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition">
                        Cancel
                    </a>
                    <button type="submit"
                            class="px-6 py-2.5 rounded-xl text-xs font-bold text-white transition flex items-center space-x-1.5 hover:brightness-110 cursor-pointer"
                            style="background: linear-gradient(135deg, #059669 0%, #10b981 100%); box-shadow: 0 6px 16px -4px rgba(16, 185, 129, 0.45);">
                        <i class="fa-solid fa-circle-plus"></i>
                        <span>Add Inward Stock</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Right 4 Cols: Live Stock Impact & Checklist -->
        <div class="lg:col-span-4 space-y-5">
            <!-- Live Stock Preview Card -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-5 py-3.5 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
                    <span class="text-xs font-black text-slate-800 flex items-center space-x-1.5">
                        <i class="fa-solid fa-scale-unbalanced-flip text-emerald-600"></i>
                        <span>Live Stock Impact</span>
                    </span>
                    <span id="previewCategoryBadge" class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold">No item selected</span>
                </div>

                <div class="p-5 space-y-3.5 text-xs">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Selected Item</div>
                        <div id="previewItemName" class="text-sm font-black text-slate-800 mt-0.5">Choose an item from the form</div>
                    </div>

                    <div class="grid grid-cols-3 gap-2 pt-2">
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 text-center">
                            <div class="text-[10px] font-bold text-slate-400 uppercase">Current</div>
                            <div id="previewCurrentStock" class="text-sm font-black text-slate-700 mt-1">&mdash;</div>
                        </div>
                        <div class="p-3 rounded-xl bg-emerald-50/70 border border-emerald-100 text-center">
                            <div class="text-[10px] font-bold text-emerald-600 uppercase">Adding</div>
                            <div id="previewAddingStock" class="text-sm font-black text-emerald-700 mt-1">+0</div>
                        </div>
                        <div class="p-3 rounded-xl bg-teal-50/80 border border-teal-200/70 text-center">
                            <div class="text-[10px] font-bold text-teal-700 uppercase">Projected</div>
                            <div id="previewProjectedStock" class="text-sm font-black text-teal-800 mt-1">&mdash;</div>
                        </div>
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50/80 border border-slate-100 flex items-center justify-between">
                        <span class="text-slate-500 font-semibold">Calculated Unit Cost</span>
                        <span id="previewUnitCost" class="font-mono font-black text-slate-800">&mdash;</span>
                    </div>
                </div>
            </div>

            <!-- Inward Notes Card -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 space-y-3 text-xs">
                <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider flex items-center space-x-1.5">
                    <i class="fa-solid fa-circle-info text-emerald-600"></i>
                    <span>Inward Guidelines</span>
                </h3>
                <ul class="space-y-2.5 text-slate-600">
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5 shrink-0"></i>
                        <span>Saves a <strong class="text-slate-800">purchase ledger entry</strong> automatically with user &amp; date audit.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5 shrink-0"></i>
                        <span>Entering <strong class="text-slate-800">Total Cost</strong> updates the item's unit price for accurate stock valuation.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5 shrink-0"></i>
                        <span>Mention the <strong class="text-slate-800">invoice or challan number</strong> in remarks for vendor reconciliation.</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
    function refreshStockPreview() {
        const select = document.getElementById('stockItemSelect');
        const qtyInput = document.getElementById('stockQtyInput');
        const costInput = document.getElementById('stockCostInput');

        const opt = select.options[select.selectedIndex];
        const qty = parseFloat(qtyInput.value) || 0;
        const cost = parseFloat(costInput.value) || 0;

        if (!opt || !opt.value) {
            document.getElementById('previewCategoryBadge').innerText = 'No item selected';
            document.getElementById('previewItemName').innerText = 'Choose an item from the form';
            document.getElementById('previewCurrentStock').innerText = '—';
            document.getElementById('previewAddingStock').innerText = '+' + (qty > 0 ? qty : 0);
            document.getElementById('previewProjectedStock').innerText = '—';
            document.getElementById('previewUnitCost').innerText = '—';
            return;
        }

        const current = parseFloat(opt.dataset.stock) || 0;
        const unit = opt.dataset.unit || '';
        const cat = opt.dataset.category || 'General';
        const existingPrice = parseFloat(opt.dataset.price) || 0;
        const projected = Math.round((current + qty) * 100) / 100;

        document.getElementById('previewCategoryBadge').innerText = cat;
        document.getElementById('previewItemName').innerText = opt.dataset.name || 'Selected Item';
        document.getElementById('previewCurrentStock').innerText = current + (unit ? ' ' + unit : '');
        document.getElementById('previewAddingStock').innerText = '+' + qty + (unit ? ' ' + unit : '');
        document.getElementById('previewProjectedStock').innerText = projected + (unit ? ' ' + unit : '');

        if (qty > 0 && cost > 0) {
            const unitCost = (cost / qty).toFixed(2);
            document.getElementById('previewUnitCost').innerText = '₹' + unitCost + (unit ? ' / ' + unit : '');
        } else if (existingPrice > 0) {
            document.getElementById('previewUnitCost').innerText = '₹' + existingPrice.toFixed(2) + ' (current)';
        } else {
            document.getElementById('previewUnitCost').innerText = '—';
        }
    }

    document.addEventListener('DOMContentLoaded', refreshStockPreview);
</script>
@endsection
