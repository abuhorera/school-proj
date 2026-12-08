@extends('layouts.app')

@section('title', 'Manage Hostels')

@section('content')
<div class="px-4 py-3 space-y-6">
    @include('hostel.nav', [
        'title' => 'Hostels & Residential Halls',
        'subtitle' => 'Master campus buildings, boarding halls, block types, and warden details.'
    ])

    <!-- Action Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-black text-slate-900">Campus Hostels ({{ $hostels->count() }})</h2>
            <p class="text-xs text-slate-400">Residential blocks configured across campus</p>
        </div>
        <a href="{{ route('school.hostel.hostels.create') }}"
           class="px-4 py-2 rounded-xl text-xs font-bold text-white transition inline-flex items-center gap-1.5 hover:brightness-110"
           style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%); box-shadow: 0 4px 12px -2px rgba(234, 88, 12, 0.35);">
            <i class="fa-solid fa-plus"></i> Add New Hostel
        </a>
    </div>

    <!-- Hostels Table Card -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3 w-12">#</th>
                        <th class="px-4 py-3">Hostel Name</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3 text-center">Rooms</th>
                        <th class="px-4 py-3">Campus Location</th>
                        <th class="px-4 py-3">Notes / Description</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                    @forelse($hostels as $index => $hostel)
                        @php
                            $typeLower = strtolower((string) $hostel->type);
                            $chipCss = match($typeLower) {
                                'boys' => 'bg-blue-50 text-blue-700 border-blue-200',
                                'girls' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                default => 'bg-amber-50 text-amber-800 border-amber-200',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-3.5 text-slate-400 font-mono text-[11px]">{{ $index + 1 }}</td>
                            <td class="px-4 py-3.5 font-bold text-slate-900">
                                <span class="inline-flex items-center gap-2">
                                    <i class="fa-solid fa-building text-slate-400"></i>
                                    <span>{{ $hostel->name }}</span>
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-full border text-[10px] font-black uppercase {{ $chipCss }}">
                                    {{ ucfirst($hostel->type) }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 font-bold text-[11px]">
                                    {{ $hostel->rooms_count }} {{ Str::plural('room', $hostel->rooms_count) }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-slate-600">{{ $hostel->address ?: '—' }}</td>
                            <td class="px-4 py-3.5 text-slate-500 text-[11px]">{{ $hostel->note ?: '—' }}</td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('school.hostel.hostels.edit', $hostel->id) }}" title="Edit hostel"
                                       class="w-8 h-8 rounded-lg border border-slate-200 bg-white hover:bg-indigo-50 hover:text-indigo-700 hover:border-indigo-200 text-slate-600 inline-flex items-center justify-center transition">
                                        <i class="fa-solid fa-pen text-[11px]"></i>
                                    </a>
                                    <form action="{{ route('school.hostel.hostels.destroy', $hostel->id) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Delete this hostel? All associated rooms and allocations will also be removed.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Delete hostel"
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
                                    <i class="fa-solid fa-building"></i>
                                </div>
                                <div class="font-bold text-slate-700 text-sm">No hostels registered yet</div>
                                <p class="text-xs text-slate-400 mt-1">Click <strong>Add New Hostel</strong> to register your first boarding block.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
