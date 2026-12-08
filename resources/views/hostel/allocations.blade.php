@extends('layouts.app')

@section('title', 'Student Allocation - Hostel')

@section('content')
<div class="px-4 py-3 space-y-6">
    @include('hostel.nav', [
        'title' => 'Student Bed Allocation',
        'subtitle' => 'Interactive room inventory showing current boarders, available beds, and 1-click room assignment.'
    ])

    <!-- Hostel Filter Bar -->
    <form action="{{ route('school.hostel.allocations') }}" method="GET"
          class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs flex flex-wrap items-center justify-between gap-3 text-xs">
        <div class="flex flex-wrap items-center gap-2.5 flex-1 min-w-[260px]">
            <select name="hostel_id" onchange="this.form.submit()"
                    class="w-full sm:w-72 text-xs py-2 px-3.5 rounded-xl border border-slate-200 bg-slate-50 font-semibold text-slate-700 focus:bg-white focus:border-indigo-500 focus:outline-none">
                <option value="">All Hostels</option>
                @foreach($allHostels as $h)
                    <option value="{{ $h->id }}" {{ request('hostel_id') == $h->id ? 'selected' : '' }}>
                        {{ $h->name }} ({{ ucfirst($h->type) }})
                    </option>
                @endforeach
            </select>
            @if(request('hostel_id'))
                <a href="{{ route('school.hostel.allocations') }}"
                   class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold transition inline-flex items-center gap-1">
                    <i class="fa-solid fa-xmark"></i> Clear Filter
                </a>
            @endif
        </div>
        <span class="px-3 py-1 rounded-full bg-slate-100 text-slate-600 font-bold">
            Showing {{ $hostels->count() }} {{ Str::plural('Hostel', $hostels->count()) }}
        </span>
    </form>

    <!-- Hostels & Room Cards -->
    @forelse($hostels as $hostel)
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl bg-slate-900 text-white flex items-center justify-center text-xs shrink-0">
                        <i class="fa-solid fa-building"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-black text-slate-900">
                            {{ $hostel->name }}
                            <span class="text-xs font-semibold text-slate-400 ml-1">({{ ucfirst($hostel->type) }})</span>
                        </h2>
                        @if($hostel->address)
                            <div class="text-[11px] text-slate-400">{{ $hostel->address }}</div>
                        @endif
                    </div>
                </div>
                <span class="px-3 py-1 rounded-full bg-white border border-slate-200 text-xs font-black text-slate-700">
                    {{ $hostel->occupiedBeds() }} / {{ $hostel->totalCapacity() }} Beds Occupied
                </span>
            </div>

            <div class="p-5 bg-slate-50/40">
                @if($hostel->rooms->count() > 0)
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach($hostel->rooms as $room)
                            @php
                                $occ = $room->occupiedCount();
                                $isFull = $room->isFull();
                                $cap = max(1, (int) $room->capacity);
                                $occPct = min(100, (int) round(($occ / $cap) * 100));
                            @endphp
                            <div class="bg-white rounded-2xl border {{ $isFull ? 'border-rose-200' : 'border-slate-200/80' }} shadow-2xs flex flex-col overflow-hidden">
                                <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between gap-2">
                                    <div class="font-black text-slate-900 text-sm font-mono">Room {{ $room->room_number }}</div>
                                    <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold uppercase {{ strtolower($room->roomType->name ?? '') == 'ac' ? 'bg-cyan-50 text-cyan-700 border border-cyan-200' : 'bg-indigo-50 text-indigo-700 border border-indigo-200' }}">
                                        {{ $room->roomType->name ?? 'Standard' }}
                                    </span>
                                </div>

                                <div class="p-4 flex-1 space-y-3">
                                    <div>
                                        <div class="flex items-center justify-between text-[11px] mb-1.5">
                                            <span class="font-bold text-slate-500 uppercase tracking-wider">Beds Occupied</span>
                                            <span class="font-black {{ $isFull ? 'text-rose-600' : ($occ > 0 ? 'text-amber-600' : 'text-emerald-600') }}">
                                                {{ $occ }} / {{ $room->capacity }}
                                            </span>
                                        </div>
                                        <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                            <div class="{{ $isFull ? 'bg-rose-500' : ($occ > 0 ? 'bg-amber-500' : 'bg-emerald-500') }} h-1.5 rounded-full" style="width: {{ $occPct }}%"></div>
                                        </div>
                                    </div>

                                    <div class="divide-y divide-slate-100 border border-slate-100 rounded-xl overflow-hidden text-xs">
                                        @forelse($room->allocations as $alloc)
                                            <div class="px-3 py-2 bg-white flex items-center justify-between gap-2">
                                                <div class="min-w-0">
                                                    <div class="font-bold text-slate-800 truncate">
                                                        {{ $alloc->student->first_name ?? '' }} {{ $alloc->student->last_name ?? '' }}
                                                    </div>
                                                    <div class="text-[10px] text-slate-400 font-mono">
                                                        Adm: {{ $alloc->student->admission_no ?? 'N/A' }}
                                                    </div>
                                                </div>
                                                <form action="{{ route('school.hostel.allocations.destroy', $alloc->id) }}" method="POST" onsubmit="return confirm('Remove this student from the room?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" title="Unallocate student"
                                                            class="w-6 h-6 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 font-black flex items-center justify-center cursor-pointer transition">
                                                        &times;
                                                    </button>
                                                </form>
                                            </div>
                                        @empty
                                            <div class="px-3 py-3 text-center text-[11px] text-slate-400 bg-slate-50/50">
                                                No students allocated yet.
                                            </div>
                                        @endforelse
                                    </div>
                                </div>

                                <div class="px-4 py-3 bg-slate-50/70 border-t border-slate-100">
                                    @if($isFull)
                                        <button type="button" disabled
                                                class="w-full py-2 px-3 rounded-xl bg-slate-100 text-slate-400 text-xs font-bold cursor-not-allowed">
                                            <i class="fa-solid fa-ban mr-1"></i> Room Full
                                        </button>
                                    @else
                                        <button type="button" onclick="openAllocateModal({{ $room->id }})"
                                                class="w-full py-2 px-3 rounded-xl border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold transition cursor-pointer">
                                            <i class="fa-solid fa-plus mr-1"></i> Allocate Student
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="py-8 text-center text-xs text-slate-400">
                        No rooms configured in this hostel yet. <a href="{{ route('school.hostel.rooms') }}" class="text-indigo-600 font-bold hover:underline">Add a room &rarr;</a>
                    </div>
                @endif
            </div>
        </div>
    @empty
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-12 text-center">
            <div class="w-14 h-14 rounded-2xl bg-indigo-50 text-indigo-500 flex items-center justify-center mx-auto mb-3 text-xl">
                <i class="fa-solid fa-hotel"></i>
            </div>
            <h2 class="text-base font-black text-slate-800">No Hostels Found</h2>
            <p class="text-xs text-slate-500 mt-1 mb-4">Register a residential building first before allocating student beds.</p>
            <a href="{{ route('school.hostel.hostels.create') }}"
               class="px-5 py-2.5 rounded-xl text-xs font-bold text-white inline-flex items-center gap-1.5"
               style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%);">
                <i class="fa-solid fa-plus"></i> Add New Hostel
            </a>
        </div>
    @endforelse
