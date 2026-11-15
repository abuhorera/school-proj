@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/canteen.css') }}">

<div class="content-wrapper p-4">
    <div class="container-fluid">
        @include('canteen._header', ['title' => 'Canteen Stock & Inventory', 'subtitle' => 'Live stock tracking across central commissary and canteen outlets'])

        <!-- Top Action Bar -->
        <div class="card shadow-sm border-0 rounded-xl my-4">
            <div class="card-body p-3 flex items-center justify-between">
                <div>
                    <h5 class="font-bold text-slate-800 mb-0">Inventory Levels</h5>
                    <p class="text-xs text-slate-500 mb-0">Monitor tracked items, record daily waste/spoilage, and transfer between outlets.</p>
                </div>
                <div class="flex gap-2">
                    <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#ctWaste">
                        <i class="fas fa-trash-alt mr-1"></i> Log Waste / Spoilage
                    </button>
                    <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#ctTransfer">
                        <i class="fas fa-truck-moving mr-1"></i> Stock Transfer
                    </button>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Left: Current Stock Table -->
            <div class="col-lg-7 mb-4">
                <div class="card shadow-sm border-0 rounded-xl overflow-hidden">
                    <div class="card-header bg-white py-3 border-b">
                        <h6 class="font-bold text-slate-800 mb-0">Tracked Stock Items</h6>
                    </div>
                    <div class="table-responsive">
                        <table class="table tpl-table cr-table mb-0">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>Unit</th>
                                    <th class="text-end">Current Stock</th>
                                    <th class="text-end">Reorder Level</th>
                                    <th>Alert Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($products as $p)
                                    <tr>
                                        <td>
                                            <div class="font-bold text-slate-800 text-sm">{{ $p->name }}</div>
                                            <div class="text-xs text-slate-400 font-mono">{{ $p->barcode ?? 'No Barcode' }}</div>
                                        </td>
                                        <td>
                                            <span class="text-xs text-slate-600 font-semibold">{{ $p->unit ?? 'pc' }}</span>
                                        </td>
                                        <td class="text-end font-extrabold text-slate-900 text-base">
                                            {{ $p->stock_quantity }}
                                        </td>
                                        <td class="text-end text-xs text-slate-500">
                                            {{ $p->reorder_level }}
                                        </td>
                                        <td>
                                            @if($p->stock_quantity <= 0)
                                                <span class="badge bg-rose-100 text-rose-800 rounded-pill px-2.5 py-1 text-xs font-bold">OUT OF STOCK</span>
                                            @elseif($p->stock_quantity <= $p->reorder_level)
                                                <span class="badge bg-amber-100 text-amber-800 rounded-pill px-2.5 py-1 text-xs font-bold">LOW STOCK</span>
                                            @else
                                                <span class="badge bg-emerald-100 text-emerald-800 rounded-pill px-2.5 py-1 text-xs">Healthy</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-slate-500">
                                            No products currently have stock tracking enabled.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Right: Movements Log -->
            <div class="col-lg-5 mb-4">
                <div class="card shadow-sm border-0 rounded-xl overflow-hidden">
                    <div class="card-header bg-white py-3 border-b">
                        <h6 class="font-bold text-slate-800 mb-0">Recent Stock Movements</h6>
                    </div>
                    <div class="divide-y divide-slate-100 p-2">
                        @forelse($movements as $m)
                            <div class="p-2.5 text-sm flex items-center justify-between">
                                <div>
                                    <div class="font-semibold text-slate-800">{{ $m->product ? $m->product->name : 'Item' }}</div>
                                    <div class="text-xs text-slate-500">{{ $m->reason ?? 'Movement' }} · {{ $m->created_at->format('d M, h:i A') }}</div>
                                </div>
                                <div class="text-end">
                                    <span class="font-bold {{ $m->quantity < 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                        {{ $m->quantity > 0 ? '+' : '' }}{{ $m->quantity }}
                                    </span>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-4 text-slate-500 text-sm">
                                No stock adjustments recorded yet.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Log Waste -->
<div class="modal fade" id="ctWaste" tabindex="-1" aria-labelledby="ctWasteTitle" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('canteen.stock.waste') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-bold text-slate-800" id="ctWasteTitle">Log Waste / Spoilage</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body space-y-3">
                    <div>
                        <label class="form-label font-semibold text-xs text-slate-600 uppercase">Product</label>
                        <select name="product_id" required class="form-select">
                            @foreach($products as $p)
                                <option value="{{ $p->id }}">{{ $p->name }} (Available: {{ $p->stock_quantity }} {{ $p->unit }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <label class="form-label font-semibold text-xs text-slate-600 uppercase">Quantity</label>
                            <input type="number" name="quantity" value="1" min="1" required class="form-control font-bold">
                        </div>
                        <div class="col-6">
                            <label class="form-label font-semibold text-xs text-slate-600 uppercase">Outlet</label>
                            <select name="outlet_id" class="form-select">
                                @foreach($outlets as $ot)
                                    <option value="{{ $ot->id }}">{{ $ot->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="form-label font-semibold text-xs text-slate-600 uppercase">Reason for Waste</label>
                        <input type="text" name="reason" required class="form-control" placeholder="e.g. Expired, dropped, spilled, contaminated...">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger"><i class="fas fa-trash-alt mr-1"></i> Deduct from Stock</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Stock Transfer -->
<div class="modal fade" id="ctTransfer" tabindex="-1" aria-labelledby="ctTransferTitle" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('canteen.stock.transfer') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-bold text-slate-800" id="ctTransferTitle">Inter-Outlet Stock Transfer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body space-y-3">
                    <div>
                        <label class="form-label font-semibold text-xs text-slate-600 uppercase">Product</label>
                        <select name="product_id" required class="form-select">
                            @foreach($products as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <label class="form-label font-semibold text-xs text-slate-600 uppercase">From Outlet</label>
                            <select name="from_outlet_id" class="form-select">
                                @foreach($outlets as $ot)
                                    <option value="{{ $ot->id }}">{{ $ot->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label font-semibold text-xs text-slate-600 uppercase">To Outlet</label>
                            <select name="to_outlet_id" class="form-select">
                                @foreach($outlets as $ot)
                                    <option value="{{ $ot->id }}">{{ $ot->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="form-label font-semibold text-xs text-slate-600 uppercase">Transfer Quantity</label>
                        <input type="number" name="quantity" value="10" min="1" required class="form-control font-bold">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-truck-moving mr-1"></i> Transfer Stock</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

