@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Breadcrumb & Top Bar -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('students.index') }}" class="hover:text-blue-600 transition">Students</a>
                <i class="fa-solid fa-chevron-right text-[10px]"></i>
                <a href="{{ route('students.show', $student->id) }}" class="hover:text-blue-600 transition">{{ $student->full_name }}</a>
                <i class="fa-solid fa-chevron-right text-[10px]"></i>
                <span class="text-slate-800 font-bold">Edit Profile</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight flex items-center space-x-2.5">
                <i class="fa-solid fa-user-pen text-blue-600"></i>
                <span>Edit Student Record: {{ $student->full_name }}</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">Modify demographic, academic enrollment, parent contacts, or pediatric health records.</p>
        </div>

        <div class="flex items-center space-x-2">
            <a href="{{ route('students.show', $student->id) }}" class="bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold px-4 py-2.5 rounded-xl border border-slate-200 transition shadow-xs flex items-center space-x-1.5">
                <i class="fa-solid fa-arrow-left text-xs"></i>
                <span>Back to Profile</span>
            </a>
            <button type="submit" form="student-edit-form" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-5 py-2.5 rounded-xl shadow-xs transition flex items-center space-x-2">
                <i class="fa-solid fa-check"></i>
                <span>Save Changes</span>
            </button>
        </div>
    </div>

    @if($errors->any())
    <div class="p-4 bg-rose-50 border border-rose-200 rounded-2xl text-rose-800 text-xs space-y-1">
        <div class="font-bold flex items-center space-x-2">
            <i class="fa-solid fa-triangle-exclamation text-rose-600"></i>
            <span>Please resolve the following errors:</span>
        </div>
        <ul class="list-disc pl-5 space-y-0.5">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <form id="student-edit-form" action="{{ route('students.update', $student->id) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <!-- Nav Tabs -->
            <div class="flex border-b border-slate-200 bg-slate-50/70 overflow-x-auto text-xs font-bold">
                <button type="button" class="tab-btn py-3.5 px-5 text-blue-600 border-b-2 border-blue-600 flex items-center space-x-2 whitespace-nowrap" data-tab="tab-academic">
                    <i class="fa-solid fa-graduation-cap"></i>
                    <span>1. Academic Enrollment</span>
                </button>
                <button type="button" class="tab-btn py-3.5 px-5 text-slate-500 hover:text-slate-800 border-b-2 border-transparent flex items-center space-x-2 whitespace-nowrap" data-tab="tab-personal">
                    <i class="fa-solid fa-user"></i>
                    <span>2. Personal Profile</span>
                </button>
                <button type="button" class="tab-btn py-3.5 px-5 text-slate-500 hover:text-slate-800 border-b-2 border-transparent flex items-center space-x-2 whitespace-nowrap" data-tab="tab-guardians">
                    <i class="fa-solid fa-users"></i>
                    <span>3. Parents & Guardians</span>
                </button>
                <button type="button" class="tab-btn py-3.5 px-5 text-slate-500 hover:text-slate-800 border-b-2 border-transparent flex items-center space-x-2 whitespace-nowrap" data-tab="tab-health">
                    <i class="fa-solid fa-heart-pulse"></i>
                    <span>4. Health & Bank Details</span>
                </button>
                <button type="button" class="tab-btn py-3.5 px-5 text-slate-500 hover:text-slate-800 border-b-2 border-transparent flex items-center space-x-2 whitespace-nowrap" data-tab="tab-documents">
                    <i class="fa-solid fa-folder-open"></i>
                    <span>5. Verification Documents</span>
                </button>
            </div>

            <div class="p-6">
                <!-- ==========================================
                     TAB 1: ACADEMIC DETAILS
                     ========================================== -->
                <div id="tab-academic" class="tab-content space-y-6">
                    <div class="flex items-center space-x-2 border-b border-slate-100 pb-3">
                        <i class="fa-solid fa-school text-blue-600 text-sm"></i>
                        <h2 class="text-sm font-bold text-slate-900">Academic & Session Placement</h2>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-4 gap-5">
                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">
                                Admission Number <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="admission_no" value="{{ old('admission_no', $student->admission_no) }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-mono font-bold text-blue-700 focus:bg-white focus:outline-blue-500">
                        </div>

                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">
                                Class <span class="text-red-500">*</span>
                            </label>
                            <select name="school_class_id" id="edit_class_id" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                                @foreach($classes as $c)
                                <option value="{{ $c->id }}" {{ old('school_class_id', $student->latestEnrollment?->class_id) == $c->id ? 'selected' : '' }}>
                                    {{ $c->name }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">
                                Section <span class="text-red-500">*</span>
                            </label>
                            <select name="section_id" id="edit_section_id" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                                @php
                                    $currentClass = $classes->firstWhere('id', old('school_class_id', $student->latestEnrollment?->class_id));
                                    $sections = $currentClass ? $currentClass->sections : ($classes->first()->sections ?? []);
                                @endphp
                                @foreach($sections as $sec)
                                <option value="{{ $sec->id }}" {{ old('section_id', $student->latestEnrollment?->section_id) == $sec->id ? 'selected' : '' }}>
                                    {{ $sec->name }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">
                                Roll Number <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="roll_no" id="edit_roll_no" value="{{ old('roll_no', $student->roll_no) }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-mono font-bold text-slate-800 focus:bg-white focus:outline-blue-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">Admission Date</label>
                            <input type="date" name="admission_date" value="{{ old('admission_date', $student->admission_date ? $student->admission_date->format('Y-m-d') : '') }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                        </div>

                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">Student House</label>
                            <select name="student_house_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                                <option value="">Select House (Optional)</option>
                                @foreach($houses as $h)
                                <option value="{{ $h->id }}" {{ old('student_house_id', $student->house_id) == $h->id ? 'selected' : '' }}>{{ $h->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">Student Category</label>
                            <select name="student_category_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                                <option value="">Select Category (Optional)</option>
                                @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('student_category_id', $student->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block font-bold text-slate-700 text-xs">Previous School Details / Transfer Certificate</label>
                        <textarea name="previous_school_details" rows="2" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">{{ old('previous_school_details', $student->previous_school_details) }}</textarea>
                    </div>
                </div>

                <!-- ==========================================
                     TAB 2: PERSONAL PARTICULARS
                     ========================================== -->
                <div id="tab-personal" class="tab-content hidden space-y-6">
                    <div class="flex items-center space-x-2 border-b border-slate-100 pb-3">
                        <i class="fa-solid fa-id-card text-blue-600 text-sm"></i>
                        <h2 class="text-sm font-bold text-slate-900">Personal & Identity Information</h2>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">
                                First Name <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="first_name" value="{{ old('first_name', $student->first_name) }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                        </div>

                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">Middle Name</label>
                            <input type="text" name="middle_name" value="{{ old('middle_name', $student->middle_name) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                        </div>

                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">Last Name</label>
                            <input type="text" name="last_name" value="{{ old('last_name', $student->last_name) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-4 gap-5">
                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">
                                Gender <span class="text-red-500">*</span>
                            </label>
                            <select name="gender" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                                <option value="Male" {{ strtolower(old('gender', $student->gender)) === 'male' ? 'selected' : '' }}>Male</option>
                                <option value="Female" {{ strtolower(old('gender', $student->gender)) === 'female' ? 'selected' : '' }}>Female</option>
                                <option value="Other" {{ strtolower(old('gender', $student->gender)) === 'other' ? 'selected' : '' }}>Other</option>
                            </select>
                        </div>

                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">
                                Date of Birth <span class="text-red-500">*</span>
                            </label>
                            <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $student->dob ? $student->dob->format('Y-m-d') : '') }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                        </div>

                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">Blood Group</label>
                            <select name="blood_group" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                                <option value="">Select</option>
                                @foreach(['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'] as $bg)
                                <option value="{{ $bg }}" {{ old('blood_group', $student->blood_group) === $bg ? 'selected' : '' }}>{{ $bg }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">Religion</label>
                            <input type="text" name="religion" value="{{ old('religion', $student->religion) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">National ID / Aadhaar</label>
                            <input type="text" name="national_id_number" value="{{ old('national_id_number', $student->national_id_number) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-mono focus:bg-white focus:outline-blue-500">
                        </div>

                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">Mother Tongue</label>
                            <input type="text" name="mother_tongue" value="{{ old('mother_tongue', $student->mother_tongue) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                        </div>

                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">Place of Birth</label>
                            <input type="text" name="place_of_birth" value="{{ old('place_of_birth', $student->place_of_birth) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">Student Phone</label>
                            <input type="text" name="student_phone" value="{{ old('student_phone', $student->student_phone) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-mono focus:bg-white focus:outline-blue-500">
                        </div>

                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">Student Portal Email</label>
                            <input type="email" name="student_email" value="{{ old('student_email', $student->student_email) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                        </div>
                    </div>

                    <!-- Student Photo Upload & Update Card -->
                    <div class="photo-upload-box bg-slate-50/80 p-4 rounded-2xl border border-slate-200 mt-4">
                        <div class="flex items-center justify-between mb-3">
                            <label class="block font-bold text-slate-700 text-xs flex items-center space-x-1.5">
                                <i class="fa-solid fa-camera text-blue-600"></i>
                                <span>Student Photograph</span>
                            </label>
                            @if($student->photo)
                                <span class="text-[10px] text-emerald-600 font-semibold bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200 flex items-center space-x-1">
                                    <i class="fa-solid fa-circle-check"></i>
                                    <span>Registered Photo</span>
                                </span>
                            @else
                                <span class="text-[10px] text-slate-500 font-semibold bg-slate-100 px-2 py-0.5 rounded-full border border-slate-200">
                                    No Photo Uploaded
                                </span>
                            @endif
                        </div>
                        <div class="flex flex-col sm:flex-row items-center gap-5">
                            <div class="relative shrink-0">
                                <img id="photo_preview" src="{{ $student->photo ? asset($student->photo) : '' }}" alt="Student Preview" class="w-20 h-20 rounded-2xl object-cover border-2 border-white shadow-md {{ $student->photo ? '' : 'hidden' }}">
                                <div id="photo_placeholder" class="w-20 h-20 rounded-2xl bg-slate-200 text-slate-400 flex items-center justify-center text-3xl border border-slate-300 shadow-xs {{ $student->photo ? 'hidden' : '' }}">
                                    <i class="fa-solid fa-user"></i>
                                </div>
                            </div>
                            <div class="flex-1 space-y-2.5 w-full">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <label class="bg-white border border-slate-200 hover:bg-slate-50 px-3.5 py-2 rounded-xl text-xs font-bold text-slate-700 cursor-pointer shadow-xs transition inline-flex items-center space-x-1.5">
                                        <i class="fa-solid fa-folder-open text-blue-500"></i>
                                        <span>Choose from Disk</span>
                                        <input type="file" name="photo" id="photo_upload" accept="image/*" class="hidden">
                                    </label>
                                    <button type="button" class="js-webcam-open bg-indigo-50 border border-indigo-200 hover:bg-indigo-100 text-indigo-700 px-3.5 py-2 rounded-xl text-xs font-bold transition shadow-xs inline-flex items-center space-x-1.5" data-target="photo_upload" data-target-preview="photo_preview" data-target-placeholder="photo_placeholder" data-filename="student" data-title="Student Photo">
                                        <i class="fa-solid fa-camera text-indigo-600"></i>
                                        <span>Take with Webcam</span>
                                    </button>
                                    @if($student->photo)
                                    <label class="inline-flex items-center space-x-1.5 text-xs text-red-600 hover:text-red-700 cursor-pointer bg-red-50 hover:bg-red-100 border border-red-200 px-3 py-2 rounded-xl transition">
                                        <input type="checkbox" name="remove_photo" value="1" id="remove_photo_check" class="rounded text-red-600 focus:ring-red-500">
                                        <span>Remove Photo</span>
                                    </label>
                                    @endif
                                </div>
                                <div id="photo_feedback" class="text-[11px] text-slate-400">Accepted formats: JPG, PNG, WebP up to 5MB. Square photo recommended.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ==========================================
                     TAB 3: PARENTS & GUARDIANS
                     ========================================== -->
                <div id="tab-guardians" class="tab-content hidden space-y-6">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <div class="flex items-center space-x-2">
                            <i class="fa-solid fa-people-roof text-blue-600 text-sm"></i>
                            <h2 class="text-sm font-bold text-slate-900">Parent & Guardian Information</h2>
                        </div>
                        <span class="text-[11px] font-semibold text-indigo-600 bg-indigo-50 px-2.5 py-0.5 rounded-full border border-indigo-200">
                            <i class="fa-solid fa-arrows-rotate mr-1"></i> Sibling Sync Enabled
                        </span>
                    </div>

                    <!-- Father's Profile -->
                    <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200/80 space-y-4">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-blue-800">Father's Details</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Father Name</label>
                                <input type="text" name="father_name" value="{{ old('father_name', $student->guardian?->father_name) }}" class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2 text-xs focus:outline-blue-500">
                            </div>
                            <div class="space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Father Phone</label>
                                <input type="text" name="father_phone" value="{{ old('father_phone', $student->guardian?->father_phone) }}" class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2 text-xs font-mono focus:outline-blue-500">
                            </div>
                            <div class="space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Father Occupation</label>
                                <input type="text" name="father_occupation" value="{{ old('father_occupation', $student->guardian?->father_occupation) }}" class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2 text-xs focus:outline-blue-500">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Father Aadhaar</label>
                                <input type="text" name="father_aadhaar" value="{{ old('father_aadhaar', $student->guardian?->father_aadhaar) }}" class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2 text-xs font-mono focus:outline-blue-500">
                            </div>
                            <div class="space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Father Qualification</label>
                                <input type="text" name="father_qualification" value="{{ old('father_qualification', $student->guardian?->father_qualification) }}" class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2 text-xs focus:outline-blue-500">
                            </div>
                            <div class="space-y-1.5 md:col-span-3">
                                <label class="block font-bold text-slate-700 text-xs">Father Photograph</label>
                                <div class="p-3 bg-white rounded-xl border border-slate-200 flex flex-col sm:flex-row items-center gap-4">
                                    <div class="relative shrink-0">
                                        <img id="father_photo_preview" src="{{ $student->guardian?->father_photo ? asset($student->guardian->father_photo) : '' }}" alt="Father Preview" class="w-14 h-14 rounded-xl object-cover border border-slate-200 shadow-xs {{ $student->guardian?->father_photo ? '' : 'hidden' }}">
                                        <div id="father_photo_placeholder" class="w-14 h-14 rounded-xl bg-blue-50 text-blue-500 flex items-center justify-center text-xl border border-blue-200 {{ $student->guardian?->father_photo ? 'hidden' : '' }}">
                                            <i class="fa-solid fa-user-tie"></i>
                                        </div>
                                    </div>
                                    <div class="flex-1 space-y-1.5 w-full">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <label class="bg-slate-50 border border-slate-200 hover:bg-slate-100 px-3 py-1.5 rounded-lg text-xs font-bold text-slate-700 cursor-pointer shadow-xs transition inline-flex items-center space-x-1.5">
                                                <i class="fa-solid fa-folder-open text-blue-500"></i>
                                                <span>Choose Photo</span>
                                                <input type="file" name="father_photo" id="father_photo_upload" accept="image/*" class="hidden">
                                            </label>
                                            <button type="button" class="js-webcam-open bg-indigo-50 border border-indigo-200 hover:bg-indigo-100 text-indigo-700 px-3 py-1.5 rounded-lg text-xs font-bold transition shadow-xs inline-flex items-center space-x-1.5" data-target="father_photo_upload" data-target-preview="father_photo_preview" data-target-placeholder="father_photo_placeholder" data-filename="father" data-title="Father Photo">
                                                <i class="fa-solid fa-camera text-indigo-600"></i>
                                                <span>Webcam</span>
                                            </button>
                                            @if($student->guardian?->father_photo)
                                            <label class="inline-flex items-center space-x-1 text-[11px] text-red-600 hover:text-red-700 cursor-pointer bg-red-50 hover:bg-red-100 border border-red-200 px-2.5 py-1 rounded-lg transition">
                                                <input type="checkbox" name="remove_father_photo" value="1" class="rounded text-red-600">
                                                <span>Remove</span>
                                            </label>
                                            @endif
                                        </div>
                                        <div id="father_photo_feedback" class="text-[11px] text-slate-400">Father passport photograph (optional, up to 5MB)</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Mother's Profile -->
                    <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200/80 space-y-4">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-rose-800">Mother's Details</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Mother Name</label>
                                <input type="text" name="mother_name" value="{{ old('mother_name', $student->guardian?->mother_name) }}" class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2 text-xs focus:outline-blue-500">
                            </div>
                            <div class="space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Mother Phone</label>
                                <input type="text" name="mother_phone" value="{{ old('mother_phone', $student->guardian?->mother_phone) }}" class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2 text-xs font-mono focus:outline-blue-500">
                            </div>
                            <div class="space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Mother Occupation</label>
                                <input type="text" name="mother_occupation" value="{{ old('mother_occupation', $student->guardian?->mother_occupation) }}" class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2 text-xs focus:outline-blue-500">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Mother Aadhaar</label>
                                <input type="text" name="mother_aadhaar" value="{{ old('mother_aadhaar', $student->guardian?->mother_aadhaar) }}" class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2 text-xs font-mono focus:outline-blue-500">
                            </div>
                            <div class="space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Mother Qualification</label>
                                <input type="text" name="mother_qualification" value="{{ old('mother_qualification', $student->guardian?->mother_qualification) }}" class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2 text-xs focus:outline-blue-500">
                            </div>
                            <div class="space-y-1.5 md:col-span-3">
                                <label class="block font-bold text-slate-700 text-xs">Mother Photograph</label>
                                <div class="p-3 bg-white rounded-xl border border-slate-200 flex flex-col sm:flex-row items-center gap-4">
                                    <div class="relative shrink-0">
                                        <img id="mother_photo_preview" src="{{ $student->guardian?->mother_photo ? asset($student->guardian->mother_photo) : '' }}" alt="Mother Preview" class="w-14 h-14 rounded-xl object-cover border border-slate-200 shadow-xs {{ $student->guardian?->mother_photo ? '' : 'hidden' }}">
                                        <div id="mother_photo_placeholder" class="w-14 h-14 rounded-xl bg-rose-50 text-rose-500 flex items-center justify-center text-xl border border-rose-200 {{ $student->guardian?->mother_photo ? 'hidden' : '' }}">
                                            <i class="fa-solid fa-user-nurse"></i>
                                        </div>
                                    </div>
                                    <div class="flex-1 space-y-1.5 w-full">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <label class="bg-slate-50 border border-slate-200 hover:bg-slate-100 px-3 py-1.5 rounded-lg text-xs font-bold text-slate-700 cursor-pointer shadow-xs transition inline-flex items-center space-x-1.5">
                                                <i class="fa-solid fa-folder-open text-blue-500"></i>
                                                <span>Choose Photo</span>
                                                <input type="file" name="mother_photo" id="mother_photo_upload" accept="image/*" class="hidden">
                                            </label>
                                            <button type="button" class="js-webcam-open bg-indigo-50 border border-indigo-200 hover:bg-indigo-100 text-indigo-700 px-3.5 py-1.5 rounded-lg text-xs font-bold transition shadow-xs inline-flex items-center space-x-1.5" data-target="mother_photo_upload" data-target-preview="mother_photo_preview" data-target-placeholder="mother_photo_placeholder" data-filename="mother" data-title="Mother Photo">
                                                <i class="fa-solid fa-camera text-indigo-600"></i>
                                                <span>Webcam</span>
                                            </button>
                                            @if($student->guardian?->mother_photo)
                                            <label class="inline-flex items-center space-x-1 text-[11px] text-red-600 hover:text-red-700 cursor-pointer bg-red-50 hover:bg-red-100 border border-red-200 px-2.5 py-1 rounded-lg transition">
                                                <input type="checkbox" name="remove_mother_photo" value="1" class="rounded text-red-600">
                                                <span>Remove</span>
                                            </label>
                                            @endif
                                        </div>
                                        <div id="mother_photo_feedback" class="text-[11px] text-slate-400">Mother passport photograph (optional, up to 5MB)</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Contact & Address -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">Parent Portal Email</label>
                            <input type="email" name="parent_email" value="{{ old('parent_email', $student->guardian?->parent_email) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                        </div>
                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">Emergency Contact Name</label>
                            <input type="text" name="emergency_contact_name" value="{{ old('emergency_contact_name', $student->guardian?->emergency_contact_name) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                        </div>
                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">Emergency Phone</label>
                            <input type="text" name="emergency_contact_phone" value="{{ old('emergency_contact_phone', $student->guardian?->emergency_contact_phone) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-mono focus:bg-white focus:outline-blue-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">Current Postal Address</label>
                            <textarea name="current_address" rows="3" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">{{ old('current_address', $student->current_address ?: $student->guardian?->guardian_address) }}</textarea>
                        </div>
                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">Permanent Hometown Address</label>
                            <textarea name="permanent_address" rows="3" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">{{ old('permanent_address', $student->permanent_address ?: $student->guardian?->address) }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- ==========================================
                     TAB 4: HEALTH, BANK & CUSTOM FIELDS
                     ========================================== -->
                <div id="tab-health" class="tab-content hidden space-y-6">
                    <div class="flex items-center space-x-2 border-b border-slate-100 pb-3">
                        <i class="fa-solid fa-heart-pulse text-rose-600 text-sm"></i>
                        <h2 class="text-sm font-bold text-slate-900">Pediatric Health, Bank Account & Custom Fields</h2>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">Height (cm)</label>
                            <input type="number" step="0.1" name="height" value="{{ old('height', $student->height) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-mono focus:bg-white focus:outline-blue-500">
                        </div>
                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">Weight (kg)</label>
                            <input type="number" step="0.1" name="weight" value="{{ old('weight', $student->weight) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-mono focus:bg-white focus:outline-blue-500">
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block font-bold text-slate-700 text-xs">Medical History, Chronic Conditions & Allergies</label>
                        <textarea name="medical_history" rows="2" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">{{ old('medical_history', $student->medical_alerts ?: $student->allergies) }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 pt-3 border-t border-slate-100">
                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">Bank Name</label>
                            <input type="text" name="bank_name" value="{{ old('bank_name', $student->bank_name) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                        </div>
                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">Bank Account Number</label>
                            <input type="text" name="bank_account_no" value="{{ old('bank_account_no', $student->bank_account_no) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-mono focus:bg-white focus:outline-blue-500">
                        </div>
                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">IFSC Code</label>
                            <input type="text" name="ifsc_code" value="{{ old('ifsc_code', $student->ifsc_code) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-mono focus:bg-white focus:outline-blue-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 pt-3 border-t border-slate-100">
                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">Citizenship No (Custom Field)</label>
                            <input type="text" name="custom_fields[citizenship_no]" value="{{ old('custom_fields.citizenship_no', $student->custom_fields['citizenship_no'] ?? '') }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-mono focus:bg-white focus:outline-blue-500">
                        </div>
                        <div class="space-y-1.5">
                            <label class="block font-bold text-slate-700 text-xs">CNIC / Registration (Custom Field)</label>
                            <input type="text" name="custom_fields[cnic]" value="{{ old('custom_fields.cnic', $student->custom_fields['cnic'] ?? '') }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs font-mono focus:bg-white focus:outline-blue-500">
                        </div>
                    </div>
                </div>

                <!-- ==========================================
                     TAB 5: VERIFICATION DOCUMENTS
                     ========================================== -->
                <div id="tab-documents" class="tab-content hidden space-y-6">
                    <div class="flex items-center space-x-2 border-b border-slate-100 pb-3">
                        <i class="fa-solid fa-file-shield text-blue-600 text-sm"></i>
                        <h2 class="text-sm font-bold text-slate-900">Student Verification Documents</h2>
                    </div>

                    <!-- Existing Documents -->
                    <div class="space-y-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Uploaded Documents ({{ $student->documents->count() }})</h3>
                        <div class="space-y-2">
                            @forelse($student->documents as $doc)
                            <div class="flex items-center justify-between p-3 bg-slate-50 rounded-xl border border-slate-200/80">
                                <div class="flex items-center space-x-3">
                                    <i class="fa-solid fa-file-pdf text-rose-500 text-lg"></i>
                                    <div>
                                        <div class="font-bold text-slate-800 text-xs">{{ $doc->name }}</div>
                                        <div class="text-[10px] text-slate-400">
                                            {{ $doc->file_size ? round($doc->file_size / 1024, 1) . ' KB' : 'Document' }} • {{ $doc->created_at->format('d M Y') }}
                                        </div>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <a href="{{ route('students.download-document', $doc->id) }}" target="_blank" class="px-2.5 py-1 text-slate-700 bg-white hover:bg-slate-100 rounded-lg border border-slate-200 text-xs font-bold transition flex items-center space-x-1">
                                        <i class="fa-solid fa-download text-[10px]"></i>
                                        <span>Download</span>
                                    </a>
                                </div>
                            </div>
                            @empty
                            <div class="text-slate-400 text-xs italic py-2">No documents currently uploaded for this student.</div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Add New Documents -->
                    <div class="pt-4 border-t border-slate-100 space-y-3">
                        <div class="flex items-center justify-between">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Attach New Documents</h3>
                            <button type="button" id="add-doc-row" class="bg-blue-50 text-blue-700 hover:bg-blue-100 font-bold px-3 py-1.5 rounded-lg text-xs transition flex items-center space-x-1">
                                <i class="fa-solid fa-plus text-[10px]"></i>
                                <span>Add File Row</span>
                            </button>
                        </div>
                        <div id="new-documents-container" class="space-y-3">
                            <div class="doc-row grid grid-cols-1 md:grid-cols-2 gap-4 p-3 bg-slate-50/60 rounded-xl border border-slate-200/60">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Document Title</label>
                                    <input type="text" name="documents[0][name]" placeholder="e.g. Birth Certificate / Aadhaar Scan" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs focus:outline-blue-500">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Upload File (PDF / Images up to 10MB)</label>
                                    <input type="file" name="documents[0][file]" accept=".pdf,.png,.jpg,.jpeg,.doc,.docx" class="text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom Action Footer -->
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between">
                <a href="{{ route('students.show', $student->id) }}" class="text-slate-500 hover:text-slate-800 text-xs font-bold transition">Cancel</a>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-6 py-2.5 rounded-xl shadow-xs transition flex items-center space-x-2">
                    <i class="fa-solid fa-check"></i>
                    <span>Save Changes</span>
                </button>
            </div>
        </div>
    </form>
</div>

<!-- ========================================================
     WEBCAM CAPTURE MODAL
     ======================================================== -->
<div class="modal fade" id="webcamModal" tabindex="-1" role="dialog" aria-labelledby="webcamModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content rounded-2xl overflow-hidden border-0 shadow-2xl">
            <div class="modal-header bg-gradient-to-r from-blue-600 to-indigo-600 text-white px-6 py-4 flex items-center justify-between">
                <h5 class="modal-title font-bold text-base flex items-center space-x-2" id="webcamModalLabel">
                    <i class="fa-solid fa-camera"></i>
                    <span>Take Photo</span>
                </h5>
                <button type="button" class="close text-white hover:text-slate-200 text-2xl font-light leading-none" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-6 bg-slate-900 text-white">
                <div id="webcam-error" class="alert alert-warning bg-amber-500 text-slate-900 p-3 rounded-xl text-xs font-bold mb-3 d-none"></div>

                <div class="text-center rounded-xl overflow-hidden bg-black flex items-center justify-center min-h-[340px]" id="webcam-stage">
                    <video id="webcam-video" autoplay playsinline muted class="w-full max-h-[60vh] object-contain" style="transform: scaleX(-1);"></video>
                    <img id="webcam-still" src="" alt="Captured Photo" class="w-full max-h-[60vh] object-contain d-none">
                </div>

                <div id="webcam-device-wrap" class="mt-4 d-none">
                    <label class="block text-xs text-slate-400 font-semibold mb-1">Select Camera Device</label>
                    <select id="webcam-device" class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-200 focus:outline-blue-500"></select>
                </div>
            </div>
            <div class="modal-footer bg-slate-800 border-t border-slate-700 px-6 py-3 flex items-center justify-between">
                <button type="button" class="bg-slate-700 hover:bg-slate-600 text-slate-300 font-bold px-4 py-2 rounded-xl text-xs transition" data-dismiss="modal">
                    Cancel
                </button>
                <div class="flex items-center space-x-2">
                    <button type="button" id="webcam-retake" class="bg-slate-700 hover:bg-slate-600 text-slate-200 font-bold px-4 py-2 rounded-xl text-xs transition d-none">
                        <i class="fa-solid fa-rotate-right mr-1.5"></i>
                        <span>Retake</span>
                    </button>
                    <button type="button" id="webcam-capture" class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-5 py-2 rounded-xl text-xs shadow-md transition flex items-center space-x-1.5">
                        <i class="fa-solid fa-camera"></i>
                        <span>Capture Frame</span>
                    </button>
                    <button type="button" id="webcam-use" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-5 py-2 rounded-xl text-xs shadow-md transition flex items-center space-x-1.5 d-none">
                        <i class="fa-solid fa-check"></i>
                        <span>Use This Photo</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // ----------------------------------------------------
    // 1. Live Photo Previews & Validation
    // ----------------------------------------------------
    function bindPhotoPreview(inputId, previewId, placeholderId, feedbackId, removeCheckName) {
        var input = document.getElementById(inputId);
        var preview = document.getElementById(previewId);
        var placeholder = placeholderId ? document.getElementById(placeholderId) : null;
        var feedback = feedbackId ? document.getElementById(feedbackId) : null;
        var removeCheck = removeCheckName ? document.querySelector('input[name="' + removeCheckName + '"]') : null;
        if (!input || !preview) return;

        var allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp', 'image/bmp'];
        var maxSizeBytes = 5 * 1024 * 1024; // 5MB

        input.addEventListener('change', function(e) {
            var file = e.target.files[0];
            if (!file) return;

            if (allowedTypes.indexOf(file.type) === -1 && !file.type.startsWith('image/')) {
                if (feedback) {
                    feedback.className = 'text-[11px] text-red-500 font-bold';
                    feedback.innerHTML = '<i class="fa-solid fa-circle-exclamation mr-1"></i> "' + file.name + '" is not an allowed image format.';
                }
                input.value = '';
                return;
            }

            if (file.size > maxSizeBytes) {
                if (feedback) {
                    feedback.className = 'text-[11px] text-red-500 font-bold';
                    feedback.innerHTML = '<i class="fa-solid fa-circle-exclamation mr-1"></i> File too large (' + (file.size / (1024 * 1024)).toFixed(1) + 'MB). Max is 5MB.';
                }
                input.value = '';
                return;
            }

            var reader = new FileReader();
            reader.onload = function(evt) {
                preview.src = evt.target.result;
                preview.classList.remove('hidden');
                preview.style.opacity = '1';
                preview.style.filter = 'none';
                if (placeholder) placeholder.classList.add('hidden');
                if (removeCheck) removeCheck.checked = false;

                if (feedback) {
                    feedback.className = 'text-[11px] text-emerald-600 font-bold';
                    feedback.innerHTML = '<i class="fa-solid fa-circle-check mr-1"></i> New photo selected: ' + file.name + ' (' + (file.size / 1024).toFixed(0) + ' KB)';
                }
            };
            reader.readAsDataURL(file);
        });

        if (removeCheck) {
            removeCheck.addEventListener('change', function() {
                if (this.checked) {
                    preview.style.opacity = '0.35';
                    preview.style.filter = 'grayscale(100%)';
                    if (feedback) {
                        feedback.className = 'text-[11px] text-red-500 font-bold';
                        feedback.innerHTML = '<i class="fa-solid fa-trash-can mr-1"></i> Photo will be permanently removed upon saving.';
                    }
                } else {
                    preview.style.opacity = '1';
                    preview.style.filter = 'none';
                    if (feedback) {
                        feedback.className = 'text-[11px] text-slate-400';
                        feedback.textContent = 'Photo kept.';
                    }
                }
            });
        }
    }

    bindPhotoPreview('photo_upload', 'photo_preview', 'photo_placeholder', 'photo_feedback', 'remove_photo');
    bindPhotoPreview('father_photo_upload', 'father_photo_preview', 'father_photo_placeholder', 'father_photo_feedback', 'remove_father_photo');
    bindPhotoPreview('mother_photo_upload', 'mother_photo_preview', 'mother_photo_placeholder', 'mother_photo_feedback', 'remove_mother_photo');

    // ----------------------------------------------------
    // 2. Webcam Capture System
    // ----------------------------------------------------
    (function() {
        var stream = null;
        var targetInputId = null;
        var targetPreviewId = null;
        var targetPlaceholderId = null;
        var fileBaseName = 'photo';
        var capturedBlob = null;

        function el(id) { return document.getElementById(id); }

        function showError(msg) {
            var box = el('webcam-error');
            box.textContent = msg;
            box.classList.remove('d-none');
            el('webcam-stage').classList.add('d-none');
            el('webcam-capture').classList.add('d-none');
        }

        function stopStream() {
            if (!stream) return;
            stream.getTracks().forEach(function(track) { track.stop(); });
            stream = null;
        }

        function resetModal() {
            capturedBlob = null;
            el('webcam-error').classList.add('d-none');
            el('webcam-stage').classList.remove('d-none');
            el('webcam-video').classList.remove('d-none');
            el('webcam-still').classList.add('d-none');
            el('webcam-capture').classList.remove('d-none');
            el('webcam-retake').classList.add('d-none');
            el('webcam-use').classList.add('d-none');
        }

        function start(deviceId) {
            stopStream();
            var constraints = {
                video: deviceId
                    ? { deviceId: { exact: deviceId } }
                    : { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 720 } }
            };

            return navigator.mediaDevices.getUserMedia(constraints).then(function(media) {
                stream = media;
                el('webcam-video').srcObject = media;
                return listDevices();
            }).catch(function(err) {
                showError('Could not start camera: ' + err.message);
            });
        }

        function listDevices() {
            if (!navigator.mediaDevices.enumerateDevices) return;
            return navigator.mediaDevices.enumerateDevices().then(function(devices) {
                var cameras = devices.filter(function(d) { return d.kind === 'videoinput'; });
                if (cameras.length <= 1) return;

                var select = el('webcam-device');
                select.innerHTML = '';
                cameras.forEach(function(c, i) {
                    var opt = document.createElement('option');
                    opt.value = c.deviceId;
                    opt.textContent = c.label || ('Camera ' + (i + 1));
                    select.appendChild(opt);
                });
                el('webcam-device-wrap').classList.remove('d-none');
            });
        }

        function capture() {
            var video = el('webcam-video');
            if (!video || !video.videoWidth) return;

            var canvas = document.createElement('canvas');
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            var ctx = canvas.getContext('2d');
            ctx.translate(canvas.width, 0);
            ctx.scale(-1, 1);
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

            canvas.toBlob(function(blob) {
                capturedBlob = blob;
                el('webcam-still').src = canvas.toDataURL('image/jpeg', 0.9);
                el('webcam-video').classList.add('d-none');
                el('webcam-still').classList.remove('d-none');
                el('webcam-capture').classList.add('d-none');
                el('webcam-retake').classList.remove('d-none');
                el('webcam-use').classList.remove('d-none');
            }, 'image/jpeg', 0.9);
        }

        function useCapture() {
            var input = el(targetInputId);
            if (!capturedBlob || !input) return;

            var file = new File([capturedBlob], fileBaseName + '-' + Date.now() + '.jpg', {
                type: 'image/jpeg',
                lastModified: Date.now()
            });

            if (window.DataTransfer) {
                var transfer = new DataTransfer();
                transfer.items.add(file);
                input.files = transfer.files;
            }

            input.dispatchEvent(new Event('change', { bubbles: true }));
            $('#webcamModal').modal('hide');
        }

        var supported = !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia);
        document.querySelectorAll('.js-webcam-open').forEach(function(button) {
            if (!supported) {
                button.disabled = true;
                button.title = 'Camera capture requires a secure context (HTTPS/localhost).';
                return;
            }

            button.addEventListener('click', function() {
                targetInputId = button.getAttribute('data-target');
                targetPreviewId = button.getAttribute('data-target-preview');
                targetPlaceholderId = button.getAttribute('data-target-placeholder');
                fileBaseName = button.getAttribute('data-filename') || 'photo';
                el('webcamModalLabel').innerHTML = '<i class="fa-solid fa-camera mr-2"></i>' + (button.getAttribute('data-title') || 'Take Photo');

                resetModal();
                $('#webcamModal').modal('show');
                start(null);
            });
        });

        if (supported) {
            el('webcam-capture').addEventListener('click', capture);
            el('webcam-use').addEventListener('click', useCapture);
            el('webcam-retake').addEventListener('click', resetModal);
            el('webcam-device').addEventListener('change', function() {
                resetModal();
                start(this.value);
            });

            $('#webcamModal').on('hidden.bs.modal', function() {
                stopStream();
                el('webcam-video').srcObject = null;
                capturedBlob = null;
            });
        }
    })();

    // ----------------------------------------------------
    // 3. Tab switching
    // ----------------------------------------------------
    const tabBtns = document.querySelectorAll('.tab-btn');
    const tabContents = document.querySelectorAll('.tab-content');

    tabBtns.forEach(btn => {
        btn.addEventListener('click', function () {
            const target = this.getAttribute('data-tab');

            tabBtns.forEach(b => {
                b.classList.remove('text-blue-600', 'border-blue-600');
                b.classList.add('text-slate-500', 'border-transparent');
            });
            this.classList.add('text-blue-600', 'border-blue-600');
            this.classList.remove('text-slate-500', 'border-transparent');

            tabContents.forEach(tc => tc.classList.add('hidden'));
            const targetEl = document.getElementById(target);
            if (targetEl) targetEl.classList.remove('hidden');
        });
    });

    // Dynamic Class -> Sections selector
    const classSelect = document.getElementById('edit_class_id');
    const sectionSelect = document.getElementById('edit_section_id');
    const classesData = @json($classes);

    if (classSelect && sectionSelect) {
        classSelect.addEventListener('change', function () {
            const selectedClassId = parseInt(this.value);
            const foundClass = classesData.find(c => c.id === selectedClassId);

            sectionSelect.innerHTML = '';
            if (foundClass && foundClass.sections) {
                foundClass.sections.forEach(sec => {
                    const opt = document.createElement('option');
                    opt.value = sec.id;
                    opt.textContent = sec.name;
                    sectionSelect.appendChild(opt);
                });
            }
        });
    }

    // Dynamic document row adder
    let docIndex = 1;
    const addDocBtn = document.getElementById('add-doc-row');
    const docContainer = document.getElementById('new-documents-container');

    if (addDocBtn && docContainer) {
        addDocBtn.addEventListener('click', function () {
            const row = document.createElement('div');
            row.className = 'doc-row grid grid-cols-1 md:grid-cols-2 gap-4 p-3 bg-slate-50/60 rounded-xl border border-slate-200/60 relative';
            row.innerHTML = `
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Document Title</label>
                    <input type="text" name="documents[${docIndex}][name]" placeholder="e.g. Migration Certificate" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs focus:outline-blue-500">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Upload File</label>
                    <input type="file" name="documents[${docIndex}][file]" accept=".pdf,.png,.jpg,.jpeg,.doc,.docx" class="text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700">
                </div>
            `;
            docContainer.appendChild(row);
            docIndex++;
        });
    }
});
</script>
@endsection
