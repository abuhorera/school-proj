@extends('layouts.app')

@section('title', 'Menu & Products - Canteen')

@section('content')
<link rel="stylesheet" href="{{ asset('css/canteen.css') }}">

<div class="px-4 py-3 space-y-6">
    @include('canteen._header', ['title' => 'Menu & Products', 'subtitle' => 'Food items, packaged goods, and stationery sold at campus counters'])

    <!-- Top Filter & Action Toolbar -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5">
        <form method="GET" action="{{ route('canteen.products') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end text-xs">
            <div class="md:col-span-4 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Search Menu</label>
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass text-slate-400 text-[11px] pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search menu items or barcode..."
                           class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition">
                </div>
            </div>

            <div class="md:col-span-3 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Category</label>
                <select name="category_id" onchange="this.form.submit()"
                        class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 outline-none transition">
                    <option value="">All Categories ({{ $categories->count() }})</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Dietary</label>
                <select name="dietary_mark" onchange="this.form.submit()"
                        class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 outline-none transition">
                    <option value="">All Marks</option>
                    <option value="veg" {{ request('dietary_mark') == 'veg' ? 'selected' : '' }}>Veg</option>
                    <option value="egg" {{ request('dietary_mark') == 'egg' ? 'selected' : '' }}>Egg</option>
                    <option value="non-veg" {{ request('dietary_mark') == 'non-veg' ? 'selected' : '' }}>Non-Veg</option>
                    <option value="na" {{ request('dietary_mark') == 'na' ? 'selected' : '' }}>Packaged / N/A</option>
                </select>
            </div>

            <div class="md:col-span-3 flex items-center justify-end gap-2">
                <button type="submit"
                        class="px-3.5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold transition inline-flex items-center space-x-1 cursor-pointer">
                    <i class="fa-solid fa-magnifying-glass text-[11px]"></i>
                    <span>Search</span>
                </button>
                <button type="button" onclick="openProdModal('ctAddCat')"
                        class="px-3.5 py-2.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 font-bold transition inline-flex items-center space-x-1.5 whitespace-nowrap cursor-pointer">
                    <i class="fa-solid fa-folder-plus text-[11px] text-indigo-600"></i>
                    <span>Category</span>
                </button>
                <button type="button" onclick="openProdModal('ctAddProduct')"
                        class="px-4 py-2.5 rounded-xl font-bold text-white transition inline-flex items-center space-x-1.5 whitespace-nowrap hover:brightness-110 cursor-pointer"
                        style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%); box-shadow: 0 4px 12px -2px rgba(234, 88, 12, 0.35);">
                    <i class="fa-solid fa-plus text-[11px]"></i>
                    <span>Add Product</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Products Table -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center space-x-2">
                <i class="fa-solid fa-utensils text-amber-600 text-sm"></i>
                <h2 class="text-sm font-black text-slate-800">Menu &amp; Product Catalog</h2>
            </div>
            <span class="px-2.5 py-0.5 rounded-full bg-white border border-slate-200 text-slate-600 font-bold text-[11px]">{{ $products->total() }} items</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] border-b border-slate-100">
                    <tr>
                        <th class="py-3 px-4">Item Name</th>
                        <th class="py-3 px-4">Category</th>
                        <th class="py-3 px-4">Mark</th>
                        <th class="py-3 px-4">Barcode</th>
                        <th class="py-3 px-4 text-right">Selling Price</th>
                        <th class="py-3 px-4 text-right">Cost</th>
                        <th class="py-3 px-4">Stock</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($products as $p)
                        @php
                            $mark = $p->food_mark ?? $p->dietary_mark ?? 'na';
                            $sellPrice = (float) ($p->price ?? $p->selling_price ?? 0);
                            $stockQty = (float) ($p->stock_qty ?? $p->stock_quantity ?? 0);
                            $minStock = (float) ($p->min_stock ?? $p->reorder_level ?? 0);
                            $allergens = $p->allergens ? (is_array($p->allergens) ? $p->allergens : json_decode($p->allergens, true)) : [];
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-900 text-xs sm:text-sm">{{ $p->name }}</div>
                                @if(!empty($allergens))
                                    <div class="text-[11px] text-rose-500 mt-0.5 inline-flex items-center space-x-1">
                                        <i class="fa-solid fa-wheat-awn-circle-exclamation text-[10px]"></i>
                                        <span>{{ implode(', ', $allergens) }}</span>
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200 font-semibold text-[11px]">
                                    {{ $p->category->name ?? 'General' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($mark === 'veg')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-extrabold text-[10px] border border-emerald-200">VEG</span>
                                @elseif($mark === 'egg')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded bg-amber-50 text-amber-700 font-extrabold text-[10px] border border-amber-200">EGG</span>
                                @elseif($mark === 'non-veg' || $mark === 'nonveg')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded bg-rose-50 text-rose-700 font-extrabold text-[10px] border border-rose-200">NON-VEG</span>
                                @else
                                    <span class="text-slate-400">&mdash;</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 font-mono text-[11px] text-slate-500">
                                {{ $p->barcode ?? '—' }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono font-black text-slate-900 whitespace-nowrap">
                                &#8377;{{ number_format($sellPrice, 2) }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono text-[11px] text-slate-500 whitespace-nowrap">
                                &#8377;{{ number_format($p->cost_price ?? 0, 2) }}
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($p->track_stock)
                                    <span class="px-2.5 py-0.5 rounded-full font-mono font-bold text-[11px] {{ $stockQty <= $minStock ? 'bg-rose-100 text-rose-800 border border-rose-200' : 'bg-slate-100 text-slate-800 border border-slate-200' }}">
                                        {{ $stockQty }} {{ $p->unit ?? 'pcs' }}
                                    </span>
                                @else
                                    <span class="text-slate-400 italic">Untracked</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <form method="POST" action="{{ route('canteen.products.toggle', $p->id) }}">
                                    @csrf
                                    @if($p->is_sold_out)
                                        <button type="submit" class="px-2.5 py-1 rounded-full bg-rose-100 hover:bg-rose-200 text-rose-800 font-bold text-[10px] transition cursor-pointer" title="Click to mark available">
                                            Sold Out
                                        </button>
                                    @else
                                        <button type="submit" class="px-2.5 py-1 rounded-full bg-emerald-100 hover:bg-emerald-200 text-emerald-800 font-bold text-[10px] transition cursor-pointer" title="Click to mark sold out">
                                            Available
                                        </button>
                                    @endif
                                </form>
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <form method="POST" action="{{ route('canteen.products.destroy', $p->id) }}" class="inline" onsubmit="return confirm('Delete this menu product?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 transition cursor-pointer" title="Delete Product">
                                        <i class="fa-solid fa-trash-can text-[11px]"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center text-slate-400">
                                <i class="fa-solid fa-utensils text-3xl mb-2 block text-slate-300"></i>
                                <p class="text-xs font-medium">No products found in this category.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($products->hasPages())
            <div class="px-5 py-3 bg-slate-50/60 border-t border-slate-100">
                {{ $products->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Tailwind Modal: Add Product -->
<div id="ctAddProduct" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target===this) closeProdModal('ctAddProduct')">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-2xl overflow-hidden max-h-[90vh] flex flex-col">
        <div class="px-5 py-4 bg-slate-900 text-white flex items-center justify-between shrink-0">
            <h3 class="text-sm font-black flex items-center space-x-2">
                <i class="fa-solid fa-utensils text-amber-400"></i>
                <span>Add New Menu Product</span>
            </h3>
            <button type="button" onclick="closeProdModal('ctAddProduct')" class="text-slate-400 hover:text-white cursor-pointer" aria-label="Close">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('canteen.products.store') }}" class="p-6 space-y-4 text-xs overflow-y-auto">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                <div class="sm:col-span-7 space-y-1.5">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Product Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" required placeholder="e.g. Masala Dosa, Orange Juice..."
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-400 outline-none font-semibold text-slate-800">
                </div>
                <div class="sm:col-span-5 space-y-1.5">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Category <span class="text-rose-500">*</span></label>
                    <select name="category_id" required
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-400 outline-none text-slate-800">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Selling Price (&#8377;) <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.5" min="0" name="selling_price" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-400 outline-none font-bold text-slate-900">
                </div>
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Cost Price (&#8377;)</label>
                    <input type="number" step="0.5" min="0" name="cost_price" value="0.00"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-400 outline-none text-slate-800">
                </div>
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Dietary Mark</label>
                    <select name="dietary_mark"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-400 outline-none text-slate-800">
                        <option value="veg">Veg</option>
                        <option value="egg">Egg</option>
                        <option value="non-veg">Non-Veg</option>
                        <option value="na">N/A (Packaged / Non-food)</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Barcode (EAN/UPC)</label>
                    <input type="text" name="barcode" placeholder="Scan or enter..."
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-400 outline-none font-mono text-slate-800">
                </div>
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Unit</label>
                    <input type="text" name="unit" value="pc" placeholder="pc, plate, glass, pkt..."
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-400 outline-none text-slate-800">
                </div>
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Tax Rate (%)</label>
                    <input type="number" step="0.5" min="0" name="tax_rate" value="5.0"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-400 outline-none text-slate-800">
                </div>
            </div>

            <div class="p-4 bg-slate-50 border border-slate-200/80 rounded-xl space-y-3">
                <label for="trackStockCheck" class="flex items-center gap-2.5 cursor-pointer">
                    <input type="checkbox" name="track_stock" value="1" id="trackStockCheck" checked class="rounded text-indigo-600 focus:ring-indigo-500 border-slate-300">
                    <span class="font-bold text-slate-800">Track Inventory / Stock for this item</span>
                </label>
                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <label class="block text-[10px] text-slate-500 font-bold uppercase">Initial Stock Quantity</label>
                        <input type="number" name="stock_quantity" value="50"
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white focus:border-indigo-400 outline-none font-bold text-slate-800">
                    </div>
                    <div class="space-y-1">
                        <label class="block text-[10px] text-slate-500 font-bold uppercase">Low Stock Alert Level</label>
                        <input type="number" name="reorder_level" value="10"
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white focus:border-indigo-400 outline-none font-bold text-slate-800">
                    </div>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end space-x-2">
                <button type="button" onclick="closeProdModal('ctAddProduct')"
                        class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 font-bold cursor-pointer">
                    Cancel
                </button>
                <button type="submit"
                        class="px-5 py-2 rounded-xl font-bold text-white transition flex items-center space-x-1.5 hover:brightness-110 cursor-pointer"
                        style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%);">
                    <i class="fa-solid fa-check text-[11px]"></i>
                    <span>Save Product</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Tailwind Modal: Add Category -->
<div id="ctAddCat" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target===this) closeProdModal('ctAddCat')">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
        <div class="px-5 py-4 bg-slate-900 text-white flex items-center justify-between">
            <h3 class="text-sm font-black flex items-center space-x-2">
                <i class="fa-solid fa-folder-plus text-amber-400"></i>
                <span>Create Category</span>
            </h3>
            <button type="button" onclick="closeProdModal('ctAddCat')" class="text-slate-400 hover:text-white cursor-pointer" aria-label="Close">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('canteen.categories.store') }}" class="p-5 space-y-4 text-xs">
            @csrf

            <div class="space-y-1.5">
                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Category Name <span class="text-rose-500">*</span></label>
                <input type="text" name="name" required placeholder="e.g. Desserts, Sandwiches..."
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-400 outline-none font-semibold text-slate-800">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Display Color</label>
                    <input type="color" name="color" value="#ff8c00"
                           class="w-full h-10 p-1 rounded-xl border border-slate-200 bg-white cursor-pointer">
                </div>
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Sort Order</label>
                    <input type="number" name="sort_order" value="10"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-400 outline-none font-bold text-slate-800">
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end space-x-2">
                <button type="button" onclick="closeProdModal('ctAddCat')"
                        class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 font-bold cursor-pointer">
                    Cancel
                </button>
                <button type="submit"
                        class="px-5 py-2 rounded-xl font-bold text-white transition flex items-center space-x-1.5 hover:brightness-110 cursor-pointer"
                        style="background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%);">
                    <i class="fa-solid fa-check text-[11px]"></i>
                    <span>Save Category</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openProdModal(id) {
    var el = document.getElementById(id);
    if (!el) return;
    el.classList.remove('hidden');
    el.classList.add('flex');
}

function closeProdModal(id) {
    var el = document.getElementById(id);
    if (!el) return;
    el.classList.add('hidden');
    el.classList.remove('flex');
}

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        closeProdModal('ctAddProduct');
        closeProdModal('ctAddCat');
    }
});
</script>
@endsection
