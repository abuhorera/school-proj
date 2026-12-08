@extends('layouts.app')

@section('title', 'Edit Hostel - ' . $hostel->name)

@section('content')
<div class="px-4 py-3 space-y-6">
    @include('hostel.nav', [
        'title' => 'Edit Hostel · ' . $hostel->name,
        'subtitle' => 'Update residential hall details, block classification, location, and warden notes.'
    ])

    <div class="max-w-3xl mx-auto bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-pen-to-square"></i>
                </span>
                <h2 class="text-sm font-black text-slate-800">Update Hostel: {{ $hostel->name }}</h2>
            </div>
            <a href="{{ route('school.hostel.hostels') }}"
               class="px-3.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 transition inline-flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-left"></i> Back to Hostels
            </a>
        </div>

        <form action="{{ route('school.hostel.hostels.update', $hostel->id) }}" method="POST" class="p-6 space-y-5 text-xs">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <div class="md:col-span-8">
                    <label class="block font-bold text-slate-700 mb-1.5">Hostel Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $hostel->name) }}" required
                           class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                </div>
                <div class="md:col-span-4">
                    <label class="block font-bold text-slate-700 mb-1.5">Hostel Type <span class="text-rose-500">*</span></label>
                    <select name="type" required class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50">
                        <option value="Boys" {{ strtolower($hostel->type) == 'boys' ? 'selected' : '' }}>Boys</option>
                        <option value="Girls" {{ strtolower($hostel->type) == 'girls' ? 'selected' : '' }}>Girls</option>
                        <option value="Mixed" {{ strtolower($hostel->type) == 'mixed' ? 'selected' : '' }}>Mixed</option>
                        <option value="Staff" {{ strtolower($hostel->type) == 'staff' ? 'selected' : '' }}>Staff</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Campus Location / Address</label>
                <input type="text" name="address" value="{{ old('address', $hostel->address) }}"
                       class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Notes &amp; Warden Information</label>
                <textarea name="note" rows="3"
                          class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">{{ old('note', $hostel->note) }}</textarea>
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end gap-2">
                <a href="{{ route('school.hostel.hostels') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700 transition">Cancel</a>
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold text-white transition cursor-pointer hover:brightness-110"
                        style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%); box-shadow: 0 4px 12px -2px rgba(234, 88, 12, 0.35);">
                    <i class="fa-solid fa-floppy-disk mr-1.5"></i> Update Hostel
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
