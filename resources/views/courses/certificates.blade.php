@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', 'Course Certificates · Online Courses & LMS')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/courses.css') }}">
@endpush

@section('content')
<div class="content-wrapper">
    <div class="content">
        <div class="container-fluid pt-3">
            @include('courses._header', ['activeTab' => 'certificates'])

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                </div>
            @endif
            @if(session('warning'))
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle mr-2"></i>{{ session('warning') }}
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                </div>
            @endif

            <!-- Quick Filter Bar -->
            <form action="{{ route('courses.certificates') }}" method="GET" class="co-box py-3 mb-3">
                <div class="form-row align-items-center">
                    <div class="col-md-3 col-sm-6 mb-2">
                        <select name="status" class="form-control form-control-sm" onchange="this.form.submit()">
                            <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All statuses</option>
                            <option value="issued" {{ $status === 'issued' ? 'selected' : '' }}>Issued ({{ $totalIssued }})</option>
                            <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending review ({{ $pendingCount }})</option>
                            <option value="revoked" {{ $status === 'revoked' ? 'selected' : '' }}>Revoked ({{ $revokedCount }})</option>
                        </select>
                    </div>
                    <div class="col-md-4 col-sm-6 mb-2">
                        <input type="text" name="q" class="form-control form-control-sm" placeholder="Search learner name or certificate no..." value="{{ request('q') }}">
                    </div>
                    <div class="col-md-2 col-sm-6 mb-2">
                        <button type="submit" class="btn tpl-btn-primary btn-sm btn-block">Filter</button>
                    </div>
                </div>
            </form>

            <!-- Bulk Form for Certificates -->
            <form action="{{ route('courses.certificates.action') }}" method="POST" id="ccBulk">
                @csrf
                <div class="d-flex justify-content-between align-items-center mb-2 px-1">
                    <div class="d-flex align-items-center gap-2">
                        <button type="submit" name="action" value="approve" class="btn btn-sm btn-success">
                            <i class="fas fa-check mr-1"></i> Approve Selected
                        </button>
                        <button type="submit" name="action" value="reissue" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-redo mr-1"></i> Re-issue
                        </button>
                        <button type="submit" name="action" value="revoke" class="btn btn-sm btn-outline-danger" onclick="return confirm('Revoke selected certificates?');">
                            <i class="fas fa-ban mr-1"></i> Revoke
                        </button>
                    </div>
                    <div class="small text-muted">
                        Total <b>{{ $certificates->count() }}</b> certificates
                    </div>
                </div>

                <div class="cr-panel">
                    <div class="table-responsive">
                        <table class="table tpl-table cr-table">
                            <thead>
                                <tr>
                                    <th style="width: 40px;">
                                        <input type="checkbox" id="selectAll" onclick="toggleAllCerts(this)">
                                    </th>
                                    <th>Certificate</th>
                                    <th>Learner</th>
                                    <th>Course</th>
                                    <th>Result</th>
                                    <th>Completed</th>
                                    <th>Status</th>
                                    <th class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($certificates as $cert)
                                    <tr>
                                        <td>
                                            <input type="checkbox" name="cert_ids[]" value="{{ $cert->id }}" class="cert-checkbox">
                                        </td>
                                        <td>
                                            <div class="font-weight-bold text-dark">{{ $cert->certificate_no }}</div>
                                            <small class="badge badge-light border text-uppercase" style="font-size: 10px;">{{ $cert->kind }}</small>
                                        </td>
                                        <td>
                                            <div class="font-weight-bold">{{ $cert->learner_name }}</div>
                                            <small class="text-muted">
                                                @if($cert->student && $cert->student->schoolClass)
                                                    Class {{ $cert->student->schoolClass->name }} ({{ $cert->student->section->name ?? 'A' }}) · {{ $cert->student->admission_no }}
                                                @elseif($cert->staff)
                                                    Staff · {{ $cert->staff->designation ?? 'Teacher' }}
                                                @else
                                                    Learner
                                                @endif
                                            </small>
                                        </td>
                                        <td>
                                            <span class="font-weight-bold">{{ $cert->course->title ?? 'Course' }}</span>
                                        </td>
                                        <td>
                                            @if($cert->score)
                                                <span class="badge badge-light border font-weight-bold">{{ $cert->score }}%</span>
                                            @else
                                                <span class="text-muted">Completed</span>
                                            @endif
                                        </td>
                                        <td>
                                            <small class="text-muted">{{ $cert->completed_at ? $cert->completed_at->format('d M Y') : '—' }}</small>
                                        </td>
                                        <td>
                                            @if($cert->status === 'issued')
                                                <span class="badge badge-success">Issued</span>
                                            @elseif($cert->status === 'revoked')
                                                <span class="badge badge-danger">Revoked</span>
                                            @else
                                                <span class="badge badge-warning">Pending</span>
                                            @endif
                                        </td>
                                        <td class="text-right">
                                            <a href="{{ route('courses.certificates.print', $cert->id) }}" target="_blank" class="btn btn-xs btn-outline-primary" title="Print Certificate">
                                                <i class="fas fa-print mr-1"></i> Print
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-4 text-muted">
                                            <i class="fas fa-award fa-2x mb-2 text-muted"></i>
                                            <p class="mb-0">No certificates found matching your criteria.</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleAllCerts(master) {
    document.querySelectorAll('.cert-checkbox').forEach(cb => cb.checked = master.checked);
}
</script>
@endsection