</div>

<!-- Allocate Modals (outside card/grid containers) -->
@foreach($hostels as $hostel)
    @foreach($hostel->rooms as $room)
        @if(!$room->isFull())
            <div id="allocateModal{{ $room->id }}" onclick="if(event.target===this) closeAllocateModal({{ $room->id }})"
                 class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4 hidden">
                <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
                    <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-sm">
                                <i class="fa-solid fa-user-plus"></i>
                            </span>
                            <h3 class="text-sm font-black text-slate-800">Allocate to Room {{ $room->room_number }}</h3>
                        </div>
                        <button type="button" onclick="closeAllocateModal({{ $room->id }})" class="w-8 h-8 rounded-lg hover:bg-slate-200/70 text-slate-500 flex items-center justify-center cursor-pointer">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>

                    <form action="{{ route('school.hostel.allocations.store') }}" method="POST" class="p-6 space-y-4 text-xs">
                        @csrf
                        <input type="hidden" name="hostel_room_id" value="{{ $room->id }}">

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Selected Room</div>
                            <div class="font-black text-slate-900 text-sm">
                                {{ $hostel->name }} · Room {{ $room->room_number }} ({{ $room->roomType->name ?? 'Standard' }})
                            </div>
                            <div class="text-xs text-emerald-600 font-bold">
                                {{ $room->availableBeds() }} {{ Str::plural('Bed', $room->availableBeds()) }} Available
                            </div>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Select Student <span class="text-rose-500">*</span></label>
                            <select name="student_id" required
                                    class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none select2">
                                <option value="">-- Choose Student --</option>
                                @foreach($students as $st)
                                    <option value="{{ $st->id }}">
                                        {{ $st->first_name }} {{ $st->last_name }} ({{ $st->admission_no }}) — Class {{ $st->schoolClass?->name ?? '—' }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="text-[11px] text-slate-400 mt-1">Search by student name or admission number.</p>
                        </div>

                        <div class="pt-4 border-t border-slate-100 flex justify-end gap-2">
                            <button type="button" onclick="closeAllocateModal({{ $room->id }})" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Cancel</button>
                            <button type="submit" class="px-5 py-2 rounded-xl text-white font-bold cursor-pointer"
                                    style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%);">Confirm Allocation</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endforeach
@endforeach

<script>
function openAllocateModal(roomId) {
    document.getElementById('allocateModal' + roomId)?.classList.remove('hidden');
}
function closeAllocateModal(roomId) {
    document.getElementById('allocateModal' + roomId)?.classList.add('hidden');
}
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('[id^="allocateModal"]').forEach(function(m) { m.classList.add('hidden'); });
    }
});
</script>
@endsection
