@extends('layouts.app')

@section('title', 'Wallet Leavers - Canteen')

@section('content')
<link rel="stylesheet" href="{{ asset('css/canteen.css') }}">

<div class="px-4 py-3 space-y-6">
    @include('canteen._header', ['title' => 'Wallet Leavers', 'subtitle' => 'Students or staff who left school but still have positive balances in their campus wallet'])

    @if($errors->any())
    <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs">
        <div class="font-bold flex items-center space-x-1.5 mb-1">
            <i class="fa-solid fa-circle-exclamation text-rose-600"></i>
            <span>Please fix the following:</span>
        </div>
        <ul class="list-disc pl-5 space-y-0.5">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Leavers with wallet money</div>
                <div class="text-2xl font-black mt-1 {{ $stats['leavers_count'] > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                    {{ $stats['leavers_count'] }}
                </div>
                <div class="text-[11px] text-slate-500 mt-1.5">Unsettled balances</div>
            </div>
            <div class="w-11 h-11 rounded-xl {{ $stats['leavers_count'] > 0 ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-600' }} flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-user-minus"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total unclaimed balance</div>
                <div class="text-2xl font-black text-amber-600 mt-1">&#8377;{{ number_format($stats['total_unclaimed'], 2) }}</div>
                <div class="text-[11px] text-slate-500 mt-1.5">Owed to departed families</div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-indian-rupee-sign"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs flex items-center justify-between gap-3 sm:col-span-2 lg:col-span-1">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Exit Sync</div>
                <div class="text-xs font-bold text-slate-700 mt-1">Detect withdrawn / passed-out students</div>
                <div class="text-[11px] text-slate-400 mt-0.5">Flags active wallets cleanly</div>
            </div>
            <form method="POST" action="{{ route('canteen.leavers.check') }}" class="shrink-0">
                @csrf
                <button type="submit"
                        class="px-4 py-2.5 rounded-xl font-bold text-xs text-white transition flex items-center space-x-1.5 hover:brightness-110 cursor-pointer"
                        style="background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%); box-shadow: 0 4px 12px -2px rgba(37, 99, 235, 0.35);">
                    <i class="fa-solid fa-arrows-rotate text-[11px]"></i>
                    <span>Scan Leavers</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Unclaimed Wallets Table -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-black text-slate-800 flex items-center space-x-2">
                    <i class="fa-solid fa-scale-unbalanced text-amber-600"></i>
                    <span>Unclaimed Wallets</span>
                </h2>
                <p class="text-[11px] text-slate-500 mt-0.5">School leavers must be paid back in cash, transferred to an enrolled sibling, or forfeited.</p>
            </div>
            <span class="px-2.5 py-0.5 rounded-full bg-white border border-slate-200 text-slate-600 font-bold text-[11px]">{{ $leavers->count() }} accounts</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] border-b border-slate-100">
                    <tr>
                        <th class="py-3 px-4">Wallet</th>
                        <th class="py-3 px-4">Student / Member</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Balance</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($leavers as $lv)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <a href="{{ route('canteen.wallets.show', $lv->id) }}" class="font-mono font-bold text-indigo-600 hover:text-indigo-800 hover:underline">
                                    {{ $lv->wallet_number }}
                                </a>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-900">{{ $lv->holder_name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $lv->holder_subtitle }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                    Holder Left School
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono font-black text-rose-600 whitespace-nowrap">
                                &#8377;{{ number_format($lv->balance, 2) }}
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <!-- Pay Back Cash -->
                                    <form method="POST" action="{{ route('canteen.leavers.payBack', $lv->id) }}" class="inline"
                                          onsubmit="return confirm({{ json_encode('Pay back ₹' . number_format($lv->balance, 2) . ' in cash to ' . $lv->holder_name . '?') }});">
                                        @csrf
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-bold text-[11px] transition inline-flex items-center space-x-1 cursor-pointer"
                                                title="Pay back cash">
                                            <i class="fa-solid fa-money-bill-wave text-[10px]"></i>
                                            <span>Pay Back</span>
                                        </button>
                                    </form>

                                    @if(isset($activeWallets) && $activeWallets->isNotEmpty())
                                        <button type="button"
                                                onclick="openTransferModal({{ json_encode(route('canteen.leavers.transfer', $lv->id)) }}, {{ json_encode($lv->holder_name) }}, {{ json_encode(number_format($lv->balance, 2)) }})"
                                                class="px-3 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 font-bold text-[11px] transition inline-flex items-center space-x-1 cursor-pointer"
                                                title="Transfer balance to another active wallet">
                                            <i class="fa-solid fa-right-left text-[10px]"></i>
                                            <span>Transfer</span>
                                        </button>
                                    @endif

                                    <!-- Forfeit to school fund -->
                                    <form method="POST" action="{{ route('canteen.leavers.forfeit', $lv->id) }}" class="inline"
                                          onsubmit="return confirm({{ json_encode('Forfeit remaining ₹' . number_format($lv->balance, 2) . ' to School Fund?') }});">
                                        @csrf
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 font-bold text-[11px] transition inline-flex items-center space-x-1 cursor-pointer"
                                                title="Forfeit to School Fund">
                                            <i class="fa-solid fa-box-archive text-[10px]"></i>
                                            <span>Forfeit</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-slate-400">
                                <i class="fa-solid fa-circle-check text-emerald-500 text-3xl mb-2 block"></i>
                                <p class="text-xs font-medium text-slate-600">No departed students have pending wallet balances. All clear!</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Tailwind Modal: Transfer Balance -->
