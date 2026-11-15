@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/canteen.css') }}">

<div class="content-wrapper p-4">
    <div class="container-fluid">
        @include('canteen._header', ['title' => 'Campus Wallets', 'subtitle' => 'Smart cashless wallets for students and staff members'])

        <!-- Stats Bar -->
        <div class="cr-stats">
            <div class="cr-stat">
                <div class="cr-stat-val">{{ $stats['total_wallets'] }}</div>
                <div class="cr-stat-lbl">total wallets</div>
                <div class="cr-stat-sub">students & staff</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val">₹{{ number_format($stats['total_balance'], 2) }}</div>
                <div class="cr-stat-lbl">held in wallets</div>
                <div class="cr-stat-sub">campus liability balance</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val">{{ $stats['active_wallets'] }}</div>
                <div class="cr-stat-lbl">active wallets</div>
                <div class="cr-stat-sub">ready to tap & spend</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val" style="color: {{ $stats['frozen_wallets'] > 0 ? '#ef4444' : '#10b981' }};">{{ $stats['frozen_wallets'] }}</div>
                <div class="cr-stat-lbl">frozen wallets</div>
                <div class="cr-stat-sub">temporarily locked</div>
            </div>
        </div>

        <!-- Filter Toolbar -->
        <div class="card shadow-sm border-0 rounded-xl my-4">
            <div class="card-body p-3">
                <form method="GET" action="{{ route('canteen.wallets') }}" class="row g-2 align-items-center">
                    <div class="col-md-4">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0"><i class="fas fa-search text-muted"></i></span>
                            <input type="text" name="q" value="{{ request('q') }}" class="form-control border-start-0" placeholder="Search by name, wallet # or RFID...">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <select name="role" class="form-select">
                            <option value="">All Roles</option>
                            <option value="student" {{ request('role') == 'student' ? 'selected' : '' }}>Students</option>
                            <option value="staff" {{ request('role') == 'staff' ? 'selected' : '' }}>Staff</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="status" class="form-select">
                            <option value="">All Statuses</option>
                            <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                            <option value="frozen" {{ request('status') == 'frozen' ? 'selected' : '' }}>Frozen</option>
                            <option value="holder_left" {{ request('status') == 'holder_left' ? 'selected' : '' }}>Holder Left</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100"><i class="fas fa-filter mr-1"></i> Filter</button>
                    </div>
                    <div class="col-md-2 text-end">
                        <button type="button" class="btn btn-success w-100" data-bs-toggle="modal" data-bs-target="#ctOpen">
                            <i class="fas fa-plus-circle mr-1"></i> Open Wallet
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Wallets Table -->
        <div class="card shadow-sm border-0 rounded-xl">
            <div class="table-responsive">
                <table class="table tpl-table cr-table mb-0">
                    <thead>
                        <tr>
                            <th>Wallet #</th>
                            <th>Holder</th>
                            <th>Role</th>
                            <th>RFID / Card</th>
                            <th>Daily Limit</th>
                            <th>Status</th>
                            <th class="text-end">Balance</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($wallets as $w)
                            <tr>
                                <td>
                                    <a href="{{ route('canteen.wallets.show', $w->id) }}" class="font-bold text-indigo-600">
                                        {{ $w->wallet_number }}
                                    </a>
                                </td>
                                <td>
                                    <div class="flex items-center gap-2">
                                        <img src="{{ $w->holder_photo ?? 'https://ui-avatars.com/api/?name=' . urlencode($w->holder_name) }}" class="w-8 h-8 rounded-full border border-slate-200">
                                        <div>
                                            <div class="font-bold text-slate-800 text-sm">{{ $w->holder_name }}</div>
                                            <div class="text-xs text-slate-500">{{ $w->holder_subtitle }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge {{ $w->holder_type === 'staff' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800' }} rounded-pill px-2.5 py-1 text-xs">
                                        {{ ucfirst($w->holder_type) }}
                                    </span>
                                </td>
                                <td>
                                    <span class="font-mono text-xs bg-slate-100 text-slate-700 px-2 py-0.5 rounded border border-slate-200">
                                        <i class="fas fa-id-badge text-slate-400 mr-1"></i> {{ $w->card_uid ?? 'Unassigned' }}
                                    </span>
                                </td>
                                <td>
                                    @if($w->effective_daily_limit !== null)
                                        <span class="text-xs text-slate-700">₹{{ number_format($w->effective_daily_limit, 2) }} / day</span>
                                    @else
                                        <span class="text-xs text-slate-400">No limit</span>
                                    @endif
                                </td>
                                <td>
                                    @if($w->status === 'active')
                                        <span class="badge bg-emerald-100 text-emerald-800 rounded-pill px-2.5 py-1 text-xs">Active</span>
                                    @elseif($w->status === 'frozen')
                                        <span class="badge bg-rose-100 text-rose-800 rounded-pill px-2.5 py-1 text-xs" title="{{ $w->frozen_reason }}">Frozen</span>
                                    @elseif($w->status === 'holder_left')
                                        <span class="badge bg-amber-100 text-amber-800 rounded-pill px-2.5 py-1 text-xs">Holder Left</span>
                                    @else
                                        <span class="badge bg-slate-100 text-slate-800 rounded-pill px-2.5 py-1 text-xs">{{ ucfirst($w->status) }}</span>
                                    @endif
                                </td>
                                <td class="text-end ct-money">
                                    <div class="font-bold text-slate-900">₹{{ number_format($w->balance, 2) }}</div>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('canteen.wallets.show', $w->id) }}" class="btn btn-outline-secondary" title="View details">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        <form method="POST" action="{{ route('canteen.wallets.freeze', $w->id) }}" class="d-inline" onsubmit="return confirm('Change freeze status for this wallet?');">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-{{ $w->status === 'frozen' ? 'success' : 'danger' }}" title="{{ $w->status === 'frozen' ? 'Unfreeze' : 'Freeze' }}">
                                                <i class="fas fa-{{ $w->status === 'frozen' ? 'unlock' : 'lock' }}"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-4 text-slate-500">
                                    No campus wallets found matching your filter criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($wallets->hasPages())
                <div class="p-3 border-top">
                    {{ $wallets->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Modal: Open New Wallet -->
<div class="modal fade" id="ctOpen" tabindex="-1" aria-labelledby="ctOpenTitle" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('canteen.wallets.open') }}" id="ctOpenForm">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-bold text-slate-800" id="ctOpenTitle">Open Campus Wallet</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body space-y-3">
                    <div>
                        <label class="form-label font-semibold text-xs text-slate-600 uppercase">Account Type</label>
                        <select name="holder_type" id="holderTypeSelect" class="form-select" onchange="toggleHolderLists(this.value)">
                            <option value="student">Student</option>
                            <option value="staff">Staff Member</option>
                        </select>
                    </div>

                    <div id="studentSelectDiv">
                        <label class="form-label font-semibold text-xs text-slate-600 uppercase">Select Student</label>
                        <select name="holder_id" id="studentHolderSelect" class="form-select">
                            @foreach($students as $st)
                                <option value="{{ $st->id }}">{{ $st->full_name }} ({{ $st->admission_no }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div id="staffSelectDiv" style="display:none;">
                        <label class="form-label font-semibold text-xs text-slate-600 uppercase">Select Staff Member</label>
                        <select id="staffHolderSelect" class="form-select" disabled>
                            @foreach($staffMembers as $sm)
                                <option value="{{ $sm->id }}">{{ $sm->first_name }} {{ $sm->last_name }} ({{ $sm->designation ?? 'Staff' }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="form-label font-semibold text-xs text-slate-600 uppercase">RFID / NFC Card UID (optional)</label>
                        <input type="text" name="card_uid" class="form-control font-mono" placeholder="Scan or enter RFID card token...">
                    </div>

                    <div class="row">
                        <div class="col-6">
                            <label class="form-label font-semibold text-xs text-slate-600 uppercase">Opening Balance (₹)</label>
                            <input type="number" step="0.01" name="initial_balance" value="0.00" class="form-control font-bold">
                        </div>
                        <div class="col-6">
                            <label class="form-label font-semibold text-xs text-slate-600 uppercase">Daily Spend Limit (₹)</label>
                            <input type="number" step="0.01" name="daily_limit" value="200.00" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-check mr-1"></i> Open Wallet</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleHolderLists(val) {
    if (val === 'staff') {
        document.getElementById('studentSelectDiv').style.display = 'none';
        document.getElementById('studentHolderSelect').disabled = true;
        document.getElementById('staffSelectDiv').style.display = 'block';
        document.getElementById('staffHolderSelect').disabled = false;
        document.getElementById('staffHolderSelect').name = 'holder_id';
    } else {
        document.getElementById('staffSelectDiv').style.display = 'none';
        document.getElementById('staffHolderSelect').disabled = true;
        document.getElementById('studentSelectDiv').style.display = 'block';
        document.getElementById('studentHolderSelect').disabled = false;
        document.getElementById('studentHolderSelect').name = 'holder_id';
    }
}
</script>
@endsection

