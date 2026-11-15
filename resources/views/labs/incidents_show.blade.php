@extends('layouts.app')

@section('content')
<div class="content-wrapper">
    <div class="content p-4">
        @include('labs._header', [
            'title' => $incident->incident_no . ' · ' . Str::limit($incident->title, 40),
            'subtitle' => 'Incident dossier and resolution audit trail.',
            'hideSetupBtn' => true
        ])

        <div class="row">
            <div class="col-lg-8 mb-4">
                <div class="cr-panel h-100">
                    <div class="cr-panel-head">
                        <h6 class="cr-panel-title">
                            <i class="fas fa-file-medical-alt text-primary mr-1"></i> Incident Dossier: {{ $incident->incident_no }}
                        </h6>
                        <span class="badge badge-{{ $incident->status === 'open' ? 'danger' : 'success' }} px-3 py-1 font-weight-bold" style="font-size: 13px;">
                            {{ ucfirst($incident->status) }}
                        </span>
                    </div>

                    <div class="cr-panel-body">
                        <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
                            <div>
                                <h4 class="font-weight-bold text-dark mb-1">{{ $incident->title }}</h4>
                                <span class="badge {{ $incident->severity_badge_class }} mr-2">{{ ucfirst($incident->severity) }}</span>
                                <span class="badge badge-light border">{{ $incident->type_label }}</span>
                            </div>
                            <div class="text-right">
                                <b class="text-dark d-block">{{ $incident->occurred_at->format('d M Y') }}</b>
                                <small class="text-muted">{{ $incident->occurred_at->format('H:i A') }}</small>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="text-muted font-weight-bold text-uppercase small">Laboratory</label>
                            <p class="font-weight-bold text-dark mb-0">
                                @if($incident->lab)
                                    <a href="{{ route('labs.show', $incident->lab->id) }}">{{ $incident->lab->name }}</a>
                                    <span class="text-muted font-weight-normal">({{ $incident->lab->code }} &middot; {{ $incident->lab->floor }})</span>
                                @else
                                    Not specified
                                @endif
                            </p>
                        </div>

                        <div class="mb-4">
                            <label class="text-muted font-weight-bold text-uppercase small">Detailed Description</label>
                            <div class="p-3 bg-light rounded text-dark" style="line-height: 1.6;">
                                {{ $incident->description ?: 'No detailed narrative provided.' }}
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="text-muted font-weight-bold text-uppercase small">People Involved / Witnesses</label>
                            <p class="text-dark mb-0">{{ $incident->people_involved ?: 'None listed.' }}</p>
                        </div>

                        <div class="mb-0">
                            <label class="text-muted font-weight-bold text-uppercase small">First Aid / Immediate Action Taken</label>
                            <p class="text-dark mb-0">{{ $incident->action_taken ?: 'None listed.' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 mb-4">
                <div class="cr-panel h-100">
                    <div class="cr-panel-head">
                        <h6 class="cr-panel-title">
                            <i class="fas fa-tasks text-success mr-1"></i> Status & Resolution
                        </h6>
                    </div>

                    <div class="cr-panel-body">
                        @if($incident->status === 'open')
                            <div class="alert alert-warning mb-3">
                                <i class="fas fa-exclamation-triangle mr-1"></i> This incident is currently <b>OPEN</b> and requires resolution review.
                            </div>

                            <form action="{{ route('labs.incidents.close', $incident->id) }}" method="POST">
                                @csrf
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold">Closing / Resolution Notes <span class="text-danger">*</span></label>
                                    <textarea name="closing_note" class="form-control" rows="4" placeholder="Detail corrective action, repairs conducted, replacement of items or safety briefing given…" required></textarea>
                                </div>
                                <button type="submit" class="btn btn-solid w-100 py-2">
                                    <i class="fas fa-check-double mr-1"></i> Mark as Closed
                                </button>
                            </form>
                        @else
                            <div class="alert alert-success mb-3">
                                <i class="fas fa-check-circle mr-1"></i> This incident was marked as <b>CLOSED</b> on {{ $incident->closed_at ? $incident->closed_at->format('d M Y, H:i') : '' }}.
                            </div>

                            @if($incident->closing_note)
                                <label class="text-muted font-weight-bold text-uppercase small">Resolution Notes</label>
                                <div class="p-3 bg-light rounded text-dark mb-3">
                                    {{ $incident->closing_note }}
                                </div>
                            @endif
                        @endif

                        <hr>
                        <a href="{{ route('labs.incidents') }}" class="btn btn-light btn-block">
                            <i class="fas fa-arrow-left mr-1"></i> Back to Incident Log
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

