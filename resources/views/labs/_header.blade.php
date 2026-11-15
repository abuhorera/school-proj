<link rel="stylesheet" href="{{ asset('css/labs.css') }}">

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-radius: 10px; font-weight: 500; margin-bottom: 20px;">
        <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: 10px; font-weight: 500; margin-bottom: 20px;">
        <i class="fas fa-exclamation-circle mr-2"></i> {{ session('error') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif

<div class="lb-head">
    <div class="lb-title">
        <h3>{{ $title ?? 'Lab Management' }}</h3>
        <p>{{ $subtitle ?? 'Science labs, computer rooms and specialist teaching spaces.' }}</p>
    </div>
    <div class="lb-head-actions">
        {{ $slot ?? '' }}
        @if(!isset($hideSetupBtn))
            <button type="button" class="btn btn-solid" data-toggle="modal" data-target="#lbSetup">
                <i class="fas fa-flask"></i> Set up a lab
            </button>
        @endif
    </div>
</div>

<div class="lb-tabs">
    <a href="{{ route('labs.index') }}" class="lb-tab {{ request()->routeIs('labs.index') || request()->routeIs('labs.show') || request()->routeIs('labs.edit') ? 'active' : '' }}">
        <i class="fas fa-th-list"></i> Lab List
    </a>
    <a href="{{ route('labs.batches') }}" class="lb-tab {{ request()->routeIs('labs.batches*') ? 'active' : '' }}">
        <i class="fas fa-users"></i> Batches
    </a>
    <a href="{{ route('labs.sessions') }}" class="lb-tab {{ request()->routeIs('labs.sessions*') ? 'active' : '' }}">
        <i class="fas fa-book-open"></i> Practical Register
    </a>
    <a href="{{ route('labs.issues') }}" class="lb-tab {{ request()->routeIs('labs.issues*') ? 'active' : '' }}">
        <i class="fas fa-clipboard-check"></i> Issue Desk
        @if(isset($totalOutIssues) && $totalOutIssues > 0)
            <span class="lb-tab-badge" style="background: #f59e0b;">{{ $totalOutIssues }}</span>
        @endif
    </a>
    <a href="{{ route('labs.incidents') }}" class="lb-tab {{ request()->routeIs('labs.incidents*') ? 'active' : '' }}">
        <i class="fas fa-shield-alt"></i> Incidents
        @if(isset($totalOpenIncidents) && $totalOpenIncidents > 0)
            <span class="lb-tab-badge">{{ $totalOpenIncidents }}</span>
        @endif
    </a>
    <a href="{{ route('labs.reports') }}" class="lb-tab {{ request()->routeIs('labs.reports*') ? 'active' : '' }}">
        <i class="fas fa-chart-bar"></i> Reports
    </a>
    <a href="{{ route('labs.guide') }}" class="lb-tab {{ request()->routeIs('labs.guide*') ? 'active' : '' }}">
        <i class="fas fa-compass"></i> Guide
    </a>
</div>

