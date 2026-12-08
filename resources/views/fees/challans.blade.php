@extends('layouts.app')
@section('flash_handled', '1')

@section('title', 'Fee Challans & Bank Vouchers')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="pb-4 border-b border-slate-200 flex items-start gap-3.5">
        <div class="w-11 h-11 rounded-2xl flex items-center justify-center text-white shadow-sm shrink-0" style="background: linear-gradient(135deg, #4338ca 0%, #6366f1 100%);">
            <i class="fa-solid fa-file-invoice text-lg"></i>
        </div>
        <div>
            <div class="text-xs font-semibold text-indigo-700 uppercase tracking-wider mb-1 flex items-center space-x-1.5">
                <span>Bank Deposit Vouchers</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-800">Fee Challan Management</h1>
            <p class="text-xs text-slate-500 mt-1">A challan lets a parent pay unpaid fees at the school's bank. When the bank confirms, mark it paid here: that makes the fee receipt and lowers the dues.</p>
        </div>
    </div>

    @if($errors->any())<div class="rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs px-4 py-2">{{ $errors->first() }}</div>@endif

    @if(!$bankReady)
        <div class="rounded-xl border border-amber-200 bg-amber-50 text-amber-900 text-xs px-4 py-3" id="bank-not-set">
            <i class="fa-solid fa-triangle-exclamation mr-1"></i>
            No school bank account is set, so challans cannot be made. Add <code>FEE_CHALLAN_BANK_NAME</code> and <code>FEE_CHALLAN_BANK_ACCOUNT</code> to <code>.env</code>.
        </div>
    @endif
    @if($waitingCount)
        <div class="rounded-xl border border-amber-200 bg-amber-50 text-amber-900 text-xs px-4 py-3">
            {{ $waitingCount }} challan(s) are marked paid but have no receipt. Use <strong>Post as receipt</strong>, <strong>Link</strong> or <strong>Settle</strong> on them below.
        </div>
    @endif

    <!-- Generate -->
    @can('fees.configure')
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <form action="{{ route('fees.challans.generate') }}" method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4 text-xs items-end">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 mb-1" for="chAdm">Student admission no</label>
                <input id="chAdm" name="admission_no" required value="{{ old('admission_no') }}" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50 font-mono" placeholder="e.g. YISADM-001">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1" for="chDue">Valid until</label>
                <input id="chDue" type="date" name="due_date" min="{{ now()->toDateString() }}" required value="{{ old('due_date', now()->addDays(10)->toDateString()) }}" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50">
            </div>
            <div class="text-slate-500">Covers all unpaid fees of the student. A fee with an open challan cannot get a second one.</div>
            <div>
                <button type="submit" {{ $bankReady ? '' : 'disabled' }} class="w-full bg-indigo-600 hover:bg-indigo-700 disabled:bg-slate-300 text-white font-bold py-2 px-4 rounded-lg shadow-sm">Generate Challan</button>
            </div>
        </form>
    </div>
    @endcan

    <!-- Table -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200"><h3 class="font-bold text-sm text-slate-800">Challans</h3></div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-100 text-slate-600 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">Challan No</th>
                        <th class="py-3 px-4">Student</th>
                        <th class="py-3 px-4">Class</th>
                        <th class="py-3 px-4">Type</th>
                        <th class="py-3 px-4 text-right">Amount</th>
                        <th class="py-3 px-4">Valid until</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($challans as $ch)
                    <tr class="align-top hover:bg-slate-50 transition">
                        <td class="py-3 px-4 font-mono font-bold text-indigo-700">{{ $ch->challan_no }}</td>
                        <td class="py-3 px-4 font-bold text-slate-800">{{ $ch->student?->first_name }} {{ $ch->student?->last_name }}<div class="text-[10px] font-mono text-slate-500">{{ $ch->student?->admission_no }}</div></td>
                        <td class="py-3 px-4 text-slate-700">{{ $ch->student?->latestEnrollment?->schoolClass?->name ?? '—' }} {{ $ch->student?->latestEnrollment?->section?->name }}</td>
                        <td class="py-3 px-4"><span class="bg-slate-100 text-slate-700 font-semibold px-2 py-0.5 rounded text-[10px]">{{ $ch->challan_type }}</span></td>
                        <td class="py-3 px-4 text-right font-bold text-slate-800">₹{{ number_format($ch->amount, 2) }}</td>
                        <td class="py-3 px-4 font-mono text-slate-600">{{ $ch->due_date?->format('d M Y') }}</td>
                        <td class="py-3 px-4">
                            @php $cls = ['Paid' => 'bg-emerald-100 text-emerald-800', 'Generated' => 'bg-amber-100 text-amber-800', 'Expired' => 'bg-slate-200 text-slate-700', 'Cancelled' => 'bg-red-100 text-red-800'][$ch->status] ?? 'bg-slate-100'; @endphp
                            <span class="{{ $cls }} font-bold px-2 py-0.5 rounded-full text-[10px]">● {{ $ch->status }}</span>
                            @if($ch->cancel_reason)<div class="text-[10px] text-slate-500">{{ $ch->cancel_reason }}</div>@endif
                        </td>
                        <td class="py-3 px-4 min-w-[280px]">
                            <a href="{{ route('fees.challans.print', $ch->id) }}" class="text-indigo-600 font-bold hover:underline mr-2">Print 3-part</a>
                            @if($ch->fee_payment_id)
                                <a href="{{ route('fees.receipt', $ch->fee_payment_id) }}" class="text-emerald-700 font-bold hover:underline">Receipt {{ $ch->receipt?->invoice_no }}</a>
                                @if($ch->receipt?->isVoided())<span class="text-red-600 font-bold"> (reverted)</span>@endif
                            @elseif($ch->reconciled_at)
                                <span class="font-bold text-slate-700">Settled outside the system</span><div class="text-[10px] text-slate-500">{{ $ch->reconciled_note }}</div>
                            @elseif(in_array($ch->status, ['Generated', 'Expired']))
                                @can('fees.configure')
                                <form action="{{ route('fees.challans.paid', $ch->id) }}" method="POST" class="mt-1.5 flex flex-wrap gap-1">@csrf
                                    <input name="bank_reference" placeholder="Bank ref / UTR" class="border border-slate-300 rounded px-1.5 py-1 text-[10px] w-28">
                                    <input type="date" name="paid_date" max="{{ now()->toDateString() }}" class="border border-slate-300 rounded px-1.5 py-1 text-[10px]">
                                    <button class="bg-emerald-700 hover:bg-emerald-800 text-white font-bold px-2 py-1 rounded text-[10px]" title="The bank has confirmed the money. This makes the fee receipt.">Mark paid</button>
                                </form>
                                <form action="{{ route('fees.challans.cancel', $ch->id) }}" method="POST" class="mt-1 flex gap-1">@csrf
                                    <input name="reason" required minlength="3" placeholder="Cancel: why?" class="border border-slate-300 rounded px-1.5 py-1 text-[10px] w-32">
                                    <button class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold px-2 py-1 rounded text-[10px]">Cancel</button>
                                </form>
                                @endcan
                            @elseif($ch->status === 'Paid')
                                <span class="inline-block bg-amber-100 text-amber-800 font-bold px-2 py-0.5 rounded-full text-[10px]">Needs posting</span>
                                @if($ch->post_error)<div class="mt-1 text-[11px] text-red-600">{{ $ch->post_error }}</div>@endif
                                @can('fees.configure')
                                <div class="mt-1.5 flex flex-wrap gap-1.5">
                                    <form action="{{ route('fees.external.post', ['challan', $ch->id]) }}" method="POST">@csrf
                                        <button class="bg-emerald-700 hover:bg-emerald-800 text-white font-bold px-2 py-1 rounded text-[10px]">Post as receipt</button>
                                    </form>
                                    <form action="{{ route('fees.external.credit', ['challan', $ch->id]) }}" method="POST">@csrf
                                        <button class="bg-sky-700 hover:bg-sky-800 text-white font-bold px-2 py-1 rounded text-[10px]">Credit as advance</button>
                                    </form>
                                    <form action="{{ route('fees.external.link', ['challan', $ch->id]) }}" method="POST" class="flex gap-1">@csrf
                                        <input name="invoice_no" required placeholder="Existing receipt no" class="border border-slate-300 rounded px-1.5 py-1 text-[10px] w-28">
                                        <button class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold px-2 py-1 rounded text-[10px]">Link</button>
                                    </form>
                                    <form action="{{ route('fees.external.settle', ['challan', $ch->id]) }}" method="POST" class="flex gap-1">@csrf
                                        <input name="note" required minlength="5" placeholder="Settled outside: why?" class="border border-slate-300 rounded px-1.5 py-1 text-[10px] w-36">
                                        <button class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold px-2 py-1 rounded text-[10px]">Settle</button>
                                    </form>
                                </div>
                                @endcan
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center py-6 text-slate-500">No challans generated yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
