@extends('layouts.app')

@section('content')
<div class="content-wrapper">
    <div class="content p-4">
        @include('labs._header', [
            'title' => 'Lab Management',
            'subtitle' => 'Science labs, computer rooms and specialist teaching spaces.'
        ])

        <!-- 4 KPI Stat Cards -->
        <div class="cr-stats">
            <div class="cr-stat">
                <div class="cr-stat-val">{{ $labsInUse }}</div>
                <div class="cr-stat-lbl">labs in use</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val">{{ $practicalsThisMonth }}</div>
                <div class="cr-stat-lbl">practicals this month</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val" style="color: {{ $openIncidents > 0 ? '#ef4444' : 'inherit' }};">{{ $openIncidents }}</div>
                <div class="cr-stat-lbl">open incidents</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val">{{ $labsUnused30Days }}</div>
                <div class="cr-stat-lbl">labs unused for 30 days</div>
            </div>
        </div>

        <!-- Main Panel -->
        <div class="cr-panel">
            <div class="cr-panel-head">
                <div class="lb-pills">
                    <a href="{{ route('labs.index') }}" class="{{ empty($kind) || $kind === 'all' ? 'on' : '' }}">
                        All labs <span class="n">{{ $labs->count() }}</span>
                    </a>
                    <a href="{{ route('labs.index', ['kind' => 'physics']) }}" class="{{ $kind === 'physics' ? 'on' : '' }}">
                        Physics
                    </a>
                    <a href="{{ route('labs.index', ['kind' => 'chemistry']) }}" class="{{ $kind === 'chemistry' ? 'on' : '' }}">
                        Chemistry
                    </a>
                    <a href="{{ route('labs.index', ['kind' => 'biology']) }}" class="{{ $kind === 'biology' ? 'on' : '' }}">
                        Biology
                    </a>
                    <a href="{{ route('labs.index', ['kind' => 'computer']) }}" class="{{ $kind === 'computer' ? 'on' : '' }}">
                        Computer
                    </a>
                </div>
                <div class="cr-toolbar mb-0">
                    <form method="GET" action="{{ route('labs.index') }}" class="cr-search mb-0">
                        @if($kind)<input type="hidden" name="kind" value="{{ $kind }}">@endif
                        <i class="fas fa-search"></i>
                        <input type="text" name="q" value="{{ $search }}" placeholder="Search lab or code…">
                    </form>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table cr-table mb-0">
                    <thead>
                        <tr>
                            <th style="width: 40px;">#</th>
                            <th>Lab</th>
                            <th>Kind</th>
                            <th>In-charge</th>
                            <th>Stations</th>
                            <th>Equipment</th>
                            <th>Practicals <small class="text-muted d-block">last 30 days</small></th>
                            <th>Incidents</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($labs as $index => $lab)
                            @php
                                $practicalsCount = $lab->sessions()->where('session_date', '>=', now()->subDays(30))->count();
                                $incidentsCount = $lab->incidents()->where('status', 'open')->count();
                                $itemsCount = $lab->items()->count();
                            @endphp
                            <tr>
                                <td class="cr-num text-muted">{{ $index + 1 }}</td>
                                <td>
                                    <div class="cr-room">
                                        <a href="{{ route('labs.show', $lab->id) }}" class="cr-room-code text-decoration-none">
                                            {{ $lab->name }}
                                        </a>
                                        <span class="cr-room-name d-block">
                                            {{ $lab->code }} &middot; {{ $lab->floor ?? 'Floor 1' }}
                                            @if(!$lab->is_active)
                                                <span class="badge badge-secondary ml-1">Off</span>
                                            @endif
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-light border">{{ $lab->kind_label }}</span>
                                </td>
                                <td>
                                    @if($lab->inchargeStaff)
                                        <span class="cr-strong">{{ $lab->inchargeStaff->first_name }} {{ $lab->inchargeStaff->last_name }}</span>
                                        <small class="text-muted d-block">{{ $lab->inchargeStaff->designation ?? 'Teacher' }}</small>
                                    @else
                                        <span class="text-muted font-italic">—</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="cr-strong">{{ $lab->stations_count }}</span>
                                    <small class="text-muted">benches / {{ $lab->seats_count }} seats</small>
                                </td>
                                <td>
                                    <span class="cr-strong">{{ $itemsCount }}</span>
                                    <small class="text-muted">items</small>
                                </td>
                                <td>
                                    @if($practicalsCount > 0)
                                        <span class="cr-strong" style="color: #166534;">{{ $practicalsCount }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if($incidentsCount > 0)
                                        <span class="badge badge-danger">{{ $incidentsCount }} open</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="cr-acts">
                                    <a href="{{ route('labs.show', $lab->id) }}" class="cr-btn" title="View details">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    <a href="{{ route('labs.edit', $lab->id) }}" class="cr-btn" title="Edit">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="{{ route('labs.rules', $lab->id) }}" class="cr-btn" target="_blank" title="Safety Rules">
                                        <i class="fas fa-print"></i> Rules
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="cr-empty">
                                    <i class="fas fa-flask fa-2x mb-2 text-muted d-block"></i>
                                    No labs found matching criteria. Click <b>Set up a lab</b> to register one.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="cr-panel-foot">
                <small class="cr-note is-muted">
                    <i class="fas fa-info-circle mr-1"></i> Rooms come from Classroom Management. A lab keeps its own session history even if the room is reallocated later.
                </small>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Set up a lab -->
<div class="modal fade" id="lbSetup" tabindex="-1" role="dialog" aria-labelledby="lbSetupTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form action="{{ route('labs.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold" id="lbSetupTitle">
                    <i class="fas fa-flask mr-1 text-warning"></i> Set up a lab
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="lbRoom" class="font-weight-bold">Room <span class="text-danger">*</span></label>
                    <select class="form-control" id="lbRoom" name="room_id" required>
                        <option value="">Pick the room…</option>
                        @foreach($rooms as $rm)
                            <option value="{{ $rm->id }}">{{ $rm->room_number }} · {{ $rm->name ?: 'Classroom' }} (Capacity: {{ $rm->capacity ?? 30 }})</option>
                        @endforeach
                    </select>
                    <small class="text-muted d-block mt-1">
                        Rooms come from Classroom Management.
                    </small>
                </div>
                <div class="form-group">
                    <label for="lbName" class="font-weight-bold">Lab name</label>
                    <input type="text" class="form-control" id="lbName" name="name" maxlength="100" placeholder="e.g. Chemistry Lab">
                    <small class="text-muted d-block mt-1">Leave blank to use the room's name.</small>
                </div>
                <div class="form-row">
                    <div class="form-group col-sm-6">
                        <label for="lbKind" class="font-weight-bold">Kind <span class="text-danger">*</span></label>
                        <select class="form-control" id="lbKind" name="lab_kind" required>
                            <option value="physics">Physics lab</option>
                            <option value="chemistry">Chemistry lab</option>
                            <option value="biology">Biology lab</option>
                            <option value="science">Science lab (combined)</option>
                            <option value="computer">Computer lab</option>
                            <option value="language">Language lab</option>
                            <option value="maths">Maths lab</option>
                            <option value="geography">Geography lab</option>
                            <option value="atl">Tinkering / robotics lab</option>
                            <option value="home_science">Home science lab</option>
                            <option value="other" selected>Other lab</option>
                        </select>
                    </div>
                    <div class="form-group col-sm-6">
                        <label for="lbIncharge" class="font-weight-bold">In-charge</label>
                        <select class="form-control" id="lbIncharge" name="incharge_staff_id">
                            <option value="">Not yet</option>
                            @foreach($staffMembers as $sm)
                                <option value="{{ $sm->id }}">{{ $sm->first_name }} {{ $sm->last_name }} &middot; {{ $sm->designation ?? 'Staff' }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-solid">
                    <i class="fas fa-check mr-1"></i> Set up
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

