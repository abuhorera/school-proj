@extends('layouts.app')

@section('title', 'Manage Hostel Rooms')

@section('content')
<div class="px-4 py-3 space-y-6">
    @include('hostel.nav', [
        'title' => 'Hostel Rooms Inventory',
        'subtitle' => 'Manage dorm rooms, bed capacities, and room type tiers across all campus hostels.'
    ])

    <!-- Action Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-black text-slate-900">Rooms Directory ({{ $rooms->count() }})</h2>
            <p class="text-xs text-slate-400">Configure room numbers and capacities per building</p>
        </div>
        <button type="button" onclick="openAddRoomModal()"
                class="px-4 py-2 rounded-xl text-xs font-bold text-white transition inline-flex items-center gap-1.5 hover:brightness-110 cursor-pointer"
                style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%); box-shadow: 0 4px 12px -2px rgba(234, 88, 12, 0.35);">
            <i class="fa-solid fa-plus"></i> Add Room
        </button>
    </div>

    <!-- Rooms Table Card -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs" id="rooms-table">
                <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3 w-12">#</th>
                        <th class="px-4 py-3">Hostel</th>
                        <th class="px-4 py-3">Room Number</th>
                        <th class="px-4 py-3">Room Type</th>
                        <th class="px-4 py-3 text-center">Capacity</th>
                        <th class="px-4 py-3 text-center">Occupied</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                    @forelse($rooms as $index => $room)
                        @php $occ = $room->occupiedCount(); @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-3.5 text-slate-400 font-mono text-[11px]">{{ $index + 1 }}</td>
                            <td class="px-4 py-3.5 font-bold text-slate-900">{{ $room->hostel->name ?? 'N/A' }}</td>
                            <td class="px-4 py-3.5 font-mono font-bold text-slate-800">{{ $room->room_number }}</td>
                            <td class="px-4 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-lg bg-indigo-50 text-indigo-700 text-[11px] font-bold">
                                    {{ $room->roomType->name ?? 'Standard' }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-center font-black text-slate-900">{{ $room->capacity }}</td>
                            <td class="px-4 py-3.5 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black border {{ $occ >= $room->capacity ? 'bg-rose-50 text-rose-700 border-rose-200' : ($occ > 0 ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200') }}">
                                    {{ $occ }} / {{ $room->capacity }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" onclick="openEditRoomModal(this)"
                                            data-id="{{ $room->id }}"
                                            data-hostel-id="{{ $room->hostel_id }}"
                                            data-room-type-id="{{ $room->room_type_id }}"
                                            data-room-number="{{ $room->room_number }}"
                                            data-capacity="{{ $room->capacity }}"
                                            title="Edit room"
                                            class="w-8 h-8 rounded-lg border border-slate-200 bg-white hover:bg-indigo-50 hover:text-indigo-700 hover:border-indigo-200 text-slate-600 inline-flex items-center justify-center cursor-pointer transition">
                                        <i class="fa-solid fa-pen text-[11px]"></i>
                                    </button>
                                    <form action="{{ route('school.hostel.rooms.destroy', $room->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete this room and its allocations?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Delete room"
                                                class="w-8 h-8 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 inline-flex items-center justify-center cursor-pointer transition">
                                            <i class="fa-solid fa-trash text-[11px]"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-400">
                                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2.5 text-lg">
                                    <i class="fa-solid fa-door-open"></i>
                                </div>
                                <div class="font-bold text-slate-700 text-sm">No rooms added yet</div>
                                <p class="text-xs text-slate-400 mt-1">Click <strong>Add Room</strong> above to configure your first dorm unit.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Add Room -->
<div id="addRoomModal" onclick="if(event.target===this) closeAddRoomModal()"
     class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4 hidden">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-black text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-circle-plus text-amber-500"></i> Add New Room
            </h3>
            <button type="button" onclick="closeAddRoomModal()" class="w-8 h-8 rounded-lg hover:bg-slate-200/70 text-slate-500 flex items-center justify-center cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="{{ route('school.hostel.rooms.store') }}" method="POST" class="p-6 space-y-4 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Hostel <span class="text-rose-500">*</span></label>
                <select name="hostel_id" required class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50">
                    <option value="">-- Select Hostel --</option>
                    @foreach($hostels as $h)
                        <option value="{{ $h->id }}">{{ $h->name }} ({{ ucfirst($h->type) }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Room Type <span class="text-rose-500">*</span></label>
                <select name="room_type_id" required class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50">
                    <option value="">-- Select Room Type --</option>
                    @foreach($roomTypes as $rt)
                        <option value="{{ $rt->id }}">{{ $rt->name }} (₹{{ number_format($rt->fare, 2) }})</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Room Number <span class="text-rose-500">*</span></label>
                    <input type="text" name="room_number" required placeholder="e.g. 101, 202"
                           class="w-full text-xs py-2.5 px-3 rounded-xl border border-slate-200 bg-slate-50 font-mono font-bold">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Bed Capacity <span class="text-rose-500">*</span></label>
                    <input type="number" name="capacity" min="1" value="4" required
                           class="w-full text-xs py-2.5 px-3 rounded-xl border border-slate-200 bg-slate-50 font-mono font-bold">
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="closeAddRoomModal()" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Cancel</button>
                <button type="submit" class="px-5 py-2 rounded-xl text-white font-bold cursor-pointer"
                        style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%);">Save Room</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Room -->
<div id="editRoomModal" onclick="if(event.target===this) closeEditRoomModal()"
     class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4 hidden">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-black text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-pen-to-square text-amber-500"></i> Edit Room
            </h3>
            <button type="button" onclick="closeEditRoomModal()" class="w-8 h-8 rounded-lg hover:bg-slate-200/70 text-slate-500 flex items-center justify-center cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="editRoomForm" method="POST" class="p-6 space-y-4 text-xs">
            @csrf
            @method('PUT')
            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Hostel <span class="text-rose-500">*</span></label>
                <select name="hostel_id" id="edit_hostel_id" required class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50">
                    @foreach($hostels as $h)
                        <option value="{{ $h->id }}">{{ $h->name }} ({{ ucfirst($h->type) }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Room Type <span class="text-rose-500">*</span></label>
                <select name="room_type_id" id="edit_room_type_id" required class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50">
                    @foreach($roomTypes as $rt)
                        <option value="{{ $rt->id }}">{{ $rt->name }} (₹{{ number_format($rt->fare, 2) }})</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Room Number <span class="text-rose-500">*</span></label>
                    <input type="text" name="room_number" id="edit_room_number" required
                           class="w-full text-xs py-2.5 px-3 rounded-xl border border-slate-200 bg-slate-50 font-mono font-bold">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Bed Capacity <span class="text-rose-500">*</span></label>
                    <input type="number" name="capacity" id="edit_capacity" min="1" required
                           class="w-full text-xs py-2.5 px-3 rounded-xl border border-slate-200 bg-slate-50 font-mono font-bold">
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="closeEditRoomModal()" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Cancel</button>
                <button type="submit" class="px-5 py-2 rounded-xl text-white font-bold cursor-pointer"
                        style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%);">Update Room</button>
            </div>
        </form>
    </div>
</div>

<script>
const roomUpdateTemplate = "{{ route('school.hostel.rooms.update', '__ID__') }}";
function openAddRoomModal() {
    document.getElementById('addRoomModal')?.classList.remove('hidden');
}
function closeAddRoomModal() {
    document.getElementById('addRoomModal')?.classList.add('hidden');
}
function openEditRoomModal(btn) {
    const id = btn.getAttribute('data-id');
    document.getElementById('editRoomForm').action = roomUpdateTemplate.replace('__ID__', id);
    document.getElementById('edit_hostel_id').value = btn.getAttribute('data-hostel-id') || '';
    document.getElementById('edit_room_type_id').value = btn.getAttribute('data-room-type-id') || '';
    document.getElementById('edit_room_number').value = btn.getAttribute('data-room-number') || '';
    document.getElementById('edit_capacity').value = btn.getAttribute('data-capacity') || '1';
    document.getElementById('editRoomModal')?.classList.remove('hidden');
}
function closeEditRoomModal() {
    document.getElementById('editRoomModal')?.classList.add('hidden');
}
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeAddRoomModal();
        closeEditRoomModal();
    }
});
</script>
@endsection
