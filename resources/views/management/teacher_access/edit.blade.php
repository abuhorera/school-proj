@extends('layouts.app')

@section('title', 'Access · ' . $user->name)

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-col lg:flex-row lg:items-center gap-4">
        <div class="flex items-center gap-3 mr-auto">
            <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg font-black">
                {{ strtoupper(substr($user->name, 0, 2)) }}
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-lg font-black text-slate-900">{{ $user->name }}</h1>
                    <span class="bg-slate-100 text-slate-600 text-[10px] font-bold px-2 py-0.5 rounded-full">{{ $user->role_label }}</span>
                    @if ($user->hasCustomModuleAccess())
                        <span class="bg-indigo-50 text-indigo-700 text-[10px] font-bold px-2 py-0.5 rounded-full">Custom access</span>
                    @else
                        <span class="bg-amber-50 text-amber-700 text-[10px] font-bold px-2 py-0.5 rounded-full">Following the role template</span>
                    @endif
                    @if ($user->is_active === false)
                        <span class="bg-rose-50 text-rose-700 text-[10px] font-bold px-2 py-0.5 rounded-full">Suspended</span>
                    @endif
                </div>
                <div class="text-xs text-slate-500 mt-0.5">
                    {{ $user->email }}
                    @if ($staff)
                        · {{ $staff->employee_id }} · {{ $staff->designation }}{{ $staff->department ? ' (' . $staff->department . ')' : '' }}
                    @endif
                </div>
                @if ($grantedBy && $grantedBy->grantedBy)
                    <div class="text-[11px] text-slate-400 mt-0.5">
                        Last changed by {{ $grantedBy->grantedBy->name }}, {{ $grantedBy->updated_at->diffForHumans() }}
                    </div>
                @endif
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('teacher-access.toggle-active', $user) }}">
                @csrf
                <button onclick="return confirm('{{ $user->is_active === false ? 'Let this account sign in again?' : 'Suspend this account? They will not be able to sign in.' }}')"
                        class="text-xs font-bold px-3 py-2 rounded-xl border {{ $user->is_active === false ? 'border-emerald-300 text-emerald-700 hover:bg-emerald-50' : 'border-rose-300 text-rose-700 hover:bg-rose-50' }}">
                    <i class="fa-solid {{ $user->is_active === false ? 'fa-unlock' : 'fa-ban' }} text-[11px] mr-1"></i>
                    {{ $user->is_active === false ? 'Restore sign-in' : 'Suspend sign-in' }}
                </button>
            </form>
            <a href="{{ route('teacher-access.index') }}"
               class="text-xs font-bold px-3 py-2 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50">
                Back to list
            </a>
        </div>
    </div>

    @if (session('success'))
        @section('flash_success_handled', true)
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold px-4 py-3 rounded-xl">
            <i class="fa-solid fa-circle-check mr-1.5"></i>{{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        @section('flash_handled', true)
        <div class="bg-rose-50 border border-rose-200 text-rose-800 text-xs px-4 py-3 rounded-xl">
            @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    {{-- Shortcuts: preset, copy, reset --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
        <form method="POST" action="{{ route('teacher-access.apply-preset', $user) }}"
              class="bg-white border border-slate-200 rounded-2xl p-4 space-y-2">
            @csrf
            <div class="text-[10px] font-black uppercase tracking-widest text-slate-400">Start from a preset</div>
            <select name="preset_id" required class="w-full text-xs border border-slate-300 rounded-lg px-2.5 py-2">
                <option value="">Choose a preset…</option>
                @foreach ($presets as $preset)
                    <option value="{{ $preset->id }}">{{ $preset->name }} — {{ $preset->moduleCount() }} modules</option>
                @endforeach
            </select>
            <button onclick="return confirm('Replace this teacher\'s access with the preset?')"
                    class="w-full text-xs font-bold bg-indigo-600 text-white px-3 py-2 rounded-lg hover:bg-indigo-700">
                Apply preset
            </button>
            <p class="text-[11px] text-slate-500">Overwrites every tick below, then saves immediately.</p>
        </form>

        <form method="POST" action="{{ route('teacher-access.copy-from', $user) }}"
              class="bg-white border border-slate-200 rounded-2xl p-4 space-y-2">
            @csrf
            <div class="text-[10px] font-black uppercase tracking-widest text-slate-400">Copy from another teacher</div>
            <select name="source_id" required class="w-full text-xs border border-slate-300 rounded-lg px-2.5 py-2">
                <option value="">Choose a teacher…</option>
                @foreach ($peers as $peer)
                    <option value="{{ $peer->id }}">{{ $peer->name }} ({{ $peer->email }})</option>
                @endforeach
            </select>
            <button {{ $peers->isEmpty() ? 'disabled' : '' }}
                    onclick="return confirm('Copy that teacher\'s access onto this one?')"
                    class="w-full text-xs font-bold bg-slate-900 text-white px-3 py-2 rounded-lg hover:bg-slate-700 disabled:opacity-40 disabled:cursor-not-allowed">
                Copy access
            </button>
            <p class="text-[11px] text-slate-500">
                {{ $peers->isEmpty() ? 'No other teacher has custom access yet.' : 'Only teachers with custom access are listed.' }}
            </p>
        </form>

        <form method="POST" action="{{ route('teacher-access.reset', $user) }}"
              class="bg-white border border-slate-200 rounded-2xl p-4 space-y-2">
            @csrf
            <div class="text-[10px] font-black uppercase tracking-widest text-slate-400">Back to the role template</div>
            <p class="text-[11px] text-slate-500">
                Deletes this teacher's own grants so they follow the
                <a href="{{ route('teacher-access.role-defaults') }}" class="text-indigo-600 font-semibold">{{ $user->role_label }} template</a>
                again, and change with it from then on.
            </p>
            <button {{ $user->hasCustomModuleAccess() ? '' : 'disabled' }}
                    onclick="return confirm('Drop this teacher\'s own grants and follow the role template?')"
                    class="w-full text-xs font-bold px-3 py-2 rounded-lg border border-amber-300 text-amber-700 hover:bg-amber-50 disabled:opacity-40 disabled:cursor-not-allowed">
                Reset to role template
            </button>
        </form>
    </div>

    {{-- The grid --}}
    <form method="POST" action="{{ route('teacher-access.update', $user) }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 text-xs text-amber-900">
            <strong class="font-bold">How this is enforced.</strong>
            A module without <em>View</em> never appears in this teacher's sidebar, and the URL is refused with a
            403 if they try it anyway. <em>View</em> is the floor: ticking Create, Edit or Delete switches View on,
            and clearing View clears the rest. Finance rules from the role (fees, payroll, canteen tills) still
            apply on top — granting the Finance module here does not let a teacher collect money unless their role
            allows it.
        </div>

        @include('management.teacher_access.partials.matrix', [
            'grouped' => $grouped,
            'actions' => $actions,
            'matrix' => $matrix,
            'compareMatrix' => $user->hasCustomModuleAccess() ? $roleMatrix : null,
            'compareLabel' => 'role template',
        ])

        <div class="sticky bottom-0 bg-white/95 backdrop-blur border border-slate-200 rounded-2xl p-3 flex items-center gap-3 shadow-lg">
            <span class="text-xs text-slate-500 mr-auto">
                Saving switches {{ $user->name }} to custom access; the role template no longer applies to them.
            </span>
            <a href="{{ route('teacher-access.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">Cancel</a>
            <button class="text-xs font-bold bg-emerald-600 text-white px-4 py-2 rounded-lg hover:bg-emerald-700">
                <i class="fa-solid fa-floppy-disk mr-1"></i> Save access
            </button>
        </div>
    </form>
</div>
@endsection
