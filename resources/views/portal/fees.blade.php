@extends('layouts.app')

@section('title', 'Fees & Receipts — Student Portal')

@section('content')
<div class="space-y-6">
    @include('portal._header', [
        'title' => 'Fee Ledger, Challans & Receipts',
        'subtitle' => 'Review assigned fee heads, live late fines, challans, online payments, and official receipts.',
        'routeName' => 'portal.fees',
        'user' => $user,
        'students' => $students,
        'selectedStudent' => $selectedStudent,
    ])

    @if(!$selectedStudent)
        <div class="bg-white p-8 rounded-2xl border border-slate-200 text-center text-xs text-slate-500">
            No linked student profile found.
        </div>
    @else
        <!-- Fee KPI Row -->
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 text-xs">
            <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
                <div class="text-[11px] font-bold uppercase text-slate-500">Total Fee Billed</div>
                <div class="text-xl font-black text-slate-900 mt-1">₹{{ number_format((float) ($feeSummary['total_billed'] ?? 0), 2) }}</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
                <div class="text-[11px] font-bold uppercase text-slate-500">Total Paid</div>
                <div class="text-xl font-black text-emerald-600 mt-1">₹{{ number_format((float) ($feeSummary['total_paid'] ?? 0), 2) }}</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
                <div class="text-[11px] font-bold uppercase text-slate-500">Balance Due</div>
                <div class="text-xl font-black {{ ($feeSummary['total_balance'] ?? 0) > 0 ? 'text-rose-600' : 'text-emerald-600' }} mt-1">
                    ₹{{ number_format((float) ($feeSummary['total_balance'] ?? 0), 2) }}
                </div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
                <div class="text-[11px] font-bold uppercase text-slate-500">Live Late Fine</div>
                <div class="text-xl font-black text-amber-600 mt-1">₹{{ number_format((float) ($feeSummary['fine_due'] ?? 0), 2) }}</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
                <div class="text-[11px] font-bold uppercase text-slate-500">Discounts</div>
                <div class="text-xl font-black text-indigo-600 mt-1">₹{{ number_format((float) ($feeSummary['total_discount'] ?? 0), 2) }}</div>
            </div>
        </div>

        @if(($feeSummary['total_balance'] ?? 0) > 0)
            <div class="bg-white rounded-2xl border border-indigo-200/80 shadow-xs p-4 flex flex-wrap items-center justify-between gap-4 text-xs">
                <div>
                    <div class="font-black text-slate-900 text-sm">Pay Outstanding Dues</div>
                    <div class="text-[11px] text-slate-500">Initiate an online payment or download a bank deposit challan.</div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route('portal.fees.pay-online') }}" class="flex items-center gap-2">
                        @csrf
                        <input type="hidden" name="student_id" value="{{ $selectedStudent->id }}">
                        <select name="payment_mode" class="px-2.5 py-2 rounded-xl border border-slate-300 text-xs font-semibold">
                            <option value="UPI">UPI</option>
                            <option value="Card">Debit / Credit Card</option>
                            <option value="NetBanking">NetBanking</option>
                        </select>
                        <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl transition">
                            <i class="fa-solid fa-credit-card mr-1"></i>Pay Online (₹{{ number_format((float) ($feeSummary['total_balance'] ?? 0), 2) }})
                        </button>
                    </form>

                    @if($challanBankReady)
                        <form method="POST" action="{{ route('portal.fees.challan') }}">
                            @csrf
                            <input type="hidden" name="student_id" value="{{ $selectedStudent->id }}">
                            <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl transition">
                                <i class="fa-solid fa-file-invoice-dollar mr-1"></i>Generate Bank Challan
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @endif

        <!-- Fee Allocations Breakdown -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-x-auto">
            <div class="p-4 border-b border-slate-100">
                <h2 class="font-bold text-slate-800 text-sm">Assigned Fee Heads</h2>
            </div>
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-bold text-slate-600">Fee Group / Head</th>
                        <th class="px-4 py-3 text-left font-bold text-slate-600">Due Date</th>
                        <th class="px-4 py-3 text-right font-bold text-slate-600">Payable</th>
                        <th class="px-4 py-3 text-right font-bold text-slate-600">Paid</th>
                        <th class="px-4 py-3 text-right font-bold text-slate-600">Late Fine</th>
                        <th class="px-4 py-3 text-right font-bold text-slate-600">Balance</th>
                        <th class="px-4 py-3 text-center font-bold text-slate-600">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($feeSummary['allocations'] ?? [] as $al)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-800">{{ $al->feeMaster?->feeType?->name ?? 'Fee' }}</div>
                                <div class="text-[10px] text-slate-500">{{ $al->feeMaster?->feeType?->feeGroup?->name ?? '' }}</div>
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                {{ $al->feeMaster?->due_date ? \Carbon\Carbon::parse($al->feeMaster->due_date)->format('d M Y') : '—' }}
                            </td>
                            <td class="px-4 py-3 text-right font-semibold">₹{{ number_format((float) $al->final_amount, 2) }}</td>
                            <td class="px-4 py-3 text-right text-emerald-700 font-semibold">₹{{ number_format((float) $al->paid_amount, 2) }}</td>
                            <td class="px-4 py-3 text-right text-amber-600 font-semibold">₹{{ number_format((float) ($fineMap[$al->id] ?? 0), 2) }}</td>
                            <td class="px-4 py-3 text-right font-black {{ $al->balance > 0 ? 'text-rose-600' : 'text-slate-700' }}">₹{{ number_format($al->balance, 2) }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $al->status === 'paid' ? 'bg-emerald-100 text-emerald-700' : ($al->status === 'partial' ? 'bg-amber-100 text-amber-700' : 'bg-rose-100 text-rose-700') }}">
                                    {{ $al->status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">No fee items allocated yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Bank Challans -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-4 border-b border-slate-100">
                    <h2 class="font-bold text-slate-800 text-sm">Bank Deposit Challans</h2>
                </div>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($challans as $ch)
                        <div class="p-4 flex items-center justify-between gap-3">
                            <div>
                                <div class="font-mono font-bold text-slate-900">{{ $ch->challan_no }}</div>
                                <div class="text-[11px] text-slate-500">
                                    ₹{{ number_format((float) $ch->amount, 2) }} • Due {{ $ch->due_date?->format('d M Y') ?? '—' }} •
                                    <strong>{{ $ch->status }}</strong>
                                </div>
                            </div>
                            <a href="{{ route('portal.fees.challan.print', $ch->id) }}" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-lg">
                                Print Challan
                            </a>
                        </div>
                    @empty
                        <div class="p-8 text-center text-slate-400">No bank challans generated.</div>
                    @endforelse
                </div>
            </div>

            <!-- Online Payment Requests -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-4 border-b border-slate-100">
                    <h2 class="font-bold text-slate-800 text-sm">Online Payment Orders</h2>
                </div>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($onlinePayments as $op)
                        <div class="p-4 flex items-center justify-between gap-3">
                            <div>
                                <div class="font-mono font-bold text-slate-900">{{ $op->order_id }}</div>
                                <div class="text-[11px] text-slate-500">
                                    ₹{{ number_format((float) $op->amount, 2) }} • {{ $op->payment_mode }} • {{ $op->payment_date?->format('d M Y') }}
                                </div>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $op->status === 'Success' ? 'bg-emerald-100 text-emerald-700' : ($op->status === 'Failed' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') }}">
                                {{ $op->status }}
                            </span>
                        </div>
                    @empty
                        <div class="p-8 text-center text-slate-400">No online payment orders yet.</div>
                    @endforelse
                </div>
            </div>
        </div>

        @if($user->isParent() && ($activeDiscounts->isNotEmpty() || $concessionRequests->isNotEmpty()))
            <div class="bg-white rounded-2xl border border-amber-200/80 shadow-xs p-5 space-y-4 text-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-bold text-slate-900 text-sm">Fee Concession / Discount Request</h2>
                        <p class="text-[11px] text-slate-500">Submit an application for eligible school fee concessions (requires Admin / Accountant approval).</p>
                    </div>
                </div>

                @if($user->isParent() && $activeDiscounts->isNotEmpty() && ($feeSummary['total_balance'] ?? 0) > 0)
                    <form method="POST" action="{{ route('portal.parent.concession.store') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end bg-slate-50 p-3.5 rounded-xl">
                        @csrf
                        <input type="hidden" name="student_id" value="{{ $selectedStudent->id }}">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Concession Scheme</label>
                            <select name="fee_discount_id" required class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                                @foreach($activeDiscounts as $disc)
                                    <option value="{{ $disc->id }}">
                                        {{ $disc->name }} ({{ $disc->type === 'percentage' ? $disc->amount . '%' : '₹' . number_format((float) $disc->amount, 2) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block font-bold text-slate-700 mb-1">Reason / Supporting Details</label>
                            <input type="text" name="reason" required minlength="5" maxlength="500" placeholder="e.g. Sibling discount / Merit / Financial hardship" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white">
                        </div>
                        <div>
                            <button type="submit" class="w-full px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white font-bold rounded-xl transition">
                                Request Concession
                            </button>
                        </div>
                    </form>
                @endif

                @if($concessionRequests->isNotEmpty())
                    <div class="divide-y divide-slate-100">
                        @foreach($concessionRequests as $cr)
                            <div class="py-2.5 flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <span class="font-bold text-slate-800">{{ $cr->discount?->name ?? 'Concession' }}</span>
                                    <span class="text-slate-500">• Est. ₹{{ number_format((float) $cr->amount, 2) }}</span>
                                    @if($cr->reason)
                                        <div class="text-[11px] text-slate-500">{{ $cr->reason }}</div>
                                    @endif
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $cr->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($cr->status === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') }}">
                                    {{ $cr->status }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

        <!-- Payment Receipts -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-100">
                <h2 class="font-bold text-slate-800 text-sm">Payment History &amp; Receipts</h2>
            </div>
            <div class="divide-y divide-slate-100 text-xs">
                @forelse($payments as $pay)
                    <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-mono font-black text-slate-900">{{ $pay->invoice_no }}</span>
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[10px]">{{ $pay->payment_method }}</span>
                                @if($pay->isVoided())
                                    <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-700 font-bold text-[10px]">VOID</span>
                                @endif
                            </div>
                            <div class="text-[11px] text-slate-500 mt-0.5">
                                Date: {{ \Carbon\Carbon::parse($pay->payment_date)->format('d M Y') }} •
                                Amount: <strong class="text-slate-800">₹{{ number_format((float) $pay->amount_paid, 2) }}</strong>
                            </div>
                        </div>
                        <a href="{{ route('portal.fees.receipt', $pay->id) }}" class="px-3.5 py-1.5 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded-lg text-xs inline-flex items-center space-x-1.5 self-start sm:self-auto">
                            <i class="fa-solid fa-receipt"></i>
                            <span>View Receipt</span>
                        </a>
                    </div>
                @empty
                    <div class="p-8 text-center text-slate-400">No fee payments recorded yet.</div>
                @endforelse
            </div>
        </div>
    @endif
</div>
@endsection
