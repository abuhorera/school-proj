@extends('layouts.app')

@section('title', 'Edit Staff & Portal Login - Human Resource')

@section('content')
<div class="space-y-6">
    @include('staff.partials.subnav')

    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 flex items-center justify-between">
        <div>
            <h1 class="text-lg font-black text-slate-800">Edit Staff Member: {{ $member->full_name }}</h1>
            <p class="text-xs text-slate-400 mt-0.5">Update profile details and link or reset Teacher Portal login</p>
        </div>
        <a href="{{ route('staff.index') }}" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition border border-slate-200">
            &larr; Back to Directory
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-6">
        <form action="{{ route('staff.update', $member->id) }}" method="POST" class="space-y-5 text-xs">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Employee ID <span class="text-rose-500">*</span></label>
                    <input type="text" name="employee_id" value="{{ old('employee_id', $member->employee_id) }}" required class="w-full font-mono font-bold rounded-xl border border-slate-200 px-3 py-2 bg-slate-50">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">First Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="first_name" value="{{ old('first_name', $member->first_name) }}" required class="w-full rounded-xl border border-slate-200 px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Last Name</label>
                    <input type="text" name="last_name" value="{{ old('last_name', $member->last_name) }}" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Official Email <span class="text-rose-500">*</span></label>
                    <input type="email" name="email" value="{{ old('email', $member->email) }}" required class="w-full rounded-xl border border-slate-200 px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone', $member->phone) }}" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Status <span class="text-rose-500">*</span></label>
                    <select name="status" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                        <option value="active" {{ $member->status === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ $member->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Department <span class="text-rose-500">*</span></label>
                    <select name="department" required class="w-full rounded-xl border border-slate-200 px-3 py-2">
                        @foreach($departments as $d)
                            <option value="{{ $d->name }}" {{ $member->department === $d->name ? 'selected' : '' }}>{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Designation <span class="text-rose-500">*</span></label>
                    <select name="designation" required class="w-full rounded-xl border border-slate-200 px-3 py-2">
                        @foreach($designations as $des)
                            <option value="{{ $des->name }}" {{ $member->designation === $des->name ? 'selected' : '' }}>{{ $des->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Qualification</label>
                    <input type="text" name="qualification" value="{{ old('qualification', $member->qualification) }}" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                </div>
            </div>

            <!-- Portal Login Section -->
            <div class="pt-4 border-t border-slate-100">
                <h3 class="text-xs font-black uppercase tracking-wider text-indigo-600 mb-3">Teacher Portal Login</h3>
                @if($member->user)
                    <div class="p-3 bg-emerald-50 border border-emerald-200 rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="font-bold text-emerald-900">Linked Account: {{ $member->user->email }} ({{ $member->user->role_label }})</div>
                            <div class="text-[11px] text-emerald-700">Leave password blank to keep existing password.</div>
                        </div>
                        <input type="text" name="portal_password" minlength="6" placeholder="Reset password (optional)" class="px-3 py-1.5 bg-white border border-emerald-300 rounded-lg font-mono text-xs">
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                        <label class="inline-flex items-center space-x-2.5 p-3 rounded-xl border border-indigo-100 bg-indigo-50/50 cursor-pointer">
                            <input type="checkbox" name="create_login" value="1" checked class="rounded text-indigo-600">
                            <div>
                                <div class="font-bold text-slate-800">Create / Link Teacher Portal Login</div>
                                <div class="text-[11px] text-slate-500">Uses official email above to enable marks entry &amp; faculty portal</div>
                            </div>
                        </label>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Initial Portal Password</label>
                            <input type="text" name="portal_password" value="password" minlength="6" class="w-full font-mono rounded-xl border border-slate-200 px-3 py-2">
                        </div>
                    </div>
                @endif
            </div>

            <div class="flex items-center justify-end space-x-2 pt-4 border-t border-slate-100">
                <a href="{{ route('staff.index') }}" class="px-4 py-2 border border-slate-200 rounded-xl font-bold text-slate-600 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold shadow-xs">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
