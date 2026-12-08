@extends('layouts.app')

@section('title', 'Student Portal Requests')

@section('content')
<div class="space-y-6">
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between">
        <div>
            <h1 class="text-lg font-black text-slate-900">Student Portal Requests</h1>
            <p class="text-xs text-slate-500">Review student leave applications and profile update requests.</p>
        </div>
        <a href="{{ route('students.index') }}" class="px-3.5 py-2 rounded-xl bg-slate-800 text-white text-xs font-bold">Back to Students</a>
    </div>

    <!-- Leave Requests -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-100">
            <h2 class="font-bold text-slate-800 text-sm">Leave Applications</h2>
        </div>
        <div class="divide-y divide-slate-100 text-xs">
            @forelse($leaveRequests as $lr)
                <div class="p-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-slate-900">{{ $lr->student?->full_name ?? 'Student' }}</span>
                            <span class="font-mono text-[11px] text-slate-500">({{ $lr->student?->admission_number }})</span>
                            <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-bold text-[10px]">{{ $lr->leave_type }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $lr->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($lr->status === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') }}">{{ $lr->status }}</span>
                        </div>
                        <div class="text-[11px] text-slate-500">
                            {{ $lr->from_date->format('d M Y') }} – {{ $lr->to_date->format('d M Y') }} • {{ $lr->reason }}
                        </div>
                    </div>

                    @if($lr->status === 'pending')
                        <div class="flex items-center gap-2">
                            <form method="POST" action="{{ route('students.leave-requests.review', $lr->id) }}" class="flex items-center gap-2">
                                @csrf
                                <input type="text" name="review_remarks" placeholder="Optional note..." class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs">
                                <button type="submit" name="status" value="approved" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-lg">Approve</button>
                                <button type="submit" name="status" value="rejected" class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-lg">Reject</button>
                            </form>
                        </div>
                    @endif
                </div>
            @empty
                <div class="p-8 text-center text-slate-400">No leave applications found.</div>
            @endforelse
        </div>
    </div>

    <!-- Profile Update Requests -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-100">
            <h2 class="font-bold text-slate-800 text-sm">Profile Correction Requests</h2>
        </div>
        <div class="divide-y divide-slate-100 text-xs">
            @forelse($profileRequests as $pr)
                <div class="p-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-slate-900">{{ $pr->student?->full_name ?? 'Student' }}</span>
                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px] uppercase">{{ $pr->field_group }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $pr->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($pr->status === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') }}">{{ $pr->status }}</span>
                        </div>
                        <div class="text-[11px] text-slate-600">
                            Requested: <span class="font-mono">{{ json_encode($pr->requested_changes) }}</span> • Reason: {{ $pr->reason }}
                        </div>
                    </div>

                    @if($pr->status === 'pending')
                        <form method="POST" action="{{ route('students.profile-requests.review', $pr->id) }}" class="flex items-center gap-2">
                            @csrf
                            <input type="text" name="review_remarks" placeholder="Optional note..." class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs">
                            <button type="submit" name="status" value="approved" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-lg">Approve &amp; Apply</button>
                            <button type="submit" name="status" value="rejected" class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-lg">Reject</button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="p-8 text-center text-slate-400">No profile update requests found.</div>
            @endforelse
        </div>
    </div>

    <!-- Homework Submissions Review -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-100">
            <h2 class="font-bold text-slate-800 text-sm">Homework Submissions</h2>
        </div>
        <div class="divide-y divide-slate-100 text-xs">
            @forelse($homeworkSubmissions ?? [] as $sub)
                <div class="p-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-slate-900">{{ $sub->student?->full_name ?? 'Student' }}</span>
                            <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 font-bold text-[10px]">{{ $sub->homework?->subject?->name ?? 'Subject' }}</span>
                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-bold text-[10px] uppercase">{{ $sub->status }}</span>
                        </div>
                        <div class="text-[11px] text-slate-500">
                            {{ $sub->homework?->title ?? 'Homework' }} • File: <strong class="font-mono">{{ $sub->file_name }}</strong>
                            @if($sub->marks !== null) • Marks: <strong>{{ $sub->marks }}</strong> @endif
                        </div>
                    </div>
                    <form method="POST" action="{{ route('students.homework.grade', $sub->id) }}" class="flex flex-wrap items-center gap-2">
                        @csrf
                        <input type="number" step="0.5" name="marks" value="{{ $sub->marks }}" placeholder="Marks" class="w-20 px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs">
                        <input type="text" name="remarks" value="{{ $sub->remarks }}" placeholder="Teacher remarks..." class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs">
                        <select name="status" class="px-2 py-1.5 rounded-lg border border-slate-300 text-xs">
                            <option value="graded" {{ $sub->status === 'graded' ? 'selected' : '' }}>Graded</option>
                            <option value="checked" {{ $sub->status === 'checked' ? 'selected' : '' }}>Checked</option>
                            <option value="resubmit" {{ $sub->status === 'resubmit' ? 'selected' : '' }}>Resubmit</option>
                        </select>
                        <button type="submit" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-lg">Save Grade</button>
                    </form>
                </div>
            @empty
                <div class="p-8 text-center text-slate-400">No homework submissions yet.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
