@extends('layouts.app')

@section('title', 'Lab Incidents - Safety & Hazard Log')

@section('content')
<div class="px-4 py-3 space-y-6">
    @include('labs._header', [
        'title' => 'Lab Safety Incidents',
        'subtitle' => 'Log chemical spills, glassware breakage, electrical hazards, injuries, and near misses.',
        'hideSetupBtn' => true
    ])

    <!-- 4 KPI Stat Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs flex items-start justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Open Incidents</div>
                <div class="text-2xl font-black mt-1 {{ $openCount > 0 ? 'text-rose-600' : 'text-slate-900' }}">{{ $openCount }}</div>
                <div class="text-[11px] text-slate-500 mt-1">Awaiting resolution</div>
            </div>
            <span class="w-10 h-10 rounded-xl {{ $openCount > 0 ? 'bg-rose-50 text-rose-600' : 'bg-slate-100 text-slate-500' }} flex items-center justify-center shrink-0"><i class="fa-solid fa-triangle-exclamation"></i></span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs flex items-start justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Serious &amp; Open</div>
                <div class="text-2xl font-black mt-1 {{ $seriousAndOpenCount > 0 ? 'text-rose-700' : 'text-slate-900' }}">{{ $seriousAndOpenCount }}</div>
                <div class="text-[11px] text-slate-500 mt-1">Immediate attention</div>
            </div>
            <span class="w-10 h-10 rounded-xl bg-rose-50 text-rose-700 flex items-center justify-center shrink-0"><i class="fa-solid fa-fire-flame-curved"></i></span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs flex items-start justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Injuries (90d)</div>
                <div class="text-2xl font-black text-amber-600 mt-1">{{ $injuries90Days }}</div>
                <div class="text-[11px] text-slate-500 mt-1">Last 3 months</div>
            </div>
            <span class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0"><i class="fa-solid fa-kit-medical"></i></span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs flex items-start justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Incidents (90d)</div>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ $incidents90Days }}</div>
                <div class="text-[11px] text-slate-500 mt-1">Total logged</div>
            </div>
            <span class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center shrink-0"><i class="fa-solid fa-shield-halved"></i></span>
        </div>
    </div>

    <!-- Incidents Table Panel -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="px-5 py-4 bg-slate-50/70 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-1.5">
                <a href="{{ route('labs.incidents', ['tab' => 'open']) }}"
                   class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition inline-flex items-center gap-1.5 {{ $tab === 'open' ? 'bg-rose-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    <i class="fa-solid fa-circle-exclamation"></i> Open <span class="opacity-80 ml-0.5">{{ $openCount }}</span>
                </a>
                <a href="{{ route('labs.incidents', ['tab' => 'closed']) }}"
                   class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition inline-flex items-center gap-1.5 {{ $tab === 'closed' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    <i class="fa-solid fa-circle-check"></i> Closed <span class="opacity-80 ml-0.5">{{ $closedCount }}</span>
                </a>
            </div>

            <a href="{{ route('labs.incidents.report') }}"
               class="px-4 py-2 rounded-xl text-xs font-bold text-white transition inline-flex items-center gap-1.5 hover:brightness-110"
               style="background: linear-gradient(135deg, #e11d48 0%, #be123c 100%); box-shadow: 0 4px 12px -2px rgba(225, 29, 72, 0.35);">
                <i class="fa-solid fa-flag"></i> Report an Incident
            </a>
        </div>

        <form method="GET" action="{{ route('labs.incidents') }}"
              class="p-4 bg-slate-50/40 border-b border-slate-100 grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <select name="lab" onchange="this.form.submit()" class="py-2 px-3 rounded-xl border border-slate-200 bg-white">
                <option value="">All laboratories</option>
                @foreach($labs as $l)
                    <option value="{{ $l->id }}" {{ $labFilter == $l->id ? 'selected' : '' }}>{{ $l->name }}</option>
                @endforeach
            </select>

            <select name="severity" onchange="this.form.submit()" class="py-2 px-3 rounded-xl border border-slate-200 bg-white">
                <option value="">All severities</option>
                <option value="minor" {{ $severityFilter === 'minor' ? 'selected' : '' }}>Minor</option>
                <option value="moderate" {{ $severityFilter === 'moderate' ? 'selected' : '' }}>Moderate</option>
                <option value="serious" {{ $severityFilter === 'serious' ? 'selected' : '' }}>Serious</option>
            </select>

            <select name="type" onchange="this.form.submit()" class="py-2 px-3 rounded-xl border border-slate-200 bg-white">
                <option value="">All incident kinds</option>
                <option value="injury" {{ $typeFilter === 'injury' ? 'selected' : '' }}>Injury / cut / burn</option>
                <option value="spill" {{ $typeFilter === 'spill' ? 'selected' : '' }}>Chemical spill</option>
                <option value="fire" {{ $typeFilter === 'fire' ? 'selected' : '' }}>Fire / smoke</option>
                <option value="gas" {{ $typeFilter === 'gas' ? 'selected' : '' }}>Gas leak / fumes</option>
                <option value="electrical" {{ $typeFilter === 'electrical' ? 'selected' : '' }}>Electrical shock / short</option>
                <option value="breakage" {{ $typeFilter === 'breakage' ? 'selected' : '' }}>Breakage</option>
                <option value="near_miss" {{ $typeFilter === 'near_miss' ? 'selected' : '' }}>Near miss</option>
                <option value="other" {{ $typeFilter === 'other' ? 'selected' : '' }}>Other</option>
            </select>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3 w-12">#</th>
                        <th class="px-4 py-3">What Happened</th>
                        <th class="px-4 py-3">Lab</th>
                        <th class="px-4 py-3">Severity</th>
                        <th class="px-4 py-3">Occurred</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                    @forelse($incidents as $index => $inc)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-3.5 text-slate-400 font-mono text-[11px]">{{ $incidents->firstItem() + $index }}</td>
                            <td class="px-4 py-3.5">
                                <a href="{{ route('labs.incidents.show', $inc->id) }}" class="font-bold text-slate-900 hover:text-indigo-600 text-sm">
                                    {{ $inc->title }}
                                </a>
                                <div class="text-[11px] text-slate-400 mt-0.5 font-mono">
                                    {{ $inc->incident_no }} · {{ $inc->type_label }}
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                @if($inc->lab)
                                    <div class="font-bold text-slate-900">{{ $inc->lab->name }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $inc->lab->code }} · {{ $inc->lab->floor }}</div>
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase {{ $inc->severity === 'serious' ? 'bg-rose-100 text-rose-800' : ($inc->severity === 'moderate' ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-700') }}">
                                    {{ ucfirst($inc->severity) }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-slate-900">{{ $inc->occurred_at->format('d M Y') }}</div>
                                <div class="text-[11px] text-slate-400">{{ $inc->occurred_at->format('H:i') }}</div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase {{ $inc->status === 'open' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                                    {{ ucfirst($inc->status) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route('labs.incidents.show', $inc->id) }}"
                                   class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-bold transition inline-flex items-center gap-1">
                                    <i class="fa-solid fa-eye"></i> View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-400">
                                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2.5 text-lg">
                                    <i class="fa-solid fa-shield-halved"></i>
                                </div>
                                <div class="font-bold text-slate-700 text-sm">No incidents reported under this tab</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($incidents->hasPages())
            <div class="px-6 py-3.5 bg-slate-50/70 border-t border-slate-100">
                {{ $incidents->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
