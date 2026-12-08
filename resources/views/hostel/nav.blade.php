<div class="space-y-3">
    <!-- Top Header Bar -->
    <div class="flex flex-col md:flex-row md:items-center justify-between pb-3.5 border-b border-slate-200 gap-3">
        <div>
            <div class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-indigo-600 mb-1">
                <span class="w-6 h-6 rounded-lg bg-amber-50 border border-amber-200/80 text-amber-600 inline-flex items-center justify-center">
                    <i class="fa-solid fa-hotel text-[11px]"></i>
                </span>
                <span>Boarding &amp; Residential Campus</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">
                {{ $title ?? 'Hostel Management' }}
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                {{ $subtitle ?? 'Live overview of campus residential halls, room inventory, and student bed allocations.' }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            {{ $slot ?? '' }}
            <a href="{{ route('school.hostel.hostels.create') }}"
               class="px-3.5 py-2 rounded-xl text-xs font-bold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 shadow-2xs transition inline-flex items-center gap-1.5">
                <i class="fa-solid fa-plus text-slate-500"></i>
                <span>Add Hostel</span>
            </a>
            <a href="{{ route('school.hostel.allocations') }}"
               class="px-4 py-2 rounded-xl text-xs font-bold text-white transition inline-flex items-center gap-1.5 hover:brightness-110"
               style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%); box-shadow: 0 4px 12px -2px rgba(234, 88, 12, 0.35);">
                <i class="fa-solid fa-user-plus"></i>
                <span>Allocate Student</span>
            </a>
        </div>
    </div>

    <!-- 6 Navigation Tabs -->
    <nav aria-label="Hostel Navigation" class="flex items-center gap-1 overflow-x-auto pb-2.5 border-b border-slate-200 text-xs font-semibold text-slate-600">
        <a href="{{ route('school.hostel.dashboard') }}"
           class="px-3 py-1.5 rounded-xl transition whitespace-nowrap inline-flex items-center gap-1.5 {{ request()->routeIs('school.hostel.dashboard') || request()->routeIs('modules.hostel') ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200 shadow-2xs' : 'hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="fa-solid fa-gauge-high text-[11px]"></i> Dashboard
        </a>
        <a href="{{ route('school.hostel.allocations') }}"
           class="px-3 py-1.5 rounded-xl transition whitespace-nowrap inline-flex items-center gap-1.5 {{ request()->routeIs('school.hostel.allocations*') ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200 shadow-2xs' : 'hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="fa-solid fa-users text-[11px]"></i> Student Allocation
        </a>
        <a href="{{ route('school.hostel.rooms') }}"
           class="px-3 py-1.5 rounded-xl transition whitespace-nowrap inline-flex items-center gap-1.5 {{ request()->routeIs('school.hostel.rooms*') ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200 shadow-2xs' : 'hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="fa-solid fa-door-open text-[11px]"></i> Manage Rooms
        </a>
        <a href="{{ route('school.hostel.room-types') }}"
           class="px-3 py-1.5 rounded-xl transition whitespace-nowrap inline-flex items-center gap-1.5 {{ request()->routeIs('school.hostel.room-types*') ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200 shadow-2xs' : 'hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="fa-solid fa-tags text-[11px]"></i> Room Types
        </a>
        <a href="{{ route('school.hostel.hostels') }}"
           class="px-3 py-1.5 rounded-xl transition whitespace-nowrap inline-flex items-center gap-1.5 {{ request()->routeIs('school.hostel.hostels*') ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200 shadow-2xs' : 'hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="fa-solid fa-building text-[11px]"></i> Manage Hostels
        </a>
        <a href="{{ route('school.hostel.guide') }}"
           class="px-3 py-1.5 rounded-xl transition whitespace-nowrap inline-flex items-center gap-1.5 {{ request()->routeIs('school.hostel.guide') ? 'bg-indigo-50 text-indigo-700 font-bold border border-indigo-200 shadow-2xs' : 'hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="fa-solid fa-compass text-[11px]"></i> Guide
        </a>
    </nav>
</div>
