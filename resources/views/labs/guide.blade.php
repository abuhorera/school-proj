@extends('layouts.app')

@section('content')
<div class="content-wrapper">
    <div class="content p-4">
        @include('labs._header', [
            'title' => 'Lab Management — Guide',
            'subtitle' => 'Operational procedures, safety compliance, inventory tracking and responsibilities.',
            'hideSetupBtn' => true
        ])

        <!-- Hero Section -->
        <div class="fx-hero">
            <h2 class="fx-hero-title">Every lab — who runs it, what is in it, how it is used.</h2>
            <p class="fx-hero-sub">
                A single control desk for science, computing, language and vocational practicals. Ensure safety compliance, track delicate apparatus, split class batches and log experiment curriculum.
            </p>

            <div class="d-flex flex-wrap gap-2 mt-3">
                <span class="badge badge-light px-3 py-2 font-weight-bold mr-2 text-dark" style="font-size: 13px;">
                    <i class="fas fa-flask text-primary mr-1"></i> {{ $labsCount }} labs in use
                </span>
                <span class="badge badge-light px-3 py-2 font-weight-bold mr-2 text-dark" style="font-size: 13px;">
                    <i class="fas fa-book-open text-success mr-1"></i> {{ $practicalsCount }} practicals logged
                </span>
                <span class="badge badge-light px-3 py-2 font-weight-bold mr-2 text-dark" style="font-size: 13px;">
                    <i class="fas fa-shield-alt text-danger mr-1"></i> {{ $openIncidentsCount }} open incidents
                </span>
                <span class="badge badge-light px-3 py-2 font-weight-bold text-dark" style="font-size: 13px;">
                    <i class="fas fa-hand-holding text-warning mr-1"></i> {{ $itemsOutCount }} items out now
                </span>
            </div>

            <!-- 4-Step Lifecycle Flowchart -->
            <div class="fx-flow">
                <div class="fx-flow-step">
                    <div class="fx-flow-num">1</div>
                    <div class="fx-flow-h">Lab Setup & Profiles</div>
                    <p class="fx-flow-p">Map physical campus rooms to designated specialist labs with benches, in-charges, and safety posters.</p>
                </div>
                <div class="fx-flow-step">
                    <div class="fx-flow-num">2</div>
                    <div class="fx-flow-h">Batch Division</div>
                    <p class="fx-flow-p">Evenly split class sections into practical batches (A, B, C) and allocate fixed stations and PCs.</p>
                </div>
                <div class="fx-flow-step">
                    <div class="fx-flow-num">3</div>
                    <div class="fx-flow-h">Issue Desk Control</div>
                    <p class="fx-flow-p">Issue high-value microscopes, glass apparatus and chemical kits on trackable return slips.</p>
                </div>
                <div class="fx-flow-step">
                    <div class="fx-flow-num">4</div>
                    <div class="fx-flow-h">Register & Incidents</div>
                    <p class="fx-flow-p">Log verified practical topics, student headcounts, and record any hazard or spill incident immediately.</p>
                </div>
            </div>
        </div>

        <!-- 12 Feature Capability Tiles -->
        <h5 class="font-weight-bold text-dark mb-3"><i class="fas fa-th mr-2 text-primary"></i> Complete Lab Management Capabilities</h5>
        <div class="row mb-4">
            @foreach([
                ['icon' => 'fa-flask', 'title' => 'Specialist Lab Setup', 'desc' => 'Configure Physics, Chemistry, Biology, Computer, ATL, Robotics and Language labs with custom codes and floor locations.'],
                ['icon' => 'fa-users', 'title' => 'Section Batch Splitting', 'desc' => '1-click automated student division into practical batches with custom station / PC numbering.'],
                ['icon' => 'fa-book-open', 'title' => 'Practical Register', 'desc' => 'Log experiment curriculum, verify syllabus coverage, and record student attendance counts.'],
                ['icon' => 'fa-hand-holding', 'title' => 'Issue Desk & Return Slips', 'desc' => 'Track apparatus issued to students or teachers with automated overdue alerts and partial returns.'],
                ['icon' => 'fa-shield-alt', 'title' => 'Safety & Incident Logging', 'desc' => 'Record chemical spills, fire, burns, cuts or near-misses with investigation resolution notes.'],
                ['icon' => 'fa-print', 'title' => 'Printable Safety Posters', 'desc' => 'Generate standard print-ready A4 lab safety guidelines with school branding.'],
                ['icon' => 'fa-tools', 'title' => 'Asset & Equipment Linking', 'desc' => 'Direct bidirectional integration with Campus Asset Management for serial tags and warranty.'],
                ['icon' => 'fa-vials', 'title' => 'Consumables & Store Stock', 'desc' => 'Maintain real-time glass slide, test tube, reagent and kit inventory balance in lab store.'],
                ['icon' => 'fa-chart-pie', 'title' => 'Lab Utilization Analytics', 'desc' => 'Track weekly lab hours, timetabled periods vs actual logged sessions, and student visit volume.'],
                ['icon' => 'fa-user-tie', 'title' => 'Teacher Practical Audit', 'desc' => 'Inspect practicals conducted by each science teacher across the academic session.'],
                ['icon' => 'fa-heart-broken', 'title' => 'Breakage & Loss Register', 'desc' => 'Audit equipment breakage, lost components, and raise instant maintenance repair tickets.'],
                ['icon' => 'fa-file-csv', 'title' => 'Instant CSV Export', 'desc' => 'Download complete practical logs and breakage audits for government compliance and board inspections.']
            ] as $feat)
                <div class="col-md-4 col-sm-6 mb-3">
                    <div class="card h-100 border shadow-none" style="border-radius: 12px;">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center mb-2">
                                <div class="mr-2 text-warning" style="font-size: 1.25rem;"><i class="fas {{ $feat['icon'] }}"></i></div>
                                <b class="text-dark">{{ $feat['title'] }}</b>
                            </div>
                            <small class="text-muted d-block" style="line-height: 1.4;">{{ $feat['desc'] }}</small>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Responsibility Matrix Table -->
        <div class="cr-panel">
            <div class="cr-panel-head">
                <h6 class="cr-panel-title">
                    <i class="fas fa-clipboard-list text-primary mr-1"></i> Operational Responsibilities Matrix
                </h6>
            </div>

            <div class="table-responsive">
                <table class="table cr-table mb-0">
                    <thead>
                        <tr>
                            <th>Task</th>
                            <th>School Admin</th>
                            <th>Lab In-charge / Assistant</th>
                            <th>Teachers</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><b>Set up & deactivate labs</b></td>
                            <td><span class="badge badge-success"><i class="fas fa-check"></i> Primary</span></td>
                            <td><span class="text-muted">Advisory</span></td>
                            <td><span class="text-muted">—</span></td>
                        </tr>
                        <tr>
                            <td><b>Divide class batches</b></td>
                            <td><span class="text-muted">Support</span></td>
                            <td><span class="badge badge-success"><i class="fas fa-check"></i> Primary</span></td>
                            <td><span class="badge badge-light border">Shared</span></td>
                        </tr>
                        <tr>
                            <td><b>Issue / receive apparatus</b></td>
                            <td><span class="text-muted">—</span></td>
                            <td><span class="badge badge-success"><i class="fas fa-check"></i> Primary</span></td>
                            <td><span class="text-muted">Recipient</span></td>
                        </tr>
                        <tr>
                            <td><b>Log completed practical</b></td>
                            <td><span class="text-muted">Audit</span></td>
                            <td><span class="badge badge-light border">Assists</span></td>
                            <td><span class="badge badge-success"><i class="fas fa-check"></i> Primary</span></td>
                        </tr>
                        <tr>
                            <td><b>Report lab incident</b></td>
                            <td><span class="badge badge-warning">Review</span></td>
                            <td><span class="badge badge-success"><i class="fas fa-check"></i> Immediate</span></td>
                            <td><span class="badge badge-success"><i class="fas fa-check"></i> Immediate</span></td>
                        </tr>
                        <tr>
                            <td><b>Close incident & investigation</b></td>
                            <td><span class="badge badge-success"><i class="fas fa-check"></i> Approver</span></td>
                            <td><span class="badge badge-light border">Resolution notes</span></td>
                            <td><span class="text-muted">—</span></td>
                        </tr>
                        <tr>
                            <td><b>Print safety posters</b></td>
                            <td><span class="badge badge-light border">Available</span></td>
                            <td><span class="badge badge-success"><i class="fas fa-check"></i> Required</span></td>
                            <td><span class="text-muted">—</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

