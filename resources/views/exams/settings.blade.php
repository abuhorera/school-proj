@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', 'Report Card Branding & Settings')

@section('content')
<div class="space-y-6">
    @include('exams.partials.subnav')

    @if(session('success'))
    <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl flex items-center justify-between text-xs">
        <span><i class="fa-solid fa-circle-check mr-1.5"></i>{{ session('success') }}</span>
        <button onclick="this.parentElement.remove()"><i class="fa-solid fa-xmark"></i></button>
    </div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs max-w-3xl mx-auto p-6">
        <h3 class="font-bold text-slate-800 text-sm mb-1">Report Card Header &amp; Signatory Assets</h3>
        <p class="text-xs text-slate-500 mb-5">Configure school website, logo, Principal signature, and official seal printed on every Progress Report.</p>

        <form action="{{ route('exams.settings.save') }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Website</label>
                    <input type="text" name="website" value="{{ old('website', $school->website ?? '') }}" placeholder="e.g. www.idpsbachhol.in" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Contact Phone</label>
                    <input type="text" name="phone" value="{{ old('phone', $school->phone ?? '') }}" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Email</label>
                    <input type="email" name="email" value="{{ old('email', $school->email ?? '') }}" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Address</label>
                    <input type="text" name="address" value="{{ old('address', $school->address ?? '') }}" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg">
                </div>
            </div>

            @if($errors->any())
            <div class="p-3 bg-rose-50 border border-rose-200 text-rose-700 rounded-lg text-xs font-semibold">
                {{ $errors->first() }}
            </div>
            @endif

            <div class="pt-3 border-t border-slate-100">
                <div class="font-bold text-slate-800 mb-1">Annual Combined Report Weightage (Term 1 + Term 2 = 100%)</div>
                <p class="text-[11px] text-slate-500 mb-2">Controls how Overall Grand Total is weighted when Term 1 and Term 2 are combined (default 50% + 50%).</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Term 1 Weightage (%)</label>
                        <input type="number" step="0.01" min="0" max="100" id="t1WeightInput" name="report_term1_weightage" value="{{ old('report_term1_weightage', (float) ($school->report_term1_weightage ?? 50)) }}" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Term 2 Weightage (%)</label>
                        <input type="number" step="0.01" min="0" max="100" id="t2WeightInput" name="report_term2_weightage" value="{{ old('report_term2_weightage', (float) ($school->report_term2_weightage ?? 50)) }}" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg">
                    </div>
                </div>
            </div>
            <script>
                document.getElementById('t1WeightInput')?.addEventListener('input', function () {
                    const v = parseFloat(this.value);
                    if (!isNaN(v) && v >= 0 && v <= 100) {
                        document.getElementById('t2WeightInput').value = Math.round((100 - v) * 100) / 100;
                    }
                });
            </script>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2 border-t border-slate-100">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">School Logo</label>
                    @if($school->logo ?? null)
                        <img src="{{ asset($school->logo) }}" alt="Logo" class="h-12 mb-2 rounded border border-slate-200 p-1">
                    @endif
                    <input type="file" name="logo_file" accept="image/*" class="w-full text-[11px]">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Principal Signature (PNG/JPG)</label>
                    @if($school->principal_signature_path ?? null)
                        <img src="{{ asset($school->principal_signature_path) }}" alt="Signature" class="h-12 mb-2 rounded border border-slate-200 p-1">
                    @endif
                    <input type="file" name="principal_signature_file" accept="image/*" class="w-full text-[11px]">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">School Stamp / Seal (PNG/JPG)</label>
                    @if($school->school_stamp_path ?? null)
                        <img src="{{ asset($school->school_stamp_path) }}" alt="Stamp" class="h-12 mb-2 rounded border border-slate-200 p-1">
                    @endif
                    <input type="file" name="school_stamp_file" accept="image/*" class="w-full text-[11px]">
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end">
                <button type="submit" class="px-5 py-2 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded-xl shadow-xs">
                    <i class="fa-solid fa-floppy-disk mr-1"></i>Save Branding &amp; Assets
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
