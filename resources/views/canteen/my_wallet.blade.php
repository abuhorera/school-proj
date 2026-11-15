@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/canteen.css') }}">

<div class="content-wrapper p-4">
    <div class="container-fluid">
        @include('canteen._header', ['title' => 'My Campus Wallet', 'subtitle' => 'Student & Staff digital cashless ID card, meal preferences, and spend ledger'])

        @if($wallet)
            <div class="row my-4">
                <!-- Left: Digital Campus Card -->
                <div class="col-lg-5 mb-4">
                    <!-- Virtual Card -->
                    <div class="rounded-2xl p-4 text-white shadow-lg relative overflow-hidden" style="background: linear-gradient(135deg, #0b1a3d 0%, #1e3a8a 100%);">
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <div class="text-[10px] tracking-widest uppercase font-semibold text-amber-400">Cashless Campus Card</div>
                                <div class="text-base font-extrabold tracking-wide">MultiSchool ERP</div>
                            </div>
                            <i class="fas fa-wifi text-xl text-amber-400 rotate-90"></i>
                        </div>

                        <div class="flex items-center gap-3 my-4">
                            <img src="{{ $wallet->holder_photo ?? 'https://ui-avatars.com/api/?name=' . urlencode($wallet->holder_name) }}" class="w-16 h-16 rounded-xl border-2 border-amber-400/50 bg-white">
                            <div>
                                <div class="text-lg font-bold text-white">{{ $wallet->holder_name }}</div>
                                <div class="text-xs text-blue-200">{{ $wallet->holder_subtitle }}</div>
                                <div class="font-mono text-xs text-amber-300 mt-1">{{ $wallet->wallet_number }}</div>
                            </div>
                        </div>

                        <div class="border-t border-blue-800/80 pt-3 flex justify-between items-end">
                            <div>
                                <div class="text-[10px] uppercase tracking-wider text-blue-300">Wallet Balance</div>
                                <div class="text-2xl font-extrabold text-white">₹{{ number_format($wallet->balance, 2) }}</div>
                            </div>
                            <div class="text-right">
                                <div class="text-[10px] uppercase tracking-wider text-blue-300">Card Status</div>
                                <span class="badge bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 px-2 py-0.5 rounded text-[10px] uppercase font-bold">
                                    {{ $wallet->status }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Daily Limit Progress -->
                    <div class="card shadow-sm border-0 rounded-xl p-4 mt-4">
                        <h6 class="font-bold text-slate-800 mb-3 flex items-center justify-between">
                            <span><i class="fas fa-stopwatch text-indigo-600 mr-2"></i> Daily Spend Limit</span>
                            <span class="text-xs font-bold text-slate-700">₹{{ number_format($wallet->effective_daily_limit ?? 200, 2) }} Max</span>
                        </h6>
                        <div class="w-full bg-slate-100 rounded-full h-3 mb-2">
                            <div class="bg-emerald-500 h-3 rounded-full" style="width: 25%"></div>
                        </div>
                        <div class="flex justify-between text-xs text-slate-500">
                            <span>Spent today: ₹0.00</span>
                            <span class="font-bold text-emerald-600">₹{{ number_format($wallet->effective_daily_limit ?? 200, 2) }} remaining</span>
                        </div>
                    </div>
                </div>

                <!-- Right: Recent Purchases -->
                <div class="col-lg-7 mb-4">
                    <div class="card shadow-sm border-0 rounded-xl overflow-hidden">
                        <div class="card-header bg-white py-3 border-b flex items-center justify-between">
                            <h6 class="font-bold text-slate-800 mb-0">Recent Meals & Purchases</h6>
                            <a href="{{ route('canteen.transactions') }}" class="text-xs text-indigo-600 font-semibold">View Full History &rarr;</a>
                        </div>
                        <div class="divide-y divide-slate-100">
                            @forelse($wallet->transactions as $tx)
                                <div class="p-3 flex items-center justify-between text-sm">
                                    <div>
                                        <div class="font-semibold text-slate-800">{{ $tx->description }}</div>
                                        <div class="text-xs text-slate-400">{{ $tx->created_at->format('d M Y, h:i A') }}</div>
                                    </div>
                                    <div class="text-right">
                                        <div class="font-bold {{ $tx->type === 'purchase' ? 'text-rose-600' : 'text-emerald-600' }}">
                                            {{ $tx->type === 'purchase' ? '-' : '+' }}₹{{ number_format(abs($tx->amount), 2) }}
                                        </div>
                                        <div class="text-[11px] text-slate-400 font-mono">Bal: ₹{{ number_format($tx->balance_after, 2) }}</div>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-5 text-slate-500 text-sm">
                                    <i class="fas fa-receipt text-slate-300 text-3xl mb-2 block"></i>
                                    No purchase transactions recorded yet.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div class="card shadow-sm border-0 rounded-xl p-5 text-center my-4">
                <i class="fas fa-wallet text-slate-300 text-4xl mb-3"></i>
                <h5 class="font-bold text-slate-800">No Campus Wallet Linked</h5>
                <p class="text-xs text-slate-500 max-w-sm mx-auto mb-3">
                    Your account does not have an active campus wallet assigned. Please visit the admin desk or canteen manager to get your RFID cashless card.
                </p>
                <div>
                    <a href="{{ route('canteen.wallets') }}" class="btn btn-primary btn-sm">Browse Wallets Directory</a>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

