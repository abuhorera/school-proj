@extends('layouts.app')

@section('title', $roleLabel . ' Role Template')

@section('content')
<div class="space-y-6">

    <div class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-col lg:flex-row lg:items-center gap-4">
        <div class="mr-auto">
            <h1 class="text-lg font-black text-slate-900">{{ $roleLabel }} role template</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                The baseline for every {{ strtolower($roleLabel) }} account that has not been given its own grants.
                <strong class="font-semibold text-slate-700">{{ $inheritingCount }}</strong>
                {{ \Illuminate\Support\Str::plural('account', $inheritingCount) }} currently
                {{ $inheritingCount === 1 ? 'follows' : 'follow' }} it.
            </p>
            @if (!$isConfigured)
                <p class="text-[11px] text-amber-700 font-semibold mt-1">
                    Not saved yet — the grid below shows the built-in academic defaults. Saving makes it explicit.
                </p>
            @endif
        </div>
        <a href="{{ route('teacher-access.index') }}"
           class="text-xs font-bold px-3 py-2 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50">
            Back to teachers
        </a>
    </div>

    @if (session('success'))
        @section('flash_success_handled', true)
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold px-4 py-3 rounded-xl">
            <i class="fa-solid fa-circle-check mr-1.5"></i>{{ session('success') }}
        </div>
    @endif

    <form method="POST" action="{{ route('teacher-access.role-defaults.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="role" value="{{ $role }}">

        <div class="bg-indigo-50 border border-indigo-200 rounded-2xl p-4 text-xs text-indigo-900">
            <strong class="font-bold">This changes {{ $inheritingCount }} {{ \Illuminate\Support\Str::plural('account', $inheritingCount) }} at once.</strong>
            Teachers who already have custom access are not affected — open them individually, or use
            <a href="{{ route('teacher-access.index') }}" class="underline font-semibold">bulk apply</a> with a preset.
        </div>

        @include('management.teacher_access.partials.matrix', [
            'grouped' => $grouped,
            'actions' => $actions,
            'matrix' => $matrix,
        ])

        <div class="sticky bottom-0 bg-white/95 backdrop-blur border border-slate-200 rounded-2xl p-3 flex items-center gap-3 shadow-lg">
            <span class="text-xs text-slate-500 mr-auto">Applies to every {{ strtolower($roleLabel) }} following the template.</span>
            <a href="{{ route('teacher-access.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">Cancel</a>
            <button onclick="return confirm('Save the template? {{ $inheritingCount }} account(s) change immediately.')"
                    class="text-xs font-bold bg-emerald-600 text-white px-4 py-2 rounded-lg hover:bg-emerald-700">
                <i class="fa-solid fa-floppy-disk mr-1"></i> Save role template
            </button>
        </div>
    </form>
</div>
@endsection
