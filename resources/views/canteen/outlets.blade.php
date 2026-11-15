@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/canteen.css') }}">

<div class="content-wrapper p-4">
    <div class="container-fluid">
        @include('canteen._header', ['title' => 'Canteens, Outlets & Cashiers', 'subtitle' => 'Physical dining halls, kiosks, and counter stations across campus'])

        <!-- Top Action Bar -->
        <div class="card shadow-sm border-0 rounded-xl my-4">
            <div class="card-body p-3 flex items-center justify-between">
                <div>
                    <h5 class="font-bold text-slate-800 mb-0">Campus Dining Locations</h5>
                    <p class="text-xs text-slate-500 mb-0">Configure counters, cash drawers, and cashier staff permissions.</p>
                </div>
                <button type="button" class="btn btn-solid btn-sm" data-bs-toggle="modal" data-bs-target="#ctOutlet">
                    <i class="fas fa-plus mr-1"></i> Add Outlet
                </button>
            </div>
        </div>

        <!-- Outlets Grid -->
        <div class="row">
            @foreach($outlets as $ot)
                <div class="col-lg-6 mb-4">
                    <div class="card shadow-sm border-0 rounded-xl overflow-hidden h-100">
                        <div class="card-header bg-white py-3 border-b flex items-center justify-between">
                            <div>
                                <h5 class="font-bold text-slate-900 mb-0">{{ $ot->name }}</h5>
                                <span class="font-mono text-xs text-slate-500 font-semibold">{{ $ot->code }} · {{ ucfirst($ot->type) }}</span>
                            </div>
                            <div>
                                @if($ot->operator === 'contractor')
                                    <span class="badge bg-amber-100 text-amber-800 rounded-pill px-2.5 py-1 text-xs">
                                        Contractor ({{ $ot->contractor_commission_pct }}% comm)
                                    </span>
                                @else
                                    <span class="badge bg-emerald-100 text-emerald-800 rounded-pill px-2.5 py-1 text-xs">
                                        School Operated
                                    </span>
                                @endif
                            </div>
                        </div>
                        <div class="card-body p-4">
                            @if($ot->operator === 'contractor')
                                <div class="p-2.5 bg-amber-50 border border-amber-200 rounded-lg text-xs text-amber-900 mb-3">
                                    <i class="fas fa-handshake mr-1"></i> Operated by <b>{{ $ot->contractor_name }}</b>. School retains {{ $ot->contractor_commission_pct }}% commission on net counter sales.
                                </div>
                            @endif

                            <h6 class="font-bold text-xs uppercase text-slate-500 tracking-wider mb-2">POS Counters</h6>
                            <div class="space-y-2 mb-4">
                                @forelse($ot->counters as $counter)
                                    <div class="p-2.5 bg-slate-50 rounded-lg border flex items-center justify-between text-sm">
                                        <div>
                                            <span class="font-bold text-slate-800">{{ $counter->name }}</span>
                                            <span class="text-xs text-slate-400 font-mono ml-1">({{ $counter->code }})</span>
                                            <div class="text-xs text-slate-500 mt-0.5">
                                                Cashier: {{ $counter->staff ? ($counter->staff->first_name . ' ' . $counter->staff->last_name) : 'Any authorized staff' }}
                                            </div>
                                        </div>
                                        <div>
                                            <a href="{{ route('canteen.pos', ['outlet_id' => $ot->id, 'counter_id' => $counter->id]) }}" target="_blank" class="btn btn-sm btn-outline-primary py-1 px-2 text-xs">
                                                <i class="fas fa-cash-register mr-1"></i> Open Register
                                            </a>
                                        </div>
                                    </div>
                                @empty
                                    <div class="text-xs text-slate-400 italic py-2">No counters configured for this outlet yet.</div>
                                @endforelse
                            </div>

                            <!-- Add Counter Form -->
                            <form method="POST" action="{{ route('canteen.counters.store', $ot->id) }}" class="p-3 bg-slate-50 border rounded-lg">
                                @csrf
                                <div class="text-xs font-bold text-slate-700 uppercase mb-2">Add Register Counter</div>
                                <div class="row g-2">
                                    <div class="col-5">
                                        <input type="text" name="name" required class="form-control form-control-sm" placeholder="Counter Name (e.g. Snack Bar)">
                                    </div>
                                    <div class="col-3">
                                        <input type="text" name="code" required class="form-control form-control-sm font-mono" placeholder="Code (e.g. C3)">
                                    </div>
                                    <div class="col-4">
                                        <button type="submit" class="btn btn-primary btn-sm w-100">Add Counter</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

<!-- Modal: Add Outlet -->
<div class="modal fade" id="ctOutlet" tabindex="-1" aria-labelledby="ctOutletTitle" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('canteen.outlets.store') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-bold text-slate-800" id="ctOutletTitle">Register Campus Outlet</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body space-y-3">
                    <div>
                        <label class="form-label font-semibold text-xs text-slate-600 uppercase">Outlet Name</label>
                        <input type="text" name="name" required class="form-control" placeholder="e.g. Senior Wing Canteen, Ice Cream Kiosk...">
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <label class="form-label font-semibold text-xs text-slate-600 uppercase">Outlet Code</label>
                            <input type="text" name="code" required class="form-control font-mono uppercase" placeholder="e.g. MAIN, KIOSK">
                        </div>
                        <div class="col-6">
                            <label class="form-label font-semibold text-xs text-slate-600 uppercase">Outlet Type</label>
                            <select name="type" class="form-select">
                                <option value="canteen">Canteen / Cafeteria</option>
                                <option value="kiosk">Kiosk / Booth</option>
                                <option value="tuckshop">Tuckshop / Store</option>
                                <option value="mess">Hostel Dining Mess</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="form-label font-semibold text-xs text-slate-600 uppercase">Operator</label>
                        <select name="operator" id="operatorSelect" class="form-select" onchange="toggleContractorFields(this.value)">
                            <option value="school">School Operated (Direct Revenue)</option>
                            <option value="contractor">Outsourced Contractor (Commission Model)</option>
                        </select>
                    </div>
                    <div id="contractorFields" style="display:none;" class="p-3 bg-slate-50 border rounded-lg space-y-2">
                        <div>
                            <label class="form-label font-semibold text-xs text-slate-600 uppercase">Contractor / Vendor Name</label>
                            <input type="text" name="contractor_name" class="form-control form-control-sm" placeholder="e.g. Fresh Catering Ltd.">
                        </div>
                        <div>
                            <label class="form-label font-semibold text-xs text-slate-600 uppercase">School Commission Percentage (%)</label>
                            <input type="number" step="0.1" name="contractor_commission_pct" value="10.0" class="form-control form-control-sm">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Outlet</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleContractorFields(val) {
    document.getElementById('contractorFields').style.display = (val === 'contractor') ? 'block' : 'none';
}
</script>
@endsection

