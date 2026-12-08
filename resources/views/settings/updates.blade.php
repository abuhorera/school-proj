@extends('layouts.app')

@section('title', 'System Updates & Version Manager')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">

    <!-- Header Banner -->
    @php
        $failedChecks = collect($checks ?? [])->filter(fn ($ok) => !$ok)->count();
        $alertCount = !empty($staged) ? 1 : $failedChecks;
    @endphp
    <div class="relative overflow-hidden rounded-[22px] border border-blue-200/90 bg-white shadow-[0_12px_32px_-12px_rgba(37,99,235,0.28)]">
        <!-- Layered Abstract Wave Backdrop -->
        <img src="{{ asset('images/updates/banner-waves.svg') }}" alt="" aria-hidden="true" class="pointer-events-none select-none absolute inset-0 w-full h-full object-cover">

        <div class="relative z-10 px-5 py-5 sm:px-7 sm:py-5 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
            <div class="flex items-start sm:items-center gap-4 sm:gap-5 min-w-0">
                <!-- Glowing Mint Sync Icon Tile + Status Badge -->
                <div class="relative shrink-0">
                    <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl shadow-[0_10px_26px_rgba(16,185,129,0.28)] bg-white">
                        <img src="{{ asset('images/updates/sync-badge-icon.svg') }}" alt="System Updates" class="w-full h-full rounded-2xl">
                    </div>
                    @if($alertCount > 0)
                        <span class="absolute -top-1.5 -right-1.5 min-w-[20px] h-5 px-1 rounded-full bg-rose-500 text-white text-[10px] font-extrabold flex items-center justify-center ring-2 ring-white shadow-sm">
                            {{ $alertCount }}
                        </span>
                    @else
                        <span class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-emerald-500 text-white text-[10px] font-extrabold flex items-center justify-center ring-2 ring-white shadow-sm" title="System ready">
                            <i class="fa-solid fa-check text-[9px]"></i>
                        </span>
                    @endif
                </div>

                <!-- Vertical Divider -->
                <div class="hidden sm:block w-px self-stretch my-1 bg-slate-200/80 shrink-0"></div>

                <!-- Title, Pills & Description -->
                <div class="min-w-0 space-y-1.5">
                    <div class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full bg-emerald-500/10 border border-emerald-500/20 text-emerald-700 text-[11px] font-bold">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 shadow-[0_0_6px_rgba(16,185,129,0.75)]"></span>
                        <span>System Updates</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-lg sm:text-xl font-black tracking-tight text-slate-900">System Updates &amp; Release Manager</h1>
                        <span class="px-3 py-0.5 rounded-full bg-blue-600 text-white font-mono font-bold text-xs shadow-sm" style="background: linear-gradient(135deg, #2563eb 0%, #3b82f6 100%); color: #ffffff; box-shadow: 0 4px 12px -2px rgba(37, 99, 235, 0.45);">
                            v{{ $currentVersion }}
                        </span>
                    </div>

                    <p class="text-xs text-slate-600 flex items-start gap-1.5 leading-relaxed max-w-2xl">
                        <svg class="w-3.5 h-3.5 text-blue-600 shrink-0 mt-0.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z" clip-rule="evenodd"/>
                        </svg>
                        <span>Install versioned ZIP release packages with automatic pre-update backup, migration execution, cache reset, and rollback.</span>
                    </p>
                </div>
            </div>

            <!-- Right Pill CTA -->
            <div class="shrink-0 flex items-center">
                <a href="{{ route('settings.index') }}" class="inline-flex items-center space-x-2 px-5 py-2.5 rounded-full bg-blue-600 hover:brightness-110 text-white text-xs font-bold transition whitespace-nowrap" style="background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 52%, #3b82f6 100%); color: #ffffff; box-shadow: 0 10px 22px -4px rgba(37, 99, 235, 0.52);">
                    <i class="fa-solid fa-gear text-xs"></i>
                    <span>System &amp; AI Settings</span>
                    <i class="fa-solid fa-chevron-right text-[10px] opacity-90"></i>
                </a>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center space-x-2">
            <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('info'))
        <div class="p-4 rounded-xl bg-blue-50 border border-blue-200 text-blue-800 text-xs font-semibold flex items-center space-x-2">
            <i class="fa-solid fa-circle-info text-blue-600 text-sm"></i>
            <span>{{ session('info') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
            <div class="font-bold flex items-center space-x-1.5">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span>Update verification failed:</span>
            </div>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Server Readiness Checks -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3 text-xs">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">Server Readiness Checks</h2>
            <span class="text-[11px] text-slate-400">Max ZIP size: {{ number_format(config('updater.max_zip_kb', 51200) / 1024, 0) }} MB</span>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
            @php
                $checkLabels = [
                    'zip_extension' => 'PHP ZipArchive',
                    'app_writable' => 'app/ writable',
                    'views_writable' => 'views/ writable',
                    'routes_writable' => 'routes/ writable',
                    'migrations_writable' => 'migrations/ writable',
                    'storage_writable' => 'storage/ writable',
                ];
            @endphp
            @foreach($checkLabels as $key => $label)
                @php $ok = $checks[$key] ?? false; @endphp
                <div class="p-2.5 rounded-xl border {{ $ok ? 'bg-emerald-50/70 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' }} flex items-center justify-between">
                    <span class="font-semibold text-[11px]">{{ $label }}</span>
                    <i class="fa-solid {{ $ok ? 'fa-circle-check text-emerald-600' : 'fa-circle-xmark text-rose-600' }}"></i>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Step 2 Preview (Staged Package) -->
    @if(!empty($staged))
        <div class="bg-white rounded-2xl border-2 border-indigo-500 shadow-md overflow-hidden text-xs">
            <div class="px-6 py-4 bg-indigo-50 border-b border-indigo-200 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <span class="px-2 py-0.5 rounded-full bg-indigo-600 text-white font-bold text-[10px] uppercase">Verified &amp; Ready</span>
                    <h2 class="text-sm font-black text-slate-900 mt-1">
                        {{ $staged['filename'] }} — v{{ $staged['current_version'] }} → v{{ $staged['version'] }}
                    </h2>
                    @if(!empty($staged['notes']))
                        <p class="text-[11px] text-slate-600 mt-0.5">{{ $staged['notes'] }}</p>
                    @endif
                </div>
                <form method="POST" action="{{ route('settings.updates.apply') }}" onsubmit="return confirm('Apply update v{{ $staged['version'] }}? A pre-update backup of overwritten files will be created automatically.');">
                    @csrf
                    <input type="hidden" name="staging_token" value="{{ $staged['token'] }}">
                    <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl shadow-xs transition flex items-center space-x-2">
                        <i class="fa-solid fa-rocket"></i>
                        <span>Confirm &amp; Apply Update v{{ $staged['version'] }}</span>
                    </button>
                </form>
            </div>

            <div class="p-6 space-y-4">
                @if(!empty($staged['warnings']))
                    <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 space-y-1">
                        @foreach($staged['warnings'] as $warn)
                            <div class="font-semibold"><i class="fa-solid fa-triangle-exclamation mr-1.5"></i>{{ $warn }}</div>
                        @endforeach
                    </div>
                @endif

                <div>
                    <div class="font-bold text-slate-700 mb-2">
                        Files in Release ({{ count($staged['files'] ?? []) }})
                        @if(!empty($staged['migrations']))
                            • <span class="text-amber-700">{{ count($staged['migrations']) }} migration(s) will run automatically</span>
                        @endif
                    </div>
                    <div class="max-h-56 overflow-y-auto bg-slate-950 text-slate-200 rounded-xl p-3 font-mono text-[11px] space-y-1">
                        @foreach($staged['files'] ?? [] as $f)
                            <div class="flex items-center justify-between gap-3">
                                <span>{{ $f['target'] }}</span>
                                <span class="text-slate-400 shrink-0">{{ number_format(($f['size'] ?? 0) / 1024, 1) }} KB</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Step 1: Upload ZIP -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 text-xs">
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
            <div>
                <h2 class="text-sm font-bold text-slate-900">1. Upload &amp; Verify Release ZIP</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Package files are validated against allowed application paths before anything is touched.</p>
            </div>

            <form method="POST" action="{{ route('settings.updates.inspect') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="border-2 border-dashed border-slate-300 rounded-2xl p-6 text-center bg-slate-50/70 space-y-2">
                    <i class="fa-solid fa-file-zipper text-3xl text-indigo-500"></i>
                    <div class="font-bold text-slate-800">Select Update Package (.zip)</div>
                    <p class="text-[11px] text-slate-500">Must include <span class="font-mono font-semibold">manifest.json</span> at the ZIP root.</p>
                    <input type="file" name="package" accept=".zip" required class="mx-auto block text-xs text-slate-700 pt-2">
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2">
                    <a href="{{ route('settings.updates.manifest-sample') }}" class="text-indigo-600 hover:underline font-bold">
                        <i class="fa-solid fa-download mr-1"></i>Download Sample manifest.json
                    </a>
                    <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl transition">
                        <i class="fa-solid fa-shield-check mr-1.5"></i>Inspect &amp; Stage Package
                    </button>
                </div>
            </form>
        </div>

        <!-- Developer Packaging Guide -->
        <div class="bg-slate-900 text-slate-200 rounded-2xl border border-slate-800 p-5 space-y-3">
            <h2 class="text-sm font-bold text-white flex items-center space-x-2">
                <i class="fa-solid fa-terminal text-emerald-400"></i>
                <span>Build Update ZIP (Dev)</span>
            </h2>
            <p class="text-[11px] text-slate-300 leading-relaxed">
                From your local workspace, bundle changed files automatically using Artisan:
            </p>
            <div class="bg-slate-950 border border-slate-800 rounded-xl p-3 font-mono text-[10px] text-emerald-300 overflow-x-auto">
                php artisan app:package-update 1.1.0 --since=HEAD~1 --notes="New Parent Panel"
            </div>
            <p class="text-[11px] text-slate-400 leading-relaxed">
                Or specify exact paths:
            </p>
            <div class="bg-slate-950 border border-slate-800 rounded-xl p-3 font-mono text-[10px] text-cyan-300 overflow-x-auto">
                php artisan app:package-update 1.1.0 --paths=app/Http/Controllers/ParentPortalController.php,resources/views/portal/
            </div>
            <div class="text-[10px] text-slate-400 pt-1">
                Output saved in <span class="font-mono text-slate-200">storage/app/releases/</span>. Protected paths (<span class="font-mono">.env</span>, <span class="font-mono">storage/</span>, <span class="font-mono">vendor/</span>) are automatically blocked.
            </div>
        </div>
    </div>

    <!-- Update History & Rollback -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden text-xs">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">Update History &amp; Backups</h2>
            <span class="text-[11px] text-slate-500">Installed: <strong class="font-mono">v{{ $currentVersion }}</strong></span>
        </div>
        @php $latestAppliedBackup = collect($history)->first(fn ($h) => ($h['status'] ?? '') === 'applied')['backup_file'] ?? null; @endphp
        <div class="divide-y divide-slate-100">
            @forelse($history as $item)
                <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono font-black text-slate-900 text-sm">
                                v{{ $item['previous_version'] ?? '?' }} → v{{ $item['version'] ?? '?' }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ ($item['status'] ?? '') === 'applied' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                                {{ $item['status'] ?? 'applied' }}
                            </span>
                            <span class="text-[11px] text-slate-500">
                                {{ $item['files_count'] ?? 0 }} file(s)
                                @if(!empty($item['migrations_ran'])) • Migrations executed @endif
                            </span>
                        </div>
                        @if(!empty($item['notes']))
                            <p class="text-[11px] text-slate-600">{{ $item['notes'] }}</p>
                        @endif
                        <div class="text-[10px] text-slate-400">
                            Applied at {{ !empty($item['applied_at']) ? \Carbon\Carbon::parse($item['applied_at'])->format('d M Y, H:i') : '—' }}
                            @if(!empty($item['backup_file'])) • Backup: <span class="font-mono">{{ $item['backup_file'] }}</span> @endif
                        </div>
                    </div>

                    @if(($item['status'] ?? '') === 'applied' && !empty($item['backup_file']) && $item['backup_file'] === $latestAppliedBackup)
                        <form method="POST" action="{{ route('settings.updates.rollback') }}" onsubmit="return confirm('Rollback files to v{{ $item['previous_version'] ?? '' }}? Note: Database schema changes from migrations are not auto-dropped.');">
                            @csrf
                            <input type="hidden" name="backup_file" value="{{ $item['backup_file'] }}">
                            <button type="submit" class="px-3.5 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold rounded-xl transition">
                                <i class="fa-solid fa-rotate-left mr-1"></i>Rollback Files
                            </button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="p-8 text-center text-slate-400">
                    No ZIP updates applied yet. Current baseline version is <span class="font-mono font-bold text-slate-600">v{{ $currentVersion }}</span>.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
