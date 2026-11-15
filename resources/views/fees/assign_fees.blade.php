@extends('layouts.app')
@section('flash_success_handled', '1')
@section('flash_handled', '1')

@section('title', 'Assign Fees to Students')

@push('styles')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
@endpush

@section('content')
<div class="w-full space-y-6">

    {{-- Flash Alerts --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center justify-content-between p-3 rounded-xl border-0 shadow-sm" role="alert" style="background: #ecfdf5; border-left: 5px solid #10b981 !important; color: #065f46;">
            <div class="d-flex align-items-center">
                <i class="fas fa-check-circle mr-2 text-success" style="font-size: 1.1rem;"></i>
                <strong>{{ session('success') }}</strong>
            </div>
            <button type="button" class="close p-3" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center justify-content-between p-3 rounded-xl border-0 shadow-sm" role="alert" style="background: #fef2f2; border-left: 5px solid #ef4444 !important; color: #991b1b;">
            <div class="d-flex align-items-center">
                <i class="fas fa-exclamation-triangle mr-2 text-danger" style="font-size: 1.1rem;"></i>
                <strong>{{ session('error') }}</strong>
            </div>
            <button type="button" class="close p-3" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200">
        <div>
            <div class="text-xs font-semibold text-purple-600 uppercase tracking-wider mb-1 flex items-center space-x-1.5">
                <i class="fa-solid fa-user-check"></i>
                <span>Fee Structure Allocation Matrix</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-800">Assign Fees to Students</h1>
            <p class="text-xs text-slate-500 mt-1">Select fee group, filter cohort by class, section or category, and bulk allocate fee structures to students.</p>
        </div>
        <div>
            <a href="{{ route('fees.groups') }}" class="bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs px-3.5 py-2 rounded-xl border border-slate-200 shadow-xs transition flex items-center space-x-1.5">
                <i class="fa-solid fa-layer-group text-emerald-600"></i>
                <span>Manage Fee Groups Master</span>
            </a>
        </div>
    </div>

    <!-- Step 1: Select Fee Group & Filter Cohort Form -->
    <form action="{{ route('fees.assign') }}" method="GET" id="cohortFilterForm">
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="font-bold text-sm text-slate-800 flex items-center space-x-2">
                    <span class="w-6 h-6 rounded-full bg-purple-100 text-purple-700 flex items-center justify-center text-xs font-bold">1</span>
                    <span>Select Fee Group &amp; Filter Cohort</span>
                </h3>
                <span class="text-xs text-slate-400">Filters will update student roster below</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 text-xs">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Fee Group to Allocate <span class="text-purple-600">*</span></label>
                    <select name="fee_group_id" id="fee_group_selector" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50 focus:ring-2 focus:ring-purple-500 font-semibold" onchange="this.form.submit()">
                        @foreach($feeGroups as $fg)
                            <option value="{{ $fg->id }}" {{ (string)request('fee_group_id', $selectedGroup?->id) === (string)$fg->id ? 'selected' : '' }}>
                                {{ $fg->name }}{{ $fg->session ? ' · ' . $fg->session->name : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Target Class</label>
                    <select name="class_id" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50 focus:ring-2 focus:ring-purple-500" onchange="this.form.submit()">
                        <option value="">All Classes (Whole School)</option>
                        @foreach($classes as $c)
                            <option value="{{ $c->id }}" {{ (string)request('class_id') === (string)$c->id ? 'selected' : '' }}>
                                {{ $c->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Section</label>
                    <select name="section" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50 focus:ring-2 focus:ring-purple-500" onchange="this.form.submit()">
                        <option value="">All Sections</option>
                        <option value="A" {{ request('section') === 'A' ? 'selected' : '' }}>Section A</option>
                        <option value="B" {{ request('section') === 'B' ? 'selected' : '' }}>Section B</option>
                        <option value="C" {{ request('section') === 'C' ? 'selected' : '' }}>Section C</option>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Gender / Category</label>
                    <select name="gender" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50 focus:ring-2 focus:ring-purple-500" onchange="this.form.submit()">
                        <option value="">All Students</option>
                        <option value="Male" {{ request('gender') === 'Male' ? 'selected' : '' }}>Boys Only</option>
                        <option value="Female" {{ request('gender') === 'Female' ? 'selected' : '' }}>Girls Only</option>
                    </select>
                </div>
            </div>

            @if($selectedGroup)
                <!-- Selected Fee Group Summary Card -->
                <div class="mt-3 p-3 bg-purple-50/70 border border-purple-200 rounded-xl flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs">
                    <div>
                        <div class="font-bold text-purple-900 text-sm flex items-center space-x-1.5">
                            <i class="fa-solid fa-layer-group text-purple-600"></i>
                            <span>Selected: {{ $selectedGroup->name }}</span>
                        </div>
                        <div class="text-slate-500 text-[11px] mt-0.5">
                            Contains {{ $selectedGroup->feeTypes->count() }} fee head(s):
                            @foreach($selectedGroup->feeTypes as $ft)
                                <span class="bg-white border border-purple-200 text-purple-800 font-semibold px-1.5 py-0.5 rounded text-[10px] ml-1">
                                    {{ $ft->name }}:
                                    @foreach($ft->feeMasters->sortBy(fn ($m) => $m->class_id ?? 0) as $m)
                                        {{ $m->class_id ? ($m->schoolClass->name ?? 'Class #' . $m->class_id) : 'all' }} ₹{{ number_format($m->amount, 0) }}@if(!$loop->last),@endif
                                    @endforeach
                                </span>
                            @endforeach
                        </div>
                    </div>
                    <div class="text-right">
                        @php [$minT, $maxT] = $selectedGroup->student_total_range; @endphp
                        <span class="text-slate-500 block text-[10px] uppercase font-bold">Per student</span>
                        <span class="font-mono font-black text-purple-700 text-base">₹{{ abs($maxT - $minT) < 0.01 ? number_format($maxT, 2) : number_format($minT, 0) . '–' . number_format($maxT, 0) }}</span>
                    </div>
                </div>
            @endif
        </div>
    </form>

    <!-- Step 2: Student Allocation Form & Table -->
    <form action="{{ route('fees.assign.store') }}" method="POST" id="assignFeesForm">
        @csrf
        <input type="hidden" name="fee_group_id" value="{{ $selectedGroup?->id }}">

        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div class="flex items-center space-x-2">
                    <span class="w-6 h-6 rounded-full bg-purple-100 text-purple-700 flex items-center justify-center text-xs font-bold">2</span>
                    <h3 class="font-bold text-sm text-slate-800">Eligible Students Roster ({{ $students->count() }})</h3>
                </div>
                <div class="flex items-center space-x-2 text-xs">
                    <button type="button" onclick="toggleSelectAll(true)" class="text-purple-600 font-bold hover:underline">Select All</button>
                    <span class="text-slate-300">|</span>
                    <button type="button" onclick="toggleSelectAll(false)" class="text-slate-500 font-bold hover:underline">Deselect All</button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-slate-600 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4" style="width: 40px;">
                                <input type="checkbox" id="selectAllCheckbox" checked class="rounded border-slate-300 text-purple-600 focus:ring-purple-500" onchange="toggleSelectAll(this.checked)">
                            </th>
                            <th class="py-3 px-4">Admission No</th>
                            <th class="py-3 px-4">Student Name</th>
                            <th class="py-3 px-4">Class &amp; Section</th>
                            <th class="py-3 px-4">Gender</th>
                            <th class="py-3 px-4">Current Allocated Heads</th>
                            <th class="py-3 px-4 text-center">Group Allocation Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($students as $st)
                            @php
                                $groupMasterIds = $selectedGroup ? $selectedGroup->feeTypes->pluck('feeMasters')->flatten()->pluck('id') : collect();
                                $alreadyAllocated = $st->feeAllocations->whereIn('fee_master_id', $groupMasterIds)->count() > 0;
                            @endphp
                            <tr class="hover:bg-slate-50 transition">
                                <td class="py-3 px-4">
                                    <input type="checkbox" name="student_ids[]" value="{{ $st->id }}" {{ $alreadyAllocated ? '' : 'checked' }} class="student-select-check rounded border-slate-300 text-purple-600 focus:ring-purple-500" onchange="updateSelectedCount()">
                                </td>
                                <td class="py-3 px-4 font-mono font-bold text-slate-800">{{ $st->admission_no }}</td>
                                <td class="py-3 px-4 font-bold text-slate-900">{{ $st->first_name }} {{ $st->last_name }}</td>
                                <td class="py-3 px-4 text-slate-600 font-medium">
                                    {{ $st->latestEnrollment->schoolClass->name ?? 'Class' }} - {{ $st->latestEnrollment->section->name ?? 'A' }}
                                </td>
                                <td class="py-3 px-4 text-slate-600">{{ $st->gender ?? 'Male' }}</td>
                                <td class="py-3 px-4 font-semibold text-slate-700">
                                    <span class="font-mono text-slate-800">{{ $st->feeAllocations->count() }} heads</span>
                                    <span class="text-slate-400 text-[10px]"> (₹{{ number_format($st->feeAllocations->sum('final_amount'), 2) }})</span>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if($alreadyAllocated)
                                        <span class="bg-blue-50 text-blue-700 font-bold px-2 py-0.5 rounded text-[10px] inline-flex items-center space-x-1">
                                            <i class="fa-solid fa-check text-[9px]"></i>
                                            <span>Already Allocated</span>
                                        </span>
                                    @else
                                        <span class="bg-emerald-50 text-emerald-700 font-bold px-2 py-0.5 rounded text-[10px] inline-flex items-center space-x-1">
                                            <i class="fa-solid fa-plus-circle text-[9px]"></i>
                                            <span>Ready to Allocate</span>
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-8 text-slate-400">
                                    <i class="fa-solid fa-users-slash text-2xl mb-1 text-slate-300 block"></i>
                                    No students found matching the selected cohort filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-4 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="text-xs text-slate-600 font-medium space-y-1">
                    <div><strong id="selectedStudentsCount" class="text-purple-700 font-bold font-mono">0</strong> student(s) selected. Each gets the price for their class; existing fees are not duplicated.</div>
                    <label class="flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" name="skip_past_due" value="1">
                        <span>Skip fees already past their due date (students joining mid-year)</span>
                    </label>
                </div>
                <button type="submit" class="bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs px-5 py-2.5 rounded-xl shadow-sm transition flex items-center justify-center space-x-1.5">
                    <i class="fa-solid fa-check-double"></i>
                    <span>Save &amp; Assign Fee Structure</span>
                </button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    function toggleSelectAll(checked) {
        var master = document.getElementById('selectAllCheckbox');
        if (master) master.checked = checked;
        document.querySelectorAll('.student-select-check').forEach(function(cb) {
            cb.checked = checked;
        });
        updateSelectedCount();
    }

    function updateSelectedCount() {
        var checked = document.querySelectorAll('.student-select-check:checked');
        var el = document.getElementById('selectedStudentsCount');
        if (el) el.innerText = checked.length;
    }

    document.addEventListener('DOMContentLoaded', function() {
        updateSelectedCount();
    });
</script>
@endpush
