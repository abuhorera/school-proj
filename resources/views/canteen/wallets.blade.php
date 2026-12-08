@extends('layouts.app')

@section('title', 'Campus Wallets - Canteen')

@section('content')
<link rel="stylesheet" href="{{ asset('css/canteen.css') }}">

<div class="px-4 py-3 space-y-6">
    @include('canteen._header', ['title' => 'Campus Wallets', 'subtitle' => 'Smart cashless wallets for students and staff members'])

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

    <!-- 4 KPI Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total wallets</div>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ $stats['total_wallets'] }}</div>
                <div class="text-[11px] text-slate-500 mt-1.5">Students &amp; staff</div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-wallet"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Held in wallets</div>
                <div class="text-2xl font-black text-indigo-700 mt-1">&#8377;{{ number_format($stats['total_balance'], 2) }}</div>
                <div class="text-[11px] text-slate-500 mt-1.5">Campus liability balance</div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-indian-rupee-sign"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Active wallets</div>
                <div class="text-2xl font-black text-emerald-600 mt-1">{{ $stats['active_wallets'] }}</div>
                <div class="text-[11px] text-emerald-700 font-semibold mt-1.5">Ready to tap &amp; spend</div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-circle-check"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Frozen wallets</div>
                <div class="text-2xl font-black mt-1 {{ $stats['frozen_wallets'] > 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ $stats['frozen_wallets'] }}</div>
                <div class="text-[11px] text-slate-500 mt-1.5">Temporarily locked</div>
            </div>
            <div class="w-11 h-11 rounded-xl {{ $stats['frozen_wallets'] > 0 ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-600' }} flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-lock"></i>
            </div>
        </div>
    </div>

    <!-- Filter & Action Toolbar -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5">
        <form method="GET" action="{{ route('canteen.wallets') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end text-xs">
            <div class="md:col-span-4 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Search</label>
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass text-slate-400 text-[11px] pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search by name, wallet # or RFID..."
                           class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition">
                </div>
            </div>

            <div class="md:col-span-2 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Role</label>
                <select name="role" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 outline-none transition">
                    <option value="">All Roles</option>
                    <option value="student" {{ request('role') == 'student' ? 'selected' : '' }}>Students</option>
                    <option value="staff" {{ request('role') == 'staff' ? 'selected' : '' }}>Staff</option>
                </select>
            </div>

            <div class="md:col-span-2 space-y-1">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Status</label>
                <select name="status" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 outline-none transition">
                    <option value="">All Statuses</option>
                    <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                    <option value="frozen" {{ request('status') == 'frozen' ? 'selected' : '' }}>Frozen</option>
                    <option value="holder_left" {{ request('status') == 'holder_left' ? 'selected' : '' }}>Holder Left</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <button type="submit"
                        class="w-full py-2.5 px-4 rounded-xl font-bold text-white transition flex items-center justify-center space-x-1.5 hover:brightness-110 cursor-pointer"
                        style="background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%);">
                    <i class="fa-solid fa-filter text-[11px]"></i>
                    <span>Filter</span>
                </button>
            </div>

            <div class="md:col-span-2">
                <button type="button" onclick="openWalletModal()"
                        class="w-full py-2.5 px-4 rounded-xl font-bold text-white transition flex items-center justify-center space-x-1.5 hover:brightness-110 cursor-pointer"
                        style="background: linear-gradient(135deg, #059669 0%, #10b981 100%); box-shadow: 0 4px 12px -2px rgba(16, 185, 129, 0.35);">
                    <i class="fa-solid fa-circle-plus text-[11px]"></i>
                    <span>Open Wallet</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Wallets Table -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center space-x-2">
                <i class="fa-solid fa-address-card text-indigo-600 text-sm"></i>
                <h2 class="text-sm font-black text-slate-800">Campus Wallet Directory</h2>
            </div>
            <span class="px-2.5 py-0.5 rounded-full bg-white border border-slate-200 text-slate-600 font-bold text-[11px]">{{ $wallets->total() }} wallets</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] border-b border-slate-100">
                    <tr>
                        <th class="py-3 px-4">Wallet #</th>
                        <th class="py-3 px-4">Holder</th>
                        <th class="py-3 px-4">Role</th>
                        <th class="py-3 px-4">RFID / Card</th>
                        <th class="py-3 px-4">Daily Limit</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Balance</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($wallets as $w)
                        @php
                            $parts = preg_split('/\s+/', trim((string) $w->holder_name));
                            $initials = collect($parts)->filter()->take(2)->map(fn ($p) => strtoupper(substr($p, 0, 1)))->implode('') ?: '?';
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <a href="{{ route('canteen.wallets.show', $w->id) }}" class="font-mono font-bold text-indigo-600 hover:text-indigo-800 hover:underline">
                                    {{ $w->wallet_number }}
                                </a>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2.5">
                                    @if($w->holder_photo)
                                        <img src="{{ $w->holder_photo }}" alt="" class="w-8 h-8 rounded-full object-cover border border-slate-200 shrink-0">
                                    @else
                                        <span class="w-8 h-8 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 flex items-center justify-center text-[11px] font-black shrink-0">{{ $initials }}</span>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-900 text-xs sm:text-sm truncate">{{ $w->holder_name }}</div>
                                        <div class="text-[11px] text-slate-500 truncate">{{ $w->holder_subtitle }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $w->holder_type === 'staff' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800' }}">
                                    {{ ucfirst($w->holder_type) }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="font-mono text-[11px] bg-slate-100 text-slate-700 px-2 py-0.5 rounded border border-slate-200 inline-flex items-center space-x-1">
                                    <i class="fa-solid fa-id-badge text-slate-400 text-[10px]"></i>
                                    <span>{{ $w->card_uid ?? 'Unassigned' }}</span>
                                </span>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($w->effective_daily_limit !== null)
                                    <span class="font-semibold text-slate-700">&#8377;{{ number_format($w->effective_daily_limit, 2) }} / day</span>
                                @else
                                    <span class="text-slate-400">No limit</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                @if($w->status === 'active')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Active</span>
                                @elseif($w->status === 'frozen')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800" title="{{ $w->frozen_reason }}">Frozen</span>
                                @elseif($w->status === 'holder_left')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Holder Left</span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">{{ ucfirst($w->status) }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono font-black text-slate-900 whitespace-nowrap">
                                &#8377;{{ number_format($w->balance, 2) }}
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('canteen.wallets.show', $w->id) }}"
                                       class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 font-bold text-[11px] transition inline-flex items-center space-x-1" title="View details">
                                        <i class="fa-solid fa-eye text-[10px]"></i>
                                        <span>View</span>
                                    </a>
                                    <form method="POST" action="{{ route('canteen.wallets.freeze', $w->id) }}" class="inline" onsubmit="return confirm('Change freeze status for this wallet?');">
                                        @csrf
                                        <button type="submit"
                                                class="p-1.5 rounded-lg transition cursor-pointer {{ $w->status === 'frozen' ? 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200' : 'bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200' }}"
                                                title="{{ $w->status === 'frozen' ? 'Unfreeze' : 'Freeze' }}">
                                            <i class="fa-solid fa-{{ $w->status === 'frozen' ? 'unlock' : 'lock' }} text-[11px]"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-slate-400">
                                <i class="fa-solid fa-wallet text-3xl mb-2 block text-slate-300"></i>
                                <p class="text-xs font-medium">No campus wallets found matching your filter criteria.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($wallets->hasPages())
            <div class="px-5 py-3 bg-slate-50/60 border-t border-slate-100">
                {{ $wallets->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Tailwind Modal: Open New Wallet -->
<div id="ctOpen" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target===this) closeWalletModal()">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
        <div class="px-5 py-4 bg-slate-900 text-white flex items-center justify-between">
            <h3 class="text-sm font-black flex items-center space-x-2">
                <i class="fa-solid fa-wallet text-emerald-400"></i>
                <span>Open Campus Wallet</span>
            </h3>
            <button type="button" onclick="closeWalletModal()" class="text-slate-400 hover:text-white cursor-pointer" aria-label="Close">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('canteen.wallets.open') }}" id="ctOpenForm" class="p-5 space-y-4 text-xs">
            @csrf

            <div class="space-y-1.5">
                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Account Type</label>
                <select name="holder_type" id="holderTypeSelect" onchange="toggleHolderLists(this.value)"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-400 outline-none font-semibold text-slate-800">
                    <option value="student">Student</option>
                    <option value="staff">Staff Member</option>
                </select>
            </div>

            <div id="studentSelectDiv" class="space-y-1.5">
                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Select Student</label>
                <select name="holder_id" id="studentHolderSelect"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-400 outline-none text-slate-800">
                    @foreach($students as $st)
                        <option value="{{ $st->id }}">{{ $st->full_name }} ({{ $st->admission_no }})</option>
                    @endforeach
                </select>
            </div>

            <div id="staffSelectDiv" class="space-y-1.5 hidden">
                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Select Staff Member</label>
                <select id="staffHolderSelect" disabled
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-400 outline-none text-slate-800">
                    @foreach($staffMembers as $sm)
                        @php $desig = is_object($sm->designation) ? ($sm->designation->name ?? 'Staff') : ($sm->designation ?? 'Staff'); @endphp
                        <option value="{{ $sm->id }}">{{ $sm->first_name }} {{ $sm->last_name }} ({{ $desig }})</option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-1.5">
                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">RFID / NFC Card UID <span class="text-slate-400 font-normal normal-case">(optional)</span></label>
                <input type="text" name="card_uid" placeholder="Scan or enter RFID card token..."
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-400 outline-none font-mono text-slate-800">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Opening Balance (&#8377;)</label>
                    <input type="number" step="0.01" min="0" name="initial_balance" value="0.00"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-emerald-400 outline-none font-bold text-slate-900">
                </div>
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Daily Spend Limit (&#8377;)</label>
                    <input type="number" step="0.01" min="0" name="daily_limit" value="200.00"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-400 outline-none font-semibold text-slate-800">
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end space-x-2">
                <button type="button" onclick="closeWalletModal()"
                        class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 font-bold cursor-pointer">
                    Cancel
                </button>
                <button type="submit"
                        class="px-4 py-2 rounded-xl font-bold text-white transition flex items-center space-x-1.5 hover:brightness-110 cursor-pointer"
                        style="background: linear-gradient(135deg, #059669 0%, #10b981 100%);">
                    <i class="fa-solid fa-check text-[11px]"></i>
                    <span>Open Wallet</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openWalletModal() {
    var el = document.getElementById('ctOpen');
    if (!el) return;
    el.classList.remove('hidden');
    el.classList.add('flex');
}

function closeWalletModal() {
    var el = document.getElementById('ctOpen');
    if (!el) return;
    el.classList.add('hidden');
    el.classList.remove('flex');
}

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeWalletModal();
});

function toggleHolderLists(val) {
    if (val === 'staff') {
        document.getElementById('studentSelectDiv').classList.add('hidden');
        document.getElementById('studentHolderSelect').disabled = true;
        document.getElementById('studentHolderSelect').removeAttribute('name');
        document.getElementById('staffSelectDiv').classList.remove('hidden');
        document.getElementById('staffHolderSelect').disabled = false;
        document.getElementById('staffHolderSelect').name = 'holder_id';
    } else {
        document.getElementById('staffSelectDiv').classList.add('hidden');
        document.getElementById('staffHolderSelect').disabled = true;
        document.getElementById('staffHolderSelect').removeAttribute('name');
        document.getElementById('studentSelectDiv').classList.remove('hidden');
        document.getElementById('studentHolderSelect').disabled = false;
        document.getElementById('studentHolderSelect').name = 'holder_id';
    }
}
</script>
@endsection
