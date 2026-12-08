@extends('layouts.app')

@section('title', 'Manage Room Types - Hostel')

@section('content')
<div class="px-4 py-3 space-y-6">
    @include('hostel.nav', [
        'title' => 'Room Types Master',
        'subtitle' => 'Define accommodation tiers, monthly boarding fares, and amenity descriptions.'
    ])

    <!-- Action Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-black text-slate-900">Accommodation Tiers ({{ $roomTypes->count() }})</h2>
            <p class="text-xs text-slate-400">Rate cards linked across hostel dorm rooms</p>
        </div>
        <button type="button" onclick="openAddRoomTypeModal()"
                class="px-4 py-2 rounded-xl text-xs font-bold text-white transition inline-flex items-center gap-1.5 hover:brightness-110 cursor-pointer"
                style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%); box-shadow: 0 4px 12px -2px rgba(234, 88, 12, 0.35);">
            <i class="fa-solid fa-plus"></i> Add Room Type
        </button>
    </div>

    <!-- Room Types Table Card -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3 w-12">#</th>
                        <th class="px-4 py-3">Room Type</th>
                        <th class="px-4 py-3">Monthly Fare</th>
                        <th class="px-4 py-3">Description</th>
                        <th class="px-4 py-3 text-center">Rooms Using</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                    @forelse($roomTypes as $index => $type)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-3.5 text-slate-400 font-mono text-[11px]">{{ $index + 1 }}</td>
                            <td class="px-4 py-3.5">
                                <span class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 font-bold text-xs">
                                    {{ $type->name }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 font-mono font-black text-emerald-700">
                                &#8377;{{ number_format($type->fare, 2) }}
                            </td>
                            <td class="px-4 py-3.5 text-slate-500">
                                {{ $type->description ?: '—' }}
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 font-bold text-[11px]">
                                    {{ $type->rooms_count }} {{ Str::plural('room', $type->rooms_count) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" onclick="openEditRoomTypeModal(this)"
                                            data-id="{{ $type->id }}"
                                            data-name="{{ $type->name }}"
                                            data-fare="{{ $type->fare }}"
                                            data-description="{{ $type->description }}"
                                            title="Edit room type"
                                            class="w-8 h-8 rounded-lg border border-slate-200 bg-white hover:bg-indigo-50 hover:text-indigo-700 hover:border-indigo-200 text-slate-600 inline-flex items-center justify-center cursor-pointer transition">
                                        <i class="fa-solid fa-pen text-[11px]"></i>
                                    </button>
                                    <form action="{{ route('school.hostel.room-types.destroy', $type->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete this room type?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Delete room type"
                                                class="w-8 h-8 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 inline-flex items-center justify-center cursor-pointer transition">
                                            <i class="fa-solid fa-trash text-[11px]"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-400">
                                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2.5 text-lg">
                                    <i class="fa-solid fa-tags"></i>
                                </div>
                                <div class="font-bold text-slate-700 text-sm">No room types configured yet</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Add Room Type -->
<div id="addRoomTypeModal" onclick="if(event.target===this) closeAddRoomTypeModal()"
     class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4 hidden">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-black text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-circle-plus text-amber-500"></i> Add Room Type
            </h3>
            <button type="button" onclick="closeAddRoomTypeModal()" class="w-8 h-8 rounded-lg hover:bg-slate-200/70 text-slate-500 flex items-center justify-center cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="{{ route('school.hostel.room-types.store') }}" method="POST" class="p-6 space-y-4 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Room Type Name <span class="text-rose-500">*</span></label>
                <input type="text" name="name" required placeholder="e.g. AC, Non-AC, Deluxe Dormitory"
                       class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Monthly Fare (&#8377;) <span class="text-rose-500">*</span></label>
                <input type="number" step="0.01" name="fare" min="0" value="2000.00" required
                       class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 font-mono font-bold">
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Description</label>
                <textarea name="description" rows="3" placeholder="Room amenities, bed type, ventilation, etc."
                          class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50"></textarea>
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="closeAddRoomTypeModal()" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Cancel</button>
                <button type="submit" class="px-5 py-2 rounded-xl text-white font-bold cursor-pointer"
                        style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%);">Save Room Type</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Room Type -->
<div id="editRoomTypeModal" onclick="if(event.target===this) closeEditRoomTypeModal()"
     class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4 hidden">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-black text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-pen-to-square text-amber-500"></i> Edit Room Type
            </h3>
            <button type="button" onclick="closeEditRoomTypeModal()" class="w-8 h-8 rounded-lg hover:bg-slate-200/70 text-slate-500 flex items-center justify-center cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="editRoomTypeForm" method="POST" class="p-6 space-y-4 text-xs">
            @csrf
            @method('PUT')
            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Room Type Name <span class="text-rose-500">*</span></label>
                <input type="text" name="name" id="edit_type_name" required
                       class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50">
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Monthly Fare (&#8377;) <span class="text-rose-500">*</span></label>
                <input type="number" step="0.01" name="fare" id="edit_type_fare" min="0" required
                       class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 font-mono font-bold">
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Description</label>
                <textarea name="description" id="edit_type_description" rows="3"
                          class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50"></textarea>
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="closeEditRoomTypeModal()" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold cursor-pointer">Cancel</button>
                <button type="submit" class="px-5 py-2 rounded-xl text-white font-bold cursor-pointer"
                        style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%);">Update Room Type</button>
            </div>
        </form>
    </div>
</div>

<script>
const roomTypeUpdateTemplate = "{{ route('school.hostel.room-types.update', '__ID__') }}";
function openAddRoomTypeModal() {
    document.getElementById('addRoomTypeModal')?.classList.remove('hidden');
}
function closeAddRoomTypeModal() {
    document.getElementById('addRoomTypeModal')?.classList.add('hidden');
}
function openEditRoomTypeModal(btn) {
    const id = btn.getAttribute('data-id');
    document.getElementById('editRoomTypeForm').action = roomTypeUpdateTemplate.replace('__ID__', id);
    document.getElementById('edit_type_name').value = btn.getAttribute('data-name') || '';
    document.getElementById('edit_type_fare').value = btn.getAttribute('data-fare') || '0';
    document.getElementById('edit_type_description').value = btn.getAttribute('data-description') || '';
    document.getElementById('editRoomTypeModal')?.classList.remove('hidden');
}
function closeEditRoomTypeModal() {
    document.getElementById('editRoomTypeModal')?.classList.add('hidden');
}
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeAddRoomTypeModal();
        closeEditRoomTypeModal();
    }
});
</script>
@endsection
