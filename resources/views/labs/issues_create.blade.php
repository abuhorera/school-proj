@extends('layouts.app')

@section('title', 'Issue Lab Items - Labs')

@section('content')
<div class="px-4 py-3 space-y-6">
    @include('labs._header', [
        'title' => 'Issue Apparatus & Consumables',
        'subtitle' => 'Select lab equipment or consumables and issue them on a trackable return slip.',
        'hideSetupBtn' => true
    ])

    <!-- Lab Selector -->
    <form method="GET" action="{{ route('labs.issues.create') }}"
          class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
            <label class="md:col-span-3 text-xs font-black uppercase tracking-wider text-slate-600">Select Laboratory</label>
            <div class="md:col-span-7">
                <select name="lab" onchange="this.form.submit()"
                        class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 font-semibold">
                    @foreach($labs as $l)
                        <option value="{{ $l->id }}" {{ $selectedLabId == $l->id ? 'selected' : '' }}>
                            {{ $l->name }} ({{ $l->code }}) · {{ $l->floor }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <button type="submit"
                        class="w-full py-2.5 px-4 rounded-xl text-xs font-bold text-white cursor-pointer"
                        style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%);">
                    Load Items
                </button>
            </div>
        </div>
    </form>

    @if($selectedLab)
        <form action="{{ route('labs.issues.store') }}" method="POST">
            @csrf
            <input type="hidden" name="lab_profile_id" value="{{ $selectedLab->id }}">

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- Left 7 Cols: Available Lab Items -->
                <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                    <div class="px-5 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between gap-2">
                        <h2 class="text-sm font-black text-slate-800 flex items-center gap-2">
                            <i class="fa-solid fa-boxes-stacked text-indigo-600"></i>
                            <span>Available Items · {{ $selectedLab->name }}</span>
                        </h2>
                        <a href="{{ route('labs.issues') }}" class="text-xs font-bold text-slate-500 hover:text-slate-800">&larr; Issue Desk</a>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                                <tr>
                                    <th class="px-4 py-3 w-12">#</th>
                                    <th class="px-4 py-3">Item</th>
                                    <th class="px-4 py-3 text-center">Out Now</th>
                                    <th class="px-4 py-3 text-center">Available</th>
                                    <th class="px-4 py-3 w-28 text-right">Issue Qty</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                                @forelse($items as $idx => $it)
                                    @php $canIssue = max(0, $it->qty - $it->out_now_qty); @endphp
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="px-4 py-3 text-slate-400 font-mono">{{ $idx + 1 }}</td>
                                        <td class="px-4 py-3">
                                            <div class="font-bold text-slate-900">{{ $it->name }}</div>
                                            <div class="text-[11px] text-slate-400">
                                                {{ ucfirst($it->item_type) }}
                                                @if($it->station_no) · {{ $it->station_no }}@endif
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            @if($it->out_now_qty > 0)
                                                <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 font-bold text-[10px]">{{ $it->out_now_qty }}</span>
                                            @else
                                                <span class="text-slate-300">—</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <strong class="text-slate-900">{{ $canIssue }}</strong>
                                            <span class="text-[11px] text-slate-400">{{ $it->unit }}</span>
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            <input type="number" name="lines[{{ $it->id }}]" min="0" max="{{ $canIssue }}" placeholder="0" {{ $canIssue == 0 ? 'disabled' : '' }}
                                                   class="w-20 text-xs py-1.5 px-2.5 rounded-xl border border-slate-200 bg-slate-50 text-center font-bold focus:bg-white focus:border-indigo-500 focus:outline-none">
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-6 py-10 text-center text-slate-400">
                                            No equipment or consumables registered in this lab yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Right 5 Cols: Recipient & Return Due Date -->
                <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                    <div class="px-5 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center gap-2">
                        <i class="fa-solid fa-user-tag text-emerald-600 text-sm"></i>
                        <h2 class="text-sm font-black text-slate-800">Recipient &amp; Due Back</h2>
                    </div>

                    <div class="p-5 space-y-4 text-xs">
                        <div>
                            <label class="block font-bold text-slate-700 mb-2">Issue To</label>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                <label class="flex items-center justify-center gap-1.5 py-2 px-2 rounded-xl border border-slate-200 bg-slate-50 has-[:checked]:bg-indigo-50 has-[:checked]:border-indigo-400 has-[:checked]:text-indigo-800 font-bold cursor-pointer">
                                    <input type="radio" id="toStudent" name="to_type" value="student" checked onclick="toggleRecipient('student')" class="sr-only">
                                    <span>Student</span>
                                </label>
                                <label class="flex items-center justify-center gap-1.5 py-2 px-2 rounded-xl border border-slate-200 bg-slate-50 has-[:checked]:bg-indigo-50 has-[:checked]:border-indigo-400 has-[:checked]:text-indigo-800 font-bold cursor-pointer">
                                    <input type="radio" id="toStaff" name="to_type" value="staff" onclick="toggleRecipient('staff')" class="sr-only">
                                    <span>Staff</span>
                                </label>
                                <label class="flex items-center justify-center gap-1.5 py-2 px-2 rounded-xl border border-slate-200 bg-slate-50 has-[:checked]:bg-indigo-50 has-[:checked]:border-indigo-400 has-[:checked]:text-indigo-800 font-bold cursor-pointer">
                                    <input type="radio" id="toSection" name="to_type" value="section" onclick="toggleRecipient('section')" class="sr-only">
                                    <span>Class</span>
                                </label>
                                <label class="flex items-center justify-center gap-1.5 py-2 px-2 rounded-xl border border-slate-200 bg-slate-50 has-[:checked]:bg-indigo-50 has-[:checked]:border-indigo-400 has-[:checked]:text-indigo-800 font-bold cursor-pointer">
                                    <input type="radio" id="toBatch" name="to_type" value="batch" onclick="toggleRecipient('batch')" class="sr-only">
                                    <span>Batch</span>
                                </label>
                            </div>
                        </div>

                        <div id="secStudent">
                            <label class="block font-bold text-slate-700 mb-1.5">Select Student</label>
                            <select name="student_id" class="w-full text-xs py-2.5 px-3 rounded-xl border border-slate-200 bg-slate-50 select2">
                                <option value="">Pick student…</option>
                                @foreach($students as $st)
                                    <option value="{{ $st->id }}">{{ $st->first_name }} {{ $st->last_name }} ({{ $st->admission_number }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div id="secStaff" class="hidden">
                            <label class="block font-bold text-slate-700 mb-1.5">Select Staff Member</label>
                            <select name="staff_id" class="w-full text-xs py-2.5 px-3 rounded-xl border border-slate-200 bg-slate-50">
                                <option value="">Pick staff…</option>
                                @foreach($staffMembers as $sf)
                                    <option value="{{ $sf->id }}">{{ $sf->first_name }} {{ $sf->last_name }} · {{ $sf->designation }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div id="secSection" class="hidden">
                            <label class="block font-bold text-slate-700 mb-1.5">Select Class Section</label>
                            <select name="section_id" class="w-full text-xs py-2.5 px-3 rounded-xl border border-slate-200 bg-slate-50">
                                <option value="">Pick class…</option>
                                @foreach($sections as $sec)
                                    <option value="{{ $sec->id }}">{{ $sec->class->name ?? '' }} ({{ $sec->name }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div id="secBatch" class="hidden">
                            <label class="block font-bold text-slate-700 mb-1.5">Select Batch</label>
                            <select name="batch_id" class="w-full text-xs py-2.5 px-3 rounded-xl border border-slate-200 bg-slate-50">
                                <option value="">Pick batch…</option>
                                @foreach($batches as $bt)
                                    <option value="{{ $bt->id }}">{{ $bt->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Due Back Date <span class="text-rose-500">*</span></label>
                            <input type="date" name="due_back_on" value="{{ date('Y-m-d') }}" required
                                   class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50">
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Link to Practical Session <span class="text-slate-400 font-normal">(optional)</span></label>
                            <select name="lab_session_id" class="w-full text-xs py-2.5 px-3 rounded-xl border border-slate-200 bg-slate-50">
                                <option value="">Standalone Issue</option>
                                @foreach($recentSessions as $rs)
                                    <option value="{{ $rs->id }}">{{ $rs->session_date->format('d M') }} · {{ Str::limit($rs->experiment, 35) }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Issue Notes</label>
                            <input type="text" name="notes" placeholder="Purpose, experiment group, or condition..."
                                   class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50">
                        </div>

                        <button type="submit"
                                class="w-full py-2.5 px-4 rounded-xl text-xs font-bold text-white transition cursor-pointer hover:brightness-110"
                                style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%); box-shadow: 0 4px 12px -2px rgba(234, 88, 12, 0.35);">
                            <i class="fa-solid fa-check mr-1.5"></i> Confirm &amp; Issue Slip
                        </button>
                    </div>
                </div>
            </div>
        </form>
    @endif
</div>

<script>
function toggleRecipient(type) {
    document.getElementById('secStudent').classList.toggle('hidden', type !== 'student');
    document.getElementById('secStaff').classList.toggle('hidden', type !== 'staff');
    document.getElementById('secSection').classList.toggle('hidden', type !== 'section');
    document.getElementById('secBatch').classList.toggle('hidden', type !== 'batch');
}
</script>
@endsection
