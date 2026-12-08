@extends('layouts.app')

@section('title', 'Add New Hostel')

@section('content')
<div class="px-4 py-3 space-y-6">
    @include('hostel.nav', [
        'title' => 'Register New Hostel Block',
        'subtitle' => 'Create a campus residential building with warden contact and location notes.'
    ])

    <div class="max-w-3xl mx-auto bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-building"></i>
                </span>
                <h2 class="text-sm font-black text-slate-800">Hostel Block Details</h2>
            </div>
            <a href="{{ route('school.hostel.hostels') }}"
               class="px-3.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 transition inline-flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-left"></i> Back to Hostels
            </a>
        </div>

        <form action="{{ route('school.hostel.hostels.store') }}" method="POST" class="p-6 space-y-5 text-xs">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <div class="md:col-span-8">
                    <label class="block font-bold text-slate-700 mb-1.5">Hostel Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Tagore Hall, Gargi Bhawan"
                           class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                </div>
                <div class="md:col-span-4">
                    <label class="block font-bold text-slate-700 mb-1.5">Hostel Type <span class="text-rose-500">*</span></label>
                    <select name="type" required class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50">
                        <option value="Boys" {{ old('type', 'Boys') == 'Boys' ? 'selected' : '' }}>Boys</option>
                        <option value="Girls" {{ old('type') == 'Girls' ? 'selected' : '' }}>Girls</option>
                        <option value="Mixed" {{ old('type') == 'Mixed' ? 'selected' : '' }}>Mixed</option>
                        <option value="Staff" {{ old('type') == 'Staff' ? 'selected' : '' }}>Staff</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Campus Location / Address</label>
                <input type="text" name="address" value="{{ old('address') }}" placeholder="e.g. West Campus, Gate No. 3, Near Sports Ground"
                       class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Notes &amp; Warden Information</label>
                <textarea name="note" rows="3" placeholder="Warden contacts, rules, emergency numbers, etc."
                          class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">{{ old('note') }}</textarea>
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end gap-2">
                <a href="{{ route('school.hostel.hostels') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700 transition">Cancel</a>
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold text-white transition cursor-pointer hover:brightness-110"
                        style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%); box-shadow: 0 4px 12px -2px rgba(234, 88, 12, 0.35);">
                    <i class="fa-solid fa-floppy-disk mr-1.5"></i> Save Hostel
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
