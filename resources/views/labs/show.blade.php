@extends('layouts.app')

@section('content')
<div class="content-wrapper">
    <div class="content p-4">
        @include('labs._header', [
            'title' => $lab->name,
            'subtitle' => ($lab->code ?? 'LAB') . ' · ' . ($lab->floor ?? 'Floor 1') . ' · ' . $lab->kind_label,
            'hideSetupBtn' => true
        ])

        <div class="cr-panel">
            <div class="cr-panel-head">
                <div class="lb-pills">
                    <a href="{{ route('labs.show', ['id' => $lab->id, 'tab' => 'overview']) }}" class="{{ $tab === 'overview' ? 'on' : '' }}">
                        <i class="fas fa-info-circle mr-1"></i> Overview
                    </a>
                    <a href="{{ route('labs.show', ['id' => $lab->id, 'tab' => 'equipment']) }}" class="{{ $tab === 'equipment' ? 'on' : '' }}">
                        <i class="fas fa-tools mr-1"></i> Equipment <span class="n">{{ $equipment->count() }}</span>
                    </a>
                    <a href="{{ route('labs.show', ['id' => $lab->id, 'tab' => 'sessions']) }}" class="{{ $tab === 'sessions' ? 'on' : '' }}">
                        <i class="fas fa-book-open mr-1"></i> Practicals <span class="n">{{ $sessions->count() }}</span>
                    </a>
                    <a href="{{ route('labs.show', ['id' => $lab->id, 'tab' => 'incidents']) }}" class="{{ $tab === 'incidents' ? 'on' : '' }}">
                        <i class="fas fa-shield-alt mr-1"></i> Incidents <span class="n">{{ $incidents->count() }}</span>
                    </a>
                </div>
                <div class="lb-head-actions">
                    <a href="{{ route('labs.edit', $lab->id) }}" class="cr-btn">
                        <i class="fas fa-edit"></i> Edit lab
                    </a>
                    <form action="{{ route('labs.toggle_active', $lab->id) }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="cr-btn {{ $lab->is_active ? 'is-danger' : 'is-primary' }}">
                            <i class="fas {{ $lab->is_active ? 'fa-power-off' : 'fa-check' }}"></i>
                            {{ $lab->is_active ? 'Switch off' : 'Switch on' }}
                        </button>
                    </form>
                </div>
            </div>

            <div class="cr-panel-body">
                @if($tab === 'overview')
                    <!-- 4 KPI Stats -->
                    <div class="cr-stats mb-4">
                        <div class="cr-stat">
                            <div class="cr-stat-val">{{ $practicalsThisMonth }}</div>
                            <div class="cr-stat-lbl">practicals this month</div>
                            @if($lastPracticalDate)
                                <small class="text-muted mt-1">Last on {{ $lastPracticalDate }}</small>
                            @endif
                        </div>
                        <div class="cr-stat">
                            <div class="cr-stat-val">{{ $studentVisitsThisMonth }}</div>
                            <div class="cr-stat-lbl">student visits this month</div>
                        </div>
                        <div class="cr-stat">
                            <div class="cr-stat-val">{{ $lab->stations_count }}</div>
                            <div class="cr-stat-lbl">stations / benches &middot; {{ $lab->seats_count }} seats</div>
                        </div>
                        <div class="cr-stat">
                            <div class="cr-stat-val" style="color: {{ $openIncidentsCount > 0 ? '#ef4444' : 'inherit' }};">{{ $openIncidentsCount }}</div>
                            <div class="cr-stat-lbl">open incidents</div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-lg-6 mb-4">
                            <div class="card h-100 shadow-none border" style="border-radius: 12px;">
                                <div class="card-header bg-white font-weight-bold d-flex justify-content-between align-items-center">
                                    <span><i class="fas fa-info-circle text-primary mr-1"></i> About this lab</span>
                                </div>
                                <div class="card-body">
                                    <table class="table table-borderless table-sm mb-0">
                                        <tr>
                                            <td class="text-muted" style="width: 140px;">Kind</td>
                                            <td class="font-weight-bold">{{ $lab->kind_label }}</td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">In-charge</td>
                                            <td>
                                                @if($lab->inchargeStaff)
                                                    <b>{{ $lab->inchargeStaff->first_name }} {{ $lab->inchargeStaff->last_name }}</b>
                                                    <small class="text-muted d-block">{{ $lab->inchargeStaff->designation }}</small>
                                                @else
                                                    <span class="text-muted font-italic">Not assigned</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Assistant</td>
                                            <td>
                                                @if($lab->assistantStaff)
                                                    <b>{{ $lab->assistantStaff->first_name }} {{ $lab->assistantStaff->last_name }}</b>
                                                @else
                                                    <span class="text-muted font-italic">Not assigned</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Subjects</td>
                                            <td>
                                                @if(count($subjectNames) > 0)
                                                    @foreach($subjectNames as $sn)
                                                        <span class="badge badge-light border mr-1">{{ $sn }}</span>
                                                    @endforeach
                                                @else
                                                    <span class="text-muted font-italic">All science subjects</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">Room</td>
                                            <td>
                                                @if($lab->room)
                                                    <b>{{ $lab->room->room_number }}</b> &middot; {{ $lab->room->name }}
                                                @else
                                                    <span class="text-muted font-italic">None</span>
                                                @endif
                                            </td>
                                        </tr>
                                        @if($lab->notes)
                                        <tr>
                                            <td class="text-muted">Notes</td>
                                            <td><small class="text-muted">{{ $lab->notes }}</small></td>
                                        </tr>
                                        @endif
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6 mb-4">
                            <div class="card h-100 shadow-none border" style="border-radius: 12px;">
                                <div class="card-header bg-white font-weight-bold d-flex justify-content-between align-items-center">
                                    <span><i class="fas fa-calendar-day text-success mr-1"></i> In this lab today</span>
                                    <a href="{{ route('labs.sessions.create', ['lab' => $lab->id]) }}" class="btn btn-xs btn-solid py-1 px-2" style="font-size: 11px;">
                                        <i class="fas fa-plus"></i> Log practical
                                    </a>
                                </div>
                                <div class="card-body">
                                    @if($todaySessions->count() > 0)
                                        <div class="list-group list-group-flush">
                                            @foreach($todaySessions as $ts)
                                                <div class="list-group-item px-0 py-2 border-bottom">
                                                    <div class="d-flex justify-content-between">
                                                        <b class="text-dark">{{ $ts->experiment }}</b>
                                                        <span class="badge badge-light">{{ $ts->start_time }}–{{ $ts->end_time }}</span>
                                                    </div>
                                                    <small class="text-muted d-block">
                                                        {{ $ts->section ? $ts->section->class->name . ' (' . $ts->section->name . ')' : '' }}
                                                        &middot; {{ $ts->teacher ? $ts->teacher->first_name . ' ' . $ts->teacher->last_name : '' }}
                                                        &middot; <b>{{ $ts->present_count }} present</b>
                                                    </small>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="text-muted mb-0 font-italic py-3 text-center">
                                            No practicals logged today. Use <b>Log practical</b> to record a session.
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Safety Rules Card -->
                    <div class="card shadow-none border" style="border-radius: 12px;">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h6 class="mb-0 font-weight-bold"><i class="fas fa-shield-alt text-warning mr-1"></i> Safety rules</h6>
                            <a href="{{ route('labs.rules', $lab->id) }}" target="_blank" class="cr-btn">
                                <i class="fas fa-print"></i> Print
                            </a>
                        </div>
                        <div class="card-body">
                            @if($lab->safety_rules)
                                <ul class="lb-rules">
                                    @foreach(explode("\n", $lab->safety_rules) as $rule)
                                        @if(trim($rule))
                                            <li>{{ trim($rule) }}</li>
                                        @endif
                                    @endforeach
                                </ul>
                            @else
                                <p class="text-muted font-italic mb-0">No specific safety rules entered. Edit the lab profile to add them.</p>
                            @endif
                        </div>
                    </div>

                @elseif($tab === 'equipment')
                    <!-- Add equipment forms -->
                    <div class="lb-add mb-4">
                        <form action="{{ route('labs.items.store', $lab->id) }}" method="POST">
                            @csrf
                            <h6><i class="fas fa-microscope text-primary mr-1"></i> Link Asset as Equipment</h6>
                            <div class="form-row">
                                <div class="col-md-7">
                                    <select class="form-control form-control-sm" name="asset_id" required>
                                        <option value="">Pick asset…</option>
                                        @foreach($availableAssets as $ast)
                                            <option value="{{ $ast->id }}">{{ $ast->name }} &middot; {{ $ast->asset_tag ?? 'AST' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <input type="text" class="form-control form-control-sm" name="station_no" placeholder="Bench / PC">
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-sm btn-solid w-100">Add</button>
                                </div>
                            </div>
                        </form>

                        <form action="{{ route('labs.items.store', $lab->id) }}" method="POST">
                            @csrf
                            <h6><i class="fas fa-vial text-info mr-1"></i> Add Consumable Stock</h6>
                            <div class="form-row">
                                <div class="col-md-7">
                                    <select class="form-control form-control-sm" name="inventory_item_id" required>
                                        <option value="">Pick consumable…</option>
                                        @foreach($availableInventory as $inv)
                                            <option value="{{ $inv->id }}">{{ $inv->name }} (Stock: {{ $inv->stock_quantity ?? 0 }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <input type="number" class="form-control form-control-sm" name="qty" placeholder="Qty" min="1" value="10">
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-sm btn-solid w-100">Add</button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Equipment Table -->
                    <div class="table-responsive">
                        <table class="table cr-table mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 40px;">#</th>
                                    <th>Item</th>
                                    <th>Type</th>
                                    <th>Bench / qty</th>
                                    <th>Condition / stock</th>
                                    <th>Out now</th>
                                    <th style="text-align: right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($equipment as $idx => $eq)
                                    <tr>
                                        <td class="cr-num text-muted">{{ $idx + 1 }}</td>
                                        <td>
                                            <b class="text-dark">{{ $eq->name }}</b>
                                            @if($eq->asset && $eq->asset->asset_tag)
                                                <small class="text-muted ml-1">{{ $eq->asset->asset_tag }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge badge-light border">{{ ucfirst($eq->item_type) }}</span>
                                        </td>
                                        <td>
                                            @if($eq->item_type === 'equipment')
                                                <span class="text-muted">{{ $eq->station_no ?: '—' }}</span>
                                            @else
                                                <span class="cr-strong">{{ $eq->qty }} {{ $eq->unit }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($eq->item_type === 'equipment')
                                                <span class="badge badge-success">{{ $eq->status }} &middot; {{ $eq->condition }}</span>
                                            @else
                                                <span class="text-muted">{{ $eq->stock_in_store }} {{ $eq->unit }} in store</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($eq->out_now_qty > 0)
                                                <span class="badge badge-warning">{{ $eq->out_now_qty }} out</span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="cr-acts">
                                            <form action="{{ route('labs.items.destroy', ['id' => $lab->id, 'itemId' => $eq->id]) }}" method="POST" class="d-inline" onsubmit="return confirm('Remove item from lab?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="cr-btn is-danger py-1 px-2" style="font-size: 11px;">
                                                    <i class="fas fa-trash"></i> Remove
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="cr-empty">
                                            <i class="fas fa-tools fa-2x mb-2 text-muted d-block"></i>
                                            No equipment or consumables added yet. Use the forms above to add items.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                @elseif($tab === 'sessions')
                    <!-- Practicals Table -->
                    <div class="table-responsive">
                        <table class="table cr-table mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 40px;">#</th>
                                    <th>Date</th>
                                    <th>Class / Batch</th>
                                    <th>Experiment / topic</th>
                                    <th>Teacher</th>
                                    <th>Present</th>
                                    <th style="text-align: right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($sessions as $idx => $s)
                                    <tr>
                                        <td class="cr-num text-muted">{{ $idx + 1 }}</td>
                                        <td>
                                            <b class="text-dark">{{ $s->session_date->format('d M Y') }}</b>
                                            @if($s->start_time)
                                                <small class="text-muted d-block">{{ $s->start_time }}–{{ $s->end_time }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            <b>{{ $s->section ? $s->section->class->name . ' (' . $s->section->name . ')' : $s->class_name }}</b>
                                            @if($s->batch)
                                                <small class="text-muted d-block">{{ $s->batch->name }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="cr-strong">{{ $s->experiment }}</span>
                                            @if($s->notes)
                                                <small class="text-muted d-block">{{ $s->notes }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            {{ $s->teacher ? $s->teacher->first_name . ' ' . $s->teacher->last_name : '—' }}
                                        </td>
                                        <td>
                                            <span class="badge badge-light border">{{ $s->present_count }}</span>
                                        </td>
                                        <td class="cr-acts">
                                            <a href="{{ route('labs.sessions.edit', $s->id) }}" class="cr-btn py-1 px-2" style="font-size: 11px;">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="cr-empty">
                                            No practical sessions recorded for this lab yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                @elseif($tab === 'incidents')
                    <!-- Incidents Table -->
                    <div class="table-responsive">
                        <table class="table cr-table mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 40px;">#</th>
                                    <th>Incident #</th>
                                    <th>What happened</th>
                                    <th>Severity</th>
                                    <th>When</th>
                                    <th>Status</th>
                                    <th style="text-align: right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($incidents as $idx => $inc)
                                    <tr>
                                        <td class="cr-num text-muted">{{ $idx + 1 }}</td>
                                        <td>
                                            <a href="{{ route('labs.incidents.show', $inc->id) }}" class="font-weight-bold text-dark">
                                                {{ $inc->incident_no }}
                                            </a>
                                        </td>
                                        <td>
                                            <b>{{ $inc->title }}</b>
                                            <small class="text-muted d-block">{{ $inc->type_label }}</small>
                                        </td>
                                        <td>
                                            <span class="badge {{ $inc->severity_badge_class }}">{{ ucfirst($inc->severity) }}</span>
                                        </td>
                                        <td>
                                            {{ $inc->occurred_at->format('d M Y, H:i') }}
                                        </td>
                                        <td>
                                            <span class="badge badge-{{ $inc->status === 'open' ? 'danger' : 'success' }}">{{ ucfirst($inc->status) }}</span>
                                        </td>
                                        <td class="cr-acts">
                                            <a href="{{ route('labs.incidents.show', $inc->id) }}" class="cr-btn py-1 px-2" style="font-size: 11px;">
                                                <i class="fas fa-eye"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="cr-empty">
                                            No incidents recorded for this lab.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

