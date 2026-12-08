@extends('layouts.app')

@section('title', 'Course Certificates - Online Courses & LMS')

@section('content')
<link rel="stylesheet" href="{{ asset('css/courses.css') }}">

<div class="px-4 py-3 space-y-5">
    @include('courses._header', [
        'title' => 'Course Certificates Registry',
        'subtitle' => 'Approve pending completion awards, re-issue corrected names, revoke certificates, or print copies.',
        'activeTab' => 'certificates'
    ])

    @if(session('warning'))
        <div class="rounded-2xl bg-amber-50 border border-amber-200 px-5 py-3 text-xs text-amber-900 flex items-center gap-2.5">
            <i class="fa-solid fa-triangle-exclamation text-amber-600"></i>
            <span>{{ session('warning') }}</span>
        </div>
    @endif

    <!-- Status Pills & Search Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5">
            <a href="{{ route('courses.certificates', ['status' => 'all', 'q' => request('q')]) }}"
               class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $status === 'all' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-slate-50 border border-slate-200 text-slate-600 hover:bg-slate-100' }}">
                All Statuses
            </a>
            <a href="{{ route('courses.certificates', ['status' => 'issued', 'q' => request('q')]) }}"
               class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $status === 'issued' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-50 border border-slate-200 text-slate-600 hover:bg-slate-100' }}">
                Issued <span class="opacity-80 ml-1">{{ $totalIssued }}</span>
            </a>
            <a href="{{ route('courses.certificates', ['status' => 'pending', 'q' => request('q')]) }}"
               class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $status === 'pending' ? 'bg-amber-500 text-white shadow-xs' : 'bg-slate-50 border border-slate-200 text-slate-600 hover:bg-slate-100' }}">
                Pending Review <span class="opacity-80 ml-1">{{ $pendingCount }}</span>
            </a>
            <a href="{{ route('courses.certificates', ['status' => 'revoked', 'q' => request('q')]) }}"
               class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $status === 'revoked' ? 'bg-rose-600 text-white shadow-xs' : 'bg-slate-50 border border-slate-200 text-slate-600 hover:bg-slate-100' }}">
                Revoked <span class="opacity-80 ml-1">{{ $revokedCount }}</span>
            </a>
        </div>

        <form action="{{ route('courses.certificates') }}" method="GET" class="flex items-center gap-2">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="relative">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Search learner or cert no..."
                       class="text-xs py-2 pl-8 pr-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none w-56 sm:w-64">
                <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-2.5 text-slate-400 text-xs"></i>
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold cursor-pointer">
                Filter
            </button>
            @if(request()->filled('q') || $status !== 'all')
                <a href="{{ route('courses.certificates') }}" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold">Reset</a>
            @endif
        </form>
    </div>

    <!-- Bulk Certificate Control & Table -->
    <form action="{{ route('courses.certificates.action') }}" method="POST" id="ccBulk" class="space-y-3">
        @csrf
        <div class="bg-white px-5 py-3 rounded-2xl border border-slate-100 shadow-xs flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <button type="submit" name="action" value="approve"
                        class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition cursor-pointer inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-check"></i> Approve Selected
                </button>
                <button type="submit" name="action" value="reissue"
                        class="px-3.5 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-xs font-bold transition cursor-pointer inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-rotate-right"></i> Re-issue
                </button>
                <button type="submit" name="action" value="revoke"
                        onclick="return confirm('Revoke selected certificates?');"
                        class="px-3.5 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold transition cursor-pointer inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-ban"></i> Revoke
                </button>
            </div>
            <div class="text-xs font-semibold text-slate-500">
                Showing <strong class="text-slate-800">{{ $certificates->count() }}</strong> {{ Str::plural('certificate', $certificates->count()) }}
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                        <tr>
                            <th class="px-5 py-3 w-10"><input type="checkbox" id="selectAll" onclick="toggleAllCerts(this)"></th>
                            <th class="px-4 py-3">Certificate</th>
                            <th class="px-4 py-3">Learner</th>
                            <th class="px-4 py-3">Course</th>
                            <th class="px-4 py-3 text-center">Result</th>
                            <th class="px-4 py-3">Completed</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                        @forelse($certificates as $cert)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-5 py-3.5">
                                    <input type="checkbox" name="cert_ids[]" value="{{ $cert->id }}" class="cert-checkbox">
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-mono font-bold text-slate-900">{{ $cert->certificate_no }}</div>
                                    <span class="inline-block mt-0.5 px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-bold uppercase">
                                        {{ $cert->kind }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-bold text-slate-900">{{ $cert->learner_name }}</div>
                                    <div class="text-[11px] text-slate-400">
                                        @if($cert->student && $cert->student->schoolClass)
                                            Class {{ $cert->student->schoolClass->name }} ({{ $cert->student->section->name ?? 'A' }}) · {{ $cert->student->admission_no }}
                                        @elseif($cert->staff)
                                            Staff · {{ $cert->staff->designation ?? 'Teacher' }}
                                        @else
                                            Learner
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 font-bold text-slate-800">
                                    {{ $cert->course->title ?? 'Course' }}
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    @if($cert->score)
                                        <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 font-bold text-[11px]">{{ $cert->score }}%</span>
                                    @else
                                        <span class="text-slate-400">Completed</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-[11px] text-slate-500">
                                    {{ $cert->completed_at ? $cert->completed_at->format('d M Y') : '—' }}
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    @if($cert->status === 'issued')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-50 text-emerald-700 border border-emerald-200">Issued</span>
                                    @elseif($cert->status === 'revoked')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-rose-50 text-rose-700 border border-rose-200">Revoked</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-amber-50 text-amber-800 border border-amber-200">Pending</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <a href="{{ route('courses.certificates.print', $cert->id) }}" target="_blank"
                                       class="px-3 py-1.5 rounded-xl border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold transition inline-flex items-center gap-1.5">
                                        <i class="fa-solid fa-print"></i> Print
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-slate-400">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2.5 text-lg">
                                        <i class="fa-solid fa-award"></i>
                                    </div>
                                    <div class="font-bold text-slate-700 text-sm">No certificates found matching your criteria</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </form>
</div>

<script>
function toggleAllCerts(master) {
    document.querySelectorAll('.cert-checkbox').forEach(function(cb) { cb.checked = master.checked; });
}
</script>
@endsection
