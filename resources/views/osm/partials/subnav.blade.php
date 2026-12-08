@php
    $pendingCount = \App\Models\OsmPaper::where('status', 'Pending')->count();
@endphp
<div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-2">
    <div class="flex items-center space-x-1 overflow-x-auto scrollbar-none text-xs font-bold">
        <a href="{{ route('osm.dashboard') }}"
           class="px-3.5 py-2 rounded-xl transition flex items-center space-x-1.5 whitespace-nowrap {{ request()->routeIs('osm.dashboard') || request()->routeIs('osm.index') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
            <i class="fa-solid fa-gauge-high"></i>
            <span>Dashboard</span>
        </a>

        <a href="{{ route('osm.sessions') }}"
           class="px-3.5 py-2 rounded-xl transition flex items-center space-x-1.5 whitespace-nowrap {{ request()->routeIs('osm.sessions*') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
            <i class="fa-solid fa-layer-group"></i>
            <span>Sessions</span>
        </a>

        <a href="{{ route('osm.evaluate') }}"
           class="px-3.5 py-2 rounded-xl transition flex items-center space-x-1.5 whitespace-nowrap {{ request()->routeIs('osm.evaluate*') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
            <i class="fa-solid fa-pen-nib"></i>
            <span>Evaluate</span>
            @if($pendingCount > 0)
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold {{ request()->routeIs('osm.evaluate*') ? 'bg-white/25 text-white' : 'bg-amber-100 text-amber-800' }}">
                    {{ $pendingCount }}
                </span>
            @endif
        </a>

        <a href="{{ route('osm.moderation') }}"
           class="px-3.5 py-2 rounded-xl transition flex items-center space-x-1.5 whitespace-nowrap {{ request()->routeIs('osm.moderation*') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
            <i class="fa-solid fa-scale-balanced"></i>
            <span>Moderation</span>
        </a>

        <a href="{{ route('osm.reports') }}"
           class="px-3.5 py-2 rounded-xl transition flex items-center space-x-1.5 whitespace-nowrap {{ request()->routeIs('osm.reports*') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
            <i class="fa-solid fa-chart-column"></i>
            <span>Reports</span>
        </a>

        <a href="{{ route('osm.guide') }}"
           class="px-3.5 py-2 rounded-xl transition flex items-center space-x-1.5 whitespace-nowrap {{ request()->routeIs('osm.guide') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
            <i class="fa-solid fa-circle-question"></i>
            <span>Guide</span>
        </a>
    </div>
</div>
