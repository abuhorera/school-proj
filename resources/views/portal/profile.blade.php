@extends('layouts.app')

@section('title', 'Profile & Update Requests — Student Portal')

@section('content')
<div class="space-y-6">
    @include('portal._header', [
        'title' => 'My Profile & Account Security',
        'subtitle' => 'Review your official school profile or request a contact/address correction.',
        'routeName' => 'portal.profile',
        'user' => $user,
        'students' => $students,
        'selectedStudent' => $selectedStudent,
    ])

    @if(!$selectedStudent)
        <div class="bg-white p-8 rounded-2xl border border-slate-200 text-center text-xs text-slate-500">
            No linked student profile found.
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Official Record (Read-Only) -->
            <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-5 text-xs">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h2 class="font-bold text-slate-900 text-sm">Official Student Record</h2>
                    <a href="{{ route('portal.password.edit') }}" class="px-3 py-1.5 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded-lg">
                        <i class="fa-solid fa-key mr-1"></i>Change Password
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div><span class="text-slate-500 block">Full Name</span><strong class="text-slate-900">{{ $selectedStudent->full_name }}</strong></div>
                    <div><span class="text-slate-500 block">Admission Number</span><strong class="font-mono text-slate-900">{{ $selectedStudent->admission_number }}</strong></div>
                    <div><span class="text-slate-500 block">Class &amp; Section</span><strong class="text-slate-900">{{ $academic['class_name'] ?? '—' }} {{ !empty($academic['section_name']) ? '- ' . $academic['section_name'] : '' }}</strong></div>
                    <div><span class="text-slate-500 block">Roll Number</span><strong class="text-slate-900">{{ $selectedStudent->roll_number ?? '—' }}</strong></div>
                    <div><span class="text-slate-500 block">Date of Birth</span><strong class="text-slate-900">{{ $selectedStudent->dob ? $selectedStudent->dob->format('d M Y') : '—' }}</strong></div>
                    <div><span class="text-slate-500 block">Gender / Blood Group</span><strong class="text-slate-900">{{ $selectedStudent->gender ?? '—' }} • {{ $selectedStudent->blood_group ?? '—' }}</strong></div>
                    <div><span class="text-slate-500 block">Student Email</span><strong class="text-slate-900">{{ $selectedStudent->student_email ?? $user->email }}</strong></div>
                    <div><span class="text-slate-500 block">Student Phone</span><strong class="text-slate-900">{{ $selectedStudent->student_phone ?? '—' }}</strong></div>
                </div>

                @if($selectedStudent->guardian)
                    <div class="border-t border-slate-100 pt-4">
                        <h3 class="font-bold text-slate-800 mb-3">Parent / Guardian Details</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div><span class="text-slate-500 block">Father Name / Phone</span><strong class="text-slate-900">{{ $selectedStudent->guardian->father_name ?? '—' }} ({{ $selectedStudent->guardian->father_phone ?? '—' }})</strong></div>
                            <div><span class="text-slate-500 block">Mother Name / Phone</span><strong class="text-slate-900">{{ $selectedStudent->guardian->mother_name ?? '—' }} ({{ $selectedStudent->guardian->mother_phone ?? '—' }})</strong></div>
                            <div class="sm:col-span-2"><span class="text-slate-500 block">Address</span><strong class="text-slate-900">{{ $selectedStudent->guardian->address ?? $selectedStudent->current_address ?? '—' }}</strong></div>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Request Profile Update -->
            <div class="space-y-6">
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-4">
                    <h2 class="font-bold text-slate-900 text-sm">Request Information Update</h2>
                    <p class="text-[11px] text-slate-500">Official records require admin verification before changing.</p>

                    <form method="POST" action="{{ route('portal.profile.request-update') }}" class="space-y-3 text-xs">
                        @csrf
                        <input type="hidden" name="student_id" value="{{ $selectedStudent->id }}">

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Section to Update</label>
                            <select name="field_group" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                                <option value="contact">Phone / Email</option>
                                <option value="address">Home Address</option>
                                <option value="medical">Medical / Blood Group</option>
                                <option value="other">Other Detail</option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">New Phone (optional)</label>
                            <input type="text" name="requested_phone" value="{{ old('requested_phone') }}" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">New Email (optional)</label>
                            <input type="email" name="requested_email" value="{{ old('requested_email') }}" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">New Address / Details</label>
                            <textarea name="requested_address" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-300">{{ old('requested_address') }}</textarea>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Reason for Change</label>
                            <input type="text" name="reason" required placeholder="e.g. Changed residence / new parent phone" value="{{ old('reason') }}" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                        </div>

                        <button type="submit" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl transition">
                            Submit Request
                        </button>
                    </form>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                    <div class="p-4 border-b border-slate-100">
                        <h3 class="font-bold text-slate-800 text-sm">My Update Requests</h3>
                    </div>
                    <div class="divide-y divide-slate-100 text-xs">
                        @forelse($updateRequests as $req)
                            <div class="p-3.5 space-y-1">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold uppercase text-slate-800">{{ $req->field_group }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $req->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($req->status === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') }}">
                                        {{ $req->status }}
                                    </span>
                                </div>
                                <div class="text-[11px] text-slate-500">{{ $req->reason }}</div>
                            </div>
                        @empty
                            <div class="p-6 text-center text-slate-400">No update requests submitted yet.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
