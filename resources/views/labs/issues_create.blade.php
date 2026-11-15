@extends('layouts.app')

@section('content')
<div class="content-wrapper">
    <div class="content p-4">
        @include('labs._header', [
            'title' => 'Issue items',
            'subtitle' => 'Select equipment and consumables to issue out on a trackable return slip.',
            'hideSetupBtn' => true
        ])

        <!-- Lab Selector -->
        <div class="cr-panel mb-4">
            <div class="cr-panel-body py-3">
                <form method="GET" action="{{ route('labs.issues.create') }}" class="form-row align-items-center">
                    <div class="col-md-3">
                        <label class="font-weight-bold text-dark mb-0">Select Laboratory:</label>
                    </div>
                    <div class="col-md-7">
                        <select name="lab" class="form-control" onchange="this.form.submit()">
                            @foreach($labs as $l)
                                <option value="{{ $l->id }}" {{ $selectedLabId == $l->id ? 'selected' : '' }}>
                                    {{ $l->name }} ({{ $l->code }}) &middot; {{ $l->floor }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-solid w-100">Load Items</button>
                    </div>
                </form>
            </div>
        </div>

        @if($selectedLab)
            <form action="{{ route('labs.issues.store') }}" method="POST">
                @csrf
                <input type="hidden" name="lab_profile_id" value="{{ $selectedLab->id }}">

                <div class="row">
                    <!-- Available Items Column -->
                    <div class="col-lg-7 mb-4">
                        <div class="cr-panel h-100">
                            <div class="cr-panel-head">
                                <h6 class="cr-panel-title">
                                    <i class="fas fa-boxes text-primary mr-1"></i> Available Lab Items: {{ $selectedLab->name }}
                                </h6>
                            </div>

                            <div class="table-responsive">
                                <table class="table cr-table mb-0">
                                    <thead>
                                        <tr>
                                            <th style="width: 40px;">#</th>
                                            <th>Item</th>
                                            <th>Out now</th>
                                            <th>Can issue</th>
                                            <th style="width: 120px;">Issue Qty</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($items as $idx => $it)
                                            @php
                                                $canIssue = max(0, $it->qty - $it->out_now_qty);
                                            @endphp
                                            <tr>
                                                <td class="cr-num text-muted">{{ $idx + 1 }}</td>
                                                <td>
                                                    <b class="text-dark">{{ $it->name }}</b>
                                                    <small class="text-muted d-block">
                                                        {{ ucfirst($it->item_type) }}
                                                        @if($it->station_no) &middot; {{ $it->station_no }}@endif
                                                    </small>
                                                </td>
                                                <td>
                                                    @if($it->out_now_qty > 0)
                                                        <span class="badge badge-warning">{{ $it->out_now_qty }}</span>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <span class="cr-strong">{{ $canIssue }}</span>
                                                    <small class="text-muted">{{ $it->unit }}</small>
                                                </td>
                                                <td>
                                                    <input type="number" name="lines[{{ $it->id }}]" class="form-control form-control-sm" min="0" max="{{ $canIssue }}" placeholder="0" {{ $canIssue == 0 ? 'disabled' : '' }}>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="cr-empty">
                                                    No equipment or consumables registered in this lab yet.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Recipient & Due Date Column -->
                    <div class="col-lg-5 mb-4">
                        <div class="cr-panel h-100">
                            <div class="cr-panel-head">
                                <h6 class="cr-panel-title">
                                    <i class="fas fa-user-tag text-success mr-1"></i> Recipient & Due Date
                                </h6>
                            </div>

                            <div class="cr-panel-body">
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold d-block">Issue to:</label>
                                    <div class="d-flex gap-3">
                                        <div class="custom-control custom-radio custom-control-inline">
                                            <input type="radio" id="toStudent" name="to_type" value="student" class="custom-control-input" checked onclick="toggleRecipient('student')">
                                            <label class="custom-control-label" for="toStudent">Student</label>
                                        </div>
                                        <div class="custom-control custom-radio custom-control-inline">
                                            <input type="radio" id="toStaff" name="to_type" value="staff" class="custom-control-input" onclick="toggleRecipient('staff')">
                                            <label class="custom-control-label" for="toStaff">Staff / Teacher</label>
                                        </div>
                                        <div class="custom-control custom-radio custom-control-inline">
                                            <input type="radio" id="toSection" name="to_type" value="section" class="custom-control-input" onclick="toggleRecipient('section')">
                                            <label class="custom-control-label" for="toSection">Class</label>
                                        </div>
                                        <div class="custom-control custom-radio custom-control-inline">
                                            <input type="radio" id="toBatch" name="to_type" value="batch" class="custom-control-input" onclick="toggleRecipient('batch')">
                                            <label class="custom-control-label" for="toBatch">Batch</label>
                                        </div>
                                    </div>
                                </div>

                                <div id="secStudent" class="form-group mb-3">
                                    <label class="font-weight-bold">Select Student</label>
                                    <select name="student_id" class="form-control select2">
                                        <option value="">Pick student…</option>
                                        @foreach($students as $st)
                                            <option value="{{ $st->id }}">{{ $st->first_name }} {{ $st->last_name }} ({{ $st->admission_number }})</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div id="secStaff" class="form-group mb-3" style="display: none;">
                                    <label class="font-weight-bold">Select Staff Member</label>
                                    <select name="staff_id" class="form-control">
                                        <option value="">Pick staff…</option>
                                        @foreach($staffMembers as $sf)
                                            <option value="{{ $sf->id }}">{{ $sf->first_name }} {{ $sf->last_name }} &middot; {{ $sf->designation }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div id="secSection" class="form-group mb-3" style="display: none;">
                                    <label class="font-weight-bold">Select Class Section</label>
                                    <select name="section_id" class="form-control">
                                        <option value="">Pick class…</option>
                                        @foreach($sections as $sec)
                                            <option value="{{ $sec->id }}">{{ $sec->class->name ?? '' }} ({{ $sec->name }})</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div id="secBatch" class="form-group mb-3" style="display: none;">
                                    <label class="font-weight-bold">Select Batch</label>
                                    <select name="batch_id" class="form-control">
                                        <option value="">Pick batch…</option>
                                        @foreach($batches as $bt)
                                            <option value="{{ $bt->id }}">{{ $bt->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="form-group mb-3">
                                    <label class="font-weight-bold">Due Back Date <span class="text-danger">*</span></label>
                                    <input type="date" name="due_back_on" class="form-control" value="{{ date('Y-m-d') }}" required>
                                </div>

                                <div class="form-group mb-3">
                                    <label class="font-weight-bold">Link to Practical Session <small class="text-muted">(Optional)</small></label>
                                    <select name="lab_session_id" class="form-control">
                                        <option value="">None / Standalone Issue</option>
                                        @foreach($recentSessions as $rs)
                                            <option value="{{ $rs->id }}">{{ $rs->session_date->format('d M') }} &middot; {{ Str::limit($rs->experiment, 35) }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="form-group mb-4">
                                    <label class="font-weight-bold">Issue Notes</label>
                                    <input type="text" name="notes" class="form-control" placeholder="Purpose, project topic, condition remarks…">
                                </div>

                                <button type="submit" class="btn btn-solid w-100 py-2">
                                    <i class="fas fa-check mr-1"></i> Confirm & Issue Slip
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        @endif
    </div>
</div>

<script>
function toggleRecipient(type) {
    document.getElementById('secStudent').style.display = type === 'student' ? 'block' : 'none';
    document.getElementById('secStaff').style.display = type === 'staff' ? 'block' : 'none';
    document.getElementById('secSection').style.display = type === 'section' ? 'block' : 'none';
    document.getElementById('secBatch').style.display = type === 'batch' ? 'block' : 'none';
}
</script>
@endsection

