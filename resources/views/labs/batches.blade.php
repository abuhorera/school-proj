@extends('layouts.app')

@section('content')
<div class="content-wrapper">
    <div class="content p-4">
        @include('labs._header', [
            'title' => 'Lab Batches',
            'subtitle' => 'Organise class sections into manageable practical batches with allocated stations and benches.',
            'hideSetupBtn' => true
        ])

        <!-- Lab & Class Selector Form -->
        <div class="cr-panel mb-4">
            <div class="cr-panel-body py-3">
                <form method="GET" action="{{ route('labs.batches') }}" class="form-row align-items-center">
                    <div class="col-md-5 my-1">
                        <label class="sr-only" for="fltLab">Lab</label>
                        <select name="lab" id="fltLab" class="form-control" onchange="this.form.submit()">
                            @foreach($labs as $l)
                                <option value="{{ $l->id }}" {{ $selectedLabId == $l->id ? 'selected' : '' }}>{{ $l->name }} &middot; {{ $l->code }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5 my-1">
                        <label class="sr-only" for="fltSection">Class / Section</label>
                        <select name="section" id="fltSection" class="form-control" onchange="this.form.submit()">
                            <option value="">Pick a class section…</option>
                            @foreach($sections as $sec)
                                <option value="{{ $sec->id }}" {{ $selectedSectionId == $sec->id ? 'selected' : '' }}>
                                    {{ $sec->class->name ?? '' }} ({{ $sec->name }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 my-1">
                        <button type="submit" class="btn btn-solid w-100">
                            <i class="fas fa-filter mr-1"></i> Filter
                        </button>
                    </div>
                </form>
            </div>
        </div>

        @if($selectedLab && $selectedSection)
            <!-- 4 KPI Stat Pills -->
            <div class="cr-stats">
                <div class="cr-stat">
                    <div class="cr-stat-val">{{ $studentsOnRoll }}</div>
                    <div class="cr-stat-lbl">students on the roll</div>
                </div>
                <div class="cr-stat">
                    <div class="cr-stat-val">{{ $stationsInLab }}</div>
                    <div class="cr-stat-lbl">stations in {{ $selectedLab->name }}</div>
                </div>
                <div class="cr-stat">
                    <div class="cr-stat-val">{{ $batchesCount }}</div>
                    <div class="cr-stat-lbl">batches configured</div>
                </div>
                <div class="cr-stat">
                    <div class="cr-stat-val">{{ $studentsInBatchCount }} / {{ $studentsOnRoll }}</div>
                    <div class="cr-stat-lbl">allocated to a batch</div>
                </div>
            </div>

            <!-- Auto-Split & Add Batch Strip -->
            <div class="card mb-4 border shadow-none" style="border-radius: 12px; background: #f8fafc;">
                <div class="card-body py-3">
                    <div class="row align-items-center">
                        <div class="col-lg-8 mb-2 mb-lg-0">
                            <form action="{{ route('labs.batches.split', $selectedLab->id) }}" method="POST" class="form-inline">
                                @csrf
                                <input type="hidden" name="section_id" value="{{ $selectedSection->id }}">
                                <span class="font-weight-bold text-dark mr-3"><i class="fas fa-magic text-warning mr-1"></i> Quick Split:</span>
                                <label class="mr-2 text-muted">Divide into</label>
                                <input type="number" name="count" class="form-control form-control-sm mr-2" style="width: 70px;" min="1" max="6" value="2" required>
                                <label class="mr-3 text-muted">batches</label>
                                <div class="custom-control custom-checkbox mr-3">
                                    <input type="checkbox" name="stations" value="1" class="custom-control-input" id="chkStations" checked>
                                    <label class="custom-control-label" for="chkStations">Auto-assign station numbers</label>
                                </div>
                                <button type="submit" class="btn btn-sm btn-solid">
                                    <i class="fas fa-bolt mr-1"></i> Split students
                                </button>
                            </form>
                        </div>
                        <div class="col-lg-4 text-lg-right">
                            <form action="{{ route('labs.batches.add', $selectedLab->id) }}" method="POST" class="d-inline">
                                @csrf
                                <input type="hidden" name="section_id" value="{{ $selectedSection->id }}">
                                <button type="submit" class="btn btn-sm btn-light border">
                                    <i class="fas fa-plus mr-1"></i> Add Batch
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Existing Batches Pills -->
            @if($batches->count() > 0)
                <div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
                    <span class="text-muted font-weight-bold mr-2">Configured Batches:</span>
                    @foreach($batches as $b)
                        @php $bCount = $students->filter(fn($s) => ($studentAssignments[$s->id]['batch_id'] ?? null) == $b->id)->count(); @endphp
                        <span class="badge badge-light border px-2 py-1 font-weight-bold mr-2" style="font-size: 13px;">
                            {{ $b->name }} ({{ $bCount }} students)
                            <form action="{{ route('labs.batches.destroy', $b->id) }}" method="POST" class="d-inline ml-1" onsubmit="return confirm('Delete this batch?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-link p-0 text-danger border-0" style="line-height: 1; font-size: 11px;">
                                    <i class="fas fa-times"></i>
                                </button>
                            </form>
                        </span>
                    @endforeach
                </div>
            @endif

            <!-- Student Assignments Table Form -->
            <form action="{{ route('labs.batches.save', $selectedLab->id) }}" method="POST">
                @csrf
                <input type="hidden" name="section_id" value="{{ $selectedSection->id }}">

                <div class="cr-panel">
                    <div class="cr-panel-head">
                        <h6 class="cr-panel-title">
                            <i class="fas fa-user-check text-primary mr-1"></i> Seat & Station Allocation: {{ $selectedSection->class->name ?? '' }} ({{ $selectedSection->name }})
                        </h6>
                        <button type="submit" class="btn btn-sm btn-solid">
                            <i class="fas fa-save mr-1"></i> Save Assignments
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table cr-table mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">#</th>
                                    <th style="width: 90px;">Roll</th>
                                    <th>Student</th>
                                    <th style="width: 250px;">Batch</th>
                                    <th style="width: 180px;">Bench / PC</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($students as $index => $stu)
                                    @php
                                        $currBatch = $studentAssignments[$stu->id]['batch_id'] ?? null;
                                        $currStation = $studentAssignments[$stu->id]['station_no'] ?? '';
                                    @endphp
                                    <tr>
                                        <td class="cr-num text-muted">{{ $index + 1 }}</td>
                                        <td><b class="text-dark">{{ $stu->roll_number ?? '—' }}</b></td>
                                        <td>
                                            <b>{{ $stu->first_name }} {{ $stu->last_name }}</b>
                                            <small class="text-muted d-block">{{ $stu->admission_number }}</small>
                                        </td>
                                        <td>
                                            <select name="seat[{{ $stu->id }}][batch]" class="form-control form-control-sm">
                                                <option value="">— Unassigned —</option>
                                                @foreach($batches as $b)
                                                    <option value="{{ $b->id }}" {{ $currBatch == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <input type="text" name="seat[{{ $stu->id }}][station]" class="form-control form-control-sm" value="{{ $currStation }}" placeholder="e.g. 1, Bench 2">
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="cr-empty">
                                            No active students enrolled in this section.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($students->count() > 0)
                        <div class="cr-panel-foot d-flex justify-content-between align-items-center">
                            <span class="text-muted small">Make sure to save changes after modifying batches or stations.</span>
                            <button type="submit" class="btn btn-sm btn-solid">
                                <i class="fas fa-save mr-1"></i> Save Assignments
                            </button>
                        </div>
                    @endif
                </div>
            </form>

        @else
            <div class="cr-panel">
                <div class="cr-panel-body text-center py-5">
                    <i class="fas fa-users-cog fa-3x text-muted mb-3 d-block"></i>
                    <h5 class="font-weight-bold text-dark">Select a Lab and Class Section</h5>
                    <p class="text-muted max-w-md mx-auto">
                        Choose which laboratory and class section roll you want to configure into practical batches.
                    </p>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

