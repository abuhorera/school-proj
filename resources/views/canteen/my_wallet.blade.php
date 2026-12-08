@extends('layouts.app')

@section('title', 'My Campus Wallet - Canteen')

@section('content')
<link rel="stylesheet" href="{{ asset('css/canteen.css') }}">

<div class="px-4 py-3 space-y-6">
    @include('canteen._header', [
        'title' => 'My Campus Wallet',
        'subtitle' => 'Digital cashless ID card, live daily spend cap, card controls, and meal ledger'
    ])

    @if(isset($walletOptions) && $walletOptions->count() > 1 && $wallet)
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 text-xs font-semibold text-slate-600">
                <span class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-id-card-clip"></i>
                </span>
                <div>
                    <div class="font-bold text-slate-800">Viewing Campus Wallet</div>
                    <div class="text-[11px] text-slate-400">Switch between linked or active campus RFID cards</div>
                </div>
            </div>
            <form method="GET" action="{{ route('canteen.myWallet') }}" class="flex items-center gap-2">
                <select name="wallet_id" onchange="this.form.submit()"
                        class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold text-slate-700 focus:border-indigo-500 focus:bg-white focus:outline-none">
                    @foreach($walletOptions as $opt)
                        <option value="{{ $opt->id }}" {{ (int) $opt->id === (int) $wallet->id ? 'selected' : '' }}>
                            {{ $opt->holder_name }} ({{ $opt->wallet_number }}) · ₹{{ number_format($opt->balance, 2) }}
                        </option>
                    @endforeach
                </select>
                <a href="{{ route('canteen.wallets.show', $wallet->id) }}"
                   class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 transition inline-flex items-center gap-1.5 shrink-0">
                    <i class="fa-solid fa-sliders text-indigo-600"></i> Manage
                </a>
            </form>
        </div>
    @endif

    @if($wallet)
        @php
            $statusMeta = match($wallet->status) {
                'active' => ['label' => 'Active', 'cls' => 'bg-emerald-500/20 text-emerald-200 border-emerald-400/40', 'dot' => 'bg-emerald-400'],
                'frozen' => ['label' => 'Frozen', 'cls' => 'bg-rose-500/25 text-rose-200 border-rose-400/40', 'dot' => 'bg-rose-400'],
                'holder_left' => ['label' => 'Holder Left', 'cls' => 'bg-amber-500/25 text-amber-200 border-amber-400/40', 'dot' => 'bg-amber-400'],
                default => ['label' => ucfirst(str_replace('_', ' ', (string) $wallet->status)), 'cls' => 'bg-slate-500/25 text-slate-200 border-slate-400/40', 'dot' => 'bg-slate-400'],
            };

            $limitPctVal = (int) ($limitPct ?? 0);
            $barColor = $limitPctVal >= 90 ? 'bg-rose-500' : ($limitPctVal >= 70 ? 'bg-amber-500' : 'bg-emerald-500');
            $pinLabel = match($wallet->pin_mode) {
                'always' => 'Always Required',
                'above_amount' => 'Above ₹' . number_format((float) ($wallet->pin_above_amount ?? 0), 0),
                default => 'No PIN (Tap & Go)',
            };
            $avatarUrl = $wallet->holder_photo ?? ('https://ui-avatars.com/api/?background=eef2ff&color=312e81&bold=true&name=' . urlencode($wallet->holder_name));
        @endphp

        @if($wallet->status !== 'active')
            <div class="rounded-2xl border px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ $wallet->status === 'frozen' ? 'bg-rose-50 border-rose-200 text-rose-900' : 'bg-amber-50 border-amber-200 text-amber-900' }}">
                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 {{ $wallet->status === 'frozen' ? 'bg-rose-100 text-rose-600' : 'bg-amber-100 text-amber-700' }}">
                        <i class="fa-solid {{ $wallet->status === 'frozen' ? 'fa-snowflake' : 'fa-triangle-exclamation' }}"></i>
                    </div>
                    <div>
                        <div class="text-sm font-black">
                            Wallet is currently {{ strtoupper(str_replace('_', ' ', (string) $wallet->status)) }}
                        </div>
                        <div class="text-xs opacity-85 mt-0.5">
                            {{ $wallet->frozen_reason ? 'Reason: ' . $wallet->frozen_reason : 'Counter purchases are paused until the wallet is reactivated from the canteen office.' }}
                        </div>
                    </div>
                </div>
                <a href="{{ route('canteen.wallets.show', $wallet->id) }}"
                   class="px-4 py-2 rounded-xl bg-white border border-current/20 text-xs font-bold shadow-xs hover:bg-slate-50 transition shrink-0 text-center">
                    Review Controls &rarr;
                </a>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left 5 Columns: Digital Campus ID Card, Daily Cap & Quick Stats -->
            <div class="lg:col-span-5 space-y-5">
                <!-- Virtual Cashless RFID Card -->
                <div class="rounded-2xl p-6 text-white shadow-xl relative overflow-hidden"
                     style="background: linear-gradient(135deg, #0b1a3d 0%, #1e3a8a 60%, #312e81 100%);">
                    <div class="absolute -right-10 -top-10 w-40 h-40 rounded-full bg-white/5 pointer-events-none"></div>
                    <div class="absolute -left-8 -bottom-12 w-36 h-36 rounded-full bg-amber-400/10 pointer-events-none"></div>

                    <div class="relative flex justify-between items-start mb-5">
                        <div>
                            <div class="text-[10px] tracking-widest uppercase font-bold text-amber-300">Cashless Campus Card</div>
                            <div class="text-base font-black tracking-wide text-white mt-0.5">MultiSchool ERP</div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider border inline-flex items-center gap-1.5 {{ $statusMeta['cls'] }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $statusMeta['dot'] }}"></span>
                                {{ $statusMeta['label'] }}
                            </span>
                            <i class="fa-solid fa-wifi text-lg text-amber-400 rotate-90 ml-1"></i>
                        </div>
                    </div>

                    <div class="relative flex items-center gap-4 my-5">
                        <img src="{{ $avatarUrl }}"
                             alt="{{ $wallet->holder_name }}"
                             class="w-16 h-16 rounded-2xl object-cover border-2 border-amber-400/60 bg-indigo-50 shadow-md shrink-0">
                        <div class="min-w-0">
                            <div class="text-lg font-black text-white truncate">{{ $wallet->holder_name }}</div>
                            <div class="text-xs text-blue-200 truncate mt-0.5">{{ $wallet->holder_subtitle }}</div>
                            <div class="flex flex-wrap items-center gap-2 mt-2">
                                <span class="font-mono text-[11px] px-2 py-0.5 rounded-lg bg-white/10 text-amber-300 border border-white/10">
                                    {{ $wallet->wallet_number }}
                                </span>
                                @if($wallet->card_uid)
                                    <span class="font-mono text-[11px] px-2 py-0.5 rounded-lg bg-white/10 text-blue-100 border border-white/10">
                                        RFID: {{ $wallet->card_uid }}
                                    </span>
                                @else
                                    <span class="text-[11px] px-2 py-0.5 rounded-lg bg-white/5 text-blue-300 border border-white/10">
                                        No RFID paired
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="relative border-t border-white/15 pt-4 flex items-end justify-between gap-4">
                        <div>
                            <div class="text-[10px] uppercase tracking-wider text-blue-200 font-semibold">Available Balance</div>
                            <div class="text-3xl font-black text-white tracking-tight mt-0.5">
                                &#8377;{{ number_format($wallet->balance, 2) }}
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-[10px] uppercase tracking-wider text-blue-200 font-semibold">Last Used</div>
                            <div class="text-xs font-semibold text-blue-100 mt-0.5">
                                {{ $wallet->last_used_at ? $wallet->last_used_at->diffForHumans() : 'Not used yet' }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Live Daily Spend Limit Progress -->
                <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-sm">
                                <i class="fa-solid fa-stopwatch"></i>
                            </span>
                            <div>
                                <h2 class="text-sm font-black text-slate-800">Daily Spend Limit</h2>
                                <p class="text-[11px] text-slate-400">Live today's canteen spend vs allowance</p>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-extrabold {{ $dailyLimit !== null ? 'bg-slate-100 text-slate-800' : 'bg-indigo-50 text-indigo-700' }}">
                            {{ $dailyLimit !== null ? '₹' . number_format($dailyLimit, 2) . ' Max' : 'Unlimited' }}
                        </span>
                    </div>

                    @if($dailyLimit !== null)
                        <div>
                            <div class="w-full bg-slate-100 rounded-full h-3 overflow-hidden">
                                <div class="{{ $barColor }} h-3 rounded-full transition-all duration-300" style="width: {{ $limitPctVal }}%"></div>
                            </div>
                            <div class="flex items-center justify-between text-xs mt-2">
                                <span class="text-slate-500 font-medium">
                                    Spent today: <strong class="text-slate-800">&#8377;{{ number_format($spentToday ?? 0, 2) }}</strong> ({{ $limitPctVal }}%)
                                </span>
                                <span class="font-bold {{ ($remainingToday ?? 0) > 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                    &#8377;{{ number_format($remainingToday ?? 0, 2) }} remaining
                                </span>
                            </div>
                        </div>
                    @else
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 text-xs text-slate-600 flex items-center justify-between">
                            <span>Spent today (no daily cap set):</span>
                            <strong class="text-slate-900">&#8377;{{ number_format($spentToday ?? 0, 2) }}</strong>
                        </div>
                    @endif

                    <div class="grid grid-cols-2 gap-3 pt-2 border-t border-slate-100">
                        <div class="rounded-xl bg-slate-50 border border-slate-100 px-3.5 py-2.5">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Max Per Bill</div>
                            <div class="text-xs font-black text-slate-800 mt-0.5">
                                {{ $wallet->parent_txn_limit !== null ? '₹' . number_format((float) $wallet->parent_txn_limit, 2) : 'No cap' }}
                            </div>
                        </div>
                        <div class="rounded-xl bg-slate-50 border border-slate-100 px-3.5 py-2.5">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Counter PIN</div>
                            <div class="text-xs font-black text-slate-800 mt-0.5">{{ $pinLabel }}</div>
                        </div>
                    </div>
                </div>

                <!-- Summary Metrics & Allergy Shield -->
                <div class="grid grid-cols-2 gap-4">
                    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-4">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Spent This Month</div>
                        <div class="text-xl font-black text-slate-900 mt-1">&#8377;{{ number_format($monthSpent ?? 0, 2) }}</div>
                        <div class="text-[11px] text-slate-400 mt-1">{{ now()->format('F Y') }}</div>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-4">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Top-ups</div>
                        <div class="text-xl font-black text-emerald-600 mt-1">&#8377;{{ number_format($totalTopups ?? 0, 2) }}</div>
                        <div class="text-[11px] text-slate-400 mt-1">Credited to wallet</div>
                    </div>
                </div>

                @if(!empty($allergies))
                    <div class="rounded-2xl bg-amber-50 border border-amber-200 px-4 py-3.5 flex items-start gap-3">
                        <span class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 text-sm">
                            <i class="fa-solid fa-shield-heart"></i>
                        </span>
                        <div class="text-xs text-amber-900">
                            <div class="font-black">POS Dietary / Allergy Shield Active</div>
                            <div class="mt-0.5 text-amber-800">Flagged items will warn cashiers at checkout: <strong>{{ $allergies }}</strong></div>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Right 7 Columns: Recent Meals & Wallet Ledger -->
            <div class="lg:col-span-7">
                <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                    <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-sm">
                                <i class="fa-solid fa-receipt"></i>
                            </span>
                            <div>
                                <h2 class="text-sm font-black text-slate-800">Recent Meals &amp; Ledger</h2>
                                <p class="text-[11px] text-slate-400">Latest {{ $wallet->transactions->count() }} wallet movements</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('canteen.wallets.show', $wallet->id) }}"
                               class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 transition">
                                Full Controls
                            </a>
                            <a href="{{ route('canteen.transactions') }}"
                               class="px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-xs font-bold text-indigo-700 transition">
                                Full History &rarr;
                            </a>
                        </div>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @forelse($wallet->transactions as $tx)
                            @php
                                $isDebit = $tx->direction === 'debit' || $tx->type === 'purchase';
                                $iconMeta = match($tx->type) {
                                    'topup' => ['icon' => 'fa-arrow-up', 'bg' => 'bg-emerald-50 text-emerald-600'],
                                    'refund' => ['icon' => 'fa-rotate-left', 'bg' => 'bg-blue-50 text-blue-600'],
                                    'purchase' => ['icon' => 'fa-utensils', 'bg' => 'bg-rose-50 text-rose-600'],
                                    default => ['icon' => 'fa-sliders', 'bg' => 'bg-slate-100 text-slate-600'],
                                };
                            @endphp
                            <div class="px-6 py-4 flex items-center justify-between gap-4 hover:bg-slate-50/60 transition">
                                <div class="flex items-center gap-3.5 min-w-0">
                                    <div class="w-10 h-10 rounded-xl {{ $iconMeta['bg'] }} flex items-center justify-center shrink-0 text-sm">
                                        <i class="fa-solid {{ $iconMeta['icon'] }}"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-800 text-sm truncate">
                                            {{ $tx->description ?: ucfirst((string) $tx->type) }}
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2 mt-1 text-[11px] text-slate-400">
                                            <span>{{ $tx->created_at ? $tx->created_at->format('d M Y, h:i A') : '' }}</span>
                                            @if($tx->method)
                                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-semibold uppercase text-[10px]">
                                                    {{ $tx->method }}
                                                </span>
                                            @endif
                                            @if($tx->reference_no || $tx->txn_no)
                                                <span class="font-mono text-[10px] text-slate-400">
                                                    {{ $tx->reference_no ?? $tx->txn_no }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="text-right shrink-0">
                                    <div class="text-sm font-black {{ $isDebit ? 'text-rose-600' : 'text-emerald-600' }}">
                                        {{ $isDebit ? '-' : '+' }}&#8377;{{ number_format(abs((float) $tx->amount), 2) }}
                                    </div>
                                    <div class="text-[11px] text-slate-400 font-mono mt-0.5">
                                        Bal: &#8377;{{ number_format((float) $tx->balance_after, 2) }}
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="px-6 py-14 text-center">
                                <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3 text-xl">
                                    <i class="fa-solid fa-receipt"></i>
                                </div>
                                <div class="text-sm font-black text-slate-800">No wallet transactions yet</div>
                                <p class="text-xs text-slate-500 max-w-xs mx-auto mt-1">
                                    Once you top up or tap your RFID card at any canteen counter, every meal and credit will appear here in real time.
                                </p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-12 text-center">
            <div class="w-16 h-16 rounded-2xl bg-indigo-50 text-indigo-500 flex items-center justify-center mx-auto mb-4 text-2xl">
                <i class="fa-solid fa-wallet"></i>
            </div>
            <h2 class="text-lg font-black text-slate-800">No Campus Wallet Linked</h2>
            <p class="text-xs text-slate-500 max-w-md mx-auto mt-1.5 leading-relaxed">
                Your account does not have an active campus wallet assigned yet. Please visit the school office or canteen manager to open a wallet and pair an RFID cashless card.
            </p>
            <div class="mt-5">
                <a href="{{ route('canteen.wallets') }}"
                   class="px-5 py-2.5 rounded-xl font-bold text-xs text-white transition inline-flex items-center gap-2 hover:brightness-110"
                   style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%); box-shadow: 0 4px 12px -2px rgba(79, 70, 229, 0.35);">
                    <i class="fa-solid fa-wallet"></i>
                    <span>Browse Wallets Directory</span>
                </a>
            </div>
        </div>
    @endif
</div>
@endsection
