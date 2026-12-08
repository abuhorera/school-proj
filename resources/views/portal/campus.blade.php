@extends('layouts.app')

@section('title', 'ID Card & Campus — Student Portal')

@section('content')
<div class="space-y-6">
    @include('portal._header', [
        'title' => 'Digital ID Card & Campus Services',
        'subtitle' => 'Student identity card, transport route, and hostel allocation.',
        'routeName' => 'portal.campus',
        'user' => $user,
        'students' => $students,
        'selectedStudent' => $selectedStudent,
    ])

    @if(!$selectedStudent)
        <div class="bg-white p-8 rounded-2xl border border-slate-200 text-center text-xs text-slate-500">
            No linked student profile found.
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Digital ID Card -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="bg-gradient-to-r from-indigo-700 to-purple-700 p-4 text-white text-center">
                    <div class="text-xs font-black uppercase tracking-wider">{{ $school?->name ?? 'School Identity Card' }}</div>
                    <div class="text-[10px] text-indigo-100 mt-0.5">Student Digital ID</div>
                </div>
                <div class="p-5 text-center space-y-3 text-xs">
                    @if($selectedStudent->photo)
                        <img src="{{ asset('storage/' . $selectedStudent->photo) }}" alt="{{ $selectedStudent->full_name }}" class="w-20 h-20 rounded-2xl object-cover mx-auto border-2 border-purple-200">
                    @else
                        <div class="w-20 h-20 rounded-2xl bg-purple-100 text-purple-700 font-black text-2xl flex items-center justify-center mx-auto">
                            {{ strtoupper(substr($selectedStudent->first_name ?? 'S', 0, 1)) }}
                        </div>
                    @endif
                    <div>
                        <div class="text-base font-black text-slate-900">{{ $selectedStudent->full_name }}</div>
                        <div class="text-purple-700 font-bold">
                            Class {{ $academic['class_name'] ?? '—' }} {{ !empty($academic['section_name']) ? '- ' . $academic['section_name'] : '' }}
                        </div>
                    </div>
                    <div class="bg-slate-50 rounded-xl p-3 text-left space-y-1.5">
                        <div class="flex justify-between"><span class="text-slate-500">Admission No</span><strong class="font-mono">{{ $selectedStudent->admission_number }}</strong></div>
                        <div class="flex justify-between"><span class="text-slate-500">Roll No</span><strong>{{ $selectedStudent->roll_number ?? '—' }}</strong></div>
                        <div class="flex justify-between"><span class="text-slate-500">DOB</span><strong>{{ $selectedStudent->dob ? $selectedStudent->dob->format('d M Y') : '—' }}</strong></div>
                        <div class="flex justify-between"><span class="text-slate-500">Blood Group</span><strong>{{ $selectedStudent->blood_group ?? '—' }}</strong></div>
                        <div class="flex justify-between"><span class="text-slate-500">Emergency</span><strong>{{ $selectedStudent->guardian?->emergency_contact_phone ?? $selectedStudent->guardian?->father_phone ?? '—' }}</strong></div>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between">
                        <div class="text-left">
                            <div class="text-[10px] font-bold uppercase text-slate-400">Campus QR Pass</div>
                            <div class="font-mono font-bold text-[11px] text-slate-800">{{ $selectedStudent->admission_number }}</div>
                        </div>
                        <div class="w-10 h-10 rounded-lg bg-slate-900 text-white flex items-center justify-center text-lg" aria-label="QR code badge">
                            <i class="fa-solid fa-qrcode"></i>
                        </div>
                    </div>
                    <button type="button" onclick="window.print()" class="no-print w-full py-2 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded-xl transition">
                        <i class="fa-solid fa-print mr-1"></i>Print ID Card
                    </button>
                </div>
            </div>

            <!-- Transport Details -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-3 text-xs">
                <div class="flex items-center space-x-2">
                    <span class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center"><i class="fa-solid fa-bus"></i></span>
                    <h2 class="font-bold text-slate-900 text-sm">School Transport</h2>
                </div>
                @if($transportAssignment)
                    <div class="space-y-2 pt-2">
                        <div><span class="text-slate-500">Route:</span> <strong class="text-slate-900">{{ $transportAssignment->route?->display_name ?? 'Assigned Route' }}</strong></div>
                        <div><span class="text-slate-500">Stop:</span> <strong class="text-slate-900">{{ $transportAssignment->stop?->stop_name ?? '—' }}</strong></div>
                        <div><span class="text-slate-500">Vehicle:</span> <strong class="text-slate-900">{{ $transportAssignment->route?->vehicle?->vehicle_no ?? '—' }}</strong></div>
                        <div><span class="text-slate-500">Status:</span> <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 font-bold text-[10px]">{{ $transportAssignment->status }}</span></div>
                        @if($user->isParent())
                            <div class="pt-2">
                                <a href="{{ route('portal.parent.transport', ['student_id' => $selectedStudent->id]) }}" class="inline-flex items-center space-x-1.5 px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white font-bold rounded-xl transition">
                                    <i class="fa-solid fa-route"></i>
                                    <span>View Stops &amp; Bus Boarding Logs</span>
                                </a>
                            </div>
                        @endif
                    </div>
                @else
                    <p class="text-slate-400 py-6 text-center">No transport route assigned.</p>
                @endif
            </div>

            <!-- Hostel Details -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-3 text-xs">
                <div class="flex items-center space-x-2">
                    <span class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center"><i class="fa-solid fa-bed"></i></span>
                    <h2 class="font-bold text-slate-900 text-sm">Hostel Allocation</h2>
                </div>
                @if($hostelAllocation)
                    <div class="space-y-2 pt-2">
                        <div><span class="text-slate-500">Hostel:</span> <strong class="text-slate-900">{{ $hostelAllocation->room?->hostel?->name ?? 'Hostel' }}</strong></div>
                        <div><span class="text-slate-500">Room No:</span> <strong class="text-slate-900">{{ $hostelAllocation->room?->room_number ?? '—' }}</strong></div>
                        <div><span class="text-slate-500">Room Type:</span> <strong class="text-slate-900">{{ $hostelAllocation->room?->roomType?->name ?? '—' }}</strong></div>
                        <div><span class="text-slate-500">Status:</span> <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 font-bold text-[10px]">{{ $hostelAllocation->status }}</span></div>
                    </div>
                @else
                    <p class="text-slate-400 py-6 text-center">Day scholar (no hostel room allocated).</p>
                @endif
            </div>
        </div>

        <!-- Canteen Wallet & Gate Passes -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-4 text-xs">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <span class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center"><i class="fa-solid fa-utensils"></i></span>
                        <h2 class="font-bold text-slate-900 text-sm">Canteen Wallet</h2>
                    </div>
                    @if($canteenWallet)
                        <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 font-bold text-[10px] uppercase">{{ $canteenWallet->status }}</span>
                    @endif
                </div>
                @if($canteenWallet)
                    <div class="grid grid-cols-2 gap-3 bg-slate-50 p-3.5 rounded-xl">
                        <div>
                            <span class="text-slate-500 block">Available Balance</span>
                            <strong class="text-lg font-black text-emerald-600">₹{{ number_format((float) $canteenWallet->balance, 2) }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-500 block">Daily Spend Limit</span>
                            <strong class="text-lg font-black text-slate-900">₹{{ number_format((float) ($canteenWallet->parent_daily_limit ?? $canteenWallet->daily_limit), 2) }}</strong>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('portal.canteen.limit') }}" class="flex items-center gap-2">
                        @csrf
                        <input type="hidden" name="student_id" value="{{ $selectedStudent->id }}">
                        <input type="number" step="10" min="0" max="5000" name="parent_daily_limit"
                               value="{{ $canteenWallet->parent_daily_limit ?? $canteenWallet->daily_limit }}"
                               class="px-3 py-2 rounded-xl border border-slate-300 text-xs w-40">
                        <button type="submit" class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl transition">
                            Update Daily Limit
                        </button>
                    </form>
                    @if($user->isParent())
                        <form method="POST" action="{{ route('portal.parent.canteen.topup') }}" class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100">
                            @csrf
                            <input type="hidden" name="student_id" value="{{ $selectedStudent->id }}">
                            <input type="number" step="10" min="50" max="10000" name="amount" value="500" class="px-3 py-2 rounded-xl border border-slate-300 text-xs w-28" placeholder="₹ Amount">
                            <select name="method" class="px-2.5 py-2 rounded-xl border border-slate-300 text-xs">
                                <option value="upi">UPI</option>
                                <option value="card">Card</option>
                                <option value="online">NetBanking</option>
                            </select>
                            <button type="submit" class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl transition">
                                Request Wallet Top-up
                            </button>
                        </form>
                        @if(($canteenTopups ?? collect())->isNotEmpty())
                            <div class="pt-2 space-y-1">
                                <div class="text-[10px] font-bold uppercase text-slate-400">Recent Recharge Requests</div>
                                @foreach($canteenTopups as $tp)
                                    <div class="flex items-center justify-between text-[11px] bg-slate-50 px-2.5 py-1.5 rounded-lg">
                                        <span class="font-mono">{{ $tp->topup_no }} • ₹{{ number_format((float) $tp->amount, 2) }} ({{ strtoupper($tp->method) }})</span>
                                        <span class="px-2 py-0.5 rounded-full text-[9px] font-bold uppercase {{ $tp->status === 'completed' || $tp->status === 'success' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">{{ $tp->status }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    @endif
                    <div class="divide-y divide-slate-100">
                        @forelse($canteenTransactions as $tx)
                            <div class="py-2 flex items-center justify-between">
                                <span>{{ $tx->type ?? 'Txn' }} {{ $tx->remarks ? '• ' . $tx->remarks : '' }}</span>
                                <strong class="font-mono">₹{{ number_format((float) $tx->amount, 2) }}</strong>
                            </div>
                        @empty
                            <div class="py-3 text-slate-400">No recent canteen transactions.</div>
                        @endforelse
                    </div>
                @else
                    <p class="text-slate-400 py-6 text-center">No canteen wallet linked for this student.</p>
                @endif
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-3 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center space-x-2">
                        <span class="w-8 h-8 rounded-lg bg-cyan-100 text-cyan-700 flex items-center justify-center"><i class="fa-solid fa-door-open"></i></span>
                        <h2 class="font-bold text-slate-900 text-sm">Recent Gate Passes</h2>
                    </div>
                    @if($user->isParent())
                        <a href="{{ route('portal.parent.gate-passes', ['student_id' => $selectedStudent->id]) }}" class="px-3 py-1 bg-amber-600 hover:bg-amber-700 text-white font-bold rounded-lg text-[11px] transition">
                            Request Pickup Pass
                        </a>
                    @endif
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($gatePasses ?? [] as $gp)
                        <div class="py-2.5 flex items-center justify-between">
                            <div>
                                <div class="font-bold text-slate-800">{{ $gp->purpose }}</div>
                                <div class="text-[11px] text-slate-500">{{ $gp->pass_number }} • {{ $gp->in_time }}</div>
                            </div>
                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px] uppercase">{{ $gp->status }}</span>
                        </div>
                    @empty
                        <p class="text-slate-400 py-6 text-center">No gate passes recorded.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
