@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/canteen.css') }}">

<div class="content-wrapper p-4">
    <div class="container-fluid">
        @include('canteen._header', ['title' => 'Menu & Products', 'subtitle' => 'Food items, packaged goods, and stationery sold at campus counters'])

        <!-- Top Action Bar -->
        <div class="card shadow-sm border-0 rounded-xl my-4">
            <div class="card-body p-3">
                <div class="row g-2 align-items-center">
                    <div class="col-md-5">
                        <form method="GET" action="{{ route('canteen.products') }}" class="input-group">
                            <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                            <input type="text" name="q" value="{{ request('q') }}" class="form-control border-start-0" placeholder="Search menu items or barcode...">
                            <button type="submit" class="btn btn-outline-secondary">Search</button>
                        </form>
                    </div>
                    <div class="col-md-3">
                        <select onchange="location = this.value;" class="form-select">
                            <option value="{{ route('canteen.products') }}">All Categories ({{ $categories->count() }})</option>
                            @foreach($categories as $cat)
                                <option value="{{ route('canteen.products', ['category_id' => $cat->id]) }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 text-end flex justify-end gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#ctAddCat">
                            <i class="fas fa-folder-plus mr-1"></i> New Category
                        </button>
                        <button type="button" class="btn btn-solid btn-sm" data-bs-toggle="modal" data-bs-target="#ctAddProduct">
                            <i class="fas fa-plus mr-1"></i> Add Product
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Products Table -->
        <div class="card shadow-sm border-0 rounded-xl">
            <div class="table-responsive">
                <table class="table tpl-table cr-table mb-0">
                    <thead>
                        <tr>
                            <th>Item Name</th>
                            <th>Category</th>
                            <th>Mark</th>
                            <th>Barcode</th>
                            <th class="text-end">Selling Price</th>
                            <th class="text-end">Cost</th>
                            <th>Stock</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($products as $p)
                            <tr>
                                <td>
                                    <div class="font-bold text-slate-800 text-sm">{{ $p->name }}</div>
                                    @if($p->allergens)
                                        @php $allergens = is_array($p->allergens) ? $p->allergens : json_decode($p->allergens, true); @endphp
                                        @if(!empty($allergens))
                                            <div class="text-xs text-rose-500">
                                                <i class="fas fa-allergies mr-1"></i> {{ implode(', ', $allergens) }}
                                            </div>
                                        @endif
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-slate-100 text-slate-700 px-2.5 py-1 text-xs border">
                                        {{ $p->category->name ?? 'General' }}
                                    </span>
                                </td>
                                <td>
                                    @if($p->dietary_mark === 'veg')
                                        <span class="text-emerald-600 font-bold text-xs"><i class="fas fa-dot-circle mr-1"></i> VEG</span>
                                    @elseif($p->dietary_mark === 'egg')
                                        <span class="text-amber-600 font-bold text-xs"><i class="fas fa-dot-circle mr-1"></i> EGG</span>
                                    @elseif($p->dietary_mark === 'non-veg')
                                        <span class="text-rose-600 font-bold text-xs"><i class="fas fa-dot-circle mr-1"></i> NON-VEG</span>
                                    @else
                                        <span class="text-slate-400 text-xs">—</span>
                                    @endif
                                </td>
                                <td class="font-mono text-xs text-slate-500">
                                    {{ $p->barcode ?? '—' }}
                                </td>
                                <td class="text-end font-bold text-slate-900 ct-money">
                                    ₹{{ number_format($p->selling_price, 2) }}
                                </td>
                                <td class="text-end text-xs text-slate-500">
                                    ₹{{ number_format($p->cost_price ?? 0, 2) }}
                                </td>
                                <td>
                                    @if($p->track_stock)
                                        <span class="badge {{ $p->stock_quantity <= $p->reorder_level ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-800' }} rounded-pill px-2 py-0.5 text-xs font-mono font-bold">
                                            {{ $p->stock_quantity }} {{ $p->unit ?? 'pcs' }}
                                        </span>
                                    @else
                                        <span class="text-xs text-slate-400">Untracked</span>
                                    @endif
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('canteen.products.toggle', $p->id) }}">
                                        @csrf
                                        @if($p->is_sold_out)
                                            <button type="submit" class="badge bg-rose-100 text-rose-800 rounded-pill px-2.5 py-1 text-xs border-0 cursor-pointer" title="Click to mark available">
                                                Sold Out
                                            </button>
                                        @else
                                            <button type="submit" class="badge bg-emerald-100 text-emerald-800 rounded-pill px-2.5 py-1 text-xs border-0 cursor-pointer" title="Click to mark sold out">
                                                Available
                                            </button>
                                        @endif
                                    </form>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <form method="POST" action="{{ route('canteen.products.destroy', $p->id) }}" onsubmit="return confirm('Delete this menu product?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-4 text-slate-500">
                                    No products found in this category.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($products->hasPages())
                <div class="p-3 border-top">
                    {{ $products->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Modal: Add Product -->
<div class="modal fade" id="ctAddProduct" tabindex="-1" aria-labelledby="ctAddProductTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="{{ route('canteen.products.store') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-bold text-slate-800" id="ctAddProductTitle">Add New Menu Product</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body space-y-3">
                    <div class="row">
                        <div class="col-md-7">
                            <label class="form-label font-semibold text-xs text-slate-600 uppercase">Product Name</label>
                            <input type="text" name="name" required class="form-control" placeholder="e.g. Masala Dosa, Orange Juice...">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label font-semibold text-xs text-slate-600 uppercase">Category</label>
                            <select name="category_id" required class="form-select">
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <label class="form-label font-semibold text-xs text-slate-600 uppercase">Selling Price (₹)</label>
                            <input type="number" step="0.5" name="selling_price" required class="form-control font-bold">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label font-semibold text-xs text-slate-600 uppercase">Cost Price (₹)</label>
                            <input type="number" step="0.5" name="cost_price" value="0.00" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label font-semibold text-xs text-slate-600 uppercase">Dietary Mark</label>
                            <select name="dietary_mark" class="form-select">
                                <option value="veg">Veg</option>
                                <option value="egg">Egg</option>
                                <option value="non-veg">Non-Veg</option>
                                <option value="na">N/A (Packaged / Non-food)</option>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <label class="form-label font-semibold text-xs text-slate-600 uppercase">Barcode (EAN/UPC)</label>
                            <input type="text" name="barcode" class="form-control font-mono" placeholder="Scan or enter...">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label font-semibold text-xs text-slate-600 uppercase">Unit</label>
                            <input type="text" name="unit" value="pc" class="form-control" placeholder="pc, plate, glass, pkt...">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label font-semibold text-xs text-slate-600 uppercase">Tax Rate (%)</label>
                            <input type="number" step="0.5" name="tax_rate" value="5.0" class="form-control">
                        </div>
                    </div>

                    <div class="p-3 bg-slate-50 border rounded-lg">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="track_stock" value="1" id="trackStockCheck" checked>
                            <label class="form-check-label font-semibold text-sm text-slate-800" for="trackStockCheck">Track Inventory / Stock for this item</label>
                        </div>
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="text-xs text-slate-500 font-semibold uppercase">Initial Stock Quantity</label>
                                <input type="number" name="stock_quantity" value="50" class="form-control form-control-sm">
                            </div>
                            <div class="col-6">
                                <label class="text-xs text-slate-500 font-semibold uppercase">Low Stock Alert Level</label>
                                <input type="number" name="reorder_level" value="10" class="form-control form-control-sm">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-check mr-1"></i> Save Product</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Add Category -->
<div class="modal fade" id="ctAddCat" tabindex="-1" aria-labelledby="ctAddCatTitle" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('canteen.categories.store') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-bold text-slate-800" id="ctAddCatTitle">Create Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body space-y-3">
                    <div>
                        <label class="form-label font-semibold text-xs text-slate-600 uppercase">Category Name</label>
                        <input type="text" name="name" required class="form-control" placeholder="e.g. Desserts, Sandwiches...">
                    </div>
                    <div>
                        <label class="form-label font-semibold text-xs text-slate-600 uppercase">Display Color</label>
                        <input type="color" name="color" value="#ff8c00" class="form-control form-control-color w-100">
                    </div>
                    <div>
                        <label class="form-label font-semibold text-xs text-slate-600 uppercase">Sort Order</label>
                        <input type="number" name="sort_order" value="10" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Category</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

