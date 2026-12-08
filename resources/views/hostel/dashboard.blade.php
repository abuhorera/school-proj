@extends('layouts.app')

@section('title', 'Hostel Dashboard')

@section('content')
<div class="px-4 py-3 space-y-6">
    @include('hostel.nav', [
        'title' => 'Hostel Dashboard',
        'subtitle' => 'Live overview of campus residential halls, room occupancy, and bed allocations.'
    ])

    <!-- 4 KPI Stat Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Hostels</div>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ $totalHostels }}</div>
                <div class="text-[11px] text-slate-500 mt-1">Residential buildings</div>
            </div>
            <span class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-building"></i>
            </span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Rooms</div>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ $totalRooms }}</div>
                <div class="text-[11px] text-slate-500 mt-1">{{ $totalCapacity ?? 0 }} total bed capacity</div>
            </div>
            <span class="w-11 h-11 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-door-open"></i>
            </span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Occupied Beds</div>
                <div class="text-2xl font-black text-rose-600 mt-1">{{ $occupiedBeds }}</div>
                <div class="text-[11px] text-slate-500 mt-1">{{ $occupancyRate ?? 0 }}% campus occupancy</div>
            </div>
            <span class="w-11 h-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-bed"></i>
            </span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Available Beds</div>
                <div class="text-2xl font-black text-emerald-600 mt-1">{{ $availableBeds }}</div>
                <div class="text-[11px] text-slate-500 mt-1">Ready for allocation</div>
            </div>
            <span class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-circle-check"></i>
            </span>
        </div>
    </div>

    <!-- 12-Col Workspace -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left 8 Cols: Room Status Table -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-black text-slate-800">Room Status Inventory</h2>
                    <p class="text-[11px] text-slate-400">Live overview of hostel rooms and remaining bed capacity</p>
                </div>
                <a href="{{ route('school.hostel.rooms') }}"
                   class="px-3.5 py-1.5 rounded-xl text-xs font-bold text-white transition inline-flex items-center gap-1.5 hover:brightness-110"
                   style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%);">
                    <i class="fa-solid fa-plus"></i> Add Room
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                        <tr>
                            <th class="px-5 py-3">Hostel Name</th>
                            <th class="px-4 py-3">Room No.</th>
                            <th class="px-4 py-3">Room Type</th>
                            <th class="px-4 py-3 text-center">Beds (Occ / Cap)</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-5 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                        @forelse($rooms as $rm)
                            @php
                                $occ = $rm->occupiedCount();
                                $statusLabel = $rm->statusLabel();
                                $statusClass = $rm->statusClass();
                                $pillCss = match($statusClass) {
                                    'danger' => 'bg-rose-50 text-rose-700 border-rose-200',
                                    'warning' => 'bg-amber-50 text-amber-800 border-amber-200',
                                    default => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-5 py-3.5 font-bold text-slate-900">{{ $rm->hostel->name ?? 'N/A' }}</td>
                                <td class="px-4 py-3.5 font-mono font-bold text-slate-800">{{ $rm->room_number }}</td>
                                <td class="px-4 py-3.5">
                                    <span class="px-2.5 py-0.5 rounded-lg bg-indigo-50 text-indigo-700 text-[11px] font-bold">
                                        {{ $rm->roomType->name ?? 'Standard' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-center font-black text-slate-800">{{ $occ }} / {{ $rm->capacity }}</td>
                                <td class="px-4 py-3.5 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase border {{ $pillCss }}">
                                        {{ $statusLabel }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <a href="{{ route('school.hostel.allocations', ['hostel_id' => $rm->hostel_id]) }}"
                                       class="px-3 py-1 rounded-lg border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-[11px] font-bold transition">
                                        Manage
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-slate-400">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2.5 text-lg">
                                        <i class="fa-solid fa-door-open"></i>
                                    </div>
                                    <div class="font-bold text-slate-700 text-sm">No rooms configured yet</div>
                                    <p class="text-xs text-slate-400 mt-1">Click <strong>Add Room</strong> above to register your first dorm room.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right 4 Cols: Occupancy by Hostel & Recent Allocations -->
        <div class="lg:col-span-4 space-y-5">
            <!-- Occupancy Chart Card -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-xs font-black uppercase tracking-wider text-slate-800">Occupancy by Hostel</h2>
                    <a href="{{ route('school.hostel.hostels') }}" class="text-[11px] font-bold text-indigo-600 hover:underline">All Hostels &rarr;</a>
                </div>

                <div class="space-y-4">
                    @forelse($hostels as $h)
                        @php
                            $pct = (int) $h->occupancyPercent();
                            $barCss = $pct >= 90 ? 'bg-rose-500' : ($pct >= 65 ? 'bg-amber-500' : 'bg-emerald-500');
                        @endphp
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="font-bold text-slate-800">{{ $h->name }}</span>
                                <span class="font-mono font-bold text-slate-600">{{ $pct }}%</span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-2.5 overflow-hidden">
                                <div class="{{ $barCss }} h-2.5 rounded-full transition-all" style="width: {{ min(100, $pct) }}%"></div>
                            </div>
                            <div class="text-[11px] text-slate-400 mt-1">
                                {{ $h->occupiedBeds() }} occupied / {{ $h->totalCapacity() }} total beds
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 py-2">No hostels added yet.</p>
                    @endforelse
                </div>
            </div>

            <!-- Recent Allocations -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 space-y-3">
                <h2 class="text-xs font-black uppercase tracking-wider text-slate-800">Recent Allocations</h2>
                <div class="divide-y divide-slate-100">
                    @forelse($recentAllocations as $alloc)
                        <div class="py-3 first:pt-0 last:pb-0 flex items-start gap-3">
                            <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 text-xs">
                                <i class="fa-solid fa-user-check"></i>
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="text-xs font-bold text-slate-900 truncate">
                                    {{ $alloc->student->first_name ?? '' }} {{ $alloc->student->last_name ?? '' }}
                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    Room {{ $alloc->room->room_number ?? '?' }} · {{ $alloc->room->roomType->name ?? 'Standard' }}
                                    @if($alloc->room && $alloc->room->hostel)
                                        ({{ $alloc->room->hostel->name }})
                                    @endif
                                </div>
                                <div class="text-[10px] text-slate-400 mt-0.5">
                                    {{ $alloc->allocated_at ? $alloc->allocated_at->diffForHumans() : 'Recently' }}
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 py-2">No recent bed allocations.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
