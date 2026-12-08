@extends('layouts.app')

@section('title', 'Add New Teacher - Human Resource')

@section('content')
<div class="space-y-6">
    @include('staff.partials.subnav')

    <!-- Header -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold text-sm">
                    <i class="fa-solid fa-chalkboard-user"></i>
                </span>
                <h1 class="text-lg font-black text-slate-800">Add New Teacher</h1>
            </div>
            <p class="text-xs text-slate-400 mt-1">Dedicated faculty onboarding with Teacher Portal login, access preset, class-teacher role &amp; subject assignments</p>
        </div>
        <a href="{{ route('staff.teachers') }}" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 border border-slate-200 self-start md:self-auto">
            <i class="fa-solid fa-arrow-left text-slate-500"></i>
            <span>Back to Teachers Roster</span>
        </a>
    </div>

    @if($errors->any())
    <div class="bg-rose-50 border border-rose-200 text-rose-700 p-4 rounded-xl text-xs space-y-1">
        @foreach($errors->all() as $err)
            <p>{{ $err }}</p>
        @endforeach
    </div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-6">
        <form action="{{ route('staff.teachers.store') }}" method="POST" class="space-y-6 text-xs">
            @csrf

            <!-- 1. Teacher Identity & Contact -->
            <div>
                <h3 class="text-xs font-black uppercase tracking-wider text-indigo-600 mb-3 flex items-center space-x-2 border-b border-slate-100 pb-2">
                    <i class="fa-solid fa-id-badge text-indigo-500"></i>
                    <span>1. Teacher Identity &amp; Qualifications</span>
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Teacher / Employee ID <span class="text-rose-500">*</span></label>
                        <input type="text" name="employee_id" value="{{ old('employee_id', $nextTeacherId) }}" required class="w-full font-mono font-bold rounded-xl border border-slate-200 px-3 py-2 bg-slate-50 focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">First Name <span class="text-rose-500">*</span></label>
                        <input type="text" name="first_name" value="{{ old('first_name') }}" required placeholder="e.g. Sunita" class="w-full rounded-xl border border-slate-200 px-3 py-2 focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Last Name</label>
                        <input type="text" name="last_name" value="{{ old('last_name') }}" placeholder="e.g. Verma" class="w-full rounded-xl border border-slate-200 px-3 py-2 focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Official Email (Login ID) <span class="text-rose-500">*</span></label>
                        <input type="email" name="email" value="{{ old('email') }}" required placeholder="teacher@school.example" class="w-full rounded-xl border border-slate-200 px-3 py-2 focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Phone Number</label>
                        <input type="text" name="phone" value="{{ old('phone') }}" placeholder="e.g. 9876543210" class="w-full rounded-xl border border-slate-200 px-3 py-2 focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Date of Joining</label>
                        <input type="date" name="joining_date" value="{{ old('joining_date', date('Y-m-d')) }}" class="w-full rounded-xl border border-slate-200 px-3 py-2 focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>
            </div>

            <!-- 2. Academic Role & Qualifications -->
            <div class="pt-4 border-t border-slate-100">
                <h3 class="text-xs font-black uppercase tracking-wider text-indigo-600 mb-3 flex items-center space-x-2 border-b border-slate-100 pb-2">
                    <i class="fa-solid fa-briefcase text-indigo-500"></i>
                    <span>2. Department, Designation &amp; Qualification</span>
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Department <span class="text-rose-500">*</span></label>
                        @if($departments->isNotEmpty())
                            <select name="department" required class="w-full rounded-xl border border-slate-200 px-3 py-2 focus:ring-2 focus:ring-indigo-500">
                                @foreach($departments as $d)
                                    @php $isTeachDept = str_contains(strtolower($d->name), 'academ') || str_contains(strtolower($d->name), 'teach'); @endphp
                                    <option value="{{ $d->name }}" {{ (old('department') ? old('department') === $d->name : $isTeachDept) ? 'selected' : '' }}>{{ $d->name }}</option>
                                @endforeach
                            </select>
                        @else
                            <input type="text" name="department" value="{{ old('department', 'Academics') }}" required class="w-full rounded-xl border border-slate-200 px-3 py-2">
                        @endif
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Designation <span class="text-rose-500">*</span></label>
                        @if($designations->isNotEmpty())
                            <select name="designation" required class="w-full rounded-xl border border-slate-200 px-3 py-2 focus:ring-2 focus:ring-indigo-500">
                                @foreach($designations as $des)
                                    @php $isTeachDes = str_contains(strtolower($des->name), 'teacher') || str_contains(strtolower($des->name), 'faculty'); @endphp
                                    <option value="{{ $des->name }}" {{ (old('designation') ? old('designation') === $des->name : $isTeachDes) ? 'selected' : '' }}>{{ $des->name }}</option>
                                @endforeach
                            </select>
                        @else
                            <input type="text" name="designation" value="{{ old('designation', 'Teacher') }}" required class="w-full rounded-xl border border-slate-200 px-3 py-2">
                        @endif
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Academic Qualification</label>
                        <input type="text" name="qualification" value="{{ old('qualification') }}" placeholder="e.g. M.Sc., B.Ed., CTET" class="w-full rounded-xl border border-slate-200 px-3 py-2 focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>
            </div>

            <!-- 3. Class Teacher & Subject Assignments -->
            <div class="pt-4 border-t border-slate-100 space-y-4">
                <h3 class="text-xs font-black uppercase tracking-wider text-indigo-600 mb-1 flex items-center space-x-2 border-b border-slate-100 pb-2">
                    <i class="fa-solid fa-book-open text-indigo-500"></i>
                    <span>3. Class Teacher &amp; Subject Allocation (Optional)</span>
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Assign as Class Teacher (In-Charge)</label>
                        <select name="in_charge_section_id" class="w-full rounded-xl border border-slate-200 px-3 py-2 focus:ring-2 focus:ring-indigo-500">
                            <option value="">-- Not a Class Teacher / Assign Later --</option>
                            @foreach($classes as $cls)
                                @foreach($cls->sections as $sec)
                                    <option value="{{ $sec->id }}" {{ (string) old('in_charge_section_id') === (string) $sec->id ? 'selected' : '' }}>
                                        {{ $cls->name }} — Section {{ $sec->name }}
                                    </option>
                                @endforeach
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label class="font-bold text-slate-700">Teaching Subjects &amp; Classes</label>
                        <button type="button" id="add-subject-row-btn" class="px-3 py-1 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 rounded-lg font-bold text-[11px] border border-indigo-200">
                            + Add Subject Row
                        </button>
                    </div>
                    <div id="subject-assignments-list" class="space-y-2">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200/70 subject-assignment-row">
                            <select name="subject_assignments[0][class_id]" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                                <option value="">-- Select Class --</option>
                                @foreach($classes as $cls)
                                    <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                                @endforeach
                            </select>
                            <select name="subject_assignments[0][section_id]" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                                <option value="">-- All Sections / Optional --</option>
                                @foreach($classes as $cls)
                                    @foreach($cls->sections as $sec)
                                        <option value="{{ $sec->id }}">{{ $cls->name }} - {{ $sec->name }}</option>
                                    @endforeach
                                @endforeach
                            </select>
                            <select name="subject_assignments[0][subject_id]" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                                <option value="">-- Select Subject --</option>
                                @foreach($subjects as $sub)
                                    <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. Compensation (Optional) -->
            <div class="pt-4 border-t border-slate-100">
                <h3 class="text-xs font-black uppercase tracking-wider text-indigo-600 mb-3 flex items-center space-x-2 border-b border-slate-100 pb-2">
                    <i class="fa-solid fa-wallet text-indigo-500"></i>
                    <span>4. Compensation Baseline (Optional)</span>
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Salary Template</label>
                        <select name="salary_template_id" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                            <option value="">-- Custom / Set Later --</option>
                            @foreach($templates as $tpl)
                                <option value="{{ $tpl->id }}">{{ $tpl->name }} (Basic: ₹{{ number_format($tpl->basic_salary) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Monthly Basic Pay (₹)</label>
                        <input type="number" name="basic_salary" value="{{ old('basic_salary') }}" min="0" step="100" placeholder="Leave blank to configure later" class="w-full font-bold rounded-xl border border-slate-200 px-3 py-2">
                    </div>
                </div>
            </div>

            <!-- 5. Teacher Portal Login & Access Preset -->
            <div class="pt-4 border-t border-slate-100">
                <h3 class="text-xs font-black uppercase tracking-wider text-amber-600 mb-3 flex items-center space-x-2 border-b border-slate-100 pb-2">
                    <i class="fa-solid fa-key text-amber-500"></i>
                    <span>5. Teacher Portal Login &amp; Module Permissions</span>
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-start">
                    <label class="inline-flex items-start space-x-2.5 p-3 rounded-xl border border-indigo-100 bg-indigo-50/50 cursor-pointer">
                        <input type="checkbox" name="create_login" value="1" checked class="mt-0.5 rounded text-indigo-600">
                        <div>
                            <div class="font-bold text-slate-800">Create Teacher Portal Login</div>
                            <div class="text-[11px] text-slate-500">Creates a TEACHER user account using the official email above</div>
                        </div>
                    </label>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Initial Portal Password</label>
                        <input type="text" name="portal_password" value="{{ old('portal_password', 'password') }}" minlength="6" placeholder="Min 6 characters" class="w-full font-mono rounded-xl border border-slate-200 px-3 py-2">
                        <label class="inline-flex items-center space-x-1.5 mt-2 text-[11px] text-slate-600 cursor-pointer">
                            <input type="checkbox" name="must_change_password" value="1" checked class="rounded text-indigo-600">
                            <span>Require password change on first login</span>
                        </label>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Module Access Preset</label>
                        <select name="permission_preset_id" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                            <option value="">-- Inherit Default Teacher Template --</option>
                            @foreach($presets as $preset)
                                <option value="{{ $preset->id }}" {{ (string) old('permission_preset_id') === (string) $preset->id ? 'selected' : '' }}>
                                    {{ $preset->name }} ({{ $preset->moduleCount() }} modules)
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end space-x-2 pt-4 border-t border-slate-100">
                <a href="{{ route('staff.teachers') }}" class="px-4 py-2 border border-slate-200 rounded-xl font-bold text-slate-600 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-bold transition shadow-xs flex items-center space-x-2">
                    <i class="fa-solid fa-check"></i>
                    <span>Save &amp; Onboard Teacher</span>
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
(function () {
    var btn = document.getElementById('add-subject-row-btn');
    var list = document.getElementById('subject-assignments-list');
    if (!btn || !list) return;
    var idx = 1;
    btn.addEventListener('click', function () {
        var first = list.querySelector('.subject-assignment-row');
        if (!first) return;
        var clone = first.cloneNode(true);
        clone.querySelectorAll('select').forEach(function (sel) {
            sel.name = sel.name.replace(/\[\d+\]/, '[' + idx + ']');
            sel.selectedIndex = 0;
        });
        list.appendChild(clone);
        idx++;
    });
})();
</script>
@endpush
@endsection
