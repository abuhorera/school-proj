@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/canteen.css') }}">

<div class="content-wrapper p-4">
    <div class="container-fluid">
        @include('canteen._header', [
            'title' => 'Z Report · ' . ($shift->counter->name ?? 'Counter') . ' (Shift #' . $shift->id . ')',
            'subtitle' => ($shift->counter->outlet->name ?? 'Main Outlet') . ' · Cashier: ' . ($shift->staff ? ($shift->staff->first_name . ' ' . $shift->staff->last_name) : 'School Admin')
        ])

        <!-- Top summary -->
        <div class="card shadow-sm border-0 rounded-xl mb-4 p-4 bg-white">
            <div class="row align-items-center">
                <div class="col-md-7">
                    <div class="flex items-center gap-3">
                        <span class="badge {{ $shift->status === 'open' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' }} rounded-pill px-3 py-1 text-sm font-bold">
                            {{ $shift->status === 'open' ? 'SHIFT OPEN & ACTIVE' : 'SHIFT CLOSED' }}
                        </span>
                        <span class="text-xs text-slate-500">
                            Opened: {{ $shift->opened_at ? \Carbon\Carbon::parse($shift->opened_at)->format('d M Y, h:i A') : '—' }}
                            @if($shift->closed_at)
                                · Closed: {{ \Carbon\Carbon::parse($shift->closed_at)->format('d M Y, h:i A') }}
                            @endif
                        </span>
                    </div>
                    <div class="text-sm font-semibold text-slate-700 mt-2">
                        {{ $ordersCount }} customer bills processed in this shift.
                    </div>
                </div>
                <div class="col-md-5 text-end">
                    <a href="{{ route('canteen.pos', ['outlet_id' => $shift->outlet_id, 'counter_id' => $shift->counter_id]) }}" target="_blank" class="btn btn-outline-primary btn-sm mr-2">
                        <i class="fas fa-desktop mr-1"></i> POS Register
                    </a>
                    <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-print mr-1"></i> Print Z Report
                    </button>
                </div>
            </div>
        </div>

        <!-- Sales by Tender KPI Cards -->
        <div class="cr-stats">
            <div class="cr-stat">
                <div class="cr-stat-val">₹{{ number_format($totalSales, 2) }}</div>
                <div class="cr-stat-lbl">total gross sales</div>
                <div class="cr-stat-sub">{{ $ordersCount }} receipts</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val text-emerald-600">₹{{ number_format($cashSales, 2) }}</div>
                <div class="cr-stat-lbl">cash collected</div>
                <div class="cr-stat-sub">added to drawer</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val text-indigo-600">₹{{ number_format($walletSales, 2) }}</div>
                <div class="cr-stat-lbl">campus wallet</div>
                <div class="cr-stat-sub">debited from balances</div>
            </div>
            <div class="cr-stat">
                <div class="cr-stat-val text-purple-600">₹{{ number_format($upiSales + $cardSales, 2) }}</div>
                <div class="cr-stat-lbl">digital / card / upi</div>
                <div class="cr-stat-sub">direct bank settlement</div>
            </div>
        </div>

        <!-- Cash Drawer Balancing Box -->
        <div class="row mt-4">
            <div class="col-lg-6 mb-4">
                <div class="ct-box">
                    <h5 class="font-bold text-slate-800 mb-3 flex items-center">
                        <i class="fas fa-cash-register text-slate-600 mr-2"></i> Cash Drawer Balancing
                    </h5>
                    <table class="w-full text-sm">
                        <tbody>
                            <tr class="border-b py-2">
                                <td class="py-2.5 text-slate-600 font-medium">Opening Cash Float:</td>
                                <td class="py-2.5 text-right font-bold text-slate-800">₹{{ number_format($shift->opening_float, 2) }}</td>
                            </tr>
                            <tr class="border-b py-2">
                                <td class="py-2.5 text-slate-600 font-medium">(+) Cash Sales Received:</td>
                                <td class="py-2.5 text-right font-bold text-emerald-600">+₹{{ number_format($cashSales, 2) }}</td>
                            </tr>
                            <tr class="border-b-2 border-slate-900 py-2">
                                <td class="py-2.5 text-slate-900 font-extrabold text-base">(=) Expected Cash in Drawer:</td>
                                <td class="py-2.5 text-right font-extrabold text-slate-900 text-base">₹{{ number_format($expectedCash, 2) }}</td>
                            </tr>
                            @if($shift->status === 'closed')
                                <tr class="border-b py-2">
                                    <td class="py-2.5 text-slate-600 font-medium">Closing Counted Cash:</td>
                                    <td class="py-2.5 text-right font-bold text-slate-800">₹{{ number_format($shift->closing_counted_cash, 2) }}</td>
                                </tr>
                                <tr>
                                    <td class="py-2.5 text-slate-900 font-bold">Variance (Difference):</td>
                                    <td class="py-2.5 text-right font-extrabold {{ $shift->cash_difference == 0 ? 'text-emerald-600' : ($shift->cash_difference > 0 ? 'text-blue-600' : 'text-rose-600') }}">
                                        {{ $shift->cash_difference >= 0 ? '+' : '' }}₹{{ number_format($shift->cash_difference, 2) }}
                                        <span class="text-xs block font-normal text-slate-500">
                                            {{ $shift->cash_difference == 0 ? '(Balanced)' : ($shift->cash_difference > 0 ? '(Cash Over)' : '(Cash Short)') }}
                                        </span>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Close Shift Action / Closing Summary -->
            <div class="col-lg-6 mb-4">
                <div class="ct-box">
                    @if($shift->status === 'open')
                        <h5 class="font-bold text-slate-800 mb-3 flex items-center">
                            <i class="fas fa-check-circle text-emerald-600 mr-2"></i> Close Shift & Reconcile Cash
                        </h5>
                        <p class="text-xs text-slate-500 mb-3">
                            Count all physical banknotes and coins in the cash drawer and input the total counted cash.
                        </p>
                        <form method="POST" action="{{ route('canteen.shifts.close', $shift->id) }}" onsubmit="return confirm('Close this register shift and generate final day sheet?');">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label font-semibold text-xs text-slate-600 uppercase">Physical Cash Counted (₹)</label>
                                <input type="number" step="0.5" name="closing_counted_cash" value="{{ $expectedCash }}" required class="form-control form-control-lg font-bold text-slate-900">
                            </div>
                            <div class="mb-3">
                                <label class="form-label font-semibold text-xs text-slate-600 uppercase">Closing Notes (optional)</label>
                                <textarea name="closing_notes" class="form-control" rows="2" placeholder="Any variance explanations or hand-over notes..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-danger btn-lg w-100 font-bold">
                                <i class="fas fa-lock mr-1"></i> Close Register Shift
                            </button>
                        </form>
                    @else
                        <h5 class="font-bold text-slate-800 mb-3 flex items-center">
                            <i class="fas fa-clipboard-check text-indigo-600 mr-2"></i> Shift Closed Audit
                        </h5>
                        <div class="alert alert-success p-3 rounded-lg text-sm mb-3">
                            <i class="fas fa-check-double mr-1"></i> This shift was officially closed on <b>{{ \Carbon\Carbon::parse($shift->closed_at)->format('d M Y, h:i A') }}</b>.
                        </div>
                        @if($shift->closing_notes)
                            <div class="p-3 bg-slate-50 border rounded-lg text-xs text-slate-600 italic">
                                <b>Cashier Notes:</b> “{{ $shift->closing_notes }}”
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

