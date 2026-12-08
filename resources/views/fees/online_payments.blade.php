@extends('layouts.app')
@section('flash_handled', '1')

@section('title', 'Online Gateway Transactions')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200">
        <div class="flex items-center space-x-3">
            <div class="w-10 h-10 rounded-xl bg-sky-700 text-white flex items-center justify-center text-lg shadow-sm shrink-0" style="background: linear-gradient(135deg, #0369a1 0%, #0284c7 100%); color: #ffffff;">
                <i class="fa-solid fa-globe" style="color: #ffffff;"></i>
            </div>
            <div>
                <div class="text-[11px] font-bold text-cyan-700 uppercase tracking-wider">Payments Inbox</div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Online Transactions</h1>
                <p class="text-xs text-slate-600 mt-0.5">Every successful online payment must become a fee receipt (so the student's dues go down) or be marked as settled outside the system.</p>
            </div>
        </div>
        <div class="text-xs px-3 py-2 rounded-lg border shrink-0 {{ $gatewayConfigured ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-amber-50 border-amber-200 text-amber-900' }}" id="gateway-state">
            @if($gatewayConfigured)
                <i class="fa-solid fa-plug-circle-check mr-1"></i> Gateway webhook is on: <code>/webhooks/razorpay</code>
            @else
                <i class="fa-solid fa-plug-circle-xmark mr-1"></i> No gateway connected. Set <code>FEE_GATEWAY_WEBHOOK_SECRET</code> to receive payments automatically; until then no online payment can arrive here.
            @endif
        </div>
    </div>

    @if($errors->any())<div class="rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs px-4 py-2">{{ $errors->first() }}</div>@endif

    <!-- Metrics -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <p class="text-xs text-slate-600 font-semibold uppercase">Successful Online</p>
            <h3 class="text-2xl font-bold text-slate-900 mt-0.5">₹{{ number_format($totalOnline, 2) }}</h3>
            <span class="text-[10px] text-slate-600">{{ $successCount }} payment(s)</span>
        </div>
        <div class="bg-white p-4 rounded-xl border {{ $waiting->count() ? 'border-amber-300' : 'border-slate-200' }} shadow-sm" id="waiting-card">
            <p class="text-xs text-slate-600 font-semibold uppercase">Waiting To Be Posted</p>
            <h3 class="text-2xl font-bold {{ $waiting->count() ? 'text-amber-700' : 'text-emerald-700' }} mt-0.5">₹{{ number_format($waitingAmount, 2) }}</h3>
            <span class="text-[10px] text-slate-600">{{ $waiting->count() }} payment(s) not yet a receipt</span>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <p class="text-xs text-slate-600 font-semibold uppercase">Posted As Receipts</p>
            <h3 class="text-2xl font-bold text-emerald-700 mt-0.5">{{ $onlinePayments->whereNotNull('fee_payment_id')->count() }}</h3>
            <span class="text-[10px] text-slate-600">already lowering dues</span>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <p class="text-xs text-slate-600 font-semibold uppercase">Failed / Abandoned</p>
            <h3 class="text-2xl font-bold text-red-700 mt-0.5">{{ $failedCount }}</h3>
            <span class="text-[10px] text-slate-500">no money received</span>
        </div>
    </div>

    @if($unmatchedEvents->count())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-xs text-red-800" id="unmatched-events">
            <div class="font-bold mb-1">Gateway payments that could not be tied to a student</div>
            @foreach($unmatchedEvents as $ev)<div class="font-mono">{{ $ev->created_at }} — {{ $ev->result }}</div>@endforeach
        </div>
    @endif

    <!-- Table -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200"><h3 class="font-bold text-sm text-slate-800">Online Payments</h3></div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-100 text-slate-600 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">Order</th>
                        <th class="py-3 px-4">Student</th>
                        <th class="py-3 px-4 text-right">Amount</th>
                        <th class="py-3 px-4">Gateway status</th>
                        <th class="py-3 px-4">Gateway ref</th>
                        <th class="py-3 px-4">Date</th>
                        <th class="py-3 px-4">In the books</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($onlinePayments as $op)
                    <tr class="align-top hover:bg-slate-50 transition">
                        <td class="py-3 px-4">
                            <span class="font-mono font-bold text-cyan-700">{{ $op->order_id }}</span>
                            <div class="text-[10px] text-slate-500">{{ $op->gateway }} ({{ $op->payment_mode }})</div>
                        </td>
                        <td class="py-3 px-4 font-bold text-slate-800">
                            {{ $op->student?->first_name }} {{ $op->student?->last_name }}
                            <div class="text-[10px] text-slate-500 font-mono">{{ $op->student?->admission_no }}</div>
                        </td>
                        <td class="py-3 px-4 text-right font-bold text-slate-800">₹{{ number_format($op->amount, 2) }}</td>
                        <td class="py-3 px-4">
                            <span class="{{ $op->status === 'Success' ? 'bg-emerald-100 text-emerald-800' : ($op->status === 'Failed' ? 'bg-red-100 text-red-800' : 'bg-slate-100 text-slate-700') }} font-bold px-2 py-0.5 rounded-full text-[10px]">● {{ $op->status }}</span>
                        </td>
                        <td class="py-3 px-4 font-mono text-[11px] text-slate-600">{{ $op->transaction_ref ?? 'N/A' }}</td>
                        <td class="py-3 px-4 text-slate-600 font-mono text-[11px]">{{ $op->payment_date?->format('d M Y H:i') }}</td>
                        <td class="py-3 px-4 min-w-[260px]">
                            @if($op->fee_payment_id)
                                <a href="{{ route('fees.receipt', $op->fee_payment_id) }}" class="text-emerald-700 font-bold hover:underline">Receipt {{ $op->receipt?->invoice_no }}</a>
                                @if($op->receipt?->isVoided())<span class="text-red-600 font-bold"> (reverted)</span>@endif
                            @elseif($op->reconciled_at)
                                <span class="text-slate-700 font-bold">Settled outside the system</span>
                                <div class="text-[10px] text-slate-500">{{ $op->reconciled_note }}</div>
                            @elseif($op->status === 'Success')
                                <span class="inline-block bg-amber-100 text-amber-800 font-bold px-2 py-0.5 rounded-full text-[10px]">Needs posting</span>
                                @if($op->post_error)<div class="mt-1 text-[11px] text-red-600">{{ $op->post_error }}</div>@endif
                                @can('fees.configure')
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    <form action="{{ route('fees.external.post', ['online', $op->id]) }}" method="POST">@csrf
                                        <button class="bg-emerald-700 hover:bg-emerald-800 text-white font-bold px-2.5 py-1 rounded text-[10px]" title="Make a fee receipt for this money, applied to the oldest unpaid fees">Post as receipt</button>
                                    </form>
                                    <form action="{{ route('fees.external.credit', ['online', $op->id]) }}" method="POST">@csrf
                                        <button class="bg-sky-700 hover:bg-sky-800 text-white font-bold px-2.5 py-1 rounded text-[10px]" title="Hold the full amount as advance fee credit">Credit as advance</button>
                                    </form>
                                    <form action="{{ route('fees.external.link', ['online', $op->id]) }}" method="POST" class="flex gap-1">@csrf
                                        <input name="invoice_no" required placeholder="Existing receipt no" class="border border-slate-300 rounded px-1.5 py-1 text-[10px] w-32">
                                        <button class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold px-2 py-1 rounded text-[10px]">Link</button>
                                    </form>
                                    <form action="{{ route('fees.external.settle', ['online', $op->id]) }}" method="POST" class="flex gap-1">@csrf
                                        <input name="note" required minlength="5" placeholder="Settled outside: why?" class="border border-slate-300 rounded px-1.5 py-1 text-[10px] w-40">
                                        <button class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold px-2 py-1 rounded text-[10px]">Settle</button>
                                    </form>
                                </div>
                                @endcan
                            @else
                                <span class="text-slate-400">No money received</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="text-center py-6 text-slate-400">No online transactions yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