<div id="transferModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target===this) closeTransferModal()">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
        <div class="px-5 py-4 bg-slate-900 text-white flex items-center justify-between">
            <h3 class="text-sm font-black flex items-center space-x-2">
                <i class="fa-solid fa-right-left text-indigo-400"></i>
                <span>Transfer Unclaimed Balance</span>
            </h3>
            <button type="button" onclick="closeTransferModal()" class="text-slate-400 hover:text-white cursor-pointer" aria-label="Close">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>

        <form id="transferForm" method="POST" action="" class="p-5 space-y-4 text-xs">
            @csrf
            <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900">
                Transferring <strong id="trAmt">&#8377;0.00</strong> from <strong id="trName">Leaver</strong> and closing their old wallet.
            </div>

            <div class="space-y-1.5">
                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Receiving Active Wallet (Sibling / Student)</label>
                <select name="target_wallet_id" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-400 outline-none text-slate-800">
                    <option value="">-- Select target wallet --</option>
                    @foreach($activeWallets ?? [] as $aw)
                        <option value="{{ $aw->id }}">{{ $aw->wallet_no }} &mdash; {{ $aw->holder_name }} (&#8377;{{ number_format($aw->balance, 2) }})</option>
                    @endforeach
                </select>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end space-x-2">
                <button type="button" onclick="closeTransferModal()" class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 font-bold cursor-pointer">
                    Cancel
                </button>
                <button type="submit"
                        class="px-4 py-2 rounded-xl font-bold text-white transition flex items-center space-x-1.5 hover:brightness-110 cursor-pointer"
                        style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%);">
                    <i class="fa-solid fa-check text-[11px]"></i>
                    <span>Confirm Transfer</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openTransferModal(actionUrl, name, amt) {
    document.getElementById('transferForm').action = actionUrl;
    document.getElementById('trName').innerText = name;
    document.getElementById('trAmt').innerText = '₹' + amt;
    var el = document.getElementById('transferModal');
    el.classList.remove('hidden');
    el.classList.add('flex');
}

function closeTransferModal() {
    var el = document.getElementById('transferModal');
    if (!el) return;
    el.classList.add('hidden');
    el.classList.remove('flex');
}

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeTransferModal();
});
</script>
@endsection
