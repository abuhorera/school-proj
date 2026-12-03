@extends('layouts.app')

@section('title', 'QR & Biometric Devices Hub')

@section('content')
<div class="space-y-6">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
        <div>
            <div class="flex items-center space-x-2">
                <span class="text-xs font-bold text-teal-600 uppercase tracking-wider">Management /</span>
                <h1 class="text-xl font-bold text-slate-900">QR Code Attendance & Biometric Devices</h1>
            </div>
            <p class="text-xs text-slate-500">Hardware gate scanners, optical facial recognition cameras, and realtime punch sync logs</p>
        </div>
        <div class="flex items-center space-x-2">
            <a href="{{ route('management.index') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold transition">
                <i class="fa-solid fa-arrow-left text-xs mr-1"></i> Management Hub
            </a>
        </div>
    </div>

    <!-- Device Status Strip -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        @forelse($devices as $dev)
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center font-bold text-base">
                        <i class="fa-solid fa-fingerprint"></i>
                    </div>
                    <div>
                        <h4 class="font-bold text-xs text-slate-900">{{ $dev->name }}</h4>
                        <span class="text-[10px] text-slate-400">{{ $dev->ip_address ?? 'IP unassigned' }} &bull; {{ $dev->brand ?? 'Biometric Terminal' }}</span>
                    </div>
                </div>
                <span class="{{ ($dev->online_status ?? '') === 'online' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }} text-[10px] font-bold px-2 py-0.5 rounded-full flex items-center space-x-1">
                    <span class="w-1.5 h-1.5 rounded-full {{ ($dev->online_status ?? '') === 'online' ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400' }}"></span>
                    <span>{{ strtoupper($dev->online_status ?? 'STANDBY') }}</span>
                </span>
            </div>
        @empty
            <div class="col-span-full bg-white p-6 rounded-2xl border border-dashed border-slate-200 text-center">
                <div class="w-12 h-12 mx-auto rounded-full bg-slate-100 text-slate-400 flex items-center justify-center text-lg mb-2">
                    <i class="fa-solid fa-network-wired"></i>
                </div>
                <div class="text-xs font-bold text-slate-800">No Biometric Hardware Devices Configured</div>
                <p class="text-[11px] text-slate-500 mt-0.5">Register biometric gate attendance terminals to synchronize live punch logs.</p>
                <a href="{{ route('biometric.devices.create') }}" class="mt-3 inline-block px-3 py-1.5 bg-teal-600 hover:bg-teal-700 text-white rounded-lg text-xs font-semibold">
                    <i class="fa-solid fa-plus mr-1"></i> Add Hardware Device
                </a>
            </div>
        @endforelse
    </div>

    <!-- Live Punch Stream -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900 flex items-center space-x-2">
                <i class="fa-solid fa-satellite-dish text-teal-600"></i>
                <span>Live Device Punch & Scan Audit</span>
            </h2>
            <span class="text-xs bg-slate-100 font-bold px-2.5 py-0.5 rounded-full text-slate-600">Continuous Poll</span>
        </div>

        <div class="space-y-2 text-xs">
            @forelse($recentLogs as $log)
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <i class="fa-solid fa-check-circle text-emerald-500 text-sm"></i>
                        <div>
                            <div class="font-bold text-slate-800">
                                @if($log->staff)
                                    {{ $log->staff->first_name }} {{ $log->staff->last_name }} ({{ $log->staff->employee_id ?? ('EMP-' . $log->staff->id) }})
                                @elseif($log->student)
                                    {{ $log->student->first_name }} {{ $log->student->last_name }} ({{ $log->student->admission_no ?? ('ADM-' . $log->student->id) }})
                                @else
                                    Device Pin: {{ $log->device_user_id }}
                                @endif
                            </div>
                            <div class="text-[10px] text-slate-400">
                                {{ $log->device->name ?? 'Terminal' }} &bull; {{ $log->verification_mode ?? 'Biometric Verified' }}
                            </div>
                        </div>
                    </div>
                    <div class="text-right">
                        <span class="font-mono font-bold text-slate-700">{{ \Carbon\Carbon::parse($log->punch_time)->format('h:i:s A') }}</span>
                        <span class="text-[10px] text-emerald-600 font-semibold block">{{ ucfirst($log->status ?? 'Recorded') }}</span>
                    </div>
                </div>
            @empty
                <div class="text-center py-6 text-slate-400">
                    <i class="fa-solid fa-satellite-dish fa-2x mb-2 text-slate-300 block"></i>
                    No live attendance punch logs recorded yet. Devices will stream real-time logs once verified punches are registered.
                </div>
            @endforelse
        </div>
    </div>

</div>
@endsection

