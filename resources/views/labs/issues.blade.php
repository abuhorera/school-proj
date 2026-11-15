@extends('layouts.app')

@section('content')
<div class="content-wrapper">
    <div class="content p-4">
        @include('labs._header', [
            'title' => 'Issue Desk',
            'subtitle' => 'Track apparatus, glassware, microscopes and consumable kits issued to students, teachers and batches.',
            'hideSetupBtn' => true
        ])

        <!-- 4 KPI Stat Cards -->
        <div class="cr-stats">
            <div class="cr-stat">
                <div class="cr-stat-val">{{ $itemsOutNow }}</div>
                <div class="cr-stat-lbl">items out now on {{ $outSlipsCount }} slips</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val" style="color: {{ $overdueCount > 0 ? '#ef4444' : 'inherit' }};">{{ $overdueCount }}</div>
                <div class="cr-stat-lbl">overdue returns</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val">{{ $damaged30Days }}</div>
                <div class="cr-stat-lbl">damaged &middot; last 30 days</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val">{{ $lost30Days }}</div>
                <div class="cr-stat-lbl">lost &middot; last 30 days</div>
            </div>
        </div>

        <div class="cr-panel">
            <div class="cr-panel-head">
                <div class="lb-pills">
                    <a href="{{ route('labs.issues', ['tab' => 'out']) }}" class="{{ $tab === 'out' ? 'on' : '' }}">
                        <i class="fas fa-arrow-circle-right mr-1"></i> Out now
                    </a>
                    <a href="{{ route('labs.issues', ['tab' => 'overdue']) }}" class="{{ $tab === 'overdue' ? 'on' : '' }}">
                        <i class="fas fa-exclamation-triangle mr-1"></i> Overdue
                    </a>
                    <a href="{{ route('labs.issues', ['tab' => 'settled']) }}" class="{{ $tab === 'settled' ? 'on' : '' }}">
                        <i class="fas fa-check-circle mr-1"></i> Settled
                    </a>
                </div>
                <div class="lb-head-actions">
                    <a href="{{ route('labs.issues.create') }}" class="btn btn-solid">
                        <i class="fas fa-hand-holding mr-1"></i> Issue items
                    </a>
                </div>
            </div>

            <!-- Filter Toolbar -->
            <div class="p-3 border-bottom bg-light">
                <form method="GET" action="{{ route('labs.issues') }}" class="form-row align-items-center">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <div class="col-md-5 mb-2 mb-md-0">
                        <div class="cr-search mb-0 w-100">
                            <i class="fas fa-search"></i>
                            <input type="text" name="q" value="{{ $q }}" placeholder="Search slip (e.g. LI-MM771C) or item…">
                        </div>
                    </div>
                    <div class="col-md-5 mb-2 mb-md-0">
                        <select name="lab" class="form-control form-control-sm" onchange="this.form.submit()">
                            <option value="">All labs</option>
                            @foreach($labs as $l)
                                <option value="{{ $l->id }}" {{ $labFilter == $l->id ? 'selected' : '' }}>{{ $l->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-sm btn-solid w-100">Search</button>
                    </div>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table cr-table mb-0">
                    <thead>
                        <tr>
                            <th style="width: 40px;">#</th>
                            <th>Slip / Item</th>
                            <th>Issued to</th>
                            <th>Qty</th>
                            <th>Issued</th>
                            <th>Due back</th>
                            <th>Outcome</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($issues as $index => $issue)
                            <tr>
                                <td class="cr-num text-muted">{{ $issues->firstItem() + $index }}</td>
                                <td>
                                    <span class="badge badge-light border font-weight-bold">{{ $issue->slip_no }}</span>
                                    <b class="text-dark d-block mt-1">{{ $issue->labItem->name ?? 'Apparatus' }}</b>
                                    <small class="text-muted">{{ $issue->lab->name ?? '' }}</small>
                                </td>
                                <td>
                                    <b>{{ $issue->recipient_name }}</b>
                                    <span class="badge badge-secondary ml-1" style="font-size: 10px;">{{ ucfirst($issue->to_type) }}</span>
                                    @if($issue->notes)
                                        <small class="text-muted d-block">{{ $issue->notes }}</small>
                                    @endif
                                </td>
                                <td>
                                    <span class="cr-strong" style="font-size: 1.05rem;">{{ $issue->qty_issued }}</span>
                                    <small class="text-muted">{{ $issue->labItem->unit ?? 'pcs' }}</small>
                                </td>
                                <td>
                                    {{ $issue->issued_at->format('d M Y') }}
                                </td>
                                <td>
                                    <span class="{{ $issue->due_back_on->isPast() && $issue->status === 'out' ? 'text-danger font-weight-bold' : '' }}">
                                        {{ $issue->due_back_on->format('d M Y') }}
                                    </span>
                                </td>
                                <td>
                                    @if($issue->status === 'settled')
                                        <span class="badge badge-closed">Settled</span>
                                        <small class="text-muted d-block">
                                            Ret: {{ $issue->qty_returned }}
                                            @if($issue->qty_damaged > 0) &middot; <b class="text-danger">Dam: {{ $issue->qty_damaged }}</b>@endif
                                            @if($issue->qty_lost > 0) &middot; <b class="text-danger">Lost: {{ $issue->qty_lost }}</b>@endif
                                        </small>
                                    @elseif($issue->due_back_on->isPast())
                                        <span class="badge badge-overdue">Overdue</span>
                                    @else
                                        <span class="badge badge-out">Out now</span>
                                    @endif
                                </td>
                                <td class="cr-acts">
                                    @if($issue->status !== 'settled')
                                        <button type="button" class="cr-btn is-primary py-1 px-2" style="font-size: 11px;" data-toggle="modal" data-target="#rcvModal{{ $issue->id }}">
                                            <i class="fas fa-check"></i> Receive
                                        </button>
                                        <form action="{{ route('labs.issues.receive_all', $issue->slip_no) }}" method="POST" class="d-inline ml-1" onsubmit="return confirm('Mark all items on this slip as returned?');">
                                            @csrf
                                            <button type="submit" class="cr-btn py-1 px-2" style="font-size: 11px;" title="Receive all on slip">
                                                All
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-muted small"><i class="fas fa-check text-success"></i> Settled</span>
                                    @endif
                                </td>
                            </tr>

                            <!-- Receive Modal -->
                            @if($issue->status !== 'settled')
                            <div class="modal fade text-left" id="rcvModal{{ $issue->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered" role="document">
                                    <form action="{{ route('labs.issues.receive', $issue->id) }}" method="POST" class="modal-content">
                                        @csrf
                                        <div class="modal-header">
                                            <h6 class="modal-title font-weight-bold">
                                                <i class="fas fa-box-open text-primary mr-1"></i> Receive: {{ $issue->labItem->name ?? 'Apparatus' }} (Slip: {{ $issue->slip_no }})
                                            </h6>
                                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                                        </div>
                                        <div class="modal-body">
                                            <p class="text-muted small mb-3">Issued: <b>{{ $issue->qty_issued }} {{ $issue->labItem->unit ?? 'pcs' }}</b> to {{ $issue->recipient_name }}. Record the return condition:</p>

                                            <div class="form-row mb-2">
                                                <div class="col-6 mb-2">
                                                    <label class="small font-weight-bold">Returned (Good)</label>
                                                    <input type="number" name="returned" class="form-control form-control-sm" value="{{ $issue->qty_issued }}" min="0" max="{{ $issue->qty_issued }}">
                                                </div>
                                                <div class="col-6 mb-2">
                                                    <label class="small font-weight-bold">Consumed / Used up</label>
                                                    <input type="number" name="consumed" class="form-control form-control-sm" value="0" min="0" max="{{ $issue->qty_issued }}">
                                                </div>
                                                <div class="col-6 mb-2">
                                                    <label class="small font-weight-bold text-danger">Damaged / Broken</label>
                                                    <input type="number" name="damaged" class="form-control form-control-sm" value="0" min="0" max="{{ $issue->qty_issued }}">
                                                </div>
                                                <div class="col-6 mb-2">
                                                    <label class="small font-weight-bold text-danger">Lost / Missing</label>
                                                    <input type="number" name="lost" class="form-control form-control-sm" value="0" min="0" max="{{ $issue->qty_issued }}">
                                                </div>
                                            </div>

                                            <div class="form-group mb-2">
                                                <label class="small font-weight-bold">Condition Notes</label>
                                                <input type="text" name="note" class="form-control form-control-sm" placeholder="e.g. Lens scratched, bulb burnt out, or clean">
                                            </div>

                                            <div class="custom-control custom-checkbox mt-2">
                                                <input type="checkbox" name="raise_repair" value="1" class="custom-control-input" id="rrChk{{ $issue->id }}">
                                                <label class="custom-control-label small text-danger" for="rrChk{{ $issue->id }}">Raise asset maintenance repair ticket if damaged</label>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-sm btn-light" data-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-sm btn-solid">Save Return</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            @endif
                        @empty
                            <tr>
                                <td colspan="8" class="cr-empty">
                                    <i class="fas fa-clipboard-check fa-2x mb-2 text-muted d-block"></i>
                                    No issue desk slips found under this tab.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($issues->hasPages())
                <div class="cr-panel-foot">
                    {{ $issues->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

