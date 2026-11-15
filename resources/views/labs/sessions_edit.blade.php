@extends('layouts.app')

@section('content')
<div class="content-wrapper">
    <div class="content p-4">
        @include('labs._header', [
            'title' => 'Edit practical',
            'subtitle' => 'Update experiment log information, date, timing and attendance.',
            'hideSetupBtn' => true
        ])

        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="cr-panel">
                    <div class="cr-panel-head">
                        <h6 class="cr-panel-title">
                            <i class="fas fa-edit text-warning mr-1"></i> Edit Practical #{{ $session->id }}
                        </h6>
                        <a href="{{ route('labs.sessions') }}" class="cr-btn">
                            <i class="fas fa-arrow-left"></i> Back to Register
                        </a>
                    </div>

                    <form action="{{ route('labs.sessions.update', $session->id) }}" method="POST" class="cr-panel-body">
                        @csrf
                        @method('PUT')

                        <div class="form-row mb-3">
                            <div class="form-group col-md-6">
                                <label class="font-weight-bold">Lab <span class="text-danger">*</span></label>
                                <select name="lab_profile_id" class="form-control" required>
                                    @foreach($labs as $l)
                                        <option value="{{ $l->id }}" {{ $session->lab_id == $l->id ? 'selected' : '' }}>
                                            {{ $l->name }} ({{ $l->code }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-md-6">
                                <label class="font-weight-bold">Date <span class="text-danger">*</span></label>
                                <input type="date" name="session_date" class="form-control" value="{{ $session->session_date->format('Y-m-d') }}" required>
                            </div>
                        </div>

                        <div class="form-row mb-3">
                            <div class="form-group col-md-3">
                                <label class="font-weight-bold">From Time</label>
                                <input type="time" name="start_time" class="form-control" value="{{ $session->start_time }}">
                            </div>
                            <div class="form-group col-md-3">
                                <label class="font-weight-bold">To Time</label>
                                <input type="time" name="end_time" class="form-control" value="{{ $session->end_time }}">
                            </div>
                            <div class="form-group col-md-6">
                                <label class="font-weight-bold">Teacher In-charge</label>
                                <select name="staff_id" class="form-control">
                                    <option value="">Pick teacher…</option>
                                    @foreach($teachers as $t)
                                        <option value="{{ $t->id }}" {{ $session->staff_id == $t->id ? 'selected' : '' }}>
                                            {{ $t->first_name }} {{ $t->last_name }} &middot; {{ $t->designation }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="form-row mb-3">
                            <div class="form-group col-md-4">
                                <label class="font-weight-bold">Class Section</label>
                                <select name="section_id" class="form-control">
                                    <option value="">Pick class…</option>
                                    @foreach($sections as $sec)
                                        <option value="{{ $sec->id }}" {{ $session->section_id == $sec->id ? 'selected' : '' }}>
                                            {{ $sec->class->name ?? '' }} ({{ $sec->name }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-md-4">
                                <label class="font-weight-bold">Batch</label>
                                <select name="lab_batch_id" class="form-control">
                                    <option value="">All / Entire class</option>
                                    @foreach($batches as $b)
                                        <option value="{{ $b->id }}" {{ $session->lab_batch_id == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-md-4">
                                <label class="font-weight-bold">Subject</label>
                                <select name="subject_id" class="form-control">
                                    <option value="">Pick subject…</option>
                                    @foreach($subjects as $sub)
                                        <option value="{{ $sub->id }}" {{ $session->subject_id == $sub->id ? 'selected' : '' }}>{{ $sub->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-weight-bold">Experiment / Topic <span class="text-danger">*</span></label>
                            <input type="text" name="experiment" class="form-control" value="{{ old('experiment', $session->experiment) }}" required>
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-weight-bold">Students Present</label>
                            <input type="number" name="present_count" class="form-control" min="0" value="{{ old('present_count', $session->present_count) }}">
                        </div>

                        <div class="form-group mb-4">
                            <label class="font-weight-bold">Observations / Notes</label>
                            <textarea name="notes" class="form-control" rows="3">{{ old('notes', $session->notes) }}</textarea>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('labs.sessions') }}" class="btn btn-light mr-2">Cancel</a>
                            <button type="submit" class="btn btn-solid">
                                <i class="fas fa-save mr-1"></i> Update Practical
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

