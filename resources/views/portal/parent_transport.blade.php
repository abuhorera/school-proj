@extends('layouts.app')

@section('title', 'Transport & Bus Boarding — Parent Panel')

@section('content')
<div class="space-y-6">
    @include('portal._header', [
        'title' => 'School Transport & Bus Boarding',
        'subtitle' => 'Assigned bus route, pickup stop, driver contact, and daily boarding logs.',
        'routeName' => 'portal.parent.transport',
        'user' => $user,
        'students' => $students,
        'selectedStudent' => $selectedStudent,
    ])

    @if(!$selectedStudent)
        <div class="bg-white p-8 rounded-2xl border border-slate-200 text-center text-xs text-slate-500">
            No linked student profile found.
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 text-xs">
            <!-- Assigned Route & Vehicle -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-3">
                <div class="flex items-center space-x-2">
                    <span class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center"><i class="fa-solid fa-bus"></i></span>
                    <h2 class="font-bold text-slate-900 text-sm">Assigned Route &amp; Vehicle</h2>
                </div>
                @if($assignment)
                    <div class="space-y-2 pt-1">
                        <div class="flex justify-between gap-2"><span class="text-slate-500">Route</span><strong class="text-slate-900 text-right">{{ $assignment->route?->display_name ?? 'Assigned Route' }}</strong></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-500">Assigned Stop</span><strong class="text-slate-900 text-right">{{ $assignment->stop?->name ?? $assignment->stop?->stop_name ?? '—' }}</strong></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-500">Vehicle No.</span><strong class="font-mono text-slate-900">{{ $assignment->route?->vehicle?->vehicle_no ?? '—' }}</strong></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-500">Driver</span><strong class="text-slate-900">{{ $assignment->route?->vehicle?->driver_name ?? $assignment->route?->vehicle?->driver?->name ?? '—' }}</strong></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-500">Driver Phone</span><strong class="font-mono text-slate-900">{{ $assignment->route?->vehicle?->driver_phone ?? $assignment->route?->vehicle?->driver?->phone ?? '—' }}</strong></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-500">Status</span><span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 font-bold text-[10px]">{{ $assignment->status }}</span></div>
                    </div>
                @else
                    <p class="text-slate-400 py-6 text-center">No active school transport route assigned to this student.</p>
                @endif
            </div>

            <!-- Route Stops & Schedule -->
            <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="font-bold text-slate-900 text-sm">Route Stops &amp; Timings</h2>
                    @if($assignment?->route)
                        <span class="text-[11px] text-slate-500">{{ $assignment->route->start_point }} → {{ $assignment->route->end_point }}</span>
                    @endif
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($stops as $stop)
                        <div class="p-3.5 flex items-center justify-between gap-3 {{ $assignment && $assignment->transport_route_stop_id === $stop->id ? 'bg-amber-50/60' : '' }}">
                            <div class="flex items-center space-x-2.5">
                                <span class="w-6 h-6 rounded-full {{ $assignment && $assignment->transport_route_stop_id === $stop->id ? 'bg-amber-600 text-white' : 'bg-slate-100 text-slate-600' }} text-[10px] font-bold flex items-center justify-center">
                                    {{ $loop->iteration }}
                                </span>
                                <div>
                                    <div class="font-bold text-slate-800">
                                        {{ $stop->name ?? $stop->stop_name }}
                                        @if($assignment && $assignment->transport_route_stop_id === $stop->id)
                                            <span class="ml-1 px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[9px] font-extrabold uppercase">Child's Stop</span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-slate-500">
                                        Pickup: {{ $stop->pickup_time ?? '—' }} • Drop: {{ $stop->drop_time ?? '—' }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="p-8 text-center text-slate-400">No route stops listed.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Daily Boarding & De-boarding Logs -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden text-xs">
            <div class="p-4 border-b border-slate-100">
                <h2 class="font-bold text-slate-900 text-sm">Bus Boarding &amp; Drop History</h2>
                <p class="text-[11px] text-slate-500">Pickup &amp; drop attendance recorded by bus staff / RFID.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-bold text-slate-600">Date</th>
                            <th class="px-4 py-3 text-left font-bold text-slate-600">Trip</th>
                            <th class="px-4 py-3 text-left font-bold text-slate-600">Stop</th>
                            <th class="px-4 py-3 text-left font-bold text-slate-600">Time</th>
                            <th class="px-4 py-3 text-left font-bold text-slate-600">Status</th>
                            <th class="px-4 py-3 text-left font-bold text-slate-600">Marked By</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($boardingLogs as $log)
                            <tr>
                                <td class="px-4 py-3 font-semibold text-slate-800">{{ $log->date ? $log->date->format('d M Y') : '—' }}</td>
                                <td class="px-4 py-3">{{ $log->trip_type }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $log->stop?->name ?? $log->stop?->stop_name ?? '—' }}</td>
                                <td class="px-4 py-3 font-mono text-slate-700">{{ $log->time ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $log->status === 'Boarded' || $log->status === 'De-boarded' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                        {{ $log->status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-slate-500">{{ $log->marked_by }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-slate-400">No transport boarding logs recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
