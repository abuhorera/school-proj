@extends('layouts.app')

@section('title', 'Student Admission Wizard')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    /* ── Nav Pills (Vertical Tab Sidebar) ── */
    .nav-pills-custom .nav-link {
        color: #4b5563;
        background: #fff;
        border: 1px solid #e5e7eb;
        border-left: 4px solid transparent;
        border-radius: 0.5rem;
        margin-bottom: 0.5rem;
        padding: 0.75rem 1rem;
        font-weight: 600;
        font-size: 0.875rem;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .nav-pills-custom .nav-link:hover {
        background: var(--tpl-primary-soft, #eef2ff);
        border-left-color: var(--tpl-primary-border, #c7d2fe);
        color: var(--tpl-primary-deep, #4338ca);
    }
    .nav-pills-custom .nav-link.active {
        color: #fff;
        background: var(--tpl-primary, #4f46e5);
        border-color: var(--tpl-primary, #4f46e5);
        border-left-color: var(--tpl-primary-deep, #3730a3);
        box-shadow: 0 4px 12px var(--tpl-primary-shadow, rgba(79, 70, 229, 0.3));
    }
    .nav-pills-custom .nav-link i {
        width: 20px;
        text-align: center;
        margin-right: 8px;
    }
    .nav-pills-custom .nav-link .pw-tab-error-count {
        background: #ef4444;
        color: #fff;
        border-radius: 9999px;
        font-size: 0.72rem;
        font-weight: 700;
        padding: 1px 7px;
    }

    /* ── Section Headers ── */
    .section-header {
        background: var(--tpl-primary-soft, #f0f4ff);
        padding: 12px 18px;
        border-radius: 10px;
        border-left: 5px solid var(--tpl-primary, #4f46e5);
        color: var(--tpl-primary-deep, #3730a3);
        font-weight: 700;
        text-transform: uppercase;
        font-size: 0.95rem;
        letter-spacing: 0.03em;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
    }
    .section-header i {
        margin-right: 12px;
        font-size: 1.2rem;
        opacity: 0.9;
    }
    .section-header.header-danger {
        border-left-color: #ef4444;
        color: #b91c1c;
        background: #fef2f2;
    }
    .section-header.header-warning {
        border-left-color: #f59e0b;
        color: #b45309;
        background: #fffbeb;
    }
    .section-header.header-success {
        border-left-color: #10b981;
        color: #047857;
        background: #ecfdf5;
    }

    /* ── Sub-Section Headers ── */
    .sub-section-header {
        display: flex;
        align-items: center;
        padding: 8px 14px;
        margin-top: 1.5rem;
        margin-bottom: 1rem;
        border-radius: 8px;
        border-left: 4px solid var(--tpl-primary, #4f46e5);
        background: #f8fafc;
        font-weight: 600;
        font-size: 0.875rem;
        color: #334155;
    }
    .sub-section-header i {
        margin-right: 10px;
        opacity: 0.8;
    }
    .sub-section-header.sub-primary   { border-left-color: #4f46e5; color: #3730a3; background: #f5f3ff; }
    .sub-section-header.sub-danger    { border-left-color: #ef4444; color: #b91c1c; background: #fef2f2; }
    .sub-section-header.sub-info      { border-left-color: #0284c7; color: #0369a1; background: #f0f9ff; }
    .sub-section-header.sub-warning   { border-left-color: #f59e0b; color: #b45309; background: #fffbeb; }
    .sub-section-header.sub-secondary { border-left-color: #64748b; color: #334155; background: #f8fafc; }

    /* ── Photo Upload Boxes ── */
    .photo-upload-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 1rem 1.25rem;
        margin-top: 0.5rem;
    }
    .photo-upload-box .photo-circle {
        width: 84px;
        height: 84px;
        object-fit: cover;
        border-radius: 50%;
        border: 3px solid #e2e8f0;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    .photo-upload-box .photo-placeholder {
        width: 84px;
        height: 84px;
        border-radius: 50%;
        background: #e2e8f0;
        color: #94a3b8;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        border: 3px solid #cbd5e1;
    }

    /* ── Photo Feedback ── */
    .photo-upload-feedback {
        font-size: 0.8rem;
        padding: 6px 12px;
        border-radius: 6px;
        margin-top: 8px;
        font-weight: 500;
    }
    .photo-upload-error {
        background: #fef2f2;
        color: #dc2626;
        border: 1px solid #fecaca;
    }
    .photo-upload-success {
        background: #f0fdf4;
        color: #16a34a;
        border: 1px solid #bbf7d0;
    }

    /* ── Fee Group Checkbox Item ── */
    .fee-group-item {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 14px;
        transition: all 0.2s ease;
        display: flex;
        align-items: flex-start;
        gap: 12px;
    }
    .fee-group-item:hover {
        border-color: #818cf8;
        background: #f5f3ff;
    }

    /* ── Live Validation & Field States ── */
    .pw-field-error {
        font-size: 0.8rem;
        font-weight: 500;
        color: #dc2626;
        margin-top: 0.35rem;
    }
    .pw-live-feedback {
        font-size: 0.8rem;
        margin-top: 0.35rem;
        line-height: 1.4;
    }
    .pw-live-feedback.is-checking { color: #64748b; }
    .pw-live-feedback.is-ok       { color: #16a34a; font-weight: 600; }
    .pw-live-feedback.is-taken    { color: #dc2626; font-weight: 600; }
    .pw-live-feedback.is-warn     { color: #d97706; font-weight: 600; }
    .pw-live-feedback.is-info {
        color: #0369a1;
        background: #f0f9ff;
        border: 1px solid #bae6fd;
        border-left: 4px solid #0284c7;
        border-radius: 8px;
        padding: 10px 14px;
        font-weight: 400;
    }
    .pw-live-feedback .pw-live-action {
        margin-top: 0.5rem;
        display: inline-block;
    }
    .form-group.pw-live-taken input, .form-group.pw-live-taken select { border-color: #ef4444 !important; }
    .form-group.pw-live-ok input, .form-group.pw-live-ok select { border-color: #22c55e !important; }

    /* ── Wizard Actions Bar ── */
    .wizard-actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 2rem;
        padding-top: 1.25rem;
        border-top: 1px solid #e2e8f0;
    }

    /* Select2 Tweaks */
    .select2-container .select2-selection--single {
        height: 42px !important;
        border-radius: 0.5rem !important;
        border-color: #cbd5e1 !important;
        display: flex;
        align-items: center;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 40px !important;
        padding-left: 12px !important;
        color: #1e293b !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 40px !important;
        right: 10px !important;
    }

    /* ── Admit Student Submit Button Contrast & Accessibility ── */
    #final-submit-btn {
        background-color: #059669 !important;
        background-image: none !important;
        color: #ffffff !important;
        border: 1px solid #047857 !important;
        font-weight: 700 !important;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    }
    #final-submit-btn:hover {
        background-color: #047857 !important;
        border-color: #065f46 !important;
        color: #ffffff !important;
        box-shadow: 0 6px 14px rgba(4, 120, 87, 0.35) !important;
    }
    #final-submit-btn:focus, #final-submit-btn:active {
        background-color: #065f46 !important;
        color: #ffffff !important;
        outline: 2px solid #34d399 !important;
        outline-offset: 2px !important;
    }
    #final-submit-btn i, #final-submit-btn span {
        color: #ffffff !important;
    }
    #final-submit-btn:disabled {
        opacity: 0.75 !important;
        cursor: not-allowed !important;
        background-color: #059669 !important;
        color: #ffffff !important;
    }
</style>
@endpush

@section('content')
<div class="space-y-6">
    <!-- Student SIS Subnav -->
    @include('students.partials.subnav')

    <!-- Header & Breadcrumb -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between pb-3 border-b border-slate-200 gap-3">
        <div>
            <div class="flex items-center space-x-2 text-xs font-semibold text-slate-500 mb-1">
                <a href="{{ route('students.dashboard') }}" class="hover:text-blue-600 transition">SIS</a>
                <span>&bull;</span>
                <a href="{{ route('students.index') }}" class="hover:text-blue-600 transition">Students</a>
                <span>&bull;</span>
                <span class="text-blue-600">Admission Wizard</span>
            </div>
            <h1 class="text-2xl font-black text-slate-800 tracking-tight flex items-center space-x-2.5">
                <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-blue-600 to-indigo-600 text-white flex items-center justify-center text-base shadow-sm">
                    <i class="fa-solid fa-user-plus"></i>
                </span>
                <span>Student Admission</span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">Multi-step SIS enrollment wizard with instant duplicate detection, webcam capture, parent linkage and fee assignment</p>
        </div>
        <div class="flex items-center space-x-3">
            <button type="button" class="text-xs font-bold text-slate-600 hover:text-slate-900 bg-white border border-slate-200 px-3.5 py-2 rounded-xl shadow-xs transition flex items-center space-x-1.5" data-toggle="modal" data-target="#guideModal">
                <i class="fa-solid fa-circle-question text-blue-500"></i>
                <span>Admission Guide</span>
            </button>
            <a href="{{ route('students.index') }}" class="text-xs font-bold text-slate-600 hover:text-slate-900 bg-white border border-slate-200 px-3.5 py-2 rounded-xl shadow-xs transition flex items-center space-x-1.5">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Directory</span>
            </a>
        </div>
    </div>

    <!-- Error Alert Box (Dynamic Client / Server) -->
    <div id="student-form-errors" class="alert alert-danger bg-red-50 border border-red-200 text-red-800 rounded-2xl p-4 shadow-xs" style="display: none;">
        <p class="font-bold flex items-center space-x-2 mb-2">
            <i class="fa-solid fa-triangle-exclamation text-red-600"></i>
            <span class="error-summary-title">Please correct the highlighted issues:</span>
        </p>
        <ul class="list-disc list-inside text-xs space-y-1 font-medium error-summary-list"></ul>
    </div>
    <div id="student-form-alert" class="alert alert-danger bg-red-50 border border-red-200 text-red-800 rounded-2xl p-4 shadow-xs" style="display: none;"></div>

    @if(session('success'))
    <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl p-4 shadow-xs flex items-center space-x-3 text-xs">
        <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
        <span class="font-bold">{{ session('success') }}</span>
    </div>
    @endif

    <!-- Main Wizard Row -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left Column: Progress & Nav Pills -->
        <div class="lg:col-span-3 space-y-4 sticky top-20">
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs space-y-4">
                <!-- Progress Header -->
                <div>
                    <div class="flex items-center justify-between text-xs font-bold text-slate-700 mb-1.5">
                        <span>Admission Progress</span>
                        <span id="progress-percent-label" class="text-blue-600">20%</span>
                    </div>
                    <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                        <div id="form-progress-bar" class="bg-gradient-to-r from-blue-500 to-indigo-600 h-2 rounded-full transition-all duration-300" style="width: 20%;"></div>
                    </div>
                </div>

                <!-- Navigation Tabs (Pills) -->
                <div class="nav flex-column nav-pills nav-pills-custom" id="v-pills-tab" role="tablist" aria-orientation="vertical">
                    <a class="nav-link active" id="v-pills-academic-tab" data-toggle="pill" href="#v-pills-academic" role="tab" aria-controls="v-pills-academic" aria-selected="true">
                        <span class="flex items-center">
                            <i class="fa-solid fa-graduation-cap"></i>
                            <span>1. Academic</span>
                        </span>
                        <span class="pw-tab-error-count d-none" data-tab="academic">0</span>
                    </a>
                    <a class="nav-link" id="v-pills-personal-tab" data-toggle="pill" href="#v-pills-personal" role="tab" aria-controls="v-pills-personal" aria-selected="false">
                        <span class="flex items-center">
                            <i class="fa-solid fa-user"></i>
                            <span>2. Personal Info</span>
                        </span>
                        <span class="pw-tab-error-count d-none" data-tab="personal">0</span>
                    </a>
                    <a class="nav-link" id="v-pills-parents-tab" data-toggle="pill" href="#v-pills-parents" role="tab" aria-controls="v-pills-parents" aria-selected="false">
                        <span class="flex items-center">
                            <i class="fa-solid fa-user-group"></i>
                            <span>3. Parents</span>
                        </span>
                        <span class="pw-tab-error-count d-none" data-tab="parents">0</span>
                    </a>
                    <a class="nav-link" id="v-pills-health-tab" data-toggle="pill" href="#v-pills-health" role="tab" aria-controls="v-pills-health" aria-selected="false">
                        <span class="flex items-center">
                            <i class="fa-solid fa-heart-pulse"></i>
                            <span>4. Health & Bank</span>
                        </span>
                        <span class="pw-tab-error-count d-none" data-tab="health">0</span>
                    </a>
                    <a class="nav-link" id="v-pills-other-tab" data-toggle="pill" href="#v-pills-other" role="tab" aria-controls="v-pills-other" aria-selected="false">
                        <span class="flex items-center">
                            <i class="fa-solid fa-folder-open"></i>
                            <span>5. Fees & Docs</span>
                        </span>
                        <span class="pw-tab-error-count d-none" data-tab="other">0</span>
                    </a>
                </div>
            </div>

            <!-- Quick Tips Box -->
            <div class="bg-gradient-to-br from-indigo-50/60 to-blue-50/60 p-4 rounded-2xl border border-indigo-100/80 shadow-xs space-y-2 text-xs">
                <h4 class="font-bold text-indigo-900 flex items-center space-x-1.5">
                    <i class="fa-solid fa-lightbulb text-amber-500"></i>
                    <span>Pro Admission Tips</span>
                </h4>
                <ul class="text-slate-600 space-y-1.5 pl-4 list-disc text-[11px] leading-relaxed">
                    <li>Click <strong>Auto</strong> on Admission or Roll No to let the system generate sequence.</li>
                    <li>Use <strong>Take with Webcam</strong> for instant student or parent ID photos.</li>
                    <li>Enter parent phone to auto-detect if siblings already study here!</li>
                    <li>Pre-assign active fee groups directly during admission.</li>
                </ul>
            </div>
        </div>

        <!-- Right Column: Multi-Step Form Panes -->
        <div class="lg:col-span-9">
            <form id="student-admission-form" method="POST" action="{{ route('students.store') }}" enctype="multipart/form-data" class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200 shadow-xs">
                @csrf

                <div class="tab-content" id="v-pills-tabContent">
                    <!-- ========================================================
                         TAB 1: ACADEMIC DETAILS
                         ======================================================== -->
                    <div class="tab-pane fade show active" id="v-pills-academic" role="tabpanel" aria-labelledby="v-pills-academic-tab">
                        <h5 class="section-header">
                            <i class="fa-solid fa-graduation-cap"></i>
                            <span>Academic Enrollment Details</span>
                        </h5>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <!-- Admission No -->
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">
                                    Admission No <span class="text-red-500">*</span>
                                </label>
                                <div class="flex rounded-xl shadow-xs overflow-hidden">
                                    <input type="text" name="admission_no" id="admission_no" value="{{ old('admission_no', $nextAdmissionNo) }}" required data-live-check="admission_no" class="flex-1 bg-slate-50 border border-slate-200 px-3.5 py-2.5 font-mono font-bold text-blue-600 focus:bg-white focus:outline-blue-500 text-sm">
                                    <button type="button" id="btn-generate-admission" class="bg-slate-100 hover:bg-slate-200 text-slate-700 border border-l-0 border-slate-200 px-3.5 text-xs font-bold transition flex items-center space-x-1">
                                        <i class="fa-solid fa-wand-magic-sparkles text-blue-500"></i>
                                        <span>Auto</span>
                                    </button>
                                </div>
                                <div class="pw-live-feedback"></div>
                            </div>

                            <!-- Roll Number -->
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">
                                    Roll Number <span class="text-red-500">*</span>
                                </label>
                                <div class="flex rounded-xl shadow-xs overflow-hidden">
                                    <input type="text" name="roll_no" id="roll_no" value="{{ old('roll_no') }}" placeholder="e.g. 101" required data-live-check="roll_no" class="flex-1 bg-slate-50 border border-slate-200 px-3.5 py-2.5 font-mono focus:bg-white focus:outline-blue-500 text-sm">
                                    <button type="button" id="btn-generate-roll" class="bg-slate-100 hover:bg-slate-200 text-slate-700 border border-l-0 border-slate-200 px-3.5 text-xs font-bold transition flex items-center space-x-1">
                                        <i class="fa-solid fa-arrow-down-1-9 text-blue-500"></i>
                                        <span>Auto</span>
                                    </button>
                                </div>
                                <div class="pw-live-feedback"></div>
                            </div>

                            <!-- Admission Date -->
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Admission Date</label>
                                <input type="date" name="admission_date" value="{{ old('admission_date', date('Y-m-d')) }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-800 text-xs focus:bg-white focus:outline-blue-500">
                            </div>

                            <!-- Class -->
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">
                                    Class <span class="text-red-500">*</span>
                                </label>
                                <select name="school_class_id" id="school_class_id" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-800 text-xs focus:bg-white focus:outline-blue-500">
                                    <option value="">-- Select Class --</option>
                                    @foreach($classes as $c)
                                    <option value="{{ $c->id }}" {{ old('school_class_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Section -->
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">
                                    Section <span class="text-red-500">*</span>
                                </label>
                                <select name="section_id" id="section_id" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-800 text-xs focus:bg-white focus:outline-blue-500">
                                    <option value="">-- Select Class First --</option>
                                </select>
                            </div>
                        </div>

                        <!-- Previous School Details Sub-Section -->
                        <div class="sub-section-header sub-secondary">
                            <i class="fa-solid fa-clock-rotate-left"></i>
                            <span>Previous School & Financial Carry Forward</span>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Previous School Name & Details</label>
                                <textarea name="previous_school_details" rows="3" placeholder="Enter last school attended, board, TC number, transfer remarks..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-800 text-xs focus:bg-white focus:outline-blue-500">{{ old('previous_school_details') }}</textarea>
                            </div>
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Opening Due Balance (If Any)</label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 font-bold">₹</span>
                                    <input type="number" step="0.01" name="opening_due_balance" value="{{ old('opening_due_balance', 0) }}" placeholder="0.00" class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-8 pr-3.5 py-2.5 font-mono text-slate-800 text-xs focus:bg-white focus:outline-blue-500">
                                </div>
                                <span class="text-[11px] text-slate-400">Arrears or opening dues carried over from previous academic cycle</span>
                            </div>
                        </div>

                        <!-- Wizard Bottom Navigation -->
                        <div class="wizard-actions">
                            <div></div>
                            <button type="button" class="btn-next bg-blue-600 hover:bg-blue-700 text-white font-bold px-6 py-2.5 rounded-xl shadow-xs transition flex items-center space-x-2 text-xs">
                                <span>Personal Particulars</span>
                                <i class="fa-solid fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>

                    <!-- ========================================================
                         TAB 2: PERSONAL INFO
                         ======================================================== -->
                    <div class="tab-pane fade" id="v-pills-personal" role="tabpanel" aria-labelledby="v-pills-personal-tab">
                        <h5 class="section-header">
                            <i class="fa-solid fa-user"></i>
                            <span>Candidate Personal Profile</span>
                        </h5>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">
                                    First Name <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="first_name" id="first_name" value="{{ old('first_name') }}" required placeholder="e.g. Aarav" data-live-check="duplicate_student" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                                <div class="pw-live-feedback"></div>
                            </div>
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Middle Name</label>
                                <input type="text" name="middle_name" id="middle_name" value="{{ old('middle_name') }}" placeholder="e.g. Kumar" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                            </div>
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Last Name</label>
                                <input type="text" name="last_name" id="last_name" value="{{ old('last_name') }}" placeholder="e.g. Sharma" data-live-check="duplicate_student" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 pt-4">
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">
                                    Gender <span class="text-red-500">*</span>
                                </label>
                                <select name="gender" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                                    <option value="Male" {{ old('gender', 'Male') == 'Male' ? 'selected' : '' }}>Male</option>
                                    <option value="Female" {{ old('gender') == 'Female' ? 'selected' : '' }}>Female</option>
                                    <option value="Other" {{ old('gender') == 'Other' ? 'selected' : '' }}>Other</option>
                                </select>
                            </div>
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">
                                    Date of Birth <span class="text-red-500">*</span>
                                </label>
                                <input type="date" name="date_of_birth" id="date_of_birth" value="{{ old('date_of_birth', '2015-05-10') }}" required data-live-check="duplicate_student" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                                <div class="pw-live-feedback"></div>
                            </div>
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Category / Quota</label>
                                <select name="student_category_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                                    <option value="">General Quota</option>
                                    @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ old('student_category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-4 gap-5 pt-4">
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Student House</label>
                                <select name="student_house_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                                    <option value="">No House Assigned</option>
                                    @foreach($houses as $h)
                                    <option value="{{ $h->id }}" {{ old('student_house_id') == $h->id ? 'selected' : '' }}>{{ $h->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Blood Group</label>
                                <select name="blood_group" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                                    <option value="">Select</option>
                                    @foreach(['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'] as $bg)
                                    <option value="{{ $bg }}" {{ old('blood_group') == $bg ? 'selected' : '' }}>{{ $bg }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Religion</label>
                                <select name="religion" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                                    <option value="">Select</option>
                                    @foreach(['Hindu', 'Muslim', 'Christian', 'Sikh', 'Jain', 'Buddhist', 'Other'] as $rel)
                                    <option value="{{ $rel }}" {{ old('religion') == $rel ? 'selected' : '' }}>{{ $rel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Aadhaar / National ID</label>
                                <input type="text" name="national_id_number" value="{{ old('national_id_number') }}" placeholder="12-digit Aadhaar / ID" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500 font-mono">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 pt-4">
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Mother Tongue</label>
                                <input type="text" name="mother_tongue" value="{{ old('mother_tongue') }}" placeholder="e.g. Hindi, English, Punjabi" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                            </div>
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Place of Birth</label>
                                <input type="text" name="place_of_birth" value="{{ old('place_of_birth') }}" placeholder="City, State" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                            </div>
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Nationality</label>
                                <input type="text" name="nationality" value="{{ old('nationality', 'Indian') }}" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 pt-4">
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Student Phone (Optional)</label>
                                <input type="tel" name="student_phone" value="{{ old('student_phone') }}" placeholder="e.g. 9876543210" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500 font-mono">
                            </div>
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Student Email (Optional Login)</label>
                                <input type="email" name="student_email" id="student_email" value="{{ old('student_email') }}" placeholder="student@school.edu" data-live-check="student_email" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                                <div class="pw-live-feedback"></div>
                            </div>
                        </div>

                        <!-- Student Photo with Live Preview & Webcam -->
                        <div class="photo-upload-box mt-6">
                            <label class="block font-bold text-slate-700 text-xs mb-3">Student Photograph</label>
                            <div class="flex flex-col sm:flex-row items-center gap-5">
                                <div class="relative">
                                    <img id="photo_preview" src="" alt="Student Preview" class="photo-circle d-none">
                                    <div id="photo_placeholder" class="photo-placeholder">
                                        <i class="fa-solid fa-user"></i>
                                    </div>
                                </div>
                                <div class="flex-1 space-y-2.5 w-full">
                                    <div class="flex flex-wrap items-center gap-2.5">
                                        <label class="bg-white border border-slate-200 hover:bg-slate-50 px-4 py-2 rounded-xl text-xs font-bold text-slate-700 cursor-pointer shadow-xs transition inline-flex items-center space-x-1.5">
                                            <i class="fa-solid fa-folder-open text-blue-500"></i>
                                            <span>Choose from Disk</span>
                                            <input type="file" name="photo" id="photo_upload" accept="image/*" class="hidden">
                                        </label>
                                        <button type="button" class="js-webcam-open bg-indigo-50 border border-indigo-200 hover:bg-indigo-100 text-indigo-700 px-4 py-2 rounded-xl text-xs font-bold transition shadow-xs inline-flex items-center space-x-1.5" data-target="photo_upload" data-target-preview="photo_preview" data-filename="student" data-title="Student Photo">
                                            <i class="fa-solid fa-camera text-indigo-600"></i>
                                            <span>Take with Webcam</span>
                                        </button>
                                    </div>
                                    <p class="text-[11px] text-slate-400">Accepted formats: JPG, PNG, WebP up to 5MB. Square avatar recommended.</p>
                                </div>
                            </div>
                        </div>

                        <!-- Wizard Bottom Navigation -->
                        <div class="wizard-actions">
                            <button type="button" class="btn-prev bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold px-6 py-2.5 rounded-xl transition flex items-center space-x-2 text-xs">
                                <i class="fa-solid fa-arrow-left"></i>
                                <span>Academic Details</span>
                            </button>
                            <button type="button" class="btn-next bg-blue-600 hover:bg-blue-700 text-white font-bold px-6 py-2.5 rounded-xl shadow-xs transition flex items-center space-x-2 text-xs">
                                <span>Parents & Guardians</span>
                                <i class="fa-solid fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>

                    <!-- ========================================================
                         TAB 3: PARENTS & GUARDIANS
                         ======================================================== -->
                    <div class="tab-pane fade" id="v-pills-parents" role="tabpanel" aria-labelledby="v-pills-parents-tab">
                        <h5 class="section-header">
                            <i class="fa-solid fa-user-group"></i>
                            <span>Parent & Guardian Information</span>
                        </h5>

                        <!-- Parent Mode Selector -->
                        <div class="bg-slate-50 border border-slate-200 p-4 rounded-xl mb-6">
                            <label class="block font-bold text-slate-800 text-xs mb-2.5">Parent Account Options</label>
                            <div class="flex flex-wrap gap-6 text-xs font-semibold">
                                <label class="inline-flex items-center space-x-2 cursor-pointer">
                                    <input type="radio" name="parent_type" id="parent_new" value="new" checked class="text-blue-600 focus:ring-blue-500">
                                    <span>Create New Parent / Guardian Record</span>
                                </label>
                                <label class="inline-flex items-center space-x-2 cursor-pointer">
                                    <input type="radio" name="parent_type" id="parent_existing" value="existing" class="text-blue-600 focus:ring-blue-500">
                                    <span>Link to Existing Parent Account (Sibling Link)</span>
                                </label>
                            </div>
                        </div>

                        <!-- Existing Parent Section -->
                        <div id="existing_parent_section" class="bg-indigo-50/50 border border-indigo-200 p-5 rounded-xl mb-6" style="display: none;">
                            <label class="block font-bold text-indigo-950 text-xs mb-1.5">
                                Search Existing Parent <span class="text-red-500">*</span>
                            </label>
                            <select name="existing_parent_id" id="existing_parent_selector" class="w-full select2" style="width: 100%;">
                                <option value="">Type father/mother name, phone or email to search...</option>
                            </select>
                            <span class="text-[11px] text-indigo-700 mt-2 block">
                                <i class="fa-solid fa-circle-info mr-1"></i> Selecting an existing parent will automatically inherit their parent credentials, residential address and guardian data.
                            </span>
                        </div>

                        <!-- New Parent Fields Container -->
                        <div id="new_parent_fields">
                            <!-- Guardian Is Selector -->
                            <div class="bg-slate-50/60 border border-slate-200/80 p-3.5 rounded-xl mb-5 flex items-center space-x-6 text-xs font-semibold">
                                <span class="text-slate-700 font-bold">Primary Guardian Is:</span>
                                <label class="inline-flex items-center space-x-2 cursor-pointer">
                                    <input type="radio" name="guardian_is" id="is_father" value="father" checked class="text-blue-600">
                                    <span>Father</span>
                                </label>
                                <label class="inline-flex items-center space-x-2 cursor-pointer">
                                    <input type="radio" name="guardian_is" id="is_mother" value="mother" class="text-blue-600">
                                    <span>Mother</span>
                                </label>
                                <label class="inline-flex items-center space-x-2 cursor-pointer">
                                    <input type="radio" name="guardian_is" id="is_other" value="other" class="text-blue-600">
                                    <span>Other Guardian</span>
                                </label>
                            </div>

                            <!-- Father Particulars -->
                            <div class="sub-section-header sub-primary">
                                <i class="fa-solid fa-person"></i>
                                <span>Father Particulars</span>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                                <div class="form-group space-y-1.5">
                                    <label class="block font-bold text-slate-700 text-xs">
                                        Father Name <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" name="father_name" id="father_name" value="{{ old('father_name') }}" required placeholder="Full Name" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                                </div>
                                <div class="form-group space-y-1.5">
                                    <label class="block font-bold text-slate-700 text-xs">Middle Name</label>
                                    <input type="text" name="father_middle_name" value="{{ old('father_middle_name') }}" placeholder="Middle Name" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                                </div>
                                <div class="form-group space-y-1.5">
                                    <label class="block font-bold text-slate-700 text-xs">
                                        Father Phone <span class="text-red-500">*</span>
                                    </label>
                                    <input type="tel" name="father_phone" id="father_phone" value="{{ old('father_phone') }}" required placeholder="10-digit Mobile" data-live-check="parent_phone" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500 font-mono">
                                    <div class="pw-live-feedback"></div>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 pt-3">
                                <div class="form-group space-y-1.5">
                                    <label class="block font-bold text-slate-700 text-xs">Occupation</label>
                                    <input type="text" name="father_occupation" value="{{ old('father_occupation') }}" placeholder="e.g. Business / Engineer" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                                </div>
                                <div class="form-group space-y-1.5">
                                    <label class="block font-bold text-slate-700 text-xs">Qualification</label>
                                    <input type="text" name="father_qualification" value="{{ old('father_qualification') }}" placeholder="e.g. Post Graduate" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                                </div>
                                <div class="form-group space-y-1.5">
                                    <label class="block font-bold text-slate-700 text-xs">Aadhaar No.</label>
                                    <input type="text" name="father_aadhaar" value="{{ old('father_aadhaar') }}" placeholder="12-digit Aadhaar" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500 font-mono">
                                </div>
                            </div>
                            <!-- Father Photo Box -->
                            <div class="photo-upload-box mt-3">
                                <div class="flex items-center gap-4">
                                    <img id="father_photo_preview" src="" alt="Father Preview" class="photo-circle d-none">
                                    <div id="father_photo_placeholder" class="photo-placeholder">
                                        <i class="fa-solid fa-user-tie"></i>
                                    </div>
                                    <div class="space-y-1.5">
                                        <div class="flex items-center gap-2">
                                            <label class="bg-white border border-slate-200 hover:bg-slate-50 px-3.5 py-1.5 rounded-lg text-xs font-bold text-slate-700 cursor-pointer shadow-xs transition">
                                                <span>Choose Photo</span>
                                                <input type="file" name="father_photo" id="father_photo_upload" accept="image/*" class="hidden">
                                            </label>
                                            <button type="button" class="js-webcam-open bg-indigo-50 border border-indigo-200 hover:bg-indigo-100 text-indigo-700 px-3.5 py-1.5 rounded-lg text-xs font-bold transition shadow-xs" data-target="father_photo_upload" data-target-preview="father_photo_preview" data-filename="father" data-title="Father Photo">
                                                <i class="fa-solid fa-camera mr-1"></i>Webcam
                                            </button>
                                        </div>
                                        <p class="text-[11px] text-slate-400">Father passport photograph (optional)</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Mother Particulars -->
                            <div class="sub-section-header sub-danger mt-6">
                                <i class="fa-solid fa-person-dress"></i>
                                <span>Mother Particulars</span>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                                <div class="form-group space-y-1.5">
                                    <label class="block font-bold text-slate-700 text-xs">Mother Name</label>
                                    <input type="text" name="mother_name" id="mother_name" value="{{ old('mother_name') }}" placeholder="Full Name" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                                </div>
                                <div class="form-group space-y-1.5">
                                    <label class="block font-bold text-slate-700 text-xs">Middle Name</label>
                                    <input type="text" name="mother_middle_name" value="{{ old('mother_middle_name') }}" placeholder="Middle Name" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                                </div>
                                <div class="form-group space-y-1.5">
                                    <label class="block font-bold text-slate-700 text-xs">Mother Phone</label>
                                    <input type="tel" name="mother_phone" id="mother_phone" value="{{ old('mother_phone') }}" placeholder="10-digit Mobile" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500 font-mono">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 pt-3">
                                <div class="form-group space-y-1.5">
                                    <label class="block font-bold text-slate-700 text-xs">Occupation</label>
                                    <input type="text" name="mother_occupation" value="{{ old('mother_occupation') }}" placeholder="e.g. Homemaker / Teacher" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                                </div>
                                <div class="form-group space-y-1.5">
                                    <label class="block font-bold text-slate-700 text-xs">Qualification</label>
                                    <input type="text" name="mother_qualification" value="{{ old('mother_qualification') }}" placeholder="e.g. Graduate" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                                </div>
                                <div class="form-group space-y-1.5">
                                    <label class="block font-bold text-slate-700 text-xs">Aadhaar No.</label>
                                    <input type="text" name="mother_aadhaar" value="{{ old('mother_aadhaar') }}" placeholder="12-digit Aadhaar" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500 font-mono">
                                </div>
                            </div>
                            <!-- Mother Photo Box -->
                            <div class="photo-upload-box mt-3">
                                <div class="flex items-center gap-4">
                                    <img id="mother_photo_preview" src="" alt="Mother Preview" class="photo-circle d-none">
                                    <div id="mother_photo_placeholder" class="photo-placeholder">
                                        <i class="fa-solid fa-user-nurse"></i>
                                    </div>
                                    <div class="space-y-1.5">
                                        <div class="flex items-center gap-2">
                                            <label class="bg-white border border-slate-200 hover:bg-slate-50 px-3.5 py-1.5 rounded-lg text-xs font-bold text-slate-700 cursor-pointer shadow-xs transition">
                                                <span>Choose Photo</span>
                                                <input type="file" name="mother_photo" id="mother_photo_upload" accept="image/*" class="hidden">
                                            </label>
                                            <button type="button" class="js-webcam-open bg-indigo-50 border border-indigo-200 hover:bg-indigo-100 text-indigo-700 px-3.5 py-1.5 rounded-lg text-xs font-bold transition shadow-xs" data-target="mother_photo_upload" data-target-preview="mother_photo_preview" data-filename="mother" data-title="Mother Photo">
                                                <i class="fa-solid fa-camera mr-1"></i>Webcam
                                            </button>
                                        </div>
                                        <p class="text-[11px] text-slate-400">Mother passport photograph (optional)</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Parent Login Email & Password -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-5">
                                <div class="form-group space-y-1.5">
                                    <label class="block font-bold text-slate-700 text-xs">Parent Account Login Email</label>
                                    <input type="email" name="parent_email" id="parent_email" value="{{ old('parent_email') }}" placeholder="parent@gmail.com" data-live-check="parent_email" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                                    <div class="pw-live-feedback"></div>
                                    <span class="text-[11px] text-slate-400">Used for parent portal login and automatic fees invoice broadcast</span>
                                </div>
                                <div class="form-group space-y-1.5">
                                    <label class="block font-bold text-slate-700 text-xs">Parent Initial Password <span class="text-slate-400 font-normal">(Optional)</span></label>
                                    <input type="text" name="parent_password" id="parent_password" value="{{ old('parent_password') }}" minlength="6" placeholder="Leave blank to use Father Phone as temp password" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                                    <span class="text-[11px] text-slate-400">Only used if creating a new Parent Portal account</span>
                                </div>
                            </div>

                            <!-- Other Guardian (collapsible) -->
                            <div id="other_guardian_details" style="display: none;" class="mt-6 p-5 bg-amber-50/50 border border-amber-200 rounded-xl space-y-4">
                                <div class="font-bold text-amber-900 text-xs flex items-center space-x-1.5">
                                    <i class="fa-solid fa-shield-cat"></i>
                                    <span>Other Designated Guardian Particulars</span>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                                    <div>
                                        <label class="block font-bold text-slate-700 text-xs mb-1">Guardian Name <span class="text-red-500">*</span></label>
                                        <input type="text" name="guardian_name" placeholder="Full Name" class="w-full bg-white border border-slate-200 rounded-lg px-3 py-2 text-xs">
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-700 text-xs mb-1">Relation <span class="text-red-500">*</span></label>
                                        <input type="text" name="guardian_relation" placeholder="e.g. Uncle / Grandparent" class="w-full bg-white border border-slate-200 rounded-lg px-3 py-2 text-xs">
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-700 text-xs mb-1">Phone <span class="text-red-500">*</span></label>
                                        <input type="tel" name="guardian_phone" placeholder="Phone Number" class="w-full bg-white border border-slate-200 rounded-lg px-3 py-2 text-xs font-mono">
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-700 text-xs mb-1">Occupation</label>
                                        <input type="text" name="guardian_occupation" placeholder="Occupation" class="w-full bg-white border border-slate-200 rounded-lg px-3 py-2 text-xs">
                                    </div>
                                </div>
                            </div>

                            <!-- Emergency Contact -->
                            <div class="sub-section-header sub-warning mt-6">
                                <i class="fa-solid fa-phone-volume"></i>
                                <span>Emergency Contact</span>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <div class="form-group space-y-1.5">
                                    <label class="block font-bold text-slate-700 text-xs">Emergency Contact Name</label>
                                    <input type="text" name="emergency_contact_name" value="{{ old('emergency_contact_name') }}" placeholder="Person to contact in emergency" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                                </div>
                                <div class="form-group space-y-1.5">
                                    <label class="block font-bold text-slate-700 text-xs">Emergency Contact Phone</label>
                                    <input type="tel" name="emergency_contact_phone" value="{{ old('emergency_contact_phone') }}" placeholder="Emergency Telephone / Mobile" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500 font-mono">
                                </div>
                            </div>

                            <!-- Address Sub-section -->
                            <div class="sub-section-header sub-secondary mt-6">
                                <i class="fa-solid fa-location-dot"></i>
                                <span>Residential & Permanent Address</span>
                            </div>
                            <div class="space-y-4">
                                <div class="form-group space-y-1.5">
                                    <label class="block font-bold text-slate-700 text-xs">Guardian Address</label>
                                    <textarea name="guardian_address" id="guardian_address" rows="2" placeholder="Primary postal / home address of parent..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">{{ old('guardian_address') }}</textarea>
                                </div>
                                <div class="flex items-center space-x-2 pt-1">
                                    <input type="checkbox" id="copy_address_checkbox" class="rounded text-blue-600 focus:ring-blue-500 h-4 w-4">
                                    <label for="copy_address_checkbox" class="text-xs font-semibold text-slate-700 cursor-pointer">
                                        Permanent Address is same as Guardian Address
                                    </label>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                    <div class="form-group space-y-1.5">
                                        <label class="block font-bold text-slate-700 text-xs">Current Residence Address</label>
                                        <textarea name="current_address" id="current_address" rows="2" placeholder="Current residential address..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">{{ old('current_address') }}</textarea>
                                    </div>
                                    <div class="form-group space-y-1.5">
                                        <label class="block font-bold text-slate-700 text-xs">Permanent Residence Address</label>
                                        <textarea name="permanent_address" id="permanent_address" rows="2" placeholder="Permanent hometown / ancestral address..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">{{ old('permanent_address') }}</textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Wizard Bottom Navigation -->
                        <div class="wizard-actions">
                            <button type="button" class="btn-prev bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold px-6 py-2.5 rounded-xl transition flex items-center space-x-2 text-xs">
                                <i class="fa-solid fa-arrow-left"></i>
                                <span>Candidate Particulars</span>
                            </button>
                            <button type="button" class="btn-next bg-blue-600 hover:bg-blue-700 text-white font-bold px-6 py-2.5 rounded-xl shadow-xs transition flex items-center space-x-2 text-xs">
                                <span>Health & Bank</span>
                                <i class="fa-solid fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>

                    <!-- ========================================================
                         TAB 4: HEALTH & MEDICAL & BANK
                         ======================================================== -->
                    <div class="tab-pane fade" id="v-pills-health" role="tabpanel" aria-labelledby="v-pills-health-tab">
                        <h5 class="section-header header-danger">
                            <i class="fa-solid fa-heart-pulse"></i>
                            <span>Pediatric & Health Background</span>
                        </h5>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Height (cm)</label>
                                <div class="relative">
                                    <input type="number" step="0.1" name="height" value="{{ old('height') }}" placeholder="e.g. 135.5" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500 font-mono">
                                    <span class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400 font-bold text-xs">cm</span>
                                </div>
                            </div>
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Weight (kg)</label>
                                <div class="relative">
                                    <input type="number" step="0.1" name="weight" value="{{ old('weight') }}" placeholder="e.g. 32.0" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500 font-mono">
                                    <span class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400 font-bold text-xs">kg</span>
                                </div>
                            </div>
                        </div>

                        <div class="form-group space-y-1.5 mt-5">
                            <label class="block font-bold text-slate-700 text-xs">Medical History, Chronic Allergies or Special Alerts</label>
                            <textarea name="medical_history" rows="3" placeholder="Enter known food or drug allergies, asthma, vision defects, physical disability or critical medical conditions..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">{{ old('medical_history') }}</textarea>
                        </div>

                        <div class="sub-section-header sub-primary mt-6">
                            <i class="fa-solid fa-building-columns"></i>
                            <span>Student / Parent Bank Particulars</span>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Bank Name</label>
                                <input type="text" name="bank_name" value="{{ old('bank_name') }}" placeholder="e.g. State Bank of India" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                            </div>
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Account Number</label>
                                <input type="text" name="bank_account_no" value="{{ old('bank_account_no') }}" placeholder="e.g. 10029384756" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500 font-mono">
                            </div>
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">IFSC Code</label>
                                <input type="text" name="ifsc_code" value="{{ old('ifsc_code') }}" placeholder="e.g. SBIN0001234" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500 font-mono uppercase">
                            </div>
                        </div>

                        <!-- Wizard Bottom Navigation -->
                        <div class="wizard-actions">
                            <button type="button" class="btn-prev bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold px-6 py-2.5 rounded-xl transition flex items-center space-x-2 text-xs">
                                <i class="fa-solid fa-arrow-left"></i>
                                <span>Parents & Guardians</span>
                            </button>
                            <button type="button" class="btn-next bg-blue-600 hover:bg-blue-700 text-white font-bold px-6 py-2.5 rounded-xl shadow-xs transition flex items-center space-x-2 text-xs">
                                <span>Fees & Documents</span>
                                <i class="fa-solid fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>

                    <!-- ========================================================
                         TAB 5: FEES & DOCUMENTS
                         ======================================================== -->
                    <div class="tab-pane fade" id="v-pills-other" role="tabpanel" aria-labelledby="v-pills-other-tab">
                        <h5 class="section-header header-warning">
                            <i class="fa-solid fa-money-bill-wave"></i>
                            <span>Assign Fee Groups (Session {{ $currentSession->name ?? date('Y') }})</span>
                        </h5>

                        <!-- Fee Groups Filter Bar -->
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
                            <div class="relative w-full sm:w-72">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                                </span>
                                <input type="text" id="fee-group-search" placeholder="Search fee groups..." class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-3.5 py-2 text-xs focus:bg-white focus:outline-blue-500">
                            </div>
                            <div class="flex items-center space-x-2">
                                <button type="button" id="fee-select-all" class="bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center space-x-1.5">
                                    <i class="fa-solid fa-check-double text-xs"></i>
                                    <span>Select All</span>
                                </button>
                                <button type="button" id="fee-deselect-all" class="bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center space-x-1.5">
                                    <i class="fa-solid fa-xmark text-xs"></i>
                                    <span>Clear All</span>
                                </button>
                            </div>
                        </div>

                        <!-- Fee Groups Grid -->
                        <div id="fee-group-list" class="grid grid-cols-1 md:grid-cols-2 gap-3.5 max-h-96 overflow-y-auto p-1">
                            @forelse($feeGroups as $fg)
                            <div class="fee-group-col" data-name="{{ strtolower($fg->name) }}">
                                <label class="fee-group-item cursor-pointer">
                                    <input type="checkbox" name="fee_group_ids[]" value="{{ $fg->id }}" class="fee-group-checkbox mt-0.5 rounded text-blue-600 focus:ring-blue-500 h-4 w-4">
                                    <div class="space-y-0.5 flex-1">
                                        <div class="flex items-center justify-between">
                                            <span class="font-bold text-slate-800 text-xs">{{ $fg->name }}</span>
                                            @if($fg->session)
                                            <span class="text-[10px] font-bold bg-slate-100 text-slate-600 px-2 py-0.5 rounded-full">{{ $fg->session->name }}</span>
                                            @endif
                                        </div>
                                        <p class="text-[11px] text-slate-500 line-clamp-1">{{ $fg->description ?: 'Standard fee package allocation' }}</p>
                                    </div>
                                </label>
                            </div>
                            @empty
                            <div class="col-span-2 p-6 text-center text-slate-400 text-xs bg-slate-50 rounded-xl border border-slate-200">
                                <i class="fa-solid fa-file-invoice-dollar text-2xl mb-2 text-slate-300"></i>
                                <p>No fee groups configured yet. You can assign fees later in the Fees Module.</p>
                            </div>
                            @endforelse
                        </div>
                        <p id="fee-group-count" class="text-xs text-slate-500 font-semibold mt-2 mb-3">
                            {{ count($feeGroups) }} fee group(s) available
                        </p>

                        <div class="mb-6 p-3 bg-blue-50/70 border border-blue-200/60 rounded-xl flex items-start space-x-2.5">
                            <input type="checkbox" name="skip_past_due_fees" id="skip_past_due_fees" value="1" checked class="mt-0.5 rounded text-blue-600 focus:ring-blue-500 h-4 w-4">
                            <label for="skip_past_due_fees" class="text-xs text-slate-700 font-medium cursor-pointer select-none">
                                <span class="font-bold text-blue-950">Prorate Mid-term Admission Fees:</span> Skip assigning past-due fee installments that occurred prior to today's admission date.
                            </label>
                        </div>

                        <!-- Additional Details (Custom Fields matching demo wireframe) -->
                        <div class="sub-section-header sub-info mt-8">
                            <i class="fa-solid fa-list-check"></i>
                            <span>Additional Details & Custom Fields</span>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 p-1 mb-6">
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Citizenship No</label>
                                <input type="text" name="custom_fields[citizenship_no]" value="{{ old('custom_fields.citizenship_no') }}" placeholder="e.g. CIT-2026-9821" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500 font-mono">
                            </div>
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">National ID Document / CNIC</label>
                                <textarea name="custom_fields[cnic]" rows="1" placeholder="CNIC / Alternate State ID" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500 font-mono">{{ old('custom_fields.cnic') }}</textarea>
                            </div>
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Extra Field / Student Tag</label>
                                <input type="text" name="custom_fields[extra_field]" value="{{ old('custom_fields.extra_field') }}" placeholder="e.g. Bus Route #4 / Special Quota Note" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                            </div>
                            <div class="form-group space-y-1.5">
                                <label class="block font-bold text-slate-700 text-xs">Academic Stream / Curriculum Option (TEST1)</label>
                                <select name="custom_fields[stream]" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs focus:bg-white focus:outline-blue-500">
                                    <option value="">Select Option</option>
                                    <option value="A" {{ old('custom_fields.stream') == 'A' ? 'selected' : '' }}>A — Standard Curriculum</option>
                                    <option value="B" {{ old('custom_fields.stream') == 'B' ? 'selected' : '' }}>B — Honors / Advanced</option>
                                    <option value="C" {{ old('custom_fields.stream') == 'C' ? 'selected' : '' }}>C — Foundation Support</option>
                                </select>
                            </div>
                        </div>

                        <!-- Upload Documents Sub-Section -->
                        <div class="sub-section-header sub-secondary mt-8">
                            <i class="fa-solid fa-file-lines"></i>
                            <span>Student Verification Documents</span>
                        </div>
                        <div class="bg-slate-50 p-4 border border-slate-200 rounded-xl space-y-3">
                            <table class="w-full text-xs text-left bg-white border border-slate-200 rounded-xl overflow-hidden" id="documents_table">
                                <thead class="bg-slate-100/80 text-slate-700 font-bold border-b border-slate-200">
                                    <tr>
                                        <th class="p-3">Document Title (e.g. Birth Certificate, Transfer Certificate)</th>
                                        <th class="p-3">Choose File</th>
                                        <th class="p-3 text-center" style="width: 60px;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr class="border-b border-slate-100">
                                        <td class="p-2.5">
                                            <input type="text" name="documents[0][name]" placeholder="e.g. Birth Certificate" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-1.5 text-xs">
                                        </td>
                                        <td class="p-2.5">
                                            <input type="file" name="documents[0][file]" class="text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                                        </td>
                                        <td class="p-2.5 text-center">
                                            <button type="button" class="remove-doc-row text-red-500 hover:text-red-700 p-1.5 rounded-lg hover:bg-red-50 transition">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                            <button type="button" id="add_doc_row" class="bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 px-3.5 py-2 rounded-xl text-xs font-bold transition shadow-xs flex items-center space-x-1.5">
                                <i class="fa-solid fa-plus text-blue-500"></i>
                                <span>Add Another Document</span>
                            </button>
                        </div>

                        <!-- Parental Consent & DPDP Act 2023 / GDPR Compliance Section -->
                        <div class="sub-section-header sub-primary mt-8">
                            <i class="fa-solid fa-shield-halved"></i>
                            <span>Parental Consent & Data Protection (DPDP Act 2023 & GDPR)</span>
                        </div>
                        <div class="bg-indigo-50/50 p-5 border border-indigo-200/80 rounded-2xl space-y-4 mb-6">
                            <div class="flex items-start space-x-3">
                                <i class="fa-solid fa-scale-balanced text-indigo-600 text-base mt-0.5 shrink-0"></i>
                                <div class="space-y-1">
                                    <h4 class="font-bold text-xs text-indigo-950">Statutory Consent for Processing Personal Data of Minors</h4>
                                    <p class="text-[11px] text-indigo-800 leading-relaxed">
                                        Under Section 9 of the Digital Personal Data Protection Act 2023 and Article 8 of GDPR, verifiable consent from a parent or lawful guardian is required. Educational records and emergency health data are processed under statutory obligations.
                                    </p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 pt-2">
                                <label class="p-3 bg-white rounded-xl border border-slate-200 flex items-start space-x-3 cursor-pointer">
                                    <input type="checkbox" name="consent_transport" value="1" checked class="mt-0.5 rounded text-blue-600 focus:ring-blue-500 h-4 w-4">
                                    <div class="text-xs space-y-0.5">
                                        <span class="font-bold text-slate-800">Real-Time Bus & Commute Tracking</span>
                                        <p class="text-[11px] text-slate-500">Enable GPS route telemetry and pickup/drop notifications for child transit safety.</p>
                                    </div>
                                </label>
                                <label class="p-3 bg-white rounded-xl border border-slate-200 flex items-start space-x-3 cursor-pointer">
                                    <input type="checkbox" name="consent_media" value="1" class="mt-0.5 rounded text-blue-600 focus:ring-blue-500 h-4 w-4">
                                    <div class="text-xs space-y-0.5">
                                        <span class="font-bold text-slate-800">Media & Photography Publication</span>
                                        <p class="text-[11px] text-slate-500">Allow student photographs in the annual school magazine, verified social media, or newsletters.</p>
                                    </div>
                                </label>
                            </div>

                            <div class="pt-2 border-t border-indigo-100 flex items-start space-x-2.5">
                                <input type="checkbox" name="consent_declaration" id="consent_declaration" value="1" required checked class="mt-0.5 rounded text-indigo-600 focus:ring-indigo-500 h-4 w-4">
                                <label for="consent_declaration" class="text-xs text-indigo-950 font-semibold cursor-pointer select-none">
                                    I confirm that I am the parent or lawful guardian of this applicant, and the details provided are accurate. I grant lawful consent for necessary educational and safety administration.
                                </label>
                            </div>
                        </div>

                        <!-- Wizard Bottom Navigation -->
                        <div class="wizard-actions">
                            <button type="button" class="btn-prev bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold px-6 py-2.5 rounded-xl transition flex items-center space-x-2 text-xs">
                                <i class="fa-solid fa-arrow-left"></i>
                                <span>Health & Bank</span>
                            </button>
                            <button type="button" id="final-submit-btn" class="btn btn-success bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-8 py-3 rounded-xl shadow-md transition flex items-center space-x-2 text-sm">
                                <i class="fa-solid fa-check-circle text-white mr-1.5"></i>
                                <span class="text-white font-bold tracking-wide">Admit Student</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Hidden Real Submit Button -->
                <div class="hidden">
                    <button id="real-submit-btn" type="submit">Submit</button>
                </div>
            </form>
        </div>
    </div>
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

<!-- ========================================================
     GETTING STARTED GUIDE MODAL
     ======================================================== -->
<div class="modal fade" id="guideModal" tabindex="-1" role="dialog" aria-labelledby="guideModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content rounded-2xl overflow-hidden border-0 shadow-2xl">
            <div class="modal-header bg-slate-900 text-white px-6 py-4 flex items-center justify-between">
                <h5 class="modal-title font-bold text-sm flex items-center space-x-2" id="guideModalLabel">
                    <i class="fa-solid fa-book-open text-blue-400"></i>
                    <span>Student Admission Guidelines</span>
                </h5>
                <button type="button" class="close text-white hover:text-slate-200 text-2xl font-light leading-none" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-6 space-y-4 text-xs text-slate-600 leading-relaxed">
                <div>
                    <h6 class="font-bold text-slate-800 text-xs flex items-center space-x-1.5 mb-1">
                        <i class="fa-solid fa-check-circle text-emerald-500"></i>
                        <span>1. Admission & Roll Number Auto-Generation</span>
                    </h6>
                    <p>Click "Auto" to sequence the admission number using the current calendar year. For roll numbers, pick a Class and Section first to calculate the next index.</p>
                </div>
                <div>
                    <h6 class="font-bold text-slate-800 text-xs flex items-center space-x-1.5 mb-1">
                        <i class="fa-solid fa-check-circle text-emerald-500"></i>
                        <span>2. Sibling & Existing Parent Linking</span>
                    </h6>
                    <p>When admitting a sibling, toggle "Link to Existing Parent Account" or type the father's mobile number. The system will detect the guardian and link them automatically without retyping.</p>
                </div>
                <div>
                    <h6 class="font-bold text-slate-800 text-xs flex items-center space-x-1.5 mb-1">
                        <i class="fa-solid fa-check-circle text-emerald-500"></i>
                        <span>3. Photo Webcam Integration</span>
                    </h6>
                    <p>You can snap real-time passport photographs for the student and parents directly through the built-in webcam dialog without needing external cropping tools.</p>
                </div>
                <div>
                    <h6 class="font-bold text-slate-800 text-xs flex items-center space-x-1.5 mb-1">
                        <i class="fa-solid fa-check-circle text-emerald-500"></i>
                        <span>4. Instant Fee Group Assignment</span>
                    </h6>
                    <p>Select relevant fee packages (Tuition, Transport, Lab fees) during admission so invoices and due balances are ready immediately upon enrollment.</p>
                </div>
            </div>
            <div class="modal-footer bg-slate-50 border-t border-slate-200 px-6 py-3">
                <button type="button" class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-4 py-2 rounded-xl text-xs transition" data-dismiss="modal">
                    Got it, thanks!
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    // ==========================================
    // 1. Live Photo Previews & Validation
    // ==========================================
    function bindPhotoPreview(inputId, previewId, placeholderId) {
        const input = document.getElementById(inputId);
        const preview = document.getElementById(previewId);
        const placeholder = placeholderId ? document.getElementById(placeholderId) : null;
        if (!input || !preview) return;

        var feedbackEl = document.createElement('div');
        feedbackEl.className = 'photo-upload-feedback';
        feedbackEl.style.display = 'none';
        var parentBox = input.closest('.photo-upload-box') || input.closest('.form-group');
        if (parentBox) parentBox.appendChild(feedbackEl);

        var allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp', 'image/bmp'];
        var maxSizeBytes = 5 * 1024 * 1024; // 5MB

        input.addEventListener('change', function(event) {
            var file = event.target.files[0];
            feedbackEl.style.display = 'none';
            feedbackEl.textContent = '';
            feedbackEl.className = 'photo-upload-feedback';

            if (!file) {
                preview.src = '';
                preview.classList.add('d-none');
                if (placeholder) placeholder.classList.remove('d-none');
                return;
            }

            if (!file.type.startsWith('image/') || allowedTypes.indexOf(file.type) === -1) {
                feedbackEl.innerHTML = '<i class="fa-solid fa-circle-exclamation mr-1"></i> "' + file.name + '" is not a valid image. Allowed formats: JPG, PNG, GIF, WebP, BMP.';
                feedbackEl.className = 'photo-upload-feedback photo-upload-error';
                feedbackEl.style.display = 'block';
                preview.src = '';
                preview.classList.add('d-none');
                if (placeholder) placeholder.classList.remove('d-none');
                input.value = '';
                return;
            }

            if (file.size > maxSizeBytes) {
                var sizeMB = (file.size / (1024 * 1024)).toFixed(1);
                feedbackEl.innerHTML = '<i class="fa-solid fa-circle-exclamation mr-1"></i> File is too large (' + sizeMB + ' MB). Maximum allowed size is 5 MB.';
                feedbackEl.className = 'photo-upload-feedback photo-upload-error';
                feedbackEl.style.display = 'block';
                preview.src = '';
                preview.classList.add('d-none');
                if (placeholder) placeholder.classList.remove('d-none');
                input.value = '';
                return;
            }

            var reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.classList.remove('d-none');
                if (placeholder) placeholder.classList.add('d-none');
            };
            reader.readAsDataURL(file);

            feedbackEl.innerHTML = '<i class="fa-solid fa-circle-check mr-1"></i> ' + file.name + ' (' + (file.size / 1024).toFixed(0) + ' KB) ready to upload <button type="button" class="ml-2 text-red-500 hover:text-red-700 underline text-[10px]" onclick="document.getElementById(\'' + inputId + '\').value=\'\'; document.getElementById(\'' + previewId + '\').src=\'\'; document.getElementById(\'' + previewId + '\').classList.add(\'d-none\'); ' + (placeholderId ? 'document.getElementById(\'' + placeholderId + '\').classList.remove(\'d-none\'); ' : '') + 'this.parentElement.style.display=\'none\';"><i class="fa-solid fa-xmark mr-0.5"></i>Clear</button>';
            feedbackEl.className = 'photo-upload-feedback photo-upload-success';
            feedbackEl.style.display = 'block';
        });
    }

    // ==========================================
    // 2. Webcam Capture System
    // ==========================================
    (function() {
        var stream = null;
        var targetInputId = null;
        var targetPreviewId = null;
        var fileBaseName = 'photo';
        var capturedBlob = null;
        var MAX_EDGE = 800;

        function el(id) { return document.getElementById(id); }

        function showError(message) {
            var box = el('webcam-error');
            box.textContent = message;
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
            }).catch(function(error) {
                var messages = {
                    NotAllowedError: 'Camera access was blocked. Please grant camera permission in your browser.',
                    NotFoundError: 'No camera hardware found on this computer.',
                    NotReadableError: 'The camera is currently locked by another application.',
                    OverconstrainedError: 'Requested camera format could not be started.'
                };
                showError(messages[error.name] || 'The webcam could not be started. You can still pick a photo file from disk.');
            });
        }

        function listDevices() {
            if (!navigator.mediaDevices.enumerateDevices) return;
            return navigator.mediaDevices.enumerateDevices().then(function(devices) {
                var cameras = devices.filter(function(d) { return d.kind === 'videoinput'; });
                if (cameras.length < 2) return;

                var select = el('webcam-device');
                var current = stream && stream.getVideoTracks()[0]
                    ? stream.getVideoTracks()[0].getSettings().deviceId
                    : null;

                select.innerHTML = '';
                cameras.forEach(function(camera, index) {
                    var option = new Option(camera.label || ('Camera ' + (index + 1)), camera.deviceId);
                    if (camera.deviceId === current) option.selected = true;
                    select.add(option);
                });

                el('webcam-device-wrap').classList.remove('d-none');
            });
        }

        function capture() {
            var video = el('webcam-video');
            if (!video.videoWidth) return;

            var scale = Math.min(1, MAX_EDGE / Math.max(video.videoWidth, video.videoHeight));
            var canvas = document.createElement('canvas');
            canvas.width = Math.round(video.videoWidth * scale);
            canvas.height = Math.round(video.videoHeight * scale);

            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

            el('webcam-still').src = canvas.toDataURL('image/jpeg', 0.9);
            el('webcam-still').classList.remove('d-none');
            el('webcam-video').classList.add('d-none');
            el('webcam-capture').classList.add('d-none');
            el('webcam-retake').classList.remove('d-none');
            el('webcam-use').classList.remove('d-none');

            el('webcam-use').disabled = true;
            canvas.toBlob(function(blob) {
                capturedBlob = blob;
                el('webcam-use').disabled = false;
            }, 'image/jpeg', 0.9);
        }

        function useCapture() {
            var input = el(targetInputId);
            if (!capturedBlob || !input) return;

            var file = new File([capturedBlob], fileBaseName + '-' + Date.now() + '.jpg', {
                type: 'image/jpeg',
                lastModified: Date.now()
            });

            var transfer = new DataTransfer();
            transfer.items.add(file);
            input.files = transfer.files;

            input.dispatchEvent(new Event('change', { bubbles: true }));
            $('#webcamModal').modal('hide');
        }

        document.addEventListener('DOMContentLoaded', function() {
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
                    fileBaseName = button.getAttribute('data-filename') || 'photo';
                    el('webcamModalLabel').innerHTML = '<i class="fa-solid fa-camera mr-2"></i>' + (button.getAttribute('data-title') || 'Take Photo');

                    resetModal();
                    $('#webcamModal').modal('show');
                    start(null);
                });
            });

            if (!supported) return;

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
        });
    })();

    // ==========================================
    // 3. Wizard & Progress Bar Logic
    // ==========================================
    const steps = ['#v-pills-academic-tab', '#v-pills-personal-tab', '#v-pills-parents-tab', '#v-pills-health-tab', '#v-pills-other-tab'];

    function updateProgress(index) {
        let percent = Math.round(((index + 1) / steps.length) * 100);
        $('#form-progress-bar').css('width', percent + '%');
        $('#progress-percent-label').text(percent + '%');
        $('#v-pills-tab .nav-link').removeClass('active');
        $(steps[index]).addClass('active');
    }

    // Next Button Navigation
    $('.btn-next').click(function(e) {
        e.preventDefault();
        let activeTab = $('#v-pills-tab .active');
        let index = steps.indexOf('#' + activeTab.attr('id'));
        let currentPane = $($(activeTab).attr('href'));

        // Check required fields in current pane
        let isValid = true;
        currentPane.find('input[required], select[required], textarea[required]').each(function() {
            if (!this.checkValidity()) {
                isValid = false;
                this.reportValidity();
                return false;
            }
        });

        if (!isValid) return;

        // Block if live check failed
        var $blockedHere = currentPane.find('[data-live-check]').filter(function() {
            var key = $(this).attr('id') || $(this).attr('name');
            return window.pwFieldState && window.pwFieldState[key] === 'taken';
        }).first();

        if ($blockedHere.length) {
            goToField($blockedHere);
            return;
        }

        if (index < steps.length - 1) {
            $(steps[index + 1]).tab('show');
            updateProgress(index + 1);
            $('html, body').animate({ scrollTop: $("#student-admission-form").offset().top - 80 }, 300);
        }
    });

    // Previous Button Navigation
    $('.btn-prev').click(function(e) {
        e.preventDefault();
        let activeTab = $('#v-pills-tab .active');
        let index = steps.indexOf('#' + activeTab.attr('id'));
        if (index > 0) {
            $(steps[index - 1]).tab('show');
            updateProgress(index - 1);
            $('html, body').animate({ scrollTop: $("#student-admission-form").offset().top - 80 }, 300);
        }
    });

    // Tab Click listener
    $('#v-pills-tab a[data-toggle="pill"]').on('shown.bs.tab', function(e) {
        let index = steps.indexOf('#' + $(e.target).attr('id'));
        if (index !== -1) updateProgress(index);
    });

    // ==========================================
    // 4. Live AJAX Field Checker
    // ==========================================
    var liveCheckUrl = "{{ route('students.field-check') }}";
    var checkTimers = {};
    var checkRequests = {};
    window.pwFieldState = {};

    function liveFeedbackEl($input) {
        var $group = $input.closest('.form-group');
        if (!$group.length) $group = $input.parent();
        var $el = $group.find('.pw-live-feedback');
        if (!$el.length) {
            $el = $('<div class="pw-live-feedback"></div>');
            $group.append($el);
        }
        return $el;
    }

    var okMessages = {
        admission_no: 'Available for enrollment',
        student_email: 'Email address available',
        parent_email: 'Parent email available',
        roll_no: 'Roll number available in this class'
    };

    function renderVerdict($input, verdict) {
        var $group = $input.closest('.form-group');
        var $el = liveFeedbackEl($input);
        var field = $input.attr('data-live-check');

        $group.removeClass('pw-live-ok pw-live-taken pw-live-warn');
        $el.removeClass('is-checking is-ok is-taken is-warn is-info').empty();

        if (!verdict || verdict.status === 'ok') {
            if (verdict && okMessages[field] && $.trim($input.val() || '')) {
                $el.addClass('is-ok').show().html('<i class="fa-solid fa-circle-check mr-1"></i> ' + okMessages[field]);
                $group.addClass('pw-live-ok');
            } else {
                $el.hide();
            }
            refreshTabBadges();
            return;
        }

        var icons = {
            taken: 'fa-circle-xmark',
            warn:  'fa-triangle-exclamation',
            info:  'fa-circle-info'
        };

        $el.addClass('is-' + verdict.status).show();
        $group.addClass('pw-live-' + verdict.status);

        var $line = $('<div></div>').text(verdict.message || '');
        $line.prepend('<i class="fa-solid ' + (icons[verdict.status] || 'fa-circle-info') + ' mr-1"></i>');
        $el.append($line);

        if (verdict.suggestion) {
            $('<button type="button" class="mt-1.5 inline-flex items-center text-xs font-bold text-blue-600 hover:text-blue-800 bg-blue-50 border border-blue-200 px-2.5 py-1 rounded-lg transition"></button>')
                .text(verdict.suggestion.label)
                .on('click', function() {
                    $input.val(verdict.suggestion.value).trigger('input');
                })
                .appendTo($el);
        }

        if (verdict.action && verdict.action.type === 'link_sibling') {
            $('<button type="button" class="mt-2 inline-flex items-center text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 px-3 py-1.5 rounded-lg shadow-xs transition"></button>')
                .html('<i class="fa-solid fa-link mr-1.5"></i> ' + verdict.action.label)
                .on('click', function() {
                    linkExistingParent(verdict.action.parent_id, verdict.action.text);
                })
                .appendTo($el);
        }

        refreshTabBadges();
    }

    function linkExistingParent(parentId, label) {
        var $selector = $('#existing_parent_selector');
        if (!$selector.find('option[value="' + parentId + '"]').length) {
            $selector.append(new Option(label, parentId, true, true));
        }
        $selector.val(String(parentId)).trigger('change');
        $('#parent_existing').prop('checked', true).trigger('change');

        // Switch to parents tab
        $('#v-pills-parents-tab').tab('show');
        updateProgress(2);
        $('html, body').animate({ scrollTop: $('#existing_parent_section').offset().top - 100 }, 300);
    }

    function checkParams(field, $input) {
        var params = { field: field, value: $input.val() };
        if (field === 'roll_no') {
            params.class_id = $('#school_class_id').val();
            params.section_id = $('#section_id').val();
        } else if (field === 'duplicate_student') {
            params.first_name = $('#first_name').val();
            params.last_name = $('#last_name').val();
            params.date_of_birth = $('#date_of_birth').val();
        }
        return params;
    }

    function runCheck($input) {
        var field = $input.attr('data-live-check');
        var key = $input.attr('id') || $input.attr('name');

        if (!$.trim($input.val() || '')) {
            window.pwFieldState[key] = 'ok';
            renderVerdict($input, null);
            return $.Deferred().resolve().promise();
        }

        if (checkRequests[key]) checkRequests[key].abort();

        window.pwFieldState[key] = 'checking';
        liveFeedbackEl($input)
            .removeClass('is-ok is-taken is-warn is-info')
            .addClass('is-checking')
            .show()
            .html('<i class="fa-solid fa-spinner fa-spin mr-1"></i> Verifying…');

        checkRequests[key] = $.ajax({
            url: liveCheckUrl,
            type: 'GET',
            data: checkParams(field, $input),
            dataType: 'json'
        }).done(function(res) {
            window.pwFieldState[key] = res.status;
            renderVerdict($input, res);
        }).fail(function(xhr) {
            if (xhr.statusText === 'abort') return;
            window.pwFieldState[key] = 'ok';
            renderVerdict($input, null);
        });

        return checkRequests[key];
    }

    function scheduleCheck($input) {
        var key = $input.attr('id') || $input.attr('name');
        clearTimeout(checkTimers[key]);
        checkTimers[key] = setTimeout(function() { runCheck($input); }, 350);
    }

    $(document).on('input change', '[data-live-check]', function() {
        scheduleCheck($(this));
    });

    // ==========================================
    // 5. Dynamic Section Dropdown Loader
    // ==========================================
    function fetchSections(classId, selectedSectionId) {
        let sectionSelect = $('#section_id');
        sectionSelect.empty().append('<option value="">Loading Sections...</option>');

        if (classId) {
            let url = "{{ url('/school/get-sections') }}/" + classId;
            $.ajax({
                url: url,
                type: "GET",
                dataType: "json",
                success: function(data) {
                    sectionSelect.empty().append('<option value="">-- Select Section --</option>');
                    if (data && data.length > 0) {
                        $.each(data, function(key, val) {
                            let selected = (selectedSectionId && selectedSectionId == val.id) ? 'selected' : '';
                            sectionSelect.append('<option value="' + val.id + '" ' + selected + '>' + val.name + '</option>');
                        });
                    } else {
                        sectionSelect.append('<option value="">-- No Sections Found --</option>');
                    }
                },
                error: function() {
                    sectionSelect.empty().append('<option value="">-- Error Loading Sections --</option>');
                }
            });
        } else {
            sectionSelect.empty().append('<option value="">-- Select Class First --</option>');
        }
    }

    $('#school_class_id').change(function() {
        fetchSections($(this).val(), '');
        if ($('#roll_no').val()) {
            scheduleCheck($('#roll_no'));
        }
    });

    $('#section_id').change(function() {
        if ($('#roll_no').val()) {
            scheduleCheck($('#roll_no'));
        }
    });

    // ==========================================
    // 6. Auto Number Generators (Admission & Roll)
    // ==========================================
    $('#btn-generate-admission').click(function() {
        let btn = $(this);
        let orig = btn.html();
        btn.html('<i class="fa-solid fa-spinner fa-spin"></i>').prop('disabled', true);

        $.ajax({
            url: "{{ route('students.generate-numbers') }}",
            type: "GET",
            data: { type: 'admission' },
            success: function(res) {
                if (res.admission_no) {
                    $('#admission_no').val(res.admission_no).trigger('input');
                }
            },
            error: function() {
                alert('Could not auto-generate admission number.');
            },
            complete: function() {
                btn.html(orig).prop('disabled', false);
            }
        });
    });

    $('#btn-generate-roll').click(function() {
        let classId = $('#school_class_id').val();
        let sectionId = $('#section_id').val();

        if (!classId) {
            alert('Please select a Class first to auto-generate Roll Number.');
            $('#school_class_id').focus();
            return;
        }

        let btn = $(this);
        let orig = btn.html();
        btn.html('<i class="fa-solid fa-spinner fa-spin"></i>').prop('disabled', true);

        $.ajax({
            url: "{{ route('students.generate-numbers') }}",
            type: "GET",
            data: { type: 'roll', class_id: classId, section_id: sectionId },
            success: function(res) {
                if (res.roll_no) {
                    $('#roll_no').val(res.roll_no).trigger('input');
                }
            },
            error: function() {
                alert('Could not auto-generate roll number.');
            },
            complete: function() {
                btn.html(orig).prop('disabled', false);
            }
        });
    });

    // ==========================================
    // 7. Parent Options & Sibling Search
    // ==========================================
    $('input[name="parent_type"]').change(function() {
        if ($('input[name="parent_type"]:checked').val() === 'existing') {
            $('#existing_parent_section').slideDown(200);
            $('#new_parent_fields').slideUp(200);
            $('#new_parent_fields').find('input[required]').prop('required', false);
            $('#existing_parent_selector').prop('required', true);
        } else {
            $('#existing_parent_section').slideUp(200);
            $('#new_parent_fields').slideDown(200);
            $('#father_name').prop('required', true);
            $('#father_phone').prop('required', true);
            $('#existing_parent_selector').prop('required', false);
        }
    });

    // Guardian Radio Toggle
    $('input[name="guardian_is"]').change(function() {
        $('#other_guardian_details').slideToggle(this.value === 'other');
    });

    // Address Copy
    $('#copy_address_checkbox').change(function() {
        if (this.checked) {
            let addr = $('#guardian_address').val() || $('#current_address').val();
            $('#permanent_address').val(addr);
        } else {
            $('#permanent_address').val('');
        }
    });

    // ==========================================
    // 8. Fee Groups Filter & Select All
    // ==========================================
    $('#fee-group-search').on('keyup', function() {
        let q = $(this).val().toLowerCase().trim();
        let visible = 0;
        $('.fee-group-col').each(function() {
            let name = $(this).data('name') || '';
            if (name.indexOf(q) > -1) {
                $(this).show();
                visible++;
            } else {
                $(this).hide();
            }
        });
        $('#fee-group-count').text(visible + ' fee group(s) ' + (q ? 'matching' : 'available'));
    });

    $('#fee-select-all').click(function() {
        $('.fee-group-col:visible .fee-group-checkbox').prop('checked', true);
    });

    $('#fee-deselect-all').click(function() {
        $('.fee-group-col:visible .fee-group-checkbox').prop('checked', false);
    });

    // ==========================================
    // 9. Dynamic Documents Repeater
    // ==========================================
    let docRowIndex = 1;
    $('#add_doc_row').click(function() {
        let row = `
        <tr class="border-b border-slate-100">
            <td class="p-2.5">
                <input type="text" name="documents[${docRowIndex}][name]" placeholder="e.g. Transfer Certificate / Marksheet" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-1.5 text-xs">
            </td>
            <td class="p-2.5">
                <input type="file" name="documents[${docRowIndex}][file]" class="text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
            </td>
            <td class="p-2.5 text-center">
                <button type="button" class="remove-doc-row text-red-500 hover:text-red-700 p-1.5 rounded-lg hover:bg-red-50 transition">
                    <i class="fa-solid fa-trash-can"></i>
                </button>
            </td>
        </tr>`;
        $('#documents_table tbody').append(row);
        docRowIndex++;
    });

    $(document).on('click', '.remove-doc-row', function() {
        if ($('#documents_table tbody tr').length > 1) {
            $(this).closest('tr').remove();
        } else {
            $(this).closest('tr').find('input').val('');
        }
    });

    // ==========================================
    // 10. Form Submission & 422 Handling
    // ==========================================
    function goToField($el) {
        if (!$el || !$el.length) return;
        var $pane = $el.closest('.tab-pane');
        if ($pane.length) {
            var $tab = $('#v-pills-tab a[href="#' + $pane.attr('id') + '"]');
            if ($tab.length && !$tab.hasClass('active')) {
                $tab.tab('show');
                var index = steps.indexOf('#' + $tab.attr('id'));
                if (index !== -1) updateProgress(index);
            }
        }
        setTimeout(function() {
            if (!$el.is(':visible')) return;
            $('html, body').animate({ scrollTop: Math.max($el.offset().top - 140, 0) }, 300);
            $el.trigger('focus');
        }, 250);
    }

    function refreshTabBadges() {
        steps.forEach(function(stepTabId) {
            var paneId = $(stepTabId).attr('href');
            var $pane = $(paneId);
            var errCount = $pane.find('.is-invalid, .pw-live-taken').length;
            var $badge = $(stepTabId).find('.pw-tab-error-count');
            if (errCount > 0) {
                $badge.text(errCount).removeClass('d-none');
            } else {
                $badge.text('0').addClass('d-none');
            }
        });
    }

    $('#final-submit-btn').click(function(e) {
        e.preventDefault();
        let form = $('#student-admission-form');
        let firstInvalid = null;

        form.find('input, select, textarea').each(function() {
            if (this.willValidate && !this.checkValidity()) {
                if (!firstInvalid) firstInvalid = this;
            }
        });

        if (firstInvalid) {
            goToField($(firstInvalid));
            firstInvalid.reportValidity();
            return false;
        }

        // Live check blockage check
        var blocked = null;
        form.find('[data-live-check]').each(function() {
            var key = $(this).attr('id') || $(this).attr('name');
            if (window.pwFieldState && window.pwFieldState[key] === 'taken') {
                blocked = $(this);
                return false;
            }
        });

        if (blocked) {
            goToField(blocked);
            return false;
        }

        // AJAX Form Submit
        var $btn = $(this);
        var origHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin mr-1.5"></i> Enrolling Student…');

        var formData = new FormData(form[0]);

        fetch(form.attr('action'), {
            method: 'POST',
            body: formData,
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        }).then(function(res) {
            return res.json().then(function(data) {
                return { status: res.status, data: data };
            }).catch(function() {
                return { status: res.status, data: {} };
            });
        }).then(function(result) {
            if (result.status >= 200 && result.status < 300) {
                if (result.data.redirect) {
                    window.location.href = result.data.redirect;
                    return;
                }
            }

            $btn.prop('disabled', false).html(origHtml);

            if (result.status === 422) {
                applyServerErrors(result.data.errors || {}, result.data.message);
                return;
            }

            alert(result.data.message || 'An error occurred while enrolling the student. Please try again.');
        }).catch(function() {
            $btn.prop('disabled', false).html(origHtml);
            $('#real-submit-btn').click();
        });
    });

    function applyServerErrors(errors, message) {
        $('.pw-field-error').remove();
        $('.is-invalid').removeClass('is-invalid');

        var $summary = $('#student-form-errors');
        var $list = $summary.find('.error-summary-list').empty();
        var keys = Object.keys(errors);

        keys.forEach(function(field) {
            var errText = errors[field][0];
            var $item = $('<li></li>').text(errText);
            $list.append($item);

            var $input = $('[name="' + field + '"], [name="' + field + '[]"]').first();
            if ($input.length) {
                $input.addClass('is-invalid');
                var $group = $input.closest('.form-group') || $input.parent();
                if (!$group.find('.pw-field-error').length) {
                    $group.append($('<div class="pw-field-error"><i class="fa-solid fa-circle-exclamation mr-1"></i> ' + errText + '</div>'));
                }
            }
        });

        $summary.slideDown(250);
        refreshTabBadges();

        var $first = $('.is-invalid').first();
        if ($first.length) {
            goToField($first);
        } else {
            $('html, body').animate({ scrollTop: $summary.offset().top - 100 }, 300);
        }
    }

    // Initialize Components on Load
    $(document).ready(function() {
        bindPhotoPreview('photo_upload', 'photo_preview', 'photo_placeholder');
        bindPhotoPreview('father_photo_upload', 'father_photo_preview', 'father_photo_placeholder');
        bindPhotoPreview('mother_photo_upload', 'mother_photo_preview', 'mother_photo_placeholder');

        // Select2 Existing Parent Search
        if ($.fn.select2) {
            $('#existing_parent_selector').select2({
                placeholder: "Search by Parent's Name, Mobile or Email...",
                allowClear: true,
                ajax: {
                    url: "{{ route('students.search-parents') }}",
                    dataType: 'json',
                    delay: 250,
                    data: function(params) {
                        return { q: params.term };
                    },
                    processResults: function(data) {
                        return { results: data.results || [] };
                    }
                }
            }).on('select2:select', function(e) {
                var data = e.params.data;
                if (data.guardian_address) {
                    $('#guardian_address').val(data.guardian_address);
                    $('#permanent_address').val(data.guardian_address);
                }
            });
        }

        // Initialize sections if class already selected
        var initClass = $('#school_class_id').val();
        if (initClass) {
            fetchSections(initClass, "{{ old('section_id') }}");
        }
    });
</script>
@endpush
