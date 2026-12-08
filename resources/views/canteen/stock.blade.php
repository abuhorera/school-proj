@extends('layouts.app')

@section('title', 'Canteen Stock & Inventory')

@section('content')
<link rel="stylesheet" href="{{ asset('css/canteen.css') }}">

@php
    $trackedCount = $products->count();
    $outCount = $products->filter(fn ($p) => (float) ($p->stock_qty ?? $p->stock_quantity ?? 0) <= 0)->count();
    $lowCount = $products->filter(function ($p) {
        $q = (float) ($p->stock_qty ?? $p->stock_quantity ?? 0);
        $m = (float) ($p->min_stock ?? $p->reorder_level ?? 0);
        return $q > 0 && $q <= $m;
    })->count();
    $healthyCount = max(0, $trackedCount - $outCount - $lowCount);
@endphp

<div class="px-4 py-3 space-y-6">
    @include('canteen._header', ['title' => 'Canteen Stock & Inventory', 'subtitle' => 'Live stock tracking across central commissary and canteen outlets'])

    <!-- 4 Stock KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs flex items-center justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Tracked Items</div>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ $trackedCount }}</div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center"><i class="fa-solid fa-boxes-stacked"></i></div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs flex items-center justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Healthy Stock</div>
                <div class="text-2xl font-black text-emerald-600 mt-1">{{ $healthyCount }}</div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center"><i class="fa-solid fa-circle-check"></i></div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs flex items-center justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Low Stock</div>
                <div class="text-2xl font-black text-amber-600 mt-1">{{ $lowCount }}</div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center"><i class="fa-solid fa-triangle-exclamation"></i></div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs flex items-center justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-rose-600">Out of Stock</div>
                <div class="text-2xl font-black text-rose-600 mt-1">{{ $outCount }}</div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center"><i class="fa-solid fa-ban"></i></div>
        </div>
    </div>

    <!-- Top Action Bar -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-sm font-black text-slate-800">Inventory Levels &amp; Adjustments</h2>
            <p class="text-xs text-slate-500 mt-0.5">Monitor tracked items, record daily waste/spoilage, and transfer stock between outlets.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button type="button" onclick="openStockModal('ctWaste')"
                    class="px-4 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold text-xs transition inline-flex items-center space-x-1.5 cursor-pointer">
                <i class="fa-solid fa-trash-can text-[11px]"></i>
                <span>Log Waste / Spoilage</span>
            </button>
            <button type="button" onclick="openStockModal('ctTransfer')"
                    class="px-4 py-2 rounded-xl font-bold text-xs text-white transition inline-flex items-center space-x-1.5 hover:brightness-110 cursor-pointer"
                    style="background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%); box-shadow: 0 4px 12px -2px rgba(37, 99, 235, 0.35);">
                <i class="fa-solid fa-truck-fast text-[11px]"></i>
                <span>Stock Transfer</span>
            </button>
        </div>
    </div>

    <!-- 12-Column Split: Stock Table + Movements Log -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left 7 Cols: Current Stock Table -->
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center space-x-2">
                    <i class="fa-solid fa-boxes-stacked text-indigo-600 text-sm"></i>
                    <h3 class="text-sm font-black text-slate-800">Tracked Stock Items</h3>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-white border border-slate-200 text-slate-600 font-bold text-[11px]">{{ $trackedCount }} items</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] border-b border-slate-100">
                        <tr>
                            <th class="py-3 px-4">Item</th>
                            <th class="py-3 px-4">Unit</th>
                            <th class="py-3 px-4 text-right">Current Stock</th>
                            <th class="py-3 px-4 text-right">Reorder Level</th>
                            <th class="py-3 px-4">Alert Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($products as $p)
                            @php
                                $qty = (float) ($p->stock_qty ?? $p->stock_quantity ?? 0);
                                $min = (float) ($p->min_stock ?? $p->reorder_level ?? 0);
                            @endphp
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-slate-900">{{ $p->name }}</div>
                                    <div class="text-[11px] text-slate-400 font-mono">{{ $p->barcode ?? 'No Barcode' }}</div>
                                </td>
                                <td class="py-3.5 px-4 font-semibold text-slate-600">{{ $p->unit ?? 'pc' }}</td>
                                <td class="py-3.5 px-4 text-right font-mono font-black text-sm text-slate-900">{{ $qty }}</td>
                                <td class="py-3.5 px-4 text-right font-mono text-slate-500">{{ $min }}</td>
                                <td class="py-3.5 px-4">
                                    @if($qty <= 0)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">OUT OF STOCK</span>
                                    @elseif($qty <= $min)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">LOW STOCK</span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Healthy</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center text-slate-400">
                                    No products currently have stock tracking enabled.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right 5 Cols: Movements Log -->
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center space-x-2">
                    <i class="fa-solid fa-clock-rotate-left text-sky-600 text-sm"></i>
                    <h3 class="text-sm font-black text-slate-800">Recent Stock Movements</h3>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-white border border-slate-200 text-slate-600 font-bold text-[11px]">{{ $movements->count() }} logs</span>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($movements as $m)
                    @php
                        $mQty = (float) ($m->qty ?? $m->quantity ?? 0);
                    @endphp
                    <div class="px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50/60 transition text-xs">
                        <div class="min-w-0">
                            <div class="font-bold text-slate-800 truncate">{{ $m->product ? $m->product->name : 'Item' }}</div>
                            <div class="text-[11px] text-slate-500 mt-0.5 truncate">
                                <span class="uppercase font-bold text-[10px] text-slate-400">{{ str_replace('_', ' ', $m->type ?? 'movement') }}</span>
                                &middot; {{ $m->reason ?? 'Movement' }} &middot; {{ $m->created_at->format('d M, h:i A') }}
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg font-mono font-black text-xs shrink-0 {{ $mQty < 0 ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700' }}">
                            {{ $mQty > 0 ? '+' : '' }}{{ $mQty }}
                        </span>
                    </div>
                @empty
                    <div class="py-12 text-center text-xs text-slate-400">
                        <i class="fa-solid fa-boxes-packing text-2xl mb-2 block text-slate-300"></i>
                        <span>No stock adjustments recorded yet.</span>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Tailwind Modal: Log Waste -->
<div id="ctWaste" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target===this) closeStockModal('ctWaste')">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
        <div class="px-5 py-4 bg-rose-600 text-white flex items-center justify-between">
            <h3 class="text-sm font-black flex items-center space-x-2">
                <i class="fa-solid fa-trash-can"></i>
                <span>Log Waste / Spoilage</span>
            </h3>
            <button type="button" onclick="closeStockModal('ctWaste')" class="text-white/80 hover:text-white cursor-pointer" aria-label="Close">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('canteen.stock.waste') }}" class="p-5 space-y-4 text-xs">
            @csrf

            <div class="space-y-1.5">
                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Product</label>
                <select name="product_id" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-rose-400 outline-none text-slate-800">
                    @foreach($products as $p)
                        @php $pQty = (float) ($p->stock_qty ?? $p->stock_quantity ?? 0); @endphp
                        <option value="{{ $p->id }}">{{ $p->name }} (Available: {{ $pQty }} {{ $p->unit }})</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Quantity</label>
                    <input type="number" name="quantity" value="1" min="1" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-rose-400 outline-none font-bold text-slate-900">
                </div>
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Outlet</label>
                    <select name="outlet_id"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-rose-400 outline-none text-slate-800">
                        @foreach($outlets as $ot)
                            <option value="{{ $ot->id }}">{{ $ot->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="space-y-1.5">
                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Reason for Waste <span class="text-rose-500">*</span></label>
                <input type="text" name="reason" required placeholder="e.g. Expired, dropped, spilled, contaminated..."
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-rose-400 outline-none text-slate-800">
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end space-x-2">
                <button type="button" onclick="closeStockModal('ctWaste')"
                        class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 font-bold cursor-pointer">
                    Cancel
                </button>
                <button type="submit"
                        class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold transition inline-flex items-center space-x-1.5 cursor-pointer">
                    <i class="fa-solid fa-trash-can text-[11px]"></i>
                    <span>Deduct from Stock</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Tailwind Modal: Stock Transfer -->
<div id="ctTransfer" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target===this) closeStockModal('ctTransfer')">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
        <div class="px-5 py-4 bg-slate-900 text-white flex items-center justify-between">
            <h3 class="text-sm font-black flex items-center space-x-2">
                <i class="fa-solid fa-truck-fast text-sky-400"></i>
                <span>Inter-Outlet Stock Transfer</span>
            </h3>
            <button type="button" onclick="closeStockModal('ctTransfer')" class="text-white/80 hover:text-white cursor-pointer" aria-label="Close">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('canteen.stock.transfer') }}" class="p-5 space-y-4 text-xs">
            @csrf

            <div class="space-y-1.5">
                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Product</label>
                <select name="product_id" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-400 outline-none text-slate-800">
                    @foreach($products as $p)
                        <option value="{{ $p->id }}">{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">From Outlet</label>
                    <select name="from_outlet_id"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-400 outline-none text-slate-800">
                        @foreach($outlets as $ot)
                            <option value="{{ $ot->id }}">{{ $ot->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">To Outlet</label>
                    <select name="to_outlet_id"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-400 outline-none text-slate-800">
                        @foreach($outlets as $ot)
                            <option value="{{ $ot->id }}">{{ $ot->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="space-y-1.5">
                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Transfer Quantity</label>
                <input type="number" name="quantity" value="10" min="1" required
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-400 outline-none font-bold text-slate-900">
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end space-x-2">
                <button type="button" onclick="closeStockModal('ctTransfer')"
                        class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 font-bold cursor-pointer">
                    Cancel
                </button>
                <button type="submit"
                        class="px-4 py-2 rounded-xl font-bold text-white transition inline-flex items-center space-x-1.5 hover:brightness-110 cursor-pointer"
                        style="background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%);">
                    <i class="fa-solid fa-truck-fast text-[11px]"></i>
                    <span>Transfer Stock</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openStockModal(id) {
    var el = document.getElementById(id);
    if (!el) return;
    el.classList.remove('hidden');
    el.classList.add('flex');
}

function closeStockModal(id) {
    var el = document.getElementById(id);
    if (!el) return;
    el.classList.add('hidden');
    el.classList.remove('flex');
}

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        closeStockModal('ctWaste');
        closeStockModal('ctTransfer');
    }
});
</script>
@endsection
