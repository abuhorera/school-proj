@extends('layouts.app')

@section('title', 'Hostel Module Guide')

@section('content')
<div class="px-4 py-3 space-y-6">
    @include('hostel.nav', [
        'title' => 'Hostel Operational Guide',
        'subtitle' => 'Step-by-step hierarchy, room setup rules, and live capacity calculation manual.'
    ])

    <!-- Hero Glass Banner -->
    <x-glass-banner
        theme="indigo"
        eyebrow="Boarding &amp; Residential SOP"
        title="How the Campus Hostel &amp; Bed Allocation Architecture Works"
        subtitle="Manage residential buildings, accommodation tiers with monthly fares, room capacities, and student bed assignments in real time."
        version="SOP">
        <x-slot:iconSvg>
            <svg class="w-8 h-8 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Z" />
            </svg>
        </x-slot:iconSvg>
        <x-slot:meta>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                <i class="fa-solid fa-sitemap text-[10px] text-amber-600"></i> Building &rarr; Room Type &rarr; Room &rarr; Bed
            </span>
        </x-slot:meta>
        <x-slot:actions>
            <a href="{{ route('school.hostel.hostels') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white hover:bg-indigo-50 text-indigo-700 font-bold text-xs border border-indigo-200/90 shadow-2xs transition whitespace-nowrap">
                <i class="fa-solid fa-building text-[11px] text-indigo-600"></i> Manage Hostels
            </a>
            <a href="{{ route('school.hostel.allocations') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-white text-xs font-bold transition whitespace-nowrap hover:brightness-110"
               style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%); box-shadow: 0 6px 16px -4px rgba(234, 88, 12, 0.4);">
                <i class="fa-solid fa-user-plus text-[11px]"></i> Allocate Student
            </a>
        </x-slot:actions>
    </x-glass-banner>

    <!-- Setup Order Tip -->
    <div class="rounded-2xl bg-amber-50 border border-amber-200 px-5 py-4 flex items-start gap-3 text-xs text-amber-950">
        <span class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
            <i class="fa-solid fa-lightbulb"></i>
        </span>
        <div>
            <div class="font-black">Recommended Setup Sequence</div>
            <p class="mt-0.5 text-amber-900/90 leading-relaxed">
                Always configure in logical order: create a <strong>Hostel Building</strong> and <strong>Room Types</strong> first, then add <strong>Rooms</strong> with bed capacities, and finally assign residents under <strong>Student Allocation</strong>.
            </p>
        </div>
    </div>

    <!-- 4-Step Hierarchy Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach([
            ['num' => '1', 'title' => 'Hostels', 'desc' => 'Register residential buildings (Boys, Girls, Mixed, Staff) with campus block notes.', 'color' => 'bg-indigo-600', 'route' => route('school.hostel.hostels')],
            ['num' => '2', 'title' => 'Room Types', 'desc' => 'Define tiers (AC, Non-AC, Dormitory) along with monthly fares and amenities.', 'color' => 'bg-blue-600', 'route' => route('school.hostel.room-types')],
            ['num' => '3', 'title' => 'Rooms', 'desc' => 'Add numbered dorm units (e.g. 101, 204) linked to a hostel, type, and bed capacity.', 'color' => 'bg-amber-600', 'route' => route('school.hostel.rooms')],
            ['num' => '4', 'title' => 'Student Allocation', 'desc' => 'Assign active students to vacant beds with instant occupancy recalculation.', 'color' => 'bg-emerald-600', 'route' => route('school.hostel.allocations')],
        ] as $step)
            <a href="{{ $step['route'] }}" class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md hover:border-indigo-200 transition flex flex-col justify-between gap-3">
                <div class="space-y-2.5">
                    <span class="w-8 h-8 rounded-xl {{ $step['color'] }} text-white font-black text-xs flex items-center justify-center">{{ $step['num'] }}</span>
                    <h2 class="text-sm font-black text-slate-900">{{ $step['title'] }}</h2>
                    <p class="text-xs text-slate-500 leading-relaxed">{{ $step['desc'] }}</p>
                </div>
                <span class="text-[11px] font-bold text-indigo-600">Open Section &rarr;</span>
            </a>
        @endforeach
    </div>

    <!-- 2-Col Metrics & Tabs Reference -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center gap-2">
                <i class="fa-solid fa-gauge-high text-emerald-600 text-sm"></i>
                <h2 class="text-sm font-black text-slate-800">Reading the Live Dashboard</h2>
            </div>
            <div class="divide-y divide-slate-100 text-xs">
                <div class="px-6 py-3.5 flex flex-col sm:flex-row sm:justify-between gap-1">
                    <strong class="text-slate-900">Total Hostels &amp; Rooms</strong>
                    <span class="text-slate-500 sm:text-right">Live count of registered boarding blocks &amp; dorm units</span>
                </div>
                <div class="px-6 py-3.5 flex flex-col sm:flex-row sm:justify-between gap-1">
                    <strong class="text-slate-900">Occupied Beds</strong>
                    <span class="text-slate-500 sm:text-right">Active student allocations currently assigned</span>
                </div>
                <div class="px-6 py-3.5 flex flex-col sm:flex-row sm:justify-between gap-1">
                    <strong class="text-slate-900">Available Beds</strong>
                    <span class="text-slate-500 sm:text-right font-mono text-[11px]">Total Capacity &minus; Occupied Beds</span>
                </div>
                <div class="px-6 py-3.5 flex flex-col sm:flex-row sm:justify-between gap-1">
                    <strong class="text-slate-900">Occupancy Progress</strong>
                    <span class="text-slate-500 sm:text-right">Per-hostel bed utilization percentage bars</span>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center gap-2">
                <i class="fa-solid fa-layer-group text-indigo-600 text-sm"></i>
                <h2 class="text-sm font-black text-slate-800">Modules at a Glance</h2>
            </div>
            <div class="divide-y divide-slate-100 text-xs">
                <div class="px-6 py-3.5">
                    <div class="font-bold text-slate-900">Student Allocation</div>
                    <div class="text-slate-500 mt-0.5">Interactive room cards showing resident students and 1-click bed assignment/removal.</div>
                </div>
                <div class="px-6 py-3.5">
                    <div class="font-bold text-slate-900">Manage Rooms</div>
                    <div class="text-slate-500 mt-0.5">Add rooms, adjust bed capacity, or re-link rooms to hostel blocks and tiers.</div>
                </div>
                <div class="px-6 py-3.5">
                    <div class="font-bold text-slate-900">Room Types</div>
                    <div class="text-slate-500 mt-0.5">Maintain AC, Non-AC, and Dormitory rate cards with descriptions.</div>
                </div>
                <div class="px-6 py-3.5">
                    <div class="font-bold text-slate-900">Manage Hostels</div>
                    <div class="text-slate-500 mt-0.5">Create and update Boys/Girls/Mixed boarding halls and warden notes.</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
