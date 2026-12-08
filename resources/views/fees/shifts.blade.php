@extends('layouts.app')

@section('title', 'Cashier Shift Register')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200">
        <div class="flex items-start gap-3.5">
            <div class="w-11 h-11 rounded-2xl flex items-center justify-center text-white shadow-sm shrink-0" style="background: linear-gradient(135deg, #4338ca 0%, #6366f1 100%);">
                <i class="fa-solid fa-cash-register text-lg"></i>
            </div>
            <div>
                <div class="text-xs font-semibold text-indigo-700 uppercase tracking-wider mb-1 flex items-center space-x-1.5">
                    <span>POS Counter Terminals & Audit</span>
                </div>
                <h1 class="text-2xl font-bold text-slate-800">Cashier Shift Register</h1>
                <p class="text-xs text-slate-500 mt-1">Audit active cashier shifts, cash drawer floats, collections, and historical Day-End Z-Reports.</p>
            </div>
        </div>
        <div class="flex items-center space-x-2">
            <a href="{{ route('fees.collect') }}" class="text-white font-medium text-xs px-3.5 py-2 rounded-xl shadow-sm transition flex items-center space-x-1.5 hover:opacity-95" style="background: linear-gradient(135deg, #4338ca 0%, #4f46e5 100%);">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Go to Collect Fees POS</span>
            </a>
        </div>
    </div>

    <!-- Active Shift Card -->
    @if($activeShift)
        <div class="p-6 rounded-2xl border border-emerald-200 shadow-sm space-y-4" style="background: linear-gradient(90deg, rgba(16, 185, 129, 0.1) 0%, #ffffff 55%, rgba(99, 102, 241, 0.06) 100%);">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-700 text-white flex items-center justify-center text-lg font-bold">
                        <i class="fa-solid fa-lock-open"></i>
                    </div>
                    <div>
                        <div class="flex items-center space-x-2">
                            <h2 class="text-base font-bold text-slate-900">Active Shift #{{ $activeShift->id }}</h2>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 animate-pulse">
                                OPEN & RECORDING
                            </span>
                        </div>
                        <p class="text-xs text-slate-500">Cashier: <strong>{{ $activeShift->cashier_name }}</strong> • Opened: {{ date('d M Y, h:i A', strtotime($activeShift->opened_at)) }}</p>
                    </div>
                </div>
                <div>
                    <button type="button" data-toggle="modal" data-target="#closeShiftModal" class="bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold px-4 py-2 rounded-xl shadow-sm transition">
                        <i class="fa-solid fa-hand-holding-dollar mr-1"></i> Close Shift &amp; Balance Drawer
                    </button>
                </div>
            </div>

            <!-- Metrics Grid -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs pt-2">
                <div class="p-3 bg-white rounded-xl border border-slate-200 shadow-2xs">
                    <span class="text-slate-600 block text-[10px] uppercase font-bold">Opening Float</span>
                    <span class="text-lg font-black text-slate-800 font-mono">₹{{ number_format($activeShift->opening_float, 2) }}</span>
                </div>
                <div class="p-3 bg-white rounded-xl border border-slate-200 shadow-2xs">
                    <span class="text-slate-600 block text-[10px] uppercase font-bold">Physical Cash Collected</span>
                    <span class="text-lg font-black text-emerald-700 font-mono">₹{{ number_format($activeShift->expected_cash, 2) }}</span>
                </div>
                <div class="p-3 bg-white rounded-xl border border-slate-200 shadow-2xs">
                    <span class="text-slate-600 block text-[10px] uppercase font-bold">UPI / QR Receipts</span>
                    <span class="text-lg font-black text-indigo-700 font-mono">₹{{ number_format($activeShift->expected_upi, 2) }}</span>
                </div>
                <div class="p-3 bg-white rounded-xl border border-slate-200 shadow-2xs">
                    <span class="text-slate-600 block text-[10px] uppercase font-bold">Total In Drawer (Float + Cash)</span>
                    <span class="text-lg font-black text-slate-900 font-mono">₹{{ number_format($activeShift->opening_float + $activeShift->expected_cash, 2) }}</span>
                </div>
            </div>
            <div class="mt-3 text-xs text-slate-500">
                Card: <strong class="font-mono">₹{{ number_format($activeShift->expected_card, 2) }}</strong> •
                Bank: <strong class="font-mono">₹{{ number_format($activeShift->expected_bank ?? 0, 2) }}</strong> •
                Cheque: <strong class="font-mono">₹{{ number_format($activeShift->expected_cheque ?? 0, 2) }}</strong> •
                Other: <strong class="font-mono">₹{{ number_format($activeShift->expected_other ?? 0, 2) }}</strong>
            </div>
        </div>
    @else
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
            <p class="text-slate-600 text-sm font-semibold text-center mb-3">You have no shift open. Payments you take are not counted towards any drawer until you open one.</p>
            <form action="{{ route('fees.shifts.open') }}" method="POST" class="flex items-end justify-center gap-3">
                @csrf
                <div>
                    <label class="block text-[10px] uppercase font-bold text-slate-500 mb-1">Opening float (₹)</label>
                    <input type="number" step="0.01" min="0" name="opening_float" value="0" class="border border-slate-300 rounded-lg px-3 py-1.5 text-sm font-mono w-40">
                </div>
                <button type="submit" class="bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold px-4 py-2 rounded-xl shadow-sm">
                    <i class="fa-solid fa-cash-register mr-1"></i> Open My Shift
                </button>
            </form>
        </div>
    @endif

    @if(isset($otherOpenShifts) && $otherOpenShifts->count())
        <div class="text-xs text-slate-500 bg-slate-50 border border-slate-200 rounded-xl px-4 py-2">
            Other open shifts:
            @foreach($otherOpenShifts as $os)
                <span class="font-semibold">#{{ $os->id }} {{ $os->cashier_name }}</span>@if(!$loop->last), @endif
            @endforeach
            @if(!empty($canForceClose))
                <div class="mt-2 space-y-2">
                    @foreach($otherOpenShifts as $os)
                        <form action="{{ route('fees.shifts.force-close', $os->id) }}" method="POST" class="flex flex-wrap items-center gap-2" onsubmit="return confirm('Close shift #{{ $os->id }} for {{ $os->cashier_name }}? This is recorded against your name.')">
                            @csrf
                            <span class="font-semibold">Force close #{{ $os->id }}</span>
                            <input type="number" step="0.01" min="0" name="actual_cash" required placeholder="Cash counted ₹" class="border border-slate-300 rounded-lg px-2 py-1 font-mono w-32">
                            <input type="text" name="notes" required minlength="5" maxlength="1000" placeholder="Why (e.g. cashier on leave)" class="border border-slate-300 rounded-lg px-2 py-1 w-64">
                            <button type="submit" class="px-3 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold">Force close</button>
                        </form>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    <!-- Historical Shifts Ledger -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Past Closed Shifts &amp; Z-Reports <a href="{{ route('fees.deposits') }}" class="ml-3 normal-case text-sky-700 underline font-semibold">Bank deposits</a></h3>
            <span class="text-xs text-slate-500 font-mono font-bold">{{ count($pastShifts) }} Shifts Logged</span>
        </div>
        <div class="table-responsive">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px] bg-slate-50">
                        <th class="py-3 px-4">Shift ID</th>
                        <th class="py-3 px-4">Cashier</th>
                        <th class="py-3 px-4">Opened / Closed</th>
                        <th class="py-3 px-4 text-right">Expected Cash</th>
                        <th class="py-3 px-4 text-right">Counted Cash</th>
                        <th class="py-3 px-4 text-right">Variance</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($pastShifts as $sh)
                        <tr class="hover:bg-slate-50">
                            <td class="py-3 px-4 font-mono font-bold text-indigo-600">SHIFT-{{ $sh->id }}</td>
                            <td class="py-3 px-4 font-semibold text-slate-800">{{ $sh->cashier_name }}</td>
                            <td class="py-3 px-4 text-slate-500 font-mono">
                                {{ date('d M, h:i A', strtotime($sh->opened_at)) }} <br>
                                <span class="text-[10px] text-slate-500">to {{ $sh->closed_at ? date('d M, h:i A', strtotime($sh->closed_at)) : 'N/A' }}</span>
                            </td>
                            <td class="py-3 px-4 text-right font-mono font-bold">₹{{ number_format($sh->opening_float + $sh->expected_cash, 2) }}</td>
                            <td class="py-3 px-4 text-right font-mono font-bold">₹{{ number_format($sh->actual_cash ?? ($sh->opening_float + $sh->expected_cash), 2) }}</td>
                            <td class="py-3 px-4 text-right font-mono font-bold {{ ($sh->variance ?? 0) == 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                ₹{{ number_format($sh->variance ?? 0, 2) }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">
                                    {{ strtoupper($sh->status) }}
                                </span>
                                @if(!empty($sh->force_closed))
                                    <span class="ml-1 px-1.5 py-0.5 rounded text-[9px] font-bold bg-amber-100 text-amber-800 uppercase">Forced</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right">
                                <a href="{{ route('fees.shifts.z-report', $sh->id) }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-800 bg-indigo-50 px-2.5 py-1 rounded-lg border border-indigo-200">
                                    <i class="fa-solid fa-file-invoice mr-1"></i> Z-Report
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-6 text-slate-500">
                                No closed shift records found in history.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if(method_exists($pastShifts, 'hasPages') && $pastShifts->hasPages())
            <div class="px-5 py-3 border-t border-slate-100 text-xs">{{ $pastShifts->links() }}</div>
        @endif
    </div>
