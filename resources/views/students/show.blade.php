@extends('layouts.app')

@section('title', $student->full_name . ' - Student Profile')

@section('content')
<div class="space-y-6">

    <!-- Subnav -->
    @include('students.partials.subnav')

    <!-- Top Profile Summary Card -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div class="flex items-center space-x-5">
            <div class="relative group shrink-0">
                <div class="w-20 h-20 rounded-2xl overflow-hidden bg-gradient-to-tr from-blue-600 to-indigo-600 text-white font-black text-2xl flex items-center justify-center shadow-md shadow-blue-500/20">
                    @if($student->photo)
                        <img id="profile-student-photo" src="{{ asset($student->photo) }}" alt="{{ $student->full_name }}" class="w-full h-full object-cover cursor-pointer hover:opacity-95 transition" onclick="openPhotoModal('{{ asset($student->photo) }}', '{{ $student->full_name }}')">
                    @else
                        <span id="profile-student-initials">{{ substr($student->first_name, 0, 1) }}</span>
                    @endif
                </div>
                <button type="button" onclick="openQuickUploadModal('student', 'Student Photo')" class="absolute -bottom-1 -right-1 bg-white hover:bg-blue-50 text-blue-600 p-1.5 rounded-full shadow-md border border-slate-200 text-xs transition" title="Update Student Photo">
                    <i class="fa-solid fa-camera"></i>
                </button>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-2xl font-black text-slate-900 tracking-tight">{{ $student->full_name }}</h1>
                    <span class="bg-emerald-50 text-emerald-700 font-bold px-2.5 py-0.5 rounded-full text-[10px] uppercase border border-emerald-200">
                        {{ $student->status }}
                    </span>
                    @if($student->house)
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border" style="background-color: {{ $student->house->color }}15; color: {{ $student->house->color }}; border-color: {{ $student->house->color }}40;">
                        <i class="fa-solid fa-shield-halved text-[9px] mr-1"></i>{{ $student->house->name }}
                    </span>
                    @endif
                    @if($student->category)
                    <span class="bg-indigo-50 text-indigo-700 font-bold px-2.5 py-0.5 rounded-full text-[10px] border border-indigo-200">
                        {{ $student->category->name }}
                    </span>
                    @endif
                </div>
                <div class="text-xs text-slate-500 mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1">
                    <span><strong>Admission No:</strong> <span class="font-mono font-bold text-blue-600">{{ $student->admission_no }}</span></span>
                    <span><strong>Class:</strong> {{ $student->latestEnrollment->schoolClass->name ?? 'N/A' }} ({{ $student->latestEnrollment->section->name ?? 'A' }})</span>
                    <span><strong>Roll No:</strong> <span class="font-mono font-semibold text-slate-700">{{ $student->roll_no ?? '-' }}</span></span>
                    <span><strong>Gender:</strong> {{ $student->gender }}</span>
                    <span><strong>Admitted:</strong> {{ $student->admission_date ? date('d M Y', strtotime($student->admission_date)) : '—' }}</span>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('students.edit', $student->id) }}" class="inline-flex items-center space-x-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition shadow-xs">
                <i class="fa-solid fa-pen-to-square text-xs"></i>
                <span>Edit Profile</span>
            </a>
            <a href="{{ route('fees.collect', ['student_id' => $student->id]) }}" class="inline-flex items-center space-x-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition shadow-xs">
                <i class="fa-solid fa-receipt text-xs"></i>
                <span>Collect Fee</span>
            </a>
            <a href="{{ route('compliance.privacy.consents', $student->id) }}" class="inline-flex items-center space-x-1.5 bg-indigo-50 border border-indigo-200 hover:bg-indigo-100 text-indigo-700 text-xs font-bold px-3.5 py-2.5 rounded-xl transition shadow-xs">
                <i class="fa-solid fa-shield-halved text-xs"></i>
                <span>Privacy & Consents</span>
            </a>
            <a href="{{ route('students.privacy.export', $student->id) }}" class="inline-flex items-center space-x-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold px-3.5 py-2.5 rounded-xl transition shadow-xs">
                <i class="fa-solid fa-file-export text-xs"></i>
                <span>Export Data (JSON)</span>
            </a>
            <a href="{{ route('exams.marksheet', $student->id) }}" class="inline-flex items-center space-x-1.5 bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition shadow-xs">
                <i class="fa-solid fa-award text-xs"></i>
                <span>Marksheet</span>
            </a>
            <a href="{{ route('students.create') }}" class="inline-flex items-center space-x-1.5 bg-blue-50 border border-blue-200 hover:bg-blue-100 text-blue-700 text-xs font-bold px-3.5 py-2.5 rounded-xl transition shadow-xs">
                <i class="fa-solid fa-user-plus text-xs"></i>
                <span>Admit Sibling</span>
            </a>
        </div>
    </div>

    <!-- 4 Quick Metric Badges -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Attendance Rate</div>
            <div class="text-xl font-black text-slate-900 mt-1">{{ $attendancePercentage }}%</div>
            <div class="text-[10px] text-emerald-600 font-semibold mt-0.5">Active Academic Term</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Total Allocated Fees</div>
            <div class="text-xl font-black text-slate-900 mt-1">₹{{ number_format($totalFees, 0) }}</div>
            <div class="text-[10px] text-slate-400 mt-0.5">Session 2026-27</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Total Fees Paid</div>
            <div class="text-xl font-black text-emerald-600 mt-1">₹{{ number_format($paidFees, 0) }}</div>
            <div class="text-[10px] text-emerald-600 font-semibold mt-0.5">Verified receipts</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Outstanding Due</div>
            <div class="text-xl font-black {{ $dueFees > 0 ? 'text-rose-600' : 'text-slate-900' }} mt-1">₹{{ number_format($dueFees, 0) }}</div>
            <div class="text-[10px] {{ $dueFees > 0 ? 'text-rose-600' : 'text-emerald-600' }} font-semibold mt-0.5">
                {{ $dueFees > 0 ? 'Payment pending' : 'Zero balance cleared' }}
            </div>
        </div>
    </div>

    <!-- Main Profile Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Left Column: Personal, Identity & Guardian -->
        <div class="space-y-6">

            <!-- 1. Personal & Identity Particulars -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 flex items-center space-x-2 border-b border-slate-100 pb-2.5">
                    <i class="fa-solid fa-id-card text-blue-600"></i>
                    <span>Personal & Identity Particulars</span>
                </h3>
                <div class="grid grid-cols-2 gap-3 text-xs">
                    <div>
                        <span class="text-slate-400 block text-[10px] uppercase font-semibold">Date of Birth</span>
                        <span class="text-slate-800 font-bold">{{ $student->dob ? date('d M Y', strtotime($student->dob)) : '—' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[10px] uppercase font-semibold">Blood Group</span>
                        <span class="text-slate-800 font-bold">{{ $student->blood_group ?? '—' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[10px] uppercase font-semibold">National ID / Aadhaar</span>
                        <span class="text-slate-800 font-mono font-semibold">{{ $student->masked_national_id ?? $student->national_id_number ?? '—' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[10px] uppercase font-semibold">Religion</span>
                        <span class="text-slate-800 font-semibold">{{ $student->religion ?? '—' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[10px] uppercase font-semibold">Mother Tongue</span>
                        <span class="text-slate-800 font-semibold">{{ $student->mother_tongue ?? '—' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[10px] uppercase font-semibold">Nationality</span>
                        <span class="text-slate-800 font-semibold">{{ $student->nationality ?? 'Indian' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[10px] uppercase font-semibold">Place of Birth</span>
                        <span class="text-slate-800 font-semibold">{{ $student->place_of_birth ?? '—' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[10px] uppercase font-semibold">Student Contact</span>
                        <span class="text-slate-800 font-mono font-semibold">{{ $student->student_phone ?? '—' }}</span>
                    </div>
                    <div class="col-span-2">
                        <span class="text-slate-400 block text-[10px] uppercase font-semibold">Student Portal Login</span>
                        <div class="flex flex-wrap items-center justify-between gap-2 mt-1">
                            <div>
                                <span class="text-slate-800 font-semibold">{{ $student->portalUser?->email ?? $student->student_email ?? 'Not provisioned' }}</span>
                                @if($student->user_id)
                                    <span class="ml-1.5 px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[10px] font-bold">Active Login</span>
                                @endif
                            </div>
                            <form method="POST" action="{{ route('students.portal-account.provision', $student->id) }}">
                                @csrf
                                <button type="submit" class="px-2.5 py-1 bg-purple-600 hover:bg-purple-700 text-white rounded-lg text-[10px] font-bold transition">
                                    {{ $student->user_id ? 'Reset Portal Password' : 'Create Portal Login' }}
                                </button>
                            </form>
                        </div>
                    </div>
                    @if($student->previous_school_details)
                    <div class="col-span-2 pt-1 border-t border-slate-100">
                        <span class="text-slate-400 block text-[10px] uppercase font-semibold">Previous School & TC</span>
                        <span class="text-slate-700 leading-relaxed">{{ $student->previous_school_details }}</span>
                    </div>
                    @endif
                    @if($student->opening_due_balance > 0)
                    <div class="col-span-2">
                        <span class="text-slate-400 block text-[10px] uppercase font-semibold">Opening Due Balance</span>
                        <span class="text-rose-600 font-bold font-mono">₹{{ number_format($student->opening_due_balance, 2) }}</span>
                    </div>
                    @endif
                </div>
            </div>

            <!-- 2. Parents & Guardians -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 flex items-center space-x-2 border-b border-slate-100 pb-2.5">
                    <i class="fa-solid fa-users text-indigo-600"></i>
                    <span>Parents & Guardian Profile</span>
                </h3>
                @if($student->guardian)
                <div class="space-y-3.5 text-xs">
                    <!-- Father -->
                    <div class="p-3 bg-slate-50 rounded-xl space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-blue-600">Father</span>
                            @if($student->guardian->guardian_is === 'father')
                            <span class="bg-blue-100 text-blue-800 text-[9px] font-bold px-2 py-0.5 rounded-full">Primary Guardian</span>
                            @endif
                        </div>
                        <div class="flex items-start gap-3">
                            <div class="relative shrink-0">
                                @if($student->guardian->father_photo)
                                <img id="profile-father-photo" src="{{ asset($student->guardian->father_photo) }}" alt="Father Photo" class="w-12 h-12 rounded-xl object-cover border border-slate-200 shadow-xs cursor-pointer hover:opacity-90 transition" onclick="openPhotoModal('{{ asset($student->guardian->father_photo) }}', 'Father: {{ $student->guardian->father_name }}')">
                                @else
                                <div id="profile-father-placeholder" class="w-12 h-12 rounded-xl bg-blue-100 text-blue-600 font-bold flex items-center justify-center text-xs shadow-xs">
                                    <i class="fa-solid fa-user-tie text-base"></i>
                                </div>
                                @endif
                                <button type="button" onclick="openQuickUploadModal('father', 'Father Photo')" class="absolute -bottom-1 -right-1 bg-white hover:bg-slate-100 text-slate-700 p-1 rounded-full shadow-xs border border-slate-200 text-[9px]" title="Update Father Photo">
                                    <i class="fa-solid fa-camera"></i>
                                </button>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="font-bold text-slate-900 text-sm">{{ $student->guardian->father_name }} {{ $student->guardian->father_middle_name }}</div>
                                <div class="text-slate-600 font-mono">{{ $student->guardian->father_phone }}</div>
                                <div class="text-slate-500 text-[11px]">
                                    {{ $student->guardian->father_occupation ? 'Occupation: ' . $student->guardian->father_occupation : '' }}
                                    {{ $student->guardian->father_qualification ? ' • ' . $student->guardian->father_qualification : '' }}
                                </div>
                                @if($student->guardian->father_aadhaar)
                                <div class="text-[10px] text-slate-400 font-mono">Aadhaar: {{ $student->guardian->masked_father_aadhaar ?? $student->guardian->father_aadhaar }}</div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Mother -->
                    <div class="p-3 bg-slate-50 rounded-xl space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-rose-600">Mother</span>
                            @if($student->guardian->guardian_is === 'mother')
                            <span class="bg-rose-100 text-rose-800 text-[9px] font-bold px-2 py-0.5 rounded-full">Primary Guardian</span>
                            @endif
                        </div>
                        <div class="flex items-start gap-3">
                            <div class="relative shrink-0">
                                @if($student->guardian->mother_photo)
                                <img id="profile-mother-photo" src="{{ asset($student->guardian->mother_photo) }}" alt="Mother Photo" class="w-12 h-12 rounded-xl object-cover border border-slate-200 shadow-xs cursor-pointer hover:opacity-90 transition" onclick="openPhotoModal('{{ asset($student->guardian->mother_photo) }}', 'Mother: {{ $student->guardian->mother_name }}')">
                                @else
                                <div id="profile-mother-placeholder" class="w-12 h-12 rounded-xl bg-rose-100 text-rose-600 font-bold flex items-center justify-center text-xs shadow-xs">
                                    <i class="fa-solid fa-user-nurse text-base"></i>
                                </div>
                                @endif
                                <button type="button" onclick="openQuickUploadModal('mother', 'Mother Photo')" class="absolute -bottom-1 -right-1 bg-white hover:bg-slate-100 text-slate-700 p-1 rounded-full shadow-xs border border-slate-200 text-[9px]" title="Update Mother Photo">
                                    <i class="fa-solid fa-camera"></i>
                                </button>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="font-bold text-slate-900 text-sm">{{ $student->guardian->mother_name ?: '—' }} {{ $student->guardian->mother_middle_name }}</div>
                                <div class="text-slate-600 font-mono">{{ $student->guardian->mother_phone ?? '—' }}</div>
                                <div class="text-slate-500 text-[11px]">
                                    {{ $student->guardian->mother_occupation ? 'Occupation: ' . $student->guardian->mother_occupation : '' }}
                                    {{ $student->guardian->mother_qualification ? ' • ' . $student->guardian->mother_qualification : '' }}
                                </div>
                                @if($student->guardian->mother_aadhaar)
                                <div class="text-[10px] text-slate-400 font-mono">Aadhaar: {{ $student->guardian->masked_mother_aadhaar ?? $student->guardian->mother_aadhaar }}</div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Other Designated Guardian -->
                    @if($student->guardian->guardian_is === 'other' && $student->guardian->guardian_name)
                    <div class="p-3 bg-amber-50/60 rounded-xl space-y-1 border border-amber-200/60">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-amber-800">Designated Guardian</span>
                        <div class="font-bold text-slate-900 text-sm">{{ $student->guardian->guardian_name }} ({{ $student->guardian->guardian_relation }})</div>
                        <div class="text-slate-600 font-mono">{{ $student->guardian->guardian_phone }}</div>
                    </div>
                    @endif

                    <!-- Parent Portal Login Controls -->
                    <div class="p-3 bg-amber-50/50 rounded-xl border border-amber-200/70 space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="text-slate-500 block text-[10px] uppercase font-semibold">Parent Portal Login</span>
                                <span class="text-slate-800 font-semibold font-mono">
                                    {{ $student->guardian->parentAccount?->email ?? $student->guardian->parent_email ?? 'Not provisioned' }}
                                </span>
                                @if($student->guardian->parentAccount)
                                    @if($student->guardian->parentAccount->is_active === false)
                                        <span class="ml-1.5 px-2 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-bold">Suspended</span>
                                    @else
                                        <span class="ml-1.5 px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[10px] font-bold">Active Login</span>
                                    @endif
                                @endif
                            </div>
                            <div class="flex items-center gap-1.5">
                                <button type="button" onclick="document.getElementById('show-parent-cred-form').classList.toggle('hidden')" class="px-2.5 py-1 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-[10px] font-bold transition">
                                    {{ $student->guardian->parentAccount ? 'Edit Credentials' : 'Create Parent Login' }}
                                </button>
                                @if($student->guardian->parentAccount)
                                    <form method="POST" action="{{ route('students.parent-account.toggle-status', $student->guardian->id) }}">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded-lg {{ $student->guardian->parentAccount->is_active === false ? 'bg-emerald-600 text-white' : 'bg-rose-100 text-rose-700 hover:bg-rose-200' }} text-[10px] font-bold transition">
                                            {{ $student->guardian->parentAccount->is_active === false ? 'Activate' : 'Suspend' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        <form id="show-parent-cred-form" method="POST" action="{{ route('students.parent-account.provision', $student->guardian->id) }}" class="hidden pt-2 border-t border-amber-200/60 space-y-2">
                            @csrf
                            <input type="hidden" name="manage_form" value="1">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-600 mb-0.5">Login Email</label>
                                    <input type="email" name="email" required value="{{ $student->guardian->parentAccount?->email ?? $student->guardian->parent_email }}" placeholder="parent@example.com" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-600 mb-0.5">New Password {{ $student->guardian->parentAccount ? '(optional)' : '' }}</label>
                                    <input type="text" name="password" minlength="6" {{ $student->guardian->parentAccount ? '' : 'required' }} placeholder="Min 6 chars" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs">
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-3 text-[11px] text-slate-600">
                                    <label class="flex items-center gap-1 cursor-pointer">
                                        <input type="checkbox" name="must_change_password" value="1" {{ ($student->guardian->parentAccount?->must_change_password ?? true) ? 'checked' : '' }}>
                                        <span>Force change on login</span>
                                    </label>
                                    <label class="flex items-center gap-1 cursor-pointer">
                                        <input type="checkbox" name="is_active" value="1" {{ ($student->guardian->parentAccount?->is_active ?? true) !== false ? 'checked' : '' }}>
                                        <span>Active</span>
                                    </label>
                                </div>
                                <button type="submit" class="px-3 py-1 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-[10px] font-bold">Save Parent Login</button>
                            </div>
                        </form>
                    </div>

                    <!-- Emergency Contact -->
                    @if($student->guardian->emergency_contact_name || $student->guardian->emergency_contact_phone)
                    <div class="p-2.5 bg-rose-50/50 rounded-xl border border-rose-100 text-xs">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-rose-700 block mb-0.5">Emergency Contact</span>
                        <div class="font-semibold text-slate-800">{{ $student->guardian->emergency_contact_name ?: 'Guardian' }} — <span class="font-mono text-rose-700 font-bold">{{ $student->guardian->emergency_contact_phone }}</span></div>
                    </div>
                    @endif

                    <!-- Addresses -->
                    <div class="space-y-2 pt-2 border-t border-slate-100">
                        @if($student->current_address)
                        <div>
                            <span class="text-slate-400 block text-[10px] uppercase font-semibold">Current Residence Address</span>
                            <span class="text-slate-800 leading-relaxed">{{ $student->current_address }}</span>
                        </div>
                        @endif
                        @if($student->permanent_address)
                        <div>
                            <span class="text-slate-400 block text-[10px] uppercase font-semibold">Permanent Hometown Address</span>
                            <span class="text-slate-800 leading-relaxed">{{ $student->permanent_address }}</span>
                        </div>
                        @elseif($student->guardian->address)
                        <div>
                            <span class="text-slate-400 block text-[10px] uppercase font-semibold">Guardian Postal Address</span>
                            <span class="text-slate-800 leading-relaxed">{{ $student->guardian->address }}</span>
                        </div>
                        @endif

                        @if($student->siblings()->isNotEmpty())
                        <div class="pt-2 border-t border-slate-100 space-y-1.5">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-600 block">Enrolled Siblings</span>
                            <div class="space-y-1">
                                @foreach($student->siblings() as $sib)
                                <a href="{{ route('students.show', $sib->id) }}" class="flex items-center justify-between p-2 rounded-xl bg-indigo-50/70 hover:bg-indigo-100/70 border border-indigo-200/50 text-indigo-950 transition">
                                    <span class="font-bold flex items-center space-x-1.5">
                                        <i class="fa-solid fa-child text-indigo-500 text-xs"></i>
                                        <span>{{ $sib->full_name }}</span>
                                    </span>
                                    <span class="text-[10px] font-mono text-indigo-600">Class {{ $sib->latestEnrollment->schoolClass->name ?? '' }} ({{ $sib->admission_no }}) &rarr;</span>
                                </a>
                                @endforeach
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
                @else
                <div class="text-slate-400 italic text-xs">No guardian records registered.</div>
                @endif
            </div>

            <!-- 3. Health & Bank Details -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 flex items-center space-x-2 border-b border-slate-100 pb-2.5">
                    <i class="fa-solid fa-heart-pulse text-rose-600"></i>
                    <span>Pediatric & Bank Particulars</span>
                </h3>
                <div class="space-y-3 text-xs">
                    <div class="grid grid-cols-2 gap-3">
                        <div class="p-2.5 bg-slate-50 rounded-xl">
                            <span class="text-slate-400 block text-[10px] uppercase font-semibold">Height</span>
                            <span class="text-slate-800 font-bold font-mono">{{ $student->height ? $student->height . ' cm' : '—' }}</span>
                        </div>
                        <div class="p-2.5 bg-slate-50 rounded-xl">
                            <span class="text-slate-400 block text-[10px] uppercase font-semibold">Weight</span>
                            <span class="text-slate-800 font-bold font-mono">{{ $student->weight ? $student->weight . ' kg' : '—' }}</span>
                        </div>
                    </div>
                    @if($student->medical_alerts || $student->allergies)
                    <div>
                        <span class="text-slate-400 block text-[10px] uppercase font-semibold">Medical History & Allergies</span>
                        <div class="p-2.5 bg-amber-50 text-amber-900 border border-amber-200/60 rounded-xl mt-1 leading-relaxed">
                            {{ $student->medical_alerts ?: $student->allergies }}
                        </div>
                    </div>
                    @endif

                    <div class="pt-2 border-t border-slate-100 space-y-2">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Bank Account</span>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <span class="text-slate-400 block text-[10px]">Bank Name</span>
                                <span class="text-slate-800 font-semibold">{{ $student->bank_name ?? '—' }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[10px]">IFSC Code</span>
                                <span class="text-slate-800 font-mono font-bold">{{ $student->ifsc_code ?? '—' }}</span>
                            </div>
                            <div class="col-span-2">
                                <span class="text-slate-400 block text-[10px]">Account Number</span>
                                <span class="text-slate-800 font-mono font-semibold">{{ $student->masked_bank_account ?? $student->bank_account_no ?? '—' }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. Additional Custom Fields -->
            @if(!empty($student->custom_fields) && is_array($student->custom_fields))
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-3">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 flex items-center space-x-2 border-b border-slate-100 pb-2.5">
                    <i class="fa-solid fa-list-check text-cyan-600"></i>
                    <span>Additional Custom Fields</span>
                </h3>
                <div class="space-y-2 text-xs">
                    @foreach($student->custom_fields as $key => $val)
                    @if(!empty($val))
                    <div class="flex items-start justify-between py-1 border-b border-slate-50 gap-2">
                        <span class="text-slate-500 font-semibold capitalize">{{ str_replace('_', ' ', $key) }}</span>
                        <span class="text-slate-900 font-medium text-right">{{ $val }}</span>
                    </div>
                    @endif
                    @endforeach
                </div>
            </div>
            @endif

            <!-- 5. Uploaded Documents -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-3">
                <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 flex items-center space-x-2">
                        <i class="fa-solid fa-folder-open text-amber-500"></i>
                        <span>Verification Documents ({{ $student->documents->count() }})</span>
                    </h3>
                </div>
                <div class="space-y-2 text-xs">
                    @forelse($student->documents as $doc)
                    <div class="flex items-center justify-between p-2.5 bg-slate-50 rounded-xl border border-slate-100">
                        <div class="flex items-center space-x-2.5 overflow-hidden">
                            <i class="fa-solid fa-file-pdf text-rose-500 text-base"></i>
                            <div class="overflow-hidden">
                                <div class="font-bold text-slate-800 truncate">{{ $doc->name }}</div>
                                <div class="text-[10px] text-slate-400">
                                    {{ $doc->file_size ? round($doc->file_size / 1024, 1) . ' KB' : 'Document' }} • {{ $doc->created_at->format('d M Y') }}
                                </div>
                            </div>
                        </div>
                        <a href="{{ route('students.download-document', $doc->id) }}" target="_blank" class="bg-white hover:bg-slate-100 text-slate-700 px-2.5 py-1 rounded-lg border border-slate-200 text-[11px] font-bold transition flex items-center space-x-1 shrink-0">
                            <i class="fa-solid fa-download text-[10px]"></i>
                            <span>View</span>
                        </a>
                    </div>
                    @empty
                    <div class="text-slate-400 italic text-xs py-2 text-center">No documents uploaded during admission.</div>
                    @endforelse
                </div>
            </div>

        </div>

        <!-- Right Column (2 spans): Fee Allocations & Payment Ledger -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Fee Allocations Card -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 flex items-center space-x-2">
                        <i class="fa-solid fa-file-invoice-dollar text-emerald-600"></i>
                        <span>Assigned Fee Packages & Ledger</span>
                    </h3>
                    <a href="{{ route('fees.collect', ['student_id' => $student->id]) }}" class="text-emerald-600 hover:text-emerald-700 font-bold text-xs flex items-center space-x-1">
                        <span>Pay via Cashier POS</span>
                        <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px]">
                                <th class="py-2.5 px-3">Fee Type</th>
                                <th class="py-2.5 px-3">Gross Amount</th>
                                <th class="py-2.5 px-3">Discount</th>
                                <th class="py-2.5 px-3">Final Due</th>
                                <th class="py-2.5 px-3">Paid</th>
                                <th class="py-2.5 px-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($student->feeAllocations as $alloc)
                                <tr class="hover:bg-slate-50/50 transition">
                                    <td class="py-2.5 px-3 font-semibold text-slate-800">
                                        {{ $alloc->feeMaster->feeType->name ?? 'Standard Fee' }}
                                        @if($alloc->feeMaster && $alloc->feeMaster->feeType && $alloc->feeMaster->feeType->feeGroup)
                                        <div class="text-[10px] text-slate-400 font-normal">{{ $alloc->feeMaster->feeType->feeGroup->name }}</div>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 text-slate-600 font-mono">₹{{ number_format($alloc->feeMaster->amount ?? 0, 0) }}</td>
                                    <td class="py-2.5 px-3 text-slate-600 font-mono">₹{{ number_format($alloc->discount_amount, 0) }}</td>
                                    <td class="py-2.5 px-3 font-bold text-slate-900 font-mono">₹{{ number_format($alloc->final_amount, 0) }}</td>
                                    <td class="py-2.5 px-3 font-bold text-emerald-600 font-mono">₹{{ number_format($alloc->paid_amount, 0) }}</td>
                                    <td class="py-2.5 px-3">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $alloc->status == 'paid' ? 'bg-emerald-100 text-emerald-800' : ($alloc->status == 'partial' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                                            {{ $alloc->status }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-6 text-center text-slate-400 italic">No fee allocations recorded.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Payment Receipts -->
                <div class="pt-4 border-t border-slate-100">
                    <h4 class="text-xs font-bold text-slate-800 mb-2">Issued Receipts ({{ $student->feePayments->count() }})</h4>
                    <div class="space-y-2">
                        @forelse($student->feePayments as $p)
                            <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-100 text-xs">
                                <div class="flex items-center space-x-3">
                                    <i class="fa-solid fa-receipt text-emerald-600"></i>
                                    <div>
                                        <div class="font-bold text-slate-800 font-mono">{{ $p->invoice_no }}</div>
                                        <div class="text-[10px] text-slate-500">{{ date('d M Y', strtotime($p->payment_date)) }} • Mode: {{ $p->payment_method }}</div>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-3">
                                    <span class="font-bold text-emerald-600 font-mono">₹{{ number_format($p->amount_paid, 0) }}</span>
                                    <a href="{{ route('fees.receipt', $p->id) }}" class="text-blue-600 hover:text-blue-800 font-semibold text-[11px]">View Receipt</a>
                                </div>
                            </div>
                        @empty
                            <div class="text-xs text-slate-400 italic">No fee receipts issued yet.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Behavioral & Conduct Log -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 flex items-center space-x-2">
                        <i class="fa-solid fa-award text-amber-500"></i>
                        <span>Behavioral Awards & Conduct Log</span>
                    </h3>
                    <a href="{{ route('students.behavior') }}" class="text-indigo-600 hover:text-indigo-700 font-bold text-xs flex items-center space-x-1">
                        <span>All Behavior Logs</span>
                        <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>
                <div class="space-y-2.5 text-xs">
                    @forelse($student->behaviors as $b)
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 flex items-start justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex items-center space-x-2">
                                <span class="font-bold text-slate-800">{{ $b->title }}</span>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $b->type === 'Positive' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">{{ $b->type }}</span>
                            </div>
                            <p class="text-slate-500 text-[11px] leading-relaxed">{{ $b->description }}</p>
                            <div class="text-[10px] text-slate-400">{{ date('d M Y', strtotime($b->date)) }} • Recorded by: {{ $b->reported_by ?: 'Campus Mentor' }}</div>
                        </div>
                        <span class="font-bold text-xs {{ $b->points >= 0 ? 'text-emerald-600' : 'text-rose-600' }} shrink-0">
                            {{ $b->points >= 0 ? '+' . $b->points : $b->points }} pts
                        </span>
                    </div>
                    @empty
                    <div class="text-slate-400 italic text-xs py-2 text-center">No disciplinary or award records logged yet.</div>
                    @endforelse
                </div>
            </div>

            <!-- Regulatory Compliance & Privacy Governance (DPDP Act 2023 & GDPR) -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 flex items-center space-x-2">
                        <i class="fa-solid fa-scale-balanced text-indigo-600"></i>
                        <span>Regulatory Compliance & Data Rights (DPDP & GDPR)</span>
                    </h3>
                    <a href="{{ route('compliance.privacy.notice') }}" class="text-indigo-600 hover:text-indigo-700 font-bold text-xs flex items-center space-x-1">
                        <span>Privacy Policy</span>
                        <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-slate-50 p-4 rounded-xl border border-slate-100 text-xs">
                    <div class="space-y-1">
                        <p class="font-bold text-slate-800">Right to Erasure / "Right to be Forgotten"</p>
                        <p class="text-slate-500 leading-relaxed text-[11px]">
                            Under DPDP Act Section 12(3) & GDPR Art. 17, students/parents may request PII redaction upon school transfer or graduation. Financial transaction ledgers are retained under pseudonymized identifiers for statutory 7-year audit requirements.
                        </p>
                    </div>
                    <button type="button" onclick="document.getElementById('anonymize-modal').classList.remove('hidden')" class="bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold px-4 py-2 rounded-xl transition text-xs shrink-0 flex items-center space-x-1.5">
                        <i class="fa-solid fa-user-xmark text-xs"></i>
                        <span>Anonymize PII</span>
                    </button>
                </div>
            </div>

        </div>

    </div>

</div>

<!-- Modal: Confirm Anonymization -->
<div id="anonymize-modal" class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="font-bold text-base text-rose-600 flex items-center space-x-2">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span>Right to Erasure (DPDP / GDPR)</span>
            </h3>
            <button type="button" onclick="document.getElementById('anonymize-modal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="text-xs text-slate-600 space-y-2">
            <p>
                You are about to permanently sanitize and anonymize all personal data for <strong>{{ $student->full_name }}</strong>.
            </p>
            <ul class="list-disc pl-4 space-y-1 text-slate-500 text-[11px]">
                <li>Name will be pseudonymized to <code>ANONYMIZED STUDENT-{{ $student->id }}</code>.</li>
                <li>Aadhaar, DOB, contact phone, parent phone, address, and photo will be deleted.</li>
                <li>Portal account login will be deactivated.</li>
                <li>Historical fee payments will remain attached to the pseudonym for statutory tax/financial compliance.</li>
            </ul>
        </div>
        <form action="{{ route('compliance.privacy.anonymize', $student->id) }}" method="POST" class="space-y-3.5 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 mb-1">Formal Regulatory Justification *</label>
                <textarea name="reason" rows="2" required placeholder="e.g. Formal parent request upon transfer to another state" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2"></textarea>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Type "ERASE" to confirm *</label>
                <input type="text" name="confirmation" required placeholder="ERASE" class="w-full bg-slate-50 border border-rose-300 rounded-xl px-3 py-2 font-mono uppercase text-rose-600 font-bold">
            </div>
            <div class="pt-2 flex justify-end space-x-2">
                <button type="button" onclick="document.getElementById('anonymize-modal').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold">
                    Cancel
                </button>
                <button type="submit" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold shadow-xs">
                    Execute Anonymization
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================
     MODAL 1: VIEW FULL-RESOLUTION PHOTO (LIGHTBOX)
     ======================================================== -->
<div id="view-photo-modal" class="fixed inset-0 bg-slate-900/80 backdrop-blur-xs flex items-center justify-center p-4 z-50 hidden transition">
    <div class="bg-white rounded-3xl max-w-lg w-full overflow-hidden shadow-2xl border border-slate-200 animate-in fade-in zoom-in duration-150">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <h3 id="view-photo-title" class="font-bold text-slate-800 text-sm flex items-center space-x-2">
                <i class="fa-solid fa-image text-blue-600"></i>
                <span>Photograph</span>
            </h3>
            <button type="button" onclick="closePhotoModal()" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 hover:text-slate-800 flex items-center justify-center transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="p-5 flex items-center justify-center bg-slate-950/5">
            <img id="view-photo-img" src="" alt="Full view" class="max-h-[65vh] w-auto max-w-full rounded-2xl object-contain shadow-md border border-slate-200">
        </div>
        <div class="p-3 bg-slate-50 border-t border-slate-100 flex justify-end">
            <button type="button" onclick="closePhotoModal()" class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold rounded-xl transition">
                Close
            </button>
        </div>
    </div>
</div>

<!-- ========================================================
     MODAL 2: QUICK PHOTO UPLOAD & WEBCAM MODAL
     ======================================================== -->
<div id="quick-photo-modal" class="fixed inset-0 bg-slate-900/80 backdrop-blur-xs flex items-center justify-center p-4 z-50 hidden transition">
    <div class="bg-white rounded-3xl max-w-lg w-full overflow-hidden shadow-2xl border border-slate-200">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <h3 id="quick-modal-title" class="font-bold text-slate-800 text-sm flex items-center space-x-2">
                <i class="fa-solid fa-camera text-blue-600"></i>
                <span>Update Photo</span>
            </h3>
            <button type="button" onclick="closeQuickUploadModal()" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 hover:text-slate-800 flex items-center justify-center transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="quick-photo-form" class="p-5 space-y-4 text-xs">
            @csrf
            <input type="hidden" name="photo_type" id="quick-photo-type" value="student">
            <input type="hidden" name="photo_base64" id="quick-photo-base64" value="">

            <!-- Tab Switcher: Upload File vs Webcam -->
            <div class="flex rounded-xl bg-slate-100 p-1 text-slate-600 font-bold">
                <button type="button" id="tab-btn-file" onclick="switchQuickTab('file')" class="flex-1 py-1.5 rounded-lg bg-white shadow-xs text-blue-600 transition flex items-center justify-center space-x-1.5">
                    <i class="fa-solid fa-folder-open"></i>
                    <span>Choose File</span>
                </button>
                <button type="button" id="tab-btn-webcam" onclick="switchQuickTab('webcam')" class="flex-1 py-1.5 rounded-lg text-slate-600 hover:text-slate-900 transition flex items-center justify-center space-x-1.5">
                    <i class="fa-solid fa-camera"></i>
                    <span>Use Webcam</span>
                </button>
            </div>

            <!-- Panel 1: File Upload -->
            <div id="quick-panel-file" class="space-y-3">
                <div class="border-2 border-dashed border-slate-200 hover:border-blue-400 rounded-2xl p-6 text-center cursor-pointer transition bg-slate-50/50 hover:bg-blue-50/20" onclick="document.getElementById('quick-file-input').click()">
                    <div class="w-12 h-12 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center mx-auto text-xl mb-2">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                    </div>
                    <span class="font-bold text-slate-700 block">Click to select photo or drag & drop</span>
                    <span class="text-[11px] text-slate-400 mt-0.5 block">JPG, PNG, WebP up to 5MB</span>
                    <input type="file" id="quick-file-input" name="photo" accept="image/*" class="hidden">
                </div>
            </div>

            <!-- Panel 2: Live Webcam -->
            <div id="quick-panel-webcam" class="space-y-3 hidden">
                <div class="relative bg-black rounded-2xl overflow-hidden aspect-4/3 flex items-center justify-center">
                    <video id="quick-webcam-video" autoplay playsinline class="w-full h-full object-cover"></video>
                    <canvas id="quick-webcam-canvas" class="hidden"></canvas>
                    <img id="quick-webcam-preview" src="" class="w-full h-full object-cover hidden">
                </div>
                <div class="flex items-center justify-center gap-2">
                    <button type="button" id="quick-btn-capture" onclick="captureQuickWebcam()" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-bold flex items-center space-x-1.5 transition">
                        <i class="fa-solid fa-camera"></i>
                        <span>Snap Photo</span>
                    </button>
                    <button type="button" id="quick-btn-retake" onclick="retakeQuickWebcam()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold hidden transition">
                        <i class="fa-solid fa-arrow-rotate-left mr-1"></i>Retake
                    </button>
                </div>
            </div>

            <!-- Preview Card -->
            <div id="quick-chosen-preview-box" class="p-3 bg-slate-50 rounded-xl border border-slate-200 flex items-center gap-3 hidden">
                <img id="quick-chosen-img" src="" class="w-12 h-12 rounded-xl object-cover border border-slate-200 shrink-0">
                <div class="flex-1 min-w-0">
                    <span id="quick-chosen-name" class="font-bold text-slate-800 block truncate">Selected photo</span>
                    <span id="quick-chosen-size" class="text-[11px] text-emerald-600 block">Ready to upload</span>
                </div>
                <button type="button" onclick="clearQuickPhotoSelection()" class="text-slate-400 hover:text-red-600 p-1 transition" title="Clear">
                    <i class="fa-solid fa-trash-can"></i>
                </button>
            </div>

            <!-- Remove Existing Photo Option -->
            <div class="pt-2 border-t border-slate-100 flex items-center justify-between">
                <label class="inline-flex items-center space-x-1.5 text-xs text-red-600 hover:text-red-700 cursor-pointer">
                    <input type="checkbox" name="remove" value="1" id="quick-remove-check" class="rounded text-red-600">
                    <span>Remove current photo</span>
                </label>
                <div class="flex items-center space-x-2">
                    <button type="button" onclick="closeQuickUploadModal()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold transition">
                        Cancel
                    </button>
                    <button type="submit" id="quick-submit-btn" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-bold shadow-xs transition flex items-center space-x-1.5">
                        <i class="fa-solid fa-check"></i>
                        <span>Save Photo</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    // ----------------------------------------------------
    // Lightbox Full Photo Modal
    // ----------------------------------------------------
    function openPhotoModal(url, title) {
        if (!url) return;
        document.getElementById('view-photo-img').src = url;
        document.getElementById('view-photo-title').querySelector('span').textContent = title || 'Photograph';
        document.getElementById('view-photo-modal').classList.remove('hidden');
    }

    function closePhotoModal() {
        document.getElementById('view-photo-modal').classList.add('hidden');
        document.getElementById('view-photo-img').src = '';
    }

    // ----------------------------------------------------
    // Quick Photo Upload & Webcam System
    // ----------------------------------------------------
    let quickWebcamStream = null;

    function openQuickUploadModal(type, title) {
        document.getElementById('quick-photo-type').value = type;
        document.getElementById('quick-modal-title').querySelector('span').textContent = 'Update ' + title;
        clearQuickPhotoSelection();
        switchQuickTab('file');
        document.getElementById('quick-photo-modal').classList.remove('hidden');
    }

    function closeQuickUploadModal() {
        stopQuickWebcam();
        document.getElementById('quick-photo-modal').classList.add('hidden');
    }

    function switchQuickTab(tab) {
        if (tab === 'file') {
            stopQuickWebcam();
            document.getElementById('quick-panel-file').classList.remove('hidden');
            document.getElementById('quick-panel-webcam').classList.add('hidden');
            document.getElementById('tab-btn-file').classList.add('bg-white', 'text-blue-600', 'shadow-xs');
            document.getElementById('tab-btn-webcam').classList.remove('bg-white', 'text-blue-600', 'shadow-xs');
        } else {
            document.getElementById('quick-panel-file').classList.add('hidden');
            document.getElementById('quick-panel-webcam').classList.remove('hidden');
            document.getElementById('tab-btn-webcam').classList.add('bg-white', 'text-blue-600', 'shadow-xs');
            document.getElementById('tab-btn-file').classList.remove('bg-white', 'text-blue-600', 'shadow-xs');
            startQuickWebcam();
        }
    }

    function startQuickWebcam() {
        stopQuickWebcam();
        retakeQuickWebcam();
        if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
            navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: 640, height: 480 } })
                .then(function(stream) {
                    quickWebcamStream = stream;
                    document.getElementById('quick-webcam-video').srcObject = stream;
                })
                .catch(function(err) {
                    alert('Could not access camera: ' + err.message);
                    switchQuickTab('file');
                });
        } else {
            alert('Webcam is not supported in this browser context.');
            switchQuickTab('file');
        }
    }

    function stopQuickWebcam() {
        if (quickWebcamStream) {
            quickWebcamStream.getTracks().forEach(t => t.stop());
            quickWebcamStream = null;
        }
    }

    function captureQuickWebcam() {
        const video = document.getElementById('quick-webcam-video');
        const canvas = document.getElementById('quick-webcam-canvas');
        canvas.width = video.videoWidth || 640;
        canvas.height = video.videoHeight || 480;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        const dataUrl = canvas.toDataURL('image/jpeg', 0.9);

        document.getElementById('quick-photo-base64').value = dataUrl;
        document.getElementById('quick-webcam-preview').src = dataUrl;
        document.getElementById('quick-webcam-preview').classList.remove('hidden');
        document.getElementById('quick-webcam-video').classList.add('hidden');

        document.getElementById('quick-btn-capture').classList.add('hidden');
        document.getElementById('quick-btn-retake').classList.remove('hidden');

        // Show in preview card
        document.getElementById('quick-chosen-img').src = dataUrl;
        document.getElementById('quick-chosen-name').textContent = 'Webcam Snapshot.jpg';
        document.getElementById('quick-chosen-size').textContent = 'Captured from camera';
        document.getElementById('quick-chosen-preview-box').classList.remove('hidden');
    }

    function retakeQuickWebcam() {
        document.getElementById('quick-photo-base64').value = '';
        document.getElementById('quick-webcam-preview').classList.add('hidden');
        document.getElementById('quick-webcam-video').classList.remove('hidden');
        document.getElementById('quick-btn-capture').classList.remove('hidden');
        document.getElementById('quick-btn-retake').classList.add('hidden');
    }

    function clearQuickPhotoSelection() {
        document.getElementById('quick-file-input').value = '';
        document.getElementById('quick-photo-base64').value = '';
        document.getElementById('quick-chosen-preview-box').classList.add('hidden');
        document.getElementById('quick-remove-check').checked = false;
        retakeQuickWebcam();
    }

    document.getElementById('quick-file-input').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (!file) return;

        if (file.size > 5 * 1024 * 1024) {
            alert('Selected file is too large (' + (file.size / (1024 * 1024)).toFixed(1) + 'MB). Maximum is 5MB.');
            this.value = '';
            return;
        }

        const reader = new FileReader();
        reader.onload = function(evt) {
            document.getElementById('quick-chosen-img').src = evt.target.result;
            document.getElementById('quick-chosen-name').textContent = file.name;
            document.getElementById('quick-chosen-size').textContent = (file.size / 1024).toFixed(0) + ' KB - Ready';
            document.getElementById('quick-chosen-preview-box').classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    });

    // Handle AJAX Form Submit
    document.getElementById('quick-photo-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const submitBtn = document.getElementById('quick-submit-btn');
        const origHtml = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i>Saving...';

        const formData = new FormData(this);
        const type = document.getElementById('quick-photo-type').value;

        fetch("{{ route('students.quick-photo', $student->id) }}", {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(res => res.json())
        .then(data => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = origHtml;

            if (data.success) {
                // Update DOM dynamically
                if (type === 'student') {
                    const img = document.getElementById('profile-student-photo');
                    const initials = document.getElementById('profile-student-initials');
                    if (data.photo_url) {
                        if (img) {
                            img.src = data.photo_url;
                        } else if (initials) {
                            initials.outerHTML = `<img id="profile-student-photo" src="${data.photo_url}" alt="Student Photo" class="w-full h-full object-cover cursor-pointer hover:opacity-95 transition" onclick="openPhotoModal('${data.photo_url}', 'Student Photo')">`;
                        }
                    } else {
                        // Removed
                        if (img) {
                            img.outerHTML = `<span id="profile-student-initials">{{ substr($student->first_name, 0, 1) }}</span>`;
                        }
                    }
                } else if (type === 'father') {
                    const fImg = document.getElementById('profile-father-photo');
                    const fPlaceholder = document.getElementById('profile-father-placeholder');
                    if (data.photo_url) {
                        if (fImg) fImg.src = data.photo_url;
                        else if (fPlaceholder) {
                            fPlaceholder.outerHTML = `<img id="profile-father-photo" src="${data.photo_url}" alt="Father Photo" class="w-12 h-12 rounded-xl object-cover border border-slate-200 shadow-xs cursor-pointer hover:opacity-90 transition" onclick="openPhotoModal('${data.photo_url}', 'Father Photo')">`;
                        }
                    } else if (fImg) {
                        fImg.outerHTML = `<div id="profile-father-placeholder" class="w-12 h-12 rounded-xl bg-blue-100 text-blue-600 font-bold flex items-center justify-center text-xs shadow-xs"><i class="fa-solid fa-user-tie text-base"></i></div>`;
                    }
                } else if (type === 'mother') {
                    const mImg = document.getElementById('profile-mother-photo');
                    const mPlaceholder = document.getElementById('profile-mother-placeholder');
                    if (data.photo_url) {
                        if (mImg) mImg.src = data.photo_url;
                        else if (mPlaceholder) {
                            mPlaceholder.outerHTML = `<img id="profile-mother-photo" src="${data.photo_url}" alt="Mother Photo" class="w-12 h-12 rounded-xl object-cover border border-slate-200 shadow-xs cursor-pointer hover:opacity-90 transition" onclick="openPhotoModal('${data.photo_url}', 'Mother Photo')">`;
                        }
                    } else if (mImg) {
                        mImg.outerHTML = `<div id="profile-mother-placeholder" class="w-12 h-12 rounded-xl bg-rose-100 text-rose-600 font-bold flex items-center justify-center text-xs shadow-xs"><i class="fa-solid fa-user-nurse text-base"></i></div>`;
                    }
                }

                closeQuickUploadModal();
                alert(data.message);
            } else {
                alert(data.message || 'Could not update photo.');
            }
        })
        .catch(err => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = origHtml;
            alert('Network error occurred while uploading photo.');
        });
    });
</script>
@endpush
@endsection
