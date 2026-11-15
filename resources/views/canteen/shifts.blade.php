@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/canteen.css') }}">

<div class="content-wrapper p-4">
    <div class="container-fluid">
        @include('canteen._header', ['title' => 'Shifts & Day Sheet', 'subtitle' => 'Cashier registers, shift drawer balancing, and live Z-reports'])

        <!-- Shifts History Table -->
        <div class="card shadow-sm border-0 rounded-xl my-4">
            <div class="card-header bg-white py-3 border-b flex items-center justify-between">
                <h5 class="font-bold text-slate-800 mb-0">Shift Register History</h5>
                <a href="{{ route('canteen.pos') }}" target="_blank" class="btn btn-solid btn-sm">
                    <i class="fas fa-cash-register mr-1"></i> Launch POS Register
                </a>
            </div>
            <div class="table-responsive">
                <table class="table tpl-table cr-table mb-0">
                    <thead>
                        <tr>
                            <th>Shift #</th>
                            <th>Counter & Outlet</th>
                            <th>Cashier</th>
                            <th>Opened</th>
                            <th>Closed</th>
                            <th class="text-end">Opening Float</th>
                            <th class="text-end">Counted Cash</th>
                            <th class="text-end">Difference</th>
                            <th>Status</th>
                            <th class="text-end">Z Report</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($shifts as $sh)
                            <tr>
                                <td>
                                    <a href="{{ route('canteen.shifts.show', $sh->id) }}" class="font-bold text-indigo-600">
                                        #{{ $sh->id }}
                                    </a>
                                </td>
                                <td>
                                    <div class="font-bold text-slate-800 text-sm">{{ $sh->counter->outlet->name ?? 'Main Outlet' }}</div>
                                    <div class="text-xs text-slate-500">{{ $sh->counter->name ?? 'Counter' }}</div>
                                </td>
                                <td>
                                    <div class="text-sm text-slate-700">
                                        {{ $sh->staff ? ($sh->staff->first_name . ' ' . $sh->staff->last_name) : 'School Admin' }}
                                    </div>
                                </td>
                                <td class="text-xs text-slate-500 whitespace-nowrap">
                                    {{ $sh->opened_at ? \Carbon\Carbon::parse($sh->opened_at)->format('d M, h:i A') : '—' }}
                                </td>
                                <td class="text-xs text-slate-500 whitespace-nowrap">
                                    {{ $sh->closed_at ? \Carbon\Carbon::parse($sh->closed_at)->format('d M, h:i A') : 'In progress' }}
                                </td>
                                <td class="text-end font-semibold text-slate-700">
                                    ₹{{ number_format($sh->opening_float, 2) }}
                                </td>
                                <td class="text-end font-semibold text-slate-900">
                                    {{ $sh->closing_counted_cash !== null ? '₹' . number_format($sh->closing_counted_cash, 2) : '—' }}
                                </td>
                                <td class="text-end font-bold">
                                    @if($sh->cash_difference !== null)
                                        <span class="{{ $sh->cash_difference == 0 ? 'text-emerald-600' : ($sh->cash_difference > 0 ? 'text-blue-600' : 'text-rose-600') }}">
                                            {{ $sh->cash_difference >= 0 ? '+' : '' }}₹{{ number_format($sh->cash_difference, 2) }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if($sh->status === 'open')
                                        <span class="badge bg-emerald-100 text-emerald-800 rounded-pill px-2.5 py-1 text-xs">
                                            <i class="fas fa-circle text-emerald-500 text-[8px] mr-1"></i> OPEN
                                        </span>
                                    @else
                                        <span class="badge bg-slate-100 text-slate-700 rounded-pill px-2.5 py-1 text-xs">
                                            Closed
                                        </span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('canteen.shifts.show', $sh->id) }}" class="btn btn-outline-primary btn-sm py-1 px-2.5 text-xs">
                                        <i class="fas fa-file-invoice mr-1"></i> Z Report
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center py-4 text-slate-500">
                                    No shifts recorded yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($shifts->hasPages())
                <div class="p-3 border-top">
                    {{ $shifts->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