</div>

<!-- Close Shift Reconciliation Modal -->
@if($activeShift)
<div class="modal fade" id="closeShiftModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content rounded-2xl border-0 shadow-2xl overflow-hidden">
            <form action="{{ route('fees.shifts.close', $activeShift->id) }}" method="POST">
                @csrf
                <div class="p-5 border-b border-slate-100 bg-slate-50 flex items-center justify-between">
                    <h5 class="text-sm font-bold text-slate-900 flex items-center space-x-1.5">
                        <i class="fa-solid fa-cash-register text-emerald-600"></i>
                        <span>Close Active Shift #{{ $activeShift->id }} &amp; Generate Z-Report</span>
                    </h5>
                    <button type="button" class="close text-slate-400 hover:text-slate-600" data-dismiss="modal">&times;</button>
                </div>
                <div class="p-6 space-y-4 text-xs">
                    <div class="bg-amber-50 p-3 rounded-xl border border-amber-200 text-amber-800">
                        <i class="fa-solid fa-info-circle mr-1"></i> Count all physical notes and coins in the cash drawer before entering the actual cash amount.
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Expected Cash in Drawer</label>
                        <input type="text" readonly value="₹{{ number_format($activeShift->opening_float + $activeShift->expected_cash, 2) }}" class="w-full bg-slate-100 border border-slate-200 rounded-lg p-2 font-mono font-bold text-slate-800">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Actual Physical Cash Counted (₹) <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" min="0" name="actual_cash" required value="{{ $activeShift->opening_float + $activeShift->expected_cash }}" class="w-full border border-slate-300 rounded-lg p-2 font-mono font-bold text-emerald-700 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Shift Handover Remarks (Optional)</label>
                        <textarea name="notes" rows="2" placeholder="e.g. Handed over ₹16,000 to senior cashier. Zero discrepancy." class="w-full border border-slate-300 rounded-lg p-2"></textarea>
                    </div>
                </div>
                <div class="p-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end space-x-2">
                    <button type="button" class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-600 font-bold hover:bg-slate-100" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="px-4 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white font-bold shadow-sm">
                        <i class="fa-solid fa-check mr-1"></i> Confirm &amp; Print Z-Report
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

