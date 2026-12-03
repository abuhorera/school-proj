@extends('layouts.app')

@section('title', 'Access Presets')

@section('content')
<div class="space-y-6">

    <div class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-col lg:flex-row lg:items-center gap-4">
        <div class="mr-auto">
            <h1 class="text-lg font-black text-slate-900">Access presets</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Reusable grant sets you can apply to one teacher or to many at once. Editing a preset does not
                change teachers it was already applied to — apply it again to roll the change out.
            </p>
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

    @if ($errors->any())
        @section('flash_handled', true)
        <div class="bg-rose-50 border border-rose-200 text-rose-800 text-xs px-4 py-3 rounded-xl">
            @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    {{-- Existing presets --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach ($presets as $preset)
            @php $matrix = $preset->matrix(); @endphp
            <div class="bg-white border border-slate-200 rounded-2xl p-4 space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h3 class="font-bold text-sm text-slate-900 flex items-center gap-2">
                            {{ $preset->name }}
                            @if ($preset->is_system)
                                <span class="bg-slate-100 text-slate-500 text-[9px] font-bold uppercase px-1.5 py-0.5 rounded">Built in</span>
                            @endif
                        </h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">{{ $preset->description }}</p>
                    </div>
                    <span class="shrink-0 bg-indigo-50 text-indigo-700 text-[10px] font-bold px-2 py-0.5 rounded-full">
                        {{ $preset->moduleCount() }} modules
                    </span>
                </div>

                <div class="flex flex-wrap gap-1">
                    @forelse (\App\Support\Modules::compactMatrix($matrix) as $module => $granted)
                        <span class="text-[10px] bg-slate-50 border border-slate-200 text-slate-600 px-1.5 py-0.5 rounded"
                              title="{{ implode(', ', $granted) }}">
                            {{ \App\Support\Modules::label($module) }}
                            @if (count($granted) > 1)
                                <span class="text-indigo-500 font-bold">+{{ count($granted) - 1 }}</span>
                            @endif
                        </span>
                    @empty
                        <span class="text-[11px] text-rose-600 font-semibold">No modules — dashboard only.</span>
                    @endforelse
                </div>

                <div class="flex items-center gap-2 pt-2 border-t border-slate-100">
                    <form method="POST" action="{{ route('teacher-access.presets.update', $preset) }}"
                          class="flex items-center gap-1.5 mr-auto">
                        @csrf
                        @method('PUT')
                        <input type="text" name="name" value="{{ $preset->name }}" required maxlength="80"
                               class="text-xs border border-slate-300 rounded-lg px-2 py-1 w-28">
                        <input type="text" name="description" value="{{ $preset->description }}" maxlength="200"
                               placeholder="Description"
                               class="text-xs border border-slate-300 rounded-lg px-2 py-1 w-40">
                        <button class="text-[11px] font-bold text-indigo-600 hover:text-indigo-800">Rename</button>
                    </form>

                    @unless ($preset->is_system)
                        <form method="POST" action="{{ route('teacher-access.presets.destroy', $preset) }}">
                            @csrf
                            @method('DELETE')
                            <button onclick="return confirm('Delete this preset? Teachers it was applied to keep their access.')"
                                    class="text-[11px] font-bold text-rose-600 hover:text-rose-800">Delete</button>
                        </form>
                    @endunless
                </div>
            </div>
        @endforeach
    </div>

    {{-- New preset --}}
    <form method="POST" action="{{ route('teacher-access.presets.store') }}" class="space-y-4">
        @csrf
        <div class="bg-white border border-slate-200 rounded-2xl p-4 space-y-3">
            <h2 class="text-sm font-bold text-slate-900">Create a preset</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label class="text-[11px] font-bold text-slate-600 block mb-1">Name</label>
                    <input type="text" name="name" value="{{ old('name') }}" required maxlength="80"
                           placeholder="e.g. Primary Section Teacher"
                           class="w-full text-xs border border-slate-300 rounded-lg px-2.5 py-2">
                </div>
                <div>
                    <label class="text-[11px] font-bold text-slate-600 block mb-1">Description</label>
                    <input type="text" name="description" value="{{ old('description') }}" maxlength="200"
                           placeholder="One line about who this is for"
                           class="w-full text-xs border border-slate-300 rounded-lg px-2.5 py-2">
                </div>
            </div>
        </div>

        @include('management.teacher_access.partials.matrix', [
            'grouped' => $grouped,
            'actions' => $actions,
            'matrix' => \App\Support\Modules::emptyMatrix(),
        ])

        <div class="sticky bottom-0 bg-white/95 backdrop-blur border border-slate-200 rounded-2xl p-3 flex items-center gap-3 shadow-lg">
            <span class="text-xs text-slate-500 mr-auto">Saved presets appear in the list above and in the bulk-apply picker.</span>
            <button class="text-xs font-bold bg-emerald-600 text-white px-4 py-2 rounded-lg hover:bg-emerald-700">
                <i class="fa-solid fa-plus mr-1"></i> Create preset
            </button>
        </div>
    </form>
</div>
@endsection
