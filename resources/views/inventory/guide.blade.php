@extends('layouts.app')

@section('title', 'Inventory & Stock User Guide')

@section('content')
<div class="px-4 py-3 space-y-6">
    @include('inventory.nav')

    <!-- Hero Operational Guide Banner -->
    <x-glass-banner
        theme="blue"
        eyebrow="Operations Manual & Supply Chain SOP"
        title="Inventory & Stock Module User Guide"
        subtitle="Everything you need to know about classifying items, running PO-to-GRN procurement, operating the barcode POS counter, and managing automatic reorder alerts."
    >
        <x-slot:iconSvg>
            <svg class="w-8 h-8" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <defs>
                    <linearGradient id="invGuideGrad" x1="5" y1="5" x2="31" y2="31" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#1d4ed8"/>
                        <stop offset="100%" stop-color="#0284c7"/>
                    </linearGradient>
                </defs>
                <path d="M6 8.5C6 7.11929 7.11929 6 8.5 6H15.5C16.8807 6 18 7.11929 18 8.5V29C18 27.8954 17.1046 27 16 27H8.5C7.11929 27 6 25.8807 6 24.5V8.5Z" fill="url(#invGuideGrad)" fill-opacity="0.14" stroke="url(#invGuideGrad)" stroke-width="2" stroke-linejoin="round"/>
                <path d="M30 8.5C30 7.11929 28.8807 6 27.5 6H20.5C19.1193 6 18 7.11929 18 8.5V29C18 27.8954 18.8954 27 20 27H27.5C28.8807 27 30 25.8807 30 24.5V8.5Z" fill="url(#invGuideGrad)" fill-opacity="0.08" stroke="url(#invGuideGrad)" stroke-width="2" stroke-linejoin="round"/>
                <path d="M10 12H14M10 16H14M22 12H26" stroke="#1d4ed8" stroke-width="2" stroke-linecap="round"/>
                <path d="M22 17V21M24.5 17V21M26.5 17V21" stroke="#0284c7" stroke-width="1.8" stroke-linecap="round"/>
            </svg>
        </x-slot:iconSvg>

        <x-slot:meta>
            <span class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-white/85 text-blue-700 border border-blue-200/80">
                <i class="fa-solid fa-barcode text-[10px] text-blue-600"></i>
                <span>Supply Chain &amp; POS Ready</span>
            </span>
        </x-slot:meta>

        <x-slot:actions>
            <a href="{{ route('school.inventory.dashboard') }}"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full bg-white hover:bg-blue-50 text-blue-700 font-bold text-xs border border-blue-200/90 shadow-2xs transition whitespace-nowrap">
                <i class="fa-solid fa-gauge-high text-[11px] text-blue-600"></i>
                <span>Dashboard</span>
            </a>
            <a href="{{ route('school.inventory.sales.create') }}"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full font-bold text-xs hover:brightness-110 transition whitespace-nowrap"
               style="background: linear-gradient(135deg, #1d4ed8 0%, #3b82f6 100%); color: #ffffff; box-shadow: 0 6px 16px -4px rgba(37, 99, 235, 0.45);">
                <i class="fa-solid fa-cash-register text-[11px]"></i>
                <span>Open POS</span>
                <i class="fa-solid fa-chevron-right text-[10px] opacity-90"></i>
            </a>
        </x-slot:actions>
    </x-glass-banner>

    <!-- Main 12-Column Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left 8 Columns: Core Guide Sections -->
        <div class="lg:col-span-8 space-y-6">
            <!-- Section 1: Item Classification -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center space-x-2.5">
                        <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-layer-group"></i>
                        </div>
                        <div>
                            <h2 class="text-sm font-black text-slate-800">1. Item Classification: Consumable vs Saleable vs Fixed Asset</h2>
                            <p class="text-[11px] text-slate-500">Choose the right item type so issuance, POS sales, and asset registers stay clean</p>
                        </div>
                    </div>
                </div>

                <div class="p-6 grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                    <div class="p-4 rounded-xl bg-sky-50/60 border border-sky-100 border-t-4 border-t-sky-500 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-black text-slate-900">Consumable</span>
                            <span class="px-2 py-0.5 rounded-full bg-sky-100 text-sky-700 font-bold text-[10px]">Internal Use</span>
                        </div>
                        <p class="text-slate-600 leading-relaxed">
                            Internal supplies consumed through routine operations (A4 copier paper, whiteboard markers, lab chemicals, footballs, first-aid bandages). Issued to teachers or departments and tracked.
                        </p>
                    </div>

                    <div class="p-4 rounded-xl bg-emerald-50/60 border border-emerald-100 border-t-4 border-t-emerald-500 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-black text-slate-900">Saleable</span>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold text-[10px]">POS Counter</span>
                        </div>
                        <p class="text-slate-600 leading-relaxed">
                            Merchandise sold directly to students or parents via the Point of Sale (POS) counter (school uniforms, house t-shirts, textbooks, customized badges).
                        </p>
                    </div>

                    <div class="p-4 rounded-xl bg-indigo-50/60 border border-indigo-100 border-t-4 border-t-indigo-500 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-black text-slate-900">Fixed Asset</span>
                            <span class="px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-700 font-bold text-[10px]">Capital Stock</span>
                        </div>
                        <p class="text-slate-600 leading-relaxed">
                            Capital equipment that remains school property over multiple years (microscopes, 3D printers, sports hurdles, classroom desks).
                        </p>
                    </div>
                </div>
            </div>

            <!-- Section 2: Procurement & Replenishment Lifecycle -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center space-x-2.5">
                        <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-arrows-spin"></i>
                        </div>
                        <div>
                            <h2 class="text-sm font-black text-slate-800">2. Procurement &amp; Replenishment Lifecycle</h2>
                            <p class="text-[11px] text-slate-500">Complete 4-stage supply chain workflow from requisition to vendor settlement</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold border border-emerald-100">4 Integrated Steps</span>
                </div>

                @php
                    $procSteps = [
                        ['num' => 1, 'title' => 'Requisition / PO', 'sub' => 'Create PO with supplier rates', 'route' => 'school.inventory.purchase-orders', 'icon' => 'fa-solid fa-file-invoice'],
                        ['num' => 2, 'title' => 'PO Approval', 'sub' => 'Authorized by administrator', 'route' => 'school.inventory.purchase-orders', 'icon' => 'fa-solid fa-stamp'],
                        ['num' => 3, 'title' => 'Goods Receipt (GRN)', 'sub' => 'Goods checked &amp; stock inwarded', 'route' => 'school.inventory.grns', 'icon' => 'fa-solid fa-dolly'],
                        ['num' => 4, 'title' => 'Vendor Settlement', 'sub' => 'Payment recorded in ledger', 'route' => 'school.inventory.supplier-payments', 'icon' => 'fa-solid fa-money-check-dollar'],
                    ];
                @endphp

                <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                    @foreach($procSteps as $step)
                    <a href="{{ route($step['route']) }}" class="group p-4 rounded-xl bg-slate-50/80 hover:bg-emerald-50/40 border border-slate-200/80 hover:border-emerald-300 transition flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-3">
                                <span class="w-7 h-7 rounded-full flex items-center justify-center text-white font-black text-[11px] shadow-2xs"
                                      style="background: linear-gradient(135deg, #059669 0%, #0d9488 100%);">
                                    {{ $step['num'] }}
                                </span>
                                <i class="{{ $step['icon'] }} text-slate-400 group-hover:text-emerald-600 transition text-sm"></i>
                            </div>
                            <div class="font-extrabold text-slate-800 group-hover:text-emerald-800">{{ $step['title'] }}</div>
                            <p class="text-[11px] text-slate-500 mt-1">{!! $step['sub'] !!}</p>
                        </div>
                        <div class="mt-3 text-[10px] font-bold text-emerald-600 flex items-center space-x-1 opacity-80 group-hover:opacity-100">
                            <span>Open</span>
                            <i class="fa-solid fa-arrow-right text-[9px]"></i>
                        </div>
                    </a>
                    @endforeach
                </div>
            </div>

            <!-- Section 3 & 4: POS Counter & Safety Stock Alerts -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 space-y-3 text-xs">
                    <div class="flex items-center space-x-2.5">
                        <span class="w-9 h-9 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-sm shrink-0">
                            <i class="fa-solid fa-cash-register"></i>
                        </span>
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-purple-600">Billing &amp; Checkout</span>
                            <h3 class="text-sm font-black text-slate-800">3. Point of Sale (POS) &amp; Barcode</h3>
                        </div>
                    </div>
                    <p class="text-slate-600 leading-relaxed">
                        The POS module supports rapid cashier transactions with USB or Bluetooth 1D/2D barcode scanners. Any input followed by the <kbd class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono text-[10px] text-slate-700">Enter</kbd> key automatically looks up the item SKU/Barcode and adds it directly to the active cart.
                    </p>
                    <div class="flex flex-wrap gap-1.5 pt-1">
                        <span class="px-2 py-0.5 rounded-full bg-purple-50 text-purple-700 font-bold text-[10px]">Cash</span>
                        <span class="px-2 py-0.5 rounded-full bg-purple-50 text-purple-700 font-bold text-[10px]">UPI</span>
                        <span class="px-2 py-0.5 rounded-full bg-purple-50 text-purple-700 font-bold text-[10px]">Debit Cards</span>
                        <span class="px-2 py-0.5 rounded-full bg-purple-50 text-purple-700 font-bold text-[10px]">Campus Wallet</span>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 space-y-3 text-xs">
                    <div class="flex items-center space-x-2.5">
                        <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-sm shrink-0">
                            <i class="fa-solid fa-bell"></i>
                        </span>
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-amber-600">Stock Thresholds</span>
                            <h3 class="text-sm font-black text-slate-800">4. Safety Stock &amp; Reorder Alerts</h3>
                        </div>
                    </div>
                    <p class="text-slate-600 leading-relaxed">
                        Each item has a configurable <em>Minimum Stock Level</em> threshold. Whenever quantity on hand drops to or below this threshold, an amber warning chip appears on the dashboard and in the item register, providing a one-click <strong>Reorder</strong> shortcut.
                    </p>
                    <div class="pt-1">
                        <a href="{{ route('school.inventory.items', ['stock_status' => 'low']) }}"
                           class="inline-flex items-center space-x-1.5 px-3 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 font-bold text-[11px] border border-amber-200 transition">
                            <i class="fa-solid fa-triangle-exclamation text-[10px]"></i>
                            <span>View Low Stock Items</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right 4 Columns: Quick Navigation & Best Practices -->
        <div class="lg:col-span-4 space-y-6">
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-5 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center space-x-2">
                    <span class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-compass"></i>
                    </span>
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block leading-none">Jump To</span>
                        <h3 class="text-sm font-black text-slate-800 mt-0.5">Quick Shortcuts</h3>
                    </div>
                </div>

                @php
                    $invLinks = [
                        ['route' => 'school.inventory.items', 'icon' => 'fa-solid fa-boxes-stacked', 'label' => 'Item Master Register', 'hint' => 'SKUs, prices & stock balances'],
                        ['route' => 'school.inventory.add-stock', 'icon' => 'fa-solid fa-square-plus', 'label' => 'Add Inward Stock', 'hint' => 'Direct purchase replenishment'],
                        ['route' => 'school.inventory.issue-item', 'icon' => 'fa-solid fa-share-from-square', 'label' => 'Issue / Return Items', 'hint' => 'Staff & department allocation'],
                        ['route' => 'school.inventory.sales.create', 'icon' => 'fa-solid fa-cash-register', 'label' => 'Point of Sale (POS)', 'hint' => 'Barcode cashier counter'],
                        ['route' => 'school.inventory.purchase-orders', 'icon' => 'fa-solid fa-file-invoice', 'label' => 'Purchase Orders', 'hint' => 'Vendor requisitions & approvals'],
                        ['route' => 'school.inventory.reports', 'icon' => 'fa-solid fa-chart-column', 'label' => 'Stock & Valuation Reports', 'hint' => 'Ledgers & audit summaries'],
                    ];
                @endphp
                <div class="divide-y divide-slate-100">
                    @foreach($invLinks as $link)
                    <a href="{{ route($link['route']) }}" class="px-5 py-3 flex items-center justify-between gap-3 hover:bg-blue-50/40 transition group">
                        <div class="flex items-center space-x-3 min-w-0">
                            <span class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 group-hover:bg-blue-600 group-hover:text-white flex items-center justify-center text-xs shrink-0 transition">
                                <i class="{{ $link['icon'] }}"></i>
                            </span>
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-800 group-hover:text-blue-700 truncate">{{ $link['label'] }}</div>
                                <div class="text-[11px] text-slate-400 truncate">{{ $link['hint'] }}</div>
                            </div>
                        </div>
                        <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 group-hover:text-blue-500 transition shrink-0"></i>
                    </a>
                    @endforeach
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 space-y-3 text-xs">
                <span class="text-[10px] font-bold uppercase tracking-wider text-blue-600">Stock Hygiene</span>
                <h3 class="text-sm font-black text-slate-800">Good to Know</h3>
                <ul class="space-y-2.5 text-slate-600">
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-blue-500 mt-0.5 shrink-0"></i>
                        <span>Assign a unique <strong>SKU / Barcode</strong> to saleable items for instant POS scanning.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-blue-500 mt-0.5 shrink-0"></i>
                        <span>Always verify physical quantity in <strong>GRN</strong> before recording supplier payments.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-blue-500 mt-0.5 shrink-0"></i>
                        <span>Use <strong>Adjustments</strong> for damaged, expired, or physical stock-take write-offs.</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
