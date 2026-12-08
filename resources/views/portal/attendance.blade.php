@extends('layouts.app')

@section('title', 'Attendance & Leave — Student Portal')

@section('content')
<div class="space-y-6">
    @include('portal._header', [
        'title' => 'Attendance & Leave Requests',
        'subtitle' => 'Track daily attendance and submit leave applications online.',
        'routeName' => 'portal.attendance',
        'user' => $user,
        'students' => $students,
        'selectedStudent' => $selectedStudent,
    ])

    @if(!$selectedStudent)
        <div class="bg-white p-8 rounded-2xl border border-slate-200 text-center text-xs text-slate-500">
            No linked student profile found.
        </div>
    @else
        <!-- KPI Row -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
            <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
                <div class="text-[11px] font-bold uppercase text-slate-500">Overall Rate</div>
                <div class="text-2xl font-black text-emerald-600 mt-1">{{ $summary['percentage'] !== null ? $summary['percentage'] . '%' : '—' }}</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
                <div class="text-[11px] font-bold uppercase text-slate-500">Present Days</div>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ $summary['present_days'] ?? 0 }}</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
                <div class="text-[11px] font-bold uppercase text-slate-500">Absent Days</div>
                <div class="text-2xl font-black text-rose-600 mt-1">{{ $summary['absent_days'] ?? 0 }}</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
                <div class="text-[11px] font-bold uppercase text-slate-500">Total Marked</div>
                <div class="text-2xl font-black text-slate-700 mt-1">{{ $summary['total_days'] ?? 0 }}</div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Monthly Attendance Log -->
            <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-bold text-slate-800 text-sm">Monthly Attendance Register</h2>
                        <p class="text-[11px] text-slate-500">{{ \Carbon\Carbon::createFromFormat('Y-m', $month)->format('F Y') }}</p>
                    </div>
                    <form method="GET" action="{{ route('portal.attendance') }}" class="flex items-center space-x-2 text-xs">
                        <input type="hidden" name="student_id" value="{{ $selectedStudent->id }}">
                        <input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()" class="px-3 py-1.5 rounded-xl border border-slate-300 text-xs font-semibold">
                    </form>
                </div>

                @php
                    $calStart = \Carbon\Carbon::createFromFormat('Y-m', $month)->startOfMonth();
                    $calEnd = $calStart->copy()->endOfMonth();
                    $leadingBlanks = ($calStart->dayOfWeekIso - 1);
                    $statusByDay = $monthlyRecords->keyBy(fn ($r) => \Carbon\Carbon::parse($r->date)->day);
                @endphp
                <div class="p-4 border-b border-slate-100 bg-slate-50/50">
                    <div class="grid grid-cols-7 gap-1.5 text-center text-[10px] font-bold text-slate-500 mb-1.5">
                        <div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div><div>Sun</div>
                    </div>
                    <div class="grid grid-cols-7 gap-1.5 text-center text-[11px]">
                        @for($b = 0; $b < $leadingBlanks; $b++)
                            <div class="p-2 rounded-lg bg-transparent"></div>
                        @endfor
                        @for($d = 1; $d <= $calEnd->day; $d++)
                            @php
                                $rec = $statusByDay->get($d);
                                $cellClass = match($rec?->status) {
                                    'present' => 'bg-emerald-100 text-emerald-800 border-emerald-200 font-bold',
                                    'absent' => 'bg-rose-100 text-rose-800 border-rose-200 font-bold',
                                    'late' => 'bg-amber-100 text-amber-800 border-amber-200 font-bold',
                                    'excused', 'half_day' => 'bg-indigo-100 text-indigo-800 border-indigo-200 font-bold',
                                    default => 'bg-white text-slate-500 border-slate-200/70',
                                };
                            @endphp
                            <div class="p-2 rounded-lg border {{ $cellClass }}" title="{{ $rec?->status ? ucfirst($rec->status) : 'No record' }}">
                                {{ $d }}
                            </div>
                        @endfor
                    </div>
                </div>

                @if($monthlyRecords->isEmpty())
                    <div class="p-10 text-center text-slate-400 text-xs">
                        No attendance marked for this month yet.
                    </div>
                @else
                    <div class="divide-y divide-slate-100 text-xs">
                        @foreach($monthlyRecords as $row)
                            @php
                                $badge = match($row->status) {
                                    'present' => 'bg-emerald-100 text-emerald-700',
                                    'absent' => 'bg-rose-100 text-rose-700',
                                    'late' => 'bg-amber-100 text-amber-700',
                                    default => 'bg-slate-100 text-slate-700',
                                };
                            @endphp
                            <div class="p-3.5 flex items-center justify-between gap-3">
                                <div>
                                    <div class="font-bold text-slate-800">{{ \Carbon\Carbon::parse($row->date)->format('D, d M Y') }}</div>
                                    @if($row->remarks)
                                        <div class="text-[11px] text-slate-500">{{ $row->remarks }}</div>
                                    @endif
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $badge }}">{{ str_replace('_', ' ', $row->status) }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Apply for Leave -->
            <div class="space-y-6">
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-4">
                    <h2 class="font-bold text-slate-800 text-sm">Apply for Leave</h2>
                    <form method="POST" action="{{ route('portal.leave.store') }}" enctype="multipart/form-data" class="space-y-3 text-xs">
                        @csrf
                        <input type="hidden" name="student_id" value="{{ $selectedStudent->id }}">

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">From Date</label>
                                <input type="date" name="from_date" value="{{ old('from_date', now()->toDateString()) }}" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">To Date</label>
                                <input type="date" name="to_date" value="{{ old('to_date', now()->toDateString()) }}" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                            </div>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Leave Type</label>
                            <select name="leave_type" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                                @foreach(['Sick', 'Casual', 'Family', 'Emergency', 'Other'] as $type)
                                    <option value="{{ $type }}" {{ old('leave_type') === $type ? 'selected' : '' }}>{{ $type }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Reason</label>
                            <textarea name="reason" rows="3" required placeholder="Explain reason for leave..." class="w-full px-3 py-2 rounded-xl border border-slate-300">{{ old('reason') }}</textarea>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Supporting Document (optional)</label>
                            <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-[11px] text-slate-600">
                        </div>

                        <button type="submit" class="w-full py-2.5 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded-xl transition">
                            Submit Leave Request
                        </button>
                    </form>
                </div>

                <!-- Leave History -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                    <div class="p-4 border-b border-slate-100">
                        <h3 class="font-bold text-slate-800 text-sm">My Leave Applications</h3>
                    </div>
                    <div class="divide-y divide-slate-100 text-xs">
                        @forelse($leaveRequests as $lr)
                            @php
                                $lBadge = match($lr->status) {
                                    'approved' => 'bg-emerald-100 text-emerald-700',
                                    'rejected' => 'bg-rose-100 text-rose-700',
                                    default => 'bg-amber-100 text-amber-700',
                                };
                            @endphp
                            <div class="p-3.5 space-y-1">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-slate-800">{{ $lr->leave_type }} Leave</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $lBadge }}">{{ $lr->status }}</span>
                                </div>
                                <div class="text-[11px] text-slate-500">
                                    {{ $lr->from_date->format('d M') }} – {{ $lr->to_date->format('d M Y') }}
                                </div>
                                <div class="text-[11px] text-slate-600">{{ $lr->reason }}</div>
                                @if($lr->attachment_path)
                                    <div>
                                        <a href="{{ route('portal.leave.attachment', $lr->id) }}" class="text-[10px] font-bold text-purple-600 hover:underline">
                                            <i class="fa-solid fa-paperclip mr-1"></i>Download Attachment
                                        </a>
                                    </div>
                                @endif
                                @if($lr->review_remarks)
                                    <div class="text-[10px] text-indigo-700 bg-indigo-50 px-2 py-1 rounded">Admin Note: {{ $lr->review_remarks }}</div>
                                @endif
                            </div>
                        @empty
                            <div class="p-6 text-center text-slate-400">No leave requests submitted yet.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
