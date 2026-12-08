<link rel="stylesheet" href="{{ asset('css/labs.css') }}">

<div class="space-y-3">
    <!-- Top Header Bar -->
    <div class="flex flex-col md:flex-row md:items-center justify-between pb-3.5 border-b border-slate-200 gap-3">
        <div>
            <div class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-indigo-600 mb-1">
                <span class="w-6 h-6 rounded-lg bg-amber-50 border border-amber-200/80 text-amber-600 inline-flex items-center justify-center">
                    <i class="fa-solid fa-flask text-[11px]"></i>
                </span>
                <span>Laboratories &amp; Safety Management</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">
                {{ $title ?? 'Lab Management' }}
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                {{ $subtitle ?? 'Science labs, computer rooms, apparatus issue slips, and safety compliance.' }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            {{ $slot ?? '' }}
            @if(!isset($hideSetupBtn))
                <button type="button" onclick="openSetupLabModal()"
                        class="px-4 py-2 rounded-xl text-xs font-bold text-white transition inline-flex items-center gap-1.5 hover:brightness-110 cursor-pointer"
                        style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%); box-shadow: 0 4px 12px -2px rgba(234, 88, 12, 0.35);">
                    <i class="fa-solid fa-flask"></i>
                    <span>Set Up a Lab</span>
                </button>
            @endif
        </div>
    </div>

    <!-- 7 Navigation Tabs -->
    <nav aria-label="Laboratory Navigation" class="flex items-center gap-1 overflow-x-auto pb-2.5 border-b border-slate-200 text-xs font-semibold text-slate-600">
        <a href="{{ route('labs.index') }}"
           class="px-3 py-1.5 rounded-xl transition whitespace-nowrap inline-flex items-center gap-1.5 {{ request()->routeIs('labs.index') || request()->routeIs('labs.show') || request()->routeIs('labs.edit') ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200 shadow-2xs' : 'hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="fa-solid fa-table-list text-[11px]"></i> Lab List
        </a>
        <a href="{{ route('labs.batches') }}"
           class="px-3 py-1.5 rounded-xl transition whitespace-nowrap inline-flex items-center gap-1.5 {{ request()->routeIs('labs.batches*') ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200 shadow-2xs' : 'hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="fa-solid fa-users text-[11px]"></i> Batches
        </a>
        <a href="{{ route('labs.sessions') }}"
           class="px-3 py-1.5 rounded-xl transition whitespace-nowrap inline-flex items-center gap-1.5 {{ request()->routeIs('labs.sessions*') ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200 shadow-2xs' : 'hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="fa-solid fa-book-open text-[11px]"></i> Practical Register
        </a>
        <a href="{{ route('labs.issues') }}"
           class="px-3 py-1.5 rounded-xl transition whitespace-nowrap inline-flex items-center gap-1.5 {{ request()->routeIs('labs.issues*') ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200 shadow-2xs' : 'hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="fa-solid fa-clipboard-check text-[11px]"></i> Issue Desk
            @if(isset($totalOutIssues) && $totalOutIssues > 0)
                <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-amber-100 text-amber-800 font-black leading-none">{{ $totalOutIssues }}</span>
            @endif
        </a>
        <a href="{{ route('labs.incidents') }}"
           class="px-3 py-1.5 rounded-xl transition whitespace-nowrap inline-flex items-center gap-1.5 {{ request()->routeIs('labs.incidents*') ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200 shadow-2xs' : 'hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="fa-solid fa-shield-halved text-[11px]"></i> Incidents
            @if(isset($totalOpenIncidents) && $totalOpenIncidents > 0)
                <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-rose-100 text-rose-700 font-black leading-none">{{ $totalOpenIncidents }}</span>
            @endif
        </a>
        <a href="{{ route('labs.reports') }}"
           class="px-3 py-1.5 rounded-xl transition whitespace-nowrap inline-flex items-center gap-1.5 {{ request()->routeIs('labs.reports*') ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200 shadow-2xs' : 'hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="fa-solid fa-chart-column text-[11px]"></i> Reports
        </a>
        <a href="{{ route('labs.guide') }}"
           class="px-3 py-1.5 rounded-xl transition whitespace-nowrap inline-flex items-center gap-1.5 {{ request()->routeIs('labs.guide*') ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200 shadow-2xs' : 'hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="fa-solid fa-compass text-[11px]"></i> Guide
        </a>
    </nav>
</div>
