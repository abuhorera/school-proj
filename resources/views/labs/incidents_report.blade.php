@extends('layouts.app')

@section('content')
<div class="content-wrapper">
    <div class="content p-4">
        @include('labs._header', [
            'title' => 'Report a lab incident',
            'subtitle' => 'Log safety incidents, injuries, chemical spills or damaged apparatus for administrative review.',
            'hideSetupBtn' => true
        ])

        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="cr-panel">
                    <div class="cr-panel-head">
                        <h6 class="cr-panel-title">
                            <i class="fas fa-flag text-danger mr-1"></i> Incident Report Form
                        </h6>
                        <a href="{{ route('labs.incidents') }}" class="cr-btn">
                            <i class="fas fa-arrow-left"></i> Back to Incidents
                        </a>
                    </div>

                    <form action="{{ route('labs.incidents.store') }}" method="POST" class="cr-panel-body">
                        @csrf

                        <div class="form-row mb-3">
                            <div class="form-group col-md-6">
                                <label class="font-weight-bold">Lab <span class="text-danger">*</span></label>
                                <select name="lab_profile_id" class="form-control" required>
                                    <option value="">Pick the lab…</option>
                                    @foreach($labs as $l)
                                        <option value="{{ $l->id }}">{{ $l->name }} &middot; {{ $l->code }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-md-6">
                                <label class="font-weight-bold">When <span class="text-danger">*</span></label>
                                <input type="datetime-local" name="occurred_at" class="form-control" value="{{ date('Y-m-d\TH:i') }}" required>
                            </div>
                        </div>

                        <div class="form-row mb-3">
                            <div class="form-group col-md-6">
                                <label class="font-weight-bold">Severity <span class="text-danger">*</span></label>
                                <select name="severity" class="form-control" required>
                                    <option value="minor" selected>Minor (handled in lab / first aid)</option>
                                    <option value="moderate">Moderate (equipment damage / medical room visit)</option>
                                    <option value="serious">Serious (hospital visit / major damage / evacuation)</option>
                                </select>
                            </div>
                            <div class="form-group col-md-6">
                                <label class="font-weight-bold">Kind <span class="text-danger">*</span></label>
                                <select name="type" class="form-control" required>
                                    <option value="injury">Injury / cut / burn</option>
                                    <option value="spill">Chemical spill</option>
                                    <option value="fire">Fire / smoke</option>
                                    <option value="gas">Gas leak / fumes</option>
                                    <option value="electrical">Electrical shock / short</option>
                                    <option value="breakage">Breakage</option>
                                    <option value="near_miss">Near miss</option>
                                    <option value="other" selected>Other</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-weight-bold">In a few words <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" placeholder="e.g. Sparking from power strip at bench 2" required>
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-weight-bold">What happened</label>
                            <textarea name="description" class="form-control" rows="3" placeholder="Provide factual details of the incident sequence…"></textarea>
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-weight-bold">Who was involved</label>
                            <textarea name="people_involved" class="form-control" rows="2" placeholder="Names of students, teacher in-charge, lab assistant, witnesses…"></textarea>
                        </div>

                        <div class="form-group mb-4">
                            <label class="font-weight-bold">First aid / action already taken</label>
                            <textarea name="action_taken" class="form-control" rows="2" placeholder="First aid administered, mains switched off, area cleared, parent notified…"></textarea>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('labs.incidents') }}" class="btn btn-light mr-2">Cancel</a>
                            <button type="submit" class="btn btn-solid">
                                <i class="fas fa-check mr-1"></i> Log Incident
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

