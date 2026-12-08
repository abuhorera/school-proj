@extends('layouts.app')

@section('title', 'Gate Pass & Early Pickup — Parent Panel')

@section('content')
<div class="space-y-6">
    @include('portal._header', [
        'title' => 'Digital Gate Pass & Early Pickup',
        'subtitle' => 'Request early pickup authorization or visitor gate pass and track approval status.',
        'routeName' => 'portal.parent.gate-passes',
        'user' => $user,
        'students' => $students,
        'selectedStudent' => $selectedStudent,
    ])

    @if(!$selectedStudent)
        <div class="bg-white p-8 rounded-2xl border border-slate-200 text-center text-xs text-slate-500">
            No linked student profile found.
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 text-xs">
            <!-- Request Gate Pass -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-4">
                <div>
                    <h2 class="font-bold text-slate-900 text-sm">Request Early Pickup / Gate Pass</h2>
                    <p class="text-[11px] text-slate-500">Front Office verifies authorized escort details before campus exit.</p>
                </div>

                @if($errors->any())
                    <div class="bg-rose-50 border border-rose-200 text-rose-700 p-3 rounded-xl space-y-1">
                        @foreach($errors->all() as $err)
                            <p>{{ $err }}</p>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('portal.parent.gate-passes.store') }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="student_id" value="{{ $selectedStudent->id }}">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Authorized Person Name</label>
                            <input type="text" name="escort_name" required value="{{ old('escort_name', $user->name) }}" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Relation to Child</label>
                            <select name="escort_relation" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                                @foreach(['Father', 'Mother', 'Guardian', 'Grandparent', 'Sibling', 'Authorized Escort'] as $rel)
                                    <option value="{{ $rel }}" {{ old('escort_relation') === $rel ? 'selected' : '' }}>{{ $rel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Escort Mobile Number</label>
                            <input type="text" name="escort_phone" required value="{{ old('escort_phone', $selectedStudent->guardian?->father_phone ?? $selectedStudent->guardian?->mother_phone) }}" placeholder="9876543210" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">ID Proof Type / Last 4 Digits</label>
                            <input type="text" name="escort_id_proof" value="{{ old('escort_id_proof') }}" placeholder="Aadhaar / DL / Passport" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Purpose</label>
                            <select name="purpose" required class="w-full px-3 py-2 rounded-xl border border-slate-300">
                                @foreach(['Early Pickup', 'Medical Appointment', 'Family Emergency', 'Authorized Visitor', 'Other'] as $purpose)
                                    <option value="{{ $purpose }}" {{ old('purpose') === $purpose ? 'selected' : '' }}>{{ $purpose }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Expected Pickup Time</label>
                            <input type="datetime-local" name="pickup_time" value="{{ old('pickup_time') }}" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Reason / Notes</label>
                        <textarea name="reason_text" rows="2" required placeholder="Explain pickup time or medical/family reason..." class="w-full px-3 py-2 rounded-xl border border-slate-300">{{ old('reason_text') }}</textarea>
                    </div>

                    <button type="submit" class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white font-bold rounded-xl transition">
                        <i class="fa-solid fa-door-open mr-1"></i>Submit Gate Pass Request
                    </button>
                </form>
            </div>

            <!-- Gate Pass History -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-4 border-b border-slate-100">
                    <h2 class="font-bold text-slate-900 text-sm">Gate Pass History</h2>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($gatePasses as $gp)
                        <div class="p-4 space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono font-bold text-slate-900">{{ $gp->pass_number }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ in_array($gp->status, ['approved', 'out', 'returned'], true) ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                    {{ $gp->status }}
                                </span>
                            </div>
                            <div class="font-semibold text-slate-800">{{ $gp->purpose }} — {{ $gp->escort_name ?? 'Escort' }} ({{ $gp->escort_relation ?? 'Guardian' }})</div>
                            @if($gp->reason_text)
                                <p class="text-[11px] text-slate-600">{{ $gp->reason_text }}</p>
                            @endif
                            <div class="text-[10px] text-slate-400">
                                Requested / In Time: {{ $gp->in_time ? \Carbon\Carbon::parse($gp->in_time)->format('d M Y, H:i') : '—' }}
                                @if($gp->out_time) • Exited: {{ \Carbon\Carbon::parse($gp->out_time)->format('d M Y, H:i') }} @endif
                            </div>
                        </div>
                    @empty
                        <div class="p-8 text-center text-slate-400">No gate passes requested yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
