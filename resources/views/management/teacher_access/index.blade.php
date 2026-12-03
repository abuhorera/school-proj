@extends('layouts.app')

@section('title', 'Teacher Role & Module Access')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 text-white p-6 rounded-2xl shadow-md border border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center space-x-2.5">
            <div class="w-10 h-10 rounded-xl bg-indigo-600/30 border border-indigo-400/40 flex items-center justify-center text-indigo-400 text-lg">
                <i class="fa-solid fa-user-shield"></i>
            </div>
            <div>
                <h1 class="text-xl font-black tracking-tight">Teacher Role & Module Access</h1>
                <p class="text-xs text-indigo-200/80">
                    Decide module by module what each teacher can open. Anything you do not grant disappears
                    from their menu and is refused if they reach for the URL directly.
                </p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('teacher-access.role-defaults') }}"
               class="bg-white/10 hover:bg-white/20 border border-white/20 text-xs font-bold px-3 py-2 rounded-xl flex items-center gap-1.5">
                <i class="fa-solid fa-layer-group text-[11px]"></i> Role template
            </a>
            <a href="{{ route('teacher-access.presets') }}"
               class="bg-white/10 hover:bg-white/20 border border-white/20 text-xs font-bold px-3 py-2 rounded-xl flex items-center gap-1.5">
                <i class="fa-solid fa-wand-magic-sparkles text-[11px]"></i> Presets
            </a>
        </div>
    </div>

    @if (session('success'))
        @section('flash_success_handled', true)
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold px-4 py-3 rounded-xl">
            <i class="fa-solid fa-circle-check mr-1.5"></i>{{ session('success') }}
        </div>
    @endif

    {{-- How it works --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
        <div class="bg-white border border-slate-200 rounded-2xl p-4">
            <div class="text-[10px] font-black uppercase tracking-widest text-slate-400">1 · Role template</div>
            <p class="text-xs text-slate-600 mt-1.5">
                The baseline every teacher follows until you give them their own grants.
                @if ($roleTemplateConfigured)
                    <span class="text-emerald-600 font-semibold">Configured.</span>
                @else
                    <span class="text-amber-600 font-semibold">Not configured yet — the built-in academic defaults apply.</span>
                @endif
            </p>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-4">
            <div class="text-[10px] font-black uppercase tracking-widest text-slate-400">2 · Per teacher</div>
            <p class="text-xs text-slate-600 mt-1.5">
                Open a teacher to tick exactly which of the {{ $totalModules }} modules they get, and whether they
                can only view or also create, edit and delete.
            </p>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-4">
            <div class="text-[10px] font-black uppercase tracking-widest text-slate-400">3 · Presets</div>
            <p class="text-xs text-slate-600 mt-1.5">
                Reusable sets such as Class Teacher or Exam Coordinator. Apply one to a single teacher or to
                many at once using the checkboxes below.
            </p>
        </div>
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('teacher-access.index') }}" class="bg-white border border-slate-200 rounded-2xl p-3 flex flex-wrap items-center gap-2">
        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search name or email…"
               class="text-xs border border-slate-300 rounded-lg px-3 py-2 w-56 focus:ring-1 focus:ring-indigo-400 focus:border-indigo-400">
        <select name="access" class="text-xs border border-slate-300 rounded-lg px-3 py-2">
            <option value="">All access modes</option>
            <option value="custom" @selected(($filters['access'] ?? '') === 'custom')>Custom grants</option>
            <option value="inherit" @selected(($filters['access'] ?? '') === 'inherit')>Following the role template</option>
            <option value="none" @selected(($filters['access'] ?? '') === 'none')>No modules at all</option>
        </select>
        <button class="text-xs font-bold bg-slate-900 text-white px-3 py-2 rounded-lg hover:bg-slate-700">Filter</button>
        @if (($filters['q'] ?? '') || ($filters['access'] ?? ''))
            <a href="{{ route('teacher-access.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">Reset</a>
        @endif
    </form>

    {{-- Teacher table + bulk apply --}}
    <form method="POST" action="{{ route('teacher-access.bulk-apply') }}" id="bulk-form">
        @csrf
        <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
            <div class="flex flex-wrap items-center gap-2 px-4 py-3 border-b border-slate-200 bg-slate-50">
                <span class="text-xs font-bold text-slate-700 mr-auto">
                    {{ $users->total() }} teacher {{ \Illuminate\Support\Str::plural('account', $users->total()) }}
                </span>
                <select name="preset_id" required class="text-xs border border-slate-300 rounded-lg px-2.5 py-1.5">
                    <option value="">Apply preset to selected…</option>
                    @foreach ($presets as $preset)
                        <option value="{{ $preset->id }}">{{ $preset->name }} ({{ $preset->moduleCount() }} modules)</option>
                    @endforeach
                </select>
                <button type="submit"
                        onclick="return confirm('Replace the selected teachers\' access with this preset? Their current grants are overwritten.')"
                        class="text-xs font-bold bg-indigo-600 text-white px-3 py-1.5 rounded-lg hover:bg-indigo-700">
                    Apply
                </button>
            </div>

            <table class="w-full text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600">
                    <tr>
                        <th class="px-3 py-2.5 w-8"><input type="checkbox" onclick="document.querySelectorAll('[name=\'user_ids[]\']').forEach(c => c.checked = this.checked)" class="h-4 w-4 rounded border-slate-300"></th>
                        <th class="px-3 py-2.5 text-left font-bold">Teacher</th>
                        <th class="px-3 py-2.5 text-left font-bold">Access mode</th>
                        <th class="px-3 py-2.5 text-left font-bold">Modules granted</th>
                        <th class="px-3 py-2.5 text-left font-bold">Can change</th>
                        <th class="px-3 py-2.5 text-left font-bold">Status</th>
                        <th class="px-3 py-2.5 text-right font-bold">Manage</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $user)
                        @php $summary = $summaries[$user->id]; $record = $staff[$user->id] ?? null; @endphp
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-3 py-3">
                                <input type="checkbox" name="user_ids[]" value="{{ $user->id }}" class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                            </td>
                            <td class="px-3 py-3">
                                <div class="font-semibold text-slate-800">{{ $user->name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $user->email }}</div>
                                @if ($record)
                                    <div class="text-[11px] text-slate-400">{{ $record->employee_id }} · {{ $record->designation }}{{ $record->department ? ' · ' . $record->department : '' }}</div>
                                @endif
                            </td>
                            <td class="px-3 py-3">
                                @if ($user->hasCustomModuleAccess())
                                    <span class="bg-indigo-50 text-indigo-700 text-[10px] font-bold px-2 py-0.5 rounded-full">Custom</span>
                                    @if ($user->module_access_updated_at)
                                        <div class="text-[10px] text-slate-400 mt-1">set {{ $user->module_access_updated_at->diffForHumans() }}</div>
                                    @endif
                                @else
                                    <span class="bg-slate-100 text-slate-600 text-[10px] font-bold px-2 py-0.5 rounded-full">Role template</span>
                                @endif
                            </td>
                            <td class="px-3 py-3">
                                @if ($summary['modules'] === 0)
                                    <span class="text-rose-600 font-bold">None — dashboard only</span>
                                @else
                                    <span class="font-bold text-slate-800">{{ $summary['modules'] }}</span>
                                    <span class="text-slate-400">/ {{ $totalModules }}</span>
                                    <div class="mt-1 h-1.5 w-24 bg-slate-100 rounded-full overflow-hidden">
                                        <div class="h-full bg-indigo-500" style="width: {{ round($summary['modules'] / max($totalModules, 1) * 100) }}%"></div>
                                    </div>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-slate-600">
                                {{ $summary['writes'] }} write
                                @if ($summary['deletes'])
                                    <span class="text-rose-600 font-semibold">· {{ $summary['deletes'] }} delete</span>
                                @endif
                            </td>
                            <td class="px-3 py-3">
                                @if ($user->is_active === false)
                                    <span class="bg-rose-50 text-rose-700 text-[10px] font-bold px-2 py-0.5 rounded-full">Suspended</span>
                                @else
                                    <span class="bg-emerald-50 text-emerald-700 text-[10px] font-bold px-2 py-0.5 rounded-full">Active</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-right">
                                <a href="{{ route('teacher-access.edit', $user) }}"
                                   class="text-xs font-bold text-indigo-600 hover:text-indigo-800">
                                    Edit access <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-slate-500">
                                No teacher accounts match. Teacher logins are created under
                                <a href="{{ route('staff.index') }}" class="text-indigo-600 font-semibold">Human Resource → Staff</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </form>

    {{ $users->links() }}
</div>
@endsection
